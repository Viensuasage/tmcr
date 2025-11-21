/**
 * 🗺️ Unified Map System for All Registration Forms
 * 
 * This file provides a centralized map initialization and management system
 * that can be used across land, building, and machinery registration forms.
 * 
 * Features:
 * - Single map initialization function
 * - Consistent styling and behavior
 * - Support for all property types
 * - Additional properties support
 * - Boundary visualization
 * - Reference point management
 */

// Global map instance
let unifiedMap = null;
let mapInitialized = false;

// Map configuration
const MAP_CONFIG = {
    // Bago City bounds
    bounds: {
        north: 10.62,
        south: 10.45,
        east: 123.05,
        west: 122.75
    },
    // Default center
    center: [10.53633, 122.83119],
    // Default zoom
    zoom: 14,
    // Min/Max zoom
    minZoom: 11,
    maxZoom: 22,
    // Map layers
    layers: {
        googleSatellite: 'https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',
        googleHybrid: 'https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}',
        googleTerrain: 'https://mt1.google.com/vt/lyrs=p&x={x}&y={y}&z={z}',
        osm: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'
    }
};

// Property type configurations
const PROPERTY_TYPES = {
    land: {
        color: '#28a745',
        icon: 'fas fa-mountain',
        label: 'Land'
    },
    building: {
        color: '#007bff',
        icon: 'fas fa-building',
        label: 'Building'
    },
    machinery: {
        color: '#ffc107',
        icon: 'fas fa-cogs',
        label: 'Machinery'
    },
    additional: {
        color: '#ff6b00',
        icon: 'fas fa-layer-group',
        label: 'Additional Property'
    }
};

// Global variables for map elements
let coordinateMarker = null;
let referenceDots = [];
let propertyPolygon = null;
let additionalPropertyMarkers = {};
let additionalPropertyShapes = {};

/**
 * Initialize the unified map system
 * @param {string} containerId - ID of the map container element
 * @param {string} propertyType - Type of property (land, building, machinery)
 * @param {Object} options - Additional options
 */
function initializeUnifiedMap(containerId, propertyType = 'land', options = {}) {
    console.log(`🗺️ Initializing unified map for ${propertyType} property`);
    
    // Check if Leaflet is loaded
    if (typeof L === 'undefined') {
        console.error('❌ Leaflet library not loaded!');
        return false;
    }
    
    // Get map container
    const mapContainer = document.getElementById(containerId);
    if (!mapContainer) {
        console.error(`❌ Map container '${containerId}' not found!`);
        return false;
    }
    
    // Create map bounds
    const bounds = L.latLngBounds(
        L.latLng(MAP_CONFIG.bounds.south, MAP_CONFIG.bounds.west),
        L.latLng(MAP_CONFIG.bounds.north, MAP_CONFIG.bounds.east)
    );
    
    // Initialize map
    unifiedMap = L.map(containerId, {
        center: MAP_CONFIG.center,
        zoom: MAP_CONFIG.zoom,
        zoomControl: true,
        maxBounds: bounds,
        maxBoundsViscosity: 1.0,
        minZoom: MAP_CONFIG.minZoom,
        maxZoom: MAP_CONFIG.maxZoom,
        layers: [createBaseLayer('googleHybrid')]
    });
    
    // Add base layers
    const baseLayers = {
        "Google Satellite": createBaseLayer('googleSatellite'),
        "Google Hybrid": createBaseLayer('googleHybrid'),
        "Google Terrain": createBaseLayer('googleTerrain'),
        "OpenStreetMap": createBaseLayer('osm')
    };
    
    L.control.layers(baseLayers).addTo(unifiedMap);
    
    // Add scale control
    L.control.scale({imperial: false}).addTo(unifiedMap);
    
    // Add Bago City boundary
    addBagoCityBoundary();
    
    mapInitialized = true;
    console.log(`✅ Unified map initialized for ${propertyType}`);
    
    return true;
}

/**
 * Create base layer
 * @param {string} layerType - Type of layer to create
 */
function createBaseLayer(layerType) {
    const layerConfig = MAP_CONFIG.layers[layerType];
    return L.tileLayer(layerConfig, {
        maxZoom: 22,
        attribution: layerType === 'osm' ? '© OpenStreetMap' : '© Google'
    });
}

/**
 * Add Bago City boundary
 */
