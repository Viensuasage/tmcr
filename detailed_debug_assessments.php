<?php
require_once 'db_connect.php';

echo "<h2>🔍 Detailed Assessment Debug - Why Only 3/5 Showing</h2>";

try {
    // Get all assessments with their property and owner details
    $sql = "SELECT 
        a.id as assessment_id,
        a.Property_ID,
        a.Assessment_Value,
        p.TDN as property_tdn,
        p.owner_id,
        o.TDN as owner_tdn,
        o.Fname,
        o.Lname,
        o.Mname
    FROM assessment a
    LEFT JOIN property p ON a.Property_ID = p.Property_ID
    LEFT JOIN owner o ON p.owner_id = o.owner_id
    ORDER BY a.id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>📊 All 5 Assessments in Database:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Assessment ID</th><th>Property ID</th><th>Assessment Value</th><th>Property TDN</th><th>Owner ID</th><th>Owner TDN</th><th>Owner Name</th><th>Status</th></tr>";
    
    foreach ($assessments as $assessment) {
        $status = "✅ OK";
        $issues = [];
        
        if (empty($assessment['Property_ID'])) {
            $issues[] = "No Property_ID";
            $status = "❌ Missing Property";
        }
        
        if (empty($assessment['owner_id'])) {
            $issues[] = "No owner_id";
            $status = "❌ Missing Owner";
        }
        
        if (empty($assessment['owner_tdn'])) {
            $issues[] = "No Owner TDN";
            $status = "❌ Missing Owner TDN";
        }
        
        if (!empty($issues)) {
            $status = "❌ " . implode(", ", $issues);
        }
        
        echo "<tr>";
        echo "<td>{$assessment['assessment_id']}</td>";
        echo "<td>{$assessment['Property_ID']}</td>";
        echo "<td>₱" . number_format($assessment['Assessment_Value'], 2) . "</td>";
        echo "<td>{$assessment['property_tdn']}</td>";
        echo "<td>{$assessment['owner_id']}</td>";
        echo "<td>{$assessment['owner_tdn']}</td>";
        echo "<td>{$assessment['Fname']} {$assessment['Lname']} {$assessment['Mname']}</td>";
        echo "<td>{$status}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Now test the actual tax declaration query
    echo "<h3>🧪 Testing Tax Declaration Query:</h3>";
    
    $tax_sql = "SELECT 
        o.owner_id,
        o.TDN,
        o.Barangay,
        CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as primary_owner,
        COUNT(DISTINCT p.Property_ID) as property_count,
        SUM(COALESCE(a.Assessment_Value, 0)) as total_assessed_value,
        MAX(a.Effectivity_Date) as latest_assessment_date
    FROM owner o
    INNER JOIN property p ON p.owner_id = o.owner_id
    INNER JOIN assessment a ON p.Property_ID = a.Property_ID
    LEFT JOIN pending_registrations pr ON o.TDN COLLATE utf8mb4_general_ci = pr.tdn COLLATE utf8mb4_general_ci
    GROUP BY o.owner_id, o.TDN, o.Barangay
    HAVING property_count > 0
    ORDER BY o.owner_id DESC";
    
    $stmt = $pdo->prepare($tax_sql);
    $stmt->execute();
    $tax_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Tax Declaration Query Results: " . count($tax_results) . " records</strong></p>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Owner ID</th><th>TDN</th><th>Barangay</th><th>Primary Owner</th><th>Property Count</th><th>Total Assessed Value</th><th>Latest Assessment Date</th></tr>";
    
    foreach ($tax_results as $result) {
        echo "<tr>";
        echo "<td>{$result['owner_id']}</td>";
        echo "<td>{$result['TDN']}</td>";
        echo "<td>{$result['Barangay']}</td>";
        echo "<td>{$result['primary_owner']}</td>";
        echo "<td>{$result['property_count']}</td>";
        echo "<td>₱" . number_format($result['total_assessed_value'], 2) . "</td>";
        echo "<td>{$result['latest_assessment_date']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check which assessments are missing
    echo "<h3>🔍 Missing Assessments Analysis:</h3>";
    
    $found_assessment_ids = [];
    foreach ($tax_results as $result) {
        // Get assessment IDs for this owner
        $owner_sql = "SELECT a.id 
                      FROM assessment a 
                      INNER JOIN property p ON a.Property_ID = p.Property_ID 
                      WHERE p.owner_id = ?";
        $owner_stmt = $pdo->prepare($owner_sql);
        $owner_stmt->execute([$result['owner_id']]);
        $owner_assessments = $owner_stmt->fetchAll(PDO::FETCH_COLUMN);
        $found_assessment_ids = array_merge($found_assessment_ids, $owner_assessments);
    }
    
    $all_assessment_ids = array_column($assessments, 'assessment_id');
    $missing_assessment_ids = array_diff($all_assessment_ids, $found_assessment_ids);
    
    if (!empty($missing_assessment_ids)) {
        echo "<p><strong>❌ Missing Assessment IDs: " . implode(", ", $missing_assessment_ids) . "</strong></p>";
        
        // Get details of missing assessments
        $missing_sql = "SELECT a.id, a.Property_ID, p.owner_id, o.TDN 
                        FROM assessment a 
                        LEFT JOIN property p ON a.Property_ID = p.Property_ID 
                        LEFT JOIN owner o ON p.owner_id = o.owner_id 
                        WHERE a.id IN (" . implode(",", $missing_assessment_ids) . ")";
        $missing_stmt = $pdo->prepare($missing_sql);
        $missing_stmt->execute();
        $missing_details = $missing_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Assessment ID</th><th>Property ID</th><th>Owner ID</th><th>Owner TDN</th><th>Issue</th></tr>";
        foreach ($missing_details as $missing) {
            $issue = "Unknown";
            if (empty($missing['Property_ID'])) {
                $issue = "No Property_ID in assessment";
            } elseif (empty($missing['owner_id'])) {
                $issue = "Property has no owner_id";
            } elseif (empty($missing['TDN'])) {
                $issue = "Owner has no TDN";
            }
            echo "<tr><td>{$missing['id']}</td><td>{$missing['Property_ID']}</td><td>{$missing['owner_id']}</td><td>{$missing['TDN']}</td><td>{$issue}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p><strong>✅ All assessments found in tax declaration query!</strong></p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
