<?php
// Set proper headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'User not logged in']);
    exit;
}

// Check user role
if (!in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied - insufficient permissions']);
    exit;
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed - only POST requests are accepted']);
    exit;
}

// Include database connection
try {
    require_once 'db_connect.php';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON input: ' . json_last_error_msg()]);
    exit;
}

// Validate basePIN
$basePIN = $input['basePIN'] ?? '';

if (empty($basePIN)) {
    http_response_code(400);
    echo json_encode(['error' => 'Base PIN is required']);
    exit;
}

// Validate PIN format: 144-##-####-##-### or 144-##-####-##-####
if (!preg_match('/^144-\d{2}-\d{4}-\d{2}-\d{3,4}$/', $basePIN)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid PIN format. Expected format: 144-##-####-##-### or 144-##-####-##-####']);
    exit;
}

try {
    // Find all existing PINs that start with the base PIN
    $stmt = $pdo->prepare("SELECT PIN FROM owner WHERE PIN LIKE ? ORDER BY PIN ASC");
    $stmt->execute([$basePIN . '%']);
    $existingPINs = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($existingPINs)) {
        // No existing PINs found, return the base PIN
        echo json_encode(['nextPIN' => $basePIN]);
        exit;
    }
    
    // Find the highest number at the end of existing PINs
    $highestNumber = 0;
    foreach ($existingPINs as $pin) {
        // Extract the last number from the PIN
        if (preg_match('/^' . preg_quote($basePIN, '/') . '-(\d+)$/', $pin, $matches)) {
            $number = intval($matches[1]);
            if ($number > $highestNumber) {
                $highestNumber = $number;
            }
        }
    }
    
    // If no numbers found, start with 1, otherwise increment
    $nextNumber = $highestNumber + 1;
    $nextPIN = $basePIN . '-' . $nextNumber;
    
    echo json_encode(['nextPIN' => $nextPIN]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
