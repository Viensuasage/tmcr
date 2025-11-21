<?php
require 'db_connect.php';

echo "<h2>Test Owner Click Functionality</h2>";

// Simulate what happens when you click on an owner name
echo "<h3>Simulating Owner Click for 'Via, paraisro':</h3>";

try {
    // Find owners with "Via" in the name
    $search_stmt = $pdo->prepare("SELECT owner_id, Fname, Mname, Lname FROM owner WHERE Fname LIKE ? OR Lname LIKE ? OR Mname LIKE ?");
    $search_stmt->execute(['%Via%', '%Via%', '%Via%']);
    $via_owners = $search_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h4>Owners with 'Via' in name:</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Owner ID</th><th>Name</th><th>Properties Count</th><th>Test API</th></tr>";
    
    foreach ($via_owners as $owner) {
        $owner_id = $owner['owner_id'];
        $full_name = trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ?? ''));
        
        // Count properties for this owner
        $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE owner_id = ?");
        $count_stmt->execute([$owner_id]);
        $prop_count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        echo "<tr>";
        echo "<td>$owner_id</td>";
        echo "<td>$full_name</td>";
        echo "<td>$prop_count</td>";
        echo "<td><a href='get_owner_properties.php?owner_id=$owner_id' target='_blank'>Test API</a></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Also check for "paraisro"
    echo "<h4>Owners with 'paraisro' in name:</h4>";
    $search_stmt2 = $pdo->prepare("SELECT owner_id, Fname, Mname, Lname FROM owner WHERE Fname LIKE ? OR Lname LIKE ? OR Mname LIKE ?");
    $search_stmt2->execute(['%paraisro%', '%paraisro%', '%paraisro%']);
    $paraisro_owners = $search_stmt2->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Owner ID</th><th>Name</th><th>Properties Count</th><th>Test API</th></tr>";
    
    foreach ($paraisro_owners as $owner) {
        $owner_id = $owner['owner_id'];
        $full_name = trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ?? ''));
        
        // Count properties for this owner
        $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE owner_id = ?");
        $count_stmt->execute([$owner_id]);
        $prop_count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        echo "<tr>";
        echo "<td>$owner_id</td>";
        echo "<td>$full_name</td>";
        echo "<td>$prop_count</td>";
        echo "<td><a href='get_owner_properties.php?owner_id=$owner_id' target='_blank'>Test API</a></td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