function addBagoCityBoundary() {
    const bagoCityBoundary = [
        [MAP_CONFIG.bounds.north, MAP_CONFIG.bounds.west],
        [MAP_CONFIG.bounds.north, MAP_CONFIG.bounds.east],
        [MAP_CONFIG.bounds.south, MAP_CONFIG.bounds.east],
        [MAP_CONFIG.bounds.south, MAP_CONFIG.bounds.west]
    ];
    
    const cityBoundary = L.polygon(bagoCityBoundary, {
        color: '#6c757d',
        weight: 2,
        opacity: 0.5,
        fillColor: 'transparent',
        dashArray: '10, 10'
    }).addTo(unifiedMap);
    
    cityBoundary.bindPopup(`
        <div style="text-align: center; min-width: 200px;">
            <h6 style="margin: 0 0 10px 0; color: #2c3e50;">
                <i class="fas fa-city"></i> Bago City Boundary
            </h6>
            <p style="margin: 0; font-size: 12px; color: #666;">
                Negros Occidental, Philippines
            </p>
        </div>
    `);
}

/**
 * Show coordinate marker (reference point)
 * @param {string} coordString - Coordinate string in "lat, lng" format
 * @param {string} propertyType - Type of property
 * @param {Object} propertyData - Property information for popup
 */
function showUnifiedCoordinateMarker(coordString, propertyType = 'land', propertyData = {}) {
    if (!unifiedMap || !coordString || coordString.trim() === '') {
        return;
    }
    
    // Parse coordinates
    const coords = parseUnifiedCoordinates(coordString);
    if (!coords) {
        console.log('❌ Invalid coordinate format');
        return;
    }
    
    const lat = coords.lat;
    const lng = coords.lng;
    
    // Validate coordinates are within Bago City bounds
    if (lat < MAP_CONFIG.bounds.south || lat > MAP_CONFIG.bounds.north || 
        lng < MAP_CONFIG.bounds.west || lng > MAP_CONFIG.bounds.east) {
        console.log('❌ Coordinates outside Bago City area');
        return;
    }
    
    // Remove existing marker
    if (coordinateMarker) {
        unifiedMap.removeLayer(coordinateMarker);
    }
    
    // Create marker icon
    const pinIcon = L.divIcon({
        className: 'unified-coordinate-marker',
        html: `
            <div style="position: relative;">
                <div style="
                    background-color: #dc3545;
                    width: 30px;
                    height: 30px;
                    border-radius: 50% 50% 50% 0;
                    transform: rotate(-45deg);
                    border: 3px solid white;
                    box-shadow: 0 3px 6px rgba(0,0,0,0.4);
                    position: absolute;
                    left: -15px;
                    top: -30px;
                ">
                    <div style="
                        width: 12px;
                        height: 12px;
                        background-color: white;
                        border-radius: 50%;
                        position: absolute;
                        top: 6px;
                        left: 6px;
                    "></div>
                </div>
                <div style="
                    background-color: #dc3545;
                    width: 4px;
                    height: 10px;
                    position: absolute;
                    left: -2px;
                    top: -10px;
                    transform: rotate(45deg);
                "></div>
            </div>
        `,
        iconSize: [30, 40],
        iconAnchor: [15, 40],
        popupAnchor: [0, -40]
    });
    
    // Create marker
    coordinateMarker = L.marker([lat, lng], {
        icon: pinIcon,
        zIndexOffset: 1000
    }).addTo(unifiedMap);
    
    // Create popup content
    const popupContent = createUnifiedPopupContent(propertyData, propertyType, 'reference');
    coordinateMarker.bindPopup(popupContent, {
        maxWidth: 300,
        className: 'unified-popup'
    }).openPopup();
    
    // Pan to marker
    unifiedMap.panTo([lat, lng], {
        animate: true,
        duration: 0.5
    });
    
    console.log(`✅ Reference point marker placed at: ${lat}, ${lng}`);
}

/**
 * Show property boundaries and lot shape
 * @param {number} centerLat - Center latitude
 * @param {number} centerLng - Center longitude
 * @param {Array} boundaryData - Array of boundary objects
 * @param {string} propertyType - Type of property
 * @param {Object} propertyData - Property information
 */
