<?php
/**
 * Test the improved name matching functionality
 * This demonstrates how the system now handles different name formats
 */

echo "<h2>Enhanced Name Matching Test</h2>";

// Test cases for different name formats
$testCases = [
    // Format 1: Direct match
    ["John David Smith", "John David Smith", "Direct format match"],
    
    // Format 2: Last, First Middle vs First Middle Last
    ["Smith, John David", "John David Smith", "Last, First Middle format"],
    ["John David Smith", "Smith, John David", "First Middle Last format"],
    
    // Format 3: Missing middle name
    ["John Smith", "John David Smith", "Missing middle name"],
    ["John David Smith", "John Smith", "Missing middle name"],
    
    // Format 4: Middle name as initial
    ["John D Smith", "John David Smith", "Middle name/initial variation"],
    ["John David Smith", "John D Smith", "Middle name/initial variation"],
    
    // Format 5: Different order variations
    ["Smith John David", "John David Smith", "Different order"],
    ["David John Smith", "John David Smith", "Different order"],
    
    // Format 6: Case variations
    ["JOHN DAVID SMITH", "John David Smith", "Case insensitive"],
    ["john david smith", "John David Smith", "Case insensitive"],
    
    // Format 7: Extra spaces
    ["John   David   Smith", "John David Smith", "Extra spaces"],
    
    // Format 8: No match
    ["John Smith", "Robert Johnson", "No match"],
];

echo "<h3>Name Matching Test Results</h3>";
echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; width: 100%;'>";
echo "<tr style='background: #f0f0f0;'>";
echo "<th>ID Name</th><th>Database Name</th><th>Expected Result</th><th>Actual Result</th><th>Match</th>";
echo "</tr>";

$matchCount = 0;
$totalTests = count($testCases);

foreach ($testCases as $index => $testCase) {
    $idName = $testCase[0];
    $dbName = $testCase[1];
    $expectedResult = $testCase[2];
    
    // Simulate the name matching logic
    $actualResult = testNameMatching($idName, $dbName);
    $isMatch = $actualResult['match'];
    $matchFormat = $actualResult['format'];
    
    if ($isMatch) {
        $matchCount++;
        $rowColor = '#d4edda'; // Light green
        $status = '✅ MATCH';
    } else {
        $rowColor = ($expectedResult === 'No match') ? '#fff3cd' : '#f8d7da'; // Light yellow for expected no match, light red for unexpected
        $status = $expectedResult === 'No match' ? '✅ NO MATCH (Expected)' : '❌ NO MATCH';
    }
    
    echo "<tr style='background: $rowColor;'>";
    echo "<td>$idName</td>";
    echo "<td>$dbName</td>";
    echo "<td>$expectedResult</td>";
    echo "<td>$matchFormat</td>";
    echo "<td>$status</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>Test Summary</h3>";
echo "<p><strong>Total Tests:</strong> $totalTests</p>";
echo "<p><strong>Successful Matches:</strong> $matchCount</p>";
echo "<p><strong>Success Rate:</strong> " . round(($matchCount / $totalTests) * 100, 1) . "%</p>";

echo "<hr>";
echo "<h3>How This Improves ID Validation:</h3>";
echo "<ul>";
echo "<li><strong>Flexible Name Formats:</strong> Handles 'Last, First Middle', 'First Middle Last', etc.</li>";
echo "<li><strong>Middle Name Variations:</strong> Matches 'John D Smith' with 'John David Smith'</li>";
echo "<li><strong>Missing Middle Names:</strong> Accepts 'John Smith' when database has 'John David Smith'</li>";
echo "<li><strong>Case Insensitive:</strong> Works regardless of capitalization</li>";
echo "<li><strong>Extra Spaces:</strong> Handles multiple spaces between names</li>";
echo "<li><strong>Both Current & New Owner:</strong> Validates against either property owner</li>";
echo "</ul>";

echo "<div style='background: #d1ecf1; padding: 15px; border: 1px solid #bee5eb; border-radius: 5px; margin: 10px 0;'>";
echo "<h4>✅ Enhanced ID Validation Features:</h4>";
echo "<ul>";
echo "<li>✅ Validates against <strong>Current Property Owner</strong> name</li>";
echo "<li>✅ Validates against <strong>New Property Owner</strong> name (if changing ownership)</li>";
echo "<li>✅ Handles <strong>Last Name, First Name, Middle Name/Initial</strong> formats</li>";
echo "<li>✅ Works with <strong>different name orders</strong> and <strong>missing middle names</strong></li>";
echo "<li>✅ Provides <strong>detailed match information</strong> for debugging</li>";
echo "</ul>";
echo "</div>";

// Simulate the name matching logic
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
    if (matchLastFirstMiddleFormat($namePartsA, $namePartsB)) {
        return ['match' => true, 'format' => 'Last, First Middle format'];
    }
    if (matchLastFirstMiddleFormat($namePartsB, $namePartsA)) {
        return ['match' => true, 'format' => 'First Middle Last format'];
    }
    if (matchDirectFormat($namePartsA, $namePartsB)) {
        return ['match' => true, 'format' => 'Direct format match'];
    }
    if (matchWithoutMiddle($namePartsA, $namePartsB)) {
        return ['match' => true, 'format' => 'Missing middle name'];
    }
    if (matchWithoutMiddle($namePartsB, $namePartsA)) {
        return ['match' => true, 'format' => 'Missing middle name (reversed)'];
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

function normalizeText($text) {
    $t = strtolower(trim($text));
    $t = preg_replace('/[^a-z0-9\s]/', ' ', $t);
    $t = preg_replace('/\s+/', ' ', $t);
    return trim($t);
}

function matchLastFirstMiddleFormat($nameA, $nameB) {
    if (count($nameA) >= 2 && count($nameB) >= 3) {
        if (strcasecmp($nameA[1], $nameB[0]) === 0 && strcasecmp($nameA[0], $nameB[count($nameB)-1]) === 0) {
            return true;
        }
    }
    return false;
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
        // Create arrays of all possible name combinations for both names
        $permutationsA = getPermutations($nameA);
        $permutationsB = getPermutations($nameB);
        
        // Check if any permutation matches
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
