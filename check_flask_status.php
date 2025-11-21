<?php
/**
 * Check Flask Server Status
 */

echo "<h2>🔧 Flask Server Status Check</h2>";

// Test 1: Basic connectivity
echo "<h3>Test 1: Basic Connectivity</h3>";
$url = "http://localhost:5000";
$response = @file_get_contents($url);

if ($response) {
    echo "✅ Flask server is accessible<br>";
    echo "Response length: " . strlen($response) . " characters<br>";
    
    // Check if it's HTML (dashboard) or JSON
    if (strpos($response, '<html') !== false) {
        echo "✅ Flask dashboard is loading (HTML response)<br>";
    } else {
        echo "⚠️ Unexpected response format<br>";
    }
} else {
    echo "❌ Flask server not accessible<br>";
    echo "Make sure Flask server is running: <code>py app.py</code><br>";
}

// Test 2: API endpoint
echo "<h3>Test 2: API Endpoint</h3>";
$api_url = "http://localhost:5000/api/test";
$api_response = @file_get_contents($api_url);

if ($api_response) {
    $data = json_decode($api_response, true);
    if ($data && isset($data['status'])) {
        echo "✅ API endpoint working<br>";
        echo "Response: " . $data['message'] . "<br>";
    } else {
        echo "❌ API endpoint returned invalid JSON<br>";
        echo "Raw response: " . htmlspecialchars(substr($api_response, 0, 200)) . "...<br>";
    }
} else {
    echo "❌ API endpoint not accessible<br>";
}

// Test 3: PHP Integration endpoint
echo "<h3>Test 3: PHP Integration Endpoint</h3>";
$integration_url = "http://localhost:5000/php-integration/forecast-unit-value";
$integration_response = @file_get_contents($integration_url);

if ($integration_response) {
    $data = json_decode($integration_response, true);
    if ($data && isset($data['success'])) {
        echo "✅ PHP Integration endpoint working<br>";
        echo "Unit Value Forecast: ₱" . number_format($data['unit_value_forecast'], 2) . "<br>";
    } else {
        echo "❌ PHP Integration endpoint returned invalid JSON<br>";
        echo "Raw response: " . htmlspecialchars(substr($integration_response, 0, 200)) . "...<br>";
    }
} else {
    echo "❌ PHP Integration endpoint not accessible<br>";
}

echo "<br><strong>🎯 Troubleshooting Steps:</strong><br>";
echo "1. Make sure Flask server is running: <code>py app.py</code><br>";
echo "2. Check Command Prompt for Flask errors<br>";
echo "3. Try accessing Flask dashboard: <a href='http://localhost:5000' target='_blank'>http://localhost:5000</a><br>";
echo "4. Restart Flask server if needed<br>";
?>
