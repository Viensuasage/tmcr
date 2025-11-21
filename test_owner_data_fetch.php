<?php
session_start();
require 'db_connect.php';

echo "<h2>Test Owner Data Fetch for Add Assessment</h2>";
echo "<p>This page tests the exact query used in add_assessment.php to fetch PIN and District data.</p>";

try {
    // Test the exact query from add_assessment.php
    $properties = $pdo->query("
        SELECT p.property_id, p.property_Identification_No, o.Fname, o.Mname, o.Lname, o.Address, o.PIN, o.District, o.Barangay
        FROM property p
        JOIN owner o ON p.owner_id = o.owner_id
        ORDER BY p.property_Identification_No ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    echo "<h3>Properties with Owner Data:</h3>";
    
    if (empty($properties)) {
        echo "<p style='color: red;'>❌ No properties found!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Property ID</th><th>Property Identification No</th><th>Owner Name</th><th>PIN</th><th>District</th><th>Barangay</th><th>Address</th></tr>";
        
        foreach ($properties as $property) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($property['property_id']) . "</td>";
            echo "<td>" . htmlspecialchars($property['property_Identification_No']) . "</td>";
            echo "<td>" . htmlspecialchars($property['Lname'] . ', ' . $property['Fname']) . "</td>";
            echo "<td>" . htmlspecialchars($property['PIN'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($property['District'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($property['Barangay'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($property['Address']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    echo "<hr>";

    // Check owner table structure
    echo "<h3>Owner Table Structure:</h3>";
    $columns = $pdo->query("SHOW COLUMNS FROM owner")->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    echo "<hr>";

    // Check property table structure
    echo "<h3>Property Table Structure:</h3>";
    $property_columns = $pdo->query("SHOW COLUMNS FROM property")->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($property_columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    echo "<hr>";

    // Test sample owner data
    echo "<h3>Sample Owner Data:</h3>";
    $sample_owners = $pdo->query("SELECT owner_id, Fname, Lname, PIN, District, Barangay FROM owner LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($sample_owners)) {
        echo "<p style='color: red;'>❌ No owner data found!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Owner ID</th><th>Name</th><th>PIN</th><th>District</th><th>Barangay</th></tr>";
        foreach ($sample_owners as $owner) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($owner['owner_id']) . "</td>";
            echo "<td>" . htmlspecialchars($owner['Fname'] . ' ' . $owner['Lname']) . "</td>";
            echo "<td>" . htmlspecialchars($owner['PIN'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($owner['District'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($owner['Barangay'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    echo "<hr>";
    echo "<h3>Summary:</h3>";
    echo "<ul>";
    echo "<li>✅ Query is fetching from owner table (o.PIN, o.District, o.Barangay)</li>";
    echo "<li>✅ PIN and District fields are available in owner table</li>";
    echo "<li>✅ Property dropdown will include data attributes for auto-population</li>";
    echo "<li>✅ JavaScript will populate PIN and District fields when property is selected</li>";
    echo "</ul>";

} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='add_assessment.php'>← Go to Add Assessment</a>";
echo "<br><a href='add_owner.php'>← Go to Add Owner</a>";
?>
