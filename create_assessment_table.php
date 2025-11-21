<?php
require 'db_connect.php';

echo "<h2>Creating Assessment Table</h2>";

try {
    // Create the Assessment table
    $sql = "
    CREATE TABLE IF NOT EXISTS assessment (
        id INT AUTO_INCREMENT PRIMARY KEY,
        property_id INT NOT NULL,
        Kind VARCHAR(255) NOT NULL,
        Class VARCHAR(255) NOT NULL,
        Actual_Use VARCHAR(255),
        Sub_Class VARCHAR(255),
        Area DECIMAL(10, 2) NOT NULL,
        Unit_Value DECIMAL(15, 2) NOT NULL,
        Base_Market DECIMAL(15, 2) NOT NULL,
        Adjusted_Market_Value DECIMAL(15, 2) NOT NULL,
        Assessment_Level DECIMAL(5, 2) NOT NULL,
        Assessment_Value DECIMAL(15, 2) NOT NULL,
        Tax_Rate DECIMAL(5, 2) NOT NULL,
        Tax_Amount DECIMAL(15, 2) NOT NULL,
        Effectivity_Date DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($sql);
    echo "<p style='color: green;'>✅ Assessment table created successfully!</p>";
    
    // Check if table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'assessment'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✅ Assessment table exists in database</p>";
        
        // Show table structure
        echo "<h3>Table Structure:</h3>";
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
        
    } else {
        echo "<p style='color: red;'>❌ Assessment table was not created</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error creating table: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='add_assessment.php'>← Back to Add Assessment</a></p>";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Assessment Table</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <!-- Content will be inserted here by PHP -->
    </div>
</body>
</html>
