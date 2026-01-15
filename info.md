//routes/

<?php

class App
{
    private $controller = 'Home';
    private $method = 'index';
    private $params = [];
    private $routeMiddleware = [];
    private $globalMiddleware = [];
    private static $routes = [];
    private static $instance = null;

    public function __construct()
    {
        self::$instance = $this;
        $this->init();
    }

    public static function getInstance()
    {
        return self::$instance;
    }

    private function init()
    {
        // Register default error handler
        set_exception_handler([$this, 'handleException']);

        // Load configuration if exists
        if (file_exists('../app/config/routes.php')) {
            require '../app/config/routes.php';
        }

        // Get routes and middleware from Router
        $this->globalMiddleware = Router::getGlobalMiddleware();
        $this->routeMiddleware = Router::getRouteMiddleware();
        self::$routes = Router::getRoutes();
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
        $URL = $_GET['url'] ?? 'home';
        $URL = filter_var($URL, FILTER_SANITIZE_URL);
        $URL = explode('/', trim($URL, '/'));

        return $URL;
    }

    // private function applyMiddleware($middlewareStack)
    // {
    //     foreach ($middlewareStack as $middleware) {
    //         if (is_callable($middleware)) {
    //             $middleware();
    //         } elseif (class_exists($middleware)) {
    //             $middlewareInstance = new $middleware();
    //             if (method_exists($middlewareInstance, 'handle')) {
    //                 $middlewareInstance->handle();
    //             }
    //         }
    //     }
    // }

    private function applyMiddleware($middlewareStack)
    {
        foreach ($middlewareStack as $middleware) {
            // Get current route to check if middleware should be skipped
            $currentRoute = $this->getCurrentRoute();

            // Skip AuthMiddleware for public routes
            if ($middleware === 'AuthMiddleware' && $this->isPublicRoute($currentRoute)) {
                continue;
            }

            if (is_callable($middleware)) {
                $middleware();
            } elseif (class_exists($middleware)) {
                $middlewareInstance = new $middleware();
                if (method_exists($middlewareInstance, 'handle')) {
                    $middlewareInstance->handle();
                }
            }
        }
    }

    private function getCurrentRoute(): string
    {
        $url = $_GET['url'] ?? '';
        $url = trim($url, '/');
        $routeParts = explode('/', $url);

        return $routeParts[0] ?? '';
    }

    private function isPublicRoute(string $route): bool
    {
        $publicRoutes = ['auth/login', 'auth/signup',  'logout', 'signup', 'auth/forgot_password', 'no-access', 'error', '404'];

        return in_array($route, $publicRoutes);
    }

    public function handleException($exception)
    {
        http_response_code(500);
        if (file_exists('../app/controllers/_500.php')) {
            require '../app/controllers/_500.php';
            $controller = new _500();
            $controller->index($exception);
        } else {
            die('Server Error: '.$exception->getMessage());
        }
    }

    public function loadController()
    {
        $URL = $this->splitURL();

        // Debug: Log the URL being processed
        error_log("Processing URL: " . implode('/', $URL));
        
        // Apply global middleware
        $this->applyMiddleware($this->globalMiddleware);
    
        // Check if we have a matching route first
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        $requestUri = trim($_GET['url'] ?? '', '/');
    
        error_log("Checking route: " . $requestUri . " with method: " . $requestMethod);
    
        foreach (self::$routes as $index => $route) {
            error_log("Route [$index]: " . $route['pattern'] . " (" . $route['method'] . ")");
            if ($route['method'] === $requestMethod && $this->matchRoutePattern($route['pattern'], $requestUri, $matches)) {
                error_log("MATCH FOUND: " . $route['pattern']);
                $this->executeHandler($route['handler'], $matches);
                return;
            }
        }
    
        error_log("No route matched, falling back to traditional controller loading");

        // Fall back to traditional controller loading if no route matched
        $controllerName = ucfirst($URL[0] ?? 'home');
        $controllerFile = "../app/controllers/{$controllerName}.php";

        if (file_exists($controllerFile)) {
            require $controllerFile;
            $this->controller = $controllerName;
            unset($URL[0]);
        } else {
            $controllerFile = '../app/controllers/_404.php';
            if (file_exists($controllerFile)) {
                require $controllerFile;
                $this->controller = '_404';
            } else {
                die('404 Controller not found');
            }
        }

        $controller = new $this->controller;

        // Method resolution
        $method = $URL[1] ?? 'index';
        if (isset($URL[1]) && method_exists($controller, $method)) {
            $this->method = $method;
            unset($URL[1]);
        }

        // Apply route-specific middleware if exists
        $routePath = strtolower($controllerName.'/'.$this->method);
        if (isset($this->routeMiddleware[$routePath])) {
            $this->applyMiddleware((array) $this->routeMiddleware[$routePath]);
        }

        // Parameters
        $this->params = $URL ? array_values($URL) : [];

        // Call the controller method
        call_user_func_array([$controller, $this->method], $this->params);
    }

