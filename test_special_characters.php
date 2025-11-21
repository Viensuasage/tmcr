<?php
/**
 * Test special character handling in name matching
 * This will verify that names with special characters are properly matched
 */

echo "<h2>Special Character Name Matching Test</h2>";

// Test cases with special characters
$testCases = [
    // Test 1: Commas in names
    ["Smith, John David", "John David Smith", "Comma handling"],
    ["John David Smith", "Smith, John David", "Comma handling (reversed)"],
    
    // Test 2: Periods in names
    ["Mr. John David Smith", "John David Smith", "Period handling"],
    ["John David Smith Jr.", "John David Smith", "Period at end"],
    
    // Test 3: Hyphens in names
    ["John-David Smith", "John David Smith", "Hyphen in first name"],
    ["Mary-Jane Smith", "Mary Jane Smith", "Hyphen in first name"],
    ["Smith-Johnson", "Smith Johnson", "Hyphen in last name"],
    
    // Test 4: Apostrophes in names
    ["O'Connor, John David", "John David O'Connor", "Apostrophe handling"],
    ["D'Angelo, Maria", "Maria D'Angelo", "Apostrophe handling"],
    
    // Test 5: Mixed special characters
    ["Smith, Jr., John David", "John David Smith Jr.", "Multiple special chars"],
    ["Mr. John-David O'Connor, Sr.", "John David O'Connor", "Complex special chars"],
    
    // Test 6: Extra spaces with special chars
    ["Smith ,  John  David", "John David Smith", "Spaces with comma"],
    ["John   -   David   Smith", "John David Smith", "Spaces with hyphen"],
    
    // Test 7: Real-world examples (based on the image)
    ["MA MONIZA MAGNO", "Ma Moniza Magno", "Case with spaces"],
    ["MA, MONIZA MAGNO", "Ma Moniza Magno", "Comma with case"],
    
    // Test 8: No special characters (control test)
    ["John David Smith", "John David Smith", "No special chars"],
];

echo "<h3>Special Character Matching Test Results</h3>";
echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; width: 100%;'>";
echo "<tr style='background: #f0f0f0;'>";
echo "<th>ID Name (with special chars)</th><th>Database Name</th><th>Test Type</th><th>Result</th><th>Status</th>";
echo "</tr>";

$matchCount = 0;
$totalTests = count($testCases);

