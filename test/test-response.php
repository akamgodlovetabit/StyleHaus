// public/test-response.php
<?php
require_once __DIR__ . '/../app/Http/Core/Response.php';

$response = new App\Core\Response();

// Test 1: Simple JSON
$response->json(['test' => 'working'])->send();