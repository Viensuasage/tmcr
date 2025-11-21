<?php
session_start();
require 'db_connect.php';

// Set headers for JSON response
header('Content-Type: application/json');

// Add CORS headers for cross-origin requests (if needed)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Credentials: true');

// Allow access for admin roles, property owners, and public map viewing
// For map_view.php, we allow public access to approved properties
// Since we only return approved properties (public data), we can be more permissive

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['owner_id']);

// Check if request comes from same domain (more reliable than HTTP_REFERER)
$requestOrigin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
$serverHost = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
$isSameDomain = false;

if (!empty($requestOrigin) && !empty($serverHost)) {
    // Extract domain from origin
    $originDomain = parse_url($requestOrigin, PHP_URL_HOST);
    $serverDomain = $serverHost;
    // Remove port if present
    $originDomain = strtok($originDomain, ':');
    $serverDomain = strtok($serverDomain, ':');
    $isSameDomain = ($originDomain === $serverDomain);
}

// Check HTTP_REFERER as fallback
$refererCheck = false;
if (isset($_SERVER['HTTP_REFERER'])) {
    $referer = $_SERVER['HTTP_REFERER'];
    $refererCheck = (strpos($referer, 'map_view.php') !== false ||
                     strpos($referer, $serverHost) !== false);
}

// Allow access if:
// 1. User is logged in, OR
// 2. Request is from same domain, OR
// 3. Referer indicates map_view.php access
// This ensures it works both locally and online
$isAuthorized = $isLoggedIn || $isSameDomain || $refererCheck;

// For approved properties (public data), always allow access
// This ensures map_view.php works even if session/referer checks fail
// Since we only return approved properties, this is safe
// However, we log unauthorized access attempts for security monitoring
if (!$isAuthorized) {
    // Log the denial for debugging (but don't expose sensitive info)
    error_log("Map API access - User logged in: " . ($isLoggedIn ? 'yes' : 'no') . 
              ", Same domain: " . ($isSameDomain ? 'yes' : 'no') . 
              ", Referer check: " . ($refererCheck ? 'yes' : 'no') .
              ", Host: " . ($serverHost ?: 'unknown'));
}