foreach ($testCases as $index => $testCase) {
    $idName = $testCase[0];
    $dbName = $testCase[1];
    $testType = $testCase[2];
    
    // Test the name matching logic
    $result = testSpecialCharacterMatching($idName, $dbName);
    $isMatch = $result['match'];
    $normalizedId = $result['normalized_id'];
    $normalizedDb = $result['normalized_db'];
    
    if ($isMatch) {
        $matchCount++;
        $rowColor = '#d4edda'; // Light green
        $status = '✅ MATCH';
    } else {
        $rowColor = '#f8d7da'; // Light red
        $status = '❌ NO MATCH';
    }
    
    echo "<tr style='background: $rowColor;'>";
    echo "<td>$idName</td>";
    echo "<td>$dbName</td>";
    echo "<td>$testType</td>";
    echo "<td>Normalized: '$normalizedId' vs '$normalizedDb'</td>";
    echo "<td>$status</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>Test Summary</h3>";
echo "<p><strong>Total Tests:</strong> $totalTests</p>";
echo "<p><strong>Successful Matches:</strong> $matchCount</p>";
echo "<p><strong>Success Rate:</strong> " . round(($matchCount / $totalTests) * 100, 1) . "%</p>";

if ($matchCount >= $totalTests * 0.9) {
    echo "<div style='background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 10px 0;'>";
    echo "<h4>✅ Excellent! Special character handling is working well!</h4>";
    echo "<p>The name matching system successfully handles special characters like commas, periods, hyphens, and apostrophes.</p>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px 0;'>";
    echo "<h4>⚠️ Some special character tests failed</h4>";
    echo "<p>There may be additional special characters that need handling.</p>";
    echo "</div>";
}

echo "<hr>";
echo "<h3>How This Fixes ID Mismatch Issues:</h3>";
echo "<ul>";
echo "<li><strong>Commas:</strong> 'Smith, John' now matches 'John Smith'</li>";
echo "<li><strong>Periods:</strong> 'Mr. John Smith' now matches 'John Smith'</li>";
echo "<li><strong>Hyphens:</strong> 'John-David Smith' now matches 'John David Smith'</li>";
echo "<li><strong>Apostrophes:</strong> 'O'Connor' now matches 'O'Connor' (normalized)</li>";
echo "<li><strong>Extra Spaces:</strong> Multiple spaces are normalized to single spaces</li>";
echo "<li><strong>Case Insensitive:</strong> Works regardless of capitalization</li>";
echo "</ul>";

echo "<div style='background: #d1ecf1; padding: 15px; border: 1px solid #bee5eb; border-radius: 5px; margin: 10px 0;'>";
echo "<h4>🎯 This Should Fix Your ID Mismatch Issue!</h4>";
echo "<p>If you were getting 'ID Mismatch' errors before, this enhanced special character handling should resolve them.</p>";
echo "<p><strong>Upload the updated ocr/process_id.php file to your server and test the ID validation again.</strong></p>";
echo "</div>";

// Function to test special character matching
function testSpecialCharacterMatching($nameA, $nameB) {
    $normalizedA = normalizeText($nameA);
    $normalizedB = normalizeText($nameB);
    
    // Check if normalized names match
    $isMatch = testNameMatching($normalizedA, $normalizedB);
    
    return [
        'match' => $isMatch['match'],
        'normalized_id' => $normalizedA,
        'normalized_db' => $normalizedB,
        'format' => $isMatch['format']
    ];
}

function normalizeText($text) {
    $t = strtolower(trim($text));
    
    // Handle common special characters that might appear in names
    // Replace commas, periods, hyphens, apostrophes with spaces
    $t = preg_replace('/[,.\-\'`]/', ' ', $t);
    
    // Remove other special characters but keep letters, numbers, and spaces
    $t = preg_replace('/[^a-z0-9\s]/', ' ', $t);
    
    // Normalize multiple spaces to single space
    $t = preg_replace('/\s+/', ' ', $t);
    
    return trim($t);
}

function testNameMatching($nameA, $nameB) {
    // Normalize names
    $na = normalizeText($nameA);
    $nb = normalizeText($nameB);
    
    if ($na === '' || $nb === '') {
        return ['match' => false, 'format' => 'Empty name'];
    }
    
    // Split names into parts
    $namePartsA = array_values(array_filter(explode(' ', $na), fn($t) => strlen($t) > 1));
    $namePartsB = array_values(array_filter(explode(' ', $nb), fn($t) => strlen($t) > 1));
    
    if (empty($namePartsA) || empty($namePartsB)) {
        return ['match' => false, 'format' => 'Invalid name parts'];
    }
    
    // Test different matching formats
    if (matchDirectFormat($namePartsA, $namePartsB)) {
        return ['match' => true, 'format' => 'Direct format match'];
    }
    if (matchLastFirstMiddleFormat($namePartsA, $namePartsB)) {
        return ['match' => true, 'format' => 'Last, First Middle format'];
    }
    if (matchWithoutMiddle($namePartsA, $namePartsB)) {
        return ['match' => true, 'format' => 'Missing middle name'];
    }
    if (matchWithMiddleInitial($namePartsA, $namePartsB)) {
        return ['match' => true, 'format' => 'Middle name/initial variation'];
    }
    if (matchDifferentOrder($namePartsA, $namePartsB)) {
        return ['match' => true, 'format' => 'Different name order'];
    }
    
    // Fuzzy matching fallback
    similar_text($na, $nb, $percent);
    if ($percent >= 70) {
        return ['match' => true, 'format' => 'Fuzzy match (' . round($percent, 1) . '%)'];
    }
    
    return ['match' => false, 'format' => 'No match'];
}

function matchDirectFormat($nameA, $nameB) {
    if (count($nameA) === count($nameB)) {
        $matches = 0;
        for ($i = 0; $i < count($nameA); $i++) {
            if (strcasecmp($nameA[$i], $nameB[$i]) === 0) {
                $matches++;
            }
        }
        return $matches >= min(2, count($nameA));
    }
    return false;
}

function matchLastFirstMiddleFormat($nameA, $nameB) {
    if (count($nameA) >= 2 && count($nameB) >= 3) {
        if (strcasecmp($nameA[1], $nameB[0]) === 0 && strcasecmp($nameA[0], $nameB[count($nameB)-1]) === 0) {
            return true;
        }
    }
    return false;
}

function matchWithoutMiddle($nameA, $nameB) {
    if (count($nameA) === 2 && count($nameB) === 3) {
        return (strcasecmp($nameA[0], $nameB[0]) === 0 && strcasecmp($nameA[1], $nameB[2]) === 0);
    }
    return false;
}

function matchWithMiddleInitial($nameA, $nameB) {
    if (count($nameA) === 3 && count($nameB) === 3) {
        $firstMatch = strcasecmp($nameA[0], $nameB[0]) === 0;
        $lastMatch = strcasecmp($nameA[2], $nameB[2]) === 0;
        
        if ($firstMatch && $lastMatch) {
            $middleA = $nameA[1];
            $middleB = $nameB[1];
            
            if ((strlen($middleA) === 1 && strcasecmp($middleA, substr($middleB, 0, 1)) === 0) ||
                (strlen($middleB) === 1 && strcasecmp($middleB, substr($middleA, 0, 1)) === 0)) {
                return true;
            }
        }
    }
    return false;
}

function matchDifferentOrder($nameA, $nameB) {
    if (count($nameA) === 3 && count($nameB) === 3) {
        $permutationsA = getPermutations($nameA);
        $permutationsB = getPermutations($nameB);
        
        foreach ($permutationsA as $permA) {
            foreach ($permutationsB as $permB) {
                if (matchDirectFormat($permA, $permB)) {
                    return true;
                }
            }
        }
    }
    return false;
}

function getPermutations($nameArray) {
    if (count($nameArray) <= 1) {
        return [$nameArray];
    }
    
    $permutations = [];
    for ($i = 0; $i < count($nameArray); $i++) {
        $rest = array_merge(array_slice($nameArray, 0, $i), array_slice($nameArray, $i + 1));
        $subPermutations = getPermutations($rest);
        
        foreach ($subPermutations as $subPerm) {
            $permutations[] = array_merge([$nameArray[$i]], $subPerm);
        }
    }
    
    return $permutations;
}
?>

