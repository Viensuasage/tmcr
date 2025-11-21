<?php
/**
 * OCR Setup Script for Cross-Platform Compatibility
 * Helps configure OCR functionality on both localhost and server
 */

header('Content-Type: text/html; charset=utf-8');

class OCRSetup {
    private $isLocalhost;
    private $setupResults = [];
    
    public function __construct() {
        $this->isLocalhost = $this->detectLocalhost();
    }
    
    private function detectLocalhost() {
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
        return in_array($host, ['localhost', '127.0.0.1', '::1']) || 
               strpos($host, 'localhost') !== false ||
               strpos($host, '127.0.0.1') !== false;
    }
    
    public function runSetup() {
        $this->setupResults['environment'] = $this->isLocalhost ? 'Localhost' : 'Server';
        $this->setupResults['timestamp'] = date('Y-m-d H:i:s');
        
        // Check current status
        $this->checkCurrentStatus();
        
        // Provide setup instructions
        $this->provideSetupInstructions();
        
        // Test OCR functionality
        $this->testOCRFunctionality();
        
        return $this->setupResults;
    }
    
    private function checkCurrentStatus() {
        $this->setupResults['current_status'] = [
            'php_version' => PHP_VERSION,
            'shell_exec_available' => $this->isShellExecAvailable(),
            'tesseract_installed' => $this->isTesseractInstalled(),
            'image_processing' => $this->checkImageProcessing(),
            'file_permissions' => $this->checkFilePermissions()
        ];
    }
    
    private function isShellExecAvailable() {
        if (!function_exists('shell_exec')) {
            return false;
        }
        
        $disabled = ini_get('disable_functions');
        if ($disabled && in_array('shell_exec', explode(',', $disabled))) {
            return false;
        }
        
        return true;
    }
    
    private function isTesseractInstalled() {
        if (!$this->isShellExecAvailable()) {
            return false;
        }
        
        $paths = $this->getTesseractPaths();
        foreach ($paths as $path) {
            if ($this->isTesseractPathValid($path)) {
                return true;
            }
        }
        
        return false;
    }
    
    private function getTesseractPaths() {
        if ($this->isLocalhost) {
            return [
                'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
                'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe',
                'C:\\Tesseract-OCR\\tesseract.exe',
                'tesseract'
            ];
        } else {
            return [
                '/usr/bin/tesseract',
                '/usr/local/bin/tesseract',
                '/opt/tesseract-ocr/bin/tesseract',
                'tesseract'
            ];
        }
    }
    
    private function isTesseractPathValid($path) {
        if ($path === 'tesseract') {
            $output = shell_exec('tesseract --version 2>&1');
            return !empty($output) && strpos($output, 'tesseract') !== false;
        }
        
        return file_exists($path);
    }
    
    private function checkImageProcessing() {
        return [
            'gd_extension' => extension_loaded('gd'),
            'imagick_extension' => extension_loaded('imagick'),
            'image_functions' => [
                'imagecreatefromjpeg' => function_exists('imagecreatefromjpeg'),
                'imagecreatefrompng' => function_exists('imagecreatefrompng'),
                'imagejpeg' => function_exists('imagejpeg'),
                'imagepng' => function_exists('imagepng')
            ]
        ];
    }
    
    private function checkFilePermissions() {
        return [
            'temp_dir_writable' => is_writable(sys_get_temp_dir()),
            'upload_dir_writable' => is_writable($_SERVER['DOCUMENT_ROOT'] ?? '/'),
            'ocr_dir_writable' => is_writable(__DIR__)
        ];
    }
    
    private function provideSetupInstructions() {
        if ($this->isLocalhost) {
            $this->setupResults['instructions'] = $this->getLocalhostInstructions();
        } else {
            $this->setupResults['instructions'] = $this->getServerInstructions();
        }
    }
    
    private function getLocalhostInstructions() {
        return [
            'title' => 'Localhost Setup Instructions',
            'steps' => [
                '1. Download and Install Tesseract OCR for Windows',
                '   - Go to: https://github.com/UB-Mannheim/tesseract/wiki',
                '   - Download the latest Windows installer',
                '   - Install to default location: C:\\Program Files\\Tesseract-OCR\\',
                '   - Add to PATH: C:\\Program Files\\Tesseract-OCR\\',
                '',
                '2. Verify Installation',
                '   - Open Command Prompt',
                '   - Run: tesseract --version',
                '   - Should show Tesseract version information',
                '',
                '3. Enable PHP Extensions',
                '   - Ensure GD extension is enabled in php.ini',
                '   - Restart Apache/XAMPP after changes',
                '',
                '4. Test OCR Functionality',
                '   - Run the diagnostic script',
                '   - Check that all tests pass'
            ]
        ];
    }
    
