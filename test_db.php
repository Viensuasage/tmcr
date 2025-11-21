<?php
require 'db_connect.php';

echo "<h1>Database Connection Test</h1>";

try {
    // Test 1: Check if we can connect
    echo "<h2>Test 1: Database Connection</h2>";
    echo "<p>✅ Database connection successful</p>";
    
    // Test 2: Check owner table
    echo "<h2>Test 2: Owner Table</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM owner");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>✅ Owner table accessible - " . $result['count'] . " records</p>";
    
    // Test 3: Check property table
    echo "<h2>Test 3: Property Table</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM property");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>✅ Property table accessible - " . $result['count'] . " records</p>";
    
    // Test 4: Check pending_registrations table
    echo "<h2>Test 4: Pending Registrations Table</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM pending_registrations");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>✅ Pending registrations table accessible - " . $result['count'] . " records</p>";
    
    // Test 5: Get sample owner
    echo "<h2>Test 5: Sample Owner</h2>";
    $stmt = $pdo->query("SELECT owner_id, Fname, Lname, TDN FROM owner LIMIT 1");
    $owner = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($owner) {
        echo "<p>✅ Sample owner: " . $owner['Fname'] . " " . $owner['Lname'] . " (ID: " . $owner['owner_id'] . ", TDN: " . ($owner['TDN'] ?: 'NULL') . ")</p>";
    } else {
        echo "<p>❌ No owners found</p>";
    }
    
    // Test 6: Test the simple properties endpoint
    echo "<h2>Test 6: Properties Endpoint</h2>";
    if ($owner) {
        $url = "get_owner_properties_simple.php?owner_id=" . $owner['owner_id'];
        echo "<p>Testing URL: <a href='$url' target='_blank'>$url</a></p>";
    }
    
} catch (PDOException $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
