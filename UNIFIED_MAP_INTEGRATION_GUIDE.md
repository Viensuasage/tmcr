# 🗺️ Unified Map Integration Guide

## 📋 Overview

This guide shows how to integrate the unified map system into all registration forms, replacing the individual map implementations with a single, consistent system.

---

## 🚀 Quick Integration

### **Step 1: Include the Unified Map Script**

Add this to the `<head>` section of all registration forms:

```html
<!-- Unified Map System -->
<script src="dist/js/unified-map.js"></script>
```

### **Step 2: Replace Map Initialization**

**Before (Individual Implementation):**
```javascript
// Old way - different in each form
function initializeMap() {
    // Complex initialization code...
    map = L.map('interactive-property-map', {
        // Different configurations...
    });
}
```

**After (Unified Implementation):**
```javascript
// New way - same for all forms
function initializeMap() {
    return initializeUnifiedMap('interactive-property-map', 'land', {
        // Optional custom options
    });
}
```

### **Step 3: Replace Coordinate Marker Functions**

**Before:**
```javascript
function showCoordinateMarker(coordString) {
    // Complex marker creation...
    // Different styling per form...
}
```

**After:**
```javascript
function showCoordinateMarker(coordString) {
    const propertyData = {
        owner: document.querySelector('input[name="fname"]').value + ' ' + 
               document.querySelector('input[name="lname"]').value,
        pin: document.querySelector('input[name="pin"]').value,
        area: document.querySelector('input[name="area"]').value,
        location: document.querySelector('select[name="property_barangay"]').selectedOptions[0].text
    };
    
    showUnifiedCoordinateMarker(coordString, 'land', propertyData);
}
```

### **Step 4: Replace Property Boundary Functions**

**Before:**
```javascript
function showReferenceDotsAndLotShape(centerLat, centerLng) {
    // Complex boundary calculation...
    // Different polygon styling...
}
```

**After:**
```javascript
function showReferenceDotsAndLotShape(centerLat, centerLng) {
    const boundaryData = [
        parseUnifiedBearingDistance(document.getElementById('boundary-north').value, 'North'),
        parseUnifiedBearingDistance(document.getElementById('boundary-east').value, 'East'),
        parseUnifiedBearingDistance(document.getElementById('boundary-south').value, 'South'),
        parseUnifiedBearingDistance(document.getElementById('boundary-west').value, 'West')
    ];
    
    const propertyData = {
        owner: document.querySelector('input[name="fname"]').value + ' ' + 
               document.querySelector('input[name="lname"]').value,
        pin: document.querySelector('input[name="pin"]').value,
        area: document.querySelector('input[name="area"]').value
    };
    
    showUnifiedPropertyBoundaries(centerLat, centerLng, boundaryData, 'land', propertyData);
}
```

---

## 📝 Complete Integration Examples

### **Land Registration Integration**

```html
<!-- In land_registration.php -->
<script src="dist/js/unified-map.js"></script>
<script>
// Replace existing map functions with unified versions
function initializeMap() {
    return initializeUnifiedMap('interactive-property-map', 'land');
}

function showCoordinateMarker(coordString) {
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector('input[name="pin"]').value,
        area: document.querySelector('input[name="area"]').value,
        location: document.querySelector('select[name="property_barangay"]').selectedOptions[0].text
    };
    
    showUnifiedCoordinateMarker(coordString, 'land', propertyData);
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
    
    showUnifiedPropertyBoundaries(centerLat, centerLng, boundaryData, 'land', propertyData);
}

// Additional properties
function showAdditionalCoordinateMarker(propertyId, coordString) {
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector(`input[name="additional_pin_${propertyId}"]`).value,
        area: document.querySelector(`input[name="additional_area_${propertyId}"]`).value
    };
    
    showUnifiedAdditionalPropertyMarker(propertyId, coordString, 'land', propertyData);
}
</script>
```

### **Building Registration Integration**

```html
<!-- In building_registration.php -->
<script src="dist/js/unified-map.js"></script>
<script>
function initializeMap() {
    return initializeUnifiedMap('interactive-property-map', 'building');
}

function showCoordinateMarker(coordString) {
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector('input[name="pin"]').value,
        area: document.querySelector('input[name="area"]').value,
        location: document.querySelector('select[name="property_barangay"]').selectedOptions[0].text
    };
    
    showUnifiedCoordinateMarker(coordString, 'building', propertyData);
}

// Same boundary functions as land registration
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
</script>
```

