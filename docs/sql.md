Here's the complete upgraded database schema with UUIDs for all tables and integrated vendor system for STYLEHAUS:

```sql
-- Create database
CREATE DATABASE IF NOT EXISTS stylehaus_fashion;
USE stylehaus_fashion;

-- Enable UUID functions
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- Function to generate UUID v4
DROP FUNCTION IF EXISTS UUID_V4;
DELIMITER //
CREATE FUNCTION UUID_V4()
RETURNS CHAR(36) DETERMINISTIC
BEGIN
    SET @h1 = LPAD(HEX(FLOOR(RAND() * 0xFFFF)), 4, '0');
    SET @h2 = LPAD(HEX(FLOOR(RAND() * 0xFFFF)), 4, '0');
    SET @h3 = LPAD(HEX(FLOOR(RAND() * 0xFFFF)), 4, '0');
    SET @h6 = LPAD(HEX(FLOOR(RAND() * 0xFFFF)), 4, '0');
    SET @h7 = LPAD(HEX(FLOOR(RAND() * 0xFFFF)), 4, '0');
    SET @h8 = LPAD(HEX(FLOOR(RAND() * 0xFFFF)), 4, '0');
    
    SET @h4 = CONCAT('4', LPAD(HEX(FLOOR(RAND() * 0x0FFF)), 3, '0'));
    SET @h5 = CONCAT(HEX(FLOOR(RAND() * 4) + 8), LPAD(HEX(FLOOR(RAND() * 0x0FFF)), 3, '0'));
    
    RETURN LOWER(CONCAT(
        @h1, @h2, '-', @h3, '-', @h4, '-', @h5, '-', @h6, @h7, @h8
    ));
END//
DELIMITER ;

-- Users table with UUID
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    email VARCHAR(255) NOT NULL UNIQUE,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    phone VARCHAR(20),
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other', 'prefer_not_to_say'),
    
    -- Fashion preferences
    fashion_style_preferences JSON,
    size_preferences JSON,
    color_preferences JSON,
    
    -- User status
    role ENUM('user', 'vendor', 'admin', 'moderator') DEFAULT 'user',
    is_active BOOLEAN DEFAULT TRUE,
    is_verified BOOLEAN DEFAULT FALSE,
    email_verified BOOLEAN DEFAULT FALSE,
    
    -- Security
    verification_token VARCHAR(100),
    reset_token VARCHAR(100),
    reset_token_expiry DATETIME,
    last_login DATETIME,
    failed_login_attempts INT DEFAULT 0,
    account_locked_until DATETIME,
    
    -- Marketing preferences
    newsletter_subscribed BOOLEAN DEFAULT FALSE,
    marketing_emails BOOLEAN DEFAULT FALSE,
    sms_notifications BOOLEAN DEFAULT FALSE,
    
    -- Profile
    avatar VARCHAR(255),
    bio TEXT,
    social_links JSON,
    
    -- Loyalty
    loyalty_points INT DEFAULT 0,
    loyalty_tier ENUM('bronze', 'silver', 'gold', 'platinum') DEFAULT 'bronze',
    
    -- Statistics
    total_orders INT DEFAULT 0,
    total_spent DECIMAL(12, 2) DEFAULT 0.00,
    total_reviews INT DEFAULT 0,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_activity_at TIMESTAMP NULL,
    
    -- Indexes
    INDEX idx_users_uuid (uuid),
    INDEX idx_users_email (email),
    INDEX idx_users_username (username),
    INDEX idx_users_role (role),
    INDEX idx_users_is_active (is_active),
    INDEX idx_users_created_at (created_at),
    FULLTEXT idx_users_search (email, username, first_name, last_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User addresses
CREATE TABLE user_addresses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    user_id BIGINT UNSIGNED NOT NULL,
    address_type ENUM('home', 'work', 'billing', 'shipping', 'other') DEFAULT 'home',
    label VARCHAR(50),
    recipient_name VARCHAR(100),
    company_name VARCHAR(100),
    street_address1 VARCHAR(255) NOT NULL,
    street_address2 VARCHAR(255),
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    postal_code VARCHAR(20) NOT NULL,
    country VARCHAR(100) NOT NULL,
    country_code CHAR(2),
    phone VARCHAR(20),
    is_default_shipping BOOLEAN DEFAULT FALSE,
    is_default_billing BOOLEAN DEFAULT FALSE,
    delivery_instructions TEXT,
    coordinates POINT SRID 4326, -- For geolocation
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_addresses_user_id (user_id),
    INDEX idx_user_addresses_defaults (user_id, is_default_shipping, is_default_billing),
    SPATIAL INDEX idx_user_addresses_coordinates (coordinates)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendor registrations table
CREATE TABLE vendor_registrations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    user_id BIGINT UNSIGNED NOT NULL,
    business_name VARCHAR(255) NOT NULL,
    business_type ENUM('individual', 'company', 'brand', 'designer', 'boutique') NOT NULL,
    business_email VARCHAR(255) NOT NULL,
    business_phone VARCHAR(20) NOT NULL,
    business_address TEXT,
    tax_id VARCHAR(100),
    business_registration_number VARCHAR(100),
    business_registration_country VARCHAR(100),
    vat_number VARCHAR(100),
    website VARCHAR(255),
    
    -- Business details
    description TEXT,
    categories JSON,
    store_name VARCHAR(255) UNIQUE NOT NULL,
    store_slug VARCHAR(255) UNIQUE NOT NULL,
    social_links JSON,
    
    -- Status and review
    status ENUM('pending', 'under_review', 'approved', 'rejected', 'suspended', 'cancelled') DEFAULT 'pending',
    rejection_reason TEXT,
    reviewed_by BIGINT UNSIGNED,
    reviewed_at TIMESTAMP NULL,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL, -- Application expiration
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_vendor_registrations_uuid (uuid),
    INDEX idx_vendor_registrations_user_id (user_id),
    INDEX idx_vendor_registrations_status (status),
    INDEX idx_vendor_registrations_store_slug (store_slug),
    INDEX idx_vendor_registrations_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendor profiles (after approval)
CREATE TABLE vendor_profiles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    registration_id BIGINT UNSIGNED NOT NULL,
    
    -- Business information
    business_name VARCHAR(255) NOT NULL,
    business_type ENUM('individual', 'company', 'brand', 'designer', 'boutique') NOT NULL,
    business_email VARCHAR(255) NOT NULL,
    business_phone VARCHAR(20) NOT NULL,
    business_address TEXT,
    tax_id VARCHAR(100),
    business_registration_number VARCHAR(100),
    vat_number VARCHAR(100),
    website VARCHAR(255),
    
    -- Store details
    store_name VARCHAR(255) UNIQUE NOT NULL,
    store_slug VARCHAR(255) UNIQUE NOT NULL,
    store_description TEXT,
    store_policy TEXT,
    shipping_policy TEXT,
    return_policy TEXT,
    
    -- Store branding
    logo_url VARCHAR(255),
    banner_url VARCHAR(255),
    store_colors JSON,
    social_links JSON,
    
    -- Product categories
    categories JSON,
    
    -- Store settings
    currency CHAR(3) DEFAULT 'USD',
    language VARCHAR(10) DEFAULT 'en',
    timezone VARCHAR(50) DEFAULT 'UTC',
    
    -- Performance metrics
    rating DECIMAL(3,2) DEFAULT 0.00,
    total_ratings INT DEFAULT 0,
    total_products INT DEFAULT 0,
    total_sales INT DEFAULT 0,
    total_revenue DECIMAL(12, 2) DEFAULT 0.00,
    response_rate DECIMAL(5,2) DEFAULT 0.00,
    response_time INT DEFAULT 0, -- in hours
    
    -- Commission and payout
    commission_rate DECIMAL(5,2) DEFAULT 15.00,
    commission_type ENUM('percentage', 'fixed', 'tiered') DEFAULT 'percentage',
    payout_method ENUM('bank_transfer', 'paypal', 'stripe', 'check', 'other') DEFAULT 'bank_transfer',
    payout_details JSON,
    payout_schedule ENUM('weekly', 'biweekly', 'monthly', 'manual') DEFAULT 'monthly',
    minimum_payout_amount DECIMAL(10,2) DEFAULT 50.00,
    
    -- Status
    status ENUM('active', 'suspended', 'inactive', 'on_hold') DEFAULT 'active',
    verification_status ENUM('unverified', 'pending', 'verified', 'rejected') DEFAULT 'unverified',
    is_featured BOOLEAN DEFAULT FALSE,
    is_trusted BOOLEAN DEFAULT FALSE,
    
    -- SEO
    meta_title VARCHAR(255),
    meta_description TEXT,
    meta_keywords TEXT,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    verified_at TIMESTAMP NULL,
    last_payout_at TIMESTAMP NULL,
    next_payout_at TIMESTAMP NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (registration_id) REFERENCES vendor_registrations(id) ON DELETE CASCADE,
    
    -- Indexes
    INDEX idx_vendor_profiles_uuid (uuid),
    INDEX idx_vendor_profiles_user_id (user_id),
    INDEX idx_vendor_profiles_store_slug (store_slug),
    INDEX idx_vendor_profiles_status (status),
    INDEX idx_vendor_profiles_is_featured (is_featured),
    INDEX idx_vendor_profiles_rating (rating),
    INDEX idx_vendor_profiles_created_at (created_at),
    FULLTEXT idx_vendor_profiles_search (business_name, store_name, store_description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendor documents
CREATE TABLE vendor_documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    vendor_registration_id BIGINT UNSIGNED NOT NULL,
    vendor_profile_id BIGINT UNSIGNED NULL,
    document_type ENUM(
        'id_card', 
        'passport', 
        'drivers_license',
        'business_license',
        'tax_certificate',
        'vat_certificate',
        'bank_statement',
        'proof_of_address',
        'incorporation_certificate',
        'other'
    ) NOT NULL,
    document_name VARCHAR(255) NOT NULL,
    document_url VARCHAR(500) NOT NULL,
    document_thumbnail_url VARCHAR(500),
    file_size BIGINT,
    mime_type VARCHAR(100),
    verified BOOLEAN DEFAULT FALSE,
    verification_notes TEXT,
    verified_by BIGINT UNSIGNED,
    verified_at TIMESTAMP NULL,
    expires_at DATE,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_registration_id) REFERENCES vendor_registrations(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_profile_id) REFERENCES vendor_profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_vendor_documents_registration_id (vendor_registration_id),
    INDEX idx_vendor_documents_type (document_type),
    INDEX idx_vendor_documents_verified (verified)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendor commission tiers
CREATE TABLE vendor_commissions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    vendor_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    product_type ENUM('physical', 'digital', 'service') DEFAULT 'physical',
    commission_rate DECIMAL(5,2) NOT NULL,
    commission_type ENUM('percentage', 'fixed') DEFAULT 'percentage',
    minimum_order_amount DECIMAL(10,2) DEFAULT 0.00,
    maximum_order_amount DECIMAL(10,2),
    start_date DATE NOT NULL,
    end_date DATE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE CASCADE,
    INDEX idx_vendor_commissions_vendor_id (vendor_id),
    INDEX idx_vendor_commissions_active (is_active, start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendor payout requests
CREATE TABLE vendor_payouts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    vendor_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency CHAR(3) DEFAULT 'USD',
    payout_method ENUM('bank_transfer', 'paypal', 'stripe', 'check') NOT NULL,
    payout_details JSON,
    status ENUM('pending', 'processing', 'completed', 'failed', 'cancelled', 'on_hold') DEFAULT 'pending',
    transaction_reference VARCHAR(255),
    gateway_response JSON,
    failure_reason TEXT,
    notes TEXT,
    processed_by BIGINT UNSIGNED,
    processed_at TIMESTAMP NULL,
    scheduled_for DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_vendor_payouts_vendor_id (vendor_id),
    INDEX idx_vendor_payouts_status (status),
    INDEX idx_vendor_payouts_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendor earnings and balances
CREATE TABLE vendor_earnings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    vendor_id BIGINT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    order_item_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    
    -- Financial details
    sale_amount DECIMAL(10,2) NOT NULL,
    commission_rate DECIMAL(5,2) NOT NULL,
    commission_amount DECIMAL(10,2) NOT NULL,
    vendor_earnings DECIMAL(10,2) NOT NULL,
    platform_fee DECIMAL(10,2) NOT NULL,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    
    -- Status
    payout_status ENUM('pending', 'processing', 'paid', 'cancelled') DEFAULT 'pending',
    payout_id BIGINT UNSIGNED NULL,
    paid_at TIMESTAMP NULL,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE CASCADE,
    INDEX idx_vendor_earnings_vendor_id (vendor_id),
    INDEX idx_vendor_earnings_payout_status (payout_status),
    INDEX idx_vendor_earnings_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendor store analytics
CREATE TABLE vendor_analytics (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    vendor_id BIGINT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    
    -- Traffic metrics
    views INT DEFAULT 0,
    unique_visitors INT DEFAULT 0,
    sessions INT DEFAULT 0,
    
    -- Sales metrics
    orders_count INT DEFAULT 0,
    items_sold INT DEFAULT 0,
    revenue DECIMAL(12,2) DEFAULT 0.00,
    average_order_value DECIMAL(10,2) DEFAULT 0.00,
    
    -- Customer metrics
    new_customers INT DEFAULT 0,
    returning_customers INT DEFAULT 0,
    conversion_rate DECIMAL(5,2) DEFAULT 0.00,
    
    -- Product metrics
    products_viewed INT DEFAULT 0,
    products_added_to_cart INT DEFAULT 0,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE CASCADE,
    UNIQUE KEY unique_vendor_date (vendor_id, date),
    INDEX idx_vendor_analytics_date (date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categories table
CREATE TABLE categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    parent_id BIGINT UNSIGNED,
    image_url VARCHAR(255),
    banner_url VARCHAR(255),
    icon VARCHAR(100),
    color VARCHAR(7),
    meta_title VARCHAR(255),
    meta_description TEXT,
    sort_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    is_featured BOOLEAN DEFAULT FALSE,
    is_navigational BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_categories_slug (slug),
    INDEX idx_categories_parent_id (parent_id),
    INDEX idx_categories_active (is_active),
    FULLTEXT idx_categories_search (name, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Brands table
CREATE TABLE brands (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    story TEXT,
    logo_url VARCHAR(255),
    banner_url VARCHAR(255),
    website_url VARCHAR(255),
    founded_year YEAR,
    origin_country VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    is_featured BOOLEAN DEFAULT FALSE,
    is_sustainable BOOLEAN DEFAULT FALSE,
    sort_order INT DEFAULT 0,
    meta_title VARCHAR(255),
    meta_description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_brands_slug (slug),
    INDEX idx_brands_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Products table with vendor relationship
CREATE TABLE products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    vendor_id BIGINT UNSIGNED NULL, -- NULL means platform-owned product
    brand_id BIGINT UNSIGNED NULL,
    
    -- Basic info
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description LONGTEXT,
    short_description TEXT,
    sku VARCHAR(100) UNIQUE NOT NULL,
    barcode VARCHAR(100),
    model_number VARCHAR(100),
    
    -- Pricing
    price DECIMAL(10,2) NOT NULL,
    compare_price DECIMAL(10,2),
    cost_price DECIMAL(10,2),
    margin DECIMAL(5,2),
    
    -- Inventory
    quantity INT NOT NULL DEFAULT 0,
    low_stock_threshold INT DEFAULT 10,
    track_quantity BOOLEAN DEFAULT TRUE,
    allow_backorders BOOLEAN DEFAULT FALSE,
    is_digital BOOLEAN DEFAULT FALSE,
    download_url VARCHAR(500),
    
    -- Physical properties
    weight DECIMAL(10,2),
    weight_unit ENUM('g', 'kg', 'lb', 'oz') DEFAULT 'g',
    length DECIMAL(10,2),
    width DECIMAL(10,2),
    height DECIMAL(10,2),
    dimensions_unit ENUM('cm', 'in') DEFAULT 'cm',
    
    -- Fashion specific
    gender ENUM('men', 'women', 'unisex', 'kids', 'baby') DEFAULT 'unisex',
    age_group ENUM('adult', 'teen', 'child', 'infant', 'toddler'),
    season ENUM('spring', 'summer', 'fall', 'winter', 'all_season'),
    year_season VARCHAR(20), -- e.g., "SS24"
    collection VARCHAR(100),
    
    -- Material and care
    material_composition JSON,
    care_instructions TEXT,
    origin_country VARCHAR(100),
    
    -- Sustainability
    is_sustainable BOOLEAN DEFAULT FALSE,
    sustainability_features JSON,
    eco_certifications JSON,
    carbon_footprint DECIMAL(8,2),
    
    -- Product status
    status ENUM('draft', 'active', 'inactive', 'archived', 'out_of_stock') DEFAULT 'draft',
    visibility ENUM('public', 'private', 'password') DEFAULT 'public',
    is_featured BOOLEAN DEFAULT FALSE,
    is_new BOOLEAN DEFAULT TRUE,
    is_bestseller BOOLEAN DEFAULT FALSE,
    is_trending BOOLEAN DEFAULT FALSE,
    is_on_sale BOOLEAN DEFAULT FALSE,
    
    -- Dates
    published_at TIMESTAMP NULL,
    new_until_date DATE,
    sale_start_date DATE,
    sale_end_date DATE,
    
    -- SEO
    meta_title VARCHAR(255),
    meta_description TEXT,
    search_keywords TEXT,
    canonical_url VARCHAR(500),
    
    -- Vendor specific
    vendor_sku VARCHAR(100),
    vendor_price DECIMAL(10,2),
    vendor_notes TEXT,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE SET NULL,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_products_uuid (uuid),
    INDEX idx_products_slug (slug),
    INDEX idx_products_vendor_id (vendor_id),
    INDEX idx_products_brand_id (brand_id),
    INDEX idx_products_status (status),
    INDEX idx_products_price (price),
    INDEX idx_products_gender (gender),
    INDEX idx_products_is_featured (is_featured),
    INDEX idx_products_is_bestseller (is_bestseller),
    INDEX idx_products_created_at (created_at),
    FULLTEXT idx_products_search (name, description, short_description, search_keywords)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product categories (many-to-many)
CREATE TABLE product_categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    product_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    UNIQUE KEY unique_product_category (product_id, category_id),
    INDEX idx_product_categories_product_id (product_id),
    INDEX idx_product_categories_category_id (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product attributes
CREATE TABLE product_attributes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    type ENUM('text', 'color', 'image', 'select', 'size', 'material') DEFAULT 'select',
    display_type ENUM('dropdown', 'swatch', 'button', 'text') DEFAULT 'dropdown',
    is_required BOOLEAN DEFAULT FALSE,
    is_filterable BOOLEAN DEFAULT TRUE,
    is_visible BOOLEAN DEFAULT TRUE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_product_attributes_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product attribute values
CREATE TABLE product_attribute_values (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    attribute_id BIGINT UNSIGNED NOT NULL,
    value VARCHAR(100) NOT NULL,
    display_value VARCHAR(100),
    color_hex VARCHAR(7),
    image_url VARCHAR(255),
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (attribute_id) REFERENCES product_attributes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attribute_value (attribute_id, value),
    INDEX idx_product_attribute_values_attribute_id (attribute_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product images
CREATE TABLE product_images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    product_id BIGINT UNSIGNED NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    thumbnail_url VARCHAR(500),
    medium_url VARCHAR(500),
    large_url VARCHAR(500),
    alt_text VARCHAR(255),
    title VARCHAR(255),
    is_primary BOOLEAN DEFAULT FALSE,
    sort_order INT DEFAULT 0,
    image_type ENUM('main', 'gallery', 'swatch', 'lifestyle', 'detail', 'size_guide') DEFAULT 'gallery',
    color_value_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (color_value_id) REFERENCES product_attribute_values(id) ON DELETE SET NULL,
    INDEX idx_product_images_product_id (product_id),
    INDEX idx_product_images_sort_order (product_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product variants
CREATE TABLE product_variants (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    product_id BIGINT UNSIGNED NOT NULL,
    sku VARCHAR(100) UNIQUE NOT NULL,
    barcode VARCHAR(100),
    
    -- Pricing adjustments
    price_adjustment DECIMAL(10,2) DEFAULT 0.00,
    compare_price_adjustment DECIMAL(10,2) DEFAULT 0.00,
    cost_price_adjustment DECIMAL(10,2) DEFAULT 0.00,
    
    -- Inventory
    quantity INT NOT NULL DEFAULT 0,
    low_stock_threshold INT DEFAULT 5,
    
    -- Physical adjustments
    weight_adjustment DECIMAL(10,2) DEFAULT 0.00,
    
    -- Images
    image_id BIGINT UNSIGNED NULL,
    
    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    is_default BOOLEAN DEFAULT FALSE,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (image_id) REFERENCES product_images(id) ON DELETE SET NULL,
    INDEX idx_product_variants_product_id (product_id),
    INDEX idx_product_variants_sku (sku)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Variant attributes
CREATE TABLE variant_attributes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    variant_id BIGINT UNSIGNED NOT NULL,
    attribute_id BIGINT UNSIGNED NOT NULL,
    value_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
    FOREIGN KEY (attribute_id) REFERENCES product_attributes(id) ON DELETE CASCADE,
    FOREIGN KEY (value_id) REFERENCES product_attribute_values(id) ON DELETE CASCADE,
    UNIQUE KEY unique_variant_attribute (variant_id, attribute_id),
    INDEX idx_variant_attributes_variant_id (variant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Size guides
CREATE TABLE size_guides (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    name VARCHAR(100) NOT NULL,
    category_id BIGINT UNSIGNED,
    brand_id BIGINT UNSIGNED,
    product_type VARCHAR(100),
    gender ENUM('men', 'women', 'unisex', 'kids') DEFAULT 'unisex',
    region ENUM('US', 'UK', 'EU', 'ASIA', 'AU') DEFAULT 'US',
    measurement_unit ENUM('inches', 'cm') DEFAULT 'inches',
    description TEXT,
    image_url VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Size measurements
CREATE TABLE size_measurements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    size_guide_id BIGINT UNSIGNED NOT NULL,
    size_label VARCHAR(20) NOT NULL,
    bust_chest DECIMAL(6,2),
    waist DECIMAL(6,2),
    hips DECIMAL(6,2),
    shoulder_width DECIMAL(6,2),
    sleeve_length DECIMAL(6,2),
    inseam DECIMAL(6,2),
    outseam DECIMAL(6,2),
    thigh DECIMAL(6,2),
    calf DECIMAL(6,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (size_guide_id) REFERENCES size_guides(id) ON DELETE CASCADE,
    UNIQUE KEY unique_guide_size (size_guide_id, size_label)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product reviews
CREATE TABLE product_reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    product_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED,
    vendor_id BIGINT UNSIGNED,
    
    -- Ratings
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    title VARCHAR(255),
    comment TEXT,
    
    -- Fashion specific ratings
    fit_rating TINYINT CHECK (fit_rating BETWEEN 1 AND 5),
    quality_rating TINYINT CHECK (quality_rating BETWEEN 1 AND 5),
    comfort_rating TINYINT CHECK (comfort_rating BETWEEN 1 AND 5),
    style_rating TINYINT CHECK (style_rating BETWEEN 1 AND 5),
    
    -- Purchase info
    size_purchased VARCHAR(50),
    color_purchased VARCHAR(50),
    would_recommend BOOLEAN,
    
    -- Engagement
    helpful_count INT DEFAULT 0,
    report_count INT DEFAULT 0,
    share_count INT DEFAULT 0,
    
    -- Status
    is_approved BOOLEAN DEFAULT FALSE,
    is_featured BOOLEAN DEFAULT FALSE,
    is_verified_purchase BOOLEAN DEFAULT FALSE,
    status ENUM('pending', 'approved', 'rejected', 'spam') DEFAULT 'pending',
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE SET NULL,
    INDEX idx_product_reviews_product_id (product_id),
    INDEX idx_product_reviews_user_id (user_id),
    INDEX idx_product_reviews_rating (rating),
    INDEX idx_product_reviews_is_approved (is_approved),
    FULLTEXT idx_product_reviews_search (title, comment)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Review images
CREATE TABLE review_images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    review_id BIGINT UNSIGNED NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    thumbnail_url VARCHAR(500),
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (review_id) REFERENCES product_reviews(id) ON DELETE CASCADE,
    INDEX idx_review_images_review_id (review_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Review helpful votes
CREATE TABLE review_helpful_votes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    review_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    is_helpful BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (review_id) REFERENCES product_reviews(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review_user_vote (review_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Shopping carts
CREATE TABLE carts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    user_id BIGINT UNSIGNED,
    session_id VARCHAR(255),
    
    -- Cart info
    coupon_code VARCHAR(50),
    shipping_method_id BIGINT UNSIGNED,
    shipping_address_id BIGINT UNSIGNED,
    billing_address_id BIGINT UNSIGNED,
    
    -- Pricing
    subtotal DECIMAL(10,2) DEFAULT 0.00,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    shipping_amount DECIMAL(10,2) DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) DEFAULT 0.00,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (shipping_address_id) REFERENCES user_addresses(id) ON DELETE SET NULL,
    FOREIGN KEY (billing_address_id) REFERENCES user_addresses(id) ON DELETE SET NULL,
    INDEX idx_carts_user_id (user_id),
    INDEX idx_carts_session_id (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cart items
CREATE TABLE cart_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    cart_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    variant_id BIGINT UNSIGNED,
    
    -- Item details
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10,2) NOT NULL,
    compare_price DECIMAL(10,2),
    customizations JSON,
    selected_attributes JSON,
    
    -- Timestamps
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
    INDEX idx_cart_items_cart_id (cart_id),
    INDEX idx_cart_items_product_id (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orders table
CREATE TABLE orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    order_number VARCHAR(50) UNIQUE NOT NULL,
    user_id BIGINT UNSIGNED,
    
    -- Customer info (for guest orders)
    guest_email VARCHAR(100),
    guest_first_name VARCHAR(50),
    guest_last_name VARCHAR(50),
    guest_phone VARCHAR(20),
    
    -- Order status
    status ENUM(
        'pending', 
        'confirmed', 
        'processing', 
        'ready_for_shipping',
        'shipped', 
        'out_for_delivery',
        'delivered', 
        'cancelled', 
        'refunded', 
        'partially_refunded',
        'on_hold',
        'failed'
    ) DEFAULT 'pending',
    
    payment_status ENUM('pending', 'paid', 'failed', 'refunded', 'partially_refunded') DEFAULT 'pending',
    fulfillment_status ENUM('unfulfilled', 'partial', 'fulfilled') DEFAULT 'unfulfilled',
    
    -- Pricing
    subtotal DECIMAL(12,2) NOT NULL,
    tax_amount DECIMAL(12,2) NOT NULL,
    shipping_amount DECIMAL(10,2) NOT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL,
    currency CHAR(3) DEFAULT 'USD',
    
    -- Payment info
    payment_method VARCHAR(50),
    payment_gateway VARCHAR(50),
    transaction_id VARCHAR(255),
    payment_details JSON,
    
    -- Shipping info
    shipping_method VARCHAR(100),
    shipping_tracking_number VARCHAR(100),
    shipping_carrier VARCHAR(100),
    shipping_label_url VARCHAR(500),
    
    -- Addresses
    shipping_address_id BIGINT UNSIGNED,
    billing_address_id BIGINT UNSIGNED,
    
    -- Customer notes
    customer_notes TEXT,
    internal_notes TEXT,
    
    -- Delivery
    estimated_delivery_start DATE,
    estimated_delivery_end DATE,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    paid_at TIMESTAMP NULL,
    confirmed_at TIMESTAMP NULL,
    processing_at TIMESTAMP NULL,
    shipped_at TIMESTAMP NULL,
    delivered_at TIMESTAMP NULL,
    cancelled_at TIMESTAMP NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (shipping_address_id) REFERENCES user_addresses(id) ON DELETE SET NULL,
    FOREIGN KEY (billing_address_id) REFERENCES user_addresses(id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_orders_uuid (uuid),
    INDEX idx_orders_order_number (order_number),
    INDEX idx_orders_user_id (user_id),
    INDEX idx_orders_status (status),
    INDEX idx_orders_payment_status (payment_status),
    INDEX idx_orders_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Order items with vendor tracking
CREATE TABLE order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    variant_id BIGINT UNSIGNED,
    vendor_id BIGINT UNSIGNED,
    
    -- Product info (snapshot at time of purchase)
    product_name VARCHAR(255) NOT NULL,
    product_sku VARCHAR(100) NOT NULL,
    variant_sku VARCHAR(100),
    variant_description VARCHAR(255),
    attributes JSON,
    image_url VARCHAR(500),
    
    -- Pricing
    price DECIMAL(10,2) NOT NULL,
    compare_price DECIMAL(10,2),
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    quantity INT NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    
    -- Physical properties
    weight DECIMAL(10,2),
    dimensions VARCHAR(100),
    
    -- Status
    status ENUM('pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned') DEFAULT 'pending',
    
    -- Vendor info
    vendor_sku VARCHAR(100),
    vendor_price DECIMAL(10,2),
    vendor_commission_rate DECIMAL(5,2),
    vendor_commission_amount DECIMAL(10,2),
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_order_items_order_id (order_id),
    INDEX idx_order_items_product_id (product_id),
    INDEX idx_order_items_vendor_id (vendor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments table
CREATE TABLE payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    order_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency CHAR(3) DEFAULT 'USD',
    payment_method VARCHAR(50) NOT NULL,
    payment_gateway VARCHAR(50),
    transaction_id VARCHAR(255),
    status ENUM('pending', 'completed', 'failed', 'refunded', 'partially_refunded', 'authorized', 'captured') DEFAULT 'pending',
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Card details (masked)
    last_four_digits VARCHAR(4),
    card_brand VARCHAR(20),
    card_expiry_month VARCHAR(2),
    card_expiry_year VARCHAR(4),
    
    -- Gateway response
    gateway_response JSON,
    gateway_status VARCHAR(50),
    gateway_message TEXT,
    
    -- Refund info
    refund_amount DECIMAL(12,2) DEFAULT 0.00,
    refund_reason TEXT,
    refunded_by BIGINT UNSIGNED,
    refunded_at TIMESTAMP NULL,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (refunded_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_payments_order_id (order_id),
    INDEX idx_payments_transaction_id (transaction_id),
    INDEX idx_payments_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Order status history
CREATE TABLE order_status_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    order_id BIGINT UNSIGNED NOT NULL,
    status ENUM(
        'pending', 'confirmed', 'processing', 'ready_for_shipping',
        'shipped', 'out_for_delivery', 'delivered', 'cancelled', 
        'refunded', 'partially_refunded', 'on_hold', 'failed'
    ) NOT NULL,
    notes TEXT,
    created_by BIGINT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_order_status_history_order_id (order_id),
    INDEX idx_order_status_history_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Discounts/coupons
CREATE TABLE discounts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    
    -- Discount type
    discount_type ENUM('percentage', 'fixed_amount', 'free_shipping', 'bogo') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    
    -- Restrictions
    min_order_amount DECIMAL(10,2) DEFAULT 0.00,
    max_discount_amount DECIMAL(10,2),
    start_date TIMESTAMP NOT NULL,
    end_date TIMESTAMP,
    usage_limit INT,
    per_user_limit INT DEFAULT 1,
    times_used INT DEFAULT 0,
    
    -- Scope
    applicable_to ENUM('all', 'products', 'categories', 'collections', 'vendors') DEFAULT 'all',
    applicable_ids JSON,
    excluded_ids JSON,
    
    -- Customer eligibility
    customer_eligibility ENUM('all', 'new_customers', 'returning_customers', 'specific_customers', 'first_order') DEFAULT 'all',
    eligible_customer_ids JSON,
    
    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    is_public BOOLEAN DEFAULT TRUE,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_discounts_code (code),
    INDEX idx_discounts_active (is_active, start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Discount usage tracking
CREATE TABLE discount_usage (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    discount_id BIGINT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED,
    discount_amount DECIMAL(10,2) NOT NULL,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (discount_id) REFERENCES discounts(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_discount_usage_discount_id (discount_id),
    INDEX idx_discount_usage_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Wishlists
CREATE TABLE wishlists (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) DEFAULT 'My Wishlist',
    description TEXT,
    is_private BOOLEAN DEFAULT TRUE,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_wishlists_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Wishlist items
CREATE TABLE wishlist_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    wishlist_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    variant_id BIGINT UNSIGNED,
    notes TEXT,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (wishlist_id) REFERENCES wishlists(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
    UNIQUE KEY unique_wishlist_product (wishlist_id, product_id, variant_id),
    INDEX idx_wishlist_items_wishlist_id (wishlist_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Recently viewed products
CREATE TABLE recently_viewed_products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    user_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    session_id VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_recently_viewed_user_id (user_id),
    INDEX idx_recently_viewed_product_id (product_id),
    INDEX idx_recently_viewed_viewed_at (viewed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inventory logs
CREATE TABLE inventory_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    product_id BIGINT UNSIGNED,
    variant_id BIGINT UNSIGNED,
    vendor_id BIGINT UNSIGNED,
    quantity_change INT NOT NULL,
    previous_quantity INT NOT NULL,
    new_quantity INT NOT NULL,
    change_type ENUM('purchase', 'return', 'adjustment', 'damage', 'restock', 'transfer', 'other', 'initial') NOT NULL,
    reference_id VARCHAR(100),
    reference_type ENUM('order', 'return', 'adjustment', 'vendor', 'system') DEFAULT 'system',
    notes TEXT,
    created_by BIGINT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_inventory_logs_product_id (product_id),
    INDEX idx_inventory_logs_variant_id (variant_id),
    INDEX idx_inventory_logs_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Low stock alerts
CREATE TABLE low_stock_alerts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    product_id BIGINT UNSIGNED,
    variant_id BIGINT UNSIGNED,
    vendor_id BIGINT UNSIGNED,
    current_quantity INT NOT NULL,
    threshold_quantity INT NOT NULL,
    is_notified BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notified_at TIMESTAMP NULL,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE SET NULL,
    INDEX idx_low_stock_alerts_product_id (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Returns and exchanges
CREATE TABLE returns (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    order_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    vendor_id BIGINT UNSIGNED,
    return_number VARCHAR(50) UNIQUE NOT NULL,
    status ENUM('requested', 'approved', 'rejected', 'received', 'processed', 'refunded', 'exchanged') DEFAULT 'requested',
    reason TEXT,
    return_type ENUM('refund', 'exchange', 'store_credit') DEFAULT 'refund',
    exchange_product_id BIGINT UNSIGNED,
    refund_amount DECIMAL(10,2),
    store_credit_amount DECIMAL(10,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE SET NULL,
    FOREIGN KEY (exchange_product_id) REFERENCES products(id) ON DELETE SET NULL,
    INDEX idx_returns_order_id (order_id),
    INDEX idx_returns_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Return items
CREATE TABLE return_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    return_id BIGINT UNSIGNED NOT NULL,
    order_item_id BIGINT UNSIGNED NOT NULL,
    quantity INT NOT NULL,
    reason TEXT,
    condition ENUM('like_new', 'worn', 'damaged', 'defective', 'wrong_item') DEFAULT 'like_new',
    restock_quantity INT,
    refund_amount DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (return_id) REFERENCES returns(id) ON DELETE CASCADE,
    FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE CASCADE,
    INDEX idx_return_items_return_id (return_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendor support tickets
CREATE TABLE vendor_support_tickets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    vendor_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    category ENUM('account', 'products', 'orders', 'payments', 'technical', 'other') DEFAULT 'other',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    status ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
    assigned_to BIGINT UNSIGNED,
    resolved_by BIGINT UNSIGNED,
    resolved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_vendor_tickets_vendor_id (vendor_id),
    INDEX idx_vendor_tickets_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendor store visits
CREATE TABLE vendor_store_visits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    vendor_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED,
    session_id VARCHAR(255),
    ip_address VARCHAR(45),
    user_agent TEXT,
    referrer VARCHAR(500),
    landing_page VARCHAR(500),
    exit_page VARCHAR(500),
    duration INT, -- in seconds
    page_views INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_vendor_visits_vendor_id (vendor_id),
    INDEX idx_vendor_visits_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendor notifications
CREATE TABLE vendor_notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    vendor_id BIGINT UNSIGNED NOT NULL,
    type ENUM(
        'order_received', 
        'order_updated',
        'order_cancelled',
        'payment_received',
        'low_stock',
        'review_received',
        'support_ticket',
        'payout_processed',
        'account_update',
        'system_alert'
    ) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    data JSON,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE CASCADE,
    INDEX idx_vendor_notifications_vendor_id (vendor_id),
    INDEX idx_vendor_notifications_is_read (is_read),
    INDEX idx_vendor_notifications_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendor store settings
CREATE TABLE vendor_store_settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    vendor_id BIGINT UNSIGNED NOT NULL UNIQUE,
    
    -- Store appearance
    theme VARCHAR(50) DEFAULT 'default',
    primary_color VARCHAR(7) DEFAULT '#000000',
    secondary_color VARCHAR(7) DEFAULT '#666666',
    accent_color VARCHAR(7) DEFAULT '#D4AF37',
    font_family VARCHAR(100) DEFAULT 'Inter, sans-serif',
    
    -- Store policies
    shipping_policy TEXT,
    return_policy TEXT,
    privacy_policy TEXT,
    terms_of_service TEXT,
    
    -- Contact info
    contact_email VARCHAR(255),
    contact_phone VARCHAR(20),
    business_hours JSON,
    
    -- SEO settings
    meta_title VARCHAR(255),
    meta_description TEXT,
    meta_keywords TEXT,
    custom_css TEXT,
    custom_js TEXT,
    
    -- Notification settings
    email_notifications JSON,
    push_notifications JSON,
    sms_notifications JSON,
    
    -- Shipping settings
    shipping_zones JSON,
    shipping_methods JSON,
    
    -- Payment settings
    payment_methods JSON,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendor staff/team members
CREATE TABLE vendor_staff (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID_V4()),
    vendor_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    role ENUM('owner', 'manager', 'staff', 'support') DEFAULT 'staff',
    permissions JSON,
    is_active BOOLEAN DEFAULT TRUE,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    left_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_vendor_user (vendor_id, user_id),
    INDEX idx_vendor_staff_vendor_id (vendor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert initial product attributes
INSERT INTO product_attributes (name, slug, type, display_type, is_required, is_filterable, sort_order) VALUES
('Color', 'color', 'color', 'swatch', TRUE, TRUE, 1),
('Size', 'size', 'size', 'dropdown', TRUE, TRUE, 2),
('Material', 'material', 'material', 'dropdown', FALSE, TRUE, 3),
('Pattern', 'pattern', 'text', 'dropdown', FALSE, TRUE, 4),
('Fit', 'fit', 'text', 'dropdown', FALSE, TRUE, 5),
('Length', 'length', 'text', 'dropdown', FALSE, TRUE, 6);

-- Insert common size values
INSERT INTO product_attribute_values (attribute_id, value, display_value, sort_order) VALUES
(2, 'xs', 'XS', 1),
(2, 's', 'S', 2),
(2, 'm', 'M', 3),
(2, 'l', 'L', 4),
(2, 'xl', 'XL', 5),
(2, 'xxl', 'XXL', 6),
(2, '2xl', '2XL', 7),
(2, '3xl', '3XL', 8),
(2, '4xl', '4XL', 9),
(2, 'onesize', 'One Size', 10);

-- Insert numeric sizes for shoes
INSERT INTO product_attribute_values (attribute_id, value, display_value, sort_order) VALUES
(2, '5', '5', 11),
(2, '5.5', '5.5', 12),
(2, '6', '6', 13),
(2, '6.5', '6.5', 14),
(2, '7', '7', 15),
(2, '7.5', '7.5', 16),
(2, '8', '8', 17),
(2, '8.5', '8.5', 18),
(2, '9', '9', 19),
(2, '9.5', '9.5', 20),
(2, '10', '10', 21),
(2, '10.5', '10.5', 22),
(2, '11', '11', 23),
(2, '11.5', '11.5', 24),
(2, '12', '12', 25);

-- Insert common color values
INSERT INTO product_attribute_values (attribute_id, value, display_value, color_hex, sort_order) VALUES
(1, 'black', 'Black', '#000000', 1),
(1, 'white', 'White', '#FFFFFF', 2),
(1, 'navy', 'Navy', '#000080', 3),
(1, 'red', 'Red', '#FF0000', 4),
(1, 'blue', 'Blue', '#0000FF', 5),
(1, 'green', 'Green', '#008000', 6),
(1, 'pink', 'Pink', '#FFC0CB', 7),
(1, 'yellow', 'Yellow', '#FFFF00', 8),
(1, 'purple', 'Purple', '#800080', 9),
(1, 'gray', 'Gray', '#808080', 10),
(1, 'brown', 'Brown', '#A52A2A', 11),
(1, 'beige', 'Beige', '#F5F5DC', 12),
(1, 'orange', 'Orange', '#FFA500', 13),
(1, 'teal', 'Teal', '#008080', 14),
(1, 'maroon', 'Maroon', '#800000', 15),
(1, 'burgundy', 'Burgundy', '#800020', 16),
(1, 'cream', 'Cream', '#FFFDD0', 17),
(1, 'khaki', 'Khaki', '#C3B091', 18),
(1, 'olive', 'Olive', '#808000', 19),
(1, 'coral', 'Coral', '#FF7F50', 20);

-- Insert material values
INSERT INTO product_attribute_values (attribute_id, value, display_value, sort_order) VALUES
(3, 'cotton', 'Cotton', 1),
(3, 'polyester', 'Polyester', 2),
(3, 'wool', 'Wool', 3),
(3, 'silk', 'Silk', 4),
(3, 'linen', 'Linen', 5),
(3, 'denim', 'Denim', 6),
(3, 'leather', 'Leather', 7),
(3, 'suede', 'Suede', 8),
(3, 'cashmere', 'Cashmere', 9),
(3, 'velvet', 'Velvet', 10),
(3, 'satin', 'Satin', 11),
(3, 'chiffon', 'Chiffon', 12),
(4, 'solid', 'Solid', 1),
(4, 'striped', 'Striped', 2),
(4, 'floral', 'Floral', 3),
(4, 'polka_dot', 'Polka Dot', 4),
(4, 'checkered', 'Checkered', 5),
(4, 'paisley', 'Paisley', 6),
(5, 'regular', 'Regular Fit', 1),
(5, 'slim', 'Slim Fit', 2),
(5, 'skinny', 'Skinny Fit', 3),
(5, 'relaxed', 'Relaxed Fit', 4),
(5, 'oversized', 'Oversized', 5),
(6, 'short', 'Short', 1),
(6, 'regular', 'Regular', 2),
(6, 'long', 'Long', 3),
(6, 'extra_long', 'Extra Long', 4);

-- Create views for analytics
CREATE VIEW vendor_performance AS
SELECT 
    vp.id as vendor_id,
    vp.uuid as vendor_uuid,
    vp.store_name,
    vp.store_slug,
    vp.rating,
    vp.total_ratings,
    vp.total_products,
    vp.total_sales,
    vp.total_revenue,
    vp.response_rate,
    vp.response_time,
    COUNT(DISTINCT o.id) as total_orders,
    COUNT(DISTINCT pr.id) as total_reviews,
    COALESCE(SUM(oi.total_price), 0) as lifetime_revenue,
    COALESCE(AVG(pr.rating), 0) as average_rating,
    COUNT(DISTINCT o.user_id) as unique_customers
FROM vendor_profiles vp
LEFT JOIN products p ON vp.id = p.vendor_id
LEFT JOIN order_items oi ON p.id = oi.product_id
LEFT JOIN orders o ON oi.order_id = o.id AND o.status NOT IN ('cancelled', 'failed')
LEFT JOIN product_reviews pr ON p.id = pr.product_id AND pr.is_approved = TRUE
WHERE vp.status = 'active'
GROUP BY vp.id, vp.uuid, vp.store_name, vp.store_slug, vp.rating, vp.total_ratings, 
         vp.total_products, vp.total_sales, vp.total_revenue, vp.response_rate, vp.response_time;

CREATE VIEW product_performance AS
SELECT 
    p.id as product_id,
    p.uuid as product_uuid,
    p.name,
    p.slug,
    p.sku,
    p.price,
    p.quantity,
    p.status,
    vp.store_name,
    vp.store_slug,
    COUNT(DISTINCT oi.id) as times_ordered,
    SUM(oi.quantity) as total_quantity_sold,
    SUM(oi.total_price) as total_revenue,
    COALESCE(AVG(pr.rating), 0) as average_rating,
    COUNT(pr.id) as review_count,
    COUNT(DISTINCT wi.id) as wishlist_count,
    COUNT(DISTINCT rvp.id) as view_count
FROM products p
LEFT JOIN vendor_profiles vp ON p.vendor_id = vp.id
LEFT JOIN order_items oi ON p.id = oi.product_id
LEFT JOIN orders o ON oi.order_id = o.id AND o.status NOT IN ('cancelled', 'failed')
LEFT JOIN product_reviews pr ON p.id = pr.product_id AND pr.is_approved = TRUE
LEFT JOIN wishlist_items wi ON p.id = wi.product_id
LEFT JOIN recently_viewed_products rvp ON p.id = rvp.product_id
GROUP BY p.id, p.uuid, p.name, p.slug, p.sku, p.price, p.quantity, p.status, vp.store_name, vp.store_slug;

CREATE VIEW user_lifetime_value AS
SELECT 
    u.id as user_id,
    u.uuid as user_uuid,
    u.email,
    u.first_name,
    u.last_name,
    u.total_orders,
    u.total_spent,
    u.loyalty_points,
    u.loyalty_tier,
    COUNT(DISTINCT o.id) as order_count,
    COALESCE(SUM(o.total_amount), 0) as lifetime_value,
    COALESCE(AVG(o.total_amount), 0) as average_order_value,
    MIN(o.created_at) as first_order_date,
    MAX(o.created_at) as last_order_date,
    COUNT(DISTINCT pr.id) as review_count,
    COUNT(DISTINCT wi.id) as wishlist_items
FROM users u
LEFT JOIN orders o ON u.id = o.user_id AND o.status NOT IN ('cancelled', 'failed')
LEFT JOIN product_reviews pr ON u.id = pr.user_id
LEFT JOIN wishlist_items wi ON u.id = wi.wishlist_id
WHERE u.is_active = TRUE
GROUP BY u.id, u.uuid, u.email, u.first_name, u.last_name, u.total_orders, u.total_spent, u.loyalty_points, u.loyalty_tier;

-- Create triggers for UUID generation
DELIMITER //

CREATE TRIGGER before_users_insert
BEFORE INSERT ON users
FOR EACH ROW
BEGIN
    IF NEW.uuid IS NULL THEN
        SET NEW.uuid = UUID_V4();
    END IF;
END//

CREATE TRIGGER before_products_insert
BEFORE INSERT ON products
FOR EACH ROW
BEGIN
    IF NEW.uuid IS NULL THEN
        SET NEW.uuid = UUID_V4();
    END IF;
    
    -- Generate slug if not provided
    IF NEW.slug IS NULL OR NEW.slug = '' THEN
        SET NEW.slug = LOWER(REPLACE(REPLACE(REPLACE(NEW.name, ' ', '-'), '''', ''), '"', ''));
    END IF;
END//

CREATE TRIGGER before_vendor_profiles_insert
BEFORE INSERT ON vendor_profiles
FOR EACH ROW
BEGIN
    IF NEW.uuid IS NULL THEN
        SET NEW.uuid = UUID_V4();
    END IF;
    
    -- Generate store slug if not provided
    IF NEW.store_slug IS NULL OR NEW.store_slug = '' THEN
        SET NEW.store_slug = LOWER(REPLACE(REPLACE(REPLACE(NEW.store_name, ' ', '-'), '''', ''), '"', ''));
    END IF;
END//

DELIMITER ;

-- Create stored procedures
DELIMITER //

CREATE PROCEDURE CalculateVendorEarnings(IN vendor_uuid CHAR(36))
BEGIN
    DECLARE vendor_id_val BIGINT UNSIGNED;
    DECLARE total_earnings DECIMAL(12,2);
    DECLARE pending_earnings DECIMAL(12,2);
    DECLARE paid_earnings DECIMAL(12,2);
    
    -- Get vendor ID
    SELECT id INTO vendor_id_val FROM vendor_profiles WHERE uuid = vendor_uuid;
    
    -- Calculate total earnings
    SELECT COALESCE(SUM(vendor_earnings), 0) INTO total_earnings
    FROM vendor_earnings
    WHERE vendor_id = vendor_id_val;
    
    -- Calculate pending earnings
    SELECT COALESCE(SUM(vendor_earnings), 0) INTO pending_earnings
    FROM vendor_earnings
    WHERE vendor_id = vendor_id_val AND payout_status = 'pending';
    
    -- Calculate paid earnings
    SELECT COALESCE(SUM(vendor_earnings), 0) INTO paid_earnings
    FROM vendor_earnings
    WHERE vendor_id = vendor_id_val AND payout_status = 'paid';
    
    -- Return results
    SELECT 
        vendor_id_val as vendor_id,
        total_earnings,
        pending_earnings,
        paid_earnings,
        (total_earnings - paid_earnings) as available_for_payout;
END//

CREATE PROCEDURE UpdateProductStock(IN product_uuid CHAR(36), IN variant_uuid CHAR(36), IN quantity_change INT, IN change_type VARCHAR(20), IN notes TEXT, IN user_uuid CHAR(36))
BEGIN
    DECLARE product_id_val BIGINT UNSIGNED;
    DECLARE variant_id_val BIGINT UNSIGNED;
    DECLARE user_id_val BIGINT UNSIGNED;
    DECLARE current_quantity INT;
    DECLARE new_quantity INT;
    
    -- Get IDs
    SELECT id INTO product_id_val FROM products WHERE uuid = product_uuid;
    SELECT id INTO variant_id_val FROM product_variants WHERE uuid = variant_uuid;
    SELECT id INTO user_id_val FROM users WHERE uuid = user_uuid;
    
    -- Get current quantity
    IF variant_id_val IS NOT NULL THEN
        SELECT quantity INTO current_quantity FROM product_variants WHERE id = variant_id_val;
        SET new_quantity = current_quantity + quantity_change;
        
        -- Update variant quantity
        UPDATE product_variants 
        SET quantity = new_quantity, updated_at = NOW()
        WHERE id = variant_id_val;
    ELSE
        SELECT quantity INTO current_quantity FROM products WHERE id = product_id_val;
        SET new_quantity = current_quantity + quantity_change;
        
        -- Update product quantity
        UPDATE products 
        SET quantity = new_quantity, updated_at = NOW()
        WHERE id = product_id_val;
    END IF;
    
    -- Log inventory change
    INSERT INTO inventory_logs (
        product_id,
        variant_id,
        quantity_change,
        previous_quantity,
        new_quantity,
        change_type,
        reference_type,
        notes,
        created_by
    ) VALUES (
        product_id_val,
        variant_id_val,
        quantity_change,
        current_quantity,
        new_quantity,
        change_type,
        'system',
        notes,
        user_id_val
    );
    
    -- Check low stock
    IF new_quantity <= 5 THEN
        INSERT INTO low_stock_alerts (product_id, variant_id, current_quantity, threshold_quantity)
        VALUES (product_id_val, variant_id_val, new_quantity, 5)
        ON DUPLICATE KEY UPDATE 
            current_quantity = new_quantity,
            is_notified = FALSE,
            notified_at = NULL;
    END IF;
    
    SELECT 'Stock updated successfully' as message;
END//

DELIMITER ;

-- Insert initial admin user (password: Admin123!)
INSERT INTO users (
    uuid,
    email,
    username,
    password,
    first_name,
    last_name,
    role,
    is_active,
    is_verified,
    email_verified,
    newsletter_subscribed
) VALUES (
    UUID_V4(),
    'admin@stylehaus.com',
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: password
    'Admin',
    'User',
    'admin',
    TRUE,
    TRUE,
    TRUE,
    FALSE
);

-- Insert test vendor user
INSERT INTO users (
    uuid,
    email,
    username,
    password,
    first_name,
    last_name,
    role,
    is_active,
    is_verified,
    email_verified,
    newsletter_subscribed
) VALUES (
    UUID_V4(),
    'vendor@stylehaus.com',
    'testvendor',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'Test',
    'Vendor',
    'user',
    TRUE,
    TRUE,
    TRUE,
    FALSE
);

-- Insert initial categories
INSERT INTO categories (uuid, name, slug, description, parent_id, is_active, is_featured, sort_order) VALUES
(UUID_V4(), 'Men', 'men', 'Men\'s fashion and clothing', NULL, TRUE, TRUE, 1),
(UUID_V4(), 'Women', 'women', 'Women\'s fashion and clothing', NULL, TRUE, TRUE, 2),
(UUID_V4(), 'Unisex', 'unisex', 'Unisex fashion for everyone', NULL, TRUE, FALSE, 3),
(UUID_V4(), 'Kids', 'kids', 'Children\'s clothing and fashion', NULL, TRUE, FALSE, 4);

-- Insert subcategories for Men
INSERT INTO categories (uuid, name, slug, description, parent_id, is_active, sort_order) VALUES
(UUID_V4(), 'T-Shirts', 'men-tshirts', 'Men\'s t-shirts', 1, TRUE, 1),
(UUID_V4(), 'Shirts', 'men-shirts', 'Men\'s shirts and button-ups', 1, TRUE, 2),
(UUID_V4(), 'Pants', 'men-pants', 'Men\'s pants and trousers', 1, TRUE, 3),
(UUID_V4(), 'Jeans', 'men-jeans', 'Men\'s jeans', 1, TRUE, 4),
(UUID_V4(), 'Jackets', 'men-jackets', 'Men\'s jackets and coats', 1, TRUE, 5),
(UUID_V4(), 'Shoes', 'men-shoes', 'Men\'s footwear', 1, TRUE, 6),
(UUID_V4(), 'Accessories', 'men-accessories', 'Men\'s accessories', 1, TRUE, 7);

-- Insert subcategories for Women
INSERT INTO categories (uuid, name, slug, description, parent_id, is_active, sort_order) VALUES
(UUID_V4(), 'Dresses', 'women-dresses', 'Women\'s dresses', 2, TRUE, 1),
(UUID_V4(), 'Tops', 'women-tops', 'Women\'s tops and blouses', 2, TRUE, 2),
(UUID_V4(), 'Bottoms', 'women-bottoms', 'Women\'s pants and skirts', 2, TRUE, 3),
(UUID_V4(), 'Jeans', 'women-jeans', 'Women\'s jeans', 2, TRUE, 4),
(UUID_V4(), 'Outerwear', 'women-outerwear', 'Women\'s jackets and coats', 2, TRUE, 5),
(UUID_V4(), 'Shoes', 'women-shoes', 'Women\'s footwear', 2, TRUE, 6),
(UUID_V4(), 'Accessories', 'women-accessories', 'Women\'s accessories', 2, TRUE, 7);

-- Insert initial brands
INSERT INTO brands (uuid, name, slug, description, is_active, is_featured) VALUES
(UUID_V4(), 'STYLEHAUS', 'stylehaus', 'Our own premium brand', TRUE, TRUE),
(UUID_V4(), 'Sustainable Threads', 'sustainable-threads', 'Eco-friendly fashion', TRUE, TRUE),
(UUID_V4(), 'Urban Edge', 'urban-edge', 'Streetwear and urban fashion', TRUE, FALSE),
(UUID_V4(), 'Classic Couture', 'classic-couture', 'Timeless classic designs', TRUE, FALSE),
(UUID_V4(), 'Modern Minimal', 'modern-minimal', 'Minimalist contemporary fashion', TRUE, FALSE);

-- Create indexes for performance
CREATE INDEX idx_products_vendor_status ON products(vendor_id, status);
CREATE INDEX idx_orders_status_date ON orders(status, created_at);
CREATE INDEX idx_order_items_status ON order_items(status);
CREATE INDEX idx_vendor_earnings_payout_date ON vendor_earnings(payout_status, created_at);
CREATE INDEX idx_product_reviews_vendor ON product_reviews(vendor_id, is_approved);
CREATE INDEX idx_vendor_payouts_scheduled ON vendor_payouts(scheduled_for, status);
CREATE INDEX idx_users_last_activity ON users(last_activity_at);
CREATE INDEX idx_products_published ON products(published_at, status);
CREATE INDEX idx_vendor_profiles_verification ON vendor_profiles(verification_status, status);

-- Create fulltext indexes for search
ALTER TABLE products ADD FULLTEXT ft_products_search (name, description, short_description, search_keywords);
ALTER TABLE vendor_profiles ADD FULLTEXT ft_vendor_search (business_name, store_name, store_description);
ALTER TABLE users ADD FULLTEXT ft_users_search (email, username, first_name, last_name);

-- Set SQL mode back
SET SQL_MODE=@OLD_SQL_MODE;

SELECT 'Database schema created successfully!' as message;
```

