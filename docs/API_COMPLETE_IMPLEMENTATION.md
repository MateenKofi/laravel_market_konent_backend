# Service Booking API - Complete Implementation Guide

## Overview
This Service Booking Application provides comprehensive user management and booking functionality for different user types: Admin, Provider, Client, and Staff. The API follows RESTful conventions and uses Laravel Sanctum for authentication.

---

## Table of Contents
1. [Authentication](#authentication)
2. [User Management APIs](#user-management-apis)
3. [Admin APIs](#admin-apis)
4. [Provider APIs](#provider-apis)
5. [Client APIs](#client-apis)
6. [Staff APIs](#staff-apis)
7. [Response Formats](#response-formats)
8. [Error Handling](#error-handling)
9. [Authentication Headers](#authentication-headers)
10. [Testing Examples](#testing-examples)

---

## Authentication

### 1. Login
**POST** `/api/v1/login`

**Description:** Authenticate user and get access token

**Request Body:**
```json
{
    "email": "user@example.com",
    "password": "password123"
}
```

**Response (Success):**
```json
{
    "success": true,
    "message": "Login successful",
    "token": "1|abc123...",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "user@example.com",
        "role": "provider",
        "permissions": ["manage-services", "manage-bookings"]
    }
}
```

**Response (Error):**
```json
{
    "success": false,
    "message": "Invalid credentials"
}
```

### 2. Register Provider
**POST** `/api/v1/register-provider`

**Description:** Register a new provider with business information

**Request Body:**
```json
{
    "name": "John Doe",
    "email": "provider@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "+1234567890",
    "business_name": "ABC Cleaning Services",
    "business_type": "cleaning_services",
    "registration_number": "BL123456789012",
    "address": "123 Business Street, City, State 12345",
    "website": "https://abc-cleaning.com",
    "description": "Professional cleaning services",
    "tax_number": "TAX987654321"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Business registration successful! Your account is pending verification.",
    "data": {
        "user": {
            "id": 8,
            "name": "John Doe",
            "email": "provider@example.com",
            "role": "provider",
            "status": "active"
        },
        "provider": {
            "id": 1,
            "business_name": "ABC Cleaning Services",
            "business_type": "cleaning_services",
            "verification_status": "pending"
        }
    },
    "next_steps": [
        "Wait for admin verification",
        "Complete your business profile",
        "Add your services",
        "Create staff accounts"
    ]
}
```

### 3. Register Client
**POST** `/api/v1/register-client`

**Description:** Register a new client

**Request Body:**
```json
{
    "name": "Jane Doe",
    "email": "client@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "+1234567890"
}
```

### 4. Logout
**POST** `/api/v1/logout`

**Description:** Revoke current access token

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
    "success": true,
            "message": "Logged out successfully"
}
```

---

## User Management APIs

### Base URL: `/api/v1`

All user management endpoints require authentication and role-based permissions.

---

## Admin APIs

### 1. Get All Users (Admin)
**GET** `/api/v1/admin/users`

**Description:** List all users with filtering and pagination

**Headers:** 
- `Authorization: Bearer {token}`
- Requires: Admin role + manage-users permission

**Query Parameters:**
- `role` (string): Filter by user role (admin, provider, staff, client)
- `status` (string): Filter by status (active, inactive)
- `search` (string): Search by name, email, or phone
- `per_page` (number): Items per page (default: 15)
- `page` (number): Page number

**Example Request:**
```
GET /api/v1/admin/users?role=provider&status=active&search=cleaning&per_page=10
```

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "name": "John Doe",
            "email": "john@example.com",
            "phone": "+1234567890",
            "role": "provider",
            "status": "active",
            "email_verified_at": "2023-10-04T10:00:00Z",
            "created_at": "2023-10-04T10:00:00Z",
            "updated_at": "2023-10-04T10:00:00Z",
            "provider": {
                "id": 1,
                "business_name": "ABC Cleaning Services",
                "business_type": "cleaning_services",
                "verification_status": "verified",
                "is_verified": true
            },
            "profile": {
                "id": 1,
                "address": "123 Main St",
                "emergency_contact": "+9876543210"
            },
            "permissions": ["manage-services", "manage-bookings"]
        }
    ],
    "pagination": {
        "total": 25,
        "per_page": 10,
        "current_page": 1,
        "last_page": 3
    }
}
```

### 2. Create User (Admin)
**POST** `/api/v1/admin/users`

**Description:** Create any type of user

**Request Body (Provider):**
```json
{
    "name": "Alex Provider",
    "email": "alex@example.com",
    "phone": "+1234567890",
    "role": "provider",
    "password": "password123",
    "password_confirmation": "password123",
    "status": "active",
    
    "business_name": "XYZ Services",
    "business_type": "plumbing",
    "registration_number": "REG123456",
    "address": "456 Service Ave",
    "website": "https://xyz-services.com",
    "description": "Professional plumbing services",
    
    "address": "456 Personal Ave",
    "emergency_contact": "+9876543210"
}
```

**Response:**
```json
{
    "success": true,
    "message": "User created successfully",
    "data": {
        "id": 9,
        "name": "Alex Provider",
        "email": "alex@example.com",
        "role": "provider",
        "status": "active",
        "provider": {
            "id": 5,
            "business_name": "XYZ Services",
            "business_type": "plumbing",
            "verification_status": "pending"
        }
    }
}
```

**Request Body (Staff):**
```json
{
    "name": "Sarah Staff",
    "email": "sarah@example.com",
    "phone": "+1234567890",
    "role": "staff",
    "password": "password123",
    "password_confirmation": "password123",
    
    "provider_id": 1,
    "staff_role": "senior_cleaner",
    "status": "active",
    
    "address": "789 Staff St",
    "emergency_contact": "+9876543210"
}
```

### 3. Get User Details (Admin)
**GET** `/api/v1/admin/users/{user}`

**Description:** Get detailed information about a specific user

**Response:**
```json
{
    "success": true,
    "data": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "role": "provider",
        "status": "active",
        "profile": {
            "id": 1,
            "address": "123 Main St",
            "emergency_contact": "+9876543210"
        },
        "provider": {
            "id": 1,
            "business_name": "ABC Cleaning Services",
            "business_type": "cleaning_services",
            "verification_status": "verified",
            "services": [...],
            "staff": [...],
            "bank_accounts": [...]
        },
        "bookings": [...],
        "reviews": [...],
        "payments": [...],
        "permissions": ["manage-services", "manage-bookings"]
    }
}
```

### 4. Update User (Admin)
**PUT** `/api/v1/admin/users/{user}`

**Description:** Update any user information

**Request Body:**
```json
{
    "name": "John Updated",
    "email": "john.updated@example.com",
    "phone": "+1234567891",
    "role": "provider",
    "status": "inactive",
    "address": "Updated Address",
    "emergency_contact": "+9876543211"
}
```

### 5. Deactivate User (Admin)
**DELETE** `/api/v1/admin/users/{user}`

**Description:** Soft delete user by deactivating

**Response:**
```json
{
    "success": true,
    "message": "User deactivated successfully"
}
```

### 6. Get Users by Role (Admin)
**GET** `/api/v1/admin/users-by-role/{role}`

**Description:** Get all users of a specific role

**Roles Available:** admin, provider, staff, client

**Response:** Array of users with role-specific resource formatting

---

## Provider APIs

### 1. List All Providers (Admin)
**GET** `/api/v1/providers`

**Description:** List all providers with filtering

**Query Parameters:**
- `verification_status` (string): pending, verified, rejected
- `business_type` (string): Filter by business type
- `search` (string): Search providers

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "user_id": 8,
            "business_name": "ABC Cleaning Services",
            "business_type": "cleaning_services",
            "registration_number": "BL123456789012",
            "address": "123 Business Street",
            "website": "https://abc-cleaning.com",
            "description": "Professional cleaning services",
            "tax_number": "TAX987654321",
            "verification_status": "verified",
            "verified_at": null,
            "is_verified": true,
            "user": {
                "id": 8,
                "name": "John Doe",
                "email": "provider@example.com",
                "role": "provider"
            },
            "services": [...],
            "staff": [...],
            "bank_accounts": [...]
        }
    ],
    "pagination": {...}
}
```

### 2. Verify Provider (Admin)
**PATCH** `/api/v1/providers/{provider}/verify`

**Request Body:**
```json
{
    "verification_status": "verified",
    "notes": "All documents verified successfully"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Provider verified successfully"
}
```

### 3. Provider Dashboard (Admin)
**GET** `/api/v1/providers/{provider}/dashboard`

**Response:**
```json
{
    "success": true,
    "data": {
        "total_bookings": 150,
        "pending_bookings": 25,
        "completed_bookings": 120,
        "total_revenue": 45000.00,
        "total_services": 12,
        "active_staff": 8
    }
}
```

### 4. Provider Self-Management

#### Get Own Profile
**GET** `/api/v1/my-provider`

**Headers:** `Authorization: Bearer {provider_token}`

**Response:**
```json
{
    "success": true,
    "data": {
        "id": 1,
        "business_name": "ABC Cleaning Services",
        "business_type": "cleaning_services",
        "verification_status": "verified",
        "user": {
            "id": 8,
            "name": "John Doe"
        },
        "services": [...],
        "staff": [...],
        "bank_accounts": [...]
    }
}
```

#### Update Own Profile
**PUT** `/api/v1/my-provider`

**Request Body:**
```json
{
    "business_name": "ABC Advanced Cleaning",
    "website": "https://abc-advanced.com",
    "description": "Updated service description"
}
```

#### Provider Dashboard
**GET** `/api/v1/my-provider/dashboard`

**Response:** Same as admin dashboard but for current provider

#### Get Own Staff
**GET** `/api/v1/my-provider/staff`

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "provider_id": 1,
            "user_id": 10,
            "role": "senior_cleaner",
            "status": "active",
            "user": {
                "id": 10,
                "name": "Staff Member",
                "email": "staff@example.com"
            },
            "is_active": true
        }
    ]
}
```

---

## Client APIs

### 1. List All Clients (Admin)
**GET** `/api/v1/clients`

**Description:** List all clients with filtering

**Query Parameters:**
- `status` (string): active, inactive
- `search` (string): Search clients

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 2,
            "name": "Jane Doe",
            "email": "client@example.com",
            "phone": "+1234567890",
            "status": "active",
            "profile": {
                "id": 2,
                "address": "456 Client Ave",
                "emergency_contact": "+9876543210"
            },
            "bookings": [...],
            "reviews": [...],
            "payments": [...],
            "total_spent": 1250.00,
            "total_bookings": 8
        }
    ],
    "pagination": {...}
}
```

### 2. Client Details (Admin)
**GET** `/api/v1/clients/{client}`

**Response:** Full client details with booking history, reviews, and payments

### 3. Client Dashboard (Admin)
**GET** `/api/v1/clients/{client}/dashboard`

**Response:**
```json
{
    "success": true,
    "data": {
        "total_bookings": 15,
        "upcoming_bookings": 3,
        "completed_bookings": 12,
        "cancelled_bookings": 1,
        "total_reviews": 5,
        "total_spent": 1250.00
    }
}
```

### 4. Client Booking History (Admin)
**GET** `/api/v1/clients/{client}/bookings`

**Query Parameters:**
- `status` (string): pending, confirmed, completed, cancelled
- `from_date` (date): Start date filter
- `to_date` (date): End date filter

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "client_id": 2,
            "provider_id": 1,
            "service_id": 3,
            "status": "completed",
            "scheduled_date": "2023-10-15",
            "start_time": "09:00:00",
            "end_time": "12:00:00",
            "payment_status": "paid"
        }
    ],
    "pagination": {...}
}
```

### 5. Client Self-Management

#### Get Own Profile
**GET** `/api/v1/my-profile`

**Headers:** `Authorization: Bearer {client_token}`

**Response:** Client resource without sensitive permissions data

#### Update Own Profile
**PUT** `/api/v1/my-profile`

**Request Body:**
```json
{
    "name": "Jane Updated",
    "phone": "+1234567891",
    "address": "Updated Address",
    "emergency_contact": "+9876543211"
}
```

#### Personal Dashboard
**GET** `/api/v1/my-dashboard`

**Response:** Same as admin dashboard but for current client

#### Booking History
**GET** `/api/v1/my-bookings`

**Response:** Client's own booking history with service and provider details

---

## Staff APIs

### 1. List All Staff (Admin)
**GET** `/api/v1/staff`

**Description:** List all staff members with filtering

**Query Parameters:**
- `provider_id` (number): Filter by provider
- `status` (string): active, inactive, terminated, on_leave
- `role` (string): Filter by staff role
- `search` (string): Search staff

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "provider_id": 1,
            "user_id": 10,
            "role": "senior_cleaner",
            "status": "active",
            "user": {
                "id": 10,
                "name": "Staff Member",
                "email": "staff@example.com",
                "phone": "+1234567890"
            },
            "provider": {
                "id": 1,
                "business_name": "ABC Cleaning Services"
            },
            "availability": [...],
            "is_active": true
        }
    ],
    "pagination": {...}
}
```

### 2. Create Staff Member (Admin)
**POST** `/api/v1/staff`

**Request Body:**
```json
{
    "name": "Sarah Staff",
    "email": "sarah@example.com",
    "phone": "+1234567890",
    "password": "password123",
    "password_confirmation": "password123",
    
    "provider_id": 1,
    "staff_role": "junior_cleaner",
    "status": "active",
    
    "address": "789 Staff St",
    "emergency_contact": "+9876543210"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Staff member created successfully",
    "data": {
        "id": 2,
        "provider_id": 1,
        "user_id": 11,
        "role": "junior_cleaner",
        "status": "active",
        "user": {
            "id": 11,
            "name": "Sarah Staff",
            "email": "sarah@example.com",
            "role": "staff"
        },
        "is_active": true
    }
}
```

### 3. Update Staff Status (Admin)
**PATCH** `/api/v1/staff/{staff}/status`

**Request Body:**
```json
{
    "status": "inactive"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Staff status updated to inactive",
    "data": {...}
}
```

### 4. Staff Bookings (Admin)
**GET** `/api/v1/staff/{staff}/bookings`

**Query Parameters:**
- `from_date` (date): Start date filter
- `to_date` (date): End date filter
- `status` (string): Booking status filter

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "client_id": 2,
            "provider_id": 1,
            "service_id": 3,
            "status": "completed",
            "scheduled_date": "2023-10-15",
            "start_time": "09:00:00",
            "end_time": "12:00:00",
            "payment_status": "paid"
        }
    ],
    "pagination": {...}
}
```

