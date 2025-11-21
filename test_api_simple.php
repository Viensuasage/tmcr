<?php
echo "<h2>Simple API Test</h2>";

// Test the API directly
$test_owner_id = 92; // or any owner ID you want to test

echo "<p><strong>Testing Owner ID:</strong> $test_owner_id</p>";

// Make a direct call to the API
$api_url = "get_owner_properties.php?owner_id=$test_owner_id";

echo "<p><strong>API URL:</strong> <a href='$api_url' target='_blank'>$api_url</a></p>";

// Get the response using full URL
$full_url = "http://localhost/capstone1/" . $api_url;
$response = file_get_contents($full_url);
$data = json_decode($response, true);

if ($data) {
    echo "<h3>API Response:</h3>";
    echo "<p><strong>Success:</strong> " . ($data['success'] ? 'Yes' : 'No') . "</p>";
    echo "<p><strong>Count:</strong> " . ($data['count'] ?? 'N/A') . "</p>";
    echo "<p><strong>Properties Found:</strong> " . count($data['properties'] ?? []) . "</p>";
    
    if (isset($data['debug'])) {
        echo "<h4>Debug Info:</h4>";
        echo "<ul>";
        foreach ($data['debug'] as $key => $value) {
            echo "<li><strong>$key:</strong> $value</li>";
        }
        echo "</ul>";
    }
    
    if (count($data['properties'] ?? []) > 0) {
        echo "<h4>Properties:</h4>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Property ID</th><th>TDN</th><th>PIN</th><th>Classification</th></tr>";
        foreach ($data['properties'] as $prop) {
            echo "<tr>";
            echo "<td>" . $prop['Property_ID'] . "</td>";
            echo "<td>" . $prop['TDN'] . "</td>";
            echo "<td>" . $prop['PIN'] . "</td>";
            echo "<td>" . $prop['Classification'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "<p style='color: red;'>Failed to decode JSON response</p>";
    echo "<h3>Raw Response:</h3>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
}
?>
