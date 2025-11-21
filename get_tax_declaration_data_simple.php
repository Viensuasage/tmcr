<?php
// Simple version without complex queries
session_start();

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set JSON header
header('Content-Type: application/json');

try {
    // Basic session check
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Not logged in']);
        exit;
    }

    // Get parameters
    $owner_id = $_GET['owner_id'] ?? '';
    $tdn = $_GET['tdn'] ?? '';

    if (!$owner_id || !$tdn) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing parameters']);
        exit;
    }

    // Return mock data for testing
    echo json_encode([
        'success' => true,
        'owner' => [
            'Lname' => 'Vivien',
            'Fname' => 'Layson',
            'Mname' => '',
            'Address' => 'Bago city engross occidental',
            'PIN' => '144-02-0427',
            'TDN' => $tdn
        ],
        'co_owners' => [],
        'properties' => [
            [
                'Lot_No' => 'LOT 620',
                'property_type' => 'Land',
                'classification' => 'Residential',
                'Area' => 300.00,
                'Market_Value' => 900000.00,
                'Actual_Use' => 'Residential',
                'Assessment_Level' => 9.00,
                'assessment_value' => 81000.00,
                'tax_rate' => 5.00,
                'tax_amount' => 4050.00
            ]
        ],
        'totals' => [
            'market_value' => 900000.00,
            'assessed_value' => 81000.00
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
