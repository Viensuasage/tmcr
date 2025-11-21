<?php
// Simple test to check PIN generation
echo "<h2>Testing PIN Generation</h2>";

// Test data
$testData = ['basePIN' => '144-02-0016']; // DON JORGE L. ARANETA

echo "<p>Testing with base PIN: " . $testData['basePIN'] . "</p>";

// Simulate the request
$url = 'get_next_pin_simple.php';
$data = json_encode($testData);

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($data)
        ],
        'content' => $data
    ]
]);

try {
    $response = file_get_contents($url, false, $context);
    
    if ($response === false) {
        echo "<p style='color: red;'>Failed to get response from get_next_pin_simple.php</p>";
    } else {
        echo "<p><strong>Raw Response:</strong></p>";
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
        
        $jsonData = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            echo "<p><strong>Parsed JSON:</strong></p>";
            echo "<pre>" . print_r($jsonData, true) . "</pre>";
            
            if (isset($jsonData['nextPIN'])) {
                echo "<p style='color: green;'>✅ Success! Next PIN: " . $jsonData['nextPIN'] . "</p>";
            } elseif (isset($jsonData['error'])) {
                echo "<p style='color: red;'>❌ Error: " . $jsonData['error'] . "</p>";
            } else {
                echo "<p style='color: orange;'>⚠️ Unexpected response format</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Invalid JSON response: " . json_last_error_msg() . "</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='add_owner.php'>Back to Add Owner Form</a></p>";
?>
