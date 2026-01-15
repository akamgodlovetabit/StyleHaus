<?php

namespace App\Models\Services;

use App\Models\Entities\VendorRegistration;
use App\Models\Entities\VendorProfile;
use App\Models\Entities\User;
use App\Models\Services\ValidationService;
use App\Models\Services\NotificationService;
use Exception;

class VendorServiceOld
{
    private $vendorRegistration;
    private $vendorProfile;
    private $userEntity;
    private $validationService;
    private $notificationService;

    public function __construct()
    {
        $this->vendorRegistration = new VendorRegistration();
        $this->vendorProfile = new VendorProfile();
        $this->userEntity = new User();
        $this->validationService = new ValidationService();
        $this->notificationService = new NotificationService();
    }

    public function register(array $data): array
    {
        try {
            // Validate input
            $validationResult = $this->validationService->validateVendorRegistration($data);
            if (!$validationResult['success']) {
                return [
                    'success' => false,
                    'message' => 'Please fix the validation errors',
                    'errors' => $validationResult['errors'] ?? [],
                    'valid' => false
                ];
            }

            // Check if user exists and is eligible
            $user = $this->userEntity->findById($data['user_id']);
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found',
                    'errors' => ['user_id' => 'Invalid user account'],
                    'valid' => false
                ];
            }

            // Check if user already has a pending or active vendor application
            $existingRegistration = $this->vendorRegistration->findByUserId($data['user_id']);
            if ($existingRegistration) {
                if ($existingRegistration['status'] === 'pending' || $existingRegistration['status'] === 'under_review') {
                    return [
                        'success' => false,
                        'message' => 'You already have a pending vendor application',
                        'errors' => ['general' => 'You already have a pending vendor application'],
                        'existing_application' => $existingRegistration
                    ];
                }
                
                if ($existingRegistration['status'] === 'approved') {
                    return [
                        'success' => false,
                        'message' => 'You are already a registered vendor',
                        'errors' => ['general' => 'You are already a registered vendor'],
                        'existing_application' => $existingRegistration
                    ];
                }
            }

            // Check if store name is available
            if ($this->vendorRegistration->storeNameExists($data['store_name'])) {
                return [
                    'success' => false,
                    'message' => 'Store name already taken',
                    'errors' => ['store_name' => 'This store name is already taken'],
                    'valid' => false
                ];
            }

            // Create vendor registration
            $registrationId = $this->vendorRegistration->create($data);

            if ($registrationId) {
                $registration = $this->vendorRegistration->findById($registrationId);
                
                // Send notification email
                $this->notificationService->sendVendorRegistrationEmail($user, $registration);
                
                // Send admin notification
                $this->notificationService->sendVendorRegistrationAdminNotification($registration);
                
                // Log registration
                $this->logVendorRegistration($registration);

                return [
                    'success' => true,
                    'message' => 'Vendor registration submitted successfully! Our team will review your application within 2-3 business days.',
                    'registration' => $registration,
                    'registration_id' => $registrationId
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to submit vendor registration',
                'errors' => ['general' => 'Failed to submit vendor registration']
            ];

        } catch (Exception $e) {
            error_log("VendorService register error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred during vendor registration',
                'errors' => ['general' => 'An error occurred during vendor registration']
            ];
        }
    }

    public function approveRegistration(int $registrationId, int $adminId): array
    {
        try {
            $registration = $this->vendorRegistration->findById($registrationId);
            
            if (!$registration) {
                return [
                    'success' => false,
                    'message' => 'Vendor registration not found'
                ];
            }

            if ($registration['status'] !== 'pending' && $registration['status'] !== 'under_review') {
                return [
                    'success' => false,
                    'message' => 'Registration cannot be approved in its current status'
                ];
            }

            // Update registration status
            $updated = $this->vendorRegistration->updateStatus($registrationId, 'approved', null, $adminId);
            
            if ($updated) {
                // Create vendor profile
                $profileId = $this->vendorProfile->createFromRegistration($registration);
                
                if ($profileId) {
                    // Send approval email to vendor
                    $user = $this->userEntity->findById($registration['user_id']);
                    $profile = $this->vendorProfile->findByUserId($registration['user_id']);
                    
                    $this->notificationService->sendVendorApprovalEmail($user, $profile);
                    
                    // Log approval
                    $this->logVendorApproval($registration, $adminId);
                    
                    return [
                        'success' => true,
                        'message' => 'Vendor registration approved successfully',
                        'profile_id' => $profileId
                    ];
                }
            }
        

        return [
            'success' => false,
            'message' => 'Failed to approve vendor registration'
        ];

    } catch (Exception $e) {
        error_log("VendorService approveRegistration error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred while approving vendor registration'
        ];
    }
}

