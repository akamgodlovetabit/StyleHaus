<?php

namespace App\Models\Repositories\Interfaces;

interface UserRepositoryInterface
{
    public function create(array $data): ?array;
    public function findByEmail(string $email): ?array;
    public function findByUsername(string $username): ?array;
    public function findById(int $id): ?array;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
    public function validatePassword(string $password, string $hash): bool;
    public function emailExists(string $email, ?int $excludeId = null): bool;
    public function usernameExists(string $username, ?int $excludeId = null): bool;
    public function getAll(int $limit = 50, int $offset = 0): array;
    public function countAll(): int;
    public function verifyEmail(string $token): bool;
    public function updatePassword(int $id, string $password): bool;
}