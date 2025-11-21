<?php
// Quick GD Extension Test
echo "GD Extension Test\n";
echo "================\n";

if (extension_loaded('gd')) {
    echo "✅ GD extension is loaded!\n";
    $gdInfo = gd_info();
    echo "GD Version: " . $gdInfo['GD Version'] . "\n";
    echo "JPEG Support: " . ($gdInfo['JPEG Support'] ? 'Yes' : 'No') . "\n";
    echo "PNG Support: " . ($gdInfo['PNG Support'] ? 'Yes' : 'No') . "\n";
    echo "GIF Support: " . ($gdInfo['GIF Read Support'] ? 'Yes' : 'No') . "\n";
} else {
    echo "❌ GD extension is not loaded\n";
    echo "Please enable GD extension in php.ini\n";
}

echo "\nPHP Version: " . PHP_VERSION . "\n";
echo "Loaded INI: " . (php_ini_loaded_file() ?: 'Not found') . "\n";
?>
