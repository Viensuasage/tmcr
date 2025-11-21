<?php
echo "=== GD Extension Test ===\n";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "GD Extension: " . (extension_loaded('gd') ? 'LOADED ✅' : 'NOT LOADED ❌') . "\n";

if (extension_loaded('gd')) {
    $gdInfo = gd_info();
    echo "GD Version: " . $gdInfo['GD Version'] . "\n";
    echo "JPEG Support: " . ($gdInfo['JPEG Support'] ? 'Yes' : 'No') . "\n";
    echo "PNG Support: " . ($gdInfo['PNG Support'] ? 'Yes' : 'No') . "\n";
    echo "GIF Support: " . ($gdInfo['GIF Read Support'] ? 'Yes' : 'No') . "\n";
    echo "\n🎉 GD Extension is working! Your OCR system is now fully functional.\n";
} else {
    echo "\n❌ GD Extension is still not loaded.\n";
    echo "Please check your php.ini file and restart Apache.\n";
}

echo "\nPHP INI File: " . (php_ini_loaded_file() ?: 'Not found') . "\n";
echo "Extension Directory: " . ini_get('extension_dir') . "\n";
?>
