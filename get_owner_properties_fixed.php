<?php
require 'db_connect.php';

// Get owner_id from URL parameter
$owner_id = $_GET['owner_id'] ?? '';

if (empty($owner_id)) {
    echo json_encode(['success' => false, 'message' => 'Owner ID is required']);
    exit;
}

try {
    // Get owner information first
    $owner_stmt = $pdo->prepare("SELECT Fname, Mname, Lname FROM owner WHERE owner_id = ?");
    $owner_stmt->execute([$owner_id]);
    $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$owner) {
        echo json_encode(['success' => false, 'message' => 'Owner not found']);
        exit;
    }
    
    // Get properties for this specific owner only
    $properties_stmt = $pdo->prepare("
        SELECT DISTINCT p.*,
               pr.kind_of_property,
               pr.classification as pr_classification,
               pr.region_text,
               pr.province_text,
               pr.city_text,
               pr.barangay_text,
               pr.street_address,
               a.unit_value,
               a.actual_use
        FROM property p
        LEFT JOIN pending_registrations pr ON (
            (p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) OR
            (p.TDN IS NULL OR p.TDN = '') AND CONVERT(p.PIN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.pin USING utf8mb4) COLLATE utf8mb4_general_ci
        ) AND pr.status = 'approved'
        LEFT JOIN (
            SELECT a1.Property_ID, a1.unit_value, a1.actual_use
            FROM assessment a1
            LEFT JOIN assessment a2 ON a1.Property_ID = a2.Property_ID AND a1.Effectivity_Date < a2.Effectivity_Date
            WHERE a2.Property_ID IS NULL
        ) a ON p.property_id = a.Property_ID
        WHERE p.owner_id = ?
        ORDER BY p.property_id ASC
    ");
    
    $properties_stmt->execute([$owner_id]);
    $properties = $properties_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the response
    $response = [
        'success' => true,
        'owner' => $owner,
        'properties' => $properties,
        'count' => count($properties)
    ];
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>