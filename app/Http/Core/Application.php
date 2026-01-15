<?php

namespace App\Core;

require_once __DIR__ . '/Router.php';
require_once __DIR__ . '/Request.php';
require_once __DIR__ . '/Response.php';

use Exception;

class Application
{
    private $controller = 'Home';
    private $method = 'index';
    private $params = [];
    private $routeCache = [];
    private $routeMiddleware = [];
    private $globalMiddleware = [];
    private static $routes = [];
    private static $instance = null;
    private $request;
    private $response;

    public function __construct()
    {
        self::$instance = $this;
        $this->request = new Request();
        $this->response = new Response();
        $this->init();
    }

    public static function getInstance()
    {
        return self::$instance;
    }

    public function getRequest()
    {
        return $this->request;
    }

    public function getResponse()
    {
        return $this->response;
    }

    private function init()
    {
        // Load route configurations FIRST
        $this->loadRouteConfigurations();

        // Get routes and middleware from Router
        $this->globalMiddleware = Router::getGlobalMiddleware();
        $this->routeMiddleware = Router::getRouteMiddleware();
        self::$routes = Router::getRoutes();

        error_log("Application initialized with " . count(self::$routes) . " routes");
    }

    private function loadRouteConfigurations()
    {
        // Try multiple possible locations for routes
        $possiblePaths = [
            __DIR__ . '/../../../routes/web.php',           // routes/web.php
            __DIR__ . '/../../../config/routes/web.php',    // config/routes/web.php
            __DIR__ . '/../../config/routes/web.php',       // app/config/routes/web.php
        ];

        foreach ($possiblePaths as $file) {
            if (file_exists($file)) {
                error_log("Loading routes from: " . $file);
                require $file;
                break;
            }
        }
    }

    public function addGlobalMiddleware($middleware)
    {
        $this->globalMiddleware[] = $middleware;
    }

    public function addRouteMiddleware($route, $middleware)
    {
        $this->routeMiddleware[$route] = $middleware;
    }

    private function splitURL()
    {
        // Use the cleaned route
        $URL = $this->getCurrentRoute();

        if ($URL === 'home') {
            $URL = [];
        } else {
            $URL = explode('/', $URL);
        }

        error_log("Split URL: " . ($URL === [] ? 'home' : implode('/', $URL)));
        return $URL;
    }


    private function applyMiddleware($middlewareStack)
    {
        foreach ($middlewareStack as $middleware) {
            $currentRoute = $this->getCurrentRoute();

            // Skip AuthMiddleware for public routes
            if ($middleware === 'AuthMiddleware' && $this->isPublicRoute($currentRoute)) {
                continue;
            }

            if (is_callable($middleware)) {
                $middleware($this->request, $this->response);
            } elseif (class_exists($middleware)) {
                $middlewareInstance = new $middleware();
                if (method_exists($middlewareInstance, 'handle')) {
                    $middlewareInstance->handle($this->request, $this->response);
                }
            } elseif (strpos($middleware, '::') !== false) {
                list($class, $method) = explode('::', $middleware);
                if (class_exists($class) && method_exists($class, $method)) {
                    call_user_func([$class, $method], $this->request, $this->response);
                }
            }
        }
    }

    // Add this method to Application.php
    private function normalizeUri(string $uri): string
    {
        // Remove leading/trailing slashes
        $uri = trim($uri, '/');

        // Fix common duplication issues
        $patterns = [
            '/^auth\/auth\//' => 'auth/',
            '/^api\/api\//' => 'api/',
            '/^admin\/admin\//' => 'admin/',
        ];

        foreach ($patterns as $pattern => $replacement) {
            if (preg_match($pattern, $uri)) {
                $uri = preg_replace($pattern, $replacement, $uri, 1);
            }
        }

        // Remove duplicate segments (e.g., auth/auth/something)
        $segments = explode('/', $uri);
        $normalized = [];
        $previous = '';

        foreach ($segments as $segment) {
            if ($segment !== $previous) {
                $normalized[] = $segment;
                $previous = $segment;
            }
        }

        return implode('/', $normalized);
    }

