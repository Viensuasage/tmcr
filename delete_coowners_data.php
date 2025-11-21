<?php
session_start();
require 'db_connect.php';

// Secure role check and redirect
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

$message = '';
$error = '';

try {
    // Check if CoOwners table exists
    $pdo->query("SELECT 1 FROM CoOwners LIMIT 1");
    
    // Delete all co-owners data
    $stmt = $pdo->prepare("DELETE FROM CoOwners");
    $stmt->execute();
    
    $deleted_count = $stmt->rowCount();
    
    if ($deleted_count > 0) {
        $message = "Successfully deleted $deleted_count co-owner records from the database.";
    } else {
        $message = "No co-owner data found to delete.";
    }
    
} catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

// Redirect back to owner management
if ($message) {
    $_SESSION['message'] = $message;
} elseif ($error) {
    $_SESSION['error'] = $error;
}

header("Location: owner_management.php");
exit;
?>