function showUnifiedPropertyBoundaries(centerLat, centerLng, boundaryData, propertyType = 'land', propertyData = {}) {
    if (!unifiedMap) {
        console.log('❌ Map not initialized');
        return;
    }
    
    // Clear existing elements
    clearUnifiedMapElements();
    
    // Get property configuration
    const config = PROPERTY_TYPES[propertyType] || PROPERTY_TYPES.land;
    
    // Convert meters to degrees
    const metersPerDegree = 111320;
    
    // Start from reference point and trace boundary
    let currentLat = centerLat;
    let currentLng = centerLng;
    const points = [[currentLat, currentLng]];
    const referenceDots = [];
    const colors = ['#dc3545', '#007bff', '#28a745', '#ffc107'];
    
    // Create boundary points
    boundaryData.forEach((boundary, index) => {
        if (boundary.distance > 0) {
            const distanceInDegrees = boundary.distance / metersPerDegree;
            const bearingInRadians = (boundary.bearing * Math.PI) / 180;
            
            const deltaLat = distanceInDegrees * Math.cos(bearingInRadians);
            const deltaLng = distanceInDegrees * Math.sin(bearingInRadians) / Math.cos(currentLat * Math.PI / 180);
            
            currentLat += deltaLat;
            currentLng += deltaLng;
            
            points.push([currentLat, currentLng]);
            
            // Create corner marker
            const colorIndex = index % colors.length;
            const cornerMarker = L.circleMarker([currentLat, currentLng], {
                radius: 8,
                color: colors[colorIndex],
                weight: 3,
                fillColor: colors[colorIndex],
                fillOpacity: 0.8
            }).addTo(unifiedMap);
            
            // Add directional label
            const directionLabel = L.marker([currentLat, currentLng], {
                icon: L.divIcon({
                    className: 'unified-direction-label',
                    html: `<div style="background: ${colors[colorIndex]}; color: white; padding: 2px 6px; border-radius: 3px; font-size: 11px; font-weight: bold;">${boundary.direction}</div>`,
                    iconSize: [40, 15],
                    iconAnchor: [20, 7]
                })
            }).addTo(unifiedMap);
            
            referenceDots.push(cornerMarker, directionLabel);
        }
    });
    
    // Create property polygon
    if (points.length > 2) {
        const propertyPolygon = L.polygon(points, {
            color: config.color,
            weight: 3,
            opacity: 0.8,
            fillColor: config.color,
            fillOpacity: 0.2,
            dashArray: '10, 10'
        }).addTo(unifiedMap);
        
        // Add popup to polygon
        const polygonPopup = createUnifiedPopupContent(propertyData, propertyType, 'polygon');
        propertyPolygon.bindPopup(polygonPopup);
        
        // Store for cleanup
        window.unifiedPropertyPolygon = propertyPolygon;
        window.unifiedReferenceDots = referenceDots;
    }
    
    console.log(`✅ Property boundaries created for ${propertyType}`);
}

/**
 * Show additional property marker
 * @param {string} propertyId - Additional property ID
 * @param {string} coordString - Coordinate string
 * @param {string} propertyType - Type of property
 * @param {Object} propertyData - Property information
 */
function showUnifiedAdditionalPropertyMarker(propertyId, coordString, propertyType = 'land', propertyData = {}) {
    if (!unifiedMap || !coordString || coordString.trim() === '') {
        return;
    }
    
    const coords = parseUnifiedCoordinates(coordString);
    if (!coords) {
        return;
    }
    
    // Remove existing marker for this property
    if (additionalPropertyMarkers[propertyId]) {
        unifiedMap.removeLayer(additionalPropertyMarkers[propertyId]);
    }
    
    // Create additional property icon (orange)
    const additionalIcon = L.divIcon({
        className: 'unified-additional-marker',
        html: `
            <div style="position: relative;">
                <div style="
                    background-color: #ff6b00;
                    width: 30px;
                    height: 30px;
                    border-radius: 50% 50% 50% 0;
                    transform: rotate(-45deg);
                    border: 3px solid white;
                    box-shadow: 0 3px 6px rgba(0,0,0,0.3);
                ">
                    <div style="
                        width: 12px;
                        height: 12px;
                        background-color: white;
                        border-radius: 50%;
                        position: absolute;
                        top: 6px;
                        left: 6px;
                    "></div>
                </div>
            </div>
        `,
        iconSize: [30, 40],
        iconAnchor: [15, 40],
        popupAnchor: [0, -40]
    });
    
    // Create marker
    additionalPropertyMarkers[propertyId] = L.marker([coords.lat, coords.lng], {
        icon: additionalIcon,
        zIndexOffset: 1000
    }).addTo(unifiedMap);
    
    // Create popup
    const popupContent = createUnifiedPopupContent(propertyData, propertyType, 'additional', propertyId);
    additionalPropertyMarkers[propertyId].bindPopup(popupContent, {
        maxWidth: 300,
        className: 'unified-popup'
    }).openPopup();
    
    // Pan to marker
    unifiedMap.panTo([coords.lat, coords.lng], {
        animate: true,
        duration: 0.5
    });
    
    console.log(`✅ Additional property ${propertyId} marker placed`);
}

