# B2B Service Booking Platform - Database Schema

## Entity Relationship Diagram (ERD)

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│ USERS           │    │ PROVIDERS       │    │ STAFF           │
├─────────────────┤    ├─────────────────┤    ├─────────────────┤
│ id (PK)          │    │ id (PK)         │    │ id (PK)         │
│ name             │────│ user_id (FK)    │    │ user_id (FK)    │
│ email            │    │ business_name   │    │ provider_id (FK)│
│ phone            │    │ business_type   │    │ designation     │
│ email_verified_at│    │ registration_no │    │ employment_status│
│ password         │    │ logo            │    │ hire_date        │
│ remember_token   │    │ verification_status│ │ salary          │
│ role             │    │ address         │    │ created_at      │
│ status           │    │ website         │    │ updated_at      │
│ created_at       │    │ description     │    └─────────────────┘
│ updated_at       │    │ tax_number      │             │
└─────────────────┘    │ bank_details    │             │
         │              │ created_at      │             │
         │              │ updated_at      │             │
         │              └─────────────────┘             │
         │                       │                        │
         │                       │                        │
         │              ┌─────────────────┐               │
         │              │ SERVICES        │               │
         │              ├─────────────────┤               │
         │              │ id (PK)         │               │
         │              │ provider_id (FK)│───────────────┘
         │              │ category_id (FK)│
         │              │ name            │
         │              │ description     │
         │              │ price           │
         │              │ duration_minutes │
         │              │ image           │
         │              │ status          │
         │              │ created_at      │
         │              │ updated_at      │
         │              └─────────────────┘
         │                       │
         │              ┌─────────────────┐
         │              │ SERVICE_CATEGORIES│
         │              ├─────────────────┤
         │              │ id (PK)         │
         │              │ name            │
         │              │ description     │
         │              │ icon            │
         │              │ created_at      │
         │              │ updated_at      │
         │              └─────────────────┘
         │
         │              ┌─────────────────┐
         │              │ BOOKINGS        │
         │              ├─────────────────┤
         │              │ id (PK)         │
         │              │ client_id (FK)  │
         │              │ service_id (FK) │
         │              │ staff_id (FK)   │
         │              │ booking_date    │
         │              │ start_time      │
         │              │ end_time        │
         │              │ status          │
         │              │ total_amount    │
         │              │ notes           │
         │              │ created_at      │
         │              │ updated_at      │
         │              └─────────────────┘
         │
         ▼
┌─────────────────┐
│ CLIENTS (Optional)│
├─────────────────┤
│ id (PK)         │
│ user_id (FK)    │
│ address         │
│ preferences     │
│ created_at      │
│ updated_at      │
└─────────────────┘
```

## Relationships

1. **User → Provider**: One-to-One (A user can have one provider profile)
2. **User → Staff**: One-to-One (A user can have one staff profile)
3. **Provider → Staff**: One-to-Many (A provider can have multiple staff)
4. **Provider → Services**: One-to-Many (A provider can offer multiple services)
5. **User → Client**: One-to-One Optional (A user can have an extended client profile)
6. **Service → Service Category**: Many-to-One (Services belong to categories)
7. **User → Bookings**: One-to-Many (As client)
8. **Service → Bookings**: One-to-Many
9. **Staff → Bookings**: One-to-Many (Staff can handle bookings)

## User Roles

- `client`: Individual customers who book services
- `provider`: Business owners who offer services
- `staff`: Employees of providers
- `admin`: Platform administrators (superuser)

## Key Features

1. **Flexible User System**: Core user data in users table, role-specific data in separate tables
2. **Provider Verification**: Verification status field for business validation
3. **Staff Management**: Track employment details and designations
4. **Service Categories**: Organized service taxonomy
5. **Booking System**: Complete booking lifecycle with status tracking
6. **Scalable Design**: Easy to add features like reviews, payments, etc.
