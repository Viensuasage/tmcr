<?php
session_start();
require 'db_connect.php';

// Allow admins
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'computer_operator'])) {
    die("Access denied. Admin access required.");
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Check Latest Registration</title>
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
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-success { background: #28a745; color: white; }
        .badge-warning { background: #ffc107; color: #000; }
        .badge-danger { background: #dc3545; color: white; }
        pre {
            background: #282c34;
            color: #abb2bf;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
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
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Check Latest Registrations</h1>
        
        <?php
        try {
            // Get latest 10 registrations
            $query = "SELECT 
                id, pin, status,
                CONCAT(fname, ' ', IFNULL(mname, ''), ' ', lname) as owner_name,
                kind_of_property,
                latitude, longitude,
                drawn_polygon_coordinates,
                submitted_at
            FROM pending_registrations 
            ORDER BY id DESC
            LIMIT 10";
            
            $stmt = $pdo->query($query);
            $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo '<div class="section">';
            echo '<h2>Latest 10 Registrations</h2>';
            
            if (count($registrations) > 0) {
                echo '<table>';
                echo '<tr>';
                echo '<th>ID</th><th>PIN</th><th>Owner</th><th>Type</th><th>Status</th>';
                echo '<th>Has Polygon?</th><th>Coordinates</th><th>Submitted</th><th>Details</th>';
                echo '</tr>';
                
                foreach ($registrations as $reg) {
                    $hasPolygon = !empty($reg['drawn_polygon_coordinates']) && 
                                 $reg['drawn_polygon_coordinates'] !== 'null' && 
                                 $reg['drawn_polygon_coordinates'] !== '' &&
                                 trim($reg['drawn_polygon_coordinates']) !== '[]';
                    
                    $statusBadge = '';
                    switch ($reg['status']) {
                        case 'approved':
                            $statusBadge = '<span class="badge badge-success">Approved</span>';
                            break;
                        case 'pending':
                            $statusBadge = '<span class="badge badge-warning">Pending</span>';
                            break;
                        default:
                            $statusBadge = '<span class="badge badge-danger">' . $reg['status'] . '</span>';
                    }
                    
                    $polygonBadge = $hasPolygon ? 
                        '<span class="badge badge-success">✓ YES</span>' : 
                        '<span class="badge badge-danger">✗ NO</span>';
                    
                    echo '<tr>';
                    echo '<td><strong>' . $reg['id'] . '</strong></td>';
                    echo '<td>' . htmlspecialchars($reg['pin'] ?? 'N/A') . '</td>';
                    echo '<td>' . htmlspecialchars($reg['owner_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($reg['kind_of_property'] ?? 'N/A') . '</td>';
                    echo '<td>' . $statusBadge . '</td>';
                    echo '<td>' . $polygonBadge . '</td>';
                    echo '<td>' . ($reg['latitude'] && $reg['longitude'] ? 'Yes' : 'No') . '</td>';
                    echo '<td>' . date('Y-m-d H:i', strtotime($reg['submitted_at'])) . '</td>';
                    echo '<td><button onclick="showDetails(' . $reg['id'] . ')">View</button></td>';
                    echo '</tr>';
                }
                
                echo '</table>';
            }
            
            echo '</div>';
            
            // Show most recent approved with polygon
            $approvedQuery = "SELECT 
                id, pin, status,
                CONCAT(fname, ' ', IFNULL(mname, ''), ' ', lname) as owner_name,
                kind_of_property,
                latitude, longitude,
                drawn_polygon_coordinates,
                submitted_at
            FROM pending_registrations 
            WHERE status = 'approved'
              AND drawn_polygon_coordinates IS NOT NULL
              AND drawn_polygon_coordinates != ''
              AND drawn_polygon_coordinates != 'null'
              AND drawn_polygon_coordinates != '[]'
            ORDER BY id DESC
            LIMIT 5";
            
            $stmt = $pdo->query($approvedQuery);
            $approvedWithPolygons = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo '<div class="section">';
            echo '<h2>Latest Approved Registrations WITH Polygons</h2>';
            
            if (count($approvedWithPolygons) > 0) {
                echo '<div class="success">';
                echo '<strong>✅ Found ' . count($approvedWithPolygons) . ' approved registration(s) with polygon data!</strong>';
                echo '</div>';
                
                foreach ($approvedWithPolygons as $reg) {
                    echo '<div style="background: white; padding: 15px; margin: 10px 0; border-radius: 5px; border: 1px solid #ddd;">';
                    echo '<h3>ID: ' . $reg['id'] . ' | PIN: ' . htmlspecialchars($reg['pin']) . '</h3>';
                    echo '<p><strong>Owner:</strong> ' . htmlspecialchars($reg['owner_name']) . '</p>';
                    echo '<p><strong>Type:</strong> ' . htmlspecialchars($reg['kind_of_property']) . ' | <strong>Status:</strong> ' . $reg['status'] . '</p>';
                    echo '<p><strong>Submitted:</strong> ' . $reg['submitted_at'] . '</p>';
                    
                    // Parse polygon
                    $polygonData = json_decode($reg['drawn_polygon_coordinates'], true);
                    
                    if ($polygonData && is_array($polygonData)) {
                        echo '<div class="success">';
                        echo '<strong>✅ Valid Polygon Data</strong><br>';
                        echo '<strong>Points:</strong> ' . count($polygonData) . '<br>';
                        if (count($polygonData) > 0) {
                            echo '<strong>First Point:</strong> [' . $polygonData[0][0] . ', ' . $polygonData[0][1] . ']<br>';
                            echo '<strong>Last Point:</strong> [' . $polygonData[count($polygonData)-1][0] . ', ' . $polygonData[count($polygonData)-1][1] . ']';
                        }
                        echo '</div>';
                        
                        echo '<details>';
                        echo '<summary style="cursor: pointer; color: #007bff;">View Polygon Coordinates</summary>';
                        echo '<pre>' . json_encode($polygonData, JSON_PRETTY_PRINT) . '</pre>';
                        echo '</details>';
                    } else {
                        echo '<div class="warning">';
                        echo '<strong>⚠️ Polygon Data Invalid</strong><br>';
                        echo 'Error: ' . json_last_error_msg();
                        echo '</div>';
                    }
                    
                    echo '<p style="margin-top: 15px;">';
                    echo '<a href="map_view.php?pin=' . urlencode($reg['pin']) . '&lat=' . $reg['latitude'] . '&lng=' . $reg['longitude'] . '" target="_blank" style="color: #007bff; font-weight: bold;">🗺️ View on Map</a>';
                    echo '</p>';
                    
                    echo '</div>';
                }
            } else {
                echo '<div class="warning">';
                echo '<strong>⚠️ No approved registrations with polygon data found</strong>';
                echo '</div>';
            }
            
            echo '</div>';
            
        } catch (PDOException $e) {
            echo '<div class="warning">';
            echo '<h3>❌ Error</h3>';
            echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '</div>';
        }
        ?>
        
        <div id="details" style="margin-top: 30px;"></div>
        
        <p><a href="map_view.php">🗺️ View Map</a> | <a href="debug_map_polygons.php">Debug Page</a> | <a href="pending_registrations.php">Pending Registrations</a></p>
    </div>
    
    <script>
    function showDetails(id) {
        fetch('get_registration_details.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                const detailsDiv = document.getElementById('details');
                detailsDiv.innerHTML = '<h2>Full Details for Registration ID: ' + id + '</h2>' +
                    '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
                detailsDiv.scrollIntoView({ behavior: 'smooth' });
            })
            .catch(error => {
                alert('Error loading details: ' + error.message);
            });
    }
    </script>
</body>
</html>












