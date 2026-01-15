<?php

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Services\VendorService;
use Exception;

class VendorController
{
    use Controller;

    private $vendorService;

    public function __construct()
    {
        $this->vendorService = new VendorService();
    }

    public function showRegistration(Request $request, Response $response)
    {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['redirect_url'] = '/vendor/register';
            return $response->redirect('/auth/login');
        }

        // Check if user already has a vendor profile
        $status = $this->vendorService->getRegistrationStatus($_SESSION['user_id']);
        if ($status['has_registration']) {
            if ($status['registration']['status'] === 'approved') {
                return $response->redirect('/vendor/dashboard');
            }
            
            // Redirect to status page if pending/rejected
            return $response->redirect('/vendor/status');
        }

        $data = [
            'page_title' => 'Become a Vendor - STYLEHAUS',
            'meta_description' => 'Sell your fashion products on STYLEHAUS marketplace. Reach millions of customers worldwide.',
            'csrf_token' => $this->generateCsrfToken(),
            'categories' => $this->vendorService->getCategories(),
            'business_types' => $this->vendorService->getBusinessTypes()
        ];

        return $this->view('pages/vendor/register', $data);
    }

    public function register(Request $request, Response $response)
    {
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                if ($request->isAjax()) {
                    return $response->json([
                        'success' => false,
                        'message' => 'Please login to continue',
                        'redirect' => '/auth/login'
                    ], 401);
                }
                return $response->redirect('/auth/login');
            }

            // Validate CSRF token
            if (!$this->validateCsrfToken($request)) {
                if ($request->isAjax()) {
                    return $response->json([
                        'success' => false,
                        'message' => 'Security token invalid. Please refresh the page.',
                        'errors' => ['csrf' => 'Invalid security token']
                    ], 419);
                }
                $_SESSION['error'] = 'Security token invalid. Please refresh the page.';
                return $response->redirect('/vendor/register');
            }

            // Get input data
            if ($request->isAjax()) {
                $input = $request->json();
            } else {
                $input = $request->post();
            }

            // Add user ID to input
            $input['user_id'] = $_SESSION['user_id'];

            // Process vendor registration
            $result = $this->vendorService->register($input);

            if ($result['success']) {
                if ($request->isAjax()) {
                    return $response->json([
                        'success' => true,
                        'message' => $result['message'],
                        'registration' => $result['registration'] ?? null,
                        'redirect' => '/vendor/status'
                    ]);
                } else {
                    $_SESSION['success'] = $result['message'];
                    return $response->redirect('/vendor/status');
                }
            } else {
                if ($request->isAjax()) {
                    $statusCode = isset($result['valid']) && !$result['valid'] ? 422 : 400;
                    return $response->json([
                        'success' => false,
                        'message' => $result['message'],
                        'errors' => $result['errors'] ?? [],
                        'existing_application' => $result['existing_application'] ?? null
                    ], $statusCode);
                } else {
                    $_SESSION['errors'] = $result['errors'] ?? [];
                    $_SESSION['old_input'] = $input;
                    return $response->redirect('/vendor/register');
                }
            }

        } catch (Exception $e) {
            error_log("VendorController register error: " . $e->getMessage());
            
            if ($request->isAjax()) {
                return $response->json([
                    'success' => false,
                    'message' => 'An unexpected error occurred. Please try again.',
                    'errors' => ['general' => 'Server error']
                ], 500);
            } else {
                $_SESSION['error'] = 'An unexpected error occurred. Please try again.';
                return $response->redirect('/vendor/register');
            }
        }
    }

    public function showStatus(Request $request, Response $response)
    {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            return $response->redirect('/auth/login');
        }

        // Get registration status
        $status = $this->vendorService->getRegistrationStatus($_SESSION['user_id']);

        if (!$status['success']) {
            $_SESSION['error'] = $status['message'];
            return $response->redirect('/vendor/register');
        }

        $data = [
            'page_title' => 'Vendor Application Status - STYLEHAUS',
            'meta_description' => 'Check the status of your vendor application.',
            'has_registration' => $status['has_registration'],
            'registration' => $status['registration'] ?? null,
            'status_info' => $status['status_info'] ?? null
        ];

        return $this->view('pages/vendor/status', $data);
    }

    public function checkAvailability(Request $request, Response $response)
    {
        try {
            $storeName = $request->get('store_name');
            $storeSlug = $request->get('store_slug');

            if (!$storeName) {
                return $response->json([
                    'success' => false,
                    'message' => 'Store name is required'
                ], 400);
            }

            $result = $this->vendorService->checkStoreAvailability($storeName, $storeSlug);

            return $response->json($result);

        } catch (Exception $e) {
            error_log("VendorController checkAvailability error: " . $e->getMessage());
            return $response->json([
                'success' => false,
                'message' => 'An error occurred while checking availability'
            ], 500);
        }
    }

    public function getCategories(Request $request, Response $response)
    {
        try {
            $categories = $this->vendorService->getCategories();
            
            return $response->json([
                'success' => true,
                'categories' => $categories
            ]);

        } catch (Exception $e) {
            error_log("VendorController getCategories error: " . $e->getMessage());
            return $response->json([
                'success' => false,
                'message' => 'An error occurred while fetching categories'
            ], 500);
        }
    }

    public function dashboard(Request $request, Response $response)
    {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            return $response->redirect('/auth/login');
        }

        // Check if user has an approved vendor account
        $profile = $this->vendorService->getVendorProfile($_SESSION['user_id']);
        
        if (!$profile['success']) {
            // Check registration status
            $status = $this->vendorService->getRegistrationStatus($_SESSION['user_id']);
            
            if ($status['has_registration']) {
                if ($status['registration']['status'] === 'pending' || $status['registration']['status'] === 'under_review') {
                    return $response->redirect('/vendor/status');
                }
            }
            
            // No vendor account, redirect to registration
            return $response->redirect('/vendor/register');
        }

        $data = [
            'page_title' => 'Vendor Dashboard - STYLEHAUS',
            'meta_description' => 'Manage your vendor account and products.',
            'vendor' => $profile['profile'],
            'csrf_token' => $this->generateCsrfToken()
        ];

        return $this->view('pages/vendor/dashboard', $data);
    }

    public function updateProfile(Request $request, Response $response)
    {
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                if ($request->isAjax()) {
                    return $response->json([
                        'success' => false,
                        'message' => 'Please login to continue',
                        'redirect' => '/auth/login'
                    ], 401);
                }
                return $response->redirect('/auth/login');
            }

            // Validate CSRF token
            if (!$this->validateCsrfToken($request)) {
                if ($request->isAjax()) {
                    return $response->json([
                        'success' => false,
                        'message' => 'Security token invalid. Please refresh the page.',
                        'errors' => ['csrf' => 'Invalid security token']
                    ], 419);
                }
                $_SESSION['error'] = 'Security token invalid. Please refresh the page.';
                return $response->redirect('/vendor/dashboard');
            }

            // Get input data
            if ($request->isAjax()) {
                $input = $request->json();
            } else {
                $input = $request->post();
            }

            // Update vendor profile
            $result = $this->vendorService->updateVendorProfile($_SESSION['user_id'], $input);

            if ($result['success']) {
                if ($request->isAjax()) {
                    return $response->json([
                        'success' => true,
                        'message' => $result['message'],
                        'profile' => $result['profile']
                    ]);
                } else {
                    $_SESSION['success'] = $result['message'];
                    return $response->redirect('/vendor/dashboard');
                }
            } else {
                if ($request->isAjax()) {
                    return $response->json([
                        'success' => false,
                        'message' => $result['message'],
                        'errors' => $result['errors'] ?? []
                    ], 422);
                } else {
                    $_SESSION['errors'] = $result['errors'] ?? [];
                    $_SESSION['old_input'] = $input;
                    return $response->redirect('/vendor/dashboard');
                }
            }

        } catch (Exception $e) {
            error_log("VendorController updateProfile error: " . $e->getMessage());
            
            if ($request->isAjax()) {
                return $response->json([
                    'success' => false,
                    'message' => 'An unexpected error occurred. Please try again.',
                    'errors' => ['general' => 'Server error']
                ], 500);
            } else {
                $_SESSION['error'] = 'An unexpected error occurred. Please try again.';
                return $response->redirect('/vendor/dashboard');
            }
        }
    }

    public function storeFront(Request $request, Response $response, $storeSlug = null)
    {
        try {
            if (!$storeSlug) {
                $storeSlug = $request->get('store');
            }

            $vendorService = new VendorService();
            $profile = $vendorService->getVendorProfileBySlug($storeSlug);

            if (!$profile || $profile['status'] !== 'active') {
                return $response->redirect('/404');
            }

            $data = [
                'page_title' => $profile['store_name'] . ' - STYLEHAUS Vendor',
                'meta_description' => $profile['store_description'] ?? 'Shop at ' . $profile['store_name'] . ' on STYLEHAUS marketplace.',
                'vendor' => $profile
            ];

            return $this->view('pages/vendor/storefront', $data);

        } catch (Exception $e) {
            error_log("VendorController storeFront error: " . $e->getMessage());
            return $response->redirect('/404');
        }
    }

    private function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function validateCsrfToken(Request $request): bool
    {
        $token = $request->post('csrf_token') ?? $request->header('X-CSRF-TOKEN') ?? '';
        return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }
}