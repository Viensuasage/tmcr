<?php
require 'db_connect.php';

echo "<h2>Assessment Levels for Land Properties</h2>";

try {
    $stmt = $pdo->query("SELECT * FROM assessment_levels WHERE LOWER(kind) = 'land' ORDER BY property_type, min_value");
    $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($levels)) {
        echo "<p style='color: red;'>No assessment levels found for Land properties!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Kind</th><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Effectivity Year</th></tr>";
        
        foreach ($levels as $level) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($level['id']) . "</td>";
            echo "<td>" . htmlspecialchars($level['kind']) . "</td>";
            echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
            echo "<td>" . number_format($level['min_value'], 2) . "</td>";
            echo "<td>" . number_format($level['max_value'], 2) . "</td>";
            echo "<td>" . $level['assessment_level'] . "%</td>";
            echo "<td>" . htmlspecialchars($level['effectivity_year']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h3>Testing Assessment Level Lookup</h3>";
    echo "<p>Testing: Kind='Land', Property Class='Agricultural', Unit Value=45000000</p>";
    
    $kind = 'Land';
    $propertyClass = 'Agricultural';
    $unitValue = 45000000;
    
    $stmt = $pdo->prepare("
        SELECT assessment_level, min_value, max_value, property_type
        FROM assessment_levels 
        WHERE LOWER(kind) = LOWER(?) 
        AND LOWER(property_type) = LOWER(?) 
        ORDER BY effectivity_year DESC, assessment_level DESC 
        LIMIT 1
    ");
    
    $stmt->execute([$kind, $propertyClass]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'>✅ Found assessment level: " . $result['assessment_level'] . "%</p>";
        echo "<p>Property Type: " . htmlspecialchars($result['property_type']) . "</p>";
        echo "<p>Min Value: " . number_format($result['min_value'], 2) . "</p>";
        echo "<p>Max Value: " . number_format($result['max_value'], 2) . "</p>";
    } else {
        echo "<p style='color: red;'>❌ No assessment level found for Land + Agricultural</p>";
        
        // Check what property types exist for Land
        $stmt = $pdo->query("SELECT DISTINCT property_type FROM assessment_levels WHERE LOWER(kind) = 'land'");
        $types = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "<p>Available property types for Land: " . implode(', ', $types) . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>