<?php
/**
 * OCR Tesseract Diagnostic and Setup Tool
 * Ensures OCR functionality works on both localhost and online server
 */

// Prevent any output before JSON
ob_start();

header('Content-Type: application/json');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);

// Set a flag to indicate we're in diagnostic mode
define('OCR_DIAGNOSTIC_MODE', true);

class OCRDiagnostic {
    private $results = [];
    private $recommendations = [];
    
    public function runDiagnostic() {
        $this->results['timestamp'] = date('Y-m-d H:i:s');
        $this->results['server_info'] = $this->getServerInfo();
        
        // Test 1: PHP Environment
        $this->testPHPEnvironment();
        
        // Test 2: Shell Exec Availability
        $this->testShellExec();
        
        // Test 3: Tesseract Installation
        $this->testTesseractInstallation();
        
        // Test 4: Image Processing
        $this->testImageProcessing();
        
        // Test 5: File Permissions
        $this->testFilePermissions();
        
        // Test 6: OCR Functionality
        $this->testOCRFunctionality();
        
        $this->results['recommendations'] = $this->recommendations;
        $this->results['overall_status'] = $this->getOverallStatus();
        
        return $this->results;
    }
    
    private function getServerInfo() {
        return [
            'php_version' => PHP_VERSION,
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'os' => PHP_OS,
            'platform' => php_uname(),
            'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown',
            'script_filename' => __FILE__,
            'current_user' => get_current_user(),
            'temp_dir' => sys_get_temp_dir(),
            'upload_tmp_dir' => ini_get('upload_tmp_dir') ?: sys_get_temp_dir()
        ];
    }
    
    private function testPHPEnvironment() {
        $this->results['php_environment'] = [
            'version' => PHP_VERSION,
            'extensions' => [
                'gd' => extension_loaded('gd'),
                'imagick' => extension_loaded('imagick'),
                'curl' => extension_loaded('curl'),
                'json' => extension_loaded('json'),
                'pdo' => extension_loaded('pdo'),
                'mbstring' => extension_loaded('mbstring')
            ],
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size')
        ];
        
        // Check for missing extensions
        $required = ['gd', 'json', 'pdo'];
        $missing = [];
        foreach ($required as $ext) {
            if (!extension_loaded($ext)) {
                $missing[] = $ext;
            }
        }
        
        if (!empty($missing)) {
            $this->recommendations[] = "Install missing PHP extensions: " . implode(', ', $missing);
        }
    }
    
    private function testShellExec() {
        $this->results['shell_exec'] = [
            'function_exists' => function_exists('shell_exec'),
            'disabled_functions' => ini_get('disable_functions'),
            'is_disabled' => $this->isShellExecDisabled(),
            'test_command' => $this->testShellCommand()
        ];
        
        if ($this->isShellExecDisabled()) {
            $this->recommendations[] = "Enable shell_exec() function in PHP configuration";
            $this->recommendations[] = "Remove 'shell_exec' from disable_functions in php.ini";
        }
    }
    
    private function isShellExecDisabled() {
        if (!function_exists('shell_exec')) {
            return true;
        }
        
        $disabled = ini_get('disable_functions');
        if ($disabled && in_array('shell_exec', explode(',', $disabled))) {
            return true;
        }
        
        return false;
    }
    
