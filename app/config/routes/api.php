<?php

use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\ApiAuthMiddleware;
use App\Http\Middleware\CorsMiddleware;
use App\Core\Router;

// Apply CORS middleware to API routes
Router::addGlobalMiddleware(CorsMiddleware::class);

// API v1 routes
Router::group(['prefix' => 'api/v1'], function() {
    // Public API routes
    Router::get('/products', 'Api\v1\ProductApiController@index');
    Router::get('/products/{id}', 'Api\v1\ProductApiController@show');
    Router::get('/categories', 'Api\v1\CategoryApiController@index');
    Router::get('/categories/{id}', 'Api\v1\CategoryApiController@show');
    
    // Protected API routes
    Router::group(['middleware' => [ApiAuthMiddleware::class]], function() {
        Router::post('/cart/add', 'Api\v1\CartApiController@add');
        Router::get('/cart', 'Api\v1\CartApiController@index');
        Router::put('/cart/update', 'Api\v1\CartApiController@update');
        Router::delete('/cart/remove', 'Api\v1\CartApiController@remove');
        Router::post('/orders', 'Api\v1\OrderApiController@store');
        Router::get('/orders', 'Api\v1\OrderApiController@index');
        Router::get('/orders/{id}', 'Api\v1\OrderApiController@show');
        Router::get('/user/profile', 'Api\v1\UserApiController@profile');
        Router::put('/user/profile', 'Api\v1\UserApiController@updateProfile');
    });
});

// API v2 routes (future version)
Router::group(['prefix' => 'api/v2'], function() {
    Router::get('/products', 'Api\v2\ProductApiController@index');
    // Add more v2 routes as needed
});