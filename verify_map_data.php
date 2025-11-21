<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) die("Login required");

// Get what the API returns
$stmt = $pdo->query("SELECT 
    id, pin, kind_of_property,
    drawn_polygon_coordinates,
    latitude, longitude,
    status
FROM pending_registrations 
WHERE status = 'approved' 
  AND drawn_polygon_coordinates IS NOT NULL
  AND drawn_polygon_coordinates != ''
  AND drawn_polygon_coordinates != 'null'
  AND drawn_polygon_coordinates != '[]'
ORDER BY id");

$props = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: text/html');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Verify Map Data</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; border-bottom: 3px solid #007bff; padding-bottom: 10px; }
        pre { background: #282c34; color: #abb2bf; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .property { background: #f8f9fa; padding: 15px; margin: 15px 0; border-left: 4px solid #007bff; border-radius: 5px; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Verify Map Data - What API Returns</h1>
        
        <p><strong>Approved properties with polygons:</strong> <?= count($props) ?></p>
        
        <?php foreach ($props as $prop): 
            $decoded = json_decode($prop['drawn_polygon_coordinates'], true);
        ?>
        <div class="property">
            <h3>Property ID: <?= $prop['id'] ?> | PIN: <?= htmlspecialchars($prop['pin']) ?></h3>
            <p><strong>Type:</strong> <?= $prop['kind_of_property'] ?> | <strong>Status:</strong> <?= $prop['status'] ?></p>
            <p><strong>Coordinates:</strong> <?= $prop['latitude'] ?? 'N/A' ?>, <?= $prop['longitude'] ?? 'N/A' ?></p>
            
            <?php if ($decoded && is_array($decoded)): ?>
                <p class="success">✅ Valid polygon: <?= count($decoded) ?> points</p>
                <p><strong>First point:</strong> [<?= $decoded[0][0] ?>, <?= $decoded[0][1] ?>]</p>
                <p><strong>Last point:</strong> [<?= $decoded[count($decoded)-1][0] ?>, <?= $decoded[count($decoded)-1][1] ?>]</p>
                
                <details>
                    <summary style="cursor: pointer; color: #007bff;">View Full Polygon Data</summary>
                    <pre><?= json_encode($decoded, JSON_PRETTY_PRINT) ?></pre>
                </details>
            <?php else: ?>
                <p class="error">❌ Invalid polygon data</p>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        
        <hr>
        <h2>What get_registered_properties.php Returns:</h2>
        <button onclick="testAPI()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">Test API</button>
        <div id="apiResult"></div>
        
        <p><a href="map_view.php">🗺️ Open Map View</a></p>
    </div>
    
    <script>
    function testAPI() {
        fetch('get_registered_properties.php')
            .then(r => r.json())
            .then(data => {
                const div = document.getElementById('apiResult');
                
                const withPolygons = data.properties ? data.properties.filter(p => {
                    if (!p.drawn_polygon_coordinates) return false;
                    if (Array.isArray(p.drawn_polygon_coordinates) && p.drawn_polygon_coordinates.length >= 3) return true;
                    if (typeof p.drawn_polygon_coordinates === 'string') {
                        const t = p.drawn_polygon_coordinates.trim();
                        return t !== 'null' && t !== '' && t !== '[]';
                    }
                    return false;
                }) : [];
                
                let html = '<h3>API Response:</h3>';
                html += '<p><strong>Total properties:</strong> ' + (data.properties ? data.properties.length : 0) + '</p>';
                html += '<p><strong>With polygons:</strong> ' + withPolygons.length + '</p>';
                html += '<p><strong>Debug info:</strong></p>';
                html += '<pre>' + JSON.stringify(data.debug_info, null, 2) + '</pre>';
                
                if (withPolygons.length > 0) {
                    html += '<h3>Properties with Polygons:</h3>';
                    withPolygons.forEach(p => {
                        html += '<div style="background: #f8f9fa; padding: 10px; margin: 10px 0; border-left: 3px solid #28a745;">';
                        html += '<strong>PIN:</strong> ' + p.pin + ' | <strong>Type:</strong> ' + p.kind_of_property + '<br>';
                        html += '<strong>Polygon type:</strong> ' + (typeof p.drawn_polygon_coordinates) + '<br>';
                        if (Array.isArray(p.drawn_polygon_coordinates)) {
                            html += '<strong>Points:</strong> ' + p.drawn_polygon_coordinates.length + '<br>';
                            html += '<strong>First point:</strong> ' + JSON.stringify(p.drawn_polygon_coordinates[0]);
                        }
                        html += '</div>';
                    });
                }
                
                div.innerHTML = html;
            });
    }
    </script>
</body>
</html>












