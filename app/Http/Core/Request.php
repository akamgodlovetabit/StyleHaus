<?php

namespace App\Core;

// class Request
// {
//     public function method(): string
//     {
//         return $_SERVER['REQUEST_METHOD'] ?? 'GET';
//     }

//     public function uri(): string
//     {
//         return $_GET['url'] ?? '';
//     }

//     public function ip(): string
//     {
//         return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 
//                $_SERVER['HTTP_X_REAL_IP'] ?? 
//                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
//     }

//     public function header(string $name): ?string
//     {
//         $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
//         return $_SERVER[$key] ?? null;
//     }

//     public function get(string $key = null, $default = null)
//     {
//         if ($key === null) {
//             return $_GET;
//         }
//         return $_GET[$key] ?? $default;
//     }

//     public function post(string $key = null, $default = null)
//     {
//         if ($key === null) {
//             return $_POST;
//         }
//         return $_POST[$key] ?? $default;
//     }

//     public function input(string $key = null, $default = null)
//     {
//         $input = array_merge($_GET, $_POST);
//         if ($key === null) {
//             return $input;
//         }
//         return $input[$key] ?? $default;
//     }

//     public function json(): array
//     {
//         $input = file_get_contents('php://input');
//         return json_decode($input, true) ?? [];
//     }

//     public function referer(): ?string
//     {
//         return $_SERVER['HTTP_REFERER'] ?? null;
//     }

//     public function isAjax(): bool
//     {
//         return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
//                strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
//     }
// }

class Request
{
    private $method;
    private $uri;
    private $headers;
    private $queryParams;
    private $postData;
    private $jsonData;
    private $files;
    private $cookies;
    private $server;
    private $parsed = false;

    public function __construct()
    {
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->uri = $this->parseUri();
        $this->headers = $this->parseHeaders();
        $this->queryParams = $_GET;
        $this->postData = $_POST;
        $this->files = $_FILES;
        $this->cookies = $_COOKIE;
        $this->server = $_SERVER;
        $this->jsonData = null; // Lazy load
    }

    public function method(): string
    {
        return strtoupper($this->method);
    }

    public function uri(): string
    {
        return $this->uri;
    }

    public function path(): string
    {
        $path = parse_url($this->uri, PHP_URL_PATH) ?? '';
        return trim($path, '/');
    }

    public function query(): array
    {
        return $this->queryParams;
    }

