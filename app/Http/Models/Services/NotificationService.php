<?php

namespace App\Models\Services;

use Exception;

class NotificationService
{
    public function sendVerificationEmail(array $user): bool
    {
        try {
            $to = $user['email'];
            $subject = 'Verify Your Email - STYLEHAUS';
            $verificationLink = ROOT . 'auth/verify/' . $user['verification_token'];

            $message = $this->buildVerificationEmail($user['username'], $verificationLink);
            $headers = $this->buildEmailHeaders();

            return mail($to, $subject, $message, $headers);
        } catch (Exception $e) {
            error_log("NotificationService sendVerificationEmail error: " . $e->getMessage());
            return false;
        }
    }

    public function sendPasswordResetEmail(array $user, string $resetToken): bool
    {
        try {
            $to = $user['email'];
            $subject = 'Password Reset Request - STYLEHAUS';
            $resetLink = ROOT . 'auth/reset-password/' . $resetToken;

            $message = $this->buildPasswordResetEmail($user['username'], $resetLink);
            $headers = $this->buildEmailHeaders();

            return mail($to, $subject, $message, $headers);
        } catch (Exception $e) {
            error_log("NotificationService sendPasswordResetEmail error: " . $e->getMessage());
            return false;
        }
    }

    public function sendWelcomeEmail(array $user): bool
    {
        try {
            $to = $user['email'];
            $subject = 'Welcome to STYLEHAUS!';

            $message = $this->buildWelcomeEmail($user['username']);
            $headers = $this->buildEmailHeaders();

            return mail($to, $subject, $message, $headers);
        } catch (Exception $e) {
            error_log("NotificationService sendWelcomeEmail error: " . $e->getMessage());
            return false;
        }
    }

