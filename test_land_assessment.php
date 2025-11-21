<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Testing Land Assessment Level Lookup</h2>";

try {
    // Test the exact lookup for Industrial Land with unit value 3000
    echo "<h3>Test 1: Industrial Land with Unit Value 3000</h3>";
    
    $test_stmt = $pdo->prepare("
        SELECT assessment_level, kind, property_type, min_value, max_value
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
        $assessment_level = floatval($test_result['assessment_level']);
        // Convert to percentage: if less than 1, multiply by 100; otherwise use as-is
        if ($assessment_level < 1) {
            $assessment_level = $assessment_level * 100;
        }
        
        echo "<p style='color: green; font-weight: bold;'>✅ SUCCESS! Found assessment level: " . $assessment_level . "%</p>";
        echo "<p>Details: Kind=" . $test_result['kind'] . ", Property Type=" . $test_result['property_type'] . ", Range: ₱" . number_format($test_result['min_value']) . " - ₱" . number_format($test_result['max_value']) . "</p>";
        echo "<p>Raw assessment_level from DB: " . $test_result['assessment_level'] . "</p>";
        echo "<p>Converted to percentage: " . $assessment_level . "%</p>";
    } else {
        echo "<p style='color: red;'>❌ No match found for Industrial Land with unit value 3000</p>";
    }
    
    echo "<hr>";
    
    // Test other Land property types
    echo "<h3>Test 2: All Land Property Types</h3>";
    
    $land_stmt = $pdo->prepare("SELECT property_type, assessment_level, min_value, max_value FROM assessment_levels WHERE LOWER(kind) = 'land' ORDER BY property_type");
    $land_stmt->execute();
    $land_levels = $land_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Property Type</th><th>Raw Assessment Level</th><th>Converted %</th><th>Min Value</th><th>Max Value</th></tr>";
    foreach ($land_levels as $level) {
        $assessment_level = floatval($level['assessment_level']);
        if ($assessment_level < 1) {
            $assessment_level = $assessment_level * 100;
        }
        
        echo "<tr>";
        echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
        echo "<td>" . $level['assessment_level'] . "</td>";
        echo "<td>" . $assessment_level . "%</td>";
        echo "<td>₱" . number_format($level['min_value']) . "</td>";
        echo "<td>₱" . number_format($level['max_value']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    
    // Test the actual API call
    echo "<h3>Test 3: Simulate API Call</h3>";
    echo "<p>Testing the exact same parameters that the form sends:</p>";
    
    // Simulate the POST data
    $_POST['kind'] = 'Land';
    $_POST['property_class'] = 'Industrial';
    $_POST['unit_value'] = 3000;
    
    // Include the get_assessment_level.php logic
    $kind = $_POST['kind'] ?? '';
    $propertyClass = $_POST['property_class'] ?? '';
    $unitValue = floatval($_POST['unit_value'] ?? 0);
    
    echo "<p>Parameters: Kind='$kind', Property Class='$propertyClass', Unit Value=$unitValue</p>";
    
    // Test the lookup
    $stmt = $pdo->prepare("
        SELECT assessment_level 
        FROM assessment_levels 
        WHERE LOWER(kind) = LOWER(?) 
        AND LOWER(property_type) = LOWER(?) 
        AND ? BETWEEN min_value AND max_value 
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    
    $stmt->execute([$kind, $propertyClass, $unitValue]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        $assessment_level = floatval($result['assessment_level']);
        if ($assessment_level < 1) {
            $assessment_level = $assessment_level * 100;
        }
        
        echo "<p style='color: green; font-weight: bold;'>✅ API Test SUCCESS! Assessment level: " . $assessment_level . "%</p>";
        echo "<p>This means the form should now work correctly!</p>";
    } else {
        echo "<p style='color: red;'>❌ API Test FAILED! No result found.</p>";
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
    <title>Test Land Assessment</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <!-- Content will be inserted here by PHP -->
    </div>
</body>
</html>
