<?php
require 'db_connect.php';

echo "<h2>Fix Assessment Table Structure</h2>";

try {
    // Check current table structure
    echo "<h3>Current Assessment Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE assessment");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . $col['Field'] . "</td>";
        echo "<td>" . $col['Type'] . "</td>";
        echo "<td>" . $col['Null'] . "</td>";
        echo "<td>" . $col['Key'] . "</td>";
        echo "<td>" . $col['Default'] . "</td>";
        echo "<td>" . $col['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Check if id column is AUTO_INCREMENT
    $id_column = array_filter($columns, function($col) { return $col['Field'] === 'id'; });
    $id_column = reset($id_column);
    
    if ($id_column) {
        echo "<h3>ID Column Analysis:</h3>";
        echo "<p>ID Column Extra: " . $id_column['Extra'] . "</p>";
        
        if (strpos($id_column['Extra'], 'auto_increment') === false) {
            echo "<p style='color: red;'>❌ ID column is NOT AUTO_INCREMENT!</p>";
            echo "<p>Fixing the ID column to be AUTO_INCREMENT...</p>";
            
            // Fix the ID column
            $fix_sql = "ALTER TABLE assessment MODIFY COLUMN id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY";
            $pdo->exec($fix_sql);
            echo "<p style='color: green;'>✅ Fixed ID column to be AUTO_INCREMENT PRIMARY KEY</p>";
        } else {
            echo "<p style='color: green;'>✅ ID column is already AUTO_INCREMENT</p>";
        }
    }

    // Check current assessment records
    echo "<h3>Current Assessment Records:</h3>";
    $stmt = $pdo->query("SELECT id, Property_ID, Assessment_Value FROM assessment ORDER BY id");
    $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Total assessments: " . count($assessments) . "</p>";
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Property_ID</th><th>Assessment_Value</th></tr>";
    foreach ($assessments as $assessment) {
        echo "<tr>";
        echo "<td>" . $assessment['id'] . "</td>";
        echo "<td>" . $assessment['Property_ID'] . "</td>";
        echo "<td>₱" . number_format($assessment['Assessment_Value'], 2) . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    // If all IDs are 0, we need to fix them
    $zero_ids = array_filter($assessments, function($a) { return $a['id'] == 0; });
    if (count($zero_ids) > 0) {
        echo "<h3>Fixing Zero IDs:</h3>";
        echo "<p style='color: red;'>Found " . count($zero_ids) . " assessments with ID = 0</p>";
        
        // Get the next available ID
        $stmt = $pdo->query("SELECT MAX(id) as max_id FROM assessment WHERE id > 0");
        $max_id = $stmt->fetch(PDO::FETCH_ASSOC)['max_id'] ?: 0;
        $next_id = $max_id + 1;
        
        echo "<p>Next available ID: " . $next_id . "</p>";
        
        // Update each zero ID
        foreach ($zero_ids as $index => $assessment) {
            $new_id = $next_id + $index;
            $update_sql = "UPDATE assessment SET id = ? WHERE Property_ID = ? AND Assessment_Value = ?";
            $stmt = $pdo->prepare($update_sql);
            $stmt->execute([$new_id, $assessment['Property_ID'], $assessment['Assessment_Value']]);
            echo "<p>Updated assessment with Property_ID " . $assessment['Property_ID'] . " to ID " . $new_id . "</p>";
        }
        
        echo "<p style='color: green;'>✅ Fixed all zero IDs</p>";
    }

    // Verify the fix
    echo "<h3>After Fix - Assessment Records:</h3>";
    $stmt = $pdo->query("SELECT id, Property_ID, Assessment_Value FROM assessment ORDER BY id");
    $assessments_after = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Property_ID</th><th>Assessment_Value</th></tr>";
    foreach ($assessments_after as $assessment) {
        echo "<tr>";
        echo "<td>" . $assessment['id'] . "</td>";
        echo "<td>" . $assessment['Property_ID'] . "</td>";
        echo "<td>₱" . number_format($assessment['Assessment_Value'], 2) . "</td>";
        echo "</tr>";
    }
    echo "</table>";

} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
