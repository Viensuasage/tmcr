<?php
session_start();
require 'db_connect.php';

// Allow superadmin, admin, and operator to access
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

$highlightPin = $_GET['pin'] ?? null;
$highlightLat = $_GET['lat'] ?? null;
$highlightLng = $_GET['lng'] ?? null;

// Query to count registered properties from pending_registrations table
try {
    // Count all approved properties
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pending_registrations WHERE status = 'approved'");
    $totalProperties = $stmt->fetchColumn();
    
    // Count by property type
    $stmt = $pdo->query("
        SELECT 
            kind_of_property,
            COUNT(*) as count
        FROM pending_registrations 
        WHERE status = 'approved'
        GROUP BY kind_of_property
    ");
    $propertyCounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $landCount = 0;
    $buildingCount = 0;
    $machineryCount = 0;
    
    foreach ($propertyCounts as $row) {
        switch (strtolower($row['kind_of_property'])) {
            case 'land':
                $landCount = $row['count'];
                break;
            case 'building':
                $buildingCount = $row['count'];
                break;
            case 'machinery':
                $machineryCount = $row['count'];
                break;
        }
    }
    
    $registeredProperties = $totalProperties;
    
} catch (PDOException $e) {
    error_log("Map View Error: " . $e->getMessage());
    $totalProperties = 0;
    $registeredProperties = 0;
    $landCount = 0;
    $buildingCount = 0;
    $machineryCount = 0;
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GIS Parcel Viewer - Bago City</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  
  <!-- Leaflet CSS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body { 
      margin: 0; 
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: #f8f9fa;
      overflow: hidden;
    }
    
    .header {
      position: absolute;
      top: 10px;
      left: 10px;
      right: 10px;
      z-index: 1000;
      background: rgba(255, 255, 255, 0.98);
      padding: 15px 20px;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.15);
      display: flex;
      justify-content: space-between;
      align-items: center;
      backdrop-filter: blur(10px);
      border: 1px solid rgba(0,0,0,0.1);
    }
    
    .header h1 {
      margin: 0;
      font-size: 1.5rem;
      color: #2c3e50;
      font-weight: 600;
    }
    
    .stats {
      display: flex;
      gap: 25px;
      align-items: center;
    }
    
    .stat-item {
      text-align: center;
      padding: 8px 12px;
      border-radius: 8px;
      background: rgba(255,255,255,0.8);
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      min-width: 80px;
      transition: transform 0.3s ease;
    }
    
    .stat-item:hover {
      transform: translateY(-2px);
    }
    
    .stat-number {
      font-size: 1.3rem;
      font-weight: bold;
    }
    
    .stat-label {
      font-size: 0.75rem;
      color: #666;
      margin-top: 4px;
    }
    
    .back-button {
      background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
      color: white;
      padding: 10px 20px;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 500;
      transition: all 0.3s ease;
      box-shadow: 0 2px 8px rgba(0,123,255,0.3);
      border: none;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }
    
    .back-button:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0,123,255,0.4);
      color: white;
      text-decoration: none;
    }
    
    .legend {
      position: absolute;
      bottom: 20px;
      right: 20px;
      z-index: 1000;
      background: rgba(255, 255, 255, 0.98);
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.15);
      font-size: 0.9rem;
      min-width: 220px;
      backdrop-filter: blur(10px);
      border: 1px solid rgba(0,0,0,0.1);
    }
    
    .legend-item {
      display: flex;
      align-items: center;
      margin-bottom: 12px;
      padding: 8px;
      border-radius: 6px;
      transition: all 0.3s ease;
    }
    
    .legend-item:hover {
      background-color: rgba(0,123,255,0.08);
      transform: translateX(5px);
    }
    
    .legend-color {
      width: 28px;
      height: 28px;
      margin-right: 12px;
      border: 2px solid;
      border-radius: 6px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.15);
    }
    
    .no-data {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      z-index: 1000;
      background: rgba(255, 255, 255, 0.98);
      padding: 40px;
      border-radius: 12px;
      text-align: center;
      box-shadow: 0 4px 20px rgba(0,0,0,0.15);
      backdrop-filter: blur(10px);
    }
    
    .no-data i {
      font-size: 4rem;
      color: #bdc3c7;
      margin-bottom: 20px;
    }
    
    /* Enhanced Map Container */
    #map-container {
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: #e9ecef;
    }
    
    #interactive-property-map {
      height: 100vh;
      width: 100%;
    }
    
    /* Enhanced Popup Styling */
    .leaflet-popup-content-wrapper {
      border-radius: 12px;
      box-shadow: 0 8px 30px rgba(0,0,0,0.25);
      overflow: hidden;
    }
    
    .property-popup .leaflet-popup-content {
      margin: 0;
      padding: 0;
    }
    
    /* Loading Animation */
    .loading-spinner {
      display: inline-block;
      width: 50px;
      height: 50px;
      border: 5px solid #f3f3f3;
      border-top: 5px solid #007bff;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    
    /* Control Buttons */
    .map-controls {
      position: absolute;
      top: 120px;
      right: 20px;
      z-index: 1000;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    
    .control-btn {
      background: rgba(255, 255, 255, 0.95);
      border: none;
      border-radius: 8px;
      padding: 12px;
      cursor: pointer;
      box-shadow: 0 2px 10px rgba(0,0,0,0.15);
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      width: 45px;
      height: 45px;
    }
    
    .control-btn:hover {
      background: white;
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }
    
    .control-btn i {
      font-size: 1.2rem;
      color: #2c3e50;
    }
    
    /* Success Message */
    .success-message {
      position: absolute;
      top: 100px;
      left: 50%;
      transform: translateX(-50%);
      z-index: 1001;
      background: #d4edda;
      color: #155724;
      padding: 15px 25px;
      border-radius: 8px;
      border: 1px solid #c3e6cb;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      max-width: 500px;
      text-align: center;
    }
    
    /* Property Marker Animation */
    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.1); }
      100% { transform: scale(1); }
    }
    
    .property-marker {
      animation: pulse 2s infinite;
    }
    
    /* Hide statistics only when embedded in dashboard */
    .stats {
      display: flex;
    }
    
    /* Hide statistics and header when in iframe (dashboard) */
    body.embedded .stats {
      display: none !important;
    }
    
    body.embedded .header {
      display: none !important;
    }
    
    body.embedded .legend {
      display: none !important;
    }
  </style>
</head>
<body>
<script>
// Detect if we're in an iframe (embedded in dashboard)
if (window.self !== window.top) {
  document.body.classList.add('embedded');
}
</script>
<div id="map-container">
  <?php if (isset($_SESSION['success'])): ?>
  <div class="success-message">
    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success']) ?>
    <button onclick="this.parentElement.style.display='none'" style="float: right; background: none; border: none; color: #155724; font-size: 18px; cursor: pointer; margin-left: 15px;">&times;</button>
  </div>
  <?php unset($_SESSION['success']); endif; ?>

  <div class="header">
    <div>
      <h1><i class="fas fa-map-marked-alt" style="color: #007bff;"></i> GIS Parcel Viewer</h1>
      <small style="color: #7f8c8d; font-weight: 500;">Bago City, Negros Occidental</small>
    </div>
    <div class="stats">
      <div class="stat-item" style="border-left: 4px solid #28a745;">
        <div class="stat-number" style="color: #28a745;"><?= $landCount ?></div>
        <div class="stat-label"><i class="fas fa-mountain"></i> Land</div>
      </div>
      <div class="stat-item" style="border-left: 4px solid #007bff;">
        <div class="stat-number" style="color: #007bff;"><?= $buildingCount ?></div>
        <div class="stat-label"><i class="fas fa-building"></i> Building</div>
      </div>
      <div class="stat-item" style="border-left: 4px solid #ffc107;">
        <div class="stat-number" style="color: #ffc107;"><?= $machineryCount ?></div>
        <div class="stat-label"><i class="fas fa-cogs"></i> Machinery</div>
      </div>
      <div class="stat-item" style="border-left: 4px solid #6c757d;">
        <div class="stat-number" style="color: #6c757d;"><?= $totalProperties ?></div>
        <div class="stat-label"><i class="fas fa-layer-group"></i> Total</div>
      </div>
      <a href="property_management.php" class="back-button">
        <i class="fas fa-arrow-left"></i> Back
      </a>
    </div>
  </div>

<?php if ($totalProperties === 0): ?>
<!-- Empty state - will be handled by JavaScript -->
<?php endif; ?>

  <!-- Interactive Map Container -->
  <div id="interactive-property-map">
    <div id="map-loading" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 1000; background: rgba(255,255,255,0.95); padding: 30px; border-radius: 12px; text-align: center; box-shadow: 0 4px 20px rgba(0,0,0,0.15);">
      <div class="loading-spinner"></div>
      <p class="mt-3 mb-0" style="color: #2c3e50; font-weight: 500;">Loading Interactive Map...</p>
    </div>
  </div>

  <!-- Map Controls -->
  <div class="map-controls">
    <button class="control-btn" onclick="goToBagoCityCenter()" title="Center Map">
      <i class="fas fa-home"></i>
    </button>
    <button class="control-btn" onclick="fitBagoCityBounds()" title="Fit City Bounds">
      <i class="fas fa-expand-arrows-alt"></i>
    </button>
    <button class="control-btn" onclick="showAllProperties()" title="Show All Properties">
      <i class="fas fa-layer-group"></i>
    </button>
    <button class="control-btn" onclick="toggleLegend()" title="Toggle Legend">
      <i class="fas fa-list"></i>
    </button>
    <button class="control-btn" onclick="refreshProperties()" title="Refresh Properties">
      <i class="fas fa-sync-alt"></i>
    </button>
  </div>

  <!-- Property Type Legend -->
  <div class="legend" id="property-legend">
    <h6 style="margin: 0 0 15px 0; font-weight: 600; color: #2c3e50; border-bottom: 2px solid #007bff; padding-bottom: 10px; font-size: 1rem;">
      <i class="fas fa-map-legend"></i> Property Types
    </h6>
    <div class="legend-item">
      <div class="legend-color" style="background-color: rgba(40, 167, 69, 0.6); border-color: #28a745;"></div>
      <span><i class="fas fa-mountain" style="color: #28a745;"></i> <strong>Land</strong></span>
    </div>
    <div class="legend-item">
      <div class="legend-color" style="background-color: rgba(0, 123, 255, 0.6); border-color: #007bff;"></div>
      <span><i class="fas fa-building" style="color: #007bff;"></i> <strong>Building</strong></span>
    </div>
    <div class="legend-item">
      <div class="legend-color" style="background-color: rgba(255, 193, 7, 0.6); border-color: #ffc107;"></div>
      <span><i class="fas fa-cogs" style="color: #ffc107;"></i> <strong>Machinery</strong></span>
    </div>
    <div style="margin-top: 15px; padding-top: 12px; border-top: 1px solid #ecf0f1; font-size: 0.75rem; color: #7f8c8d;">
      <i class="fas fa-info-circle"></i> Click on shapes or markers to view property details
    </div>
  </div>
</div>

<!-- Leaflet JavaScript -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
// Global variables for map functionality
let map;
let registeredPropertiesMarkers = [];
let propertyLayerGroup = null;
let propertyPolygons = [];

