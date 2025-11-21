<?php
session_start();
require 'db_connect.php';

// Secure role check and redirect
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Co-Owner Form Submission Test</h2>";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    echo "<h3>POST Data Received:</h3>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    
    // Check co-owners data specifically
    if (isset($_POST['co_owners'])) {
        echo "<h3>Co-Owners Data:</h3>";
        echo "<pre>" . print_r($_POST['co_owners'], true) . "</pre>";
        
        $co_owners = [];
        if (is_array($_POST['co_owners'])) {
            foreach ($_POST['co_owners'] as $co_owner) {
                if (!empty($co_owner['lname']) || !empty($co_owner['fname']) || !empty($co_owner['mname'])) {
                    $co_owners[] = [
                        'lname' => $co_owner['lname'] ?? '',
                        'fname' => $co_owner['fname'] ?? '',
                        'mname' => $co_owner['mname'] ?? ''
                    ];
                }
            }
        }
        
        echo "<h3>Processed Co-Owners:</h3>";
        echo "<pre>" . print_r($co_owners, true) . "</pre>";
        echo "<p>Number of co-owners: " . count($co_owners) . "</p>";
    } else {
        echo "<p style='color: red;'>No co_owners data found in POST!</p>";
    }
} else {
    echo "<p>No POST data received. This page is for testing form submissions.</p>";
}

echo "<br><a href='add_owner.php'>Back to Add Owner</a>";
?>
