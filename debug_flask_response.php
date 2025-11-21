<?php
/**
 * Debug Flask Response
 * This script checks what Flask is actually returning
 */

echo "<h2>🔧 Debug Flask Response</h2>";

// Test 1: Check Flask dashboard
echo "<h3>Test 1: Flask Dashboard</h3>";
$url = "http://localhost:5000";
$response = @file_get_contents($url);

if ($response) {
    echo "✅ Flask server is accessible<br>";
    echo "Response length: " . strlen($response) . " characters<br>";
    echo "First 200 characters: " . htmlspecialchars(substr($response, 0, 200)) . "<br>";
} else {
    echo "❌ Flask server not accessible<br>";
}

// Test 2: Check API endpoint
echo "<h3>Test 2: API Endpoint</h3>";
$api_url = "http://localhost:5000/api/test";
$api_response = @file_get_contents($api_url);

if ($api_response) {
    echo "✅ API endpoint accessible<br>";
    echo "Response: " . htmlspecialchars($api_response) . "<br>";
    
    // Check if it's valid JSON
    $data = json_decode($api_response, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        echo "✅ Valid JSON response<br>";
    } else {
        echo "❌ Invalid JSON: " . json_last_error_msg() . "<br>";
    }
} else {
    echo "❌ API endpoint not accessible<br>";
}

// Test 3: Check PHP Integration endpoint
echo "<h3>Test 3: PHP Integration Endpoint</h3>";
$integration_url = "http://localhost:5000/php-integration/forecast-unit-value";
$integration_response = @file_get_contents($integration_url);

if ($integration_response) {
    echo "✅ PHP Integration endpoint accessible<br>";
    echo "Response: " . htmlspecialchars($integration_response) . "<br>";
    
    // Check if it's valid JSON
    $data = json_decode($integration_response, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        echo "✅ Valid JSON response<br>";
    } else {
        echo "❌ Invalid JSON: " . json_last_error_msg() . "<br>";
    }
} else {
    echo "❌ PHP Integration endpoint not accessible<br>";
}

echo "<br><strong>🎯 Next Steps:</strong><br>";
echo "1. If Flask is returning HTML instead of JSON, there's a server issue<br>";
echo "2. If Flask is not accessible, restart the server<br>";
echo "3. Check the Flask server console for errors<br>";
?>
