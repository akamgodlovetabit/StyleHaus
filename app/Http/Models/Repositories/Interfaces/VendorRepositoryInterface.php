<?php

namespace App\Models\Repositories\Interfaces;

interface VendorRepositoryInterface
{
    // Vendor Profile Methods
    public function createVendorProfile(array $data): ?array;
    public function updateVendorProfile(int $id, array $data): bool;
    public function findVendorById(int $id): ?array;
    public function findVendorByUuid(string $uuid): ?array;
    public function findVendorByUserId(int $userId): ?array;
    public function findVendorByStoreSlug(string $slug): ?array;
    public function getAllVendors(array $filters = [], int $limit = 50, int $offset = 0): array;
    public function countAllVendors(array $filters = []): int;
    public function updateVendorBalance(int $vendorId, float $amount, string $type = 'add'): bool;
    public function updateVendorEarnings(int $vendorId, float $amount): bool;
    public function updateVendorStats(int $vendorId, array $stats): bool;

    // Vendor Commission Methods
    public function createCommission(array $data): ?array;
    public function updateCommission(int $id, array $data): bool;
    public function findCommissionById(int $id): ?array;
    public function findCommissionsByVendorId(int $vendorId): array;
    public function findActiveCommission(int $vendorId, ?int $categoryId = null, string $productType = 'physical'): ?array;
    public function calculateCommission(int $vendorId, float $orderAmount, ?int $categoryId = null, string $productType = 'physical'): array;

    // Vendor Payout Methods
    public function createPayout(array $data): ?array;
    public function updatePayout(int $id, array $data): bool;
    public function findPayoutById(int $id): ?array;
    public function findPayoutByUuid(string $uuid): ?array;
    public function findPayoutsByVendorId(int $vendorId, array $filters = [], int $limit = 50, int $offset = 0): array;
    public function getAllPayouts(array $filters = [], int $limit = 50, int $offset = 0): array;
    public function getPendingPayouts(float $minAmount = 0): array;
    public function getTotalPayouts(int $vendorId, string $status = null): float;
    public function updatePayoutStatus(int $id, string $status, array $additionalData = []): bool;
    public function getMonthlyPayoutSummary(int $vendorId, int $year, int $month): array;
    public function getPayoutMethodsSummary(int $vendorId): array;

    // Vendor Earning Methods
    public function createEarning(array $data): ?array;
    public function updateEarning(int $id, array $data): bool;
    public function findEarningById(int $id): ?array;
    public function findEarningsByOrderId(int $orderId): array;
    public function findEarningsByVendorId(int $vendorId, array $filters = [], int $limit = 50, int $offset = 0): array;
    public function getAvailableEarnings(int $vendorId): float;
    public function getPendingEarnings(int $vendorId): float;
    public function getTotalEarnings(int $vendorId, string $status = null): float;
    public function updateEarningsForPayout(int $payoutId, array $earningIds): bool;
    public function markEarningsAsPaid(int $payoutId): bool;
    public function getEarningsForPayout(int $vendorId, float $amount): array;
    public function getMonthlyEarnings(int $vendorId, int $year, int $month): array;
    public function getEarningsByProduct(int $vendorId): array;
    public function updateEarningStatus(int $id, string $status): bool;

    // Business Logic Methods
    public function vendorExists(int $userId): bool;
    public function storeSlugExists(string $slug, ?int $excludeVendorId = null): bool;
    public function getVendorDashboardStats(int $vendorId): array;
    public function processOrderEarnings(int $orderId, int $vendorId, array $orderItems): bool;
    public function releasePendingEarnings(int $vendorId): bool;
    public function createPayoutRequest(int $vendorId, float $amount, array $payoutDetails): ?array;
    public function processPayout(int $payoutId, array $processingData): bool;
    public function completePayout(int $payoutId, array $completionData): bool;
    public function getVendorPerformance(int $vendorId, string $period = 'monthly'): array;
}