<?php
/**
 * Debug Connection Test for Flask Unit Value Forecasting Service
 */

echo "<h1>🔧 Flask Connection Debug Test</h1>";

// Test 1: Check if Flask server is running
echo "<h2>Test 1: Flask Server Check</h2>";

$flask_url = 'http://localhost:5000';
$test_url = $flask_url . '/api/unit-value-dashboard';

echo "<p>Testing URL: <code>$test_url</code></p>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $test_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_USERAGENT, 'PHP-Unit-Value-Forecasting-Client');

$result = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<p><strong>HTTP Code:</strong> $http_code</p>";
echo "<p><strong>cURL Error:</strong> " . ($error ?: 'None') . "</p>";

if ($http_code === 200) {
    echo "<p style='color: green;'>✅ Flask server is running and accessible!</p>";
    echo "<p><strong>Response:</strong></p>";
    echo "<pre>" . htmlspecialchars($result) . "</pre>";
} else {
    echo "<p style='color: red;'>❌ Flask server is not accessible</p>";
    echo "<p><strong>Possible issues:</strong></p>";
    echo "<ul>";
    echo "<li>Flask server is not running</li>";
    echo "<li>Port 5000 is blocked</li>";
    echo "<li>Firewall is blocking the connection</li>";
    echo "<li>XAMPP is not running</li>";
    echo "</ul>";
}

// Test 2: Check if we can reach Flask dashboard
echo "<h2>Test 2: Flask Dashboard Check</h2>";

$dashboard_url = $flask_url;
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $dashboard_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

$result = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<p>Testing URL: <code>$dashboard_url</code></p>";
echo "<p><strong>HTTP Code:</strong> $http_code</p>";

if ($http_code === 200) {
    echo "<p style='color: green;'>✅ Flask dashboard is accessible!</p>";
} else {
    echo "<p style='color: red;'>❌ Flask dashboard is not accessible</p>";
}

// Test 3: Check if cURL is working
echo "<h2>Test 3: cURL Check</h2>";

if (function_exists('curl_version')) {
    $curl_info = curl_version();
    echo "<p style='color: green;'>✅ cURL is available</p>";
    echo "<p><strong>cURL Version:</strong> " . $curl_info['version'] . "</p>";
} else {
    echo "<p style='color: red;'>❌ cURL is not available</p>";
}

// Test 4: Check if we can reach localhost
echo "<h2>Test 4: Localhost Check</h2>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);

$result = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<p><strong>HTTP Code:</strong> $http_code</p>";

if ($http_code === 200) {
    echo "<p style='color: green;'>✅ Localhost is accessible</p>";
} else {
    echo "<p style='color: red;'>❌ Localhost is not accessible</p>";
}

// Test 5: Test the specific PHP integration endpoint
echo "<h2>Test 5: PHP Integration Endpoint</h2>";

$integration_url = $flask_url . '/php-integration/forecast-unit-value';
echo "<p>Testing URL: <code>$integration_url</code></p>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $integration_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

$result = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<p><strong>HTTP Code:</strong> $http_code</p>";

if ($http_code === 200) {
    echo "<p style='color: green;'>✅ PHP integration endpoint is accessible!</p>";
} else {
    echo "<p style='color: red;'>❌ PHP integration endpoint is not accessible</p>";
    echo "<p><strong>Error:</strong> $error</p>";
}

echo "<h2>🔧 Troubleshooting Steps</h2>";
echo "<ol>";
echo "<li>Make sure Flask server is running in Command Prompt</li>";
echo "<li>Check if port 5000 is accessible: <a href='http://localhost:5000' target='_blank'>http://localhost:5000</a></li>";
echo "<li>Check if XAMPP is running</li>";
echo "<li>Try restarting both Flask server and XAMPP</li>";
echo "</ol>";

echo "<p><a href='test_unit_value_forecast.php'>← Back to Unit Value Forecasting Test</a></p>";
?>
