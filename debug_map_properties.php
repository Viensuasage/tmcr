<?php
/**
 * 🐛 Debug Map Properties
 * 
 * This script helps debug why properties aren't displaying on the map
 */

session_start();
require 'db_connect.php';

// Set headers
header('Content-Type: application/json');

// Allow access for admin roles and property owners
if (!isset($_SESSION['user_id']) && !isset($_SESSION['owner_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access',
        'properties' => [],
        'count' => 0
    ]);
    exit;
}

try {
    // Fetch properties from BOTH pending_registrations (approved) AND property table
    $allProperties = [];
    
    // 1. FETCH FROM PENDING_REGISTRATIONS (Approved registrations)
    $query1 = "SELECT 
        id,
        pin,
        lot_no,
        block_no,
        title_no,
        kind_of_property,
        classification,
        barangay,
        property_barangay,
        property_barangay_text,
        area,
        actual_use,
        latitude,
        longitude,
        interactive_latitude,
        interactive_longitude,
        CONCAT(fname, ' ', IFNULL(mname, ''), ' ', lname) as owner_name,
        fname,
        mname,
        lname,
        email,
        address,
        reference_point,
        boundary_north,
        boundary_east,
        boundary_south,
        boundary_west,
        bearings_distances,
        unit_value,
        total_land_value,
        status,
        submitted_at,
        date,
        'pending_registrations' as source
    FROM pending_registrations 
    WHERE status = 'approved'
    ORDER BY submitted_at DESC";
    
    $stmt1 = $pdo->query($query1);
    $pendingProperties = $stmt1->fetchAll(PDO::FETCH_ASSOC);
    
    // 2. FETCH FROM PROPERTY TABLE (Property Management records)
    $query2 = "SELECT 
        p.Property_ID as id,
        p.PIN as pin,
        p.Lot_No as lot_no,
        '' as block_no,
        p.Title_No as title_no,
        p.Kind_of_Property as kind_of_property,
        p.Classification as classification,
        p.Barangay as barangay,
        p.Barangay as property_barangay,
        p.Barangay as property_barangay_text,
        p.Area as area,
        p.Actual_Use as actual_use,
        p.latitude as latitude,
        p.longitude as longitude,
        p.latitude as interactive_latitude,
        p.longitude as interactive_longitude,
        CONCAT(o.Fname, ' ', IFNULL(o.Mname, ''), ' ', o.Lname) as owner_name,
        o.Fname as fname,
        o.Mname as mname,
        o.Lname as lname,
        '' as email,
        o.Address as address,
        '' as reference_point,
        p.Coordinates as boundary_lines,
        '' as boundary_north,
        '' as boundary_east,
        '' as boundary_south,
        '' as boundary_west,
        '' as bearings_distances,
        '' as unit_value,
        '' as total_land_value,
        'active' as status,
        p.Declaration_Date as submitted_at,
        p.Declaration_Date as date,
        'property' as source
    FROM property p
    LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
    WHERE p.PIN IS NOT NULL AND p.PIN != ''
    ORDER BY p.Property_ID DESC";
    
    $stmt2 = $pdo->query($query2);
    $propertyTableRecords = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
    // Combine both sources and remove duplicates by PIN
    $properties = array_merge($pendingProperties, $propertyTableRecords);
    
    // Deduplicate by PIN - prefer pending_registrations over property table
    $uniqueProperties = [];
    $seenPins = [];
    
    foreach ($properties as $property) {
        $pin = $property['pin'];
        if (!isset($seenPins[$pin])) {
            $seenPins[$pin] = true;
            $uniqueProperties[] = $property;
        }
    }
    
    $properties = $uniqueProperties;
    
    // Process each property to ensure proper data format
    $processedProperties = [];
    $debugInfo = [];
    
    foreach ($properties as $property) {
        // Use interactive coordinates if available, otherwise use regular coordinates
        $lat = $property['interactive_latitude'] ?? $property['latitude'];
        $lng = $property['interactive_longitude'] ?? $property['longitude'];
        
        // Parse boundary_lines JSON if available (only for property table)
        $lotBoundaries = null;
        if (!empty($property['boundary_lines']) && $property['boundary_lines'] !== 'null') {
            $decoded = json_decode($property['boundary_lines'], true);
            if (is_array($decoded) && count($decoded) >= 3) {
                $lotBoundaries = $decoded;
            }
        }
        
        // Parse reference point coordinates
        $refPointCoords = null;
        if (!empty($property['reference_point'])) {
            // Try to parse "lat, lng" format
            $coords = explode(',', $property['reference_point']);
            if (count($coords) === 2) {
                $refPointCoords = [
                    'lat' => trim($coords[0]),
                    'lng' => trim($coords[1])
                ];
            }
        }
        
        // Build processed property object
        $processedProperty = [
            'id' => $property['id'],
            'pin' => $property['pin'],
            'lot_no' => $property['lot_no'],
            'block_no' => $property['block_no'],
            'title_no' => $property['title_no'],
            'kind_of_property' => $property['kind_of_property'],
            'classification' => $property['classification'],
            'barangay' => $property['property_barangay_text'] ?? $property['barangay'] ?? $property['property_barangay'],
            'area' => $property['area'],
            'actual_use' => $property['actual_use'],
            'latitude' => $lat,
            'longitude' => $lng,
            'owner_name' => trim($property['owner_name']),
            'fname' => $property['fname'],
            'mname' => $property['mname'],
            'lname' => $property['lname'],
            'email' => $property['email'],
            'address' => $property['address'],
            'reference_point' => $property['reference_point'],
            'reference_point_coords' => $refPointCoords,
            'boundary_north' => $property['boundary_north'],
            'boundary_east' => $property['boundary_east'],
            'boundary_south' => $property['boundary_south'],
            'boundary_west' => $property['boundary_west'],
            'bearings_distances' => $property['bearings_distances'],
            'lot_boundaries' => $lotBoundaries ? json_encode($lotBoundaries) : null,
            'unit_value' => $property['unit_value'],
            'total_value' => $property['total_land_value'],
            'status' => $property['status'],
            'submitted_at' => $property['submitted_at'],
            'date' => $property['date'],
            'tdn' => $property['title_no'], // Use title_no as TDN for display
            'source' => $property['source'] ?? 'unknown'
        ];
        
        // Add all properties - use default coordinates if none provided
        if (empty($lat) || empty($lng) || $lat == '0' || $lng == '0') {
            // Use default Bago City center coordinates if coordinates are missing
            $processedProperty['latitude'] = '10.53633';
            $processedProperty['longitude'] = '122.83119';
        }
        
        // Debug information for each property
        $debugInfo[] = [
            'pin' => $property['pin'],
            'source' => $property['source'] ?? 'unknown',
            'has_coordinates' => !empty($lat) && !empty($lng) && $lat != '0' && $lng != '0',
            'coordinates' => $lat . ', ' . $lng,
            'has_lot_boundaries' => !empty($lotBoundaries),
            'has_reference_point' => !empty($refPointCoords),
            'kind_of_property' => $property['kind_of_property'],
            'owner_name' => trim($property['owner_name'])
        ];
        
        // Always add the property to ensure all approved registrations are displayed
        $processedProperties[] = $processedProperty;
    }
    
    // Return success response with properties and debug info
    echo json_encode([
        'success' => true,
        'message' => 'Properties loaded successfully',
        'properties' => $processedProperties,
        'count' => count($processedProperties),
        'total_registered' => count($properties),
        'debug_info' => $debugInfo,
        'sources' => [
            'pending_registrations' => count($pendingProperties),
            'property_table' => count($propertyTableRecords),
            'unique_after_dedup' => count($properties)
        ]
    ]);
    
} catch (PDOException $e) {
    // Log error and return error response
    error_log("Debug Map Properties Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'properties' => [],
        'count' => 0,
        'debug_info' => []
    ]);
}
?>
