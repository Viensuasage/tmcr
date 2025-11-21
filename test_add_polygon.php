<?php
session_start();
require 'db_connect.php';

// Allow only admins
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'admin'])) {
    die("Access denied. Admin access required.");
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Test: Add Polygon to Property</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #007bff;
            padding-bottom: 10px;
        }
        .info {
            background: #e7f3ff;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #007bff;
            margin: 20px 0;
        }
        .warning {
            background: #fff3cd;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #ffc107;
            margin: 20px 0;
        }
        .success {
            background: #d4edda;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #28a745;
            margin: 20px 0;
        }
        select, button {
            padding: 10px;
            margin: 10px 0;
            font-size: 14px;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            padding: 12px 24px;
        }
        button:hover {
            background: #0056b3;
        }
        pre {
            background: #282c34;
            color: #abb2bf;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 Test: Add Sample Polygon to Approved Property</h1>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['property_id'])) {
            $property_id = intval($_POST['property_id']);
            
            // Create a sample polygon around Bago City coordinates
            // This is a simple square polygon for testing
            $testLat = 10.5379; // Bago City center
            $testLng = 122.8353;
            
            // Create a small square polygon (about 100m x 100m)
            $offset = 0.001; // Roughly 100 meters
            $testPolygon = [
                [$testLat + $offset, $testLng - $offset], // Top-left
                [$testLat + $offset, $testLng + $offset], // Top-right
                [$testLat - $offset, $testLng + $offset], // Bottom-right
                [$testLat - $offset, $testLng - $offset], // Bottom-left
                [$testLat + $offset, $testLng - $offset]  // Close polygon
            ];
            
            $polygonJSON = json_encode($testPolygon);
            
            try {
                // Update the property with test polygon
                $stmt = $pdo->prepare("UPDATE pending_registrations 
                                       SET drawn_polygon_coordinates = ? 
                                       WHERE id = ? AND status = 'approved'");
                $stmt->execute([$polygonJSON, $property_id]);
                
                if ($stmt->rowCount() > 0) {
                    echo '<div class="success">';
                    echo '<h3>✅ Success!</h3>';
                    echo '<p>Test polygon has been added to the property.</p>';
                    echo '<p><strong>Property ID:</strong> ' . htmlspecialchars($property_id) . '</p>';
                    echo '<p><strong>Polygon Points:</strong> ' . count($testPolygon) . '</p>';
                    echo '<p><a href="map_view.php" style="color: #007bff; font-weight: bold;">🗺️ View on Map</a></p>';
                    echo '<p><a href="debug_map_polygons.php" style="color: #007bff;">🔍 Check Debug Page</a></p>';
                    echo '</div>';
                    
                    // Show polygon data
                    echo '<h3>Polygon Data Added:</h3>';
                    echo '<pre>' . json_encode($testPolygon, JSON_PRETTY_PRINT) . '</pre>';
                } else {
                    echo '<div class="warning">';
                    echo '<h3>⚠️ No Update</h3>';
                    echo '<p>Property was not updated. It might not be approved or ID does not exist.</p>';
                    echo '</div>';
                }
            } catch (PDOException $e) {
                echo '<div class="warning">';
                echo '<h3>❌ Error</h3>';
                echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
                echo '</div>';
            }
        }
        
        // Get approved properties without polygons
        try {
            $stmt = $pdo->query("SELECT id, pin, 
                                CONCAT(fname, ' ', IFNULL(mname, ''), ' ', lname) as owner_name,
                                kind_of_property,
                                (CASE 
                                    WHEN drawn_polygon_coordinates IS NULL OR drawn_polygon_coordinates = '' 
                                         OR drawn_polygon_coordinates = 'null' OR drawn_polygon_coordinates = '[]'
                                    THEN 1 ELSE 0 END) as has_no_polygon
                                FROM pending_registrations 
                                WHERE status = 'approved'
                                ORDER BY id DESC
                                LIMIT 20");
            $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($properties) > 0) {
                echo '<div class="info">';
                echo '<h3>📋 Instructions:</h3>';
                echo '<ol>';
                echo '<li>Select an approved property below that has no polygon</li>';
                echo '<li>Click "Add Test Polygon" to add a sample polygon</li>';
                echo '<li>The polygon will be a small square near Bago City center</li>';
                echo '<li>Then check <a href="map_view.php">map_view.php</a> to see if it displays</li>';
                echo '</ol>';
                echo '</div>';
                
                echo '<form method="POST">';
                echo '<label><strong>Select Property to Add Test Polygon:</strong></label><br>';
                echo '<select name="property_id" required style="width: 100%; padding: 10px; margin: 10px 0;">';
                
                foreach ($properties as $prop) {
                    $hasPolygon = !$prop['has_no_polygon'];
                    $label = $prop['pin'] . ' - ' . $prop['owner_name'] . ' (' . $prop['kind_of_property'] . ')';
                    if ($hasPolygon) {
                        $label .= ' [Has Polygon]';
                    }
                    echo '<option value="' . $prop['id'] . '"' . ($hasPolygon ? ' disabled' : '') . '>';
                    echo htmlspecialchars($label);
                    echo '</option>';
                }
                
                echo '</select><br>';
                echo '<button type="submit">Add Test Polygon</button>';
                echo '</form>';
                
                echo '<div class="warning">';
                echo '<strong>⚠️ Note:</strong> This adds a test polygon for demonstration only. ';
                echo 'The polygon will be a small square near the property coordinates. ';
                echo 'For real properties, draw the actual polygon during registration.';
                echo '</div>';
            } else {
                echo '<div class="info">';
                echo '<p>No approved properties found.</p>';
                echo '</div>';
            }
        } catch (PDOException $e) {
            echo '<div class="warning">';
            echo '<h3>❌ Database Error</h3>';
            echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '</div>';
        }
        ?>
        
        <hr style="margin: 30px 0;">
        
        <h2>🔍 Next Steps After Testing:</h2>
        <div class="info">
            <p><strong>Once you verify the map displays polygons correctly:</strong></p>
            <ol>
                <li><strong>For real registrations:</strong> Make sure users draw polygons on the map during property registration</li>
                <li><strong>Check registration forms:</strong> Ensure the hidden field <code>drawn_polygon_coordinates</code> is being saved</li>
                <li><strong>Verify in database:</strong> Check that <code>drawn_polygon_coordinates</code> column has data after registration</li>
                <li><strong>Approve registrations:</strong> After approval, polygons should automatically appear on map_view.php</li>
            </ol>
        </div>
        
        <p><a href="debug_map_polygons.php">← Back to Debug Page</a> | <a href="map_view.php">🗺️ View Map</a></p>
    </div>
</body>
</html>












