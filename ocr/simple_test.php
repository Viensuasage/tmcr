<?php
echo "=== SIMPLE OCR TEST ===\n";

// Test 1: PHP
echo "PHP Version: " . PHP_VERSION . "\n";

// Test 2: GD Extension
$gdLoaded = extension_loaded('gd');
echo "GD Extension: " . ($gdLoaded ? 'LOADED ✅' : 'NOT LOADED ❌') . "\n";

// Test 3: Shell Exec
$shellExec = function_exists('shell_exec') && !in_array('shell_exec', explode(',', ini_get('disable_functions')));
echo "Shell Exec: " . ($shellExec ? 'AVAILABLE ✅' : 'DISABLED ❌') . "\n";

// Test 4: Tesseract
if ($shellExec) {
    $output = shell_exec('tesseract --version 2>&1');
    if ($output && strpos($output, 'tesseract') !== false) {
        echo "Tesseract: WORKING ✅\n";
        echo "Version: " . trim($output) . "\n";
    } else {
        echo "Tesseract: NOT WORKING ❌\n";
    }
} else {
    echo "Tesseract: CANNOT TEST (shell_exec disabled)\n";
}

// Test 5: Database
try {
    require_once __DIR__ . '/../db_connect.php';
    if (isset($pdo)) {
        echo "Database: CONNECTED ✅\n";
    } else {
        echo "Database: NOT CONNECTED ❌\n";
    }
} catch (Exception $e) {
    echo "Database: ERROR ❌\n";
}

echo "\n=== RESULT ===\n";
if ($shellExec && $output && strpos($output, 'tesseract') !== false) {
    echo "🎉 OCR SYSTEM IS WORKING!\n";
    echo "You can use OCR in your property forms.\n";
} else {
    echo "❌ OCR SYSTEM NEEDS FIXES\n";
    echo "Check Tesseract installation and shell_exec.\n";
}

echo "\n=== TEST COMPLETE ===\n";
?>
