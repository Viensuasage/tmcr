# Python Machine Learning Setup Guide

## 🐍 Python Installation Required

Your machine learning files cannot run because **Python is not installed** on your system.

## 📋 Step-by-Step Installation

### Option 1: Microsoft Store (Recommended)
1. **Open Microsoft Store**
   - Press `Windows + R`
   - Type `ms-windows-store:` and press Enter
   - Or search "Microsoft Store" in Start menu

2. **Search for Python**
   - Search for "Python 3.11" or "Python 3.12"
   - Install the official Python package (not Python Launcher)

3. **Install and Restart**
   - Click "Install" and wait for completion
   - Restart your computer
   - Open a new PowerShell/Command Prompt

### Option 2: Official Python Website
1. **Download Python**
   - Go to: https://www.python.org/downloads/
   - Download Python 3.11 or 3.12 for Windows

2. **Install Python**
   - Run the downloaded installer
   - **CRITICAL**: Check "Add Python to PATH" checkbox
   - Click "Install Now"
   - Wait for installation to complete

3. **Verify Installation**
   - Open new PowerShell/Command Prompt
   - Type: `python --version`
   - Should show: `Python 3.11.x` or `Python 3.12.x`

## 🔧 After Python Installation

### Step 1: Navigate to ML Directory
```bash
cd C:\xampp\htdocs\capstone1\property_trend_analysis
```

### Step 2: Install Required Packages
```bash
pip install pandas numpy scikit-learn tensorflow mysql-connector-python
```

### Step 3: Test Machine Learning Model
```bash
python train_model.py
```

## 📁 Your Machine Learning Files

### Active ML System:
- **`property_trend_analysis/`** - Unit Value Forecasting
  - `train_model.py` - Main training script
  - `models/unit_value_predictor.py` - LSTM model
  - `requirements.txt` - Dependencies

### Planned ML Systems:
- **`property_regression_ai/`** - Property Valuation AI (empty)
- **`ai_ml/`** - General AI features (empty)

## 🚀 Quick Test Commands

After Python installation, run these commands:

```bash
# Test Python
python --version

# Navigate to ML directory
cd C:\xampp\htdocs\capstone1\property_trend_analysis

# Install dependencies
pip install -r requirements.txt

# Test ML model
python models/unit_value_predictor.py
```

## 🔍 Troubleshooting

### If Python Still Not Found:
1. **Restart Computer** after installation
2. **Open New Terminal** (not existing one)
3. **Check PATH**: `echo $env:PATH` (should include Python)
4. **Try Full Path**: `C:\Users\[Username]\AppData\Local\Programs\Python\Python311\python.exe`

### If Dependencies Fail:
```bash
# Upgrade pip first
python -m pip install --upgrade pip

# Install packages one by one
pip install pandas
pip install numpy
pip install scikit-learn
pip install tensorflow
pip install mysql-connector-python
```

## 📊 Expected Results

After successful setup, you should see:
- Python version displayed
- ML model training output
- Property value predictions
- Interactive forecasting dashboard

## 🎯 Next Steps

1. **Install Python** (choose one method above)
2. **Restart your computer**
3. **Open new terminal**
4. **Test with**: `python --version`
5. **Navigate to**: `cd C:\xampp\htdocs\capstone1\property_trend_analysis`
6. **Install packages**: `pip install -r requirements.txt`
7. **Run ML model**: `python train_model.py`

## 📞 Support

If you encounter issues:
1. Ensure Python is added to PATH during installation
2. Restart computer after installation
3. Use new terminal window
4. Check Python version with `python --version`

Your machine learning system is ready to go once Python is installed! 🚀
