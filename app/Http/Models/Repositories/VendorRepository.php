<?php

namespace App\Models\Repositories;

use App\Models\Repositories\Interfaces\VendorRepositoryInterface;
use App\Models\Entities\VendorProfile;
use App\Models\Entities\VendorCommission;
use App\Models\Entities\VendorPayout;
use App\Models\Entities\VendorEarning;
use Exception;

class VendorRepository implements VendorRepositoryInterface
{
    private $vendorProfile;
    private $vendorCommission;
    private $vendorPayout;
    private $vendorEarning;

    public function __construct()
    {
        $this->vendorProfile = new VendorProfile();
        $this->vendorCommission = new VendorCommission();
        $this->vendorPayout = new VendorPayout();
        $this->vendorEarning = new VendorEarning();
    }

    // Vendor Profile Methods
    public function createVendorProfile(array $data): ?array
    {
        try {
            $vendorId = $this->vendorProfile->create($data);
            if ($vendorId) {
                return $this->vendorProfile->findById($vendorId);
            }
            return null;
        } catch (Exception $e) {
            error_log("VendorRepository createVendorProfile error: " . $e->getMessage());
            throw $e;
        }
    }

    public function updateVendorProfile(int $id, array $data): bool
    {
        return $this->vendorProfile->update($id, $data);
    }

    public function findVendorById(int $id): ?array
    {
        return $this->vendorProfile->findById($id);
    }

    public function findVendorByUuid(string $uuid): ?array
    {
        return $this->vendorProfile->findByUuid($uuid);
    }

    public function findVendorByUserId(int $userId): ?array
    {
        return $this->vendorProfile->findByUserId($userId);
    }

    public function findVendorByStoreSlug(string $slug): ?array
    {
        return $this->vendorProfile->findByStoreSlug($slug);
    }

    public function getAllVendors(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        return $this->vendorProfile->getAll($filters, $limit, $offset);
    }

    public function countAllVendors(array $filters = []): int
    {
        return $this->vendorProfile->countAll($filters);
    }

    public function updateVendorBalance(int $vendorId, float $amount, string $type = 'add'): bool
    {
        return $this->vendorProfile->updateBalance($vendorId, $amount, $type);
    }

    public function updateVendorEarnings(int $vendorId, float $amount): bool
    {
        return $this->vendorProfile->updateEarnings($vendorId, $amount);
    }

    public function updateVendorStats(int $vendorId, array $stats): bool
    {
        return $this->vendorProfile->updateStats($vendorId, $stats);
    }

    // Vendor Commission Methods
    public function createCommission(array $data): ?array
    {
        try {
            $commissionId = $this->vendorCommission->create($data);
            if ($commissionId) {
                return $this->vendorCommission->findById($commissionId);
            }
            return null;
        } catch (Exception $e) {
            error_log("VendorRepository createCommission error: " . $e->getMessage());
            throw $e;
        }
    }

    public function updateCommission(int $id, array $data): bool
    {
        return $this->vendorCommission->update($id, $data);
    }

    public function findCommissionById(int $id): ?array
    {
        return $this->vendorCommission->findById($id);
    }

    public function findCommissionsByVendorId(int $vendorId): array
    {
        return $this->vendorCommission->findByVendorId($vendorId);
    }

    public function findActiveCommission(int $vendorId, ?int $categoryId = null, string $productType = 'physical'): ?array
    {
        return $this->vendorCommission->findActiveCommission($vendorId, $categoryId, $productType);
    }

    public function calculateCommission(int $vendorId, float $orderAmount, ?int $categoryId = null, string $productType = 'physical'): array
    {
        return $this->vendorCommission->calculateCommission($vendorId, $orderAmount, $categoryId, $productType);
    }

    // Vendor Payout Methods
    public function createPayout(array $data): ?array
    {
        try {
            $payoutId = $this->vendorPayout->create($data);
            if ($payoutId) {
                return $this->vendorPayout->findById($payoutId);
            }
            return null;
        } catch (Exception $e) {
            error_log("VendorRepository createPayout error: " . $e->getMessage());
            throw $e;
        }
    }

    public function updatePayout(int $id, array $data): bool
    {
        return $this->vendorPayout->update($id, $data);
    }

    public function findPayoutById(int $id): ?array
    {
        return $this->vendorPayout->findById($id);
    }

