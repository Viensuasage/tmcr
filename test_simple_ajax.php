<?php
/**
 * Test Simple AJAX Endpoint
 * Test the simplified AJAX endpoint
 */

echo "<h2>🔧 Simple AJAX Endpoint Test</h2>";

// Test the simple AJAX endpoint
$url = 'http://localhost/capstone1/ml_ajax_simple.php';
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
            echo "✅ Simple AJAX endpoint working<br>";
            echo "Forecast: ₱" . number_format($data['unit_value_forecast'], 2) . "/sqm<br>";
        } else {
            echo "❌ Simple AJAX endpoint error: " . ($data['error'] ?? 'Unknown') . "<br>";
        }
    } else {
        echo "❌ Invalid response<br>";
    }
} else {
    echo "❌ Simple AJAX endpoint failed<br>";
}
?>
