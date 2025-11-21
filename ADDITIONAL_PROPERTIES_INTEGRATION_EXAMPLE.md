# 🏘️ Additional Properties Integration Example

## 📋 Overview

This guide shows how to integrate the unified map system with **additional properties** functionality. The system supports both simple markers and full boundary visualization for additional properties.

---

## 🎯 Additional Properties Features

### **Visual Distinction:**
- 🟠 **Orange markers** for additional properties
- 🟠 **Orange polygons** with dashed borders
- 📍 **Unique popups** showing "Additional Property #X"
- 🔄 **Individual management** (add/remove/update)

### **Supported Property Types:**
- ✅ **Land Registration** - Full boundary system with polygons
- ✅ **Building Registration** - Full boundary system with polygons  
- ✅ **Machinery Registration** - Simple coordinate markers

---

## 🚀 Integration Examples

### **1. Land Registration with Additional Properties**

```html
<!-- Include the unified map system -->
<script src="dist/js/unified-map.js"></script>

<script>
// Initialize map for land registration
function initializeMap() {
    return initializeUnifiedMap('interactive-property-map', 'land');
}

// Main property reference point
function showCoordinateMarker(coordString) {
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector('input[name="pin"]').value,
        area: document.querySelector('input[name="area"]').value,
        location: document.querySelector('select[name="property_barangay"]').selectedOptions[0].text
    };
    
    showUnifiedCoordinateMarker(coordString, 'land', propertyData);
}

// Main property boundaries
function showReferenceDotsAndLotShape(centerLat, centerLng) {
    const boundaryData = [
        parseUnifiedBearingDistance(document.getElementById('boundary-north').value, 'North'),
        parseUnifiedBearingDistance(document.getElementById('boundary-east').value, 'East'),
        parseUnifiedBearingDistance(document.getElementById('boundary-south').value, 'South'),
        parseUnifiedBearingDistance(document.getElementById('boundary-west').value, 'West')
    ];
    
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector('input[name="pin"]').value,
        area: document.querySelector('input[name="area"]').value
    };
    
    showUnifiedPropertyBoundaries(centerLat, centerLng, boundaryData, 'land', propertyData);
}

// ADDITIONAL PROPERTIES - Simple markers (for machinery-style)
function showAdditionalCoordinateMarker(propertyId, coordString) {
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector(`input[name="additional_pin_${propertyId}"]`).value,
        area: document.querySelector(`input[name="additional_area_${propertyId}"]`).value,
        location: document.querySelector(`select[name="additional_barangay_${propertyId}"]`).selectedOptions[0].text
    };
    
    showUnifiedAdditionalPropertyMarker(propertyId, coordString, 'land', propertyData);
}

// ADDITIONAL PROPERTIES - Full boundaries (for land/building with boundaries)
function showAdditionalReferenceDotsAndLotShape(propertyId, centerLat, centerLng) {
    const boundaryData = [
        parseUnifiedBearingDistance(document.getElementById(`additional_boundary_north_${propertyId}`).value, 'North'),
        parseUnifiedBearingDistance(document.getElementById(`additional_boundary_east_${propertyId}`).value, 'East'),
        parseUnifiedBearingDistance(document.getElementById(`additional_boundary_south_${propertyId}`).value, 'South'),
        parseUnifiedBearingDistance(document.getElementById(`additional_boundary_west_${propertyId}`).value, 'West')
    ];
    
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector(`input[name="additional_pin_${propertyId}"]`).value,
        area: document.querySelector(`input[name="additional_area_${propertyId}"]`).value
    };
    
    showUnifiedAdditionalPropertyBoundaries(propertyId, centerLat, centerLng, boundaryData, 'land', propertyData);
}

// Clear additional property
function clearAdditionalProperty(propertyId) {
    clearUnifiedAdditionalProperty(propertyId);
}

// Clear all additional properties
function clearAllAdditionalProperties() {
    clearAllUnifiedAdditionalProperties();
}
</script>
```

### **2. Building Registration with Additional Properties**

