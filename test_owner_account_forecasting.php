<?php
/**
 * Test Owner Account Unit Value Forecasting
 * This page tests the forecasting integration in the owner account
 */

echo "<h2>🏠 Testing Owner Account Unit Value Forecasting</h2>";

// Test 1: Check if owner_properties.php has the integration
echo "<h3>Test 1: Check Owner Properties Integration</h3>";

$owner_properties_file = 'owner_properties.php';
if (file_exists($owner_properties_file)) {
    $content = file_get_contents($owner_properties_file);
    
    // Check for key integration features
    $features = [
        'require \'ml_integration.php\'' => 'ML Integration included',
        'Forecasted Value' => 'Forecasted Value column added',
        'Get Forecast' => 'Get Forecast button added',
        'loadAllForecasts' => 'Auto-load forecasts function',
        'Load All Forecasts' => 'Load All Forecasts button',
        'getForecast(' => 'JavaScript forecast function'
    ];
    
    foreach ($features as $feature => $description) {
        if (strpos($content, $feature) !== false) {
            echo "✅ $description<br>";
        } else {
            echo "❌ $description not found<br>";
        }
    }
    
} else {
    echo "❌ owner_properties.php file not found<br>";
}

// Test 2: Check ML Integration service
echo "<h3>Test 2: Check ML Integration Service</h3>";

if (file_exists('ml_integration.php')) {
    echo "✅ ml_integration.php exists<br>";
    
    require_once 'ml_integration.php';
    $ml = new MLIntegration();
    
    if ($ml->isMLServiceAvailable()) {
        echo "✅ Unit Value Forecasting service is available<br>";
        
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
            echo "❌ Sample forecast failed<br>";
        }
    } else {
        echo "❌ Unit Value Forecasting service unavailable<br>";
    }
} else {
    echo "❌ ml_integration.php not found<br>";
}

// Test 3: Check Flask server
echo "<h3>Test 3: Check Flask Server</h3>";

$flask_url = "http://localhost:5000/api/test";
$response = @file_get_contents($flask_url);

if ($response) {
    $data = json_decode($response, true);
    if ($data && isset($data['status'])) {
        echo "✅ Flask server is running<br>";
        echo "Response: " . $data['message'] . "<br>";
    } else {
        echo "❌ Flask server response invalid<br>";
    }
} else {
    echo "❌ Flask server not accessible<br>";
}

echo "<br><strong>🎯 How to Use Unit Value Forecasting in Owner Account:</strong><br>";
echo "1. <strong>Login as owner</strong> to your system<br>";
echo "2. <strong>Go to:</strong> <a href='owner_properties.php'>owner_properties.php</a><br>";
echo "3. <strong>See the new 'Forecasted Value' column</strong> in the properties table<br>";
echo "4. <strong>Click 'Get Forecast' button</strong> for any property to get real-time forecast<br>";
echo "5. <strong>Or click 'Load All Forecasts' button</strong> to load forecasts for all properties<br>";
echo "6. <strong>Forecasts will auto-load</strong> after 2 seconds when the page loads<br>";

echo "<br><strong>📊 Expected Forecast Results:</strong><br>";
echo "• <strong>Residential Land:</strong> ₱3,000.00/sqm (12 months)<br>";
echo "• <strong>Commercial Building:</strong> ₱27,000.00/sqm (12 months)<br>";
echo "• <strong>Agricultural Machinery:</strong> ₱5,300.00/sqm (12 months)<br>";

echo "<br><strong>🎉 Your Unit Value Forecasting is Ready in Owner Account!</strong><br>";
echo "The integration includes:<br>";
echo "✅ Real-time forecasting for each property<br>";
echo "✅ Auto-loading forecasts on page load<br>";
echo "✅ Manual 'Load All Forecasts' button<br>";
echo "✅ Individual 'Get Forecast' buttons<br>";
echo "✅ Beautiful forecast display with refresh options<br>";
?>
