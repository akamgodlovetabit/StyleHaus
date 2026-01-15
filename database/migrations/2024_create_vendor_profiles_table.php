<?php

namespace Database\Migrations;

use App\Core\Database\Migration;

class CreateVendorProfilesTable extends Migration
{
    public function up()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS vendor_profiles (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID()),
            user_id BIGINT UNSIGNED NOT NULL,
            business_name VARCHAR(255) NOT NULL,
            business_email VARCHAR(255) NOT NULL,
            business_phone VARCHAR(50),
            business_registration_number VARCHAR(100),
            tax_id VARCHAR(100),
            business_type ENUM('individual', 'llc', 'corporation', 'partnership') DEFAULT 'individual',
            description TEXT,
            logo_url VARCHAR(500),
            cover_image_url VARCHAR(500),
            website_url VARCHAR(500),
            store_url_slug VARCHAR(100) UNIQUE,
            address_line1 VARCHAR(255),
            address_line2 VARCHAR(255),
            city VARCHAR(100),
            state VARCHAR(100),
            country VARCHAR(100),
            postal_code VARCHAR(20),
            latitude DECIMAL(10,8),
            longitude DECIMAL(11,8),
            service_radius_km INT DEFAULT 50,
            status ENUM('pending', 'under_review', 'approved', 'rejected', 'suspended', 'inactive') DEFAULT 'pending',
            verification_status ENUM('unverified', 'pending', 'verified', 'rejected') DEFAULT 'unverified',
            verification_document_urls JSON,
            verification_notes TEXT,
            total_earnings DECIMAL(12,2) DEFAULT 0.00,
            pending_balance DECIMAL(12,2) DEFAULT 0.00,
            available_balance DECIMAL(12,2) DEFAULT 0.00,
            total_products INT DEFAULT 0,
            total_orders INT DEFAULT 0,
            total_customers INT DEFAULT 0,
            average_rating DECIMAL(3,2) DEFAULT 0.00,
            total_reviews INT DEFAULT 0,
            featured BOOLEAN DEFAULT FALSE,
            order_fulfillment_rate DECIMAL(5,2) DEFAULT 0.00,
            average_response_time_hours DECIMAL(5,2),
            return_rate DECIMAL(5,2) DEFAULT 0.00,
            social_links JSON,
            settings JSON,
            metadata JSON,
            onboarding_step TINYINT DEFAULT 1,
            last_payout_date DATE,
            next_payout_date DATE,
            is_auto_payout_enabled BOOLEAN DEFAULT FALSE,
            auto_payout_threshold DECIMAL(10,2) DEFAULT 500.00,
            auto_payout_method ENUM('bank_transfer', 'paypal', 'stripe'),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            approved_at TIMESTAMP NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_vendor_profiles_user_id (user_id),
            INDEX idx_vendor_profiles_status (status),
            INDEX idx_vendor_profiles_store_url_slug (store_url_slug),
            INDEX idx_vendor_profiles_featured (featured),
            INDEX idx_vendor_profiles_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->execute($sql);
    }

    public function down()
    {
        $sql = "DROP TABLE IF EXISTS vendor_profiles";
        $this->execute($sql);
    }
}