    // RESTful routing methods
    public static function get($pattern, $handler)
    {
        self::addRoute('GET', $pattern, $handler);
    }

    public static function post($pattern, $handler)
    {
        self::addRoute('POST', $pattern, $handler);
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

    private static function addRoute($method, $pattern, $handler)
    {
        self::$routes[] = [
            'method' => $method,
            'pattern' => trim($pattern, '/'),
            'handler' => $handler
        ];
    }

    // private function matchRoutePattern($pattern, $requestUri, &$matches)
    // {
    //     // Convert route pattern to regex
    //     $regexPattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $pattern);
    //     $regexPattern = '@^'.$regexPattern.'$@D';

    //     return preg_match($regexPattern, $requestUri, $matches);
    // }

    // private function matchRoutePattern($pattern, $requestUri, &$matches)
    // {
    //     // Convert route pattern to regex - handle exact matches
    //     $regexPattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $pattern);
    //     $regexPattern = '@^'.$regexPattern.'$@D';

    //     return preg_match($regexPattern, $requestUri, $matches);
    // }


    private function matchRoutePattern($pattern, $requestUri, &$matches)
{
    // Handle exact matches first
    if ($pattern === $requestUri) {
        $matches = [$requestUri];
        return true;
    }
    
    // Convert route pattern to regex - handle parameterized routes
    $regexPattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $pattern);
    $regexPattern = '@^'.$regexPattern.'$@D';

    return preg_match($regexPattern, $requestUri, $matches);
}


    private function executeHandler($handler, $params = [])
    {
        if (is_callable($handler)) {
            call_user_func_array($handler, $params);
        } elseif (is_string($handler) && strpos($handler, '@') !== false) {
            list($controller, $method) = explode('@', $handler);
            $controllerFile = "../app/controllers/{$controller}.php";

            if (file_exists($controllerFile)) {
                require $controllerFile;
                $controllerInstance = new $controller();

                // Apply middleware if defined for this route
                $routePath = strtolower($controller.'/'.$method);
                if (isset($this->routeMiddleware[$routePath])) {
                    $this->applyMiddleware((array) $this->routeMiddleware[$routePath]);
                }

                call_user_func_array([$controllerInstance, $method], $params);
            } else {
                throw new Exception("Controller file not found: {$controllerFile}");
            }
        } else {
            throw new Exception('Invalid handler');
        }
    }
}


//routes/
<?php


trait Controller
{
    protected $viewPath = '../app/views/';
    protected $layout = 'layout.view.php';
    protected $middleware = [];
    
