<?php

namespace App\Core;

// class Response
// {
//     public function json($data, int $statusCode = 200): void
//     {
//         http_response_code($statusCode);
//         header('Content-Type: application/json');
//         echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
//         exit;
//     }

//     public function redirect(string $url, int $statusCode = 302): void
//     {
//         header("Location: {$url}", true, $statusCode);
//         exit;
//     }

//     public function header(string $name, string $value): void
//     {
//         header("{$name}: {$value}");
//     }

//     public function status(int $code): self
//     {
//         http_response_code($code);
//         return $this;
//     }

//     public function view(string $view, array $data = []): void
//     {
//         extract($data);

//         $viewFile = "../resources/views/{$view}.php";
//         if (file_exists($viewFile)) {
//             require $viewFile;
//         } else {
//             throw new \Exception("View not found: {$view}");
//         }
//         exit;
//     }

//     public function download(string $filePath, string $fileName = null): void
//     {
//         if (!file_exists($filePath)) {
//             http_response_code(404);
//             exit;
//         }

//         $fileName = $fileName ?? basename($filePath);
//         $fileSize = filesize($filePath);

//         header('Content-Description: File Transfer');
//         header('Content-Type: application/octet-stream');
//         header('Content-Disposition: attachment; filename="' . $fileName . '"');
//         header('Expires: 0');
//         header('Cache-Control: must-revalidate');
//         header('Pragma: public');
//         header('Content-Length: ' . $fileSize);

//         readfile($filePath);
//         exit;
//     }
// }


class Response
{
    private $statusCode = 200;
    private $headers = [];
    private $cookies = [];
    private $content;
    private $isJson = false;
    private $charset = 'UTF-8';

    public function __construct()
    {
        $this->headers['Content-Type'] = 'text/html; charset=' . $this->charset;
    }

    // public function json($data, int $statusCode = 200, int $options = 0): self
    // {
    //     $this->statusCode = $statusCode;
    //     $this->headers['Content-Type'] = 'application/json; charset=' . $this->charset;
    //     $this->isJson = true;

    //     $this->content = json_encode($data, $options | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

    //     if (json_last_error() !== JSON_ERROR_NONE) {
    //         error_log('JSON encode error: ' . json_last_error_msg());
    //         $this->content = json_encode([
    //             'success' => false,
    //             'message' => 'Error encoding response data',
    //             'error' => json_last_error_msg()
    //         ]);
    //     }

    //     return $this;
    // }
    
    public function json($data, int $statusCode = 200, int $options = 0, bool $sendImmediately = true): self
    {
        $this->statusCode = $statusCode;
        $this->headers['Content-Type'] = 'application/json; charset=' . $this->charset;
        $this->isJson = true;

        $this->content = json_encode($data, $options | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('JSON encode error: ' . json_last_error_msg());
            $this->content = json_encode([
                'success' => false,
                'message' => 'Error encoding response data',
                'error' => json_last_error_msg()
            ]);
        }

        // Send immediately if requested
        if ($sendImmediately) {
            $this->send();
        }

        return $this;
    }

    
    public function view(string $view, array $data = []): self
    {
        $viewFile = "../resources/views/{$view}.php";

        if (!file_exists($viewFile)) {
            throw new \Exception("View file not found: {$viewFile}");
        }

        ob_start();
        extract($data);
        require $viewFile;
        $this->content = ob_get_clean();

        return $this;
    }

    public function redirect(string $url, int $statusCode = 302): void
    {
        $this->statusCode = $statusCode;
        $this->headers['Location'] = $url;
        $this->send();
    }