    // private function getCurrentRoute(): string
    // {
    //     // Check for URL parameter first (set by .htaccess)
    //     $urlParam = $_GET['url'] ?? '';

    //     // Get actual request URI
    //     $requestUri = $_SERVER['REQUEST_URI'] ?? '/';

    //     // Remove query string
    //     $requestUri = strtok($requestUri, '?');

    //     // Remove base path from request URI
    //     $basePath = dirname($_SERVER['SCRIPT_NAME'] ?? '');

    //     // Normalize base path
    //     if ($basePath !== '/' && $basePath !== '\\' && strpos($requestUri, $basePath) === 0) {
    //         $requestUri = substr($requestUri, strlen($basePath));
    //     }

    //     // Trim leading/trailing slashes
    //     $requestUri = trim($requestUri, '/');

    //     // Priority: Use URL parameter if available, otherwise use processed request URI
    //     if (!empty($urlParam) && $urlParam !== 'index.php') {
    //         return trim($urlParam, '/');
    //     }

    //     // Clean up any duplicate segments
    //     $requestUri = $this->normalizeRoutePath($requestUri);

    //     // Default to 'home' if empty
    //     if (empty($requestUri)) {
    //         return 'home';
    //     }

    //     error_log("Final route: {$requestUri}");
    //     return $requestUri;
    // }

    public function getCurrentRoute(): string
    {
        // Primary: URL parameter from .htaccess
        $urlParam = trim($_GET['url'] ?? '', '/');

        // Secondary: Request URI fallback
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $requestUri = parse_url($requestUri, PHP_URL_PATH) ?? '';
        $requestUri = trim($requestUri, '/');

        // Remove base path
        $basePath = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        if ($basePath !== '/' && strpos($requestUri, $basePath) === 0) {
            $requestUri = substr($requestUri, strlen($basePath));
            $requestUri = trim($requestUri, '/');
        }

        // Use URL param if available, otherwise processed URI
        $route = !empty($urlParam) ? $urlParam : $requestUri;

        // Normalize
        $route = $this->normalizeRoutePath($route);

        // Default route
        if (empty($route) || $route === 'index.php') {
            return 'home';
        }

        return $route;
    }

    private function normalizeRoutePath(string $path): string
    {
        // Handle common issues
        $path = trim($path, '/');

        // Fix double segments (auth/auth/...)
        $segments = explode('/', $path);
        $normalized = [];

        foreach ($segments as $segment) {
            if (!empty($segment) && $segment !== 'index.php') {
                // Avoid consecutive duplicates
                if (empty($normalized) || $segment !== end($normalized)) {
                    $normalized[] = $segment;
                }
            }
        }

        return implode('/', $normalized);
    }

    private function ensureJsonResponseForAjax()
    {
        // If it's an AJAX request or expects JSON, force JSON response
        if ($this->request->isAjax() || $this->request->expectsJson()) {
            $this->response->header('Content-Type', 'application/json');

            // Also set a flag to prevent HTML output
            if (!defined('IS_AJAX_REQUEST')) {
                define('IS_AJAX_REQUEST', true);
            }
        }
    }

    private function isPublicRoute(string $route): bool
    {
        $publicRoutes = [
            '', 'home', 'index', 'categories', 'shop', 'blog', 'about', 'contact',
            'auth/login', 'auth/signup', 'auth/register', 'auth/forgot-password',
            'products', 'products/view', 'no-access', 'error', '404', '500', 'maintenance'
        ];

        return in_array($route, $publicRoutes);
    }

