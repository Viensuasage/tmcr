<?php
/**
 * Test AJAX Forecast Endpoint
 * This tests the exact same endpoint that the JavaScript uses
 */

echo "<h2>🔧 Test AJAX Forecast Endpoint</h2>";

// Simulate the exact same request that JavaScript makes
$_POST['area'] = 100;
$_POST['property_type'] = 'residential';
$_POST['property_kind'] = 'land';
$_POST['months_ahead'] = 12;

echo "<h3>Testing: ml_integration.php?action=unit_value_forecast</h3>";

// Test the ML integration class directly
require_once 'ml_integration.php';
$ml = new MLIntegration();

if ($ml->isMLServiceAvailable()) {
    echo "✅ ML Service is available<br>";
    
    // Test the exact same data that JavaScript sends
    $property_data = [
        'area' => 100,
        'property_type' => 'residential',
        'property_kind' => 'land',
        'months_ahead' => 12
    ];
    
    $forecast = $ml->getUnitValueForecast($property_data);
    
    if ($forecast && isset($forecast['success']) && $forecast['success']) {
        echo "✅ Forecast working: ₱" . number_format($forecast['unit_value_forecast'], 2) . "/sqm<br>";
        echo "✅ Response: " . json_encode($forecast) . "<br>";
    } else {
        echo "❌ Forecast failed: " . ($forecast['error'] ?? 'Unknown error') . "<br>";
        echo "❌ Response: " . json_encode($forecast) . "<br>";
    }
} else {
    echo "❌ ML Service not available<br>";
}

// Test the AJAX endpoint directly
echo "<h3>Testing AJAX Endpoint Directly</h3>";

// Test the AJAX endpoint by making a direct request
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
echo "AJAX Response: " . htmlspecialchars($response) . "<br>";

if ($httpCode === 200 && !empty($response)) {
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        if ($data['success']) {
            echo "✅ AJAX endpoint working<br>";
            echo "Forecast: ₱" . number_format($data['unit_value_forecast'], 2) . "/sqm<br>";
        } else {
            echo "❌ AJAX endpoint returned error: " . ($data['error'] ?? 'Unknown error') . "<br>";
        }
    } else {
        echo "❌ AJAX endpoint returned invalid response<br>";
    }
} else {
    echo "❌ AJAX endpoint failed (HTTP $httpCode)<br>";
}

echo "<br><strong>🎯 Next Steps:</strong><br>";
echo "1. If AJAX endpoint is working, the issue is in the JavaScript<br>";
echo "2. If AJAX endpoint is failing, the issue is in ml_integration.php<br>";
echo "3. Check browser console for JavaScript errors<br>";
echo "4. Try the owner properties page again<br>";
?>
