<?php

namespace App\Models\Services;

class ValidationService
{

    public function validateUserRegistration(array $data): array
    {
        $errors = [];

        // Email validation
        if (empty($data['email'] ?? '')) {  // Use null coalescing operator
            $errors['email'] = 'Email is required';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address';
        } elseif (strlen($data['email']) > 255) {
            $errors['email'] = 'Email cannot exceed 255 characters';
        }

        // Username validation
        if (empty($data['username'] ?? '')) {
            $errors['username'] = 'Username is required';
        } elseif (strlen($data['username']) < 3) {
            $errors['username'] = 'Username must be at least 3 characters';
        } elseif (strlen($data['username']) > 100) {
            $errors['username'] = 'Username cannot exceed 100 characters';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
            $errors['username'] = 'Username can only contain letters, numbers, and underscores';
        }

        // Password validation
        $password = $data['password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        if (empty($password)) {
            $errors['password'] = 'Password is required';
        } elseif (strlen($password) < 8
        ) {
            $errors['password'] = 'Password must be at least 8 characters';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $errors['password'] = 'Password must contain at least one uppercase letter';
        } elseif (!preg_match('/[a-z]/', $password)) {
            $errors['password'] = 'Password must contain at least one lowercase letter';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Password must contain at least one number';
        }

        // Confirm password
        if ($password !== $confirmPassword) {
            $errors['confirm_password'] = 'Passwords do not match';
        }

        // First name (optional)
        if (isset($data['first_name']) && strlen($data['first_name']) > 100) {
            $errors['first_name'] = 'First name cannot exceed 100 characters';
        }

        // Last name (optional)
        if (isset($data['last_name']) && strlen($data['last_name']) > 100) {
            $errors['last_name'] = 'Last name cannot exceed 100 characters';
        }

        // Terms agreement
        if (empty($data['agree_terms'] ?? '')) {
            $errors['agree_terms'] = 'You must agree to the terms and conditions';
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
    public function validatePassword(string $password): array
    {
        $errors = [];

        if (empty($password)) {
            $errors['password'] = 'Password is required';
        } elseif (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $errors['password'] = 'Password must contain at least one uppercase letter';
        } elseif (!preg_match('/[a-z]/', $password)) {
            $errors['password'] = 'Password must contain at least one lowercase letter';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Password must contain at least one number';
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors' => $errors,
                'message' => 'Please fix the password validation errors'
            ];
        }

        return ['success' => true];
    }

    public function validateLogin(array $data): array
    {
        $errors = [];

        if (empty($data['email'])) {
            $errors['email'] = 'Email or username is required';
        }

        if (empty($data['password'])) {
            $errors['password'] = 'Password is required';
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors' => $errors,
                'message' => 'Please fill in all required fields'
            ];
        }

        return ['success' => true];
    }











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
}