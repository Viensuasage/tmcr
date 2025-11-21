<?php
require 'db_connect.php';

echo "<h2>Checking and Fixing Tax Columns in Assessment Table</h2>";

try {
    // First, let's see what columns currently exist
    $stmt = $pdo->query("SHOW COLUMNS FROM assessment");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Current Assessment Table Columns:</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Column Name</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    $has_tax_rate = false;
    $has_tax_amount = false;
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td><strong>" . $column['Field'] . "</strong></td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
        
        // Check if tax columns exist
        if (strtolower($column['Field']) === 'tax_rate') {
            $has_tax_rate = true;
        }
        if (strtolower($column['Field']) === 'tax_amount') {
            $has_tax_amount = true;
        }
    }
    echo "</table>";
    
    echo "<h3>Tax Columns Status:</h3>";
    echo "<p>tax_rate column exists: " . ($has_tax_rate ? "✅ Yes" : "❌ No") . "</p>";
    echo "<p>tax_amount column exists: " . ($has_tax_amount ? "✅ Yes" : "❌ No") . "</p>";
    
    // Add missing columns
    if (!$has_tax_rate) {
        echo "<p>Adding tax_rate column...</p>";
        $pdo->exec("ALTER TABLE assessment ADD COLUMN tax_rate DECIMAL(5, 2) NOT NULL DEFAULT 0.00");
        echo "<p style='color: green;'>✅ tax_rate column added successfully!</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ tax_rate column already exists</p>";
    }
    
    if (!$has_tax_amount) {
        echo "<p>Adding tax_amount column...</p>";
        $pdo->exec("ALTER TABLE assessment ADD COLUMN tax_amount DECIMAL(15, 2) NOT NULL DEFAULT 0.00");
        echo "<p style='color: green;'>✅ tax_amount column added successfully!</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ tax_amount column already exists</p>";
    }
    
    // Test the INSERT query
    echo "<h3>Testing INSERT Query:</h3>";
    try {
        $test_stmt = $pdo->prepare("
            INSERT INTO assessment 
            (property_id, Kind, Class, Actual_Use, Sub_Class, Area, Unit_Value, Base_Market, 
             Adjusted_Market_Value, Assessment_Level, Assessment_Value, tax_rate, tax_amount, 
             Effectivity_Date)
            VALUES (1, 'Test', 'Test', 'Test', 'Test', 100, 1000, 100000, 100000, 25, 25000, 4.00, 1000, '2025-01-01')
        ");
        echo "<p style='color: green;'>✅ INSERT query syntax is valid!</p>";
        
        // Don't actually execute it, just test the syntax
        echo "<p style='color: blue;'>ℹ️ Query syntax test passed (no actual insert performed)</p>";
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ INSERT query error: " . $e->getMessage() . "</p>";
    }
    
    echo "<hr>";
    echo "<p style='color: green;'><strong>✅ Assessment table is now ready!</strong></p>";
    echo "<p><a href='add_assessment.php'>← Back to Add Assessment</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Check and Fix Tax Columns</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <!-- Content will be inserted here by PHP -->
    </div>
</body>
</html>
