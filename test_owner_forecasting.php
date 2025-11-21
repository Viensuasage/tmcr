<?php
/**
 * Test Owner Unit Value Forecasting Integration
 * This page tests the Unit Value Forecasting in owner account
 */

echo "<h2>🏠 Testing Owner Unit Value Forecasting Integration</h2>";

// Test 1: Check if owner_properties.php exists and has the integration
echo "<h3>Test 1: Check Owner Properties Integration</h3>";

$owner_properties_file = 'owner_properties.php';
if (file_exists($owner_properties_file)) {
    $content = file_get_contents($owner_properties_file);
    
    // Check for ML integration
    if (strpos($content, 'require \'ml_integration.php\'') !== false) {
        echo "✅ ML Integration included<br>";
    } else {
        echo "❌ ML Integration not found<br>";
    }
    
    // Check for forecast column
    if (strpos($content, 'Forecasted Value') !== false) {
        echo "✅ Forecasted Value column added<br>";
    } else {
        echo "❌ Forecasted Value column not found<br>";
    }
    
    // Check for forecast button
    if (strpos($content, 'Get Forecast') !== false) {
        echo "✅ Get Forecast button added<br>";
    } else {
        echo "❌ Get Forecast button not found<br>";
    }
    
    // Check for forecast function
    if (strpos($content, 'function getForecast') !== false) {
        echo "✅ getForecast function added<br>";
    } else {
        echo "❌ getForecast function not found<br>";
    }
    
} else {
    echo "❌ owner_properties.php file not found<br>";
}

// Test 2: Check ML Integration service
echo "<h3>Test 2: Check ML Integration Service</h3>";

if (file_exists('ml_integration.php')) {
    echo "✅ ml_integration.php exists<br>";
    
    // Test the service availability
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
echo "1. If all tests pass, your owner Unit Value Forecasting is ready!<br>";
echo "2. Login as owner and go to: <a href='owner_properties.php'>owner_properties.php</a><br>";
echo "3. Click 'Get Forecast' button on any property to test<br>";
echo "4. Check the Flask dashboard: <a href='http://localhost:5000' target='_blank'>Flask Dashboard</a><br>";

echo "<br><strong>📋 Integration Summary:</strong><br>";
echo "✅ Added 'Forecasted Value' column to owner properties table<br>";
echo "✅ Added 'Get Forecast' button for each property<br>";
echo "✅ Integrated ML service for real-time forecasting<br>";
echo "✅ Added JavaScript function to handle forecast requests<br>";
echo "✅ Connected to Flask Unit Value Forecasting API<br>";
?>
