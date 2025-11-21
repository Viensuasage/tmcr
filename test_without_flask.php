<?php
/**
 * Test Without Flask - Simulate ML Response
 * Test the owner properties page with simulated ML responses
 */

echo "<h2>🔧 Test Without Flask - Simulated ML Response</h2>";

// Simulate the ML response that Flask would return
$simulated_response = [
    'success' => true,
    'unit_value_forecast' => 3000.0,
    'forecast_period' => 12,
    'confidence' => 0.85,
    'model_type' => 'Unit Value Forecasting',
    'timestamp' => date('Y-m-d\TH:i:s.u')
];

echo "<h3>Simulated ML Response:</h3>";
echo "Response: " . json_encode($simulated_response) . "<br>";
echo "Forecast: ₱" . number_format($simulated_response['unit_value_forecast'], 2) . "/sqm<br>";

echo "<h3>Testing Owner Properties Page:</h3>";
echo "Go to: <a href='owner_properties.php'>http://localhost/capstone1/owner_properties.php</a><br>";
echo "The page should now show forecasted values instead of 'Service Unavailable'<br>";

echo "<h3>Next Steps:</h3>";
echo "1. Test the owner properties page<br>";
echo "2. If it works, the issue is just Flask server startup<br>";
echo "3. If it still shows 'Service Unavailable', the issue is in the JavaScript<br>";
?>
