<?php

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;

class ErrorController
{
    use Controller;

    public function noAccess(Request $request, Response $response)
    {
        http_response_code(403);
        
        if ($this->isApiRequest($request)) {
            return $this->json([
                'error' => 'Forbidden',
                'message' => 'You do not have permission to access this resource',
                'code' => 403,
                'timestamp' => date('c')
            ], 403);
        }

        $data = [
            'page_title' => 'Access Denied - 403 Error',
            'error_code' => 403,
            'error_title' => 'Access Denied',
            'error_message' => 'Sorry, you do not have permission to access this page.',
            'meta_description' => 'Access denied error - 403 Forbidden'
        ];

        return $this->view('errors/403', $data);
    }

    public function maintenance(Request $request, Response $response)
    {
        http_response_code(503);
        
        if ($this->isApiRequest($request)) {
            return $this->json([
                'error' => 'Service Unavailable',
                'message' => 'The service is currently under maintenance',
                'code' => 503,
                'timestamp' => date('c'),
                'estimated_recovery' => date('c', time() + 3600) // 1 hour from now
            ], 503);
        }

        $data = [
            'page_title' => 'Under Maintenance',
            'error_code' => 503,
            'error_title' => 'Under Maintenance',
            'error_message' => 'Sorry, we\'re performing some maintenance at the moment. We\'ll be back online shortly!',
            'estimated_time' => '1 hour',
            'meta_description' => 'Website under maintenance - 503 Service Unavailable'
        ];

        return $this->view('errors/503', $data);
    }

    private function isApiRequest(Request $request): bool
    {
        return strpos($request->uri(), '/api/') === 0;
    }
}