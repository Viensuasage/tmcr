<?php
session_start();
require 'db_connect.php';

echo "<h2>User Management Debug</h2>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color: red;'>❌ Not logged in</p>";
    echo "<p><a href='login.php'>Login here</a></p>";
    exit;
}

echo "<p>✅ Logged in as: " . htmlspecialchars($_SESSION['full_name']) . "</p>";
echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
echo "<p>User Role: " . htmlspecialchars($_SESSION['user_role']) . "</p>";

// Check if user is superadmin
if ($_SESSION['user_role'] !== 'superadmin') {
    echo "<p style='color: red;'>❌ Access denied. Only superadmin can access user management.</p>";
    echo "<p>Current role: " . htmlspecialchars($_SESSION['user_role']) . "</p>";
    echo "<p><a href='dashboard.php'>Go back to Dashboard</a></p>";
    exit;
}

echo "<p style='color: green;'>✅ Access granted. You are superadmin.</p>";

// Test database connection
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM admin");
    $userCount = $stmt->fetchColumn();
    echo "<p style='color: green;'>✅ Database connected. Found $userCount users in admin table.</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test if admin table has the right structure
try {
    $stmt = $pdo->query("DESCRIBE admin");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<h3>Admin Table Structure:</h3>";
    echo "<ul>";
    foreach ($columns as $column) {
        echo "<li>" . htmlspecialchars($column['Field']) . " - " . htmlspecialchars($column['Type']) . "</li>";
    }
    echo "</ul>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking admin table: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Test links
echo "<h3>Test Links:</h3>";
echo "<p><a href='user_management.php' target='_blank'>🔗 Test User Management Page</a></p>";
echo "<p><a href='add_new_user.php' target='_blank'>🔗 Test Add New User Page</a></p>";

echo "<hr>";

// Show current session data
echo "<h3>Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<hr>";

// Instructions
echo "<h3>Instructions:</h3>";
echo "<ol>";
echo "<li>Make sure you're logged in as superadmin</li>";
echo "<li>Click the 'Test User Management Page' link above</li>";
echo "<li>If it works, you should see the Add New User form</li>";
echo "<li>If it doesn't work, check the error messages above</li>";
echo "</ol>";
?>
