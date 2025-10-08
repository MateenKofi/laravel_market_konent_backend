# User Onboarding Flow - B2B Service Booking Platform

## Overview

The platform supports three main的用户类型 with different onboarding requirements:

1. **Clients** - Minimal onboarding for quick access
2. **Providers** - Extended business verification 
3. **Staff** - Created by providers under their organization

## 1. Client Onboarding (Minimal)

### Step-by-Step Process

```json
POST /api/v1/auth/register-client
{
    "name": "John Doe",
    "email": "john@example.com", 
    "phone": "+1234567890",
    "password": "password123",
    "password_confirmation": "password123"
}
```

### Required Fields
- **name** (string) - Full name
- **email** (string) - Unique email address
- **password** (string) - Minimum 6 characters

### Optional Fields
- **phone** (string) - Contact number
- **address** (string) - Home address
- **city/state/country** - Geolocation data

### Optional Extended Profile
If clients need additional features:
```json
POST /api/v1/clients/profile
{
    "address": "123 Main St",
    "city": "New York",
    "preferences": {
        "notifications": true,
        "language": "en"
    }
}
```

### User Role Assignment
- **Automatic**: `role = 'client'`
- **Immediate Access**: Can book services right away
- **No Verification**: Required for booking

---

## 2. Provider Onboarding (Extended Business Verification)

### Step-by-Step Process

#### Step 1: Basic Registration
```json
POST /api/v1/auth/register-provider
{
    "name": "Jane Smith", 
    "email": "jane@example.com",
    "phone": "+1234567890",
    "password": "password123"
}
```

#### Step 2: Business Information Collection
```json
POST /api/v1/providers/setup
{
    "business_name": "ABC Cleaning Services",
    "business_type": "cleaning_services",
    "registration_number": "REG123456789",
    "address": "456 Business Ave, City, State",
    "website": "https://abccleaning.com",
    "description": "Professional cleaning services for homes and offices",
    "tax_number": "TAX987654321"
}
```

#### Step 3: Document Upload (Optional)
```json
POST /api/v1/providers/documents
{
    "logo": [file upload],
    "business_license": [file upload],
    "insurance_documents": [file upload]
}
```

### Required Fields
**Basic Registration:**
- **name, email, password** - User credentials

**Business Setup:**
- **business_name** (string) - Company name
- **business_type** (enum) - Industry category
- **address** (text) - Business address

### Optional Fields
- **registration_number** (string) - Business license number
- **website** (string) - Company website
- **description** (text) - Business description
- **tax_number** (string) - Tax identification
- **bank_details** with JSON - Payment information
- **logo** (file) - Company branding

### User Role Assignment
- **Automatic**: `role = 'provider'`
- **Verification Status**: `pending` → `verified` (admin approval)
- **Service Creation**: Can add services after verification
- **Limited Access**: Cannot create bookings until verified

### Provider Verification Process
```php
// Admin approval endpoint
PATCH /api/v1/admin/providers/{provider}/verify
{
    "verification_status": "verified",
    "notes": "All documents verified successfully"
}
```

---

## 3. Staff Onboarding (Provider-Managed)

### Step-by-Step Process

#### Step 1: Provider Creates Staff Account
```json
POST /api/v1/providers/staff
{
    "name": "Mike Johnson",
    "email": "mike@abccleaning.com", 
    "phone": "+1234567890",
    "password": "staffpassword123",
    "designation": "Senior Cleaner",
    "employee_id": "EMP001",
    "salary": 3000.00,
    "hire_date": "2024-01-15",
    "emergency_contact": {
        "name": "Sarah Johnson",
        "phone": "+9876543210",
        "relationship": "spouse"
    }
}
```

### Required Fields
- **name, email, password** - Staff credentials
- **designation** (string) - Job title
- **employee_id** (string) - Unique staff ID
- **hire_date** (date) - Employment start date

### Optional Fields
- **phone** (string) - Contact number
- **salary** (decimal) - Compensation details
- **emergency_contact** with JSON - Emergency information
- **notes** (text) - Additional information

### User Role Assignment
- **Automatic**: `role = 'staff'`
- **Parent Provider**: Linked to creating provider
- **Limited Permissions**: Can only manage their own bookings
- **No Service Creation**: Cannot create/modify services

### Staff Employment Status Management
```json
PATCH /api/v1/providers/staff/{staff}
{
    "employment_status": "active", // active, inactive, terminated, on_leave
    "termination_date": null,
    "notes": "Employee onboarding completed"
}
```

---

## User Authentication Flow

### 1. User Registration
```javascript
// Role-based registration
POST /api/v1/auth/register-client   // Minimal signup
POST /api/v1/auth/register-provider // Business signup
GET  /api/v1/auth/user               // Check current user
```

### 2. Provider-Specific Flow
```javascript
// 1. Provider registers
POST /api/v1/auth/register-provider

// 2. Complete business profile
POST /api/v1/providers/setup

// 3. Wait for verification
GET /api/v1/providers/status

// 4. Create services (after verification)
POST /api/v1/providers/services

// 5. Manage staff
POST /api/v1/providers/staff
```

### 3. Client-Specific Flow
```javascript
// 1. Client registers
POST /api/v1/auth/register-client

// 2. Optional: Complete extended profile
POST /api/v1/clients/profile

// 3. Browse and book services
GET /api/v1/services
POST /api/v1/bookings
```

## Status Management

### Provider Verification States
- **pending** - Waiting for admin review
- **verified** - Approved and can operate  
- **rejected** - Application rejected

### Staff Employment States  
- **active** - Currently employed
- **inactive** - Temporarily inactive
- **terminated** - Employment ended
- **on_leave** - Not available for bookings

### User Account States
- **active** - Can use platform
- **inactive** - Suspended/disabled

## API Endpoints Summary

| Endpoint | Method | Description | Role |
|----------|---------|-------------|------|
| `/auth/register-client` | POST | Client registration | Public |
| `/auth/register-provider` | POST | Provider registration | Public |
| `/providers/setup` | POST | Complete provider profile | Provider |
| `/providers/status` | GET | Check verification status | Provider |
| `/providers/staff` | POST | Create staff member | Provider |
| `/providers/services` | POST | Add service offerings | Verified Provider |
| `/clients/profile` | POST | Extended client profile | Client |
| `/admin/providers/verify` | PATCH | Approve providers | Admin |

## Security Considerations

1. **Role-Based Access**: Each endpoint validates user roles
2. **Provider Verification**: Business verification required before service creation
3. **Staff Limitation**: Staff can only access assigned provider's data
4. **Client Autonomy**: Clients have minimal data collection
5. **Admin Controls**: Platform administrators manage verification process

This onboarding system ensures:
- **Quick Client Access**: Minimal friction for service booking
- **Business Verification**: Thorough provider validation for marketplace trust  
- **Staff Management**: Organized employee structure under providers
- **Scalable Architecture**: Easy to add features and user types
