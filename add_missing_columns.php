<?php
require 'db_connect.php';

echo "<h2>Adding Missing Columns to Assessment Table</h2>";

try {
    // Check if Tax_Rate column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM assessment LIKE 'Tax_Rate'");
    $tax_rate_exists = $stmt->rowCount() > 0;
    
    // Check if Tax_Amount column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM assessment LIKE 'Tax_Amount'");
    $tax_amount_exists = $stmt->rowCount() > 0;
    
    echo "<h3>Current Status:</h3>";
    echo "<p>Tax_Rate column exists: " . ($tax_rate_exists ? "✅ Yes" : "❌ No") . "</p>";
    echo "<p>Tax_Amount column exists: " . ($tax_amount_exists ? "✅ Yes" : "❌ No") . "</p>";
    
    // Add Tax_Rate column if it doesn't exist
    if (!$tax_rate_exists) {
        $pdo->exec("ALTER TABLE assessment ADD COLUMN Tax_Rate DECIMAL(5, 2) NOT NULL DEFAULT 0.00");
        echo "<p style='color: green;'>✅ Tax_Rate column added successfully!</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Tax_Rate column already exists</p>";
    }
    
    // Add Tax_Amount column if it doesn't exist
    if (!$tax_amount_exists) {
        $pdo->exec("ALTER TABLE assessment ADD COLUMN Tax_Amount DECIMAL(15, 2) NOT NULL DEFAULT 0.00");
        echo "<p style='color: green;'>✅ Tax_Amount column added successfully!</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Tax_Amount column already exists</p>";
    }
    
    // Show updated table structure
    echo "<h3>Updated Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE assessment");
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    echo "<p style='color: green;'><strong>✅ Assessment table is now ready for tax calculations!</strong></p>";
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
    <title>Add Missing Columns</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <!-- Content will be inserted here by PHP -->
    </div>
</body>
</html>

