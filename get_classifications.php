<?php
session_start();
require 'db_connect.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'User not authenticated'
    ]);
    exit;
}

try {
    // Fetch classifications from database
    $classifications_stmt = $pdo->prepare("SELECT class_name, class_type FROM classification ORDER BY class_type, class_name");
    $classifications_stmt->execute();
    $classifications = $classifications_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Separate classifications by type
    $land_classifications = [];
    $building_classifications = [];
    $machinery_classifications = [];
    
    foreach ($classifications as $classification) {
        if (strtolower($classification['class_type']) == 'land') {
            $land_classifications[] = $classification['class_name'];
        } elseif (strtolower($classification['class_type']) == 'building') {
            $building_classifications[] = $classification['class_name'];
        } elseif (strtolower($classification['class_type']) == 'machinery') {
            $machinery_classifications[] = $classification['class_name'];
        }
    }
    
    // Return success response
    echo json_encode([
        'success' => true,
        'land_classifications' => $land_classifications,
        'building_classifications' => $building_classifications,
        'machinery_classifications' => $machinery_classifications,
        'total_land' => count($land_classifications),
        'total_building' => count($building_classifications),
        'total_machinery' => count($machinery_classifications),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (PDOException $e) {
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'land_classifications' => [],
        'building_classifications' => [],
        'machinery_classifications' => []
    ]);
}
?>
