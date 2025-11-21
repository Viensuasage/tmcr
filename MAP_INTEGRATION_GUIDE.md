# 🗺️ Map Integration Guide - Property Registration to Map View

## ✅ System Overview

Your property registration system is now fully integrated with the GIS Map View. Here's how it works:

### 📋 Flow Diagram

```
Registration Forms → Database → Admin Approval → Map Display
  (Land/Building/     (pending_      (pending_         (map_view.php)
   Machinery)         registrations)  registrations.php)
```

---

## 🔧 Files Created/Updated

### 1. **`get_registered_properties.php`** (NEW - Created)
**Purpose**: Fetches approved properties from database and returns JSON data for map display

**Features**:
- ✅ Queries `pending_registrations` table for `status = 'approved'`
- ✅ Returns property details (PIN, owner, location, boundaries, type)
- ✅ Processes lot boundaries from JSON
- ✅ Handles coordinates (uses interactive coords if available)
- ✅ Filters properties by approval status
- ✅ Returns data in format map expects

**Access**: Admin, Superadmin, Computer Operator, Property Owners

---

## 📊 Database Structure

### Table: `pending_registrations`

**Key Fields for Map Display**:
- `pin` - Property Identification Number
- `latitude`, `longitude` - Property coordinates
- `interactive_latitude`, `interactive_longitude` - Map-drawn coordinates
- `boundary_lines` - JSON array of polygon coordinates
- `kind_of_property` - Land/Building/Machinery
- `owner_name` (computed from fname, mname, lname)
- `area` - Property area
- `barangay` - Location
- `status` - **Must be 'approved' to appear on map**

---

## 🎯 How It Works

### Step 1: Property Registration
When a user submits a property through:
- **Land Registration** (`land_registration.php`)
- **Building Registration** (`building_registration.php`)  
- **Machinery Registration** (`machinery_registration.php`)

**Data saved to**: `pending_registrations` table with `status = 'pending'`

### Step 2: Admin Reviews Registration
Admin views pending properties at:
- **File**: `pending_registrations.php`
- **Actions**: Approve / Decline / Request Correction

