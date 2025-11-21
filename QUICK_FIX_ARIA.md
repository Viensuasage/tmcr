# Quick Fix for Aria Recovery Error

## The Problem
Your MySQL error log shows:
```
ERROR] mysqld.exe: Aria recovery failed. Please run aria_chk -r on all Aria tables and delete all aria_log.######## files
ERROR] Could not open mysql.plugin table. Some plugins may be not loaded
ERROR] Failed to initialize plugins.
ERROR] Aborting
```

## Quick Fix (Automated)
Run the PowerShell script I created:
1. Right-click PowerShell → "Run as Administrator"
2. Navigate to your project folder: `cd C:\xampp\htdocs\capstone1`
3. Run: `.\fix_aria_recovery.ps1`

## Manual Fix (If Script Doesn't Work)

### Step 1: Stop MySQL
- Make sure MySQL is stopped in XAMPP Control Panel

### Step 2: Delete Aria Log Files
1. Navigate to: `C:\xampp\mysql\data\`
2. Delete these files:
   - `aria_log.00000001`
   - `aria_log_control`
   - Any other `aria_log.*` files

### Step 3: Run Aria Recovery
1. Open Command Prompt as Administrator
2. Navigate to: `cd C:\xampp\mysql\bin`
3. Run recovery on the plugin table:
   ```
   aria_chk.exe -r C:\xampp\mysql\data\mysql\plugin.MAI
   ```

### Step 4: Remove Stale PID File
1. Delete: `C:\xampp\mysql\data\mysql.pid` (if it exists)

### Step 5: Try Starting MySQL Again
- Go back to XAMPP Control Panel and click Start on MySQL

## If Still Not Working

### Option 1: Repair mysql.plugin Table
1. Stop MySQL
2. Open Command Prompt as Administrator
3. Navigate to: `cd C:\xampp\mysql\bin`
4. Run:
   ```
   mysqld.exe --console --skip-grant-tables
   ```
5. In another Command Prompt window:
   ```
   cd C:\xampp\mysql\bin
   mysql.exe -u root
   ```
6. In MySQL, run:
   ```sql
   USE mysql;
   REPAIR TABLE plugin;
   EXIT;
   ```
7. Stop the first Command Prompt (Ctrl+C)
8. Try starting MySQL in XAMPP again

### Option 2: Reinitialize MySQL (LAST RESORT - DELETES ALL DATABASES!)
⚠️ **WARNING: This will delete ALL your databases! Backup first!**

1. **BACKUP YOUR DATABASES FIRST!**
   - Copy the entire `C:\xampp\mysql\data\` folder to a safe location
   - Or export your databases using phpMyAdmin (if you can access it)

2. Stop MySQL in XAMPP

3. Delete everything in `C:\xampp\mysql\data\` EXCEPT:
   - Keep the `mysql` folder
   - Keep the `performance_schema` folder (if exists)

4. Open Command Prompt as Administrator

5. Navigate to: `cd C:\xampp\mysql\bin`

6. Run:
   ```
   mysqld.exe --initialize-insecure --user=mysql
   ```

7. Try starting MySQL in XAMPP

8. Restore your databases from backup

## Why This Happened
The Aria storage engine (used by MariaDB/MySQL) had corrupted log files, likely due to:
- Unexpected shutdown
- System crash
- Power failure
- Disk issues

The fix removes the corrupted logs and recovers the Aria tables.

