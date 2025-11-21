@echo off
echo ========================================
echo GD Extension Fix for XAMPP
echo ========================================
echo.

echo Checking PHP configuration...
php -r "echo 'PHP INI: ' . php_ini_loaded_file() . PHP_EOL;"
echo.

echo Checking GD extension status...
php -r "echo 'GD Extension: ' . (extension_loaded('gd') ? 'Loaded' : 'Not loaded') . PHP_EOL;"
echo.

echo Checking extension directory...
php -r "echo 'Extension Dir: ' . ini_get('extension_dir') . PHP_EOL;"
echo.

echo ========================================
echo MANUAL FIX INSTRUCTIONS:
echo ========================================
echo.
echo 1. Open your php.ini file in a text editor
echo 2. Find the line: ;extension=gd
echo 3. Remove the semicolon: extension=gd
echo 4. Save the file
echo 5. Restart Apache/XAMPP
echo.
echo Common php.ini locations:
echo - C:\xampp123\php\php.ini
echo - C:\xampp\php\php.ini
echo.
echo After fixing, run: php ocr/quick_gd_test.php
echo.
pause
