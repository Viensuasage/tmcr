@echo off
REM Complete MySQL Fix for XAMPP - Run as Administrator
REM This script fixes Aria engine and plugin table corruption

echo ========================================
echo XAMPP MySQL Complete Fix
echo ========================================
echo.

REM Check for admin rights
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo ERROR: This script must be run as Administrator!
    echo Right-click this file and select "Run as administrator"
    echo.
    pause
    exit /b 1
)

echo Step 1: Stopping MySQL...
taskkill /F /IM mysqld.exe >nul 2>&1
timeout /t 2 >nul
echo    Done.
echo.

echo Step 2: Backing up current configuration...
set BACKUP_DIR=C:\xampp\mysql\data\backup_%date:~-4,4%%date:~-10,2%%date:~-7,2%_%time:~0,2%%time:~3,2%%time:~6,2%
set BACKUP_DIR=%BACKUP_DIR: =0%
mkdir "%BACKUP_DIR%" 2>nul
copy "C:\xampp\mysql\data\aria_log*" "%BACKUP_DIR%\" >nul 2>&1
copy "C:\xampp\mysql\data\mysql\plugin.*" "%BACKUP_DIR%\" >nul 2>&1
echo    Backed up to: %BACKUP_DIR%
echo.

echo Step 3: Removing corrupted files...
del /F /Q "C:\xampp\mysql\data\aria_log*" >nul 2>&1
del /F /Q "C:\xampp\mysql\data\mysql.pid" >nul 2>&1
del /F /Q "C:\xampp\mysql\data\mysql\plugin.MAI" >nul 2>&1
del /F /Q "C:\xampp\mysql\data\mysql\plugin.MAD" >nul 2>&1
echo    Done.
echo.

echo Step 4: Initializing Aria log files...
cd /d "C:\xampp\mysql\bin"
aria_log_control.exe -c >nul 2>&1
if not exist "C:\xampp\mysql\data\aria_log_control" (
    echo 1 > "C:\xampp\mysql\data\aria_log_control"
)
echo    Done.
echo.

echo Step 5: Creating SQL fix script...
set SQL_FILE=%TEMP%\fix_mysql_plugin.sql
echo USE mysql; > "%SQL_FILE%"
echo DROP TABLE IF EXISTS plugin; >> "%SQL_FILE%"
echo CREATE TABLE plugin ( >> "%SQL_FILE%"
echo   name varchar(64) NOT NULL DEFAULT '', >> "%SQL_FILE%"
echo   dl varchar(128) NOT NULL DEFAULT '', >> "%SQL_FILE%"
echo   PRIMARY KEY (name) >> "%SQL_FILE%"
echo ) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci; >> "%SQL_FILE%"
echo FLUSH PRIVILEGES; >> "%SQL_FILE%"
echo    Created: %SQL_FILE%
echo.

echo Step 6: Starting MySQL in safe mode to repair...
echo    This may take 30-60 seconds...
start /B mysqld.exe --console --skip-grant-tables --skip-networking > "%TEMP%\mysql_safe.log" 2>&1
timeout /t 10 >nul

echo Step 7: Applying database fixes...
mysql.exe -u root < "%SQL_FILE%" 2>nul
if %errorLevel% equ 0 (
    echo    ✓ Plugin table recreated successfully
) else (
    echo    ! Plugin table recreation had warnings
)
echo.

echo Step 8: Stopping safe mode MySQL...
taskkill /F /IM mysqld.exe >nul 2>&1
timeout /t 3 >nul
echo    Done.
echo.

echo ========================================
echo Fix Complete!
echo ========================================
echo.
echo Now try starting MySQL in XAMPP Control Panel.
echo.
echo If it still fails, the issue may require full reinitialization.
echo.
pause

