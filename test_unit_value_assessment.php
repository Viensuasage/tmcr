<?php
session_start();
require 'db_connect.php';

echo "<h2>Test Assessment Level with Unit Values</h2>";
echo "<p>This page demonstrates how assessment levels are automatically shown based on unit values (not market values).</p>";

try {
    // Show all assessment levels with their ranges
    echo "<h3>All Assessment Levels with Unit Value Ranges:</h3>";
    $stmt = $pdo->query("SELECT kind, property_type, min_value, max_value, assessment_level, effectivity_year FROM assessment_levels ORDER BY kind, property_type, min_value");
    $all_levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($all_levels)) {
        echo "<p style='color: red;'>❌ No assessment levels found!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Kind</th><th>Property Type</th><th>Min Unit Value</th><th>Max Unit Value</th><th>Assessment Level</th><th>Year</th></tr>";
        foreach ($all_levels as $level) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($level['kind']) . "</td>";
            echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
            echo "<td>P" . number_format($level['min_value'], 2) . "</td>";
            echo "<td>P" . number_format($level['max_value'], 2) . "</td>";
            echo "<td>" . $level['assessment_level'] . "%</td>";
            echo "<td>" . $level['effectivity_year'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<hr>";
    
    // Test different unit values
    echo "<h3>Test Different Unit Values:</h3>";
    
    $test_cases = [
        ['Building', 'Agricultural', 1000, 'Should show 25% (0-3000 range)'],
        ['Building', 'Agricultural', 4000, 'Should show 30% (3000-5000 range)'],
        ['Building', 'Agricultural', 6000, 'Should show 35% (5000-7500 range)'],
        ['Building', 'Agricultural', 8000, 'Should show 40% (7500-10000 range)'],
        ['Building', 'Agricultural', 15000, 'Should show 46% (10000-20000 range)'],
        ['Building', 'Agricultural', 25000, 'Should show 50% (20000+ range)'],
        ['Land', 'Residential', 5000, 'Should show 9% (any value)'],
        ['Machinery', 'Residential', 10000, 'Should show 80% (any value)']
    ];
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Kind</th><th>Property Type</th><th>Unit Value</th><th>Expected Result</th><th>Actual Result</th></tr>";
    
    foreach ($test_cases as $test) {
        $kind = $test[0];
        $property_type = $test[1];
        $unit_value = $test[2];
        $expected = $test[3];
        
        // Test the lookup
        $stmt = $pdo->prepare("
            SELECT assessment_level 
            FROM assessment_levels 
            WHERE kind = ? 
            AND property_type = ? 
            AND ? BETWEEN min_value AND max_value 
            ORDER BY assessment_level DESC 
            LIMIT 1
        ");
        $stmt->execute([$kind, $property_type, $unit_value]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<tr>";
        echo "<td>" . htmlspecialchars($kind) . "</td>";
        echo "<td>" . htmlspecialchars($property_type) . "</td>";
        echo "<td>P" . number_format($unit_value, 2) . "</td>";
        echo "<td>" . htmlspecialchars($expected) . "</td>";
        if ($result) {
            echo "<td style='color: green;'>✅ " . $result['assessment_level'] . "%</td>";
        } else {
            echo "<td style='color: red;'>❌ No result found</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    
    // Interactive test form
    echo "<h3>Interactive Test:</h3>";
    echo "<p>Enter values below to test the assessment level lookup based on unit value:</p>";
    
    echo "<form method='post' action=''>";
    echo "<table>";
    echo "<tr><td>Kind:</td><td>";
    echo "<select name='test_kind' required>";
    echo "<option value=''>Select Kind</option>";
    echo "<option value='Land'>Land</option>";
    echo "<option value='Building'>Building</option>";
    echo "<option value='Machinery'>Machinery</option>";
    echo "</select>";
    echo "</td></tr>";
    
    echo "<tr><td>Property Type:</td><td>";
    echo "<select name='test_property_type' required>";
    echo "<option value=''>Select Property Type</option>";
    echo "<option value='Residential'>Residential</option>";
    echo "<option value='Agricultural'>Agricultural</option>";
    echo "<option value='Commercial'>Commercial</option>";
    echo "<option value='Industrial'>Industrial</option>";
    echo "</select>";
    echo "</td></tr>";
    
    echo "<tr><td>Unit Value:</td><td>";
    echo "<input type='number' name='test_unit_value' placeholder='Enter unit value' required>";
    echo "</td></tr>";
    
    echo "<tr><td colspan='2'>";
    echo "<input type='submit' value='Test Assessment Level' class='btn btn-primary'>";
    echo "</td></tr>";
    echo "</table>";
    echo "</form>";
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['test_kind'])) {
        $test_kind = $_POST['test_kind'];
        $test_property_type = $_POST['test_property_type'];
        $test_unit_value = floatval($_POST['test_unit_value']);
        
        echo "<h4>Test Result:</h4>";
        
        $stmt = $pdo->prepare("
            SELECT assessment_level, min_value, max_value
            FROM assessment_levels 
            WHERE kind = ? 
            AND property_type = ? 
            AND ? BETWEEN min_value AND max_value 
            ORDER BY assessment_level DESC 
            LIMIT 1
        ");
        $stmt->execute([$test_kind, $test_property_type, $test_unit_value]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo "<p style='color: green;'>✅ <strong>Assessment Level Found:</strong> " . $result['assessment_level'] . "%</p>";
            echo "<p><strong>Unit Value Range:</strong> P" . number_format($result['min_value'], 2) . " - P" . number_format($result['max_value'], 2) . "</p>";
            echo "<p><strong>Unit Value:</strong> P" . number_format($test_unit_value, 2) . "</p>";
        } else {
            echo "<p style='color: red;'>❌ <strong>No Assessment Level Found</strong></p>";
            echo "<p>Unit Value: P" . number_format($test_unit_value, 2) . "</p>";
            
            // Show available ranges for this combination
            $stmt2 = $pdo->prepare("
                SELECT min_value, max_value, assessment_level
                FROM assessment_levels 
                WHERE kind = ? AND property_type = ?
                ORDER BY min_value
            ");
            $stmt2->execute([$test_kind, $test_property_type]);
            $ranges = $stmt2->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($ranges)) {
                echo "<p><strong>Available unit value ranges for $test_kind + $test_property_type:</strong></p>";
                echo "<ul>";
                foreach ($ranges as $range) {
                    echo "<li>P" . number_format($range['min_value'], 2) . " - P" . number_format($range['max_value'], 2) . " = " . $range['assessment_level'] . "%</li>";
                }
                echo "</ul>";
            } else {
                echo "<p><strong>No assessment levels found for $test_kind + $test_property_type</strong></p>";
            }
        }
    }
    
    echo "<hr>";
    echo "<h3>How It Works:</h3>";
    echo "<ol>";
    echo "<li><strong>User enters Unit Value:</strong> Directly in the Unit Value field</li>";
    echo "<li><strong>Range Lookup:</strong> System finds assessment level where Unit Value is BETWEEN min_value AND max_value</li>";
    echo "<li><strong>Assessment Level Display:</strong> The matching assessment level percentage is automatically shown</li>";
    echo "<li><strong>Market Value Calculation:</strong> Area × Unit Value = Market Value</li>";
    echo "<li><strong>Assessment Value Calculation:</strong> Market Value × (Assessment Level / 100)</li>";
    echo "</ol>";
    
    echo "<p><strong>Example:</strong></p>";
    echo "<ul>";
    echo "<li>If you enter Unit Value: 3000</li>";
    echo "<li>For Building + Agricultural, this falls in range 0 - 3000</li>";
    echo "<li>Assessment Level: 25%</li>";
    echo "<li>If Area = 200, then Market Value = 200 × 3000 = 600,000</li>";
    echo "<li>Assessment Value = 600,000 × 25% = 150,000</li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='add_assessment.php'>← Go to Add Assessment</a>";
echo "<br><a href='assessment_levels.php'>← Go to Assessment Levels Management</a>";
?>
