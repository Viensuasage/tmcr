<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Optional: Check foreign key dependencies before deletion
    $stmt = $pdo->prepare("DELETE FROM owner WHERE Owner_ID = ?");
    $stmt->execute([$id]);
}

header("Location: owner_management.php");
exit;
?>
