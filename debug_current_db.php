<?php
require 'db_connect.php';

echo "<h2>Debugging Current Database State</h2>";

try {
    // Check what's in the database for Land + Residential
    echo "<h3>Testing Land + Residential with Market Value ₱300,000:</h3>";
    
    $stmt = $pdo->prepare("
        SELECT assessment_level, min_value, max_value, kind, property_type, effectivity_year
        FROM assessment_levels 
        WHERE LOWER(kind) = LOWER('land') 
        AND LOWER(property_type) = LOWER('residential')
        AND 300000 BETWEEN min_value AND max_value 
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'>✅ Found: Assessment Level " . ($result['assessment_level'] * 100) . "%</p>";
        echo "<p>Kind: " . $result['kind'] . "</p>";
        echo "<p>Property Type: " . $result['property_type'] . "</p>";
        echo "<p>Range: ₱" . number_format($result['min_value']) . " - ₱" . number_format($result['max_value']) . "</p>";
        echo "<p>Year: " . $result['effectivity_year'] . "</p>";
    } else {
        echo "<p style='color: red;'>❌ No result found for Land + Residential with Market Value ₱300,000</p>";
    }
    
    // Show all Land records
    echo "<h3>All Land Records in Database:</h3>";
    $stmt = $pdo->query("SELECT kind, property_type, min_value, max_value, assessment_level, effectivity_year FROM assessment_levels WHERE LOWER(kind) = 'land' ORDER BY property_type");
    $landRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($landRecords) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Kind</th><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Year</th></tr>";
        foreach ($landRecords as $record) {
            echo "<tr>";
            echo "<td>" . ucfirst($record['kind']) . "</td>";
            echo "<td>" . $record['property_type'] . "</td>";
            echo "<td>₱" . number_format($record['min_value'], 2) . "</td>";
            echo "<td>₱" . number_format($record['max_value'], 2) . "</td>";
            echo "<td>" . ($record['assessment_level'] * 100) . "%</td>";
            echo "<td>" . $record['effectivity_year'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>❌ No Land records found!</p>";
    }
    
    // Test the exact query that the form uses
    echo "<h3>Testing Exact Form Query:</h3>";
    $stmt = $pdo->prepare("
        SELECT assessment_level, min_value, max_value, kind, property_type
        FROM assessment_levels 
        WHERE LOWER(kind) = LOWER(?) 
        AND LOWER(property_type) = LOWER(?)
        AND ? BETWEEN min_value AND max_value 
        AND effectivity_year = ?
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    
    $stmt->execute(['land', 'residential', 300000, 2025]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'>✅ Form Query Result: " . ($result['assessment_level'] * 100) . "%</p>";
    } else {
        echo "<p style='color: red;'>❌ Form Query: No result found</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
