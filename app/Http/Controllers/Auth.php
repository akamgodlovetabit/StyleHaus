<?php

namespace App\Http\Controllers;

require_once __DIR__ . '/../Models/Services/AuthService.php';

use App\Core\Request;
use App\Core\Response;
use App\Models\Services\AuthService;
use Exception;

class Auth
{
    use Controller;

    private $authService;
    private $userRepository;

    public function __construct()
    {
        $this->authService = new AuthService();
        $this->userRepository = new \App\Models\Entities\User();
    }

    /**
     * Main authentication index page - shows login form
     * @param Request|null $request
     * @param Response|null $response
     * @return mixed - Renders login view
     */
    public function index(Request $request = null, Response $response = null)
    {
        if (!$request) {
            $request = new Request();
        }
        if (!$response) {
            $response = new Response();
        }

        $data = [
            'page_title' => 'Login - STYLEHAUS',
            'meta_description' => 'Login to your STYLEHAUS account to continue shopping.',
            'csrf_token' => $this->generateCsrfToken()
        ];

        return $this->view('pages/auth/login', $data);
    }

    /**
     * Display the signup/registration form
     * @param Request $request
     * @param Response $response
     * @return mixed - Renders signup view
     */
    public function showSignup(Request $request, Response $response)
    {
        if (!$request) {
            $request = new Request();
        }
        if (!$response) {
            $response = new Response();
        }

        $data = [
            'page_title' => 'Sign Up - STYLEHAUS',
            'meta_description' => 'Create your STYLEHAUS account to shop exclusive fashion collections.',
            'csrf_token' => $this->generateCsrfToken()
        ];

        return $this->view('pages/auth/signup', $data);
    }

    /**
     * Display the login form (alternative to index)
     * @param Request $request
     * @param Response $response
     * @return mixed - Renders login view
     */
    public function showLogin(Request $request, Response $response)
    {
        if (!$request) {
            $request = new Request();
        }
        if (!$response) {
            $response = new Response();
        }

        $data = [
            'page_title' => 'Login - STYLEHAUS',
            'meta_description' => 'Login to your STYLEHAUS account to continue shopping.',
            'csrf_token' => $this->generateCsrfToken()
        ];

        return $this->view('pages/auth/login', $data);
    }

    /**
     * Handle user registration - processes form submission
     * @param Request $request
     * @param Response $response
     * @return Response - JSON response for AJAX or redirect for traditional forms
     */
    public function register(Request $request, Response $response)
    {
        try {
            // Validate CSRF token for form submissions only (not for AJAX/JSON)
            if (!$request->isAjax() && !$this->validateCsrfToken($request)) {
                return $response->json([
                    'success' => false,
                    'message' => 'Security token invalid. Please refresh the page.',
                    'errors' => ['csrf' => 'Invalid security token']
                ], 419)->send(); // FIX: Added ->send()
            }

            // Get input data - handle both JSON and form data
            if ($request->isJson()) {
                $input = $request->json();
            } else {
                $input = $request->post();
            }

            // Debug: Log the input
            error_log("Registration input: " . json_encode($input));

            // Check for required fields early
            if (empty($input)) {
                if ($request->isAjax() || $request->expectsJson()) {
                    return $response->json([
                        'success' => false,
                        'message' => 'No data received',
                        'errors' => ['general' => 'No data received']
                    ], 400)->send(); // FIX: Added ->send()
                } else {
                    $_SESSION['error'] = 'No data received';
                    return $response->redirect('/auth/signup');
                }
            }

            // Process registration through AuthService
            $result = $this->authService->register($input);

            // Handle AJAX/JSON requests
            if ($request->isAjax() || $request->expectsJson()) {
                if ($result['success']) {
                    return $response->json([
                        'success' => true,
                        'message' => $result['message'],
                        'user' => $this->sanitizeUserData($result['user'] ?? []),
                        'redirect' => isset($result['user']['email_verified']) && !$result['user']['email_verified']
                            ? '/auth/verify-email'
                            : '/dashboard'
                    ], 200)->send(); // FIX: Added ->send()
                } else {
                    return $response->json([
                        'success' => false,
                        'message' => $result['message'],
                        'errors' => $result['errors'] ?? [],
                        'valid' => $result['valid'] ?? false
                    ], 422)->send(); // FIX: Added ->send()
                }
            } else {
                // Traditional form submission handling
                if ($result['success']) {
                    if (isset($result['user']) && $result['user']['email_verified']) {
                        $this->setUserSession($result['user']);
                        return $response->redirect('/dashboard');
                    } else {
                        $_SESSION['success'] = $result['message'];
                        return $response->redirect('/auth/verify-email');
                    }
                } else {
                    $_SESSION['errors'] = $result['errors'] ?? [];
                    $_SESSION['old_input'] = $input;
                    return $response->redirect('/auth/signup');
                }
            }
        } catch (Exception $e) {
            error_log("AuthController register error: " . $e->getMessage());

            // Always return JSON for AJAX, even on error
            if ($request->isAjax() || $request->expectsJson()) {
                return $response->json([
                    'success' => false,
                    'message' => 'An unexpected error occurred. Please try again.',
                    'error' => DEBUG ? $e->getMessage() : 'Server error'
                ], 500)->send(); // FIX: Added ->send()
            } else {
                $_SESSION['error'] = 'An unexpected error occurred. Please try again.';
                return $response->redirect('/auth/signup');
            }
        }
    }

