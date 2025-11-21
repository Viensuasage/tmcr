# PowerShell script to start XAMPP MySQL
Write-Host "Starting XAMPP MySQL Service..." -ForegroundColor Green
Write-Host ""

# Change to XAMPP directory
Set-Location "C:\xampp123"

# Check if MySQL is already running
$mysqlProcess = Get-Process -Name "mysqld" -ErrorAction SilentlyContinue
if ($mysqlProcess) {
    Write-Host "MySQL is already running!" -ForegroundColor Yellow
    Write-Host "Process ID: $($mysqlProcess.Id)" -ForegroundColor Yellow
} else {
    Write-Host "Starting MySQL daemon..." -ForegroundColor Cyan
    try {
        Start-Process -FilePath ".\mysql\bin\mysqld.exe" -ArgumentList "--console" -WindowStyle Normal
        Write-Host "MySQL started successfully!" -ForegroundColor Green
    } catch {
        Write-Host "Failed to start MySQL: $($_.Exception.Message)" -ForegroundColor Red
    }
}

Write-Host ""
Write-Host "Checking if MySQL is listening on port 3306..." -ForegroundColor Cyan
$portCheck = netstat -an | Select-String ":3306"
if ($portCheck) {
    Write-Host "✅ MySQL is listening on port 3306" -ForegroundColor Green
} else {
    Write-Host "❌ MySQL is not listening on port 3306" -ForegroundColor Red
}

Write-Host ""
Write-Host "You can now access:" -ForegroundColor Yellow
Write-Host "- phpMyAdmin: http://localhost/phpmyadmin" -ForegroundColor White
Write-Host "- Your application: http://localhost/capstone1/" -ForegroundColor White
Write-Host ""
Write-Host "Press any key to exit..."
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
