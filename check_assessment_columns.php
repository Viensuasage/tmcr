<?php
require 'db_connect.php';

echo "<h2>Checking Assessment Table Columns</h2>";

try {
    // Get the exact column names from the assessment table
    $stmt = $pdo->query("SHOW COLUMNS FROM assessment");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Current Assessment Table Columns:</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Column Name</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td><strong>" . $column['Field'] . "</strong></td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check specifically for tax-related columns
    echo "<h3>Tax-Related Columns:</h3>";
    $tax_columns = array_filter($columns, function($col) {
        return stripos($col['Field'], 'tax') !== false;
    });
    
    if (empty($tax_columns)) {
        echo "<p style='color: red;'>❌ No tax-related columns found!</p>";
    } else {
        foreach ($tax_columns as $column) {
            echo "<p>✅ Found: <strong>" . $column['Field'] . "</strong> (" . $column['Type'] . ")</p>";
        }
    }
    
    // Show the current INSERT query from add_assessment.php
    echo "<h3>Current INSERT Query in add_assessment.php:</h3>";
    echo "<pre style='background: #f5f5f5; padding: 10px; border: 1px solid #ccc;'>";
    echo "INSERT INTO assessment \n";
    echo "(property_id, Kind, Class, Actual_Use, Sub_Class, Area, Unit_Value, Base_Market, \n";
    echo " Adjusted_Market_Value, Assessment_Level, Assessment_Value, Tax_Rate, Tax_Amount, \n";
    echo " Effectivity_Date)\n";
    echo "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    echo "</pre>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Check Assessment Columns</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <!-- Content will be inserted here by PHP -->
    </div>
</body>
</html>
