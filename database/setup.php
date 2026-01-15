<?php

require_once '../config/bootstrap.php';

use App\Core\Database\Connection;
use Database\Migrations\CreateUsersTable;
use Database\Migrations\CreateVendorTables;

try {
    echo "Setting up database...\n";
    
    // Test connection
    if (!Connection::testConnection()) {
        echo "ERROR: Cannot connect to database. Check your configuration.\n";
        exit(1);
    }
    
    echo "✓ Database connection successful\n";
    
    // Run user table migration
    $userMigration = new CreateUsersTable();
    echo "Creating users table... ";
    $userMigration->up();
    echo "✓ Users table created\n";
    
    // Run vendor tables migration
    $vendorMigration = new CreateVendorTables();
    echo "Creating vendor tables... ";
    $vendorMigration->up();
    echo "✓ Vendor tables created\n";
    
    echo "\nDatabase setup completed successfully!\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}