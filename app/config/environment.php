<?php

/**
 * Environment Detection
 */
function detectEnvironment() {
    // Check for environment variable first
    if (getenv('APP_ENV')) {
        return getenv('APP_ENV');
    }
    
    // Check for local development environments
    if (in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1']) || 
        strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || 
        strpos($_SERVER['HTTP_HOST'] ?? '', '.local') !== false ||
        strpos($_SERVER['HTTP_HOST'] ?? '', '.test') !== false) {
        return 'local';
    }
    
    // Check for staging environment
    if (strpos($_SERVER['HTTP_HOST'] ?? '', 'stage.') !== false ||
        strpos($_SERVER['HTTP_HOST'] ?? '', 'staging.') !== false ||
        strpos($_SERVER['HTTP_HOST'] ?? '', 'dev.') !== false) {
        return 'staging';
    }
    
    // Default to production
    return 'production';
}

/**
 * Protocol Detection (HTTP/HTTPS)
 */
function detectProtocol() {
    if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
        ($_SERVER['SERVER_PORT'] ?? 0) == 443) {
        return 'https://';
    }
    
    // Check for load balancers or proxies
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        return 'https://';
    }
    
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') {
        return 'https://';
    }
    
    return 'http://';
}

// Detect current environment
$environment = detectEnvironment();

// Define root URL based on environment
$protocol = detectProtocol();
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptPath = dirname($_SERVER['SCRIPT_NAME'] ?? '');

switch ($environment) {
    case 'local':
        $rootPath = $protocol . $host . $scriptPath;
        // Remove public from path if present
        $rootPath = rtrim(str_replace('/public', '', $rootPath), '/') . '/';
        define('ENVIRONMENT', 'development');
        define('DEBUG', true);
        break;
        
    case 'staging':
        $rootPath = 'https://staging.yourfashionstore.com/';
        define('ENVIRONMENT', 'staging');
        define('DEBUG', true);
        break;
        
    case 'production':
        $rootPath = 'https://yourfashionstore.com/';
        define('ENVIRONMENT', 'production');
        define('DEBUG', false);
        break;
        
    default:
        $rootPath = $protocol . $host . $scriptPath;
        $rootPath = rtrim($rootPath, '/') . '/';
        define('ENVIRONMENT', 'production');
        define('DEBUG', false);
}

// Define the root constant if not already defined
if (!defined('ROOT')) {
    define('ROOT', $rootPath);
}

// Define path constants
if (!defined('ASSETS_PATH')) {
    define('ASSETS_PATH', ROOT . 'public/'. 'assets/');
}

if (!defined('IMAGES_PATH')) {
    define('IMAGES_PATH', ASSETS_PATH . 'images/');
}

if (!defined('UPLOADS_PATH')) {
    define('UPLOADS_PATH', ROOT . 'uploads/');
}

// Application paths
define('APP_PATH', realpath(__DIR__ . '/../app') . '/');
define('PUBLIC_PATH', realpath(__DIR__ . '/../public') . '/');
define('STORAGE_PATH', realpath(__DIR__ . '/../../storage') . '/');
define('CONFIG_PATH', realpath(__DIR__) . '/');

/**
 * Performance Optimization
 */
if (ENVIRONMENT === 'production') {
    // Enable opcache if available
    if (function_exists('opcache_invalidate') && !headers_sent()) {
        opcache_invalidate(__FILE__, true);
    }
    
    // Set appropriate headers for production
    if (!headers_sent()) {
        header_remove('X-Powered-By');
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    }
}

/**
 * Security Headers
 */
if (!headers_sent()) {
    header("X-Frame-Options: SAMEORIGIN");
    header("X-Content-Type-Options: nosniff");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("X-XSS-Protection: 1; mode=block");
}

/**
 * Additional Performance Constants
 */
define('ADMIN_EMAIL', 'admin@stylehaus.com');

define('DS', DIRECTORY_SEPARATOR);
define('CACHE_TIME', DEBUG ? 0 : 86400); // 1 day cache for production
define('ASSET_VERSION', DEBUG ? time() : '1.0.0');
define('APP_NAME', 'Fashion Store');
define('APP_VERSION', '1.0.0');

// Database constants (you can move these to a separate config file)
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'fashion_store');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

// Database constants
// define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
// define('DB_NAME', getenv('DB_NAME') ?: 'stylehaus');
// define('DB_USER', getenv('DB_USER') ?: 'root');
// define('DB_PASS', getenv('DB_PASS') ?: '');
// define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

// Timezone
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'America/New_York');