    public function handleException($exception)
    {
        http_response_code(500);

        // Log with more context
        $context = [
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? ''
        ];

        error_log(json_encode($context, JSON_PRETTY_PRINT));

        // Different handling based on request type
        if ($this->request->expectsJson() || $this->request->isAjax()) {
            $this->response->json([
                'error' => 'Internal Server Error',
                'message' => defined('DEBUG') && DEBUG ? $exception->getMessage() : 'Something went wrong'
            ], 500)->send();
            return;
        }

        // Render error page
        if (file_exists(__DIR__ . '/../Controllers/_500.php')) {
            require __DIR__ . '/../Controllers/_500.php';
            $controller = new \App\Http\Controllers\_500();
            $controller->index($exception, $this->request, $this->response);
        } else {
            // Production-safe error display
            if (defined('DEBUG') && DEBUG) {
                echo "<h1>500 - Server Error</h1>";
                echo "<p><strong>Error:</strong> " . htmlspecialchars($exception->getMessage()) . "</p>";
                echo "<p><strong>File:</strong> " . htmlspecialchars($exception->getFile()) . "</p>";
                echo "<p><strong>Line:</strong> " . $exception->getLine() . "</p>";
            } else {
                echo "<h1>500 - Server Error</h1>";
                echo "<p>Something went wrong. Our team has been notified.</p>";
            }
        }
        exit;
    }

    private function isApiRequest(): bool
    {
        return strpos($this->request->path(), 'api/') === 0;
    }

    public function run()
    {
        try {
            error_log("Application running...");
            $this->loadController();
        } catch (Exception $e) {
            error_log("Run method exception: " . $e->getMessage());
            $this->handleException($e);
        }
    }

    // public function loadController()
    // {
    //     // Add this line:
    //     $this->debugRoutes();
    //     $this->debugUrlFlow();
    //     $requestMethod = $this->request->method();
    //     $requestUri = $this->getCurrentRoute();
    //     $this->debugRouteMatching($requestMethod, $requestUri);

    //     $URL = $this->splitURL();

    //     // Check if it's an asset request (css, js, images)
    //     $requestUri = $this->getCurrentRoute();
    //     if ($this->isAssetRequest($requestUri)) {
    //         $this->serveAsset($requestUri);
    //         return;
    //     }

    //     // Apply global middleware
    //     $this->applyMiddleware($this->globalMiddleware);

    //     // Check if we have a matching route first
    //     $requestMethod = $this->request->method();
    //     $requestUri = trim($_GET['url'] ?? '', '/');

    //     error_log("Looking for route: $requestMethod $requestUri");
    //     error_log("Total routes available: " . count(self::$routes));

    //     foreach (self::$routes as $index => $route) {
    //         if (
    //             $route['method'] === $requestMethod &&
    //             $this->matchRoutePattern($route['pattern'], $requestUri, $matches)
    //         ) {

    //             error_log("Route matched [$index]: " . $route['pattern'] . " -> " .
    //                 (is_string($route['handler']) ? $route['handler'] : 'closure'));

    //             // Apply route-specific middleware
    //             if (!empty($route['middleware'])) {
    //                 $this->applyMiddleware($route['middleware']);
    //             }

    //             $this->executeHandler($route['handler'], $matches);
    //             return;
    //         }
    //     }

    //     error_log("No route matched, falling back to traditional controller");
    //     $this->loadTraditionalController($URL);
    // }



    // public function loadController()
    // {
    //     // Get current request method and URI
    //     $requestMethod = $this->request->method();
    //     $requestUri = $this->getCurrentRoute();

    //     error_log("=== LOAD CONTROLLER DEBUG ===");
    //     error_log("Request Method: " . $requestMethod);
    //     error_log("Request URI: " . $requestUri);
    //     error_log("Total routes: " . count(self::$routes));

    //     // Check if it's an asset request first
    //     if ($this->isAssetRequest($requestUri)) {
    //         $this->serveAsset($requestUri);
    //         return;
    //     }

    //     // Apply global middleware
    //     $this->applyMiddleware($this->globalMiddleware);

    //     // Try to find matching route
    //     $matchedRoute = $this->findRoute($requestMethod, $requestUri);

    //     if ($matchedRoute) {
    //         error_log("Route matched: " . $matchedRoute['pattern']);

    //         // Apply route-specific middleware
    //         if (!empty($matchedRoute['middleware'])) {
    //             $this->applyMiddleware($matchedRoute['middleware']);
    //         }

