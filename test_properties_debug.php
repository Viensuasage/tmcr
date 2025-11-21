<?php
session_start();
require 'db_connect.php';

// Simple debug script to test property data
echo "<h2>Property Data Debug</h2>";

// Check session
echo "<h3>Session Info:</h3>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";

// Test pending_registrations table
echo "<h3>Pending Registrations (Approved):</h3>";
try {
    $stmt = $pdo->query("SELECT id, pin, kind_of_property, latitude, longitude, status FROM pending_registrations WHERE status = 'approved' LIMIT 5");
    $pending = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>" . print_r($pending, true) . "</pre>";
    echo "Count: " . count($pending) . "<br>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

// Test property table
echo "<h3>Property Table:</h3>";
try {
    $stmt = $pdo->query("SELECT Property_ID, PIN, Kind_of_Property, latitude, longitude FROM property LIMIT 5");
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>" . print_r($properties, true) . "</pre>";
    echo "Count: " . count($properties) . "<br>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

// Test the API endpoint
echo "<h3>API Test:</h3>";
echo "<a href='get_registered_properties.php' target='_blank'>Test get_registered_properties.php</a>";
?>
