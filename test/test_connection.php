<?php

require_once __DIR__. '/../app/Http/Core/Database/Connection.php';

echo "<h2>Testing Database Connection</h2>";

// Test 1: Basic MySQL connection
echo "<h3>1. Testing MySQL Connection...</h3>";
try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ MySQL server connection successful<br>";
    
    // Check databases
    $stmt = $pdo->query("SHOW DATABASES");
    $databases = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "✓ Available databases: " . implode(', ', $databases) . "<br>";
    
} catch (PDOException $e) {
    echo "✗ MySQL connection failed: " . $e->getMessage() . "<br>";
    echo "Make sure MySQL is running and credentials are correct.<br>";
}

// Test 2: Check if database exists
echo "<h3>2. Checking 'stylehaus' database...</h3>";
try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $stmt = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = 'stylehaus'");
    $result = $stmt->fetch();
    
    if ($result) {
        echo "✓ Database 'stylehaus' exists<br>";
    } else {
        echo "✗ Database 'stylehaus' does not exist<br>";
        echo "Run: php database/create_database.php<br>";
    }
    
} catch (PDOException $e) {
    echo "✗ Error checking database: " . $e->getMessage() . "<br>";
}

// Test 3: Test our Connection class
echo "<h3>3. Testing App Connection Class...</h3>";
try {
    // Define constants first
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'fashion_store');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_CHARSET', 'utf8mb4');
    
    // require_once 'app/Core/Database/Connection.php';
    
    $db = \App\Core\Database\Connection::getInstance();
    echo "✓ App Connection class works!<br>";
    
    // Test query
    $stmt = $db->query("SELECT 1");
    echo "✓ Can execute queries<br>";
    
} catch (Exception $e) {
    echo "✗ App Connection class failed: " . $e->getMessage() . "<br>";
}

echo "<h3>Instructions:</h3>";
echo "<ol>";
echo "<li>Make sure MySQL is running (XAMPP/WAMP/LAMP)</li>";
echo "<li>Run: php database/create_database.php</li>";
echo "<li>Access: http://localhost/Style_Haus/public/auth/signup</li>";
echo "</ol>";