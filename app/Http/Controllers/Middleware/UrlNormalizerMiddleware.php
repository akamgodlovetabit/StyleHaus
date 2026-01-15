<?php 
// app/Http/Middleware/UrlNormalizerMiddleware.php
namespace App\Http\Middleware;

use App\Core\Request;
use App\Core\Response;

class UrlNormalizerMiddleware
{
    public function handle(Request $request, Response $response)
    {
        $uri = $request->uri();
        
        // Fix duplicate segments
        if (strpos($uri, '/auth/auth/') === 0) {
            $newUri = '/auth/' . substr($uri, 10);
            // You can either redirect or modify the request
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                $response->redirect($newUri, 301);
                exit;
            }
        }
    }
}