<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

echo "<h2>Adding Sample for Building Kind</h2>";

try {
    // Check if Sample already exists for Building
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM assessment_levels WHERE kind = 'Building' AND property_type = 'Sample'");
    $check_stmt->execute();
    $exists = $check_stmt->fetchColumn();
    
    if ($exists > 0) {
        echo "<p style='color: orange;'>⚠️ Sample already exists for Building kind!</p>";
    } else {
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
        
        echo "<p style='color: green;'>✅ Successfully added Sample for Building kind!</p>";
        echo "<p>Added " . $added . " assessment level ranges:</p>";
        echo "<ul>";
        foreach ($sample_data as $data) {
            echo "<li>P" . number_format($data[2], 2) . " - P" . number_format($data[3], 2) . " (" . $data[4] . "%)</li>";
        }
        echo "</ul>";
    }
    
    // Also add to classification table if it doesn't exist
    $check_class_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = 'Sample' AND class_type = 'building'");
    $check_class_stmt->execute();
    $class_exists = $check_class_stmt->fetchColumn();
    
    if ($class_exists == 0) {
        try {
            $class_stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
            $class_stmt->execute(['Sample', 'building']);
            echo "<p style='color: green;'>✅ Added Sample to classification table as building type</p>";
        } catch (PDOException $e) {
            echo "<p style='color: orange;'>⚠️ Could not add to classification table: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ Sample already exists in classification table</p>";
    }
    
    // Test the lookup
    echo "<hr>";
    echo "<h3>Testing Assessment Level Lookup:</h3>";
    echo "<p>Testing: Building + Sample + Market Value 100,000</p>";
    
    $test_stmt = $pdo->prepare("
        SELECT assessment_level 
        FROM assessment_levels 
        WHERE LOWER(kind) = LOWER('Building') 
        AND LOWER(property_type) = LOWER('Sample') 
        AND 100000 BETWEEN min_value AND max_value 
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    $test_stmt->execute();
    $result = $test_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'>✅ Test successful! Assessment level: " . $result['assessment_level'] . "%</p>";
    } else {
        echo "<p style='color: red;'>❌ Test failed! No assessment level found.</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='add_assessment.php'>← Back to Add Assessment</a>";
echo "<br><a href='test_db_content.php'>← Check Database Content</a>";
?>