### **Machinery Registration Integration**

```html
<!-- In machinery_registration.php -->
<script src="dist/js/unified-map.js"></script>
<script>
function initializeMap() {
    return initializeUnifiedMap('interactive-property-map', 'machinery');
}

function showCoordinateMarker(coordString) {
    const propertyData = {
        owner: `${document.querySelector('input[name="fname"]').value} ${document.querySelector('input[name="lname"]').value}`,
        pin: document.querySelector('input[name="pin"]').value,
        area: document.querySelector('input[name="area"]').value,
        location: document.querySelector('select[name="property_barangay"]').selectedOptions[0].text
    };
    
    showUnifiedCoordinateMarker(coordString, 'machinery', propertyData);
}

// Machinery registration has simplified functionality
// No boundary system - just reference point and area-based shape
</script>
```

---

## 🎨 Visual Consistency

### **Color Scheme (Automatic)**

| Property Type | Reference Point | Polygon | Icon |
|---------------|-----------------|---------|------|
| **Land** | 🔴 Red Pin | 🟢 Green Polygon | 🏔️ Mountain |
| **Building** | 🔴 Red Pin | 🔵 Blue Polygon | 🏢 Building |
| **Machinery** | 🔴 Red Pin | 🟡 Yellow Polygon | ⚙️ Cogs |
| **Additional** | 🔴 Red Pin | 🟠 Orange Polygon | 📚 Layer Group |

### **Consistent Styling**

- **Reference Points**: Same red pin design across all forms
- **Property Polygons**: Color-coded by type with consistent styling
- **Corner Markers**: Same directional markers (North=Red, East=Blue, South=Green, West=Yellow)
- **Popups**: Consistent design with property-specific information

---

## 🔧 Configuration Options

### **Map Initialization Options**

```javascript
initializeUnifiedMap(containerId, propertyType, {
    center: [10.53633, 122.83119],  // Custom center
    zoom: 14,                        // Custom zoom
    minZoom: 11,                     // Custom min zoom
    maxZoom: 22,                     // Custom max zoom
    defaultLayer: 'googleHybrid'     // Default base layer
});
```

### **Property Data Structure**

```javascript
const propertyData = {
    owner: 'John Doe',              // Owner name
    pin: '144-01-0020-03-294',      // Property PIN
    area: '2000',                   // Area in sq.m.
    location: 'PACOL',              // Barangay name
    classification: 'Residential',   // Property classification
    // Add any other relevant data
};
```

---

## 📊 Benefits of Unified System

### **1. Consistency**
- ✅ Same map behavior across all forms
- ✅ Consistent styling and colors
- ✅ Uniform user experience

### **2. Maintainability**
- ✅ Single codebase to maintain
- ✅ Bug fixes apply to all forms
- ✅ Feature updates apply everywhere

### **3. Performance**
- ✅ Optimized map initialization
- ✅ Reduced code duplication
- ✅ Better memory management

### **4. Extensibility**
- ✅ Easy to add new property types
- ✅ Simple to modify styling
- ✅ Straightforward to add features

---

## 🧪 Testing the Integration

### **Test Steps:**

1. **Include the script** in all registration forms
2. **Replace map functions** with unified versions
3. **Test each form**:
   - Land registration with boundaries
   - Building registration with boundaries
   - Machinery registration (simplified)
4. **Verify consistency**:
   - Same map behavior
   - Consistent styling
   - Proper color coding

### **Expected Results:**

- ✅ All forms use the same map system
- ✅ Consistent visual appearance
- ✅ Same functionality across forms
- ✅ Proper color coding by property type
- ✅ Additional properties work the same way

---

## 🚀 Migration Checklist

- [ ] Include `dist/js/unified-map.js` in all forms
- [ ] Replace `initializeMap()` function
- [ ] Replace `showCoordinateMarker()` function
- [ ] Replace `showReferenceDotsAndLotShape()` function
- [ ] Replace additional property functions
- [ ] Test land registration
- [ ] Test building registration
- [ ] Test machinery registration
- [ ] Verify map consistency
- [ ] Remove old map code

---

## 📞 Support

If you encounter any issues during integration:

1. **Check browser console** for JavaScript errors
2. **Verify script inclusion** - ensure `unified-map.js` is loaded
3. **Check function calls** - ensure correct parameters are passed
4. **Test map initialization** - verify map appears correctly

The unified map system provides a consistent, maintainable solution for all registration forms! 🎉