    public function findPayoutByUuid(string $uuid): ?array
    {
        return $this->vendorPayout->findByUuid($uuid);
    }

    public function findPayoutsByVendorId(int $vendorId, array $filters = [], int $limit = 50, int $offset = 0): array
    {
        return $this->vendorPayout->findByVendorId($vendorId, $filters, $limit, $offset);
    }

    public function getAllPayouts(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        return $this->vendorPayout->getAll($filters, $limit, $offset);
    }

    public function getPendingPayouts(float $minAmount = 0): array
    {
        return $this->vendorPayout->getPendingPayouts($minAmount);
    }

    public function getTotalPayouts(int $vendorId, string $status = null): float
    {
        return $this->vendorPayout->getTotalPayouts($vendorId, $status);
    }

    public function updatePayoutStatus(int $id, string $status, array $additionalData = []): bool
    {
        return $this->vendorPayout->updateStatus($id, $status, $additionalData);
    }

    public function getMonthlyPayoutSummary(int $vendorId, int $year, int $month): array
    {
        return $this->vendorPayout->getMonthlySummary($vendorId, $year, $month);
    }

    public function getPayoutMethodsSummary(int $vendorId): array
    {
        return $this->vendorPayout->getPayoutMethodsSummary($vendorId);
    }

    // Vendor Earning Methods
    public function createEarning(array $data): ?array
    {
        try {
            $earningId = $this->vendorEarning->create($data);
            if ($earningId) {
                return $this->vendorEarning->findById($earningId);
            }
            return null;
        } catch (Exception $e) {
            error_log("VendorRepository createEarning error: " . $e->getMessage());
            throw $e;
        }
    }

    public function updateEarning(int $id, array $data): bool
    {
        return $this->vendorEarning->update($id, $data);
    }

    public function findEarningById(int $id): ?array
    {
        return $this->vendorEarning->findById($id);
    }

    public function findEarningsByOrderId(int $orderId): array
    {
        return $this->vendorEarning->findByOrderId($orderId);
    }

    public function findEarningsByVendorId(int $vendorId, array $filters = [], int $limit = 50, int $offset = 0): array
    {
        return $this->vendorEarning->findByVendorId($vendorId, $filters, $limit, $offset);
    }

    public function getAvailableEarnings(int $vendorId): float
    {
        return $this->vendorEarning->getAvailableEarnings($vendorId);
    }

    public function getPendingEarnings(int $vendorId): float
    {
        return $this->vendorEarning->getPendingEarnings($vendorId);
    }

    public function getTotalEarnings(int $vendorId, string $status = null): float
    {
        return $this->vendorEarning->getTotalEarnings($vendorId, $status);
    }

    public function updateEarningsForPayout(int $payoutId, array $earningIds): bool
    {
        return $this->vendorEarning->updateForPayout($payoutId, $earningIds);
    }

    public function markEarningsAsPaid(int $payoutId): bool
    {
        return $this->vendorEarning->markAsPaid($payoutId);
    }

    public function getEarningsForPayout(int $vendorId, float $amount): array
    {
        return $this->vendorEarning->getEarningsForPayout($vendorId, $amount);
    }

    public function getMonthlyEarnings(int $vendorId, int $year, int $month): array
    {
        return $this->vendorEarning->getMonthlyEarnings($vendorId, $year, $month);
    }

    public function getEarningsByProduct(int $vendorId): array
    {
        return $this->vendorEarning->getEarningsByProduct($vendorId);
    }

    public function updateEarningStatus(int $id, string $status): bool
    {
        return $this->vendorEarning->updateStatus($id, $status);
    }

    // Business Logic Methods
    public function vendorExists(int $userId): bool
    {
        $vendor = $this->vendorProfile->findByUserId($userId);
        return $vendor !== null;
    }

    public function storeSlugExists(string $slug, ?int $excludeVendorId = null): bool
    {
        $vendor = $this->vendorProfile->findByStoreSlug($slug);
        if (!$vendor) {
            return false;
        }
        
        if ($excludeVendorId && $vendor['id'] == $excludeVendorId) {
            return false;
        }
        
        return true;
    }

