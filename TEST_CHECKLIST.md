# ✅ Unit Value Forecasting - Test Checklist

## 🚀 Quick Start Testing (5 minutes)

### **Step 1: Start Everything** (2 min)
```bash
# Option A: Quick Start (Recommended)
Double-click: QUICK_START.bat

# Option B: Manual Start
1. Start XAMPP (Apache + MySQL)
2. Double-click: start_flask_ml.bat
```

**✅ Expected Result:**
- Flask server running on port 5000
- No error messages in console
- Console shows "Running on http://0.0.0.0:5000"

---

### **Step 2: Run Automated Tests** (1 min)
```
Open in browser: http://localhost/capstone1/test_unit_value_forecast.php
```

**✅ Check These:**
- [ ] Test 1: Service Availability - ✅ PASSED
- [ ] Test 2: Residential Forecast - ✅ PASSED
- [ ] Test 3: Commercial Forecast - ✅ PASSED
- [ ] Test 4: Agricultural Forecast - ✅ PASSED
- [ ] Test 5: Dashboard Data - ✅ PASSED
- [ ] Test 6: Unit Value Trends - ✅ PASSED

**❌ If Any Test Fails:**
- Check Flask server is running
- Check XAMPP is running
- Refresh the page

---

### **Step 3: Test Flask Dashboard** (1 min)
```
Open in browser: http://localhost:5000
```

**✅ Check These:**
- [ ] Dashboard loads without errors
- [ ] Property count displays
- [ ] Map shows properties
- [ ] Form is interactive
- [ ] Submit form returns forecast

**Quick Test:**
1. Property Type: Residential
2. Area: 100
3. Forecast Period: 12 months
4. Click "Forecast Unit Value"
5. ✅ Result shows unit value forecast in ₱/sqm

---

### **Step 4: Test PHP Integration** (1 min)
```
Open in browser: http://localhost/capstone1/ml_integration.php
```

**✅ Check These:**
- [ ] Page loads without PHP errors
- [ ] Service status shows "Available"
- [ ] Form is visible and functional
- [ ] Submit returns forecast
- [ ] Dashboard button works

---

## 📊 Detailed Testing Checklist

### **A. Flask Server Tests**

#### A1. Server Startup
- [ ] Flask server starts without errors
- [ ] Console shows correct port (5000)
- [ ] No Python import errors
- [ ] Database connection successful

