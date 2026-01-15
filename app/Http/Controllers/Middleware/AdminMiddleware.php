<?php

namespace App\Http\Middleware;

use App\Core\Request;
use App\Core\Response;

class AdminMiddleware
{
    public function handle(Request $request, Response $response)
    {
        session_start();
        
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            if ($this->isApiRequest($request)) {
                $response->json([
                    'error' => 'Forbidden',
                    'message' => 'Admin access required',
                    'code' => 403
                ], 403);
                exit;
            } else {
                $response->redirect('/no-access');
                exit;
            }
        }
    }

    private function isApiRequest(Request $request): bool
    {
        return strpos($request->uri(), '/api/') === 0;
    }
}