# Python Installation Guide for Property Forecasting ML System

## Step 1: Download Python

### Option A: Official Python Website (Recommended)
1. Go to: **https://www.python.org/downloads/**
2. **Click the big yellow "Download Python 3.x.x" button** (the main download button on the homepage)
   - ⚠️ **DO NOT download from search results** - those might show old release candidates
   - Look for the **STABLE RELEASE** version (e.g., Python 3.12.7, Python 3.13.2, etc.)
   - Avoid versions with "rc" (release candidate) or "beta" in the name
3. This will download the latest **stable** Python version

### Option B: Microsoft Store (Easiest for Windows) - RECOMMENDED
1. Open Microsoft Store
2. Search for **"Python 3.12"** or **"Python 3.13"**
3. Look for the one that says "Python Software Foundation" (the official one)
4. Click "Install"
5. ✅ This automatically installs the stable version

## Step 2: Install Python

### If downloaded from python.org:
1. Double-click the downloaded `.exe` file
2. ⚠️ **IMPORTANT**: Check the box "Add Python to PATH" at the bottom
3. Click "Install Now"
4. Wait for installation to complete
5. Click "Close"

### If using Microsoft Store:
- Just click Install - it's automatic!

## Step 3: Verify Python Installation

1. Open Command Prompt or PowerShell
2. Type: `py --version` (Windows) or `python --version`
3. You should see: `Python 3.x.x`

If you see the version number, Python is installed correctly! ✅

## Step 4: Install Required Packages

1. Open Command Prompt or PowerShell in your project folder:
   ```
   cd C:\xampp\htdocs\capstone1
   ```

2. Run the installation script:
   ```
   property_trend_analysis\install_python_deps.bat
   ```

   **OR** manually install each package:
   ```
   py -m pip install pymysql
   py -m pip install pandas
   py -m pip install numpy
   py -m pip install statsmodels
   ```

## Step 5: Verify Installation

Test if everything works:

1. Navigate to your project folder:
   ```
   cd C:\xampp\htdocs\capstone1
   ```

2. Test the Python script:
   ```
   py property_trend_analysis\ml_forecast_api.py Land Building Machinery
   ```

   You should see JSON output with forecast rates.

## Troubleshooting

### "Python was not found" Error
- Make sure you checked "Add Python to PATH" during installation
- Restart your computer after installation
- Try using `python` instead of `py`
- Try using `python3` instead of `py`

### "pip is not recognized"
- Run: `py -m ensurepip --upgrade`
- Or reinstall Python and check "Add Python to PATH"

### "pymysql module not found"
- Run: `py -m pip install pymysql --user`
- If using XAMPP, make sure you're running Command Prompt as Administrator

### "Cannot connect to database"
- Make sure MySQL is running in XAMPP
- Check database name matches: `u520834156_DBtmcr25`
- Verify MySQL username: `root` and password: `` (empty)

## Quick Test Commands

```bash
# Check Python version
py --version

# Check if packages are installed
py -m pip list | findstr "pymysql pandas numpy statsmodels"

# Test database connection (from Python)
py -c "import pymysql; print('pymysql OK')"
```

## For Online Server Deployment

If deploying to an online server, you'll need:
1. Python 3.x installed on the server
2. Access to install packages via pip
3. pymysql, pandas, numpy, statsmodels installed
4. Database credentials updated in `ml_forecast_api.py`

## Note

- The system will work even without Python (PHP fallback)
- Python ML provides more advanced predictions (ARIMA)
- Both methods use the same historical data from database

