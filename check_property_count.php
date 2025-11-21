<?php
/**
 * Simple script to check property count
 */

session_start();
require_once 'db_connect.php';

// Redirect if not logged in as owner
if (!isset($_SESSION['owner_id'])) {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['owner_id'];

echo "<h1>Property Count Check</h1>";
echo "<p><strong>Owner ID:</strong> " . $owner_id . "</p>";

// Simple count query
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE Owner_ID = ?");
$stmt->execute([$owner_id]);
$result = $stmt->fetch();
echo "<p><strong>Direct property count:</strong> " . $result['count'] . "</p>";

// Count from property_owners table
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property_owners WHERE id = ?");
$stmt->execute([$owner_id]);
$result = $stmt->fetch();
echo "<p><strong>Property owners count:</strong> " . $result['count'] . "</p>";

// Count pending registrations
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM pending_registrations WHERE submitted_by_owner_id = ? AND status = 'approved'");
$stmt->execute([$owner_id]);
$result = $stmt->fetch();
echo "<p><strong>Approved pending registrations:</strong> " . $result['count'] . "</p>";

// Count pending revisions
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM pending_revisions WHERE property_owner_id = ? AND status = 'approved'");
$stmt->execute([$owner_id]);
$result = $stmt->fetch();
echo "<p><strong>Approved pending revisions:</strong> " . $result['count'] . "</p>";

echo "<hr>";
echo "<p><a href='owner_properties.php'>View My Properties</a></p>";
echo "<p><a href='owner_unit_value_forecasting.php'>View Forecasting</a></p>";
echo "<p><a href='owner_dashboard.php'>Dashboard</a></p>";
?>
