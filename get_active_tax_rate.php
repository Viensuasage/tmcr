<?php
session_start();
require 'db_connect.php';

// Temporarily disable session check for debugging
// if (!isset($_SESSION['user_id'])) {
//     http_response_code(401);
//     echo json_encode(['success' => false, 'message' => 'Unauthorized']);
//     exit;
// }

header('Content-Type: application/json');

try {
    // First try the new system (tax_rate, is_active, created_at)
    $stmt = $pdo->prepare("SELECT tax_rate FROM tax_rates WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        // Convert decimal to percentage (e.g., 0.01 to 1.00)
        $tax_rate = floatval($result['tax_rate']) * 100;
        
        echo json_encode([
            'success' => true,
            'tax_rate' => $tax_rate,
            'message' => 'Active tax rate found (new system)'
        ]);
    } else {
        // Try the old system (rate, effectivity_year)
        $stmt = $pdo->prepare("SELECT rate FROM tax_rates ORDER BY effectivity_year DESC LIMIT 1");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            // Old system stores rate as percentage, so no conversion needed
            $tax_rate = floatval($result['rate']);
            
            echo json_encode([
                'success' => true,
                'tax_rate' => $tax_rate,
                'message' => 'Tax rate found (old system)'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'No tax rate found. Please add a tax rate in Tax Rate Management.',
                'tax_rate' => 0
            ]);
        }
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'tax_rate' => 0
    ]);
}
?>
