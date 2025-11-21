# 🔍 How to Check the Property Forecast System

## 📋 **Quick Access Links**

Copy and paste these URLs into your browser:

### **1. Owner-Specific Property Forecasts** ⭐ MAIN SYSTEM
```
http://localhost/capstone1/owner_property_value_forecast.php
```
**What it shows:**
- Each owner's individual properties
- Property-by-property 5-year forecasts
- Portfolio summary
- Uses YOUR historical data (2019-2024)

---

### **2. Exact Unit Value Forecast 2025**
```
http://localhost/capstone1/unit_value_exact_forecast_2025.php
```
**What it shows:**
- Exact peso amounts (₱/sqm)
- Current vs 2025 predicted values
- By property type and classification
- By barangay

---

### **3. Growth Rate Forecast 2025**
```
http://localhost/capstone1/property_growth_forecast_2025.php
```
**What it shows:**
- Growth rate percentages (7.2%, 6.3%, 5.0%)
- Historical trends (2019-2024)
- Multiple prediction methods (ARIMA, Exponential, Ensemble)

---

### **4. Long-Term ML Forecasting (Admin)**
```
http://localhost/capstone1/unit_value_forecasting.php
```
**What it shows:**
- Advanced ML predictions
- Multi-year trends
- Market analysis

---

### **5. Owner Dashboard Forecast (Owner View)**
```
http://localhost/capstone1/owner_unit_value_forecasting.php
```
**What it shows:**
- Owner-specific view
- Their property forecasts
- Simpler interface

---

## 🧪 **How to Test the System**

### **Step 1: Check if Pages Load**
Open each URL above and verify:
- ✅ Page loads without errors
- ✅ No PHP errors displayed
- ✅ Data appears

### **Step 2: Verify Database Connection**
Look for:
- ✅ Property data displays
- ✅ Owner names show
- ✅ Unit values appear
- ✅ Forecasts calculate

### **Step 3: Test Owner Login**

**As Owner:**
```
1. Go to: http://localhost/capstone1/owner_login.php
2. Login with owner credentials
3. Go to: http://localhost/capstone1/owner_property_value_forecast.php
4. Should see ONLY your properties
```

**As Admin:**
```
1. Go to: http://localhost/capstone1/login.php
2. Login with admin credentials
3. Go to: http://localhost/capstone1/owner_property_value_forecast.php
4. Should see dropdown to select any owner
```

---

## 🔍 **What to Look For**

### **On Owner Property Forecast Page:**

#### **1. Portfolio Summary Card**
```
Should show:
- Total number of properties
- Current total value (2024)
- 2025 forecast
- 2029 forecast
- Growth percentage
```

#### **2. Property Breakdown by Type**
```
Should show:
- Land properties count and values
- Building properties count and values
- Machinery count and values
```

#### **3. Individual Property Cards**
For each property:
```
✅ Property type badge (Land/Building/Machinery)
✅ Classification (Residential/Commercial/etc)
✅ Location (Barangay)
✅ PIN number
✅ Area in sqm
✅ Current unit value (₱/sqm)
✅ Current total value
✅ 2025 forecast
✅ 2029 forecast
✅ Year-by-year table (2024-2029)
✅ Interactive line chart
```

#### **4. Historical Data Table**
```
Should show:
Year    Land    Building    Machinery
2019    12.0%   10.2%      4.5%
2020    2.5%    0.8%       -1.8%
2021    6.0%    4.9%       3.2%
2022    9.5%    7.7%       6.8%
2023    11.0%   10.9%      8.1%
2024    7.5%    6.7%       5.4%
```

---

## 🐛 **Troubleshooting**

### **Problem: Page Shows "No Properties Found"**

**Solution:**
```sql
-- Check if owner has properties in database
SELECT 
    o.Owner_ID,
    CONCAT(o.fname, ' ', o.lname) as owner_name,
    COUNT(p.Property_ID) as property_count
FROM owner o
LEFT JOIN property p ON o.Owner_ID = p.Owner_ID
GROUP BY o.Owner_ID;
```

**Fix if needed:**
Make sure there are:
1. Owners in `owner` table
2. Properties in `property` table with Owner_ID
3. Assessments in `assessment` table with Property_ID and unit_value > 0

---

### **Problem: PHP Errors**

**Common Errors:**

1. **"Database connection failed"**
   ```
   Check: db_connect.php has correct credentials
   ```

2. **"Undefined variable: owner_id"**
   ```
   Solution: Login as owner or admin first
   ```

3. **"Call to undefined function"**
   ```
   Check: session_start() is called
   Check: db_connect.php is included
   ```

---

### **Problem: No Data in Tables**

**Check Database:**
```sql
-- Check if assessments have unit values
SELECT COUNT(*) FROM assessment WHERE unit_value > 0;

-- Check property-owner relationships
SELECT 
    p.Property_ID,
    p.Owner_ID,
    a.unit_value,
    a.kind
FROM property p
LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
LIMIT 10;
```

---

### **Problem: Charts Not Showing**

**Check:**
1. ✅ Chart.js is loaded (check browser console)
2. ✅ JavaScript has no errors (F12 → Console)
3. ✅ Data is available for chart

**Fix:**
```html
<!-- Make sure this is in <head> -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
```

---

## 📊 **Quick Database Check**

Run these queries to verify data:

### **1. Check Owners with Properties:**
```sql
SELECT 
    o.Owner_ID,
    CONCAT(o.fname, ' ', o.lname) as name,
    COUNT(DISTINCT p.Property_ID) as properties,
    COUNT(a.Assessment_ID) as assessments,
    SUM(a.unit_value * a.area) as total_value
FROM owner o
JOIN property p ON o.Owner_ID = p.Owner_ID
LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
WHERE a.unit_value > 0
GROUP BY o.Owner_ID;
```

