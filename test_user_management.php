<?php
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<h2>Not logged in</h2>";
    echo "<p><a href='login.php'>Login here</a></p>";
    exit;
}

echo "<h2>User Management Test</h2>";
echo "<p>Current user: " . htmlspecialchars($_SESSION['full_name']) . " (" . htmlspecialchars($_SESSION['user_role']) . ")</p>";

// Check if user is superadmin
if ($_SESSION['user_role'] !== 'superadmin') {
    echo "<p style='color: red;'>❌ Access denied. Only superadmin can access user management.</p>";
    echo "<p><a href='dashboard.php'>Go back to Dashboard</a></p>";
    exit;
}

echo "<p style='color: green;'>✅ Access granted. You are superadmin.</p>";

// Test database connection
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();
    echo "<p style='color: green;'>✅ Database connected. Found $userCount users.</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test if user_management.php exists
if (file_exists('user_management.php')) {
    echo "<p style='color: green;'>✅ user_management.php file exists.</p>";
} else {
    echo "<p style='color: red;'>❌ user_management.php file not found.</p>";
}

// Test if add_new_user.php exists
if (file_exists('add_new_user.php')) {
    echo "<p style='color: green;'>✅ add_new_user.php file exists.</p>";
} else {
    echo "<p style='color: red;'>❌ add_new_user.php file not found.</p>";
}

echo "<hr>";

// Test links
echo "<h3>Test Links:</h3>";
echo "<p><a href='user_management.php' target='_blank'>🔗 Test User Management Page</a></p>";
echo "<p><a href='add_new_user.php' target='_blank'>🔗 Test Add New User Page</a></p>";

echo "<hr>";

// Check if users table has the right structure
try {
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<h3>Users Table Structure:</h3>";
    echo "<ul>";
    foreach ($columns as $column) {
        echo "<li>" . htmlspecialchars($column['Field']) . " - " . htmlspecialchars($column['Type']) . "</li>";
    }
    echo "</ul>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking users table: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Instructions
echo "<h3>Instructions:</h3>";
echo "<ol>";
echo "<li>Click the 'Test User Management Page' link above</li>";
echo "<li>If it works, you should see the Add New User form</li>";
echo "<li>If it doesn't work, check the error messages above</li>";
echo "<li>Make sure you're logged in as superadmin</li>";
echo "</ol>";

echo "<hr>";

// Force refresh link
echo "<p><a href='user_management.php?test=" . time() . "'>🔄 Force Refresh User Management</a></p>";
?>
