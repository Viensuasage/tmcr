<?php
// === FILE: get_properties.php ===
require 'db_connect.php';

// Set response header as JSON
header('Content-Type: application/json');

try {
    // Fetch property data with owner and geojson from gis_map
    $stmt = $pdo->query("
        SELECT 
            p.TD_No, 
            p.Property_Identification_No, 
            p.location, 
            p.Area, 
            p.Classification, 
            o.Fname, 
            o.Mname, 
            o.Lname, 
            g.geojson 
        FROM property p
        JOIN owner o ON p.Owner_ID = o.Owner_ID
        JOIN gis_map g ON p.Property_Identification_No = g.pin
    ");

    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($properties);
} catch (PDOException $e) {
    // Return error in JSON if something goes wrong
    echo json_encode(['error' => $e->getMessage()]);
}
