# Provider Self-Service API Endpoints

## Overview
After a provider registers using `/api/v1/register-provider`, they can use these endpoints to manage their profile and bank account information.

---

## 🔐 Authentication Required
All endpoints require authentication with a provider token:
```
Authorization: Bearer {provider_token}
```

---

## 📋 Provider Profile Management

### 1. Get Provider Profile
**GET** `/api/v1/my-provider`

**Description:** Get the current provider's complete profile information

**Response:**
```json
{
    "success": true,
    "data": {
        "id": 1,
        "user_id": 8,
        "business_name": "ABC Cleaning Services",
        "business_type": "cleaning_services",
        "registration_number": "BL123456789012",
        "address": "123 Business Street",
        "website": "https://abc-cleaning.com",
        "description": "Professional cleaning services",
        "tax_number": "TAX987654321",
        "verification_status": "pending",
        "verified_at": null,
        "is_verified": false,
        "user": {
            "id": 8,
            "name": "John Doe",
            "email": "provider@example.com",
            "role": "provider",
            "status": "active"
        },
        "bank_accounts": [
            {
                "id": 1,
                "account_name": "ABC Cleaning Services",
                "account_number": "****1234",
                "bank_name": "First National Bank"
            }
        ]
    }
}
```

### 2. Update Provider Profile
**PUT** `/api/v1/my-provider`

**Description:** Update provider's profile information (user info, business info, and profile)

**Request Body:**
```json
{
    "name": "John Updated",
    "email": "john.updated@example.com",
    "phone": "+1234567891",
    "password": "newpassword123",
    "password_confirmation": "newpassword123",
    
    "business_name": "ABC Advanced Cleaning",
    "business_type": "premium_cleaning",
    "website": "https://abc-advanced.com",
    "description": "Updated service description",
    "tax_number": "TAX987654321-UPDATED",
    
    "address": "Updated Business Address",
    "emergency_contact": "+9876543211"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Profile updated successfully",
    "data": {
        "id": 1,
        "business_name": "ABC Advanced Cleaning",
        "business_type": "premium_cleaning",
        "website": "https://abc-advanced.com",
        "description": "Updated service description",
        "user": {
            "id": 8,
            "name": "John Updated",
            "email": "john.updated@example.com",
            "phone": "+1234567891"
        },
        "profile": {
            "id": 1,
            "address": "Updated Business Address",
            "emergency_contact": "+9876543211"
        }
    }
}
```

---

## 🏦 Bank Account Management

### 1. Add Bank Account
**POST** `/api/v1/my-provider/bank-accounts`

**Description:** Add a new bank account for payouts

**Request Body:**
```json
{
    "account_name": "ABC Cleaning Services",
    "account_number": "1234567890",
    "routing_number": "021000021",
    "bank_name": "First National Bank"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Bank account added successfully",
    "data": {
        "id": 1,
        "account_name": "ABC Cleaning Services",
        "account_number": "****7890",
        "bank_name": "First National Bank"
    }
}
```

### 2. Get All Bank Accounts
**GET** `/api/v1/my-provider/bank-accounts`

**Description:** Get all bank accounts for the provider

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "account_name": "ABC Cleaning Services",
            "account_number": "****7890",
            "bank_name": "First National Bank"
        },
        {
            "id": 2,
            "account_name": "ABC Cleaning Services - Savings",
            "account_number": "****5678",
            "bank_name": "First National Bank"
        }
    ]
}
```

### 3. Update Bank Account
**PUT** `/api/v1/my-provider/bank-accounts/{bankAccount}`

**Description:** Update specific bank account information

**Request Body:**
```json
{
    "account_name": "ABC Cleaning Services - Updated",
    "bank_name": "Updated Bank Name"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Bank account updated successfully",
    "data": {
        "id": 1,
        "account_name": "ABC Cleaning Services - Updated",
        "account_number": "****7890",
        "bank_name": "Updated Bank Name"
    }
}
```

### 4. Delete Bank Account
**DELETE** `/api/v1/my-provider/bank-accounts/{bankAccount}`

**Description:** Delete a bank account

**Response:**
```json
{
    "success": true,
    "message": "Bank account deleted successfully"
}
```

---

## 🔄 Complete Provider Registration Flow

### Step 1: Initial Registration
```bash
curl -X POST http://localhost:8000/api/v1/register-provider \
  -H "Content-Type: application/json" \
  -d '{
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
  }'
```

**Response:**
```json
{
    "message": "Business registration successful! Your account is pending verification.",
    "data": {
        "user": {
            "id": 8,
            "name": "John Doe",
            "email": "provider@example.com",
            "role": "provider"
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

### Step 2: Login to Get Token
```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "provider@example.com",
    "password": "password123"
  }'
```

**Response:**
```json
{
    "success": true,
    "message": "Login successful",
    "token": "1|abc123def456ghi789...",
    "user": {
        "id": 8,
        "name": "John Doe",
        "email": "provider@example.com",
        "role": "provider"
    }
}
```

### Step 3: Add Bank Account
```bash
curl -X POST http://localhost:8000/api/v1/my-provider/bank-accounts \
  -H "Authorization: Bearer 1|abc123def456ghi789..." \
  -H "Content-Type: application/json" \
  -d '{
    "account_name": "ABC Cleaning Services",
    "account_number": "1234567890",
    "routing_number": "021000021",
    "bank_name": "First National Bank"
  }'
```

### Step 4: Update Profile Information
```bash
curl -X PUT http://localhost:8000/api/v1/my-provider \
  -H "Authorization: Bearer 1|abc123def456ghi789..." \
  -H "Content-Type: application/json" \
  -d '{
    "website": "https://abc-cleaning-updated.com",
    "description": "Professional cleaning services with eco-friendly products",
    "emergency_contact": "+9876543210"
  }'
```

### Step 5: Get Complete Profile
```bash
curl -X GET http://localhost:8000/api/v1/my-provider \
  -H "Authorization: Bearer 1|abc123def456ghi789..."
```

---

## 🔒 Security Features

### Authorization Checks
- ✅ **Provider Role Required** - Only users with `provider` role can access
- ✅ **Own Profile Only** - Providers can only manage their own profile
- ✅ **Bank Account Ownership** - Providers can only manage their own bank accounts

### Data Protection
- ✅ **Password Hashing** - Passwords are hashed using Laravel's Hash facade
- ✅ **Account Number Masking** - Bank account numbers are masked in responses
- ✅ **Input Validation** - All inputs are validated using Request classes

### Error Handling
- ✅ **404 Errors** - When provider profile not found
- ✅ **422 Errors** - When validation fails
- ✅ **401 Errors** - When authentication fails
- ✅ **403 Errors** - When authorization fails

---

## 📊 Database Impact

### Tables Updated:
- **users** - User information (name, email, phone, password)
- **providers** - Business information (business_name, website, description, etc.)
- **profiles** - Extended profile (address, emergency_contact)
- **provider_bank_accounts** - Bank account details

### Relationships Maintained:
- **User → Provider** (1:1)
- **User → Profile** (1:1)
- **Provider → Bank Accounts** (1:N)

---

## 🎯 Use Cases

### 1. Complete Profile Setup
After registration, providers can:
- Add bank account for payouts
- Update business description
- Add emergency contact
- Update website URL

### 2. Profile Maintenance
Providers can regularly:
- Update contact information
- Change business details
- Add/remove bank accounts
- Update service descriptions

### 3. Account Management
Providers can:
- Change password
- Update email address
- Modify business information
- Manage multiple bank accounts

This comprehensive self-service system allows providers to manage their complete profile without admin intervention! 🚀
