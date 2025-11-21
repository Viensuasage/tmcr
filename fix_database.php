<?php
// Database fix script for Assessment table
// Run this file in your browser to add missing columns

require 'db_connect.php';

echo "<h2>Database Fix Script for Assessment Table</h2>";
echo "<p>Adding missing columns to Assessment table...</p>";

try {
    // Check current table structure
    echo "<h3>Current table structure:</h3>";
    $stmt = $pdo->query("DESCRIBE Assessment");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";

    // Add missing columns
    $columns_to_add = [
        'Property_ID' => 'INT NOT NULL AFTER Assessment_ID',
        'Kind' => 'VARCHAR(100) NOT NULL AFTER Property_ID',
        'Class' => 'VARCHAR(50) NOT NULL AFTER Kind',
        'Sub_Class' => 'VARCHAR(100) AFTER Actual_Use',
        'Area' => 'DECIMAL(10,2) NOT NULL AFTER Sub_Class',
        'Unit_Value' => 'DECIMAL(12,2) NOT NULL AFTER Area',
        'Base_Market' => 'DECIMAL(12,2) NOT NULL AFTER Unit_Value',
        'Adjusted_Market_Value' => 'DECIMAL(12,2) NOT NULL AFTER Base_Market',
        'Assessment_Value' => 'DECIMAL(12,2) NOT NULL AFTER Assessment_Level'
    ];

    $existing_columns = array_column($columns, 'Field');

    foreach ($columns_to_add as $column_name => $column_definition) {
        if (!in_array($column_name, $existing_columns)) {
            $sql = "ALTER TABLE Assessment ADD COLUMN $column_name $column_definition";
            $pdo->exec($sql);
            echo "<p style='color: green;'>✓ Added column: $column_name</p>";
        } else {
            echo "<p style='color: blue;'>- Column already exists: $column_name</p>";
        }
    }

    // Add foreign key constraint
    try {
        $pdo->exec("ALTER TABLE Assessment ADD CONSTRAINT fk_assessment_property FOREIGN KEY (Property_ID) REFERENCES Property(Property_ID) ON DELETE CASCADE");
        echo "<p style='color: green;'>✓ Added foreign key constraint</p>";
    } catch (PDOException $e) {
        echo "<p style='color: orange;'>- Foreign key constraint already exists or could not be added</p>";
    }

    // Add indexes
    try {
        $pdo->exec("CREATE INDEX idx_assessment_property ON Assessment(Property_ID)");
        echo "<p style='color: green;'>✓ Added index on Property_ID</p>";
    } catch (PDOException $e) {
        echo "<p style='color: orange;'>- Index on Property_ID already exists</p>";
    }

    try {
        $pdo->exec("CREATE INDEX idx_assessment_class ON Assessment(Class)");
        echo "<p style='color: green;'>✓ Added index on Class</p>";
    } catch (PDOException $e) {
        echo "<p style='color: orange;'>- Index on Class already exists</p>";
    }

    // Show final table structure
    echo "<h3>Updated table structure:</h3>";
    $stmt = $pdo->query("DESCRIBE Assessment");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";

    echo "<h3 style='color: green;'>✓ Database updated successfully!</h3>";
    echo "<p><a href='assessment_management.php'>Go to Assessment Management</a></p>";

} catch (PDOException $e) {
    echo "<h3 style='color: red;'>Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your database connection and try again.</p>";
}
?> 