<?php

namespace App\Core;

// class Router
// {
//     private static $routes = [];
//     private static $globalMiddleware = [];
//     private static $routeMiddleware = [];
//     private static $currentGroup = [];

//     public static function get($pattern, $handler)
//     {
//         self::addRoute('GET', $pattern, $handler);
//     }

//     public static function post($pattern, $handler)
//     {
//         self::addRoute('POST', $pattern, $handler);
//     }

//     public static function put($pattern, $handler)
//     {
//         self::addRoute('PUT', $pattern, $handler);
//     }

//     public static function delete($pattern, $handler)
//     {
//         self::addRoute('DELETE', $pattern, $handler);
//     }

//     public static function patch($pattern, $handler)
//     {
//         self::addRoute('PATCH', $pattern, $handler);
//     }

//     public static function any($pattern, $handler)
//     {
//         self::addRoute(['GET', 'POST', 'PUT', 'DELETE', 'PATCH'], $pattern, $handler);
//     }

//     public static function match($methods, $pattern, $handler)
//     {
//         self::addRoute($methods, $pattern, $handler);
//     }

//     public static function group($attributes, $callback)
//     {
//         $previousGroup = self::$currentGroup;
//         self::$currentGroup = $attributes;

//         call_user_func($callback);

//         self::$currentGroup = $previousGroup;
//     }

//     public static function addGlobalMiddleware($middleware)
//     {
//         self::$globalMiddleware[] = $middleware;
//     }

//     public static function addRouteMiddleware($route, $middleware)
//     {
//         self::$routeMiddleware[$route] = $middleware;
//     }

//     // public static function getRoutes()
//     // {
//     //     return self::$routes;
//     // }

//     public static function getRoutes(): array
//     {
//         error_log("Router::getRoutes() returning " . count(self::$routes) . " routes");
//         return self::$routes;
//     }

//     public static function getGlobalMiddleware()
//     {
//         return self::$globalMiddleware;
//     }

//     public static function getRouteMiddleware()
//     {
//         return self::$routeMiddleware;
//     }

//     // private static function addRoute($method, $pattern, $handler)
//     // {
//     //     if (!is_array($method)) {
//     //         $method = [$method];
//     //     }

//     //     // Apply group prefix
//     //     $prefix = self::$currentGroup['prefix'] ?? '';
//     //     if ($prefix) {
//     //         $pattern = trim($prefix, '/') . '/' . trim($pattern, '/');
//     //     }

//     //     // Apply group middleware
//     //     $groupMiddleware = self::$currentGroup['middleware'] ?? [];

//     //     foreach ($method as $m) {
//     //         $route = [
//     //             'method' => $m,
//     //             'pattern' => trim($pattern, '/'),
//     //             'handler' => $handler,
//     //             'middleware' => $groupMiddleware
//     //         ];

//     //         self::$routes[] = $route;
//     //         error_log("Added route: {$m} /{$pattern}");
//     //     }
//     // }

//     public static function addRoute($method, $pattern, $handler, $middleware = [])
//     {
//         $route = [
//             'method' => strtoupper($method),
//             'pattern' => trim($pattern, '/'),
//             'handler' => $handler,
//             'middleware' => $middleware
//         ];

//         self::$routes[] = $route;

//         error_log("Route added: " . $route['method'] . " /" . $route['pattern'] . " -> " .
//         (is_string($handler) ? $handler : 'closure'));
//     }

// }


class Router
{
    private static $routes = [];
    private static $globalMiddleware = [];
    private static $routeMiddleware = [];
    private static $groupStack = [];

    public static function get($pattern, $handler)
    {
        self::addRoute('GET',
            $pattern,
            $handler
        );
    }

    public static function post($pattern, $handler)
    {
        self::addRoute('POST',
            $pattern,
            $handler
        );
    }

    public static function put($pattern, $handler)
    {
        self::addRoute('PUT', $pattern, $handler);
    }

    public static function delete($pattern, $handler)
    {
        self::addRoute('DELETE', $pattern, $handler);
    }

    public static function patch($pattern, $handler)
    {
        self::addRoute('PATCH', $pattern, $handler);
    }

