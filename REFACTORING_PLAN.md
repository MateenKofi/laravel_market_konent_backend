# Controller Refactoring Plan

## ✅ Completed - Syntax Fixes

### 1. StaffController.php
- ✅ Added missing class declaration `class StaffController extends Controller`
- ✅ Added missing imports:
  - `use App\Models\Staff;`
  - `use App\Models\User;`
  - `use App\Http\Resources\v1\Users\StaffResource;`
  - `use App\Http\Resources\v1\Users\BookingResource;`
- ✅ PHP syntax validation passed

### 2. ServicesController.php
- ✅ Added missing imports:
  - `use Illuminate\Http\Request;`
  - `use Illuminate\Http\JsonResponse;`
  - `use Illuminate\Support\Facades\DB;`
  - `use Illuminate\Support\Facades\Storage;`
  - `use Illuminate\Validation\ValidationException;`
  - `use Throwable;`
  - `use App\Http\Requests\v1\Users\StoreServiceRequest;`
  - `use App\Http\Requests\v1\Users\UpdateServiceRequest;`
  - `use App\Http\Resources\v1\Users\ServiceResource;`
  - `use App\Http\Resources\v1\Users\ServiceCategoryResource;`
- ✅ PHP syntax validation passed

---

## 🔴 High Priority Refactoring Needed

### Priority 1: Split Users\ProviderController (523 lines, 17+ methods)

**Current responsibilities:**
- Provider CRUD
- Bank account management (4 methods)
- Verification workflow
- Dashboard statistics
- Staff retrieval
- File upload handling
- Profile management

**Recommended split:**

#### A. ProviderController (keep basic CRUD)
Methods to keep:
- `index()` - List providers
- `store()` - Create provider
- `show()` - Show provider details
- `update()` - Update provider
- `register()` - Public registration
- `showProfile()` - Get own profile
- `updateProfile()` - Update own profile
- `getStaff()` - Get provider's staff

#### B. ProviderBankAccountController (new)
Move these methods:
- `addBankAccount()`
- `getBankAccounts()`
- `updateBankAccount($bankAccountId)`
- `deleteBankAccount($bankAccountId)`

#### C. ProviderVerificationController (new)
Move this method:
- `verify()` - Verify provider status

#### D. ProviderDashboardController (new)
Move this method:
- `dashboard()` - Provider dashboard statistics

---

### Priority 2: Split ServicesController (417 lines, 11+ methods)

**Current responsibilities:**
- Service CRUD (authenticated)
- Public service listing
- Service category management
- Image upload management
- Availability management
- Complex authorization

**Recommended split:**

#### A. ServiceController (keep authenticated CRUD)
Methods to keep:
- `index()` - List services for authenticated users
- `store()` - Create service
- `show()` - Show service (authenticated)
- `update()` - Update service
- `destroy()` - Delete service

#### B. PublicServiceController (new)
Move these methods:
- `publicIndex()` - List public services
- `publicShow()` - Show public service details

#### C. ServiceCategoryController (new)
Move this method:
- `getCategories()` - List all categories

---

### Priority 3: Refactor StaffController (398 lines, 13 methods)

**Issues:**
- Too many responsibilities (CRUD + auth + bookings + dashboard)
- Direct user creation logic
- Availability management mixed in

**Recommendations:**
1. Extract user creation to `UserService`
2. Move booking-related methods to `StaffBookingController`
3. Move dashboard logic to `StaffDashboardController`
4. Use repository pattern for complex queries

---

### Priority 4: Refactor AdminController (316 lines, 11 methods)

**Issues:**
- Complex user creation logic with role-based branching
- Profile management
- Direct role manipulation

**Recommendations:**
1. Create `UserManagementService` for user creation logic
2. Use strategy pattern for role-specific user creation
3. Move role-specific queries to separate controllers or repositories

---

## 🟡 Medium Priority Refactoring

### ClientController (252 lines, 9 methods)
**Issues:** Mixed concerns (profile + bookings + dashboard)

**Recommendations:**
1. Extract booking logic to `ClientBookingController`
2. Keep profile management separate

### UserController (183 lines, 7 methods)
**Issues:**
- Confusing logic (creates OR updates based on `user_id` parameter)
- File upload handling
- Role management

**Recommendations:**
1. Remove conditional create/update logic
2. Extract file handling to `FileUploadService`
3. Use dedicated service for user operations

---

## 🟢 Good Controllers (No immediate action needed)

### AuthController (87 lines, 3 methods)
- ✅ Single responsibility
- ✅ Appropriate size
- ✅ Clean code

---

## 🔧 Architecture Improvements Needed

### 1. Create Service Layer
Extract business logic from controllers to services:

```
app/Services/
├── UserService.php
├── ProviderService.php
├── StaffService.php
├── ServiceManagementService.php
├── FileUploadService.php
└── DashboardService.php
```

### 2. Implement Repository Pattern
For complex queries and data access:

```
app/Repositories/
├── UserRepository.php
├── ProviderRepository.php
├── StaffRepository.php
└── ServiceRepository.php
```

### 3. Extract Repeated Logic

**Common patterns to extract:**

#### A. User Creation (repeated in 5 controllers)
```php
// Create UserService with method:
public function createUser(array $data, string $role): User
{
    $userData = array_merge($data, [
        'password' => Hash::make($data['password']),
        'role' => $role,
        'status' => 'active',
    ]);
    
    $user = User::create($userData);
    $user->assignRole($role);
    
    return $user;
}
```

#### B. Profile Management (repeated in 4 controllers)
```php
// Create ProfileService with method:
public function updateOrCreateProfile(User $user, array $data): Profile
{
    return $user->profile()->updateOrCreate(
        ['user_id' => $user->id],
        $data
    );
}
```

#### C. File Upload (repeated in 5 controllers)
```php
// Create FileUploadService with methods:
public function uploadImage(UploadedFile $file, string $path): string
public function deleteImage(string $path): bool
public function replaceImage(?string $oldPath, UploadedFile $newFile, string $path): string
```

---

## 📋 Implementation Order

1. ✅ **DONE:** Fix syntax errors in StaffController and ServicesController
2. **Next:** Create service classes for common operations
3. **Then:** Split ProviderController into 4 smaller controllers
4. **Then:** Split ServicesController into 3 smaller controllers
5. **Then:** Refactor other controllers to use service layer
6. **Finally:** Implement repository pattern for complex queries

---

## 🎯 Benefits After Refactoring

1. **Single Responsibility Principle:** Each controller/class has one job
2. **DRY (Don't Repeat Yourself):** Shared logic extracted to services
3. **Testability:** Smaller, focused classes are easier to test
4. **Maintainability:** Easier to find and fix bugs
5. **Scalability:** Easier to add new features without breaking existing code
6. **Code Reuse:** Services can be used across multiple controllers

---

## 📊 Current vs Target Metrics

| Controller | Current Lines | Current Methods | Target Lines | Target Controllers |
|------------|---------------|-----------------|--------------|-------------------|
| Users\ProviderController | 523 | 17 | ~150 each | 4 controllers |
| ServicesController | 417 | 11 | ~150 each | 3 controllers |
| StaffController | 398 | 13 | ~200 | 2-3 controllers |
| AdminController | 316 | 11 | ~200 | 1-2 controllers |
| ClientController | 252 | 9 | ~150 | 2 controllers |

**Target:** No controller should exceed 250 lines or 8 methods
