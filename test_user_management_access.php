<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

echo "<h2>User Management Access Test</h2>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color: red;'>❌ User not logged in</p>";
    echo "<p><a href='index.php'>Go to Login</a></p>";
    exit;
}

echo "<p style='color: green;'>✅ User logged in</p>";
echo "<p><strong>User ID:</strong> " . $_SESSION['user_id'] . "</p>";
echo "<p><strong>User Role:</strong> " . ($_SESSION['user_role'] ?? 'Not Set') . "</p>";
echo "<p><strong>Full Name:</strong> " . ($_SESSION['full_name'] ?? 'Not Set') . "</p>";

// Check user management permission
if (hasPermission('user_management')) {
    echo "<p style='color: green;'>✅ User has user_management permission</p>";
} else {
    echo "<p style='color: red;'>❌ User does not have user_management permission</p>";
}

// Check if user_management.php file exists
if (file_exists('user_management.php')) {
    echo "<p style='color: green;'>✅ user_management.php file exists</p>";
} else {
    echo "<p style='color: red;'>❌ user_management.php file not found</p>";
}

// Check if sidebar includes user management
$sidebarContent = file_get_contents('includes/sidebar.php');
if (strpos($sidebarContent, 'user_management.php') !== false) {
    echo "<p style='color: green;'>✅ Sidebar includes user_management.php link</p>";
} else {
    echo "<p style='color: red;'>❌ Sidebar does not include user_management.php link</p>";
}

echo "<hr>";
echo "<h3>Test Links:</h3>";
echo "<p><a href='user_management.php' target='_blank'>🔗 Test User Management Page</a></p>";
echo "<p><a href='dashboard.php'>🔗 Back to Dashboard</a></p>";
echo "<p><a href='includes/sidebar.php' target='_blank'>🔗 View Sidebar Code</a></p>";

echo "<hr>";
echo "<h3>Current Session Info:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";
?>
