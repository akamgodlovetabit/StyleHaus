Looking at your code, I need to fix several issues to make the ProjectStructureGenerator work correctly. Here's the corrected and enhanced version:

## 1. First, let's create a proper AppConfig class if it doesn't exist:

```php
// private/AppConfig.php
<?php

/**
 * AppConfig - Configuration management class
 */
class AppConfig
{
    private static $config = [
        'root_dir' => __DIR__ . '/../..', // Default: two levels up from private directory
        'tree_dir' => __DIR__ . '/../tree', // Output directory for tree files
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
```

## 2. Updated ProjectStructureGenerator with fixes and enhancements:

```php
// private/ProjectStructureGenerator.php
<?php

/**
 * ProjectStructureGenerator - Advanced directory structure visualization tool
 * Created by codexAG (https://portfolio-gl-gamma.vercel.app/)
 * Developer: [AKAM GODLOVE TABIT]
 * School: [IUGET University CMR]
 * GitHub: https://github.com/akamgodlovetabit
 * Twitter: https://twitter.com/akamgodlovetabit
 * LinkedIn: www.linkedin.com/in/akam-godlove-3b27a7277
 * 
 * Version: 2.0.0
 * License: MIT
 */
class ProjectStructureGenerator
{
    private $outputFile;
    private $cacheFile;
    private $excludedDirs;
    private $developerInfo = [
        'name' => '[AKAM GODLOVE TABIT]',
        'school' => '[IUGET University CMR]',
        'github' => 'https://github.com/akamgodlovetabit',
        'twitter' => 'https://twitter.com/akamgodlovetabit',
        'linkedin' => 'www.linkedin.com/in/akam-godlove-3b27a7277',
        'email' => 'akamgodlovetabit@gmail.com',
        'portfolio' => 'https://portfolio-gl-gamma.vercel.app/',
        'company' => 'codexAG',
        'version' => '2.0.0',
        'license' => 'MIT'
    ];

    private $regenerationInterval = 4 * 60 * 60; // 4 hours in seconds
    private $maxDepth = 15;
    private $rootDirectory;

    public function __construct($config = [])
    {
        // Increase time and memory limits for large projects
        set_time_limit(600); // 10 minutes
        ini_set('memory_limit', '512M');

        // Initialize configuration
        $this->initializeConfig($config);
        
        // Initialize output file paths
        $outputDirectory = $this->getTreeDir();
        
        // Create directory if it doesn't exist
        if (!file_exists($outputDirectory)) {
            $this->createDirectoryWithIndex($outputDirectory);
        }
        
        $this->outputFile = $outputDirectory . DIRECTORY_SEPARATOR . 'structure-Tree-Diagram.txt';
        $this->cacheFile = $outputDirectory . DIRECTORY_SEPARATOR . 'structure-cache.json';
        
        // Set excluded directories
        $this->excludedDirs = array_merge(
            ['vendor', 'node_modules', '.git', '.idea', '.vscode', 'tree', 'cache'],
            $config['excluded_dirs'] ?? []
        );
        
        $this->rootDirectory = $this->getRootDir();
    }

    /**
     * Initialize configuration
     */
    private function initializeConfig($config)
    {
        $this->maxDepth = $config['max_depth'] ?? 15;
    }

    /**
     * Get root directory
     */
    private function getRootDir()
    {
        if (class_exists('AppConfig')) {
            return AppConfig::get('root_dir', __DIR__ . '/../..');
        }
        return realpath(__DIR__ . '/../..') ?: __DIR__ . '/../..';
    }

    /**
     * Get tree directory
     */
    private function getTreeDir()
    {
        if (class_exists('AppConfig')) {
            return AppConfig::get('tree_dir', __DIR__ . '/../tree');
        }
        return __DIR__ . '/../tree';
    }

    /**
     * Creates directory with an index.html file for web access
     */
    private function createDirectoryWithIndex($path)
    {
        if (!file_exists($path)) {
            mkdir($path, 0777, true);
        }
        
        $indexContent = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Directory Structure Output</title>
    <meta charset="UTF-8">
    <meta name="author" content="{$this->developerInfo['name']}">
    <meta name="description" content="Project structure visualization">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 20px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        .header h1 {
            font-size: 2.8em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        .header p {
            font-size: 1.1em;
            opacity: 0.9;
            max-width: 800px;
            margin: 0 auto;
            line-height: 1.6;
        }
        .content {
            padding: 40px;
        }
        .card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            border-left: 5px solid #667eea;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .card h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.6em;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .card h2 i {
            color: #667eea;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .info-item {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        .info-item h3 {
            color: #667eea;
            margin-bottom: 10px;
            font-size: 1.1em;
        }
        .info-item p {
            color: #666;
            line-height: 1.5;
        }
        .file-links {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .file-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #667eea;
            color: white;
            text-decoration: none;
            padding: 15px 25px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        .file-link:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
            background: #5a6fd8;
        }
        pre {
            background: #1e1e1e;
            color: #f8f8f2;
            padding: 25px;
            border-radius: 10px;
            overflow-x: auto;
            font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
            font-size: 14px;
            line-height: 1.5;
            margin: 30px 0;
            border: 1px solid #333;
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
        .signature {
            text-align: center;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid #eee;
            color: #666;
            font-size: 0.9em;
        }
        .signature a {
            color: #667eea;
            text-decoration: none;
        }
        .signature a:hover {
            text-decoration: underline;
        }
        .status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #e8f4fd;
            color: #0066cc;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 0.9em;
            margin-top: 15px;
        }
        .status::before {
            content: "✓";
            background: #0066cc;
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }
        @media (max-width: 768px) {
            .header { padding: 30px 20px; }
            .header h1 { font-size: 2em; }
            .content { padding: 20px; }
            .file-links { flex-direction: column; }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-sitemap"></i> Project Structure Generator</h1>
            <p>Advanced directory structure visualization tool with automatic regeneration</p>
            <div class="status">Last Updated: <?php echo date('Y-m-d H:i:s'); ?></div>
        </div>
        
        <div class="content">
            <div class="info-grid">
                <div class="info-item">
                    <h3><i class="fas fa-user"></i> Developer</h3>
                    <p>{$this->developerInfo['name']}</p>
                </div>
                <div class="info-item">
                    <h3><i class="fas fa-graduation-cap"></i> Education</h3>
                    <p>{$this->developerInfo['school']}</p>
                </div>
                <div class="info-item">
                    <h3><i class="fas fa-envelope"></i> Contact</h3>
                    <p>{$this->developerInfo['email']}</p>
                </div>
                <div class="info-item">
                    <h3><i class="fas fa-building"></i> Company</h3>
                    <p>{$this->developerInfo['company']}</p>
                </div>
            </div>
            
            <div class="card">
                <h2><i class="fas fa-info-circle"></i> About This Tool</h2>
                <p>This tool automatically scans and documents your project's directory structure every 4 hours. It helps developers visualize complex project layouts, track changes, and maintain documentation.</p>
                <div class="file-links">
                    <a href="structure-Tree-Diagram.txt" class="file-link" download>
                        <i class="fas fa-download"></i> Download Structure File
                    </a>
                    <a href="structure-cache.json" class="file-link">
                        <i class="fas fa-database"></i> View Cache Data
                    </a>
                </div>
            </div>
            
            <div class="card">
                <h2><i class="fas fa-project-diagram"></i> Project Information</h2>
                <p><strong>Root Directory:</strong> {$this->getProjectPath()}</p>
                <p><strong>Max Depth:</strong> {$this->maxDepth} levels</p>
                <p><strong>Excluded Directories:</strong> " . implode(', ', $this->excludedDirs) . "</p>
                <p><strong>Next Regeneration:</strong> {$this->getNextRegenerationTime()}</p>
                <p><strong>Tool Version:</strong> {$this->developerInfo['version']}</p>
            </div>
            
            <div class="card">
                <h2><i class="fas fa-code"></i> Quick Preview</h2>
                <pre><code>// Sample structure preview
Style_Haus/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── ProductController.php
│   │   │   │   └── DashboardController.php
│   │   │   └── Api/
│   │   │       └── v1/
│   │   │           └── ProductApiController.php
│   │   └── Middleware/
│   │       └── AuthMiddleware.php
│   └── Models/
│       └── Entities/
│           └── Product.php
└── public/
    └── index.php</code></pre>
            </div>
            
            <div class="signature">
                <p>Generated by <a href="{$this->developerInfo['github']}" target="_blank">ProjectStructureGenerator v{$this->developerInfo['version']}</a></p>
                <p>© " . date('Y') . " {$this->developerInfo['company']} • Licensed under {$this->developerInfo['license']}</p>
                <p>
                    <a href="{$this->developerInfo['github']}" target="_blank"><i class="fab fa-github"></i> GitHub</a> • 
                    <a href="{$this->developerInfo['twitter']}" target="_blank"><i class="fab fa-twitter"></i> Twitter</a> • 
                    <a href="{$this->developerInfo['linkedin']}" target="_blank"><i class="fab fa-linkedin"></i> LinkedIn</a>
                </p>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-refresh the structure every 30 minutes
        setTimeout(() => {
            fetch(window.location.href + '?refresh=1')
                .then(response => response.text())
                .then(data => {
                    console.log('Structure cache refreshed');
                })
                .catch(error => console.error('Refresh failed:', error));
        }, 30 * 60 * 1000);
        
        // Update time every minute
        setInterval(() => {
            const timeElement = document.querySelector('.status');
            if (timeElement) {
                const now = new Date();
                timeElement.textContent = 'Last Updated: ' + now.toLocaleString();
            }
        }, 60000);
    </script>
</body>
</html>
HTML;
        file_put_contents($path . DIRECTORY_SEPARATOR . 'index.html', $indexContent);
        
        // Also create a simple redirect file
        $redirectContent = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="refresh" content="0; url=index.html">
</head>
<body>
    <p>Redirecting to structure viewer...</p>
</body>
</html>
HTML;
        file_put_contents($path . DIRECTORY_SEPARATOR . 'redirect.html', $redirectContent);
    }

    /**
     * Generates formatted directory structure with improved performance
     */
    private function generateStructure($rootDirectory = null, $maxDepth = null)
    {
        $rootDirectory = $rootDirectory ?: $this->rootDirectory;
        $maxDepth = $maxDepth ?: $this->maxDepth;

        if (!is_dir($rootDirectory)) {
            return "Error: Root directory not found: " . htmlspecialchars($rootDirectory) . PHP_EOL;
        }

        $structure = "";
        $stack = [['path' => $rootDirectory, 'level' => 0, 'is_last' => false]];
        $fileCount = 0;
        $dirCount = 0;
        $totalSize = 0;
        
        while (!empty($stack)) {
            $current = array_pop($stack);
            $directory = $current['path'];
            $level = $current['level'];
            $isLast = $current['is_last'];
            
            if ($level > $maxDepth) {
                $structure .= str_repeat("    ", $level - 1) . "└── [depth limit reached]" . PHP_EOL;
                continue;
            }
            
            $items = @scandir($directory);
            if ($items === false) {
                $structure .= str_repeat("    ", $level - 1) . "└── [error reading directory]" . PHP_EOL;
                continue;
            }
            
            $items = array_filter($items, function($item) {
                return !in_array($item, ['.', '..']) && !in_array($item, $this->excludedDirs);
            });
            
            // Sort items: directories first, then files, both alphabetically
            usort($items, function($a, $b) use ($directory) {
                $aPath = $directory . DIRECTORY_SEPARATOR . $a;
                $bPath = $directory . DIRECTORY_SEPARATOR . $b;
                $aIsDir = is_dir($aPath);
                $bIsDir = is_dir($bPath);
                
                if ($aIsDir && !$bIsDir) return -1;
                if (!$aIsDir && $bIsDir) return 1;
                return strcasecmp($a, $b);
            });
            
            $itemCount = count($items);
            $processed = 0;
            
            foreach ($items as $item) {
                $processed++;
                $fullPath = $directory . DIRECTORY_SEPARATOR . $item;
                $isLastItem = ($processed === $itemCount);
                
                // Create prefix for current level
                $prefix = "";
                for ($i = 0; $i < $level; $i++) {
                    if ($i === $level - 1) {
                        $prefix .= $isLastItem ? "└── " : "├── ";
                    } else {
                        $prefix .= "│   ";
                    }
                }
                
                if (is_dir($fullPath)) {
                    $dirCount++;
                    $structure .= $prefix . "📁 " . $item . "/" . PHP_EOL;
                    // Only push if we're not at max depth
                    if ($level < $maxDepth) {
                        array_push($stack, [
                            'path' => $fullPath, 
                            'level' => $level + 1, 
                            'is_last' => $isLastItem
                        ]);
                    }
                } else {
                    $fileCount++;
                    $fileSize = @filesize($fullPath);
                    $totalSize += $fileSize ?: 0;
                    
                    $extension = pathinfo($item, PATHINFO_EXTENSION);
                    $icon = $this->getFileIcon($extension);
                    
                    $sizeStr = $fileSize ? $this->formatFileSize($fileSize) : '?';
                    $structure .= $prefix . $icon . " " . $item . " (" . $sizeStr . ")" . PHP_EOL;
                }
            }
        }
        
        // Add summary
        $structure .= PHP_EOL . str_repeat("=", 80) . PHP_EOL;
        $structure .= "SUMMARY:" . PHP_EOL;
        $structure .= "  Directories: " . number_format($dirCount) . PHP_EOL;
        $structure .= "  Files: " . number_format($fileCount) . PHP_EOL;
        $structure .= "  Total Size: " . $this->formatFileSize($totalSize) . PHP_EOL;
        $structure .= "  Max Depth: " . $maxDepth . " levels" . PHP_EOL;
        $structure .= "  Excluded: " . implode(', ', $this->excludedDirs) . PHP_EOL;
        $structure .= str_repeat("=", 80) . PHP_EOL;
        
        return $structure;
    }

    /**
     * Get appropriate icon for file extension
     */
    private function getFileIcon($extension)
    {
        $icons = [
            'php' => '🐘',
            'js' => '📜',
            'css' => '🎨',
            'html' => '🌐',
            'json' => '📋',
            'md' => '📝',
            'txt' => '📄',
            'sql' => '🗃️',
            'jpg' => '🖼️', 'jpeg' => '🖼️', 'png' => '🖼️', 'gif' => '🖼️',
            'pdf' => '📕',
            'zip' => '📦', 'tar' => '📦', 'gz' => '📦',
            'xml' => '📊',
            'csv' => '📊',
            'log' => '📋',
        ];
        
        return $icons[strtolower($extension)] ?? '📄';
    }

    /**
     * Format file size in human-readable format
     */
    private function formatFileSize($bytes)
    {
        if ($bytes == 0) return "0 B";
        
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = floor(log($bytes, 1024));
        $size = round($bytes / pow(1024, $i), 2);
        
        return $size . ' ' . $units[$i];
    }

    /**
     * Checks if regeneration is needed based on cache
     */
    private function needsRegeneration()
    {
        if (!file_exists($this->outputFile)) {
            return true;
        }

        if (!file_exists($this->cacheFile)) {
            return true;
        }

        $cacheData = @json_decode(file_get_contents($this->cacheFile), true);
        if (!$cacheData || !isset($cacheData['last_generated'])) {
            return true;
        }

        $lastGenerated = $cacheData['last_generated'];
        return (time() - $lastGenerated) > $this->regenerationInterval;
    }

    /**
     * Updates the cache file with current generation time
     */
    private function updateCache($stats = [])
    {
        $cacheData = [
            'last_generated' => time(),
            'output_file' => basename($this->outputFile),
            'root_directory' => $this->rootDirectory,
            'next_regeneration' => time() + $this->regenerationInterval,
            'generated_by' => $this->developerInfo['name'],
            'version' => $this->developerInfo['version'],
            'stats' => $stats,
            'excluded_dirs' => $this->excludedDirs
        ];
        
        if (file_put_contents($this->cacheFile, json_encode($cacheData, JSON_PRETTY_PRINT)) === false) {
            error_log("Failed to write cache file: " . $this->cacheFile);
        }
    }

    /**
     * Generates the complete output with all metadata
     */
    public function generateUpdatedStructure()
    {
        // Check if regeneration is needed
        if (!$this->needsRegeneration() && file_exists($this->outputFile)) {
            return file_get_contents($this->outputFile);
        }

        // Generate header with all developer information
        $header = $this->generateHeader();
        $projectStructure = $this->generateStructure();
        
        // Generate footer with stats
        $footer = $this->generateFooter();
        
        // Combine everything
        $fullOutput = $header . $projectStructure . $footer;

        // Save to file
        if (file_put_contents($this->outputFile, $fullOutput) === false) {
            error_log("Failed to write output file: " . $this->outputFile);
            return "Error: Could not write to output file.";
        }
        
        // Update cache with stats
        $stats = [
            'file_size' => filesize($this->outputFile),
            'generated_at' => date('Y-m-d H:i:s'),
            'lines' => substr_count($fullOutput, PHP_EOL)
        ];
        $this->updateCache($stats);

        return $fullOutput;
    }

    /**
     * Generates the formatted header with all metadata
     */
    private function generateHeader()
    {
        $header = <<<HEADER
╔══════════════════════════════════════════════════════════════════════════════╗
║                     PROJECT STRUCTURE GENERATOR v{$this->developerInfo['version']}                    ║
╠══════════════════════════════════════════════════════════════════════════════╣
║ Created by {$this->developerInfo['company']} ({$this->developerInfo['portfolio']})                    ║
║ Licensed under {$this->developerInfo['license']}                                                      ║
╠══════════════════════════════════════════════════════════════════════════════╣
║ DEVELOPER INFORMATION:                                                        ║
║   • Name:        {$this->developerInfo['name']}                                                ║
║   • School:      {$this->developerInfo['school']}                                           ║
║   • Email:       {$this->developerInfo['email']}                                    ║
║                                                                              ║
║ SOCIAL MEDIA:                                                                ║
║   • GitHub:      {$this->developerInfo['github']}                                ║
║   • Twitter:     {$this->developerInfo['twitter']}                               ║
║   • LinkedIn:    {$this->developerInfo['linkedin']}                               ║
╠══════════════════════════════════════════════════════════════════════════════╣
║ PROJECT INFORMATION:                                                          ║
║   • Generated:   {$this->getCurrentTimestamp()}                                          ║
║   • Next Auto:   {$this->getNextRegenerationTime()}                                      ║
║   • Project:     {$this->getProjectPath()}                                              ║
║   • Max Depth:   {$this->maxDepth} levels                                                        ║
╠══════════════════════════════════════════════════════════════════════════════╣
║ LEGEND:                                                                       ║
║   📁 = Directory    📄 = File    🐘 = PHP    📜 = JS    🎨 = CSS    🌐 = HTML  ║
╚══════════════════════════════════════════════════════════════════════════════╝


HEADER;

        return $header;
    }

    /**
     * Generates footer with generation details
     */
    private function generateFooter()
    {
        return <<<FOOTER

╔══════════════════════════════════════════════════════════════════════════════╗
║                              GENERATION DETAILS                               ║
╠══════════════════════════════════════════════════════════════════════════════╣
║ This file was automatically generated by ProjectStructureGenerator.          ║
║                                                                              ║
║ Configuration:                                                               ║
║   • Auto-regeneration: Every 4 hours                                         ║
║   • Excluded directories: " . implode(', ', $this->excludedDirs) . "                  ║
║   • Output file: {$this->outputFile}                                         ║
║   • Cache file: {$this->cacheFile}                                           ║
║                                                                              ║
║ To manually regenerate:                                                      ║
║   1. Delete the cache file ({$this->cacheFile})                              ║
║   2. Delete the output file ({$this->outputFile})                            ║
║   3. Reload this page or run the generator script                            ║
║                                                                              ║
║ For issues or contributions, visit:                                          ║
║   {$this->developerInfo['github']}                                           ║
╚══════════════════════════════════════════════════════════════════════════════╝

⚠️  IMPORTANT: This is an auto-generated file. Manual edits will be overwritten!
📝 Note: Excluded directories are not scanned to improve performance and relevance.


FOOTER;
    }

    private function getCurrentTimestamp()
    {
        return date('Y-m-d H:i:s T');
    }

    private function getNextRegenerationTime()
    {
        return date('Y-m-d H:i:s T', time() + $this->regenerationInterval);
    }

    private function getProjectPath()
    {
        return $this->rootDirectory;
    }

    /**
     * Gets the complete signature with all metadata
     */
    public function getSignature()
    {
        return $this->generateHeader();
    }

    /**
     * Force regeneration regardless of cache
     */
    public function forceRegenerate()
    {
        if (file_exists($this->cacheFile)) {
            unlink($this->cacheFile);
        }
        return $this->generateUpdatedStructure();
    }

    /**
     * Get statistics about the generated structure
     */
    public function getStatistics()
    {
        if (!file_exists($this->outputFile)) {
            return ['error' => 'Output file not generated yet'];
        }

        $content = file_get_contents($this->outputFile);
        $lines = explode(PHP_EOL, $content);
        
        $stats = [
            'total_lines' => count($lines),
            'file_size' => filesize($this->outputFile),
            'last_modified' => filemtime($this->outputFile),
            'cache_exists' => file_exists($this->cacheFile),
            'output_file' => $this->outputFile
        ];

        if (file_exists($this->cacheFile)) {
            $stats['cache_data'] = json_decode(file_get_contents($this->cacheFile), true);
        }

        return $stats;
    }
}

// Only instantiate and run if this file is executed directly
if (PHP_SAPI === 'cli' && basename(__FILE__) === 'ProjectStructureGenerator.php') {
    $generator = new ProjectStructureGenerator();
    
    if (in_array('--force', $argv) || in_array('-f', $argv)) {
        echo "Forcing regeneration...\n";
        $structure = $generator->forceRegenerate();
    } else {
        $structure = $generator->generateUpdatedStructure();
    }
    
    echo $generator->getSignature();
    echo "Project structure generated/updated.\n";
    echo "Output file: " . $generator->getProjectPath() . "\n";
    
    $stats = $generator->getStatistics();
    echo "Statistics: " . json_encode($stats, JSON_PRETTY_PRINT) . "\n";
}

// If included in a web context, it will be instantiated when called
```

