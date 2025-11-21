<?php
// Database connection
require_once 'includes/db_connection.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if PIN parameter is provided
if (!isset($_POST['pin']) || empty($_POST['pin'])) {
    echo json_encode(['error' => 'PIN parameter is required']);
    exit;
}

$pin = trim($_POST['pin']);

try {
    // Check if PIN exists in the properties table
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM properties WHERE PIN = ?");
    $stmt->execute([$pin]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $exists = $result['count'] > 0;
    
    echo json_encode([
        'exists' => $exists,
        'pin' => $pin
    ]);
    
} catch (PDOException $e) {
    // Log error for debugging
    error_log("Error checking PIN: " . $e->getMessage());
    
    echo json_encode([
        'error' => 'Database error occurred',
        'exists' => false // Default to false on error to not block form submission
    ]);
}
?>
