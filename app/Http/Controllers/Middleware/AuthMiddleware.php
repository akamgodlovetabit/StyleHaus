<?php

namespace App\Http\Middleware;

use App\Core\Request;
use App\Core\Response;

class AuthMiddleware
{
    public function handle(Request $request, Response $response)
    {
        session_start();
        
        if (!isset($_SESSION['user_id'])) {
            if ($this->isApiRequest($request)) {
                $response->json([
                    'error' => 'Unauthorized',
                    'message' => 'Authentication required',
                    'code' => 401
                ], 401);
                exit;
            } else {
                $_SESSION['return_url'] = $request->uri();
                $response->redirect('/auth/login');
                exit;
            }
        }
    }

    private function isApiRequest(Request $request): bool
    {
        return strpos($request->uri(), '/api/') === 0;
    }
}