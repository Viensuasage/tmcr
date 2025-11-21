<?php
session_start();
require 'db_connect.php';

// Check if user is logged in and has permission
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

if (!in_array($_SESSION['role'], ['superadmin', 'computer_operator'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Insufficient permissions']);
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

$owner = null;
$properties = [];
$co_owners = [];
$total_assessed_value = 0;
$total_market_value = 0;

try {
    // Debug logging
    error_log("Fetching tax declaration data for owner_id: $owner_id, TDN: $tdn");
    
    // Get main owner
    $owner_stmt = $pdo->prepare("SELECT * FROM owner WHERE owner_id = ? AND TDN = ?");
    $owner_stmt->execute([$owner_id, $tdn]);
    $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$owner) {
        http_response_code(404);
        echo json_encode(['error' => 'Owner not found']);
        exit;
    }
    
    if ($owner) {
        // Get co-owners
        $co_owner_stmt = $pdo->prepare("
            SELECT * FROM owner 
            WHERE TDN = ? AND owner_id != ? 
            ORDER BY Lname, Fname
        ");
        $co_owner_stmt->execute([$tdn, $owner_id]);
        $co_owners = $co_owner_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get properties with complete assessment details
        $property_stmt = $pdo->prepare("
            SELECT 
                p.*,
                a.assessment_value,
                a.Assessment_Level,
                a.Effectivity_Date,
                a.Market_Value,
                a.Actual_Use,
                cl.classification_name as classification
            FROM property p
            LEFT JOIN assessment a ON p.property_id = a.property_id
            LEFT JOIN classification cl ON p.classification_id = cl.classification_id
            WHERE p.owner_id = ? AND p.TDN = ?
            ORDER BY p.Lot_No
        ");
        $property_stmt->execute([$owner_id, $tdn]);
        $properties = $property_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get tax rate separately
        $tax_rate_stmt = $pdo->prepare("
            SELECT tax_rate FROM tax_rates 
            WHERE year = YEAR(CURDATE()) AND is_active = 1 
            LIMIT 1
        ");
        $tax_rate_stmt->execute();
        $tax_rate_result = $tax_rate_stmt->fetch(PDO::FETCH_ASSOC);
        $tax_rate = $tax_rate_result ? $tax_rate_result['tax_rate'] : 0;
        
        // Calculate totals and add tax information
        foreach ($properties as &$property) {
            $property['tax_rate'] = $tax_rate;
            $property['tax_amount'] = ($property['assessment_value'] ?? 0) * $tax_rate / 100;
            $total_market_value += $property['Market_Value'] ?? 0;
            $total_assessed_value += $property['assessment_value'] ?? 0;
        }
    }
    
    // Return JSON response
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'owner' => $owner,
        'co_owners' => $co_owners,
        'properties' => $properties,
        'totals' => [
            'market_value' => $total_market_value,
            'assessed_value' => $total_assessed_value
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Tax declaration data error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} catch (Error $e) {
    error_log("Tax declaration data fatal error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Fatal error: ' . $e->getMessage()]);
}
?>