    /**
     * Handle user login authentication
     * @param Request $request
     * @param Response $response
     * @return Response - JSON response for AJAX or redirect for traditional forms
     */
    public function login(Request $request, Response $response)
    {
        try {
            // Validate CSRF token
            if (!$this->validateCsrfToken($request)) {
                return $response->json([
                    'success' => false,
                    'message' => 'Security token invalid. Please refresh the page.',
                    'errors' => ['csrf' => 'Invalid security token']
                ], 419)->send(); // FIX: Added ->send()
            }

            // Get input data
            $input = $request->isAjax() ? $request->json() : $request->post();

            $email = $input['email'] ?? '';
            $password = $input['password'] ?? '';

            // Process login through AuthService
            $result = $this->authService->login($email, $password);

            if ($request->isAjax() || $this->isJsonRequest($request)) {
                if ($result['success']) {
                    $this->setUserSession($result['user']);
                    return $response->json([
                        'success' => true,
                        'message' => $result['message'],
                        'user' => $this->sanitizeUserData($result['user']),
                        'redirect' => '/dashboard'
                    ])->send(); // FIX: Added ->send()
                } else {
                    return $response->json([
                        'success' => false,
                        'message' => $result['message'],
                        'errors' => $result['errors'] ?? []
                    ], 401)->send(); // FIX: Added ->send()
                }
            } else {
                // Traditional form submission
                if ($result['success']) {
                    $this->setUserSession($result['user']);
                    return $response->redirect('/dashboard');
                } else {
                    $_SESSION['errors'] = $result['errors'] ?? [];
                    $_SESSION['old_input'] = $input;
                    return $response->redirect('/auth/login');
                }
            }
        } catch (Exception $e) {
            error_log("AuthController login error: " . $e->getMessage());

            if ($request->isAjax() || $this->isJsonRequest($request)) {
                return $response->json([
                    'success' => false,
                    'message' => 'An unexpected error occurred. Please try again.',
                    'errors' => ['general' => 'Server error']
                ], 500)->send(); // FIX: Added ->send()
            } else {
                $_SESSION['error'] = 'An unexpected error occurred. Please try again.';
                return $response->redirect('/auth/login');
            }
        }
    }

    /**
     * Handle user logout
     * @param Request $request
     * @param Response $response
     * @return Response - JSON response for AJAX or redirect for traditional forms
     */
    public function logout(Request $request, Response $response)
    {
        $this->destroyUserSession();

        if ($request->isAjax()) {
            return $response->json([
                'success' => true,
                'message' => 'Logged out successfully',
                'redirect' => '/'
            ])->send(); // FIX: Added ->send()
        } else {
            return $response->redirect('/');
        }
    }

    /**
     * Verify user email with token
     * @param Request $request
     * @param Response $response
     * @param string|null $token - Verification token from URL
     * @return Response - JSON response for AJAX or redirect for traditional forms
     */
    public function verifyEmail(Request $request, Response $response, $token = null)
    {
        if (!$token) {
            $token = $request->get('token');
        }

        if (!$token) {
            if ($request->isAjax() || $this->isJsonRequest($request)) {
                return $response->json([
                    'success' => false,
                    'message' => 'Verification token is required'
                ], 400)->send(); // FIX: Added ->send()
            } else {
                $_SESSION['error'] = 'Verification token is required';
                return $response->redirect('/auth/signup');
            }
        }

        $result = $this->authService->verifyEmail($token);

        if ($request->isAjax() || $this->isJsonRequest($request)) {
            return $response->json($result, $result['success'] ? 200 : 400)->send(); // FIX: Added ->send()
        } else {
            if ($result['success']) {
                $_SESSION['success'] = $result['message'];
                return $response->redirect('/auth/login');
            } else {
                $_SESSION['error'] = $result['message'];
                return $response->redirect('/auth/signup');
            }
        }
    }

