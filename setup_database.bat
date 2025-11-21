@echo off
echo Setting up TMCR GIS Database...
echo.

cd /d C:\xampp123

echo Starting MySQL service...
mysql\bin\mysqld.exe --console &
timeout /t 3 /nobreak > nul

echo.
echo Creating database and importing data...
mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS tmcr_gis_db;"
mysql\bin\mysql.exe -u root tmcr_gis_db < "C:\Users\delta\Downloads\u520834156_dbtmcr25 (5).sql"

echo.
echo Database setup complete!
echo You can now access:
echo - phpMyAdmin: http://localhost/phpmyadmin
echo - Your application: http://localhost/capstone1/
echo.
echo Press any key to exit...
pause > nul
