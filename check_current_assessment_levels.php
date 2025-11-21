<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Current Assessment Levels Database Check</h2>";

try {
    // Check table structure
    echo "<h3>1. Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE assessment_levels");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    
    // Check all current data
    echo "<h3>2. All Current Assessment Levels (32 rows):</h3>";
    $stmt = $pdo->query("SELECT * FROM assessment_levels ORDER BY id");
    $all_levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Kind</th><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Year</th></tr>";
    foreach ($all_levels as $level) {
        echo "<tr>";
        echo "<td>" . $level['id'] . "</td>";
        echo "<td>" . htmlspecialchars($level['kind'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
        echo "<td>₱" . number_format($level['min_value']) . "</td>";
        echo "<td>₱" . number_format($level['max_value']) . "</td>";
        echo "<td>" . ($level['assessment_level'] * 100) . "%</td>";
        echo "<td>" . $level['effectivity_year'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    
    // Check if kind column exists and has data
    echo "<h3>3. Kind Column Analysis:</h3>";
    $kind_exists = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'kind') {
            $kind_exists = true;
            break;
        }
    }
    
    if ($kind_exists) {
        echo "<p>✅ 'kind' column exists</p>";
        
        // Check how many records have kind values
        $stmt = $pdo->query("SELECT COUNT(*) as total, COUNT(kind) as with_kind FROM assessment_levels");
        $counts = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<p>Total records: " . $counts['total'] . "</p>";
        echo "<p>Records with kind value: " . $counts['with_kind'] . "</p>";
        
        if ($counts['with_kind'] == 0) {
            echo "<p style='color: orange;'>⚠️ All records have NULL kind values!</p>";
        }
        
        // Show unique kind values
        $stmt = $pdo->query("SELECT DISTINCT kind FROM assessment_levels WHERE kind IS NOT NULL ORDER BY kind");
        $kinds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($kinds)) {
            echo "<p style='color: red;'>❌ No kind values found!</p>";
        } else {
            echo "<p>Available kinds: " . implode(', ', $kinds) . "</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ 'kind' column does not exist!</p>";
    }
    
    echo "<hr>";
    
    // Test the exact lookup that the form uses
    echo "<h3>4. Test Lookup for Industrial Land:</h3>";
    echo "<p>Testing: Kind=Land, Property Class=Industrial, Unit Value=3000</p>";
    
    if ($kind_exists) {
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
            echo "<p style='color: green; font-weight: bold;'>✅ SUCCESS! Found assessment level: " . ($test_result['assessment_level'] * 100) . "%</p>";
            echo "<p>Details: Kind=" . $test_result['kind'] . ", Property Type=" . $test_result['property_type'] . ", Range: ₱" . number_format($test_result['min_value']) . " - ₱" . number_format($test_result['max_value']) . "</p>";
        } else {
            echo "<p style='color: red;'>❌ No match found for Industrial Land with unit value 3000</p>";
            
            // Show what's available for Land
            $land_stmt = $pdo->prepare("SELECT property_type, min_value, max_value, assessment_level FROM assessment_levels WHERE LOWER(kind) = 'land' ORDER BY property_type, min_value");
            $land_stmt->execute();
            $land_levels = $land_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($land_levels)) {
                echo "<p style='color: red;'>❌ No Land assessment levels found!</p>";
            } else {
                echo "<p><strong>Available Land property types:</strong></p>";
                echo "<table border='1' style='border-collapse: collapse;'>";
                echo "<tr><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th></tr>";
                foreach ($land_levels as $level) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
                    echo "<td>₱" . number_format($level['min_value']) . "</td>";
                    echo "<td>₱" . number_format($level['max_value']) . "</td>";
                    echo "<td>" . ($level['assessment_level'] * 100) . "%</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
        }
    } else {
        echo "<p style='color: red;'>❌ Cannot test lookup - 'kind' column missing!</p>";
    }
    
    echo "<hr>";
    echo "<h3>5. Next Steps:</h3>";
    echo "<p><a href='fix_land_assessment_levels.php' class='btn btn-primary'>Run Land Fix Script</a></p>";
    echo "<p><a href='add_assessment.php' class='btn btn-secondary'>Go to Add Assessment</a></p>";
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
    <title>Check Assessment Levels</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <!-- Content will be inserted here by PHP -->
    </div>
</body>
</html>
