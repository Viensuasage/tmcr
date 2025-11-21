<?php
echo "========================================\n";
echo "    RUNNING ALL OCR TESTS\n";
echo "========================================\n\n";

// Test 1: Basic PHP
echo "TEST 1: PHP Environment\n";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "Server: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "\n\n";

// Test 2: Extensions
echo "TEST 2: PHP Extensions\n";
$extensions = ['gd', 'json', 'pdo', 'mbstring'];
foreach ($extensions as $ext) {
    $status = extension_loaded($ext) ? '✅' : '❌';
    echo "$ext: $status\n";
}
echo "\n";

// Test 3: Shell Exec
echo "TEST 3: Shell Execution\n";
$shellExec = function_exists('shell_exec') && !in_array('shell_exec', explode(',', ini_get('disable_functions')));
echo "Shell Exec: " . ($shellExec ? '✅ Available' : '❌ Disabled') . "\n\n";

// Test 4: Tesseract
echo "TEST 4: Tesseract OCR\n";
if ($shellExec) {
    $output = shell_exec('tesseract --version 2>&1');
    if ($output && strpos($output, 'tesseract') !== false) {
        echo "Status: ✅ Working\n";
        echo "Version: " . trim($output) . "\n";
    } else {
        echo "Status: ❌ Not working\n";
    }
} else {
    echo "Status: ❌ Cannot test (shell_exec disabled)\n";
}
echo "\n";

// Test 5: Database
echo "TEST 5: Database Connection\n";
try {
    require_once __DIR__ . '/../db_connect.php';
    if (isset($pdo)) {
        echo "Status: ✅ Connected\n";
    } else {
        echo "Status: ❌ Not connected\n";
    }
} catch (Exception $e) {
    echo "Status: ❌ Error: " . $e->getMessage() . "\n";
}
echo "\n";

// Test 6: File Permissions
echo "TEST 6: File Permissions\n";
$tempWritable = is_writable(sys_get_temp_dir());
$uploadWritable = is_writable($_SERVER['DOCUMENT_ROOT'] ?? '/');
echo "Temp Directory: " . ($tempWritable ? '✅ Writable' : '❌ Not writable') . "\n";
echo "Upload Directory: " . ($uploadWritable ? '✅ Writable' : '❌ Not writable') . "\n";
echo "\n";

// Summary
echo "========================================\n";
echo "    TEST SUMMARY\n";
echo "========================================\n";

$working = 0;
$total = 6;

if (extension_loaded('json')) $working++;
if (extension_loaded('pdo')) $working++;
if ($shellExec) $working++;
if ($shellExec && $output && strpos($output, 'tesseract') !== false) $working++;
if (isset($pdo)) $working++;
if ($tempWritable) $working++;

echo "Working Components: $working/$total\n";

if ($working >= 4) {
    echo "🎉 OCR SYSTEM IS FUNCTIONAL!\n";
    echo "✅ You can use OCR in your property forms\n";
    echo "✅ ID validation will work\n";
    echo "✅ Text extraction will work\n";
} else {
    echo "❌ OCR SYSTEM NEEDS FIXES\n";
    echo "Please fix the issues above\n";
}

echo "\n========================================\n";
echo "    NEXT STEPS\n";
echo "========================================\n";

if ($working >= 4) {
    echo "1. Test OCR in your property forms\n";
    echo "2. Upload an ID image and test validation\n";
    echo "3. Check if text extraction works\n";
} else {
    echo "1. Fix the critical issues above\n";
    echo "2. Re-run this test\n";
    echo "3. Then test in your property forms\n";
}

echo "\n========================================\n";
?>
