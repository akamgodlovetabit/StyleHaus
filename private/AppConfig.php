<?php

/**
 * AppConfig - Configuration management class
 */
class AppConfig
{
    private static $config = [
        'root_dir' => __DIR__ . '/..', // Default: two levels up from private directory
        'tree_dir' => __DIR__ . '/../storage/tree', // Output directory for tree files
        'excluded_dirs' => ['vendor', 'node_modules', '.git', '.idea', '.vscode', 'tree'],
        'max_depth' => 15
    ];

    public static function get($key, $default = null)
    {
        return self::$config[$key] ?? $default;
    }

    public static function set($key, $value)
    {
        self::$config[$key] = $value;
    }

    public static function getAll()
    {
        return self::$config;
    }
}