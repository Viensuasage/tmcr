<?php
// Simple test to check API
$url = 'get_owner_properties.php?owner_id=test';
$response = file_get_contents($url);
echo "Response: " . $response . "\n";
echo "Length: " . strlen($response) . "\n";
echo "Valid JSON: " . (json_decode($response) ? 'Yes' : 'No') . "\n";
?>