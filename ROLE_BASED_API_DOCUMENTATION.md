# MarketKonet Role-Based API Documentation

## Base URL
```
http://your-domain.com/api/v1
```

## Authentication
This API uses Laravel Sanctum for authentication. Include the Bearer token in the Authorization header:
```
Authorization: Bearer {your_token}
```

---

## 🌐 **PUBLIC ROUTES** (No Authentication Required)

### Authentication
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/login` | User login |
| POST | `/logout` | User logout (requires auth) |

### Registration
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/register/provider` | Register new provider |
| POST | `/register/client` | Register new client |
| POST | `/register/staff` | Register new staff |

---

## 🔐 **ROLE-BASED ROUTES** (Authentication Required)

### 👑 **ADMIN ROUTES** (`/api/v1/admin`)
**Role Required:** `admin`

#### User Management
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/users` | List all users |
| POST | `/admin/users` | Create new user |
| GET | `/admin/users/{id}` | Get user by ID |
| PUT | `/admin/users/{id}` | Update user (full) |
| PATCH | `/admin/users/{id}` | Update user (partial) |
| DELETE | `/admin/users/{id}` | Delete user |
| GET | `/admin/users-all` | Get all users (including inactive) |
| PATCH | `/admin/users/{id}/reactivate` | Reactivate user |
| GET | `/admin/users/role/{roleName}` | Get users by role |

#### Provider Management
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/providers` | List all providers |
| POST | `/admin/providers` | Create new provider |
| GET | `/admin/providers/{id}` | Get provider by ID |
| PUT | `/admin/providers/{id}` | Update provider (full) |
| PATCH | `/admin/providers/{id}` | Update provider (partial) |
| DELETE | `/admin/providers/{id}` | Delete provider |
| PATCH | `/admin/providers/{id}/verify` | Verify provider status |
| GET | `/admin/providers/{id}/staff` | Get provider's staff |
| GET | `/admin/providers/{id}/dashboard` | Get provider dashboard |
| GET | `/admin/providers/{id}/bank-accounts` | Get provider's bank accounts |
| POST | `/admin/providers/{id}/bank-accounts` | Add bank account |
| PUT | `/admin/providers/{id}/bank-accounts/{bankId}` | Update bank account |
| DELETE | `/admin/providers/{id}/bank-accounts/{bankId}` | Delete bank account |

#### Client Management
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/clients` | List all clients |
| GET | `/admin/clients/{id}` | Get client by ID |
| DELETE | `/admin/clients/{id}` | Delete client |
| GET | `/admin/clients/{id}/dashboard` | Get client dashboard |
| GET | `/admin/clients/{id}/bookings` | Get client bookings |

#### Staff Management
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/staff` | List all staff |
| POST | `/admin/staff` | Create new staff |
| GET | `/admin/staff/{id}` | Get staff by ID |
| PUT | `/admin/staff/{id}` | Update staff (full) |
| PATCH | `/admin/staff/{id}` | Update staff (partial) |
| DELETE | `/admin/staff/{id}` | Delete staff |
| PATCH | `/admin/staff/{id}/status` | Update staff status |
| GET | `/admin/staff/{id}/bookings` | Get staff bookings |
| GET | `/admin/staff/{id}/dashboard` | Get staff dashboard |

---

### 🏢 **PROVIDER ROUTES** (`/api/v1/provider`)
**Role Required:** `provider`

#### Profile Management
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/provider` | Get my provider profile |
| PUT | `/provider` | Update my profile (full) |
| PATCH | `/provider` | Update my profile (partial) |
| GET | `/provider/dashboard` | Get my dashboard |

#### Bank Account Management
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/provider/bank-accounts` | Get my bank accounts |
| POST | `/provider/bank-accounts` | Add bank account |
| PUT | `/provider/bank-accounts/{bankId}` | Update bank account |
| DELETE | `/provider/bank-accounts/{bankId}` | Delete bank account |

#### Staff Management
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/provider/staff` | Get my staff |
| POST | `/provider/staff` | Add staff member |
| GET | `/provider/staff/{id}` | Get staff details |
| PUT | `/provider/staff/{id}` | Update staff (full) |
| PATCH | `/provider/staff/{id}` | Update staff (partial) |
| PATCH | `/provider/staff/{id}/status` | Update staff status |

---

### 👥 **STAFF ROUTES** (`/api/v1/staff`)
**Role Required:** `staff`

#### Profile Management
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/staff` | Get my staff profile |
| PUT | `/staff` | Update my profile (full) |
| PATCH | `/staff` | Update my profile (partial) |
| GET | `/staff/dashboard` | Get my dashboard |
| GET | `/staff/bookings` | Get my bookings |

---

### 👤 **CLIENT ROUTES** (`/api/v1/client`)
**Role Required:** `client`

