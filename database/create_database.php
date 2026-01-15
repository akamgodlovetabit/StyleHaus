<?php

// Simple script to create database and tables
echo "Setting up StyleHaus Database...\n\n";

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'fashion_store';

try {
    // Connect to MySQL server (without database)
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database if it doesn't exist
    echo "1. Checking/Creating database '$dbname'... ";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Done\n";

    // Switch to the database
    $pdo->exec("USE `$dbname`");

    // Create users table
    echo "2. Creating users table... ";
    $sql = "
    CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `email` VARCHAR(255) NOT NULL UNIQUE,
        `username` VARCHAR(100) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `first_name` VARCHAR(100),
        `last_name` VARCHAR(100),
        `phone` VARCHAR(20),
        `address` TEXT,
        `city` VARCHAR(100),
        `country` VARCHAR(100),
        `postal_code` VARCHAR(20),
        `avatar` VARCHAR(255),
        `role` ENUM('user', 'admin', 'moderator') DEFAULT 'user',
        `email_verified` BOOLEAN DEFAULT FALSE,
        `verification_token` VARCHAR(100),
        `reset_token` VARCHAR(100),
        `reset_token_expiry` DATETIME,
        `last_login` DATETIME,
        `is_active` BOOLEAN DEFAULT TRUE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    $pdo->exec($sql);
    echo "✓ Done\n";

    // Create products table (basic structure)
    echo "3. Creating products table... ";
    $sql = "
    CREATE TABLE IF NOT EXISTS `products` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(255) NOT NULL,
        `slug` VARCHAR(255) NOT NULL UNIQUE,
        `description` TEXT,
        `price` DECIMAL(10,2) NOT NULL,
        `original_price` DECIMAL(10,2),
        `sku` VARCHAR(100) UNIQUE,
        `stock` INT DEFAULT 0,
        `category_id` INT,
        `image` VARCHAR(255),
        `images` TEXT,
        `is_featured` BOOLEAN DEFAULT FALSE,
        `is_active` BOOLEAN DEFAULT TRUE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    $pdo->exec($sql);
    echo "✓ Done\n";

    // Create categories table
    echo "4. Creating categories table... ";
    $sql = "
    CREATE TABLE IF NOT EXISTS `categories` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(255) NOT NULL,
        `slug` VARCHAR(255) NOT NULL UNIQUE,
        `description` TEXT,
        `image` VARCHAR(255),
        `parent_id` INT DEFAULT NULL,
        `is_active` BOOLEAN DEFAULT TRUE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    $pdo->exec($sql);
    echo "✓ Done\n";

    // Insert sample categories
    echo "5. Inserting sample data... ";
    $categories = [
        ['Women\'s Fashion', 'womens-fashion'],
        ['Men\'s Fashion', 'mens-fashion'],
        ['Accessories', 'accessories'],
        ['Shoes', 'shoes']
    ];

    foreach ($categories as $category) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO categories (name, slug) VALUES (?, ?)");
        $stmt->execute([$category[0], $category[1]]);
    }
    echo "✓ Done\n";

    echo "\n✅ Database setup completed successfully!\n";
    echo "Database: $dbname\n";
    echo "Tables created: users, products, categories\n";
} catch (PDOException $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
