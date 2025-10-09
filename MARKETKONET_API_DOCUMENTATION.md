# MarketKonet API Documentation

## 🏢 **Project Overview**

MarketKonet is a comprehensive Laravel-based backend API designed for managing bookings, users, clients, payments, and service providers. The system supports web and mobile clients with role-based authentication and authorization.

### **Core Features**
- **Multi-role User Management**: Super Admin, Admin, Provider, Staff, Client
- **Service Booking System**: Complete booking lifecycle management
- **Payment Processing**: Multiple payment gateway support
- **Provider Management**: Business profiles, services, staff management
- **Client Management**: Booking history, preferences, reviews
- **Role-based Access Control**: Secure API endpoints with proper permissions

---

## 🏗️ **Architecture & Structure**

### **Framework & Technology Stack**
- **Backend**: Laravel 10+
- **Database**: MySQL with Eloquent ORM
- **Authentication**: Laravel Sanctum (Token-based)
- **Authorization**: Spatie Laravel Permission (Roles & Permissions)
- **API Design**: RESTful principles with consistent versioning

### **Project Structure**
```
app/
├── Models/                    # Eloquent Models
├── Http/
│   ├── Controllers/Api/v1/   # API Controllers
│   ├── Requests/v1/          # Form Request Validation
│   └── Resources/v1/         # API Resource Transformers
├── Services/v1/              # Business Logic Services
├── Filters/v1/               # Query Filters
├── Traits/v1/                # Reusable Traits
└── Enums/                    # Application Enums

database/
├── migrations/               # Database Schema
└── seeders/                  # Test Data Seeders

routes/
└── api/                     # API Route Definitions
    ├── auth.php             # Authentication Routes
    ├── admin.php            # Admin-only Routes
    ├── provider.php         # Provider Routes
    ├── staff.php            # Staff Routes
    └── client.php           # Client Routes
```

---

## 🗄️ **Database Schema**

### **Core Entities**

#### **Users Table**
- Primary user authentication and basic information
- Supports multiple roles: `client`, `provider`, `staff`, `admin`
- Status management: `active`, `inactive`

#### **Clients Table** *(New Implementation)*
- Dedicated client-specific data and analytics
- Tracks booking history, spending, and preferences
- Connected to users table via `user_id`

#### **Providers Table**
- Business information and verification status
- Logo upload support and tax information
- Connected to users table via `user_id`

#### **Staff Table**
- Staff member details and availability
- Linked to providers for business operations
- Connected to users table via `user_id`

#### **Bookings Table**
- Complete booking lifecycle management
- Service and client relationships
- Status tracking: `pending`, `confirmed`, `cancelled`, `rescheduled`

#### **Payments Table**
- Payment processing and transaction tracking
- Multiple payment gateway support
- Linked to bookings for financial tracking

---

## 🔐 **Authentication & Authorization**

### **Authentication Flow**
1. **Login**: `POST /api/v1/login`
   - Returns authentication token
   - Validates user credentials
   - Assigns appropriate roles

2. **Registration**: Multiple endpoints for different user types
   - `POST /api/v1/register/provider` - Provider registration
   - `POST /api/v1/register/staff` - Staff registration
   - `POST /api/v1/register/client` - Client registration
   - `POST /api/v1/register/admin` - Admin registration (public)

3. **Logout**: `POST /api/v1/logout`
   - Requires authentication token
   - Invalidates current session

### **Role-Based Access Control**

#### **Roles Hierarchy**
- **Super Admin**: Full system access, user management
- **Admin**: User management, system oversight
- **Provider**: Business management, staff oversight
- **Staff**: Service delivery, booking management
- **Client**: Booking services, profile management

#### **Middleware Implementation**
- `auth:sanctum` - Token authentication
- `role:admin|super_admin` - Admin access
- `role:provider|admin|super_admin` - Provider access
- `role:staff|admin|super_admin` - Staff access
- `role:client|admin|super_admin` - Client access

---

## 📡 **API Endpoints**

### **🔑 Authentication Endpoints**

#### **Login**
```http
POST /api/v1/login
Content-Type: application/json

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
            "role": "client"
        },
        "token": "1|abcdef123456..."
    }
}
```

#### **Register Provider**
```http
POST /api/v1/register/provider
Content-Type: application/json

{
    "name": "Business Owner",
    "email": "provider@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "+1234567890",
    "business_name": "My Business",
    "business_type": "Service Provider",
    "tax_number": "TAX123456",
    "logo": "base64_encoded_image_or_file_upload",
    "address":"address",
    "description":"description"
}
```

