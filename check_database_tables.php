<?php
session_start();
require 'db_connect.php';

echo "<h2>Database Tables Check</h2>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color: red;'>❌ Not logged in</p>";
    exit;
}

echo "<p>Current user: " . htmlspecialchars($_SESSION['full_name']) . " (" . htmlspecialchars($_SESSION['user_role']) . ")</p>";

// Get all tables
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Available Tables:</h3>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li><strong>" . htmlspecialchars($table) . "</strong></li>";
    }
    echo "</ul>";
    
    // Check if 'users' table exists
    if (in_array('users', $tables)) {
        echo "<p style='color: green;'>✅ 'users' table exists</p>";
        
        // Check users table structure
        $stmt = $pdo->query("DESCRIBE users");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Users Table Structure:</h4>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check if 'admin' table exists (might be the actual user table)
        if (in_array('admin', $tables)) {
            echo "<p style='color: orange;'>⚠️ 'admin' table also exists - this might be the actual user table</p>";
            
            $stmt = $pdo->query("DESCRIBE admin");
            $adminColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h4>Admin Table Structure:</h4>";
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
            foreach ($adminColumns as $column) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
                echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
                echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
                echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
                echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ 'users' table does not exist</p>";
        
        // Check if 'admin' table exists instead
        if (in_array('admin', $tables)) {
            echo "<p style='color: orange;'>⚠️ Found 'admin' table instead - this might be the user table</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Check which table is being used for authentication
echo "<h3>Authentication Check:</h3>";
try {
    // Check if current user exists in users table
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $inUsersTable = $stmt->fetchColumn();
    
    // Check if current user exists in admin table
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admin WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $inAdminTable = $stmt->fetchColumn();
    
    echo "<p>Current user ID: " . $_SESSION['user_id'] . "</p>";
    echo "<p>User found in 'users' table: " . ($inUsersTable ? 'Yes' : 'No') . "</p>";
    echo "<p>User found in 'admin' table: " . ($inAdminTable ? 'Yes' : 'No') . "</p>";
    
    if ($inAdminTable && !$inUsersTable) {
        echo "<p style='color: orange;'>⚠️ The system is using the 'admin' table for authentication, not 'users' table</p>";
        echo "<p>This might be why user_management.php is not working properly.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking authentication: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>Check if the 'users' table exists and has the right structure</li>";
echo "<li>If 'admin' table is being used instead, we need to update user_management.php</li>";
echo "<li>Make sure you're logged in as superadmin</li>";
echo "<li>Try accessing the test links below</li>";
echo "</ol>";

echo "<hr>";

echo "<h3>Test Links:</h3>";
echo "<p><a href='test_user_management.php'>🔗 Test User Management</a></p>";
echo "<p><a href='user_management.php'>🔗 Direct User Management</a></p>";
echo "<p><a href='add_new_user.php'>🔗 Direct Add New User</a></p>";
?>
