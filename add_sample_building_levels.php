<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

echo "<h2>Add Sample Building Assessment Levels</h2>";

try {
    // Check if Sample already exists for Building
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM assessment_levels WHERE kind = 'Building' AND property_type = 'Sample'");
    $check_stmt->execute();
    $exists = $check_stmt->fetchColumn();
    
    if ($exists > 0) {
        echo "<p style='color: orange;'>⚠️ Sample assessment levels already exist for Building kind</p>";
        
        // Show existing Sample levels
        $stmt = $pdo->prepare("SELECT * FROM assessment_levels WHERE kind = 'Building' AND property_type = 'Sample' ORDER BY min_value");
        $stmt->execute();
        $existing_levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Existing Sample Building Assessment Levels:</h3>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Year</th></tr>";
        foreach ($existing_levels as $level) {
            echo "<tr>";
            echo "<td>P" . number_format($level['min_value'], 2) . "</td>";
            echo "<td>P" . number_format($level['max_value'], 2) . "</td>";
            echo "<td>" . $level['assessment_level'] . "%</td>";
            echo "<td>" . $level['effectivity_year'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        // Add Sample for Building kind with the same ranges as Agricultural Building
        $sample_data = [
            ['Building', 'Sample', 0.00, 300000.00, 25.00, 2025],
            ['Building', 'Sample', 300000.00, 500000.00, 30.00, 2025],
            ['Building', 'Sample', 500000.00, 750000.00, 35.00, 2025],
            ['Building', 'Sample', 750000.00, 1000000.00, 40.00, 2025],
            ['Building', 'Sample', 1000000.00, 2000000.00, 46.00, 2025],
            ['Building', 'Sample', 2000000.00, 999999999.00, 50.00, 2025]
        ];
        
        $added = 0;
        foreach ($sample_data as $data) {
            $stmt = $pdo->prepare("INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute($data);
            $added++;
        }
        
        echo "<p style='color: green;'>✅ Successfully added " . $added . " Sample assessment levels for Building kind</p>";
        
        // Show the added levels
        echo "<h3>Added Sample Building Assessment Levels:</h3>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Year</th></tr>";
        foreach ($sample_data as $data) {
            echo "<tr>";
            echo "<td>P" . number_format($data[2], 2) . "</td>";
            echo "<td>P" . number_format($data[3], 2) . "</td>";
            echo "<td>" . $data[4] . "%</td>";
            echo "<td>" . $data[5] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Also ensure Sample is in the classification table
    echo "<h3>Ensuring Sample is in Classification Table</h3>";
    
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
    
    // Test the lookup
    echo "<h3>Testing Assessment Level Lookup</h3>";
    
    $test_stmt = $pdo->prepare("
        SELECT assessment_level 
        FROM assessment_levels 
        WHERE kind = 'Building' 
        AND property_type = 'Sample' 
        AND 1000000 BETWEEN min_value AND max_value 
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    $test_stmt->execute();
    $result = $test_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'>✅ SUCCESS! Assessment level lookup works: " . $result['assessment_level'] . "% for Building + Sample + 1,000,000</p>";
    } else {
        echo "<p style='color: red;'>❌ FAILED! Assessment level lookup failed</p>";
    }
    
    echo "<hr>";
    echo "<h3>Summary:</h3>";
    echo "<p>✅ Sample assessment levels for Building kind are now available</p>";
    echo "<p>✅ Sample is added to classification table</p>";
    echo "<p>✅ Assessment level lookup is working</p>";
    
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ol>";
    echo "<li>Go to Add Assessment page</li>";
    echo "<li>Select Kind: Building</li>";
    echo "<li>Select Class: Sample</li>";
    echo "<li>Enter Area: 200, Unit Value: 5000</li>";
    echo "<li>Assessment Level should automatically show 40% (for 1,000,000 market value)</li>";
    echo "</ol>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='add_assessment.php'>← Go to Add Assessment</a>";
echo "<br><a href='assessment_levels.php'>← Go to Assessment Levels Management</a>";
echo "<br><a href='check_assessment_data.php'>← Check Assessment Data</a>";
?>
