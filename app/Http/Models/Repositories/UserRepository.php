<?php

namespace App\Models\Repositories;

require_once __DIR__ . '/Interfaces/UserRepositoryInterface.php';   
require_once __DIR__. '/../Entities/User.php';

use App\Models\Repositories\Interfaces\UserRepositoryInterface;
use App\Models\Entities\User as UserEntity;
use Exception;

class UserRepository implements UserRepositoryInterface
{
    private $userEntity;

    public function __construct()
    {
        $this->userEntity = new UserEntity();
    }

    public function create(array $data): ?array
    {
        try {
            $userId = $this->userEntity->create($data);
            if ($userId) {
                return $this->userEntity->findById($userId);
            }
            return null;
        } catch (Exception $e) {
            error_log("UserRepository create error: " . $e->getMessage());
            throw $e;
        }
    }

    public function findByEmail(string $email): ?array
    {
        return $this->userEntity->findByEmail($email);
    }

    public function findByUsername(string $username): ?array
    {
        return $this->userEntity->findByUsername($username);
    }

    public function findById(int $id): ?array
    {
        return $this->userEntity->findById($id);
    }

    public function update(int $id, array $data): bool
    {
        return $this->userEntity->update($id, $data);
    }

    public function delete(int $id): bool
    {
        return $this->userEntity->delete($id);
    }

    public function validatePassword(string $password, string $hash): bool
    {
        return $this->userEntity->validatePassword($password, $hash);
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        return $this->userEntity->emailExists($email, $excludeId);
    }

    public function usernameExists(string $username, ?int $excludeId = null): bool
    {
        return $this->userEntity->usernameExists($username, $excludeId);
    }

    public function getAll(int $limit = 50, int $offset = 0): array
    {
        return $this->userEntity->getAll($limit, $offset);
    }

    public function countAll(): int
    {
        return $this->userEntity->countAll();
    }

    public function verifyEmail(string $token): bool
    {
        return $this->userEntity->verifyEmail($token);
    }

    public function updatePassword(int $id, string $password): bool
    {
        return $this->userEntity->updatePassword($id, $password);
    }
}