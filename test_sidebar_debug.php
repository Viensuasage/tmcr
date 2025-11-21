<?php
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<h2>Not logged in</h2>";
    echo "<p><a href='login.php'>Login here</a></p>";
    exit;
}

echo "<h2>Sidebar Debug Test</h2>";

// Display session information
echo "<h3>Current User Information</h3>";
echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
echo "<p>Username: " . $_SESSION['username'] . "</p>";
echo "<p>Full Name: " . $_SESSION['full_name'] . "</p>";
echo "<p>User Role: " . $_SESSION['user_role'] . "</p>";

// Check if role access file exists
echo "<h3>Role Access Control Status</h3>";
if (file_exists('includes/role_access.php')) {
    echo "<p style='color: green;'>✅ Role access file exists</p>";
    require_once 'includes/role_access.php';
    
    // Test permissions
    echo "<p>User management permission: " . (hasPermission('user_management') ? 'Yes' : 'No') . "</p>";
    echo "<p>Add user permission: " . (hasPermission('add_user') ? 'Yes' : 'No') . "</p>";
    echo "<p>Is superadmin: " . ($_SESSION['user_role'] === 'superadmin' ? 'Yes' : 'No') . "</p>";
    
} else {
    echo "<p style='color: red;'>❌ Role access file not found</p>";
}

// Check if sidebar file exists
echo "<h3>Sidebar File Status</h3>";
if (file_exists('includes/sidebar.php')) {
    echo "<p style='color: green;'>✅ Sidebar file exists</p>";
    
    // Read and display sidebar content
    $sidebarContent = file_get_contents('includes/sidebar.php');
    if (strpos($sidebarContent, 'user_management.php') !== false) {
        echo "<p style='color: green;'>✅ User Management link found in sidebar</p>";
    } else {
        echo "<p style='color: red;'>❌ User Management link NOT found in sidebar</p>";
    }
    
    if (strpos($sidebarContent, 'add_new_user.php') !== false) {
        echo "<p style='color: green;'>✅ Add New User link found in sidebar</p>";
    } else {
        echo "<p style='color: red;'>❌ Add New User link NOT found in sidebar</p>";
    }
    
} else {
    echo "<p style='color: red;'>❌ Sidebar file not found</p>";
}

echo "<hr>";
echo "<h3>Test Actions</h3>";
echo "<p><a href='dashboard.php'>Go to Dashboard (check sidebar)</a></p>";
echo "<p><a href='user_management.php'>Go to User Management</a></p>";
echo "<p><a href='add_new_user.php'>Go to Add New User</a></p>";

// Show the actual sidebar content
echo "<hr>";
echo "<h3>Sidebar Content Preview</h3>";
echo "<div style='border: 1px solid #ccc; padding: 10px; background: #f9f9f9; max-height: 400px; overflow-y: auto;'>";
echo "<pre>" . htmlspecialchars(file_get_contents('includes/sidebar.php')) . "</pre>";
echo "</div>";

echo "<hr>";
echo "<h3>Expected Sidebar Links</h3>";
echo "<p>You should see these links in the sidebar:</p>";
echo "<ul>";
echo "<li>📊 Dashboard</li>";
echo "<li>👥 Owner Management</li>";
echo "<li>🏢 Property Management</li>";
echo "<li>⚖️ Assessment Management</li>";
echo "<li>🏷️ Classification</li>";
echo "<li>📋 Assessment Levels</li>";
echo "<li>🔄 Transactions</li>";
echo "<li>🗺️ TMCR Management</li>";
echo "<li>📍 GIS Mapping & Synchronization</li>";
echo "<li style='color: blue; font-weight: bold;'>👥 User Management</li>";
echo "<li style='color: blue; font-weight: bold;'>➕ Add New User</li>";
echo "<li>🚪 Log out</li>";
echo "</ul>";

echo "<hr>";
echo "<h3>Troubleshooting</h3>";
echo "<p>If you don't see User Management in the sidebar:</p>";
echo "<ol>";
echo "<li>Make sure you're logged in as a super admin</li>";
echo "<li>Check if the sidebar is collapsed (click the hamburger menu)</li>";
echo "<li>Refresh the page (F5)</li>";
echo "<li>Clear browser cache</li>";
echo "<li>Check browser console for JavaScript errors</li>";
echo "<li>Try accessing the page directly: <a href='user_management.php'>user_management.php</a></li>";
echo "</ol>";
?>
