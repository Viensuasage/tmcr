# 🧪 Unit Value Forecasting - Testing Guide

## 📋 Prerequisites
Before testing, ensure:
- ✅ XAMPP is running (Apache + MySQL)
- ✅ Python is installed (`py --version`)
- ✅ Flask dependencies are installed

## 🚀 Step-by-Step Testing

### **Step 1: Install Python Dependencies**

Open PowerShell or Command Prompt in the project folder:

```bash
# Navigate to flask_app directory
cd C:\xampp\htdocs\capstone1\flask_app

# Install required packages
py -m pip install flask flask-sqlalchemy flask-cors pandas numpy mysql-connector-python

# Verify installation
py -c "import flask, pandas, numpy; print('✅ All packages installed')"
```

---

### **Step 2: Start Flask Unit Value Forecasting Server**

**Option A - Double-click the batch file:**
```
Double-click: start_flask_ml.bat
```

**Option B - Run manually:**
```bash
cd C:\xampp\htdocs\capstone1\flask_app
py app.py
```

**Expected Output:**
```
🚀 Starting Flask Unit Value Forecasting Server...
📊 Unit Value Forecasting Models: Available / Using simplified predictions
🌐 Server: http://localhost:5000
📡 API: http://localhost:5000/api/
🔗 PHP Integration: http://localhost:5000/php-integration/
🎯 Focus: Unit Value Forecasting for Property Assessment
 * Running on http://0.0.0.0:5000
```

---

### **Step 3: Test Flask Dashboard**

#### **3.1 Open Flask Dashboard**
```
URL: http://localhost:5000
```

**What to Test:**
1. ✅ Dashboard loads without errors
2. ✅ Total properties count displays
3. ✅ Unit Value Forecasting status shows "Available" or "Simplified"
4. ✅ Property map displays
5. ✅ Barangay distribution shows

#### **3.2 Test Unit Value Forecasting Form**
On the dashboard:
1. Select **Property Type**: Residential
2. Enter **Area**: 100
3. Select **Forecast Period**: 12 months
4. Enter **Latitude**: 10.5199
5. Enter **Longitude**: 122.8458
6. Click **"📈 Forecast Unit Value"**

**Expected Result:**
```
📈 Unit Value Forecast Result
Unit Value Forecast: ₱1,012/sqm
Forecast Period: 12 months
Confidence: 85%
Model Type: Unit Value Forecasting
```

---

### **Step 4: Test PHP Integration**

#### **4.1 Open PHP Integration Page**
```
URL: http://localhost/capstone1/ml_integration.php
```

**What to Test:**
1. ✅ Page loads without PHP errors
2. ✅ Unit Value Forecasting Service Status shows "Available"
3. ✅ Test form is visible

#### **4.2 Test Unit Value Forecast Form**
1. Select **Property Type**: Commercial
2. Enter **Area**: 150
3. Select **Forecast Period**: 24 months
4. Enter **Latitude**: 10.5199
5. Enter **Longitude**: 122.8458
6. Click **"📈 Get Unit Value Forecast"**

**Expected Result:**
```
📈 Unit Value Forecast Result
Unit Value Forecast: ₱1,550/sqm
Forecast Period: 24 months
Confidence: 85%
```

#### **4.3 Test Dashboard Data**
1. Click **"Load Unit Value Forecasting Dashboard"**
2. Verify dashboard cards display:
   - Total Properties
   - With Coordinates
   - Average Area
   - Unit Value Forecasting Status

---

### **Step 5: Test API Endpoints**

#### **5.1 Test Unit Value Dashboard API**
Open in browser:
```
http://localhost:5000/api/unit-value-dashboard
```

**Expected JSON Response:**
```json
{
  "success": true,
  "insights": {
    "total_properties": 100,
    "properties_with_coordinates": 85,
    "average_area": 120.5,
    "barangay_distribution": {
      "Poblacion": 30,
      "Ma-ao": 25,
      "Bago": 20
    },
    "unit_value_forecasting_available": true,
    "forecast_accuracy": 0.85,
    "model_type": "Unit Value Forecasting"
  }
}
```

#### **5.2 Test Unit Value Trends API**
```
http://localhost:5000/api/unit-value-trends
```