/**
 * Show additional property boundaries (for land/building with boundaries)
 * @param {string} propertyId - Additional property ID
 * @param {number} centerLat - Center latitude
 * @param {number} centerLng - Center longitude
 * @param {Array} boundaryData - Array of boundary objects
 * @param {string} propertyType - Type of property
 * @param {Object} propertyData - Property information
 */
function showUnifiedAdditionalPropertyBoundaries(propertyId, centerLat, centerLng, boundaryData, propertyType = 'land', propertyData = {}) {
    if (!unifiedMap) {
        console.log('❌ Map not initialized');
        return;
    }
    
    // Clear existing additional property elements
    clearUnifiedAdditionalProperty(propertyId);
    
    // Get property configuration
    const config = PROPERTY_TYPES[propertyType] || PROPERTY_TYPES.land;
    
    // Convert meters to degrees
    const metersPerDegree = 111320;
    
    // Start from reference point and trace boundary
    let currentLat = centerLat;
    let currentLng = centerLng;
    const points = [[currentLat, currentLng]];
    const referenceDots = [];
    const colors = ['#dc3545', '#007bff', '#28a745', '#ffc107'];
    
    // Create boundary points
    boundaryData.forEach((boundary, index) => {
        if (boundary.distance > 0) {
            const distanceInDegrees = boundary.distance / metersPerDegree;
            const bearingInRadians = (boundary.bearing * Math.PI) / 180;
            
            const deltaLat = distanceInDegrees * Math.cos(bearingInRadians);
            const deltaLng = distanceInDegrees * Math.sin(bearingInRadians) / Math.cos(currentLat * Math.PI / 180);
            
            currentLat += deltaLat;
            currentLng += deltaLng;
            
            points.push([currentLat, currentLng]);
            
            // Create corner marker
            const colorIndex = index % colors.length;
            const cornerMarker = L.circleMarker([currentLat, currentLng], {
                radius: 8,
                color: colors[colorIndex],
                weight: 3,
                fillColor: colors[colorIndex],
                fillOpacity: 0.8
            }).addTo(unifiedMap);
            
            // Add directional label
            const directionLabel = L.marker([currentLat, currentLng], {
                icon: L.divIcon({
                    className: 'unified-direction-label',
                    html: `<div style="background: ${colors[colorIndex]}; color: white; padding: 2px 6px; border-radius: 3px; font-size: 11px; font-weight: bold;">${boundary.direction}</div>`,
                    iconSize: [40, 15],
                    iconAnchor: [20, 7]
                })
            }).addTo(unifiedMap);
            
            referenceDots.push(cornerMarker, directionLabel);
        }
    });
    
    // Create additional property polygon (orange color)
    if (points.length > 2) {
        const additionalPolygon = L.polygon(points, {
            color: '#ff6b00', // Orange for additional properties
            weight: 3,
            opacity: 0.8,
            fillColor: '#ff6b00',
            fillOpacity: 0.2,
            dashArray: '5, 5' // Different dash pattern for additional properties
        }).addTo(unifiedMap);
        
        // Add popup to polygon
        const polygonPopup = createUnifiedPopupContent(propertyData, propertyType, 'additional', propertyId);
        additionalPolygon.bindPopup(polygonPopup);
        
        // Store for cleanup
        additionalPropertyShapes[propertyId] = {
            polygon: additionalPolygon,
            dots: referenceDots
        };
    }
    
    console.log(`✅ Additional property ${propertyId} boundaries created`);
}

/**
 * Parse coordinates from string
 * @param {string} coordinateString - Coordinate string
 */
function parseUnifiedCoordinates(coordinateString) {
    if (!coordinateString || coordinateString.trim() === '') {
        return null;
    }
    
    const coords = coordinateString.split(',').map(c => parseFloat(c.trim()));
    
    if (coords.length !== 2 || isNaN(coords[0]) || isNaN(coords[1])) {
        return null;
    }
    
    return { lat: coords[0], lng: coords[1] };
}

/**
 * Parse bearing and distance from text
 * @param {string} text - Boundary text
 * @param {string} direction - Direction name
 */
