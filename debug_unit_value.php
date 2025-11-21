<?php
session_start();
require 'db_connect.php';

// Simple debug page to check unit value data
$page_title = "Debug Unit Values";
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo $page_title; ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #4CAF50; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        h2 { color: #333; margin-top: 30px; }
        .highlight { background-color: #fff3cd; }
        .success { background-color: #d4edda; }
        .danger { background-color: #f8d7da; }
        .section { margin: 30px 0; padding: 20px; background: #f9f9f9; border-radius: 8px; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>Unit Value Debug Information</h1>
    <p><a href="assessment_management.php">← Back to Assessment Management</a></p>

    <?php
    try {
        // 1. Check properties table
        echo '<div class="section">';
        echo '<h2>1. Properties in Database</h2>';
        $stmt = $pdo->query("
            SELECT 
                p.property_id,
                p.tdn,
                p.property_Identification_No as pin,
                p.area,
                p.classification,
                p.kind_of_property,
                CONCAT(o.Fname, ' ', o.Lname) as owner_name
            FROM property p
            LEFT JOIN owner o ON p.owner_id = o.owner_id
            ORDER BY p.property_id DESC
            LIMIT 10
        ");
        $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($properties) > 0) {
            echo '<table>';
            echo '<tr><th>ID</th><th>TDN</th><th>PIN</th><th>Area</th><th>Classification</th><th>Kind</th><th>Owner</th></tr>';
            foreach ($properties as $prop) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($prop['property_id']) . '</td>';
                echo '<td>' . htmlspecialchars($prop['tdn'] ?: 'N/A') . '</td>';
                echo '<td>' . htmlspecialchars($prop['pin'] ?: 'N/A') . '</td>';
                echo '<td>' . htmlspecialchars($prop['area'] ?: '0') . '</td>';
                echo '<td>' . htmlspecialchars($prop['classification'] ?: 'N/A') . '</td>';
                echo '<td>' . htmlspecialchars($prop['kind_of_property'] ?: 'N/A') . '</td>';
                echo '<td>' . htmlspecialchars($prop['owner_name'] ?: 'N/A') . '</td>';
                echo '</tr>';
            }
            echo '</table>';
            echo '<p><strong>Total properties:</strong> ' . count($properties) . ' (showing latest 10)</p>';
        } else {
            echo '<p class="danger">No properties found in database!</p>';
        }
        echo '</div>';

        // 2. Check assessments with unit values
        echo '<div class="section">';
        echo '<h2>2. Assessments with Unit Values</h2>';
        $stmt = $pdo->query("
            SELECT 
                a.Assessment_ID,
                a.Property_ID,
                a.Unit_Value,
                a.Area,
                a.Effectivity_Date,
                p.tdn,
                p.property_Identification_No as pin
            FROM assessment a
            LEFT JOIN property p ON a.Property_ID = p.property_id
            ORDER BY a.Assessment_ID DESC
            LIMIT 10
        ");
        $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($assessments) > 0) {
            echo '<table>';
            echo '<tr><th>Assessment ID</th><th>Property ID</th><th>TDN</th><th>PIN</th><th>Unit Value</th><th>Area</th><th>Date</th></tr>';
            foreach ($assessments as $assess) {
                $class = $assess['Unit_Value'] > 0 ? 'success' : '';
                echo '<tr class="' . $class . '">';
                echo '<td>' . htmlspecialchars($assess['Assessment_ID']) . '</td>';
                echo '<td>' . htmlspecialchars($assess['Property_ID']) . '</td>';
                echo '<td>' . htmlspecialchars($assess['tdn'] ?: 'N/A') . '</td>';
                echo '<td>' . htmlspecialchars($assess['pin'] ?: 'N/A') . '</td>';
                echo '<td>₱' . number_format($assess['Unit_Value'], 2) . '</td>';
                echo '<td>' . htmlspecialchars($assess['Area']) . '</td>';
                echo '<td>' . htmlspecialchars($assess['Effectivity_Date']) . '</td>';
                echo '</tr>';
            }
            echo '</table>';
            echo '<p><strong>Total assessments:</strong> ' . count($assessments) . ' (showing latest 10)</p>';
        } else {
            echo '<p class="highlight">No assessments found in database</p>';
        }
        echo '</div>';

        // 3. Check pending registrations with unit values
        echo '<div class="section">';
        echo '<h2>3. Approved Registrations with Unit Values</h2>';
        $stmt = $pdo->query("
            SELECT 
                id,
                tdn,
                pin,
                fname,
                lname,
                kind_of_property,
                classification,
                area,
                unit_value,
                status,
                processed_at
            FROM pending_registrations
            WHERE status = 'approved'
            ORDER BY processed_at DESC
            LIMIT 10
        ");
        $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($registrations) > 0) {
            echo '<table>';
            echo '<tr><th>ID</th><th>TDN</th><th>PIN</th><th>Owner</th><th>Kind</th><th>Area</th><th>Unit Value</th><th>Processed</th></tr>';
            foreach ($registrations as $reg) {
                $class = ($reg['unit_value'] ?? 0) > 0 ? 'success' : 'highlight';
                echo '<tr class="' . $class . '">';
                echo '<td>' . htmlspecialchars($reg['id']) . '</td>';
                echo '<td>' . htmlspecialchars($reg['tdn'] ?: 'N/A') . '</td>';
                echo '<td>' . htmlspecialchars($reg['pin'] ?: 'N/A') . '</td>';
                echo '<td>' . htmlspecialchars($reg['fname'] . ' ' . $reg['lname']) . '</td>';
                echo '<td>' . htmlspecialchars($reg['kind_of_property'] ?: 'N/A') . '</td>';
                echo '<td>' . htmlspecialchars($reg['area'] ?: '0') . '</td>';
                echo '<td>₱' . number_format($reg['unit_value'] ?? 0, 2) . '</td>';
                echo '<td>' . htmlspecialchars($reg['processed_at'] ?: 'N/A') . '</td>';
                echo '</tr>';
            }
            echo '</table>';
            echo '<p><strong>Total approved registrations:</strong> ' . count($registrations) . ' (showing latest 10)</p>';
        } else {
            echo '<p class="highlight">No approved registrations found</p>';
        }
        echo '</div>';

        // 4. Test the actual query used in get_property_unified_search.php
        echo '<div class="section">';
        echo '<h2>4. Test Search Query (First Property)</h2>';
        if (count($properties) > 0) {
            $test_search = $properties[0]['tdn'] ?: $properties[0]['pin'];
            if ($test_search) {
                $stmt = $pdo->prepare("
                    SELECT 
                        p.property_id,
                        p.property_Identification_No,
                        p.area,
                        p.classification,
                        p.kind_of_property,
                        p.tdn,
                        a.unit_value as assessment_unit_value,
                        pr.unit_value as registration_unit_value,
                        CASE 
                            WHEN p.area > 0 THEN p.area * 1000
                            ELSE 0
                        END as calculated_unit_value,
                        COALESCE(a.unit_value, pr.unit_value, 
                            CASE 
                                WHEN p.area > 0 THEN p.area * 1000
                                ELSE 0
                            END
                        ) as final_unit_value
                    FROM property p
                    LEFT JOIN owner o ON p.owner_id = o.owner_id
                    LEFT JOIN (
                        SELECT Property_ID, unit_value,
                               ROW_NUMBER() OVER (PARTITION BY Property_ID ORDER BY Effectivity_Date DESC) as rn
                        FROM assessment
                    ) a ON p.property_id = a.Property_ID AND a.rn = 1
                    LEFT JOIN (
                        SELECT tdn, pin, unit_value,
                               ROW_NUMBER() OVER (PARTITION BY tdn, pin ORDER BY processed_at DESC, id DESC) as rn
                        FROM pending_registrations
                        WHERE status = 'approved' AND unit_value IS NOT NULL AND unit_value > 0
                    ) pr ON (
                        (p.tdn IS NOT NULL AND BINARY p.tdn = BINARY pr.tdn) OR 
                        (p.property_Identification_No IS NOT NULL AND BINARY p.property_Identification_No = BINARY pr.pin)
                    ) AND pr.rn = 1
                    WHERE p.tdn = ? OR p.property_Identification_No = ?
                    LIMIT 1
                ");
                $stmt->execute([$test_search, $test_search]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo '<p><strong>Searching for:</strong> ' . htmlspecialchars($test_search) . '</p>';
                echo '<pre>' . print_r($result, true) . '</pre>';
                
                if ($result) {
                    $final_uv = $result['final_unit_value'];
                    $class = $final_uv > 0 ? 'success' : 'danger';
                    echo '<div class="' . $class . '" style="padding: 15px; margin: 10px 0; border-radius: 5px;">';
                    echo '<h3>Result Analysis:</h3>';
                    echo '<ul>';
                    echo '<li><strong>Assessment Unit Value:</strong> ₱' . number_format($result['assessment_unit_value'] ?? 0, 2) . '</li>';
                    echo '<li><strong>Registration Unit Value:</strong> ₱' . number_format($result['registration_unit_value'] ?? 0, 2) . '</li>';
                    echo '<li><strong>Calculated Unit Value:</strong> ₱' . number_format($result['calculated_unit_value'] ?? 0, 2) . '</li>';
                    echo '<li><strong>Final Unit Value:</strong> ₱' . number_format($final_uv, 2) . '</li>';
                    echo '</ul>';
                    
                    if ($final_uv > 0) {
                        echo '<p style="color: green; font-weight: bold;">✓ Unit value will be displayed!</p>';
                    } else {
                        echo '<p style="color: red; font-weight: bold;">✗ Warning message will appear (no unit value available)</p>';
                    }
                    echo '</div>';
                }
            } else {
                echo '<p>No TDN or PIN available for testing</p>';
            }
        }
        echo '</div>';

        // 5. Summary and recommendations
        echo '<div class="section">';
        echo '<h2>5. Summary & Recommendations</h2>';
        
        $property_count = $pdo->query("SELECT COUNT(*) FROM property")->fetchColumn();
        $assessment_count = $pdo->query("SELECT COUNT(*) FROM assessment")->fetchColumn();
        $assessment_with_uv = $pdo->query("SELECT COUNT(*) FROM assessment WHERE Unit_Value > 0")->fetchColumn();
        $reg_count = $pdo->query("SELECT COUNT(*) FROM pending_registrations WHERE status = 'approved'")->fetchColumn();
        $reg_with_uv = $pdo->query("SELECT COUNT(*) FROM pending_registrations WHERE status = 'approved' AND unit_value > 0")->fetchColumn();
        
        echo '<table>';
        echo '<tr><th>Metric</th><th>Count</th></tr>';
        echo '<tr><td>Total Properties</td><td>' . $property_count . '</td></tr>';
        echo '<tr><td>Properties with Assessments</td><td>' . $assessment_count . '</td></tr>';
        echo '<tr><td>Assessments with Unit Values</td><td>' . $assessment_with_uv . '</td></tr>';
        echo '<tr><td>Approved Registrations</td><td>' . $reg_count . '</td></tr>';
        echo '<tr><td>Approved Registrations with Unit Values</td><td>' . $reg_with_uv . '</td></tr>';
        echo '</table>';
        
        echo '<h3>How Unit Values Are Determined:</h3>';
        echo '<ol>';
        echo '<li><strong>First Priority:</strong> Latest assessment unit value (from previous assessments)</li>';
        echo '<li><strong>Second Priority:</strong> Registration unit value (from property registration forms)</li>';
        echo '<li><strong>Third Priority:</strong> Calculated value = Area × ₱1,000/sq.m (estimated)</li>';
        echo '</ol>';
        
        echo '<h3>If you see the warning message:</h3>';
        echo '<ul>';
        echo '<li>The property has no previous assessments</li>';
        echo '<li>AND the property was not registered with a unit value</li>';
        echo '<li>AND the property has no area value (or area is 0)</li>';
        echo '</ul>';
        echo '<p><strong>Solution:</strong> Manually enter the unit value when adding the assessment.</p>';
        echo '</div>';

    } catch (PDOException $e) {
        echo '<div class="danger" style="padding: 20px; margin: 20px 0;">';
        echo '<h3>Error:</h3>';
        echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '</div>';
    }
    ?>
</body>
</html>

