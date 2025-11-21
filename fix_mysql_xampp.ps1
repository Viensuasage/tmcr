# XAMPP MySQL Diagnostic and Fix Script
# Run this script as Administrator

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "XAMPP MySQL Diagnostic Tool" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Check if running as Administrator
$isAdmin = ([Security.Principal.WindowsPrincipal] [Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) {
    Write-Host "WARNING: Not running as Administrator. Some checks may fail." -ForegroundColor Yellow
    Write-Host "Right-click PowerShell and select 'Run as Administrator' for full functionality." -ForegroundColor Yellow
    Write-Host ""
}

# Step 1: Check if port 3306 is in use
Write-Host "[1] Checking if port 3306 is in use..." -ForegroundColor Yellow
$port3306 = Get-NetTCPConnection -LocalPort 3306 -ErrorAction SilentlyContinue
if ($port3306) {
    Write-Host "   ❌ Port 3306 is in use!" -ForegroundColor Red
    Write-Host "   Process ID: $($port3306.OwningProcess)" -ForegroundColor Red
    $process = Get-Process -Id $port3306.OwningProcess -ErrorAction SilentlyContinue
    if ($process) {
        Write-Host "   Process Name: $($process.ProcessName)" -ForegroundColor Red
        Write-Host "   Process Path: $($process.Path)" -ForegroundColor Red
        Write-Host ""
        Write-Host "   To fix: Stop this process or change MySQL port in my.ini" -ForegroundColor Yellow
    }
} else {
    Write-Host "   ✅ Port 3306 is available" -ForegroundColor Green
}
Write-Host ""

# Step 2: Check for MySQL Windows Services
Write-Host "[2] Checking for MySQL Windows Services..." -ForegroundColor Yellow
$mysqlServices = Get-Service | Where-Object { $_.Name -like "*mysql*" -or $_.DisplayName -like "*mysql*" }
if ($mysqlServices) {
    Write-Host "   ⚠️  Found MySQL Windows Service(s):" -ForegroundColor Yellow
    foreach ($service in $mysqlServices) {
        Write-Host "   - $($service.DisplayName) (Status: $($service.Status))" -ForegroundColor Yellow
        if ($service.Status -eq "Running") {
            Write-Host "     ❌ This service is RUNNING and may conflict with XAMPP!" -ForegroundColor Red
            Write-Host "     To fix: Stop this service and set it to Manual or Disabled" -ForegroundColor Yellow
        }
    }
} else {
    Write-Host "   ✅ No MySQL Windows Services found" -ForegroundColor Green
}
Write-Host ""

# Step 3: Check XAMPP MySQL path
Write-Host "[3] Checking XAMPP MySQL installation..." -ForegroundColor Yellow
$xamppPath = "C:\xampp"
if (Test-Path $xamppPath) {
    Write-Host "   ✅ XAMPP found at: $xamppPath" -ForegroundColor Green
    
    $mysqlPath = Join-Path $xamppPath "mysql"
    if (Test-Path $mysqlPath) {
        Write-Host "   ✅ MySQL directory found" -ForegroundColor Green
        
        $myIni = Join-Path $mysqlPath "bin\my.ini"
        if (Test-Path $myIni) {
            Write-Host "   ✅ my.ini configuration file found" -ForegroundColor Green
        } else {
            Write-Host "   ⚠️  my.ini not found at expected location" -ForegroundColor Yellow
        }
        
        $dataPath = Join-Path $mysqlPath "data"
        if (Test-Path $dataPath) {
            Write-Host "   ✅ MySQL data directory found" -ForegroundColor Green
        } else {
            Write-Host "   ❌ MySQL data directory NOT found!" -ForegroundColor Red
        }
    } else {
        Write-Host "   ❌ MySQL directory not found!" -ForegroundColor Red
    }
} else {
    Write-Host "   ❌ XAMPP not found at default location: $xamppPath" -ForegroundColor Red
    Write-Host "   Please update the script with your XAMPP installation path" -ForegroundColor Yellow
}
Write-Host ""

# Step 4: Check MySQL error log
Write-Host "[4] Checking for MySQL error logs..." -ForegroundColor Yellow
$errorLogs = @(
    "C:\xampp\mysql\data\*.err",
    "C:\xampp\mysql\data\mysql_error.log"
)
$foundLog = $false
foreach ($logPattern in $errorLogs) {
    $logs = Get-ChildItem -Path $logPattern -ErrorAction SilentlyContinue
    if ($logs) {
        $foundLog = $true
        $latestLog = $logs | Sort-Object LastWriteTime -Descending | Select-Object -First 1
        Write-Host "   ✅ Found error log: $($latestLog.FullName)" -ForegroundColor Green
        Write-Host "   Last modified: $($latestLog.LastWriteTime)" -ForegroundColor Gray
        Write-Host ""
        Write-Host "   Recent errors (last 10 lines):" -ForegroundColor Yellow
        Get-Content $latestLog.FullName -Tail 10 | ForEach-Object {
            Write-Host "   $_" -ForegroundColor Gray
        }
        break
    }
}
if (-not $foundLog) {
    Write-Host "   ⚠️  No error logs found (MySQL may not have attempted to start yet)" -ForegroundColor Yellow
}
Write-Host ""

# Summary and Recommendations
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "RECOMMENDATIONS" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

if ($port3306) {
    Write-Host "1. Port 3306 is in use. Stop the process or change MySQL port." -ForegroundColor Yellow
}

if ($mysqlServices -and ($mysqlServices | Where-Object { $_.Status -eq "Running" })) {
    Write-Host "2. MySQL Windows Service is running. Stop it and set to Manual." -ForegroundColor Yellow
    Write-Host "   Run: Stop-Service -Name '$($mysqlServices[0].Name)'" -ForegroundColor Cyan
    Write-Host "   Then set startup type to Manual in Services.msc" -ForegroundColor Cyan
}

Write-Host ""
Write-Host "Next steps:" -ForegroundColor Green
Write-Host "1. Fix the issues identified above" -ForegroundColor White
Write-Host "2. Try starting MySQL in XAMPP Control Panel" -ForegroundColor White
Write-Host "3. If still failing, check the error log for specific errors" -ForegroundColor White
Write-Host "4. See FIX_MYSQL_XAMPP.md for detailed solutions" -ForegroundColor White
Write-Host ""

