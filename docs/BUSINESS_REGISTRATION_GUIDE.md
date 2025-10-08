# 🏢 Business Registration Guide

## 📋 How to Register Your Business

Now that your B2B service booking platform is set up, here's how business owners can register their companies and start offering services.

## 🚀 API Endpoints

### Business Registration Endpoint
```
POST /api/v1/register-provider
```

### Client Registration Endpoint  
```
POST /api/v1/register-client
```

---

## 📝 Business Registration Process

### Step 1: Basic Registration Data

**Required Fields:**
- `name` - Your full name
- `email` - Unique email address
- `password` - Secure password (minimum 6 characters)
- `password_confirmation` - Password confirmation

**Business Information Required:**
- `business_name` - Company name
- `business_type` - Type of business (cleaning, healthcare, etc.)
- `address` - Business address

**Optional Fields:**
- `phone` - Contact number
- `registration_number` - Business license/registration number
- `website` - Company website URL
- `description` - Brief business description
- `tax_number` - Tax identification number
- `logo` - Company logo image (JPEG, PNG, JPG, max 2MB)
- `bank_details` - Payment information (JSON object)

---

## 💡 Example Request

### Complete Business Registration

```bash
curl -X POST http://your-domain.com/api/v1/register-provider \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "John Smith",
    "email": "john@abccleaning.com",
    "password": "securepassword123",
    "password_confirmation": "securepassword123",
    "phone": "+1234567890",
    "business_name": "ABC Cleaning Services",
    "business_type": "cleaning_services",
    "registration_number": "BL123456789012",
    "address": "123 Business Street, Main City, State 12345",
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

### Minimal Registration (Required Fields Only)

```bash
curl -X POST http://your-domain.com/api/v1/register-provider \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Jane Doe",
    "email": "jane@mybusiness.com",
    "password": "password123",
    "password_confirmation": "password123",
    "business_name": "Jane Doe Services",
    "business_type": "consulting",
    "address": "456 Service Avenue, Service City, SC 67890"
  }'