```html
<script src="dist/js/unified-map.js"></script>

<script>
// Initialize map for building registration
function initializeMap() {
    return initializeUnifiedMap('interactive-property-map', 'building');
}

// Main property functions (same as land)
function showCoordinateMarker(coordString) {
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector('input[name="pin"]').value,
        area: document.querySelector('input[name="area"]').value,
        location: document.querySelector('select[name="property_barangay"]').selectedOptions[0].text
    };
    
    showUnifiedCoordinateMarker(coordString, 'building', propertyData);
}

function showReferenceDotsAndLotShape(centerLat, centerLng) {
    const boundaryData = [
        parseUnifiedBearingDistance(document.getElementById('boundary-north').value, 'North'),
        parseUnifiedBearingDistance(document.getElementById('boundary-east').value, 'East'),
        parseUnifiedBearingDistance(document.getElementById('boundary-south').value, 'South'),
        parseUnifiedBearingDistance(document.getElementById('boundary-west').value, 'West')
    ];
    
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector('input[name="pin"]').value,
        area: document.querySelector('input[name="area"]').value
    };
    
    showUnifiedPropertyBoundaries(centerLat, centerLng, boundaryData, 'building', propertyData);
}

// ADDITIONAL PROPERTIES for building registration
function showAdditionalCoordinateMarker(propertyId, coordString) {
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector(`input[name="additional_pin_${propertyId}"]`).value,
        area: document.querySelector(`input[name="additional_area_${propertyId}"]`).value,
        location: document.querySelector(`select[name="additional_barangay_${propertyId}"]`).selectedOptions[0].text
    };
    
    showUnifiedAdditionalPropertyMarker(propertyId, coordString, 'building', propertyData);
}

function showAdditionalReferenceDotsAndLotShape(propertyId, centerLat, centerLng) {
    const boundaryData = [
        parseUnifiedBearingDistance(document.getElementById(`additional_boundary_north_${propertyId}`).value, 'North'),
        parseUnifiedBearingDistance(document.getElementById(`additional_boundary_east_${propertyId}`).value, 'East'),
        parseUnifiedBearingDistance(document.getElementById(`additional_boundary_south_${propertyId}`).value, 'South'),
        parseUnifiedBearingDistance(document.getElementById(`additional_boundary_west_${propertyId}`).value, 'West')
    ];
    
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector(`input[name="additional_pin_${propertyId}"]`).value,
        area: document.querySelector(`input[name="additional_area_${propertyId}"]`).value
    };
    
    showUnifiedAdditionalPropertyBoundaries(propertyId, centerLat, centerLng, boundaryData, 'building', propertyData);
}
</script>
```

### **3. Machinery Registration with Additional Properties**

```html
<script src="dist/js/unified-map.js"></script>

<script>
// Initialize map for machinery registration
function initializeMap() {
    return initializeUnifiedMap('interactive-property-map', 'machinery');
}

// Main property (simplified - no boundaries)
function showCoordinateMarker(coordString) {
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector('input[name="pin"]').value,
        area: document.querySelector('input[name="area"]').value,
        location: document.querySelector('select[name="property_barangay"]').selectedOptions[0].text
    };
    
    showUnifiedCoordinateMarker(coordString, 'machinery', propertyData);
}

// ADDITIONAL PROPERTIES for machinery (simplified - markers only)
function showAdditionalCoordinateMarker(propertyId, coordString) {
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector(`input[name="additional_pin_${propertyId}"]`).value,
        area: document.querySelector(`input[name="additional_area_${propertyId}"]`).value,
        location: document.querySelector(`select[name="additional_barangay_${propertyId}"]`).selectedOptions[0].text
    };
    
    showUnifiedAdditionalPropertyMarker(propertyId, coordString, 'machinery', propertyData);
}

// No boundary functions for machinery - just coordinate markers
</script>
```

---

## 🎨 Visual Features

### **Main Property Styling:**
- 🟢 **Land**: Green polygons with solid borders
- 🔵 **Building**: Blue polygons with solid borders  
- 🟡 **Machinery**: Yellow markers (no polygons)

### **Additional Property Styling:**
- 🟠 **All Types**: Orange markers and polygons
- 🟠 **Polygons**: Dashed borders (`5, 5` pattern)
- 🟠 **Markers**: Orange pin icons
- 🟠 **Popups**: "Additional Property #X" titles

### **Corner Markers (for boundaries):**
- 🔴 **North**: Red markers
- 🔵 **East**: Blue markers
- 🟢 **South**: Green markers
- 🟡 **West**: Yellow markers

