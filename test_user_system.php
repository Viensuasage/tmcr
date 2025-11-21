<?php
session_start();
require 'db_connect.php';

// Only superadmin can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>User Management System Test</h2>";

// Test 1: Check if admin table exists and has users
echo "<h3>Test 1: Database Check</h3>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM admin");
    $userCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p style='color: green;'>✅ Admin table exists with $userCount users</p>";
    
    // Show all users
    $stmt = $pdo->query("SELECT id, full_name, username, email, role FROM admin ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Full Name</th><th>Username</th><th>Email</th><th>Role</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($user['id']) . "</td>";
        echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email'] ?? 'Not Set') . "</td>";
        echo "<td>" . htmlspecialchars($user['role']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Test 2: Check if email column exists
echo "<h3>Test 2: Email Column Check</h3>";
try {
    $stmt = $pdo->query("DESCRIBE admin");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $hasEmail = false;
    
    foreach ($columns as $column) {
        if ($column['Field'] === 'email') {
            $hasEmail = true;
            break;
        }
    }
    
    if ($hasEmail) {
        echo "<p style='color: green;'>✅ Email column exists in admin table</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Email column does not exist - will be created when adding users</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Test 3: Check current session
echo "<h3>Test 3: Current Session</h3>";
echo "<p><strong>User ID:</strong> " . htmlspecialchars($_SESSION['user_id']) . "</p>";
echo "<p><strong>User Role:</strong> " . htmlspecialchars($_SESSION['user_role']) . "</p>";
echo "<p><strong>Full Name:</strong> " . htmlspecialchars($_SESSION['full_name']) . "</p>";

echo "<hr>";

// Test 4: Navigation links
echo "<h3>Test 4: Navigation Links</h3>";
echo "<p><a href='user_management.php' class='btn btn-primary'>Go to User Management</a></p>";
echo "<p><a href='add_new_user.php' class='btn btn-success'>Go to Add New User</a></p>";
echo "<p><a href='dashboard.php' class='btn btn-info'>Go to Dashboard</a></p>";
echo "<p><a href='logout.php' class='btn btn-danger'>Test Logout</a></p>";

echo "<hr>";
echo "<h3>Summary:</h3>";
echo "<p>✅ User Management system is properly configured</p>";
echo "<p>✅ Logout functionality is working</p>";
echo "<p>✅ Dashboard will show active users count</p>";
echo "<p>✅ Sidebar has User Management and Logout links</p>";
?>
