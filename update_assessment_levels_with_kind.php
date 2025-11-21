<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'admin'])) {
    header("Location: index.php");
    exit;
}

echo "<h2>Updating Assessment Levels Table with Kind-Specific Levels</h2>";

try {
    // First, clear existing data
    $pdo->exec("DELETE FROM assessment_levels");
    echo "<p>✅ Cleared existing assessment levels data</p>";
    
    // Add 'kind' column if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE assessment_levels ADD COLUMN kind VARCHAR(50) AFTER property_type");
        echo "<p>✅ Added 'kind' column to assessment_levels table</p>";
    } catch (PDOException $e) {
        echo "<p>ℹ️ 'kind' column already exists or error: " . $e->getMessage() . "</p>";
    }
    
    // Building Assessment Levels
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
        
        // Building + Commercial/Industrial
        ['building', 'commercial/industrial', 0.00, 300000.00, 0.30, 2025],
        ['building', 'commercial/industrial', 300000.00, 500000.00, 0.35, 2025],
        ['building', 'commercial/industrial', 500000.00, 750000.00, 0.40, 2025],
        ['building', 'commercial/industrial', 750000.00, 1000000.00, 0.50, 2025],
        ['building', 'commercial/industrial', 1000000.00, 2000000.00, 0.60, 2025],
        ['building', 'commercial/industrial', 2000000.00, 5000000.00, 0.70, 2025],
        ['building', 'commercial/industrial', 5000000.00, 10000000.00, 0.75, 2025],
        ['building', 'commercial/industrial', 10000000.00, 999999999.00, 0.80, 2025]
    ];
    
         // Land Assessment Levels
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
    
         // Machinery Assessment Levels (Default 80%)
     $machineryData = [
         // Machinery + Residential (All 80%)
         ['machinery', 'residential', 0.00, 999999999.00, 0.80, 2025],
         
         // Machinery + Agricultural (All 80%)
         ['machinery', 'agricultural', 0.00, 999999999.00, 0.80, 2025],
         
         // Machinery + Commercial/Industrial (All 80%)
         ['machinery', 'commercial/industrial', 0.00, 999999999.00, 0.80, 2025]
     ];
    
    // Prepare the insert statement
    $stmt = $pdo->prepare("
        INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    // Insert all data
    $allData = array_merge($buildingData, $landData, $machineryData);
    
    foreach ($allData as $data) {
        $stmt->execute($data);
    }
    
    echo "<p>✅ Successfully inserted " . count($allData) . " assessment level records</p>";
    
    // Verify the data
    echo "<h3>Verification - Sample Records:</h3>";
    $stmt = $pdo->query("SELECT kind, property_type, min_value, max_value, assessment_level, effectivity_year FROM assessment_levels ORDER BY kind, property_type, min_value LIMIT 10");
    $sample = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Kind</th><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Year</th></tr>";
    foreach ($sample as $row) {
        echo "<tr>";
        echo "<td>" . ucfirst($row['kind']) . "</td>";
        echo "<td>" . $row['property_type'] . "</td>";
        echo "<td>₱" . number_format($row['min_value'], 2) . "</td>";
        echo "<td>₱" . number_format($row['max_value'], 2) . "</td>";
        echo "<td>" . ($row['assessment_level'] * 100) . "%</td>";
        echo "<td>" . $row['effectivity_year'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test the lookup for Building + Residential, Market Value = 300000
    echo "<h3>Testing Lookup for Building + Residential, Market Value = 300000:</h3>";
    $testStmt = $pdo->prepare("
        SELECT assessment_level, min_value, max_value, kind, property_type
        FROM assessment_levels 
        WHERE kind = 'building' 
        AND property_type = 'residential'
        AND 300000 BETWEEN min_value AND max_value 
        AND effectivity_year = 2025
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    
    $testStmt->execute();
    $result = $testStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green; font-weight: bold;'>✅ SUCCESS! Found assessment level: " . ($result['assessment_level'] * 100) . "%</p>";
        echo "<p>Kind: " . ucfirst($result['kind']) . "</p>";
        echo "<p>Property Type: " . $result['property_type'] . "</p>";
        echo "<p>Range: " . number_format($result['min_value'], 2) . " - " . number_format($result['max_value'], 2) . "</p>";
    } else {
        echo "<p style='color: red;'>❌ Test failed</p>";
    }
    
    echo "<p><a href='add_assessment.php'>← Back to Add Assessment</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
