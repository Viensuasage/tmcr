<?php
/**
 * OCR Test Script
 * Tests OCR functionality on both localhost and server
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>";
echo "<html><head><title>OCR Test Results</title>";
echo "<style>body{font-family:Arial,sans-serif;margin:20px;} .success{color:green;} .error{color:red;} .warning{color:orange;} .info{color:blue;} pre{background:#f5f5f5;padding:10px;border-radius:5px;}</style>";
echo "</head><body>";

echo "<h1>OCR Test Results</h1>";

try {
    require_once __DIR__ . '/../db_connect.php';
    
    // Test 1: Basic Environment Check
    echo "<h2>1. Environment Check</h2>";
    $isLocalhost = in_array($_SERVER['HTTP_HOST'] ?? 'localhost', ['localhost', '127.0.0.1', '::1']);
    echo "<p><strong>Environment:</strong> " . ($isLocalhost ? 'Localhost' : 'Server') . "</p>";
    echo "<p><strong>PHP Version:</strong> " . PHP_VERSION . "</p>";
    echo "<p><strong>Server:</strong> " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "</p>";
    
    // Test 2: Shell Exec Availability
    echo "<h2>2. Shell Exec Availability</h2>";
    $shellExecAvailable = function_exists('shell_exec') && !in_array('shell_exec', explode(',', ini_get('disable_functions')));
    echo "<p class='" . ($shellExecAvailable ? 'success' : 'error') . "'>";
    echo ($shellExecAvailable ? '✓' : '✗') . " shell_exec is " . ($shellExecAvailable ? 'available' : 'disabled') . "</p>";
    
    // Test 3: Tesseract Installation
    echo "<h2>3. Tesseract Installation</h2>";
    $tesseractPaths = [
        'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
        'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe',
        '/usr/bin/tesseract',
        '/usr/local/bin/tesseract',
        'tesseract'
    ];
    
    $tesseractFound = false;
    $tesseractPath = '';
    
    foreach ($tesseractPaths as $path) {
        if ($path === 'tesseract') {
            if ($shellExecAvailable) {
                $output = shell_exec('tesseract --version 2>&1');
                if (!empty($output) && strpos($output, 'tesseract') !== false) {
                    $tesseractFound = true;
                    $tesseractPath = $path;
                    break;
                }
            }
        } else {
            if (file_exists($path)) {
                $tesseractFound = true;
                $tesseractPath = $path;
                break;
            }
        }
    }
    
    echo "<p class='" . ($tesseractFound ? 'success' : 'error') . "'>";
    echo ($tesseractFound ? '✓' : '✗') . " Tesseract is " . ($tesseractFound ? 'installed' : 'not found') . "</p>";
    
    if ($tesseractFound) {
        echo "<p><strong>Path:</strong> " . $tesseractPath . "</p>";
        if ($shellExecAvailable) {
            $version = shell_exec('tesseract --version 2>&1');
            echo "<p><strong>Version:</strong> " . htmlspecialchars(trim($version)) . "</p>";
        }
    }
    
    // Test 4: Image Processing
    echo "<h2>4. Image Processing</h2>";
    $gdAvailable = extension_loaded('gd');
    $imagickAvailable = extension_loaded('imagick');
    
    echo "<p class='" . ($gdAvailable ? 'success' : 'error') . "'>";
    echo ($gdAvailable ? '✓' : '✗') . " GD extension is " . ($gdAvailable ? 'available' : 'missing') . "</p>";
    
    echo "<p class='" . ($imagickAvailable ? 'success' : 'warning') . "'>";
    echo ($imagickAvailable ? '✓' : '○') . " ImageMagick is " . ($imagickAvailable ? 'available' : 'not available (optional)') . "</p>";
    
    // Test 5: File Permissions
    echo "<h2>5. File Permissions</h2>";
    $tempWritable = is_writable(sys_get_temp_dir());
    $uploadWritable = is_writable($_SERVER['DOCUMENT_ROOT'] ?? '/');
    
    echo "<p class='" . ($tempWritable ? 'success' : 'error') . "'>";
    echo ($tempWritable ? '✓' : '✗') . " Temp directory is " . ($tempWritable ? 'writable' : 'not writable') . "</p>";
    echo "<p><strong>Temp Directory:</strong> " . sys_get_temp_dir() . "</p>";
    
    echo "<p class='" . ($uploadWritable ? 'success' : 'error') . "'>";
    echo ($uploadWritable ? '✓' : '✗') . " Upload directory is " . ($uploadWritable ? 'writable' : 'not writable') . "</p>";
    
    // Test 6: OCR Processor Test
    echo "<h2>6. OCR Processor Test</h2>";
    
    if (file_exists(__DIR__ . '/enhanced_ocr_processor.php')) {
        require_once __DIR__ . '/enhanced_ocr_processor.php';
        
        try {
            $processor = new EnhancedOCRProcessor($pdo);
            $status = $processor->getSystemStatus();
            
            echo "<p class='success'>✓ Enhanced OCR Processor loaded successfully</p>";
            echo "<pre>" . json_encode($status, JSON_PRETTY_PRINT) . "</pre>";
            
        } catch (Exception $e) {
            echo "<p class='error'>✗ Enhanced OCR Processor failed: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    } else {
        echo "<p class='warning'>○ Enhanced OCR Processor not found, using fallback</p>";
    }
    
    // Test 7: Database Connection
    echo "<h2>7. Database Connection</h2>";
    if (isset($pdo) && $pdo !== null) {
        echo "<p class='success'>✓ Database connection is available</p>";
    } else {
        echo "<p class='error'>✗ Database connection failed</p>";
    }
    
    // Summary
    echo "<h2>Summary</h2>";
    $issues = [];
    
    if (!$shellExecAvailable) {
        $issues[] = "shell_exec is disabled";
    }
    
    if (!$tesseractFound) {
        $issues[] = "Tesseract is not installed";
    }
    
    if (!$gdAvailable) {
        $issues[] = "GD extension is missing";
    }
    
    if (!$tempWritable) {
        $issues[] = "Temp directory is not writable";
    }
    
    if (empty($issues)) {
        echo "<p class='success'><strong>✓ All systems are operational!</strong></p>";
        echo "<p>OCR functionality should work correctly on this environment.</p>";
    } else {
        echo "<p class='error'><strong>✗ Issues found:</strong></p>";
        echo "<ul>";
        foreach ($issues as $issue) {
            echo "<li>" . htmlspecialchars($issue) . "</li>";
        }
        echo "</ul>";
        
        echo "<h3>Recommendations:</h3>";
        if (!$shellExecAvailable) {
            echo "<p>• Enable shell_exec in PHP configuration</p>";
        }
        if (!$tesseractFound) {
            if ($isLocalhost) {
                echo "<p>• Install Tesseract OCR for Windows from: <a href='https://github.com/UB-Mannheim/tesseract/wiki' target='_blank'>https://github.com/UB-Mannheim/tesseract/wiki</a></p>";
            } else {
                echo "<p>• Install Tesseract OCR on server: <code>sudo apt-get install tesseract-ocr</code></p>";
            }
        }
        if (!$gdAvailable) {
            echo "<p>• Enable GD extension in PHP configuration</p>";
        }
        if (!$tempWritable) {
            echo "<p>• Fix file permissions for temp directory</p>";
        }
    }
    
    echo "<hr>";
    echo "<p><a href='ocr_diagnostic.php'>Run Full Diagnostic</a> | <a href='setup_ocr.php'>Setup Instructions</a></p>";
    
} catch (Exception $e) {
    echo "<h2>Test Error</h2>";
    echo "<p class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</body></html>";
?>