    public function getVendorDashboardStats(int $vendorId): array
    {
        $vendor = $this->vendorProfile->findById($vendorId);
        if (!$vendor) {
            return [];
        }

        $currentMonth = date('m');
        $currentYear = date('Y');

        return [
            'profile' => $vendor,
            'total_earnings' => $vendor['total_earnings'],
            'available_balance' => $vendor['available_balance'],
            'pending_balance' => $vendor['pending_balance'],
            'monthly_earnings' => $this->getMonthlyEarnings($vendorId, $currentYear, $currentMonth),
            'pending_payouts' => $this->getTotalPayouts($vendorId, 'pending'),
            'available_earnings' => $this->getAvailableEarnings($vendorId),
            'pending_earnings' => $this->getPendingEarnings($vendorId),
            'total_orders' => $vendor['total_orders'],
            'total_products' => $vendor['total_products'],
            'average_rating' => $vendor['average_rating'],
            'total_reviews' => $vendor['total_reviews']
        ];
    }

    public function processOrderEarnings(int $orderId, int $vendorId, array $orderItems): bool
    {
        try {
            $totalVendorEarnings = 0;

            foreach ($orderItems as $item) {
                $commission = $this->calculateCommission(
                    $vendorId,
                    $item['total_price'],
                    $item['category_id'] ?? null,
                    $item['product_type'] ?? 'physical'
                );

                $earningData = [
                    'vendor_id' => $vendorId,
                    'order_id' => $orderId,
                    'order_item_id' => $item['id'],
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['total_price'],
                    'commission_rate' => $commission['commission_rate'],
                    'commission_amount' => $commission['commission_amount'],
                    'vendor_earnings' => $commission['vendor_earnings'],
                    'platform_fee' => $commission['commission_amount'],
                    'tax_amount' => $item['tax_amount'] ?? 0,
                    'shipping_fee' => $item['shipping_fee'] ?? 0,
                    'total_earning' => $commission['vendor_earnings'],
                    'earning_status' => 'pending'
                ];

                $this->createEarning($earningData);
                $totalVendorEarnings += $commission['vendor_earnings'];
            }

            // Update vendor pending balance
            $this->updateVendorBalance($vendorId, $totalVendorEarnings, 'add');

            // Update vendor stats
            $stats = [
                'total_orders' => 1,
                'total_products' => count($orderItems)
            ];
            $this->updateVendorStats($vendorId, $stats);

            return true;
        } catch (Exception $e) {
            error_log("VendorRepository processOrderEarnings error: " . $e->getMessage());
            return false;
        }
    }

    public function releasePendingEarnings(int $vendorId): bool
    {
        try {
            // Get pending earnings
            $pendingEarnings = $this->findEarningsByVendorId($vendorId, ['earning_status' => 'pending']);
            
            if (empty($pendingEarnings)) {
                return true;
            }

            // Mark as available
            foreach ($pendingEarnings as $earning) {
                $this->updateEarningStatus($earning['id'], 'available');
            }

            // Update vendor balances
            $totalPending = $this->getPendingEarnings($vendorId);
            $totalAvailable = $this->getAvailableEarnings($vendorId);
            
            $this->vendorProfile->update($vendorId, [
                'pending_balance' => $totalPending,
                'available_balance' => $totalAvailable
            ]);

            return true;
        } catch (Exception $e) {
            error_log("VendorRepository releasePendingEarnings error: " . $e->getMessage());
            return false;
        }
    }

    public function createPayoutRequest(int $vendorId, float $amount, array $payoutDetails): ?array
    {
        try {
            // Check if vendor has enough available balance
            $availableBalance = $this->getAvailableEarnings($vendorId);
            if ($availableBalance < $amount) {
                throw new Exception("Insufficient available balance. Available: {$availableBalance}, Requested: {$amount}");
            }

            // Get earnings for payout
            $earnings = $this->getEarningsForPayout($vendorId, $amount);
            if (empty($earnings)) {
                throw new Exception("No available earnings found for payout");
            }

            // Calculate actual payout amount
            $actualAmount = array_sum(array_column($earnings, 'total_earning'));

            // Create payout record
            $payoutData = [
                'vendor_id' => $vendorId,
                'amount' => $actualAmount,
                'payout_method' => $payoutDetails['method'],
                'payout_details' => $payoutDetails['details'] ?? [],
                'status' => 'pending',
                'notes' => $payoutDetails['notes'] ?? null
            ];

            $payout = $this->createPayout($payoutData);
            if (!$payout) {
                throw new Exception("Failed to create payout record");
            }

            // Update earnings with payout ID
            $earningIds = array_column($earnings, 'id');
            $this->updateEarningsForPayout($payout['id'], $earningIds);

            // Update vendor balances
            $this->updateVendorBalance($vendorId, $actualAmount, 'subtract');

            return $payout;
        } catch (Exception $e) {
            error_log("VendorRepository createPayoutRequest error: " . $e->getMessage());
            return null;
        }
    }