    private function buildVerificationEmail(string $username, string $verificationLink): string
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #333; color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 5px; }
                .button { display: inline-block; background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 20px 0; }
                .footer { margin-top: 30px; text-align: center; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>STYLEHAUS</h1>
                </div>
                <div class='content'>
                    <h2>Hello {$username}!</h2>
                    <p>Thank you for registering with STYLEHAUS. To complete your registration and verify your email address, please click the button below:</p>
                    
                    <div style='text-align: center;'>
                        <a href='{$verificationLink}' class='button'>Verify Email Address</a>
                    </div>
                    
                    <p>If the button doesn't work, you can copy and paste this link into your browser:</p>
                    <p><a href='{$verificationLink}'>{$verificationLink}</a></p>
                    
                    <p>This verification link will expire in 24 hours.</p>
                    
                    <p>If you didn't create an account with STYLEHAUS, please ignore this email.</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " STYLEHAUS. All rights reserved.</p>
                    <p>This is an automated email, please do not reply.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function buildPasswordResetEmail(string $username, string $resetLink): string
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #333; color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 5px; }
                .button { display: inline-block; background: #dc3545; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 20px 0; }
                .footer { margin-top: 30px; text-align: center; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>STYLEHAUS</h1>
                </div>
                <div class='content'>
                    <h2>Password Reset Request</h2>
                    <p>Hello {$username},</p>
                    <p>We received a request to reset your password for your STYLEHAUS account.</p>
                    
                    <div style='text-align: center;'>
                        <a href='{$resetLink}' class='button'>Reset Password</a>
                    </div>
                    
                    <p>If the button doesn't work, you can copy and paste this link into your browser:</p>
                    <p><a href='{$resetLink}'>{$resetLink}</a></p>
                    
                    <p>This password reset link will expire in 1 hour.</p>
                    
                    <p>If you didn't request a password reset, please ignore this email. Your account is secure.</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " STYLEHAUS. All rights reserved.</p>
                    <p>This is an automated email, please do not reply.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function buildWelcomeEmail(string $username): string
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #333; color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 5px; }
                .footer { margin-top: 30px; text-align: center; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Welcome to STYLEHAUS!</h1>
                </div>
                <div class='content'>
                    <h2>Hello {$username}!</h2>
                    <p>Welcome to the STYLEHAUS family! We're excited to have you on board.</p>
                    
                    <p>Here's what you can do with your account:</p>
                    <ul>
                        <li>Browse our latest fashion collections</li>
                        <li>Save items to your wishlist</li>
                        <li>Track your orders</li>
                        <li>Receive exclusive offers and discounts</li>
                        <li>Manage your profile and preferences</li>
                    </ul>
                    
                    <p>Start exploring our collection by visiting our store:</p>
                    <p><a href='" . ROOT . "shop'>Visit STYLEHAUS Store</a></p>
                    
                    <p>If you have any questions, feel free to contact our support team.</p>
                    
                    <p>Happy shopping!</p>
                    <p>The STYLEHAUS Team</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " STYLEHAUS. All rights reserved.</p>
                    <p>This is an automated email, please do not reply.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function buildEmailHeaders(): string
    {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: STYLEHAUS <noreply@stylehaus.com>\r\n";
        $headers .= "Reply-To: support@stylehaus.com\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();

        return $headers;
    }




    // Vendor


    public function validateVendorRegistration(array $data): array
    {
        $errors = [];

        // User ID validation
        if (empty($data['user_id'])) {
            $errors['user_id'] = 'User ID is required';
        } elseif (!is_numeric($data['user_id'])) {
            $errors['user_id'] = 'Invalid user ID';
        }

        // Business name validation
        if (empty($data['business_name'])) {
            $errors['business_name'] = 'Business name is required';
        } elseif (strlen($data['business_name']) < 2) {
            $errors['business_name'] = 'Business name must be at least 2 characters';
        } elseif (strlen($data['business_name']) > 255) {
            $errors['business_name'] = 'Business name cannot exceed 255 characters';
        }

        // Business type validation
        $validBusinessTypes = ['individual', 'company', 'brand', 'designer', 'boutique'];
        if (empty($data['business_type'])) {
            $errors['business_type'] = 'Business type is required';
        } elseif (!in_array($data['business_type'], $validBusinessTypes)) {
            $errors['business_type'] = 'Invalid business type';
        }

        // Business email validation
        if (empty($data['business_email'])) {
            $errors['business_email'] = 'Business email is required';
        } elseif (!filter_var($data['business_email'], FILTER_VALIDATE_EMAIL)) {
            $errors['business_email'] = 'Please enter a valid business email address';
        } elseif (strlen($data['business_email']) > 255) {
            $errors['business_email'] = 'Business email cannot exceed 255 characters';
        }

        // Business phone validation
        if (empty($data['business_phone'])) {
            $errors['business_phone'] = 'Business phone is required';
        } elseif (!preg_match('/^[0-9+\-\s()]{10,20}$/', $data['business_phone'])) {
            $errors['business_phone'] = 'Please enter a valid phone number';
        }

        // Store name validation
        if (empty($data['store_name'])) {
            $errors['store_name'] = 'Store name is required';
        } elseif (strlen($data['store_name']) < 3) {
            $errors['store_name'] = 'Store name must be at least 3 characters';
        } elseif (strlen($data['store_name']) > 255) {
            $errors['store_name'] = 'Store name cannot exceed 255 characters';
        }

        // Store slug validation
        if (!empty($data['store_slug'])) {
            if (strlen($data['store_slug']) < 3) {
                $errors['store_slug'] = 'Store slug must be at least 3 characters';
            } elseif (!preg_match('/^[a-z0-9-]+$/', $data['store_slug'])) {
                $errors['store_slug'] = 'Store slug can only contain lowercase letters, numbers, and hyphens';
            }
        }

        // Description validation
        if (!empty($data['description']) && strlen($data['description']) > 2000) {
            $errors['description'] = 'Description cannot exceed 2000 characters';
        }

        // Categories validation
        if (!empty($data['categories']) && is_array($data['categories'])) {
            if (count($data['categories']) > 10) {
                $errors['categories'] = 'You can select up to 10 categories';
            }
        }

        // Website validation
        if (!empty($data['website'])) {
            if (!filter_var($data['website'], FILTER_VALIDATE_URL)) {
                $errors['website'] = 'Please enter a valid website URL';
            } elseif (strlen($data['website']) > 255) {
                $errors['website'] = 'Website URL cannot exceed 255 characters';
            }
        }

        // Tax ID validation
        if (!empty($data['tax_id']) && strlen($data['tax_id']) > 100) {
            $errors['tax_id'] = 'Tax ID cannot exceed 100 characters';
        }

        // Business registration number validation
        if (!empty($data['business_registration_number']) && strlen($data['business_registration_number']) > 100) {
            $errors['business_registration_number'] = 'Registration number cannot exceed 100 characters';
        }

        // Terms agreement
        if (empty($data['agree_terms'])) {
            $errors['agree_terms'] = 'You must agree to the vendor terms and conditions';
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors' => $errors,
                'message' => 'Please fix the validation errors'
            ];
        }

        return ['success' => true];
    }

    public function validateVendorProfileUpdate(array $data): array
    {
        $errors = [];

        // Store description validation
        if (!empty($data['store_description']) && strlen($data['store_description']) > 5000) {
            $errors['store_description'] = 'Store description cannot exceed 5000 characters';
        }

        // Store policy validation
        if (!empty($data['store_policy']) && strlen($data['store_policy']) > 5000) {
            $errors['store_policy'] = 'Store policy cannot exceed 5000 characters';
        }

        // Shipping policy validation
        if (!empty($data['shipping_policy']) && strlen($data['shipping_policy']) > 5000) {
            $errors['shipping_policy'] = 'Shipping policy cannot exceed 5000 characters';
        }

        // Return policy validation
        if (!empty($data['return_policy']) && strlen($data['return_policy']) > 5000) {
            $errors['return_policy'] = 'Return policy cannot exceed 5000 characters';
        }

        // Meta title validation
        if (!empty($data['meta_title']) && strlen($data['meta_title']) > 255) {
            $errors['meta_title'] = 'Meta title cannot exceed 255 characters';
        }

        // Meta description validation
        if (!empty($data['meta_description']) && strlen($data['meta_description']) > 500) {
            $errors['meta_description'] = 'Meta description cannot exceed 500 characters';
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors' => $errors,
                'message' => 'Please fix the validation errors'
            ];
        }

        return ['success' => true];
    }





    // Add For Vendor
    public function sendVendorRegistrationEmail(array $user, array $registration): bool
    {
        try {
            $to = $user['email'];
            $subject = 'Vendor Registration Submitted - STYLEHAUS';

            $message = $this->buildVendorRegistrationEmail($user, $registration);
            $headers = $this->buildEmailHeaders();

            return mail($to, $subject, $message, $headers);
        } catch (Exception $e) {
            error_log("NotificationService sendVendorRegistrationEmail error: " . $e->getMessage());
            return false;
        }
    }

    public function sendVendorRegistrationAdminNotification(array $registration): bool
    {
        try {
            $to = ADMIN_EMAIL; // Define this in your config
            $subject = 'New Vendor Registration - STYLEHAUS';

            $message = $this->buildVendorRegistrationAdminEmail($registration);
            $headers = $this->buildEmailHeaders();

            return mail($to, $subject, $message, $headers);
        } catch (Exception $e) {
            error_log("NotificationService sendVendorRegistrationAdminNotification error: " . $e->getMessage());
            return false;
        }
    }

    public function sendVendorApprovalEmail(array $user, array $profile): bool
    {
        try {
            $to = $user['email'];
            $subject = 'Congratulations! Your Vendor Account Has Been Approved - STYLEHAUS';

            $dashboardUrl = ROOT . 'vendor/dashboard';
            $message = $this->buildVendorApprovalEmail($user, $profile, $dashboardUrl);
            $headers = $this->buildEmailHeaders();

            return mail($to, $subject, $message, $headers);
        } catch (Exception $e) {
            error_log("NotificationService sendVendorApprovalEmail error: " . $e->getMessage());
            return false;
        }
    }

    public function sendVendorRejectionEmail(array $user, array $registration, string $reason): bool
    {
        try {
            $to = $user['email'];
            $subject = 'Update on Your Vendor Registration - STYLEHAUS';

            $reapplyUrl = ROOT . 'vendor/apply';
            $message = $this->buildVendorRejectionEmail($user, $registration, $reason, $reapplyUrl);
            $headers = $this->buildEmailHeaders();

            return mail($to, $subject, $message, $headers);
        } catch (Exception $e) {
            error_log("NotificationService sendVendorRejectionEmail error: " . $e->getMessage());
            return false;
        }
    }

    private function buildVendorRegistrationEmail(array $user, array $registration): string
    {
        $trackingUrl = ROOT . 'vendor/status/' . $registration['uuid'];

        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 5px; }
                .info-box { background: white; border-left: 4px solid #667eea; padding: 15px; margin: 20px 0; }
                .button { display: inline-block; background: #667eea; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 20px 0; }
                .footer { margin-top: 30px; text-align: center; color: #666; font-size: 12px; }
                .status { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
                .status-pending { background: #fff3cd; color: #856404; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Vendor Registration Submitted</h1>
                </div>
                <div class='content'>
                    <h2>Hello {$user['first_name']} {$user['last_name']}!</h2>
                    <p>Thank you for submitting your vendor registration to STYLEHAUS.</p>
                    
                    <div class='info-box'>
                        <h3>Registration Details:</h3>
                        <p><strong>Business Name:</strong> {$registration['business_name']}</p>
                        <p><strong>Store Name:</strong> {$registration['store_name']}</p>
                        <p><strong>Application ID:</strong> {$registration['uuid']}</p>
                        <p><strong>Status:</strong> <span class='status status-pending'>Pending Review</span></p>
                    </div>
                    
                    <p>Our team will review your application within <strong>2-3 business days</strong>. You'll receive another email once your application has been reviewed.</p>
                    
                    <div style='text-align: center;'>
                        <a href='{$trackingUrl}' class='button'>Track Your Application Status</a>
                    </div>
                    
                    <p>In the meantime, you can:</p>
                    <ul>
                        <li>Prepare your product catalog</li>
                        <li>Gather high-quality product images</li>
                        <li>Review our vendor guidelines</li>
                        <li>Set up your store policies</li>
                    </ul>
                    
                    <p>If you have any questions, please contact our vendor support team.</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " STYLEHAUS. All rights reserved.</p>
                    <p>This is an automated email, please do not reply.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function buildVendorRegistrationAdminEmail(array $registration): string
    {
        $adminUrl = ROOT . 'admin/vendors/review/' . $registration['id'];

        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #333; color: white; padding: 30px; text-align: center; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 5px; }
                .info-box { background: white; border: 1px solid #ddd; padding: 20px; margin: 20px 0; }
                .button { display: inline-block; background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; }
                .urgent { color: #dc3545; font-weight: bold; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>New Vendor Registration</h1>
                </div>
                <div class='content'>
                    <h2>New Vendor Application Requires Review</h2>
                    
                    <div class='info-box'>
                        <h3>Application Details:</h3>
                        <p><strong>Business:</strong> {$registration['business_name']}</p>
                        <p><strong>Store:</strong> {$registration['store_name']}</p>
                        <p><strong>Type:</strong> " . ucfirst($registration['business_type']) . "</p>
                        <p><strong>Email:</strong> {$registration['business_email']}</p>
                        <p><strong>Phone:</strong> {$registration['business_phone']}</p>
                        <p><strong>Applied:</strong> " . date('F j, Y g:i A', strtotime($registration['created_at'])) . "</p>
                    </div>
                    
                    <p>Please review this application within <span class='urgent'>48 hours</span>.</p>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='{$adminUrl}' class='button'>Review Application</a>
                    </div>
                    
                    <p>Application will expire on: " . date('F j, Y', strtotime($registration['expires_at'])) . "</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
}
