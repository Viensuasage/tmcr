<?php
/**
 * Test Fixed ML Integration
 * Test the fixed ML integration with debug logging
 */

echo "<h2>🔧 Fixed ML Integration Test</h2>";

// Test the ML integration class directly
require_once 'ml_integration.php';
$ml = new MLIntegration();

$property_data = [
    'area' => 100,
    'property_type' => 'residential',
    'property_kind' => 'land',
    'months_ahead' => 12,
    'latitude' => null,
    'longitude' => null
];

echo "<h3>Testing Direct Forecast:</h3>";
echo "Property Data: " . json_encode($property_data) . "<br>";

$forecast = $ml->getUnitValueForecast($property_data);
echo "Forecast Result: " . json_encode($forecast) . "<br>";

if ($forecast && isset($forecast['success'])) {
    if ($forecast['success']) {
        echo "✅ Direct forecast working<br>";
        echo "Forecast: ₱" . number_format($forecast['unit_value_forecast'], 2) . "/sqm<br>";
    } else {
        echo "❌ Direct forecast error: " . ($forecast['error'] ?? 'Unknown') . "<br>";
    }
} else {
    echo "❌ Invalid forecast response<br>";
}

echo "<br><h3>Testing AJAX Endpoint:</h3>";

// Test the AJAX endpoint
$url = 'http://localhost/capstone1/ml_integration.php?action=unit_value_forecast';
$postData = http_build_query([
    'area' => 100,
    'property_type' => 'residential',
    'property_kind' => 'land',
    'months_ahead' => 12
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $httpCode<br>";
echo "Response: " . htmlspecialchars($response) . "<br>";

if ($httpCode === 200 && !empty($response)) {
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        if ($data['success']) {
            echo "✅ AJAX endpoint working<br>";
            echo "Forecast: ₱" . number_format($data['unit_value_forecast'], 2) . "/sqm<br>";
        } else {
            echo "❌ AJAX endpoint error: " . ($data['error'] ?? 'Unknown') . "<br>";
        }
    } else {
        echo "❌ Invalid AJAX response<br>";
    }
} else {
    echo "❌ AJAX endpoint failed<br>";
}

echo "<br><h3>Check Error Logs:</h3>";
echo "Check your PHP error log for detailed debug information.<br>";
echo "Look for 'ML Forecast' entries to see what's happening.<br>";
?>
