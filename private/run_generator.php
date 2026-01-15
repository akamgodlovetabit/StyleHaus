<?php

/**
 * Auto-run script for ProjectStructureGenerator
 * Can be called via cron job or scheduled task
 */

require_once __DIR__ . '/AppConfig.php';
require_once __DIR__ . '/ProjectStructureGenerator.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log function
function logMessage($message) {
    $logFile = __DIR__ . '/generator.log';
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] $message" . PHP_EOL;
    file_put_contents($logFile, $logEntry, FILE_APPEND);
}

try {
    logMessage("Starting ProjectStructureGenerator...");
    
    $generator = new ProjectStructureGenerator();
    $structure = $generator->generateUpdatedStructure();
    
    $stats = $generator->getStatistics();
    
    logMessage("Structure generated successfully.");
    logMessage("Output file: " . $stats['output_file']);
    logMessage("File size: " . $stats['file_size'] . " bytes");
    logMessage("Total lines: " . $stats['total_lines']);
    
    echo json_encode([
        'success' => true,
        'message' => 'Structure generated successfully',
        'stats' => $stats,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    logMessage("Error: " . $e->getMessage());
    logMessage("Trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
    
    http_response_code(500);
}