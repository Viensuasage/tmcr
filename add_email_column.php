<?php
session_start();
require 'db_connect.php';

// Only superadmin can access this script
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Add Email Column to Users Table</h2>";

try {
    // Check if email column already exists
    $columns = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_ASSOC);
    $emailColumnExists = false;
    
    foreach ($columns as $column) {
        if ($column['Field'] === 'email') {
            $emailColumnExists = true;
            break;
        }
    }
    
    if ($emailColumnExists) {
        echo "<p style='color: green;'>✅ Email column already exists in users table.</p>";
    } else {
        // Add email column
        $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(100)");
        echo "<p style='color: green;'>✅ Email column added successfully to users table.</p>";
    }
    
    // Show current table structure
    echo "<h3>Current Users Table Structure:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
    $columns = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>Actions</h3>";
echo "<p><a href='user_management.php'>Go to User Management</a></p>";
echo "<p><a href='add_new_user.php'>Go to Add New User</a></p>";
echo "<p><a href='dashboard.php'>Back to Dashboard</a></p>";
?>
