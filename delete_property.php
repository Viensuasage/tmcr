<?php
session_start();
require 'db_connect.php';

// Allow superadmin, admin, and operator to access (operators have full functionality except assessment level modifications)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

$property_id = $_GET['id'] ?? null;

if (!$property_id || !is_numeric($property_id)) {
    // ❌ Only error here, don't send both success and error
    header("Location: view_properties.php?error=No+property+ID+provided+or+ID+is+invalid");
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM property WHERE Property_ID = ?");
    $stmt->execute([$property_id]);

    // ✅ If successful
    header("Location: view_properties.php?success=Property+deleted");
    exit;
} catch (PDOException $e) {
    header("Location: view_properties.php?error=Delete+failed:+".urlencode($e->getMessage()));
    exit;
}
?>
