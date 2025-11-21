<?php
/**
 * GD Extension Fix Helper
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>";
echo "<html><head><title>Fix GD Extension</title>";
echo "<style>body{font-family:Arial,sans-serif;margin:20px;} .success{color:green;} .error{color:red;} .warning{color:orange;} .info{color:blue;} pre{background:#f5f5f5;padding:10px;border-radius:5px;}</style>";
echo "</head><body>";

echo "<h1>GD Extension Fix Helper</h1>";

// Get PHP configuration info
$phpIniPath = php_ini_loaded_file();
$additionalIniFiles = php_ini_scanned_files();

echo "<h2>Current PHP Configuration</h2>";
echo "<p><strong>Loaded Configuration File:</strong> " . ($phpIniPath ?: 'Not found') . "</p>";
echo "<p><strong>Additional INI files:</strong> " . ($additionalIniFiles ?: 'None') . "</p>";

// Check current GD status
echo "<h2>Current GD Extension Status</h2>";
if (extension_loaded('gd')) {
    echo "<p class='success'>✓ GD extension is already loaded!</p>";
    echo "<p><strong>GD Version:</strong> " . gd_info()['GD Version'] . "</p>";
} else {
    echo "<p class='error'>✗ GD extension is not loaded</p>";
}

// Check if GD extension file exists
echo "<h2>GD Extension File Check</h2>";
$phpVersion = PHP_VERSION;
$phpMajorMinor = substr($phpVersion, 0, 3);
$possiblePaths = [
    "C:\\xampp123\\php\\ext\\php_gd.dll",
    "C:\\xampp\\php\\ext\\php_gd.dll",
    "C:\\xampp123\\php\\extensions\\php_gd.dll",
    "C:\\xampp\\php\\extensions\\php_gd.dll"
];

$gdDllFound = false;
$gdDllPath = '';

foreach ($possiblePaths as $path) {
    if (file_exists($path)) {
        $gdDllFound = true;
        $gdDllPath = $path;
        break;
    }
}

if ($gdDllFound) {
    echo "<p class='success'>✓ GD extension file found: " . $gdDllPath . "</p>";
} else {
    echo "<p class='error'>✗ GD extension file not found in common locations</p>";
    echo "<p>Checked paths:</p><ul>";
    foreach ($possiblePaths as $path) {
        echo "<li>" . $path . "</li>";
    }
    echo "</ul>";
}

// Show current php.ini content
if ($phpIniPath && file_exists($phpIniPath)) {
    echo "<h2>Current php.ini GD Configuration</h2>";
    $iniContent = file_get_contents($phpIniPath);
    
    // Look for GD-related lines
    $lines = explode("\n", $iniContent);
    $gdLines = [];
    foreach ($lines as $lineNum => $line) {
        if (stripos($line, 'gd') !== false) {
            $gdLines[] = ($lineNum + 1) . ': ' . htmlspecialchars($line);
        }
    }
    
    if (!empty($gdLines)) {
        echo "<p><strong>GD-related lines in php.ini:</strong></p>";
        echo "<pre>";
        foreach ($gdLines as $line) {
            echo $line . "\n";
        }
        echo "</pre>";
    } else {
        echo "<p class='warning'>No GD-related lines found in php.ini</p>";
    }
}

// Instructions
echo "<h2>How to Fix GD Extension</h2>";

if ($phpIniPath && file_exists($phpIniPath)) {
    echo "<h3>Method 1: Edit php.ini File</h3>";
    echo "<ol>";
    echo "<li>Open the php.ini file: <code>" . $phpIniPath . "</code></li>";
    echo "<li>Find the line: <code>;extension=gd</code></li>";
    echo "<li>Remove the semicolon to make it: <code>extension=gd</code></li>";
    echo "<li>Save the file</li>";
    echo "<li>Restart Apache/XAMPP</li>";
    echo "</ol>";
    
    echo "<h3>Method 2: Add Extension Line</h3>";
    echo "<p>If the extension=gd line doesn't exist, add this line to the [PHP] section:</p>";
    echo "<pre>extension=gd</pre>";
    
    echo "<h3>Method 3: Check Extension File</h3>";
    if ($gdDllFound) {
        echo "<p class='success'>GD extension file exists: " . $gdDllPath . "</p>";
        echo "<p>Make sure the php.ini file points to the correct extension directory:</p>";
        echo "<pre>extension_dir = \"" . dirname($gdDllPath) . "\"</pre>";
    } else {
        echo "<p class='error'>GD extension file not found. You may need to:</p>";
        echo "<ul>";
        echo "<li>Reinstall XAMPP with GD support</li>";
        echo "<li>Download GD extension for PHP " . $phpVersion . "</li>";
        echo "<li>Check if GD is compiled into PHP</li>";
        echo "</ul>";
    }
} else {
    echo "<p class='error'>Could not locate php.ini file. Please:</p>";
    echo "<ul>";
    echo "<li>Check XAMPP installation</li>";
    echo "<li>Look for php.ini in XAMPP directory</li>";
    echo "<li>Check if PHP is properly configured</li>";
    echo "</ul>";
}

// Alternative solutions
echo "<h2>Alternative Solutions</h2>";
echo "<h3>Option 1: Use ImageMagick Extension</h3>";
echo "<p>If GD is not available, you can use ImageMagick instead:</p>";
echo "<pre>extension=imagick</pre>";

echo "<h3>Option 2: Reinstall XAMPP</h3>";
echo "<p>Download the latest XAMPP version that includes GD extension by default.</p>";

echo "<h3>Option 3: Use Fallback Mode</h3>";
echo "<p>The OCR system will work in fallback mode without GD extension, but with limited image processing capabilities.</p>";

// Test after fix
echo "<h2>Test After Fix</h2>";
echo "<p>After making changes, test the fix by running:</p>";
echo "<pre>php ocr/simple_ocr_test.php</pre>";
echo "<p>Or visit: <a href='simple_ocr_test.php'>Simple OCR Test</a></p>";

echo "</body></html>";
?>
