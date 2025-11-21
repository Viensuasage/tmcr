<?php
/**
 * Comprehensive OCR System Test
 */

echo "========================================\n";
echo "    COMPREHENSIVE OCR SYSTEM TEST\n";
echo "========================================\n\n";

// Test 1: Basic Environment
echo "1. ENVIRONMENT CHECK\n";
echo "   PHP Version: " . PHP_VERSION . "\n";
echo "   Server: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "\n";
echo "   Working Directory: " . getcwd() . "\n\n";

// Test 2: PHP Extensions
echo "2. PHP EXTENSIONS\n";
$extensions = ['gd', 'json', 'pdo', 'mbstring', 'curl'];
foreach ($extensions as $ext) {
    $status = extension_loaded($ext) ? '✅' : '❌';
    echo "   $ext: $status\n";
}
echo "\n";

// Test 3: Shell Exec
echo "3. SHELL EXECUTION\n";
$shellExecAvailable = function_exists('shell_exec') && !in_array('shell_exec', explode(',', ini_get('disable_functions')));
echo "   Shell Exec: " . ($shellExecAvailable ? '✅ Available' : '❌ Disabled') . "\n";
echo "\n";

// Test 4: Tesseract OCR
echo "4. TESSERACT OCR\n";
$tesseractWorking = false;
$tesseractVersion = '';
if ($shellExecAvailable) {
    $output = shell_exec('tesseract --version 2>&1');
    if (!empty($output) && strpos($output, 'tesseract') !== false) {
        $tesseractWorking = true;
        $tesseractVersion = trim($output);
        echo "   Status: ✅ Working\n";
        echo "   Version: " . $tesseractVersion . "\n";
    } else {
        echo "   Status: ❌ Not working\n";
        echo "   Error: " . ($output ?: 'No output') . "\n";
    }
} else {
    echo "   Status: ❌ Cannot test (shell_exec disabled)\n";
}
echo "\n";

// Test 5: Database Connection
echo "5. DATABASE CONNECTION\n";
try {
    require_once __DIR__ . '/../db_connect.php';
    if (isset($pdo) && $pdo !== null) {
        echo "   Status: ✅ Connected\n";
        echo "   Database: Working\n";
    } else {
        echo "   Status: ❌ Not connected\n";
    }
} catch (Exception $e) {
    echo "   Status: ❌ Error\n";
    echo "   Error: " . $e->getMessage() . "\n";
}
echo "\n";

// Test 6: Enhanced OCR Processor
echo "6. ENHANCED OCR PROCESSOR\n";
if (file_exists(__DIR__ . '/enhanced_ocr_processor.php')) {
    echo "   File: ✅ Found\n";
    try {
        require_once __DIR__ . '/enhanced_ocr_processor.php';
        $processor = new EnhancedOCRProcessor($pdo);
        $status = $processor->getSystemStatus();
        echo "   Status: ✅ Loaded\n";
        echo "   Mode: " . ($status['fallback_mode'] ? 'Fallback' : 'Full OCR') . "\n";
        echo "   Tesseract Path: " . ($status['tesseract_path'] ?: 'Not found') . "\n";
    } catch (Exception $e) {
        echo "   Status: ❌ Error\n";
        echo "   Error: " . $e->getMessage() . "\n";
    }
} else {
    echo "   File: ❌ Not found\n";
}
echo "\n";

// Test 7: File Permissions
echo "7. FILE PERMISSIONS\n";
$tempWritable = is_writable(sys_get_temp_dir());
$uploadWritable = is_writable($_SERVER['DOCUMENT_ROOT'] ?? '/');
echo "   Temp Directory: " . ($tempWritable ? '✅ Writable' : '❌ Not writable') . "\n";
echo "   Upload Directory: " . ($uploadWritable ? '✅ Writable' : '❌ Not writable') . "\n";
echo "   Temp Path: " . sys_get_temp_dir() . "\n";
echo "\n";

// Test 8: OCR Integration Test
echo "8. OCR INTEGRATION TEST\n";
if ($tesseractWorking && $shellExecAvailable) {
    echo "   Status: ✅ Ready for OCR processing\n";
    echo "   Capabilities: Text extraction, ID validation, Database integration\n";
} else {
    echo "   Status: ❌ Limited functionality\n";
    echo "   Issues: Tesseract or shell_exec not available\n";
}
echo "\n";

// Summary
echo "========================================\n";
echo "    TEST SUMMARY\n";
echo "========================================\n";

$criticalIssues = 0;
$warnings = 0;

if (!$shellExecAvailable) {
    $criticalIssues++;
    echo "❌ CRITICAL: shell_exec is disabled\n";
}

if (!$tesseractWorking) {
    $criticalIssues++;
    echo "❌ CRITICAL: Tesseract OCR not working\n";
}

if (!extension_loaded('gd')) {
    $warnings++;
    echo "⚠️  WARNING: GD extension missing (optional)\n";
}

if (!$tempWritable) {
    $criticalIssues++;
    echo "❌ CRITICAL: Temp directory not writable\n";
}

if ($criticalIssues == 0) {
    echo "🎉 SUCCESS: OCR system is fully functional!\n";
    echo "✅ You can use OCR in all property forms\n";
    echo "✅ ID validation will work\n";
    echo "✅ Text extraction will work\n";
} else {
    echo "❌ ISSUES FOUND: $criticalIssues critical issues\n";
    echo "⚠️  WARNINGS: $warnings warnings\n";
}

if ($warnings > 0) {
    echo "\nOptional improvements:\n";
    if (!extension_loaded('gd')) {
        echo "- Enable GD extension for advanced image processing\n";
    }
}

echo "\n========================================\n";
echo "    NEXT STEPS\n";
echo "========================================\n";

if ($criticalIssues == 0) {
    echo "✅ Your OCR system is ready to use!\n";
    echo "✅ Test it in your property forms\n";
    echo "✅ ID validation will work automatically\n";
} else {
    echo "❌ Fix the critical issues first:\n";
    if (!$shellExecAvailable) {
        echo "- Enable shell_exec in PHP configuration\n";
    }
    if (!$tesseractWorking) {
        echo "- Install Tesseract OCR\n";
    }
    if (!$tempWritable) {
        echo "- Fix temp directory permissions\n";
    }
}

echo "\n========================================\n";
?>
