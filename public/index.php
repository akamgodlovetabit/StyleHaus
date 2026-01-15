<?php

require_once __DIR__. '/../app/config/bootstrap.php';
require_once __DIR__. '/../private/ProjectStructureGenerator.php';
require_once __DIR__ . '/../app/Http/Core/Application.php';
require_once __DIR__ . '/../app/Http/Core/Router.php';
require_once __DIR__ . '/../app/Http/Core/Controller.php';
require_once __DIR__. '/../app/Http/Controllers/Middleware/CsrfMiddleware.php';
require_once __DIR__. '/../app/Http/Controllers/Middleware/AdminMiddleware.php';
require_once __DIR__. '/../app/Http/Controllers/Middleware/ApiAuthMiddleware.php';
require_once __DIR__. '/../app/Http/Controllers/Middleware/AuthMiddleware.php';
require_once __DIR__. '/../app/Http/Controllers/Middleware/CorsMiddleware.php';
require_once __DIR__. '/../app/Http/Controllers/Middleware/JsonMiddleware.php';
require_once __DIR__. '/../app/Http/Controllers/Middleware/RateLimitMiddleware.php';
require_once __DIR__. '/../app/Http/Controllers/Middleware/UrlNormalizerMiddleware.php';
require_once __DIR__ . '/../app/Http/Utilities/ApiResponse.php';
// require_once __DIR__ . '/../app/Http/Controllers/Home.php';
use App\Core\Application;

// try {
//     // Initialize application
//     $app = new Application();
    
//     // Run the application
//     $app->run();
    
// } catch (Exception $e) {
//     // Ultimate fallback
//     error_log("Fatal error in index.php: " . $e->getMessage());
//     http_response_code(500);
//     echo "<h1>Welcome to Fashion Store</h1>";
//     echo "<p>We're currently setting up. Please check back soon.</p>";
//     if (DEBUG) {
//         echo "<p>Debug: " . $e->getMessage() . "</p>";
//     }
// }


// Enable all errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session early
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get the URL from the .htaccess rewrite
$url = $_GET['url'] ?? 'home';

// Clean the URL
$url = filter_var($url, FILTER_SANITIZE_URL);
$url = rtrim($url, '/');

// Set it for the application to use
$_GET['url'] = $url;

// Define simple constants if not defined
if (!defined('ROOT')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    define('ROOT', $protocol . $host . rtrim($scriptDir, '/') . '/');
    define('ASSETS_PATH', ROOT . 'assets/');
    define('IMAGES_PATH', ASSETS_PATH . 'images/');
    define('DEBUG', true);
}



// Optional: Add a route to view the project structure
if (isset($_GET['view_structure']) && $_GET['view_structure'] === '1') {
    if (file_exists(__DIR__ . '/../private/ProjectStructureGenerator.php')) {
        require_once __DIR__ . '/../private/ProjectStructureGenerator.php';
        require_once __DIR__ . '/../private/AppConfig.php';
        
        $generator = new ProjectStructureGenerator();
        $structure = $generator->generateUpdatedStructure();
        
        header('Content-Type: text/plain; charset=utf-8');
        echo $structure;
        exit;
    }
}

// try {
//     // Initialize and run application
//     $app = new Application();
//     $app->run();
    
// } catch (Exception $e) {
//     error_log("Fatal error in index.php: " . $e->getMessage());
//     error_log("Trace: " . $e->getTraceAsString());
    
//     http_response_code(500);
//     echo "<h1>500 - Server Error</h1>";
//     if (DEBUG) {
//         echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
//         echo "<p><strong>File:</strong> " . $e->getFile() . " on line " . $e->getLine() . "</p>";
//         echo "<pre>" . $e->getTraceAsString() . "</pre>";
//     } else {
//         echo "<p>Something went wrong. Please try again later.</p>";
//     }
// }

try {
    $app = new Application();
    $app->run();



} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Server Error',
        'error' => DEBUG ? $e->getMessage() : 'Internal server error'
    ]);
}
