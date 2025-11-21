@echo off
echo ========================================
echo OCR SYSTEM TEST
echo ========================================
echo.

echo Testing PHP...
php -v
echo.

echo Testing GD Extension...
php -r "echo 'GD: ' . (extension_loaded('gd') ? 'LOADED' : 'NOT LOADED') . PHP_EOL;"
echo.

echo Testing Tesseract...
tesseract --version
echo.

echo Testing Database...
php -r "try { require_once 'db_connect.php'; echo 'Database: CONNECTED' . PHP_EOL; } catch (Exception $e) { echo 'Database: ERROR' . PHP_EOL; }"
echo.

echo ========================================
echo TEST COMPLETE
echo ========================================
echo.
echo If you see errors above, fix them first.
echo Then run: php ocr/simple_test.php
echo.
pause