    public function processPayout(int $payoutId, array $processingData): bool
    {
        try {
            $payout = $this->findPayoutById($payoutId);
            if (!$payout) {
                throw new Exception("Payout not found");
            }

            // Mark earnings as paid
            $this->markEarningsAsPaid($payoutId);

            // Update payout status
            $updateData = [
                'status' => 'processing',
                'processed_by' => $processingData['processed_by'] ?? null,
                'gateway_response' => $processingData['gateway_response'] ?? null
            ];

            return $this->updatePayout($payoutId, $updateData);
        } catch (Exception $e) {
            error_log("VendorRepository processPayout error: " . $e->getMessage());
            return false;
        }
    }

    public function completePayout(int $payoutId, array $completionData): bool
    {
        try {
            $payout = $this->findPayoutById($payoutId);
            if (!$payout) {
                throw new Exception("Payout not found");
            }

            // Update vendor total earnings
            $this->updateVendorEarnings($payout['vendor_id'], $payout['amount']);

            // Update payout status
            $updateData = [
                'status' => 'completed',
                'transaction_reference' => $completionData['transaction_reference'] ?? null,
                'processed_at' => date('Y-m-d H:i:s'),
                'gateway_response' => $completionData['gateway_response'] ?? $payout['gateway_response']
            ];

            if (isset($completionData['processed_by'])) {
                $updateData['processed_by'] = $completionData['processed_by'];
            }

            return $this->updatePayout($payoutId, $updateData);
        } catch (Exception $e) {
            error_log("VendorRepository completePayout error: " . $e->getMessage());
            return false;
        }
    }

    public function getVendorPerformance(int $vendorId, string $period = 'monthly'): array
    {
        try {
            $performance = [
                'period' => $period,
                'vendor_id' => $vendorId
            ];

            $currentYear = date('Y');
            $currentMonth = date('m');

            if ($period === 'monthly') {
                // Get current month data
                $currentMonthData = $this->getMonthlyEarnings($vendorId, $currentYear, $currentMonth);
                
                // Get previous month data
                $prevMonth = $currentMonth == 1 ? 12 : $currentMonth - 1;
                $prevYear = $currentMonth == 1 ? $currentYear - 1 : $currentYear;
                $prevMonthData = $this->getMonthlyEarnings($vendorId, $prevYear, $prevMonth);

                $performance['current_month'] = $currentMonthData;
                $performance['previous_month'] = $prevMonthData;
                
                // Calculate growth
                $currentAmount = $currentMonthData['total_amount'] ?? 0;
                $prevAmount = $prevMonthData['total_amount'] ?? 0;
                
                if ($prevAmount > 0) {
                    $growth = (($currentAmount - $prevAmount) / $prevAmount) * 100;
                } else {
                    $growth = $currentAmount > 0 ? 100 : 0;
                }
                
                $performance['growth_rate'] = round($growth, 2);

            } elseif ($period === 'yearly') {
                // Get yearly data for last 12 months
                $yearlyData = [];
                for ($i = 11; $i >= 0; $i--) {
                    $date = date('Y-m', strtotime("-{$i} months"));
                    list($year, $month) = explode('-', $date);
                    
                    $monthData = $this->getMonthlyEarnings($vendorId, $year, $month);
                    $monthData['month'] = $date;
                    
                    $yearlyData[] = $monthData;
                }
                
                $performance['yearly_data'] = $yearlyData;
            }

            // Get top products
            $performance['top_products'] = $this->getEarningsByProduct($vendorId);

            return $performance;
        } catch (Exception $e) {
            error_log("VendorRepository getVendorPerformance error: " . $e->getMessage());
            return [];
        }
    }
}