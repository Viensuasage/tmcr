<?php
session_start();
require 'includes/simple_session.php';
require 'db_connect.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit;
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Get PIN from POST data
$pin = trim($_POST['pin'] ?? '');

if (empty($pin)) {
    echo json_encode(['success' => false, 'error' => 'PIN is required']);
    exit;
}

try {
    $results = [
        'property_exists' => false,
        'owner_exists' => false,
        'property_details' => null,
        'owner_details' => null
    ];
    
    // Check if PIN exists in Property Management
    $stmt = $pdo->prepare("
        SELECT 
            p.Property_Identification_No as pin,
            p.TDN as tdn,
            p.Classification as classification,
            p.Area as area,
            p.Barangay as barangay,
            CONCAT(o.Fname, ' ', COALESCE(o.Mname, ''), ' ', o.Lname) as owner_name,
            o.TIN as owner_tin
        FROM property p
        LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
        WHERE p.Property_Identification_No = ? OR p.PIN = ?
    ");
    $stmt->execute([$pin, $pin]);
    $property = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($property) {
        $results['property_exists'] = true;
        $results['property_details'] = $property;
    }
    
    // Check if PIN exists in Owner Management
    $stmt = $pdo->prepare("
        SELECT 
            PIN as pin,
            CONCAT(Fname, ' ', COALESCE(Mname, ''), ' ', Lname) as owner_name,
            Address as address,
            Contact as contact,
            TIN as tin,
            Owner_ID
        FROM owner 
        WHERE PIN = ?
    ");
    $stmt->execute([$pin]);
    $owner = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($owner) {
        $results['owner_exists'] = true;
        $results['owner_details'] = $owner;
    }
    
    // Return results
    echo json_encode([
        'success' => true,
        'pin' => $pin,
        'property_exists' => $results['property_exists'],
        'owner_exists' => $results['owner_exists'],
        'property_details' => $results['property_details'],
        'owner_details' => $results['owner_details']
    ]);
    
} catch (Exception $e) {
    error_log("PIN search error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Database error occurred while searching for PIN'
    ]);
}
?>