    private function getServerInstructions() {
        return [
            'title' => 'Server Setup Instructions',
            'steps' => [
                '1. Install Tesseract OCR on Server',
                '   - Ubuntu/Debian: sudo apt-get install tesseract-ocr',
                '   - CentOS/RHEL: sudo yum install tesseract',
                '   - Or compile from source if needed',
                '',
                '2. Install Additional Language Packs (Optional)',
                '   - sudo apt-get install tesseract-ocr-eng',
                '   - sudo apt-get install tesseract-ocr-fil (for Filipino)',
                '',
                '3. Verify Installation',
                '   - SSH to server',
                '   - Run: tesseract --version',
                '   - Should show Tesseract version information',
                '',
                '4. Configure PHP',
                '   - Ensure shell_exec is not disabled',
                '   - Enable GD extension',
                '   - Set proper file permissions',
                '',
                '5. Test OCR Functionality',
                '   - Run the diagnostic script',
                '   - Check that all tests pass'
            ]
        ];
    }
    
    private function testOCRFunctionality() {
        $this->setupResults['test_results'] = [
            'basic_ocr_test' => $this->runBasicOCRTest(),
            'fallback_test' => $this->runFallbackTest(),
            'integration_test' => $this->runIntegrationTest()
        ];
    }
    
    private function runBasicOCRTest() {
        if (!$this->isShellExecAvailable()) {
            return ['success' => false, 'error' => 'shell_exec not available'];
        }
        
        if (!$this->isTesseractInstalled()) {
            return ['success' => false, 'error' => 'Tesseract not installed'];
        }
        
        try {
            $output = shell_exec('tesseract --version 2>&1');
            return [
                'success' => !empty($output),
                'version' => trim($output),
                'message' => 'Tesseract is working correctly'
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function runFallbackTest() {
        try {
            // Test if fallback mode works
            require_once __DIR__ . '/enhanced_ocr_processor.php';
            return ['success' => true, 'message' => 'Fallback mode available'];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function runIntegrationTest() {
        try {
            // Test the actual OCR processor
            require_once __DIR__ . '/../db_connect.php';
            require_once __DIR__ . '/enhanced_ocr_processor.php';
            
            $processor = new EnhancedOCRProcessor($pdo);
            $status = $processor->getSystemStatus();
            
            return [
                'success' => true,
                'status' => $status,
                'message' => 'OCR processor initialized successfully'
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}

// Run setup
try {
    $setup = new OCRSetup();
    $results = $setup->runSetup();
    
    // Display results
    echo "<!DOCTYPE html>";
    echo "<html><head><title>OCR Setup Results</title>";
    echo "<style>body{font-family:Arial,sans-serif;margin:20px;} .success{color:green;} .error{color:red;} .warning{color:orange;} .info{color:blue;} pre{background:#f5f5f5;padding:10px;border-radius:5px;}</style>";
    echo "</head><body>";
    
    echo "<h1>OCR Setup Results</h1>";
    echo "<p><strong>Environment:</strong> " . $results['environment'] . "</p>";
    echo "<p><strong>Timestamp:</strong> " . $results['timestamp'] . "</p>";
    
    echo "<h2>Current Status</h2>";
    echo "<pre>" . json_encode($results['current_status'], JSON_PRETTY_PRINT) . "</pre>";
    
    echo "<h2>Setup Instructions</h2>";
    echo "<h3>" . $results['instructions']['title'] . "</h3>";
    echo "<ol>";
    foreach ($results['instructions']['steps'] as $step) {
        if (empty(trim($step))) {
            echo "<br>";
        } else {
            echo "<li>" . htmlspecialchars($step) . "</li>";
        }
    }
    echo "</ol>";
    
    echo "<h2>Test Results</h2>";
    echo "<pre>" . json_encode($results['test_results'], JSON_PRETTY_PRINT) . "</pre>";
    
    echo "<h2>Next Steps</h2>";
    if ($results['current_status']['tesseract_installed']) {
        echo "<p class='success'>✓ Tesseract is installed and working</p>";
    } else {
        echo "<p class='error'>✗ Tesseract needs to be installed</p>";
    }
    
    if ($results['current_status']['shell_exec_available']) {
        echo "<p class='success'>✓ shell_exec is available</p>";
    } else {
        echo "<p class='error'>✗ shell_exec is disabled - contact server administrator</p>";
    }
    
    if ($results['current_status']['image_processing']['gd_extension']) {
        echo "<p class='success'>✓ GD extension is available</p>";
    } else {
        echo "<p class='error'>✗ GD extension is missing</p>";
    }
    
    echo "<p><a href='ocr_diagnostic.php'>Run Full Diagnostic</a></p>";
    echo "</body></html>";
    
} catch (Exception $e) {
    echo "<h1>Setup Error</h1>";
    echo "<p class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
