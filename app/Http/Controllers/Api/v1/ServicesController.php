<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Provider;
use App\Http\Resources\v1\Users\ServiceResource;
use App\Http\Resources\v1\Users\ServiceCategoryResource;
use App\Http\Requests\v1\Users\StoreServiceRequest;
use App\Http\Requests\v1\Users\UpdateServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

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
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        // For providers, get their own services
        if ($user->hasRole('provider')) {
            $provider = $user->provider;

            if (!$provider) {
                return response()->json([
                    'success' => false,
                    'message' => 'Provider profile not found'
                ], 404);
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

        return response()->json([
            'success' => true,
            'data' => ServiceResource::collection($services),
            'pagination' => [
                'total' => $services->total(),
                'per_page' => $services->perPage(),
                'current_page' => $services->currentPage(),
                'last_page' => $services->lastPage(),
            ]
        ]);
    }

    /**
     * Store a newly created service.
     */
    public function store(StoreServiceRequest $request): JsonResponse
    {
        $user = auth()->user();

        // Check if user has required role
        if (!$user->hasAnyRole(['provider', 'admin', 'super_admin'])) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        $provider = Provider::find($request->provider_id);

        if (!$provider) {
            return response()->json([
                'success' => false,
                'message' => 'Provider not found'
            ], 404);
        }

        // Verify the category exists and is active
        $category = ServiceCategory::where('id', $request->category_id)
                                  ->where('is_active', true)
                                  ->first();

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Selected service category not found or inactive'
            ], 404);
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
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid day of week: ' . $availability['day_of_week']
                    ], 422);
                }

                $service->availability()->create([
                    'day_of_week' => $dayNumber,
                    'start_time' => $availability['start_time'],
                    'end_time' => $availability['end_time'],
                ]);
            }
        }

        $service->load(['category', 'provider', 'availability', 'images']);

        return response()->json([
            'success' => true,
            'message' => 'Service created successfully',
            'data' => new ServiceResource($service)
        ], 201);
    }

    /**
     * Display the specified service.
     */
    public function show(Service $service): JsonResponse
    {
        $user = auth()->user();

        // Check if user has required role
        if (!$user->hasAnyRole(['provider', 'admin', 'super_admin'])) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        // For providers, ensure they can only view their own services
        if ($user->hasRole('provider')) {
            $provider = $user->provider;

            if (!$provider || $service->provider_id !== $provider->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service not found or access denied'
                ], 404);
            }
        }
        // Admins and super admins can view any service

        $service->load(['category', 'images', 'availability', 'bookings']);

        return response()->json([
            'success' => true,
            'data' => new ServiceResource($service)
        ]);
    }

    /**
     * Update the specified service.
     */
    public function update(UpdateServiceRequest $request, Service $service): JsonResponse
    {
        $user = auth()->user();

        // Check if user has required role
        if (!$user->hasAnyRole(['provider', 'admin', 'super_admin'])) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        // For providers, ensure they can only update their own services
        if ($user->hasRole('provider')) {
            $provider = $user->provider;

            if (!$provider || $service->provider_id !== $provider->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service not found or access denied'
                ], 404);
            }
        }
        // Admins and super admins can update any service

        // If category_id is being updated, verify the category exists and is active
        if ($request->filled('category_id') && $request->category_id !== $service->category_id) {
            $category = ServiceCategory::where('id', $request->category_id)
                                      ->where('is_active', true)
                                      ->first();

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selected service category not found or inactive'
                ], 404);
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
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid day of week: ' . $availability['day_of_week']
                    ], 422);
                }

                $service->availability()->create([
                    'day_of_week' => $dayNumber,
                    'start_time' => $availability['start_time'],
                    'end_time' => $availability['end_time'],
                ]);
            }
        }
        $service->load(['category', 'provider', 'availability', 'images']);

        return response()->json([
            'success' => true,
            'message' => 'Service updated successfully',
            'data' => new ServiceResource($service)
        ]);
    }

    /**
     * Remove the specified service.
     */
    public function destroy(Service $service): JsonResponse
    {
        $user = auth()->user();

        // Check if user has required role
        if (!$user->hasAnyRole(['provider', 'admin', 'super_admin'])) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        // For providers, ensure they can only delete their own services
        if ($user->hasRole('provider')) {
            $provider = $user->provider;

            if (!$provider || $service->provider_id !== $provider->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service not found or access denied'
                ], 404);
            }
        }
        // Admins and super admins can delete any service

        // Check if service has bookings
        if ($service->bookings()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete service with existing bookings'
            ], 422);
        }

        $service->delete();

        return response()->json([
            'success' => true,
            'message' => 'Service deleted successfully'
        ]);
    }

    /**
     * Get all service categories (public access).
     */
    public function getCategories(): JsonResponse
    {
        $categories = ServiceCategory::active()
                                    ->orderBy('name')
                                    ->get();

        return response()->json([
            'success' => true,
            'data' => ServiceCategoryResource::collection($categories)
        ]);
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

        return response()->json([
            'success' => true,
            'data' => ServiceResource::collection($services),
            'pagination' => [
                'total' => $services->total(),
                'per_page' => $services->perPage(),
                'current_page' => $services->currentPage(),
                'last_page' => $services->lastPage(),
            ]
        ]);
    }

    /**
     * Display a specific public service (no auth required).
     */
    public function publicShow(Service $service): JsonResponse
    {
        // Only show active services to public
        if ($service->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Service not available'
            ], 404);
        }

        $service->load(['category', 'provider.user', 'images', 'availability']);

        return response()->json([
            'success' => true,
            'data' => new ServiceResource($service)
        ]);
    }

    /**
     * Convert day name to number.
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
}
