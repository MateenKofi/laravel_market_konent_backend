# MarketKonet Backend API Documentation

## Base URL
```
http://your-domain.com/api/v1
```

## Authentication
This API uses Laravel Sanctum for authentication. Include the Bearer token in the Authorization header:
```
Authorization: Bearer {your_token}
```

## Response Format
All API responses follow this structure:
```json
{
  "success": true,
  "message": "Operation successful",
  "data": { ... }
}
```

---

## 🔐 Authentication Endpoints

### Login
**POST** `/login`

**Request Body:**
```json
{
  "email": "user@example.com",
  "password": "password123"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "user@example.com",
      "role": "provider",
      "status": "active",
      "provider": {
        "id": 1,
        "business_name": "ABC Cleaning Services",
        "logo": "http://example.com/storage/providers/logo.jpg",
        "verification_status": "verified"
      },
      "profile": {
        "id": 1,
        "address": "123 Main St",
        "profile_picture": "http://example.com/storage/profiles/profile.jpg"
      }
    },
    "token": "1|abc123...",
    "permissions": ["manage-providers", "manage-staff"]
  }
}
```

### Logout
**POST** `/logout`
**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "message": "Logged out successfully"
}
```

---

## 👤 User Management

### Get All Users
**GET** `/users`
**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "role": "provider",
      "status": "active",
      "provider": { ... },
      "profile": { ... }
    }
  ]
}
```

### Get User by ID
**GET** `/users/{id}`
**Headers:** `Authorization: Bearer {token}`

### Create User
**POST** `/users`
**Headers:** `Authorization: Bearer {token}`

**Request Body:**
```json
{
  "user_id": 123,  // Optional: Update existing user
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "phone": "+1234567890",
  "role_id": 2,
  "image": "file_upload",  // Multipart form data
  "status": "active"
}
```

### Update User
**PUT/PATCH** `/users/{id}`
**Headers:** `Authorization: Bearer {token}`

**Request Body:**
```json
{
  "user_id": 123,  // Optional: Use different user
  "name": "John Updated",
  "email": "john.updated@example.com",
  "phone": "+1234567890",
  "image": "file_upload"  // Multipart form data
}
```

### Delete User (Deactivate)
**DELETE** `/users/{id}`
**Headers:** `Authorization: Bearer {token}`

### Get All Users (Admin)
**GET** `/users-all`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `edit`

### Reactivate User
**PATCH** `/users/{id}/reactivate`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `edit`

---

## 🏢 Provider Management

### Get All Providers
**GET** `/providers`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-providers`

### Get Provider by ID
**GET** `/providers/{id}`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-providers`

### Create Provider
**POST** `/providers`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-providers`

**Request Body:**
```json
{
  "user_id": 123,  // Optional: Update existing user
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "phone": "+1234567890",
  "business_name": "ABC Cleaning Services",
  "business_type": "Cleaning Services",
  "registration_number": "REG123456",
  "address": "123 Main St, City, State",
  "website": "https://abccleaning.com",
  "description": "Professional cleaning services",
  "tax_number": "TAX123456",
  "emergency_contact": "+1234567890"
}
```

### Update Provider
**PUT/PATCH** `/providers/{id}`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-providers`

### Delete Provider
**DELETE** `/providers/{id}`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-providers`

### Verify Provider
**PATCH** `/providers/{id}/verify`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-providers`

**Request Body:**
```json
{
  "verification_status": "verified",
  "notes": "All documents verified"
}
```

### Get Provider Staff
**GET** `/providers/{id}/staff`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-providers`

### Get Provider Dashboard
**GET** `/providers/{id}/dashboard`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-providers`

---

## 👤 Provider Self-Management

### Get My Profile
**GET** `/provider`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

### Update My Profile
**PUT** `/provider`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

**Request Body:**
```json
{
  "user_id": 123,  // Optional: Use different user
  "name": "John Updated",
  "email": "john.updated@example.com",
  "phone": "+1234567890",
  "business_name": "Updated Business Name",
  "business_type": "Updated Type",
  "website": "https://updated-website.com",
  "description": "Updated description",
  "address": "Updated address",
  "emergency_contact": "+1234567890"
}
```

### Get My Dashboard
**GET** `/provider/dashboard`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

### Get My Staff
**GET** `/provider/staff`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

---

## 🏦 Bank Account Management

### Add Bank Account
**POST** `/provider/bank-accounts`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

**Request Body:**
```json
{
  "user_id": 123,  // Optional: Add for different user
  "account_name": "ABC Cleaning Services",
  "account_number": "1234567890",
  "routing_number": "021000021",
  "bank_name": "First National Bank"
}
```

### Get Bank Accounts
**GET** `/provider/bank-accounts`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

### Update Bank Account
**PUT** `/provider/bank-accounts/{id}`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

**Request Body:**
```json
{
  "account_name": "Updated Account Name",
  "account_number": "9876543210",
  "routing_number": "021000021",
  "bank_name": "Updated Bank Name"
}
```

### Delete Bank Account
**DELETE** `/provider/bank-accounts/{id}`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

---

## 👥 Staff Management

### Get All Staff
**GET** `/staff`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-staff`

### Get Staff by ID
**GET** `/staff/{id}`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-staff`

### Create Staff
**POST** `/staff`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-staff`

**Request Body:**
```json
{
  "user_id": 123,  // Optional: Update existing user
  "name": "Jane Smith",
  "email": "jane@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "phone": "+1234567890",
  "provider_id": 1,
  "staff_role": "Manager",
  "status": "active",
  "address": "456 Staff St",
  "emergency_contact": "+1234567890"
}
```

### Update Staff
**PUT/PATCH** `/staff/{id}`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-staff`

