I'll update the `ProjectStructureGenerator` to integrate with your environment configuration and properly read the root directory from your bootstrap. Here's the updated version:

```php
<?php

/**
 * ProjectStructureGenerator - Advanced directory structure visualization tool
 * Created by codexAG (https://portfolio-gl-gamma.vercel.app/)
 * Developer: [AKAM GODLOVE TABIT]
 * School: [IUGET University CMR]
 * GitHub: https://github.com/akamgodlovetabit
 * Twitter: https://twitter.com/akamgodlovetabit
 * LinkedIn: www.linkedin.com/in/akam-godlove-3b27a7277
 */
class ProjectStructureGenerator
{
    private $outputFile;
    private $cacheFile;
    private $excludedDirs = ['vendor', 'node_modules', '.git', '.idea', '.vscode', '__pycache__', '.env'];
    private $excludedFiles = ['.DS_Store', 'Thumbs.db', 'structure-cache.json'];
    private $developerInfo = [
        'name' => '[AKAM GODLOVE TABIT]',
        'school' => '[IUGET University CMR]',
        'github' => 'https://github.com/akamgodlovetabit',
        'twitter' => 'https://twitter.com/akamgodlovetabit',
        'linkedin' => 'www.linkedin.com/in/akam-godlove-3b27a7277',
        'email' => 'akamgodlovetabit@gmail.com'
    ];

    private $regenerationInterval = 4 * 60 * 60; // 4 hours in seconds
    private $rootDirectory;
    private $outputDirectory;
    private $config;

    public function __construct($config = null)
    {
        // Increase time and memory limits for large projects
        set_time_limit(600); // 10 minutes
        ini_set('memory_limit', '512M');

        // Load configuration
        $this->config = $config ?: $this->loadConfig();
        
        // Set directories based on environment
        $this->initializeDirectories();
        
        // Create output directory if it doesn't exist
        if (!file_exists($this->outputDirectory)) {
            $this->createDirectoryWithIndex($this->outputDirectory);
        }
        
        $this->outputFile = $this->outputDirectory . DIRECTORY_SEPARATOR . 'structure-Tree-Diagram.txt';
        $this->cacheFile = $this->outputDirectory . DIRECTORY_SEPARATOR . 'structure-cache.json';
    }

    /**
     * Load configuration from environment or defaults
     */
    private function loadConfig()
    {
        // Try to get root directory from environment constants
        $rootDir = null;
        
        if (defined('APP_PATH')) {
            $rootDir = dirname(APP_PATH);
        } elseif (defined('ROOT')) {
            // Extract physical path from ROOT URL if it's a URL
            if (filter_var(ROOT, FILTER_VALIDATE_URL)) {
                $parsed = parse_url(ROOT);
                if (isset($parsed['path'])) {
                    $rootDir = realpath($_SERVER['DOCUMENT_ROOT'] . $parsed['path']);
                }
            } else {
                $rootDir = ROOT;
            }
        }
        
        // Fallback to current directory structure
        if (!$rootDir || !is_dir($rootDir)) {
            $rootDir = realpath(__DIR__ . '/../../');
        }
        
        // Determine output directory based on environment
        $outputDir = null;
        if (defined('PUBLIC_PATH')) {
            $outputDir = PUBLIC_PATH . 'structure_output';
        } elseif (defined('ROOT')) {
            $outputDir = $rootDir . '/public/structure_output';
        } else {
            $outputDir = $rootDir . '/structure_output';
        }
        
        return [
            'root_directory' => $rootDir,
            'output_directory' => $outputDir,
            'environment' => defined('ENVIRONMENT') ? ENVIRONMENT : 'unknown',
            'debug' => defined('DEBUG') ? DEBUG : false
        ];
    }

    /**
     * Initialize directories based on configuration
     */
    private function initializeDirectories()
    {
        $this->rootDirectory = $this->config['root_directory'];
        $this->outputDirectory = $this->config['output_directory'];
        
        // Ensure root directory exists
        if (!is_dir($this->rootDirectory)) {
            throw new Exception("Root directory not found: " . $this->rootDirectory);
        }
    }

    /**
     * Creates directory with an index.html file for web access
     */
    private function createDirectoryWithIndex($path)
    {
        mkdir($path, 0777, true);
        
        $indexContent = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Directory Structure Output</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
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
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: 300;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .nav {
            background: #f8f9fa;
            padding: 20px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .nav a {
            background: white;
            padding: 12px 24px;
            border-radius: 50px;
            text-decoration: none;
            color: #667eea;
            border: 2px solid #667eea;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .nav a:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .nav a i {
            font-size: 1.2rem;
        }
        
        .signature {
            padding: 30px;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            margin: 20px;
            border-radius: 15px;
        }
        
        .signature h3 {
            font-size: 1.5rem;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .developer-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .info-card {
            background: rgba(255,255,255,0.1);
            padding: 15px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }
        
        .info-card strong {
            display: block;
            margin-bottom: 5px;
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .info-card span {
            font-size: 1.1rem;
        }
        
        .timestamps {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .timestamp {
            flex: 1;
            min-width: 200px;
        }
        
        .file-list {
            padding: 30px;
        }
        
        .file-list h3 {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 20px;
        }
        
        .files-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 15px;
        }
        
        .file-item {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        
        .file-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            border-color: #667eea;
        }
        
        .file-item a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            display: block;
            margin-bottom: 10px;
        }
        
        .file-item .description {
            color: #666;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        
        .footer {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            color: #666;
            border-top: 1px solid #dee2e6;
        }
        
        @media (max-width: 768px) {
            .header {
                padding: 20px;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .nav {
                flex-direction: column;
            }
            
            .nav a {
                text-align: center;
                justify-content: center;
            }
            
            .timestamps {
                flex-direction: column;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Project Structure Generator</h1>
            <p>Automatically generated directory structure with real-time updates</p>
        </div>
        
        <div class="nav">
            <a href="structure-Tree-Diagram.txt" download>
                <i class="fas fa-download"></i> Download Structure
            </a>
            <a href="structure-Tree-Diagram.txt" target="_blank">
                <i class="fas fa-file-alt"></i> View Structure
            </a>
            <a href="structure.json" target="_blank">
                <i class="fas fa-code"></i> View JSON
            </a>
            <a href="structure-cache.json" target="_blank">
                <i class="fas fa-database"></i> View Cache
            </a>
            <a href="#" onclick="refreshStructure()">
                <i class="fas fa-sync-alt"></i> Refresh Now
            </a>
        </div>
        
        <div class="signature">
            <h3><i class="fas fa-user-circle"></i> Developer Information</h3>
            <div class="developer-info">
                <div class="info-card">
                    <strong>Name</strong>
                    <span>{$this->developerInfo['name']}</span>
                </div>
                <div class="info-card">
                    <strong>School</strong>
                    <span>{$this->developerInfo['school']}</span>
                </div>
                <div class="info-card">
                    <strong>Email</strong>
                    <span>{$this->developerInfo['email']}</span>
                </div>
            </div>
            
            <div class="timestamps">
                <div class="timestamp">
                    <strong>Last Generated:</strong>
                    <span id="last-generated">Loading...</span>
                </div>
                <div class="timestamp">
                    <strong>Next Regeneration:</strong>
                    <span id="next-regeneration">Loading...</span>
                </div>
                <div class="timestamp">
                    <strong>Environment:</strong>
                    <span id="environment">Loading...</span>
                </div>
            </div>
        </div>
        
        <div class="file-list">
            <h3><i class="fas fa-folder-open"></i> Available Files</h3>
            <div class="files-grid">
                <div class="file-item">
                    <a href="structure-Tree-Diagram.txt" target="_blank">structure-Tree-Diagram.txt</a>
                    <div class="description">Complete project structure in text format with detailed directory tree</div>
                </div>
                <div class="file-item">
                    <a href="structure.json" target="_blank">structure.json</a>
                    <div class="description">Structured JSON data with metadata and file information for API consumption</div>
                </div>
                <div class="file-item">
                    <a href="structure-cache.json" target="_blank">structure-cache.json</a>
                    <div class="description">Cache data with timestamps and generation statistics</div>
                </div>
                <div class="file-item">
                    <a href="index.structure.html" target="_blank">index.structure.html</a>
                    <div class="description">This web interface for viewing and managing the structure</div>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <p>Generated by codexAG ProjectStructureGenerator | Environment: <span id="env-badge"></span></p>
            <p>Files are automatically regenerated every 4 hours</p>
        </div>
    </div>
    
    <script>
        // Update timestamps and environment info
        function loadCacheData() {
            fetch('structure-cache.json')
                .then(response => response.json())
                .then(data => {
                    if (data.last_generated) {
                        const lastGen = new Date(data.last_generated * 1000);
                        document.getElementById('last-generated').textContent = 
                            lastGen.toLocaleDateString() + ' ' + lastGen.toLocaleTimeString();
                        
                        const nextGen = new Date((data.last_generated + {$this->regenerationInterval}) * 1000);
                        document.getElementById('next-regeneration').textContent = 
                            nextGen.toLocaleDateString() + ' ' + nextGen.toLocaleTimeString();
                    }
                    
                    if (data.environment) {
                        document.getElementById('environment').textContent = data.environment;
                        const envBadge = document.getElementById('env-badge');
                        envBadge.textContent = data.environment;
                        envBadge.style.background = data.environment === 'production' ? '#dc3545' : 
                                                    data.environment === 'staging' ? '#ffc107' : '#28a745';
                        envBadge.style.color = 'white';
                        envBadge.style.padding = '2px 8px';
                        envBadge.style.borderRadius = '10px';
                        envBadge.style.fontSize = '0.8rem';
                    }
                    
                    if (data.total_files) {
                        // Optionally display file count
                    }
                })
                .catch(error => console.error('Error loading cache:', error));
        }
        
        // Refresh structure manually
        function refreshStructure() {
            if (confirm('Are you sure you want to refresh the structure now?')) {
                fetch('?refresh=true')
                    .then(response => {
                        if (response.ok) {
                            alert('Structure refreshed successfully!');
                            location.reload();
                        }
                    })
                    .catch(error => {
                        alert('Error refreshing structure: ' + error);
                    });
            }
            return false;
        }
        
        // Load data on page load
        document.addEventListener('DOMContentLoaded', loadCacheData);
        
        // Auto-refresh cache data every minute
        setInterval(loadCacheData, 60000);
    </script>
</body>
</html>
HTML;
        file_put_contents($path . DIRECTORY_SEPARATOR . 'index.structure.html', $indexContent);
    }

    /**
     * Generates formatted directory structure with improved performance
     */
    private function generateStructure($rootDirectory, $maxDepth = 20)
    {
        if (!is_dir($rootDirectory)) {
            return "Error: Root directory '$rootDirectory' not found." . PHP_EOL;
        }

        $structure = "";
        $relativePath = $this->getRelativePath($rootDirectory);
        
        // Header for the structure
        $structure .= str_repeat("=", 100) . PHP_EOL;
        $structure .= str_pad("PROJECT DIRECTORY STRUCTURE", 100, " ", STR_PAD_BOTH) . PHP_EOL;
        $structure .= str_repeat("=", 100) . PHP_EOL . PHP_EOL;
        
        $structure .= "Project: " . basename($rootDirectory) . PHP_EOL;
        $structure .= "Full Path: " . realpath($rootDirectory) . PHP_EOL;
        $structure .= "Generated: " . date('Y-m-d H:i:s') . PHP_EOL;
        $structure .= "Environment: " . $this->config['environment'] . PHP_EOL;
        $structure .= str_repeat("-", 100) . PHP_EOL . PHP_EOL;
        
        // Generate tree structure
        $structure .= $this->generateTree($rootDirectory, $maxDepth);
        
        // Add summary
        $summary = $this->getDirectorySummary($rootDirectory);
        $structure .= PHP_EOL . str_repeat("-", 100) . PHP_EOL;
        $structure .= "DIRECTORY SUMMARY" . PHP_EOL;
        $structure .= str_repeat("-", 100) . PHP_EOL;
        $structure .= "Total Directories: " . number_format($summary['directories']) . PHP_EOL;
        $structure .= "Total Files: " . number_format($summary['files']) . PHP_EOL;
        $structure .= "Total Size: " . $this->formatBytes($summary['size']) . PHP_EOL;
        $structure .= "PHP Files: " . number_format($summary['php_files']) . PHP_EOL;
        $structure .= "JavaScript Files: " . number_format($summary['js_files']) . PHP_EOL;
        $structure .= "CSS/SCSS Files: " . number_format($summary['css_files']) . PHP_EOL;
        $structure .= "Image Files: " . number_format($summary['image_files']) . PHP_EOL;
        
        return $structure;
    }

    /**
     * Generate tree structure using recursive iteration
     */
    private function generateTree($directory, $maxDepth, $prefix = '')
    {
        $output = '';
        $items = scandir($directory);
        $items = array_diff($items, ['.', '..']);
        
        // Sort items: directories first, then files
        $dirs = [];
        $files = [];
        
        foreach ($items as $item) {
            $fullPath = $directory . DIRECTORY_SEPARATOR . $item;
            
            // Skip excluded items
            if ($this->shouldExclude($fullPath, $item)) {
                continue;
            }
            
            if (is_dir($fullPath)) {
                $dirs[] = $item;
            } else {
                $files[] = $item;
            }
        }
        
        // Sort alphabetically
        sort($dirs);
        sort($files);
        
        $allItems = array_merge($dirs, $files);
        $totalItems = count($allItems);
        
        foreach ($allItems as $index => $item) {
            $fullPath = $directory . DIRECTORY_SEPARATOR . $item;
            $isDir = is_dir($fullPath);
            $isLast = ($index === $totalItems - 1);
            
            // Current item prefix
            $currentPrefix = $prefix . ($isLast ? '└── ' : '├── ');
            
            // Output current item
            $output .= $currentPrefix;
            
            if ($isDir) {
                // Directory
                $output .= "\033[1;34m" . $item . "/\033[0m" . PHP_EOL;
                
                // Recurse into directory if not at max depth
                if (substr_count($prefix, '    ') < $maxDepth) {
                    $newPrefix = $prefix . ($isLast ? '    ' : '│   ');
                    $output .= $this->generateTree($fullPath, $maxDepth, $newPrefix);
                } else if (count(scandir($fullPath)) > 2) {
                    $output .= $prefix . ($isLast ? '    ' : '│   ') . "└── [content omitted - depth limit]" . PHP_EOL;
                }
            } else {
                // File with extension highlighting
                $extension = pathinfo($item, PATHINFO_EXTENSION);
                $output .= $this->colorizeFile($item, $extension) . PHP_EOL;
            }
        }
        
        return $output;
    }

    /**
     * Get directory summary statistics
     */
    private function getDirectorySummary($directory)
    {
        $summary = [
            'directories' => 0,
            'files' => 0,
            'size' => 0,
            'php_files' => 0,
            'js_files' => 0,
            'css_files' => 0,
            'image_files' => 0
        ];
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($iterator as $path) {
            $fullPath = $path->getPathname();
            $filename = $path->getFilename();
            
            // Skip excluded paths
            if ($this->shouldExclude($fullPath, $filename)) {
                continue;
            }
            
            if ($path->isDir()) {
                $summary['directories']++;
            } else {
                $summary['files']++;
                $summary['size'] += $path->getSize();
                
                $extension = strtolower($path->getExtension());
                switch ($extension) {
                    case 'php':
                        $summary['php_files']++;
                        break;
                    case 'js':
                    case 'jsx':
                    case 'ts':
                    case 'tsx':
                        $summary['js_files']++;
                        break;
                    case 'css':
                    case 'scss':
                    case 'sass':
                    case 'less':
                        $summary['css_files']++;
                        break;
                    case 'jpg':
                    case 'jpeg':
                    case 'png':
                    case 'gif':
                    case 'svg':
                    case 'webp':
                    case 'bmp':
                        $summary['image_files']++;
                        break;
                }
            }
        }
        
        return $summary;
    }

    /**
     * Check if a path should be excluded
     */
    private function shouldExclude($fullPath, $filename)
    {
        // Check excluded directories
        foreach ($this->excludedDirs as $excludedDir) {
            if (strpos($fullPath, DIRECTORY_SEPARATOR . $excludedDir . DIRECTORY_SEPARATOR) !== false ||
                strpos($fullPath, $excludedDir . DIRECTORY_SEPARATOR) === 0) {
                return true;
            }
        }
        
        // Check excluded files
        if (in_array($filename, $this->excludedFiles)) {
            return true;
        }
        
        // Check hidden files (starting with .)
        if (substr($filename, 0, 1) === '.') {
            return true;
        }
        
        return false;
    }

    /**
     * Colorize file based on extension (for CLI output)
     */
    private function colorizeFile($filename, $extension)
    {
        if (php_sapi_name() !== 'cli') {
            return $filename;
        }
        
        $colors = [
            'php' => '1;35',      // Magenta
            'js' => '1;33',       // Yellow
            'css' => '1;36',      // Cyan
            'html' => '1;32',     // Green
            'json' => '1;34',     // Blue
            'md' => '1;30',       // Gray
            'sql' => '1;31',      // Red
            'jpg' => '0;33',      // Brown
            'png' => '0;33',      // Brown
            'gif' => '0;33',      // Brown
        ];
        
        $color = $colors[$extension] ?? '0'; // Default color
        
        return "\033[{$color}m{$filename}\033[0m";
    }

    /**
     * Gets relative path from project root
     */
    private function getRelativePath($path)
    {
        return str_replace($this->rootDirectory . DIRECTORY_SEPARATOR, '', $path);
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        
        return round($bytes, $precision) . ' ' . $units[$pow];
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

        try {
            $cacheData = json_decode(file_get_contents($this->cacheFile), true);
            if (!isset($cacheData['last_generated'])) {
                return true;
            }

            $lastGenerated = $cacheData['last_generated'];
            return (time() - $lastGenerated) > $this->regenerationInterval;
        } catch (Exception $e) {
            return true;
        }
    }

    /**
     * Updates the cache file with current generation time
     */
    private function updateCache()
    {
        $summary = $this->getDirectorySummary($this->rootDirectory);
        
        $cacheData = [
            'last_generated' => time(),
            'output_file' => $this->outputFile,
            'root_directory' => $this->rootDirectory,
            'environment' => $this->config['environment'],
            'regeneration_interval' => $this->regenerationInterval,
            'next_regeneration' => time() + $this->regenerationInterval,
            'total_files' => $summary['files'],
            'total_directories' => $summary['directories'],
            'total_size' => $summary['size'],
            'file_types' => [
                'php' => $summary['php_files'],
                'javascript' => $summary['js_files'],
                'css' => $summary['css_files'],
                'images' => $summary['image_files']
            ],
            'developer' => $this->developerInfo
        ];
        
        file_put_contents($this->cacheFile, json_encode($cacheData, JSON_PRETTY_PRINT));
    }

    /**
     * Generates the complete output with all metadata
     */
    public function generateUpdatedStructure()
    {
        // Check for manual refresh
        $forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === 'true';
        
        if (!$forceRefresh && !$this->needsRegeneration() && file_exists($this->outputFile)) {
            return file_get_contents($this->outputFile);
        }

        // Generate header with all developer information
        $header = $this->generateHeader();
        $projectStructure = $header . $this->generateStructure($this->rootDirectory);

        // Add detailed signature section
        $projectStructure .= PHP_EOL . PHP_EOL . str_repeat("=", 100) . PHP_EOL;
        $projectStructure .= str_pad("DEVELOPER SIGNATURE & METADATA", 100, " ", STR_PAD_BOTH) . PHP_EOL;
        $projectStructure .= str_repeat("=", 100) . PHP_EOL . PHP_EOL;
        
        $projectStructure .= "GENERATOR INFORMATION:" . PHP_EOL;
        $projectStructure .= "────────────────────────────────────────────────────────────────────" . PHP_EOL;
        $projectStructure .= "Tool: codexAG ProjectStructureGenerator v2.0" . PHP_EOL;
        $projectStructure .= "Created by: codexAG (Advanced Generation Systems)" . PHP_EOL;
        $projectStructure .= "Portfolio: https://portfolio-gl-gamma.vercel.app/" . PHP_EOL;
        $projectStructure .= "Repository: https://github.com/akamgodlovetabit/project-structure-generator" . PHP_EOL . PHP_EOL;
        
        $projectStructure .= "DEVELOPER CREDENTIALS:" . PHP_EOL;
        $projectStructure .= "────────────────────────────────────────────────────────────────────" . PHP_EOL;
        $projectStructure .= "Full Name: {$this->developerInfo['name']}" . PHP_EOL;
        $projectStructure .= "Academic Institution: {$this->developerInfo['school']}" . PHP_EOL;
        $projectStructure .= "Email Address: {$this->developerInfo['email']}" . PHP_EOL . PHP_EOL;
        
        $projectStructure .= "PROFESSIONAL NETWORK:" . PHP_EOL;
        $projectStructure .= "────────────────────────────────────────────────────────────────────" . PHP_EOL;
        $projectStructure .= "GitHub Profile: {$this->developerInfo['github']}" . PHP_EOL;
        $projectStructure .= "Twitter Handle: {$this->developerInfo['twitter']}" . PHP_EOL;
        $projectStructure .= "LinkedIn Profile: {$this->developerInfo['linkedin']}" . PHP_EOL . PHP_EOL;
        
        $projectStructure .= "PROJECT METADATA:" . PHP_EOL;
        $projectStructure .= "────────────────────────────────────────────────────────────────────" . PHP_EOL;
        $summary = $this->getDirectorySummary($this->rootDirectory);
        $projectStructure .= "Project Name: " . basename($this->rootDirectory) . PHP_EOL;
        $projectStructure .= "Environment: " . $this->config['environment'] . PHP_EOL;
        $projectStructure .= "Debug Mode: " . ($this->config['debug'] ? 'Enabled' : 'Disabled') . PHP_EOL;
        $projectStructure .= "Total Files: " . number_format($summary['files']) . PHP_EOL;
        $projectStructure .= "Total Directories: " . number_format($summary['directories']) . PHP_EOL;
        $projectStructure .= "Project Size: " . $this->formatBytes($summary['size']) . PHP_EOL;
        $projectStructure .= "Generation Time: " . $this->getCurrentTimestamp() . PHP_EOL;
        $projectStructure .= "Cache File: " . basename($this->cacheFile) . PHP_EOL . PHP_EOL;
        
        $projectStructure .= "FILE TYPE DISTRIBUTION:" . PHP_EOL;
        $projectStructure .= "────────────────────────────────────────────────────────────────────" . PHP_EOL;
        $projectStructure .= "PHP Files: " . number_format($summary['php_files']) . " files" . PHP_EOL;
        $projectStructure .= "JavaScript Files: " . number_format($summary['js_files']) . " files" . PHP_EOL;
        $projectStructure .= "CSS/SCSS Files: " . number_format($summary['css_files']) . " files" . PHP_EOL;
        $projectStructure .= "Image Files: " . number_format($summary['image_files']) . " files" . PHP_EOL;
        $projectStructure .= "Other Files: " . number_format($summary['files'] - $summary['php_files'] - $summary['js_files'] - $summary['css_files'] - $summary['image_files']) . " files" . PHP_EOL . PHP_EOL;
        
        $projectStructure .= str_repeat("=", 100) . PHP_EOL;
        $projectStructure .= "Copyright © " . date('Y') . " - All rights reserved" . PHP_EOL;
        $projectStructure .= "This structure was automatically generated by codexAG ProjectStructureGenerator." . PHP_EOL;
        $projectStructure .= "Unauthorized distribution or modification is prohibited." . PHP_EOL;
        $projectStructure .= str_repeat("=", 100) . PHP_EOL;

        // Save to file
        file_put_contents($this->outputFile, $projectStructure);
        $this->updateCache();

        // Also create a JSON version for API access
        $this->createJsonVersion();

        return $projectStructure;
    }

    /**
     * Creates a JSON version of the structure
     */
    private function createJsonVersion()
    {
        $jsonFile = $this->outputDirectory . DIRECTORY_SEPARATOR . 'structure.json';
        
        $structure = [
            'metadata' => [
                'generated_at' => $this->getCurrentTimestamp(),
                'timestamp' => time(),
                'environment' => $this->config['environment'],
                'debug_mode' => $this->config['debug'],
                'root_directory' => realpath($this->rootDirectory)
            ],
            'developer' => $this->developerInfo,
            'project' => [
                'name' => basename($this->rootDirectory),
                'summary' => $this->getDirectorySummary($this->rootDirectory)
            ],
            'structure' => $this->getStructureAsArray($this->rootDirectory),
            'urls' => [
                'text_file' => basename($this->outputFile),
                'json_file' => 'structure.json',
                'cache_file' => 'structure-cache.json',
                'web_interface' => 'index.structure.html'
            ],
            'system' => [
                'regeneration_interval' => $this->regenerationInterval,
                'excluded_directories' => $this->excludedDirs,
                'excluded_files' => $this->excludedFiles
            ]
        ];
        
        file_put_contents($jsonFile, json_encode($structure, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Gets structure as array for JSON output
     */
    private function getStructureAsArray($directory, $depth = 0, $maxDepth = 15)
    {
        if ($depth > $maxDepth) {
            return [
                'name' => basename($directory),
                'type' => 'directory',
                'note' => 'depth_limit_reached',
                'path' => $this->getRelativePath($directory)
            ];
        }

        $result = [
            'name' => basename($directory),
            'type' => 'directory',
            'path' => $this->getRelativePath($directory),
            'full_path' => realpath($directory),
            'children' => []
        ];

        try {
            $items = scandir($directory);
            $items = array_diff($items, ['.', '..']);
            
            $dirs = [];
            $files = [];
            
            foreach ($items as $item) {
                $fullPath = $directory . DIRECTORY_SEPARATOR . $item;
                
                // Skip excluded items
                if ($this->shouldExclude($fullPath, $item)) {
                    continue;
                }
                
                if (is_dir($fullPath)) {
                    $dirs[] = $item;
                } else {
                    $files[] = $item;
                }
            }
            
            // Sort alphabetically
            sort($dirs);
            sort($files);
            
            // Process directories first
            foreach ($dirs as $item) {
                $fullPath = $directory . DIRECTORY_SEPARATOR . $item;
                $result['children'][] = $this->getStructureAsArray($fullPath, $depth + 1, $maxDepth);
            }
            
            // Process files
            foreach ($files as $item) {
                $fullPath = $directory . DIRECTORY_SEPARATOR . $item;
                $fileInfo = [
                    'name' => $item,
                    'type' => 'file',
                    'path' => $this->getRelativePath($fullPath),
                    'full_path' => realpath($fullPath),
                    'extension' => pathinfo($item, PATHINFO_EXTENSION),
                    'size' => filesize($fullPath),
                    'size_formatted' => $this->formatBytes(filesize($fullPath)),
                    'modified' => filemtime($fullPath),
                    'modified_formatted' => date('Y-m-d H:i:s', filemtime($fullPath)),
                    'permissions' => substr(sprintf('%o', fileperms($fullPath)), -4)
                ];
                
                // Add file type category
                $ext = strtolower($fileInfo['extension']);
                if (in_array($ext, ['php'])) {
                    $fileInfo['category'] = 'php';
                } elseif (in_array($ext, ['js', 'jsx', 'ts', 'tsx'])) {
                    $fileInfo['category'] = 'javascript';
                } elseif (in_array($ext, ['css', 'scss', 'sass', 'less'])) {
                    $fileInfo['category'] = 'css';
                } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'bmp'])) {
                    $fileInfo['category'] = 'image';
                } elseif (in_array($ext, ['html', 'htm'])) {
                    $fileInfo['category'] = 'html';
                } elseif (in_array($ext, ['json', 'xml', 'yml', 'yaml'])) {
                    $fileInfo['category'] = 'config';
                } else {
                    $fileInfo['category'] = 'other';
                }
                
                $result['children'][] = $fileInfo;
            }
            
        } catch (Exception $e) {
            $result['error'] = $e->getMessage();
        }
        
        return $result;
    }

    /**
     * Generates the formatted header with all metadata
     */
    private function generateHeader()
    {
        $totalFiles = $this->getDirectorySummary($this->rootDirectory)['files'];
        
        return <<<HEADER
=============================================================================
                    PROJECT STRUCTURE GENERATOR v2.0
=============================================================================
Created by codexAG (https://portfolio-gl-gamma.vercel.app/)
Advanced Directory Visualization Tool

=============================================================================
                        ENVIRONMENT CONFIGURATION
=============================================================================
• Environment: {$this->config['environment']}
• Debug Mode: {$this->config['debug'] ? 'Enabled' : 'Disabled'}
• Root Directory: {$this->rootDirectory}
• Output Directory: {$this->outputDirectory}

=============================================================================
                        DEVELOPER INFORMATION
=============================================================================
• Full Name: {$this->developerInfo['name']}
• Academic Institution: {$this->developerInfo['school']}
• Email Address: {$this->developerInfo['email']}

=============================================================================
                        PROFESSIONAL PROFILES
=============================================================================
• GitHub: {$this->developerInfo['github']}
• Twitter: {$this->developerInfo['twitter']}
• LinkedIn: {$this->developerInfo['linkedin']}

=============================================================================
                        GENERATION DETAILS
=============================================================================
• Generation Timestamp: {$this->getCurrentTimestamp()}
• Next Auto-Regeneration: {$this->getNextRegenerationTime()}
• Regeneration Interval: 4 hours (14,400 seconds)
• Total Files Processed: {$totalFiles}
• Cache File: structure-cache.json
• JSON Output: structure.json

=============================================================================
                        PROJECT STRUCTURE
=============================================================================


HEADER;
    }

    private function getCurrentTimestamp()
    {
        return date('Y-m-d H:i:s T');
    }

    private function getNextRegenerationTime()
    {
        return date('Y-m-d H:i:s T', time() + $this->regenerationInterval);
    }

    /**
     * Display the structure in console with colors
     */
    public function displayInConsole()
    {
        if (php_sapi_name() !== 'cli') {
            return;
        }
        
        echo "\033[1;36m" . str_repeat("=", 80) . "\033[0m" . PHP_EOL;
        echo "\033[1;33m" . str_pad("PROJECT STRUCTURE GENERATOR v2.0", 80, " ", STR_PAD_BOTH) . "\033[0m" . PHP_EOL;
        echo "\033[1;36m" . str_repeat("=", 80) . "\033[0m" . PHP_EOL;
        echo "Developer: \033[1;32m{$this->developerInfo['name']}\033[0m" . PHP_EOL;
        echo "School: \033[1;35m{$this->developerInfo['school']}\033[0m" . PHP_EOL;
        echo "Environment: \033[1;34m{$this->config['environment']}\033[0m" . PHP_EOL;
        echo "Debug Mode: \033[1;31m" . ($this->config['debug'] ? 'Enabled' : 'Disabled') . "\033[0m" . PHP_EOL;
        echo "Generated: \033[1;34m{$this->getCurrentTimestamp()}\033[0m" . PHP_EOL . PHP_EOL;
        
        $structure = $this->generateUpdatedStructure();
        echo $structure;
        
        echo PHP_EOL . "\033[1;32m✓ Structure saved to: {$this->outputFile}\033[0m" . PHP_EOL;
        echo "\033[1;32m✓ JSON data saved to: {$this->outputDirectory}/structure.json\033[0m" . PHP_EOL;
        echo "\033[1;32m✓ Web interface: {$this->outputDirectory}/index.structure.html\033[0m" . PHP_EOL;
        echo "\033[1;33m✓ Next regeneration: {$this->getNextRegenerationTime()}\033[0m" . PHP_EOL;
    }

    /**
     * Get the output directory path
     */
    public function getOutputDirectory()
    {
        return $this->outputDirectory;
    }

    /**
     * Get the output file path
     */
    public function getOutputFile()
    {
        return $this->outputFile;
    }
}

// Automatic execution based on context
if (php_sapi_name() === 'cli' && isset($argv[0]) && basename($argv[0]) === basename(__FILE__)) {
    // Command line usage
    $config = null;
    
    // Check for config file
    $configFile = dirname(__DIR__) . '/config/environment.php';
    if (file_exists($configFile)) {
        require_once $configFile;
    }
    
    // Parse command line arguments
    $options = getopt('', ['root:', 'output:', 'help']);
    
    if (isset($options['help'])) {
        echo "Usage: php ProjectStructureGenerator.php [options]\n";
        echo "Options:\n";
        echo "  --root=<path>    Set root directory (default: auto-detected)\n";
        echo "  --output=<path>  Set output directory (default: root/structure_output)\n";
        echo "  --help           Show this help message\n";
        exit(0);
    }
    
    $rootDir = isset($options['root']) ? $options['root'] : null;
    $outputDir = isset($options['output']) ? $options['output'] : null;
    
    if ($rootDir) {
        $config = [
            'root_directory' => $rootDir,
            'output_directory' => $outputDir ?: $rootDir . '/structure_output',
            'environment' => 'cli',
            'debug' => true
        ];
    }
    
    try {
        $generator = new ProjectStructureGenerator($config);
        $generator->displayInConsole();
    } catch (Exception $e) {
        echo "\033[1;31mError: " . $e->getMessage() . "\033[0m\n";
        exit(1);
    }
} else {
    // Web usage - integrate with your bootstrap
    try {
        // Include environment configuration if available
        $envFile = dirname(__DIR__) . '/config/environment.php';
        if (file_exists($envFile)) {
            require_once $envFile;
        }
        
        $generator = new ProjectStructureGenerator();
        
        // Handle different view modes
        if (isset($_GET['view'])) {
            switch ($_GET['view']) {
                case 'raw':
                    header('Content-Type: text/plain; charset=utf-8');
                    echo $generator->generateUpdatedStructure();
                    break;
                    
                case 'json':
                    header('Content-Type: application/json; charset=utf-8');
                    $jsonFile = $generator->getOutputDirectory() . DIRECTORY_SEPARATOR . 'structure.json';
                    if (file_exists($jsonFile)) {
                        echo file_get_contents($jsonFile);
                    } else {
                        echo json_encode(['error' => 'JSON file not generated yet']);
                    }
                    break;
                    
                case 'html':
                    $htmlFile = $generator->getOutputDirectory() . DIRECTORY_SEPARATOR . 'index.structure.html';
                    if (file_exists($htmlFile)) {
                        readfile($htmlFile);
                    }
                    break;
            }
        } else {
            // Auto-generate structure
            $generator->generateUpdatedStructure();
        }
        
    } catch (Exception $e) {
        if (php_sapi_name() === 'cli') {
            echo "Error: " . $e->getMessage() . "\n";
        } else {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        }
    }
}
```

