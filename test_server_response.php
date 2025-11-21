<?php
// Simple test to check server response
echo "<h2>Server Response Test</h2>";

// Test the OCR endpoint directly
$url = 'ocr/process_id.php';

// Create a test image file
$testImagePath = 'uploads/test_server.jpg';
file_put_contents($testImagePath, 'dummy image content');

// Simulate POST request
$postData = [
    'validation_mode' => 'current_only',
    'current_full_name' => 'CANDELARIO, PAUL JOSHUA',
    'current_address' => 'Test Address',
    'current_tdn' => '123456789'
];

// Create CURL request
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, [
    'id_image' => new CURLFile($testImagePath, 'image/jpeg', 'test.jpg')
] + $postData);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: multipart/form-data'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<h3>HTTP Response Code: $httpCode</h3>";
echo "<h3>Raw Response:</h3>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

// Parse JSON response
$data = json_decode($response, true);
if ($data) {
    echo "<h3>Parsed Response:</h3>";
    echo "<pre>" . print_r($data, true) . "</pre>";
    
    // Check key fields
    echo "<h3>Key Validation:</h3>";
    echo "<p><strong>Success:</strong> " . ($data['success'] ? 'YES' : 'NO') . "</p>";
    echo "<p><strong>Fallback Mode:</strong> " . (isset($data['fallback_mode']) && $data['fallback_mode'] ? 'YES' : 'NO') . "</p>";
    
    if (isset($data['validation'])) {
        echo "<p><strong>Current Owner Match:</strong> " . ($data['validation']['current_owner_match'] ? 'YES' : 'NO') . "</p>";
        echo "<p><strong>Overall Match:</strong> " . ($data['validation']['overall_match'] ? 'YES' : 'NO') . "</p>";
        
        if (isset($data['validation']['debug_info']['fallback_mode'])) {
            echo "<p><strong>Debug Fallback Mode:</strong> " . ($data['validation']['debug_info']['fallback_mode'] ? 'YES' : 'NO') . "</p>";
        }
    }
    
    if (isset($data['warning'])) {
        echo "<p><strong>Warning:</strong> " . htmlspecialchars($data['warning']) . "</p>";
    }
} else {
    echo "<p>❌ Failed to parse JSON response</p>";
}

// Clean up
if (file_exists($testImagePath)) {
    unlink($testImagePath);
}
?>