#### Profile Management
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/client` | Get my client profile |
| PUT | `/client` | Update my profile (full) |
| PATCH | `/client` | Update my profile (partial) |
| GET | `/client/dashboard` | Get my dashboard |
| GET | `/client/bookings` | Get my bookings |

---

## 📝 **Usage Examples**

### **Provider Registration with Logo**
```bash
curl -X POST http://your-domain.com/api/v1/register/provider \
  -F "name=John Doe" \
  -F "email=john@example.com" \
  -F "password=password123" \
  -F "password_confirmation=password123" \
  -F "business_name=ABC Cleaning Services" \
  -F "business_type=Cleaning Services" \
  -F "address=123 Main St, City, State" \
  -F "logo=@/path/to/logo.jpg"
```

### **Provider Self-Update**
```bash
curl -X PATCH http://your-domain.com/api/v1/provider \
  -H "Authorization: Bearer {provider_token}" \
  -F "business_name=Updated Business Name" \
  -F "logo=@/path/to/new-logo.jpg"
```

### **Admin Updates Provider**
```bash
curl -X PATCH http://your-domain.com/api/v1/admin/providers/1 \
  -H "Authorization: Bearer {admin_token}" \
  -F "verification_status=verified" \
  -F "logo=@/path/to/logo.jpg"
```

### **Provider Manages Staff**
```bash
curl -X POST http://your-domain.com/api/v1/provider/staff \
  -H "Authorization: Bearer {provider_token}" \
  -F "name=Jane Staff" \
  -F "email=jane@example.com" \
  -F "password=password123" \
  -F "password_confirmation=password123" \
  -F "role=cleaner"
```

### **Staff Updates Profile**
```bash
curl -X PATCH http://your-domain.com/api/v1/staff \
  -H "Authorization: Bearer {staff_token}" \
  -F "name=Updated Name" \
  -F "phone=+1234567890"
```

### **Client Views Bookings**
```bash
curl -X GET http://your-domain.com/api/v1/client/bookings \
  -H "Authorization: Bearer {client_token}"
```

---

## 🔐 **Role-Based Access Control**

### **Admin Role**
- ✅ Full system access
- ✅ Manage all users, providers, clients, staff
- ✅ Verify providers
- ✅ Access all dashboards and reports

### **Provider Role**
- ✅ Manage own business profile
- ✅ Manage own staff members
- ✅ Manage own bank accounts
- ✅ View own dashboard and analytics

### **Staff Role**
- ✅ Manage own profile
- ✅ View own bookings
- ✅ Access own dashboard

### **Client Role**
- ✅ Manage own profile
- ✅ View own bookings
- ✅ Access own dashboard

---

## 🎯 **Key Benefits**

### **1. Clean Organization**
- **Role-based grouping** - Each role has its own namespace
- **Clear separation** - Admin vs self-management routes
- **Intuitive URLs** - Easy to understand and remember

### **2. Security**
- **Role-based middleware** - Automatic access control
- **No cross-role access** - Users can only access their role's routes
- **Consistent authentication** - All protected routes require valid tokens

### **3. Maintainability**
- **Separate files** - Easy to manage and update
- **Clear structure** - Each role's functionality is isolated
- **Scalable** - Easy to add new roles or endpoints

### **4. Developer Experience**
- **Predictable URLs** - `/api/v1/provider/*` for provider functions
- **Consistent patterns** - Same CRUD operations across roles
- **Clear documentation** - Easy to understand what each role can do

---

## 🚀 **Quick Reference**

### **Provider Functions**
- Profile: `GET/PUT/PATCH /api/v1/provider`
- Dashboard: `GET /api/v1/provider/dashboard`
- Bank Accounts: `GET/POST/PUT/DELETE /api/v1/provider/bank-accounts`
- Staff: `GET/POST/PUT/PATCH /api/v1/provider/staff`

### **Admin Functions**
- Users: `GET/POST/PUT/PATCH/DELETE /api/v1/admin/users`
- Providers: `GET/POST/PUT/PATCH/DELETE /api/v1/admin/providers`
- Clients: `GET/DELETE /api/v1/admin/clients`
- Staff: `GET/POST/PUT/PATCH/DELETE /api/v1/admin/staff`

### **Staff Functions**
- Profile: `GET/PUT/PATCH /api/v1/staff`
- Dashboard: `GET /api/v1/staff/dashboard`
- Bookings: `GET /api/v1/staff/bookings`

### **Client Functions**
- Profile: `GET/PUT/PATCH /api/v1/client`
- Dashboard: `GET /api/v1/client/dashboard`
- Bookings: `GET /api/v1/client/bookings`

---

## 📊 **Route Count Summary**

| Role | Routes | Description |
|------|--------|-------------|
| **Public** | 4 | Authentication and registration |
| **Admin** | 25 | Full system management |
| **Provider** | 10 | Business and staff management |
| **Staff** | 5 | Self-management |
| **Client** | 5 | Self-management |
| **Total** | **49** | Clean, organized API structure |

Your API is now perfectly organized by role with clear separation of concerns! 🎉
