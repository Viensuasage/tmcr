<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Fixing Land Assessment Levels</h2>";

try {
    // Check if kind column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM assessment_levels LIKE 'kind'");
    $kind_exists = $stmt->rowCount() > 0;
    
    if (!$kind_exists) {
        echo "<p>🔧 Adding 'kind' column to assessment_levels table...</p>";
        $pdo->exec("ALTER TABLE assessment_levels ADD COLUMN kind VARCHAR(50) AFTER id");
        echo "<p>✅ 'kind' column added successfully</p>";
    } else {
        echo "<p>ℹ️ 'kind' column already exists</p>";
    }
    
    // Clear existing Land assessment levels to avoid duplicates
    echo "<p>🔧 Clearing existing Land assessment levels...</p>";
    $pdo->exec("DELETE FROM assessment_levels WHERE kind = 'Land' OR property_type IN ('residential', 'agricultural', 'commercial/industrial', 'industrial')");
    echo "<p>✅ Cleared existing Land assessment levels</p>";
    
    // Add proper Land assessment levels
    echo "<p>🔧 Adding Land assessment levels...</p>";
    
    $land_levels = [
        // Residential Land
        ['Land', 'Residential', 0, 175000, 0.00, 2024],
        ['Land', 'Residential', 175001, 300000, 0.10, 2024],
        ['Land', 'Residential', 300001, 500000, 0.20, 2024],
        ['Land', 'Residential', 500001, 750000, 0.25, 2024],
        ['Land', 'Residential', 750001, 1000000, 0.30, 2024],
        ['Land', 'Residential', 1000001, 2000000, 0.35, 2024],
        ['Land', 'Residential', 2000001, 5000000, 0.40, 2024],
        ['Land', 'Residential', 5000001, 10000000, 0.50, 2024],
        ['Land', 'Residential', 10000001, 999999999, 0.60, 2024],
        
        // Agricultural Land
        ['Land', 'Agricultural', 0, 300000, 0.25, 2024],
        ['Land', 'Agricultural', 300001, 500000, 0.30, 2024],
        ['Land', 'Agricultural', 500001, 750000, 0.35, 2024],
        ['Land', 'Agricultural', 750001, 1000000, 0.40, 2024],
        ['Land', 'Agricultural', 1000001, 2000000, 0.45, 2024],
        ['Land', 'Agricultural', 2000001, 999999999, 0.50, 2024],
        
        // Commercial/Industrial Land
        ['Land', 'Commercial/Industrial', 0, 300000, 0.30, 2024],
        ['Land', 'Commercial/Industrial', 300001, 500000, 0.35, 2024],
        ['Land', 'Commercial/Industrial', 500001, 750000, 0.40, 2024],
        ['Land', 'Commercial/Industrial', 750001, 1000000, 0.50, 2024],
        ['Land', 'Commercial/Industrial', 1000001, 2000000, 0.60, 2024],
        ['Land', 'Commercial/Industrial', 2000001, 5000000, 0.70, 2024],
        ['Land', 'Commercial/Industrial', 5000001, 10000000, 0.75, 2024],
        ['Land', 'Commercial/Industrial', 10000001, 999999999, 0.80, 2024],
        
        // Industrial Land (specific)
        ['Land', 'Industrial', 0, 300000, 0.30, 2024],
        ['Land', 'Industrial', 300001, 500000, 0.35, 2024],
        ['Land', 'Industrial', 500001, 750000, 0.40, 2024],
        ['Land', 'Industrial', 750001, 1000000, 0.50, 2024],
        ['Land', 'Industrial', 1000001, 2000000, 0.60, 2024],
        ['Land', 'Industrial', 2000001, 5000000, 0.70, 2024],
        ['Land', 'Industrial', 5000001, 10000000, 0.75, 2024],
        ['Land', 'Industrial', 10000001, 999999999, 0.80, 2024]
    ];
    
    $stmt = $pdo->prepare("INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year) VALUES (?, ?, ?, ?, ?, ?)");
    
    foreach ($land_levels as $level) {
        $stmt->execute($level);
    }
    
    echo "<p>✅ Added " . count($land_levels) . " Land assessment levels</p>";
    
    // Show current Land assessment levels
    echo "<h3>Current Land Assessment Levels:</h3>";
    $stmt = $pdo->query("SELECT kind, property_type, min_value, max_value, assessment_level, effectivity_year FROM assessment_levels WHERE kind = 'Land' ORDER BY property_type, min_value");
    $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Kind</th><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level (%)</th><th>Year</th></tr>";
    foreach ($levels as $level) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($level['kind']) . "</td>";
        echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
        echo "<td>₱" . number_format($level['min_value']) . "</td>";
        echo "<td>₱" . number_format($level['max_value']) . "</td>";
        echo "<td>" . ($level['assessment_level'] * 100) . "%</td>";
        echo "<td>" . $level['effectivity_year'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test specific lookup for Industrial Land with unit value 3000
    echo "<h3>Test Lookup:</h3>";
    echo "<p>Testing: Kind=Land, Property Class=Industrial, Unit Value=3000</p>";
    
    $test_stmt = $pdo->prepare("
        SELECT assessment_level 
        FROM assessment_levels 
        WHERE LOWER(kind) = 'land' 
        AND LOWER(property_type) = 'industrial' 
        AND 3000 BETWEEN min_value AND max_value 
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    
    $test_stmt->execute();
    $test_result = $test_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($test_result) {
        echo "<p style='color: green; font-weight: bold;'>✅ SUCCESS! Found assessment level: " . ($test_result['assessment_level'] * 100) . "%</p>";
        echo "<p>This means the lookup should work for Industrial Land with unit value 3000.</p>";
    } else {
        echo "<p style='color: red;'>❌ No match found for Industrial Land with unit value 3000</p>";
    }
    
    echo "<hr>";
    echo "<h3>Next Steps:</h3>";
    echo "<p><a href='add_assessment.php' class='btn btn-primary'>Go to Add Assessment</a></p>";
    echo "<p><a href='dashboard.php' class='btn btn-info'>Back to Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fix Land Assessment Levels</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <!-- Content will be inserted here by PHP -->
    </div>
</body>
</html>