### 5. Staff Dashboard (Admin)
**GET** `/api/v1/staff/{staff}/dashboard`

**Response:**
```json
{
    "success": true,
    "data": {
        "total_bookings": 45,
        "upcoming_bookings": 5,
        "completed_bookings": 38,
        "monthly_bookings": 12
    }
}
```

### 6. Provider Staff Management

#### Create Staff Member
**POST** `/api/v1/my-provider/staff`

**Request Body:** Same as admin staff creation

#### List Provider's Staff
**GET** `/api/v1/my-provider/staff`

**Response:** Staff list for current provider

#### Staff Details
**GET** `/api/v1/my-provider/staff/{staff}`

**Response:** Individual staff member details

#### Update Staff
**PUT** `/api/v1/my-provider/staff/{staff}`

**Request Body:**
```json
{
    "role": "senior_cleaner",
    "phone": "+1234567891"
}
```

#### Update Staff Status
**PATCH** `/api/v1/my-provider/staff/{staff}/status`

**Request Body:**
```json
{
    "status": "on_leave"
}
```

### 7. Staff Self-Management

#### Get Own Profile
**GET** `/api/v1/my-staff-profile`

**Headers:** `Authorization: Bearer {staff_token}`

**Response:**
```json
{
    "success": true,
    "data": {
        "id": 1,
        "provider_id": 1,
        "user_id": 10,
        "role": "senior_cleaner",
        "status": "active",
        "user": {
            "id": 10,
            "name": "Staff Member",
            "email": "staff@example.com"
        },
        "provider": {
            "id": 1,
            "business_name": "ABC Cleaning Services"
        },
        "availability": [...],
        "is_active": true
    }
}
```