    public function get(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->queryParams;
        }
        return $this->queryParams[$key] ?? $default;
    }

    public function post(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->postData;
        }
        return $this->postData[$key] ?? $default;
    }

    public function input(string $key = null, $default = null)
    {
        $input = array_merge($this->queryParams, $this->postData);
        if ($key === null) {
            return $input;
        }
        return $input[$key] ?? $default;
    }

    public function json(string $key = null, $default = null)
    {
        if ($this->jsonData === null) {
            $this->parseJsonInput();
        }

        if ($key === null) {
            return $this->jsonData;
        }

        return $this->jsonData[$key] ?? $default;
    }

    public function all(): array
    {
        $all = array_merge($this->queryParams, $this->postData);
        
        if ($this->isJson()) {
            if ($this->jsonData === null) {
                $this->parseJsonInput();
            }
            $all = array_merge($all, $this->jsonData);
        }

        return $all;
    }

    public function file(string $key = null)
    {
        if ($key === null) {
            return $this->files;
        }
        return $this->files[$key] ?? null;
    }

    public function cookie(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->cookies;
        }
        return $this->cookies[$key] ?? $default;
    }

    public function header(string $name = null, $default = null)
    {
        if ($name === null) {
            return $this->headers;
        }

        // Convert header name to HTTP_ style
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        
        // Check in headers array first
        if (isset($this->headers[$name])) {
            return $this->headers[$name];
        }
        
        // Check in server array
        return $this->server[$key] ?? $default;
    }

    public function server(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->server;
        }
        return $this->server[$key] ?? $default;
    }

    public function ip(): string
    {
        $keys = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR'
        ];

        foreach ($keys as $key) {
            if (!empty($this->server[$key])) {
                $ip = trim(explode(',', $this->server[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        return '127.0.0.1';
    }

    public function userAgent(): ?string
    {
        return $this->header('User-Agent');
    }

    public function referer(): ?string
    {
        return $this->header('Referer');
    }

    public function isSecure(): bool
    {
        return (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off') 
            || (!empty($this->server['HTTP_X_FORWARDED_PROTO']) && $this->server['HTTP_X_FORWARDED_PROTO'] === 'https')
            || (!empty($this->server['HTTP_X_FORWARDED_SSL']) && $this->server['HTTP_X_FORWARDED_SSL'] === 'on')
            || (isset($this->server['SERVER_PORT']) && $this->server['SERVER_PORT'] == 443);
    }

    // public function isAjax(): bool
    // {
    //     return strtolower($this->header('X-Requested-With') ?? '') === 'xmlhttprequest'
    //         || !empty($this->header('X-Ajax-Request'));
    // }

    public function isAjax(): bool
    {
        return strtolower($this->header('X-Requested-With') ?? '') === 'xmlhttprequest'
        || !empty($this->header('X-Ajax-Request'))
        || $this->header('Content-Type') === 'application/json'
            || $this->get('ajax') === 'true';
    }

    // public function isJson(): bool
    // {
    //     $contentType = strtolower($this->header('Content-Type') ?? '');
    //     return strpos($contentType, 'application/json') !== false
    //         || strpos($contentType, 'text/json') !== false;
    // }

    // public function expectsJson(): bool
    // {
    //     $accept = strtolower($this->header('Accept') ?? '');
    //     return $this->isAjax() 
    //         || strpos($accept, 'application/json') !== false
    //         || strpos($accept, 'text/json') !== false
    //         || $this->get('format') === 'json'
    //         || $this->post('format') === 'json';
    // }

    public function has(string $key): bool
    {
        return isset($this->queryParams[$key]) 
            || isset($this->postData[$key])
            || ($this->isJson() && $this->json($key) !== null);
    }

    public function filled(string $key): bool
    {
        $value = $this->input($key);
        return !empty($value) || $value === '0';
    }

    public function only(array $keys): array
    {
        $all = $this->all();
        return array_intersect_key($all, array_flip($keys));
    }

    public function except(array $keys): array
    {
        $all = $this->all();
        return array_diff_key($all, array_flip($keys));
    }

    public function bearerToken(): ?string
    {
        $header = $this->header('Authorization');
        if (!$header) {
            return null;
        }

        if (strpos($header, 'Bearer ') === 0) {
            return substr($header, 7);
        }

        return null;
    }

    private function parseUri(): string
    {
        // Get the URL from the query parameter set by .htaccess
        $url = $_GET['url'] ?? '';
        
        // Get the actual request URI
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        
        // Remove query string
        $requestUri = strtok($requestUri, '?');
        
        // Remove base path if exists
        $basePath = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        if ($basePath !== '/' && strpos($requestUri, $basePath) === 0) {
            $requestUri = substr($requestUri, strlen($basePath));
        }
        
        // Use the URL parameter if available, otherwise use the parsed URI
        if (!empty($url)) {
            return '/' . trim($url, '/');
        }
        
        return '/' . trim($requestUri, '/');
    }

    private function parseHeaders(): array
    {
        $headers = [];
        
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $header = str_replace('_', '-', substr($key, 5));
                $headers[$header] = $value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH', 'CONTENT_MD5'])) {
                $header = str_replace('_', '-', $key);
                $headers[$header] = $value;
            }
        }
        
        return $headers;
    }

    private function parseJsonInput(): void
    {
        $input = file_get_contents('php://input');
        $this->jsonData = json_decode($input, true) ?? [];
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->jsonData = [];
            error_log('JSON parse error: ' . json_last_error_msg());
        }
    }


    // app/Http/Core/Request.php - Update isJson() and expectsJson() methods
    public function isJson(): bool
    {
        $contentType = strtolower($this->header('Content-Type') ?? '');
        return strpos($contentType, 'application/json') !== false
            || strpos($contentType, 'text/json') !== false
            || ($this->method() === 'POST' && empty($this->post()) && !empty(file_get_contents('php://input')));
    }

    // public function expectsJson(): bool
    // {
    //     $accept = strtolower($this->header('Accept') ?? '');
    //     return $this->isAjax()
    //         || strpos($accept, 'application/json') !== false
    //         || strpos($accept, 'text/json') !== false
    //         || strpos($this->path(), 'api/') === 0
    //         || $this->get('format') === 'json'
    //         || $this->post('format') === 'json';
    // }


    public function expectsJson(): bool
    {
        $accept = strtolower($this->header('Accept') ?? '');
        return $this->isAjax()
        || strpos($accept, 'application/json') !== false
        || strpos($accept, 'text/json') !== false
        || strpos($this->path(), 'api/') === 0
            || $this->get('format') === 'json'
            || $this->post('format') === 'json';
    }


    // Add a method to check if it's a JSON request body
    public function isJsonRequest(): bool
    {
        $content = file_get_contents('php://input');
        if (empty($content)) {
            return false;
        }

        json_decode($content);
        return json_last_error() === JSON_ERROR_NONE;
    }

    
}