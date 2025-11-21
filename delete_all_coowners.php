<?php
session_start();
require 'db_connect.php';

// Secure role check and redirect
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

try {
    // Delete all co-owners data
    $stmt = $pdo->prepare("DELETE FROM coowners");
    $stmt->execute();
    $deleted_count = $stmt->rowCount();
    
    $_SESSION['message'] = "Successfully deleted $deleted_count co-owner records from the database.";
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Error deleting co-owners: " . $e->getMessage();
}

// Redirect back to owner management
header("Location: owner_management.php");
exit;
?>