#### Update Own Profile
**PUT** `/api/v1/my-staff-profile`

**Request Body:**
```json
{
    "name": "Updated Staff Name",
    "phone": "+1234567891",
    "address": "Updated Address"
}
```

#### Staff Dashboard
**GET** `/api/v1/my-staff-dashboard`

**Response:** Same as admin dashboard but for current staff member

#### Own Bookings
**GET** `/api/v1/my-staff-bookings`

**Response:** Current staff member's assigned bookings

---

## Response Formats

### Success Response Format
```json
{
    "success": true,
    "message": "Operation successful message",
    "data": {...}, // Single object or array
    "pagination": { // Only for paginated responses
        "total": 100,
        "per_page": 15,
        "current_page": 1,
        "last_page": 7
    }
}
```

### Error Response Format
```json
{
    "success": false,
    "message": "Error message",
    "errors": { // Validation errors
        "field1": ["Error message 1", "Error message 2"],
        "field2": ["Error message"]
    }
}
```

---

## Error Handling

### Common HTTP Status Codes
- `200 OK` - Successful GET, PUT, PATCH requests
- `201 Created` - Successful POST requests
- `400 Bad Request` - Invalid request data
- `401 Unauthorized` - Invalid or missing token
- `403 Forbidden` - Insufficient permissions
- `404 Not Found` - Resource not found
- `422 Unprocessable Entity` - Validation errors
- `500 Internal Server Error` - Server error

