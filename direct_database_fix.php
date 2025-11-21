<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

echo "<h1>Direct Database Fix - SQL Commands</h1>";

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
    echo "</tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td style='padding: 10px;'>" . $user['id'] . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td style='padding: 10px;'><code>" . htmlspecialchars($user['role'] ?: 'NULL') . "</code></td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Step 2: Direct SQL Updates
    echo "<h2>Step 2: Direct SQL Updates</h2>";
    
    // Update each user with direct SQL
    $sqlCommands = [
        "UPDATE admin SET role = 'superadmin' WHERE username = 'Vien'",
        "UPDATE admin SET role = 'computer_operator' WHERE username = 'operator'",
        "UPDATE admin SET role = 'computer_operator' WHERE username = 'Jenny'",
        "UPDATE admin SET role = 'computer_operator' WHERE username = 'Snow'",
        "UPDATE admin SET role = 'computer_operator' WHERE username = 'Shane'"
    ];
    
    foreach ($sqlCommands as $sql) {
        echo "<p><strong>Executing:</strong> <code>" . htmlspecialchars($sql) . "</code></p>";
        
        try {
            $result = $pdo->exec($sql);
            if ($result !== false) {
                echo "<p style='color: green;'>✅ SQL executed successfully. Rows affected: $result</p>";
            } else {
                echo "<p style='color: orange;'>⚠️ SQL executed but no rows affected</p>";
            }
        } catch (PDOException $e) {
            echo "<p style='color: red;'>❌ SQL failed: " . $e->getMessage() . "</p>";
        }
        
        echo "<hr>";
    }
    
    // Step 3: Alternative approach - Update by ID
    echo "<h2>Step 3: Update by ID (Alternative)</h2>";
    
    $idUpdates = [
        [1, 'superadmin'],  // Vivien
        [9, 'computer_operator'],    // Jenny
        [10, 'computer_operator'],   // Snow
        [18, 'computer_operator'],   // Test Operator
        [23, 'computer_operator']    // Shane
    ];
    
    foreach ($idUpdates as $update) {
        $id = $update[0];
        $role = $update[1];
        $sql = "UPDATE admin SET role = '$role' WHERE id = $id";
        
        echo "<p><strong>Executing:</strong> <code>" . htmlspecialchars($sql) . "</code></p>";
        
        try {
            $result = $pdo->exec($sql);
            if ($result !== false) {
                echo "<p style='color: green;'>✅ Updated ID $id to role '$role'. Rows affected: $result</p>";
            } else {
                echo "<p style='color: orange;'>⚠️ No rows affected for ID $id</p>";
            }
        } catch (PDOException $e) {
            echo "<p style='color: red;'>❌ Failed for ID $id: " . $e->getMessage() . "</p>";
        }
    }
    
    // Step 4: Force update all empty roles
    echo "<h2>Step 4: Force Update All Empty Roles</h2>";
    
            $forceSql = "UPDATE admin SET role = 'computer_operator' WHERE role IS NULL OR role = ''";
    echo "<p><strong>Executing:</strong> <code>" . htmlspecialchars($forceSql) . "</code></p>";
    
    try {
        $result = $pdo->exec($forceSql);
        if ($result !== false) {
            echo "<p style='color: green;'>✅ Force update successful. Rows affected: $result</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Force update executed but no rows affected</p>";
        }
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Force update failed: " . $e->getMessage() . "</p>";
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
        } elseif ($user['role'] === 'computer_operator') {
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
