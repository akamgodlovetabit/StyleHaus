<?php

// Add at the top of your routes.php
error_log("Request URI: " . $_SERVER['REQUEST_URI']);
error_log("Request Method: " . $_SERVER['REQUEST_METHOD']);

use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\CsrfMiddleware;
use App\Http\Middleware\UrlNormalizerMiddleware;
use App\Core\Router;

// Clear old debug logs
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Apply CSRF protection to web routes
Router::addGlobalMiddleware(CsrfMiddleware::class);
// In routes/web.php
Router::addGlobalMiddleware(UrlNormalizerMiddleware::class);

use App\Http\Middleware\JsonMiddleware;

// Add this before other routes
Router::addGlobalMiddleware(JsonMiddleware::class);

// Debug logging
error_log("Loading web.php routes");


// Public routes
Router::get('/', 'Home@index');
Router::get('/', 'Home@index');
Router::get('/home', 'Home@index');
Router::get('/products', 'Home@index');
Router::get('/products', 'Product@index');
Router::get('/products/view/{id}', 'Product@show');
Router::get('/categories', 'Category@index');
Router::get('/categories/{slug}', 'Category@show');



// Shop Routes
Router::get('/shop', 'Shop@index');
Router::get('/shop/new-arrivals', 'Shop@newArrivals');
Router::get('/shop/best-sellers', 'Shop@bestSellers');
Router::get('/shop/sustainable', 'Shop@sustainables');
Router::get('/shop/{category}', 'Shop@category');
Router::get('/shop/{category}/{subcategory}', 'Shop@category');
Router::get('/product/{id}', 'Shop@product');

// Blog Routes
Router::get('/blog', 'Blog@index');
Router::get('/blog/{slug}', 'Blog@post');
Router::get('/blog/category/{category}', 'Blog@index');

// About Routes
Router::get('/about', 'About@index');

// Contact Routes
Router::get('/contact', 'Contact@index');
Router::post('/contact', 'Contact@submit');

// More Routes
Router::get('/lookbook', 'More@lookbook');
Router::get('/events', 'More@events');
Router::get('/careers', 'More@careers');
Router::get('/collaborations', 'More@collaborations');
Router::get('/press', 'More@press');


// Auth Routes with AJAX support
Router::get('/auth/signup', 'Auth@showSignup');
Router::post('/auth/register', 'Auth@register');
Router::get('/auth/login', 'Auth@showLogin');
Router::post('/auth/login', 'Auth@login');
Router::post('/auth/logout', 'Auth@logout');
Router::get('/auth/verify/{token}', 'Auth@verifyEmail');
Router::post('/auth/verify/{token}', 'Auth@verifyEmail');
Router::get('/auth/forgot-password', 'Auth@showForgotPassword');
Router::post('/auth/forgot-password', 'Auth@forgotPassword');
Router::get('/auth/reset-password/{token}', 'Auth@showResetPassword');
Router::post('/auth/reset-password', 'Auth@resetPassword');

// AJAX Validation Routes
Router::get('/auth/check-email', 'Auth@checkEmail');
Router::post('/auth/check-email', 'Auth@checkEmail');
Router::get('/auth/check-username', 'Auth@checkUsername');
Router::post('/auth/check-username', 'Auth@checkUsername');
Router::get('/auth/validate-password', 'Auth@validatePassword');
Router::post('/auth/validate-password', 'Auth@validatePassword');
Router::get('/auth/check-session', 'Auth@checkSession');

// API Routes (JSON only)
Router::group(['prefix' => 'api/v1/auth'], function () {
    Router::post('/register', 'Auth@register');
    Router::post('/login', 'Auth@login');
    Router::post('/logout', 'Auth@logout');
    Router::post('/verify', 'Auth@verifyEmail');
    Router::post('/forgot-password', 'Auth@forgotPassword');
    Router::post('/reset-password', 'Auth@resetPassword');
    Router::get('/session', 'Auth@checkSession');
});


// Vendor Routes
Router::get('/vendor/register', 'VendorController@showRegistration');
Router::post('/vendor/register', 'VendorController@register');
Router::get('/vendor/status', 'VendorController@showStatus');
Router::get('/vendor/status/{uuid}', 'VendorController@showStatus');
Router::get('/vendor/check-availability', 'VendorController@checkAvailability');
Router::get('/vendor/categories', 'VendorController@getCategories');
Router::get('/vendor/dashboard', 'VendorController@dashboard');
Router::post('/vendor/update-profile', 'VendorController@updateProfile');
Router::get('/store/{storeSlug}', 'VendorController@storeFront');

// Admin Vendor Routes
Router::group(['prefix' => 'admin', 'middleware' => [AuthMiddleware::class, AdminMiddleware::class]], function() {
    Router::get('/vendors', 'Admin\VendorController@index');
    Router::get('/vendors/pending', 'Admin\VendorController@pending');
    Router::get('/vendors/review/{id}', 'Admin\VendorController@review');
    Router::post('/vendors/approve/{id}', 'Admin\VendorController@approve');
    Router::post('/vendors/reject/{id}', 'Admin\VendorController@reject');
    Router::get('/vendors/{id}', 'Admin\VendorController@show');
    Router::post('/vendors/{id}/suspend', 'Admin\VendorController@suspend');
    Router::post('/vendors/{id}/activate', 'Admin\VendorController@activate');
});


// Error routes
Router::get('/no-access', 'Error@noAccess');
Router::get('/maintenance', 'Error@maintenance');
Router::get('/404', '_404@index');
Router::get('/500', '_500@index');

// Protected user routes
Router::group(['middleware' => [AuthMiddleware::class]], function () {
    Router::get('/cart', 'Cart@index');
    Router::post('/cart/add', 'Cart@add');
    Router::post('/cart/update', 'Cart@update');
    Router::post('/cart/remove', 'Cart@remove');
    Router::get('/checkout', 'Order@checkout');
    Router::post('/checkout', 'Order@processCheckout');
    Router::get('/orders', 'Order@index');
    Router::get('/orders/{id}', 'Order@show');
    Router::get('/profile', 'User@profile');
    Router::post('/profile', 'User@updateProfile');
    Router::get('/wishlist', 'Wishlist@index');
    Router::post('/wishlist/add', 'Wishlist@add');
    Router::post('/wishlist/remove', 'Wishlist@remove');
});

// Admin routes
Router::group(['prefix' => 'admin', 'middleware' => [AuthMiddleware::class, AdminMiddleware::class]], function () {
    Router::get('/', 'Admin\Dashboard@index');
    // Router::resource('products', 'Admin\Product');
    // Router::resource('categories', 'Admin\Category');
    // Router::resource('orders', 'Admin\Order');
    Router::get('users', 'Admin\User@index');
    Router::get('users/{id}', 'Admin\User@show');
    Router::get('analytics', 'Admin\Analytics@index');
});



// Simple test route
Router::get('/test', function ($request, $response) {
    $response->json(['message' => 'Test route working!']);
});


// Simple test routes for debugging
Router::get('/api/test', function ($request, $response) {
    error_log("Test route hit!");
    return $response->json(['message' => 'API test route working!']);
});

Router::post('/api/test', function ($request, $response) {
    error_log("Test POST route hit!");
    return $response->json(['message' => 'API POST test route working!', 'data' => $request->all()]);
});

// Test auth routes
Router::get('/api/auth/test', function ($request, $response) {
    return $response->json(['message' => 'Auth test route working!']);
});

// Fallback route
// Router::get('/{any}', 'Home@index')->where('any', '.*');