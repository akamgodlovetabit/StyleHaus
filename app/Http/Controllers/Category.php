<?php

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;

class Category
{
    use Controller;

    public function index(Request $request = null, Response $response = null)
    {
        // Handle if called without parameters
        if (!$request) {
            $request = new Request();
        }
        if (!$response) {
            $response = new Response();
        }

        $categories = [
            [
                'name' => 'Women\'s Fashion',
                'slug' => 'womens-fashion',
                'image' => ASSETS_PATH . 'images/categories/womens-fashion.jpg',
                'product_count' => 245
            ],
            [
                'name' => 'Men\'s Fashion',
                'slug' => 'mens-fashion',
                'image' => ASSETS_PATH . 'images/categories/mens-fashion.jpg',
                'product_count' => 189
            ]
        ];

        $data = [
            'page_title' => 'Categories - STYLEHAUS',
            'categories' => $categories
        ];

        return $this->view('pages/home/categories', $data);
    }

    public function show(Request $request = null, Response $response = null, $slug = null)
    {
        // Handle if called without parameters
        if (!$request) {
            $request = new Request();
        }
        if (!$response) {
            $response = new Response();
        }
        if (!$slug && func_num_args() > 2) {
            $slug = func_get_arg(2);
        }

        $category = [
            'name' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'description' => 'Explore our ' . $slug . ' collection',
        ];

        $data = [
            'page_title' => $category['name'] . ' - STYLEHAUS',
            'category' => $category
        ];

        return $this->view('pages/categories/show', $data);
    }
}