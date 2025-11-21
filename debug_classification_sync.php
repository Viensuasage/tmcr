<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

echo "<h2>Classification Synchronization Debug</h2>";

// Check assessment_levels table
echo "<h3>Assessment Levels Table:</h3>";
try {
    $stmt = $pdo->query("SELECT kind, property_type, min_value, max_value, assessment_level FROM assessment_levels ORDER BY kind, property_type");
    $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($levels)) {
        echo "<p style='color: red;'>No assessment levels found!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Kind</th><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th></tr>";
        foreach ($levels as $level) {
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

// Check classification table
echo "<h3>Classification Table:</h3>";
try {
    $stmt = $pdo->query("SELECT class_name, class_type FROM classification ORDER BY class_type, class_name");
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($classes)) {
        echo "<p style='color: red;'>No classifications found!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Class Name</th><th>Class Type</th></tr>";
        foreach ($classes as $class) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($class['class_name']) . "</td>";
            echo "<td>" . htmlspecialchars($class['class_type']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";

// Check what add_assessment.php would see
echo "<h3>What Add Assessment Form Sees:</h3>";
try {
    // Simulate the logic from add_assessment.php
    $classifications_stmt = $pdo->prepare("SELECT class_name, class_type FROM classification ORDER BY class_type, class_name");
    $classifications_stmt->execute();
    $classifications = $classifications_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Also fetch property types from assessment_levels table
    $assessment_types_stmt = $pdo->prepare("SELECT DISTINCT property_type, kind FROM assessment_levels ORDER BY kind, property_type");
    $assessment_types_stmt->execute();
    $assessment_types = $assessment_types_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $land_classifications = [];
    $building_classifications = [];
    $machinery_classifications = [];
    
    // Add classifications from classification table
    foreach ($classifications as $classification) {
        if (strtolower($classification['class_type']) == 'land') {
            $land_classifications[] = $classification['class_name'];
        } elseif (strtolower($classification['class_type']) == 'building') {
            $building_classifications[] = $classification['class_name'];
        } elseif (strtolower($classification['class_type']) == 'machinery') {
            $machinery_classifications[] = $classification['class_name'];
        }
    }
    
    // Add property types from assessment_levels table
    foreach ($assessment_types as $type) {
        $property_type = $type['property_type'];
        $kind = strtolower($type['kind']);
        
        // Only add if not already in the list
        if ($kind == 'land' && !in_array($property_type, $land_classifications)) {
            $land_classifications[] = $property_type;
        } elseif ($kind == 'building' && !in_array($property_type, $building_classifications)) {
            $building_classifications[] = $property_type;
        } elseif ($kind == 'machinery' && !in_array($property_type, $machinery_classifications)) {
            $machinery_classifications[] = $property_type;
        }
    }
    
    // Sort the arrays
    sort($land_classifications);
    sort($building_classifications);
    sort($machinery_classifications);
    
    echo "<h4>Land Classifications:</h4>";
    echo "<ul>";
    foreach ($land_classifications as $class) {
        echo "<li>" . htmlspecialchars($class) . "</li>";
    }
    echo "</ul>";
    
    echo "<h4>Building Classifications:</h4>";
    echo "<ul>";
    foreach ($building_classifications as $class) {
        echo "<li>" . htmlspecialchars($class) . "</li>";
    }
    echo "</ul>";
    
    echo "<h4>Machinery Classifications:</h4>";
    echo "<ul>";
    foreach ($machinery_classifications as $class) {
        echo "<li>" . htmlspecialchars($class) . "</li>";
    }
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";

// Test assessment level lookup
echo "<h3>Test Assessment Level Lookup:</h3>";
echo "<p>Testing with Building + Sample + Market Value 100,000:</p>";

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
        echo "<p style='color: red;'>❌ No assessment level found for Building + Sample + 100,000</p>";
        
        // Show what's available for Building
        $stmt2 = $pdo->prepare("SELECT property_type, min_value, max_value, assessment_level FROM assessment_levels WHERE LOWER(kind) = LOWER('Building') ORDER BY property_type, min_value");
        $stmt2->execute();
        $building_levels = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p>Available Building assessment levels:</p>";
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
echo "<br><a href='assessment_levels.php'>← Go to Assessment Levels</a>";
?>
