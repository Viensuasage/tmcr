<?php
/**
 * Test Owner Unit Value Forecasting Display
 * This page tests the enhanced forecasting display in owner account
 */

echo "<h2>🏠 Testing Owner Unit Value Forecasting Display</h2>";

// Test 1: Check if owner_properties.php has the enhancements
echo "<h3>Test 1: Check Enhanced Owner Properties Page</h3>";

$owner_properties_file = 'owner_properties.php';
if (file_exists($owner_properties_file)) {
    $content = file_get_contents($owner_properties_file);
    
    // Check for enhancements
    $enhancements = [
        'text-center' => 'Centered forecast display',
        'loadAllForecasts' => 'Auto-load forecasts function',
        'Load All Forecasts' => 'Load All Forecasts button',
        'mb-1' => 'Improved spacing',
        'd-block' => 'Better text display'
    ];
    
    foreach ($enhancements as $feature => $description) {
        if (strpos($content, $feature) !== false) {
            echo "✅ $description<br>";
        } else {
            echo "❌ $description not found<br>";
        }
    }
    
} else {
    echo "❌ owner_properties.php file not found<br>";
}

// Test 2: Check ML Integration
echo "<h3>Test 2: Check ML Integration</h3>";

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
    echo "Make sure Flask server is running: py app.py<br>";
}

echo "<br><strong>🎯 Next Steps:</strong><br>";
echo "1. If all tests pass, your enhanced owner forecasting is ready!<br>";
echo "2. Login as owner and go to: <a href='owner_properties.php'>owner_properties.php</a><br>";
echo "3. Click 'Load All Forecasts' button to auto-load all forecasts<br>";
echo "4. Individual 'Get Forecast' buttons will show real-time forecasts<br>";
echo "5. Check the Flask dashboard: <a href='http://localhost:5000' target='_blank'>Flask Dashboard</a><br>";

echo "<br><strong>📋 Enhanced Features:</strong><br>";
echo "✅ Auto-loading forecasts for all properties<br>";
echo "✅ 'Load All Forecasts' button for manual loading<br>";
echo "✅ Improved forecast display with better styling<br>";
echo "✅ Centered forecast results<br>";
echo "✅ Better spacing and formatting<br>";
echo "✅ Real-time Unit Value Forecasting integration<br>";
?>
