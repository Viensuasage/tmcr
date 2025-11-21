<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Fixing Assessment Levels Table</h2>";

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
    
    // Update existing records with appropriate kind values
    echo "<p>🔧 Updating existing assessment level records with kind information...</p>";
    
    // Update residential records
    $pdo->exec("UPDATE assessment_levels SET kind = 'Land' WHERE property_type = 'residential'");
    echo "<p>✅ Updated residential records with kind = 'Land'</p>";
    
    // Update agricultural records
    $pdo->exec("UPDATE assessment_levels SET kind = 'Land' WHERE property_type = 'agricultural'");
    echo "<p>✅ Updated agricultural records with kind = 'Land'</p>";
    
    // Update commercial/industrial records
    $pdo->exec("UPDATE assessment_levels SET kind = 'Land' WHERE property_type = 'commercial/industrial'");
    echo "<p>✅ Updated commercial/industrial records with kind = 'Land'</p>";
    
    // Add specific Industrial property type for Land
    echo "<p>🔧 Adding Industrial property type for Land...</p>";
    $industrial_land_levels = [
        ['Land', 'Industrial', 0, 300000, 0.30, 2024],
        ['Land', 'Industrial', 300001, 500000, 0.35, 2024],
        ['Land', 'Industrial', 500001, 750000, 0.40, 2024],
        ['Land', 'Industrial', 750001, 1000000, 0.50, 2024],
        ['Land', 'Industrial', 1000001, 2000000, 0.60, 2024],
        ['Land', 'Industrial', 2000001, 5000000, 0.70, 2024],
        ['Land', 'Industrial', 5000001, 10000000, 0.75, 2024],
        ['Land', 'Industrial', 10000001, 999999999, 0.80, 2024]
    ];
    
    foreach ($industrial_land_levels as $level) {
        $stmt->execute($level);
    }
    echo "<p>✅ Added " . count($industrial_land_levels) . " Industrial Land assessment levels</p>";
    
    // Also add Building assessment levels
    echo "<p>🔧 Adding Building assessment levels...</p>";
    
    $building_levels = [
        ['Building', 'Residential', 0, 175000, 0, 2024],
        ['Building', 'Residential', 176000, 300000, 10, 2024],
        ['Building', 'Residential', 300000, 500000, 20, 2024],
        ['Building', 'Residential', 500000, 750000, 25, 2024],
        ['Building', 'Residential', 750000, 1000000, 30, 2024],
        ['Building', 'Residential', 1000000, 2000000, 35, 2024],
        ['Building', 'Residential', 2000000, 5000000, 40, 2024],
        ['Building', 'Residential', 5000000, 10000000, 50, 2024],
        ['Building', 'Residential', 10000000, 999999999, 60, 2024],
        
        ['Building', 'Agricultural', 0, 300000, 25, 2024],
        ['Building', 'Agricultural', 300000, 500000, 30, 2024],
        ['Building', 'Agricultural', 500000, 750000, 35, 2024],
        ['Building', 'Agricultural', 750000, 1000000, 40, 2024],
        ['Building', 'Agricultural', 1000000, 2000000, 45, 2024],
        ['Building', 'Agricultural', 2000000, 999999999, 50, 2024],
        
        ['Building', 'Commercial/Industrial', 0, 300000, 30, 2024],
        ['Building', 'Commercial/Industrial', 300000, 500000, 35, 2024],
        ['Building', 'Commercial/Industrial', 500000, 750000, 40, 2024],
        ['Building', 'Commercial/Industrial', 750000, 1000000, 50, 2024],
        ['Building', 'Commercial/Industrial', 1000000, 2000000, 60, 2024],
        ['Building', 'Commercial/Industrial', 2000000, 5000000, 70, 2024],
        ['Building', 'Commercial/Industrial', 5000000, 10000000, 75, 2024],
        ['Building', 'Commercial/Industrial', 10000000, 999999999, 80, 2024]
    ];
    
    $stmt = $pdo->prepare("INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year) VALUES (?, ?, ?, ?, ?, ?)");
    
    foreach ($building_levels as $level) {
        $stmt->execute($level);
    }
    
    echo "<p>✅ Added " . count($building_levels) . " Building assessment levels</p>";
    
    // Add Machinery assessment levels (always 80%)
    echo "<p>🔧 Adding Machinery assessment levels...</p>";
    
    $machinery_levels = [
        ['Machinery', 'Agricultural Machinery', 0, 999999999, 80, 2024],
        ['Machinery', 'Industrial Machinery', 0, 999999999, 80, 2024],
        ['Machinery', 'Construction Equipment', 0, 999999999, 80, 2024]
    ];
    
    foreach ($machinery_levels as $level) {
        $stmt->execute($level);
    }
    
    echo "<p>✅ Added " . count($machinery_levels) . " Machinery assessment levels</p>";
    
    // Show current data
    echo "<h3>Current Assessment Levels:</h3>";
    $stmt = $pdo->query("SELECT kind, property_type, min_value, max_value, assessment_level, effectivity_year FROM assessment_levels ORDER BY kind, property_type, min_value");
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
    
    echo "<hr>";
    echo "<h3>Test the Fix:</h3>";
    echo "<p><a href='add_assessment.php' class='btn btn-primary'>Go to Add Assessment</a></p>";
    echo "<p><a href='debug_assessment_levels.php' class='btn btn-secondary'>Run Debug Script</a></p>";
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
    <title>Fix Assessment Levels</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <!-- Content will be inserted here by PHP -->
    </div>
</body>
</html>
