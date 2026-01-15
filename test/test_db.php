<?php

// Enable errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Database Connection Test</h1>";

try {
    // Test direct PDO connection
    $pdo = new PDO("mysql:host=localhost", "root", "");
    echo "✓ Direct MySQL connection works<br>";
    
    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS stylehaus");
    echo "✓ Database created/verified<br>";
    
    // Switch to database
    $pdo->exec("USE stylehaus");
    
    // Test creating table
    $sql = "CREATE TABLE IF NOT EXISTS test_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "✓ Test table created<br>";
    
    // Insert test data
    $stmt = $pdo->prepare("INSERT IGNORE INTO test_users (email) VALUES (?)");
    $stmt->execute(['test@example.com']);
    echo "✓ Test data inserted<br>";
    
    echo "<h3 style='color: green;'>✓ All database tests passed!</h3>";
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>✗ Error: " . $e->getMessage() . "</h3>";
}