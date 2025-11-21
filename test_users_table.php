<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

echo "<h1>Test Users Table - User Management System</h1>";

try {
    // Test 1: Check users table contents
    echo "<h2>Step 1: Users Table Contents</h2>";
    $stmt = $pdo->prepare("SELECT * FROM users ORDER BY id");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($users)) {
        echo "<p style='color: red;'>❌ Users table is EMPTY!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
        echo "<tr style='background-color: #f2f2f2;'>";
        echo "<th style='padding: 10px;'>ID</th>";
        echo "<th style='padding: 10px;'>Full Name</th>";
        echo "<th style='padding: 10px;'>Username</th>";
        echo "<th style='padding: 10px;'>Role</th>";
        echo "<th style='padding: 10px;'>Display Name</th>";
        echo "<th style='padding: 10px;'>Status</th>";
        echo "</tr>";
        
        foreach ($users as $user) {
            $displayName = getRoleDisplayName($user['role']);
            $status = '';
            $statusColor = '';
            
            if (empty($user['role'])) {
                $status = '❌ EMPTY ROLE';
                $statusColor = 'red';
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
    }
    
    // Test 2: Test getRoleDisplayName function
    echo "<h2>Step 2: Test Role Display Function</h2>";
    echo "<p><strong>Testing getRoleDisplayName() function:</strong></p>";
    echo "<ul>";
    echo "<li>'superadmin' → " . htmlspecialchars(getRoleDisplayName('superadmin')) . "</li>";
                    echo "<li>'computer_operator' → " . htmlspecialchars(getRoleDisplayName('computer_operator')) . "</li>";
    echo "<li>'user' → " . htmlspecialchars(getRoleDisplayName('user')) . "</li>";
    echo "<li>empty string → " . htmlspecialchars(getRoleDisplayName('')) . "</li>";
    echo "<li>NULL → " . htmlspecialchars(getRoleDisplayName(null)) . "</li>";
    echo "</ul>";
    
    // Test 3: Check if roles will display correctly
    echo "<h2>Step 3: Role Display Preview</h2>";
    echo "<p><strong>How roles will appear in user management:</strong></p>";
    echo "<div style='margin: 20px 0;'>";
    foreach ($users as $user) {
        $displayName = getRoleDisplayName($user['role']);
        $badgeClass = '';
        
        if (empty($user['role'])) {
            $badgeClass = 'badge badge-secondary';
            $displayName = 'No Role';
        } elseif ($user['role'] === 'superadmin') {
            $badgeClass = 'badge badge-danger';
        } elseif ($user['role'] === 'operator') {
            $badgeClass = 'badge badge-success';
        } else {
            $badgeClass = 'badge badge-info';
        }
        
        echo "<p><strong>" . htmlspecialchars($user['full_name']) . "</strong> (" . htmlspecialchars($user['username']) . "): ";
        echo "<span class='$badgeClass' style='font-size: 12px; padding: 5px 10px;'>" . htmlspecialchars($displayName) . "</span></p>";
    }
    echo "</div>";
    
    // Test 4: Summary
    echo "<h2>Step 4: Summary</h2>";
    $emptyRoles = 0;
    $validRoles = 0;
    
    foreach ($users as $user) {
        if (empty($user['role'])) {
            $emptyRoles++;
        } else {
            $validRoles++;
        }
    }
    
    echo "<div style='margin: 20px 0; padding: 20px; border: 2px solid #2196F3; border-radius: 5px; background-color: #e3f2fd;'>";
    echo "<h3>📊 Users Table Status</h3>";
    echo "<ul>";
    echo "<li><strong>Total Users:</strong> " . count($users) . "</li>";
    echo "<li><strong>Valid Roles:</strong> $validRoles</li>";
    echo "<li><strong>Empty Roles:</strong> $emptyRoles</li>";
    echo "</ul>";
    
    if ($emptyRoles === 0) {
        echo "<p style='color: green; font-weight: bold;'>✅ All users have proper roles! The user management page should display correctly.</p>";
    } else {
        echo "<p style='color: orange; font-weight: bold;'>⚠️ $emptyRoles users have empty roles. These will show as blue dots.</p>";
    }
    echo "</div>";
    
    echo "<p><a href='user_management.php?refresh=" . time() . "' style='color: #4CAF50; font-weight: bold;'>🔄 Go to User Management (Force Refresh)</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
.badge { font-size: 12px; }
code { background-color: #f5f5f5; padding: 2px 4px; border-radius: 3px; }
.badge-danger { background-color: #dc3545; color: white; }
.badge-success { background-color: #28a745; color: white; }
.badge-info { background-color: #17a2b8; color: white; }
.badge-secondary { background-color: #6c757d; color: white; }
</style>
