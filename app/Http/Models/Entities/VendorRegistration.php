<?php

namespace App\Models\Entities;

use App\Core\Database\Connection;
use Exception;

class VendorRegistration
{
    private $db;
    private $table = 'vendor_registrations';

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    public function create(array $data): ?int
    {
        try {
            // Generate UUID
            $data['uuid'] = $this->generateUuid();
            
            // Generate store slug
            if (isset($data['store_name'])) {
                $data['store_slug'] = $this->generateStoreSlug($data['store_name']);
            }
            
            // Set default values
            $data['status'] = 'pending';
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['updated_at'] = date('Y-m-d H:i:s');
            $data['expires_at'] = date('Y-m-d H:i:s', strtotime('+30 days'));

            // Convert arrays to JSON
            if (isset($data['categories']) && is_array($data['categories'])) {
                $data['categories'] = json_encode($data['categories']);
            }
            
            if (isset($data['social_links']) && is_array($data['social_links'])) {
                $data['social_links'] = json_encode($data['social_links']);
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
            error_log("VendorRegistration create error: " . $e->getMessage());
            return null;
        }
    }

    public function findById(int $id): ?array
    {
        try {
            $sql = "SELECT vr.*, u.email as user_email, u.username as user_username 
                    FROM {$this->table} vr
                    JOIN users u ON vr.user_id = u.id
                    WHERE vr.id = :id LIMIT 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
            $stmt->execute();

            $registration = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($registration) {
                // Decode JSON fields
                $registration['categories'] = json_decode($registration['categories'] ?? '[]', true);
                $registration['social_links'] = json_decode($registration['social_links'] ?? '{}', true);
                return $registration;
            }

            return null;
        } catch (Exception $e) {
            error_log("VendorRegistration findById error: " . $e->getMessage());
            return null;
        }
    }

    public function findByUuid(string $uuid): ?array
    {
        try {
            $sql = "SELECT vr.*, u.email as user_email, u.username as user_username 
                    FROM {$this->table} vr
                    JOIN users u ON vr.user_id = u.id
                    WHERE vr.uuid = :uuid LIMIT 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':uuid', $uuid);
            $stmt->execute();

            $registration = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($registration) {
                // Decode JSON fields
                $registration['categories'] = json_decode($registration['categories'] ?? '[]', true);
                $registration['social_links'] = json_decode($registration['social_links'] ?? '{}', true);
                return $registration;
            }

            return null;
        } catch (Exception $e) {
            error_log("VendorRegistration findByUuid error: " . $e->getMessage());
            return null;
        }
    }

    public function findByUserId(int $userId): ?array
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $stmt->execute();

            $registration = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($registration) {
                // Decode JSON fields
                $registration['categories'] = json_decode($registration['categories'] ?? '[]', true);
                $registration['social_links'] = json_decode($registration['social_links'] ?? '{}', true);
                return $registration;
            }

            return null;
        } catch (Exception $e) {
            error_log("VendorRegistration findByUserId error: " . $e->getMessage());
            return null;
        }
    }

    public function update(int $id, array $data): bool
    {
        try {
            // Don't update certain fields
            unset($data['id'], $data['uuid'], $data['user_id'], $data['created_at']);
            
            $data['updated_at'] = date('Y-m-d H:i:s');

            // Convert arrays to JSON
            if (isset($data['categories']) && is_array($data['categories'])) {
                $data['categories'] = json_encode($data['categories']);
            }
            
            if (isset($data['social_links']) && is_array($data['social_links'])) {
                $data['social_links'] = json_encode($data['social_links']);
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
            error_log("VendorRegistration update error: " . $e->getMessage());
            return false;
        }
    }

    public function updateStatus(int $id, string $status, ?string $rejectionReason = null, ?int $reviewedBy = null): bool
    {
        try {
            $data = [
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($rejectionReason) {
                $data['rejection_reason'] = $rejectionReason;
            }

            if ($reviewedBy) {
                $data['reviewed_by'] = $reviewedBy;
                $data['reviewed_at'] = date('Y-m-d H:i:s');
            }

            return $this->update($id, $data);
        } catch (Exception $e) {
            error_log("VendorRegistration updateStatus error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        try {
            $where = [];
            $params = [];

            // Apply filters
            if (!empty($filters['status'])) {
                $where[] = "status = :status";
                $params[':status'] = $filters['status'];
            }

            if (!empty($filters['business_type'])) {
                $where[] = "business_type = :business_type";
                $params[':business_type'] = $filters['business_type'];
            }

            if (!empty($filters['search'])) {
                $where[] = "(business_name LIKE :search OR store_name LIKE :search OR business_email LIKE :search)";
                $params[':search'] = "%{$filters['search']}%";
            }

            $whereClause = $where ? "WHERE " . implode(' AND ', $where) : "";

            $sql = "SELECT vr.*, u.email as user_email, u.username as user_username 
                    FROM {$this->table} vr
                    JOIN users u ON vr.user_id = u.id
                    {$whereClause}
                    ORDER BY vr.created_at DESC
                    LIMIT :limit OFFSET :offset";

            $stmt = $this->db->prepare($sql);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
            $stmt->execute();

            $registrations = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // Decode JSON fields for each registration
            foreach ($registrations as &$registration) {
                $registration['categories'] = json_decode($registration['categories'] ?? '[]', true);
                $registration['social_links'] = json_decode($registration['social_links'] ?? '{}', true);
            }

            return $registrations;
        } catch (Exception $e) {
            error_log("VendorRegistration getAll error: " . $e->getMessage());
            return [];
        }
    }

    public function countAll(array $filters = []): int
    {
        try {
            $where = [];
            $params = [];

            // Apply filters
            if (!empty($filters['status'])) {
                $where[] = "status = :status";
                $params[':status'] = $filters['status'];
            }

            if (!empty($filters['business_type'])) {
                $where[] = "business_type = :business_type";
                $params[':business_type'] = $filters['business_type'];
            }

            $whereClause = $where ? "WHERE " . implode(' AND ', $where) : "";

            $sql = "SELECT COUNT(*) as count FROM {$this->table} {$whereClause}";
            $stmt = $this->db->prepare($sql);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();

            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (Exception $e) {
            error_log("VendorRegistration countAll error: " . $e->getMessage());
            return 0;
        }
    }

    public function storeNameExists(string $storeName, ?int $excludeId = null): bool
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE store_name = :store_name";
            if ($excludeId) {
                $sql .= " AND id != :excludeId";
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':store_name', $storeName);
            if ($excludeId) {
                $stmt->bindValue(':excludeId', $excludeId, \PDO::PARAM_INT);
            }
            $stmt->execute();

            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (Exception $e) {
            error_log("VendorRegistration storeNameExists error: " . $e->getMessage());
            return false;
        }
    }

    public function storeSlugExists(string $storeSlug, ?int $excludeId = null): bool
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE store_slug = :store_slug";
            if ($excludeId) {
                $sql .= " AND id != :excludeId";
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':store_slug', $storeSlug);
            if ($excludeId) {
                $stmt->bindValue(':excludeId', $excludeId, \PDO::PARAM_INT);
            }
            $stmt->execute();

            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (Exception $e) {
            error_log("VendorRegistration storeSlugExists error: " . $e->getMessage());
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

    private function generateStoreSlug(string $storeName): string
    {
        $slug = strtolower(trim($storeName));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');
        
        // Ensure uniqueness
        $originalSlug = $slug;
        $counter = 1;
        
        while ($this->storeSlugExists($slug)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
}