#### **Register Client**
```http
POST /api/v1/register/client
Content-Type: application/json

{
    "name": "Client Name",
    "email": "client@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "+1234567890",
    "address": "123 Main St",
    "emergency_contact": "+0987654321"
}
```

### **👑 Admin Endpoints**

#### **User Management**
```http
# Get all users
GET /api/v1/admin/users
Authorization: Bearer {token}

# Get user by ID
GET /api/v1/admin/users/{user_id}
Authorization: Bearer {token}

# Create user
POST /api/v1/admin/users
Authorization: Bearer {token}

# Update user
PUT /api/v1/admin/users/{user_id}
Authorization: Bearer {token}

# Delete user (soft delete)
DELETE /api/v1/admin/users/{user_id}
Authorization: Bearer {token}

# Reactivate user
PATCH /api/v1/admin/users/{user_id}/reactivate
Authorization: Bearer {token}
```

#### **Role Management**
```http
# Get users by role
GET /api/v1/admin/users/role/{role_name}
Authorization: Bearer {token}

# Get all users (including soft deleted)
GET /api/v1/admin/users/all
Authorization: Bearer {token}
```

### **🏢 Provider Endpoints**

#### **Profile Management**
```http
# Get provider profile
GET /api/v1/provider/
Authorization: Bearer {token}

# Update provider profile
PUT /api/v1/provider/
PATCH /api/v1/provider/
Authorization: Bearer {token}

# Get specific provider (admin/super_admin only)
GET /api/v1/provider/{provider_id}
Authorization: Bearer {token}
```

#### **Business Information**
```http
# Update business information
PUT /api/v1/provider/business-info
Authorization: Bearer {token}
```

#### **Bank Account Management**
```http
# Update bank account
PUT /api/v1/provider/bank-accounts/{bank_account_id}
Authorization: Bearer {token}

# Delete bank account
DELETE /api/v1/provider/bank-accounts/{bank_account_id}
Authorization: Bearer {token}
```

#### **Staff Management**
```http
# Get staff member
GET /api/v1/provider/staff/{staff_id}
Authorization: Bearer {token}

# Create staff member
POST /api/v1/provider/staff
Authorization: Bearer {token}

# Update staff member
PUT /api/v1/provider/staff/{staff_id}
Authorization: Bearer {token}

# Delete staff member
DELETE /api/v1/provider/staff/{staff_id}
Authorization: Bearer {token}
```

### **👥 Staff Endpoints**

#### **Profile Management**
```http
# Get staff profile
GET /api/v1/staff/
Authorization: Bearer {token}

# Update staff profile
PUT /api/v1/staff/
PATCH /api/v1/staff/
Authorization: Bearer {token}
```

#### **Booking Management**
```http
# Get staff bookings
GET /api/v1/staff/bookings
Authorization: Bearer {token}

# Update booking status
PUT /api/v1/staff/bookings/{booking_id}
Authorization: Bearer {token}
```

### **👤 Client Endpoints**

#### **Profile Management**
```http
# Get client profile
GET /api/v1/client/
Authorization: Bearer {token}

# Update client profile
PUT /api/v1/client/
PATCH /api/v1/client/
Authorization: Bearer {token}
```

#### **Booking Management**
```http
# Get client bookings
GET /api/v1/client/bookings
Authorization: Bearer {token}

# Create booking
POST /api/v1/client/bookings
Authorization: Bearer {token}
```

#### **Dashboard**
```http
# Get client dashboard data
GET /api/v1/client/dashboard
Authorization: Bearer {token}
```

---

## 📝 **Request/Response Examples**

### **Provider Registration Request**
```json
{
    "name": "John Provider",
    "email": "provider@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "+1234567890",
    "business_name": "ABC Services",
    "business_type": "Cleaning Services",
    "business_address": "123 Business St",
    "business_phone": "+0987654321",
    "tax_number": "TAX123456789",
    "logo": "base64_encoded_image_or_file_upload",
    "address": "123 Personal St",
    "emergency_contact": "+1111111111"
}
```

### **Staff Registration Request**
```json
{
    "name": "Jane Staff",
    "email": "staff@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "+1234567890",
    "provider_id": 1,
    "specialization": "Cleaning",
    "hourly_rate": 25.00,
    "availability": {
        "monday": ["09:00", "17:00"],
        "tuesday": ["09:00", "17:00"],
        "wednesday": ["09:00", "17:00"],
        "thursday": ["09:00", "17:00"],
        "friday": ["09:00", "17:00"]
    },
    "address": "456 Staff St",
    "emergency_contact": "+2222222222"
}
```