    /**
     * Display forgot password form
     * @param Request $request
     * @param Response $response
     * @return mixed - Renders forgot password view
     */
    public function showForgotPassword(Request $request, Response $response)
    {
        $data = [
            'page_title' => 'Forgot Password - STYLEHAUS',
            'meta_description' => 'Reset your STYLEHAUS account password.',
            'csrf_token' => $this->generateCsrfToken()
        ];

        return $this->view('pages/auth/forgot-password', $data);
    }

    /**
     * Handle forgot password request - sends reset email
     * @param Request $request
     * @param Response $response
     * @return Response - JSON response for AJAX or redirect for traditional forms
     */
    public function forgotPassword(Request $request, Response $response)
    {
        try {
            // Validate CSRF token for non-AJAX requests
            if (!$request->isAjax() && !$this->validateCsrfToken($request)) {
                return $response->json([
                    'success' => false,
                    'message' => 'Security token invalid. Please refresh the page.',
                    'errors' => ['csrf' => 'Invalid security token']
                ], 419)->send(); // FIX: Added ->send()
            }

            // Get input data
            $input = $request->isAjax() ? $request->json() : $request->post();
            $email = $input['email'] ?? '';

            if (empty($email)) {
                $responseData = [
                    'success' => false,
                    'message' => 'Email is required',
                    'errors' => ['email' => 'Email is required']
                ];

                if ($request->isAjax() || $this->isJsonRequest($request)) {
                    return $response->json($responseData, 422)->send(); // FIX: Added ->send()
                } else {
                    $_SESSION['errors'] = ['email' => 'Email is required'];
                    return $response->redirect('/auth/forgot-password');
                }
            }

            $result = $this->authService->forgotPassword($email);

            if ($request->isAjax() || $this->isJsonRequest($request)) {
                return $response->json($result, $result['success'] ? 200 : 400)->send(); // FIX: Added ->send()
            } else {
                if ($result['success']) {
                    $_SESSION['success'] = $result['message'];
                } else {
                    $_SESSION['error'] = $result['message'];
                }
                return $response->redirect('/auth/forgot-password');
            }
        } catch (Exception $e) {
            error_log("AuthController forgotPassword error: " . $e->getMessage());

            if ($request->isAjax() || $this->isJsonRequest($request)) {
                return $response->json([
                    'success' => false,
                    'message' => 'An unexpected error occurred. Please try again.'
                ], 500)->send(); // FIX: Added ->send()
            } else {
                $_SESSION['error'] = 'An unexpected error occurred. Please try again.';
                return $response->redirect('/auth/forgot-password');
            }
        }
    }

    /**
     * Display reset password form with token
     * @param Request $request
     * @param Response $response
     * @param string|null $token - Reset token from URL
     * @return mixed - Renders reset password view
     */
    public function showResetPassword(Request $request, Response $response, $token = null)
    {
        if (!$token) {
            return $response->redirect('/auth/forgot-password');
        }

        $data = [
            'page_title' => 'Reset Password - STYLEHAUS',
            'meta_description' => 'Set a new password for your STYLEHAUS account.',
            'token' => $token,
            'csrf_token' => $this->generateCsrfToken()
        ];

        return $this->view('pages/auth/reset-password', $data);
    }