    //         // Execute the handler
    //         $this->executeHandler($matchedRoute['handler'], $matchedRoute['params']);
    //         return;
    //     }

    //     error_log("No route matched for: " . $requestMethod . " " . $requestUri);

    //     // Fallback to traditional controller
    //     $URL = $this->splitURL();
    //     $this->loadTraditionalController($URL);
    // }

    public function loadController()
    {
        // Ensure JSON response for AJAX requests
        $this->ensureJsonResponseForAjax();
        
        // Get current request info
        $requestMethod = $this->request->method();
        $requestUri = $this->getCurrentRoute();

        error_log("=== LOAD CONTROLLER DEBUG ===");
        error_log("Request Method: " . $requestMethod);
        error_log("Request URI: " . $requestUri);

        // Check if it's an asset request
        if ($this->isAssetRequest($requestUri)) {
            $this->serveAsset($requestUri);
            return;
        }

        // Apply global middleware
        $this->applyMiddleware($this->globalMiddleware);

        // Try to match a route FIRST
        $matchedRoute = null;
        $matchedParams = [];

        error_log("Checking " . count(self::$routes) . " routes");

        foreach (self::$routes as $route) {
            $pattern = $route['pattern'];
            $method = $route['method'];

            if ($method === $requestMethod) {
                $params = [];
                if ($this->matchRoutePattern($pattern, $requestUri, $params)) {
                    $matchedRoute = $route;
                    $matchedParams = $params;
                    error_log("ROUTE MATCHED: " . $method . " /" . $pattern);
                    break;
                }
            }
        }

        if ($matchedRoute) {
            // Apply route-specific middleware
            if (!empty($matchedRoute['middleware'])) {
                $this->applyMiddleware($matchedRoute['middleware']);
            }

            // Execute the handler
            $this->executeHandler($matchedRoute['handler'], $matchedParams);
            return;
        }

        error_log("NO ROUTE MATCHED - Falling back to traditional controller");

        // Fallback to traditional controller
        $URL = $this->splitURL();
        $this->loadTraditionalController($URL);
    }

    // Add this helper method to Application.php
    private function findRoute($method, $uri)
    {
        foreach (self::$routes as $route) {
            if ($route['method'] === $method) {
                $matches = [];
                if ($this->matchRoutePattern($route['pattern'], $uri, $matches)) {
                    return [
                        'pattern' => $route['pattern'],
                        'handler' => $route['handler'],
                        'middleware' => $route['middleware'] ?? [],
                        'params' => $matches
                    ];
                }
            }
        }
        return null;
    }

    // private function isAssetRequest($uri)
    // {
    //     $assetExtensions = ['.css', '.js', '.jpg', '.jpeg', '.png', '.gif', '.svg', '.ico', '.woff', '.woff2', '.ttf', '.eot'];
    //     foreach ($assetExtensions as $ext) {
    //         if (strpos($uri, $ext) !== false) {
    //             return true;
    //         }
    //     }
    //     return false;
    // }

    private function isAssetRequest($uri): bool
    {
        $extension = pathinfo($uri, PATHINFO_EXTENSION);
        $assetExtensions = ['css', 'js', 'jpg', 'jpeg', 'png', 'gif', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'eot'];

        return in_array(strtolower($extension), $assetExtensions);
    }

    private function serveAsset($uri)
    {
        $publicPath = realpath(__DIR__ . '/../../../public') . '/';
        $assetPath = $publicPath . $uri;

        if (file_exists($assetPath)) {
            $mimeTypes = [
                'css' => 'text/css',
                'js' => 'application/javascript',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'svg' => 'image/svg+xml',
                'ico' => 'image/x-icon',
                'woff' => 'font/woff',
                'woff2' => 'font/woff2',
                'ttf' => 'font/ttf',
                'eot' => 'application/vnd.ms-fontobject'
            ];

            $extension = pathinfo($assetPath, PATHINFO_EXTENSION);
            $contentType = $mimeTypes[$extension] ?? 'application/octet-stream';

            header('Content-Type: ' . $contentType);
            readfile($assetPath);
            exit;
        } else {
            error_log("Asset not found: $assetPath");
            http_response_code(404);
            exit;
        }
    }

