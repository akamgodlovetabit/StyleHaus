<?php

// Load configuration
require_once __DIR__ . '/AppConfig.php';

// Set custom configuration if needed
AppConfig::set('root_dir', realpath(__DIR__ . '/../Style_Haus')); // Adjust path as needed
AppConfig::set('tree_dir', __DIR__ . '/../tree'); // Output directory

// Initialize the generator
$generator = new ProjectStructureGenerator([
    'max_depth' => 20,
    'excluded_dirs' => ['vendor', 'node_modules', '.git', '.idea', '.vscode', 'tree', 'cache', 'logs']
]);

// Generate structure
$structure = $generator->generateUpdatedStructure();

// Optional: Output to web if accessed via browser
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
    echo $structure;
}