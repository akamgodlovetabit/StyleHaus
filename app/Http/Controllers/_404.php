<?php

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;

class _404
{
    use Controller;

    public function index(Request $request = null, Response $response = null)
    {
        http_response_code(404);
        
        // If it's an API request, return JSON
        if ($this->isApiRequest($request)) {
            return $this->json([
                'error' => 'Not Found',
                'message' => 'The requested resource was not found',
                'path' => $request ? $request->uri() : ($_GET['url'] ?? ''),
                'code' => 404,
                'timestamp' => date('c')
            ], 404);
        }

        // For web requests, show HTML page
        $data = [
            'page_title' => 'Page Not Found - 404 Error',
            'error_code' => 404,
            'error_title' => 'Page Not Found',
            'error_message' => 'Sorry, the page you are looking for doesn\'t exist or has been moved.',
            'requested_url' => $request ? $request->uri() : ($_GET['url'] ?? ''),
            'suggestions' => [
                'Check the URL for typos',
                'Go back to the previous page',
                'Visit our homepage',
                'Contact support if you believe this is an error'
            ],
            'meta_description' => 'Page not found error - 404'
        ];

        return $this->view('errors/404', $data);
    }

    private function isApiRequest($request = null): bool
    {
        if ($request && method_exists($request, 'uri')) {
            return strpos($request->uri(), '/api/') === 0;
        }
        
        $currentUri = $_SERVER['REQUEST_URI'] ?? '';
        return strpos($currentUri, '/api/') === 0;
    }
}