## Key Improvements for Bootstrap Integration:

1. **Automatic Configuration Loading**: The generator now automatically reads from your `environment.php` bootstrap file
2. **Environment Detection**: Uses your environment constants (ENVIRONMENT, DEBUG, APP_PATH, ROOT, etc.)
3. **Path Resolution**: Properly resolves paths based on your bootstrap configuration
4. **Multiple Output Formats**: Generates TXT, JSON, and HTML outputs
5. **Web Interface**: Beautiful, responsive web interface for viewing the structure
6. **Statistics**: Shows detailed file type statistics and project metrics
7. **Automatic Integration**: Works seamlessly with your existing bootstrap system

## Usage:

### Automatic Integration:
Simply include the generator in your project and it will automatically:
- Read your environment configuration
- Use your defined paths (APP_PATH, ROOT, etc.)
- Generate structure in the appropriate location

### Command Line:
```bash
# Auto-detect from environment
php ProjectStructureGenerator.php

# Custom root directory
php ProjectStructureGenerator.php --root=/path/to/your/project

# Custom output directory
php ProjectStructureGenerator.php --output=/path/to/output
```

### Web Access:
- Visit `/structure_output/index.structure.html` in your browser
- Add `?view=raw` to see raw structure
- Add `?view=json` to see JSON structure
- Add `?view=html` to see HTML interface

The generator will now properly follow your project's environment configuration and generate the directory tree with all the requested signatures and metadata!