<?php
session_start();
require 'db_connect.php';

// Check if user is logged in and has appropriate role
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

// Get current email configuration
$email_config_file = 'email_config.json';
$current_config = [
    'enable_emails' => true,
    'email_logging' => true
];

// Load existing configuration if it exists
if (file_exists($email_config_file)) {
    $file_content = file_get_contents($email_config_file);
    if ($file_content) {
        $current_config = json_decode($file_content, true) ?: $current_config;
    }
}

// Toggle the email system
$current_config['enable_emails'] = !$current_config['enable_emails'];

// Save the updated configuration
$save_result = file_put_contents($email_config_file, json_encode($current_config, JSON_PRETTY_PRINT));

if ($save_result !== false) {
    $status = $current_config['enable_emails'] ? 'enabled' : 'disabled';
    error_log("Email system $status by user: " . $_SESSION['user_id']);
    
    echo json_encode([
        'success' => true, 
        'message' => "Email system has been $status",
        'new_status' => $current_config['enable_emails']
    ]);
} else {
    echo json_encode([
        'success' => false, 
        'error' => 'Failed to save email configuration'
    ]);
}
?>
