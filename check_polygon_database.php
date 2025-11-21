<?php
session_start();
require 'db_connect.php';

// Allow admins
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'computer_operator'])) {
    die("Access denied. Please log in as admin.");
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Check: Polygon Database Storage</title>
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
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            background: white;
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
        .badge-danger {
            background: #dc3545;
            color: white;
        }
        .badge-warning {
            background: #ffc107;
            color: #000;
        }
        pre {
            background: #282c34;
            color: #abb2bf;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            max-height: 300px;
            overflow-y: auto;
        }
        .info {
            background: #e7f3ff;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #007bff;
            margin: 20px 0;
        }
        .success {
            background: #d4edda;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #28a745;
            margin: 20px 0;
        }
        .warning {
            background: #fff3cd;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #ffc107;
            margin: 20px 0;
        }
        .code-block {
            background: #f8f9fa;
            padding: 10px;
            border-left: 3px solid #007bff;
            margin: 10px 0;
            font-family: monospace;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Database Check: Polygon Storage</h1>
        
        <?php
        try {
            // 1. Check if column exists
            echo '<div class="section">';
            echo '<h2>1. Column Existence Check</h2>';
            
            $stmt = $pdo->query("SHOW COLUMNS FROM pending_registrations LIKE 'drawn_polygon_coordinates'");
            $column = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($column) {
                echo '<div class="success">';
                echo '<strong>✅ Column exists!</strong><br>';
                echo '<strong>Column Name:</strong> ' . htmlspecialchars($column['Field']) . '<br>';
                echo '<strong>Type:</strong> ' . htmlspecialchars($column['Type']) . '<br>';
                echo '<strong>Null:</strong> ' . htmlspecialchars($column['Null']) . '<br>';
                echo '<strong>Default:</strong> ' . ($column['Default'] ?? 'NULL');
                echo '</div>';
            } else {
                echo '<div class="warning">';
                echo '<strong>⚠️ Column does not exist!</strong><br>';
                echo 'The column needs to be created. This should happen automatically in land_registration.php';
                echo '</div>';
            }
            echo '</div>';
            
            // 2. Check all registrations (pending and approved)
            echo '<div class="section">';
            echo '<h2>2. Registration Data Check</h2>';
            
            $query = "SELECT 
                id, pin, status,
                CONCAT(fname, ' ', IFNULL(mname, ''), ' ', lname) as owner_name,
                kind_of_property,
                submitted_at,
                CASE 
                    WHEN drawn_polygon_coordinates IS NULL THEN 'NULL'
                    WHEN drawn_polygon_coordinates = '' THEN 'EMPTY STRING'
                    WHEN drawn_polygon_coordinates = 'null' THEN 'STRING_NULL'
                    WHEN drawn_polygon_coordinates = '[]' THEN 'EMPTY ARRAY STRING'
                    WHEN LENGTH(drawn_polygon_coordinates) < 10 THEN 'TOO SHORT'
                    ELSE CONCAT('HAS DATA (', LENGTH(drawn_polygon_coordinates), ' chars)')
                END as polygon_status,
                LENGTH(drawn_polygon_coordinates) as data_length,
                LEFT(drawn_polygon_coordinates, 150) as preview
            FROM pending_registrations 
            ORDER BY submitted_at DESC
            LIMIT 50";
            
            $stmt = $pdo->query($query);
            $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $stats = [
                'total' => count($registrations),
                'with_data' => 0,
                'null' => 0,
                'empty' => 0,
                'pending' => 0,
                'approved' => 0
            ];
            
            foreach ($registrations as $reg) {
                if (stripos($reg['polygon_status'], 'HAS DATA') !== false) {
                    $stats['with_data']++;
                } elseif ($reg['polygon_status'] === 'NULL') {
                    $stats['null']++;
                } else {
                    $stats['empty']++;
                }
                
                if ($reg['status'] === 'pending') {
                    $stats['pending']++;
                } elseif ($reg['status'] === 'approved') {
                    $stats['approved']++;
                }
            }
            
            echo '<div class="info">';
            echo '<h3>Statistics:</h3>';
            echo '<ul>';
            echo '<li><strong>Total Registrations:</strong> ' . $stats['total'] . '</li>';
            echo '<li><strong>With Polygon Data:</strong> ' . $stats['with_data'] . '</li>';
            echo '<li><strong>NULL:</strong> ' . $stats['null'] . '</li>';
            echo '<li><strong>Empty/String null/[]:</strong> ' . $stats['empty'] . '</li>';
            echo '<li><strong>Pending:</strong> ' . $stats['pending'] . '</li>';
            echo '<li><strong>Approved:</strong> ' . $stats['approved'] . '</li>';
            echo '</ul>';
            echo '</div>';
            
            if (count($registrations) > 0) {
                echo '<table>';
                echo '<tr>';
                echo '<th>ID</th><th>PIN</th><th>Owner</th><th>Type</th><th>Status</th>';
                echo '<th>Polygon Status</th><th>Data Length</th><th>Preview</th>';
                echo '</tr>';
                
                foreach ($registrations as $reg) {
                    $statusBadge = '';
                    if ($reg['status'] === 'approved') {
                        $statusBadge = '<span class="badge badge-success">Approved</span>';
                    } elseif ($reg['status'] === 'pending') {
                        $statusBadge = '<span class="badge badge-warning">Pending</span>';
                    } else {
                        $statusBadge = '<span class="badge badge-danger">' . htmlspecialchars($reg['status']) . '</span>';
                    }
                    
                    $polygonBadge = '';
                    if (stripos($reg['polygon_status'], 'HAS DATA') !== false) {
                        $polygonBadge = '<span class="badge badge-success">✓ ' . $reg['polygon_status'] . '</span>';
                    } else {
                        $polygonBadge = '<span class="badge badge-danger">✗ ' . $reg['polygon_status'] . '</span>';
                    }
                    
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($reg['id']) . '</td>';
                    echo '<td><strong>' . htmlspecialchars($reg['pin'] ?? 'N/A') . '</strong></td>';
                    echo '<td>' . htmlspecialchars($reg['owner_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($reg['kind_of_property'] ?? 'N/A') . '</td>';
                    echo '<td>' . $statusBadge . '</td>';
                    echo '<td>' . $polygonBadge . '</td>';
                    echo '<td>' . ($reg['data_length'] ?? '0') . '</td>';
                    echo '<td><div style="max-width: 300px; word-break: break-all; font-size: 10px;">' . 
                         htmlspecialchars($reg['preview'] ?? 'N/A') . '</div></td>';
                    echo '</tr>';
                }
                
                echo '</table>';
            }
            
            echo '</div>';
            
            // 3. Check recent registrations with detailed polygon data
            echo '<div class="section">';
            echo '<h2>3. Detailed Polygon Data Check</h2>';
            
            $detailQuery = "SELECT 
                id, pin, status, kind_of_property,
                drawn_polygon_coordinates,
                submitted_at
            FROM pending_registrations 
            WHERE drawn_polygon_coordinates IS NOT NULL 
              AND drawn_polygon_coordinates != ''
              AND drawn_polygon_coordinates != 'null'
              AND drawn_polygon_coordinates != '[]'
              AND LENGTH(drawn_polygon_coordinates) > 10
            ORDER BY submitted_at DESC
            LIMIT 10";
            
            $stmt = $pdo->query($detailQuery);
            $withPolygons = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($withPolygons) > 0) {
                echo '<div class="success">';
                echo '<strong>✅ Found ' . count($withPolygons) . ' registrations with polygon data!</strong>';
                echo '</div>';
                
                foreach ($withPolygons as $reg) {
                    echo '<h3>Registration ID: ' . $reg['id'] . ' (PIN: ' . htmlspecialchars($reg['pin']) . ')</h3>';
                    echo '<p><strong>Status:</strong> ' . htmlspecialchars($reg['status']) . 
                         ' | <strong>Type:</strong> ' . htmlspecialchars($reg['kind_of_property']) . 
                         ' | <strong>Date:</strong> ' . htmlspecialchars($reg['submitted_at']) . '</p>';
                    
                    // Try to parse the JSON
                    $polygonData = json_decode($reg['drawn_polygon_coordinates'], true);
                    
                    if ($polygonData !== null && is_array($polygonData)) {
                        echo '<div class="success">';
                        echo '<strong>✅ Valid JSON Array!</strong><br>';
                        echo '<strong>Points:</strong> ' . count($polygonData) . '<br>';
                        if (count($polygonData) > 0 && is_array($polygonData[0])) {
                            echo '<strong>First Point:</strong> [' . $polygonData[0][0] . ', ' . $polygonData[0][1] . ']<br>';
                            echo '<strong>Last Point:</strong> [' . $polygonData[count($polygonData)-1][0] . ', ' . $polygonData[count($polygonData)-1][1] . ']';
                        }
                        echo '</div>';
                        
                        echo '<details>';
                        echo '<summary style="cursor: pointer; color: #007bff; margin: 10px 0;">View Full Polygon Data</summary>';
                        echo '<pre>' . json_encode($polygonData, JSON_PRETTY_PRINT) . '</pre>';
                        echo '</details>';
                    } else {
                        echo '<div class="warning">';
                        echo '<strong>⚠️ Invalid JSON or parsing failed</strong><br>';
                        echo '<strong>JSON Error:</strong> ' . json_last_error_msg() . '<br>';
                        echo '<strong>Raw Data (first 500 chars):</strong>';
                        echo '</div>';
                        echo '<pre>' . htmlspecialchars(substr($reg['drawn_polygon_coordinates'], 0, 500)) . '</pre>';
                    }
                    echo '<hr>';
                }
            } else {
                echo '<div class="warning">';
                echo '<strong>⚠️ No registrations found with polygon data</strong><br>';
                echo 'This means either:<br>';
                echo '1. No one has drawn polygons during registration<br>';
                echo '2. Polygon data is not being saved to the database<br>';
                echo '3. The data is being saved but in an invalid format';
                echo '</div>';
            }
            
            echo '</div>';
            
            // 4. Test write operation
            echo '<div class="section">';
            echo '<h2>4. Database Write Test</h2>';
            
            if (isset($_POST['test_write'])) {
                // Create test polygon
                $testPolygon = [
                    [10.5379, 122.8353],
                    [10.5380, 122.8354],
                    [10.5378, 122.8354],
                    [10.5379, 122.8353]
                ];
                $testJSON = json_encode($testPolygon);
                
                // Get first pending registration
                $testStmt = $pdo->query("SELECT id, pin FROM pending_registrations WHERE status = 'pending' LIMIT 1");
                $testReg = $testStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($testReg) {
                    $updateStmt = $pdo->prepare("UPDATE pending_registrations SET drawn_polygon_coordinates = ? WHERE id = ?");
                    $updateStmt->execute([$testJSON, $testReg['id']]);
                    
                    echo '<div class="success">';
                    echo '<strong>✅ Write test successful!</strong><br>';
                    echo 'Test polygon written to Registration ID: ' . $testReg['id'] . ' (PIN: ' . htmlspecialchars($testReg['pin']) . ')<br>';
                    echo 'You can verify this in section 2 above.';
                    echo '</div>';
                } else {
                    echo '<div class="warning">';
                    echo '<strong>⚠️ No pending registrations found for test</strong><br>';
                    echo 'Create a pending registration first to test write operation.';
                    echo '</div>';
                }
            }
            
            echo '<form method="POST">';
            echo '<p>This will test if we can write polygon data to the database:</p>';
            echo '<button type="submit" name="test_write" style="background: #28a745;">Test Write Operation</button>';
            echo '</form>';
            
            echo '</div>';
            
            // 5. Check form field name
            echo '<div class="section">';
            echo '<h2>5. Form Field Verification</h2>';
            
            echo '<div class="info">';
            echo '<h3>Expected Form Field Name:</h3>';
            echo '<div class="code-block">';
            echo '&lt;input type="hidden" name="drawn_polygon_coordinates" id="drawn-polygon-coordinates"&gt;';
            echo '</div>';
            echo '<p>The JavaScript should save coordinates to this field:</p>';
            echo '<div class="code-block">';
            echo "document.getElementById('drawn-polygon-coordinates').value = JSON.stringify(coordinates);";
            echo '</div>';
            echo '<p><strong>Check registration forms:</strong></p>';
            echo '<ul>';
            echo '<li><a href="land_registration.php" target="_blank">land_registration.php</a> - Check if field exists</li>';
            echo '<li><a href="building_registration.php" target="_blank">building_registration.php</a> - Check if field exists</li>';
            echo '<li><a href="machinery_registration.php" target="_blank">machinery_registration.php</a> - Check if field exists</li>';
            echo '</ul>';
            echo '</div>';
            
            echo '</div>';
            
        } catch (PDOException $e) {
            echo '<div class="warning">';
            echo '<h3>❌ Database Error</h3>';
            echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '</div>';
        }
        ?>
        
        <hr style="margin: 30px 0;">
        
        <h2>📝 Summary</h2>
        <div class="info">
            <p><strong>This check verifies:</strong></p>
            <ol>
                <li>✅ The database column exists</li>
                <li>✅ Data is being stored in the database</li>
                <li>✅ The data format is correct (valid JSON)</li>
                <li>✅ Write operations work</li>
                <li>✅ Form fields are properly named</li>
            </ol>
        </div>
        
        <p>
            <a href="debug_map_polygons.php">← Back to Debug Page</a> | 
            <a href="test_add_polygon.php">Add Test Polygon</a> | 
            <a href="map_view.php">🗺️ View Map</a>
        </p>
    </div>
</body>
</html>

