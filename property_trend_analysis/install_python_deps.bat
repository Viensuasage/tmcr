@echo off
echo Installing Python ML Dependencies...
echo.

REM Check if Python is available
py --version >nul 2>&1
if %errorlevel% neq 0 (
    python --version >nul 2>&1
    if %errorlevel% neq 0 (
        echo ERROR: Python is not installed or not in PATH
        echo Please install Python from https://www.python.org/
        pause
        exit /b 1
    )
    set PYTHON_CMD=python
) else (
    set PYTHON_CMD=py
)

echo Using Python: %PYTHON_CMD%
echo.

REM Install required packages
echo Installing pymysql...
%PYTHON_CMD% -m pip install pymysql

echo Installing pandas...
%PYTHON_CMD% -m pip install pandas

echo Installing numpy...
%PYTHON_CMD% -m pip install numpy

echo.
echo Installing statsmodels (optional, for ARIMA)...
%PYTHON_CMD% -m pip install statsmodels

echo.
echo ========================================
echo Installation Complete!
echo ========================================
echo.
echo Required packages installed:
echo - pymysql (database connection)
echo - pandas (data processing)
echo - numpy (numerical calculations)
echo - statsmodels (ARIMA ML model)
echo.
pause

