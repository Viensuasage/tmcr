@echo off
echo ========================================
echo OCR System Check
echo ========================================
echo.

echo Checking PHP...
php -v
echo.

echo Checking GD Extension...
php -r "echo 'GD: ' . (extension_loaded('gd') ? 'LOADED' : 'NOT LOADED') . PHP_EOL;"
echo.

echo Checking Tesseract...
tesseract --version
echo.

echo Checking PHP INI...
php -r "echo 'INI: ' . php_ini_loaded_file() . PHP_EOL;"
echo.

echo ========================================
echo SUMMARY:
echo ========================================
echo.
echo If GD shows "NOT LOADED":
echo 1. Open C:\xampp\php\php.ini
echo 2. Find: ;extension=gd
echo 3. Change to: extension=gd
echo 4. Save and restart Apache
echo.
echo If Tesseract shows error:
echo 1. Install Tesseract OCR
echo 2. Add to PATH environment variable
echo.
pause
