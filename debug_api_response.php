<?php
// Get the API response and decode it
$response = file_get_contents("http://localhost/capstone1/get_owner_properties_final.php?owner_id=0");
$data = json_decode($response, true);

echo "<h1>API Response Debug</h1>";

if ($data && $data['success']) {
    echo "<h2>Success! Found " . $data['count'] . " properties</h2>";
    
    foreach ($data['properties'] as $index => $property) {
        echo "<h3>Property " . ($index + 1) . ":</h3>";
        echo "<pre>";
        print_r($property);
        echo "</pre>";
        echo "<hr>";
    }
} else {
    echo "<h2>Error:</h2>";
    echo "<pre>";
    print_r($data);
    echo "</pre>";
}
?>
