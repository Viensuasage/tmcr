<?php
session_start();
require 'db_connect.php';

echo "<h2>Assessment Level System Guide</h2>";
echo "<p><strong>How Assessment Levels Work with Min/Max Value Ranges</strong></p>";

echo "<h3>📋 How It Works:</h3>";
echo "<ol>";
echo "<li><strong>Market Value Calculation:</strong> Area × Unit Value = Market Value</li>";
echo "<li><strong>Range Lookup:</strong> System finds assessment level where Market Value is BETWEEN min_value AND max_value</li>";
echo "<li><strong>Assessment Level Display:</strong> The matching assessment level percentage is automatically shown</li>";
echo "<li><strong>Assessment Value Calculation:</strong> Adjusted Market Value × (Assessment Level / 100)</li>";
echo "</ol>";

echo "<h3>🏗️ Example with Building + Agricultural:</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Market Value Range</th><th>Assessment Level</th><th>Example Calculation</th></tr>";
echo "<tr><td>P0 - P300,000</td><td>25%</td><td>Area: 60, Unit Value: 5000 → Market Value: 300,000 → Assessment Level: 25%</td></tr>";
echo "<tr><td>P300,000 - P500,000</td><td>30%</td><td>Area: 100, Unit Value: 5000 → Market Value: 500,000 → Assessment Level: 30%</td></tr>";
echo "<tr><td>P500,000 - P750,000</td><td>35%</td><td>Area: 150, Unit Value: 5000 → Market Value: 750,000 → Assessment Level: 35%</td></tr>";
echo "<tr><td>P750,000 - P1,000,000</td><td>40%</td><td>Area: 200, Unit Value: 5000 → Market Value: 1,000,000 → Assessment Level: 40%</td></tr>";
echo "<tr><td>P1,000,000 - P2,000,000</td><td>46%</td><td>Area: 400, Unit Value: 5000 → Market Value: 2,000,000 → Assessment Level: 46%</td></tr>";
echo "<tr><td>P2,000,000+</td><td>50%</td><td>Area: 500, Unit Value: 5000 → Market Value: 2,500,000 → Assessment Level: 50%</td></tr>";
echo "</table>";

echo "<h3>🎯 Step-by-Step Process:</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<p><strong>Step 1:</strong> User enters Area and Unit Value</p>";
echo "<p><strong>Step 2:</strong> System calculates Market Value = Area × Unit Value</p>";
echo "<p><strong>Step 3:</strong> System looks up assessment level in database:</p>";
echo "<pre style='background: white; padding: 10px; border-radius: 3px;'>";
echo "SELECT assessment_level 
FROM assessment_levels 
WHERE kind = 'Building' 
AND property_type = 'Agricultural' 
AND market_value BETWEEN min_value AND max_value";
echo "</pre>";
echo "<p><strong>Step 4:</strong> System displays the matching assessment level percentage</p>";
echo "<p><strong>Step 5:</strong> System calculates Assessment Value = Market Value × (Assessment Level / 100)</p>";
echo "</div>";

echo "<h3>✅ What You Need to Do:</h3>";
echo "<ol>";
echo "<li><strong>Add Assessment Levels:</strong> Go to Assessment Levels Management page</li>";
echo "<li><strong>Set Ranges:</strong> Enter min_value and max_value for each assessment level</li>";
echo "<li><strong>Set Percentage:</strong> Enter the assessment level percentage</li>";
echo "<li><strong>Save:</strong> The system automatically saves to database</li>";
echo "<li><strong>Use:</strong> In Add Assessment, the system will automatically show the correct assessment level</li>";
echo "</ol>";

echo "<h3>🔧 Current Assessment Levels in Database:</h3>";

try {
    $stmt = $pdo->query("
        SELECT kind, property_type, 
               MIN(min_value) as min_range, 
               MAX(max_value) as max_range, 
               COUNT(*) as range_count
        FROM assessment_levels 
        GROUP BY kind, property_type 
        ORDER BY kind, property_type
    ");
    $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($summary)) {
        echo "<p style='color: red;'>❌ No assessment levels found in database!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Kind</th><th>Property Type</th><th>Value Range</th><th>Range Count</th></tr>";
        foreach ($summary as $row) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['kind']) . "</td>";
            echo "<td>" . htmlspecialchars($row['property_type']) . "</td>";
            echo "<td>P" . number_format($row['min_range'], 2) . " - P" . number_format($row['max_range'], 2) . "</td>";
            echo "<td>" . $row['range_count'] . " ranges</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<h3>🚀 Quick Test:</h3>";
echo "<p>Try this in Add Assessment:</p>";
echo "<ul>";
echo "<li><strong>Kind:</strong> Building</li>";
echo "<li><strong>Class:</strong> Agricultural</li>";
echo "<li><strong>Area:</strong> 200</li>";
echo "<li><strong>Unit Value:</strong> 5000</li>";
echo "<li><strong>Result:</strong> Market Value = 1,000,000 → Assessment Level = 40%</li>";
echo "</ul>";

echo "<hr>";
echo "<p><strong>📝 Summary:</strong></p>";
echo "<p>The assessment level system automatically shows the correct percentage based on:</p>";
echo "<ul>";
echo "<li>✅ <strong>Kind</strong> (Land, Building, Machinery)</li>";
echo "<li>✅ <strong>Property Type/Classification</strong> (Residential, Agricultural, Commercial, etc.)</li>";
echo "<li>✅ <strong>Market Value Range</strong> (min_value to max_value)</li>";
echo "</ul>";
echo "<p>When you add assessment levels in the Assessment Levels Management page, they are automatically saved to the database and will be available in the Add Assessment form.</p>";

echo "<br><a href='add_assessment.php'>← Go to Add Assessment</a>";
echo "<br><a href='assessment_levels.php'>← Go to Assessment Levels Management</a>";
echo "<br><a href='test_assessment_ranges.php'>← Test Assessment Ranges</a>";
?>
