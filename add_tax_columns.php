<?php
require 'db_connect.php';

echo "<h2>Adding Tax Columns to Assessment Table</h2>";

try {
    // Add tax_rate column
    $pdo->exec("ALTER TABLE assessment ADD COLUMN tax_rate DECIMAL(5, 2) NOT NULL DEFAULT 0.00");
    echo "<p style='color: green;'>✅ tax_rate column added successfully!</p>";
    
    // Add tax_amount column
    $pdo->exec("ALTER TABLE assessment ADD COLUMN tax_amount DECIMAL(15, 2) NOT NULL DEFAULT 0.00");
    echo "<p style='color: green;'>✅ tax_amount column added successfully!</p>";
    
    // Verify the columns were added
    $stmt = $pdo->query("SHOW COLUMNS FROM assessment LIKE 'tax_%'");
    $tax_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Tax Columns in Assessment Table:</h3>";
    foreach ($tax_columns as $column) {
        echo "<p>✅ <strong>" . $column['Field'] . "</strong> (" . $column['Type'] . ")</p>";
    }
    
    echo "<hr>";
    echo "<p style='color: green;'><strong>✅ Tax columns added successfully!</strong></p>";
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
    <title>Add Tax Columns</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <!-- Content will be inserted here by PHP -->
    </div>
</body>
</html>
