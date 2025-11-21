<?php
/**
 * Test GET endpoint for PHP Integration
 */

echo "<h2>🔧 Testing GET Endpoint</h2>";

// Test GET request to PHP integration endpoint
$url = "http://localhost:5000/php-integration/forecast-unit-value?area=100&property_type=residential&property_kind=land&months_ahead=12";

echo "<h3>Testing URL: $url</h3>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_HTTPGET, true);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<strong>HTTP Code:</strong> $http_code<br>";
echo "<strong>cURL Error:</strong> " . ($error ?: 'None') . "<br>";

if ($response) {
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        if ($data['success']) {
            echo "✅ GET endpoint working!<br>";
            echo "Unit Value Forecast: ₱" . number_format($data['unit_value_forecast'], 2) . "<br>";
        } else {
            echo "❌ GET endpoint error: " . $data['error'] . "<br>";
        }
    } else {
        echo "❌ Invalid JSON response<br>";
        echo "Raw response: " . htmlspecialchars($response) . "<br>";
    }
} else {
    echo "❌ No response received<br>";
}

echo "<br><strong>🎯 Next Steps:</strong><br>";
echo "1. If GET works, try the main test: <a href='test_unit_value_forecast.php'>test_unit_value_forecast.php</a><br>";
echo "2. If still failing, check Flask server console for errors<br>";
?>
