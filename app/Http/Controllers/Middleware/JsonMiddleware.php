<?php

namespace App\Http\Middleware;

use App\Core\Request;
use App\Core\Response;

class JsonMiddleware
{
    // public function handle(Request $request, Response $response)
    // {
    //     // Always set JSON content type for API routes
    //     if (strpos($request->path(), 'api/') === 0) {
    //         $response->header('Content-Type', 'application/json');
    //     }

    //     // Handle CORS for API
    //     if ($request->method() === 'OPTIONS') {
    //         $response->header('Access-Control-Allow-Origin', '*');
    //         $response->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
    //         $response->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-CSRF-TOKEN');
    //         $response->header('Access-Control-Max-Age', '86400');
    //         $response->noContent(200);
    //     }

    //     // Add CORS headers for API responses
    //     if (strpos($request->path(), 'api/') === 0) {
    //         $response->header('Access-Control-Allow-Origin', '*');
    //         $response->header('Access-Control-Allow-Credentials', 'true');
    //         $response->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS, PATCH');
    //         $response->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, X-CSRF-TOKEN');
    //     }
    // }

    public function handle(Request $request, Response $response)
    {
        // Only handle JSON/AJAX requests
        if ($request->isAjax() || $request->expectsJson() || strpos($request->path(), 'api/') === 0) {
            // Set error handler for JSON responses
            set_error_handler(function ($errno, $errstr, $errfile, $errline) use ($response) {
                $error = [
                    'success' => false,
                    'message' => 'Server error occurred',
                    'error' => DEBUG ? [
                        'message' => $errstr,
                        'file' => $errfile,
                        'line' => $errline
                    ] : 'Internal server error'
                ];

                $response->json($error, 500);
                exit;
            });

            // Set exception handler for JSON responses
            set_exception_handler(function ($exception) use ($response) {
                $error = [
                    'success' => false,
                    'message' => 'An unexpected error occurred',
                    'error' => DEBUG ? [
                        'message' => $exception->getMessage(),
                        'file' => $exception->getFile(),
                        'line' => $exception->getLine(),
                        'trace' => DEBUG ? $exception->getTraceAsString() : null
                    ] : 'Internal server error'
                ];

                $response->json($error, 500);
                exit;
            });
        }
    }
    
}