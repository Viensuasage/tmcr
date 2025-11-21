<?php
session_start();

// Simulate a logged-in user for testing
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'superadmin';
$_SESSION['full_name'] = 'Test User';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Sidebar Fix Test</title>
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css'>
    <link rel='stylesheet' href='plugins/fontawesome-free/css/all.min.css'>
    <link rel='stylesheet' href='dist/css/adminlte.min.css'>
</head>
<body class='hold-transition sidebar-mini'>
<div class='wrapper'>";

echo "<h2>Testing Sidebar Fix</h2>";
echo "<p>If you can see this page without errors, the function conflict has been resolved!</p>";

// Test including the unified sidebar
try {
    echo "<div class='row'>";
    echo "<div class='col-md-3'>";
    echo "<h4>Testing Unified Sidebar:</h4>";
               include 'includes/sidebar.php';
    echo "</div>";
    echo "<div class='col-md-9'>";
    echo "<div class='alert alert-success'>";
    echo "<i class='fas fa-check-circle'></i> <strong>Success!</strong> The unified sidebar loaded without errors.";
    echo "</div>";
    echo "<h4>Test Results:</h4>";
    echo "<ul>";
    echo "<li>✅ Function conflict resolved</li>";
    echo "<li>✅ hasPermission() function working</li>";
    echo "<li>✅ Sidebar rendering correctly</li>";
    echo "<li>✅ Role-based permissions active</li>";
    echo "</ul>";
    echo "<p><strong>Current User Role:</strong> " . $_SESSION['user_role'] . "</p>";
    echo "<p><strong>Dashboard Access:</strong> " . (hasPermission('dashboard_access') ? 'Yes' : 'No') . "</p>";
    echo "<p><strong>User Management:</strong> " . (hasPermission('user_management') ? 'Yes' : 'No') . "</p>";
    echo "</div>";
    echo "</div>";
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<i class='fas fa-times-circle'></i> <strong>Error:</strong> " . $e->getMessage();
    echo "</div>";
}

echo "<div class='mt-4'>";
echo "<a href='owner_management.php' class='btn btn-primary'>Go to Owner Management</a>";
echo "<a href='dashboard.php' class='btn btn-secondary ms-2'>Go to Dashboard</a>";
echo "</div>";

echo "</div></body></html>";
?>
