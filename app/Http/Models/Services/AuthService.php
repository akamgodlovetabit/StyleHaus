<?php

namespace App\Models\Services;

require_once __DIR__ . '/../Repositories/UserRepository.php';
require_once __DIR__ . '/../Traits/Sluggable.php';
require_once __DIR__ . '/ValidationService.php';
require_once __DIR__ . '/NotificationService.php';

use App\Models\Repositories\UserRepository;
use App\Models\Services\NotificationService;
use App\Models\Services\ValidationService;
use Exception;

class AuthService
{
    private $userRepository;
    private $notificationService;
    private $validationService;

    public function __construct()
    {
        $this->userRepository = new UserRepository();
        $this->notificationService = new NotificationService();
        $this->validationService = new ValidationService();
    }

    public function register(array $data): array
    {
        try {
            // Validate input
            $validationResult = $this->validationService->validateUserRegistration($data);
            if (!$validationResult['success']) {
                return [
                    'success' => false,
                    'message' => 'Please fix the validation errors',
                    'errors' => $validationResult['errors'] ?? [],
                    'valid' => false
                ];
            }

            // Check if email already exists
            if ($this->userRepository->emailExists($data['email'])) {
                return [
                    'success' => false,
                    'message' => 'Registration failed',
                    'errors' => ['email' => 'Email address is already registered'],
                    'valid' => false
                ];
            }

            // Check if username already exists
            if ($this->userRepository->usernameExists($data['username'])) {
                return [
                    'success' => false,
                    'message' => 'Registration failed',
                    'errors' => ['username' => 'Username is already taken'],
                    'valid' => false
                ];
            }

            // Create user
            $userData = [
                'email' => $data['email'],
                'username' => $data['username'],
                'password' => $data['password'],
                'first_name' => $data['first_name'] ?? null,
                'last_name' => $data['last_name'] ?? null
            ];

            $user = $this->userRepository->create($userData);

            if ($user) {
                // Send verification email
                $emailSent = $this->notificationService->sendVerificationEmail($user);

                // Log registration
                $this->logRegistration($user);

                return [
                    'success' => true,
                    'message' => $emailSent
                        ? 'Registration successful! Please check your email to verify your account.'
                        : 'Registration successful! Please check your email to verify your account.',
                    'user' => $user,
                    'email_sent' => $emailSent,
                    'requires_verification' => true
                ];
            }

            return [
                'success' => false,
                'message' => 'Registration failed. Please try again.',
                'errors' => ['general' => 'Registration failed. Please try again.']
            ];
        } catch (Exception $e) {
            error_log("AuthService register error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred during registration',
                'errors' => ['general' => 'An error occurred during registration']
            ];
        }
    }

    public function login(string $emailOrUsername, string $password): array
    {
        try {
            // Find user by email or username
            $user = $this->userRepository->findByEmail($emailOrUsername);
            if (!$user) {
                $user = $this->userRepository->findByUsername($emailOrUsername);
            }

            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'Invalid credentials',
                    'errors' => ['credentials' => 'Invalid email/username or password'],
                    'valid' => false
                ];
            }

            // Check if email is verified
            if (!$user['email_verified']) {
                return [
                    'success' => false,
                    'message' => 'Email verification required',
                    'errors' => ['email' => 'Please verify your email address first'],
                    'requires_verification' => true,
                    'user_id' => $user['id']
                ];
            }

            // Validate password
            if (!$this->userRepository->validatePassword($password, $user['password'])) {
                return [
                    'success' => false,
                    'message' => 'Invalid credentials',
                    'errors' => ['credentials' => 'Invalid email/username or password'],
                    'valid' => false
                ];
            }

            // Update last login
            $this->userRepository->update($user['id'], ['last_login' => date('Y-m-d H:i:s')]);

            // Remove sensitive data before returning
            unset($user['password']);
            unset($user['verification_token']);
            unset($user['reset_token']);
            unset($user['reset_token_expiry']);

