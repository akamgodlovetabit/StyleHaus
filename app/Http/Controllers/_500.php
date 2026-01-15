<?php

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;
use Exception;
use Throwable;
use Error;

class _500
{
    use Controller;

    public function index($exception = null, Request $request = null, Response $response = null)
    {
        http_response_code(500);
        
        // Log the error
        $this->logError($exception);
        
        // If it's an API request, return JSON
        if ($this->isApiRequest($request)) {
            return $this->json([
                'error' => 'Internal Server Error',
                'message' => DEBUG ? $this->getErrorMessage($exception) : 'Something went wrong on our server',
                'code' => 500,
                'timestamp' => date('c'),
                'trace_id' => $this->generateTraceId(),
                ...(DEBUG ? [
                    'exception' => [
                        'type' => get_class($exception),
                        'message' => $this->getErrorMessage($exception),
                        'file' => $this->getErrorFile($exception),
                        'line' => $this->getErrorLine($exception),
                        'trace' => $this->getErrorTrace($exception)
                    ]
                ] : [])
            ], 500);
        }

        // For web requests, show HTML page
        $data = [
            'page_title' => 'Server Error - 500 Error',
            'error_code' => 500,
            'error_title' => 'Internal Server Error',
            'error_message' => 'Sorry, something went wrong on our server. Our team has been notified and is working to fix the issue.',
            'exception' => $exception,
            'show_details' => DEBUG && $exception,
            'trace_id' => $this->generateTraceId(),
            'support_email' => 'support@fashionstore.com',
            'meta_description' => 'Server error - 500 Internal Server Error',
            'suggestions' => [
                'Try refreshing the page',
                'Check back in a few minutes',
                'Contact our support team if the problem persists',
                'Go back to the homepage'
            ],
            'error_type' => $exception ? get_class($exception) : 'Unknown Error',
            'error_details' => $this->getErrorDetails($exception)
        ];

        return $this->view('errors/500', $data);
    }

    private function logError($exception = null): void
    {
        if (!$exception) return;

        $logMessage = sprintf(
            "[%s] %s: %s in %s on line %d\nStack Trace:\n%s\n\n",
            date('Y-m-d H:i:s'),
            get_class($exception),
            $this->getErrorMessage($exception),
            $this->getErrorFile($exception),
            $this->getErrorLine($exception),
            $this->getErrorTraceAsString($exception)
        );

        $logFile = __DIR__ . '/../../storage/logs/errors.log';
        $logDir = dirname($logFile);
        
        // Create logs directory if it doesn't exist
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        error_log($logMessage, 3, $logFile);
    }

    private function generateTraceId(): string
    {
        return uniqid('err_', true) . '_' . bin2hex(random_bytes(8));
    }

    private function isApiRequest($request = null): bool
    {
        if ($request && method_exists($request, 'uri')) {
            return strpos($request->uri(), '/api/') === 0;
        }
        
        $currentUri = $_SERVER['REQUEST_URI'] ?? '';
        return strpos($currentUri, '/api/') === 0;
    }

    /**
     * Helper methods to handle both Exception and Error objects
     */
    private function getErrorMessage($error): string
    {
        if ($error instanceof Throwable) {
            return $error->getMessage();
        }
        return 'Unknown error occurred';
    }

    private function getErrorFile($error): string
    {
        if ($error instanceof Throwable) {
            return $error->getFile();
        }
        return 'Unknown file';
    }

    private function getErrorLine($error): int
    {
        if ($error instanceof Throwable) {
            return $error->getLine();
        }
        return 0;
    }

    private function getErrorTrace($error): array
    {
        if ($error instanceof Throwable) {
            return $error->getTrace();
        }
        return [];
    }

    private function getErrorTraceAsString($error): string
    {
        if ($error instanceof Throwable) {
            return $error->getTraceAsString();
        }
        return 'No stack trace available';
    }

    private function getErrorDetails($error): array
    {
        if (!$error) {
            return [];
        }

        return [
            'type' => get_class($error),
            'message' => $this->getErrorMessage($error),
            'file' => $this->getErrorFile($error),
            'line' => $this->getErrorLine($error),
            'trace' => $this->getErrorTrace($error)
        ];
    }
}