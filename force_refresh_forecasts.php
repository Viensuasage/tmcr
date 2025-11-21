<?php
/**
 * Force Refresh Forecasts
 * This script forces a refresh of the forecasts
 */

echo "<h2>🔄 Force Refresh Forecasts</h2>";

// Test ML Integration
require_once 'ml_integration.php';
$ml = new MLIntegration();

if ($ml->isMLServiceAvailable()) {
    echo "✅ ML Service is available<br>";
    
    // Test forecast
    $test_data = [
        'area' => 100,
        'property_type' => 'residential',
        'property_kind' => 'land',
        'months_ahead' => 12
    ];
    
    $forecast = $ml->getUnitValueForecast($test_data);
    
    if ($forecast && isset($forecast['success']) && $forecast['success']) {
        echo "✅ Forecast working: ₱" . number_format($forecast['unit_value_forecast'], 2) . "/sqm<br>";
        echo "<br><strong>🎯 Solution:</strong><br>";
        echo "1. <strong>Clear browser cache:</strong> Press Ctrl+Shift+Delete<br>";
        echo "2. <strong>Hard refresh:</strong> Press Ctrl+F5 on owner properties page<br>";
        echo "3. <strong>Try incognito mode:</strong> Open in private/incognito window<br>";
        echo "4. <strong>Wait 2 seconds:</strong> Auto-loading should work<br>";
        echo "5. <strong>Click 'Load All Forecasts':</strong> Manual loading<br>";
        
        echo "<br><strong>🔧 JavaScript Fix:</strong><br>";
        echo "If still not working, add this to browser console:<br>";
        echo "<code>loadAllForecasts();</code><br>";
        
    } else {
        echo "❌ Forecast failed: " . ($forecast['error'] ?? 'Unknown error') . "<br>";
    }
} else {
    echo "❌ ML Service not available<br>";
}

echo "<br><strong>📱 Try These Steps:</strong><br>";
echo "1. <a href='owner_properties.php' target='_blank'>Go to Owner Properties</a><br>";
echo "2. Press Ctrl+F5 to hard refresh<br>";
echo "3. Wait 2 seconds for auto-loading<br>";
echo "4. Click 'Load All Forecasts' button<br>";
echo "5. Individual 'Get Forecast' buttons should work<br>";
?>
