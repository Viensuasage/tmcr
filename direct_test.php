<?php
require 'db_connect.php';

echo "<h2>Direct Test - Simulating Form AJAX Call</h2>";

// Simulate the exact parameters from the form
$kind = 'land';
$propertyClass = 'residential';
$marketValue = 300000;

echo "<p><strong>Test Parameters:</strong></p>";
echo "<p>Kind: $kind</p>";
echo "<p>Property Class: $propertyClass</p>";
echo "<p>Market Value: ₱" . number_format($marketValue) . "</p>";

try {
    // Use the exact same query as get_assessment_level.php
    $currentYear = date('Y');
    
    echo "<h3>Step 1: Trying with current year ($currentYear)</h3>";
    
    $stmt = $pdo->prepare("
        SELECT assessment_level, min_value, max_value, kind, property_type, effectivity_year
        FROM assessment_levels 
        WHERE LOWER(kind) = LOWER(?) 
        AND LOWER(property_type) = LOWER(?) 
        AND ? BETWEEN min_value AND max_value 
        AND effectivity_year = ?
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    
    $stmt->execute([$kind, $propertyClass, $marketValue, $currentYear]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'>✅ FOUND: Assessment Level " . ($result['assessment_level'] * 100) . "%</p>";
        echo "<p>Kind: " . $result['kind'] . "</p>";
        echo "<p>Property Type: " . $result['property_type'] . "</p>";
        echo "<p>Range: ₱" . number_format($result['min_value']) . " - ₱" . number_format($result['max_value']) . "</p>";
        echo "<p>Year: " . $result['effectivity_year'] . "</p>";
    } else {
        echo "<p style='color: red;'>❌ No result with current year</p>";
        
        echo "<h3>Step 2: Trying without year restriction</h3>";
        
        $stmt = $pdo->prepare("
            SELECT assessment_level, min_value, max_value, kind, property_type, effectivity_year
            FROM assessment_levels 
            WHERE LOWER(kind) = LOWER(?) 
            AND LOWER(property_type) = LOWER(?) 
            AND ? BETWEEN min_value AND max_value 
            ORDER BY assessment_level DESC 
            LIMIT 1
        ");
        
        $stmt->execute([$kind, $propertyClass, $marketValue]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo "<p style='color: green;'>✅ FOUND (no year): Assessment Level " . ($result['assessment_level'] * 100) . "%</p>";
            echo "<p>Kind: " . $result['kind'] . "</p>";
            echo "<p>Property Type: " . $result['property_type'] . "</p>";
            echo "<p>Range: ₱" . number_format($result['min_value']) . " - ₱" . number_format($result['max_value']) . "</p>";
            echo "<p>Year: " . $result['effectivity_year'] . "</p>";
        } else {
            echo "<p style='color: red;'>❌ No result without year restriction</p>";
        }
    }
    
    // Show all records that might match
    echo "<h3>All records that might match:</h3>";
    $stmt = $pdo->query("
        SELECT kind, property_type, min_value, max_value, assessment_level, effectivity_year 
        FROM assessment_levels 
        WHERE LOWER(kind) = 'land' OR LOWER(property_type) = 'residential'
        ORDER BY kind, property_type
    ");
    $allResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($allResults) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Kind</th><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Year</th></tr>";
        foreach ($allResults as $row) {
            $highlight = '';
            if (strtolower($row['kind']) == 'land' && strtolower($row['property_type']) == 'residential' && $marketValue >= $row['min_value'] && $marketValue <= $row['max_value']) {
                $highlight = 'style="background-color: yellow;"';
            }
            echo "<tr $highlight>";
            echo "<td>" . $row['kind'] . "</td>";
            echo "<td>" . $row['property_type'] . "</td>";
            echo "<td>₱" . number_format($row['min_value']) . "</td>";
            echo "<td>₱" . number_format($row['max_value']) . "</td>";
            echo "<td>" . ($row['assessment_level'] * 100) . "%</td>";
            echo "<td>" . $row['effectivity_year'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>❌ No records found at all!</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
