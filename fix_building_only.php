<?php
require 'db_connect.php';

echo "<h2>Fixing Building Assessment Levels Only</h2>";

try {
    // First, remove only existing Building records
    $pdo->exec("DELETE FROM assessment_levels WHERE LOWER(kind) = 'building'");
    echo "<p>✅ Removed existing Building assessment levels</p>";
    
    // Insert the complete Building assessment levels including missing classifications
    $buildingData = [
        // Building + Residential
        ['building', 'residential', 0.00, 175000.00, 0.00, 2025],
        ['building', 'residential', 176000.00, 300000.00, 0.10, 2025],
        ['building', 'residential', 300000.00, 500000.00, 0.20, 2025],
        ['building', 'residential', 500000.00, 750000.00, 0.25, 2025],
        ['building', 'residential', 750000.00, 1000000.00, 0.30, 2025],
        ['building', 'residential', 1000000.00, 2000000.00, 0.35, 2025],
        ['building', 'residential', 2000000.00, 5000000.00, 0.40, 2025],
        ['building', 'residential', 5000000.00, 10000000.00, 0.50, 2025],
        ['building', 'residential', 10000000.00, 999999999.00, 0.60, 2025],
        
        // Building + Agricultural
        ['building', 'agricultural', 0.00, 300000.00, 0.25, 2025],
        ['building', 'agricultural', 300000.00, 500000.00, 0.30, 2025],
        ['building', 'agricultural', 500000.00, 750000.00, 0.35, 2025],
        ['building', 'agricultural', 750000.00, 1000000.00, 0.40, 2025],
        ['building', 'agricultural', 1000000.00, 2000000.00, 0.45, 2025],
        ['building', 'agricultural', 2000000.00, 999999999.00, 0.50, 2025],
        
        // Building + Commercial
        ['building', 'commercial', 0.00, 300000.00, 0.30, 2025],
        ['building', 'commercial', 300000.00, 500000.00, 0.35, 2025],
        ['building', 'commercial', 500000.00, 750000.00, 0.40, 2025],
        ['building', 'commercial', 750000.00, 1000000.00, 0.50, 2025],
        ['building', 'commercial', 1000000.00, 2000000.00, 0.60, 2025],
        ['building', 'commercial', 2000000.00, 5000000.00, 0.70, 2025],
        ['building', 'commercial', 5000000.00, 10000000.00, 0.75, 2025],
        ['building', 'commercial', 10000000.00, 999999999.00, 0.80, 2025],
        
        // Building + Industrial
        ['building', 'industrial', 0.00, 300000.00, 0.30, 2025],
        ['building', 'industrial', 300000.00, 500000.00, 0.35, 2025],
        ['building', 'industrial', 500000.00, 750000.00, 0.40, 2025],
        ['building', 'industrial', 750000.00, 1000000.00, 0.50, 2025],
        ['building', 'industrial', 1000000.00, 2000000.00, 0.60, 2025],
        ['building', 'industrial', 2000000.00, 5000000.00, 0.70, 2025],
        ['building', 'industrial', 5000000.00, 10000000.00, 0.75, 2025],
        ['building', 'industrial', 10000000.00, 999999999.00, 0.80, 2025],
        
        // Building + Mineral
        ['building', 'mineral', 0.00, 300000.00, 0.30, 2025],
        ['building', 'mineral', 300000.00, 500000.00, 0.35, 2025],
        ['building', 'mineral', 500000.00, 750000.00, 0.40, 2025],
        ['building', 'mineral', 750000.00, 1000000.00, 0.50, 2025],
        ['building', 'mineral', 1000000.00, 2000000.00, 0.60, 2025],
        ['building', 'mineral', 2000000.00, 5000000.00, 0.70, 2025],
        ['building', 'mineral', 5000000.00, 10000000.00, 0.75, 2025],
        ['building', 'mineral', 10000000.00, 999999999.00, 0.80, 2025],
        
        // Building + Timber Land
        ['building', 'timber land', 0.00, 300000.00, 0.30, 2025],
        ['building', 'timber land', 300000.00, 500000.00, 0.35, 2025],
        ['building', 'timber land', 500000.00, 750000.00, 0.40, 2025],
        ['building', 'timber land', 750000.00, 1000000.00, 0.50, 2025],
        ['building', 'timber land', 1000000.00, 2000000.00, 0.60, 2025],
        ['building', 'timber land', 2000000.00, 5000000.00, 0.70, 2025],
        ['building', 'timber land', 5000000.00, 10000000.00, 0.75, 2025],
        ['building', 'timber land', 10000000.00, 999999999.00, 0.80, 2025]
    ];
    
    $stmt = $pdo->prepare("
        INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($buildingData as $data) {
        $stmt->execute($data);
    }
    
    echo "<p>✅ Successfully inserted " . count($buildingData) . " Building assessment level records</p>";
    
    // Verify the Building data
    echo "<h3>Verification - Building Assessment Levels:</h3>";
    $stmt = $pdo->query("SELECT kind, property_type, min_value, max_value, assessment_level, effectivity_year FROM assessment_levels WHERE LOWER(kind) = 'building' ORDER BY property_type, min_value");
    $buildingRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Kind</th><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Year</th></tr>";
    foreach ($buildingRecords as $record) {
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
    echo "<h3>Testing Building + Mineral with Market Value ₱300,000:</h3>";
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
    
    $stmt->execute(['building', 'mineral', 300000, 2025]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green; font-weight: bold;'>✅ SUCCESS! Building + Mineral: Market Value ₱300,000 → Assessment Level " . ($result['assessment_level'] * 100) . "%</p>";
    } else {
        echo "<p style='color: red;'>❌ Test failed</p>";
    }
    
    // Show total records count
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM assessment_levels");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p><strong>Total assessment level records in database: $total</strong></p>";
    
    echo "<p><a href='add_assessment.php'>← Back to Add Assessment</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