#### A2. Dashboard Features
- [ ] Main dashboard loads (http://localhost:5000)
- [ ] Total properties card displays count
- [ ] Unit Value Forecasting status shows
- [ ] Property map displays
- [ ] Map markers are clickable
- [ ] Barangay distribution shows

#### A3. Unit Value Forecasting Form
- [ ] Property type dropdown works
- [ ] Area input accepts numbers
- [ ] Forecast period selector works
- [ ] Latitude/longitude inputs work
- [ ] Submit button is clickable
- [ ] Form validation works
- [ ] Results display correctly
- [ ] Results show unit value in ₱/sqm

---

### **B. PHP Integration Tests**

#### B1. Integration Page
- [ ] ml_integration.php loads without errors
- [ ] No PHP warnings or errors
- [ ] Service status check works
- [ ] Test form displays

#### B2. Forecast Form
- [ ] Form fields are interactive
- [ ] Forecast period dropdown works
- [ ] Submit triggers AJAX request
- [ ] Success message displays
- [ ] Error handling works

#### B3. Dashboard Data
- [ ] Dashboard button loads data
- [ ] Property cards display
- [ ] Statistics show correctly
- [ ] No JavaScript errors

---

### **C. API Endpoint Tests**

#### C1. Dashboard API
```
URL: http://localhost:5000/api/unit-value-dashboard
```
- [ ] Returns valid JSON
- [ ] `success: true`
- [ ] Has `insights` object
- [ ] Total properties count present
- [ ] Unit Value Forecasting status present

#### C2. Trends API
```
URL: http://localhost:5000/api/unit-value-trends
```
- [ ] Returns valid JSON
- [ ] Has `unit_value_trends` object
- [ ] Growth rate present
- [ ] Forecast accuracy present

#### C3. GeoJSON API
```
URL: http://localhost:5000/api/geojson
```
- [ ] Returns GeoJSON format
- [ ] Has features array
- [ ] Properties have coordinates
- [ ] Geometry is valid

#### C4. Forecast API (POST)
```
Method: POST
URL: http://localhost:5000/api/forecast-unit-value
Body: {"property_type":"residential","area":100,"months_ahead":12}
```
- [ ] Accepts POST requests
- [ ] Returns JSON response
- [ ] Has `unit_value_forecast` field
- [ ] Forecast period matches request
- [ ] Confidence value present

---

### **D. Integration Tests**

#### D1. Test Script
```
URL: http://localhost/capstone1/test_unit_value_forecast.php
```
- [ ] All 6 tests pass
- [ ] No PHP errors
- [ ] Quick links work
- [ ] Refresh button works

#### D2. Property Type Tests
- [ ] Residential forecast works
- [ ] Commercial forecast works
- [ ] Agricultural forecast works
- [ ] Different areas work
- [ ] Different forecast periods work

#### D3. Error Handling
- [ ] Service unavailable shows error
- [ ] Invalid data shows error
- [ ] Network errors handled
- [ ] Timeout errors handled

---

## 🐛 Troubleshooting Tests

### **If Flask Server Won't Start:**
```bash
# Test 1: Check Python
py --version
# Expected: Python 3.x.x

# Test 2: Check Dependencies
py -c "import flask; print('Flask OK')"
py -c "import pandas; print('Pandas OK')"
py -c "import numpy; print('Numpy OK')"

# Test 3: Check Port
netstat -ano | findstr :5000
# Should be empty if port is free
```

---

### **If PHP Integration Fails:**
```php
// Test 1: Check cURL
<?php
if (function_exists('curl_version')) {
    echo "cURL is enabled";
} else {
    echo "cURL is NOT enabled";
}
?>

// Test 2: Test Connection
<?php
$ch = curl_init('http://localhost:5000/api/unit-value-dashboard');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$result = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "HTTP Code: " . $http_code;
?>
```

---

### **If API Returns Errors:**
```bash
# Test 1: Check Flask Console
# Look for error messages in the Flask server window

# Test 2: Test with cURL
curl http://localhost:5000/api/unit-value-dashboard

# Test 3: Check Database
# Verify XAMPP MySQL is running
# Check database name is 'capstone1'
```

---

## ✅ Success Criteria

**Your Unit Value Forecasting integration is working correctly when:**

1. ✅ **All automated tests pass** (test_unit_value_forecast.php)
2. ✅ **Flask dashboard loads** and displays data
3. ✅ **Forecast form works** and returns unit values
4. ✅ **PHP integration page** connects successfully
5. ✅ **All API endpoints** return valid JSON
6. ✅ **Property map** displays with markers
7. ✅ **No errors** in Flask console
8. ✅ **No errors** in browser console (F12)

---

## 📈 Performance Tests

### **Response Time Tests:**
- [ ] Dashboard loads in < 2 seconds
- [ ] API responses in < 500ms
- [ ] Forecast calculation < 1 second
- [ ] Map renders in < 3 seconds

### **Load Tests:**
- [ ] Multiple concurrent forecasts work
- [ ] Dashboard refresh works repeatedly
- [ ] No memory leaks after extended use

---

## 🎯 Final Verification

### **Complete System Test:**
1. [ ] Start XAMPP
2. [ ] Start Flask server
3. [ ] Open test page - all tests pass
4. [ ] Open Flask dashboard - loads correctly
5. [ ] Submit forecast form - returns result
6. [ ] Open PHP integration - connects successfully
7. [ ] Test all API endpoints - all respond
8. [ ] Check Flask console - no errors
9. [ ] Check browser console - no errors
10. [ ] Stop and restart - everything still works

---

## 📊 Test Results Template

```
Date: _______________
Tester: _______________

Quick Start Tests:
[ ] PASS / [ ] FAIL - Flask Server Starts
[ ] PASS / [ ] FAIL - Automated Tests Pass
[ ] PASS / [ ] FAIL - Flask Dashboard Works
[ ] PASS / [ ] FAIL - PHP Integration Works

Detailed Tests:
[ ] PASS / [ ] FAIL - All API Endpoints
[ ] PASS / [ ] FAIL - All Property Types
[ ] PASS / [ ] FAIL - All Forecast Periods
[ ] PASS / [ ] FAIL - Error Handling

Overall Status:
[ ] ✅ READY FOR PRODUCTION
[ ] ⚠️ MINOR ISSUES
[ ] ❌ MAJOR ISSUES

Notes:
_________________________________
_________________________________
```

---

## 🚀 Ready for Production?

**Before deploying to production, ensure:**
- [ ] All tests pass consistently
- [ ] No errors in logs
- [ ] Performance is acceptable
- [ ] Error handling works
- [ ] Documentation is complete
- [ ] Backup system in place
- [ ] Monitoring configured

**Your Unit Value Forecasting system is ready!** 🎉

