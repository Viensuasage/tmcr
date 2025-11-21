<?php
require 'db_connect.php';

echo "<h2>Test Specific Owner: Via, paraisro</h2>";

try {
    // Find the owner with name "Via, paraisro"
    $owner_stmt = $pdo->prepare("SELECT owner_id, Fname, Mname, Lname FROM owner WHERE CONCAT(Lname, ', ', Fname, ' ', COALESCE(Mname, '')) LIKE ?");
    $owner_stmt->execute(['%Via%paraisro%']);
    $owners = $owner_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Found Owners:</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Owner ID</th><th>Full Name</th><th>Test API</th></tr>";
    
    foreach ($owners as $owner) {
        $full_name = trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ?? ''));
        echo "<tr>";
        echo "<td>" . $owner['owner_id'] . "</td>";
        echo "<td>" . $full_name . "</td>";
        echo "<td><a href='get_owner_properties.php?owner_id=" . $owner['owner_id'] . "' target='_blank'>Test API</a></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check properties for each owner
    foreach ($owners as $owner) {
        $owner_id = $owner['owner_id'];
        $full_name = trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ?? ''));
        
        echo "<h4>Properties for Owner ID $owner_id ($full_name):</h4>";
        
        $prop_stmt = $pdo->prepare("SELECT property_id, TDN, PIN, Classification FROM property WHERE owner_id = ?");
        $prop_stmt->execute([$owner_id]);
        $properties = $prop_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($properties) > 0) {
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>Property ID</th><th>TDN</th><th>PIN</th><th>Classification</th></tr>";
            foreach ($properties as $prop) {
                echo "<tr><td>" . $prop['property_id'] . "</td><td>" . $prop['TDN'] . "</td><td>" . $prop['PIN'] . "</td><td>" . $prop['Classification'] . "</td></tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: red;'>No properties found in database for this owner!</p>";
        }
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