    private function loadTraditionalController($URL)
    {
        $controllerName = ucfirst($URL[0] ?? 'home');

        // Skip asset controllers
        if (in_array(strtolower($controllerName), ['assets', 'css', 'js', 'images', 'fonts'])) {
            $this->handleNotFound();
            return;
        }

        $controllerFile = __DIR__ . "/../Controllers/{$controllerName}.php";

        error_log("Looking for controller: $controllerFile");

        if (file_exists($controllerFile)) {
            require $controllerFile;
            $controllerClass = "\\App\\Http\\Controllers\\{$controllerName}";

            if (class_exists($controllerClass)) {
                $controllerInstance = new $controllerClass();

                // Method resolution
                $method = $URL[1] ?? 'index';
                if (isset($URL[1]) && method_exists($controllerInstance, $method)) {
                    $this->method = $method;
                    unset($URL[1]);
                }

                // Parameters
                $this->params = $URL ? array_values($URL) : [];

                error_log("Calling controller: $controllerClass@$this->method");

                // Check method signature
                try {
                    $reflectionMethod = new \ReflectionMethod($controllerClass, $this->method);
                    $parameters = $reflectionMethod->getParameters();

                    $callParams = [];
                    $paramIndex = 0;

                    foreach ($parameters as $param) {
                        $paramType = $param->getType();
                        if ($paramType && $paramType->getName() === 'App\\Core\\Request') {
                            $callParams[] = $this->request;
                        } elseif ($paramType && $paramType->getName() === 'App\\Core\\Response') {
                            $callParams[] = $this->response;
                        } elseif (isset($this->params[$paramIndex])) {
                            $callParams[] = $this->params[$paramIndex];
                            $paramIndex++;
                        } elseif ($param->isDefaultValueAvailable()) {
                            $callParams[] = $param->getDefaultValue();
                        } else {
                            $callParams[] = null;
                        }
                    }

                    call_user_func_array([$controllerInstance, $this->method], $callParams);
                } catch (\ReflectionException $e) {
                    // Fallback to simple call
                    call_user_func_array([$controllerInstance, $this->method], $this->params);
                }
            } else {
                error_log("Controller class not found: $controllerClass");
                $this->handleNotFound();
            }
        } else {
            error_log("Controller file not found: $controllerFile");
            $this->handleNotFound();
        }
    }
   
    
    private function handleNotFound()
    {
        error_log("404 Not Found: " . ($_GET['url'] ?? ''));

        $controllerFile = __DIR__ . '/../Controllers/_404.php';
        if (file_exists($controllerFile)) {
            require $controllerFile;
            $controller = new \App\Http\Controllers\_404();
            $controller->index($this->request, $this->response);
        } else {
            http_response_code(404);
            echo '<h1>404 - Page Not Found</h1>';
            echo '<p>The requested URL was not found on this server.</p>';
            echo '<p><a href="/">Go to Homepage</a></p>';
        }
        exit;
    }

    // private function matchRoutePattern($pattern, $requestUri, &$matches)
    // {
    //     // Clean both inputs
    //     $pattern = trim($pattern, '/');
    //     $requestUri = trim($requestUri, '/');

    //     // Debug
    //     error_log("Matching pattern: '{$pattern}' with URI: '{$requestUri}'");

    //     // Handle empty patterns (root)
    //     if ($pattern === '' && ($requestUri === '' || $requestUri === 'home')) {
    //         $matches = [];
    //         return true;
    //     }

    //     // Exact match (most common case)
    //     if ($pattern === $requestUri) {
    //         $matches = [$requestUri];
    //         return true;
    //     }

    //     // Convert pattern to regex
    //     $regex = $this->convertPatternToRegex($pattern);

    //     if (preg_match($regex, $requestUri, $matches)) {
    //         // Filter numeric keys
    //         $matches = array_filter($matches, function ($key) {
    //             return !is_numeric($key);
    //         }, ARRAY_FILTER_USE_KEY);

