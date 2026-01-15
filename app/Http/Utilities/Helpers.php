<?php

/**
 * Common helper functions for the application
 */

if (!function_exists('asset')) {
    /**
     * Generate asset URL with versioning
     */
    function asset($path, $versioned = true) {
        $url = ASSETS_PATH . ltrim($path, '/');
        if ($versioned && !DEBUG) {
            $url .= '?v=' . ASSET_VERSION;
        }
        return $url;
    }
}

if (!function_exists('url')) {
    /**
     * Generate absolute URL
     */
    function url($path = '') {
        return ROOT . ltrim($path, '/');
    }
}

if (!function_exists('redirect')) {
    /**
     * Redirect to URL
     */
    function redirect($url, $statusCode = 302) {
        header("Location: " . url($url), true, $statusCode);
        exit;
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Get CSRF token
     */
    function csrf_token() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Generate CSRF hidden input field
     */
    function csrf_field() {
        return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
    }
}

if (!function_exists('old')) {
    /**
     * Get old input value
     */
    function old($key, $default = '') {
        return $_SESSION['old_input'][$key] ?? $default;
    }
}

if (!function_exists('session')) {
    /**
     * Get or set session value
     */
    function session($key = null, $value = null) {
        if ($value !== null) {
            $_SESSION[$key] = $value;
            return $value;
        }
        
        if ($key === null) {
            return $_SESSION;
        }
        
        return $_SESSION[$key] ?? null;
    }
}

if (!function_exists('flash')) {
    /**
     * Set flash message
     */
    function flash($type, $message) {
        $_SESSION['flash'][$type] = $message;
    }
}

if (!function_exists('get_flash')) {
    /**
     * Get and clear flash messages
     */
    function get_flash() {
        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $flash;
    }
}

if (!function_exists('config')) {
    /**
     * Get configuration value
     */
    function config($key, $default = null) {
        static $config = null;
        
        if ($config === null) {
            $configFile = CONFIG_PATH . 'app.php';
            if (file_exists($configFile)) {
                $config = require $configFile;
            } else {
                $config = [];
            }
        }
        
        return array_get($config, $key, $default);
    }
}

if (!function_exists('array_get')) {
    /**
     * Get array value using dot notation
     */
    function array_get($array, $key, $default = null) {
        if (is_null($key)) {
            return $array;
        }
        
        if (isset($array[$key])) {
            return $array[$key];
        }
        
        foreach (explode('.', $key) as $segment) {
            if (!is_array($array) || !array_key_exists($segment, $array)) {
                return $default;
            }
            $array = $array[$segment];
        }
        
        return $array;
    }
}

if (!function_exists('dd')) {
    /**
     * Dump and die - for debugging
     */
    function dd(...$vars) {
        foreach ($vars as $var) {
            echo '<pre>';
            var_dump($var);
            echo '</pre>';
        }
        die();
    }
}

if (!function_exists('abort')) {
    /**
     * Abort with HTTP error
     */
    function abort($code = 404, $message = '') {
        http_response_code($code);
        
        $errorView = "../app/Http/Controllers/_{$code}.php";
        if (file_exists($errorView)) {
            require $errorView;
        } else {
            echo "Error {$code}: {$message}";
        }
        exit;
    }
}