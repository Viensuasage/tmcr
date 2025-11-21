<?php
require 'db_connect.php';

echo "<h2>Force Updating Land Assessment Levels</h2>";

try {
    // First, remove any existing Land records
    $pdo->exec("DELETE FROM assessment_levels WHERE LOWER(kind) = 'land'");
    echo "<p>✅ Removed existing Land assessment levels</p>";
    
    // Insert the correct Land assessment levels
    $landData = [
        // Land + Residential (All 9%)
        ['land', 'residential', 0.00, 999999999.00, 0.09, 2025],
        
        // Land + Agricultural (All 22%)
        ['land', 'agricultural', 0.00, 999999999.00, 0.22, 2025],
        
        // Land + Commercial (All 23%)
        ['land', 'commercial', 0.00, 999999999.00, 0.23, 2025],
        
        // Land + Industrial (All 23%)
        ['land', 'industrial', 0.00, 999999999.00, 0.23, 2025],
        
        // Land + Mineral (All 20%)
        ['land', 'mineral', 0.00, 999999999.00, 0.20, 2025],
        
        // Land + Timber Land (All 20%)
        ['land', 'timber land', 0.00, 999999999.00, 0.20, 2025]
    ];
    
    $stmt = $pdo->prepare("
        INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($landData as $data) {
        $stmt->execute($data);
    }
    
    echo "<p>✅ Successfully inserted " . count($landData) . " Land assessment level records</p>";
    
    // Verify the data
    echo "<h3>Verification - Land Assessment Levels:</h3>";
    $stmt = $pdo->query("SELECT kind, property_type, min_value, max_value, assessment_level, effectivity_year FROM assessment_levels WHERE LOWER(kind) = 'land' ORDER BY property_type");
    $landRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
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
    
    // Test the specific case from the image
    echo "<h3>Testing Land + Residential with Market Value ₱300,000:</h3>";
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
        echo "<p style='color: green; font-weight: bold;'>✅ SUCCESS! Land + Residential: Market Value ₱300,000 → Assessment Level " . ($result['assessment_level'] * 100) . "%</p>";
    } else {
        echo "<p style='color: red;'>❌ Test failed</p>";
    }
    
    echo "<p><a href='add_assessment.php'>← Back to Add Assessment</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
