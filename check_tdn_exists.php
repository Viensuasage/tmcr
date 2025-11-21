<?php
// Database connection
require_once 'includes/db_connection.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if TDN parameter is provided
if (!isset($_POST['tdn']) || empty($_POST['tdn'])) {
    echo json_encode(['error' => 'TDN parameter is required']);
    exit;
}

$tdn = trim($_POST['tdn']);

try {
    // Check if TDN exists in the properties table
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM properties WHERE TDN = ?");
    $stmt->execute([$tdn]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $exists = $result['count'] > 0;
    
    echo json_encode([
        'exists' => $exists,
        'tdn' => $tdn
    ]);
    
} catch (PDOException $e) {
    // Log error for debugging
    error_log("Error checking TDN: " . $e->getMessage());
    
    echo json_encode([
        'error' => 'Database error occurred',
        'exists' => false // Default to false on error to not block form submission
    ]);
}
?>
