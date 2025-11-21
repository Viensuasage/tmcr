<?php
/**
 * 🧪 Property Sources Diagnostic Tool
 * 
 * This script helps verify that properties are being fetched from both sources
 * and displayed correctly on the map.
 */

session_start();
require 'db_connect.php';

// Set headers
header('Content-Type: text/html; charset=utf-8');

echo "<html><head>";
echo "<title>Property Sources Diagnostic</title>";
echo "<style>
    body { font-family: 'Segoe UI', sans-serif; padding: 20px; background: #f8f9fa; }
    h1 { color: #2c3e50; }
    h2 { color: #007bff; margin-top: 30px; }
    .success { color: #28a745; font-weight: bold; }
    .error { color: #dc3545; font-weight: bold; }
    .warning { color: #ffc107; font-weight: bold; }
    .info { color: #17a2b8; }
    table { border-collapse: collapse; width: 100%; margin: 15px 0; background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    th { background: #007bff; color: white; padding: 12px; text-align: left; }
    td { padding: 10px; border-bottom: 1px solid #dee2e6; }
    tr:hover { background: #f8f9fa; }
    .card { background: white; padding: 20px; margin: 15px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
    .badge-success { background: #28a745; color: white; }
    .badge-info { background: #17a2b8; color: white; }
    .badge-warning { background: #ffc107; color: #000; }
    code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
</style>";
echo "</head><body>";

echo "<h1>🧪 Property Sources Diagnostic Tool</h1>";
echo "<p>Testing property data sources for map display...</p>";

try {
    // Test 1: Check pending_registrations
    echo "<div class='card'>";
    echo "<h2>📋 Source 1: pending_registrations (Approved Registrations)</h2>";
    
    $stmt1 = $pdo->query("SELECT 
        id, pin, kind_of_property, 
        CONCAT(fname, ' ', IFNULL(mname, ''), ' ', lname) as owner_name,
        latitude, longitude, reference_point,
        barangay, area, status, submitted_at
    FROM pending_registrations 
    WHERE status = 'approved'
    ORDER BY submitted_at DESC");
    
    $pendingProps = $stmt1->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p class='success'>✅ Found " . count($pendingProps) . " approved registrations</p>";
    
    if (count($pendingProps) > 0) {
        echo "<table>";
        echo "<tr><th>ID</th><th>PIN</th><th>Type</th><th>Owner</th><th>Coordinates</th><th>Location</th><th>Area</th><th>Submitted</th></tr>";
        foreach ($pendingProps as $prop) {
            $coords = !empty($prop['latitude']) && !empty($prop['longitude']) 
                ? $prop['latitude'] . ', ' . $prop['longitude'] 
                : ($prop['reference_point'] ?? 'None');
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($prop['id']) . "</td>";
            echo "<td><code>" . htmlspecialchars($prop['pin']) . "</code></td>";
            echo "<td><span class='badge badge-success'>" . htmlspecialchars($prop['kind_of_property']) . "</span></td>";
            echo "<td>" . htmlspecialchars($prop['owner_name']) . "</td>";
            echo "<td><code>" . htmlspecialchars($coords) . "</code></td>";
            echo "<td>" . htmlspecialchars($prop['barangay']) . "</td>";
            echo "<td>" . htmlspecialchars($prop['area']) . " sq.m</td>";
            echo "<td>" . htmlspecialchars($prop['submitted_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='warning'>⚠️ No approved registrations found in pending_registrations table</p>";
    }
    echo "</div>";
    
    // Test 2: Check property table
    echo "<div class='card'>";
    echo "<h2>🏢 Source 2: property Table (Property Management)</h2>";
    
    $stmt2 = $pdo->query("SELECT 
        p.Property_ID as id,
        p.PIN as pin,
        p.Kind_of_Property as kind_of_property,
        CONCAT(o.Fname, ' ', IFNULL(o.Mname, ''), ' ', o.Lname) as owner_name,
        p.latitude,
        p.longitude,
        p.Coordinates,
        p.Barangay as barangay,
        p.Area as area,
        p.Declaration_Date
    FROM property p
    LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
    WHERE p.PIN IS NOT NULL AND p.PIN != ''
    ORDER BY p.Property_ID DESC");
    
    $propertyTableProps = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p class='success'>✅ Found " . count($propertyTableProps) . " properties in property table</p>";
    
    if (count($propertyTableProps) > 0) {
        echo "<table>";
        echo "<tr><th>Property ID</th><th>PIN</th><th>Type</th><th>Owner</th><th>Coordinates</th><th>Location</th><th>Area</th><th>Has GeoJSON</th></tr>";
        foreach ($propertyTableProps as $prop) {
            $coords = !empty($prop['latitude']) && !empty($prop['longitude']) 
                ? $prop['latitude'] . ', ' . $prop['longitude'] 
                : 'None';
            
            $hasGeoJson = !empty($prop['Coordinates']) && $prop['Coordinates'] !== 'null';
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($prop['id']) . "</td>";
            echo "<td><code>" . htmlspecialchars($prop['pin']) . "</code></td>";
            echo "<td><span class='badge badge-info'>" . htmlspecialchars($prop['kind_of_property'] ?? 'N/A') . "</span></td>";
            echo "<td>" . htmlspecialchars($prop['owner_name'] ?? 'N/A') . "</td>";
            echo "<td><code>" . htmlspecialchars($coords) . "</code></td>";
            echo "<td>" . htmlspecialchars($prop['barangay'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($prop['area'] ?? 'N/A') . " sq.m</td>";
            echo "<td>" . ($hasGeoJson ? "<span class='badge badge-success'>Yes</span>" : "<span class='badge badge-warning'>No</span>") . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='warning'>⚠️ No properties found in property table</p>";
    }
    echo "</div>";
    
    // Test 3: Combined results
    echo "<div class='card'>";
    echo "<h2>🗺️ Combined Results (What Map Will Display)</h2>";
    
    $totalUnique = count($pendingProps) + count($propertyTableProps);
    
    // Deduplicate by PIN
    $allProps = array_merge($pendingProps, $propertyTableProps);
    $uniquePins = [];
    $uniqueCount = 0;
    
    foreach ($allProps as $prop) {
        if (!isset($uniquePins[$prop['pin']])) {
            $uniquePins[$prop['pin']] = true;
            $uniqueCount++;
        }
    }
    
    echo "<p class='success'>✅ Total Properties: " . $totalUnique . "</p>";
    echo "<p class='info'>ℹ️ Unique Properties (after deduplication): " . $uniqueCount . "</p>";
    
    echo "<ul>";
    echo "<li>From <code>pending_registrations</code>: <strong>" . count($pendingProps) . "</strong> approved registrations</li>";
    echo "<li>From <code>property</code> table: <strong>" . count($propertyTableProps) . "</strong> managed properties</li>";
    echo "<li>After removing duplicates: <strong>" . $uniqueCount . "</strong> unique properties</li>";
    echo "</ul>";
    
    if ($uniqueCount === 0) {
        echo "<p class='error'>❌ No properties found! Please check:</p>";
        echo "<ol>";
        echo "<li>Register a property through land/building/machinery registration</li>";
        echo "<li>Approve the registration in pending_registrations.php</li>";
        echo "<li>Or add a property directly in Property Management</li>";
        echo "</ol>";
    } else {
        echo "<p class='success'>✅ Properties are ready to display on map!</p>";
        echo "<p>Go to <a href='map_view.php' style='color: #007bff; font-weight: bold;'>map_view.php</a> to see them.</p>";
    }
    echo "</div>";
    
    // Test 4: Check for properties without coordinates
    echo "<div class='card'>";
    echo "<h2>📍 Coordinate Status</h2>";
    
    $withCoords = 0;
    $withoutCoords = 0;
    
    foreach ($allProps as $prop) {
        $lat = $prop['latitude'] ?? null;
        $lng = $prop['longitude'] ?? null;
        $refPoint = $prop['reference_point'] ?? null;
        
        if ((!empty($lat) && !empty($lng)) || !empty($refPoint)) {
            $withCoords++;
        } else {
            $withoutCoords++;
        }
    }
    
    echo "<table>";
    echo "<tr><th>Status</th><th>Count</th><th>Action</th></tr>";
    echo "<tr><td><span class='badge badge-success'>With Coordinates</span></td><td><strong>" . $withCoords . "</strong></td><td>Will display at exact location</td></tr>";
    echo "<tr><td><span class='badge badge-warning'>Without Coordinates</span></td><td><strong>" . $withoutCoords . "</strong></td><td>Will display at Bago City center (default)</td></tr>";
    echo "</table>";
    
    if ($withoutCoords > 0) {
        echo "<p class='info'>ℹ️ Properties without coordinates will be shown at Bago City center (10.53633, 122.83119) as a default location.</p>";
    }
    echo "</div>";
    
    // Test 5: API endpoint test
    echo "<div class='card'>";
    echo "<h2>🔌 API Endpoint Test</h2>";
    echo "<p>Testing <code>get_registered_properties.php</code> endpoint...</p>";
    
    echo "<button onclick='testAPI()' style='padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;'>Test API Endpoint</button>";
    echo "<pre id='apiResult' style='background: #f4f4f4; padding: 15px; margin-top: 15px; border-radius: 5px; max-height: 400px; overflow-y: auto;'></pre>";
    echo "</div>";
    
    echo "<script>
    function testAPI() {
        document.getElementById('apiResult').textContent = 'Loading...';
        
        fetch('get_registered_properties.php')
            .then(response => response.json())
            .then(data => {
                document.getElementById('apiResult').textContent = JSON.stringify(data, null, 2);
                
                if (data.success) {
                    alert('✅ API Test Successful!\\n\\nFound ' + data.count + ' properties ready for map display.');
                } else {
                    alert('❌ API Test Failed!\\n\\nError: ' + data.message);
                }
            })
            .catch(error => {
                document.getElementById('apiResult').textContent = 'Error: ' + error.message;
                alert('❌ API Test Failed!\\n\\nError: ' + error.message);
            });
    }
    </script>";
    
} catch (PDOException $e) {
    echo "<div class='card'>";
    echo "<h2 class='error'>❌ Database Error</h2>";
    echo "<p class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "<div class='card' style='background: #e7f3ff; border-left: 4px solid #007bff;'>";
echo "<h2>📝 Summary</h2>";
echo "<p><strong>What was fixed:</strong></p>";
echo "<ul>";
echo "<li>✅ <code>get_registered_properties.php</code> now fetches from <strong>BOTH</strong> data sources</li>";
echo "<li>✅ Properties from <code>pending_registrations</code> table (approved registrations)</li>";
echo "<li>✅ Properties from <code>property</code> table (Property Management)</li>";
echo "<li>✅ Automatic deduplication by PIN</li>";
echo "<li>✅ All properties now visible on map_view.php</li>";
echo "</ul>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ol>";
echo "<li>Go to <a href='map_view.php' style='color: #007bff; font-weight: bold;'>map_view.php</a></li>";
echo "<li>Open browser console (F12)</li>";
echo "<li>Look for message: <code>📊 Property Sources: X from pending_registrations, Y from property table</code></li>";
echo "<li>All properties should now be visible on the map!</li>";
echo "</ol>";
echo "</div>";

echo "</body></html>";
?>



