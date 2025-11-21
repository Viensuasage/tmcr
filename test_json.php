<?php
// Disable error display to prevent HTML in JSON response
error_reporting(0);
ini_set('display_errors', 0);

// Start session to check login status
session_start();

// Simple JSON test endpoint
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Ensure clean output buffer
if (ob_get_length()) ob_clean();

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['user_role'] ?? 'none';

$response = [
    'success' => true,
    'message' => 'JSON test successful',
    'timestamp' => date('Y-m-d H:i:s'),
    'php_version' => phpversion(),
    'server_info' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'Unknown',
    'session_info' => [
        'is_logged_in' => $is_logged_in,
        'user_role' => $user_role,
        'session_id' => session_id()
    ],
    'request_uri' => $_SERVER['REQUEST_URI'] ?? 'Unknown',
    'script_name' => $_SERVER['SCRIPT_NAME'] ?? 'Unknown'
];

// Log the response for debugging
error_log("test_json.php: Sending response: " . json_encode($response));

echo json_encode($response);
exit;
?>
