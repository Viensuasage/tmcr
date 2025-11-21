<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'admin'])) {
    header("Location: index.php");
    exit;
}

echo "<h2>Updating Assessment Levels Table</h2>";

try {
    // First, clear existing data
    $pdo->exec("DELETE FROM assessment_levels");
    echo "<p>✅ Cleared existing assessment levels data</p>";
    
    // Insert Residential assessment levels (from assessment_levels.php)
    $residentialData = [
        ['residential', 0.00, 175000.00, 0.00, 2025],
        ['residential', 176000.00, 300000.00, 0.10, 2025],
        ['residential', 300000.00, 500000.00, 0.20, 2025],
        ['residential', 500000.00, 750000.00, 0.25, 2025],
        ['residential', 750000.00, 1000000.00, 0.30, 2025],
        ['residential', 1000000.00, 2000000.00, 0.35, 2025],
        ['residential', 2000000.00, 5000000.00, 0.40, 2025],
        ['residential', 5000000.00, 10000000.00, 0.50, 2025],
        ['residential', 10000000.00, 999999999.00, 0.60, 2025]
    ];
    
    // Insert Agricultural assessment levels (from assessment_levels.php)
    $agriculturalData = [
        ['agricultural', 0.00, 300000.00, 0.25, 2025],
        ['agricultural', 300000.00, 500000.00, 0.30, 2025],
        ['agricultural', 500000.00, 750000.00, 0.35, 2025],
        ['agricultural', 750000.00, 1000000.00, 0.40, 2025],
        ['agricultural', 1000000.00, 2000000.00, 0.45, 2025],
        ['agricultural', 2000000.00, 999999999.00, 0.50, 2025]
    ];
    

    
    // Insert Commercial/Industrial assessment levels (from assessment_levels.php)
    $commercialData = [
        ['commercial/industrial', 0.00, 300000.00, 0.30, 2025],
        ['commercial/industrial', 300000.00, 500000.00, 0.35, 2025],
        ['commercial/industrial', 500000.00, 750000.00, 0.40, 2025],
        ['commercial/industrial', 750000.00, 1000000.00, 0.50, 2025],
        ['commercial/industrial', 1000000.00, 2000000.00, 0.60, 2025],
        ['commercial/industrial', 2000000.00, 5000000.00, 0.70, 2025],
        ['commercial/industrial', 5000000.00, 10000000.00, 0.75, 2025],
        ['commercial/industrial', 10000000.00, 999999999.00, 0.80, 2025]
    ];
    
    // Prepare the insert statement
    $stmt = $pdo->prepare("
        INSERT INTO assessment_levels (property_type, min_value, max_value, assessment_level, effectivity_year) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    // Insert all data
    $allData = array_merge($residentialData, $agriculturalData, $commercialData);
    
    foreach ($allData as $data) {
        $stmt->execute($data);
    }
    
    echo "<p>✅ Successfully inserted " . count($allData) . " assessment level records</p>";
    
    // Verify the data
    echo "<h3>Verification - Sample Records:</h3>";
    $stmt = $pdo->query("SELECT * FROM assessment_levels WHERE property_type = 'residential' ORDER BY min_value LIMIT 5");
    $sample = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Year</th></tr>";
    foreach ($sample as $row) {
        echo "<tr>";
        echo "<td>" . $row['property_type'] . "</td>";
        echo "<td>" . number_format($row['min_value'], 2) . "</td>";
        echo "<td>" . number_format($row['max_value'], 2) . "</td>";
        echo "<td>" . ($row['assessment_level'] * 100) . "%</td>";
        echo "<td>" . $row['effectivity_year'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test the lookup for Residential, Market Value = 300000 (should now be 20%)
    echo "<h3>Testing Lookup for Residential, Market Value = 300000:</h3>";
    $testStmt = $pdo->prepare("
        SELECT assessment_level, min_value, max_value, property_type
        FROM assessment_levels 
        WHERE LOWER(property_type) = 'residential' 
        AND 300000 BETWEEN min_value AND max_value 
        AND effectivity_year = 2025
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    
    $testStmt->execute();
    $result = $testStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green; font-weight: bold;'>✅ SUCCESS! Found assessment level: " . ($result['assessment_level'] * 100) . "%</p>";
        echo "<p>Range: " . number_format($result['min_value'], 2) . " - " . number_format($result['max_value'], 2) . "</p>";
        echo "<p>This should now be 20% (not 10% as before)</p>";
    } else {
        echo "<p style='color: red;'>❌ Test failed</p>";
    }
    
    echo "<p><a href='add_assessment.php'>← Back to Add Assessment</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
