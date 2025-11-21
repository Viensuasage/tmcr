<?php
require 'db_connect.php';

echo "<h2>Property Table Columns</h2>";

try {
    $stmt = $pdo->query("DESCRIBE property");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Column Name</th><th>Type</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr><td>" . $column['Field'] . "</td><td>" . $column['Type'] . "</td></tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>