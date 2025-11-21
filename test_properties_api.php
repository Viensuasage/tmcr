<?php
// Test script to verify get_owner_properties.php is working
echo "<h2>Testing get_owner_properties.php API</h2>";

// Test 1: Test endpoint
echo "<h3>Test 1: API Test Endpoint</h3>";
$test_url = 'get_owner_properties.php?owner_id=test';
echo "Testing: " . $test_url . "<br>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/' . $test_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Status: " . $http_code . "<br>";
echo "Response: " . htmlspecialchars($response) . "<br>";

if ($http_code == 200) {
    $data = json_decode($response, true);
    if ($data && isset($data['success']) && $data['success']) {
        echo "✅ API Test: PASSED<br>";
    } else {
        echo "❌ API Test: FAILED - Invalid JSON or success=false<br>";
    }
} else {
    echo "❌ API Test: FAILED - HTTP " . $http_code . "<br>";
}

echo "<br>";

// Test 2: Test with actual owner ID
echo "<h3>Test 2: Real Owner ID Test</h3>";
$test_url2 = 'get_owner_properties.php?owner_id=1';
echo "Testing: " . $test_url2 . "<br>";

$ch2 = curl_init();
curl_setopt($ch2, CURLOPT_URL, 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/' . $test_url2);
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_FOLLOWLOCATION, true);
$response2 = curl_exec($ch2);
$http_code2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
curl_close($ch2);

echo "HTTP Status: " . $http_code2 . "<br>";
echo "Response: " . htmlspecialchars($response2) . "<br>";

if ($http_code2 == 200) {
    $data2 = json_decode($response2, true);
    if ($data2 && isset($data2['success'])) {
        if ($data2['success']) {
            echo "✅ Real Owner Test: PASSED - Found " . count($data2['properties']) . " properties<br>";
        } else {
            echo "⚠️ Real Owner Test: API working but " . $data2['message'] . "<br>";
        }
    } else {
        echo "❌ Real Owner Test: FAILED - Invalid JSON response<br>";
    }
} else {
    echo "❌ Real Owner Test: FAILED - HTTP " . $http_code2 . "<br>";
}

echo "<br><h3>Raw Response Analysis:</h3>";
echo "<pre>" . htmlspecialchars($response2) . "</pre>";
?>