    /**
     * Handle password reset with token
     * @param Request $request
     * @param Response $response
     * @return Response - JSON response for AJAX or redirect for traditional forms
     */
    public function resetPassword(Request $request, Response $response)
    {
        try {
            // Validate CSRF token for non-AJAX requests
            if (!$request->isAjax() && !$this->validateCsrfToken($request)) {
                return $response->json([
                    'success' => false,
                    'message' => 'Security token invalid. Please refresh the page.',
                    'errors' => ['csrf' => 'Invalid security token']
                ], 419)->send(); // FIX: Added ->send()
            }

            // Get input data
            $input = $request->isAjax() ? $request->json() : $request->post();

            $token = $input['token'] ?? '';
            $password = $input['password'] ?? '';
            $confirmPassword = $input['confirm_password'] ?? '';

            // Validate passwords match
            if ($password !== $confirmPassword) {
                $responseData = [
                    'success' => false,
                    'message' => 'Passwords do not match',
                    'errors' => ['confirm_password' => 'Passwords do not match']
                ];

                if ($request->isAjax() || $this->isJsonRequest($request)) {
                    return $response->json($responseData, 422)->send(); // FIX: Added ->send()
                } else {
                    $_SESSION['errors'] = ['confirm_password' => 'Passwords do not match'];
                    $_SESSION['old_input'] = $input;
                    return $response->redirect('/auth/reset-password/' . $token);
                }
            }

            $result = $this->authService->resetPassword($token, $password);

            if ($request->isAjax() || $this->isJsonRequest($request)) {
                return $response->json($result, $result['success'] ? 200 : 400)->send(); // FIX: Added ->send()
            } else {
                if ($result['success']) {
                    $_SESSION['success'] = $result['message'];
                    return $response->redirect('/auth/login');
                } else {
                    $_SESSION['error'] = $result['message'];
                    $_SESSION['old_input'] = $input;
                    return $response->redirect('/auth/reset-password/' . $token);
                }
            }
        } catch (Exception $e) {
            error_log("AuthController resetPassword error: " . $e->getMessage());

            if ($request->isAjax() || $this->isJsonRequest($request)) {
                return $response->json([
                    'success' => false,
                    'message' => 'An unexpected error occurred. Please try again.'
                ], 500)->send(); // FIX: Added ->send()
            } else {
                $_SESSION['error'] = 'An unexpected error occurred. Please try again.';
                return $response->redirect('/auth/forgot-password');
            }
        }
    }

    // =====================================================================
    // AJAX VALIDATION ENDPOINTS
    // =====================================================================

    /**
     * Check if email is available and valid (AJAX endpoint)
     * @param Request $request
     * @param Response $response
     * @return Response - JSON response with availability status
     */
    public function checkEmail(Request $request, Response $response)
    {
        // Get email from GET or POST request
        $email = $request->get('email') ?? $request->post('email');

        if (!$email) {
            return $response->json([
                'success' => false,
                'message' => 'Email parameter is required',
                'available' => false
            ], 400)->send(); // FIX: Added ->send() to output JSON immediately
        }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $response->json([
                'success' => true,
                'message' => 'Invalid email format',
                'available' => false,
                'valid' => false
            ])->send(); // FIX: Added ->send()
        }

        // Check if email exists in database
        $exists = $this->userRepository->emailExists($email);

