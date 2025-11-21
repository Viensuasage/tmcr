<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

echo "<h1>Nuclear Database Fix - Delete and Recreate Users</h1>";

try {
    // Step 1: Show current state
    echo "<h2>Step 1: Current Database State</h2>";
    $stmt = $pdo->prepare("SELECT * FROM admin ORDER BY id");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background-color: #f2f2f2;'>";
    echo "<th style='padding: 10px;'>ID</th>";
    echo "<th style='padding: 10px;'>Full Name</th>";
    echo "<th style='padding: 10px;'>Username</th>";
    echo "<th style='padding: 10px;'>Current Role</th>";
    echo "<th style='padding: 10px;'>Password Hash</th>";
    echo "</tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td style='padding: 10px;'>" . $user['id'] . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td style='padding: 10px;'><code>" . htmlspecialchars($user['role'] ?: 'NULL') . "</code></td>";
        echo "<td style='padding: 10px;'><code>" . substr($user['password'], 0, 20) . "...</code></td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Step 2: Nuclear approach - Delete and recreate users
    echo "<h2>Step 2: Nuclear Approach - Delete and Recreate Users</h2>";
    
    // Store user data before deletion
    $userData = [];
    foreach ($users as $user) {
        if ($user['username'] !== 'Vien') { // Don't delete the superadmin
            $userData[] = [
                'full_name' => $user['full_name'],
                'username' => $user['username'],
                'password' => $user['password'],
                'role' => ($user['username'] === 'operator') ? 'operator' : 'operator'
            ];
        }
    }
    
    // Delete users with empty roles (except superadmin)
    echo "<h3>Deleting users with empty roles...</h3>";
    $deleteSql = "DELETE FROM admin WHERE (role IS NULL OR role = '') AND username != 'Vien'";
    echo "<p><strong>Executing:</strong> <code>" . htmlspecialchars($deleteSql) . "</code></p>";
    
    try {
        $result = $pdo->exec($deleteSql);
        echo "<p style='color: green;'>✅ Deleted $result users with empty roles</p>";
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Delete failed: " . $e->getMessage() . "</p>";
    }
    
    // Recreate users with proper roles
    echo "<h3>Recreating users with proper roles...</h3>";
    
    foreach ($userData as $user) {
        $insertSql = "INSERT INTO admin (full_name, username, password, role) VALUES (?, ?, ?, ?)";
        echo "<p><strong>Recreating:</strong> " . htmlspecialchars($user['full_name']) . " as " . htmlspecialchars($user['role']) . "</p>";
        
        try {
            $stmt = $pdo->prepare($insertSql);
            $stmt->execute([$user['full_name'], $user['username'], $user['password'], $user['role']]);
            echo "<p style='color: green;'>✅ Successfully recreated " . htmlspecialchars($user['full_name']) . "</p>";
        } catch (PDOException $e) {
            echo "<p style='color: red;'>❌ Failed to recreate " . htmlspecialchars($user['full_name']) . ": " . $e->getMessage() . "</p>";
        }
    }
    
    // Step 3: Alternative approach - Direct column modification
    echo "<h2>Step 3: Direct Column Modification</h2>";
    
    // Check if role column has constraints
    echo "<h3>Checking role column structure...</h3>";
    try {
        $stmt = $pdo->prepare("DESCRIBE admin");
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
        echo "<tr style='background-color: #f2f2f2;'>";
        echo "<th style='padding: 10px;'>Column</th>";
        echo "<th style='padding: 10px;'>Type</th>";
        echo "<th style='padding: 10px;'>Null</th>";
        echo "<th style='padding: 10px;'>Key</th>";
        echo "<th style='padding: 10px;'>Default</th>";
        echo "<th style='padding: 10px;'>Extra</th>";
        echo "</tr>";
        
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td style='padding: 10px;'>" . htmlspecialchars($column['Field']) . "</td>";
            echo "<td style='padding: 10px;'>" . htmlspecialchars($column['Type']) . "</td>";
            echo "<td style='padding: 10px;'>" . htmlspecialchars($column['Null']) . "</td>";
            echo "<td style='padding: 10px;'>" . htmlspecialchars($column['Key']) . "</td>";
            echo "<td style='padding: 10px;'>" . htmlspecialchars($column['Default']) . "</td>";
            echo "<td style='padding: 10px;'>" . htmlspecialchars($column['Extra']) . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Could not describe table: " . $e->getMessage() . "</p>";
    }
    
    // Step 4: Force update with different approaches
    echo "<h2>Step 4: Force Update with Different Approaches</h2>";
    
    // Approach 1: Update with explicit NULL handling
            $forceUpdate1 = "UPDATE admin SET role = 'computer_operator' WHERE role IS NULL OR role = '' OR role = 'NULL'";
    echo "<p><strong>Approach 1:</strong> <code>" . htmlspecialchars($forceUpdate1) . "</code></p>";
    
    try {
        $result = $pdo->exec($forceUpdate1);
        echo "<p style='color: green;'>✅ Approach 1: Rows affected: $result</p>";
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Approach 1 failed: " . $e->getMessage() . "</p>";
    }
    
    // Approach 2: Update specific users by ID
    $specificUpdates = [
        "UPDATE admin SET role = 'operator' WHERE id = 9",
        "UPDATE admin SET role = 'operator' WHERE id = 10", 
        "UPDATE admin SET role = 'operator' WHERE id = 18",
        "UPDATE admin SET role = 'operator' WHERE id = 23"
    ];
    
    foreach ($specificUpdates as $sql) {
        echo "<p><strong>Executing:</strong> <code>" . htmlspecialchars($sql) . "</code></p>";
        try {
            $result = $pdo->exec($sql);
            echo "<p style='color: green;'>✅ Rows affected: $result</p>";
        } catch (PDOException $e) {
            echo "<p style='color: red;'>❌ Failed: " . $e->getMessage() . "</p>";
        }
    }
    
    // Step 5: Final verification
    echo "<h2>Step 5: Final Database State</h2>";
    $stmt = $pdo->prepare("SELECT * FROM admin ORDER BY id");
    $stmt->execute();
    $finalUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background-color: #f2f2f2;'>";
    echo "<th style='padding: 10px;'>ID</th>";
    echo "<th style='padding: 10px;'>Full Name</th>";
    echo "<th style='padding: 10px;'>Username</th>";
    echo "<th style='padding: 10px;'>Final Role</th>";
    echo "<th style='padding: 10px;'>Display Name</th>";
    echo "<th style='padding: 10px;'>Status</th>";
    echo "</tr>";
    
    $allFixed = true;
    foreach ($finalUsers as $user) {
        $displayName = getRoleDisplayName($user['role']);
        $status = '';
        $statusColor = '';
        
        if (empty($user['role'])) {
            $status = '❌ EMPTY ROLE';
            $statusColor = 'red';
            $allFixed = false;
        } elseif ($user['role'] === 'superadmin') {
            $status = '✅ Super Admin';
            $statusColor = 'green';
        } elseif ($user['role'] === 'operator') {
            $status = '✅ Computer Operator';
            $statusColor = 'green';
        } else {
            $status = '⚠️ Unknown Role: ' . $user['role'];
            $statusColor = 'orange';
        }
        
        echo "<tr>";
        echo "<td style='padding: 10px;'>" . $user['id'] . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td style='padding: 10px;'><code>" . htmlspecialchars($user['role'] ?: 'NULL') . "</code></td>";
        echo "<td style='padding: 10px;'><strong>" . htmlspecialchars($displayName) . "</strong></td>";
        echo "<td style='padding: 10px; color: $statusColor;'><strong>$status</strong></td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    if ($allFixed) {
        echo "<div style='margin: 20px 0; padding: 20px; border: 2px solid #4CAF50; border-radius: 5px; background-color: #f0f8f0;'>";
        echo "<h3>🎉 SUCCESS! Database Fixed!</h3>";
        echo "<p>All user roles have been successfully updated in the database.</p>";
        echo "<p>Now when you view the user management page, you should see:</p>";
        echo "<ul>";
        echo "<li><strong>Computer Operator</strong> badges for operator users</li>";
        echo "<li><strong>Super Administrator</strong> badge for admin users</li>";
        echo "<li>No more blue dots - actual role names will display</li>";
        echo "</ul>";
        echo "</div>";
    } else {
        echo "<div style='margin: 20px 0; padding: 20px; border: 2px solid #f44336; border-radius: 5px; background-color: #ffebee;'>";
        echo "<h3>⚠️ WARNING: Some Users Still Have Empty Roles</h3>";
        echo "<p>There might be a database constraint or permission issue preventing updates.</p>";
        echo "<p>This could be due to:</p>";
        echo "<ul>";
        echo "<li>Database constraints on the role column</li>";
        echo "<li>Insufficient database permissions</li>";
        echo "<li>Role column being read-only</li>";
        echo "</ul>";
        echo "</div>";
    }
    
    echo "<p><a href='user_management.php?refresh=" . time() . "' style='color: #4CAF50; font-weight: bold;'>🔄 Go to User Management (Force Refresh)</a></p>";
    echo "<p><a href='test_role_display.php' style='color: #2196F3; font-weight: bold;'>🧪 Test Role Display Again</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
.badge { font-size: 12px; }
code { background-color: #f5f5f5; padding: 2px 4px; border-radius: 3px; }
</style>