// Always allow access to approved properties (public data)
// This ensures map_view.php works both locally and online
// The authorization check above is mainly for logging/monitoring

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
        drawn_polygon_coordinates,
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
        COALESCE(
            (SELECT pr_sub.reference_point 
             FROM pending_registrations pr_sub 
             WHERE CONVERT(pr_sub.pin USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(p.PIN USING utf8mb4) COLLATE utf8mb4_general_ci
             AND pr_sub.status = 'approved'
             LIMIT 1)
        ) as reference_point,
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
    
    /**
     * Helper to normalize PIN value
     */
    $normalizePin = function($property) {
        if (!empty($property['pin'])) {
            return $property['pin'];
        }
        if (!empty($property['Property_Identification_No'])) {
            return $property['Property_Identification_No'];
        }
        return null;
    };
    
    /**
     * Helper to merge records coming from different sources.
     * Pending registrations are kept as the base (they contain polygons),
     * while fresh data from property table overrides outdated fields.
     */
    $mergePropertyRecords = function(array $existing, array $latest, $preferLatest = false) {
        // Fields where we always prefer the latest non-empty value
        $overrideFields = [
            'kind_of_property',
            'classification',
            'area',
            'actual_use',
            'unit_value',
            'total_land_value',
            'owner_name',
            'fname',
            'mname',
            'lname',
            'address',
            'tdn',
            'title_no',
            'lot_no',
            'reference_point',
            'status',
            'email',
            'barangay',
            'property_barangay',
            'property_barangay_text'
        ];
        
        foreach ($overrideFields as $field) {
            if (isset($latest[$field]) && $latest[$field] !== '' && $latest[$field] !== null) {
                if ($preferLatest || !isset($existing[$field]) || $existing[$field] === '' || $existing[$field] === null || $existing[$field] === 'N/A') {
                    $existing[$field] = $latest[$field];
                }
            }
        }
        
        // Update coordinates if missing
        if ((empty($existing['latitude']) || $existing['latitude'] === '0' || $existing['latitude'] === null) && !empty($latest['latitude'])) {
            $existing['latitude'] = $latest['latitude'];
        }
        if ((empty($existing['longitude']) || $existing['longitude'] === '0' || $existing['longitude'] === null) && !empty($latest['longitude'])) {
            $existing['longitude'] = $latest['longitude'];
        }
        
        // Keep polygon from whichever record has it
        if (empty($existing['drawn_polygon_coordinates']) && !empty($latest['drawn_polygon_coordinates'])) {
            $existing['drawn_polygon_coordinates'] = $latest['drawn_polygon_coordinates'];
        }
        
        // Preserve lot boundary JSON if pending record has none
        if (empty($existing['boundary_lines']) && !empty($latest['boundary_lines'])) {
            $existing['boundary_lines'] = $latest['boundary_lines'];
        }
        
        // Use the most recent submitted/processed timestamps when available
        if (!empty($latest['submitted_at'])) {
            $existing['submitted_at'] = $latest['submitted_at'];
        }
        if (!empty($latest['date'])) {
            $existing['date'] = $latest['date'];
        }
        
        // Ensure owner display name stays in sync
        if (!empty($latest['owner_name'])) {
            $existing['owner_name'] = trim($latest['owner_name']);
        }
        
        return $existing;
    };
    
    // Combine both sources and remove duplicates by PIN while merging fresh data
    $uniqueProperties = [];
    $pinIndexMap = [];
    
    // First pass: Add pending_registrations (with coordinates preferred first)
    foreach ($pendingProperties as $property) {
        $pin = $normalizePin($property);
        $hasCoordinates = !empty($property['latitude']) && !empty($property['longitude']);
        
        if ($pin !== null && isset($pinIndexMap[$pin])) {
            $existingIndex = $pinIndexMap[$pin];
            $uniqueProperties[$existingIndex] = $mergePropertyRecords($uniqueProperties[$existingIndex], $property);
            continue;
        }
        
        if ($hasCoordinates || $pin === null) {
            $uniqueProperties[] = $property;
            if ($pin !== null) {
                $pinIndexMap[$pin] = count($uniqueProperties) - 1;
            }
        }
    }
    
    // Second pass: Merge property table records
    foreach ($propertyTableRecords as $property) {
        $pin = $normalizePin($property);
        if ($pin !== null && isset($pinIndexMap[$pin])) {
            $existingIndex = $pinIndexMap[$pin];
            $uniqueProperties[$existingIndex] = $mergePropertyRecords($uniqueProperties[$existingIndex], $property, true);
        } else {
            $uniqueProperties[] = $property;
            if ($pin !== null) {
                $pinIndexMap[$pin] = count($uniqueProperties) - 1;
            }
        }
    }
    
    // Third pass: Add any remaining pending_registrations without coordinates that weren't added earlier
    foreach ($pendingProperties as $property) {
        $pin = $normalizePin($property);
        if ($pin === null || !isset($pinIndexMap[$pin])) {
            $uniqueProperties[] = $property;
            if ($pin !== null) {
                $pinIndexMap[$pin] = count($uniqueProperties) - 1;
            }
        }
    }
    
    $properties = $uniqueProperties;
    
    
    // Process each property to ensure proper data format
    $processedProperties = [];
    foreach ($properties as $property) {
        // Priority order for coordinates:
        // 1. reference_point_coords (actual plotted coordinates)
        // 2. interactive coordinates 
        // 3. regular coordinates
        $lat = null;
        $lng = null;
        
        // Helper function to validate if a value is a valid numeric coordinate
        $isValidCoordinate = function($value) {
            if (empty($value) || $value === 'null' || $value === '') {
                return false;
            }
            // Remove any non-numeric characters except decimal point, minus sign, and spaces
            $cleaned = trim($value);
            // Check if it's a valid numeric value for Bago City area (lat: 10-11, lng: 122-123)
            $numeric = filter_var($cleaned, FILTER_VALIDATE_FLOAT);
            return $numeric !== false && is_numeric($cleaned);
        };
        
        // First try reference_point_coords (actual plotted coordinates)
        if (!empty($property['reference_point'])) {
            $coords = explode(',', $property['reference_point']);
            if (count($coords) === 2) {
                $testLat = trim($coords[0]);
                $testLng = trim($coords[1]);
                // Only use if both are valid numeric coordinates
                if ($isValidCoordinate($testLat) && $isValidCoordinate($testLng)) {
                    $latFloat = floatval($testLat);
                    $lngFloat = floatval($testLng);
                    // Validate range for Bago City (lat: 10-11, lng: 122-123)
                    if ($latFloat >= 10 && $latFloat <= 11 && $lngFloat >= 122 && $lngFloat <= 123) {
                        $lat = $latFloat;
                        $lng = $lngFloat;
                    }
                }
            }
        }
        
        // Fallback to interactive coordinates
        if (empty($lat) || empty($lng)) {
            $testLat = $property['interactive_latitude'] ?? $property['latitude'] ?? null;
            $testLng = $property['interactive_longitude'] ?? $property['longitude'] ?? null;
            
            if ($testLat && $testLng && $isValidCoordinate($testLat) && $isValidCoordinate($testLng)) {
                $latFloat = floatval($testLat);
                $lngFloat = floatval($testLng);
                // Validate range for Bago City
                if ($latFloat >= 10 && $latFloat <= 11 && $lngFloat >= 122 && $lngFloat <= 123) {
                    $lat = $latFloat;
                    $lng = $lngFloat;
                }
            }
        }
        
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
        
        // Parse drawn_polygon_coordinates if available (from pending_registrations)
        // Decode it first so PHP json_encode can properly serialize it without double-encoding
        $drawnPolygonCoordinates = null;
        if (!empty($property['drawn_polygon_coordinates']) && $property['drawn_polygon_coordinates'] !== 'null') {
            try {
                if (is_string($property['drawn_polygon_coordinates'])) {
                    // Try to decode if it's a JSON string
                    $decoded = json_decode($property['drawn_polygon_coordinates'], true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        // Successfully decoded - will be properly encoded in final response
                        $drawnPolygonCoordinates = $decoded;
                    } else {
                        // If decode fails, it might already be in a different format, keep as string for now
                        $drawnPolygonCoordinates = $property['drawn_polygon_coordinates'];
                    }
                } else if (is_array($property['drawn_polygon_coordinates'])) {
                    // Already an array, use directly
                    $drawnPolygonCoordinates = $property['drawn_polygon_coordinates'];
                }
            } catch (Exception $e) {
                // If parsing fails, log but continue
                error_log("Error parsing drawn_polygon_coordinates for PIN " . ($property['pin'] ?? 'unknown') . ": " . $e->getMessage());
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
            'drawn_polygon_coordinates' => $drawnPolygonCoordinates,
            'unit_value' => $property['unit_value'],
            'total_value' => $property['total_land_value'],
            'status' => $property['status'],
            'submitted_at' => $property['submitted_at'],
            'date' => $property['date'],
            'tdn' => $property['title_no'] // Use title_no as TDN for display
        ];
        
        // Include properties that have either:
        // 1. Valid coordinates (lat/lng) OR
        // 2. Drawn polygon coordinates (plotted during registration)
        // This ensures all approved properties with plotted polygons are displayed on the map
        $hasCoordinates = !empty($lat) && !empty($lng) && $lat != '0' && $lng != '0';
        $hasDrawnPolygon = false;
        if ($drawnPolygonCoordinates !== null) {
            if (is_array($drawnPolygonCoordinates) && count($drawnPolygonCoordinates) >= 3) {
                $hasDrawnPolygon = true;
            } else if (is_string($drawnPolygonCoordinates) && 
                      $drawnPolygonCoordinates !== 'null' && 
                      $drawnPolygonCoordinates !== '' && 
                      trim($drawnPolygonCoordinates) !== '[]') {
                $hasDrawnPolygon = true;
            }
        }
        
        if ($hasCoordinates || $hasDrawnPolygon) {
            // Use center of polygon if no coordinates available but polygon exists
            if (!$hasCoordinates && $hasDrawnPolygon) {
                try {
                    $polygonData = is_array($drawnPolygonCoordinates) ? $drawnPolygonCoordinates : 
                                   (is_string($drawnPolygonCoordinates) ? json_decode($drawnPolygonCoordinates, true) : null);
                    if (is_array($polygonData) && count($polygonData) > 0 && is_array($polygonData[0]) && count($polygonData[0]) >= 2) {
                        // Calculate center from polygon coordinates
                        $sumLat = 0;
                        $sumLng = 0;
                        $count = 0;
                        foreach ($polygonData as $point) {
                            if (is_array($point) && count($point) >= 2) {
                                $sumLat += floatval($point[0]);
                                $sumLng += floatval($point[1]);
                                $count++;
                            }
                        }
                        if ($count > 0) {
                            $lat = $sumLat / $count;
                            $lng = $sumLng / $count;
                            $processedProperty['latitude'] = $lat;
                            $processedProperty['longitude'] = $lng;
                        }
                    }
                } catch (Exception $e) {
                    // Keep original behavior if parsing fails
                }
            } else {
                $processedProperty['latitude'] = $lat;
                $processedProperty['longitude'] = $lng;
            }
            $processedProperties[] = $processedProperty;
        }
    }
    
    
    // Count properties with drawn polygons for debug
    $withPolygons = 0;
    foreach ($processedProperties as $prop) {
        if (!empty($prop['drawn_polygon_coordinates'])) {
            $withPolygons++;
        }
    }
    
    // Return success response with properties
    
    echo json_encode([
        'success' => true,
        'message' => 'Properties loaded successfully',
        'properties' => $processedProperties,
        'count' => count($processedProperties),
        'total_registered' => count($properties),
        'debug_info' => [
            'pending_count' => count($pendingProperties),
            'property_table_count' => count($propertyTableRecords),
            'unique_count' => count($properties),
            'processed_count' => count($processedProperties),
            'with_polygons' => $withPolygons
        ]
    ]);
    
} catch (PDOException $e) {
    // Log error and return error response
    error_log("Get Registered Properties Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'properties' => [],
        'count' => 0
    ]);
}
?>

