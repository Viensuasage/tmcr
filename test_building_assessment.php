<?php
require 'db_connect.php';

echo "=== Building Assessment Level Test ===\n\n";

// Test 1: Check if Building assessment levels exist in database
echo "1. Checking Building assessment levels in database...\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM assessment_levels WHERE LOWER(kind) = 'building'");
$count = $stmt->fetchColumn();
echo "   Building assessment levels found: $count\n\n";

if ($count > 0) {
    echo "2. Sample Building assessment levels:\n";
    $stmt = $pdo->query("SELECT * FROM assessment_levels WHERE LOWER(kind) = 'building' ORDER BY property_type, min_value LIMIT 10");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "   - {$row['property_type']}: ₱" . number_format($row['min_value']) . " to ₱" . number_format($row['max_value']) . " = {$row['assessment_level']}%\n";
    }
    echo "\n";
    
    // Test 2: Test specific scenarios
    echo "3. Testing specific scenarios:\n";
    
    // Test Residential Building with ₱500,000 market value
    $testCases = [
        ['Building', 'Residential', 500000, 'Should be 25%'],
        ['Building', 'Agricultural', 750000, 'Should be 40%'],
        ['Building', 'Commercial/Industrial', 1000000, 'Should be 50%'],
        ['Building', 'Residential', 2000000, 'Should be 40%'],
        ['Building', 'Agricultural', 3000000, 'Should be 50%'],
        ['Building', 'Commercial/Industrial', 5000000, 'Should be 70%']
    ];
    
    foreach ($testCases as $test) {
        $kind = $test[0];
        $propertyClass = $test[1];
        $marketValue = $test[2];
        $expected = $test[3];
        
        $stmt = $pdo->prepare("
            SELECT assessment_level 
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
            $assessmentLevel = $result['assessment_level'] * 100;
            echo "   ✅ {$kind} - {$propertyClass} - ₱" . number_format($marketValue) . " = {$assessmentLevel}% ({$expected})\n";
        } else {
            echo "   ❌ {$kind} - {$propertyClass} - ₱" . number_format($marketValue) . " = No match found ({$expected})\n";
        }
    }
    
    echo "\n4. Testing property type mappings:\n";
    
    // Test property type mappings
    $propertyTypeMap = [
        'residential' => ['residential', 'residential properties'],
        'agricultural' => ['agricultural', 'agricultural properties'],
        'commercial' => ['commercial/industrial', 'commercial', 'commercial properties'],
        'industrial' => ['commercial/industrial', 'industrial', 'industrial properties']
    ];
    
    foreach ($propertyTypeMap as $inputType => $searchTypes) {
        echo "   Input type: '$inputType' maps to: " . implode(', ', $searchTypes) . "\n";
    }
    
} else {
    echo "❌ No Building assessment levels found in database!\n";
    echo "   Please run the Building data script first.\n";
}

echo "\n=== Test Complete ===\n";
?>
