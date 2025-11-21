<?php
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

try {
    // Get the most recent active tax rate
    $stmt = $pdo->prepare("SELECT tax_rate, year FROM tax_rates WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'tax_rate' => floatval($result['tax_rate']),
            'year' => $result['year'],
            'message' => 'Active tax rate found'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'tax_rate' => 0.01, // Default 1%
            'message' => 'No active tax rate found, using default 1%'
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'tax_rate' => 0.01, // Default 1%
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
