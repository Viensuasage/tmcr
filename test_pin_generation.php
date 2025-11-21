<?php
// Simple test file to check PIN generation
session_start();

// Simulate a logged-in user
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'superadmin';

// Test the PIN generation
$testPIN = '144-01-0021'; // SAGASA barangay

echo "<h2>Testing PIN Generation</h2>";
echo "<p>Testing with base PIN: $testPIN</p>";

// Make a request to get_next_pin.php
$url = 'get_next_pin.php';
$data = json_encode(['basePIN' => $testPIN]);

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($data)
        ],
        'content' => $data
    ]
]);

try {
    $response = file_get_contents($url, false, $context);
    
    if ($response === false) {
        echo "<p style='color: red;'>Error: Could not connect to get_next_pin.php</p>";
    } else {
        echo "<p style='color: green;'>Response received:</p>";
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
        
        $decoded = json_decode($response, true);
        if ($decoded) {
            if (isset($decoded['nextPIN'])) {
                echo "<p style='color: green;'>Success! Next PIN: " . $decoded['nextPIN'] . "</p>";
            } else if (isset($decoded['error'])) {
                echo "<p style='color: red;'>Error: " . $decoded['error'] . "</p>";
            }
        } else {
            echo "<p style='color: red;'>Error: Invalid JSON response</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Exception: " . $e->getMessage() . "</p>";
}

// Also test direct database connection
echo "<h3>Testing Database Connection</h3>";
try {
    require_once 'db_connect.php';
    echo "<p style='color: green;'>Database connection successful</p>";
    
    // Test query
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM owner WHERE PIN LIKE ?");
    $stmt->execute([$testPIN . '%']);
    $count = $stmt->fetchColumn();
    echo "<p>Found $count existing PINs starting with $testPIN</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
}
?>