```

---

## ✅ Success Response

```json
{
  "message": "Business registration successful! Your account is pending verification.",
  "data": {
    "user": {
      "id": 5,
      "name": "John Smith",
      "email": "john@abccleaning.com",
      "role": "provider"
    },
    "provider": {
      "id": 3,
      "business_name": "ABC Cleaning Services",
      "business_type": "cleaning_services",
      "verification_status": "pending",
      "logo": "http://your-domain.com/storage/providers/logos/abc_logo.jpg"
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

---

## ⚠️ Validation Rules

### User Information
- ✅ `name`: Required, max 255 characters
- ✅ `email`: Required, valid email format, must be unique
- ✅ `password`: Required, minimum 6 characters, must match confirmation
- ✅ `phone`: Optional, max 20 characters

### Business Information
- ✅ `business_name`: Required, max 255 characters
- ✅ `business_type`: Required, max 100 characters
- ✅ `address`: Required, max 500 characters
- ✅ `website`: Optional, must be valid URL
- ✅ `registration_number`: Optional, max 100 characters
- ✅ `description`: Optional, max 1000 characters
- ✅ `tax_number`: Optional, max 100 characters

### File Uploads
- ✅ `logo`: Optional, must be image (JPEG, PNG, JPG), max 2MB

---

## 🎯 Business Types You Can Use

### Common Service Categories:
- `cleaning_services` - Home/office cleaning
- `healthcare` - Medical services
- `beauty_wellness` - Salon/spa services
- `home_repair` - Maintenance and repairs
- `consulting` - Business consulting
- `technology` - IT services
- `transportation` - Delivery/logistics
- `education` - Tutoring/training
- `legal` - Legal services
- `finance` - Financial services

---

## 📋 Registration Status Tracking

### Verification Flow:
1. **Registration** → `verification_status: "pending"`
2. **Admin Review** → Manual verification process
3. **Approval** → `verification_status: "verified"`
4. **Action Required** → `verification_status: "rejected"`

### What Happens After Registration:

#### Immediate (Pending Verification):
- ✅ User account created with `role: "provider"`
- ✅ Provider profile created
- ❌ Cannot add services yet
- ❌ Cannot create bookings
- ❌ Cannot hire staff

#### After Verification:
- ✅ Can add service offerings
- ✅ Can create staff accounts
- ✅ Can receive bookings
- ✅ Full platform access

---

## 🔧 Testing Registration

### Test Current Registration:

1. **Check if registration works:**
```bash
# Run this in your terminal or Postman
curl -X POST http://127.0.0.1:8000/api/v1/register-provider \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Test Business Owner",
    "email": "test@testbusiness.com",
    "password": "password123",
    "password_confirmation": "password123",
    "business_name": "Test Cleaning Co",
    "business_type": "cleaning_services",
    "address": "123 Test Street, Test City, TC 12345"
  }'
```

2. **Verify in database:**
```sql
SELECT u.name, u.email, u.role, p.business_name, p.verification_status 
FROM users u 
JOIN providers p ON u.id = p.user_id 
WHERE u.role = 'provider';
```

---

## 📱 Frontend Integration Example

### JavaScript/Axios Example:
```javascript
const registerBusiness = async (businessData) => {
  try {
    const response = await axios.post('/api/v1/register-provider', {
      name: businessData.name,
      email: businessData.email,
      password: businessData.password,
      password_confirmation: businessData.password_confirmation,
      phone: businessData.phone,
      business_name: businessData.businessName,
      business_type: businessData.businessType,
      registration_number: businessData.registrationNumber,
      address: businessData.address,
      website: businessData.website,
      description: businessData.description,
      tax_number: businessData.taxNumber,
      logo: businessData.logo, // File object
      bank_details: businessData.bankDetails
    });
    
    console.log('Registration successful:', response.data);
    alert('Registration successful! Please wait for verification.');
    
  } catch (error) {
    console.error('Registration failed:', error.response.data);
    alert('Registration failed: ' + error.response.data.message);
  }
};
```

### React Form Example:
```jsx
import React, { useState } from 'react';
import axios from 'axios';

function BusinessRegistrationForm() {
  const [formData, setFormData] = useState({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    business_name: '',
    business_type: '',
    address: ''
  });

  const handleSubmit = async (e) => {
    e.preventDefault();
    try {
      const response = await axios.post('/api/v1/register-provider', formData);
      alert('Registration successful!');
    } catch (error) {
      alert('Registration failed: ' + error.response.data.message);
    }
  };

  return (
    <form onSubmit={handleSubmit}>
      <input
        type="text"
        name="name"
        placeholder="Your Full Name"
        value={formData.name}
        onChange={(e) => setFormData({...formData, name: e.target.value})}
        required
      />
      <input
        type="email"
        name="email"
        placeholder="Email Address"
        value={formData.email}
        onChange={(e) => setFormData({...formData, email: e.target.value})}
        required
      />
      <input
        type="password"
        name="password"
        placeholder="Password"
        value={formData.password}
        onChange={(e) => setFormData({...formData, password: e.target.value})}
        required
      />
      <input
        type="password"
        name="password_confirmation"
        placeholder="Confirm Password"
        value={formData.password_confirmation}
        onChange={(e) => setFormData({...formData, password_confirmation: e.target.value})}
        required
      />
      <input
        type="text"
        name="business_name"
        placeholder="Business Name"
        value={formData.business_name}
        changing={(e) => setFormData({...formData, business_name: e.target.value})}
        required
      />
      <select
        name="business_type"
        value={formData.business_type}
        onChange={(e) => setFormData({...formData, business_type: e.target.value})}
        required
      >
        <option value="">Select Business Type</option>
        <option value="cleaning_services">Cleaning Services</option>
        <option value="healthcare">Healthcare</option>
        <option value="consulting">Consulting</option>
        {/* Add more options */}
      </select>
      <textarea
        name="address"
        placeholder="Business Address"
        value={formData.address}
        onChange={(e) => setFormData({...formData, address: e.target.value})}
        required
      />
      <button type="submit">Register My Business</button>
    </form>
  );
}
```

---

## 🔍 Troubleshooting

### Common Issues:

1. **Email Already Registered**
   - Error: `This email is already registered`
   - Solution: Use a different email address

2. **Password Confirmation Mismatch**
   - Error: `Password confirmation does not match`
   - Solution: Ensure both password fields match

3. **Missing Required Fields**
   - Error: `Business name is required`
   - Solution: Fill in all required fields

4. **Invalid File Upload**
   - Error: `Logo must be a JPEG, PNG, or JPG file`
   - Solution: Upload supported image formats only

5. **URL Invalid**
   - Error: `Please enter a valid website URL`
   - Solution: Use proper URL format (http:// or https://)

---

## ✅ Ready to Register!

Your business registration system is fully functional. Businesses can now:

1. ✅ Register with comprehensive business information
2. ✅ Upload company logos
3. ✅ Provide banking details for payments
4. ✅ Enter tax and registration information
5. ✅ Get immediate feedback on registration status
6. ✅ Track verification progress

**Next Steps After Registration:**
- Wait for admin verification
- Complete business profile
- Add service offerings
- Create staff accounts
- Start receiving bookings!

Your B2B platform is ready for business registrations! 🚀
