<?php
require 'db_connect.php';

echo "<h1>Pending Registrations Table Columns</h1>";

try {
    // Check pending_registrations table structure
    echo "<h2>All Columns in pending_registrations:</h2>";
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
    
    // Check for value-related columns
    echo "<h2>Value-related columns:</h2>";
    $stmt = $pdo->query("SHOW COLUMNS FROM pending_registrations LIKE '%value%'");
    $value_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($value_columns)) {
        echo "<p>No value-related columns found</p>";
    } else {
        echo "<ul>";
        foreach ($value_columns as $col) {
            echo "<li><strong>" . $col['Field'] . "</strong> (" . $col['Type'] . ")</li>";
        }
        echo "</ul>";
    }
    
    // Check for unit-related columns
    echo "<h2>Unit-related columns:</h2>";
    $stmt = $pdo->query("SHOW COLUMNS FROM pending_registrations LIKE '%unit%'");
    $unit_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($unit_columns)) {
        echo "<p>No unit-related columns found</p>";
    } else {
        echo "<ul>";
        foreach ($unit_columns as $col) {
            echo "<li><strong>" . $col['Field'] . "</strong> (" . $col['Type'] . ")</li>";
        }
        echo "</ul>";
    }
    
    // Check for land-related columns
    echo "<h2>Land-related columns:</h2>";
    $stmt = $pdo->query("SHOW COLUMNS FROM pending_registrations LIKE '%land%'");
    $land_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($land_columns)) {
        echo "<p>No land-related columns found</p>";
    } else {
        echo "<ul>";
        foreach ($land_columns as $col) {
            echo "<li><strong>" . $col['Field'] . "</strong> (" . $col['Type'] . ")</li>";
        }
        echo "</ul>";
    }
    
    // Check for price-related columns
    echo "<h2>Price-related columns:</h2>";
    $stmt = $pdo->query("SHOW COLUMNS FROM pending_registrations LIKE '%price%'");
    $price_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($price_columns)) {
        echo "<p>No price-related columns found</p>";
    } else {
        echo "<ul>";
        foreach ($price_columns as $col) {
            echo "<li><strong>" . $col['Field'] . "</strong> (" . $col['Type'] . ")</li>";
        }
        echo "</ul>";
    }
    
    // Check for amount-related columns
    echo "<h2>Amount-related columns:</h2>";
    $stmt = $pdo->query("SHOW COLUMNS FROM pending_registrations LIKE '%amount%'");
    $amount_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($amount_columns)) {
        echo "<p>No amount-related columns found</p>";
    } else {
        echo "<ul>";
        foreach ($amount_columns as $col) {
            echo "<li><strong>" . $col['Field'] . "</strong> (" . $col['Type'] . ")</li>";
        }
        echo "</ul>";
    }
    
    // Check for cost-related columns
    echo "<h2>Cost-related columns:</h2>";
    $stmt = $pdo->query("SHOW COLUMNS FROM pending_registrations LIKE '%cost%'");
    $cost_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($cost_columns)) {
        echo "<p>No cost-related columns found</p>";
    } else {
        echo "<ul>";
        foreach ($cost_columns as $col) {
            echo "<li><strong>" . $col['Field'] . "</strong> (" . $col['Type'] . ")</li>";
        }
        echo "</ul>";
    }
    
} catch (PDOException $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
