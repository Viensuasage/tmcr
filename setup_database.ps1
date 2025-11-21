# PowerShell script to set up TMCR GIS Database
Write-Host "Setting up TMCR GIS Database..." -ForegroundColor Green
Write-Host ""

# Change to XAMPP directory
Set-Location "C:\xampp123"

# Start MySQL in background
Write-Host "Starting MySQL service..." -ForegroundColor Cyan
$mysqlProcess = Start-Process -FilePath ".\mysql\bin\mysqld.exe" -ArgumentList "--console" -PassThru -WindowStyle Hidden

# Wait a moment for MySQL to start
Start-Sleep -Seconds 5

# Check if MySQL is running
$portCheck = netstat -an | Select-String ":3306"
if ($portCheck) {
    Write-Host "✅ MySQL is running on port 3306" -ForegroundColor Green
} else {
    Write-Host "❌ MySQL failed to start" -ForegroundColor Red
    Write-Host "Please start MySQL manually from XAMPP Control Panel" -ForegroundColor Yellow
    exit 1
}

Write-Host ""
Write-Host "Creating database and importing data..." -ForegroundColor Cyan

# Create database
try {
    & ".\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS tmcr_gis_db;"
    Write-Host "✅ Database created successfully" -ForegroundColor Green
} catch {
    Write-Host "❌ Failed to create database: $($_.Exception.Message)" -ForegroundColor Red
}

# Import SQL file
$sqlFile = "C:\Users\delta\Downloads\u520834156_dbtmcr25 (5).sql"
if (Test-Path $sqlFile) {
    try {
        & ".\mysql\bin\mysql.exe" -u root tmcr_gis_db -e "source $sqlFile"
        Write-Host "✅ Database imported successfully" -ForegroundColor Green
    } catch {
        Write-Host "❌ Failed to import database: $($_.Exception.Message)" -ForegroundColor Red
    }
} else {
    Write-Host "❌ SQL file not found at: $sqlFile" -ForegroundColor Red
    Write-Host "Please make sure the SQL file is in the Downloads folder" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "Database setup complete!" -ForegroundColor Green
Write-Host "You can now access:" -ForegroundColor Yellow
Write-Host "- phpMyAdmin: http://localhost/phpmyadmin" -ForegroundColor White
Write-Host "- Your application: http://localhost/capstone1/" -ForegroundColor White
Write-Host ""
Write-Host "Press any key to exit..."
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
