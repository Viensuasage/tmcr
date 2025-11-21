<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

// Add Commercial/Industrial classification
$classification_name = 'Commercial/Industrial';

// Check if classification already exists
$check_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = ?");
$check_stmt->execute([$classification_name]);

if ($check_stmt->fetchColumn() == 0) {
    // Add the classification
    $stmt = $pdo->prepare("INSERT INTO classification (class_name) VALUES (?)");
    $stmt->execute([$classification_name]);
    $message = "Commercial/Industrial classification has been added successfully!";
} else {
    $message = "Commercial/Industrial classification already exists!";
}

// Redirect back to classification management with success message
header("Location: classification_management.php?success=" . urlencode($message));
exit;
?>
