<?php
require 'db_connect.php';

echo "<h2>Complete Database Reset - Assessment Levels</h2>";

try {
    // Step 1: Completely clear the assessment_levels table
    $pdo->exec("DELETE FROM assessment_levels");
    echo "<p>✅ Completely cleared assessment_levels table</p>";
    
    // Step 2: Add 'kind' column if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE assessment_levels ADD COLUMN kind VARCHAR(50) AFTER property_type");
        echo "<p>✅ Added 'kind' column to assessment_levels table</p>";
    } catch (PDOException $e) {
        echo "<p>ℹ️ 'kind' column already exists or error: " . $e->getMessage() . "</p>";
    }
    
    // Step 3: Insert the correct data
    $allData = [
        // Building Assessment Levels
        ['building', 'residential', 0.00, 175000.00, 0.00, 2025],
        ['building', 'residential', 176000.00, 300000.00, 0.10, 2025],
        ['building', 'residential', 300000.00, 500000.00, 0.20, 2025],
        ['building', 'residential', 500000.00, 750000.00, 0.25, 2025],
        ['building', 'residential', 750000.00, 1000000.00, 0.30, 2025],
        ['building', 'residential', 1000000.00, 2000000.00, 0.35, 2025],
        ['building', 'residential', 2000000.00, 5000000.00, 0.40, 2025],
        ['building', 'residential', 5000000.00, 10000000.00, 0.50, 2025],
        ['building', 'residential', 10000000.00, 999999999.00, 0.60, 2025],
        
        ['building', 'agricultural', 0.00, 300000.00, 0.25, 2025],
        ['building', 'agricultural', 300000.00, 500000.00, 0.30, 2025],
        ['building', 'agricultural', 500000.00, 750000.00, 0.35, 2025],
        ['building', 'agricultural', 750000.00, 1000000.00, 0.40, 2025],
        ['building', 'agricultural', 1000000.00, 2000000.00, 0.45, 2025],
        ['building', 'agricultural', 2000000.00, 999999999.00, 0.50, 2025],
        
        ['building', 'commercial/industrial', 0.00, 300000.00, 0.30, 2025],
        ['building', 'commercial/industrial', 300000.00, 500000.00, 0.35, 2025],
        ['building', 'commercial/industrial', 500000.00, 750000.00, 0.40, 2025],
        ['building', 'commercial/industrial', 750000.00, 1000000.00, 0.50, 2025],
        ['building', 'commercial/industrial', 1000000.00, 2000000.00, 0.60, 2025],
        ['building', 'commercial/industrial', 2000000.00, 5000000.00, 0.70, 2025],
        ['building', 'commercial/industrial', 5000000.00, 10000000.00, 0.75, 2025],
        ['building', 'commercial/industrial', 10000000.00, 999999999.00, 0.80, 2025],
        
        // Land Assessment Levels (Fixed percentages)
        ['land', 'residential', 0.00, 999999999.00, 0.09, 2025],
        ['land', 'agricultural', 0.00, 999999999.00, 0.22, 2025],
        ['land', 'commercial', 0.00, 999999999.00, 0.23, 2025],
        ['land', 'industrial', 0.00, 999999999.00, 0.23, 2025],
        ['land', 'mineral', 0.00, 999999999.00, 0.20, 2025],
        ['land', 'timber land', 0.00, 999999999.00, 0.20, 2025],
        
        // Machinery Assessment Levels (Fixed 80%)
        ['machinery', 'residential', 0.00, 999999999.00, 0.80, 2025],
        ['machinery', 'agricultural', 0.00, 999999999.00, 0.80, 2025],
        ['machinery', 'commercial/industrial', 0.00, 999999999.00, 0.80, 2025]
    ];
    
    $stmt = $pdo->prepare("
        INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($allData as $data) {
        $stmt->execute($data);
    }
    
    echo "<p>✅ Successfully inserted " . count($allData) . " assessment level records</p>";
    
    // Step 4: Verify the data
    echo "<h3>Verification - All Assessment Levels:</h3>";
    $stmt = $pdo->query("SELECT kind, property_type, min_value, max_value, assessment_level, effectivity_year FROM assessment_levels ORDER BY kind, property_type, min_value");
    $allRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Kind</th><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Year</th></tr>";
    foreach ($allRecords as $record) {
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
    
    // Step 5: Test the specific case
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