### Delete Staff
**DELETE** `/staff/{id}`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-staff`

### Update Staff Status
**PATCH** `/staff/{id}/status`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-staff`

**Request Body:**
```json
{
  "status": "active|inactive|terminated|on_leave"
}
```

### Get Staff Bookings
**GET** `/staff/{id}/bookings`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-staff`

### Get Staff Dashboard
**GET** `/staff/{id}/dashboard`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-staff`

---

## 👥 Provider Staff Management

### Create Staff (Provider)
**POST** `/provider/staff`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

### Get My Staff (Provider)
**GET** `/provider/staff`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

### Get Staff Details (Provider)
**GET** `/provider/staff/{id}`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

### Update Staff (Provider)
**PUT** `/provider/staff/{id}`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

### Update Staff Status (Provider)
**PATCH** `/provider/staff/{id}/status`
**Headers:** `Authorization: Bearer {token}`
**Role:** `provider`

---

## 👤 Staff Self-Management

### Get My Profile
**GET** `/staff-profile`
**Headers:** `Authorization: Bearer {token}`
**Role:** `staff`

### Update My Profile
**PUT** `/staff-profile`
**Headers:** `Authorization: Bearer {token}`
**Role:** `staff`

### Get My Dashboard
**GET** `/staff-dashboard`
**Headers:** `Authorization: Bearer {token}`
**Role:** `staff`

### Get My Bookings
**GET** `/staff-bookings`
**Headers:** `Authorization: Bearer {token}`
**Role:** `staff`

---

## 👥 Client Management

### Get All Clients
**GET** `/clients`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-clients`

### Get Client by ID
**GET** `/clients/{id}`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-clients`

### Delete Client
**DELETE** `/clients/{id}`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-clients`

### Get Client Dashboard
**GET** `/clients/{id}/dashboard`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-clients`

### Get Client Bookings
**GET** `/clients/{id}/bookings`
**Headers:** `Authorization: Bearer {token}`
**Permissions:** `manage-clients`

---

## 👤 Client Self-Management

### Get My Profile
**GET** `/profile`
**Headers:** `Authorization: Bearer {token}`
**Role:** `client|provider`

### Update My Profile
**PUT** `/profile`
**Headers:** `Authorization: Bearer {token}`
**Role:** `client|provider`

### Get My Dashboard
**GET** `/dashboard`
**Headers:** `Authorization: Bearer {token}`
**Role:** `client|provider`

### Get My Bookings
**GET** `/bookings`
**Headers:** `Authorization: Bearer {token}`
**Role:** `client|provider`

---

## 👑 Admin Management

### Get Users by Role
**GET** `/admin/users-by-role/{roleName}`
**Headers:** `Authorization: Bearer {token}`
**Role:** `admin`
**Permissions:** `manage-users`

**Example:** `/admin/users-by-role/provider`

### Admin User Management
**GET** `/admin/users` - List all users
**POST** `/admin/users` - Create user
**GET** `/admin/users/{id}` - Get user
**PUT/PATCH** `/admin/users/{id}` - Update user
**DELETE** `/admin/users/{id}` - Delete user

---

## 🌐 Public Registration

### Register Provider
**POST** `/public/providers/register`

**Request Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "phone": "+1234567890",
  "business_name": "ABC Cleaning Services",
  "business_type": "Cleaning Services",
  "address": "123 Main St, City, State",
  "website": "https://abccleaning.com",
  "description": "Professional cleaning services",
  "emergency_contact": "+1234567890"
}
```

### Register Client
**POST** `/public/clients/register`

**Request Body:**
```json
{
  "name": "Jane Client",
  "email": "jane@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "phone": "+1234567890"
}
```

---

## 📊 Response Examples

### Success Response
```json
{
  "success": true,
  "message": "Operation completed successfully",
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com"
  }
}
```

### Error Response
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password field is required."]
  }
}
```

### Paginated Response
```json
{
  "success": true,
  "data": [
    { "id": 1, "name": "User 1" },
    { "id": 2, "name": "User 2" }
  ],
  "pagination": {
    "total": 100,
    "per_page": 15,
    "current_page": 1,
    "last_page": 7
  }
}
```

---

## 🔐 Authentication & Authorization

### Roles
- `admin` - Full system access
- `provider` - Business owner
- `staff` - Provider employee
- `client` - Service consumer

### Permissions
- `manage-users` - User management
- `manage-providers` - Provider management
- `manage-staff` - Staff management
- `manage-clients` - Client management
- `edit` - Edit permissions
- `delete` - Delete permissions

### Token Usage
Include the Bearer token in all authenticated requests:
```
Authorization: Bearer 1|abc123def456...
```

---

## 📝 File Uploads

For image uploads (user image, provider logo, profile picture), use `multipart/form-data`:

```javascript
const formData = new FormData();
formData.append('name', 'John Doe');
formData.append('email', 'john@example.com');
formData.append('image', fileInput.files[0]);

fetch('/api/v1/users', {
  method: 'POST',
  headers: {
    'Authorization': 'Bearer ' + token
  },
  body: formData
});
```

---

## 🚀 Getting Started

1. **Register** a new user via public endpoints
2. **Login** to get authentication token
3. **Use token** in Authorization header for protected endpoints
4. **Check permissions** before accessing role-specific endpoints

---

## 📞 Support

For API support or questions, please contact the development team.
