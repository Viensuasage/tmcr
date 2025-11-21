<?php
require 'db_connect.php';

echo "<h2>Tax Declaration Management Debug</h2>";

try {
    // Check assessment table structure
    echo "<h3>Assessment Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE assessment");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1'><tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr><td>" . $col['Field'] . "</td><td>" . $col['Type'] . "</td><td>" . $col['Null'] . "</td><td>" . $col['Key'] . "</td><td>" . $col['Default'] . "</td></tr>";
    }
    echo "</table>";

    // Check property table structure
    echo "<h3>Property Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE property");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1'><tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr><td>" . $col['Field'] . "</td><td>" . $col['Type'] . "</td><td>" . $col['Null'] . "</td><td>" . $col['Key'] . "</td><td>" . $col['Default'] . "</td></tr>";
    }
    echo "</table>";

    // Check if there are any assessments
    echo "<h3>Assessment Records Count:</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM assessment");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p>Total assessments: " . $count . "</p>";

    if ($count > 0) {
        echo "<h3>Sample Assessment Records:</h3>";
        $stmt = $pdo->query("SELECT * FROM assessment LIMIT 5");
        $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<table border='1'><tr>";
        if (!empty($assessments)) {
            foreach (array_keys($assessments[0]) as $key) {
                echo "<th>" . $key . "</th>";
            }
            echo "</tr>";
            foreach ($assessments as $assessment) {
                echo "<tr>";
                foreach ($assessment as $value) {
                    echo "<td>" . htmlspecialchars($value) . "</td>";
                }
                echo "</tr>";
            }
        }
        echo "</table>";
    }

    // Test the tax declaration query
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
    HAVING total_assessed_value > 0
    ORDER BY primary_owner_id DESC
    LIMIT 5";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Query returned " . count($results) . " records</p>";
    if (!empty($results)) {
        echo "<table border='1'><tr>";
        foreach (array_keys($results[0]) as $key) {
            echo "<th>" . $key . "</th>";
        }
        echo "</tr>";
        foreach ($results as $row) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>No results found!</p>";
        
        // Check if there are any property-assessment links
        echo "<h4>Checking Property-Assessment Links:</h4>";
        $stmt = $pdo->query("
            SELECT 
                p.Property_ID, 
                p.TDN, 
                a.id as assessment_id,
                a.Assessment_Value
            FROM property p 
            LEFT JOIN assessment a ON p.Property_ID = a.Property_ID 
            LIMIT 10
        ");
        $links = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<table border='1'><tr><th>Property_ID</th><th>TDN</th><th>Assessment_ID</th><th>Assessment_Value</th></tr>";
        foreach ($links as $link) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($link['Property_ID']) . "</td>";
            echo "<td>" . htmlspecialchars($link['TDN']) . "</td>";
            echo "<td>" . htmlspecialchars($link['assessment_id']) . "</td>";
            echo "<td>" . htmlspecialchars($link['Assessment_Value']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