**Expected JSON Response:**
```json
{
  "success": true,
  "unit_value_trends": {
    "average_area": 120.5,
    "total_properties": 100,
    "unit_value_growth_rate": 12.5,
    "forecast_accuracy": 0.85,
    "trend_direction": "increasing"
  }
}
```

#### **5.3 Test GeoJSON API**
```
http://localhost:5000/api/geojson
```

**Expected Response:**
GeoJSON format with property features

#### **5.4 Test Unit Value Forecast API (POST)**

**Using PowerShell:**
```powershell
$body = @{
    property_type = "residential"
    area = 100
    months_ahead = 12
    latitude = 10.5199
    longitude = 122.8458
} | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:5000/api/forecast-unit-value" -Method POST -Body $body -ContentType "application/json"
```

**Using cURL:**
```bash
curl -X POST http://localhost:5000/api/forecast-unit-value ^
  -H "Content-Type: application/json" ^
  -d "{\"property_type\":\"residential\",\"area\":100,\"months_ahead\":12,\"latitude\":10.5199,\"longitude\":122.8458}"
```

**Expected Response:**
```json
{
  "success": true,
  "unit_value_forecast": 1012.5,
  "forecast_period": 12,
  "confidence": 0.85,
  "model_type": "Unit Value Forecasting"
}
```

---

### **Step 6: Test PHP Integration in Your System**

#### **6.1 Create Test PHP File**

Create: `C:\xampp\htdocs\capstone1\test_unit_value_forecast.php`

```php
<?php
require_once 'ml_integration.php';

// Test Unit Value Forecasting
$ml = new MLIntegration();

echo "<h1>Unit Value Forecasting Test</h1>";

// Check if service is available
if ($ml->isMLServiceAvailable()) {
    echo "<p>✅ Unit Value Forecasting Service is Available</p>";
    
    // Test forecast
    $property_data = [
        'area' => 100,
        'property_type' => 'residential',
        'months_ahead' => 12,
        'latitude' => 10.5199,
        'longitude' => 122.8458
    ];
    
    $forecast = $ml->getUnitValueForecast($property_data);
    
    if ($forecast['success']) {
        echo "<h2>Forecast Results:</h2>";
        echo "<ul>";
        echo "<li><strong>Unit Value Forecast:</strong> ₱" . number_format($forecast['unit_value_forecast'], 2) . "/sqm</li>";
        echo "<li><strong>Forecast Period:</strong> " . $forecast['forecast_period'] . " months</li>";
        echo "<li><strong>Confidence:</strong> " . ($forecast['confidence'] * 100) . "%</li>";
        echo "<li><strong>Model Type:</strong> " . $forecast['model_type'] . "</li>";
        echo "</ul>";
    } else {
        echo "<p>❌ Forecast Error: " . $forecast['error'] . "</p>";
    }
    
    // Test dashboard
    $dashboard = $ml->getMLDashboard();
    
    if ($dashboard['success']) {
        echo "<h2>Dashboard Data:</h2>";
        echo "<ul>";
        echo "<li><strong>Total Properties:</strong> " . $dashboard['insights']['total_properties'] . "</li>";
        echo "<li><strong>With Coordinates:</strong> " . $dashboard['insights']['properties_with_coordinates'] . "</li>";
        echo "<li><strong>Average Area:</strong> " . round($dashboard['insights']['average_area']) . " sqm</li>";
        echo "<li><strong>Unit Value Forecasting:</strong> " . ($dashboard['insights']['unit_value_forecasting_available'] ? 'Available' : 'Simplified') . "</li>";
        echo "</ul>";
    }
    
} else {
    echo "<p>❌ Unit Value Forecasting Service is NOT Available</p>";
    echo "<p>Make sure Flask server is running on port 5000</p>";
}
?>
```

#### **6.2 Run the Test**
```
URL: http://localhost/capstone1/test_unit_value_forecast.php
```

**Expected Output:**
- ✅ Service availability confirmation
- ✅ Unit value forecast results
- ✅ Dashboard data display

---

### **Step 7: Integration with Existing Forms**

Test in your actual property registration forms:

**Example integration in `land_registration.php`:**

