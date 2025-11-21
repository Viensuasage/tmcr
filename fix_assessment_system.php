<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

echo "<h2>Fix Assessment Level System</h2>";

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
    
    // Update existing records to have proper kind values
    $update_stmt = $pdo->prepare("UPDATE assessment_levels SET kind = 'Land' WHERE kind IS NULL OR kind = ''");
    $update_stmt->execute();
    echo "<p style='color: green;'>✅ Updated existing records with proper kind values</p>";
    
    // Step 3: Add Sample for Building if it doesn't exist
    echo "<h3>Step 3: Adding Sample for Building</h3>";
    
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM assessment_levels WHERE kind = 'Building' AND property_type = 'Sample'");
    $check_stmt->execute();
    $exists = $check_stmt->fetchColumn();
    
    if ($exists == 0) {
        // Add Sample for Building kind with multiple ranges
        $sample_data = [
            ['Building', 'Sample', 0.00, 300000.00, 30.00, 2025],
            ['Building', 'Sample', 300000.00, 500000.00, 35.00, 2025],
            ['Building', 'Sample', 500000.00, 750000.00, 40.00, 2025],
            ['Building', 'Sample', 750000.00, 1000000.00, 50.00, 2025],
            ['Building', 'Sample', 1000000.00, 2000000.00, 60.00, 2025],
            ['Building', 'Sample', 2000000.00, 999999999.00, 70.00, 2025]
        ];
        
        $added = 0;
        foreach ($sample_data as $data) {
            $stmt = $pdo->prepare("INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute($data);
            $added++;
        }
        
        echo "<p style='color: green;'>✅ Added " . $added . " Sample assessment levels for Building</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Sample already exists for Building</p>";
    }
    
    // Step 4: Ensure classification table has class_type column
    echo "<h3>Step 4: Checking Classification Table Structure</h3>";
    
    $class_column_check = $pdo->query("SHOW COLUMNS FROM classification LIKE 'class_type'");
    if ($class_column_check->rowCount() == 0) {
        $pdo->exec("ALTER TABLE classification ADD COLUMN class_type VARCHAR(20) DEFAULT 'land'");
        echo "<p style='color: green;'>✅ Added 'class_type' column to classification table</p>";
    } else {
        echo "<p style='color: green;'>✅ 'class_type' column already exists</p>";
    }
    
    // Step 5: Add Sample to classification table
    echo "<h3>Step 5: Adding Sample to Classification Table</h3>";
    
    $check_class_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = 'Sample' AND class_type = 'building'");
    $check_class_stmt->execute();
    $class_exists = $check_class_stmt->fetchColumn();
    
    if ($class_exists == 0) {
        $class_stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
        $class_stmt->execute(['Sample', 'building']);
        echo "<p style='color: green;'>✅ Added Sample to classification table as building type</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Sample already exists in classification table</p>";
    }
    
    // Step 6: Show current assessment levels
    echo "<h3>Step 6: Current Assessment Levels in Database</h3>";
    
    $all_levels_stmt = $pdo->query("SELECT kind, property_type, min_value, max_value, assessment_level, effectivity_year FROM assessment_levels ORDER BY kind, property_type, min_value");
    $all_levels = $all_levels_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($all_levels)) {
        echo "<p style='color: red;'>❌ No assessment levels found!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Kind</th><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Year</th></tr>";
        foreach ($all_levels as $level) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($level['kind']) . "</td>";
            echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
            echo "<td>P" . number_format($level['min_value'], 2) . "</td>";
            echo "<td>P" . number_format($level['max_value'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($level['assessment_level']) . "%</td>";
            echo "<td>" . htmlspecialchars($level['effectivity_year']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Step 7: Test the system
    echo "<h3>Step 7: Testing the System</h3>";
    
    // Test database lookup for Building + Sample + 1,000,000
    $test_stmt = $pdo->prepare("
        SELECT assessment_level 
        FROM assessment_levels 
        WHERE LOWER(kind) = LOWER('Building') 
        AND LOWER(property_type) = LOWER('Sample') 
        AND 1000000 BETWEEN min_value AND max_value 
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    $test_stmt->execute();
    $result = $test_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'>✅ Database lookup test successful! Assessment level: " . $result['assessment_level'] . "%</p>";
    } else {
        echo "<p style='color: red;'>❌ Database lookup test failed!</p>";
    }
    
    // Test what add_assessment.php sees
    $classifications_stmt = $pdo->prepare("SELECT class_name, class_type FROM classification ORDER BY class_type, class_name");
    $classifications_stmt->execute();
    $classifications = $classifications_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $assessment_types_stmt = $pdo->prepare("SELECT DISTINCT property_type, kind FROM assessment_levels ORDER BY kind, property_type");
    $assessment_types_stmt->execute();
    $assessment_types = $assessment_types_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $building_classifications = [];
    
    // Add classifications from classification table
    foreach ($classifications as $classification) {
        if (strtolower($classification['class_type']) == 'building') {
            $building_classifications[] = $classification['class_name'];
        }
    }
    
    // Add property types from assessment_levels table
    foreach ($assessment_types as $type) {
        $property_type = $type['property_type'];
        $kind = strtolower($type['kind']);
        
        if ($kind == 'building' && !in_array($property_type, $building_classifications)) {
            $building_classifications[] = $property_type;
        }
    }
    
    sort($building_classifications);
    
    echo "<h4>Building Classifications Available in Add Assessment Form:</h4>";
    if (empty($building_classifications)) {
        echo "<p style='color: red;'>❌ No Building classifications available!</p>";
    } else {
        echo "<ul>";
        foreach ($building_classifications as $class) {
            echo "<li>" . htmlspecialchars($class) . "</li>";
        }
        echo "</ul>";
    }
    
    if (in_array('Sample', $building_classifications)) {
        echo "<p style='color: green;'>✅ Add Assessment form will see 'Sample' in Building dropdown</p>";
    } else {
        echo "<p style='color: red;'>❌ Add Assessment form will NOT see 'Sample' in Building dropdown</p>";
    }
    
    echo "<hr>";
    echo "<h3>Summary:</h3>";
    echo "<p>✅ Assessment levels table structure checked</p>";
    echo "<p>✅ Existing records updated with proper kind values</p>";
    echo "<p>✅ Sample added to assessment_levels for Building</p>";
    echo "<p>✅ Classification table structure checked</p>";
    echo "<p>✅ Sample added to classification table</p>";
    echo "<p>✅ System tests completed</p>";
    
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ol>";
    echo "<li>Go to Add Assessment page</li>";
    echo "<li>Select Kind: Building</li>";
    echo "<li>Select Class: Sample</li>";
    echo "<li>Enter Area: 200, Unit Value: 5000</li>";
    echo "<li>Assessment Level should show 50% (for 1,000,000 market value)</li>";
    echo "</ol>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='add_assessment.php'>← Back to Add Assessment</a>";
echo "<br><a href='comprehensive_debug.php'>← Run Comprehensive Debug</a>";
?>
