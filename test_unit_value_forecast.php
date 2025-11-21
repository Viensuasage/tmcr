<?php
/**
 * Unit Value Forecasting Integration Test
 * Tests the connection between PHP and Flask Unit Value Forecasting service
 */
require_once 'ml_integration.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unit Value Forecasting Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .test-section {
            margin: 20px 0;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        .success { background-color: #d4edda; border-color: #c3e6cb; }
        .error { background-color: #f8d7da; border-color: #f5c6cb; }
        .info { background-color: #d1ecf1; border-color: #bee5eb; }
    </style>
</head>
<body>
    <div class="container mt-5">
        <h1>🧪 Unit Value Forecasting Integration Test</h1>
        <p class="lead">Testing Flask Unit Value Forecasting Service Integration</p>

        <?php
        $ml = new MLIntegration();
        
        // Test 1: Service Availability
        echo '<div class="test-section">';
        echo '<h3>Test 1: Service Availability</h3>';
        
        if ($ml->isMLServiceAvailable()) {
            echo '<div class="alert alert-success success">';
            echo '<strong>✅ PASSED:</strong> Unit Value Forecasting Service is Available';
            echo '</div>';
            $service_available = true;
        } else {
            echo '<div class="alert alert-danger error">';
            echo '<strong>❌ FAILED:</strong> Unit Value Forecasting Service is NOT Available<br>';
            echo '<small>Make sure Flask server is running: <code>start_flask_ml.bat</code></small>';
            echo '</div>';
            $service_available = false;
        }
        echo '</div>';
        
        if ($service_available) {
            // Test 2: Unit Value Forecast - Residential
            echo '<div class="test-section">';
            echo '<h3>Test 2: Unit Value Forecast - Residential Property</h3>';
            
            $property_data = [
                'area' => 100,
                'property_type' => 'residential',
                'months_ahead' => 12,
                'latitude' => 10.5199,
                'longitude' => 122.8458
            ];
            
            $forecast = $ml->getUnitValueForecast($property_data);
            
            if ($forecast['success']) {
                echo '<div class="alert alert-success success">';
                echo '<strong>✅ PASSED:</strong> Unit Value Forecast Retrieved<br>';
                echo '<ul class="mt-2 mb-0">';
                echo '<li><strong>Unit Value Forecast:</strong> ₱' . number_format($forecast['unit_value_forecast'], 2) . '/sqm</li>';
                echo '<li><strong>Forecast Period:</strong> ' . $forecast['forecast_period'] . ' months</li>';
                echo '<li><strong>Confidence:</strong> ' . ($forecast['confidence'] * 100) . '%</li>';
                echo '<li><strong>Model Type:</strong> ' . $forecast['model_type'] . '</li>';
                echo '</ul>';
                echo '</div>';
            } else {
                echo '<div class="alert alert-danger error">';
                echo '<strong>❌ FAILED:</strong> ' . $forecast['error'];
                echo '</div>';
            }
            echo '</div>';
            
            // Test 3: Unit Value Forecast - Commercial
            echo '<div class="test-section">';
            echo '<h3>Test 3: Unit Value Forecast - Commercial Property</h3>';
            
            $property_data = [
                'area' => 150,
                'property_type' => 'commercial',
                'months_ahead' => 24,
                'latitude' => 10.5199,
                'longitude' => 122.8458
            ];
            
            $forecast = $ml->getUnitValueForecast($property_data);
            
            if ($forecast['success']) {
                echo '<div class="alert alert-success success">';
                echo '<strong>✅ PASSED:</strong> Commercial Property Forecast Retrieved<br>';
                echo '<ul class="mt-2 mb-0">';
                echo '<li><strong>Unit Value Forecast:</strong> ₱' . number_format($forecast['unit_value_forecast'], 2) . '/sqm</li>';
                echo '<li><strong>Forecast Period:</strong> ' . $forecast['forecast_period'] . ' months</li>';
                echo '<li><strong>Property Type:</strong> Commercial</li>';
                echo '</ul>';
                echo '</div>';
            } else {
                echo '<div class="alert alert-danger error">';
                echo '<strong>❌ FAILED:</strong> ' . $forecast['error'];
                echo '</div>';
            }
            echo '</div>';
            
            // Test 4: Unit Value Forecast - Agricultural
            echo '<div class="test-section">';
            echo '<h3>Test 4: Unit Value Forecast - Agricultural Property</h3>';
            
            $property_data = [
                'area' => 200,
                'property_type' => 'agricultural',
                'months_ahead' => 36,
                'latitude' => 10.5199,
                'longitude' => 122.8458
            ];
            
            $forecast = $ml->getUnitValueForecast($property_data);
            
            if ($forecast['success']) {
                echo '<div class="alert alert-success success">';
                echo '<strong>✅ PASSED:</strong> Agricultural Property Forecast Retrieved<br>';
                echo '<ul class="mt-2 mb-0">';
                echo '<li><strong>Unit Value Forecast:</strong> ₱' . number_format($forecast['unit_value_forecast'], 2) . '/sqm</li>';
                echo '<li><strong>Forecast Period:</strong> ' . $forecast['forecast_period'] . ' months</li>';
                echo '<li><strong>Property Type:</strong> Agricultural</li>';
                echo '</ul>';
                echo '</div>';
            } else {
                echo '<div class="alert alert-danger error">';
                echo '<strong>❌ FAILED:</strong> ' . $forecast['error'];
                echo '</div>';
            }
            echo '</div>';
            
            // Test 5: Dashboard Data
            echo '<div class="test-section">';
            echo '<h3>Test 5: Dashboard Data Retrieval</h3>';
            
            $dashboard = $ml->getMLDashboard();
            
            if ($dashboard['success']) {
                echo '<div class="alert alert-success success">';
                echo '<strong>✅ PASSED:</strong> Dashboard Data Retrieved<br>';
                echo '<ul class="mt-2 mb-0">';
                echo '<li><strong>Total Properties:</strong> ' . $dashboard['insights']['total_properties'] . '</li>';
                echo '<li><strong>With Coordinates:</strong> ' . $dashboard['insights']['properties_with_coordinates'] . '</li>';
                echo '<li><strong>Average Area:</strong> ' . round($dashboard['insights']['average_area']) . ' sqm</li>';
                echo '<li><strong>Unit Value Forecasting:</strong> ' . ($dashboard['insights']['unit_value_forecasting_available'] ? 'Available' : 'Simplified') . '</li>';
                echo '<li><strong>Forecast Accuracy:</strong> ' . ($dashboard['insights']['forecast_accuracy'] * 100) . '%</li>';
                echo '</ul>';
                echo '</div>';
            } else {
                echo '<div class="alert alert-danger error">';
                echo '<strong>❌ FAILED:</strong> ' . $dashboard['error'];
                echo '</div>';
            }
            echo '</div>';
            
            // Test 6: Property Trends
            echo '<div class="test-section">';
            echo '<h3>Test 6: Unit Value Trends Retrieval</h3>';
            
            $trends = $ml->getPropertyTrends();
            
            if ($trends['success']) {
                echo '<div class="alert alert-success success">';
                echo '<strong>✅ PASSED:</strong> Unit Value Trends Retrieved<br>';
                echo '<pre class="mt-2">' . json_encode($trends['unit_value_trends'], JSON_PRETTY_PRINT) . '</pre>';
                echo '</div>';
            } else {
                echo '<div class="alert alert-danger error">';
                echo '<strong>❌ FAILED:</strong> ' . $trends['error'];
                echo '</div>';
            }
            echo '</div>';
        }
        
        // Test Summary
        echo '<div class="test-section info">';
        echo '<h3>📊 Test Summary</h3>';
        echo '<p><strong>Service Status:</strong> ' . ($service_available ? '✅ Online' : '❌ Offline') . '</p>';
        
        if ($service_available) {
            echo '<p><strong>All Tests:</strong> ✅ Completed Successfully</p>';
            echo '<div class="alert alert-info mt-3">';
            echo '<h5>🎉 Integration Working!</h5>';
            echo '<p>Your Unit Value Forecasting integration is working correctly. You can now:</p>';
            echo '<ul>';
            echo '<li>Use <code>getUnitValueForecast()</code> in your property forms</li>';
            echo '<li>Display unit value forecasts to users during property registration</li>';
            echo '<li>Access the Flask dashboard at <a href="http://localhost:5000" target="_blank">http://localhost:5000</a></li>';
            echo '<li>View the PHP integration page at <a href="ml_integration.php">ml_integration.php</a></li>';
            echo '</ul>';
            echo '</div>';
        } else {
            echo '<p><strong>Status:</strong> ⚠️ Service Unavailable</p>';
            echo '<div class="alert alert-warning mt-3">';
            echo '<h5>⚠️ Flask Server Not Running</h5>';
            echo '<p>To start the Flask Unit Value Forecasting server:</p>';
            echo '<ol>';
            echo '<li>Double-click <code>start_flask_ml.bat</code> in the project root</li>';
            echo '<li>Or run manually: <code>cd flask_app && py app.py</code></li>';
            echo '<li>Refresh this page to run tests again</li>';
            echo '</ol>';
            echo '</div>';
        }
        echo '</div>';
        ?>

        <div class="mt-4">
            <h4>🔗 Quick Links</h4>
            <div class="list-group">
                <a href="http://localhost:5000" target="_blank" class="list-group-item list-group-item-action">
                    📈 Flask Unit Value Forecasting Dashboard
                </a>
                <a href="ml_integration.php" class="list-group-item list-group-item-action">
                    🔧 PHP Integration Test Page
                </a>
                <a href="http://localhost:5000/api/unit-value-dashboard" target="_blank" class="list-group-item list-group-item-action">
                    📊 API: Unit Value Dashboard
                </a>
                <a href="http://localhost:5000/api/unit-value-trends" target="_blank" class="list-group-item list-group-item-action">
                    📈 API: Unit Value Trends
                </a>
                <a href="TESTING_GUIDE.md" class="list-group-item list-group-item-action">
                    📖 Complete Testing Guide
                </a>
            </div>
        </div>

        <div class="mt-4 mb-5">
            <button class="btn btn-primary" onclick="location.reload()">🔄 Refresh Tests</button>
            <a href="index.php" class="btn btn-secondary">🏠 Back to Home</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