### **2. Check Assessment Data:**
```sql
SELECT 
    kind,
    class,
    COUNT(*) as count,
    AVG(unit_value) as avg_unit_value,
    MIN(unit_value) as min_value,
    MAX(unit_value) as max_value
FROM assessment
WHERE unit_value > 0
GROUP BY kind, class;
```

### **3. Check Sample Property:**
```sql
SELECT 
    p.Property_ID,
    p.pin,
    p.barangay,
    CONCAT(o.fname, ' ', o.lname) as owner,
    a.kind,
    a.class,
    a.unit_value,
    a.area,
    (a.unit_value * a.area) as total_value
FROM property p
JOIN owner o ON p.Owner_ID = o.Owner_ID
JOIN assessment a ON p.Property_ID = a.Property_ID
WHERE a.unit_value > 0
LIMIT 5;
```

---

## 🎯 **Expected Results**

### **For a Working System:**

**Owner with 1 Land Property (300 sqm, ₱1,500/sqm):**
```
Current Value (2024):     ₱450,000
2025 Forecast:            ₱482,400
2026 Forecast:            ₱516,168
2027 Forecast:            ₱551,267
2028 Forecast:            ₱587,099
2029 Forecast:            ₱624,086

5-Year Growth:            ₱174,086 (38.7%)
```

**Growth Rates Applied:**
```
2025: +7.2% (Land)
2026: +7.0%
2027: +6.8%
2028: +6.5%
2029: +6.3%
```

---

## 🖥️ **Browser Developer Tools Check**

Press **F12** to open Developer Tools:

### **1. Console Tab**
Look for:
- ✅ No red errors
- ✅ Chart.js loaded message
- ✅ No "Uncaught" errors

### **2. Network Tab**
Check:
- ✅ All resources loaded (200 status)
- ✅ CSS files loaded
- ✅ JS files loaded
- ✅ No 404 errors

### **3. Elements Tab**
Verify:
- ✅ Data appears in HTML
- ✅ Tables have rows
- ✅ Canvas elements for charts exist

---

## 📱 **Test on Different Views**

### **As Property Owner:**
```
1. Login at: owner_login.php
2. Navigate to: owner_property_value_forecast.php
3. Should see: Only YOUR properties
4. Should NOT see: Other owners' properties
5. Should NOT see: Owner selector dropdown
```

### **As Administrator:**
```
1. Login at: login.php
2. Navigate to: owner_property_value_forecast.php
3. Should see: Dropdown to select owners
4. Should see: Selected owner's properties
5. Can switch: Between different owners
```

---

## 🔐 **Session Check**

### **Verify Login Session:**
```php
// Create test file: check_session.php
<?php
session_start();
echo "<pre>";
echo "Session Data:\n";
print_r($_SESSION);
echo "\n\nOwner ID: " . (isset($_SESSION['owner_id']) ? $_SESSION['owner_id'] : 'Not set');
echo "\nAdmin ID: " . (isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 'Not set');
echo "</pre>";
?>
```

---

## ✅ **System Checklist**

Before using the system, verify:

- [ ] XAMPP Apache is running
- [ ] XAMPP MySQL is running
- [ ] Database exists and has data
- [ ] owner table has records
- [ ] property table has records
- [ ] assessment table has records with unit_value > 0
- [ ] Can login as owner
- [ ] Can login as admin
- [ ] owner_property_value_forecast.php exists
- [ ] db_connect.php has correct credentials
- [ ] No PHP errors on page
- [ ] Charts display correctly
- [ ] Tables show data
- [ ] Calculations are correct

---

## 📊 **Sample Test Data**

If you need to insert test data:

```sql
-- Insert test owner
INSERT INTO owner (fname, lname, email, password) 
VALUES ('Juan', 'Dela Cruz', 'juan@test.com', 'password123');

-- Get the Owner_ID
SET @owner_id = LAST_INSERT_ID();

-- Insert test property
INSERT INTO property (Owner_ID, pin, barangay, latitude, longitude)
VALUES (@owner_id, '034-19-0001', 'Poblacion', 10.5333, 122.8333);

-- Get the Property_ID
SET @property_id = LAST_INSERT_ID();

-- Insert test assessment
INSERT INTO assessment (Property_ID, kind, class, unit_value, area, effectivity_date)
VALUES (@property_id, 'Land', 'Residential', 1500.00, 300.00, '2024-01-01');
```

---

## 🎯 **Quick Test Process**

1. **Open Browser**
2. **Go to:** `http://localhost/capstone1/owner_property_value_forecast.php`
3. **Check:**
   - Page loads ✓
   - Data displays ✓
   - Charts render ✓
   - Numbers calculate correctly ✓
4. **Test login:**
   - Login as owner ✓
   - See your properties ✓
   - See forecasts ✓

---

## 📞 **If Something's Wrong**

### **Error Messages:**
Take a screenshot and check:
1. Error message text
2. Line number (if PHP error)
3. Browser console (F12)

### **Common Fixes:**
1. Restart XAMPP
2. Clear browser cache (Ctrl+Shift+Delete)
3. Check database connection
4. Verify table structure
5. Check file permissions

---

## ✨ **Success Indicators**

You'll know it's working when you see:

✅ Beautiful gradient background (purple)
✅ Portfolio summary cards with values
✅ Property cards with details
✅ Year-by-year forecast tables (2024-2029)
✅ Interactive line charts
✅ Historical data table at bottom
✅ No PHP errors
✅ All calculations correct

---

**Need more help?** Check the browser console (F12) for specific error messages!

