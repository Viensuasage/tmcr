@echo off
echo 🔧 Flask Server Status Check
echo ================================

echo.
echo Checking if Flask server is running...
curl -s http://localhost:5000/api/test > nul 2>&1
if %errorlevel% equ 0 (
    echo ✅ Flask server is running!
    echo.
    echo Testing API endpoints...
    curl -s http://localhost:5000/api/test
    echo.
    echo.
    echo Testing PHP Integration endpoint...
    curl -s "http://localhost:5000/php-integration/forecast-unit-value?area=100&property_type=residential&property_kind=land&months_ahead=12"
    echo.
) else (
    echo ❌ Flask server is not running!
    echo.
    echo To start Flask server:
    echo 1. Open Command Prompt
    echo 2. Navigate to: cd C:\xampp\htdocs\capstone1\flask_app
    echo 3. Run: py app.py
    echo.
    echo Or use the batch file: start_flask_ml.bat
)

echo.
echo Press any key to continue...
pause > nul
