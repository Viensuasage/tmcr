<?php
/**
 * Test ML Service Connection
 * Debug the connection between PHP and Flask
 */

echo "<h2>🔧 ML Service Connection Test</h2>";

// Test direct cURL to Flask
$url = 'http://localhost:5000/api/test';
echo "<h3>Testing: $url</h3>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_USERAGENT, 'PHP-Unit-Value-Forecasting-Client');

$result = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "HTTP Code: $http_code<br>";
echo "cURL Error: " . ($error ?: 'None') . "<br>";
echo "Response: " . htmlspecialchars($result) . "<br>";

if ($http_code === 200 && !empty($result)) {
    $data = json_decode($result, true);
    if ($data) {
        echo "✅ Flask server is working!<br>";
        echo "Status: " . ($data['status'] ?? 'Unknown') . "<br>";
        echo "Message: " . ($data['message'] ?? 'Unknown') . "<br>";
    } else {
        echo "❌ Invalid JSON response<br>";
    }
} else {
    echo "❌ Flask server not responding<br>";
}

echo "<br><h3>Testing ML Integration Class:</h3>";

// Test the ML integration class
require_once 'ml_integration.php';
$ml = new MLIntegration();

if ($ml->isMLServiceAvailable()) {
    echo "✅ ML Integration class says service is available<br>";
} else {
    echo "❌ ML Integration class says service is unavailable<br>";
}

echo "<br><h3>Testing Forecast Endpoint:</h3>";

// Test the forecast endpoint
$forecast_url = 'http://localhost:5000/php-integration/forecast-unit-value';
$post_data = json_encode([
    'area' => 100,
    'property_type' => 'residential',
    'property_kind' => 'land',
    'months_ahead' => 12
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $forecast_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

$forecast_result = curl_exec($ch);
$forecast_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$forecast_error = curl_error($ch);
curl_close($ch);

echo "Forecast HTTP Code: $forecast_http_code<br>";
echo "Forecast cURL Error: " . ($forecast_error ?: 'None') . "<br>";
echo "Forecast Response: " . htmlspecialchars($forecast_result) . "<br>";

if ($forecast_http_code === 200 && !empty($forecast_result)) {
    $forecast_data = json_decode($forecast_result, true);
    if ($forecast_data && isset($forecast_data['success'])) {
        echo "✅ Forecast endpoint working<br>";
        if ($forecast_data['success']) {
            echo "Forecast: ₱" . number_format($forecast_data['unit_value_forecast'], 2) . "/sqm<br>";
        } else {
            echo "Forecast Error: " . ($forecast_data['error'] ?? 'Unknown') . "<br>";
        }
    } else {
        echo "❌ Invalid forecast response<br>";
    }
} else {
    echo "❌ Forecast endpoint not responding<br>";
}
?>
