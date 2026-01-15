<?php

namespace App\Core\Database;

use PDO;
use PDOException;
use Exception;

class Connection
{
    private static $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
                
                error_log("Database connection established successfully");
                
            } catch (PDOException $e) {
                error_log("Database connection failed: " . $e->getMessage());
                
                // For development, show detailed error
                if (defined('DEBUG') && DEBUG) {
                    echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border-radius: 5px;'>";
                    echo "<h3>Database Connection Error</h3>";
                    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
                    echo "<p><strong>DSN:</strong> " . $dsn . "</p>";
                    echo "<p><strong>User:</strong> " . DB_USER . "</p>";
                    echo "<p>Please check your database configuration in config/environment.php</p>";
                    echo "</div>";
                }
                
                throw new Exception("Database connection failed. Check error logs for details.");
            }
        }
        return self::$instance;
    }

    public static function testConnection(): bool
    {
        try {
            self::getInstance();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}