## 3. Create a simple bootstrap file to use the generator:

```php
// private/bootstrap.php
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
```

## 4. Create an auto-run script (cron job or scheduled task):

```php
// private/run_generator.php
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
```

## 5. For your public/index.php, add a section to view the structure:

Add this to your index.php (after the try-catch block):

```php
// Optional: Add a route to view the project structure
if (isset($_GET['view_structure']) && $_GET['view_structure'] === '1') {
    if (file_exists(__DIR__ . '/../private/ProjectStructureGenerator.php')) {
        require_once __DIR__ . '/../private/ProjectStructureGenerator.php';
        require_once __DIR__ . '/../private/AppConfig.php';
        
        $generator = new ProjectStructureGenerator();
        $structure = $generator->generateUpdatedStructure();
        
        header('Content-Type: text/plain; charset=utf-8');
        echo $structure;
        exit;
    }
}
```

## Key improvements made:

1. **Fixed configuration handling**: Added AppConfig class for better configuration management
2. **Improved directory scanning**: Better sorting (directories first, then files)
3. **Enhanced visual output**: Added icons for different file types
4. **Added statistics**: File counts, directory counts, total size
5. **Better error handling**: More robust error checking and logging
6. **Added force regeneration**: CLI option to force regeneration
7. **Improved HTML interface**: Better looking web interface
8. **Added file size display**: Shows size next to files
9. **Better CLI support**: Command-line arguments