### **Client Registration Request**
```json
{
    "name": "Client User",
    "email": "client@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "+1234567890",
    "address": "789 Client Ave",
    "emergency_contact": "+3333333333"
}
```

---

## 🔧 **Configuration & Setup**

### **Environment Variables**
```env
# Database Configuration
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=marketkonet
DB_USERNAME=root
DB_PASSWORD=

# Sanctum Configuration
SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1
```

### **Database Setup**
```bash
# Run migrations
php artisan migrate

# Seed initial data
php artisan db:seed --class=AdminUserSeeder

# Clear caches
php artisan config:clear
php artisan route:clear
php artisan cache:clear
```

### **Initial User Creation**
The system creates initial users through the `AdminUserSeeder`:
- **Super Admin**: Full system access
- **Admin**: User management capabilities
- **Sample Providers**: Multiple business examples
- **Sample Staff**: Provider team members
- **Sample Clients**: Customer examples

---

## 🚀 **Key Features & Capabilities**

### **User Management**
- ✅ Multi-role user system
- ✅ Profile management for all user types
- ✅ User activation/deactivation
- ✅ Role-based access control

### **Provider Features**
- ✅ Business profile management
- ✅ Logo upload support
- ✅ Bank account management
- ✅ Staff member management
- ✅ Service catalog management

### **Staff Features**
- ✅ Profile management
- ✅ Availability scheduling
- ✅ Booking management
- ✅ Service delivery tracking

### **Client Features**
- ✅ Profile management
- ✅ Booking history
- ✅ Payment tracking
- ✅ Review system
- ✅ Dashboard analytics

### **Admin Features**
- ✅ User management
- ✅ Role assignment
- ✅ System oversight
- ✅ Data analytics

---

## 🛠️ **Development Guidelines**

### **Code Standards**
- Follow PSR-12 coding standards
- Use Laravel naming conventions
- Implement proper error handling
- Write comprehensive tests
- Use dependency injection over facades

### **API Design Principles**
- RESTful endpoint design
- Consistent response formats
- Proper HTTP status codes
- Comprehensive error messages
- Version-controlled APIs

### **Security Best Practices**
- Token-based authentication
- Role-based authorization
- Input validation and sanitization
- SQL injection prevention
- XSS protection

---

## 📊 **Testing & Quality Assurance**

### **API Testing**
The system includes comprehensive testing capabilities:
- Authentication flow testing
- CRUD operation testing
- Role-based access testing
- Error handling validation
- Performance testing

### **User Flow Testing**
All user flows have been tested:
- ✅ User registration and authentication
- ✅ Profile management
- ✅ Booking creation and management
- ✅ Payment processing
- ✅ Role-based access control

---

## 🔄 **Recent Updates & Improvements**

### **Client Table Implementation**
- ✅ Created dedicated `clients` table
- ✅ Implemented client-specific analytics
- ✅ Updated ClientController for new structure
- ✅ Enhanced ClientResource for better data handling
- ✅ Integrated client relationships with User model

### **API Consistency Improvements**
- ✅ Standardized naming conventions
- ✅ Fixed method signatures
- ✅ Updated resource transformers
- ✅ Improved error handling
- ✅ Enhanced documentation

### **Role-Based Access Control**
- ✅ Implemented comprehensive middleware
- ✅ Added cross-role access for admins
- ✅ Enhanced permission system
- ✅ Improved security measures

---

## 📞 **Support & Maintenance**

### **System Requirements**
- PHP 8.1+
- Laravel 10+
- MySQL 8.0+
- Composer 2.0+

### **Deployment Checklist**
- [ ] Environment configuration
- [ ] Database migration
- [ ] User seeding
- [ ] Permission setup
- [ ] Cache clearing
- [ ] Storage linking
- [ ] Queue configuration (if applicable)

---

## 📈 **Future Enhancements**

### **Planned Features**
- Advanced analytics dashboard
- Real-time notifications
- Mobile app integration
- Payment gateway expansion
- Advanced reporting system
- Multi-language support

### **Performance Optimizations**
- Database query optimization
- Caching implementation
- API response optimization
- Image processing improvements
- Background job processing

---

*This documentation is comprehensive and covers all aspects of the MarketKonet API system. For specific implementation details or additional support, refer to the codebase or contact the development team.*