```php
<?php
require_once 'ml_integration.php';

// After property data is collected
if (isset($_POST['submit'])) {
    $ml = new MLIntegration();
    
    if ($ml->isMLServiceAvailable()) {
        $forecast_data = [
            'area' => $_POST['area'],
            'property_type' => 'land',
            'months_ahead' => 12,
            'latitude' => $_POST['latitude'],
            'longitude' => $_POST['longitude']
        ];
        
        $forecast = $ml->getUnitValueForecast($forecast_data);
        
        if ($forecast['success']) {
            $unit_value_forecast = $forecast['unit_value_forecast'];
            echo "<div class='alert alert-info'>";
            echo "📈 Forecasted Unit Value: ₱" . number_format($unit_value_forecast, 2) . "/sqm";
            echo "</div>";
        }
    }
}
?>
```

---

## ✅ Test Checklist

### **Flask Server Tests:**
- [ ] Flask server starts without errors
- [ ] Dashboard loads at `http://localhost:5000`
- [ ] Unit Value Forecasting form works
- [ ] Property map displays correctly
- [ ] All API endpoints respond

### **PHP Integration Tests:**
- [ ] PHP integration page loads at `http://localhost/capstone1/ml_integration.php`
- [ ] Service status shows "Available"
- [ ] Unit Value Forecast form submits successfully
- [ ] Dashboard data loads correctly

### **API Tests:**
- [ ] `/api/unit-value-dashboard` returns JSON
- [ ] `/api/unit-value-trends` returns trends
- [ ] `/api/forecast-unit-value` accepts POST requests
- [ ] `/api/geojson` returns property GeoJSON

### **Integration Tests:**
- [ ] `test_unit_value_forecast.php` runs successfully
- [ ] Unit value forecasts can be retrieved from existing forms
- [ ] Error handling works when service is unavailable

---

## 🐛 Common Issues & Solutions

### **Issue 1: Flask Server Won't Start**
```
Error: Python not found
```
**Solution:**
```bash
# Check Python installation
py --version

# If not found, install Python from:
# https://www.python.org/downloads/
```

---

### **Issue 2: Module Import Errors**
```
Error: ModuleNotFoundError: No module named 'flask'
```
**Solution:**
```bash
py -m pip install flask flask-sqlalchemy flask-cors pandas numpy mysql-connector-python
```

---

### **Issue 3: Port 5000 Already in Use**
```
Error: Address already in use
```
**Solution:**
```bash
# Find process using port 5000
netstat -ano | findstr :5000

# Kill the process (replace PID with actual process ID)
taskkill /PID <PID> /F

# Or change port in app.py:
app.run(debug=True, host='0.0.0.0', port=5001)
```

---

### **Issue 4: PHP Integration Returns Error**
```
Error: Unit Value Forecasting service unavailable
```
**Solution:**
1. Check Flask server is running: `http://localhost:5000`
2. Check firewall settings
3. Verify cURL is enabled in PHP (check `php.ini`)

---

### **Issue 5: Database Connection Error**
```
Error: Can't connect to MySQL server
```
**Solution:**
1. Start XAMPP MySQL
2. Check database name in `app.py`: `capstone1`
3. Check database credentials: `root` / (no password)

---

## 📊 Expected Test Results Summary

| Test | Expected Result | Status |
|------|----------------|--------|
| Flask Server Start | Server runs on port 5000 | ✅ |
| Flask Dashboard | Dashboard displays data | ✅ |
| Unit Value Forecast Form | Returns forecast value | ✅ |
| PHP Integration Page | Page loads without errors | ✅ |
| API Endpoints | All return JSON | ✅ |
| Property Map | Map displays properties | ✅ |
| Service Status | Shows "Available" | ✅ |

---

## 🎉 Success Indicators

Your Unit Value Forecasting integration is working correctly when:

1. ✅ Flask server starts without errors
2. ✅ Dashboard at `http://localhost:5000` displays property data
3. ✅ Unit value forecast form returns predictions
4. ✅ PHP integration page loads and connects to Flask
5. ✅ API endpoints return valid JSON responses
6. ✅ Property map displays with unit value overlays
7. ✅ Test PHP file shows successful forecasts

---

## 📞 Need Help?

If tests fail:
1. Check Flask server console for errors
2. Check browser console (F12) for JavaScript errors
3. Check Apache error logs in XAMPP
4. Verify all URLs are accessible
5. Ensure both XAMPP and Flask server are running

**Your Unit Value Forecasting system is ready for testing!** 🚀✨

