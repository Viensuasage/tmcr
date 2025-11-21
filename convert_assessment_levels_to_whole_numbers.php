<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Converting Assessment Levels to Whole Numbers</h2>";

try {
    // Show current state
    echo "<h3>1. Current Assessment Levels (Before Conversion):</h3>";
    $stmt = $pdo->query("SELECT kind, property_type, assessment_level FROM assessment_levels WHERE assessment_level < 1 ORDER BY kind, property_type");
    $decimal_levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($decimal_levels)) {
        echo "<p>✅ All assessment levels are already whole numbers!</p>";
    } else {
        echo "<p>Found " . count($decimal_levels) . " assessment levels that need conversion:</p>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Kind</th><th>Property Type</th><th>Current (Decimal)</th><th>Will Become (Whole)</th></tr>";
        foreach ($decimal_levels as $level) {
            $new_value = $level['assessment_level'] * 100;
            echo "<tr>";
            echo "<td>" . htmlspecialchars($level['kind']) . "</td>";
            echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
            echo "<td>" . $level['assessment_level'] . "</td>";
            echo "<td>" . $new_value . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<hr>";
        
        // Convert decimal assessment levels to whole numbers
        echo "<h3>2. Converting Decimal Assessment Levels...</h3>";
        
        $update_stmt = $pdo->prepare("UPDATE assessment_levels SET assessment_level = assessment_level * 100 WHERE assessment_level < 1");
        $update_stmt->execute();
        $affected_rows = $update_stmt->rowCount();
        
        echo "<p>✅ Successfully converted " . $affected_rows . " assessment levels to whole numbers!</p>";
    }
    
    echo "<hr>";
    
    // Show final state
    echo "<h3>3. Final Assessment Levels (After Conversion):</h3>";
    $stmt = $pdo->query("SELECT kind, property_type, assessment_level FROM assessment_levels ORDER BY kind, property_type");
    $all_levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Kind</th><th>Property Type</th><th>Assessment Level (%)</th></tr>";
    foreach ($all_levels as $level) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($level['kind']) . "</td>";
        echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
        echo "<td>" . $level['assessment_level'] . "%</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    
    // Test the lookup
    echo "<h3>4. Testing Lookup After Conversion:</h3>";
    echo "<p>Testing: Kind=Land, Property Class=Industrial, Unit Value=3000</p>";
    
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
        echo "<p style='color: green; font-weight: bold;'>✅ SUCCESS! Found assessment level: " . $test_result['assessment_level'] . "%</p>";
        echo "<p>Details: Kind=" . $test_result['kind'] . ", Property Type=" . $test_result['property_type'] . ", Range: ₱" . number_format($test_result['min_value']) . " - ₱" . number_format($test_result['max_value']) . "</p>";
        echo "<p>Assessment level is now stored as: " . $test_result['assessment_level'] . " (whole number)</p>";
    } else {
        echo "<p style='color: red;'>❌ No match found for Industrial Land with unit value 3000</p>";
    }
    
    echo "<hr>";
    echo "<h3>5. Next Steps:</h3>";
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
    <title>Convert Assessment Levels</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <!-- Content will be inserted here by PHP -->
    </div>
</body>
</html>