public function rejectRegistration(int $registrationId, string $reason, int $adminId): array
{
    try {
        $registration = $this->vendorRegistration->findById($registrationId);
        
        if (!$registration) {
            return [
                'success' => false,
                'message' => 'Vendor registration not found'
            ];
        }

        if ($registration['status'] !== 'pending' && $registration['status'] !== 'under_review') {
            return [
                'success' => false,
                'message' => 'Registration cannot be rejected in its current status'
            ];
        }

        // Update registration status
        $updated = $this->vendorRegistration->updateStatus($registrationId, 'rejected', $reason, $adminId);
        
        if ($updated) {
            // Send rejection email to vendor
            $user = $this->userEntity->findById($registration['user_id']);
            $this->notificationService->sendVendorRejectionEmail($user, $registration, $reason);
            
            // Log rejection
            $this->logVendorRejection($registration, $adminId, $reason);
            
            return [
                'success' => true,
                'message' => 'Vendor registration rejected successfully'
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to reject vendor registration'
        ];

    } catch (Exception $e) {
        error_log("VendorService rejectRegistration error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred while rejecting vendor registration'
        ];
    }
}

public function getRegistrationStatus(int $userId): array
{
    try {
        $registration = $this->vendorRegistration->findByUserId($userId);
        
        if (!$registration) {
            return [
                'success' => true,
                'has_registration' => false,
                'message' => 'No vendor registration found'
            ];
        }

        $statusInfo = $this->getStatusInfo($registration['status']);
        
        return [
            'success' => true,
            'has_registration' => true,
            'registration' => $registration,
            'status_info' => $statusInfo
        ];

    } catch (Exception $e) {
        error_log("VendorService getRegistrationStatus error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred while fetching registration status'
        ];
    }
}

public function getVendorProfile(int $userId): array
{
    try {
        $profile = $this->vendorProfile->findByUserId($userId);
        
        if (!$profile) {
            return [
                'success' => false,
                'message' => 'No vendor profile found'
            ];
        }

        return [
            'success' => true,
            'profile' => $profile
        ];

    } catch (Exception $e) {
        error_log("VendorService getVendorProfile error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred while fetching vendor profile'
        ];
    }
}

public function updateVendorProfile(int $userId, array $data): array
{
    try {
        $profile = $this->vendorProfile->findByUserId($userId);
        
        if (!$profile) {
            return [
                'success' => false,
                'message' => 'No vendor profile found'
            ];
        }

        // Validate input
        $validationResult = $this->validationService->validateVendorProfileUpdate($data);
        if (!$validationResult['success']) {
            return [
                'success' => false,
                'message' => 'Please fix the validation errors',
                'errors' => $validationResult['errors'] ?? []
            ];
        }

        // Update profile
        $updated = $this->vendorProfile->update($profile['id'], $data);
        
        if ($updated) {
            // Get updated profile
            $updatedProfile = $this->vendorProfile->findByUserId($userId);
            
            return [
                'success' => true,
                'message' => 'Vendor profile updated successfully',
                'profile' => $updatedProfile
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to update vendor profile'
        ];

    } catch (Exception $e) {
        error_log("VendorService updateVendorProfile error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred while updating vendor profile'
        ];
    }
}

public function checkStoreAvailability(string $storeName, string $storeSlug = null): array
{
    try {
        $storeNameAvailable = !$this->vendorRegistration->storeNameExists($storeName);
        
        if ($storeSlug) {
            $storeSlugAvailable = !$this->vendorRegistration->storeSlugExists($storeSlug);
        } else {
            // Generate slug from store name if not provided
            $tempSlug = $this->generateSlug($storeName);
            $storeSlugAvailable = !$this->vendorRegistration->storeSlugExists($tempSlug);
        }

        return [
            'success' => true,
            'store_name_available' => $storeNameAvailable,
            'store_slug_available' => $storeSlugAvailable,
            'suggestions' => !$storeNameAvailable ? $this->generateStoreNameSuggestions($storeName) : []
        ];

    } catch (Exception $e) {
        error_log("VendorService checkStoreAvailability error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred while checking store availability'
        ];
    }
}

public function getCategories(): array
{
    return [
        'fashion' => [
            'women' => ['dresses', 'tops', 'bottoms', 'outerwear', 'accessories'],
            'men' => ['shirts', 'pants', 'jackets', 'accessories', 'footwear'],
            'children' => ['boys', 'girls', 'baby'],
            'sports' => ['activewear', 'sports_gear', 'footwear']
        ],
        'accessories' => [
            'jewelry' => ['necklaces', 'earrings', 'bracelets', 'rings'],
            'bags' => ['handbags', 'backpacks', 'clutches', 'wallets'],
            'shoes' => ['heels', 'flats', 'sneakers', 'boots'],
            'watches' => ['analog', 'digital', 'smart_watches']
        ],
        'beauty' => [
            'skincare' => ['cleansers', 'moisturizers', 'serums', 'masks'],
            'makeup' => ['foundation', 'lipstick', 'eyeshadow', 'mascara'],
            'fragrance' => ['perfume', 'cologne', 'body_spray'],
            'haircare' => ['shampoo', 'conditioner', 'styling', 'treatments']
        ],
        'home' => [
            'decor' => ['wall_art', 'vases', 'candles', 'pillows'],
            'kitchen' => ['cookware', 'dinnerware', 'utensils', 'appliances'],
            'furniture' => ['living_room', 'bedroom', 'dining', 'office']
        ]
    ];
}

public function getBusinessTypes(): array
{
    return [
        'individual' => [
            'name' => 'Individual/Sole Proprietor',
            'description' => 'Single person business',
            'requirements' => ['id_proof', 'address_proof']
        ],
        'company' => [
            'name' => 'Private Limited Company',
            'description' => 'Registered business entity',
            'requirements' => ['company_registration', 'tax_certificate']
        ],
        'brand' => [
            'name' => 'Fashion Brand',
            'description' => 'Established fashion brand',
            'requirements' => ['brand_registration', 'portfolio']
        ],
        'designer' => [
            'name' => 'Independent Designer',
            'description' => 'Fashion designer/creator',
            'requirements' => ['portfolio', 'design_samples']
        ],
        'boutique' => [
            'name' => 'Boutique Store',
            'description' => 'Physical or online boutique',
            'requirements' => ['store_photos', 'business_license']
        ]
    ];
}

private function getStatusInfo(string $status): array
{
    $statuses = [
        'pending' => [
            'label' => 'Pending Review',
            'description' => 'Your application is awaiting review by our team',
            'icon' => 'clock',
            'color' => 'warning',
            'estimated_time' => '2-3 business days',
            'next_steps' => ['Wait for review', 'Check your email']
        ],
        'under_review' => [
            'label' => 'Under Review',
            'description' => 'Your application is currently being reviewed',
            'icon' => 'search',
            'color' => 'info',
            'estimated_time' => '1-2 business days',
            'next_steps' => ['Wait for decision', 'Be available for contact']
        ],
        'approved' => [
            'label' => 'Approved',
            'description' => 'Your vendor account has been approved',
            'icon' => 'check-circle',
            'color' => 'success',
            'estimated_time' => 'Immediate access',
            'next_steps' => ['Set up your store', 'Add products', 'Configure settings']
        ],
        'rejected' => [
            'label' => 'Rejected',
            'description' => 'Your application was not approved',
            'icon' => 'times-circle',
            'color' => 'danger',
            'estimated_time' => 'Can reapply in 30 days',
            'next_steps' => ['Review feedback', 'Improve application', 'Reapply later']
        ],
        'suspended' => [
            'label' => 'Suspended',
            'description' => 'Your vendor account is temporarily suspended',
            'icon' => 'ban',
            'color' => 'secondary',
            'estimated_time' => 'Contact support',
            'next_steps' => ['Contact support', 'Address issues', 'Request reinstatement']
        ]
    ];

    return $statuses[$status] ?? [
        'label' => 'Unknown',
        'description' => 'Status information not available',
        'icon' => 'question-circle',
        'color' => 'secondary'
    ];
}

private function generateStoreNameSuggestions(string $storeName): array
{
    $suggestions = [];
    $baseName = preg_replace('/[^a-z0-9]/i', '', $storeName);
    
    $suffixes = ['store', 'shop', 'boutique', 'collection', 'style', 'fashion', 'apparel'];
    $prefixes = ['my', 'the', 'modern', 'urban', 'luxury', 'premium', 'vintage'];
    
    // Add suffix variations
    foreach ($suffixes as $suffix) {
        $suggestions[] = $baseName . ' ' . ucfirst($suffix);
    }
    
    // Add prefix variations
    foreach ($prefixes as $prefix) {
        $suggestions[] = ucfirst($prefix) . ' ' . $baseName;
    }
    
    // Add year variations
    $currentYear = date('Y');
    $suggestions[] = $baseName . ' ' . $currentYear;
    
    // Add location variations (if we had location data)
    // $suggestions[] = $baseName . ' NYC';
    
    return array_slice($suggestions, 0, 5); // Return only 5 suggestions
}

private function generateSlug(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug;
}

private function logVendorRegistration(array $registration): void
{
    $logMessage = sprintf(
        "New vendor registration: ID=%d, Store=%s, Type=%s, User=%d, Time=%s",
        $registration['id'],
        $registration['store_name'],
        $registration['business_type'],
        $registration['user_id'],
        date('Y-m-d H:i:s')
    );
    error_log($logMessage);
}

private function logVendorApproval(array $registration, int $adminId): void
{
    $logMessage = sprintf(
        "Vendor registration approved: ID=%d, Store=%s, ApprovedBy=%d, Time=%s",
        $registration['id'],
        $registration['store_name'],
        $adminId,
        date('Y-m-d H:i:s')
    );
    error_log($logMessage);
}

private function logVendorRejection(array $registration, int $adminId, string $reason): void
{
    $logMessage = sprintf(
        "Vendor registration rejected: ID=%d, Store=%s, Reason=%s, RejectedBy=%d, Time=%s",
        $registration['id'],
        $registration['store_name'],
        substr($reason, 0, 100),
        $adminId,
        date('Y-m-d H:i:s')
    );
    error_log($logMessage);
}
}









class VendorService
{
    private $vendorRepository;
    private $validationService;
    private $notificationService;

    public function __construct()
    {
        $this->vendorRepository = new VendorRepository();
        $this->validationService = new ValidationService();
        $this->notificationService = new NotificationService();
    }

    public function registerVendor(array $data): array
    {
        try {
            // Validate vendor registration data
            $validationResult = $this->validationService->validateVendorRegistration($data);
            if (!$validationResult['success']) {
                return $validationResult;
            }

            // Check if user already has a vendor profile
            if ($this->vendorRepository->vendorExists($data['user_id'])) {
                return [
                    'success' => false,
                    'errors' => ['user_id' => 'User already has a vendor profile'],
                    'message' => 'Vendor registration failed'
                ];
            }

            // Create vendor profile
            $vendorData = [
                'user_id' => $data['user_id'],
                'business_name' => $data['business_name'],
                'business_email' => $data['business_email'],
                'business_phone' => $data['business_phone'] ?? null,
                'business_type' => $data['business_type'] ?? 'individual',
                'description' => $data['description'] ?? null,
                'address_line1' => $data['address_line1'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'country' => $data['country'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'status' => 'pending',
                'verification_status' => 'unverified',
                'onboarding_step' => 2
            ];

            $vendor = $this->vendorRepository->createVendorProfile($vendorData);

            if ($vendor) {
                // Send vendor registration notification
                $this->notificationService->sendVendorRegistrationEmail($vendor);
                
                // Send admin notification
                $this->notificationService->sendNewVendorNotification($vendor);

                // Create default commission structure
                $this->createDefaultCommissions($vendor['id']);

                return [
                    'success' => true,
                    'vendor' => $vendor,
                    'message' => 'Vendor registration submitted successfully! Your application is under review.'
                ];
            }

            return [
                'success' => false,
                'errors' => ['general' => 'Failed to create vendor profile'],
                'message' => 'Vendor registration failed'
            ];

        } catch (Exception $e) {
            error_log("VendorService registerVendor error: " . $e->getMessage());
            return [
                'success' => false,
                'errors' => ['general' => 'An error occurred during vendor registration'],
                'message' => 'Vendor registration failed'
            ];
        }
    }

    public function updateVendorProfile(int $vendorId, array $data): array
    {
        try {
            // Validate vendor update data
            $validationResult = $this->validationService->validateVendorUpdate($data);
            if (!$validationResult['success']) {
                return $validationResult;
            }

            // Check store slug availability if provided
            if (isset($data['store_url_slug'])) {
                if ($this->vendorRepository->storeSlugExists($data['store_url_slug'], $vendorId)) {
                    return [
                        'success' => false,
                        'errors' => ['store_url_slug' => 'Store URL slug is already taken'],
                        'message' => 'Profile update failed'
                    ];
                }
            }

            $success = $this->vendorRepository->updateVendorProfile($vendorId, $data);

            if ($success) {
                $vendor = $this->vendorRepository->findVendorById($vendorId);
                return [
                    'success' => true,
                    'vendor' => $vendor,
                    'message' => 'Vendor profile updated successfully'
                ];
            }

            return [
                'success' => false,
                'errors' => ['general' => 'Failed to update vendor profile'],
                'message' => 'Profile update failed'
            ];

        } catch (Exception $e) {
            error_log("VendorService updateVendorProfile error: " . $e->getMessage());
            return [
                'success' => false,
                'errors' => ['general' => 'An error occurred while updating vendor profile'],
                'message' => 'Profile update failed'
            ];
        }
    }

    public function updateVendorStatus(int $vendorId, string $status, array $data = []): array
    {
        try {
            $vendor = $this->vendorRepository->findVendorById($vendorId);
            if (!$vendor) {
                return [
                    'success' => false,
                    'message' => 'Vendor not found'
                ];
            }

            $updateData = ['status' => $status];

            if ($status === 'approved') {
                $updateData['approved_at'] = date('Y-m-d H:i:s');
                $updateData['onboarding_step'] = 3;
            } elseif ($status === 'rejected') {
                $updateData['verification_notes'] = $data['reason'] ?? null;
            }

            $success = $this->vendorRepository->updateVendorProfile($vendorId, $updateData);

            if ($success) {
                // Send status notification
                $this->notificationService->sendVendorStatusEmail($vendor, $status, $data['reason'] ?? null);

                return [
                    'success' => true,
                    'message' => "Vendor status updated to {$status}",
                    'vendor' => $this->vendorRepository->findVendorById($vendorId)
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to update vendor status'
            ];

        } catch (Exception $e) {
            error_log("VendorService updateVendorStatus error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while updating vendor status'
            ];
        }
    }

    public function getVendorDashboard(int $vendorId): array
    {
        try {
            $vendor = $this->vendorRepository->findVendorById($vendorId);
            if (!$vendor) {
                return [
                    'success' => false,
                    'message' => 'Vendor not found'
                ];
            }

            $stats = $this->vendorRepository->getVendorDashboardStats($vendorId);
            $performance = $this->vendorRepository->getVendorPerformance($vendorId, 'monthly');
            $recentEarnings = $this->vendorRepository->findEarningsByVendorId($vendorId, [], 10, 0);
            $recentPayouts = $this->vendorRepository->findPayoutsByVendorId($vendorId, [], 10, 0);

            return [
                'success' => true,
                'vendor' => $vendor,
                'stats' => $stats,
                'performance' => $performance,
                'recent_earnings' => $recentEarnings,
                'recent_payouts' => $recentPayouts
            ];

        } catch (Exception $e) {
            error_log("VendorService getVendorDashboard error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while fetching vendor dashboard'
            ];
        }
    }

    public function processOrderEarnings(int $orderId, int $vendorId, array $orderItems): array
    {
        try {
            $success = $this->vendorRepository->processOrderEarnings($orderId, $vendorId, $orderItems);

            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Order earnings processed successfully'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to process order earnings'
            ];

        } catch (Exception $e) {
            error_log("VendorService processOrderEarnings error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while processing order earnings'
            ];
        }
    }

    public function releaseEarnings(int $vendorId): array
    {
        try {
            $success = $this->vendorRepository->releasePendingEarnings($vendorId);

            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Pending earnings released successfully'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to release pending earnings'
            ];

        } catch (Exception $e) {
            error_log("VendorService releaseEarnings error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while releasing pending earnings'
            ];
        }
    }

    public function requestPayout(int $vendorId, float $amount, array $payoutDetails): array
    {
        try {
            // Validate payout request
            if ($amount <= 0) {
                return [
                    'success' => false,
                    'errors' => ['amount' => 'Invalid payout amount'],
                    'message' => 'Payout request failed'
                ];
            }

            // Validate payout method
            $allowedMethods = ['bank_transfer', 'paypal', 'stripe', 'check'];
            if (!in_array($payoutDetails['method'], $allowedMethods)) {
                return [
                    'success' => false,
                    'errors' => ['method' => 'Invalid payout method'],
                    'message' => 'Payout request failed'
                ];
            }

            // Check minimum payout amount
            $minimumPayout = 20.00; // Minimum $20 payout
            if ($amount < $minimumPayout) {
                return [
                    'success' => false,
                    'errors' => ['amount' => "Minimum payout amount is {$minimumPayout}"],
                    'message' => 'Payout request failed'
                ];
            }

            // Create payout request
            $payout = $this->vendorRepository->createPayoutRequest($vendorId, $amount, $payoutDetails);

            if ($payout) {
                // Send payout request notification
                $vendor = $this->vendorRepository->findVendorById($vendorId);
                $this->notificationService->sendPayoutRequestEmail($vendor, $payout);

                // Send admin notification
                $this->notificationService->sendNewPayoutNotification($vendor, $payout);

                return [
                    'success' => true,
                    'payout' => $payout,
                    'message' => 'Payout request submitted successfully'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to create payout request'
            ];

        } catch (Exception $e) {
            error_log("VendorService requestPayout error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while creating payout request'
            ];
        }
    }

    public function processPayout(int $payoutId, int $adminId, array $processingData): array
    {
        try {
            $payout = $this->vendorRepository->findPayoutById($payoutId);
            if (!$payout) {
                return [
                    'success' => false,
                    'message' => 'Payout not found'
                ];
            }

            if ($payout['status'] !== 'pending') {
                return [
                    'success' => false,
                    'message' => 'Payout is not in pending status'
                ];
            }

            $processingData['processed_by'] = $adminId;
            $success = $this->vendorRepository->processPayout($payoutId, $processingData);

            if ($success) {
                // Send processing notification
                $vendor = $this->vendorRepository->findVendorById($payout['vendor_id']);
                $this->notificationService->sendPayoutProcessingEmail($vendor, $payout);

                return [
                    'success' => true,
                    'message' => 'Payout processing initiated'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to process payout'
            ];

        } catch (Exception $e) {
            error_log("VendorService processPayout error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while processing payout'
            ];
        }
    }

    public function completePayout(int $payoutId, array $completionData): array
    {
        try {
            $payout = $this->vendorRepository->findPayoutById($payoutId);
            if (!$payout) {
                return [
                    'success' => false,
                    'message' => 'Payout not found'
                ];
            }

            if ($payout['status'] !== 'processing') {
                return [
                    'success' => false,
                    'message' => 'Payout is not in processing status'
                ];
            }

            $success = $this->vendorRepository->completePayout($payoutId, $completionData);

            if ($success) {
                // Send completion notification
                $vendor = $this->vendorRepository->findVendorById($payout['vendor_id']);
                $this->notificationService->sendPayoutCompletedEmail($vendor, $payout);

                // Update vendor last payout date
                $this->vendorRepository->updateVendorProfile($payout['vendor_id'], [
                    'last_payout_date' => date('Y-m-d')
                ]);

                return [
                    'success' => true,
                    'message' => 'Payout completed successfully'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to complete payout'
            ];

        } catch (Exception $e) {
            error_log("VendorService completePayout error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while completing payout'
            ];
        }
    }

    public function updateCommission(int $vendorId, array $commissionData): array
    {
        try {
            // Validate commission data
            $validationResult = $this->validationService->validateCommission($commissionData);
            if (!$validationResult['success']) {
                return $validationResult;
            }

            // Deactivate existing active commission for same criteria
            $existingCommission = $this->vendorRepository->findActiveCommission(
                $vendorId,
                $commissionData['category_id'] ?? null,
                $commissionData['product_type'] ?? 'physical'
            );

            if ($existingCommission) {
                $this->vendorRepository->updateCommission($existingCommission['id'], ['is_active' => false]);
            }

            // Create new commission
            $commissionData['vendor_id'] = $vendorId;
            $commissionData['is_active'] = true;
            
            if (!isset($commissionData['start_date'])) {
                $commissionData['start_date'] = date('Y-m-d');
            }

            $commission = $this->vendorRepository->createCommission($commissionData);

            if ($commission) {
                return [
                    'success' => true,
                    'commission' => $commission,
                    'message' => 'Commission updated successfully'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to update commission'
            ];

        } catch (Exception $e) {
            error_log("VendorService updateCommission error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while updating commission'
            ];
        }
    }

    public function getVendorAnalytics(int $vendorId, string $period = 'monthly'): array
    {
        try {
            $performance = $this->vendorRepository->getVendorPerformance($vendorId, $period);
            
            // Get additional analytics data
            $vendor = $this->vendorRepository->findVendorById($vendorId);
            
            // Calculate metrics
            $metrics = [
                'conversion_rate' => $vendor['total_orders'] > 0 ? 
                    ($vendor['total_customers'] / $vendor['total_orders']) * 100 : 0,
                'average_order_value' => $vendor['total_orders'] > 0 ? 
                    $vendor['total_earnings'] / $vendor['total_orders'] : 0,
                'customer_retention_rate' => 0, // Would need additional data
                'return_rate' => $vendor['return_rate'] ?? 0,
                'fulfillment_rate' => $vendor['order_fulfillment_rate'] ?? 0
            ];

            return [
                'success' => true,
                'performance' => $performance,
                'metrics' => $metrics,
                'vendor' => $vendor
            ];

        } catch (Exception $e) {
            error_log("VendorService getVendorAnalytics error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while fetching vendor analytics'
            ];
        }
    }

    public function getAdminVendorReports(array $filters = []): array
    {
        try {
            $vendors = $this->vendorRepository->getAllVendors($filters, 100, 0);
            
            $reports = [
                'total_vendors' => $this->vendorRepository->countAllVendors($filters),
                'active_vendors' => $this->vendorRepository->countAllVendors(array_merge($filters, ['status' => 'approved'])),
                'pending_vendors' => $this->vendorRepository->countAllVendors(array_merge($filters, ['status' => 'pending'])),
                'total_earnings' => 0,
                'pending_payouts' => 0,
                'vendor_distribution' => []
            ];

            foreach ($vendors as $vendor) {
                $reports['total_earnings'] += $vendor['total_earnings'];
                
                // Count by status
                $status = $vendor['status'];
                if (!isset($reports['vendor_distribution'][$status])) {
                    $reports['vendor_distribution'][$status] = 0;
                }
                $reports['vendor_distribution'][$status]++;
            }

            // Get pending payouts
            $pendingPayouts = $this->vendorRepository->getPendingPayouts();
            $reports['pending_payouts'] = count($pendingPayouts);
            $reports['pending_payouts_amount'] = array_sum(array_column($pendingPayouts, 'amount'));

            return [
                'success' => true,
                'reports' => $reports,
                'vendors' => array_slice($vendors, 0, 10) // Top 10 vendors
            ];

        } catch (Exception $e) {
            error_log("VendorService getAdminVendorReports error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while fetching admin reports'
            ];
        }
    }

    private function createDefaultCommissions(int $vendorId): void
    {
        try {
            $defaultCommissions = [
                [
                    'vendor_id' => $vendorId,
                    'category_id' => null,
                    'product_type' => 'physical',
                    'commission_rate' => 15.00,
                    'commission_type' => 'percentage',
                    'start_date' => date('Y-m-d'),
                    'is_active' => true
                ],
                [
                    'vendor_id' => $vendorId,
                    'category_id' => null,
                    'product_type' => 'digital',
                    'commission_rate' => 25.00,
                    'commission_type' => 'percentage',
                    'start_date' => date('Y-m-d'),
                    'is_active' => true
                ],
                [
                    'vendor_id' => $vendorId,
                    'category_id' => null,
                    'product_type' => 'service',
                    'commission_rate' => 20.00,
                    'commission_type' => 'percentage',
                    'start_date' => date('Y-m-d'),
                    'is_active' => true
                ]
            ];

            foreach ($defaultCommissions as $commission) {
                $this->vendorRepository->createCommission($commission);
            }
        } catch (Exception $e) {
            error_log("VendorService createDefaultCommissions error: " . $e->getMessage());
        }
    }
}