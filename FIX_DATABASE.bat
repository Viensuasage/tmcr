@echo off
echo ========================================
echo    TMCR GIS Database Fix Script
echo ========================================
echo.

echo This script will help you fix the database connection issue.
echo Please run this as Administrator for best results.
echo.

pause

echo.
echo Step 1: Starting MySQL service...
cd /d C:\xampp123\mysql\bin
start "MySQL Console" mysqld.exe --console

echo.
echo Waiting for MySQL to start...
timeout /t 10 /nobreak > nul

echo.
echo Step 2: Checking if MySQL is running...
netstat -an | findstr :3306
if %errorlevel% equ 0 (
    echo ✅ MySQL is running on port 3306
) else (
    echo ❌ MySQL is not running on port 3306
    echo.
    echo Please try the following:
    echo 1. Open XAMPP Control Panel as Administrator
    echo 2. Right-click on C:\xampp123\xampp-control.exe
    echo 3. Select "Run as administrator"
    echo 4. Click "Start" next to MySQL
    echo.
    pause
    exit /b 1
)

echo.
echo Step 3: Creating database...
mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS tmcr_gis_db;"
if %errorlevel% equ 0 (
    echo ✅ Database created successfully
) else (
    echo ❌ Failed to create database
)

echo.
echo Step 4: Importing database structure...
if exist "C:\Users\delta\Downloads\u520834156_dbtmcr25 (5).sql" (
    mysql.exe -u root tmcr_gis_db < "C:\Users\delta\Downloads\u520834156_dbtmcr25 (5).sql"
    if %errorlevel% equ 0 (
        echo ✅ Database imported successfully
    ) else (
        echo ❌ Failed to import database
    )
) else (
    echo ⚠️  SQL file not found at C:\Users\delta\Downloads\u520834156_dbtmcr25 (5).sql
    echo Please make sure the SQL file is in the Downloads folder
)

echo.
echo ========================================
echo    Database Setup Complete!
echo ========================================
echo.
echo You can now access:
echo - phpMyAdmin: http://localhost/phpmyadmin
echo - Your application: http://localhost/capstone1/
echo.
echo Press any key to exit...
pause > nul
