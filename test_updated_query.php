<?php
require 'db_connect.php';

echo "<h2>Test Updated Tax Declaration Query</h2>";

try {
    // Test the updated query (without the total_assessed_value > 0 filter)
    $sql = "SELECT 
        o.TDN,
        o.Barangay,
        o.District,
        (SELECT CONCAT(TRIM(o1.Lname), ', ', TRIM(o1.Fname), ' ', TRIM(COALESCE(o1.Mname, '')))
         FROM owner o1 
         WHERE o1.TDN = o.TDN 
         ORDER BY o1.Lname, o1.Fname 
         LIMIT 1) as primary_owner,
        (SELECT o1.owner_id FROM owner o1 WHERE o1.TDN = o.TDN ORDER BY o1.Lname, o1.Fname LIMIT 1) as primary_owner_id,
        COUNT(DISTINCT p.Property_ID) as property_count,
        COALESCE(SUM(a.Assessment_Value), 0) as total_assessed_value,
        MAX(a.Effectivity_Date) as latest_assessment_date
    FROM owner o
    INNER JOIN property p ON p.owner_id = o.owner_id
    INNER JOIN assessment a ON p.Property_ID = a.Property_ID
    GROUP BY o.TDN, o.Barangay, o.District
    HAVING property_count > 0
    ORDER BY primary_owner_id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Updated query returned: " . count($results) . " records (should be 5 now)</p>";
    
    if (!empty($results)) {
        echo "<table border='1'>";
        echo "<tr><th>TDN</th><th>Barangay</th><th>Primary Owner</th><th>Property Count</th><th>Total Assessed Value</th><th>Latest Assessment Date</th></tr>";
        foreach ($results as $result) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($result['TDN']) . "</td>";
            echo "<td>" . htmlspecialchars($result['Barangay']) . "</td>";
            echo "<td>" . htmlspecialchars($result['primary_owner']) . "</td>";
            echo "<td>" . htmlspecialchars($result['property_count']) . "</td>";
            echo "<td>₱" . number_format($result['total_assessed_value'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($result['latest_assessment_date']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>Still no results found!</p>";
    }

} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
