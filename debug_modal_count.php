<?php
require 'db_connect.php';

echo "<h2>Modal Count Debug Test</h2>";

// Test for owner ID 92
$test_owner_id = 92;

echo "<h3>Testing Owner ID: $test_owner_id</h3>";

try {
    // 1. Direct count from property table
    $direct_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE owner_id = ?");
    $direct_stmt->execute([$test_owner_id]);
    $direct_count = $direct_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p><strong>1. Direct Property Table Count:</strong> $direct_count</p>";
    
    // 2. Current API query count
    $api_stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT p.Property_ID) as count
        FROM property p
        LEFT JOIN pending_registrations pr ON (
            (p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) OR
            (p.TDN IS NULL OR p.TDN = '') AND CONVERT(p.PIN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.pin USING utf8mb4) COLLATE utf8mb4_general_ci
        ) AND pr.status = 'approved'
        WHERE p.owner_id = ?
    ");
    $api_stmt->execute([$test_owner_id]);
    $api_count = $api_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p><strong>2. Current API Query Count:</strong> $api_count</p>";
    
    // 3. Simple query count (no joins)
    $simple_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE owner_id = ?");
    $simple_stmt->execute([$test_owner_id]);
    $simple_count = $simple_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p><strong>3. Simple Query Count (No Joins):</strong> $simple_count</p>";
    
    // 4. Show actual properties
    $properties_stmt = $pdo->prepare("SELECT property_id, TDN, PIN FROM property WHERE owner_id = ? ORDER BY property_id");
    $properties_stmt->execute([$test_owner_id]);
    $properties = $properties_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h4>Actual Properties:</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Property ID</th><th>TDN</th><th>PIN</th></tr>";
    foreach ($properties as $prop) {
        echo "<tr><td>" . $prop['property_id'] . "</td><td>" . $prop['TDN'] . "</td><td>" . $prop['PIN'] . "</td></tr>";
    }
    echo "</table>";
    
    // 5. Test the actual API endpoint
    echo "<h4>Testing API Endpoint:</h4>";
    echo "<p><a href='get_owner_properties.php?owner_id=$test_owner_id' target='_blank'>Click here to test current API</a></p>";
    echo "<p><a href='get_owner_properties_simple.php?owner_id=$test_owner_id' target='_blank'>Click here to test simple API</a></p>";
    
    // 6. Summary
    echo "<h4>Summary:</h4>";
    if ($direct_count == $api_count && $api_count == $simple_count) {
        echo "<p style='color: green;'><strong>✅ ALL COUNTS MATCH!</strong></p>";
    } else {
        echo "<p style='color: red;'><strong>❌ COUNTS DO NOT MATCH!</strong></p>";
        echo "<p>Direct: $direct_count | API: $api_count | Simple: $simple_count</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
