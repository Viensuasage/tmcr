<?php
require 'db_connect.php';

echo "<h1>Available Owners</h1>";

try {
    // Get all owners with their IDs
    $stmt = $pdo->query("SELECT owner_id, Fname, Mname, Lname, TDN FROM owner ORDER BY owner_id LIMIT 10");
    $owners = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>First 10 Owners:</h2>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Owner ID</th><th>Name</th><th>TDN</th><th>Test Link</th></tr>";
    
    foreach ($owners as $owner) {
        $full_name = trim($owner['Fname'] . ' ' . $owner['Mname'] . ' ' . $owner['Lname']);
        $test_url = "get_owner_properties_simple.php?owner_id=" . $owner['owner_id'];
        
        echo "<tr>";
        echo "<td>" . $owner['owner_id'] . "</td>";
        echo "<td>" . htmlspecialchars($full_name) . "</td>";
        echo "<td>" . ($owner['TDN'] ?: 'NULL') . "</td>";
        echo "<td><a href='$test_url' target='_blank'>Test Properties</a></td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Test with the first available owner
    if (!empty($owners)) {
        $first_owner = $owners[0];
        echo "<h2>Testing with first owner (ID: " . $first_owner['owner_id'] . ")</h2>";
        
        // Test direct properties
        $direct_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE Owner_ID = ?");
        $direct_stmt->execute([$first_owner['owner_id']]);
        $direct_count = $direct_stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        echo "<p>Direct properties: " . $direct_count . "</p>";
        
        // Test approved registrations
        $approved_count = 0;
        if (!empty($first_owner['TDN'])) {
            $approved_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM pending_registrations WHERE status = 'approved' AND tdn = ?");
            $approved_stmt->execute([$first_owner['TDN']]);
            $approved_count = $approved_stmt->fetch(PDO::FETCH_ASSOC)['count'];
        }
        
        echo "<p>Approved registrations: " . $approved_count . "</p>";
        echo "<p>Total properties: " . ($direct_count + $approved_count) . "</p>";
    }
    
} catch (PDOException $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