function parseUnifiedBearingDistance(text, direction) {
    if (!text) return { bearing: 0, distance: 0, direction: direction };
    
    // Extract distance
    const distanceMatch = text.match(/(\d+\.?\d*)\s*m/i);
    const distance = distanceMatch ? parseFloat(distanceMatch[1]) : 0;
    
    // Extract bearing
    let bearing = 0;
    
    if (text.includes('N 0°') || text.includes('N 0 ')) bearing = 0;
    else if (text.includes('N 90°') || text.includes('N 90 ')) bearing = 90;
    else if (text.includes('S 0°') || text.includes('S 0 ')) bearing = 180;
    else if (text.includes('S 90°') || text.includes('S 90 ')) bearing = 270;
    else if (text.includes('N') && text.includes('E')) {
        const angleMatch = text.match(/N\s*(\d+)°?\s*E/i);
        bearing = angleMatch ? parseInt(angleMatch[1]) : 90;
    }
    else if (text.includes('S') && text.includes('E')) {
        const angleMatch = text.match(/S\s*(\d+)°?\s*E/i);
        bearing = angleMatch ? 180 - parseInt(angleMatch[1]) : 180;
    }
    else if (text.includes('S') && text.includes('W')) {
        const angleMatch = text.match(/S\s*(\d+)°?\s*W/i);
        bearing = angleMatch ? 180 + parseInt(angleMatch[1]) : 270;
    }
    else if (text.includes('N') && text.includes('W')) {
        const angleMatch = text.match(/N\s*(\d+)°?\s*W/i);
        bearing = angleMatch ? 360 - parseInt(angleMatch[1]) : 0;
    }
    
    return { bearing: bearing, distance: distance, direction: direction };
}

/**
 * Create unified popup content
 * @param {Object} propertyData - Property data
 * @param {string} propertyType - Type of property
 * @param {string} popupType - Type of popup (reference, polygon, additional)
 * @param {string} propertyId - Property ID (for additional properties)
 */
