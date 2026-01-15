<?php

namespace App\Http\Middleware;

use App\Core\Request;
use App\Core\Response;

class CorsMiddleware
{
    public function handle(Request $request, Response $response)
    {
        // Allow from any origin
        $origin = $request->header('Origin') ?? '*';
        
        header("Access-Control-Allow-Origin: {$origin}");
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, PATCH, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key, X-Requested-With");
        header("Access-Control-Allow-Credentials: true");
        header("Access-Control-Max-Age: 86400"); // 24 hours
        
        // Handle preflight OPTIONS request
        if ($request->method() === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
}