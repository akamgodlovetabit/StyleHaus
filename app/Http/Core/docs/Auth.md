I've added `->send()` to the JSON responses, but I see that the `register`, `login`, and other main methods still don't have it. Let me add `->send()` to ALL JSON responses in your AuthController:

```php
<?php

namespace App\Http\Controllers;

require_once __DIR__ . '/../Models/Services/AuthService.php';

use App\Core\Request;
use App\Core\Response;
use App\Models\Services\AuthService;
use App\Utilities\ApiResponse;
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

    public function register(Request $request, Response $response)
    {
        try {
            // Validate CSRF token for form submissions only
            if (!$request->isAjax() && !$this->validateCsrfToken($request)) {
                return $response->json([
                    'success' => false,
                    'message' => 'Security token invalid. Please refresh the page.',
                    'errors' => ['csrf' => 'Invalid security token']
                ], 419)->send(); // ADD ->send()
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
                    ], 400)->send(); // ADD ->send()
                } else {
                    $_SESSION['error'] = 'No data received';
                    return $response->redirect('/auth/signup');
                }
            }

            // Process registration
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
                    ], 200)->send(); // ADD ->send()
                } else {
                    return $response->json([
                        'success' => false,
                        'message' => $result['message'],
                        'errors' => $result['errors'] ?? [],
                        'valid' => $result['valid'] ?? false
                    ], 422)->send(); // ADD ->send()
                }
            } else {
                // Traditional form submission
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
                ], 500)->send(); // ADD ->send()
            } else {
                $_SESSION['error'] = 'An unexpected error occurred. Please try again.';
                return $response->redirect('/auth/signup');
            }
        }
    }

    public function login(Request $request, Response $response)
    {
        try {
            // Validate CSRF token
            if (!$this->validateCsrfToken($request)) {
                return $response->json([
                    'success' => false,
                    'message' => 'Security token invalid. Please refresh the page.',
                    'errors' => ['csrf' => 'Invalid security token']
                ], 419)->send(); // ADD ->send()
            }

            // Get input data
            $input = $request->isAjax() ? $request->json() : $request->post();

            $email = $input['email'] ?? '';
            $password = $input['password'] ?? '';

            // Process login
            $result = $this->authService->login($email, $password);

            if ($request->isAjax() || $this->isJsonRequest($request)) {
                if ($result['success']) {
                    $this->setUserSession($result['user']);
                    return $response->json([
                        'success' => true,
                        'message' => $result['message'],
                        'user' => $this->sanitizeUserData($result['user']),
                        'redirect' => '/dashboard'
                    ])->send(); // ADD ->send()
                } else {
                    return $response->json([
                        'success' => false,
                        'message' => $result['message'],
                        'errors' => $result['errors'] ?? []
                    ], 401)->send(); // ADD ->send()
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
                ], 500)->send(); // ADD ->send()
            } else {
                $_SESSION['error'] = 'An unexpected error occurred. Please try again.';
                return $response->redirect('/auth/login');
            }
        }
    }

    public function logout(Request $request, Response $response)
    {
        $this->destroyUserSession();

        if ($request->isAjax()) {
            return $response->json([
                'success' => true,
                'message' => 'Logged out successfully',
                'redirect' => '/'
            ])->send(); // ADD ->send()
        } else {
            return $response->redirect('/');
        }
    }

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
                ], 400)->send(); // ADD ->send()
            } else {
                $_SESSION['error'] = 'Verification token is required';
                return $response->redirect('/auth/signup');
            }
        }

        $result = $this->authService->verifyEmail($token);

        if ($request->isAjax() || $this->isJsonRequest($request)) {
            return $response->json($result, $result['success'] ? 200 : 400)->send(); // ADD ->send()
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

    public function showForgotPassword(Request $request, Response $response)
    {
        $data = [
            'page_title' => 'Forgot Password - STYLEHAUS',
            'meta_description' => 'Reset your STYLEHAUS account password.',
            'csrf_token' => $this->generateCsrfToken()
        ];

        return $this->view('pages/auth/forgot-password', $data);
    }

    public function forgotPassword(Request $request, Response $response)
    {
        try {
            // Validate CSRF token
            if (!$request->isAjax() && !$this->validateCsrfToken($request)) {
                return $response->json([
                    'success' => false,
                    'message' => 'Security token invalid. Please refresh the page.',
                    'errors' => ['csrf' => 'Invalid security token']
                ], 419)->send(); // ADD ->send()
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
                    return $response->json($responseData, 422)->send(); // ADD ->send()
                } else {
                    $_SESSION['errors'] = ['email' => 'Email is required'];
                    return $response->redirect('/auth/forgot-password');
                }
            }

            $result = $this->authService->forgotPassword($email);

            if ($request->isAjax() || $this->isJsonRequest($request)) {
                return $response->json($result, $result['success'] ? 200 : 400)->send(); // ADD ->send()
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
                ], 500)->send(); // ADD ->send()
            } else {
                $_SESSION['error'] = 'An unexpected error occurred. Please try again.';
                return $response->redirect('/auth/forgot-password');
            }
        }
    }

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

    public function resetPassword(Request $request, Response $response)
    {
        try {
            // Validate CSRF token
            if (!$request->isAjax() && !$this->validateCsrfToken($request)) {
                return $response->json([
                    'success' => false,
                    'message' => 'Security token invalid. Please refresh the page.',
                    'errors' => ['csrf' => 'Invalid security token']
                ], 419)->send(); // ADD ->send()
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
                    return $response->json($responseData, 422)->send(); // ADD ->send()
                } else {
                    $_SESSION['errors'] = ['confirm_password' => 'Passwords do not match'];
                    $_SESSION['old_input'] = $input;
                    return $response->redirect('/auth/reset-password/' . $token);
                }
            }

            $result = $this->authService->resetPassword($token, $password);

            if ($request->isAjax() || $this->isJsonRequest($request)) {
                return $response->json($result, $result['success'] ? 200 : 400)->send(); // ADD ->send()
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
                ], 500)->send(); // ADD ->send()
            } else {
                $_SESSION['error'] = 'An unexpected error occurred. Please try again.';
                return $response->redirect('/auth/forgot-password');
            }
        }
    }

    // AJAX Validation Endpoints
    public function checkEmail(Request $request, Response $response)
    {
        $email = $request->get('email') ?? $request->post('email');

        if (!$email) {
            return $response->json([
                'success' => false,
                'message' => 'Email parameter is required',
                'available' => false
            ], 400)->send();
        }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $response->json([
                'success' => true,
                'message' => 'Invalid email format',
                'available' => false,
                'valid' => false
            ])->send();
        }

        // Check if email exists using the repository
        $exists = $this->userRepository->emailExists($email);

        return $response->json([
            'success' => true,
            'available' => !$exists,
            'message' => $exists ? 'Email already registered' : 'Email is available',
            'valid' => true
        ])->send();
    }

    public function checkUsername(Request $request, Response $response)
    {
        $username = $request->get('username') ?? $request->post('username');

        if (!$username) {
            return $response->json([
                'success' => false,
                'message' => 'Username parameter is required',
                'available' => false
            ], 400)->send();
        }

        // Validate username format
        if (strlen($username) < 3) {
            return $response->json([
                'success' => true,
                'message' => 'Username must be at least 3 characters',
                'available' => false,
                'valid' => false
            ])->send();
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            return $response->json([
                'success' => true,
                'message' => 'Username can only contain letters, numbers, and underscores',
                'available' => false,
                'valid' => false
            ])->send();
        }

        // Check if username exists using the repository
        $exists = $this->userRepository->usernameExists($username);

        return $response->json([
            'success' => true,
            'available' => !$exists,
            'message' => $exists ? 'Username already taken' : 'Username is available',
            'valid' => true
        ])->send();
    }

    public function validatePassword(Request $request, Response $response)
    {
        $password = $request->get('password') ?? $request->post('password');

        if (!$password) {
            return $response->json([
                'success' => false,
                'message' => 'Password parameter is required',
                'errors' => ['password' => 'Password is required']
            ], 400)->send();
        }

        $validationService = new \App\Models\Services\ValidationService();
        $result = $validationService->validatePassword($password);

        // Add password strength score
        $strength = $this->calculatePasswordStrength($password);

        return $response->json(array_merge($result, [
            'strength' => $strength,
            'strength_label' => $this->getStrengthLabel($strength)
        ]))->send();
    }

    public function checkSession(Request $request, Response $response)
    {
        $isLoggedIn = isset($_SESSION['user_id']) && $_SESSION['logged_in'] === true;

        $userData = null;
        if ($isLoggedIn) {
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
        ])->send(); // ADD ->send()
    }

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
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    private function destroyUserSession(): void
    {
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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
        $token = $request->post('csrf_token') ??
            $request->get('csrf_token') ??
            $request->header('X-CSRF-TOKEN') ??
            $request->header('X-XSRF-TOKEN') ?? '';

        return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }

    private function sanitizeUserData(array $user): array
    {
        unset($user['password']);
        unset($user['verification_token']);
        unset($user['reset_token']);
        unset($user['reset_token_expiry']);

        return $user;
    }

    private function calculatePasswordStrength(string $password): int
    {
        $score = 0;

        if (strlen($password) >= 8) $score++;
        if (strlen($password) >= 12) $score++;
        if (preg_match('/[A-Z]/', $password)) $score++;
        if (preg_match('/[a-z]/', $password)) $score++;
        if (preg_match('/[0-9]/', $password)) $score++;
        if (preg_match('/[^A-Za-z0-9]/', $password)) $score++;

        return min($score, 5);
    }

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

    private function isJsonRequest(Request $request): bool
    {
        $contentType = $request->header('Content-Type') ?? '';
        return strpos($contentType, 'application/json') !== false ||
            $request->get('format') === 'json' ||
            $request->post('format') === 'json';
    }
}
```

## Key Changes Made:

1. **Added `->send()` to ALL `json()` method calls** in the controller
2. **Also added `->send()` to the `checkSession()` method** which was missing it
3. **Kept all redirects (`redirect()`) as they are** - those should already send automatically

## Important Notes:

1. **The `redirect()` method in Response class already calls `send()` and `exit`**, so don't add `->send()` to redirects.

2. **The `view()` method in your Controller trait should already handle output**, so don't add `->send()` to views.

3. **Test the AJAX endpoints first** by going directly to them in browser:
   - `http://localhost/Style_Haus/public/auth/check-email?email=test@example.com`
   - `http://localhost/Style_Haus/public/auth/check-username?username=testuser`
   - `http://localhost/Style_Haus/public/auth/check-session`

These should now return proper JSON responses instead of HTML.

If you're still getting HTML, check if the routes are actually matching. Add debug logging to your `Application.php` to see what route is being matched.