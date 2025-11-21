<?php
require_once 'db_connect.php';

echo "<h2>🔍 Simple Assessment Check</h2>";

try {
    // Check all assessments and their property-owner links
    $sql = "SELECT 
        a.id,
        a.Property_ID,
        a.Assessment_Value,
        p.owner_id,
        o.TDN,
        o.Fname,
        o.Lname
    FROM assessment a
    LEFT JOIN property p ON a.Property_ID = p.Property_ID
    LEFT JOIN owner o ON p.owner_id = o.owner_id
    ORDER BY a.id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>All Assessments with Owner Links:</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Assessment ID</th><th>Property ID</th><th>Assessment Value</th><th>Owner ID</th><th>Owner TDN</th><th>Owner Name</th><th>Has Owner?</th></tr>";
    
    $valid_count = 0;
    foreach ($results as $row) {
        $has_owner = !empty($row['owner_id']) && !empty($row['TDN']);
        if ($has_owner) $valid_count++;
        
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['Property_ID']}</td>";
        echo "<td>₱" . number_format($row['Assessment_Value'], 2) . "</td>";
        echo "<td>{$row['owner_id']}</td>";
        echo "<td>{$row['TDN']}</td>";
        echo "<td>{$row['Fname']} {$row['Lname']}</td>";
        echo "<td>" . ($has_owner ? "✅ Yes" : "❌ No") . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p><strong>Valid assessments (with owner): {$valid_count}/5</strong></p>";
    
    // Test the exact query from tax_declaration_management.php
    echo "<h3>Tax Declaration Query Test:</h3>";
    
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
    
    echo "<p><strong>Tax Declaration Results: " . count($tax_results) . " records</strong></p>";
    
    // Show which owners are found
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Owner ID</th><th>TDN</th><th>Property Count</th><th>Total Value</th></tr>";
    foreach ($tax_results as $result) {
        echo "<tr>";
        echo "<td>{$result['owner_id']}</td>";
        echo "<td>{$result['TDN']}</td>";
        echo "<td>{$result['property_count']}</td>";
        echo "<td>₱" . number_format($result['total_assessed_value'], 2) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
