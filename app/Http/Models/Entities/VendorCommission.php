<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../BaseModel.php';

use App\Core\Database\Connection;
use Exception;

class VendorCommission
{
    private $db;
    private $table = 'vendor_commissions';

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    public function create(array $data): ?int
    {
        try {
            if (!isset($data['uuid'])) {
                $data['uuid'] = $this->generateUuid();
            }

            $data['created_at'] = date('Y-m-d H:i:s');
            $data['updated_at'] = date('Y-m-d H:i:s');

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
            error_log("VendorCommission create error: " . $e->getMessage());
            return null;
        }
    }

    public function update(int $id, array $data): bool
    {
        try {
            $data['updated_at'] = date('Y-m-d H:i:s');

            $setClause = [];
            foreach ($data as $key => $value) {
                $setClause[] = "{$key} = :{$key}";
            }

            $sql = "UPDATE {$this->table} 
                    SET " . implode(', ', $setClause) . " 
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $id);

            foreach ($data as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }

            return $stmt->execute();
        } catch (Exception $e) {
            error_log("VendorCommission update error: " . $e->getMessage());
            return false;
        }
    }

    public function findById(int $id): ?array
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $id);
            $stmt->execute();

            return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (Exception $e) {
            error_log("VendorCommission findById error: " . $e->getMessage());
            return null;
        }
    }

    public function findByVendorId(int $vendorId): array
    {
        try {
            $sql = "SELECT * FROM {$this->table} 
                    WHERE vendor_id = :vendor_id 
                    ORDER BY is_active DESC, created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':vendor_id', $vendorId);
            $stmt->execute();

            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("VendorCommission findByVendorId error: " . $e->getMessage());
            return [];
        }
    }

    public function findActiveCommission(int $vendorId, ?int $categoryId = null, string $productType = 'physical'): ?array
    {
        try {
            $sql = "SELECT * FROM {$this->table} 
                    WHERE vendor_id = :vendor_id 
                    AND is_active = 1
                    AND product_type = :product_type
                    AND (category_id = :category_id OR category_id IS NULL)
                    AND start_date <= CURDATE()
                    AND (end_date IS NULL OR end_date >= CURDATE())
                    ORDER BY category_id DESC, created_at DESC
                    LIMIT 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':vendor_id', $vendorId);
            $stmt->bindValue(':product_type', $productType);
            $stmt->bindValue(':category_id', $categoryId);
            $stmt->execute();

            return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (Exception $e) {
            error_log("VendorCommission findActiveCommission error: " . $e->getMessage());
            return null;
        }
    }

    public function calculateCommission(int $vendorId, float $orderAmount, ?int $categoryId = null, string $productType = 'physical'): array
    {
        try {
            $commission = $this->findActiveCommission($vendorId, $categoryId, $productType);
            
            if (!$commission) {
                // Default commission
                return [
                    'commission_rate' => 15.00,
                    'commission_type' => 'percentage',
                    'commission_amount' => $orderAmount * 0.15,
                    'vendor_earnings' => $orderAmount * 0.85
                ];
            }

            $commissionAmount = 0;
            
            if ($commission['commission_type'] === 'percentage') {
                $commissionAmount = $orderAmount * ($commission['commission_rate'] / 100);
            } else {
                $commissionAmount = $commission['commission_rate'];
            }

            // Check minimum/maximum order amount
            if ($orderAmount < $commission['minimum_order_amount']) {
                $commissionAmount = 0;
            }

            if ($commission['maximum_order_amount'] && $orderAmount > $commission['maximum_order_amount']) {
                $commissionAmount = $commission['maximum_order_amount'] * ($commission['commission_rate'] / 100);
            }

            return [
                'commission_rate' => $commission['commission_rate'],
                'commission_type' => $commission['commission_type'],
                'commission_amount' => $commissionAmount,
                'vendor_earnings' => $orderAmount - $commissionAmount,
                'commission_id' => $commission['id']
            ];

        } catch (Exception $e) {
            error_log("VendorCommission calculateCommission error: " . $e->getMessage());
            
            return [
                'commission_rate' => 15.00,
                'commission_type' => 'percentage',
                'commission_amount' => $orderAmount * 0.15,
                'vendor_earnings' => $orderAmount * 0.85
            ];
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