    protected function json($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function view($view, $data = [], $layout = null)
    {
        $viewFile = $this->viewPath . $view . '.view.php';
        $layoutFile = $layout ? $this->viewPath . $layout : $this->viewPath . $this->layout;

        if (!file_exists($viewFile)) {
            throw new Exception("View file not found: {$viewFile}");
        }

        extract($data);

        if ($layout && file_exists($layoutFile)) {
            ob_start();
            require $viewFile;
            $content = ob_get_clean();
            require $layoutFile;
        } else {
            require $viewFile;
        }
        exit;
    }

    protected function redirect($url, $statusCode = 302)
    {
        header("Location: {$url}", true, $statusCode);
        exit;
    }

    protected function withMiddleware($middleware)
    {
        $this->middleware[] = $middleware;
        return $this;
    }

    protected function getMiddleware()
    {
        return $this->middleware;
    }

    protected function input($key = null, $default = null)
    {
        $input = array_merge($_GET, $_POST);
        return $key ? ($input[$key] ?? $default) : $input;
    }

    protected function validate($rules)
    {
        $errors = [];
        foreach ($rules as $field => $rule) {
            $value = $this->input($field);
            if ($rule === 'required' && empty($value)) {
                $errors[$field] = "The {$field} field is required";
            }
        }

        if (!empty($errors)) {
            $this->json(['errors' => $errors], 422);
        }
    }
}

//routes/

<?php

/**
 * Environment Detection
 */
function detectEnvironment() {
    // Check for local development environments
    if (in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1']) || 
        strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || 
        strpos($_SERVER['HTTP_HOST'], '.local') !== false ||
        getenv('APP_ENV') === 'development') {
        return 'local';
    }
    
    // Check for staging environment
    if (getenv('APP_ENV') === 'staging' || strpos($_SERVER['HTTP_HOST'], 'stage.') !== false) {
        return 'staging';
    }
    
    // Default to production
    return 'production';
}

/**
 * Protocol Detection (HTTP/HTTPS)
 */
function detectProtocol() {
    if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')) {
        return 'https://';
    }
    
    // Check for load balancers or proxies
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        return 'https://';
    }
    
    return 'http://';
}

// Detect current environment
$environment = detectEnvironment();

// Define root URL based on environment
switch ($environment) {
    case 'local':
        $protocol = detectProtocol();
        $rootPath = $protocol . $_SERVER['HTTP_HOST'] . '/codewithAG/public/';
        define('ENVIRONMENT', 'development');
        define('DEBUG', true);
        break;
        
    case 'staging':
        $rootPath = 'https://stage.yoursite.com/public/';
        define('ENVIRONMENT', 'staging');
        define('DEBUG', true);
        break;
        
    case 'production':
        $rootPath = 'https://yoursite.com/public/';
        define('ENVIRONMENT', 'production');
        define('DEBUG', false);
        break;
}

// Define the root constant if not already defined (fallback)
if (!defined('ROOT')) {
    define('ROOT', $rootPath ?? 'http://localhost/codewithAG/public/');
}

// Define path constants
define('ASSETS_PATH', ROOT . 'assets/');
define('IMAGES_PATH', ASSETS_PATH . 'images/');

/**
 * Performance Optimization
 */
if (ENVIRONMENT === 'production') {
    // Enable opcache if available
    if (function_exists('opcache_invalidate') && !headers_sent()) {
        opcache_invalidate(__FILE__, true);
    }
    
    // Set appropriate headers for production
    header_remove('X-Powered-By');
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
}

/**
 * Security Headers
 */
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");

/**
 * Error Reporting Configuration
 */
