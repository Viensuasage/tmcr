<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

echo "<h1>Fix ALL Empty Roles - Comprehensive Database Update</h1>";

try {
    // Step 1: Show current state
    echo "<h2>Step 1: Current Database State</h2>";
    $stmt = $pdo->prepare("SELECT * FROM admin ORDER BY id");
    $stmt->execute();
    $allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background-color: #f2f2f2;'>";
    echo "<th style='padding: 10px;'>ID</th>";
    echo "<th style='padding: 10px;'>Full Name</th>";
    echo "<th style='padding: 10px;'>Username</th>";
    echo "<th style='padding: 10px;'>Current Role</th>";
    echo "<th style='padding: 10px;'>Display Name</th>";
    echo "<th style='padding: 10px;'>Status</th>";
    echo "</tr>";
    
    $usersWithEmptyRoles = [];
    foreach ($allUsers as $user) {
        $displayName = getRoleDisplayName($user['role']);
        $status = '';
        $statusColor = '';
        
        if (empty($user['role'])) {
            $status = '❌ EMPTY ROLE - WILL FIX';
            $statusColor = 'red';
            $usersWithEmptyRoles[] = $user;
        } elseif ($user['role'] === 'superadmin') {
            $status = '✅ Super Admin - KEEP';
            $statusColor = 'green';
        } elseif ($user['role'] === 'computer_operator') {
            $status = '✅ Computer Operator - OK';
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
    
    // Step 2: Fix all empty roles
    if (!empty($usersWithEmptyRoles)) {
        echo "<h2>Step 2: Fix Empty Roles</h2>";
        echo "<p><strong>Found " . count($usersWithEmptyRoles) . " users with empty roles that need fixing:</strong></p>";
        
        foreach ($usersWithEmptyRoles as $user) {
            echo "<p>• " . htmlspecialchars($user['full_name']) . " (" . htmlspecialchars($user['username']) . ")</p>";
        }
        
        // Update all users with empty roles
        $updateSql = "UPDATE admin SET role = 'computer_operator' WHERE role IS NULL OR role = ''";
        echo "<p><strong>Executing:</strong> <code>" . htmlspecialchars($updateSql) . "</code></p>";
        
        $result = $pdo->exec($updateSql);
        echo "<p style='color: green;'>✅ Updated $result users with empty roles to 'computer_operator'</p>";
        
        // Step 3: Verify the updates
        echo "<h2>Step 3: Verify Updates</h2>";
        $stmt = $pdo->prepare("SELECT * FROM admin ORDER BY id");
        $stmt->execute();
        $updatedUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
        echo "<tr style='background-color: #f2f2f2;'>";
        echo "<th style='padding: 10px;'>ID</th>";
        echo "<th style='padding: 10px;'>Full Name</th>";
        echo "<th style='padding: 10px;'>Username</th>";
        echo "<th style='padding: 10px;'>New Role</th>";
        echo "<th style='padding: 10px;'>Display Name</th>";
        echo "<th style='padding: 10px;'>Status</th>";
        echo "</tr>";
        
        $allFixed = true;
        foreach ($updatedUsers as $user) {
            $displayName = getRoleDisplayName($user['role']);
            $status = '';
            $statusColor = '';
            
            if (empty($user['role'])) {
                $status = '❌ STILL EMPTY ROLE';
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
            echo "<h3>🎉 SUCCESS! All Empty Roles Fixed!</h3>";
            echo "<p>All users now have proper roles and should display correctly in the user management page.</p>";
            echo "<p><strong>Users fixed:</strong></p>";
            echo "<ul>";
            foreach ($usersWithEmptyRoles as $user) {
                echo "<li>" . htmlspecialchars($user['full_name']) . " → Computer Operator</li>";
            }
            echo "</ul>";
            echo "</div>";
        } else {
            echo "<div style='margin: 20px 0; padding: 20px; border: 2px solid #f44336; border-radius: 5px; background-color: #ffebee;'>";
            echo "<h3>⚠️ WARNING: Some Users Still Have Empty Roles</h3>";
            echo "<p>There might be a database constraint preventing updates.</p>";
            echo "</div>";
        }
    } else {
        echo "<div style='margin: 20px 0; padding: 20px; border: 2px solid #2196F3; border-radius: 5px; background-color: #e3f2fd;'>";
        echo "<h3>✅ No Empty Roles Found!</h3>";
        echo "<p>All users already have proper roles assigned.</p>";
        echo "</div>";
    }
    
    echo "<p><a href='user_management.php?refresh=" . time() . "' style='color: #4CAF50; font-weight: bold;'>🔄 Go to User Management (Force Refresh)</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
.badge { font-size: 12px; }
code { background-color: #f5f5f5; padding: 2px 4px; border-radius: 3px; }
</style>