            return [
                'success' => true,
                'message' => 'Login successful',
                'user' => $user,
                'valid' => true
            ];
        } catch (Exception $e) {
            error_log("AuthService login error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred during login',
                'errors' => ['general' => 'An error occurred during login']
            ];
        }
    }

    public function verifyEmail(string $token): array
    {
        try {
            $success = $this->userRepository->verifyEmail($token);

            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Email verified successfully! You can now log in.',
                    'verified' => true
                ];
            }

            return [
                'success' => false,
                'message' => 'Invalid or expired verification token',
                'verified' => false
            ];
        } catch (Exception $e) {
            error_log("AuthService verifyEmail error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred during email verification',
                'verified' => false
            ];
        }
    }

    public function forgotPassword(string $email): array
    {
        try {
            $user = $this->userRepository->findByEmail($email);

            if (!$user) {
                // Return success even if email not found (for security)
                return [
                    'success' => true,
                    'message' => 'If an account exists with this email, you will receive a password reset link.',
                    'email_sent' => false
                ];
            }

            // Generate reset token
            $resetToken = bin2hex(random_bytes(32));
            $resetTokenExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $updateData = [
                'reset_token' => $resetToken,
                'reset_token_expiry' => $resetTokenExpiry
            ];

            if ($this->userRepository->update($user['id'], $updateData)) {
                // Send password reset email
                $emailSent = $this->notificationService->sendPasswordResetEmail($user, $resetToken);

                return [
                    'success' => true,
                    'message' => 'Password reset link has been sent to your email.',
                    'email_sent' => $emailSent,
                    'token_generated' => true
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to process password reset request',
                'email_sent' => false
            ];
        } catch (Exception $e) {
            error_log("AuthService forgotPassword error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while processing your request',
                'email_sent' => false
            ];
        }
    }

    public function resetPassword(string $token, string $password): array
    {
        try {
            // Find user by reset token
            $user = $this->findUserByResetToken($token);

            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'Invalid or expired reset token',
                    'valid_token' => false
                ];
            }

            // Check if token is expired
            if (strtotime($user['reset_token_expiry']) < time()) {
                return [
                    'success' => false,
                    'message' => 'Reset token has expired',
                    'valid_token' => false,
                    'token_expired' => true
                ];
            }

            // Validate password
            $validationResult = $this->validationService->validatePassword($password);
            if (!$validationResult['success']) {
                return array_merge($validationResult, ['valid_token' => true]);
            }

            // Update password and clear reset token
            if ($this->userRepository->updatePassword($user['id'], $password)) {
                $this->userRepository->update($user['id'], [
                    'reset_token' => null,
                    'reset_token_expiry' => null
                ]);

                return [
                    'success' => true,
                    'message' => 'Password has been reset successfully. You can now log in with your new password.',
                    'password_reset' => true
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to reset password',
                'password_reset' => false
            ];
        } catch (Exception $e) {
            error_log("AuthService resetPassword error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while resetting your password',
                'password_reset' => false
            ];
        }
    }

    public function validateEmail(string $email): array
    {
        try {
            // Basic validation
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return [
                    'success' => true,
                    'valid' => false,
                    'message' => 'Invalid email format',
                    'available' => false
                ];
            }

            $exists = $this->userRepository->emailExists($email);

            return [
                'success' => true,
                'valid' => true,
                'available' => !$exists,
                'message' => $exists ? 'Email already registered' : 'Email is available'
            ];
        } catch (Exception $e) {
            error_log("AuthService validateEmail error: " . $e->getMessage());
            return [
                'success' => false,
                'valid' => false,
                'available' => false,
                'message' => 'Error validating email'
            ];
        }
    }

    public function validateUsername(string $username): array
    {
        try {
            // Basic validation
            if (strlen($username) < 3) {
                return [
                    'success' => true,
                    'valid' => false,
                    'message' => 'Username must be at least 3 characters',
                    'available' => false
                ];
            }

            if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
                return [
                    'success' => true,
                    'valid' => false,
                    'message' => 'Username can only contain letters, numbers, and underscores',
                    'available' => false
                ];
            }

            $exists = $this->userRepository->usernameExists($username);

            return [
                'success' => true,
                'valid' => true,
                'available' => !$exists,
                'message' => $exists ? 'Username already taken' : 'Username is available'
            ];
        } catch (Exception $e) {
            error_log("AuthService validateUsername error: " . $e->getMessage());
            return [
                'success' => false,
                'valid' => false,
                'available' => false,
                'message' => 'Error validating username'
            ];
        }
    }

    private function findUserByResetToken(string $token): ?array
    {
        try {
            $db = \App\Core\Database\Connection::getInstance();
            $sql = "SELECT * FROM users WHERE reset_token = :token AND is_active = 1 LIMIT 1";
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':token', $token);
            $stmt->execute();

            $user = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $user ?: null;
        } catch (Exception $e) {
            error_log("findUserByResetToken error: " . $e->getMessage());
            return null;
        }
    }

    private function logRegistration(array $user): void
    {
        $logMessage = sprintf(
            "[REGISTRATION] New user: ID=%d, Email=%s, Username=%s, Time=%s",
            $user['id'],
            $user['email'],
            $user['username'],
            date('Y-m-d H:i:s')
        );
        error_log($logMessage);
    }
}