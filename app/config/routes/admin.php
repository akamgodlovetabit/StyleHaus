<?php

use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\AdminMiddleware;
use App\Core\Router;

// Additional admin-specific routes can be defined here
Router::group(['prefix' => 'admin', 'middleware' => [AuthMiddleware::class, AdminMiddleware::class]], function() {
    // Additional admin routes that might not fit in web.php
    Router::get('/settings', 'Admin\SettingsController@index');
    Router::post('/settings', 'Admin\SettingsController@update');
    Router::get('/reports', 'Admin\ReportController@index');
    Router::post('/reports/generate', 'Admin\ReportController@generate');
});