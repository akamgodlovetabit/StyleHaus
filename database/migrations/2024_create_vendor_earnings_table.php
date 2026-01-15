<?php

namespace Database\Migrations;

use App\Core\Database\Migration;

class CreateVendorEarningsTable extends Migration
{
    public function up()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS vendor_earnings (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID()),
            vendor_id BIGINT UNSIGNED NOT NULL,
            order_id BIGINT UNSIGNED NOT NULL,
            order_item_id BIGINT UNSIGNED NOT NULL,
            product_id BIGINT UNSIGNED NOT NULL,
            quantity INT NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            subtotal DECIMAL(12,2) NOT NULL,
            commission_rate DECIMAL(5,2) NOT NULL,
            commission_amount DECIMAL(10,2) NOT NULL,
            vendor_earnings DECIMAL(12,2) NOT NULL,
            platform_fee DECIMAL(10,2) NOT NULL,
            tax_amount DECIMAL(10,2) DEFAULT 0.00,
            shipping_fee DECIMAL(10,2) DEFAULT 0.00,
            total_earning DECIMAL(12,2) NOT NULL,
            earning_status ENUM('pending', 'available', 'processing', 'paid', 'cancelled', 'refunded') DEFAULT 'pending',
            payout_id BIGINT UNSIGNED NULL,
            paid_at TIMESTAMP NULL,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (vendor_id) REFERENCES vendor_profiles(id) ON DELETE CASCADE,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (payout_id) REFERENCES vendor_payouts(id) ON DELETE SET NULL,
            INDEX idx_vendor_earnings_vendor_id (vendor_id),
            INDEX idx_vendor_earnings_order_id (order_id),
            INDEX idx_vendor_earnings_status (earning_status),
            INDEX idx_vendor_earnings_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->execute($sql);
    }

    public function down()
    {
        $sql = "DROP TABLE IF EXISTS vendor_earnings";
        $this->execute($sql);
    }
}