<?php

namespace App\Models\Entities;

use App\Core\Database\Connection;
use Exception;

class VendorProfile
{
    private $db;
    private $table = 'vendor_profiles';

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    public function createFromRegistration(array $registrationData): ?int
    {
        try {
            // Generate UUID
            $data['uuid'] = $this->generateUuid();
            
            // Map registration data to profile
            $data['user_id'] = $registrationData['user_id'];
            $data['registration_id'] = $registrationData['id'];
            
            // Business information
            $data['business_name'] = $registrationData['business_name'];
            $data['business_type'] = $registrationData['business_type'];
            $data['business_email'] = $registrationData['business_email'];
            $data['business_phone'] = $registrationData['business_phone'];
            $data['business_address'] = $registrationData['business_address'];
            $data['tax_id'] = $registrationData['tax_id'];
            $data['business_registration_number'] = $registrationData['business_registration_number'];
            $data['vat_number'] = $registrationData['vat_number'];
            $data['website'] = $registrationData['website'];
            
            // Store details
            $data['store_name'] = $registrationData['store_name'];
            $data['store_slug'] = $registrationData['store_slug'];
            $data['store_description'] = $registrationData['description'];
            
            // Default store policies
            $data['store_policy'] = 'Our store policies will be available soon.';
            $data['shipping_policy'] = 'Shipping information will be updated soon.';
            $data['return_policy'] = 'Return and refund policy will be available soon.';
            
            // Store branding
            $data['logo_url'] = null;
            $data['banner_url'] = null;
            $data['store_colors'] = json_encode(['primary' => '#007bff', 'secondary' => '#6c757d']);
            
            // Categories and social links
            $data['categories'] = $registrationData['categories'] ?? '[]';
            $data['social_links'] = $registrationData['social_links'] ?? '{}';
            
            // Store settings
            $data['currency'] = 'USD';
            $data['language'] = 'en';
            $data['timezone'] = 'UTC';
            
            // Commission and payout
            $data['commission_rate'] = 15.00;
            $data['commission_type'] = 'percentage';
            $data['payout_method'] = 'bank_transfer';
            $data['payout_details'] = '{}';
            $data['payout_schedule'] = 'monthly';
            $data['minimum_payout_amount'] = 50.00;
            
            // Status
            $data['status'] = 'active';
            $data['verification_status'] = 'pending';
            $data['is_featured'] = false;
            $data['is_trusted'] = false;
            
            // Timestamps
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['updated_at'] = date('Y-m-d H:i:s');
            $data['verified_at'] = null;
            
            $columns = implode(', ', array_keys($data));
            $placeholders = ':' . implode(', :', array_keys($data));

            $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
            $stmt = $this->db->prepare($sql);

            foreach ($data as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }

            if ($stmt->execute()) {
                return $this->db->lastInsertId();
            }

            return null;
        } catch (Exception $e) {
            error_log("VendorProfile createFromRegistration error: " . $e->getMessage());
            return null;
        }
    }

    public function findByUserId(int $userId): ?array
    {
        try {
            $sql = "SELECT vp.*, u.email as user_email, u.username as user_username 
                    FROM {$this->table} vp
                    JOIN users u ON vp.user_id = u.id
                    WHERE vp.user_id = :user_id LIMIT 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $stmt->execute();

            $profile = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($profile) {
                // Decode JSON fields
                $profile['categories'] = json_decode($profile['categories'] ?? '[]', true);
                $profile['social_links'] = json_decode($profile['social_links'] ?? '{}', true);
                $profile['store_colors'] = json_decode($profile['store_colors'] ?? '{}', true);
                $profile['payout_details'] = json_decode($profile['payout_details'] ?? '{}', true);
                return $profile;
            }

            return null;
        } catch (Exception $e) {
            error_log("VendorProfile findByUserId error: " . $e->getMessage());
            return null;
        }
    }

    public function findByStoreSlug(string $storeSlug): ?array
    {
        try {
            $sql = "SELECT vp.*, u.email as user_email, u.username as user_username 
                    FROM {$this->table} vp
                    JOIN users u ON vp.user_id = u.id
                    WHERE vp.store_slug = :store_slug AND vp.status = 'active' LIMIT 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':store_slug', $storeSlug);
            $stmt->execute();

            $profile = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($profile) {
                // Decode JSON fields
                $profile['categories'] = json_decode($profile['categories'] ?? '[]', true);
                $profile['social_links'] = json_decode($profile['social_links'] ?? '{}', true);
                $profile['store_colors'] = json_decode($profile['store_colors'] ?? '{}', true);
                $profile['payout_details'] = json_decode($profile['payout_details'] ?? '{}', true);
                return $profile;
            }

            return null;
        } catch (Exception $e) {
            error_log("VendorProfile findByStoreSlug error: " . $e->getMessage());
            return null;
        }
    }

    public function update(int $id, array $data): bool
    {
        try {
            // Don't update certain fields
            unset($data['id'], $data['uuid'], $data['user_id'], $data['registration_id'], $data['created_at']);
            
            $data['updated_at'] = date('Y-m-d H:i:s');

            // Convert arrays to JSON
            $jsonFields = ['categories', 'social_links', 'store_colors', 'payout_details'];
            foreach ($jsonFields as $field) {
                if (isset($data[$field]) && is_array($data[$field])) {
                    $data[$field] = json_encode($data[$field]);
                }
            }

            $setClause = [];
            foreach ($data as $key => $value) {
                $setClause[] = "{$key} = :{$key}";
            }

            $sql = "UPDATE {$this->table} 
                    SET " . implode(', ', $setClause) . " 
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $id, \PDO::PARAM_INT);

            foreach ($data as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }

            return $stmt->execute();
        } catch (Exception $e) {
            error_log("VendorProfile update error: " . $e->getMessage());
            return false;
        }
    }

    public function updateMetrics(int $id, array $metrics): bool
    {
        try {
            $allowedMetrics = ['rating', 'total_ratings', 'total_products', 'total_sales', 'total_revenue', 'response_rate', 'response_time'];
            
            $data = ['updated_at' => date('Y-m-d H:i:s')];
            
            foreach ($metrics as $key => $value) {
                if (in_array($key, $allowedMetrics)) {
                    $data[$key] = $value;
                }
            }

            return $this->update($id, $data);
        } catch (Exception $e) {
            error_log("VendorProfile updateMetrics error: " . $e->getMessage());
            return false;
        }
    }

    private function generateUuid(): string
    {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}