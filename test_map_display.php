<?php
session_start();
require 'db_connect.php';

// Allow admins
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'computer_operator'])) {
    die("Access denied.");
}

// Get property with polygon
$stmt = $pdo->query("SELECT id, pin, drawn_polygon_coordinates 
                     FROM pending_registrations 
                     WHERE status = 'approved' 
                       AND drawn_polygon_coordinates IS NOT NULL 
                       AND drawn_polygon_coordinates != ''
                       AND drawn_polygon_coordinates != 'null'
                       AND drawn_polygon_coordinates != '[]'
                     LIMIT 1");
$testProperty = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Simple Polygon Test</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        body { margin: 0; font-family: Arial; }
        #map { height: 100vh; width: 100%; }
        .info-panel {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 1000;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
            max-width: 400px;
        }
        .success { color: #28a745; }
        .error { color: #dc3545; }
    </style>
</head>
<body>
    <div id="map"></div>
    <div class="info-panel">
        <h3>🧪 Polygon Display Test</h3>
        <?php if ($testProperty): ?>
            <p><strong>Testing Property:</strong> <?= htmlspecialchars($testProperty['pin']) ?></p>
            <p id="status">Loading...</p>
        <?php else: ?>
            <p class="error">No approved properties with polygons found!</p>
            <p><a href="test_add_polygon.php">Add a test polygon first</a></p>
        <?php endif; ?>
        <hr>
        <p><a href="map_view.php">Open Full Map View</a></p>
    </div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Initialize map
        const map = L.map('map').setView([10.5379, 122.8353], 15);
        
        L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
            maxZoom: 22
        }).addTo(map);
        
        <?php if ($testProperty): ?>
        // Get polygon data
        const polygonData = <?= $testProperty['drawn_polygon_coordinates'] ?>;
        const pin = '<?= htmlspecialchars($testProperty['pin']) ?>';
        
        console.log('Polygon data:', polygonData);
        console.log('Type:', typeof polygonData);
        console.log('Is array:', Array.isArray(polygonData));
        
        if (Array.isArray(polygonData) && polygonData.length >= 3) {
            console.log('✅ Valid polygon array with', polygonData.length, 'points');
            console.log('First point:', polygonData[0]);
            console.log('Last point:', polygonData[polygonData.length - 1]);
            
            // Create polygon
            const polygon = L.polygon(polygonData, {
                color: '#ff0000',
                weight: 5,
                opacity: 1.0,
                fillColor: '#ff0000',
                fillOpacity: 0.5
            }).addTo(map);
            
            polygon.bindPopup(`
                <h4>Test Polygon</h4>
                <p><strong>PIN:</strong> ${pin}</p>
                <p><strong>Points:</strong> ${polygonData.length}</p>
            `).openPopup();
            
            // Zoom to polygon
            map.fitBounds(polygon.getBounds(), { padding: [50, 50] });
            
            document.getElementById('status').innerHTML = '<span class="success">✅ Polygon displayed successfully!</span><br>' +
                'Points: ' + polygonData.length + '<br>' +
                'If you see the red polygon, the system works!';
            
            console.log('✅ Polygon added to map successfully');
        } else {
            document.getElementById('status').innerHTML = '<span class="error">❌ Invalid polygon data format</span>';
            console.error('Invalid polygon data:', polygonData);
        }
        <?php else: ?>
        document.getElementById('status').innerHTML = '<span class="error">No polygon data available</span>';
        <?php endif; ?>
    </script>
</body>
</html>












