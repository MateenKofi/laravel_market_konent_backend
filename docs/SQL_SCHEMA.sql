-- B2B Service Booking Platform - Complete SQL Schema
-- MySQL/PostgreSQL Compatible

-- Users table (core authentication and shared fields)
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    phone VARCHAR(20) NULL,
    image VARCHAR(255) NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    role ENUM('client', 'provider', 'staff', 'admin') DEFAULT 'client',
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    INDEX idx_role_status (role, status),
    INDEX idx_email (email)
);

-- Providers table (business-specific onboarding)
CREATE TABLE providers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    business_name VARCHAR(255) NOT NULL,
    business_type VARCHAR(100) NOT NULL,
    registration_number VARCHAR(100) NULL,
    logo VARCHAR(255) NULL,
    verification_status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
    address TEXT NULL,
    website VARCHAR(255) NULL,
    description TEXT NULL,
    tax_number VARCHAR(100) NULL,
    bank_details JSON NULL,
    commission_rate DECIMAL(5,2) DEFAULT 0.00,
    is_featured BOOLEAN DEFAULT FALSE,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_verification_status (verification_status),
    INDEX idx_business_type (business_type),
    INDEX idx_is_featured (is_featured),
    INDEX idx_user_id (user_id)
);

-- Staff table (providers' employees)
CREATE TABLE staff (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    provider_id BIGINT UNSIGNED NOT NULL,
    designation VARCHAR(100) NOT NULL,
    employment_status ENUM('active', 'inactive', 'terminated', 'on_leave') DEFAULT 'active',
    hire_date DATE NOT NULL,
    termination_date DATE NULL,
    salary DECIMAL(10,2) NULL,
    employee_id VARCHAR(50) UNIQUE NOT NULL,
    emergency_contact JSON NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (provider_id) REFERENCES providers(id) ON DELETE CASCADE,
    INDEX idx_employment_status (employment_status),
    INDEX idx_designation (designation),
    INDEX idx_provider_id (provider_id)
);

-- Service categories (taxonomy for services)
CREATE TABLE service_categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT NULL,
    icon VARCHAR(255) NULL,
    color VARCHAR(7) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    INDEX idx_is_active (is_active),
    INDEX idx_sort_order (sort_order)
);

-- Services table (provider offerings)
CREATE TABLE services (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider_id VARCHAR(255) NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    duration_minutes INT NOT NULL,
    images JSON NULL,
    requirements JSON NULL,
    features JSON NULL,
    status ENUM('active', 'inactive', 'under_review') DEFAULT 'under_review',
    is_featured BOOLEAN DEFAULT FALSE,
    rating DECIMAL(3,2) NULL,
    review_count INT DEFAULT 0,
    cancellation_policy TEXT NULL,
    requires_staff BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (provider_id) REFERENCES providers(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE RESTRICT,
    INDEX idx_provider_status (provider_id, status),
    INDEX idx_category_status (category_id, status),
    INDEX idx_status_featured (status, is_featured),
    INDEX idx_rating (rating)
);

-- Clients table (optional extended profile)
CREATE TABLE clients (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    address VARCHAR(255) NULL,
    city VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    postal_code VARCHAR(20) NULL,
    country VARCHAR(100) NULL,
    preferences JSON NULL,
    date_of_birth DATE NULL,
    gender ENUM('male', 'female', 'other') NULL,
    notes TEXT NULL,
    lifetime_value DECIMAL(10,2) DEFAULT 0,
    last_booking_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_city_state (city, state),
    INDEX idx_last_booking (last_booking_at),
    INDEX idx_user_id (user_id)
);

-- Bookings table (core booking functionality)
CREATE TABLE bookings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id VARCHAR(255) UNIQUE NOT NULL,
    client_id BIGINT UNSIGNED NOT NULL,
    service_id BIGINT UNSIGNED NOT NULL,
    provider_id BIGINT UNSIGNED NOT NULL,
    staff_id BIGINT UNSIGNED NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'no_show') DEFAULT 'pending',
    total_amount DECIMAL(10,2) NOT NULL,
    commission_amount DECIMAL(10,2) DEFAULT 0,
    special_instructions TEXT NULL,
    location VARCHAR(255) NULL,
    client_info JSON NULL,
    provider_notes JSON NULL,
    confirmed_at TIMESTAMP NULL,
    cancelled_at TIMESTAMP NULL,
    cancellation_reason TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (provider_id) REFERENCES providers(id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
    INDEX idx_client_status (client_id, status),
    INDEX idx_provider_date (provider_id, booking_date),
    INDEX idx_service_status (service_id, status),
    INDEX idx_date_time (booking_date, start_time),
    INDEX idx_status (status)
);

-- Sample data for service categories
INSERT INTO service_categories (name, slug, description, sort_order) VALUES
('Healthcare', 'healthcare', 'Medical and health services', 1),
('Beauty & Wellness', 'beauty-wellness', 'Salon, spa, and wellness services', 2),
('Home Services', 'home-services', 'Cleaning, repairs, and maintenance', 3),
('Business Services', 'business-services', 'Professional business support', 4),
('Technology', 'technology', 'IT services and digital solutions', 5);
