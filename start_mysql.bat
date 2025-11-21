@echo off
echo Starting XAMPP MySQL Service...
echo.

cd /d C:\xampp123

echo Attempting to start MySQL service...
mysql\bin\mysqld.exe --console

echo.
echo If MySQL started successfully, you should see:
echo - Port 3306 should be listening
echo - You can access phpMyAdmin at http://localhost/phpmyadmin
echo.
echo Press any key to exit...
pause > nul