### Step 3: Approval Process
When admin clicks **"Approve"**:
1. Property status changes to `'approved'`
2. TDN (Tax Declaration Number) is generated
3. Property owner is created (if doesn't exist)
4. Property data is validated

### Step 4: Map Display
Approved properties automatically appear on:
- **File**: `map_view.php`
- **Access**: Dashboard → Property Management → "View on Map" button

**Map Features**:
- 📍 Property markers (colored by type)
- 🔷 Property boundaries (if boundary_lines data exists)
- 📊 Property statistics
- 🔍 Click markers/shapes for detailed popup info

---

## 🎨 Property Display on Map

### Property Colors:
- 🟢 **Land** - Green (#28a745)
- 🔵 **Building** - Blue (#007bff)
- 🟡 **Machinery** - Yellow (#ffc107)

### Display Elements:
1. **Polygon** (if boundary_lines exist) - Shows exact property shape
2. **Marker** (always) - Shows property center point with icon
3. **Popup** (on click) - Shows:
   - Owner name
   - PIN, Lot No
   - Area
   - Classification
   - Actual use
   - Registration date

---

## 🚀 Testing the Integration

### Test Checklist:

1. **Register a Test Property**
   ```
   ✓ Go to: Property Selection → Land/Building/Machinery Registration
   ✓ Fill out form with valid data
   ✓ Include PIN, coordinates, and boundaries
   ✓ Submit form
   ```

2. **Approve the Registration**
   ```
   ✓ Login as Admin/Superadmin
   ✓ Go to: Pending Registrations
   ✓ Find your test property
   ✓ Click "Approve"
   ✓ Check that status changes to "Approved"
   ```

3. **View on Map**
   ```
   ✓ Go to: Property Management → "View on Map" button
   ✓ Verify property appears on map
   ✓ Check property color matches type
   ✓ Click marker to see popup with details
   ✓ If boundaries were drawn, verify polygon appears
   ```

---

## 🔍 Troubleshooting

### Problem: Properties not appearing on map

**Solution 1: Check Approval Status**
```sql
-- Run this query in phpMyAdmin to check property status
SELECT id, pin, fname, lname, kind_of_property, status, latitude, longitude 
FROM pending_registrations 
WHERE status = 'pending';
```
→ If status is 'pending', go to Pending Registrations and approve it

**Solution 2: Check Coordinates**
```sql
-- Verify property has valid coordinates
SELECT pin, latitude, longitude, interactive_latitude, interactive_longitude 
FROM pending_registrations 
WHERE status = 'approved';
```
→ If coordinates are NULL or 0, re-register property with valid coordinates

**Solution 3: Check get_registered_properties.php**
- Open browser: `http://localhost/capstone1/get_registered_properties.php`
- Should see JSON response with properties array
- Check browser console (F12) for errors

**Solution 4: Check Browser Console**
- Open map_view.php
- Press F12 → Console tab
- Look for JavaScript errors
- Check network tab for failed requests

### Problem: Map shows empty/loading forever

**Check**:
1. Is `get_registered_properties.php` accessible?
2. Are there any JavaScript errors in console?
3. Is Leaflet library loading?
4. Check `get_registered_properties.php` returns valid JSON

---

## 📱 Map Features

### Control Buttons (Right Side):
- 🏠 **Center Map** - Returns to Bago City center
- ↔️ **Fit City Bounds** - Zooms to show all of Bago City
- 📚 **Show All Properties** - Fits map to show all registered properties
- 📋 **Toggle Legend** - Shows/hides property type legend
- 🔄 **Refresh Properties** - Reloads property data from database

### Map Layers:
- Google Satellite
- Google Hybrid (default)
- Google Terrain  
- OpenStreetMap

---

## 💾 Database Queries for Testing

### Check Total Approved Properties:
```sql
SELECT COUNT(*) as total_approved 
FROM pending_registrations 
WHERE status = 'approved';
```

### Get Properties by Type:
```sql
SELECT 
    kind_of_property,
    COUNT(*) as count
FROM pending_registrations 
WHERE status = 'approved'
GROUP BY kind_of_property;
```

### Get All Approved Properties with Details:
```sql
SELECT 
    pin,
    CONCAT(fname, ' ', IFNULL(mname, ''), ' ', lname) as owner_name,
    kind_of_property,
    area,
    barangay,
    latitude,
    longitude,
    submitted_at
FROM pending_registrations 
WHERE status = 'approved'
ORDER BY submitted_at DESC;
```

### Manually Approve a Property (Emergency):
```sql
-- Replace {ID} with actual registration ID
UPDATE pending_registrations 
SET status = 'approved', 
    processed_at = NOW(),
    processed_by = 1
WHERE id = {ID};
```

---

## 🎓 For Administrators

### Approving Properties:
1. Navigate to **Pending Registrations** page
2. Review property details carefully
3. Verify all required information is present
4. Click **"Approve"** button
5. Property will immediately appear on map

### Best Practices:
- ✅ Always verify owner information
- ✅ Check that coordinates are within Bago City bounds
- ✅ Ensure PIN format is correct (144-XX-XXXX-XX-XXX)
- ✅ Verify property boundaries if provided
- ✅ Add admin remarks for record keeping

---

## 📞 Support

If you encounter any issues:
1. Check browser console for errors (F12)
2. Verify database connection
3. Ensure all property fields are filled during registration
4. Check that property status is 'approved'
5. Hard refresh browser (Ctrl+Shift+R or Ctrl+F5)

---

## ✨ Summary

**Everything is now connected!** 🎉

```
✅ Registration forms save to database
✅ Admin can approve/decline properties
✅ get_registered_properties.php fetches approved properties
✅ map_view.php displays properties on interactive map
✅ Properties show with colors based on type
✅ Boundaries display if provided
✅ Click markers for detailed information
```

**Next Steps**:
1. Test by registering a property
2. Approve it as admin
3. View it on the map
4. Verify all details display correctly

---

*Last Updated: October 16, 2025*
*System Version: 1.0.0*



