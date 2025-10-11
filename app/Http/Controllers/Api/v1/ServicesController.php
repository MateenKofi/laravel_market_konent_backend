<?php

namespace App\Http\Controllers\Api\v1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Provider;
use App\Http\Resources\v1\Users\ServiceResource;
use App\Http\Resources\v1\Users\ServiceCategoryResource;
use App\Http\Requests\v1\Users\StoreServiceRequest;
use App\Http\Requests\v1\Users\UpdateServiceRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ServicesController extends Controller
{
    /**
     * Convert day name to day number.
     *
     * @param  string  $dayName
     * @return int|null
     */
    private function dayNameToNumber(string $dayName): ?int
    {
        $days = [
            'Sunday' => 0,
            'Monday' => 1,
            'Tuesday' => 2,
            'Wednesday' => 3,
            'Thursday' => 4,
            'Friday' => 5,
            'Saturday' => 6,
        ];

        return $days[$dayName] ?? null;
    }
    /**
     * Display a listing of services for the authenticated provider.
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();

        // Check if user has required role
        if (!$user->hasAnyRole(['provider', 'admin', 'super_admin'])) {
            return ApiResponse::forbidden('Unauthorized access');
        }

        // For providers, get their own services
        if ($user->hasRole('provider')) {
            $provider = $user->provider;

            if (!$provider) {
                return ApiResponse::notFound('Provider profile not found');
            }

            $query = $provider->services()->with(['category', 'images', 'availability']);
        }
        // For admins/super admins, get all services with optional provider filter
        else {
            $query = Service::with(['category', 'provider.user', 'images', 'availability']);

            // Filter by specific provider if requested
            if ($request->filled('provider_id')) {
                $query->where('provider_id', $request->provider_id);
            }
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Search by name or description
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $services = $query->paginate($request->get('per_page', 15));

        return ApiResponse::success(ServiceResource::collection($services), 'Services retrieved successfully', 200);
    }

    /**
     * Store a newly created service.
     */
    public function store(StoreServiceRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user = auth()->user();

            // Check if user has required role
            if (!$user->hasAnyRole(['provider', 'admin', 'super_admin'])) {
                return ApiResponse::forbidden('Unauthorized access');
            }

            $provider = Provider::find($request->provider_id);

            if (!$provider) {
                return ApiResponse::notFound('Provider not found');
            }

            // Verify the category exists and is active
            $category = ServiceCategory::where('id', $request->category_id)
                                      ->where('is_active', true)
                                      ->first();

            if (!$category) {
                return ApiResponse::notFound('Selected service category not found or inactive');
            }

            $service = $provider->services()->create([
                'name' => $request->name,
                'description' => $request->description,
                'category_id' => $request->category_id,
                'price' => $request->price,
                'status' => $request->status ?? 'under_review',
                'rating' => 0,
            ]);

            // Handle image uploads
            if ($request->hasFile('images')) {
                $images = $request->file('images');
                $sortOrder = 0;

                foreach ($images as $index => $image) {
                    // Store image in storage
                    $imagePath = $image->store('services/images', 'public');

                    // Create service image record
                    $service->images()->create([
                        'url' => $imagePath,
                        'image_path' => $imagePath,
                        'is_primary' => $index === 0, // First image is primary
                        'sort_order' => $sortOrder++,
                    ]);
                }
            }

            // Handle availability creation
            if ($request->filled('availability')) {
                $availabilityData = $request->availability;

                foreach ($availabilityData as $availability) {
                    $dayNumber = $this->dayNameToNumber($availability['day_of_week']);

                    if ($dayNumber === null) {
                        return ApiResponse::validationError(['availability' => ['Invalid day of week: ' . $availability['day_of_week']]]);
                    }

                    $service->availability()->create([
                        'day_of_week' => $dayNumber,
                        'start_time' => $availability['start_time'],
                        'end_time' => $availability['end_time'],
                    ]);
                }
            }

            DB::commit();

            $service->load(['category', 'provider', 'availability', 'images']);

            return ApiResponse::success(new ServiceResource($service), 'Service created successfully', 201);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to create service', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Display the specified service.
     */
    public function show(Service $service): JsonResponse
    {
        $user = auth()->user();

        // Check if user has required role
        if (!$user->hasAnyRole(['provider', 'admin', 'super_admin'])) {
            return ApiResponse::forbidden('Unauthorized access');
        }

        // For providers, ensure they can only view their own services
        if ($user->hasRole('provider')) {
            $provider = $user->provider;

            if (!$provider || $service->provider_id !== $provider->id) {
                return ApiResponse::notFound('Service not found or access denied');
            }
        }
        // Admins and super admins can view any service

        $service->load(['category', 'images', 'availability', 'bookings']);

        return ApiResponse::success(new ServiceResource($service));
    }

    /**
     * Update the specified service.
     */
    public function update(UpdateServiceRequest $request, Service $service): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user = auth()->user();

            // Check if user has required role
            if (!$user->hasAnyRole(['provider', 'admin', 'super_admin'])) {
                return ApiResponse::forbidden('Unauthorized access');
            }

            // For providers, ensure they can only update their own services
            if ($user->hasRole('provider')) {
                $provider = $user->provider;

                if (!$provider || $service->provider_id !== $provider->id) {
                    return ApiResponse::notFound('Service not found or access denied');
                }
            }
            // Admins and super admins can update any service

            // If category_id is being updated, verify the category exists and is active
            if ($request->filled('category_id') && $request->category_id !== $service->category_id) {
                $category = ServiceCategory::where('id', $request->category_id)
                                          ->where('is_active', true)
                                          ->first();

                if (!$category) {
                    return ApiResponse::notFound('Selected service category not found or inactive');
                }
            }

            $service->update($request->only([
                'name',
                'description',
                'category_id',
                'price',
                'status'
            ]));

            // Handle image uploads (replace existing images)
            if ($request->hasFile('images')) {
                // Delete existing images from storage and database
                foreach ($service->images as $existingImage) {
                    Storage::disk('public')->delete($existingImage->image_path);
                    $existingImage->delete();
                }

                // Upload new images
                $images = $request->file('images');
                $sortOrder = 0;

                foreach ($images as $index => $image) {
                    // Store image in storage
                    $imagePath = $image->store('services/images', 'public');

                    // Create service image record
                    $service->images()->create([
                        'url' => $imagePath,
                        'image_path' => $imagePath,
                        'is_primary' => $index === 0, // First image is primary
                        'sort_order' => $sortOrder++,
                    ]);
                }
            }

            // Handle availability update
            if ($request->filled('availability')) {
                $availabilityData = $request->availability;

                // Handle availability creation
                foreach ($availabilityData as $availability) {
                    $dayNumber = $this->dayNameToNumber($availability['day_of_week']);

                    if ($dayNumber === null) {
                        return ApiResponse::validationError(['availability' => ['Invalid day of week: ' . $availability['day_of_week']]]);
                    }

                    $service->availability()->create([
                        'day_of_week' => $dayNumber,
                        'start_time' => $availability['start_time'],
                        'end_time' => $availability['end_time'],
                    ]);
                }
            }

            DB::commit();

            $service->load(['category', 'provider', 'availability', 'images']);

            return ApiResponse::success(new ServiceResource($service), 'Service updated successfully', 200);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update service', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Remove the specified service.
     */
    public function destroy(Service $service): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user = auth()->user();

            // Check if user has required role
            if (!$user->hasAnyRole(['provider', 'admin', 'super_admin'])) {
                return ApiResponse::forbidden('Unauthorized access');
            }

            // For providers, ensure they can only delete their own services
            if ($user->hasRole('provider')) {
                $provider = $user->provider;

                if (!$provider || $service->provider_id !== $provider->id) {
                    return ApiResponse::notFound('Service not found or access denied');
                }
            }
            // Admins and super admins can delete any service

            // Check if service has bookings
            if ($service->bookings()->count() > 0) {
                return ApiResponse::error('Cannot delete service with existing bookings', null, 422);
            }

            $service->delete();

            DB::commit();

            return ApiResponse::success(null, 'Service deleted successfully', 200);

        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to delete service', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Get all service categories (public access).
     */
    public function getCategories(): JsonResponse
    {
        $categories = ServiceCategory::active()
                                    ->orderBy('name')
                                    ->get();

        return ApiResponse::success(ServiceCategoryResource::collection($categories), 'Service categories retrieved successfully', 200);
    }

    /**
     * Display a listing of public services (no auth required).
     */
    public function publicIndex(Request $request): JsonResponse
    {
        $query = Service::with(['category', 'provider.user', 'images'])
                       ->where('status', 'active');

        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by provider
        if ($request->filled('provider_id')) {
            $query->where('provider_id', $request->provider_id);
        }

        // Search by name or description
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by price range
        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        $services = $query->paginate($request->get('per_page', 15));

        return ApiResponse::success(ServiceResource::collection($services), 'Public services retrieved successfully', 200);
    }

    /**
     * Display a specific public service (no auth required).
     */
    public function publicShow(Service $service): JsonResponse
    {
        // Only show active services to public
        if ($service->status !== 'active') {
            return ApiResponse::notFound('Service not available');
        }

        $service->load(['category', 'provider.user', 'images', 'availability']);

        return ApiResponse::success(new ServiceResource($service));
    }
}
