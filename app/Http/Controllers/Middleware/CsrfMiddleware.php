<?php

namespace App\Http\Middleware;

use App\Core\Request;
use App\Core\Response;

class CsrfMiddleware
{
    public function handle(Request $request, Response $response)
    {
        // session_start();
        
        // Generate CSRF token if not exists
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        // Skip CSRF check for GET requests and API calls
        if ($request->method() === 'GET' || $this->isApiRequest($request)) {
            return;
        }
        
        // Check CSRF token for POST, PUT, DELETE, PATCH requests
        $submittedToken = $request->post('csrf_token') ?? $request->header('X-CSRF-TOKEN');
        
        if (!$submittedToken || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
            if ($this->isApiRequest($request)) {
                $response->json([
                    'error' => 'CSRF Token Mismatch',
                    'message' => 'Invalid CSRF token',
                    'code' => 419
                ], 419);
                exit;
            } else {
                $_SESSION['error'] = 'CSRF token validation failed. Please try again.';
                $response->redirect($request->referer() ?? '/');
                exit;
            }
        }
    }

    private function isApiRequest(Request $request): bool
    {
        return strpos($request->uri(), '/api/') === 0;
    }
}