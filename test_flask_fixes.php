<?php
/**
 * Test Flask API Fixes
 * This script tests the fixed Flask endpoints
 */

echo "<h2>🔧 Testing Flask API Fixes</h2>";

// Test 1: Basic Flask server
echo "<h3>Test 1: Flask Server Status</h3>";
$url = "http://localhost:5000/api/test";
$response = @file_get_contents($url);
if ($response) {
    $data = json_decode($response, true);
    echo "✅ Flask server is working!<br>";
    echo "Response: " . $data['message'] . "<br>";
} else {
    echo "❌ Flask server not accessible<br>";
}

// Test 2: Dashboard endpoint
echo "<h3>Test 2: Dashboard Endpoint</h3>";
$url = "http://localhost:5000/api/unit-value-dashboard";
$response = @file_get_contents($url);
if ($response) {
    $data = json_decode($response, true);
    if ($data['success']) {
        echo "✅ Dashboard endpoint working!<br>";
        echo "Total Properties: " . $data['insights']['total_properties'] . "<br>";
        echo "Properties with Coordinates: " . $data['insights']['properties_with_coordinates'] . "<br>";
        echo "Average Area: " . $data['insights']['average_area'] . "<br>";
    } else {
        echo "❌ Dashboard endpoint error: " . $data['error'] . "<br>";
    }
} else {
    echo "❌ Dashboard endpoint not accessible<br>";
}

// Test 3: PHP Integration endpoint (GET)
echo "<h3>Test 3: PHP Integration Endpoint (GET)</h3>";
$url = "http://localhost:5000/php-integration/forecast-unit-value";
$response = @file_get_contents($url);
if ($response) {
    $data = json_decode($response, true);
    if ($data['success']) {
        echo "✅ PHP Integration endpoint working!<br>";
        echo "Unit Value Forecast: ₱" . number_format($data['unit_value_forecast'], 2) . "<br>";
    } else {
        echo "❌ PHP Integration endpoint error: " . $data['error'] . "<br>";
    }
} else {
    echo "❌ PHP Integration endpoint not accessible<br>";
}

// Test 4: PHP Integration endpoint (POST)
echo "<h3>Test 4: PHP Integration Endpoint (POST)</h3>";
$postData = json_encode([
    'area' => 100,
    'property_type' => 'residential',
    'property_kind' => 'land',
    'months_ahead' => 12
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "http://localhost:5000/php-integration/forecast-unit-value");
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response && $httpCode == 200) {
    $data = json_decode($response, true);
    if ($data['success']) {
        echo "✅ PHP Integration POST working!<br>";
        echo "Unit Value Forecast: ₱" . number_format($data['unit_value_forecast'], 2) . "<br>";
    } else {
        echo "❌ PHP Integration POST error: " . $data['error'] . "<br>";
    }
} else {
    echo "❌ PHP Integration POST failed (HTTP $httpCode)<br>";
}

echo "<br><strong>🎯 Next Steps:</strong><br>";
echo "1. If all tests pass, your Flask API is working!<br>";
echo "2. Try the main test: <a href='test_unit_value_forecast.php'>test_unit_value_forecast.php</a><br>";
echo "3. Try the ML integration: <a href='ml_integration.php'>ml_integration.php</a><br>";
?>