error_reporting(DEBUG ? E_ALL : 0);
ini_set('display_errors', DEBUG ? 1 : 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

/**
 * Additional Performance Constants
 */
define('DS', DIRECTORY_SEPARATOR);
define('CACHE_TIME', DEBUG ? 0 : 86400); // 1 day cache for production
define('ASSET_VERSION', DEBUG ? time() : '1.0.0');


//core/

<?php

class Router
{
    private static $routes = [];
    private static $globalMiddleware = [];
    private static $routeMiddleware = [];
    
    public static function get($pattern, $handler)
    {
        self::addRoute('GET', $pattern, $handler);
    }
    
    public static function post($pattern, $handler)
    {
        self::addRoute('POST', $pattern, $handler);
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
    
    public static function addGlobalMiddleware($middleware)
    {
        self::$globalMiddleware[] = $middleware;
    }
    
    public static function addRouteMiddleware($route, $middleware)
    {
        self::$routeMiddleware[$route] = $middleware;
    }
    
    public static function getRoutes()
    {
        return self::$routes;
    }
    
    public static function getGlobalMiddleware()
    {
        return self::$globalMiddleware;
    }
    
    public static function getRouteMiddleware()
    {
        return self::$routeMiddleware;
    }
    
    private static function addRoute($method, $pattern, $handler)
    {
        self::$routes[] = [
            'method' => $method,
            'pattern' => trim($pattern, '/'),
            'handler' => $handler
        ];
    }
}



```
fashion-platform/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── ProductController.php
│   │   │   │   ├── CategoryController.php
│   │   │   │   ├── OrderController.php
│   │   │   │   └── DashboardController.php
│   │   │   ├── Api/
│   │   │   │   ├── v1/
│   │   │   │   │   ├── ProductApiController.php
│   │   │   │   │   ├── CartApiController.php
│   │   │   │   │   ├── OrderApiController.php
│   │   │   │   │   └── UserApiController.php
│   │   │   │   └── v2/
│   │   │   ├── AuthController.php
│   │   │   ├── ProductController.php
│   │   │   ├── CartController.php
│   │   │   ├── OrderController.php
│   │   │   └── UserController.php
│   │   ├── Middleware/
│   │   │   ├── AuthMiddleware.php
│   │   │   ├── AdminMiddleware.php
│   │   │   ├── CorsMiddleware.php
│   │   │   ├── CsrfMiddleware.php
│   │   │   └── RateLimitMiddleware.php
│   │   └── Requests/
│   │       ├── ProductRequest.php
│   │       ├── UserRequest.php
│   │       ├── OrderRequest.php
│   │       └── LoginRequest.php
│   ├── Models/
│   │   ├── Traits/
│   │   │   ├── Sluggable.php
│   │   │   ├── Searchable.php
│   │   │   └── Cacheable.php
│   │   ├── Entities/
│   │   │   ├── Product.php
│   │   │   ├── Variant.php
│   │   │   ├── Category.php
│   │   │   ├── User.php
│   │   │   ├── Order.php
│   │   │   ├── OrderItem.php
│   │   │   └── Review.php
│   │   ├── Repositories/
│   │   │   ├── Interfaces/
│   │   │   │   ├── ProductRepositoryInterface.php
│   │   │   │   ├── UserRepositoryInterface.php
│   │   │   │   └── OrderRepositoryInterface.php
│   │   │   ├── ProductRepository.php
│   │   │   ├── UserRepository.php
│   │   │   ├── OrderRepository.php
│   │   │   └── EloquentRepository.php
│   │   └── Services/
│   │       ├── Payment/
│   │       │   ├── PaymentGateway.php
│   │       │   ├── StripeGateway.php
│   │       │   └── PayPalGateway.php
│   │       ├── Shipping/
│   │       │   ├── ShippingCalculator.php
│   │       │   └── FedexService.php
│   │       ├── InventoryService.php
│   │       ├── CartService.php
│   │       ├── DiscountService.php
│   │       ├── ImageService.php
│   │       ├── SearchService.php
│   │       └── NotificationService.php
│   ├── Core/
│   │   ├── Application.php
│   │   ├── Router.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── Session.php
│   │   ├── Database/
│   │   │   ├── Connection.php
│   │   │   ├── QueryBuilder.php
│   │   │   └── Migration.php
│   │   ├── Auth/
│   │   │   ├── Auth.php
│   │   │   └── JWT.php
│   │   └── Cache/
│   │       ├── CacheInterface.php
│   │       ├── RedisCache.php
│   │       └── FileCache.php
│   ├── Exceptions/
│   │   ├── Handler.php
│   │   ├── ValidationException.php
│   │   ├── NotFoundException.php
│   │   └── PaymentException.php
│   └── Utilities/
│       ├── Helpers.php
│       ├── Validator.php
│       ├── Uploader.php
│       └── Formatter.php
├── config/
│   ├── app.php
│   ├── database.php
│   ├── cache.php
│   ├── services.php
│   ├── auth.php
│   ├── payment.php
│   ├── mail.php
│   └── routes/
│       ├── web.php
│       ├── api.php
│       └── admin.php
├── public/
│   ├── index.php
│   ├── .htaccess
│   ├── assets/
│   │   ├── dist/
│   │   │   ├── css/
│   │   │   │   ├── app.min.css
│   │   │   │   ├── admin.min.css
│   │   │   │   └── responsive.min.css
│   │   │   ├── js/
│   │   │   │   ├── app.min.js
│   │   │   │   ├── admin.min.js
│   │   │   │   └── vendors.min.js
│   │   │   └── images/
│   │   └── src/
│   │       ├── scss/
│   │       ├── js/
│   │       └── images/
│   └── uploads/
│       ├── products/
│       ├── users/
│       └── temp/
├── resources/
│   ├── views/
│   │   ├── layouts/
│   │   │   ├── app.php
│   │   │   ├── admin.php
│   │   │   ├── auth.php
│   │   │   ├── header.php
│   │   │   ├── footer.php
│   │   │   └── navigation.php
│   │   ├── components/
│   │   │   ├── product-card.php
│   │   │   ├── cart-sidebar.php
│   │   │   ├── search-modal.php
│   │   │   └── pagination.php
│   │   ├── pages/
│   │   │   ├── home/
│   │   │   │   ├── hero.php
│   │   │   │   ├── featured.php
│   │   │   │   └── categories.php
│   │   │   ├── products/
│   │   │   │   ├── index.php
│   │   │   │   ├── show.php
│   │   │   │   ├── grid.php
│   │   │   │   └── filters.php
│   │   │   ├── auth/
│   │   │   │   ├── login.php
│   │   │   │   ├── register.php
│   │   │   │   └── forgot-password.php
│   │   │   ├── cart/
│   │   │   │   ├── index.php
│   │   │   │   └── checkout.php
│   │   │   ├── user/
│   │   │   │   ├── profile.php
│   │   │   │   ├── orders.php
│   │   │   │   └── addresses.php
│   │   │   └── admin/
│   │   │       ├── dashboard.php
│   │   │       ├── products/
│   │   │       │   ├── index.php
│   │   │       │   ├── form.php
│   │   │       │   └── show.php
│   │   │       └── orders/
│   │   │           ├── index.php
│   │   │           └── show.php
│   │   └── errors/
│   │       ├── 404.php
│   │       ├── 500.php
│   │       └── maintenance.php
│   ├── lang/
│   │   ├── en/
│   │   │   ├── messages.php
│   │   │   ├── validation.php
│   │   │   └── products.php
│   │   └── es/
│   └── docs/
│       ├── api/
│       └── admin/
├── storage/
│   ├── cache/
│   ├── logs/
│   ├── sessions/
│   ├── framework/
│   │   ├── views/
│   │   └── cache/
│   └── exports/
├── tests/
│   ├── Unit/
│   │   ├── Models/
│   │   ├── Services/
│   │   └── Repositories/
│   ├── Feature/
│   │   ├── AuthTest.php
│   │   ├── ProductTest.php
│   │   └── OrderTest.php
│   └── Browser/
│       ├── HomePageTest.php
│       └── CheckoutTest.php
├── database/
│   ├── migrations/
│   │   ├── 2024_create_users_table.php
│   │   ├── 2024_create_products_table.php
│   │   ├── 2024_create_categories_table.php
│   │   ├── 2024_create_orders_table.php
│   │   └── 2024_create_reviews_table.php
│   ├── seeders/
│   │   ├── DatabaseSeeder.php
│   │   ├── UserSeeder.php
│   │   ├── CategorySeeder.php
│   │   └── ProductSeeder.php
│   └── factories/
│       ├── UserFactory.php
│       ├── ProductFactory.php
│       └── OrderFactory.php
├── routes/
│   ├── web.php
│   ├── api.php
│   ├── admin.php
│   └── console.php
├── vendor/
├── .env
├── .env.example
├── composer.json
├── package.json
├── webpack.mix.js
├── artisan (CLI tool)
└── README.md
```