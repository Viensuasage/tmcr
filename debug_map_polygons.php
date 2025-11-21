<?php
session_start();
require 'db_connect.php';

// Allow access to admins
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'computer_operator'])) {
    die("Access denied. Please log in as admin.");
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Debug: Map Polygons</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 1200px;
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
        .section {
            margin: 30px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 4px solid #007bff;
        }
        .section h2 {
            margin-top: 0;
            color: #007bff;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        table th, table td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }
        table th {
            background: #007bff;
            color: white;
            font-weight: bold;
        }
        table tr:nth-child(even) {
            background: #f8f9fa;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-success {
            background: #28a745;
            color: white;
        }
        .badge-warning {
            background: #ffc107;
            color: #000;
        }
        .badge-danger {
            background: #dc3545;
            color: white;
        }
        .badge-info {
            background: #17a2b8;
            color: white;
        }
        .polygon-data {
            max-width: 500px;
            word-break: break-all;
            font-family: monospace;
            font-size: 11px;
            background: #fff;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .stats {
            display: flex;
            gap: 15px;
            margin: 20px 0;
            flex-wrap: wrap;
        }
        .stat-box {
            flex: 1;
            min-width: 200px;
            padding: 15px;
            background: white;
            border-radius: 5px;
            border: 2px solid #007bff;
            text-align: center;
        }
        .stat-box h3 {
            margin: 0;
            color: #007bff;
            font-size: 24px;
        }
        .stat-box p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 14px;
        }
        pre {
            background: #282c34;
            color: #abb2bf;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
        }
        .test-link {
            display: inline-block;
            margin: 10px 0;
            padding: 10px 20px;
            background: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .test-link:hover {
            background: #218838;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Debug: Map Polygons & Approved Properties</h1>
        
        <a href="map_view.php" class="test-link">🗺️ Open Map View</a>
        <a href="pending_registrations.php" class="test-link">📋 View Pending Registrations</a>
        
        <?php
        try {
            // 1. Check approved properties with drawn_polygon_coordinates
            echo '<div class="section">';
            echo '<h2>1. Database Check: Approved Properties with Polygons</h2>';
            
            $query = "SELECT 
                id, pin, kind_of_property, 
                CONCAT(fname, ' ', IFNULL(mname, ''), ' ', lname) as owner_name,
                status, 
                CASE 
                    WHEN drawn_polygon_coordinates IS NULL THEN 'NULL'
                    WHEN drawn_polygon_coordinates = '' THEN 'EMPTY'
                    WHEN drawn_polygon_coordinates = '[]' THEN 'EMPTY_ARRAY'
                    WHEN drawn_polygon_coordinates = 'null' THEN 'STRING_NULL'
                    ELSE CONCAT('HAS_DATA (', LENGTH(drawn_polygon_coordinates), ' chars)')
                END as polygon_status,
                SUBSTRING(drawn_polygon_coordinates, 1, 100) as polygon_preview,
                latitude, longitude,
                submitted_at
            FROM pending_registrations 
            WHERE status = 'approved'
            ORDER BY submitted_at DESC
            LIMIT 50";
            
            $stmt = $pdo->query($query);
            $approvedProps = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $totalApproved = count($approvedProps);
            $withPolygons = 0;
            $withoutPolygons = 0;
            
            foreach ($approvedProps as $prop) {
                if (stripos($prop['polygon_status'], 'HAS_DATA') !== false) {
                    $withPolygons++;
                } else {
                    $withoutPolygons++;
                }
            }
            
            echo '<div class="stats">';
            echo '<div class="stat-box"><h3>' . $totalApproved . '</h3><p>Total Approved</p></div>';
            echo '<div class="stat-box"><h3>' . $withPolygons . '</h3><p>With Polygons</p></div>';
            echo '<div class="stat-box"><h3>' . $withoutPolygons . '</h3><p>Without Polygons</p></div>';
            echo '</div>';
            
            if ($totalApproved > 0) {
                echo '<table>';
                echo '<tr>';
                echo '<th>ID</th><th>PIN</th><th>Owner</th><th>Type</th><th>Polygon Status</th><th>Coordinates</th><th>Preview</th>';
                echo '</tr>';
                
                foreach ($approvedProps as $prop) {
                    $polygonBadge = '';
                    if (stripos($prop['polygon_status'], 'HAS_DATA') !== false) {
                        $polygonBadge = '<span class="badge badge-success">✓ HAS</span>';
                    } else {
                        $polygonBadge = '<span class="badge badge-danger">✗ ' . $prop['polygon_status'] . '</span>';
                    }
                    
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($prop['id']) . '</td>';
                    echo '<td><strong>' . htmlspecialchars($prop['pin'] ?? 'N/A') . '</strong></td>';
                    echo '<td>' . htmlspecialchars($prop['owner_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($prop['kind_of_property'] ?? 'N/A') . '</td>';
                    echo '<td>' . $polygonBadge . '</td>';
                    echo '<td>' . ($prop['latitude'] && $prop['longitude'] ? $prop['latitude'] . ', ' . $prop['longitude'] : 'N/A') . '</td>';
                    echo '<td><div class="polygon-data">' . htmlspecialchars($prop['polygon_preview'] ?? 'N/A') . '</div></td>';
                    echo '</tr>';
                }
                
                echo '</table>';
            } else {
                echo '<p style="color: #dc3545;"><strong>⚠️ No approved properties found!</strong></p>';
                echo '<p>Approved properties will appear here once admin approves registrations.</p>';
            }
            
            echo '</div>';
            
            // 2. Test API Response
            echo '<div class="section">';
            echo '<h2>2. API Response Test (get_registered_properties.php)</h2>';
            
            // Simulate what the API does
            $apiQuery = "SELECT 
                id, pin, kind_of_property,
                drawn_polygon_coordinates,
                latitude, longitude,
                status
            FROM pending_registrations 
            WHERE status = 'approved'
            LIMIT 10";
            
            $apiStmt = $pdo->query($apiQuery);
            $apiProps = $apiStmt->fetchAll(PDO::FETCH_ASSOC);
            
            $processedCount = 0;
            $withPolygonsInApi = 0;
            
            foreach ($apiProps as $prop) {
                $hasPolygon = !empty($prop['drawn_polygon_coordinates']) && 
                             $prop['drawn_polygon_coordinates'] !== 'null' && 
                             $prop['drawn_polygon_coordinates'] !== '' &&
                             trim($prop['drawn_polygon_coordinates']) !== '[]';
                
                if ($hasPolygon) {
                    $withPolygonsInApi++;
                    try {
                        $decoded = json_decode($prop['drawn_polygon_coordinates'], true);
                        if (is_array($decoded) && count($decoded) >= 3) {
                            $processedCount++;
                        }
                    } catch (Exception $e) {
                        // Failed to parse
                    }
                }
            }
            
            echo '<p><strong>Properties with polygon data in database:</strong> ' . $withPolygonsInApi . '</p>';
            echo '<p><strong>Properties with valid parseable polygons:</strong> ' . $processedCount . '</p>';
            
            // Show sample API response structure
            if (count($apiProps) > 0) {
                $sample = $apiProps[0];
                echo '<h3>Sample API Response Structure:</h3>';
                echo '<pre>';
                $sampleResponse = [
                    'pin' => $sample['pin'],
                    'kind_of_property' => $sample['kind_of_property'],
                    'drawn_polygon_coordinates' => !empty($sample['drawn_polygon_coordinates']) ? 
                        (is_array(json_decode($sample['drawn_polygon_coordinates'], true)) ? 
                            '[ARRAY - ' . count(json_decode($sample['drawn_polygon_coordinates'], true)) . ' points]' : 
                            '[STRING - ' . strlen($sample['drawn_polygon_coordinates']) . ' chars]') : 
                        'NULL',
                    'has_coordinates' => !empty($sample['latitude']) && !empty($sample['longitude'])
                ];
                echo json_encode($sampleResponse, JSON_PRETTY_PRINT);
                echo '</pre>';
                
                // Show actual polygon data if exists
                if (!empty($sample['drawn_polygon_coordinates']) && 
                    $sample['drawn_polygon_coordinates'] !== 'null' && 
                    $sample['drawn_polygon_coordinates'] !== '') {
                    echo '<h3>Sample Polygon Data (first property):</h3>';
                    echo '<pre>';
                    $polygonData = json_decode($sample['drawn_polygon_coordinates'], true);
                    if ($polygonData) {
                        echo "Points: " . count($polygonData) . "\n";
                        echo "First 3 points:\n";
                        echo json_encode(array_slice($polygonData, 0, 3), JSON_PRETTY_PRINT);
                    } else {
                        echo "Failed to parse JSON";
                        echo htmlspecialchars(substr($sample['drawn_polygon_coordinates'], 0, 500));
                    }
                    echo '</pre>';
                }
            }
            
            echo '</div>';
            
            // 3. Direct API call test
            echo '<div class="section">';
            echo '<h2>3. Direct API Call Test</h2>';
            echo '<p>Click the button below to test the actual API response:</p>';
            echo '<button onclick="testAPI()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">Test API Call</button>';
            echo '<div id="apiResult" style="margin-top: 20px;"></div>';
            echo '</div>';
            
            // 4. Instructions
            echo '<div class="section">';
            echo '<h2>4. Troubleshooting Steps</h2>';
            echo '<ol>';
            echo '<li><strong>Check if polygons exist:</strong> Above, you can see which approved properties have polygon data.</li>';
            echo '<li><strong>Verify API response:</strong> Click "Test API Call" button to see what the API returns.</li>';
            echo '<li><strong>Check browser console:</strong> Open map_view.php and check browser console (F12) for logs.</li>';
            echo '<li><strong>Verify data format:</strong> Polygon data should be a valid JSON array like <code>[[lat,lng],[lat,lng],...]</code></li>';
            echo '</ol>';
            
            if ($withPolygons === 0) {
                echo '<div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin-top: 15px; border-left: 4px solid #ffc107;">';
                echo '<strong>⚠️ No polygons found!</strong><br>';
                echo 'This means either:<br>';
                echo '1. No approved properties have drawn_polygon_coordinates saved<br>';
                echo '2. Properties were approved but polygons were not drawn during registration<br>';
                echo '3. The drawn_polygon_coordinates field is empty or null<br><br>';
                echo '<strong>Solution:</strong> Make sure to draw a polygon on the map when submitting property registration, then approve the registration.';
                echo '</div>';
            } else {
                echo '<div style="background: #d4edda; padding: 15px; border-radius: 5px; margin-top: 15px; border-left: 4px solid #28a745;">';
                echo '<strong>✅ Found ' . $withPolygons . ' approved properties with polygons!</strong><br>';
                echo 'These should appear on the map. If they don\'t, check the browser console for errors.';
                echo '</div>';
            }
            echo '</div>';
            
        } catch (PDOException $e) {
            echo '<div class="section" style="border-left-color: #dc3545;">';
            echo '<h2 style="color: #dc3545;">❌ Database Error</h2>';
            echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '</div>';
        }
        ?>
    </div>
    
    <script>
    function testAPI() {
        const resultDiv = document.getElementById('apiResult');
        resultDiv.innerHTML = '<p>⏳ Testing API call...</p>';
        
        fetch('get_registered_properties.php', {
            credentials: 'same-origin',
            cache: 'no-cache'
        })
        .then(response => response.json())
        .then(data => {
            let html = '<h3>API Response:</h3>';
            html += '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
            
            if (data.success && data.properties) {
                html += '<h3>Properties with Polygons:</h3>';
                const withPolygons = data.properties.filter(p => {
                    if (!p.drawn_polygon_coordinates) return false;
                    if (Array.isArray(p.drawn_polygon_coordinates) && p.drawn_polygon_coordinates.length >= 3) return true;
                    if (typeof p.drawn_polygon_coordinates === 'string') {
                        const trimmed = p.drawn_polygon_coordinates.trim();
                        return trimmed !== 'null' && trimmed !== '' && trimmed !== '[]';
                    }
                    return false;
                });
                
                html += '<p><strong>Total properties:</strong> ' + data.properties.length + '</p>';
                html += '<p><strong>With polygons:</strong> ' + withPolygons.length + '</p>';
                html += '<p><strong>Debug info:</strong></p>';
                html += '<pre>' + JSON.stringify(data.debug_info, null, 2) + '</pre>';
                
                if (withPolygons.length > 0) {
                    html += '<h4>Sample property with polygon:</h4>';
                    html += '<pre>' + JSON.stringify({
                        pin: withPolygons[0].pin,
                        type: withPolygons[0].kind_of_property,
                        polygon_type: typeof withPolygons[0].drawn_polygon_coordinates,
                        polygon_length: Array.isArray(withPolygons[0].drawn_polygon_coordinates) ? 
                            withPolygons[0].drawn_polygon_coordinates.length : 
                            withPolygons[0].drawn_polygon_coordinates.length,
                        first_point: Array.isArray(withPolygons[0].drawn_polygon_coordinates) ?
                            withPolygons[0].drawn_polygon_coordinates[0] : 'N/A'
                    }, null, 2) + '</pre>';
                }
            }
            
            resultDiv.innerHTML = html;
        })
        .catch(error => {
            resultDiv.innerHTML = '<p style="color: #dc3545;"><strong>Error:</strong> ' + error.message + '</p>';
        });
    }
    </script>
</body>
</html>

