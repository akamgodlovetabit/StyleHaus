<?php

namespace Database\Migrations;

use App\Core\Database\Migration;

class CreateVendorCommissionsTable extends Migration
{
    public function up()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS vendor_commissions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID()),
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
        ";

        $this->execute($sql);
    }

    public function down()
    {
        $sql = "DROP TABLE IF EXISTS vendor_commissions";
        $this->execute($sql);
    }
}