    private function testShellCommand() {
        if ($this->isShellExecDisabled()) {
            return ['success' => false, 'error' => 'shell_exec is disabled'];
        }
        
        try {
            $output = shell_exec('echo "test" 2>&1');
            return [
                'success' => !empty($output),
                'output' => trim($output),
                'error' => empty($output) ? 'No output from shell command' : null
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function testTesseractInstallation() {
        $this->results['tesseract'] = [
            'possible_paths' => $this->getTesseractPaths(),
            'detected_paths' => $this->detectTesseractPaths(),
            'version_test' => $this->testTesseractVersion(),
            'installation_status' => $this->getInstallationStatus()
        ];
        
        if (empty($this->results['tesseract']['detected_paths'])) {
            $this->recommendations[] = "Install Tesseract OCR on the server";
            $this->recommendations[] = "For Windows: Download from https://github.com/UB-Mannheim/tesseract/wiki";
            $this->recommendations[] = "For Linux: sudo apt-get install tesseract-ocr";
            $this->recommendations[] = "For macOS: brew install tesseract";
        }
    }
    
    private function getTesseractPaths() {
        return [
            'Windows' => [
                'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
                'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe',
                'C:\\Tesseract-OCR\\tesseract.exe'
            ],
            'Linux' => [
                '/usr/bin/tesseract',
                '/usr/local/bin/tesseract',
                '/opt/tesseract-ocr/bin/tesseract'
            ],
            'macOS' => [
                '/usr/local/bin/tesseract',
                '/opt/homebrew/bin/tesseract'
            ],
            'PATH' => ['tesseract']
        ];
    }
    
    private function detectTesseractPaths() {
        $detected = [];
        $allPaths = array_merge(
            $this->getTesseractPaths()['Windows'],
            $this->getTesseractPaths()['Linux'],
            $this->getTesseractPaths()['macOS'],
            $this->getTesseractPaths()['PATH']
        );
        
        foreach ($allPaths as $path) {
            if ($this->isTesseractPathValid($path)) {
                $detected[] = $path;
            }
        }
        
        return $detected;
    }
    
    private function isTesseractPathValid($path) {
        if ($this->isShellExecDisabled()) {
            return false;
        }
        
        if ($path === 'tesseract') {
            $output = shell_exec('tesseract --version 2>&1');
            return !empty($output) && strpos($output, 'tesseract') !== false;
        }
        
        return file_exists($path);
    }
    
    private function testTesseractVersion() {
        if ($this->isShellExecDisabled()) {
            return ['success' => false, 'error' => 'shell_exec disabled'];
        }
        
        $detectedPaths = $this->detectTesseractPaths();
        if (empty($detectedPaths)) {
            return ['success' => false, 'error' => 'No Tesseract installation found'];
        }
        
        $path = $detectedPaths[0];
        $command = $path === 'tesseract' ? 'tesseract --version' : '"' . $path . '" --version';
        $output = shell_exec($command . ' 2>&1');
        
        return [
            'success' => !empty($output),
            'version' => trim($output),
            'path' => $path
        ];
    }
    
    private function getInstallationStatus() {
        $detected = $this->detectTesseractPaths();
        if (empty($detected)) {
            return 'Not Installed';
        }
        
        $version = $this->testTesseractVersion();
        if ($version['success']) {
            return 'Installed and Working';
        }
        
        return 'Installed but Not Working';
    }
    
    private function testImageProcessing() {
        $this->results['image_processing'] = [
            'gd_functions' => [
                'imagecreatefromjpeg' => function_exists('imagecreatefromjpeg'),
                'imagecreatefrompng' => function_exists('imagecreatefrompng'),
                'imagejpeg' => function_exists('imagejpeg'),
                'imagepng' => function_exists('imagepng'),
                'imagesx' => function_exists('imagesx'),
                'imagesy' => function_exists('imagesy'),
                'imagecopy' => function_exists('imagecopy'),
                'imagecreatetruecolor' => function_exists('imagecreatetruecolor')
            ],
            'imagick_available' => extension_loaded('imagick'),
            'test_image_creation' => $this->testImageCreation()
        ];
        
        $missing = [];
        $required = ['imagecreatefromjpeg', 'imagecreatefrompng', 'imagejpeg', 'imagesx', 'imagesy'];
        foreach ($required as $func) {
            if (!function_exists($func)) {
                $missing[] = $func;
            }
        }
        
        if (!empty($missing)) {
            $this->recommendations[] = "Enable missing GD functions: " . implode(', ', $missing);
        }
    }
    
    private function testImageCreation() {
        try {
            // Check if GD functions are available
            if (!function_exists('imagecreatetruecolor')) {
                return ['success' => false, 'error' => 'GD extension not loaded - imagecreatetruecolor() not available'];
            }
            
            if (!function_exists('imagejpeg')) {
                return ['success' => false, 'error' => 'GD extension not loaded - imagejpeg() not available'];
            }
            
            $testImage = imagecreatetruecolor(100, 100);
            if (!$testImage) {
                return ['success' => false, 'error' => 'Cannot create test image'];
            }
            
            $tempFile = sys_get_temp_dir() . '/ocr_test_' . uniqid() . '.jpg';
            $result = imagejpeg($testImage, $tempFile, 90);
            imagedestroy($testImage);
            
            if ($result && file_exists($tempFile)) {
                @unlink($tempFile);
                return ['success' => true];
            }
            
            return ['success' => false, 'error' => 'Cannot save test image'];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (Error $e) {
            return ['success' => false, 'error' => 'Fatal error: ' . $e->getMessage()];
        }
    }
    
    private function testFilePermissions() {
        $this->results['file_permissions'] = [
            'temp_dir_writable' => is_writable(sys_get_temp_dir()),
            'upload_dir_writable' => is_writable($_SERVER['DOCUMENT_ROOT'] ?? '/'),
            'ocr_dir_writable' => is_writable(__DIR__),
            'test_file_creation' => $this->testFileCreation()
        ];
        
        if (!is_writable(sys_get_temp_dir())) {
            $this->recommendations[] = "Make temp directory writable: " . sys_get_temp_dir();
        }
    }
    
    private function testFileCreation() {
        try {
            $tempFile = sys_get_temp_dir() . '/ocr_permission_test_' . uniqid() . '.txt';
            $result = file_put_contents($tempFile, 'test');
            
            if ($result !== false) {
                unlink($tempFile);
                return ['success' => true];
            }
            
            return ['success' => false, 'error' => 'Cannot create test file'];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function testOCRFunctionality() {
        $this->results['ocr_functionality'] = [
            'can_process_images' => $this->canProcessImages(),
            'fallback_mode_available' => $this->testFallbackMode(),
            'integration_test' => $this->testOCRIntegration()
        ];
    }
    
    private function canProcessImages() {
        return function_exists('imagecreatefromjpeg') && 
               function_exists('imagejpeg') && 
               !$this->isShellExecDisabled();
    }
    
    private function testFallbackMode() {
        // Test if the fallback mode works by checking if the file exists
        try {
            $processIdFile = __DIR__ . '/process_id.php';
            if (file_exists($processIdFile)) {
                return ['success' => true, 'message' => 'Fallback mode available'];
            } else {
                return ['success' => false, 'error' => 'process_id.php not found'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function testOCRIntegration() {
        if ($this->isShellExecDisabled() || empty($this->detectTesseractPaths())) {
            return [
                'success' => true, 
                'mode' => 'fallback',
                'message' => 'OCR will use fallback mode'
            ];
        }
        
        return [
            'success' => true,
            'mode' => 'full_ocr',
            'message' => 'Full OCR functionality available'
        ];
    }
    
    private function getOverallStatus() {
        $criticalIssues = 0;
        $warnings = 0;
        
        // Check critical issues
        if ($this->isShellExecDisabled()) {
            $criticalIssues++;
        }
        
        if (empty($this->detectTesseractPaths())) {
            $warnings++;
        }
        
        if (!function_exists('imagecreatefromjpeg')) {
            $criticalIssues++;
        }
        
        if (!is_writable(sys_get_temp_dir())) {
            $criticalIssues++;
        }
        
        if ($criticalIssues > 0) {
            return 'Critical Issues Found';
        } elseif ($warnings > 0) {
            return 'Warnings Found';
        } else {
            return 'All Systems Operational';
        }
    }
}

// Run diagnostic
try {
    // Clean any unexpected output
    ob_clean();
    
    $diagnostic = new OCRDiagnostic();
    $results = $diagnostic->runDiagnostic();
    
    // Ensure we return fallback mode info if OCR is not available
    if (!isset($results['fallback_mode'])) {
        $results['fallback_mode'] = true;
        $results['fallback_reason'] = 'OCR not available on server';
    }
    
    echo json_encode($results, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'timestamp' => date('Y-m-d H:i:s'),
        'fallback_mode' => true,
        'fallback_reason' => 'Diagnostic error: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT);
} catch (Error $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'timestamp' => date('Y-m-d H:i:s'),
        'fallback_mode' => true,
        'fallback_reason' => 'Fatal error: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>
