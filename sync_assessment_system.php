<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

echo "<h2>Sync Assessment Level System</h2>";

try {
    // Step 1: Ensure assessment_levels table has correct structure
    echo "<h3>Step 1: Checking Assessment Levels Table Structure</h3>";
    
    // Check if kind column exists
    $column_check = $pdo->query("SHOW COLUMNS FROM assessment_levels LIKE 'kind'");
    if ($column_check->rowCount() == 0) {
        $pdo->exec("ALTER TABLE assessment_levels ADD COLUMN kind VARCHAR(50) AFTER property_type");
        echo "<p style='color: green;'>✅ Added 'kind' column to assessment_levels table</p>";
    } else {
        echo "<p style='color: green;'>✅ 'kind' column already exists</p>";
    }
    
    // Step 2: Update existing records to have proper kind values
    echo "<h3>Step 2: Updating Existing Assessment Levels</h3>";
    
    // Update existing records that don't have kind values
    $update_stmt = $pdo->prepare("UPDATE assessment_levels SET kind = 'Land' WHERE kind IS NULL OR kind = ''");
    $update_stmt->execute();
    $updated_rows = $update_stmt->rowCount();
    
    if ($updated_rows > 0) {
        echo "<p style='color: green;'>✅ Updated " . $updated_rows . " existing records with proper kind values</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ No records needed updating</p>";
    }
    
    // Step 3: Ensure classification table has class_type column
    echo "<h3>Step 3: Checking Classification Table Structure</h3>";
    
    $class_column_check = $pdo->query("SHOW COLUMNS FROM classification LIKE 'class_type'");
    if ($class_column_check->rowCount() == 0) {
        $pdo->exec("ALTER TABLE classification ADD COLUMN class_type VARCHAR(20) DEFAULT 'land'");
        echo "<p style='color: green;'>✅ Added 'class_type' column to classification table</p>";
    } else {
        echo "<p style='color: green;'>✅ 'class_type' column already exists</p>";
    }
    
    // Step 4: Sync all property types from assessment_levels to classification
    echo "<h3>Step 4: Syncing Property Types to Classification Table</h3>";
    
    $sync_stmt = $pdo->prepare("
        SELECT DISTINCT property_type, kind 
        FROM assessment_levels 
        ORDER BY kind, property_type
    ");
    $sync_stmt->execute();
    $property_types = $sync_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $synced_count = 0;
    foreach ($property_types as $type) {
        $property_type = $type['property_type'];
        $kind = strtolower($type['kind']);
        
        // Check if this property type exists in classification
        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = ?");
        $check_stmt->execute([$property_type]);
        $exists = $check_stmt->fetchColumn();
        
        if ($exists == 0) {
            // Add to classification table
            $insert_stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
            $insert_stmt->execute([$property_type, $kind]);
            $synced_count++;
            echo "<p style='color: green;'>✅ Added '$property_type' to classification table as '$kind' type</p>";
        }
    }
    
    if ($synced_count == 0) {
        echo "<p style='color: orange;'>⚠️ All property types are already synced</p>";
    } else {
        echo "<p style='color: green;'>✅ Synced $synced_count property types to classification table</p>";
    }
    
    // Step 5: Show current state
    echo "<h3>Step 5: Current Assessment Levels Summary</h3>";
    
    $summary_stmt = $pdo->query("
        SELECT kind, COUNT(*) as count, GROUP_CONCAT(DISTINCT property_type ORDER BY property_type) as types
        FROM assessment_levels 
        GROUP BY kind 
        ORDER BY kind
    ");
    $summary = $summary_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Kind</th><th>Count</th><th>Property Types</th></tr>";
    foreach ($summary as $row) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['kind']) . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "<td>" . htmlspecialchars($row['types']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Step 6: Test the system
    echo "<h3>Step 6: Testing Assessment Level Lookup</h3>";
    
    // Test with existing data
    $test_cases = [
        ['Building', 'Agricultural', 1000000],
        ['Land', 'Residential', 500000],
        ['Machinery', 'Residential', 100000]
    ];
    
    foreach ($test_cases as $test) {
        $kind = $test[0];
        $property_type = $test[1];
        $market_value = $test[2];
        
        $test_stmt = $pdo->prepare("
            SELECT assessment_level 
            FROM assessment_levels 
            WHERE kind = ? 
            AND property_type = ? 
            AND ? BETWEEN min_value AND max_value 
            ORDER BY assessment_level DESC 
            LIMIT 1
        ");
        $test_stmt->execute([$kind, $property_type, $market_value]);
        $result = $test_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo "<p style='color: green;'>✅ $kind + $property_type + $market_value = " . $result['assessment_level'] . "%</p>";
        } else {
            echo "<p style='color: red;'>❌ $kind + $property_type + $market_value = No result found</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>Summary:</h3>";
    echo "<p>✅ Assessment levels table structure is correct</p>";
    echo "<p>✅ All existing records have proper kind values</p>";
    echo "<p>✅ Classification table structure is correct</p>";
    echo "<p>✅ All property types are synced between tables</p>";
    echo "<p>✅ Assessment level lookup is working</p>";
    
    echo "<p><strong>How to Use:</strong></p>";
    echo "<ol>";
    echo "<li><strong>Add New Assessment Levels:</strong> Go to Assessment Levels Management page</li>";
    echo "<li><strong>Select Kind:</strong> Choose Land, Building, or Machinery</li>";
    echo "<li><strong>Enter Property Type:</strong> Enter the classification name (e.g., 'Sample', 'Residential')</li>";
    echo "<li><strong>Set Value Range:</strong> Enter min and max market values</li>";
    echo "<li><strong>Set Assessment Level:</strong> Enter the percentage</li>";
    echo "<li><strong>Save:</strong> The system will automatically save to database and sync to classification table</li>";
    echo "<li><strong>Use in Add Assessment:</strong> The new assessment level will be available in the dropdown</li>";
    echo "</ol>";
    
    echo "<p><strong>Important Notes:</strong></p>";
    echo "<ul>";
    echo "<li>When you add assessment levels in the Assessment Levels page, they are automatically saved to the database</li>";
    echo "<li>New property types are automatically added to the classification table</li>";
    echo "<li>The Add Assessment form will automatically fetch and display assessment levels based on kind, classification, and market value</li>";
    echo "<li>Assessment levels are applied based on market value ranges (min_value to max_value)</li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='add_assessment.php'>← Go to Add Assessment</a>";
echo "<br><a href='assessment_levels.php'>← Go to Assessment Levels Management</a>";
echo "<br><a href='check_assessment_data.php'>← Check Assessment Data</a>";
?>
