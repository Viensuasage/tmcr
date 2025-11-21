<?php
require 'db_connect.php';

echo "Property table structure:\n";
$stmt = $pdo->query("SHOW COLUMNS FROM property");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "{$row['Field']} - {$row['Type']} - Key:{$row['Key']} - Extra:{$row['Extra']}\n";
}
?>
