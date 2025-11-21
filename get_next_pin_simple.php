<?php
// Set proper headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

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

// Debug: Log what was received
error_log("Received basePIN: " . var_export($basePIN, true));
error_log("Input data: " . var_export($input, true));

if (empty($basePIN)) {
    http_response_code(400);
    echo json_encode(['error' => 'Base PIN is required']);
    exit;
}

// Validate PIN format: 144-##-###-##-### or 144-##-###-##-#### (new format: 144-DD-BBB-SS-PPP)
error_log("Testing PIN format for: " . $basePIN);
error_log("Regex test result: " . var_export(preg_match('/^144-\d{2}-\d{3}-\d{2}-\d{3,4}$/', $basePIN), true));

if (!preg_match('/^144-\d{2}-\d{3}-\d{2}-\d{3,4}$/', $basePIN)) {
    http_response_code(400);
    error_log("PIN validation failed for: " . $basePIN);
    echo json_encode(['error' => 'Invalid PIN format. Expected format: 144-##-###-##-### or 144-##-###-##-####']);
    exit;
}

try {
    // Create correct format: 144-##-####-##-###
    $parts = explode('-', $basePIN);
    if (count($parts) >= 5) {
        $cityCode = $parts[0]; // 144
        $districtCode = $parts[1]; // 01 or 02
        $barangayCode = $parts[2]; // 0001, 0002, etc.
        $twoDigitCode = $parts[3]; // 01, 02, etc.
        $threeDigitCode = $parts[4]; // 001, 002, etc.
        $basePIN = $cityCode . '-' . $districtCode . '-' . $barangayCode . '-' . $twoDigitCode . '-' . $threeDigitCode;
    }
    
    // Extract the base part (first 16-17 characters: 144-##-###-##-###)
    $basePart = substr($basePIN, 0, 16);
    
    // Find all existing PINs that start with the base part
    $stmt = $pdo->prepare("SELECT PIN FROM owner WHERE PIN LIKE ? ORDER BY PIN ASC");
    $stmt->execute([$basePart . '%']);
    $existingPINs = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($existingPINs)) {
        // No existing PINs found, return the base PIN as is
        $nextPIN = $basePart;
        echo json_encode(['nextPIN' => $nextPIN]);
        exit;
    }
    
    // For the new format, we don't need auto-increment since the format is fixed
    // Just return the base PIN as is
    $nextPIN = $basePart;
    
    echo json_encode(['nextPIN' => $nextPIN]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
