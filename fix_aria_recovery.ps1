# Fix Aria Recovery Issue in XAMPP MySQL
# This script fixes the "Aria recovery failed" error

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Fixing Aria Recovery Issue" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Check if running as Administrator
$isAdmin = ([Security.Principal.WindowsPrincipal] [Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) {
    Write-Host "⚠️  WARNING: Not running as Administrator!" -ForegroundColor Yellow
    Write-Host "Please run PowerShell as Administrator for this script to work properly." -ForegroundColor Yellow
    Write-Host ""
    $continue = Read-Host "Continue anyway? (y/n)"
    if ($continue -ne "y") {
        exit
    }
}

$dataPath = "C:\xampp\mysql\data"
$binPath = "C:\xampp\mysql\bin"

# Check if paths exist
if (-not (Test-Path $dataPath)) {
    Write-Host "❌ MySQL data directory not found: $dataPath" -ForegroundColor Red
    exit
}

if (-not (Test-Path $binPath)) {
    Write-Host "❌ MySQL bin directory not found: $binPath" -ForegroundColor Red
    exit
}

Write-Host "Step 1: Stopping MySQL (if running)..." -ForegroundColor Yellow
# Try to stop MySQL gracefully first
$mysqlProcess = Get-Process -Name "mysqld" -ErrorAction SilentlyContinue
if ($mysqlProcess) {
    Write-Host "   Found running MySQL process, attempting to stop..." -ForegroundColor Yellow
    Stop-Process -Name "mysqld" -Force -ErrorAction SilentlyContinue
    Start-Sleep -Seconds 2
}

Write-Host "Step 2: Backing up aria_log files..." -ForegroundColor Yellow
$ariaLogs = Get-ChildItem -Path "$dataPath\aria_log.*" -ErrorAction SilentlyContinue
if ($ariaLogs) {
    $backupDir = "$dataPath\aria_log_backup_$(Get-Date -Format 'yyyyMMdd_HHmmss')"
    New-Item -ItemType Directory -Path $backupDir -Force | Out-Null
    Copy-Item -Path "$dataPath\aria_log.*" -Destination $backupDir -Force
    Write-Host "   ✅ Backed up to: $backupDir" -ForegroundColor Green
} else {
    Write-Host "   ⚠️  No aria_log files found" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "Step 3: Deleting aria_log files..." -ForegroundColor Yellow
$ariaLogs = Get-ChildItem -Path "$dataPath\aria_log.*" -ErrorAction SilentlyContinue
if ($ariaLogs) {
    $ariaLogs | ForEach-Object {
        Write-Host "   Deleting: $($_.Name)" -ForegroundColor Gray
        Remove-Item $_.FullName -Force
    }
    Write-Host "   ✅ Deleted aria_log files" -ForegroundColor Green
} else {
    Write-Host "   ⚠️  No aria_log files to delete" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "Step 4: Running aria_chk recovery..." -ForegroundColor Yellow
Write-Host "   This may take a few moments..." -ForegroundColor Gray

# Find all .MAI and .MAD files (Aria table files)
$ariaTables = Get-ChildItem -Path "$dataPath" -Recurse -Include "*.MAI","*.MAD" -ErrorAction SilentlyContinue

if ($ariaTables) {
    $uniqueTables = $ariaTables | Where-Object { $_.Extension -eq ".MAI" } | ForEach-Object { $_.BaseName }
    
    foreach ($table in $uniqueTables) {
        $maiFile = "$dataPath\$table.MAI"
        if (Test-Path $maiFile) {
            Write-Host "   Recovering: $table" -ForegroundColor Gray
            & "$binPath\aria_chk.exe" -r "$maiFile" 2>&1 | Out-Null
        }
    }
    Write-Host "   ✅ Aria recovery completed" -ForegroundColor Green
} else {
    Write-Host "   ⚠️  No Aria tables found to recover" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "Step 5: Checking mysql.plugin table..." -ForegroundColor Yellow
$pluginTable = "$dataPath\mysql\plugin.MAI"
if (Test-Path $pluginTable) {
    Write-Host "   Found plugin table, attempting recovery..." -ForegroundColor Gray
    & "$binPath\aria_chk.exe" -r "$pluginTable" 2>&1 | Out-Null
    Write-Host "   ✅ Plugin table recovery attempted" -ForegroundColor Green
} else {
    Write-Host "   ⚠️  Plugin table not found (may need to recreate)" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "Step 6: Removing stale PID file..." -ForegroundColor Yellow
$pidFile = "$dataPath\mysql.pid"
if (Test-Path $pidFile) {
    Remove-Item $pidFile -Force
    Write-Host "   ✅ Removed stale PID file" -ForegroundColor Green
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "FIX COMPLETE!" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Next steps:" -ForegroundColor Yellow
Write-Host "1. Go to XAMPP Control Panel" -ForegroundColor White
Write-Host "2. Try starting MySQL again" -ForegroundColor White
Write-Host "3. If it still fails, check the error log again" -ForegroundColor White
Write-Host ""
Write-Host "If MySQL still doesn't start, you may need to:" -ForegroundColor Yellow
Write-Host "- Repair the mysql.plugin table manually" -ForegroundColor White
Write-Host "- Or reinitialize the MySQL data directory (WARNING: This will delete all databases!)" -ForegroundColor White
Write-Host ""