---

## 🔧 Management Functions

### **Individual Property Management:**
```javascript
// Add additional property
showUnifiedAdditionalPropertyMarker('prop1', '10.53633, 122.83119', 'land', propertyData);

// Add additional property with boundaries
showUnifiedAdditionalPropertyBoundaries('prop1', 10.53633, 122.83119, boundaryData, 'land', propertyData);

// Remove specific additional property
clearUnifiedAdditionalProperty('prop1');

// Check if additional property exists
if (hasUnifiedAdditionalProperty('prop1')) {
    console.log('Property exists');
}
```

### **Bulk Management:**
```javascript
// Clear all additional properties
clearAllUnifiedAdditionalProperties();

// Get all additional property IDs
const propertyIds = getUnifiedAdditionalPropertyIds();
console.log('Additional properties:', propertyIds);
```

---

## 📝 HTML Structure Examples

### **Land Registration Additional Property Form:**

```html
<!-- Additional Property Section -->
<div class="additional-property-section" id="additional-property-1">
    <h5>Additional Property #1</h5>
    
    <!-- PIN Field -->
    <div class="form-group">
        <label>PIN</label>
        <input type="text" name="additional_pin_1" id="additional_pin_1" class="form-control">
    </div>
    
    <!-- Coordinates -->
    <div class="form-group">
        <label>Coordinates</label>
        <input type="text" name="additional_coordinates_1" id="additional_coordinates_1" class="form-control" 
               placeholder="10.53633, 122.83119" onchange="showAdditionalCoordinateMarker('1', this.value)">
    </div>
    
    <!-- Area -->
    <div class="form-group">
        <label>Area (sq.m.)</label>
        <input type="number" name="additional_area_1" id="additional_area_1" class="form-control">
    </div>
    
    <!-- Boundary Lines (for land/building) -->
    <div class="form-group">
        <label>Boundary North</label>
        <input type="text" name="additional_boundary_north_1" id="additional_boundary_north_1" 
               class="form-control" placeholder="N 90° E 40.00 m">
    </div>
    
    <div class="form-group">
        <label>Boundary East</label>
        <input type="text" name="additional_boundary_east_1" id="additional_boundary_east_1" 
               class="form-control" placeholder="S 0° E 30.00 m">
    </div>
    
    <div class="form-group">
        <label>Boundary South</label>
        <input type="text" name="additional_boundary_south_1" id="additional_boundary_south_1" 
               class="form-control" placeholder="S 90° W 40.00 m">
    </div>
    
    <div class="form-group">
        <label>Boundary West</label>
        <input type="text" name="additional_boundary_west_1" id="additional_boundary_west_1" 
               class="form-control" placeholder="N 0° W 30.00 m">
    </div>
    
    <!-- Map Controls -->
    <div class="form-group">
        <button type="button" class="btn btn-primary" onclick="showAdditionalReferenceDotsAndLotShape('1', 10.53633, 122.83119)">
            Show Boundaries
        </button>
        <button type="button" class="btn btn-warning" onclick="clearUnifiedAdditionalProperty('1')">
            Clear Property
        </button>
    </div>
</div>
```

---

## 🧪 Testing Additional Properties

### **Test Steps:**

1. **Initialize Map**: Load the unified map system
2. **Add Main Property**: Plot main property with boundaries
3. **Add Additional Property**: Plot additional property with orange styling
4. **Test Boundaries**: Verify additional property boundaries work
5. **Test Management**: Add/remove multiple additional properties
6. **Test Clearing**: Clear individual and all additional properties

### **Expected Results:**

- ✅ **Main Property**: Green/Blue/Yellow based on type
- ✅ **Additional Properties**: Orange markers and polygons
- ✅ **Boundaries**: Dashed orange borders for additional properties
- ✅ **Popups**: Correct property information
- ✅ **Management**: Individual and bulk operations work

---

## 🚀 Ready to Use!

The unified map system with additional properties support is **production-ready** and provides:

- ✅ **Consistent styling** across all property types
- ✅ **Visual distinction** between main and additional properties
- ✅ **Full boundary support** for land and building registration
- ✅ **Simplified markers** for machinery registration
- ✅ **Individual management** of additional properties
- ✅ **Bulk operations** for clearing all additional properties

**Perfect for all registration forms!** 🎉


