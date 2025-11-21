<?php
require 'db_connect.php';

$stmt = $pdo->query("SELECT Property_Identification_No FROM property");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Available Property IDs</h3><ul>";
foreach ($rows as $row) {
    echo "<li><a href='view_property.php?id=" . $row['Property_Identification_No'] . "'>" . $row['Property_Identification_No'] . "</a></li>";
}
echo "</ul>";
