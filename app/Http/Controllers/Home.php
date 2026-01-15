<?php

namespace App\Http\Controllers;
use App\Core\Request;
use App\Core\Response;

class Home
{
    use Controller;

    /**
     * Handle both traditional and routed requests
     */
    public function index($request = null, $response = null)
    {
        // Handle traditional call (without type hints)
        if (!$request instanceof Request || !$response instanceof Response) {
            $request = new \App\Core\Request();
            $response = new \App\Core\Response();
        }

        $data = [
            'page_title' => 'SAMMY_STYLEHAUS | Sustainable Luxury Fashion & Style Blog',
            'meta_description' => 'Discover the latest fashion trends at our online store. Shop dresses, accessories, shoes and more with free shipping on orders over $50.',
            'canonical_url' => ROOT,
            'styles' => '', // Optional: page-specific CSS
            'scripts' => '' // Optional: page-specific JS
        ];

        // Return JSON for API requests
        if ($request->isAjax() || strpos($request->uri(), '/api/') === 0) {
            return $response->json([
                'success' => true,
                'data' => $data
            ]);
        }

          // Return HTML view for web requests
          return $this->view('pages/home/home', $data);
    }

}