    //         error_log("Pattern matched with params: " . json_encode($matches));
    //         return true;
    //     }

    //     return false;
    // }

    private function matchRoutePattern($pattern, $requestUri, &$matches)
    {
        // Exact match (fast path)
        if ($pattern === $requestUri) {
            $matches = [];
            return true;
        }

        // Parameterized route match
        if (strpos($pattern, '{') !== false) {
            $regex = $this->convertPatternToRegex($pattern);
            if (preg_match($regex, $requestUri, $matches)) {
                $matches = array_filter($matches, 'is_string',
                    ARRAY_FILTER_USE_KEY
                );
                return true;
            }
        }

        return false;
    }

    private function convertPatternToRegex($pattern)
    {
        // Escape forward slashes
        $pattern = preg_quote($pattern, '@');

        // Replace {param} with named capture groups
        $pattern = preg_replace('/\\\{([^}]+)\\\}/', '(?<$1>[^\/]+)', $pattern);

        // Ensure it matches the whole string
        return '@^' . $pattern . '$@';
    }

    // private function executeHandler($handler, $params = [])
    // {
    //     if (is_callable($handler)) {
    //         call_user_func_array($handler, array_merge([$this->request, $this->response], $params));
    //     } elseif (is_string($handler) && strpos($handler, '@') !== false) {
    //         list($controllerName, $method) = explode('@', $handler);

    //         $controllerClass = "App\\Http\\Controllers\\{$controllerName}";
    //         $controllerFile = __DIR__ . "/../Controllers/{$controllerName}.php";

    //         if (file_exists($controllerFile)) {
    //             require $controllerFile;

    //             if (class_exists($controllerClass)) {
    //                 $controllerInstance = new $controllerClass();

    //                 // Check method signature
    //                 $reflectionMethod = new \ReflectionMethod($controllerClass, $method);
    //                 $methodParams = $reflectionMethod->getParameters();

    //                 $callParams = [];
    //                 $paramIndex = 0;

    //                 foreach ($methodParams as $param) {
    //                     $paramType = $param->getType();
    //                     if ($paramType && $paramType->getName() === 'App\\Core\\Request') {
    //                         $callParams[] = $this->request;
    //                     } elseif ($paramType && $paramType->getName() === 'App\\Core\\Response') {
    //                         $callParams[] = $this->response;
    //                     } elseif (isset($params[$paramIndex])) {
    //                         $callParams[] = $params[$paramIndex];
    //                         $paramIndex++;
    //                     } elseif ($param->isDefaultValueAvailable()) {
    //                         $callParams[] = $param->getDefaultValue();
    //                     } else {
    //                         $callParams[] = null;
    //                     }
    //                 }

    //                 call_user_func_array([$controllerInstance, $method], $callParams);
    //             } else {
    //                 throw new Exception("Controller class not found: {$controllerClass}");
    //             }
    //         } else {
    //             throw new Exception("Controller file not found: {$controllerFile}");
    //         }
    //     } else {
    //         throw new Exception('Invalid route handler');
    //     }
    // }

