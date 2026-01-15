<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../app/Http/Core/Application.php';
require_once __DIR__ . '/../app/Http/Core/Router.php';

use App\Core\Router;
use App\Core\Application;

// Create application instance to load routes
$app = new Application();

// Manually test route matching
echo "<h1>Route Debug Test</h1>";

// Test specific routes
$testRoutes = [
    'GET' => [
        '/auth/check-email',
        '/auth/check-username',
        '/auth/validate-password',
        '/test-route',
        '/api/test'
    ],
    'POST' => [
        '/auth/register',
        '/auth/check-email',
        '/auth/check-username'
    ]
];

foreach ($testRoutes as $method => $routes) {
    echo "<h2>Testing $method requests</h2>";

    foreach ($routes as $route) {
        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['REQUEST_URI'] = $route;
        $_GET['url'] = ltrim($route, '/');

        $currentRoute = $app->getCurrentRoute();
        echo "<p><strong>Route:</strong> $route</p>";
        echo "<p><strong>Current Route:</strong> $currentRoute</p>";

        // Check if route exists
        $routes = Router::getRoutes();
        $found = false;

        foreach ($routes as $r) {
            if ($r['method'] === $method && $r['pattern'] === $currentRoute) {
                echo "<p style='color:green'>✓ Route found: {$r['handler']}</p>";
                $found = true;
                break;
            }
        }

        if (!$found) {
            echo "<p style='color:red'>✗ Route NOT found</p>";
        }

        echo "<hr>";
    }
}