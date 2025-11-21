<?php
require 'db_connect.php';

echo "<h2>Tax Declaration Management Query Debug</h2>";

try {
    // Test the exact query from tax_declaration_management.php
    echo "<h3>Testing Tax Declaration Query:</h3>";
    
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
    INNER JOIN property p ON p.Owner_ID = o.Owner_ID
    INNER JOIN assessment a ON p.Property_ID = a.Property_ID
    GROUP BY o.TDN, o.Barangay, o.District
    HAVING total_assessed_value > 0 AND property_count > 0
    ORDER BY primary_owner_id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Query returned: " . count($results) . " records</p>";
    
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
        echo "<p style='color: red;'>No results found!</p>";
        
        // Debug step by step
        echo "<h3>Step-by-Step Debug:</h3>";
        
        // Step 1: Check owner-property links
        echo "<h4>1. Owner-Property Links:</h4>";
        $stmt = $pdo->query("
            SELECT 
                o.TDN,
                o.Fname,
                o.Lname,
                COUNT(p.Property_ID) as property_count
            FROM owner o
            LEFT JOIN property p ON p.Owner_ID = o.Owner_ID
            GROUP BY o.TDN, o.Fname, o.Lname
            HAVING property_count > 0
            ORDER BY o.TDN
        ");
        $owner_property = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Owners with properties: " . count($owner_property) . "</p>";
        if (!empty($owner_property)) {
            echo "<table border='1'>";
            echo "<tr><th>TDN</th><th>Owner</th><th>Property Count</th></tr>";
            foreach ($owner_property as $op) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($op['TDN']) . "</td>";
                echo "<td>" . htmlspecialchars($op['Fname'] . ' ' . $op['Lname']) . "</td>";
                echo "<td>" . htmlspecialchars($op['property_count']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
        // Step 2: Check property-assessment links
        echo "<h4>2. Property-Assessment Links:</h4>";
        $stmt = $pdo->query("
            SELECT 
                p.Property_ID,
                p.Property_Identification_No,
                p.TDN,
                a.id as assessment_id,
                a.Assessment_Value
            FROM property p
            INNER JOIN assessment a ON p.Property_ID = a.Property_ID
            ORDER BY p.Property_ID
        ");
        $property_assessment = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Properties with assessments: " . count($property_assessment) . "</p>";
        if (!empty($property_assessment)) {
            echo "<table border='1'>";
            echo "<tr><th>Property ID</th><th>Property PIN</th><th>TDN</th><th>Assessment ID</th><th>Assessment Value</th></tr>";
            foreach ($property_assessment as $pa) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($pa['Property_ID']) . "</td>";
                echo "<td>" . htmlspecialchars($pa['Property_Identification_No']) . "</td>";
                echo "<td>" . htmlspecialchars($pa['TDN']) . "</td>";
                echo "<td>" . htmlspecialchars($pa['assessment_id']) . "</td>";
                echo "<td>₱" . number_format($pa['Assessment_Value'], 2) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
        // Step 3: Check owner-property-assessment chain
        echo "<h4>3. Owner-Property-Assessment Chain:</h4>";
        $stmt = $pdo->query("
            SELECT 
                o.TDN,
                o.Fname,
                o.Lname,
                p.Property_ID,
                p.Property_Identification_No,
                a.id as assessment_id,
                a.Assessment_Value
            FROM owner o
            INNER JOIN property p ON p.Owner_ID = o.Owner_ID
            INNER JOIN assessment a ON p.Property_ID = a.Property_ID
            ORDER BY o.TDN, p.Property_ID
        ");
        $chain = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Complete chains: " . count($chain) . "</p>";
        if (!empty($chain)) {
            echo "<table border='1'>";
            echo "<tr><th>TDN</th><th>Owner</th><th>Property ID</th><th>Property PIN</th><th>Assessment ID</th><th>Assessment Value</th></tr>";
            foreach ($chain as $c) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($c['TDN']) . "</td>";
                echo "<td>" . htmlspecialchars($c['Fname'] . ' ' . $c['Lname']) . "</td>";
                echo "<td>" . htmlspecialchars($c['Property_ID']) . "</td>";
                echo "<td>" . htmlspecialchars($c['Property_Identification_No']) . "</td>";
                echo "<td>" . htmlspecialchars($c['assessment_id']) . "</td>";
                echo "<td>₱" . number_format($c['Assessment_Value'], 2) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
        // Step 4: Check for zero assessment values
        echo "<h4>4. Zero Assessment Values:</h4>";
        $stmt = $pdo->query("
            SELECT 
                a.id,
                a.Property_ID,
                a.Assessment_Value,
                p.Property_Identification_No
            FROM assessment a
            LEFT JOIN property p ON a.Property_ID = p.Property_ID
            WHERE a.Assessment_Value = 0 OR a.Assessment_Value IS NULL
        ");
        $zero_values = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Assessments with zero values: " . count($zero_values) . "</p>";
        if (!empty($zero_values)) {
            echo "<table border='1'>";
            echo "<tr><th>Assessment ID</th><th>Property ID</th><th>Assessment Value</th><th>Property PIN</th></tr>";
            foreach ($zero_values as $zv) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($zv['id']) . "</td>";
                echo "<td>" . htmlspecialchars($zv['Property_ID']) . "</td>";
                echo "<td>" . htmlspecialchars($zv['Assessment_Value']) . "</td>";
                echo "<td>" . htmlspecialchars($zv['Property_Identification_No']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }

} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
