<?php

// Load environment configuration first
require_once __DIR__ . '/environment.php';
require_once __DIR__ . '/../Http/Core/Application.php';

    // Load the layout with the content
    // require __DIR__ . "/../../resources/views/layouts/app.php";

// // Autoload classes
// spl_autoload_register(function ($class) {
//     $prefix = 'App\\';
//     $base_dir = __DIR__ . '/../app/';

//     $len = strlen($prefix);
//     if (strncmp($prefix, $class, $len) !== 0) {
//         return;
//     }

//     $relative_class = substr($class, $len);
//     $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

//     if (file_exists($file)) {
//         require $file;
//     } else {
//         error_log("Class file not found: {$file}");
//     }
// });

// // Start session if not already started
// if (session_status() === PHP_SESSION_NONE) {
//     session_start();
// }

// // Error reporting based on environment
// if (DEBUG) {
//     error_reporting(E_ALL);
//     ini_set('display_errors', 1);
//     ini_set('log_errors', 1);
//     ini_set('error_log', STORAGE_PATH . 'logs/php_errors.log');
// } else {
//     error_reporting(0);
//     ini_set('display_errors', 0);
//     ini_set('log_errors', 1);
//     ini_set('error_log', STORAGE_PATH . 'logs/php_errors.log');
// }

// // Set custom error handler
// set_error_handler(function ($errno, $errstr, $errfile, $errline) {
//     if (!(error_reporting() & $errno)) {
//         return false;
//     }

//     $error_type = [
//         E_ERROR => 'Error',
//         E_WARNING => 'Warning',
//         E_PARSE => 'Parse Error',
//         E_NOTICE => 'Notice',
//         E_CORE_ERROR => 'Core Error',
//         E_CORE_WARNING => 'Core Warning',
//         E_COMPILE_ERROR => 'Compile Error',
//         E_COMPILE_WARNING => 'Compile Warning',
//         E_USER_ERROR => 'User Error',
//         E_USER_WARNING => 'User Warning',
//         E_USER_NOTICE => 'User Notice',
//         E_STRICT => 'Strict Notice',
//         E_RECOVERABLE_ERROR => 'Recoverable Error',
//         E_DEPRECATED => 'Deprecated',
//         E_USER_DEPRECATED => 'User Deprecated'
//     ];

//     $type = $error_type[$errno] ?? 'Unknown Error';

//     error_log("[$type] $errstr in $errfile on line $errline");

//     if (DEBUG && !headers_sent()) {
//         echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; margin: 10px; border: 1px solid #f5c6cb; border-radius: 4px; font-family: Arial, sans-serif;'>";
//         echo "<strong>{$type}:</strong> {$errstr} in <strong>{$errfile}</strong> on line <strong>{$errline}</strong>";
//         echo "</div>";
//     }

//     return true;
// });

// // Set exception handler
// set_exception_handler(function ($exception) {
//     error_log("Uncaught Exception: " . $exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine());

//     if (DEBUG) {
//         echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; margin: 10px; border: 1px solid #f5c6cb; border-radius: 4px; font-family: Arial, sans-serif;'>";
//         echo "<strong>Uncaught Exception:</strong> " . $exception->getMessage();
//         echo "<br><strong>File:</strong> " . $exception->getFile() . " on line <strong>" . $exception->getLine() . "</strong>";
//         echo "<br><strong>Stack Trace:</strong><pre>" . $exception->getTraceAsString() . "</pre>";
//         echo "</div>";
//     } else {
//         http_response_code(500);
//         if (file_exists(__DIR__ . '/../app/Http/Controllers/_500.php')) {
//             require __DIR__ . '/../app/Http/Controllers/_500.php';
//         } else {
//             echo "Server Error: Something went wrong. Please try again later.";
//         }
//     }
// });



// // Custom error handler for uncaught exceptions and errors
// set_exception_handler(function ($exception) {
//     $app = \App\Core\Application::getInstance();
//     if ($app) {
//         $app->handleException($exception);
//     } else {
//         http_response_code(500);
//         if (DEBUG) {
//             echo "<h1>500 - Server Error</h1>";
//             echo "<p><strong>Type:</strong> " . get_class($exception) . "</p>";
//             echo "<p><strong>Message:</strong> " . $exception->getMessage() . "</p>";
//             echo "<p><strong>File:</strong> " . $exception->getFile() . "</p>";
//             echo "<p><strong>Line:</strong> " . $exception->getLine() . "</p>";
//             echo "<pre>" . $exception->getTraceAsString() . "</pre>";
//         } else {
//             echo "<h1>500 - Server Error</h1>";
//             echo "<p>Something went wrong. Our team has been notified.</p>";
//         }
//     }
// });

// // Error handler for PHP errors (warnings, notices, etc.)
// set_error_handler(function ($errno, $errstr, $errfile, $errline) {
//     // Convert PHP errors to ErrorException
//     if (!(error_reporting() & $errno)) {
//         return false;
//     }

//     throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
// });


// // Fatal error handler
// // register_shutdown_function(function() {
// //     $error = error_get_last();
// //     if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
// //         // Create an Error object from the fatal error
// //         $exception = new \Error(
// //             $error['message'],
// //             $error['type'],
// //             0,
// //             $error['file'],
// //             $error['line']
// //         );

// //         $app = \App\Core\Application::getInstance();
// //         if ($app) {
// //             $app->handleException($exception);
// //         } else {
// //             http_response_code(500);
// //             echo "<h1>500 - Fatal Error</h1>";
// //             echo "<p><strong>Message:</strong> " . $error['message'] . "</p>";
// //             echo "<p><strong>File:</strong> " . $error['file'] . "</p>";
// //             echo "<p><strong>Line:</strong> " . $error['line'] . "</p>";
// //         }
// //     }
// // });

// // Include common functions
// require_once __DIR__ . '/../Http/Utilities/Helpers.php';






// Start output buffering
ob_start();

// Define base path
define('BASE_PATH', realpath(__DIR__ . '/../') . '/');

// Try to load environment
if (file_exists(__DIR__ . '/environment.php')) {
    require_once __DIR__ . '/environment.php';
} else {
    // Default environment settings
    define('ENVIRONMENT', 'development');
    define('DEBUG', true);
    define('ROOT', 'http://localhost/Style_Haus/public/');
    define('ASSETS_PATH', ROOT . 'assets/');
    define('IMAGES_PATH', ASSETS_PATH . 'images/');
}

// Define storage path
// define('STORAGE_PATH', BASE_PATH . 'storage/');

// Create storage directories if they don't exist
if (!is_dir(STORAGE_PATH . 'logs')) {
    mkdir(STORAGE_PATH . 'logs', 0755, true);
}

// Error reporting
if (DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set error log
ini_set('log_errors', 1);
ini_set('error_log', STORAGE_PATH . 'logs/php_errors.log');

// Simple autoloader
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = BASE_PATH . 'app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    } else {
        error_log("Class file not found: {$file} for class: {$class}");
    }
});

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}