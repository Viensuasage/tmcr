@echo off
echo ========================================
echo GD Extension Fix for XAMPP
echo ========================================
echo.

echo Current Status:
php -r "echo 'GD Extension: ' . (extension_loaded('gd') ? 'LOADED' : 'NOT LOADED') . PHP_EOL;"
echo.

echo Checking php.ini file...
if exist "C:\xampp\php\php.ini" (
    echo ✅ php.ini found at: C:\xampp\php\php.ini
) else (
    echo ❌ php.ini not found at: C:\xampp\php\php.ini
)
echo.

echo Checking GD extension file...
if exist "C:\xampp\php\ext\php_gd.dll" (
    echo ✅ GD extension file found
) else (
    echo ❌ GD extension file NOT found
    echo This means GD is not installed in your XAMPP
)
echo.

echo ========================================
echo MANUAL FIX INSTRUCTIONS:
echo ========================================
echo.
echo 1. Open C:\xampp\php\php.ini in Notepad
echo 2. Press Ctrl+F and search for "gd"
echo 3. Find the line: ;extension=gd
echo 4. Remove the semicolon: extension=gd
echo 5. Save the file (Ctrl+S)
echo 6. Open XAMPP Control Panel
echo 7. Stop Apache, then Start Apache
echo.
echo ========================================
echo ALTERNATIVE: If GD file is missing
echo ========================================
echo.
echo Option 1: Reinstall XAMPP with GD support
echo Option 2: Download GD extension for PHP 8.0.30
echo Option 3: Use ImageMagick instead
echo.
echo ========================================
echo TEST AFTER FIX:
echo ========================================
echo.
echo Run: php ocr/test_gd_fix.php
echo Or visit: http://localhost/capstone1/ocr/test_gd_fix.php
echo.
pause
