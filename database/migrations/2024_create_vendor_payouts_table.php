<?php

namespace Database\Migrations;

use App\Core\Database\Migration;

class CreateVendorPayoutsTable extends Migration
{
    public function up()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS vendor_payouts (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            uuid CHAR(36) NOT NULL UNIQUE DEFAULT (UUID()),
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
        ";

        $this->execute($sql);
    }

    public function down()
    {
        $sql = "DROP TABLE IF EXISTS vendor_payouts";
        $this->execute($sql);
    }
}