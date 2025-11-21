<?php
require 'db_connect.php';

echo "Property table structure:\n";
$stmt = $pdo->query("DESCRIBE property");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "{$row['Field']} - {$row['Type']} - Key:{$row['Key']} - Extra:{$row['Extra']}\n";
}

echo "\n\nOwner table structure:\n";
$stmt = $pdo->query("DESCRIBE owner");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "{$row['Field']} - {$row['Type']} - Key:{$row['Key']} - Extra:{$row['Extra']}\n";
}

echo "\n\nSample property records:\n";
$stmt = $pdo->query("SELECT Property_ID, Owner_ID, Classification, Kind_of_Property FROM property LIMIT 5");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "Property_ID: " . ($row['Property_ID'] ?? 'NULL') . ", Owner_ID: " . ($row['Owner_ID'] ?? 'NULL') . ", Class: {$row['Classification']}\n";
}
?>
