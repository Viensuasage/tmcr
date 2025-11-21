<?php
session_start();
require 'db_connect.php';

echo "<h2>Test Assessment Level System</h2>";

// Test 1: Check if Sample exists for Building
echo "<h3>Test 1: Check Building + Sample Assessment Levels</h3>";
try {
    $stmt = $pdo->prepare("SELECT * FROM assessment_levels WHERE kind = 'Building' AND property_type = 'Sample' ORDER BY min_value");
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($results)) {
        echo "<p style='color: red;'>❌ No Building + Sample assessment levels found!</p>";
    } else {
        echo "<p style='color: green;'>✅ Found " . count($results) . " Building + Sample assessment levels:</p>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Year</th></tr>";
        foreach ($results as $row) {
            echo "<tr>";
            echo "<td>P" . number_format($row['min_value'], 2) . "</td>";
            echo "<td>P" . number_format($row['max_value'], 2) . "</td>";
            echo "<td>" . $row['assessment_level'] . "%</td>";
            echo "<td>" . $row['effectivity_year'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

// Test 2: Test lookup for 1,000,000 market value
echo "<h3>Test 2: Test Lookup for 1,000,000 Market Value</h3>";
try {
    $stmt = $pdo->prepare("
        SELECT assessment_level 
        FROM assessment_levels 
        WHERE kind = 'Building' 
        AND property_type = 'Sample' 
        AND 1000000 BETWEEN min_value AND max_value 
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'>✅ Found assessment level: " . $result['assessment_level'] . "% for Building + Sample + 1,000,000</p>";
    } else {
        echo "<p style='color: red;'>❌ No assessment level found for Building + Sample + 1,000,000</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

// Test 3: Check what classifications are available for Building
echo "<h3>Test 3: Available Building Classifications</h3>";
try {
    // Get from classification table
    $class_stmt = $pdo->prepare("SELECT class_name FROM classification WHERE class_type = 'building' ORDER BY class_name");
    $class_stmt->execute();
    $classifications = $class_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get from assessment_levels table
    $level_stmt = $pdo->prepare("SELECT DISTINCT property_type FROM assessment_levels WHERE kind = 'Building' ORDER BY property_type");
    $level_stmt->execute();
    $assessment_types = $level_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Combine both
    $all_building_types = array_unique(array_merge($classifications, $assessment_types));
    sort($all_building_types);
    
    echo "<p><strong>All Building Classifications Available:</strong></p>";
    if (empty($all_building_types)) {
        echo "<p style='color: red;'>❌ No Building classifications available!</p>";
    } else {
        echo "<ul>";
        foreach ($all_building_types as $type) {
            echo "<li>" . htmlspecialchars($type) . "</li>";
        }
        echo "</ul>";
    }
    
    if (in_array('Sample', $all_building_types)) {
        echo "<p style='color: green;'>✅ 'Sample' is available for Building</p>";
    } else {
        echo "<p style='color: red;'>❌ 'Sample' is NOT available for Building</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ol>";
echo "<li>If all tests pass, go to Add Assessment page</li>";
echo "<li>Select Kind: Building</li>";
echo "<li>Select Class: Sample</li>";
echo "<li>Enter Area: 200, Unit Value: 5000</li>";
echo "<li>Assessment Level should automatically show 50%</li>";
echo "</ol>";

echo "<br><a href='add_assessment.php'>← Go to Add Assessment</a>";
echo "<br><a href='fix_assessment_system.php'>← Run Fix Script</a>";
?>
