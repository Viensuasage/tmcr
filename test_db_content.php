<?php
session_start();
require 'db_connect.php';

echo "<h2>Database Content Check</h2>";

// Check assessment_levels for Building
echo "<h3>Building Assessment Levels:</h3>";
try {
    $stmt = $pdo->prepare("SELECT property_type, min_value, max_value, assessment_level FROM assessment_levels WHERE LOWER(kind) = LOWER('Building') ORDER BY property_type, min_value");
    $stmt->execute();
    $building_levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($building_levels)) {
        echo "<p style='color: red;'>No Building assessment levels found!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th></tr>";
        foreach ($building_levels as $level) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
            echo "<td>P" . number_format($level['min_value'], 2) . "</td>";
            echo "<td>P" . number_format($level['max_value'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($level['assessment_level']) . "%</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";

// Check if "Sample" exists in assessment_levels
echo "<h3>Checking for 'Sample' in Assessment Levels:</h3>";
try {
    $stmt = $pdo->prepare("SELECT * FROM assessment_levels WHERE LOWER(property_type) = LOWER('Sample')");
    $stmt->execute();
    $sample_levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($sample_levels)) {
        echo "<p style='color: red;'>❌ 'Sample' not found in assessment_levels table!</p>";
    } else {
        echo "<p style='color: green;'>✅ Found 'Sample' in assessment_levels:</p>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Kind</th><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th></tr>";
        foreach ($sample_levels as $level) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($level['kind']) . "</td>";
            echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
            echo "<td>P" . number_format($level['min_value'], 2) . "</td>";
            echo "<td>P" . number_format($level['max_value'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($level['assessment_level']) . "%</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";

// Test the exact lookup that should work
echo "<h3>Testing Assessment Level Lookup:</h3>";
echo "<p>Testing: Building + Sample + Market Value 100,000</p>";

try {
    $stmt = $pdo->prepare("
        SELECT assessment_level 
        FROM assessment_levels 
        WHERE LOWER(kind) = LOWER('Building') 
        AND LOWER(property_type) = LOWER('Sample') 
        AND 100000 BETWEEN min_value AND max_value 
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'>✅ Found assessment level: " . $result['assessment_level'] . "%</p>";
    } else {
        echo "<p style='color: red;'>❌ No assessment level found!</p>";
        
        // Show what's available for Building
        $stmt2 = $pdo->prepare("SELECT property_type, min_value, max_value, assessment_level FROM assessment_levels WHERE LOWER(kind) = LOWER('Building') ORDER BY property_type, min_value");
        $stmt2->execute();
        $building_levels = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p>Available Building property types:</p>";
        echo "<ul>";
        foreach ($building_levels as $level) {
            echo "<li>" . htmlspecialchars($level['property_type']) . ": P" . number_format($level['min_value'], 2) . " - P" . number_format($level['max_value'], 2) . " (" . $level['assessment_level'] . "%)</li>";
        }
        echo "</ul>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='add_assessment.php'>← Back to Add Assessment</a>";
?>