### Authentication Errors
```json
{
    "message": "Unauthenticated."
}
```

### Permission Errors
```json
{
    "success": false,
    "message": "This action is unauthorized."
}
```

### Validation Errors
```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "email": ["The email field is required."],
        "password": ["The password must be at least 8 characters."]
    }
}
```

---

## Authentication Headers

All protected endpoints require the Authorization header:

```
Authorization: Bearer 1|abc123def456ghi789...
```

---

## Testing Examples

### 1. Complete Provider Registration Flow
```bash
# 1. Register Provider
curl -X POST http://localhost:8000/api/v1/register-provider \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Provider",
    "email": "john@provider.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "+1234567890",
    "business_name": "John Cleaning Co",
    "business_type": "cleaning_services",
    "address": "123 Main St",
    "description": "Professional cleaning services"
  }'

# 2. Login as Admin to verify
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@example.com",
    "password": "admin123"
  }'

# 3. Verify Provider (use token from step 2)
curl -X PATCH http://localhost:8000/api/v1/providers/1/verify \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "verification_status": "verified"
  }'
```

### 2. Create Staff Member
```bash
curl -X POST http://localhost:8000/api/v1/staff \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Sarah Staff",
    "email": "sarah@staff.com",
    "phone": "+1234567890",
    "password": "password123",
    "password_confirmation": "password123",
    "provider_id": 1,
    "staff_role": "senior_cleaner"
  }'
```

