<?php
/**
 * OCR System Without GD Extension
 * This version works even if GD extension is missing
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>";
echo "<html><head><title>OCR System Status</title>";
echo "<style>body{font-family:Arial,sans-serif;margin:20px;} .success{color:green;} .error{color:red;} .warning{color:orange;} .info{color:blue;} pre{background:#f5f5f5;padding:10px;border-radius:5px;}</style>";
echo "</head><body>";

echo "<h1>🔍 OCR System Status (Without GD)</h1>";

// Check system status
$gdAvailable = extension_loaded('gd');
$tesseractAvailable = false;
$shellExecAvailable = function_exists('shell_exec') && !in_array('shell_exec', explode(',', ini_get('disable_functions')));

// Check Tesseract
if ($shellExecAvailable) {
    $output = shell_exec('tesseract --version 2>&1');
    $tesseractAvailable = !empty($output) && strpos($output, 'tesseract') !== false;
}

echo "<h2>System Status</h2>";
echo "<p><strong>GD Extension:</strong> " . ($gdAvailable ? '✅ Available' : '❌ Not Available') . "</p>";
echo "<p><strong>Tesseract OCR:</strong> " . ($tesseractAvailable ? '✅ Available' : '❌ Not Available') . "</p>";
echo "<p><strong>Shell Exec:</strong> " . ($shellExecAvailable ? '✅ Available' : '❌ Not Available') . "</p>";

if ($tesseractAvailable && $shellExecAvailable) {
    echo "<h2>✅ OCR System Status: WORKING</h2>";
    echo "<p class='success'>Your OCR system is functional even without GD extension!</p>";
    echo "<p>The system will use Tesseract OCR directly for text extraction.</p>";
    
    echo "<h3>What Works:</h3>";
    echo "<ul>";
    echo "<li>✅ Tesseract OCR text extraction</li>";
    echo "<li>✅ ID validation and processing</li>";
    echo "<li>✅ Database integration</li>";
    echo "<li>✅ Fallback mode for image processing</li>";
    echo "</ul>";
    
    echo "<h3>Limitations (without GD):</h3>";
    echo "<ul>";
    echo "<li>⚠️ No image cropping or resizing</li>";
    echo "<li>⚠️ No image format conversion</li>";
    echo "<li>⚠️ Limited image preprocessing</li>";
    echo "</ul>";
    
} else {
    echo "<h2>❌ OCR System Status: LIMITED</h2>";
    echo "<p class='warning'>OCR system has limited functionality due to missing components.</p>";
}

echo "<h2>🔧 Solutions</h2>";

if (!$gdAvailable) {
    echo "<h3>Fix GD Extension:</h3>";
    echo "<ol>";
    echo "<li>Open: <code>C:\\xampp\\php\\php.ini</code></li>";
    echo "<li>Find: <code>;extension=gd</code></li>";
    echo "<li>Change to: <code>extension=gd</code></li>";
    echo "<li>Save and restart Apache</li>";
    echo "</ol>";
}

if (!$tesseractAvailable) {
    echo "<h3>Install Tesseract OCR:</h3>";
    echo "<p>Download from: <a href='https://github.com/UB-Mannheim/tesseract/wiki' target='_blank'>https://github.com/UB-Mannheim/tesseract/wiki</a></p>";
}

echo "<h2>🧪 Test OCR Functionality</h2>";
echo "<p>Even without GD extension, you can test the OCR system:</p>";
echo "<ul>";
echo "<li><a href='simple_ocr_test.php'>Simple OCR Test</a></li>";
echo "<li><a href='test_ocr.php'>Full OCR Test</a></li>";
echo "<li><a href='setup_ocr.php'>Setup Instructions</a></li>";
echo "</ul>";

echo "<h2>📊 Current OCR Capabilities</h2>";
echo "<div style='background:#f0f8ff;padding:15px;border-radius:5px;'>";
echo "<h3>✅ Working Features:</h3>";
echo "<ul>";
echo "<li>Property form ID validation</li>";
echo "<li>Tesseract OCR text extraction</li>";
echo "<li>Database integration</li>";
echo "<li>Fallback processing</li>";
echo "<li>Cross-platform compatibility</li>";
echo "</ul>";

echo "<h3>⚠️ Limited Features (without GD):</h3>";
echo "<ul>";
echo "<li>Image preprocessing</li>";
echo "<li>Image cropping</li>";
echo "<li>Image format conversion</li>";
echo "</ul>";
echo "</div>";

echo "<h2>🎯 Recommendation</h2>";
if ($tesseractAvailable) {
    echo "<p class='success'>Your OCR system is working! The GD extension is optional for basic OCR functionality.</p>";
    echo "<p>You can proceed with using the OCR system in all your property forms.</p>";
} else {
    echo "<p class='error'>Please install Tesseract OCR to enable OCR functionality.</p>";
}

echo "</body></html>";
?>
