<?php
require 'db_connect.php';

// Set content type to JSON
header('Content-Type: application/json');

// Get owner ID from request
$owner_id = isset($_GET['owner_id']) ? (int)$_GET['owner_id'] : 0;

if ($owner_id <= 0) {
    echo json_encode(['hasUpdates' => false]);
    exit;
}

try {
    // Check for recent updates in pending_registrations (within last 5 minutes)
    $stmt1 = $pdo->prepare("
        SELECT COUNT(*) as count
        FROM pending_registrations 
        WHERE submitted_by_owner_id = ? 
        AND status = 'approved' 
        AND processed_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
    ");
    $stmt1->execute([$owner_id]);
    $registration_updates = $stmt1->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Check for recent updates in pending_revisions (within last 5 minutes)
    $stmt2 = $pdo->prepare("
        SELECT COUNT(*) as count
        FROM pending_revisions 
        WHERE property_owner_id = ? 
        AND status = 'approved' 
        AND updated_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
    ");
    $stmt2->execute([$owner_id]);
    $revision_updates = $stmt2->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Check if there are any updates
    $hasUpdates = ($registration_updates > 0 || $revision_updates > 0);
    
    echo json_encode([
        'hasUpdates' => $hasUpdates,
        'registrationUpdates' => $registration_updates,
        'revisionUpdates' => $revision_updates
    ]);
    
} catch (PDOException $e) {
    error_log("Error checking property updates: " . $e->getMessage());
    echo json_encode(['hasUpdates' => false]);
}
?>