        return $response->json([
            'success' => true,
            'available' => !$exists,
            'message' => $exists ? 'Email already registered' : 'Email is available',
            'valid' => true
        ])->send(); // FIX: Added ->send()
    }

    /**
     * Check if username is available and valid (AJAX endpoint)
     * @param Request $request
     * @param Response $response
     * @return Response - JSON response with availability status
     */
    public function checkUsername(Request $request, Response $response)
    {
        // Get username from GET or POST request
        $username = $request->get('username') ?? $request->post('username');

        if (!$username) {
            return $response->json([
                'success' => false,
                'message' => 'Username parameter is required',
                'available' => false
            ], 400)->send(); // FIX: Added ->send()
        }

        // Validate username format - minimum 3 characters
        if (strlen($username) < 3) {
            return $response->json([
                'success' => true,
                'message' => 'Username must be at least 3 characters',
                'available' => false,
                'valid' => false
            ])->send(); // FIX: Added ->send()
        }

        // Validate username format - only alphanumeric and underscores
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            return $response->json([
                'success' => true,
                'message' => 'Username can only contain letters, numbers, and underscores',
                'available' => false,
                'valid' => false
            ])->send(); // FIX: Added ->send()
        }

        // Check if username exists in database
        $exists = $this->userRepository->usernameExists($username);

        return $response->json([
            'success' => true,
            'available' => !$exists,
            'message' => $exists ? 'Username already taken' : 'Username is available',
            'valid' => true
        ])->send(); // FIX: Added ->send()
    }

    /**
     * Validate password strength and requirements (AJAX endpoint)
     * @param Request $request
     * @param Response $response
     * @return Response - JSON response with validation results
     */
    public function validatePassword(Request $request, Response $response)
    {
        // Get password from GET or POST request
        $password = $request->get('password') ?? $request->post('password');

        if (!$password) {
            return $response->json([
                'success' => false,
                'message' => 'Password parameter is required',
                'errors' => ['password' => 'Password is required']
            ], 400)->send(); // FIX: Added ->send()
        }

        // Use ValidationService to check password requirements
        $validationService = new \App\Models\Services\ValidationService();
        $result = $validationService->validatePassword($password);

        // Add password strength score for UI feedback
        $strength = $this->calculatePasswordStrength($password);

        return $response->json(array_merge($result, [
            'strength' => $strength,
            'strength_label' => $this->getStrengthLabel($strength)
        ]))->send(); // FIX: Added ->send()
    }

    /**
     * Check user session status (AJAX endpoint)
     * @param Request $request
     * @param Response $response
     * @return Response - JSON response with session information
     */
    public function checkSession(Request $request, Response $response)
    {
        // Check if user is logged in
        $isLoggedIn = isset($_SESSION['user_id']) && $_SESSION['logged_in'] === true;

        $userData = null;
        if ($isLoggedIn) {
            // Return sanitized user data (no sensitive information)
            $userData = [
                'id' => $_SESSION['user_id'],
                'email' => $_SESSION['user_email'],
                'username' => $_SESSION['user_username'],
                'name' => $_SESSION['user_name'],
                'role' => $_SESSION['user_role']
            ];
        }

        return $response->json([
            'success' => true,
            'logged_in' => $isLoggedIn,
            'user' => $userData,
            'session_expiry' => $_SESSION['login_time'] ?? null
        ])->send(); // FIX: Added ->send() here too
    }

    // =====================================================================
    // PRIVATE HELPER METHODS
    // =====================================================================

    /**
     * Set user session data after successful login/registration
     * @param array $user - User data from database
     * @return void
     */
    private function setUserSession(array $user): void
    {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_username'] = $user['username'];
        $_SESSION['user_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_avatar'] = $user['avatar'] ?? null;
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Regenerate CSRF token on login
    }

    /**
     * Destroy user session (logout)
     * @return void
     */
    private function destroyUserSession(): void
    {
        session_unset();
        session_destroy();
        session_start(); // Start new session
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Generate new CSRF token
    }

    /**
     * Generate CSRF token for form protection
     * @return string - CSRF token
     */
    private function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate CSRF token from request
     * @param Request $request
     * @return bool - True if token is valid
     */
    private function validateCsrfToken(Request $request): bool
    {
        // Check token from multiple possible sources
        $token = $request->post('csrf_token') ??
            $request->get('csrf_token') ??
            $request->header('X-CSRF-TOKEN') ??
            $request->header('X-XSRF-TOKEN') ?? '';

        return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }

    /**
     * Remove sensitive information from user data before returning to client
     * @param array $user - User data from database
     * @return array - Sanitized user data
     */
    private function sanitizeUserData(array $user): array
    {
        // Remove sensitive information
        unset($user['password']);
        unset($user['verification_token']);
        unset($user['reset_token']);
        unset($user['reset_token_expiry']);

        return $user;
    }

    /**
     * Calculate password strength score (0-5)
     * @param string $password
     * @return int - Strength score
     */
    private function calculatePasswordStrength(string $password): int
    {
        $score = 0;

        // Length check
        if (strlen($password) >= 8) $score++;
        if (strlen($password) >= 12) $score++;

        // Character variety checks
        if (preg_match('/[A-Z]/', $password)) $score++; // Uppercase
        if (preg_match('/[a-z]/', $password)) $score++; // Lowercase
        if (preg_match('/[0-9]/', $password)) $score++; // Numbers
        if (preg_match('/[^A-Za-z0-9]/', $password)) $score++; // Special chars

        return min($score, 5); // Max score 5
    }

    /**
     * Get human-readable password strength label
     * @param int $strength - Strength score (0-5)
     * @return string - Strength label
     */
    private function getStrengthLabel(int $strength): string
    {
        $labels = [
            0 => 'Very Weak',
            1 => 'Weak',
            2 => 'Fair',
            3 => 'Good',
            4 => 'Strong',
            5 => 'Very Strong'
        ];

        return $labels[$strength] ?? 'Very Weak';
    }

    /**
     * Check if request expects JSON response
     * @param Request $request
     * @return bool - True if request expects JSON
     */
    private function isJsonRequest(Request $request): bool
    {
        $contentType = $request->header('Content-Type') ?? '';
        return strpos($contentType, 'application/json') !== false ||
            $request->get('format') === 'json' ||
            $request->post('format') === 'json';
    }
}