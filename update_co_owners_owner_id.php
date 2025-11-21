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
    // Update co_owners table to set owner_id for existing records
    // This links co_owners to owners through the TDN field
    $update_sql = "
        UPDATE co_owners co 
        INNER JOIN pending_registrations pr ON co.registration_id = pr.id 
        INNER JOIN owner o ON pr.tdn = o.TDN 
        SET co.owner_id = o.owner_id 
        WHERE co.owner_id IS NULL
    ";
    
    $stmt = $pdo->prepare($update_sql);
    $result = $stmt->execute();
    $affected_rows = $stmt->rowCount();
    
    if ($affected_rows > 0) {
        $message = "Successfully updated $affected_rows co-owner records with owner_id links.";
    } else {
        $message = "No co-owner records needed updating. All records are already properly linked.";
    }
    
} catch (PDOException $e) {
    $error = "Error updating co-owners: " . $e->getMessage();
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
