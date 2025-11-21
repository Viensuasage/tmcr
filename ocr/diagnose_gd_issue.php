<?php
echo "=== GD Extension Diagnostic ===\n";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "PHP INI File: " . (php_ini_loaded_file() ?: 'Not found') . "\n";
echo "Extension Directory: " . ini_get('extension_dir') . "\n";
echo "GD Extension: " . (extension_loaded('gd') ? 'LOADED ✅' : 'NOT LOADED ❌') . "\n\n";

// Check if php.ini file exists and is readable
$phpIniPath = php_ini_loaded_file();
if ($phpIniPath && file_exists($phpIniPath)) {
    echo "✅ php.ini file exists and is readable\n";
    echo "Path: " . $phpIniPath . "\n\n";
    
    // Check php.ini content for GD
    $iniContent = file_get_contents($phpIniPath);
    $lines = explode("\n", $iniContent);
    $gdLines = [];
    
    foreach ($lines as $lineNum => $line) {
        if (stripos($line, 'gd') !== false) {
            $gdLines[] = ($lineNum + 1) . ': ' . trim($line);
        }
    }
    
    if (!empty($gdLines)) {
        echo "GD-related lines in php.ini:\n";
        foreach ($gdLines as $line) {
            echo "  " . $line . "\n";
        }
    } else {
        echo "❌ No GD-related lines found in php.ini\n";
    }
} else {
    echo "❌ php.ini file not found or not readable\n";
}

echo "\n";

// Check extension directory
$extensionDir = ini_get('extension_dir');
echo "Extension Directory: " . $extensionDir . "\n";

if (is_dir($extensionDir)) {
    echo "✅ Extension directory exists\n";
    
    // Check for GD extension file
    $gdDllPath = $extensionDir . "\\php_gd.dll";
    if (file_exists($gdDllPath)) {
        echo "✅ GD extension file found: " . $gdDllPath . "\n";
    } else {
        echo "❌ GD extension file NOT found: " . $gdDllPath . "\n";
        
        // Check alternative locations
        $alternativePaths = [
            "C:\\xampp\\php\\ext\\php_gd.dll",
            "C:\\xampp\\php\\extensions\\php_gd.dll",
            "C:\\xampp123\\php\\ext\\php_gd.dll"
        ];
        
        echo "Checking alternative locations:\n";
        foreach ($alternativePaths as $path) {
            if (file_exists($path)) {
                echo "✅ Found: " . $path . "\n";
            } else {
                echo "❌ Not found: " . $path . "\n";
            }
        }
    }
} else {
    echo "❌ Extension directory does not exist\n";
}

echo "\n=== SOLUTIONS ===\n";

if (!file_exists($extensionDir . "\\php_gd.dll")) {
    echo "❌ GD extension file is missing!\n";
    echo "SOLUTION: You need to install GD extension or reinstall XAMPP\n\n";
    
    echo "Option 1: Reinstall XAMPP with GD support\n";
    echo "Option 2: Download GD extension for PHP 8.0.30\n";
    echo "Option 3: Use ImageMagick extension instead\n";
    echo "Option 4: Use fallback mode (OCR will still work)\n\n";
} else {
    echo "✅ GD extension file exists\n";
    echo "SOLUTION: Check php.ini configuration\n\n";
    
    echo "1. Open: " . $phpIniPath . "\n";
    echo "2. Find: ;extension=gd\n";
    echo "3. Change to: extension=gd\n";
    echo "4. Save and restart Apache\n";
}

echo "\n=== TEST AFTER FIX ===\n";
echo "Run: php ocr/quick_test.php\n";
?>