    public function back(): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        $this->redirect($referer);
    }

    public function with($key, $value): self
    {
        $_SESSION[$key] = $value;
        return $this;
    }

    public function withErrors(array $errors): self
    {
        $_SESSION['errors'] = $errors;
        return $this;
    }

    public function withInput(array $input = null): self
    {
        $_SESSION['old_input'] = $input ?? $_POST;
        return $this;
    }

    public function cookie(
        string $name,
        string $value,
        int $expire = 0,
        string $path = '/',
        string $domain = '',
        bool $secure = false,
        bool $httpOnly = true
    ): self {
        $this->cookies[] = compact('name', 'value', 'expire', 'path', 'domain', 'secure', 'httpOnly');
        return $this;
    }

    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function status(int $code): self
    {
        $this->statusCode = $code;
        return $this;
    }

    public function content(string $content): self
    {
        $this->content = $content;
        return $this;
    }

    public function download(string $filepath, string $filename = null, array $headers = []): void
    {
        if (!file_exists($filepath)) {
            $this->status(404)->send();
            return;
        }

        $filename = $filename ?? basename($filepath);
        $filesize = filesize($filepath);

        // Set download headers
        $this->headers = array_merge($this->headers, [
            'Content-Description' => 'File Transfer',
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Expires' => '0',
            'Cache-Control' => 'must-revalidate',
            'Pragma' => 'public',
            'Content-Length' => $filesize
        ]);

        // Add custom headers
        foreach ($headers as $name => $value) {
            $this->headers[$name] = $value;
        }

        $this->content = null;
        $this->send();

        // Output file content
        readfile($filepath);
        exit;
    }

    public function stream($callback, int $chunkSize = 4096): void
    {
        $this->headers['X-Accel-Buffering'] = 'no';
        $this->headers['Content-Type'] = 'text/plain; charset=' . $this->charset;

        $this->sendHeaders();

        if (is_callable($callback)) {
            $callback($chunkSize);
        }

        exit;
    }

    public function noContent(int $statusCode = 204): void
    {
        $this->statusCode = $statusCode;
        $this->content = '';
        $this->send();
    }

    public function jsonp($data, string $callbackName = 'callback', int $statusCode = 200): void
    {
        $this->statusCode = $statusCode;
        $this->headers['Content-Type'] = 'application/javascript; charset=' . $this->charset;

        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        $this->content = $callbackName . '(' . $json . ');';

        $this->send();
    }

    public function send(): void
    {
        $this->sendHeaders();
        $this->sendCookies();
        $this->sendContent();
        exit;
    }

    private function sendHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        // Set status code
        http_response_code($this->statusCode);

        // Send headers
        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}", true);
        }

        // Additional security headers
        if (!isset($this->headers['X-Frame-Options'])) {
            header('X-Frame-Options: SAMEORIGIN');
        }

        if (!isset($this->headers['X-Content-Type-Options'])) {
            header('X-Content-Type-Options: nosniff');
        }

        if (!isset($this->headers['X-XSS-Protection'])) {
            header('X-XSS-Protection: 1; mode=block');
        }

        // Remove default PHP headers
        header_remove('X-Powered-By');
    }

    public function withSecurityHeaders(): self
    {
        $this->headers = array_merge($this->headers, [
            'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains',
            'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline';",
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-XSS-Protection' => '1; mode=block'
        ]);

        return $this;
    }

    private function sendCookies(): void
    {
        foreach ($this->cookies as $cookie) {
            setcookie(
                $cookie['name'],
                $cookie['value'],
                $cookie['expire'],
                $cookie['path'],
                $cookie['domain'],
                $cookie['secure'],
                $cookie['httpOnly']
            );
        }
    }

    private function sendContent(): void
    {
        if ($this->content !== null) {
            echo $this->content;
        }
    }

    // Convenience methods for common responses
    public static function makeJson($data, int $statusCode = 200): void
    {
        (new self())->json($data, $statusCode)->send();
    }

    public static function makeError(string $message, int $statusCode = 400, array $errors = []): void
    {
        $data = [
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'timestamp' => time(),
            'code' => $statusCode
        ];

        (new self())->json($data, $statusCode)->send();
    }

    public static function makeSuccess($data = [], string $message = 'Success', int $statusCode = 200): void
    {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => time(),
            'code' => $statusCode
        ];

        (new self())->json($response, $statusCode)->send();
    }

    public static function makeValidationError(array $errors, string $message = 'Validation failed'): void
    {
        self::makeError($message, 422, $errors);
    }

    public static function makeNotFound(string $message = 'Resource not found'): void
    {
        self::makeError($message, 404);
    }

    public static function makeUnauthorized(string $message = 'Unauthorized access'): void
    {
        self::makeError($message, 401);
    }

    public static function makeForbidden(string $message = 'Access forbidden'): void
    {
        self::makeError($message, 403);
    }

    public static function makeServerError(string $message = 'Internal server error'): void
    {
        self::makeError($message, 500);
    }
}