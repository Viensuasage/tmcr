<?php
/**
 * Debug ID Validation Issues
 * This script will help identify why ID validation is failing
 */

echo "<h2>ID Validation Debug Tool</h2>";

// Test the OCR endpoint directly
echo "<h3>1. Testing OCR Endpoint</h3>";

$ocrUrl = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/ocr/process_id.php';

// Test with GET request (debug mode)
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 10
    ]
]);

$response = @file_get_contents($ocrUrl, false, $context);
if ($response !== false) {
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        echo "✅ OCR endpoint is accessible<br>";
        echo "<h4>Debug Information:</h4>";
        echo "<pre>" . print_r($data, true) . "</pre>";
    } else {
        echo "❌ OCR endpoint returned invalid data<br>";
        echo "Response: " . htmlspecialchars($response) . "<br>";
    }
} else {
    echo "❌ OCR endpoint not accessible<br>";
    echo "Error: " . error_get_last()['message'] . "<br>";
}

echo "<hr>";

// Test name matching directly
echo "<h3>2. Name Matching Test</h3>";

// Common name formats that might cause issues
$testNames = [
    "MA MONIZA MAGNO",
    "Ma Moniza Magno", 
    "MAGNO, MA MONIZA",
    "Ma, Moniza Magno",
    "MA-MONIZA MAGNO",
    "Ma.Moniza.Magno"
];

echo "<h4>Testing Name Normalization:</h4>";
echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
echo "<tr><th>Original Name</th><th>Normalized Name</th><th>Name Parts</th></tr>";

foreach ($testNames as $name) {
    $normalized = normalizeText($name);
    $parts = array_filter(explode(' ', $normalized), fn($t) => strlen($t) > 1);
    
    echo "<tr>";
    echo "<td>$name</td>";
    echo "<td>$normalized</td>";
    echo "<td>" . implode(', ', $parts) . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<hr>";

// Test specific name matching scenarios
echo "<h3>3. Specific Name Matching Scenarios</h3>";

$testCases = [
    ["MA MONIZA MAGNO", "Ma Moniza Magno", "Case variation"],
    ["MA MONIZA MAGNO", "MAGNO, MA MONIZA", "Order variation"],
    ["MA MONIZA MAGNO", "Ma, Moniza Magno", "Comma variation"],
];

echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
echo "<tr><th>ID Name</th><th>Database Name</th><th>Test Type</th><th>Match Result</th></tr>";

foreach ($testCases as $testCase) {
    $idName = $testCase[0];
    $dbName = $testCase[1];
    $testType = $testCase[2];
    
    $result = testNameMatching($idName, $dbName);
    $status = $result['match'] ? '✅ MATCH' : '❌ NO MATCH';
    
    echo "<tr>";
    echo "<td>$idName</td>";
    echo "<td>$dbName</td>";
    echo "<td>$testType</td>";
    echo "<td>$status (" . $result['format'] . ")</td>";
    echo "</tr>";
}

echo "</table>";

echo "<hr>";

// Test form data structure
echo "<h3>4. Form Data Structure Test</h3>";

echo "<h4>Expected Form Data for ID Validation:</h4>";
echo "<ul>";
echo "<li><strong>validation_mode:</strong> 'current_only' or 'both'</li>";
echo "<li><strong>current_full_name:</strong> Should contain current owner's full name</li>";
echo "<li><strong>current_address:</strong> Should contain current owner's address</li>";
echo "<li><strong>current_tdn:</strong> Should contain TDN number</li>";
echo "<li><strong>new_owner_*:</strong> Only if changing ownership</li>";
echo "</ul>";

echo "<h4>Test Form Data:</h4>";
echo "<form method='post' enctype='multipart/form-data'>";
echo "<input type='hidden' name='test_mode' value='1'>";
echo "<input type='file' name='test_id' accept='image/*'>";
echo "<input type='text' name='current_full_name' placeholder='Current Owner Full Name' style='width: 300px; margin: 5px;'>";
echo "<input type='text' name='current_address' placeholder='Current Owner Address' style='width: 300px; margin: 5px;'>";
echo "<input type='text' name='current_tdn' placeholder='TDN Number' style='width: 300px; margin: 5px;'>";
echo "<br><button type='submit' style='margin: 10px; padding: 10px;'>Test ID Validation</button>";
echo "</form>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_mode'])) {
    echo "<h4>Form Data Received:</h4>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    
    if (isset($_FILES['test_id'])) {
        echo "<h4>File Upload Info:</h4>";
        echo "<pre>" . print_r($_FILES['test_id'], true) . "</pre>";
    }
}

echo "<hr>";
echo "<h3>5. Recommendations</h3>";
echo "<ul>";
echo "<li>Check browser console for JavaScript errors during validation</li>";
echo "<li>Verify that current_owner_full_name field is populated correctly</li>";
echo "<li>Ensure OCR endpoint is accessible and working</li>";
echo "<li>Test with different name formats to identify patterns</li>";
echo "</ul>";

// Helper functions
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
    $normalizedA = normalizeText($nameA);
    $normalizedB = normalizeText($nameB);
    
    // Simple direct comparison first
    if ($normalizedA === $normalizedB) {
        return ['match' => true, 'format' => 'Direct match'];
    }
    
    // Check if one contains the other
    if (strpos($normalizedA, $normalizedB) !== false || strpos($normalizedB, $normalizedA) !== false) {
        return ['match' => true, 'format' => 'Contains match'];
    }
    
    // Check name parts
    $partsA = array_filter(explode(' ', $normalizedA), fn($t) => strlen($t) > 1);
    $partsB = array_filter(explode(' ', $normalizedB), fn($t) => strlen($t) > 1);
    
    $matches = 0;
    foreach ($partsA as $partA) {
        foreach ($partsB as $partB) {
            if ($partA === $partB) {
                $matches++;
                break;
            }
        }
    }
    
    if ($matches >= 2) {
        return ['match' => true, 'format' => 'Name parts match (' . $matches . ' parts)'];
    }
    
    return ['match' => false, 'format' => 'No match'];
}
?>