    public static function any($pattern, $handler)
    {
        $methods = ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS', 'HEAD'];
        foreach ($methods as $method) {
            self::addRoute($method, $pattern, $handler);
        }
    }

    public static function match($methods, $pattern, $handler)
    {
        if (!is_array($methods)) {
            $methods = [$methods];
        }

        foreach ($methods as $method) {
            self::addRoute($method, $pattern, $handler);
        }
    }

    public static function group($attributes, $callback)
    {
        // Push current group onto stack
        self::$groupStack[] = $attributes;

        // Execute the callback
        call_user_func($callback);

        // Pop the group from stack
        array_pop(self::$groupStack);
    }

    public static function addGlobalMiddleware($middleware)
    {
        if (!in_array($middleware, self::$globalMiddleware)) {
            self::$globalMiddleware[] = $middleware;
            error_log("Global middleware added: " . (is_string($middleware) ? $middleware : get_class($middleware)));
        }
    }

    public static function addRouteMiddleware($route, $middleware)
    {
        self::$routeMiddleware[$route] = $middleware;
    }

    public static function getRoutes(): array
    {
        error_log("Router::getRoutes() returning " . count(self::$routes) . " routes");

        // Debug output of all routes
        foreach (self::$routes as $index => $route) {
            error_log("Route {$index}: {$route['method']} /{$route['pattern']} -> " .
            (is_string($route['handler']) ? $route['handler'] : 'closure'));
        }

        return self::$routes;
    }

    public static function getGlobalMiddleware(): array
    {
        return self::$globalMiddleware;
    }

    public static function getRouteMiddleware(): array
    {
        return self::$routeMiddleware;
    }

    private static function addRoute($method, $pattern, $handler)
    {
        $method = strtoupper($method);

        // Apply group attributes (prefix, middleware)
        $pattern = self::applyGroupPrefix($pattern);
        $middleware = self::applyGroupMiddleware();

        $route = [
            'method' => $method,
            'pattern' => trim($pattern, '/'),
            'handler' => $handler,
            'middleware' => $middleware
        ];

        self::$routes[] = $route;

        error_log("✓ Route added: {$method} /{$pattern} -> " .
        (is_string($handler) ? $handler : 'closure') .
            " (Middleware: " . count($middleware) . ")");
    }

    private static function applyGroupPrefix($pattern)
    {
        $prefix = '';

        foreach (self::$groupStack as $group) {
            if (isset($group['prefix'])) {
                $prefix .= trim($group['prefix'], '/') . '/';
            }
        }

        if ($prefix) {
            $pattern = rtrim($prefix, '/') . '/' . ltrim($pattern, '/');
        }

        return $pattern;
    }

    private static function applyGroupMiddleware()
    {
        $middleware = [];

        foreach (self::$groupStack as $group) {
            if (isset($group['middleware'])) {
                if (is_array($group['middleware'])) {
                    $middleware = array_merge($middleware, $group['middleware']);
                } else {
                    $middleware[] = $group['middleware'];
                }
            }
        }

        return $middleware;
    }

    // Helper method for debugging
    public static function dumpRoutes()
    {
        echo "<h2>Registered Routes</h2>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>#</th><th>Method</th><th>Pattern</th><th>Handler</th><th>Middleware</th></tr>";

        foreach (self::$routes as $index => $route) {
            echo "<tr>";
            echo "<td>" . ($index + 1) . "</td>";
            echo "<td>{$route['method']}</td>";
            echo "<td>/{$route['pattern']}</td>";
            echo "<td>" . (is_string($route['handler']) ? $route['handler'] : 'closure') . "</td>";
            echo "<td>" . implode(', ', $route['middleware']) . "</td>";
            echo "</tr>";
        }

        echo "</table>";

        echo "<h2>Global Middleware</h2>";
        echo "<pre>" . print_r(self::$globalMiddleware, true) . "</pre>";

        echo "<h2>Route Middleware</h2>";
        echo "<pre>" . print_r(self::$routeMiddleware, true) . "</pre>";
    }
}