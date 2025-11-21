<?php
require 'db_connect.php';

echo "<h1>Check Title Numbers</h1>";

try {
    // Check title numbers in property table
    echo "<h2>Title Numbers in Property Table:</h2>";
    $stmt = $pdo->query("SELECT Property_ID, TDN, PIN, Title_No FROM property WHERE Title_No IS NOT NULL AND Title_No != '' LIMIT 10");
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Property ID</th><th>TDN</th><th>PIN</th><th>Title No</th></tr>";
    foreach ($properties as $prop) {
        echo "<tr>";
        echo "<td>" . $prop['Property_ID'] . "</td>";
        echo "<td>" . ($prop['TDN'] ?: 'NULL') . "</td>";
        echo "<td>" . ($prop['PIN'] ?: 'NULL') . "</td>";
        echo "<td>" . ($prop['Title_No'] ?: 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check title numbers in pending_registrations table
    echo "<h2>Title Numbers in Pending Registrations:</h2>";
    $stmt = $pdo->query("SELECT id, tdn, pin, title_no FROM pending_registrations WHERE title_no IS NOT NULL AND title_no != '' AND status = 'approved' LIMIT 10");
    $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>TDN</th><th>PIN</th><th>Title No</th></tr>";
    foreach ($registrations as $reg) {
        echo "<tr>";
        echo "<td>" . $reg['id'] . "</td>";
        echo "<td>" . ($reg['tdn'] ?: 'NULL') . "</td>";
        echo "<td>" . ($reg['pin'] ?: 'NULL') . "</td>";
        echo "<td>" . ($reg['title_no'] ?: 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check the specific property from the image (TDN: 2019-0006-001)
    echo "<h2>Specific Property (TDN: 2019-0006-001):</h2>";
    $stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE tdn = ? AND status = 'approved'");
    $stmt->execute(['2019-0006-001']);
    $property = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($property) {
        echo "<p><strong>Title No:</strong> " . ($property['title_no'] ?: 'NULL') . "</p>";
        echo "<p><strong>PIN:</strong> " . ($property['pin'] ?: 'NULL') . "</p>";
        echo "<p><strong>Lot No:</strong> " . ($property['lot_no'] ?: 'NULL') . "</p>";
    } else {
        echo "<p>❌ Property not found</p>";
    }
    
} catch (PDOException $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
