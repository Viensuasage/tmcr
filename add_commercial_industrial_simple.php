<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

// Check if class_type column exists
$column_exists = false;
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM classification LIKE 'class_type'");
    $column_exists = $stmt->rowCount() > 0;
} catch (Exception $e) {
    $column_exists = false;
}

// Add Commercial/Industrial classification
$classification_name = 'Commercial/Industrial';

// Check if classification already exists
$check_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = ?");
$check_stmt->execute([$classification_name]);

if ($check_stmt->fetchColumn() == 0) {
    // Add the classification
    if ($column_exists) {
        $stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, 'building')");
        $stmt->execute([$classification_name]);
        $message = "Commercial/Industrial classification has been added successfully as a building type!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO classification (class_name) VALUES (?)");
        $stmt->execute([$classification_name]);
        $message = "Commercial/Industrial classification has been added successfully!";
    }
} else {
    // Update existing classification to be building type if column exists
    if ($column_exists) {
        $update_stmt = $pdo->prepare("UPDATE classification SET class_type = 'building' WHERE class_name = ?");
        $update_stmt->execute([$classification_name]);
        $message = "Commercial/Industrial classification already exists and has been updated to building type!";
    } else {
        $message = "Commercial/Industrial classification already exists!";
    }
}

// Redirect back to classification management with success message
header("Location: classification_management.php?success=" . urlencode($message));
exit;
?>
