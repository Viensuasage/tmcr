<?php
/**
 * 🔧 Force Display Properties
 * 
 * This creates a simple test to force display properties on the map
 * regardless of their data quality
 */

session_start();
require 'db_connect.php';

// Set headers
header('Content-Type: application/json');

try {
    // Get ALL properties from both sources
    $allProperties = [];
    
    // From pending_registrations
    $stmt1 = $pdo->query("SELECT * FROM pending_registrations WHERE status = 'approved'");
    $pendingProps = $stmt1->fetchAll(PDO::FETCH_ASSOC);
    
    // From property table
    $stmt2 = $pdo->query("SELECT p.*, o.Fname, o.Mname, o.Lname FROM property p LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID WHERE p.PIN IS NOT NULL");
    $propertyProps = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
    // Process pending_registrations
    foreach ($pendingProps as $prop) {
        $allProperties[] = [
            'id' => $prop['id'],
            'pin' => $prop['pin'],
            'kind_of_property' => $prop['kind_of_property'],
            'owner_name' => trim($prop['fname'] . ' ' . $prop['lname']),
            'latitude' => $prop['latitude'] ?: '10.53633',
            'longitude' => $prop['longitude'] ?: '122.83119',
            'area' => $prop['area'],
            'barangay' => $prop['barangay'],
            'source' => 'pending_registrations',
            'has_coordinates' => !empty($prop['latitude']) && !empty($prop['longitude']),
            'reference_point_coords' => !empty($prop['reference_point']) ? [
                'lat' => explode(',', $prop['reference_point'])[0] ?? '10.53633',
                'lng' => explode(',', $prop['reference_point'])[1] ?? '122.83119'
            ] : null
        ];
    }
    
    // Process property table
    foreach ($propertyProps as $prop) {
        $allProperties[] = [
            'id' => $prop['Property_ID'],
            'pin' => $prop['PIN'],
            'kind_of_property' => $prop['Kind_of_Property'],
            'owner_name' => trim(($prop['Fname'] ?? '') . ' ' . ($prop['Lname'] ?? '')),
            'latitude' => $prop['latitude'] ?: '10.53633',
            'longitude' => $prop['longitude'] ?: '122.83119',
            'area' => $prop['Area'],
            'barangay' => $prop['Barangay'],
            'source' => 'property_table',
            'has_coordinates' => !empty($prop['latitude']) && !empty($prop['longitude']),
            'lot_boundaries' => $prop['Coordinates'] ?: null
        ];
    }
    
    // Remove duplicates by PIN
    $uniqueProperties = [];
    $seenPins = [];
    
    foreach ($allProperties as $prop) {
        if (!isset($seenPins[$prop['pin']])) {
            $seenPins[$prop['pin']] = true;
            $uniqueProperties[] = $prop;
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Force display properties loaded',
        'properties' => $uniqueProperties,
        'count' => count($uniqueProperties),
        'debug' => [
            'pending_count' => count($pendingProps),
            'property_count' => count($propertyProps),
            'unique_count' => count($uniqueProperties)
        ]
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'properties' => [],
        'count' => 0
    ]);
}
?>


