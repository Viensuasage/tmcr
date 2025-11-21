<?php
/**
 * Quick Flask Server Test
 */

echo "<h2>🔧 Quick Flask Server Test</h2>";

// Test 1: Basic connectivity
echo "<h3>Test 1: Flask Server Status</h3>";
$url = "http://localhost:5000/api/test";
$response = @file_get_contents($url);

if ($response) {
    $data = json_decode($response, true);
    if ($data && isset($data['status'])) {
        echo "✅ Flask server is running!<br>";
        echo "Response: " . $data['message'] . "<br>";
    } else {
        echo "❌ Flask server response invalid<br>";
        echo "Raw response: " . htmlspecialchars(substr($response, 0, 200)) . "<br>";
    }
} else {
    echo "❌ Flask server not accessible<br>";
    echo "Make sure Flask server is running: py flask_app\\app.py<br>";
}

// Test 2: PHP Integration endpoint
echo "<h3>Test 2: PHP Integration Endpoint</h3>";
$integration_url = "http://localhost:5000/php-integration/forecast-unit-value";
$integration_response = @file_get_contents($integration_url);

if ($integration_response) {
    $data = json_decode($integration_response, true);
    if ($data && isset($data['success'])) {
        echo "✅ PHP Integration endpoint working!<br>";
        echo "Unit Value Forecast: ₱" . number_format($data['unit_value_forecast'], 2) . "<br>";
    } else {
        echo "❌ PHP Integration endpoint error<br>";
        echo "Raw response: " . htmlspecialchars(substr($integration_response, 0, 200)) . "<br>";
    }
} else {
    echo "❌ PHP Integration endpoint not accessible<br>";
}

// Test 3: ML Integration class
echo "<h3>Test 3: ML Integration Class</h3>";

if (file_exists('ml_integration.php')) {
    echo "✅ ml_integration.php exists<br>";
    
    require_once 'ml_integration.php';
    $ml = new MLIntegration();
    
    if ($ml->isMLServiceAvailable()) {
        echo "✅ ML Integration service check passed<br>";
        
        // Test a sample forecast
        $test_data = [
            'area' => 100,
            'property_type' => 'residential',
            'property_kind' => 'land',
            'months_ahead' => 12
        ];
        
        $forecast = $ml->getUnitValueForecast($test_data);
        if ($forecast && isset($forecast['success']) && $forecast['success']) {
            echo "✅ Sample forecast working: ₱" . number_format($forecast['unit_value_forecast'], 2) . "/sqm<br>";
        } else {
            echo "❌ Sample forecast failed: " . ($forecast['error'] ?? 'Unknown error') . "<br>";
        }
    } else {
        echo "❌ ML Integration service check failed<br>";
    }
} else {
    echo "❌ ml_integration.php not found<br>";
}

echo "<br><strong>🎯 Next Steps:</strong><br>";
echo "1. If Flask server is not running, start it: <code>py flask_app\\app.py</code><br>";
echo "2. If Flask is running but PHP can't connect, check firewall/antivirus<br>";
echo "3. Try accessing Flask dashboard: <a href='http://localhost:5000' target='_blank'>http://localhost:5000</a><br>";
echo "4. Refresh the owner properties page after fixing<br>";
?>
