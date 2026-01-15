<?php

namespace App\Models\Entities;

use App\Core\Database\Connection;
use Exception;

class VendorPayout
{
    private $db;
    private $table = 'vendor_payouts';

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

            // Encode JSON fields
            if (isset($data['payout_details']) && is_array($data['payout_details'])) {
                $data['payout_details'] = json_encode($data['payout_details']);
            }

            if (isset($data['gateway_response']) && is_array($data['gateway_response'])) {
                $data['gateway_response'] = json_encode($data['gateway_response']);
            }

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
            error_log("VendorPayout create error: " . $e->getMessage());
            return null;
        }
    }

    public function update(int $id, array $data): bool
    {
        try {
            $data['updated_at'] = date('Y-m-d H:i:s');

            // Encode JSON fields
            if (isset($data['payout_details']) && is_array($data['payout_details'])) {
                $data['payout_details'] = json_encode($data['payout_details']);
            }

            if (isset($data['gateway_response']) && is_array($data['gateway_response'])) {
                $data['gateway_response'] = json_encode($data['gateway_response']);
            }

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
            error_log("VendorPayout update error: " . $e->getMessage());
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

            $payout = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $payout ? $this->decodeJsonFields($payout) : null;
        } catch (Exception $e) {
            error_log("VendorPayout findById error: " . $e->getMessage());
            return null;
        }
    }

    public function findByUuid(string $uuid): ?array
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE uuid = :uuid LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':uuid', $uuid);
            $stmt->execute();

            $payout = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $payout ? $this->decodeJsonFields($payout) : null;
        } catch (Exception $e) {
            error_log("VendorPayout findByUuid error: " . $e->getMessage());
            return null;
        }
    }

    public function findByVendorId(int $vendorId, array $filters = [], int $limit = 50, int $offset = 0): array
    {
        try {
            $whereClauses = ['vendor_id = :vendor_id'];
            $params = [':vendor_id' => $vendorId];

            // Build filters
            if (isset($filters['status'])) {
                $whereClauses[] = "status = :status";
                $params[':status'] = $filters['status'];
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

            $payouts = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            return array_map([$this, 'decodeJsonFields'], $payouts);
        } catch (Exception $e) {
            error_log("VendorPayout findByVendorId error: " . $e->getMessage());
            return [];
        }
    }

    public function getAll(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        try {
                   // Build filters
                   if (isset($filters['status'])) {
                    $whereClauses[] = "status = :status";
                    $params[':status'] = $filters['status'];
                }
    
                if (isset($filters['vendor_id'])) {
                    $whereClauses[] = "vendor_id = :vendor_id";
                    $params[':vendor_id'] = $filters['vendor_id'];
                }
    
                if (isset($filters['payout_method'])) {
                    $whereClauses[] = "payout_method = :payout_method";
                    $params[':payout_method'] = $filters['payout_method'];
                }
    
                if (isset($filters['start_date'])) {
                    $whereClauses[] = "DATE(created_at) >= :start_date";
                    $params[':start_date'] = $filters['start_date'];
                }
    
                if (isset($filters['end_date'])) {
                    $whereClauses[] = "DATE(created_at) <= :end_date";
                    $params[':end_date'] = $filters['end_date'];
                }
    
                $whereSQL = $whereClauses ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
    
                $sql = "SELECT * FROM {$this->table} 
                        {$whereSQL}
                        ORDER BY created_at DESC 
                        LIMIT :limit OFFSET :offset";
                
                $stmt = $this->db->prepare($sql);
                
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value);
                }
                
                $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
                $stmt->execute();
    
                $payouts = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                
                return array_map([$this, 'decodeJsonFields'], $payouts);
            } catch (Exception $e) {
                error_log("VendorPayout getAll error: " . $e->getMessage());
                return [];
            }
        }
    
        public function getPendingPayouts(float $minAmount = 0): array
        {
            try {
                $sql = "SELECT * FROM {$this->table} 
                        WHERE status = 'pending' 
                        AND amount >= :min_amount
                        ORDER BY created_at ASC";
                
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':min_amount', $minAmount);
                $stmt->execute();
    
                $payouts = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                
                return array_map([$this, 'decodeJsonFields'], $payouts);
            } catch (Exception $e) {
                error_log("VendorPayout getPendingPayouts error: " . $e->getMessage());
                return [];
            }
        }
    
        public function getTotalPayouts(int $vendorId, string $status = null): float
        {
            try {
                $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM {$this->table} WHERE vendor_id = :vendor_id";
                
                if ($status) {
                    $sql .= " AND status = :status";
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
                error_log("VendorPayout getTotalPayouts error: " . $e->getMessage());
                return 0;
            }
        }
    
        public function updateStatus(int $id, string $status, array $additionalData = []): bool
        {
            try {
                $data = ['status' => $status];
                
                if ($status === 'processing') {
                    $data['processed_at'] = date('Y-m-d H:i:s');
                } elseif ($status === 'completed') {
                    $data['processed_at'] = $additionalData['processed_at'] ?? date('Y-m-d H:i:s');
                    $data['transaction_reference'] = $additionalData['transaction_reference'] ?? null;
                    $data['gateway_response'] = $additionalData['gateway_response'] ?? null;
                } elseif ($status === 'failed') {
                    $data['failure_reason'] = $additionalData['failure_reason'] ?? null;
                }
    
                if (isset($additionalData['processed_by'])) {
                    $data['processed_by'] = $additionalData['processed_by'];
                }
    
                if (isset($additionalData['notes'])) {
                    $data['notes'] = $additionalData['notes'];
                }
    
                return $this->update($id, $data);
            } catch (Exception $e) {
                error_log("VendorPayout updateStatus error: " . $e->getMessage());
                return false;
            }
        }
    
        public function getMonthlySummary(int $vendorId, int $year, int $month): array
        {
            try {
                $sql = "SELECT 
                            DATE_FORMAT(created_at, '%Y-%m') as month,
                            COUNT(*) as total_payouts,
                            SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_amount,
                            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                            SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_count,
                            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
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
                error_log("VendorPayout getMonthlySummary error: " . $e->getMessage());
                return [];
            }
        }
    
        public function getPayoutMethodsSummary(int $vendorId): array
        {
            try {
                $sql = "SELECT 
                            payout_method,
                            COUNT(*) as count,
                            SUM(amount) as total_amount,
                            AVG(amount) as average_amount
                        FROM {$this->table}
                        WHERE vendor_id = :vendor_id
                        AND status = 'completed'
                        GROUP BY payout_method
                        ORDER BY total_amount DESC";
                
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':vendor_id', $vendorId);
                $stmt->execute();
    
                return $stmt->fetchAll(\PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                error_log("VendorPayout getPayoutMethodsSummary error: " . $e->getMessage());
                return [];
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
    
        private function decodeJsonFields(array $payout): array
        {
            $jsonFields = ['payout_details', 'gateway_response'];
            
            foreach ($jsonFields as $field) {
                if (isset($payout[$field]) && $payout[$field]) {
                    $payout[$field] = json_decode($payout[$field], true);
                }
            }
            
            return $payout;
        }
    }