<?php

namespace App\Models\Entities;

require_once __DIR__ . '/../../Core/Database/Connection.php';
require_once __DIR__ . '/../Traits/Sluggable.php';
require_once __DIR__ . '/../BaseModel.php';

use App\Core\Database\Connection;
use App\Models\Traits\Sluggable;
use Exception;

class UserOld
{
    use Sluggable;

    private $db;
    private $table = 'users';

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    public function create(array $data): ?int
    {
        try {
            // Hash password
            if (isset($data['password'])) {
                $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }

            // Generate verification token
            $data['verification_token'] = bin2hex(random_bytes(32));

            // Set default values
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
            error_log("User create error: " . $e->getMessage());
            return null;
        }
    }

    public function findByEmail(string $email): ?array
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE email = :email AND is_active = 1 LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':email', $email);
            $stmt->execute();

            $user = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $user ?: null;
        } catch (Exception $e) {
            error_log("User findByEmail error: " . $e->getMessage());
            return null;
        }
    }

    public function findByUsername(string $username): ?array
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE username = :username AND is_active = 1 LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':username', $username);
            $stmt->execute();

            $user = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $user ?: null;
        } catch (Exception $e) {
            error_log("User findByUsername error: " . $e->getMessage());
            return null;
        }
    }

    public function findById(int $id): ?array
    {
        try {
            $sql = "SELECT id, email, username, first_name, last_name, phone, address, 
                           city, country, postal_code, avatar, role, email_verified, 
                           created_at, updated_at 
                    FROM {$this->table} 
                    WHERE id = :id AND is_active = 1 LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $id);
            $stmt->execute();

            $user = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $user ?: null;
        } catch (Exception $e) {
            error_log("User findById error: " . $e->getMessage());
            return null;
        }
    }

    public function verifyEmail(string $token): bool
    {
        try {
            $sql = "UPDATE {$this->table} 
                    SET email_verified = 1, verification_token = NULL 
                    WHERE verification_token = :token AND email_verified = 0";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':token', $token);

            return $stmt->execute() && $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("User verifyEmail error: " . $e->getMessage());
            return false;
        }
    }

    public function update(int $id, array $data): bool
    {
        try {
            // Don't update password here unless specifically provided
            if (isset($data['password'])) {
                unset($data['password']);
            }

            $data['updated_at'] = date('Y-m-d H:i:s');

            $setClause = [];
            foreach ($data as $key => $value) {
                $setClause[] = "{$key} = :{$key}";
            }

            $sql = "UPDATE {$this->table} 
                    SET " . implode(', ', $setClause) . " 
                    WHERE id = :id AND is_active = 1";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $id);

            foreach ($data as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }

            return $stmt->execute();
        } catch (Exception $e) {
            error_log("User update error: " . $e->getMessage());
            return false;
        }
    }

    public function updatePassword(int $id, string $password): bool
    {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $sql = "UPDATE {$this->table} 
                    SET password = :password, updated_at = NOW() 
                    WHERE id = :id AND is_active = 1";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':password', $hashedPassword);
            $stmt->bindValue(':id', $id);

            return $stmt->execute();
        } catch (Exception $e) {
            error_log("User updatePassword error: " . $e->getMessage());
            return false;
        }
    }

    public function validatePassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE email = :email";
            if ($excludeId) {
                $sql .= " AND id != :excludeId";
            }

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':email', $email);
            if ($excludeId) {
                $stmt->bindValue(':excludeId', $excludeId);
            }
            $stmt->execute();

            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (Exception $e) {
            error_log("User emailExists error: " . $e->getMessage());
            return false;
        }
    }

    public function usernameExists(string $username, ?int $excludeId = null): bool
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE username = :username";
            if ($excludeId) {
                $sql .= " AND id != :excludeId";
            }

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':username', $username);
            if ($excludeId) {
                $stmt->bindValue(':excludeId', $excludeId);
            }
            $stmt->execute();

            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (Exception $e) {
            error_log("User usernameExists error: " . $e->getMessage());
            return false;
        }
    }

    public function delete(int $id): bool
    {
        try {
            $sql = "UPDATE {$this->table} SET is_active = 0 WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $id);

            return $stmt->execute();
        } catch (Exception $e) {
            error_log("User delete error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll(int $limit = 50, int $offset = 0): array
    {
        try {
            $sql = "SELECT id, email, username, first_name, last_name, role, 
                           email_verified, created_at, updated_at 
                    FROM {$this->table} 
                    WHERE is_active = 1 
                    ORDER BY created_at DESC 
                    LIMIT :limit OFFSET :offset";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("User getAll error: " . $e->getMessage());
            return [];
        }
    }

    public function countAll(): int
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE is_active = 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();

            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (Exception $e) {
            error_log("User countAll error: " . $e->getMessage());
            return 0;
        }
    }
}




use App\Models\BaseModel;

class User extends BaseModel
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 'email', 'username', 'password', 'first_name',
        'last_name', 'phone', 'avatar_url', 'date_of_birth',
        'gender', 'newsletter_subscribed', 'marketing_consent',
        'email_verified_at', 'phone_verified_at', 'last_login_at',
        'last_login_ip', 'failed_login_attempts', 'locked_until',
        'two_factor_enabled', 'two_factor_secret', 'role',
        'stripe_customer_id', 'paypal_customer_id', 'is_active',
        'deactivated_at', 'preferences'
    ];
    protected $hidden = [
        'password', 'two_factor_secret', 'remember_token',
        'failed_login_attempts', 'locked_until'
    ];
    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'locked_until' => 'datetime',
        'deactivated_at' => 'datetime',
        'date_of_birth' => 'date',
        'newsletter_subscribed' => 'boolean',
        'marketing_consent' => 'boolean',
        'two_factor_enabled' => 'boolean',
        'is_active' => 'boolean',
        'failed_login_attempts' => 'integer',
        'preferences' => 'json'
    ];
    protected $timestamps = true;
    protected $softDeletes = false;

    // Relationships
    public function addresses()
    {
        return $this->hasMany(UserAddress::class, 'user_id');
    }

    public function defaultAddress()
    {
        return $this->hasOne(UserAddress::class, 'user_id')->where('is_default', true);
    }

    public function billingAddress()
    {
        return $this->hasOne(UserAddress::class, 'user_id')->where('address_type', 'billing');
    }

    public function shippingAddress()
    {
        return $this->hasOne(UserAddress::class, 'user_id')->where('address_type', 'shipping');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function wishlist()
    {
        return $this->hasMany(Wishlist::class, 'user_id');
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class, 'user_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeVerified($query)
    {
        return $query->whereNotNull('email_verified_at');
    }

    public function scopeByRole($query, $role)
    {
        return $query->where('role', $role);
    }

    public function scopeSubscribed($query)
    {
        return $query->where('newsletter_subscribed', true);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', date('Y-m-d', strtotime("-$days days")));
    }

    // Helper methods
    public function getFullName()
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function getDisplayName()
    {
        if ($this->getFullName()) {
            return $this->getFullName();
        }
        return $this->username ?: $this->email;
    }

    public function getInitials()
    {
        $initials = '';
        if ($this->first_name) {
            $initials .= strtoupper(substr($this->first_name, 0, 1));
        }
        if ($this->last_name) {
            $initials .= strtoupper(substr($this->last_name, 0, 1));
        }
        return $initials ?: strtoupper(substr($this->username ?: $this->email, 0, 2));
    }

    public function getAvatarUrl()
    {
        if ($this->avatar_url) {
            return $this->avatar_url;
        }
        
        // Generate Gravatar URL
        $hash = md5(strtolower(trim($this->email)));
        return "https://www.gravatar.com/avatar/{$hash}?s=200&d=mp";
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isCustomer()
    {
        return $this->role === 'customer';
    }

    public function isVendor()
    {
        return $this->role === 'vendor';
    }

    public function isEmailVerified()
    {
        return $this->email_verified_at !== null;
    }

    public function isPhoneVerified()
    {
        return $this->phone_verified_at !== null;
    }

    public function isAccountLocked()
    {
        if (!$this->locked_until) {
            return false;
        }
        return strtotime($this->locked_until) > time();
    }

    public function getLockTimeRemaining()
    {
        if (!$this->locked_until) {
            return 0;
        }
        
        $remaining = strtotime($this->locked_until) - time();
        return max(0, $remaining);
    }

    public function incrementFailedAttempts()
    {
        $this->failed_login_attempts++;
        
        // Lock account after 5 failed attempts for 30 minutes
        if ($this->failed_login_attempts >= 5) {
            $this->locked_until = date('Y-m-d H:i:s', strtotime('+30 minutes'));
        }
        
        return $this->save();
    }

    public function resetFailedAttempts()
    {
        $this->failed_login_attempts = 0;
        $this->locked_until = null;
        return $this->save();
    }

    public function verifyEmail()
    {
        $this->email_verified_at = date('Y-m-d H:i:s');
        return $this->save();
    }

    public function verifyPhone()
    {
        $this->phone_verified_at = date('Y-m-d H:i:s');
        return $this->save();
    }

    public function updateLastLogin()
    {
        $this->last_login_at = date('Y-m-d H:i:s');
        $this->last_login_ip = $_SERVER['REMOTE_ADDR'] ?? null;
        return $this->save();
    }

    public function getOrderCount()
    {
        return $this->orders()->count();
    }

    public function getTotalSpent()
    {
        return $this->orders()->where('status', 'completed')->sum('total_amount');
    }

    public function getPreferences($key = null, $default = null)
    {
        $preferences = $this->preferences ?: [];
        
        if ($key === null) {
            return $preferences;
        }
        
        return $preferences[$key] ?? $default;
    }

    public function setPreference($key, $value)
    {
        $preferences = $this->preferences ?: [];
        $preferences[$key] = $value;
        $this->preferences = $preferences;
        return $this->save();
    }
}