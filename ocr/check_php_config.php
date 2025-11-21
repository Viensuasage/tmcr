<?php
echo "PHP Configuration Check\n";
echo "======================\n";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "Loaded INI file: " . (php_ini_loaded_file() ?: 'Not found') . "\n";
echo "Additional INI files: " . (php_ini_scanned_files() ?: 'None') . "\n";
echo "GD Extension: " . (extension_loaded('gd') ? 'Loaded' : 'Not loaded') . "\n";
echo "Extension directory: " . ini_get('extension_dir') . "\n";
echo "PHP executable: " . PHP_BINARY . "\n";
echo "Current working directory: " . getcwd() . "\n";
echo "Server software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "\n";
?>
