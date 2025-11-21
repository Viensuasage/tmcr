<?php
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<h2>Not logged in</h2>";
    echo "<p><a href='login.php'>Login here</a></p>";
    exit;
}

echo "<h2>User Management Links Test</h2>";

// Display user info
echo "<h3>Current User:</h3>";
echo "<p>Name: " . htmlspecialchars($_SESSION['full_name']) . "</p>";
echo "<p>Role: " . htmlspecialchars($_SESSION['user_role']) . "</p>";

echo "<hr>";

// Test direct access to User Management pages
echo "<h3>Direct Access Test:</h3>";
echo "<p><a href='user_management.php' target='_blank'>🔗 Test User Management Page</a></p>";
echo "<p><a href='add_new_user.php' target='_blank'>🔗 Test Add New User Page</a></p>";

echo "<hr>";

// Show expected sidebar structure
echo "<h3>Expected Sidebar Structure:</h3>";
echo "<div style='border: 1px solid #ccc; padding: 15px; background: #f9f9f9; width: 250px;'>";
echo "<h4 style='margin: 0 0 10px 0; color: #1e88e5;'>TMCR & GIS</h4>";
echo "<div style='margin-bottom: 15px;'>";
echo "<strong>" . htmlspecialchars($_SESSION['full_name']) . "</strong><br>";
echo "<small style='color: green;'>● Online</small>";
echo "</div>";
echo "<ul style='list-style: none; padding: 0; margin: 0;'>";
echo "<li style='margin: 5px 0;'>📊 Dashboard</li>";
echo "<li style='margin: 5px 0; color: #1e88e5; font-weight: bold;'>MANAGEMENT</li>";
echo "<li style='margin: 5px 0; padding-left: 15px;'>👥 Owner Management</li>";
echo "<li style='margin: 5px 0; padding-left: 15px;'>🏢 Property Management</li>";
echo "<li style='margin: 5px 0; padding-left: 15px;'>⚖️ Assessment Management</li>";
echo "<li style='margin: 5px 0; padding-left: 15px;'>🏷️ Classification</li>";
echo "<li style='margin: 5px 0; color: #1e88e5; font-weight: bold;'>TAX TRANSACTION</li>";
echo "<li style='margin: 5px 0; padding-left: 15px;'>📋 Assessment Levels</li>";
echo "<li style='margin: 5px 0; padding-left: 15px;'>🔄 Transactions</li>";
echo "<li style='margin: 5px 0; color: #1e88e5; font-weight: bold;'>GIS & TMCR</li>";
echo "<li style='margin: 5px 0; padding-left: 15px;'>🗺️ TMCR Management</li>";
echo "<li style='margin: 5px 0; padding-left: 15px;'>📍 GIS Mapping & Synchronization</li>";
echo "<li style='margin: 5px 0; color: #1e88e5; font-weight: bold;'>ADMINISTRATION</li>";
echo "<li style='margin: 5px 0; padding-left: 15px; background: #e3f2fd; padding: 5px; border-radius: 3px;'>👥 User Management</li>";
echo "<li style='margin: 5px 0; padding-left: 15px; background: #e3f2fd; padding: 5px; border-radius: 3px;'>➕ Add New User</li>";
echo "<li style='margin: 5px 0;'>🚪 Log out</li>";
echo "</ul>";
echo "</div>";

echo "<hr>";

echo "<h3>Quick Actions:</h3>";
echo "<p><a href='dashboard.php' class='btn btn-primary'>Go to Dashboard</a></p>";
echo "<p><a href='user_management.php' class='btn btn-success'>Go to User Management</a></p>";
echo "<p><a href='add_new_user.php' class='btn btn-info'>Go to Add New User</a></p>";

echo "<hr>";

echo "<h3>Troubleshooting Steps:</h3>";
echo "<ol>";
echo "<li><strong>Refresh the page:</strong> Press F5 or Ctrl+F5 to clear cache</li>";
echo "<li><strong>Check sidebar collapse:</strong> Look for a hamburger menu (☰) and click it</li>";
echo "<li><strong>Scroll down:</strong> The ADMINISTRATION section might be at the bottom</li>";
echo "<li><strong>Check user role:</strong> Make sure you're logged in as 'superadmin'</li>";
echo "<li><strong>Try direct access:</strong> Use the links above to test direct access</li>";
echo "</ol>";

echo "<p><strong>Note:</strong> The User Management links should be visible in the ADMINISTRATION section at the bottom of the sidebar.</p>";
?>
