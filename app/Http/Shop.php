<?php

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;

class Shop
{
use  Controller;

    public function index(Request $request, Response $response)
    {
        // Get filter parameters
        $category = $request->get('category');
        $sort = $request->get('sort', 'newest');
        $page = $request->get('page', 1);
        
        // Sample products data (in real app, fetch from database)
        $products = $this->getProducts($category, $sort, $page);
        $categories = $this->getCategories();
        $filters = $this->getFilters();
        
        $data = [
            'page_title' => 'Shop - STYLEHAUS',
            'products' => $products,
            'categories' => $categories,
            'filters' => $filters,
            'current_category' => $category,
            'current_sort' => $sort,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => 10,
                'has_next' => $page < 10,
                'has_prev' => $page > 1
            ]
        ];
        
        return $this->view('pages/shop/index', $data);
    }
    
    public function category(Request $request, Response $response, $categorySlug)
    {
        $subcategory = $request->get('subcategory');
        
        // Sample category data
        $category = [
            'name' => ucfirst(str_replace('-', ' ', $categorySlug)),
            'slug' => $categorySlug,
            'description' => 'Explore our ' . $categorySlug . ' collection',
        ];
        
        $products = $this->getProducts($categorySlug);
        
        $data = [
            'page_title' => $category['name'] . ' - STYLEHAUS',
            'category' => $category,
            'products' => $products,
            'subcategory' => $subcategory
        ];
        
        return $this->view('pages/shop/category', $data);
    }
    
    public function product(Request $request, Response $response, $productId)
    {
        // Sample product data
        $product = [
            'id' => $productId,
            'name' => 'Premium Wool Coat',
            'price' => 189.99,
            'original_price' => 249.99,
            'description' => 'High-quality wool coat perfect for winter season.',
            'images' => [
                ASSETS_PATH . 'images/products/coat-1.jpg',
                ASSETS_PATH . 'images/products/coat-2.jpg'
            ],
            'sizes' => ['XS', 'S', 'M', 'L', 'XL'],
            'colors' => ['Black', 'Navy', 'Camel'],
            'details' => [
                'Material' => '100% Wool',
                'Care' => 'Dry clean only',
                'Origin' => 'Italy'
            ],
            // 'related_products' => $this->getRelatedProducts($productId)
        ];
        
        $data = [
            'page_title' => $product['name'] . ' - STYLEHAUS',
            'product' => $product,
            'meta_description' => $product['description']
        ];
        
        return $this->view('pages/shop/product', $data);
    }
    
    private function getProducts($category = null, $sort = 'newest', $page = 1)
    {
        // Sample products data
        return [
            [
                'id' => 1,
                'name' => 'Designer Summer Dress',
                'price' => 89.99,
                'original_price' => 129.99,
                'image' => ASSETS_PATH . 'images/products/dress-1.jpg',
                'category' => 'dresses',
                'rating' => 4.5,
                'is_new' => true,
                'is_sale' => true
            ],
            // Add more products...
        ];
    }
    
    private function getCategories()
    {
        return [
            ['name' => 'Women', 'slug' => 'women', 'count' => 245],
            ['name' => 'Men', 'slug' => 'men', 'count' => 189],
            ['name' => 'Accessories', 'slug' => 'accessories', 'count' => 156],
            ['name' => 'Shoes', 'slug' => 'shoes', 'count' => 98],
            ['name' => 'Sale', 'slug' => 'sale', 'count' => 45]
        ];
    }
    
    private function getFilters()
    {
        return [
            'price' => ['min' => 0, 'max' => 500],
            'sizes' => ['XS', 'S', 'M', 'L', 'XL'],
            'colors' => ['Black', 'White', 'Red', 'Blue', 'Green'],
            'brands' => ['Brand A', 'Brand B', 'Brand C']
        ];
    }
}