<?php
session_start();
require 'db_connect.php';

// Secure role check and redirect
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Form Submission Debug</h2>";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    echo "<h3>All POST Data:</h3>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    
    echo "<h3>Co-Owners Data:</h3>";
    if (isset($_POST['co_owners'])) {
        echo "<pre>" . print_r($_POST['co_owners'], true) . "</pre>";
        echo "<p>Number of co-owners: " . count($_POST['co_owners']) . "</p>";
    } else {
        echo "<p style='color: red; font-weight: bold;'>❌ NO CO-OWNERS DATA FOUND!</p>";
    }
    
    echo "<h3>Raw POST Data:</h3>";
    echo "<pre>" . file_get_contents('php://input') . "</pre>";
    
} else {
    echo "<p>No POST data received.</p>";
}

echo "<br><a href='add_owner.php'>Back to Add Owner</a>";
?>