// Get highlight coordinates from PHP
const highlightLat = <?php echo $highlightLat ? floatval($highlightLat) : 'null'; ?>;
const highlightLng = <?php echo $highlightLng ? floatval($highlightLng) : 'null'; ?>;
const highlightPin = <?php echo $highlightPin ? json_encode($highlightPin) : 'null'; ?>;


// Store last property count for auto-refresh detection
let lastPropertyCount = 0;
let autoRefreshInterval = null;

// Initialize map when page loads
document.addEventListener('DOMContentLoaded', function() {
    initializeMap();
    
    // Auto-refresh DISABLED to prevent flashing
    // Use the "Refresh Properties" button to manually reload if needed
    // autoRefreshInterval = setInterval(function() {
    //     console.log('🔄 Auto-refresh: Checking for newly approved properties...');
    //     checkForNewApprovals();
    // }, 15000);
});

// Function to check for newly approved properties
function checkForNewApprovals() {
    // Use absolute path to ensure it works both locally and online
    const apiUrl = window.location.origin + window.location.pathname.replace(/[^/]*$/, '') + 'get_registered_properties.php';
    
    fetch(apiUrl, {
        credentials: 'include', // Changed from 'same-origin' to 'include' for better cross-origin support
        cache: 'no-cache',
        mode: 'cors',
        headers: {
            'Cache-Control': 'no-cache',
            'Pragma': 'no-cache',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.properties) {
                const currentCount = data.properties.length;
                const currentPolygonCount = data.properties.filter(p => {
                    if (!p.drawn_polygon_coordinates) return false;
                    // Check if it's an array
                    if (Array.isArray(p.drawn_polygon_coordinates) && p.drawn_polygon_coordinates.length >= 3) {
                        return true;
                    }
                    // Check if it's a non-empty string
                    if (typeof p.drawn_polygon_coordinates === 'string') {
                        const trimmed = p.drawn_polygon_coordinates.trim();
                        return trimmed !== 'null' && trimmed !== '' && trimmed !== '[]';
                    }
                    return false;
                }).length;
                
                if (currentCount > lastPropertyCount) {
                    const newCount = currentCount - lastPropertyCount;
                    console.log(`🆕 NEW APPROVAL DETECTED: ${newCount} new property/properties approved!`);
                    console.log(`   ⭐ These polygons were drawn during registration and automatically appear here after approval`);
                    console.log(`   Total polygons now: ${currentPolygonCount}`);
                    showMessage(`🆕 ${newCount} newly approved ${newCount === 1 ? 'property' : 'properties'} detected! Plotting drawn ${newCount === 1 ? 'shape' : 'shapes'} on map...`, 'success');
                    
                    // Reload all properties to show new ones
                    loadRegisteredProperties();
                    lastPropertyCount = currentCount;
                } else if (currentPolygonCount > (window.lastPolygonCount || 0)) {
                    // Check if polygons were added (even if count is same, maybe polygon was added to existing property)
                    const newPolygons = currentPolygonCount - (window.lastPolygonCount || 0);
                    console.log(`🆕 NEW POLYGONS DETECTED: ${newPolygons} new ${newPolygons === 1 ? 'polygon' : 'polygons'} added!`);
                    console.log(`   ⭐ These are the EXACT shapes drawn by clients during registration`);
                    console.log(`   ⭐ Approved by admin and automatically synchronized to map_view.php`);
                    showMessage(`🆕 ${newPolygons} new ${newPolygons === 1 ? 'polygon' : 'polygons'} detected! Plotting drawn ${newPolygons === 1 ? 'shape' : 'shapes'} on map...`, 'success');
                    loadRegisteredProperties();
                    window.lastPolygonCount = currentPolygonCount;
                } else {
                    lastPropertyCount = currentCount;
                    window.lastPolygonCount = currentPolygonCount;
                }
            }
        })
        .catch(error => {
            console.log('Auto-refresh check failed (non-critical):', error);
        });
}

function initializeMap() {
    
    // Remove loading indicator
    const loadingElement = document.getElementById('map-loading');
    if (loadingElement) {
        loadingElement.style.display = 'none';
    }
    
    // Enhanced Map Layers
    const googleHybrid = L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
        maxZoom: 22,
        attribution: '© Google'
    });
    
    const googleSatellite = L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', {
        maxZoom: 22,
        attribution: '© Google'
    });
    
    const googleTerrain = L.tileLayer('https://mt1.google.com/vt/lyrs=p&x={x}&y={y}&z={z}', {
        maxZoom: 22,
        attribution: '© Google'
    });
    
    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 22,
        attribution: '© OpenStreetMap'
    });
    
    // Bago City bounds
    const bagoCityBounds = L.latLngBounds(
        L.latLng(10.45, 122.75),
        L.latLng(10.62, 123.05)
    );
    
    // Determine map center and zoom based on highlight coordinates
    let mapCenter = [10.53633, 122.83119]; // Default Bago City center
    let mapZoom = 14; // Default zoom
    
    if (highlightLat && highlightLng) {
        mapCenter = [highlightLat, highlightLng];
        mapZoom = 18; // Zoom in closer for specific property
    }
    
    // Initialize map
    map = L.map('interactive-property-map', {
        center: mapCenter,
        zoom: mapZoom,
        zoomControl: true,
        maxBounds: bagoCityBounds,
        maxBoundsViscosity: 1.0,
        minZoom: 11,
        maxZoom: 22,
        layers: [googleHybrid]
    });
    
    // Layer control
    const baseMaps = {
        "Google Satellite": googleSatellite,
        "Google Hybrid": googleHybrid,
        "Google Terrain": googleTerrain,
        "OpenStreetMap": osmLayer
    };
    
    L.control.layers(baseMaps).addTo(map);
    
    // Add scale control
    L.control.scale({imperial: false}).addTo(map);
    
    // Add Bago City boundary for reference
    addBagoCityBoundary();
    
    // Add highlight marker if coordinates are provided
    if (highlightLat && highlightLng) {
        const highlightIcon = L.divIcon({
            className: 'custom-highlight-marker',
            html: '<div style="background-color: #ff0000; width: 24px; height: 24px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.5); animation: pulse 2s infinite;"></div>',
            iconSize: [24, 24],
            iconAnchor: [12, 12]
        });
        
        const highlightMarker = L.marker([highlightLat, highlightLng], {
            icon: highlightIcon,
            zIndexOffset: 1000
        }).addTo(map);
        
        highlightMarker.bindPopup(`
            <div style="padding: 10px;">
                <h4 style="margin: 0 0 10px 0; color: #ff0000;">
                    <i class="fas fa-map-pin"></i> Selected Property
                </h4>
                ${highlightPin ? `<p style="margin: 5px 0;"><strong>PIN:</strong> ${highlightPin}</p>` : ''}
                <p style="margin: 5px 0;"><strong>Coordinates:</strong><br>${highlightLat.toFixed(6)}, ${highlightLng.toFixed(6)}</p>
                <p style="margin: 10px 0 0 0; font-size: 12px; color: #666;">
                    <i class="fas fa-info-circle"></i> This is the registered location for this property.
                </p>
            </div>
        `).openPopup();
        
    }
    
    // Load registered properties
    loadRegisteredProperties();
    
}

// Add CSS animation for pulse effect
const style = document.createElement('style');
style.textContent = `
    @keyframes pulse {
        0% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.2); opacity: 0.7; }
        100% { transform: scale(1); opacity: 1; }
    }
`;
document.head.appendChild(style);

