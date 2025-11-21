<?php
// Simple test to see title numbers
$response = file_get_contents("http://localhost/capstone1/get_owner_properties_final.php?owner_id=0");
$data = json_decode($response, true);

echo "<h1>Title Number Test</h1>";

if ($data && $data['success']) {
    echo "<h2>Properties found: " . $data['count'] . "</h2>";
    
    foreach ($data['properties'] as $index => $property) {
        echo "<h3>Property " . ($index + 1) . ":</h3>";
        echo "<p><strong>TDN:</strong> " . $property['TDN'] . "</p>";
        echo "<p><strong>Title No:</strong> " . $property['Title_No'] . "</p>";
        echo "<p><strong>Source:</strong> " . $property['Source'] . "</p>";
        echo "<hr>";
    }
} else {
    echo "<p>Error: " . ($data['message'] ?? 'Unknown') . "</p>";
}
?>
