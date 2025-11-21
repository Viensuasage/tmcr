<?php
// setup_assessment_tables.php
// This script will create the missing database tables for the assessment management system

require 'db_connect.php';

echo "<h2>Setting up Assessment Management Database Tables</h2>";
echo "<hr>";

try {
    // Read the SQL file
    $sql_file = 'create_property_table.sql';
    
    if (!file_exists($sql_file)) {
        echo "<div style='color: red;'>Error: SQL file not found!</div>";
        exit;
    }
    
    $sql_content = file_get_contents($sql_file);
    
    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql_content)));
    
    echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>Executing SQL statements...</strong><br>";
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $pdo->exec($statement);
                echo "✓ Executed: " . substr($statement, 0, 50) . "...<br>";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'already exists') !== false) {
                    echo "⚠ Table already exists: " . substr($statement, 0, 50) . "...<br>";
                } else {
                    echo "✗ Error: " . $e->getMessage() . "<br>";
                }
            }
        }
    }
    echo "</div>";
    
    // Verify tables exist
    echo "<h3>Verifying Tables:</h3>";
    
    $tables = ['Property', 'Owner', 'Assessment'];
    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM `$table`");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "✓ Table '$table' exists with " . $result['count'] . " records<br>";
        } catch (PDOException $e) {
            echo "✗ Table '$table' does not exist: " . $e->getMessage() . "<br>";
        }
    }
    
    // Test the assessment management query
    echo "<h3>Testing Assessment Management Query:</h3>";
    try {
        $stmt = $pdo->prepare("
            SELECT 
                a.Assessment_ID as assessment_id,
                a.Kind as kind,
                a.Class as class,
                a.Actual_Use as actual_use,
                a.Sub_Class as sub_class,
                a.Area as area,
                a.Unit_Value as unit_value,
                a.Base_Market as base_market,
                a.Adjusted_Market_Value as adjusted_market_value,
                a.Assessment_Level as assessment_level,
                a.Assessment_Value as assessment_value,
                a.Effectivity_Date as effectivity_date,
                p.Property_Identification_No, 
                p.Barangay,
                o.Fname, 
                o.Mname, 
                o.Lname
            FROM Assessment a
            JOIN Property p ON a.Property_ID = p.Property_ID
            JOIN Owner o ON p.Owner_ID = o.Owner_ID
            ORDER BY a.Assessment_ID DESC
        ");
        $stmt->execute();
        $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "✓ Assessment query successful! Found " . count($assessments) . " assessment records<br>";
        
        if (count($assessments) > 0) {
            echo "<h4>Sample Assessment Data:</h4>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>Owner</th><th>Kind</th><th>Class</th><th>Area</th><th>Assessment Value</th></tr>";
            
            foreach (array_slice($assessments, 0, 3) as $assessment) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars(($assessment['Lname'] ?? '') . ', ' . ($assessment['Fname'] ?? '')) . "</td>";
                echo "<td>" . htmlspecialchars($assessment['kind'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($assessment['class'] ?? '') . "</td>";
                echo "<td>" . number_format($assessment['area'] ?? 0, 2) . "</td>";
                echo "<td>₱" . number_format($assessment['assessment_value'] ?? 0, 2) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } catch (PDOException $e) {
        echo "✗ Assessment query failed: " . $e->getMessage() . "<br>";
    }
    
    echo "<hr>";
    echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>✅ Setup Complete!</strong><br>";
    echo "Your assessment management system should now work properly.<br>";
    echo "<a href='assessment_management.php' style='color: #155724; font-weight: bold;'>Click here to go to Assessment Management</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>❌ Setup Failed!</strong><br>";
    echo "Error: " . $e->getMessage();
    echo "</div>";
}
?>
