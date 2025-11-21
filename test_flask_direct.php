<?php
/**
 * Test Flask Endpoint Directly
 * Test the Flask endpoint without any PHP wrapper
 */

echo "<h2>🔧 Direct Flask Endpoint Test</h2>";

// Test the Flask endpoint directly
$url = 'http://localhost:5000/php-integration/forecast-unit-value';
$post_data = json_encode([
    'area' => 100,
    'property_type' => 'residential',
    'property_kind' => 'land',
    'months_ahead' => 12,
    'latitude' => null,
    'longitude' => null
]);

echo "<h3>Testing Flask Endpoint:</h3>";
echo "URL: $url<br>";
echo "Data: " . htmlspecialchars($post_data) . "<br>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_USERAGENT, 'PHP-Unit-Value-Forecasting-Client');

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "HTTP Code: $http_code<br>";
echo "cURL Error: " . ($error ?: 'None') . "<br>";
echo "Response: " . htmlspecialchars($response) . "<br>";

if ($http_code === 200 && !empty($response)) {
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        if ($data['success']) {
            echo "✅ Flask endpoint working<br>";
            echo "Forecast: ₱" . number_format($data['unit_value_forecast'], 2) . "/sqm<br>";
        } else {
            echo "❌ Flask endpoint error: " . ($data['error'] ?? 'Unknown') . "<br>";
        }
    } else {
        echo "❌ Invalid Flask response<br>";
    }
} else {
    echo "❌ Flask endpoint failed<br>";
}

echo "<br><h3>Testing Flask with GET request:</h3>";

// Test with GET request
$get_url = 'http://localhost:5000/php-integration/forecast-unit-value?area=100&property_type=residential&property_kind=land&months_ahead=12';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $get_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

$get_response = curl_exec($ch);
$get_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$get_error = curl_error($ch);
curl_close($ch);

echo "GET HTTP Code: $get_http_code<br>";
echo "GET cURL Error: " . ($get_error ?: 'None') . "<br>";
echo "GET Response: " . htmlspecialchars($get_response) . "<br>";

if ($get_http_code === 200 && !empty($get_response)) {
    $get_data = json_decode($get_response, true);
    if ($get_data && isset($get_data['success'])) {
        if ($get_data['success']) {
            echo "✅ Flask GET endpoint working<br>";
            echo "Forecast: ₱" . number_format($get_data['unit_value_forecast'], 2) . "/sqm<br>";
        } else {
            echo "❌ Flask GET endpoint error: " . ($get_data['error'] ?? 'Unknown') . "<br>";
        }
    } else {
        echo "❌ Invalid Flask GET response<br>";
    }
} else {
    echo "❌ Flask GET endpoint failed<br>";
}
?>
