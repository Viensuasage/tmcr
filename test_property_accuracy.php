<?php
require 'db_connect.php';

echo "<h2>Property Count Accuracy Test</h2>";

// Test for owner ID 92 (odelmo, Vivien pedilo)
$test_owner_id = 92;

echo "<h3>Testing Owner ID: $test_owner_id</h3>";

try {
    // 1. Direct database count
    $direct_count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE owner_id = ?");
    $direct_count_stmt->execute([$test_owner_id]);
    $direct_count = $direct_count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p><strong>Direct Database Count:</strong> $direct_count properties</p>";
    
    // 2. Owner management query count (same as table)
    $table_count_stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT p.Property_ID) as property_count
        FROM owner o1
        LEFT JOIN pending_registrations pr ON (
            (o1.TDN IS NOT NULL AND o1.TDN != '' AND CONVERT(o1.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) OR
            (o1.TDN IS NULL OR o1.TDN = '') AND CONVERT(o1.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.fname USING utf8mb4) COLLATE utf8mb4_general_ci AND CONVERT(o1.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.lname USING utf8mb4) COLLATE utf8mb4_general_ci
        ) AND pr.status COLLATE utf8mb4_general_ci = 'approved'
        LEFT JOIN property p ON o1.owner_id = p.Owner_ID
        WHERE o1.owner_id = ?
        GROUP BY o1.owner_id, o1.Fname, o1.Mname, o1.Lname, o1.Address, o1.TDN, o1.PIN
    ");
    $table_count_stmt->execute([$test_owner_id]);
    $table_count = $table_count_stmt->fetch(PDO::FETCH_ASSOC)['property_count'] ?? 0;
    
    echo "<p><strong>Table Count (Owner Management Query):</strong> $table_count properties</p>";
    
    // 3. API count (modal)
    $api_count_stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT p.Property_ID) as count
        FROM property p
        LEFT JOIN pending_registrations pr ON (
            (p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) OR
            (p.TDN IS NULL OR p.TDN = '') AND CONVERT(p.PIN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.pin USING utf8mb4) COLLATE utf8mb4_general_ci
        ) AND pr.status = 'approved'
        WHERE p.owner_id = ?
    ");
    $api_count_stmt->execute([$test_owner_id]);
    $api_count = $api_count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p><strong>API Count (Modal Query):</strong> $api_count properties</p>";
    
    // 4. Show actual properties
    $properties_stmt = $pdo->prepare("SELECT property_id, TDN, PIN, Area, Classification FROM property WHERE owner_id = ? ORDER BY property_id");
    $properties_stmt->execute([$test_owner_id]);
    $properties = $properties_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h4>Actual Properties in Database:</h4>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Property ID</th><th>TDN</th><th>PIN</th><th>Area</th><th>Classification</th></tr>";
    foreach ($properties as $prop) {
        echo "<tr>";
        echo "<td>" . $prop['property_id'] . "</td>";
        echo "<td>" . $prop['TDN'] . "</td>";
        echo "<td>" . $prop['PIN'] . "</td>";
        echo "<td>" . $prop['Area'] . "</td>";
        echo "<td>" . $prop['Classification'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 5. Summary
    echo "<h4>Summary:</h4>";
    if ($direct_count == $table_count && $table_count == $api_count) {
        echo "<p style='color: green;'><strong>✅ ALL COUNTS MATCH!</strong></p>";
        echo "<p>Direct DB: $direct_count | Table: $table_count | Modal: $api_count</p>";
    } else {
        echo "<p style='color: red;'><strong>❌ COUNTS DO NOT MATCH!</strong></p>";
        echo "<p>Direct DB: $direct_count | Table: $table_count | Modal: $api_count</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
