<?php
session_start();
require 'db_connect.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON input']);
    exit;
}

$registration_id = $input['registration_id'] ?? null;

// Validate registration ID
if (!$registration_id) {
    echo json_encode(['success' => false, 'error' => 'Missing registration ID']);
    exit;
}

try {
    // Check if registration exists and has coordinates
    $stmt = $pdo->prepare("SELECT id, latitude, longitude, status FROM pending_registrations WHERE id = ?");
    $stmt->execute([$registration_id]);
    $registration = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$registration) {
        echo json_encode(['success' => false, 'error' => 'Registration not found']);
        exit;
    }
    
    if ($registration['status'] !== 'pending') {
        echo json_encode(['success' => false, 'error' => 'Registration has already been processed']);
        exit;
    }
    
    // Check if coordinates are set
    if (empty($registration['latitude']) || empty($registration['longitude'])) {
        echo json_encode(['success' => false, 'error' => 'Property coordinates must be set before submission']);
        exit;
    }
    
    // Update the registration status to indicate it's ready for admin review
    // We'll keep it as 'pending' but add a timestamp to show it's been submitted
    $stmt = $pdo->prepare("UPDATE pending_registrations SET submitted_at = CURRENT_TIMESTAMP WHERE id = ?");
    $result = $stmt->execute([$registration_id]);
    
    if ($result) {
        echo json_encode([
            'success' => true, 
            'message' => 'Land registration submitted successfully',
            'registration_id' => $registration_id
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to submit registration']);
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
