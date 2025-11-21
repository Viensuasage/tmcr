<?php
require 'db_connect.php';

echo "<h2>Debug Missing Assessments in Tax Declaration Management</h2>";

try {
    // Get all 5 assessments
    echo "<h3>All 5 Assessments in Database:</h3>";
    $stmt = $pdo->query("
        SELECT 
            a.id,
            a.Property_ID,
            a.Assessment_Value,
            a.Effectivity_Date,
            p.Property_Identification_No,
            p.TDN,
            o.Fname,
            o.Lname,
            o.TDN as owner_tdn
        FROM assessment a
        LEFT JOIN property p ON a.Property_ID = p.Property_ID
        LEFT JOIN owner o ON p.owner_id = o.owner_id
        ORDER BY a.id
    ");
    $all_assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Total assessments: " . count($all_assessments) . "</p>";
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Property ID</th><th>Assessment Value</th><th>Effectivity Date</th><th>Property PIN</th><th>TDN</th><th>Owner</th></tr>";
    foreach ($all_assessments as $assessment) {
        echo "<tr>";
        echo "<td>" . $assessment['id'] . "</td>";
        echo "<td>" . $assessment['Property_ID'] . "</td>";
        echo "<td>₱" . number_format($assessment['Assessment_Value'], 2) . "</td>";
        echo "<td>" . $assessment['Effectivity_Date'] . "</td>";
        echo "<td>" . htmlspecialchars($assessment['Property_Identification_No']) . "</td>";
        echo "<td>" . htmlspecialchars($assessment['TDN']) . "</td>";
        echo "<td>" . htmlspecialchars($assessment['Fname'] . ' ' . $assessment['Lname']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Check which assessments are being filtered out
    echo "<h3>Checking Why Assessments Are Missing:</h3>";
    
    foreach ($all_assessments as $assessment) {
        echo "<h4>Assessment ID: " . $assessment['id'] . "</h4>";
        
        // Check if property exists
        $stmt = $pdo->prepare("SELECT Property_ID, Property_Identification_No, TDN, owner_id FROM property WHERE Property_ID = ?");
        $stmt->execute([$assessment['Property_ID']]);
        $property = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$property) {
            echo "<p style='color: red;'>❌ Property not found for Property_ID: " . $assessment['Property_ID'] . "</p>";
            continue;
        }
        
        echo "<p>✅ Property found: " . $property['Property_Identification_No'] . " (TDN: " . $property['TDN'] . ")</p>";
        
        // Check if owner exists
        $stmt = $pdo->prepare("SELECT owner_id, Fname, Lname, TDN FROM owner WHERE owner_id = ?");
        $stmt->execute([$property['owner_id']]);
        $owner = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$owner) {
            echo "<p style='color: red;'>❌ Owner not found for owner_id: " . $property['owner_id'] . "</p>";
            continue;
        }
        
        echo "<p>✅ Owner found: " . $owner['Fname'] . ' ' . $owner['Lname'] . " (TDN: " . $owner['TDN'] . ")</p>";
        
        // Check if TDN matches
        if ($property['TDN'] !== $owner['TDN']) {
            echo "<p style='color: red;'>❌ TDN mismatch - Property TDN: " . $property['TDN'] . ", Owner TDN: " . $owner['TDN'] . "</p>";
        } else {
            echo "<p>✅ TDN matches: " . $property['TDN'] . "</p>";
        }
        
        // Check assessment value
        if ($assessment['Assessment_Value'] == 0) {
            echo "<p style='color: red;'>❌ Assessment value is 0 - will be filtered out by HAVING clause</p>";
        } else {
            echo "<p>✅ Assessment value: ₱" . number_format($assessment['Assessment_Value'], 2) . "</p>";
        }
        
        // Test the tax declaration query for this specific owner
        $stmt = $pdo->prepare("
            SELECT 
                o.TDN,
                o.Barangay,
                o.District,
                (SELECT CONCAT(TRIM(o1.Lname), ', ', TRIM(o1.Fname), ' ', TRIM(COALESCE(o1.Mname, '')))
                 FROM owner o1 
                 WHERE o1.TDN = o.TDN 
                 ORDER BY o1.Lname, o1.Fname 
                 LIMIT 1) as primary_owner,
                COUNT(DISTINCT p.Property_ID) as property_count,
                COALESCE(SUM(a.Assessment_Value), 0) as total_assessed_value
            FROM owner o
            INNER JOIN property p ON p.owner_id = o.owner_id
            INNER JOIN assessment a ON p.Property_ID = a.Property_ID
            WHERE o.TDN = ?
            GROUP BY o.TDN, o.Barangay, o.District
            HAVING total_assessed_value > 0 AND property_count > 0
        ");
        $stmt->execute([$owner['TDN']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo "<p style='color: green;'>✅ Would appear in Tax Declaration Management</p>";
            echo "<p>Total assessed value: ₱" . number_format($result['total_assessed_value'], 2) . "</p>";
        } else {
            echo "<p style='color: red;'>❌ Would NOT appear in Tax Declaration Management</p>";
        }
        
        echo "<hr>";
    }

    // Check for assessments with zero values
    echo "<h3>Assessments with Zero Values:</h3>";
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
        LEFT JOIN owner o ON p.owner_id = o.owner_id
        WHERE a.Assessment_Value = 0 OR a.Assessment_Value IS NULL
    ");
    $zero_assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($zero_assessments)) {
        echo "<p style='color: red;'>Found " . count($zero_assessments) . " assessments with zero values (these are filtered out):</p>";
        echo "<table border='1'>";
        echo "<tr><th>Assessment ID</th><th>Property ID</th><th>Assessment Value</th><th>Property PIN</th><th>Owner</th></tr>";
        foreach ($zero_assessments as $zero) {
            echo "<tr>";
            echo "<td>" . $zero['id'] . "</td>";
            echo "<td>" . $zero['Property_ID'] . "</td>";
            echo "<td>₱" . number_format($zero['Assessment_Value'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($zero['Property_Identification_No']) . "</td>";
            echo "<td>" . htmlspecialchars($zero['Fname'] . ' ' . $zero['Lname']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: green;'>No assessments with zero values found.</p>";
    }

} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
