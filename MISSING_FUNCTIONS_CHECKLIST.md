# Missing Functions Checklist for owner_signup.php

## Files That MUST Be Uploaded for Functions to Work

### 1. ✅ JavaScript Files (CRITICAL)
   - `js/ph-address-selector.js` - Philippine Address Selector
   - **Location on server:** `https://tmcr.bccbsis.com/js/ph-address-selector.js`
   - **Check:** Visit this URL directly - should show JavaScript code, not 404 error

### 2. ✅ External Dependencies (Auto-loaded from CDN)
   - jQuery: `https://code.jquery.com/jquery-3.6.0.min.js` (CDN - should work automatically)
   - FontAwesome: `https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.0.0/css/all.min.css` (CDN)

### 3. ✅ OCR Files (For ID Validation)
   - `ocr/process_id.php` - OCR processor
   - `ocr/enhanced_ocr_processor.php` - Enhanced OCR
   - `ocr/alternative_ocr_processor.php` - Fallback OCR

## Functions That Should Work

### JavaScript Functions in owner_signup.php:

1. **togglePassword(fieldId)**
   - Toggles password visibility (eye icon)
   - Location: Line ~1008
   - **Test:** Click eye icon on password fields

2. **validateUsername()**
   - Real-time username validation
   - AJAX check for availability
   - **Test:** Type in username field - should show validation message

3. **validateEmail()**
   - Real-time email validation
   - AJAX check for availability
   - **Test:** Type in email field - should show validation message

4. **validatePassword()**
   - Password strength validation
   - **Test:** Type in password field

5. **validateConfirmPassword()**
   - Password match validation
   - **Test:** Type in confirm password field

6. **validateName(fieldId, fieldName)**
   - Name field validation
   - **Test:** Type in first/last/middle name fields

7. **validateID()**
   - OCR ID validation function
   - Calls `ocr/process_id.php`
   - **Test:** Upload ID image and click "Validate ID" button

8. **Philippine Address Selector Functions:**
   - `fill_provinces()` - Fills province dropdown
   - `fill_cities()` - Fills city dropdown
   - `fill_barangays()` - Fills barangay dropdown
   - **Test:** Select Region → Province should populate

## How to Check What's Missing

### Step 1: Open Browser Developer Tools (F12)

### Step 2: Check Console Tab for Errors

Look for:
- ❌ `Failed to load resource: js/ph-address-selector.js` → File not uploaded
- ❌ `$ is not defined` → jQuery not loading
- ❌ `Uncaught TypeError: ...` → Function errors
- ❌ `404 Not Found` → Missing file

### Step 3: Check Network Tab

1. Refresh page (F5)
2. Look for:
   - ✅ `js/ph-address-selector.js` → Status should be `200 OK` (not `404`)
   - ✅ `jquery-3.6.0.min.js` → Status should be `200 OK`
   - ✅ `ocr/process_id.php` → Should exist (may show on form submit)

### Step 4: Test Each Function

1. **Password Toggle:**
   - Click eye icon on password field
   - Should toggle between visible/hidden

2. **Address Selector:**
   - Click Region dropdown
   - Select a region
   - Province dropdown should enable and populate
   - If not → `js/ph-address-selector.js` is missing or not loaded

3. **Real-time Validation:**
   - Type in username field
   - Should show validation message below field
   - If not → JavaScript functions not loading

4. **ID Validation:**
   - Upload an ID image
   - Click "Validate ID" button
   - Should show validation result
   - If not → Check `ocr/process_id.php` path or console errors

## Quick Fix Checklist

### If Address Selector Not Working:

1. ✅ Upload `js/ph-address-selector.js` to server
2. ✅ Verify file path: `https://tmcr.bccbsis.com/js/ph-address-selector.js`
3. ✅ Check file permissions: `644` or `755`
4. ✅ Open file in browser - should show JavaScript code
5. ✅ Check Console for errors

### If jQuery Not Loading:

1. ✅ Check internet connection (uses CDN)
2. ✅ Try alternative jQuery CDN if blocked
3. ✅ Check browser console for blocked scripts

### If Validation Functions Not Working:

1. ✅ Check Console for JavaScript errors
2. ✅ Verify JavaScript code is in `owner_signup.php` (View Page Source)
3. ✅ Look for syntax errors in Console

### If OCR/ID Validation Not Working:

1. ✅ Verify `ocr/process_id.php` exists on server
2. ✅ Check `ocr/` folder permissions
3. ✅ Check Console for fetch/XMLHttpRequest errors
4. ✅ Verify path: `ocr/process_id.php` (relative to owner_signup.php)

## Files to Upload (Priority Order)

### HIGH PRIORITY (Functions won't work without these):
1. ✅ `owner_signup.php` (already uploaded)
2. ✅ `js/ph-address-selector.js` ← **MOST LIKELY MISSING**
3. ✅ `ocr/process_id.php` (for ID validation)

### MEDIUM PRIORITY (Should already exist):
4. ✅ `ocr/enhanced_ocr_processor.php`
5. ✅ `ocr/alternative_ocr_processor.php`
6. ✅ `db_connect.php` (database connection)

## Test Script

Add this to `owner_signup.php` temporarily to test if files load:

```javascript
console.log('=== FILE LOAD CHECK ===');
console.log('jQuery loaded:', typeof $ !== 'undefined');
console.log('Address selector loaded:', typeof my_handlers !== 'undefined');
console.log('togglePassword function:', typeof togglePassword !== 'undefined');
console.log('validateID function:', typeof validateID !== 'undefined');
```

Add this before the closing `</body>` tag to see what's loading.

