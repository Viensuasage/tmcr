<?php
require 'db_connect.php';

echo "<h1>Database Schema Check</h1>";

try {
    // Check property table structure
    echo "<h2>Property Table Structure:</h2>";
    $stmt = $pdo->query("DESCRIBE property");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . ($column['Default'] ?: 'NULL') . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check pending_registrations table structure
    echo "<h2>Pending Registrations Table Structure:</h2>";
    $stmt = $pdo->query("DESCRIBE pending_registrations");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . ($column['Default'] ?: 'NULL') . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if there are any value-related columns
    echo "<h2>Value-related columns in property table:</h2>";
    $stmt = $pdo->query("SHOW COLUMNS FROM property LIKE '%value%'");
    $value_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($value_columns)) {
        echo "<p>No value-related columns found in property table</p>";
    } else {
        echo "<ul>";
        foreach ($value_columns as $col) {
            echo "<li>" . $col['Field'] . " (" . $col['Type'] . ")</li>";
        }
        echo "</ul>";
    }
    
    echo "<h2>Value-related columns in pending_registrations table:</h2>";
    $stmt = $pdo->query("SHOW COLUMNS FROM pending_registrations LIKE '%value%'");
    $value_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($value_columns)) {
        echo "<p>No value-related columns found in pending_registrations table</p>";
    } else {
        echo "<ul>";
        foreach ($value_columns as $col) {
            echo "<li>" . $col['Field'] . " (" . $col['Type'] . ")</li>";
        }
        echo "</ul>";
    }
    
} catch (PDOException $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
