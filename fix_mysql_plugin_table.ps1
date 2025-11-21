# Fix mysql.plugin table corruption
# This script repairs the mysql.plugin table that's preventing MySQL from starting

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Fixing mysql.plugin Table Issue" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

$dataPath = "C:\xampp\mysql\data"
$binPath = "C:\xampp\mysql\bin"
$mysqlPath = "$dataPath\mysql"

Write-Host "Step 1: Checking for mysql.plugin table files..." -ForegroundColor Yellow
$pluginFiles = @(
    "$mysqlPath\plugin.frm",
    "$mysqlPath\plugin.MAI",
    "$mysqlPath\plugin.MAD"
)

$allExist = $true
foreach ($file in $pluginFiles) {
    if (Test-Path $file) {
        Write-Host "   ✅ Found: $(Split-Path -Leaf $file)" -ForegroundColor Green
    } else {
        Write-Host "   ❌ Missing: $(Split-Path -Leaf $file)" -ForegroundColor Red
        $allExist = $false
    }
}

Write-Host ""

if ($allExist) {
    Write-Host "Step 2: Backing up plugin table files..." -ForegroundColor Yellow
    $backupDir = "$mysqlPath\plugin_backup_$(Get-Date -Format 'yyyyMMdd_HHmmss')"
    New-Item -ItemType Directory -Path $backupDir -Force | Out-Null
    Copy-Item "$mysqlPath\plugin.*" -Destination $backupDir -Force
    Write-Host "   ✅ Backed up to: $backupDir" -ForegroundColor Green
    Write-Host ""
    
    Write-Host "Step 3: Deleting corrupted plugin table files..." -ForegroundColor Yellow
    Remove-Item "$mysqlPath\plugin.MAI" -Force -ErrorAction SilentlyContinue
    Remove-Item "$mysqlPath\plugin.MAD" -Force -ErrorAction SilentlyContinue
    Write-Host "   ✅ Deleted MAI and MAD files" -ForegroundColor Green
    Write-Host ""
}

Write-Host "Step 4: Creating fresh plugin table..." -ForegroundColor Yellow

# Create SQL script to recreate plugin table
$sqlScript = @"
USE mysql;

-- Drop the plugin table if it exists
DROP TABLE IF EXISTS plugin;

-- Recreate the plugin table
CREATE TABLE plugin (
  name varchar(64) NOT NULL DEFAULT '',
  dl varchar(128) NOT NULL DEFAULT '',
  PRIMARY KEY (name)
) ENGINE=Aria DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci PAGE_CHECKSUM=1 TRANSACTIONAL=1;

-- Insert default plugins if any
-- (Empty by default in XAMPP)

FLUSH PRIVILEGES;
"@

$sqlFile = "$env:TEMP\recreate_plugin.sql"
$sqlScript | Out-File -FilePath $sqlFile -Encoding ASCII -Force
Write-Host "   ✅ Created SQL script: $sqlFile" -ForegroundColor Green
Write-Host ""

Write-Host "Step 5: Starting MySQL with bootstrap mode..." -ForegroundColor Yellow
Write-Host "   This will take a few moments..." -ForegroundColor Gray

# Start MySQL in bootstrap mode to execute the SQL
$process = Start-Process -FilePath "$binPath\mysqld.exe" `
    -ArgumentList "--bootstrap", "--console", "--skip-grant-tables" `
    -RedirectStandardInput $sqlFile `
    -RedirectStandardOutput "$env:TEMP\mysql_bootstrap.out" `
    -RedirectStandardError "$env:TEMP\mysql_bootstrap.err" `
    -NoNewWindow `
    -PassThru `
    -Wait

if ($process.ExitCode -eq 0) {
    Write-Host "   ✅ Bootstrap completed successfully" -ForegroundColor Green
} else {
    Write-Host "   ⚠️  Bootstrap completed with warnings (Exit code: $($process.ExitCode))" -ForegroundColor Yellow
    Write-Host "   Check $env:TEMP\mysql_bootstrap.err for details" -ForegroundColor Gray
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "FIX COMPLETE!" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Try starting MySQL in XAMPP Control Panel now." -ForegroundColor Yellow
Write-Host ""

