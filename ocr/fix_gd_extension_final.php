<?php
/**
 * Final GD Extension Fix Script
 */

echo "=== GD Extension Fix Script ===\n";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "PHP INI: " . (php_ini_loaded_file() ?: 'Not found') . "\n";
echo "Extension Dir: " . ini_get('extension_dir') . "\n";
echo "GD Extension: " . (extension_loaded('gd') ? 'LOADED ✅' : 'NOT LOADED ❌') . "\n\n";

// Check if GD extension file exists
$extensionDir = ini_get('extension_dir');
$gdDllPath = $extensionDir . "\\php_gd.dll";

echo "Checking for GD extension file...\n";
echo "Looking for: " . $gdDllPath . "\n";

if (file_exists($gdDllPath)) {
    echo "✅ GD extension file found!\n";
} else {
    echo "❌ GD extension file not found!\n";
    echo "This means GD extension is not installed in your XAMPP.\n\n";
    
    // Check alternative locations
    $alternativePaths = [
        "C:\\xampp\\php\\ext\\php_gd.dll",
        "C:\\xampp\\php\\extensions\\php_gd.dll",
        "C:\\xampp123\\php\\ext\\php_gd.dll"
    ];
    
    echo "Checking alternative locations...\n";
    foreach ($alternativePaths as $path) {
        if (file_exists($path)) {
            echo "✅ Found at: " . $path . "\n";
            break;
        } else {
            echo "❌ Not found: " . $path . "\n";
        }
    }
}

echo "\n=== SOLUTION STEPS ===\n";
echo "1. Open php.ini file: C:\\xampp\\php\\php.ini\n";
echo "2. Find the line: ;extension=gd\n";
echo "3. Remove the semicolon: extension=gd\n";
echo "4. Save the file\n";
echo "5. Restart Apache in XAMPP Control Panel\n\n";

echo "=== ALTERNATIVE SOLUTIONS ===\n";
echo "If GD extension file is missing:\n";
echo "1. Reinstall XAMPP with GD support\n";
echo "2. Download GD extension for PHP 8.0.30\n";
echo "3. Use ImageMagick extension instead\n\n";

echo "=== TEST AFTER FIX ===\n";
echo "Run: php ocr/test_gd_fix.php\n";
echo "Or visit: http://localhost/capstone1/ocr/test_gd_fix.php\n";
?>