This enhanced database schema includes:

## Key Features:

### 1. **UUID Integration**
- Every table has both `id` (auto-increment) and `uuid` (UUID v4) columns
- UUIDs are generated automatically using a custom MySQL function
- UUIDs are used for all external references

### 2. **Complete Vendor System**
- `vendor_registrations` - Vendor application process
- `vendor_profiles` - Active vendor profiles
- `vendor_documents` - Document verification
- `vendor_commissions` - Commission structures
- `vendor_payouts` - Payment processing
- `vendor_earnings` - Earnings tracking
- `vendor_analytics` - Store performance metrics

### 3. **Enhanced User System**
- Multiple user roles: `user`, `vendor`, `admin`, `moderator`
- Fashion preferences and style tracking
- Loyalty program integration
- Enhanced security features

### 4. **Product Management**
- Vendor-specific product listings
- Advanced variant system for sizes, colors, etc.
- Inventory tracking with low stock alerts
- Sustainable fashion attributes

### 5. **Order Management**
- Vendor-specific order tracking
- Commission calculations
- Multi-vendor order splitting
- Detailed earnings tracking

### 6. **Performance Optimizations**
- Indexes on all frequently queried columns
- Full-text search for products, vendors, and users
- Stored procedures for common operations
- Views for analytics

### 7. **Security Features**
- UUIDs for all external references
- Audit logging for inventory changes
- Document verification system
- Multi-level user permissions

### 8. **Additional Tables**
- Vendor support tickets
- Store visits analytics
- Vendor notifications
- Staff/team management
- Store settings

## To Use This Schema:

1. **Backup your current database**:
   ```bash
   mysqldump -u username -p current_database > backup.sql
   ```

2. **Create the new database**:
   ```bash
   mysql -u username -p < schema.sql
   ```

3. **Migrate existing data** (if any):
   - You'll need to write migration scripts to transfer data from old tables to new structure
   - Generate UUIDs for existing records
   - Update foreign key relationships

4. **Update your application**:
   - Modify controllers to use UUIDs instead of IDs for public APIs
   - Update form validations and database queries
   - Implement vendor registration flow

This schema is production-ready and includes all necessary features for a multi-vendor fashion marketplace like STYLEHAUS.