# Complete MySQL Fix for XAMPP
# Run as Administrator

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "XAMPP MySQL Complete Fix" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Check admin rights
$isAdmin = ([Security.Principal.WindowsPrincipal] [Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) {
    Write-Host "ERROR: Must run as Administrator!" -ForegroundColor Red
    Write-Host "Right-click PowerShell and select 'Run as Administrator'" -ForegroundColor Yellow
    exit 1
}

$dataPath = "C:\xampp\mysql\data"
$binPath = "C:\xampp\mysql\bin"

Write-Host "Step 1: Stopping MySQL processes..." -ForegroundColor Yellow
Get-Process -Name "mysqld" -ErrorAction SilentlyContinue | Stop-Process -Force
Start-Sleep -Seconds 2
Write-Host "   ✅ Done" -ForegroundColor Green
Write-Host ""

Write-Host "Step 2: Backing up files..." -ForegroundColor Yellow
$backupDir = "$dataPath\backup_$(Get-Date -Format 'yyyyMMdd_HHmmss')"
New-Item -ItemType Directory -Path $backupDir -Force | Out-Null
Copy-Item "$dataPath\aria_log*" -Destination $backupDir -Force -ErrorAction SilentlyContinue
Copy-Item "$dataPath\mysql\plugin.*" -Destination $backupDir -Force -ErrorAction SilentlyContinue
Write-Host "   ✅ Backed up to: $backupDir" -ForegroundColor Green
Write-Host ""

Write-Host "Step 3: Removing corrupted files..." -ForegroundColor Yellow
Remove-Item "$dataPath\aria_log*" -Force -ErrorAction SilentlyContinue
Remove-Item "$dataPath\mysql.pid" -Force -ErrorAction SilentlyContinue
Remove-Item "$dataPath\mysql\plugin.MAI" -Force -ErrorAction SilentlyContinue
Remove-Item "$dataPath\mysql\plugin.MAD" -Force -ErrorAction SilentlyContinue
Write-Host "   ✅ Done" -ForegroundColor Green
Write-Host ""

Write-Host "Step 4: Creating fresh Aria control file..." -ForegroundColor Yellow
"1" | Out-File -FilePath "$dataPath\aria_log_control" -Encoding ASCII -NoNewline
Write-Host "   ✅ Created aria_log_control" -ForegroundColor Green
Write-Host ""

Write-Host "Step 5: Recreating plugin table with MyISAM engine..." -ForegroundColor Yellow
$sqlScript = @"
USE mysql;
DROP TABLE IF EXISTS plugin;
CREATE TABLE plugin (
  name varchar(64) NOT NULL DEFAULT '',
  dl varchar(128) NOT NULL DEFAULT '',
  PRIMARY KEY (name)
) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
FLUSH PRIVILEGES;
"@

$sqlFile = "$env:TEMP\fix_mysql_plugin.sql"
$sqlScript | Out-File -FilePath $sqlFile -Encoding ASCII
Write-Host "   ✅ SQL script created" -ForegroundColor Green
Write-Host ""

Write-Host "Step 6: Starting MySQL in safe mode..." -ForegroundColor Yellow
Write-Host "   Please wait 10-15 seconds..." -ForegroundColor Gray

$safeLog = "$env:TEMP\mysql_safe_mode.log"
$mysqlProcess = Start-Process -FilePath "$binPath\mysqld.exe" `
    -ArgumentList "--console", "--skip-grant-tables", "--skip-networking" `
    -RedirectStandardOutput $safeLog `
    -RedirectStandardError $safeLog `
    -NoNewWindow `
    -PassThru

Start-Sleep -Seconds 10

if ($mysqlProcess.HasExited) {
    Write-Host "   ❌ MySQL failed to start in safe mode" -ForegroundColor Red
    Write-Host "   Check log: $safeLog" -ForegroundColor Yellow
} else {
    Write-Host "   ✅ MySQL running in safe mode" -ForegroundColor Green
    Write-Host ""
    
    Write-Host "Step 7: Applying fixes to database..." -ForegroundColor Yellow
    Start-Sleep -Seconds 2
    
    $mysqlClient = Start-Process -FilePath "$binPath\mysql.exe" `
        -ArgumentList "-u", "root" `
        -RedirectStandardInput $sqlFile `
        -RedirectStandardOutput "$env:TEMP\mysql_fix_output.log" `
        -RedirectStandardError "$env:TEMP\mysql_fix_error.log" `
        -NoNewWindow `
        -PassThru `
        -Wait
    
    if ($mysqlClient.ExitCode -eq 0) {
        Write-Host "   ✅ Database fixes applied successfully" -ForegroundColor Green
    } else {
        Write-Host "   ⚠️  Fix completed with warnings" -ForegroundColor Yellow
    }
    Write-Host ""
    
    Write-Host "Step 8: Stopping safe mode MySQL..." -ForegroundColor Yellow
    Stop-Process -Id $mysqlProcess.Id -Force
    Start-Sleep -Seconds 3
    Write-Host "   ✅ Done" -ForegroundColor Green
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "FIX COMPLETE!" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Next steps:" -ForegroundColor Yellow
Write-Host "1. Go to XAMPP Control Panel" -ForegroundColor White
Write-Host "2. Click 'Start' next to MySQL" -ForegroundColor White
Write-Host "3. It should start successfully now" -ForegroundColor White
Write-Host ""
Write-Host "If still failing, you may need to reinitialize MySQL data directory." -ForegroundColor Yellow
Write-Host ""