### 3. Get Provider Dashboard
```bash
curl -X GET http://localhost:8000/api/v1/providers/1/dashboard \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN"
```

### 4. Update User Profile
```bash
curl -X PUT http://localhost:8000/api/v1/my-profile \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Updated Name",
    "phone": "+1234567891"
  }'
```

---

## Environment Variables

Make sure these are configured in your `.env` file:

```env
APP_URL=http://localhost:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=service_booking_app
DB_USERNAME=root
DB_PASSWORD=

SANCTUM_STATEFUL_DOMAINS=localhost:3000,localhost:3001
```

---

## Rate Limiting

The API implements rate limiting:
- Authentication endpoints: 60 requests per minute per IP
- API endpoints: 1000 requests per minute per user (when authenticated)

---

## Security Features

1. **Password Hashing** - All passwords are hashed using Laravel's Hash facade
2. **Token Expiration** - Sanctum tokens can be configured with expiration
3. **CORS Protection** - Configured for frontend domains
4. **Input Validation** - All inputs are validated using Request classes
5. **Role-Based Access** - Spatie permissions for granular access control
6. **Soft Deletes** - Users are deactivated rather than deleted

---

This API documentation covers the complete implementation of the Service Booking Application's user management system. All endpoints are production-ready and include proper error handling, validation, and security measures.
