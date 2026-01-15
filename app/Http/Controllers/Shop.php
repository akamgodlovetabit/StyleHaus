<?php

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;

class Shop
{
    use Controller;

    public function index(Request $request = null, Response $response = null)
    {
        if (!$request) $request = new Request();
        if (!$response) $response = new Response();

        $data = [
            'page_title' => 'Shop - STYLEHAUS'
        ];

        return $this->view('pages/shop/index', $data);
    }
    public function newArrivals(Request $request = null, Response $response = null)
    {
        if (!$request) $request = new Request();
        if (!$response) $response = new Response();

        $data = [
            'page_title' => 'Shop - STYLEHAUS'
        ];

        return $this->view('pages/shop/new-arrivals', $data);
    }
    public function bestSellers(Request $request = null, Response $response = null)
    {
        if (!$request) $request = new Request();
        if (!$response) $response = new Response();

        $data = [
            'page_title' => 'Shop - STYLEHAUS'
        ];

        return $this->view('pages/shop/best-sellers', $data);
    }
    public function sustainables(Request $request = null, Response $response = null)
    {
        if (!$request) $request = new Request();
        if (!$response) $response = new Response();

        $data = [
            'page_title' => 'Shop - STYLEHAUS'
        ];

        return $this->view('pages/shop/sustainable', $data);
    }
}