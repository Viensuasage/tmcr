<?php
require 'db_connect.php';

echo "<h1>Check Specific Property Data</h1>";

try {
    // Check the specific property from the image (TDN: 2019-0006-001)
    $tdn = '2019-0006-001';
    
    echo "<h2>Property with TDN: $tdn</h2>";
    
    $stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE tdn = ? AND status = 'approved'");
    $stmt->execute([$tdn]);
    $property = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($property) {
        echo "<h3>All Data for this Property:</h3>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Column</th><th>Value</th></tr>";
        foreach ($property as $column => $value) {
            echo "<tr>";
            echo "<td><strong>$column</strong></td>";
            echo "<td>" . ($value ?: 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>❌ No property found with TDN: $tdn</p>";
    }
    
    // Check all approved registrations to see what columns have values
    echo "<h2>Sample Approved Registration Data:</h2>";
    $stmt = $pdo->query("SELECT * FROM pending_registrations WHERE status = 'approved' LIMIT 1");
    $sample = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($sample) {
        echo "<h3>Sample Property Data:</h3>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Column</th><th>Value</th></tr>";
        foreach ($sample as $column => $value) {
            echo "<tr>";
            echo "<td><strong>$column</strong></td>";
            echo "<td>" . ($value ?: 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (PDOException $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
