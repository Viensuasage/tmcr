<?php
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'computer_operator'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

// Check if property_id is provided
if (!isset($_GET['property_id']) || empty($_GET['property_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Property ID is required']);
    exit;
}

$property_id = (int) $_GET['property_id'];

try {
    // Fetch property details
    $stmt = $pdo->prepare("
        SELECT p.property_id, p.property_Identification_No, p.area, p.classification, p.kind_of_property, p.barangay, p.tdn, p.lot_no, p.title_no,
               o.Fname, o.Mname, o.Lname, o.Address
        FROM property p
        JOIN owner o ON p.owner_id = o.owner_id
        WHERE p.property_id = ?
    ");
    
    $stmt->execute([$property_id]);
    $property = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$property) {
        http_response_code(404);
        echo json_encode(['error' => 'Property not found']);
        exit;
    }
    
    // Fetch latest assessment data for this property to get unit value reference
    $assessment_stmt = $pdo->prepare("
        SELECT unit_value, actual_use
        FROM assessment 
        WHERE Property_ID = ? 
        ORDER BY Effectivity_Date DESC 
        LIMIT 1
    ");
    
    $assessment_stmt->execute([$property_id]);
    $latest_assessment = $assessment_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Add assessment data to property if available
    if ($latest_assessment) {
        $property['unit_value'] = $latest_assessment['unit_value'];
        $property['actual_use'] = $latest_assessment['actual_use'];
    }
    
    // Return property details as JSON
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'property' => $property
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
