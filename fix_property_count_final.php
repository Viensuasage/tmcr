<?php
// Final fix for property count accuracy
require 'db_connect.php';

echo "<h2>Final Property Count Fix</h2>";

try {
    // Test owner ID 92 (odelmo, Vivien pedilo)
    $owner_id = 92;
    
    echo "<h3>Testing Owner ID: $owner_id</h3>";
    
    // Get actual properties from database
    $stmt = $pdo->prepare("SELECT Property_ID, TDN, PIN, Area, Classification FROM property WHERE owner_id = ?");
    $stmt->execute([$owner_id]);
    $actual_properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Actual properties in database:</strong> " . count($actual_properties) . "</p>";
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Property ID</th><th>TDN</th><th>PIN</th><th>Area</th><th>Classification</th></tr>";
    foreach($actual_properties as $prop) {
        echo "<tr>";
        echo "<td>{$prop['Property_ID']}</td>";
        echo "<td>{$prop['TDN']}</td>";
        echo "<td>{$prop['PIN']}</td>";
        echo "<td>{$prop['Area']}</td>";
        echo "<td>{$prop['Classification']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test the current API
    echo "<h3>Current API Result:</h3>";
    $api_url = "get_owner_properties.php?owner_id=$owner_id";
    $api_result = file_get_contents("http://localhost/capstone1/$api_url");
    $api_data = json_decode($api_result, true);
    
    if ($api_data && isset($api_data['count'])) {
        echo "<p><strong>API count:</strong> {$api_data['count']}</p>";
        echo "<p><strong>API properties:</strong> " . count($api_data['properties']) . "</p>";
    } else {
        echo "<p><strong>API Error:</strong> Could not fetch API data</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>ERROR: " . $e->getMessage() . "</p>";
}
?>