function createUnifiedPopupContent(propertyData, propertyType, popupType, propertyId = null) {
    const config = PROPERTY_TYPES[propertyType] || PROPERTY_TYPES.land;
    
    let title = '';
    let icon = '';
    
    switch (popupType) {
        case 'reference':
            title = 'Reference Point';
            icon = 'fas fa-map-pin';
            break;
        case 'polygon':
            title = `${config.label} Property`;
            icon = config.icon;
            break;
        case 'additional':
            title = `Additional Property ${propertyId}`;
            icon = 'fas fa-layer-group';
            break;
    }
    
    return `
        <div style="min-width: 200px;">
            <div style="background: linear-gradient(135deg, ${config.color} 0%, ${darkenColor(config.color, 20)} 100%); color: white; padding: 8px; margin: -10px -10px 10px -10px; border-radius: 5px 5px 0 0;">
                <h6 style="margin: 0; font-size: 14px; font-weight: bold;">
                    <i class="${icon}"></i> ${title}
                </h6>
            </div>
            
            <div style="padding: 5px 0;">
                ${propertyData.owner ? `<p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-user" style="color: ${config.color};"></i> Owner:</strong> ${propertyData.owner}</p>` : ''}
                ${propertyData.pin ? `<p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-hashtag" style="color: ${config.color};"></i> PIN:</strong> ${propertyData.pin}</p>` : ''}
                ${propertyData.area ? `<p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-ruler-combined" style="color: ${config.color};"></i> Area:</strong> ${propertyData.area} sq.m.</p>` : ''}
                ${propertyData.location ? `<p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-map-marker-alt" style="color: ${config.color};"></i> Location:</strong> ${propertyData.location}</p>` : ''}
            </div>
        </div>
    `;
}

/**
 * Clear all map elements
 */
function clearUnifiedMapElements() {
    if (!unifiedMap) return;
    
    // Clear reference dots
    if (window.unifiedReferenceDots) {
        window.unifiedReferenceDots.forEach(dot => {
            if (unifiedMap.hasLayer(dot)) {
                unifiedMap.removeLayer(dot);
            }
        });
        window.unifiedReferenceDots = [];
    }
    
    // Clear property polygon
    if (window.unifiedPropertyPolygon) {
        if (unifiedMap.hasLayer(window.unifiedPropertyPolygon)) {
            unifiedMap.removeLayer(window.unifiedPropertyPolygon);
        }
        window.unifiedPropertyPolygon = null;
    }
    
    // Clear coordinate marker
    if (coordinateMarker) {
        unifiedMap.removeLayer(coordinateMarker);
        coordinateMarker = null;
    }
}

/**
 * Clear additional property elements
 * @param {string} propertyId - Property ID to clear
 */
function clearUnifiedAdditionalProperty(propertyId) {
    if (!unifiedMap) return;
    
    // Clear additional property marker
    if (additionalPropertyMarkers[propertyId]) {
        unifiedMap.removeLayer(additionalPropertyMarkers[propertyId]);
        delete additionalPropertyMarkers[propertyId];
    }
    
    // Clear additional property shapes
    if (additionalPropertyShapes[propertyId]) {
        if (additionalPropertyShapes[propertyId].polygon && unifiedMap.hasLayer(additionalPropertyShapes[propertyId].polygon)) {
            unifiedMap.removeLayer(additionalPropertyShapes[propertyId].polygon);
        }
        if (additionalPropertyShapes[propertyId].dots) {
            additionalPropertyShapes[propertyId].dots.forEach(dot => {
                if (unifiedMap.hasLayer(dot)) {
                    unifiedMap.removeLayer(dot);
                }
            });
        }
        delete additionalPropertyShapes[propertyId];
    }
}

/**
 * Clear all additional properties
 */
function clearAllUnifiedAdditionalProperties() {
    if (!unifiedMap) return;
    
    // Clear all additional property markers
    Object.keys(additionalPropertyMarkers).forEach(propertyId => {
        if (unifiedMap.hasLayer(additionalPropertyMarkers[propertyId])) {
            unifiedMap.removeLayer(additionalPropertyMarkers[propertyId]);
        }
    });
    additionalPropertyMarkers = {};
    
    // Clear all additional property shapes
    Object.keys(additionalPropertyShapes).forEach(propertyId => {
        if (additionalPropertyShapes[propertyId].polygon && unifiedMap.hasLayer(additionalPropertyShapes[propertyId].polygon)) {
            unifiedMap.removeLayer(additionalPropertyShapes[propertyId].polygon);
        }
        if (additionalPropertyShapes[propertyId].dots) {
            additionalPropertyShapes[propertyId].dots.forEach(dot => {
                if (unifiedMap.hasLayer(dot)) {
                    unifiedMap.removeLayer(dot);
                }
            });
        }
    });
    additionalPropertyShapes = {};
    
    console.log('✅ All additional properties cleared');
}

/**
 * Get all additional property IDs
 */
function getUnifiedAdditionalPropertyIds() {
    return Object.keys(additionalPropertyMarkers);
}

/**
 * Check if additional property exists
 * @param {string} propertyId - Property ID to check
 */
function hasUnifiedAdditionalProperty(propertyId) {
    return additionalPropertyMarkers.hasOwnProperty(propertyId);
}

/**
 * Darken color utility
 * @param {string} color - Color to darken
 * @param {number} percent - Percentage to darken
 */
function darkenColor(color, percent) {
    const colorMap = {
        '#28a745': '#1e7e34',
        '#007bff': '#0056b3',
        '#ffc107': '#e0a800',
        '#ff6b00': '#e55a00'
    };
    return colorMap[color] || color;
}

/**
 * Get map instance
 */
function getUnifiedMap() {
    return unifiedMap;
}

/**
 * Check if map is initialized
 */
function isUnifiedMapInitialized() {
    return mapInitialized && unifiedMap !== null;
}

// Export functions for global use
window.initializeUnifiedMap = initializeUnifiedMap;
window.showUnifiedCoordinateMarker = showUnifiedCoordinateMarker;
window.showUnifiedPropertyBoundaries = showUnifiedPropertyBoundaries;
window.showUnifiedAdditionalPropertyMarker = showUnifiedAdditionalPropertyMarker;
window.showUnifiedAdditionalPropertyBoundaries = showUnifiedAdditionalPropertyBoundaries;
window.parseUnifiedBearingDistance = parseUnifiedBearingDistance;
window.clearUnifiedMapElements = clearUnifiedMapElements;
window.clearUnifiedAdditionalProperty = clearUnifiedAdditionalProperty;
window.clearAllUnifiedAdditionalProperties = clearAllUnifiedAdditionalProperties;
window.getUnifiedAdditionalPropertyIds = getUnifiedAdditionalPropertyIds;
window.hasUnifiedAdditionalProperty = hasUnifiedAdditionalProperty;
window.getUnifiedMap = getUnifiedMap;
window.isUnifiedMapInitialized = isUnifiedMapInitialized;

console.log('🗺️ Unified Map System loaded successfully!');
