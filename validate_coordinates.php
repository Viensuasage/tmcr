<?php
/**
 * Coordinate Validation System
 * Checks if property coordinates already exist in the system
 */

// Database connection (only if not already included)
if (!isset($pdo)) {
    require_once 'db_connect.php';
}

/**
 * Check if coordinates already exist in the system
 * @param float $latitude
 * @param float $longitude
 * @param string $tolerance - coordinate tolerance in decimal degrees (default: 0.0001 ≈ 11 meters)
 * @return array - ['exists' => boolean, 'existing_property' => array|null, 'message' => string]
 */
function validatePropertyCoordinates($latitude, $longitude, $tolerance = 0.0001) {
    global $pdo;
    
    try {
        // Check in pending_registrations table
        $stmt = $pdo->prepare("
            SELECT id, fname, lname, pin, barangay, area, latitude, longitude, status
            FROM pending_registrations 
            WHERE latitude IS NOT NULL 
            AND longitude IS NOT NULL 
            AND ABS(latitude - ?) <= ? 
            AND ABS(longitude - ?) <= ?
            AND status IN ('pending', 'approved')
        ");
        $stmt->execute([$latitude, $tolerance, $longitude, $tolerance]);
        $pending_result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Check in property table (approved properties)
        $stmt = $pdo->prepare("
            SELECT p.property_id, p.latitude, p.longitude, p.PIN, p.Barangay, p.Area, 
                   o.fname, o.lname, o.mname
            FROM property p
            LEFT JOIN owner o ON p.owner_id = o.owner_id
            WHERE p.latitude IS NOT NULL 
            AND p.longitude IS NOT NULL 
            AND ABS(p.latitude - ?) <= ? 
            AND ABS(p.longitude - ?) <= ?
        ");
        $stmt->execute([$latitude, $tolerance, $longitude, $tolerance]);
        $property_result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Return results
        if ($pending_result) {
            return [
                'exists' => true,
                'existing_property' => $pending_result,
                'message' => "This property is already registered under another owner in the system. Plotting is not allowed.",
                'source' => 'pending_registrations',
                'owner_name' => $pending_result['fname'] . ' ' . $pending_result['lname'],
                'pin' => $pending_result['pin'],
                'status' => $pending_result['status']
            ];
        }
        
        if ($property_result) {
            return [
                'exists' => true,
                'existing_property' => $property_result,
                'message' => "This property is already registered under another owner in the system. Plotting is not allowed.",
                'source' => 'property',
                'owner_name' => trim($property_result['fname'] . ' ' . $property_result['mname'] . ' ' . $property_result['lname']),
                'pin' => $property_result['PIN'],
                'status' => 'approved'
            ];
        }
        
        return [
            'exists' => false,
            'existing_property' => null,
            'message' => "Coordinates are available for registration.",
            'source' => null,
            'owner_name' => null,
            'pin' => null,
            'status' => null
        ];
        
    } catch (PDOException $e) {
        error_log("Coordinate validation error: " . $e->getMessage());
        return [
            'exists' => false,
            'existing_property' => null,
            'message' => "Unable to validate coordinates. Please try again.",
            'source' => null,
            'owner_name' => null,
            'pin' => null,
            'status' => null,
            'error' => true
        ];
    }
}

/**
 * AJAX endpoint for coordinate validation
 * Only execute if this file is being called directly as an AJAX endpoint
 */
if (basename(__FILE__) === basename($_SERVER['PHP_SELF'])
    && isset($_SERVER['REQUEST_METHOD']) 
    && $_SERVER['REQUEST_METHOD'] === 'POST' 
    && isset($_POST['action']) 
    && $_POST['action'] === 'validate_coordinates') {
    header('Content-Type: application/json');
    
    $latitude = floatval($_POST['latitude'] ?? 0);
    $longitude = floatval($_POST['longitude'] ?? 0);
    $tolerance = floatval($_POST['tolerance'] ?? 0.0001);
    
    if ($latitude == 0 || $longitude == 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid coordinates provided'
        ]);
        exit;
    }
    
    $result = validatePropertyCoordinates($latitude, $longitude, $tolerance);
    echo json_encode($result);
    exit;
}

/**
 * Validate polygon coordinates for overlaps/duplicates
 * @param string $coordinates_json - JSON string of polygon coordinates
 * @param int $edit_id - ID to exclude from check (for edits)
 * @return array - ['exists' => boolean, 'message' => string]
 */
function validatePolygonCoordinates($coordinates_json, $edit_id = null) {
    global $pdo;
    
    try {
        if (empty($coordinates_json)) {
            return ['exists' => false, 'message' => 'No coordinates provided'];
        }
        
        // Check for duplicate polygons in pending_registrations
        $sql = "SELECT id, fname, lname, pin FROM pending_registrations 
                WHERE drawn_polygon_coordinates = ? AND status IN ('pending', 'approved')";
        if ($edit_id) {
            $sql .= " AND id != ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$coordinates_json, $edit_id]);
        } else {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$coordinates_json]);
        }
        
        if ($result = $stmt->fetch(PDO::FETCH_ASSOC)) {
            return [
                'exists' => true,
                'message' => "This polygon already exists under {$result['fname']} {$result['lname']} (PIN: {$result['pin']})"
            ];
        }
        
        return ['exists' => false, 'message' => 'Polygon is unique'];
        
    } catch (PDOException $e) {
        error_log("Polygon validation error: " . $e->getMessage());
        return ['exists' => false, 'message' => 'Validation error occurred'];
    }
}

/**
 * Get coordinate validation details for display
 */
function getCoordinateValidationDetails($latitude, $longitude) {
    $result = validatePropertyCoordinates($latitude, $longitude);
    
    if ($result['exists']) {
        $details = [
            'is_duplicate' => true,
            'message' => $result['message'],
            'existing_owner' => $result['owner_name'],
            'existing_pin' => $result['pin'],
            'existing_status' => $result['status'],
            'source_table' => $result['source']
        ];
    } else {
        $details = [
            'is_duplicate' => false,
            'message' => $result['message']
        ];
    }
    
    return $details;
}
?>