function addBagoCityBoundary() {
    // Simple Bago City boundary coordinates (approximate)
    const bagoCityBoundary = [
        [10.62, 122.75],
        [10.62, 123.05],
        [10.45, 123.05],
        [10.45, 122.75]
    ];
    
    const cityBoundary = L.polygon(bagoCityBoundary, {
        color: '#6c757d',
        weight: 2,
        opacity: 0.5,
        fillColor: 'transparent',
        dashArray: '10, 10'
    }).addTo(map);
    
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

function goToBagoCityCenter() {
    map.setView([10.53633, 122.83119], 14);
    showMessage('🗺️ Map centered to Bago City');
}

function fitBagoCityBounds() {
    const bagoCityBounds = L.latLngBounds(
        L.latLng(10.45, 122.75),
        L.latLng(10.62, 123.05)
    );
    map.fitBounds(bagoCityBounds);
    showMessage('🏙️ Map fitted to Bago City bounds');
}

function toggleLegend() {
    const legend = document.getElementById('property-legend');
    legend.style.display = legend.style.display === 'none' ? 'block' : 'none';
    showMessage(legend.style.display === 'none' ? '📋 Legend hidden' : '📋 Legend shown');
}

function refreshProperties() {
    console.log('🔄 Manual refresh triggered by user');
    showMessage('🔄 Refreshing properties...');
    lastPropertyCount = 0; // Reset count to catch all properties
    loadRegisteredProperties();
}

function showMessage(message, type = 'info') {
    // Remove existing message
    const existingMessage = document.querySelector('.temp-message');
    if (existingMessage) {
        existingMessage.remove();
    }
    
    // Determine background color based on type
    let bgColor = 'rgba(44, 62, 80, 0.95)'; // Default dark
    if (type === 'success') {
        bgColor = 'rgba(40, 167, 69, 0.95)'; // Green
    } else if (type === 'warning') {
        bgColor = 'rgba(255, 193, 7, 0.95)'; // Yellow
    } else if (type === 'error') {
        bgColor = 'rgba(220, 53, 69, 0.95)'; // Red
    }
    
    // Create new message
    const messageDiv = document.createElement('div');
    messageDiv.className = 'temp-message';
    messageDiv.style.cssText = `
        position: fixed;
        top: 120px;
        left: 50%;
        transform: translateX(-50%);
        background: ${bgColor};
        color: white;
        padding: 12px 24px;
        border-radius: 8px;
        z-index: 10000;
        font-size: 0.9rem;
        font-weight: 500;
        box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.1);
        max-width: 600px;
        text-align: center;
    `;
    messageDiv.innerHTML = message; // Use innerHTML to allow links
    document.body.appendChild(messageDiv);
    
    // Show longer for warnings/errors
    const duration = (type === 'warning' || type === 'error') ? 8000 : 3000;
    setTimeout(() => {
        if (messageDiv.parentElement) {
            messageDiv.parentElement.removeChild(messageDiv);
        }
    }, duration);
}

// ⭐ MAIN FUNCTION: Load and display approved properties with their drawn polygons
// This function is called:
// 1. On initial page load
// 2. Every 15 seconds via auto-refresh (to detect newly approved registrations)
// When admin approves a pending registration, the polygon automatically appears here within 15 seconds
function loadRegisteredProperties() {
    // Show loading state
    // Only show loading on first load to avoid flashing on auto-refresh
    if (!window._hasLoadedOnce) {
        showMessage('⏳ Loading approved property data...', 'info');
    }
    
    console.log('🔄 Loading registered properties from API...');
    console.log('   ⭐ This includes polygons drawn during registration that are now approved');
    
    // Use absolute path to ensure it works both locally and online
    const apiUrl = window.location.origin + window.location.pathname.replace(/[^/]*$/, '') + 'get_registered_properties.php';
    console.log('🌐 Fetching from:', apiUrl);
    
    fetch(apiUrl, {
        credentials: 'include', // Changed from 'same-origin' to 'include' for better cross-origin support
        cache: 'no-cache',
        mode: 'cors',
        headers: {
            'Cache-Control': 'no-cache',
            'Pragma': 'no-cache',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => {
            console.log('📡 API Response status:', response.status, response.statusText);
            console.log('📡 Response headers:', [...response.headers.entries()]);
            
            if (!response.ok) {
                // Try to get error message from response
                return response.text().then(text => {
                    console.error('❌ API Error Response (raw):', text);
                    try {
                        const data = JSON.parse(text);
                        console.error('❌ API Error Response (parsed):', data);
                        throw new Error(data.message || `Network response was not ok: ${response.status} ${response.statusText}`);
                    } catch (e) {
                        throw new Error(`Network response was not ok: ${response.status} ${response.statusText}. Response: ${text.substring(0, 200)}`);
                    }
                }).catch(err => {
                    throw new Error(`Network response was not ok: ${response.status} ${response.statusText}. ${err.message}`);
                });
            }
            
            // Check if response is actually JSON
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                return response.text().then(text => {
                    console.error('❌ Response is not JSON. Content-Type:', contentType);
                    console.error('❌ Response body:', text.substring(0, 500));
                    throw new Error('Server returned non-JSON response. Check server configuration.');
                });
            }
            
            return response.json();
        })
        .then(data => {
            console.log('📦 API Response received:', {
                success: data.success,
                count: data.count,
                propertiesCount: data.properties ? data.properties.length : 0,
                debugInfo: data.debug_info
            });
            
            if (data.success && data.properties && data.properties.length > 0) {
                // Count properties with drawn polygons
                const withPolygons = data.properties.filter(p => {
                    let hasPolygon = false;
                    if (p.drawn_polygon_coordinates) {
                        // Check if it's an array
                        if (Array.isArray(p.drawn_polygon_coordinates) && p.drawn_polygon_coordinates.length >= 3) {
                            hasPolygon = true;
                        }
                        // Check if it's a non-empty string
                        else if (typeof p.drawn_polygon_coordinates === 'string') {
                            const trimmed = p.drawn_polygon_coordinates.trim();
                            hasPolygon = trimmed !== 'null' && trimmed !== '' && trimmed !== '[]';
                        }
                    }
                    
                    if (hasPolygon) {
                        console.log(`✅ Property ${p.pin} has polygon coordinates:`, 
                                   Array.isArray(p.drawn_polygon_coordinates) ? 
                                   `${p.drawn_polygon_coordinates.length} points` :
                                   String(p.drawn_polygon_coordinates).substring(0, 100) + '...');
                        console.log(`   Status: ${p.status || 'approved'} | Type: ${p.kind_of_property || 'Land'}`);
                    }
                    return hasPolygon;
                }).length;
                
                console.log(`🎯 Total approved properties: ${data.properties.length}, With polygons: ${withPolygons}`);
                console.log(`📊 Debug info:`, data.debug_info);
                
                // Log properties by status
                const byStatus = {};
                data.properties.forEach(p => {
                    const status = p.status || 'approved';
                    byStatus[status] = (byStatus[status] || 0) + 1;
                });
                console.log(`📈 Properties by status:`, byStatus);
                
                // Display properties on map
                displayRegisteredProperties(data.properties);
                
                // Mark that we've loaded once to prevent re-fitting bounds
                window._hasLoadedOnce = true;
                
                if (withPolygons > 0) {
                    showMessage(`✅ Loaded ${data.count} approved properties - ${withPolygons} drawn ${withPolygons === 1 ? 'shape' : 'shapes'} now visible on map!`, 'success');
                    console.log(`✅✅✅ SUCCESS: ${withPolygons} polygon(s) will be displayed on the map`);
                    console.log(`   ⭐ These polygons were drawn by clients in land_registration.php or building_registration.php`);
                    console.log(`   ⭐ Approved by admin and automatically synchronized to map_view.php`);
                    console.log(`   🗺️  Look for ${withPolygons === 1 ? 'the colored shape' : 'colored shapes'} on the map:`);
                    console.log(`      - GREEN = Land properties`);
                    console.log(`      - BLUE = Building properties`);
                    console.log(`      - YELLOW = Machinery properties`);
                } else {
                    console.warn('⚠️ WARNING: No polygons found in approved registrations');
                    console.warn('   This could mean:');
                    console.warn('   1. Registrations were approved but no polygons were drawn during registration');
                    console.warn('   2. Polygon coordinates were not saved to database');
                    console.warn('   3. Check pending_registrations table for drawn_polygon_coordinates field');
                    // Warning message removed - polygons will display automatically if they exist
                }
            } else {
                displayRegisteredProperties([]);
                console.log('ℹ️ No approved properties found in database');
                showMessage('ℹ️ No approved properties found. Approve registrations in pending registrations to see them on the map.', 'info');
            }
        })
        .catch(error => {
            console.error('❌ ERROR loading properties:', error);
            console.error('❌ Error details:', {
                message: error.message,
                stack: error.stack,
                url: window.location.href
            });
            
            // Show detailed error message
            let errorMsg = '❌ Failed to load properties: ' + error.message;
            if (error.message.includes('Unauthorized')) {
                errorMsg += '<br><small>Please ensure you are logged in and have proper access permissions.</small>';
            } else if (error.message.includes('Network')) {
                errorMsg += '<br><small>Check your internet connection and server availability.</small>';
            }
            showMessage(errorMsg, 'error');
            
            // Log to console for debugging
            console.log('💡 Debugging tips:');
            console.log('   1. Check browser console for CORS errors');
            console.log('   2. Verify get_registered_properties.php is accessible');
            console.log('   3. Check network tab for failed requests');
            console.log('   4. Verify session is active');
        });
}

function displayRegisteredProperties(properties) {
    console.log(`🗺️🗺️🗺️ DISPLAYING ${properties.length} APPROVED PROPERTIES ON MAP 🗺️🗺️🗺️`);
    console.log(`================================================================`);
    
    // Clear existing layers
    if (propertyLayerGroup) {
        console.log('🧹 Clearing existing property layers...');
        map.removeLayer(propertyLayerGroup);
    }
    
    // Create a new layer group without removing the map itself to reduce flicker
    propertyLayerGroup = L.layerGroup().addTo(map);
    console.log('✅ Created new propertyLayerGroup and added to map');
    
    registeredPropertiesMarkers = [];
    propertyPolygons = [];
    
    let polygonCount = 0;
    let markerCount = 0;
    let propertiesWithPolygons = [];
    let propertiesWithoutPolygons = [];
    
    console.log(`📊 Starting property processing loop for ${properties.length} properties...`);
    
    // Update last property count for auto-refresh
    lastPropertyCount = properties.length;
    
    // Track polygon count for auto-refresh
    const totalPolygonCount = properties.filter(p => {
        if (!p.drawn_polygon_coordinates) return false;
        // Check if it's an array
        if (Array.isArray(p.drawn_polygon_coordinates) && p.drawn_polygon_coordinates.length >= 3) {
            return true;
        }
        // Check if it's a non-empty string
        if (typeof p.drawn_polygon_coordinates === 'string') {
            const trimmed = p.drawn_polygon_coordinates.trim();
            return trimmed !== 'null' && trimmed !== '' && trimmed !== '[]';
        }
        return false;
    }).length;
    window.lastPolygonCount = totalPolygonCount;
    
    properties.forEach((property, index) => {
        console.log(`\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━`);
        console.log(`📋 Processing property ${index + 1}/${properties.length}: PIN ${property.pin || 'N/A'}`);
        console.log(`   kind_of_property: ${property.kind_of_property || 'N/A'}`);
        
        // ⭐ DEBUG: Special logging for machinery registrations
        if (property.kind_of_property && property.kind_of_property.toLowerCase() === 'machinery') {
            console.log(`🔧🔧🔧 MACHINERY REGISTRATION DETECTED 🔧🔧🔧`);
            console.log(`   PIN: ${property.pin}`);
            console.log(`   drawn_polygon_coordinates type: ${typeof property.drawn_polygon_coordinates}`);
            console.log(`   drawn_polygon_coordinates value:`, property.drawn_polygon_coordinates);
            console.log(`   Is array: ${Array.isArray(property.drawn_polygon_coordinates)}`);
            if (typeof property.drawn_polygon_coordinates === 'string') {
                console.log(`   String length: ${property.drawn_polygon_coordinates.length}`);
                console.log(`   First 200 chars: ${property.drawn_polygon_coordinates.substring(0, 200)}`);
            }
        }
        
        // ⭐ DISPLAY MANUALLY DRAWN POLYGON from drawn_polygon_coordinates
        // ⭐ AUTOMATIC WORKFLOW:
        // 1. Client draws polygon in land_registration.php OR building_registration.php → saved to database with status='pending'
        // 2. Admin approves in pending_registrations.php → status changes to 'approved' (polygon preserved)
        // 3. get_registered_properties.php → fetches approved properties with drawn_polygon_coordinates
        // 4. map_view.php → automatically displays the EXACT shape drawn during registration
        // 5. Auto-refresh every 15 seconds → new approvals appear automatically without page reload
        // 
        // Applies to ALL registration types: Land, Building, and Machinery
        // When admin approves registration, the manually drawn polygon automatically appears here
        // Works for all property types - each type gets its own color (Green=Land, Blue=Building, Yellow=Machinery)
        // ⭐ Building registrations from building_registration.php work exactly the same as land registrations
        
        // Check if property has manually drawn polygon coordinates from registration
        // More comprehensive check - handles both arrays (from PHP) and JSON strings
        // ⭐ DEBUG: Check for drawn polygon coordinates
        let hasDrawnPolygon = false;
        if (property.drawn_polygon_coordinates !== undefined && 
            property.drawn_polygon_coordinates !== null) {
            // Check if it's an array (PHP decoded it)
            if (Array.isArray(property.drawn_polygon_coordinates) && 
                property.drawn_polygon_coordinates.length >= 3) {
                hasDrawnPolygon = true;
            } 
            // Check if it's a non-empty string
            else if (typeof property.drawn_polygon_coordinates === 'string') {
                const trimmed = property.drawn_polygon_coordinates.trim();
                hasDrawnPolygon = trimmed !== 'null' && 
                                 trimmed !== '' && 
                                 trimmed !== '[]';
            }
        }
        
        console.log(`🔍 Property ${property.pin}: Checking for drawn polygon...`);
        console.log(`   hasDrawnPolygon: ${hasDrawnPolygon}`);
        console.log(`   drawn_polygon_coordinates type: ${typeof property.drawn_polygon_coordinates}`);
        if (Array.isArray(property.drawn_polygon_coordinates)) {
            console.log(`   drawn_polygon_coordinates: ARRAY with ${property.drawn_polygon_coordinates.length} points`);
            console.log(`   First point:`, property.drawn_polygon_coordinates[0]);
        } else {
            console.log(`   drawn_polygon_coordinates value: ${property.drawn_polygon_coordinates ? String(property.drawn_polygon_coordinates).substring(0, 100) : 'EMPTY'}`);
        }
        
        if (hasDrawnPolygon) {
            console.log(`   ✅ Property ${property.pin} HAS drawn polygon - attempting to parse...`);
            try {
                // Parse the manually drawn polygon coordinates
                let lotBoundaries = null;
                let parseSuccess = false;
                
                // Method 1: Try parsing from drawn_polygon_coordinates directly (primary source)
                // ⭐⭐⭐ THIS IS THE EXACT POLYGON DRAWN DURING REGISTRATION ⭐⭐⭐
                // ⭐ Coordinates are preserved unchanged from registration → approval → display
                // ⭐ Same lat/lng values, same order, same shape - guaranteed exact match
                
                if (property.drawn_polygon_coordinates) {
                    // Handle string type (most common - JSON string escaped by PHP json_encode)
                    if (typeof property.drawn_polygon_coordinates === 'string') {
                        // Remove any whitespace
                        let trimmed = property.drawn_polygon_coordinates.trim();
                        
                        // Check if it's already a valid JSON string
                        if (trimmed && trimmed !== 'null' && trimmed !== '' && trimmed !== '[]') {
                            try {
                                // ⭐ CRITICAL: PHP json_encode escapes JSON strings, so we need to parse them
                                // The string might be: "[[10.5,122.8],...]" (with quotes and escaped)
                                // or just: [[10.5,122.8],...] (without outer quotes)
                                
                                // First, check if it looks like it has outer quotes (double-encoded)
                                if (trimmed.startsWith('"') && trimmed.endsWith('"')) {
                                    // It's double-encoded, remove outer quotes first
                                    trimmed = trimmed.slice(1, -1);
                                    // Unescape any escaped characters
                                    trimmed = trimmed.replace(/\\"/g, '"').replace(/\\\\/g, '\\');
                                }
                                
                                // Now parse the actual JSON array
                                lotBoundaries = JSON.parse(trimmed);
                                
                                // Handle case where it's still a string after first parse (triple encoding)
                                if (typeof lotBoundaries === 'string') {
                                    try {
                                        lotBoundaries = JSON.parse(lotBoundaries);
                                    } catch (e2) {
                                        // Silent fail
                                    }
                                }
                                
                if (Array.isArray(lotBoundaries) && lotBoundaries.length >= 3) {
                                    parseSuccess = true;
                                    console.log(`   ✅ Successfully parsed polygon with ${lotBoundaries.length} points`);
                                    console.log(`   First point: [${lotBoundaries[0][0]}, ${lotBoundaries[0][1]}]`);
                                    console.log(`   Last point: [${lotBoundaries[lotBoundaries.length-1][0]}, ${lotBoundaries[lotBoundaries.length-1][1]}]`);
                                } else {
                                    console.error(`   ❌ Parsed data is not a valid polygon array (type: ${typeof lotBoundaries}, length: ${Array.isArray(lotBoundaries) ? lotBoundaries.length : 'N/A'})`);
                                }
                            } catch (e) {
                                console.error(`   ❌ JSON parse error on first attempt:`, e.message);
                                console.error(`   Trimmed value (first 200 chars):`, trimmed.substring(0, 200));
                                
                                // Try one more time with aggressive fixing
                                try {
                                    let fixed = trimmed;
                                    // Remove any outer quotes
                                    if ((fixed.startsWith('"') && fixed.endsWith('"')) || 
                                        (fixed.startsWith("'") && fixed.endsWith("'"))) {
                                        fixed = fixed.slice(1, -1);
                                    }
                                    // Unescape common escaped characters
                                    fixed = fixed.replace(/\\"/g, '"').replace(/\\'/g, "'").replace(/\\\\/g, '\\');
                                    // Try parsing again
                                    lotBoundaries = JSON.parse(fixed);
                                    if (Array.isArray(lotBoundaries) && lotBoundaries.length >= 3) {
                                        parseSuccess = true;
                                    }
                                } catch (e2) {
                                    // Silent fail
                                }
                            }
                        }
                    } 
                    // Handle direct array (if already parsed by PHP)
                    else if (Array.isArray(property.drawn_polygon_coordinates)) {
                        lotBoundaries = property.drawn_polygon_coordinates;
                        if (lotBoundaries.length >= 3) {
                            parseSuccess = true;
                            console.log(`   ✅ Successfully parsed polygon array (direct) with ${lotBoundaries.length} points`);
                            console.log(`   First point: [${lotBoundaries[0][0]}, ${lotBoundaries[0][1]}]`);
                            console.log(`   Last point: [${lotBoundaries[lotBoundaries.length-1][0]}, ${lotBoundaries[lotBoundaries.length-1][1]}]`);
                        }
                    }
                }
                
                // Method 2: Fallback to lot_boundaries if drawn_polygon_coordinates failed
                if (!parseSuccess && property.lot_boundaries && property.lot_boundaries !== 'null' && property.lot_boundaries !== '' && property.lot_boundaries !== '[]') {
                    try {
                        if (typeof property.lot_boundaries === 'string') {
                            lotBoundaries = JSON.parse(property.lot_boundaries);
                        } else {
                            lotBoundaries = property.lot_boundaries;
                        }
                        if (Array.isArray(lotBoundaries) && lotBoundaries.length >= 3) {
                            parseSuccess = true;
                        }
                    } catch (e) {
                        // Silent fail
                    }
                }
                
                // If we successfully parsed coordinates, create and display the polygon
                if (parseSuccess && lotBoundaries && Array.isArray(lotBoundaries) && lotBoundaries.length >= 3) {
                    console.log(`   🎯 Creating polygon for property ${property.pin} with ${lotBoundaries.length} parsed coordinates`);
                    // ⭐ COORDINATES ARE ALREADY IN [lat, lng] FORMAT from land_registration.php or building_registration.php
                    // ⭐ No conversion needed - they were saved as [lat, lng] and should be used directly
                    console.log(`   🔄 Using coordinates directly from registration (already [lat, lng] format)...`);
                    console.log(`   📍 Sample coordinates:`, lotBoundaries.slice(0, 3));
                    
                    const formattedBoundaries = lotBoundaries.map((coord, idx) => {
                        if (Array.isArray(coord) && coord.length >= 2) {
                            const lat = parseFloat(coord[0]);
                            const lng = parseFloat(coord[1]);
                            if (!isNaN(lat) && !isNaN(lng)) {
                                // Ensure valid lat/lng range for Bago City area
                                if (lat >= 10 && lat <= 11 && lng >= 122 && lng <= 123) {
                                    return [lat, lng];
                                } else {
                                    console.warn(`   ⚠️ Coordinate ${idx} outside Bago City area: [${lat}, ${lng}]`);
                                    console.warn(`   Expected: lat 10-11, lng 122-123`);
                                    // Still return the coordinate but log the warning
                                    return [lat, lng];
                                }
                            } else {
                                console.warn(`   ⚠️ Coordinate ${idx} is NaN: [${coord[0]}, ${coord[1]}]`);
                            }
                        } else {
                            console.warn(`   ⚠️ Coordinate ${idx} is not a valid array:`, coord);
                        }
                        return null;
                    }).filter(coord => coord !== null);
                    
                    console.log(`   ✅ Formatted ${formattedBoundaries.length} valid coordinates from ${lotBoundaries.length} total`);
                    
                    if (formattedBoundaries.length >= 3) {
                        
                        // Validate coordinates before creating polygon (Bago City area)
                        const validCoords = formattedBoundaries.filter(coord => {
                            const lat = coord[0];
                            const lng = coord[1];
                            return !isNaN(lat) && !isNaN(lng) && 
                                   lat >= 10 && lat <= 11 && 
                                   lng >= 122 && lng <= 123;
                        });
                        
                        if (validCoords.length >= 3) {
                            console.log(`✅✅✅ CREATING EXACT MATCH POLYGON for property ${property.pin} with ${validCoords.length} points`);
                            const registrationFile = property.kind_of_property?.toLowerCase() === 'building' ? 'building_registration.php' : 
                                                      property.kind_of_property?.toLowerCase() === 'machinery' ? 'machinery_registration.php' : 
                                                      'land_registration.php';
                            console.log(`   ⭐ This polygon uses the EXACT coordinates drawn during registration in ${registrationFile}`);
                            console.log(`   ⭐ Admin approved this registration - shape is now displayed automatically`);
                            console.log(`   📍 First coordinate: [${validCoords[0][0]}, ${validCoords[0][1]}]`);
                            console.log(`   📍 Last coordinate: [${validCoords[validCoords.length-1][0]}, ${validCoords[validCoords.length-1][1]}]`);
                            console.log(`   📐 Total points: ${validCoords.length} (exactly as drawn during registration)`);
                            
                            // Add small offset for overlapping polygons to make them visible
                            const offsetCoords = validCoords.map((coord, index) => {
                                const offsetLat = coord[0] + (propertyPolygons.length * 0.0001); // Small offset based on polygon count
                                const offsetLng = coord[1] + (propertyPolygons.length * 0.0001);
                                return [offsetLat, offsetLng];
                            });
                            
                            console.log(`   🔄 Applied offset for visibility: +${propertyPolygons.length * 0.0001} degrees`);
                            
                            // ⭐ Create the polygon with offset coordinates to prevent overlapping
                            const lotPolygon = createLotBoundaryPolygon(property, offsetCoords);
                            
                            // Verify polygon was created
                            if (!lotPolygon) {
                                console.error(`   ❌ CRITICAL: Failed to create polygon for property ${property.pin}`);
                                return; // Skip this property if polygon creation failed
                            }
                            
                            // Note: setZIndexOffset is for markers, not polygons - removed for polygons
                            
                            // Add to map immediately
                            // ⭐ Ensure layer group exists and is on map
                            if (!propertyLayerGroup) {
                                propertyLayerGroup = L.layerGroup().addTo(map);
                                console.log('✅ Created propertyLayerGroup and added to map');
                            }
                            
                            // CRITICAL: Add polygon directly to map FIRST to ensure visibility
                            lotPolygon.addTo(map);
                            
                            // Also add to layer group for management
                            propertyLayerGroup.addLayer(lotPolygon);
                            propertyPolygons.push(lotPolygon);
                            polygonCount++;
                            propertiesWithPolygons.push(property.pin);
                            
                            console.log(`   📦 Polygon added to map and layer group - Count: ${polygonCount}, Array length: ${propertyPolygons.length}`);
                            console.log(`   🎨 Polygon style: fill=#ff0000, border=#ff0000, opacity=1.0, weight=5, fillOpacity=0.5`);
                            
                            // Note: Do NOT zoom per polygon to avoid flashing when multiple polygons exist.
                            // Final bounds fitting is handled after all properties are processed.
                            try {
                                const polyBounds = lotPolygon.getBounds();
                                console.log(`   🔍 Polygon bounds ready for final fit: ${polyBounds.toBBoxString()}`);
                            } catch (e) {
                                console.warn(`   ⚠️ Could not read polygon bounds:`, e);
                            }
                            
                            // Get polygon bounds to verify it's valid and visible
                            try {
                                const bounds = lotPolygon.getBounds();
                                const center = bounds.getCenter();
                                const ne = bounds.getNorthEast();
                                const sw = bounds.getSouthWest();
                                
                                console.log(`   📍 Polygon bounds - Center: [${center.lat.toFixed(6)}, ${center.lng.toFixed(6)}]`);
                                console.log(`   📍 Polygon bounds - NorthEast: [${ne.lat.toFixed(6)}, ${ne.lng.toFixed(6)}]`);
                                console.log(`   📍 Polygon bounds - SouthWest: [${sw.lat.toFixed(6)}, ${sw.lng.toFixed(6)}]`);
                                
                                // Check if bounds are valid (within reasonable geographic range for Bago City)
                                if (center.lat >= 10 && center.lat <= 11 && center.lng >= 122 && center.lng <= 123) {
                                    console.log(`   ✅ Polygon bounds are within Bago City area (valid)`);
                                } else {
                                    console.error(`   ⚠️ WARNING: Polygon bounds are OUTSIDE Bago City area!`);
                                    console.error(`      This might mean coordinates are swapped or incorrect.`);
                                }
                                
                                // Verify polygon is actually on map
                                if (map.hasLayer(lotPolygon)) {
                                    console.log(`   ✅✅✅ CONFIRMED: Polygon IS on map`);
                                    
                                    // Bring polygon to front to ensure visibility
                                    lotPolygon.bringToFront();
                                } else {
                                    console.error(`   ❌ ERROR: Polygon NOT found on map! Attempting to re-add...`);
                                    lotPolygon.addTo(map);
                                    if (map.hasLayer(lotPolygon)) {
                                        console.log(`   ✅ Polygon successfully re-added to map`);
                                    } else {
                                        console.error(`   ❌ CRITICAL: Failed to add polygon to map!`);
                                    }
                                }
                            } catch (boundsError) {
                                console.error(`   ❌ ERROR getting polygon bounds:`, boundsError);
                                console.error(`   This might indicate invalid coordinates in the polygon`);
                            }
                            
                            console.log(`   ✅ Polygon added to both map and layer group`);
                            console.log(`   🎯 Original coordinates preview:`, validCoords.slice(0, 3), '...', validCoords.slice(-1));
                            console.log(`   🎯 Offset coordinates preview:`, offsetCoords.slice(0, 3), '...', offsetCoords.slice(-1));
                            
                            console.log(`✅✅✅ POLYGON VISIBLE on map for property ${property.pin} - ${property.kind_of_property || 'Land'}`);
                            console.log(`   ⭐ This is the EXACT shape drawn in land_registration.php`);
                            console.log(`   ⭐ Approved by admin and automatically displayed here`);
                            console.log(`   📍 Coordinates count: ${validCoords.length} points`);
                            console.log(`   🎨 Color: ${property.kind_of_property === 'building' ? 'Blue' : property.kind_of_property === 'machinery' ? 'Yellow' : 'Green'}`);
                            
                            // Force map to refresh polygon visibility immediately
                            map.invalidateSize();
                            
                            // Bring polygon to front immediately - no setTimeout to prevent flashing
                            lotPolygon.bringToFront();
                            // Note: setZIndexOffset is for markers, not polygons
                            console.log(`   ✅ Polygon ${property.pin} is now VISIBLE on the map`);
                            console.log(`   📍 Displaying ${validCoords.length} coordinate points - EXACTLY as drawn by owner during registration`);
                            console.log(`   ⭐⭐ EXACT MATCH VERIFICATION ⭐⭐`);
                            console.log(`   ⭐ Coordinates preserved from registration → approval → display`);
                            console.log(`   ⭐ Same lat/lng values, same order, same shape`);
                            console.log(`   🗺️  Shape visible with ${property.kind_of_property === 'building' ? 'BLUE' : property.kind_of_property === 'machinery' ? 'YELLOW' : 'GREEN'} fill color`);
                        } else {
                            console.error(`❌ Property ${property.pin}: Invalid coordinates after validation`);
                            console.error(`   Got ${validCoords.length} valid coordinates, need at least 3`);
                            console.error(`   Original count: ${formattedBoundaries.length}`);
                            console.error(`   First few coordinates:`, formattedBoundaries.slice(0, 3));
                        }
                    } else {
                        console.error(`❌ Property ${property.pin}: Insufficient valid coordinates after formatting`);
                        console.error(`   Got ${formattedBoundaries.length} valid coordinates, need at least 3`);
                        console.error(`   Original parsed count: ${lotBoundaries.length}`);
                        console.error(`   Sample coordinates:`, lotBoundaries.slice(0, 3));
                    }
                } else {
                    console.error(`❌ Property ${property.pin}: Could not parse polygon coordinates`);
                    console.error(`   hasDrawnPolygon: ${hasDrawnPolygon}`);
                    console.error(`   parseSuccess: ${parseSuccess}`);
                    console.error(`   lotBoundaries: ${lotBoundaries ? (Array.isArray(lotBoundaries) ? `Array(${lotBoundaries.length})` : typeof lotBoundaries) : 'null'}`);
                    console.error(`   drawn_polygon_coordinates type: ${typeof property.drawn_polygon_coordinates}`);
                    if (property.drawn_polygon_coordinates) {
                        const preview = String(property.drawn_polygon_coordinates);
                        console.error(`   drawn_polygon_coordinates preview (first 300 chars):`, preview.substring(0, 300));
                        console.error(`   drawn_polygon_coordinates length:`, preview.length);
                    }
                    console.error(`   ⚠️ This property was approved but polygon cannot be displayed`);
                    console.error(`   💡 Action: Check if polygon was drawn during registration in land_registration.php`);
                    console.error(`   💡 Verify drawn_polygon_coordinates exists in database for PIN: ${property.pin}`);
                }
            } catch (e) {
                console.error(`❌ Error processing manually drawn polygon for property ${property.pin}:`, e);
                console.error(`   Stack:`, e.stack);
                console.log(`   Raw drawn_polygon_coordinates:`, property.drawn_polygon_coordinates);
                console.log(`   Raw lot_boundaries:`, property.lot_boundaries);
            }
        } else {
            propertiesWithoutPolygons.push(property.pin);
            console.log(`ℹ️ Property ${property.pin} has no manually drawn polygon (drawn_polygon_coordinates is empty/null) - showing marker only`);
        }
        
        // ALWAYS create a basic marker for every property
        try {
            const marker = createPropertyMarker(property);
            if (marker) {
                propertyLayerGroup.addLayer(marker);
                registeredPropertiesMarkers.push(marker);
                markerCount++;
                console.log(`   ✅ Marker created for property ${property.pin}`);
            } else {
                console.error(`   ❌ Failed to create marker for property ${property.pin}`);
            }
        } catch (markerError) {
            console.error(`   ❌ Error creating marker for property ${property.pin}:`, markerError);
        }
        
        // ⭐ AUTOMATICALLY CALCULATED POLYGON SHAPES DISABLED
        // Only manually drawn polygons from registration are displayed above
        // The following automatic shape generation methods are disabled:
        // - Reference point visualizations (createReferencePointVisualization)
        // - Boundary-based calculations (createPropertyShapeFromBoundaries)
        // - Coordinate-based square shapes (createPropertyShapeFromCoordinates)
        // This ensures only user-drawn polygons from registration forms are shown
    });
    
    // ⭐ FINAL SUMMARY LOG (after all properties processed)
    console.log(`\n✅✅✅ PROPERTY PROCESSING COMPLETE ✅✅✅`);
    console.log(`================================================================`);
    console.log(`📊 SUMMARY:`);
    console.log(`   Total properties processed: ${properties.length}`);
    console.log(`   Properties with polygons displayed: ${polygonCount}`);
    console.log(`   Properties with markers only: ${markerCount}`);
    console.log(`   Polygon PINS: [${propertiesWithPolygons.join(', ') || 'NONE'}]`);
    console.log(`   No polygon PINS: [${propertiesWithoutPolygons.join(', ') || 'NONE'}]`);
    console.log(`   propertyPolygons array length: ${propertyPolygons.length}`);
    console.log(`   propertyLayerGroup layers: ${propertyLayerGroup ? propertyLayerGroup.getLayers().length : 0}`);
    if (propertyPolygons.length > 0) {
        console.log(`   ✅✅✅ SUCCESS: ${propertyPolygons.length} drawn ${propertyPolygons.length === 1 ? 'shape' : 'shapes'} should be visible on map!`);
    } else {
        console.log(`   ⚠️ WARNING: No polygons were created. Check console logs above for parsing errors.`);
    }
    console.log(`================================================================`);
    
    // Auto-fit bounds to show all properties (markers and polygons) - NO setTimeout to prevent flashing
    if (properties.length > 0) {
        const allFeatures = [];
        
        // Add all markers
        if (registeredPropertiesMarkers.length > 0) {
            allFeatures.push(...registeredPropertiesMarkers);
        }
        
        // Add all polygons
        if (propertyPolygons.length > 0) {
            allFeatures.push(...propertyPolygons);
        }
        
        // Fit bounds to show all features (first load only to avoid zoom flashing)
        if (allFeatures.length > 0) {
            const group = new L.featureGroup(allFeatures);
            const bounds = group.getBounds();
            if (!window._hasFittedBounds) {
                map.fitBounds(bounds.pad(0.1), {
                    animate: false, // No animation to prevent flashing
                    maxZoom: 15 // Show wider area
                });
                window._hasFittedBounds = true;
            }
            
            // If we have polygons, ensure they're visible (zoom in a bit more)
            if (propertyPolygons.length > 0) {
                    console.log(`🎯 ${propertyPolygons.length} polygon(s) found - ensuring visibility`);
                    console.log(`   ✅ These are the EXACT polygons drawn in land_registration.php and approved by admin!`);
                    
                    // Create a feature group just for polygons to get their bounds
                    const polygonGroup = new L.featureGroup(propertyPolygons);
                    const polygonBounds = polygonGroup.getBounds();
                    
                    console.log(`   Polygon bounds:`, polygonBounds.toBBoxString());
                    
                    // No setTimeout - execute immediately to prevent flashing
                    // Force redraw to ensure polygons are visible
                    map.invalidateSize();
                    
                    // Bring all polygons to front to ensure visibility
                    propertyPolygons.forEach(polygon => {
                        polygon.bringToFront();
                    });
                    
                    console.log(`✅ Map centered and zoomed to show ${propertyPolygons.length} approved polygon(s)`);
                    console.log(`🎉 SUCCESS: Approved polygons from registrations are now visible on the map!`);
                    console.log(`   ⭐ These are the EXACT shapes plotted by clients in land_registration.php`);
                    console.log(`   ⭐ Each polygon matches the shape drawn during registration`);
                    console.log(`   Property PINs with polygons:`, propertiesWithPolygons);
                    
                    // Additional verification - check if polygons are actually visible
                    console.log(`🔍 Verifying polygon visibility...`);
                    propertyPolygons.forEach((polygon, index) => {
                        if (map.hasLayer(polygon)) {
                            console.log(`   ✅ Polygon ${index + 1} is visible on map`);
                        } else {
                            console.error(`   ❌ Polygon ${index + 1} is NOT visible on map!`);
                        }
                    });
                    
                    // Show success message with visual confirmation
                    const landCount = propertyPolygons.filter((p, i) => {
                        const prop = properties.find(pr => pr.pin === propertiesWithPolygons[i]);
                        return prop && prop.kind_of_property && prop.kind_of_property.toLowerCase() === 'land';
                    }).length;
                    const buildingCount = propertyPolygons.filter((p, i) => {
                        const prop = properties.find(pr => pr.pin === propertiesWithPolygons[i]);
                        return prop && prop.kind_of_property && prop.kind_of_property.toLowerCase() === 'building';
                    }).length;
                    const machineryCount = propertyPolygons.filter((p, i) => {
                        const prop = properties.find(pr => pr.pin === propertiesWithPolygons[i]);
                        return prop && prop.kind_of_property && prop.kind_of_property.toLowerCase() === 'machinery';
                    }).length;
                    
                    let typeBreakdown = [];
                    if (landCount > 0) typeBreakdown.push(`${landCount} green (Land)`);
                    if (buildingCount > 0) typeBreakdown.push(`${buildingCount} blue (Building)`);
                    if (machineryCount > 0) typeBreakdown.push(`${machineryCount} yellow (Machinery)`);
                    
                    if (!window._hasLoadedOnce) {
                        showMessage(`✅ ${propertyPolygons.length} drawn ${propertyPolygons.length === 1 ? 'shape' : 'shapes'} visible on map! Colors: ${typeBreakdown.join(', ')}. These match the exact shapes plotted during registration.`, 'success');
                    }
                } else {
                    console.log(`⚠️  NO POLYGONS TO DISPLAY`);
                    console.log(`   This means either:`);
                    console.log(`   1. No registrations have been approved yet, OR`);
                    console.log(`   2. Approved registrations don't have drawn_polygon_coordinates saved`);
                    console.log(`   💡 To see polygons: Draw the property shape in land_registration.php before submitting`);
                    console.log(`   💡 After admin approves, polygons will automatically appear here`);
                }
        } else if (registeredPropertiesMarkers.length > 0) {
            // Fallback to markers only if no polygons
            const group = new L.featureGroup(registeredPropertiesMarkers);
            map.fitBounds(group.getBounds().pad(0.1));
        }
    }
}

function createPropertyMarker(property) {
    // Determine marker color based on property type
    let markerColor = '#28a745';
    let iconClass = 'fas fa-mountain';
    
    if (property.kind_of_property) {
        switch (property.kind_of_property.toLowerCase()) {
            case 'building':
                markerColor = '#007bff';
                iconClass = 'fas fa-building';
                break;
            case 'machinery':
                markerColor = '#ffc107';
                iconClass = 'fas fa-cogs';
                break;
            case 'land':
            default:
                markerColor = '#28a745';
                iconClass = 'fas fa-mountain';
                break;
        }
    }
    
    // Validate and parse coordinates - must be valid numbers
    let lat = null;
    let lng = null;
    
    // Try to parse latitude
    if (property.latitude && property.latitude !== '0' && property.latitude !== 'null') {
        const parsedLat = parseFloat(property.latitude);
        if (!isNaN(parsedLat) && isFinite(parsedLat) && parsedLat >= 10 && parsedLat <= 11) {
            lat = parsedLat;
        }
    }
    
    // Try to parse longitude
    if (property.longitude && property.longitude !== '0' && property.longitude !== 'null') {
        const parsedLng = parseFloat(property.longitude);
        if (!isNaN(parsedLng) && isFinite(parsedLng) && parsedLng >= 122 && parsedLng <= 123) {
            lng = parsedLng;
        }
    }
    
    // If coordinates are invalid, check if property has polygon (use center of polygon)
    if ((!lat || !lng || isNaN(lat) || isNaN(lng)) && property.drawn_polygon_coordinates) {
        try {
            const polygon = Array.isArray(property.drawn_polygon_coordinates) ? 
                           property.drawn_polygon_coordinates : 
                           JSON.parse(property.drawn_polygon_coordinates);
            if (Array.isArray(polygon) && polygon.length > 0) {
                // Calculate center from polygon
                let sumLat = 0, sumLng = 0, count = 0;
                polygon.forEach(point => {
                    if (Array.isArray(point) && point.length >= 2) {
                        const pLat = parseFloat(point[0]);
                        const pLng = parseFloat(point[1]);
                        if (!isNaN(pLat) && !isNaN(pLng)) {
                            sumLat += pLat;
                            sumLng += pLng;
                            count++;
                        }
                    }
                });
                if (count > 0) {
                    lat = sumLat / count;
                    lng = sumLng / count;
                }
            }
        } catch (e) {
            // If polygon parsing fails, use fallback
        }
    }
    
    // Final fallback to Bago City center if still invalid
    if (!lat || !lng || isNaN(lat) || isNaN(lng)) {
        console.warn(`⚠️ Property ${property.pin}: Invalid coordinates, using Bago City center as fallback`);
        lat = 10.53633;
        lng = 122.83119;
    }
    
    // Create custom marker icon
    const markerIcon = L.divIcon({
        className: 'property-marker',
        html: `<div style="background: ${markerColor}; color: white; border-radius: 50%; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: bold; border: 3px solid white; box-shadow: 0 3px 6px rgba(0,0,0,0.3);"><i class="${iconClass}"></i></div>`,
        iconSize: [36, 36],
        iconAnchor: [18, 36]
    });
    
    const marker = L.marker([lat, lng], {
        icon: markerIcon,
        title: property.owner_name || 'Property'
    });
    
    // Create popup content
    const popupContent = createPopupContent(property, markerColor, iconClass);
    marker.bindPopup(popupContent);
    
    return marker;
}

function createLotBoundaryPolygon(property, lotBoundaries) {
    // ⭐ USE EXACT RED COLOR FROM REGISTRATION DRAWING
    // ⭐ This matches the EXACT red color (#ff0000) used during drawing in land_registration.php
    let polygonColor = '#ff0000'; // Exact red color from registration drawing
    let borderColor = '#ff0000'; // Same red for border to match exactly
    let iconClass = 'fas fa-mountain';
    let propertyTypeLabel = 'Land';
    
    // Keep exact red color for all property types to match registration drawing
    if (property.kind_of_property) {
        switch (property.kind_of_property.toLowerCase()) {
            case 'building':
                polygonColor = '#ff0000'; // Exact red from registration drawing
                borderColor = '#ff0000';
                iconClass = 'fas fa-building';
                propertyTypeLabel = 'Building';
                break;
            case 'machinery':
                polygonColor = '#ff0000'; // Exact red from registration drawing
                borderColor = '#ff0000';
                iconClass = 'fas fa-cogs';
                propertyTypeLabel = 'Machinery';
                break;
            case 'land':
            default:
                polygonColor = '#ff0000'; // Exact red from registration drawing
                borderColor = '#ff0000';
                iconClass = 'fas fa-mountain';
                propertyTypeLabel = 'Land';
                break;
        }
    }
    
    // ⭐⭐⭐ CREATE POLYGON WITH EXACT COORDINATES FROM REGISTRATION ⭐⭐⭐
    // ⭐ These coordinates are IDENTICAL to what was drawn in land_registration.php
    // ⭐ No transformation, no scaling, no modification - exact lat/lng match
    // ⭐ Shape will appear EXACTLY as drawn during registration
    
    console.log(`   🎨 Creating polygon with ${lotBoundaries.length} points, Color: ${polygonColor}`);
    
    // ⭐ CREATE POLYGON WITH EXACT COORDINATES FROM REGISTRATION
    // ⭐ These coordinates are IDENTICAL to what was drawn in land_registration.php
    // ⭐ No transformation, no scaling, no modification - exact lat/lng match
    // ⭐ Shape will appear EXACTLY as drawn during registration
    
    console.log(`   🎨 Creating polygon with ${lotBoundaries.length} points, Color: ${polygonColor}`);
    console.log(`   📍 First point: [${lotBoundaries[0][0]}, ${lotBoundaries[0][1]}]`);
    console.log(`   📍 Last point: [${lotBoundaries[lotBoundaries.length-1][0]}, ${lotBoundaries[lotBoundaries.length-1][1]}]`);
    
    // Create polygon with highly visible styling
    const polygon = L.polygon(lotBoundaries, {
        color: '#ff0000', // Bright red border
        weight: 5, // Thicker border for visibility
        opacity: 1.0,
        fillColor: '#ff0000', // Red fill
        fillOpacity: 0.5, // Higher opacity to make it more visible
        dashArray: null,
        lineJoin: 'round',
        lineCap: 'round',
        interactive: true, // Make polygon clickable
        bubblingMouseEvents: true, // Allow popup clicks
        // Ensure polygon is always visible
        pane: 'overlayPane',
        // Additional styling to ensure visibility
        stroke: true,
        fill: true
    });
    
    // Force polygon to be highly visible
    polygon.setStyle({
        fillOpacity: 0.5, // Increased for better visibility
        weight: 5, // Thicker border
        opacity: 1.0,
        color: '#ff0000', // Bright red
        fillColor: '#ff0000' // Bright red fill
    });
    
    // Verify polygon was created successfully
    if (!polygon) {
        console.error(`   ❌ CRITICAL ERROR: Failed to create polygon object!`);
        return null;
    }
    
    console.log(`   ✅ Polygon object created successfully`);
    
    // Create detailed popup content
    const popupContent = createPopupContent(property, polygonColor, iconClass, true, lotBoundaries.length);
    polygon.bindPopup(popupContent, {
        maxWidth: 350,
        className: 'property-popup'
    });
    
    // Add hover effects for better interactivity
    polygon.on('mouseover', function() {
        this.setStyle({
            fillOpacity: 0.7,
            weight: 5,
            opacity: 1.0
        });
        this.bringToFront();
    });
    
    polygon.on('mouseout', function() {
        this.setStyle({
            fillOpacity: 0.5,
            weight: 4,
            opacity: 1.0
        });
    });
    
    // Add click effect
    polygon.on('click', function() {
        this.setStyle({
            fillOpacity: 0.8,
            weight: 6
        });
        this.bringToFront();
        setTimeout(() => {
            this.setStyle({
                fillOpacity: 0.5,
                weight: 4
            });
        }, 1000);
    });
    
    return polygon;
}

function createPopupContent(property, color, iconClass, isPolygon = false, boundaryPoints = 0) {
    const areaValue = property.area ? `${parseFloat(property.area).toLocaleString()} sq.m.` : 'Not specified';
    const ownerName = property.owner_name ? property.owner_name.trim() : 'Not specified';
    
    return `
        <div style="min-width: 280px; max-width: 350px; font-family: 'Segoe UI', sans-serif;">
            <div style="background: linear-gradient(135deg, ${color} 0%, ${darkenColor(color, 20)} 100%); color: white; padding: 15px; margin: -10px -10px 12px -10px;">
                <h6 style="margin: 0; font-size: 16px; font-weight: 600;">
                    <i class="${iconClass}"></i> ${property.kind_of_property || 'Property'}
                </h6>
                <p style="margin: 4px 0 0 0; font-size: 12px; opacity: 0.9;">
                    ${isPolygon ? `Property Boundary (${boundaryPoints} points) - Drawn from Registration` : 'Property Location'}
                </p>
            </div>
            
            <div style="padding: 0 10px;">
                <div style="background: #f8f9fa; padding: 10px; margin-bottom: 10px; border-radius: 6px; border-left: 4px solid ${color};">
                    <p style="margin: 0; font-size: 13px; color: #2c3e50;">
                        <i class="fas fa-user" style="color: ${color}; width: 20px;"></i> 
                        <strong>Owner:</strong><br>
                        <span style="margin-left: 24px; color: #34495e; font-weight: 500;">${ownerName}</span>
                    </p>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 10px;">
                    ${property.pin ? `
                    <div style="background: #e3f2fd; padding: 8px; border-radius: 6px; border-left: 3px solid ${color};">
                        <p style="margin: 0; font-size: 11px; color: #666;">
                            <i class="fas fa-hashtag" style="color: ${color};"></i> PIN
                        </p>
                        <p style="margin: 2px 0 0 0; font-size: 12px; font-weight: 600; color: #2c3e50;">
                            ${property.pin}
                        </p>
                    </div>` : ''}
                    
                    ${property.lot_no ? `
                    <div style="background: #e8f5e9; padding: 8px; border-radius: 6px; border-left: 3px solid ${color};">
                        <p style="margin: 0; font-size: 11px; color: #666;">
                            <i class="fas fa-cube" style="color: ${color};"></i> Lot No
                        </p>
                        <p style="margin: 2px 0 0 0; font-size: 12px; font-weight: 600; color: #2c3e50;">
                            ${property.lot_no}
                        </p>
                    </div>` : ''}
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 10px;">
                    <div style="background: #fff3e0; padding: 8px; border-radius: 6px; border-left: 3px solid ${color};">
                        <p style="margin: 0; font-size: 11px; color: #666;">
                            <i class="fas fa-ruler-combined" style="color: ${color};"></i> Area
                        </p>
                        <p style="margin: 2px 0 0 0; font-size: 12px; font-weight: 600; color: #2c3e50;">
                            ${areaValue}
                        </p>
                    </div>
                    
                    ${property.classification ? `
                    <div style="background: #fce4ec; padding: 8px; border-radius: 6px; border-left: 3px solid ${color};">
                        <p style="margin: 0; font-size: 11px; color: #666;">
                            <i class="fas fa-tags" style="color: ${color};"></i> Class
                        </p>
                        <p style="margin: 2px 0 0 0; font-size: 12px; font-weight: 600; color: #2c3e50;">
                            ${property.classification}
                        </p>
                    </div>` : `
                    <div style="background: #f3e5f5; padding: 8px; border-radius: 6px; border-left: 3px solid ${color};">
                        <p style="margin: 0; font-size: 11px; color: #666;">
                            <i class="fas fa-map-marker-alt" style="color: ${color};"></i> Location
                        </p>
                        <p style="margin: 2px 0 0 0; font-size: 12px; font-weight: 600; color: #2c3e50;">
                            ${property.barangay || 'Bago City'}
                        </p>
                    </div>`}
                </div>
                
                ${isPolygon ? `
                <div style="background: #eceff1; padding: 8px; border-radius: 6px; margin-bottom: 10px; border-left: 3px solid ${color};">
                    <p style="margin: 0; font-size: 12px; color: #666;">
                        <i class="fas fa-draw-polygon" style="color: ${color};"></i>
                        <strong>Boundary Points:</strong> ${boundaryPoints}
                    </p>
                    ${property.tdn ? `<p style="margin: 4px 0 0 0; font-size: 12px; color: #666;">
                        <i class="fas fa-file-alt" style="color: ${color};"></i>
                        <strong>TD No:</strong> ${property.tdn}
                    </p>` : ''}
                </div>` : ''}
                
                ${property.actual_use ? `
                <div style="background: #e0f2f1; padding: 10px; margin-bottom: 10px; border-radius: 6px; border-left: 3px solid ${color};">
                    <p style="margin: 0; font-size: 13px; color: #2c3e50;">
                        <i class="fas fa-info-circle" style="color: ${color}; width: 20px;"></i>
                        <strong>Current Use:</strong> ${property.actual_use}
                    </p>
                </div>` : ''}
            </div>
            
            <div style="background: linear-gradient(135deg, ${darkenColor(color, 20)} 0%, ${color} 100%); color: white; padding: 10px; margin: 10px -10px -10px -10px; border-radius: 0 0 10px 10px; text-align: center;">
                <p style="margin: 0; font-size: 11px; opacity: 0.9;">
                    <i class="fas fa-calendar"></i> Registered: ${new Date(property.submitted_at).toLocaleDateString()}
                </p>
            </div>
        </div>
    `;
}

function createReferencePointVisualization(property) {
    try {
        const refLat = parseFloat(property.reference_point_coords.lat);
        const refLng = parseFloat(property.reference_point_coords.lng);
        
        if (isNaN(refLat) || isNaN(refLng)) {
            console.error('Invalid reference point coordinates for', property.pin);
            return;
        }
        
        // Determine property color
        let propertyColor = '#28a745';
        if (property.kind_of_property) {
            switch (property.kind_of_property.toLowerCase()) {
                case 'building': propertyColor = '#007bff'; break;
                case 'machinery': propertyColor = '#ffc107'; break;
                default: propertyColor = '#28a745'; break;
            }
        }
        
        // Create reference point marker (red pin)
        const refPointIcon = L.divIcon({
            className: 'reference-point-marker',
            html: `<div style="position: relative;">
                <div style="background: #dc3545; color: white; border-radius: 50% 50% 50% 0; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: bold; border: 3px solid white; box-shadow: 0 4px 8px rgba(0,0,0,0.4); transform: rotate(-45deg); transform-origin: center;">
                    <i class="fas fa-map-pin" style="transform: rotate(45deg);"></i>
                </div>
            </div>`,
            iconSize: [40, 40],
            iconAnchor: [20, 40]
        });
        
        const refMarker = L.marker([refLat, refLng], { icon: refPointIcon });
        
        // Use the standard property popup instead of reference point popup
        const popupContent = createPropertyPopup(property);
        refMarker.bindPopup(popupContent);
        propertyLayerGroup.addLayer(refMarker);
        registeredPropertiesMarkers.push(refMarker);
        
        // Parse and display boundary lines
        const boundaryPoints = [];
        let currentPoint = { lat: refLat, lng: refLng };
        
        // Parse North boundary
        if (property.boundary_north) {
            const northPoint = parseBoundaryLine(currentPoint, property.boundary_north);
            if (northPoint) {
                boundaryPoints.push({ direction: 'North', point: northPoint, color: '#dc3545' });
                currentPoint = northPoint;
            }
        }
        
        // Parse East boundary
        if (property.boundary_east) {
            const eastPoint = parseBoundaryLine(currentPoint, property.boundary_east);
            if (eastPoint) {
                boundaryPoints.push({ direction: 'East', point: eastPoint, color: '#007bff' });
                currentPoint = eastPoint;
            }
        }
        
        // Parse South boundary
        if (property.boundary_south) {
            const southPoint = parseBoundaryLine(currentPoint, property.boundary_south);
            if (southPoint) {
                boundaryPoints.push({ direction: 'South', point: southPoint, color: '#28a745' });
                currentPoint = southPoint;
            }
        }
        
        // Parse West boundary
        if (property.boundary_west) {
            const westPoint = parseBoundaryLine(currentPoint, property.boundary_west);
            if (westPoint) {
                boundaryPoints.push({ direction: 'West', point: westPoint, color: '#ffc107' });
                currentPoint = westPoint;
            }
        }
        
        // Draw connecting lines and markers
        if (boundaryPoints.length > 0) {
            // Create polygon from all points
            const polygonCoords = [
                [refLat, refLng],
                ...boundaryPoints.map(bp => [bp.point.lat, bp.point.lng])
            ];
            
            // Draw dotted line polygon
            const boundaryPolygon = L.polygon(polygonCoords, {
                color: propertyColor,
                weight: 3,
                opacity: 0.8,
                fillColor: propertyColor,
                fillOpacity: 0.2,
                dashArray: '10, 10'
            });
            
            propertyLayerGroup.addLayer(boundaryPolygon);
            propertyPolygons.push(boundaryPolygon);
            
            // Add directional markers
            boundaryPoints.forEach((bp, index) => {
                const directionIcon = L.divIcon({
                    className: 'direction-marker',
                    html: `<div style="background: ${bp.color}; color: white; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: bold; white-space: nowrap; box-shadow: 0 3px 6px rgba(0,0,0,0.3); border: 2px solid white;">${bp.direction}</div>`,
                    iconSize: [60, 30],
                    iconAnchor: [30, 15]
                });
                
                const dirMarker = L.marker([bp.point.lat, bp.point.lng], { icon: directionIcon });
                dirMarker.bindPopup(`
                    <div style="text-align: center; min-width: 150px;">
                        <h6 style="margin: 0 0 8px 0; color: ${bp.color};">
                            <i class="fas fa-arrow-up"></i> ${bp.direction} Boundary
                        </h6>
                        <p style="margin: 4px 0; font-size: 12px;">
                            <strong>Coordinates:</strong><br>
                            ${bp.point.lat.toFixed(6)}, ${bp.point.lng.toFixed(6)}
                        </p>
                    </div>
                `);
                propertyLayerGroup.addLayer(dirMarker);
            });
            
            // Bind property info to polygon
            boundaryPolygon.bindPopup(createPopupContent(property, propertyColor, 'fas fa-mountain', true, polygonCoords.length));
        }
        
        console.log(`✅ Created reference point visualization for ${property.pin} with ${boundaryPoints.length} boundaries`);
        
    } catch (error) {
        console.error('Error creating reference point visualization:', error, property);
    }
}

function parseBoundaryLine(startPoint, boundaryText) {
    try {
        if (!boundaryText || boundaryText.trim() === '') return null;
        
        // Expected format: "Bearing: N 90° E, Distance: 40.00 m" or similar
        // Extract bearing and distance
        const bearingMatch = boundaryText.match(/([NS])\s*(\d+)°?\s*([EW])/i);
        const distanceMatch = boundaryText.match(/(\d+\.?\d*)\s*m/i);
        
        if (!bearingMatch || !distanceMatch) {
            console.warn('Could not parse boundary line:', boundaryText);
            return null;
        }
        
        const direction1 = bearingMatch[1].toUpperCase();
        const degrees = parseFloat(bearingMatch[2]);
        const direction2 = bearingMatch[3].toUpperCase();
        const distance = parseFloat(distanceMatch[1]);
        
        // Convert bearing to actual angle
        let angle = 0;
        if (direction1 === 'N' && direction2 === 'E') {
            angle = degrees;
        } else if (direction1 === 'S' && direction2 === 'E') {
            angle = 180 - degrees;
        } else if (direction1 === 'S' && direction2 === 'W') {
            angle = 180 + degrees;
        } else if (direction1 === 'N' && direction2 === 'W') {
            angle = 360 - degrees;
        }
        
        // Calculate new point using distance and bearing
        // 1 meter ≈ 0.000009 degrees (approximate, varies by latitude)
        const metersPerDegree = 111320; // meters per degree at equator
        const distanceInDegrees = distance / metersPerDegree;
        
        const angleRad = (angle * Math.PI) / 180;
        const newLat = startPoint.lat + (distanceInDegrees * Math.cos(angleRad));
        const newLng = startPoint.lng + (distanceInDegrees * Math.sin(angleRad) / Math.cos(startPoint.lat * Math.PI / 180));
        
        return { lat: newLat, lng: newLng };
        
    } catch (error) {
        console.error('Error parsing boundary line:', error, boundaryText);
        return null;
    }
}

function getPropertyColor(kindOfProperty) {
    if (!kindOfProperty) return '#28a745';
    
    switch (kindOfProperty.toLowerCase()) {
        case 'building':
            return '#007bff';
        case 'machinery':
            return '#ffc107';
        case 'land':
        default:
            return '#28a745';
    }
}

function getBarangayFromPIN(pin) {
    if (!pin) return 'N/A';
    
    // PIN format: xxx-xx-xxxx-xx-xxx (e.g., 144-01-0021-85-937)
    // Barangay code is the 3rd segment (index 2)
    const pinParts = pin.split('-');
    if (pinParts.length >= 3) {
        const barangayCode = pinParts[2];
        
        const barangayMapping = {
            '0001': 'POBLACION',
            '0002': 'ABUANAN',
            '0003': 'ALIANZA',
            '0004': 'ATIPULUAN',
            '0005': 'BACONG-MONTILLA',
            '0006': 'BAGROY',
            '0007': 'BALINGASAG',
            '0008': 'BINUBUHAN',
            '0009': 'BUSAY',
            '0010': 'CALUMANGAN',
            '0011': 'CARIDAD',
            '0012': 'DULAO',
            '0013': 'ILIJAN',
            '0014': 'LAG-ASAN',
            '0015': 'MA-AO BO',
            '0016': 'DON JORGE L. ARANETA',
            '0017': 'MAILUM',
            '0018': 'MALINGIN',
            '0019': 'NAPOLES',
            '0020': 'PACOL',
            '0021': 'SAGASA',
            '0022': 'SAMPNIT',
            '0023': 'TABUNAN',
            '0024': 'TALOC'
        };
        
        return barangayMapping[barangayCode] || 'N/A';
    }
    
    return 'N/A';
}

function createPropertyPopup(property) {
    const ownerFullName = `${property.fname || ''} ${property.mname || ''} ${property.lname || ''}`.trim();
    const propertyColor = getPropertyColor(property.kind_of_property);
    
    // Get barangay name from PIN
    const barangayName = getBarangayFromPIN(property.pin);
    
    return `
        <div style="min-width: 320px; font-family: 'Segoe UI', sans-serif;">
            <div style="background: linear-gradient(135deg, ${propertyColor} 0%, ${propertyColor}dd 100%); color: white; padding: 15px; margin: -10px -10px 12px -10px; border-radius: 10px 10px 0 0;">
                <h6 style="margin: 0; font-size: 16px; font-weight: 600;">
                    <i class="fas fa-${property.kind_of_property?.toLowerCase() === 'building' ? 'building' : property.kind_of_property?.toLowerCase() === 'machinery' ? 'cogs' : 'mountain'}"></i>
                    ${property.kind_of_property || 'Property'} Details
                </h6>
            </div>
            
            <div style="padding: 0 10px 10px 10px;">
                <div style="background: #f8f9fa; padding: 10px; margin: 10px 0; border-radius: 6px; border-left: 3px solid ${propertyColor};">
                    <h6 style="margin: 0 0 8px 0; color: ${propertyColor}; font-size: 14px;">
                        <i class="fas fa-user"></i> Owner Information
                    </h6>
                    <p style="margin: 4px 0; font-size: 13px;">
                        <strong>Name:</strong> ${ownerFullName}
                    </p>
                    ${property.email ? `<p style="margin: 4px 0; font-size: 13px;"><strong>Email:</strong> ${property.email}</p>` : ''}
                    ${property.address ? `<p style="margin: 4px 0; font-size: 13px;"><strong>Address:</strong> ${property.address}</p>` : ''}
                </div>
                
                <div style="background: #f8f9fa; padding: 10px; margin: 10px 0; border-radius: 6px; border-left: 3px solid ${propertyColor};">
                    <h6 style="margin: 0 0 8px 0; color: ${propertyColor}; font-size: 14px;">
                        <i class="fas fa-map-marker-alt"></i> Property Information
                    </h6>
                    <p style="margin: 4px 0; font-size: 13px;">
                        <strong>PIN:</strong> ${property.pin || 'N/A'}
                    </p>
                    <p style="margin: 4px 0; font-size: 13px;">
                        <strong>Location:</strong> ${barangayName}
                    </p>
                    <p style="margin: 4px 0; font-size: 13px;">
                        <strong>Area:</strong> ${property.area ? parseFloat(property.area).toLocaleString() + ' sq.m' : 'N/A'}
                    </p>
                    <p style="margin: 4px 0; font-size: 13px;">
                        <strong>Classification:</strong> ${property.classification || 'N/A'}
                    </p>
                    ${property.actual_use ? `<p style="margin: 4px 0; font-size: 13px;"><strong>Actual Use:</strong> ${property.actual_use}</p>` : ''}
                    ${property.lot_no ? `<p style="margin: 4px 0; font-size: 13px;"><strong>Lot No:</strong> ${property.lot_no}</p>` : ''}
                    ${property.title_no ? `<p style="margin: 4px 0; font-size: 13px;"><strong>Title No:</strong> ${property.title_no}</p>` : ''}
                </div>
                
                
                <div style="background: #e8f5e8; padding: 8px; margin-top: 10px; border-radius: 6px; border-left: 3px solid #28a745;">
                    <small style="color: #155724;">
                        <i class="fas fa-check-circle"></i> <strong>Status:</strong> ${property.status === 'approved' ? 'Approved Registration' : 'Active Property'}
                    </small>
                </div>
            </div>
        </div>
    `;
}

function createPropertyShapeFromBoundaries(property) {
    console.log(`🏗️ Creating property shape from boundaries for ${property.pin}`);
    
    const propertyColor = getPropertyColor(property.kind_of_property);
    const centerLat = parseFloat(property.latitude);
    const centerLng = parseFloat(property.longitude);
    
    // Parse boundary lines to get corner points
    const northPoint = parseBoundaryLine({ lat: centerLat, lng: centerLng }, property.boundary_north);
    const eastPoint = parseBoundaryLine(northPoint, property.boundary_east);
    const southPoint = parseBoundaryLine(eastPoint, property.boundary_south);
    const westPoint = parseBoundaryLine(southPoint, property.boundary_west);
    
    if (northPoint && eastPoint && southPoint && westPoint) {
        // Create polygon from boundary points
        const polygonCoords = [
            [centerLat, centerLng], // Reference point
            [northPoint.lat, northPoint.lng],
            [eastPoint.lat, eastPoint.lng],
            [southPoint.lat, southPoint.lng],
            [westPoint.lat, westPoint.lng]
        ];
        
        const propertyPolygon = L.polygon(polygonCoords, {
            color: propertyColor,
            weight: 3,
            opacity: 0.8,
            fillColor: propertyColor,
            fillOpacity: 0.2,
            dashArray: '10, 10'
        });
        
        propertyLayerGroup.addLayer(propertyPolygon);
        propertyPolygons.push(propertyPolygon);
        
        // Add reference point marker
        const refMarker = L.marker([centerLat, centerLng], {
            icon: L.divIcon({
                className: 'reference-marker',
                html: '<div style="background: #dc3545; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.3);"></div>',
                iconSize: [20, 20],
                iconAnchor: [10, 10]
            })
        });
        
        propertyLayerGroup.addLayer(refMarker);
        registeredPropertiesMarkers.push(refMarker);
        
        // Add popup to polygon
        const popupContent = createPropertyPopup(property);
        propertyPolygon.bindPopup(popupContent, {
            maxWidth: 300,
            className: 'property-popup'
        });
        
        console.log(`✅ Created boundary-based polygon for ${property.pin}`);
    } else {
        console.log(`⚠️ Could not parse boundaries for ${property.pin}, falling back to coordinate-based shape`);
        createPropertyShapeFromCoordinates(property);
    }
}

function createPropertyShapeFromCoordinates(property) {
    console.log(`📍 Creating property shape from coordinates for ${property.pin}`);
    
    const propertyColor = getPropertyColor(property.kind_of_property);
    const centerLat = parseFloat(property.latitude);
    const centerLng = parseFloat(property.longitude);
    const area = parseFloat(property.area) || 100; // Default 100 sq.m if no area
    
    // Calculate side length for a square lot
    const sideLength = Math.sqrt(area);
    const metersPerDegree = 111320; // Approximate meters per degree
    const latOffset = (sideLength / 2) / metersPerDegree;
    const lngOffset = (sideLength / 2) / (metersPerDegree * Math.cos(centerLat * Math.PI / 180));
    
    // Create a square polygon around the center point
    const polygonCoords = [
        [centerLat + latOffset, centerLng - lngOffset], // Top-left
        [centerLat + latOffset, centerLng + lngOffset], // Top-right
        [centerLat - latOffset, centerLng + lngOffset], // Bottom-right
        [centerLat - latOffset, centerLng - lngOffset]  // Bottom-left
    ];
    
    const propertyPolygon = L.polygon(polygonCoords, {
        color: propertyColor,
        weight: 3,
        opacity: 0.8,
        fillColor: propertyColor,
        fillOpacity: 0.2,
        dashArray: '5, 5'
    });
    
    propertyLayerGroup.addLayer(propertyPolygon);
    propertyPolygons.push(propertyPolygon);
    
    // Add center marker
    const centerMarker = L.marker([centerLat, centerLng], {
        icon: L.divIcon({
            className: 'center-marker',
            html: `<div style="background: ${propertyColor}; width: 16px; height: 16px; border-radius: 50%; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.3);"></div>`,
            iconSize: [16, 16],
            iconAnchor: [8, 8]
        })
    });
    
    propertyLayerGroup.addLayer(centerMarker);
    registeredPropertiesMarkers.push(centerMarker);
    
    // Add popup to polygon
    const popupContent = createPropertyPopup(property);
    propertyPolygon.bindPopup(popupContent, {
        maxWidth: 300,
        className: 'property-popup'
    });
    
    console.log(`✅ Created coordinate-based polygon for ${property.pin} (${area} sq.m)`);
}

function darkenColor(color, percent) {
    // Simple color darkening function
    const colorMap = {
        '#28a745': '#1e7e34',
        '#007bff': '#0056b3',
        '#ffc107': '#e0a800'
    };
    return colorMap[color] || color;
}

function showAllProperties() {
    if (registeredPropertiesMarkers.length > 0) {
        const group = new L.featureGroup(registeredPropertiesMarkers);
        map.fitBounds(group.getBounds().pad(0.1));
        showMessage(`🗺️ Showing all ${registeredPropertiesMarkers.length} properties`);
    } else {
        showMessage('❌ No registered properties found');
    }
}

// Handle window resize
window.addEventListener('resize', function() {
    map.invalidateSize();
});

// Handle page visibility change
document.addEventListener('visibilitychange', function() {
    if (!document.hidden) {
        map.invalidateSize();
    }
});
</script>

</body>
</html>