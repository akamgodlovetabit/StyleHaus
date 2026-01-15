<?php

namespace App\Models\Entities;

use App\Core\Database\Connection;
use Exception;

class VendorEarning
{
    private $db;
    private $table = 'vendor_earnings';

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
            error_log("VendorEarning create error: " . $e->getMessage());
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
            error_log("VendorEarning update error: " . $e->getMessage());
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
            error_log("VendorEarning findById error: " . $e->getMessage());
            return null;
        }
    }

    public function findByOrderId(int $orderId): array
    {
        try {
            $sql = "SELECT * FROM {$this->table} 
                    WHERE order_id = :order_id 
                    ORDER BY created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':order_id', $orderId);
            $stmt->execute();

            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("VendorEarning findByOrderId error: " . $e->getMessage());
            return [];
        }
    }

    public function findByVendorId(int $vendorId, array $filters = [], int $limit = 50, int $offset = 0): array
    {
        try {
            $whereClauses = ['vendor_id = :vendor_id'];
            $params = [':vendor_id' => $vendorId];

            // Build filters
            if (isset($filters['earning_status'])) {
                $whereClauses[] = "earning_status = :earning_status";
                $params[':earning_status'] = $filters['earning_status'];
            }

            if (isset($filters['payout_id'])) {
                if ($filters['payout_id'] === 'null') {
                    $whereClauses[] = "payout_id IS NULL";
                } else {
                    $whereClauses[] = "payout_id = :payout_id";
                    $params[':payout_id'] = $filters['payout_id'];
                }
            }

            if (isset($filters['start_date'])) {
                $whereClauses[] = "DATE(created_at) >= :start_date";
                $params[':start_date'] = $filters['start_date'];
            }

            if (isset($filters['end_date'])) {
                $whereClauses[] = "DATE(created_at) <= :end_date";
                $params[':end_date'] = $filters['end_date'];
            }

            $whereSQL = implode(' AND ', $whereClauses);

            $sql = "SELECT * FROM {$this->table} 
                    WHERE {$whereSQL}
                    ORDER BY created_at DESC 
                    LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("VendorEarning findByVendorId error: " . $e->getMessage());
            return [];
        }
    }

    public function getAvailableEarnings(int $vendorId): float
    {
        try {
            $sql = "SELECT COALESCE(SUM(total_earning), 0) as total 
                    FROM {$this->table} 
                    WHERE vendor_id = :vendor_id 
                    AND earning_status = 'available'";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':vendor_id', $vendorId);
            $stmt->execute();

            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result['total'] ?? 0;
        } catch (Exception $e) {
            error_log("VendorEarning getAvailableEarnings error: " . $e->getMessage());
            return 0;
        }
    }

    public function getPendingEarnings(int $vendorId): float
    {
        try {
            $sql = "SELECT COALESCE(SUM(total_earning), 0) as total 
                    FROM {$this->table} 
                    WHERE vendor_id = :vendor_id 
                    AND earning_status = 'pending'";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':vendor_id', $vendorId);
            $stmt->execute();

            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result['total'] ?? 0;
        } catch (Exception $e) {
            error_log("VendorEarning getPendingEarnings error: " . $e->getMessage());
            return 0;
        }
    }

    public function getTotalEarnings(int $vendorId, string $status = null): float
    {
        try {
            $sql = "SELECT COALESCE(SUM(total_earning), 0) as total 
                    FROM {$this->table} 
                    WHERE vendor_id = :vendor_id";
            
            if ($status) {
                $sql .= " AND earning_status = :status";
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':vendor_id', $vendorId);
            
            if ($status) {
                $stmt->bindValue(':status', $status);
            }
            
            $stmt->execute();

            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result['total'] ?? 0;
        } catch (Exception $e) {
            error_log("VendorEarning getTotalEarnings error: " . $e->getMessage());
            return 0;
        }
    }

    public function updateForPayout(int $payoutId, array $earningIds): bool
    {
        try {
            $ids = implode(',', array_map('intval', $earningIds));
            
            $sql = "UPDATE {$this->table} 
                    SET earning_status = 'processing',
                        payout_id = :payout_id,
                        updated_at = NOW()
                    WHERE id IN ({$ids}) 
                    AND earning_status = 'available' 
                    AND payout_id IS NULL";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':payout_id', $payoutId);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("VendorEarning updateForPayout error: " . $e->getMessage());
            return false;
        }
    }

    public function markAsPaid(int $payoutId): bool
    {
        try {
            $sql = "UPDATE {$this->table} 
                    SET earning_status = 'paid',
                        paid_at = NOW(),
                        updated_at = NOW()
                    WHERE payout_id = :payout_id 
                    AND earning_status = 'processing'";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':payout_id', $payoutId);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("VendorEarning markAsPaid error: " . $e->getMessage());
            return false;
        }
    }

    public function getEarningsForPayout(int $vendorId, float $amount): array
    {
        try {
            $sql = "SELECT * FROM {$this->table} 
                    WHERE vendor_id = :vendor_id 
                    AND earning_status = 'available' 
                    AND payout_id IS NULL
                    ORDER BY created_at ASC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':vendor_id', $vendorId);
            $stmt->execute();

            $earnings = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            // Select earnings until we reach or exceed the requested amount
            $selectedEarnings = [];
            $totalAmount = 0;
            
            foreach ($earnings as $earning) {
                if ($totalAmount >= $amount) {
                    break;
                }
                
                $selectedEarnings[] = $earning;
                $totalAmount += $earning['total_earning'];
            }
            
            return $selectedEarnings;
        } catch (Exception $e) {
            error_log("VendorEarning getEarningsForPayout error: " . $e->getMessage());
            return [];
        }
    }

    public function getMonthlyEarnings(int $vendorId, int $year, int $month): array
    {
        try {
            $sql = "SELECT 
                        DATE_FORMAT(created_at, '%Y-%m') as month,
                        COUNT(*) as total_earnings,
                        SUM(total_earning) as total_amount,
                        SUM(vendor_earnings) as vendor_amount,
                        SUM(platform_fee) as platform_fee,
                        AVG(commission_rate) as avg_commission_rate
                    FROM {$this->table}
                    WHERE vendor_id = :vendor_id
                    AND YEAR(created_at) = :year
                    AND MONTH(created_at) = :month
                    GROUP BY DATE_FORMAT(created_at, '%Y-%m')";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':vendor_id', $vendorId);
            $stmt->bindValue(':year', $year);
            $stmt->bindValue(':month', $month);
            $stmt->execute();

            return $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            error_log("VendorEarning getMonthlyEarnings error: " . $e->getMessage());
            return [];
        }
    }

    public function getEarningsByProduct(int $vendorId): array
    {
        try {
            $sql = "SELECT 
                        p.id as product_id,
                        p.name as product_name,
                        COUNT(*) as total_sales,
                        SUM(ve.quantity) as total_quantity,
                        SUM(ve.total_earning) as total_earnings,
                        AVG(ve.commission_rate) as avg_commission_rate
                    FROM {$this->table} ve
                    INNER JOIN products p ON ve.product_id = p.id
                    WHERE ve.vendor_id = :vendor_id
                    GROUP BY p.id, p.name
                    ORDER BY total_earnings DESC
                    LIMIT 10";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':vendor_id', $vendorId);
            $stmt->execute();

            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("VendorEarning getEarningsByProduct error: " . $e->getMessage());
            return [];
        }
    }

    public function updateStatus(int $id, string $status): bool
    {
        try {
            $data = [
                'earning_status' => $status,
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($status === 'paid') {
                $data['paid_at'] = date('Y-m-d H:i:s');
            }

            return $this->update($id, $data);
        } catch (Exception $e) {
            error_log("VendorEarning updateStatus error: " . $e->getMessage());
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