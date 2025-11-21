<?php
require 'db_connect.php';

// Test with owner ID 0
$owner_id = 0;

echo "<h1>Testing Unit Values - Final Version</h1>";

try {
    // Test the API endpoint
    $url = "get_owner_properties_final.php?owner_id=" . $owner_id;
    echo "<h2>API Response:</h2>";
    echo "<p><a href='$url' target='_blank'>Click here to test the API</a></p>";
    
    // Get the response directly
    $response = file_get_contents("http://localhost/capstone1/" . $url);
    $data = json_decode($response, true);
    
    if ($data && $data['success']) {
        echo "<h3>Properties Found: " . $data['count'] . "</h3>";
        
        foreach ($data['properties'] as $index => $property) {
            echo "<h4>Property " . ($index + 1) . ":</h4>";
            echo "<ul>";
            echo "<li><strong>TDN:</strong> " . $property['TDN'] . "</li>";
            echo "<li><strong>PIN:</strong> " . $property['PIN'] . "</li>";
            echo "<li><strong>Source:</strong> " . $property['Source'] . "</li>";
            echo "<li><strong>Unit Value:</strong> " . $property['Unit_Value'] . "</li>";
            echo "</ul>";
        }
    } else {
        echo "<p>❌ API Error: " . ($data['message'] ?? 'Unknown error') . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>