    private function executeHandler($handler, $params = [])
    {
        try {
            if (is_callable($handler)) {
                $result = call_user_func_array($handler, array_merge([$this->request, $this->response], $params));

                // If handler returns a Response object that hasn't been sent, send it
                if ($result instanceof Response && !headers_sent()) {
                    $result->send();
                }
            } elseif (is_string($handler) && strpos($handler, '@') !== false) {
                list($controllerName, $method
                ) = explode('@', $handler);

                $controllerClass = "App\\Http\\Controllers\\{$controllerName}";
                $controllerFile = __DIR__ . "/../Controllers/{$controllerName}.php";

                if (file_exists($controllerFile)) {
                    require $controllerFile;

                    if (class_exists($controllerClass)) {
                        $controllerInstance = new $controllerClass();

                        // Check method signature
                        $reflectionMethod = new \ReflectionMethod($controllerClass, $method);
                        $methodParams = $reflectionMethod->getParameters();

                        $callParams = [];
                        $paramIndex = 0;

                        foreach ($methodParams as $param) {
                            $paramType = $param->getType();
                            if ($paramType && $paramType->getName() === 'App\\Core\\Request') {
                                $callParams[] = $this->request;
                            } elseif ($paramType && $paramType->getName() === 'App\\Core\\Response') {
                                $callParams[] = $this->response;
                            } elseif (isset($params[$paramIndex])) {
                                $callParams[] = $params[$paramIndex];
                                $paramIndex++;
                            } elseif ($param->isDefaultValueAvailable()) {
                                $callParams[] = $param->getDefaultValue();
                            } else {
                                $callParams[] = null;
                            }
                        }

                        $result = call_user_func_array([$controllerInstance, $method], $callParams);

                        // If controller returns a Response object that hasn't been sent, send it
                        if ($result instanceof Response && !headers_sent()) {
                            $result->send();
                        }
                    } else {
                        throw new Exception("Controller class not found: {$controllerClass}");
                    }
                } else {
                    throw new Exception("Controller file not found: {$controllerFile}");
                }
            } else {
                throw new Exception('Invalid route handler');
            }
        } catch (Exception $e) {
            error_log("Execute handler error: " . $e->getMessage());
            throw $e;
        }
    }

    
    private function debugRoutes()
    {
        $requestMethod = $this->request->method();
        $requestUri = $this->getCurrentRoute();

        error_log("=== ROUTE DEBUG ===");
        error_log("Request: {$requestMethod} {$requestUri}");
        error_log("Total routes: " . count(self::$routes));

        foreach (self::$routes as $index => $route) {
            $matches = [];
            $matchesRoute = $this->matchRoutePattern($route['pattern'], $requestUri, $matches);
            error_log("Route {$index}: {$route['method']} /{$route['pattern']} -> " .
                (is_string($route['handler']) ? $route['handler'] : 'closure') .
                " | Matches: " . ($matchesRoute ? 'YES' : 'NO'));
        }
        error_log("=== END ROUTE DEBUG ===");
    }

    // Add this method to Application.php
    private function debugRouteMatching(string $requestMethod, string $requestUri)
    {
        error_log("=== ROUTE MATCHING DEBUG ===");
        error_log("Request: {$requestMethod} {$requestUri}");
        error_log("Total routes: " . count(self::$routes));

        foreach (self::$routes as $index => $route) {
            $matches = [];
            $pattern = $route['pattern'];
            $method = $route['method'];
            $matchesRoute = false;

            // Check method first
            if ($method === $requestMethod) {
                // Exact match
                if ($pattern === $requestUri) {
                    $matchesRoute = true;
                }
                // Pattern match
                else {
                    $regexPattern = preg_quote($pattern, '@');
                    $regexPattern = str_replace('\\{([^}]+)\\}', '([^\/]+)', $regexPattern);
                    $regexPattern = '@^' . $regexPattern . '$@';

                    $matchesRoute = preg_match($regexPattern, $requestUri, $matches) === 1;
                }
            }

            error_log("Route {$index}: {$method} /{$pattern} -> " .
                (is_string($route['handler']) ? $route['handler'] : 'closure') .
                " | Matches: " . ($matchesRoute ? 'YES' : 'NO'));
        }
        error_log("=== END ROUTE MATCHING DEBUG ===");
    }

    // Add to Application.php
    private function debugUrlFlow()
    {
        error_log("=== URL DEBUG ===");
        error_log("REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'N/A'));
        error_log("SCRIPT_NAME: " . ($_SERVER['SCRIPT_NAME'] ?? 'N/A'));
        error_log("QUERY_STRING: " . ($_SERVER['QUERY_STRING'] ?? 'N/A'));
        error_log("GET['url']: " . ($_GET['url'] ?? 'N/A'));
        error_log("Request->uri(): " . $this->request->uri());
        error_log("Request->path(): " . $this->request->path());
        error_log("Current Route: " . $this->getCurrentRoute());
        error_log("=== END URL DEBUG ===");
    }
}