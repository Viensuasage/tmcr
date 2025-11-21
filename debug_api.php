<?php
// Simple debug script to test the API directly
echo "<h2>Debug API Response</h2>";

$owner_id = $_GET['owner_id'] ?? '80';
echo "Testing with owner_id: " . $owner_id . "<br><br>";

// Make a direct request to the API
$url = 'get_owner_properties.php?owner_id=' . $owner_id;
echo "Requesting: " . $url . "<br><br>";

// Use file_get_contents to see the raw response
$response = file_get_contents($url);
echo "<h3>Raw Response:</h3>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

echo "<h3>Response Length:</h3>";
echo strlen($response) . " characters<br>";

echo "<h3>JSON Decode Test:</h3>";
$decoded = json_decode($response, true);
if ($decoded === null) {
    echo "❌ JSON decode failed: " . json_last_error_msg() . "<br>";
} else {
    echo "✅ JSON decode successful<br>";
    echo "<pre>" . print_r($decoded, true) . "</pre>";
}
?>
