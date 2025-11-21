# Quick MySQL Issue Checker for XAMPP
Write-Host "Checking MySQL Configuration and Logs..." -ForegroundColor Cyan
Write-Host ""

# Check if XAMPP MySQL exists
$xamppPath = "C:\xampp"
if (-not (Test-Path $xamppPath)) {
    Write-Host "❌ XAMPP not found at C:\xampp" -ForegroundColor Red
    Write-Host "Please update the path in this script" -ForegroundColor Yellow
    exit
}

# Check MySQL data directory
$dataPath = "C:\xampp\mysql\data"
if (-not (Test-Path $dataPath)) {
    Write-Host "❌ MySQL data directory not found!" -ForegroundColor Red
    exit
}

# Find and read the latest error log
Write-Host "Looking for MySQL error logs..." -ForegroundColor Yellow
$errorLogs = Get-ChildItem -Path "$dataPath\*.err" -ErrorAction SilentlyContinue

if ($errorLogs) {
    $latestLog = $errorLogs | Sort-Object LastWriteTime -Descending | Select-Object -First 1
    Write-Host "✅ Found error log: $($latestLog.Name)" -ForegroundColor Green
    Write-Host "Last modified: $($latestLog.LastWriteTime)" -ForegroundColor Gray
    Write-Host ""
    Write-Host "========================================" -ForegroundColor Cyan
    Write-Host "LAST 30 LINES OF ERROR LOG:" -ForegroundColor Cyan
    Write-Host "========================================" -ForegroundColor Cyan
    Get-Content $latestLog.FullName -Tail 30
    Write-Host ""
} else {
    Write-Host "⚠️  No .err log file found" -ForegroundColor Yellow
    Write-Host "Checking for other log files..." -ForegroundColor Yellow
    
    # Check for other log files
    $allLogs = Get-ChildItem -Path "$dataPath\*.log" -ErrorAction SilentlyContinue
    if ($allLogs) {
        Write-Host "Found log files:" -ForegroundColor Green
        $allLogs | ForEach-Object {
            Write-Host "  - $($_.Name) (Modified: $($_.LastWriteTime))" -ForegroundColor Gray
        }
    }
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "CHECKING COMMON ISSUES:" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Check if ibdata1 exists (critical MySQL file)
$ibdata1 = "$dataPath\ibdata1"
if (Test-Path $ibdata1) {
    Write-Host "✅ ibdata1 file exists" -ForegroundColor Green
} else {
    Write-Host "❌ ibdata1 file MISSING - This is critical!" -ForegroundColor Red
    Write-Host "   MySQL data directory may be corrupted or incomplete" -ForegroundColor Yellow
}

# Check if mysql folder exists in data directory
$mysqlFolder = "$dataPath\mysql"
if (Test-Path $mysqlFolder) {
    Write-Host "✅ mysql system database folder exists" -ForegroundColor Green
} else {
    Write-Host "❌ mysql system database folder MISSING!" -ForegroundColor Red
}

# Check my.ini file
$myIni = "C:\xampp\mysql\bin\my.ini"
if (Test-Path $myIni) {
    Write-Host "✅ my.ini configuration file exists" -ForegroundColor Green
    
    # Check for port setting
    $portLine = Select-String -Path $myIni -Pattern "^port\s*=" | Select-Object -First 1
    if ($portLine) {
        Write-Host "   Port setting: $($portLine.Line.Trim())" -ForegroundColor Gray
    }
} else {
    Write-Host "⚠️  my.ini not found" -ForegroundColor Yellow
}

# Check for common error patterns in log
if ($latestLog) {
    $logContent = Get-Content $latestLog.FullName -Raw
    Write-Host ""
    Write-Host "Common Error Patterns Detected:" -ForegroundColor Yellow
    
    if ($logContent -match "InnoDB") {
        Write-Host "  ⚠️  InnoDB-related error detected" -ForegroundColor Yellow
    }
    if ($logContent -match "corrupt|corrupted") {
        Write-Host "  ❌ CORRUPTION detected in log!" -ForegroundColor Red
        Write-Host "     You may need to reinitialize MySQL data directory" -ForegroundColor Yellow
    }
    if ($logContent -match "port.*already.*use|bind.*address") {
        Write-Host "  ⚠️  Port binding issue detected" -ForegroundColor Yellow
    }
    if ($logContent -match "access.*denied|permission") {
        Write-Host "  ⚠️  Permission issue detected" -ForegroundColor Yellow
    }
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "NEXT STEPS:" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "1. Review the error log above for specific error messages" -ForegroundColor White
Write-Host "2. If you see 'corrupt' or missing ibdata1, you may need to reinitialize MySQL" -ForegroundColor White
Write-Host "3. Check FIX_MYSQL_XAMPP.md for detailed solutions" -ForegroundColor White
Write-Host ""

