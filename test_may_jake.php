<?php
require 'db_connect.php';

echo "<h2>Test May, Jake</h2>";

try {
    // Search for "May, Jake"
    $search_stmt = $pdo->prepare("
        SELECT owner_id, Fname, Mname, Lname 
        FROM owner 
        WHERE (Fname LIKE ? AND Lname LIKE ?) OR (Fname LIKE ? AND Lname LIKE ?)
    ");
    $search_stmt->execute(['%May%', '%Jake%', '%Jake%', '%May%']);
    $owners = $search_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Found Owners:</h3>";
    if (count($owners) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Owner ID</th><th>Name</th><th>Properties Count</th><th>Test API</th></tr>";
        
        foreach ($owners as $owner) {
            $owner_id = $owner['owner_id'];
            $name = trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ?? ''));
            
            // Count properties
            $prop_count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE owner_id = ?");
            $prop_count_stmt->execute([$owner_id]);
            $prop_count = $prop_count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            echo "<tr>";
            echo "<td>$owner_id</td>";
            echo "<td>$name</td>";
            echo "<td>$prop_count</td>";
            echo "<td><a href='get_owner_properties.php?owner_id=$owner_id' target='_blank'>Test API</a></td>";
            echo "</tr>";
            
            // Show properties if any
            if ($prop_count > 0) {
                $prop_stmt = $pdo->prepare("SELECT property_id, TDN, PIN, Classification FROM property WHERE owner_id = ?");
                $prop_stmt->execute([$owner_id]);
                $properties = $prop_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo "<tr><td colspan='4'>";
                echo "<strong>Properties:</strong><br>";
                foreach ($properties as $prop) {
                    echo "ID: " . $prop['property_id'] . ", TDN: " . $prop['TDN'] . ", PIN: " . $prop['PIN'] . ", Class: " . $prop['Classification'] . "<br>";
                }
                echo "</td></tr>";
            }
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>No owners found with 'May' and 'Jake' in name!</p>";
        
        // Show all owners to help find the right one
        echo "<h3>All Owners (last 10):</h3>";
        $all_stmt = $pdo->prepare("SELECT owner_id, Fname, Mname, Lname FROM owner ORDER BY owner_id DESC LIMIT 10");
        $all_stmt->execute();
        $all_owners = $all_stmt->fetchAll(PDO::FETCH_ASSOC);
        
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
