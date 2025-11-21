@echo off
echo 📈 Starting Flask Unit Value Forecasting Server...
echo.

REM Check if Python is available
python --version >nul 2>&1
if %errorlevel% neq 0 (
    echo ❌ Python not found. Please install Python first.
    pause
    exit /b 1
)

REM Check if Flask is installed
python -c "import flask" >nul 2>&1
if %errorlevel% neq 0 (
    echo 📦 Installing Flask and dependencies...
    pip install flask flask-sqlalchemy flask-cors pandas numpy
)

REM Navigate to Flask app directory
cd flask_app

REM Start Flask server
echo 🚀 Starting Flask Unit Value Forecasting Server...
echo 📈 Unit Value Forecasting Models: Available
echo 🌐 Server: http://localhost:5000
echo 📡 API: http://localhost:5000/api/
echo 🔗 PHP Integration: http://localhost:5000/php-integration/
echo 🎯 Focus: Unit Value Forecasting for Property Assessment
echo.
echo Press Ctrl+C to stop the server
echo.

python app.py

pause
