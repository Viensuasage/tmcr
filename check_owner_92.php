<?php
require 'db_connect.php';

echo "<h2>Check Owner ID 92</h2>";

try {
    // Check if owner exists
    $owner_stmt = $pdo->prepare("SELECT owner_id, Fname, Mname, Lname FROM owner WHERE owner_id = 92");
    $owner_stmt->execute();
    $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($owner) {
        $name = trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ?? ''));
        echo "<p><strong>Owner Found:</strong> $name (ID: 92)</p>";
        
        // Check properties
        $prop_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE owner_id = 92");
        $prop_stmt->execute();
        $prop_count = $prop_stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        echo "<p><strong>Properties Count:</strong> $prop_count</p>";
        
        if ($prop_count > 0) {
            // Show the properties
            $properties_stmt = $pdo->prepare("SELECT property_id, TDN, PIN, Classification FROM property WHERE owner_id = 92");
            $properties_stmt->execute();
            $properties = $properties_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h3>Properties:</h3>";
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>Property ID</th><th>TDN</th><th>PIN</th><th>Classification</th></tr>";
            foreach ($properties as $prop) {
                echo "<tr>";
                echo "<td>" . $prop['property_id'] . "</td>";
                echo "<td>" . $prop['TDN'] . "</td>";
                echo "<td>" . $prop['PIN'] . "</td>";
                echo "<td>" . $prop['Classification'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: red;'>No properties found for this owner!</p>";
        }
    } else {
        echo "<p style='color: red;'>Owner ID 92 not found!</p>";
        
        // Show some owners that do exist
        echo "<h3>Available Owners:</h3>";
        $all_owners_stmt = $pdo->prepare("SELECT owner_id, Fname, Mname, Lname FROM owner ORDER BY owner_id DESC LIMIT 10");
        $all_owners_stmt->execute();
        $all_owners = $all_owners_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Owner ID</th><th>Name</th></tr>";
        foreach ($all_owners as $o) {
            $name = trim($o['Lname'] . ', ' . $o['Fname'] . ' ' . ($o['Mname'] ?? ''));
            echo "<tr><td>" . $o['owner_id'] . "</td><td>$name</td></tr>";
        }
        echo "</table>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
