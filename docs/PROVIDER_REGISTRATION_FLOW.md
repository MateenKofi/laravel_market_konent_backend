# Provider Registration Flow - Basic vs Extended

## Overview

The provider registration system now supports a **two-step process**:

1. **Basic Registration** - Only essential fields required
2. **Profile Update** - Add additional business information later

This allows providers to get started quickly and complete their profile over time.

---

## 🚀 API Endpoints

### 1. Basic Provider Registration
```
POST /api/v1/register-provider
```

**Required Fields Only:**
- `name` - Your full name
- `email` - Unique email address  
- `password` - Secure password (minimum 6 characters)
- `password_confirmation` - Password confirmation
- `image` - Profile image (JPEG, PNG, JPG, max 2MB)
- `business_name` - Company name
- `business_type` - Type of business
- `address` - Business address

**Optional Fields (can be added during basic registration):**
- `phone` - Contact number
- `registration_number` - Business license number
- `website` - Company website URL
- `description` - Brief business description
- `tax_number` - Tax identification number
- `logo` - Company logo image
- `bank_details` - Payment information

### 2. Provider Profile Management (Authenticated)

#### Get Profile
```
GET /api/v1/providers/profile
Authorization: Bearer {token}
```

#### Update Profile
```
PUT /api/v1/providers/profile
PATCH /api/v1/providers/profile
Authorization: Bearer {token}
```

#### Check Verification Status
```
GET /api/v1/providers/status
Authorization: Bearer {token}
```

---

## 💡 Usage Examples

### Step 1: Basic Registration (Minimal)

```bash
curl -X POST http://your-domain.com/api/v1/register-provider \
  -H "Accept: application/json" \
  -F "name=John Smith" \
  -F "email=john@abccleaning.com" \
  -F "password=securepassword123" \
  -F "password_confirmation=securepassword123" \
  -F "image=@/path/to/profile-image.jpg" \
  -F "business_name=ABC Cleaning Services" \
  -F "business_type=cleaning_services" \
  -F "address=123 Business Street, Main City, State 12345"
```

**Response:**
```json
{
  "message": "Business registration successful! Your account is pending verification.",
  "data": {
    "user": {
      "id": 1,
      "name": "John Smith",
      "email": "john@abccleaning.com",
      "role": "provider",
      "image": "http://your-domain.com/storage/users/images/filename.jpg"
    },
    "provider": {
      "id": 1,
      "business_name": "ABC Cleaning Services",
      "business_type": "cleaning_services",
      "verification_status": "pending",
      "logo": null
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

**After Login, you'll get proper roles and permissions:**
```json
{
  "data": {
    "id": 1,
    "name": "John Smith",
    "email": "john@abccleaning.com",
    "roles": [
      {
        "id": 3,
        "name": "provider",
        "permissions": [
          {"id": 1, "name": "view"},
          {"id": 2, "name": "edit"},
          {"id": 3, "name": "create"}
        ]
      }
    ]
  },
  "token": "your-auth-token",
  "permissions": ["view", "edit", "create"]
}
```

### Step 2: Login and Get Profile

```bash
# First login to get token
curl -X POST http://your-domain.com/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@abccleaning.com",
    "password": "securepassword123"
  }'
```

### Step 3: Update Profile with Additional Information

```bash
curl -X PUT http://your-domain.com/api/v1/providers/profile \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{
    "registration_number": "BL123456789012",
    "website": "https://abccleaningservices.com",
    "description": "Professional cleaning services for homes and offices. Available 7 days a week with same-day service options.",
    "tax_number": "TAX987654321",
    "bank_details": {
      "account_name": "ABC Cleaning Services LLC",
      "account_number": "1234567890",
      "routing_number": "987654321",
      "bank_name": "Business Bank"
    }
  }'
```

### Step 4: Upload Logo (Optional)

```bash
curl -X PATCH http://your-domain.com/api/v1/providers/profile \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -F "logo=@/path/to/logo.jpg"
```

### Step 5: Check Verification Status

```bash
curl -X GET http://your-domain.com/api/v1/providers/status \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

**Response:**
```json
{
  "data": {
    "verification_status": "pending",
    "verified_at": null,
    "can_add_services": false,
    "can_receive_bookings": false,
    "can_create_staff": false
  }
}
```

---

## 🔄 Registration Flow Comparison

### Before (All-at-Once Registration)
- ❌ Required ALL business information upfront
- ❌ High barrier to entry
- ❌ Users might abandon registration if they don't have all details

### After (Two-Step Registration)
- ✅ **Basic registration** with only essential fields
- ✅ **Profile completion** can be done later
- ✅ Lower barrier to entry
- ✅ Better user experience
- ✅ Users can start using the platform sooner

---

## 📋 Field Requirements

### Basic Registration (Required)
| Field | Type | Description |
|-------|------|-------------|
| `name` | string | User's full name |
| `email` | string | Unique email address |
| `password` | string | Minimum 6 characters |
| `password_confirmation` | string | Must match password |
| `image` | file | Profile image (JPEG/PNG/JPG, max 2MB) |
| `business_name` | string | Company name |
| `business_type` | string | Business category |
| `address` | string | Business address |

### Extended Profile (Optional)
| Field | Type | Description |
|-------|------|-------------|
| `phone` | string | Contact number |
| `registration_number` | string | Business license |
| `website` | string | Company website URL |
| `description` | string | Business description |
| `tax_number` | string | Tax ID number |
| `logo` | file | Company logo (JPEG/PNG/JPG, max 2MB) |
| `bank_details` | object | Payment information |

---

## 🔐 Security & Access Control

### Authentication Required
- All profile management endpoints require authentication
- Only the provider who owns the account can update their profile
- Role-based access control ensures only providers can access these endpoints

### File Upload Security
- Logo uploads are validated for file type and size
- Old logos are automatically deleted when new ones are uploaded
- Files are stored in secure public storage

---

## 🎯 Benefits

1. **Faster Onboarding** - Users can register with minimal information
2. **Better Conversion** - Lower barrier to entry increases sign-ups
3. **Flexible Completion** - Users can complete their profile when convenient
4. **Progressive Disclosure** - Information is collected gradually
5. **Better UX** - Less overwhelming registration process

---

## 🚦 Next Steps After Registration

1. **Wait for Verification** - Admin reviews and approves the provider
2. **Complete Profile** - Add remaining business information
3. **Add Services** - Create service offerings (after verification)
4. **Create Staff** - Add team members (after verification)
5. **Start Receiving Bookings** - Begin operating on the platform

This two-step approach makes it much easier for businesses to join your platform while still maintaining the necessary verification process for quality control.
