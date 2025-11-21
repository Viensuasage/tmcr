<?php
require 'db_connect.php';

echo "<h2>Complete Assessment Integration Debug</h2>";

try {
    // Get all assessments with their property and owner details
    echo "<h3>All Assessments in Database:</h3>";
    $stmt = $pdo->query("
        SELECT 
            a.id as assessment_id,
            a.Property_ID,
            a.kind,
            a.class,
            a.Assessment_Value,
            a.Effectivity_Date,
            p.Property_Identification_No,
            p.TDN,
            o.Fname,
            o.Lname,
            o.TDN as owner_tdn
        FROM assessment a
        LEFT JOIN property p ON a.Property_ID = p.Property_ID
        LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
        ORDER BY a.id DESC
    ");
    $all_assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Total assessments found: " . count($all_assessments) . "</p>";
    
    if (!empty($all_assessments)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Assessment ID</th><th>Property ID</th><th>Kind</th><th>Class</th><th>Assessment Value</th><th>Effectivity Date</th><th>Property PIN</th><th>TDN</th><th>Owner</th></tr>";
        
        foreach ($all_assessments as $assessment) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($assessment['assessment_id']) . "</td>";
            echo "<td>" . htmlspecialchars($assessment['Property_ID']) . "</td>";
            echo "<td>" . htmlspecialchars($assessment['kind']) . "</td>";
            echo "<td>" . htmlspecialchars($assessment['class']) . "</td>";
            echo "<td>₱" . number_format($assessment['Assessment_Value'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($assessment['Effectivity_Date']) . "</td>";
            echo "<td>" . htmlspecialchars($assessment['Property_Identification_No']) . "</td>";
            echo "<td>" . htmlspecialchars($assessment['TDN']) . "</td>";
            echo "<td>" . htmlspecialchars($assessment['Fname'] . ' ' . $assessment['Lname']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    // Test the exact tax declaration query
    echo "<h3>Tax Declaration Management Query Test:</h3>";
    $tax_sql = "SELECT 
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
    INNER JOIN property p ON p.Owner_ID = o.Owner_ID
    INNER JOIN assessment a ON p.Property_ID = a.Property_ID
    GROUP BY o.TDN, o.Barangay, o.District
    HAVING total_assessed_value > 0
    ORDER BY primary_owner_id DESC";

    $stmt = $pdo->prepare($tax_sql);
    $stmt->execute();
    $tax_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Tax Declaration query returned: " . count($tax_results) . " records</p>";
    
    if (!empty($tax_results)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>TDN</th><th>Barangay</th><th>Primary Owner</th><th>Property Count</th><th>Total Assessed Value</th><th>Latest Assessment Date</th></tr>";
        
        foreach ($tax_results as $result) {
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
    }

    // Check for any assessments with zero or null values
    echo "<h3>Assessments with Zero or Null Values:</h3>";
    $stmt = $pdo->query("
        SELECT 
            a.id,
            a.Property_ID,
            a.Assessment_Value,
            p.Property_Identification_No,
            o.Fname,
            o.Lname
        FROM assessment a
        LEFT JOIN property p ON a.Property_ID = p.Property_ID
        LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
        WHERE a.Assessment_Value IS NULL OR a.Assessment_Value = 0
    ");
    $zero_assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($zero_assessments)) {
        echo "<p style='color: red;'>Found " . count($zero_assessments) . " assessments with zero or null values:</p>";
        echo "<table border='1'>";
        echo "<tr><th>Assessment ID</th><th>Property ID</th><th>Assessment Value</th><th>Property PIN</th><th>Owner</th></tr>";
        foreach ($zero_assessments as $zero) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($zero['id']) . "</td>";
            echo "<td>" . htmlspecialchars($zero['Property_ID']) . "</td>";
            echo "<td>" . htmlspecialchars($zero['Assessment_Value']) . "</td>";
            echo "<td>" . htmlspecialchars($zero['Property_Identification_No']) . "</td>";
            echo "<td>" . htmlspecialchars($zero['Fname'] . ' ' . $zero['Lname']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: green;'>No assessments with zero or null values found.</p>";
    }

    // Check for missing property links
    echo "<h3>Assessments with Missing Property Links:</h3>";
    $stmt = $pdo->query("
        SELECT 
            a.id,
            a.Property_ID,
            a.Assessment_Value
        FROM assessment a
        LEFT JOIN property p ON a.Property_ID = p.Property_ID
        WHERE p.Property_ID IS NULL
    ");
    $missing_links = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($missing_links)) {
        echo "<p style='color: red;'>Found " . count($missing_links) . " assessments with missing property links:</p>";
        echo "<table border='1'>";
        echo "<tr><th>Assessment ID</th><th>Property ID</th><th>Assessment Value</th></tr>";
        foreach ($missing_links as $missing) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($missing['id']) . "</td>";
            echo "<td>" . htmlspecialchars($missing['Property_ID']) . "</td>";
            echo "<td>₱" . number_format($missing['Assessment_Value'], 2) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: green;'>All assessments have proper property links.</p>";
    }

} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
