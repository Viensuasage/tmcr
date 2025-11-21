@echo off
echo ========================================
echo  Unit Value Forecasting - Quick Start
echo ========================================
echo.

REM Step 1: Check XAMPP
echo [1/4] Checking XAMPP...
tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo ✅ XAMPP Apache is running
) else (
    echo ❌ XAMPP Apache is NOT running
    echo Please start XAMPP first!
    pause
    exit /b 1
)

REM Step 2: Check Python
echo.
echo [2/4] Checking Python...
py --version >nul 2>&1
if %errorlevel% equ 0 (
    py --version
    echo ✅ Python is installed
) else (
    echo ❌ Python is NOT installed
    echo Please install Python from https://www.python.org/downloads/
    pause
    exit /b 1
)

REM Step 3: Install Dependencies
echo.
echo [3/4] Installing Flask dependencies...
cd flask_app
py -m pip install --quiet flask flask-sqlalchemy flask-cors pandas numpy mysql-connector-python
if %errorlevel% equ 0 (
    echo ✅ Dependencies installed
) else (
    echo ⚠️ Some dependencies may have failed to install
)
cd ..

REM Step 4: Start Flask Server
echo.
echo [4/4] Starting Flask Unit Value Forecasting Server...
echo.
echo ========================================
echo  🚀 Server Information
echo ========================================
echo  📈 Unit Value Forecasting Dashboard: http://localhost:5000
echo  🧪 Test Page: http://localhost/capstone1/test_unit_value_forecast.php
echo  🔧 PHP Integration: http://localhost/capstone1/ml_integration.php
echo  📊 API Docs: http://localhost:5000/api/
echo ========================================
echo.
echo Press Ctrl+C to stop the server
echo.

cd flask_app
py app.py

pause

