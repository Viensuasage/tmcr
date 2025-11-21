<?php
require 'db_connect.php';

echo "<h2>Owner ID Check</h2>";

// Get all owners with their property counts
$stmt = $pdo->prepare("
    SELECT o.owner_id, o.Fname, o.Mname, o.Lname, 
           COUNT(p.property_id) as property_count
    FROM owner o
    LEFT JOIN property p ON o.owner_id = p.owner_id
    GROUP BY o.owner_id, o.Fname, o.Mname, o.Lname
    ORDER BY o.owner_id DESC
    LIMIT 20
");

$stmt->execute();
$owners = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Owner ID</th><th>Name</th><th>Property Count</th><th>Test API</th></tr>";

foreach ($owners as $owner) {
    $name = trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ?? ''));
    echo "<tr>";
    echo "<td>" . $owner['owner_id'] . "</td>";
    echo "<td>" . $name . "</td>";
    echo "<td>" . $owner['property_count'] . "</td>";
    echo "<td><a href='get_owner_properties_debug.php?owner_id=" . $owner['owner_id'] . "' target='_blank'>Test API</a></td>";
    echo "</tr>";
}

echo "</table>";

// Specifically check for owner ID 92
echo "<h3>Specific Check for Owner ID 92:</h3>";
$check_stmt = $pdo->prepare("SELECT * FROM owner WHERE owner_id = 92");
$check_stmt->execute();
$owner_92 = $check_stmt->fetch(PDO::FETCH_ASSOC);

if ($owner_92) {
    echo "<p><strong>Owner 92 Found:</strong> " . $owner_92['Fname'] . " " . $owner_92['Mname'] . " " . $owner_92['Lname'] . "</p>";
    
    $prop_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE owner_id = 92");
    $prop_stmt->execute();
    $prop_count = $prop_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p><strong>Properties for Owner 92:</strong> $prop_count</p>";
} else {
    echo "<p style='color: red;'>Owner ID 92 not found!</p>";
}
?>
