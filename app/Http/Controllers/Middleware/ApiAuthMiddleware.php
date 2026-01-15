<?php

namespace App\Http\Middleware;

use App\Core\Request;
use App\Core\Response;

class ApiAuthMiddleware
{
    public function handle(Request $request, Response $response)
    {
        $apiKey = $request->header('X-API-Key') ?? $request->get('api_key');
        $authHeader = $request->header('Authorization');
        
        // Check API key authentication
        if ($apiKey && $this->validateApiKey($apiKey)) {
            return; // API key is valid
        }
        
        // Check JWT token authentication
        if ($authHeader && $this->validateJwtToken($authHeader)) {
            return; // JWT token is valid
        }
        
        // Check session authentication for web APIs
        session_start();
        if (isset($_SESSION['user_id'])) {
            return; // Session is valid
        }
        
        $response->json([
            'error' => 'Unauthorized',
            'message' => 'Valid API key or authentication token required',
            'code' => 401
        ], 401);
        exit;
    }

    private function validateApiKey(string $apiKey): bool
    {
        $validApiKeys = [
            'fashion_app_2024' => ['role' => 'user', 'user_id' => 1],
            'fashion_admin_2024' => ['role' => 'admin', 'user_id' => 1],
        ];
        
        return isset($validApiKeys[$apiKey]);
    }

    private function validateJwtToken(string $authHeader): bool
    {
        if (strpos($authHeader, 'Bearer ') !== 0) {
            return false;
        }
        
        $token = substr($authHeader, 7);
        
        // Simple JWT validation (in production, use a proper JWT library)
        try {
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return false;
            }
            
            $payload = json_decode(base64_decode($parts[1]), true);
            
            if (!$payload || !isset($payload['exp']) || $payload['exp'] < time()) {
                return false;
            }
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}