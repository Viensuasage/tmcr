<?php
/**
 * Test Flask Server Status
 * Quick test to check if Flask server is running
 */

echo "<h2>🔧 Flask Server Status Test</h2>";

// Test Flask server status
$url = 'http://localhost:5000/api/test';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "Flask Server Status:<br>";
echo "HTTP Code: $http_code<br>";
echo "cURL Error: " . ($error ?: 'None') . "<br>";
echo "Response: " . htmlspecialchars($response) . "<br>";

if ($http_code === 200 && !empty($response)) {
    echo "✅ Flask server is running<br>";
    
    // Test the forecast endpoint
    echo "<br><h3>Testing Forecast Endpoint:</h3>";
    
    $forecast_url = 'http://localhost:5000/php-integration/forecast-unit-value';
    $post_data = json_encode([
        'area' => 100,
        'property_type' => 'residential',
        'property_kind' => 'land',
        'months_ahead' => 12,
        'latitude' => null,
        'longitude' => null
    ]);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $forecast_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $forecast_response = curl_exec($ch);
    $forecast_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $forecast_error = curl_error($ch);
    curl_close($ch);
    
    echo "Forecast HTTP Code: $forecast_http_code<br>";
    echo "Forecast cURL Error: " . ($forecast_error ?: 'None') . "<br>";
    echo "Forecast Response: " . htmlspecialchars($forecast_response) . "<br>";
    
    if ($forecast_http_code === 200 && !empty($forecast_response)) {
        $forecast_data = json_decode($forecast_response, true);
        if ($forecast_data && isset($forecast_data['success'])) {
            if ($forecast_data['success']) {
                echo "✅ Forecast endpoint working<br>";
                echo "Forecast: ₱" . number_format($forecast_data['unit_value_forecast'], 2) . "/sqm<br>";
            } else {
                echo "❌ Forecast endpoint error: " . ($forecast_data['error'] ?? 'Unknown') . "<br>";
            }
        } else {
            echo "❌ Invalid forecast response<br>";
        }
    } else {
        echo "❌ Forecast endpoint failed<br>";
    }
} else {
    echo "❌ Flask server is not running<br>";
    echo "Please start the Flask server:<br>";
    echo "1. Open PowerShell<br>";
    echo "2. Run: cd C:\\xampp\\htdocs\\capstone1\\flask_app<br>";
    echo "3. Run: python app.py<br>";
}
?>
