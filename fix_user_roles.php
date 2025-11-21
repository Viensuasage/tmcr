<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

echo "<h1>Fix User Roles in Database</h1>";

try {
    // Step 1: Show current state
    echo "<h2>Step 1: Current User Roles</h2>";
    $stmt = $pdo->prepare("SELECT * FROM admin ORDER BY id");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background-color: #f2f2f2;'>";
    echo "<th style='padding: 10px;'>ID</th>";
    echo "<th style='padding: 10px;'>Full Name</th>";
    echo "<th style='padding: 10px;'>Username</th>";
    echo "<th style='padding: 10px;'>Current Role</th>";
    echo "<th style='padding: 10px;'>Will Set To</th>";
    echo "</tr>";
    
    foreach ($users as $user) {
        // Determine what role to set based on username or other criteria
        $newRole = '';
        if ($user['username'] === 'Vien' || $user['username'] === 'vivien') {
            $newRole = 'superadmin';
        } elseif ($user['username'] === 'operator') {
            $newRole = 'operator';
        } else {
            // Default to operator for other users
            $newRole = 'operator';
        }
        
        echo "<tr>";
        echo "<td style='padding: 10px;'>" . $user['id'] . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td style='padding: 10px;'><code>" . htmlspecialchars($user['role'] ?: 'EMPTY') . "</code></td>";
        echo "<td style='padding: 10px;'><strong>" . htmlspecialchars($newRole) . "</strong></td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Step 2: Update roles
    echo "<h2>Step 2: Updating User Roles</h2>";
    
    foreach ($users as $user) {
        // Determine what role to set
        $newRole = '';
        if ($user['username'] === 'Vien' || $user['username'] === 'vivien') {
            $newRole = 'superadmin';
        } elseif ($user['username'] === 'operator') {
            $newRole = 'operator';
        } else {
            // Default to operator for other users
            $newRole = 'operator';
        }
        
        // Update the role
        $stmt = $pdo->prepare("UPDATE admin SET role = ? WHERE id = ?");
        $stmt->execute([$newRole, $user['id']]);
        
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✅ Updated " . htmlspecialchars($user['full_name']) . " (" . htmlspecialchars($user['username']) . ") to role: " . htmlspecialchars($newRole) . "</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ No change for " . htmlspecialchars($user['full_name']) . " (" . htmlspecialchars($user['username']) . ") - role already set to: " . htmlspecialchars($newRole) . "</p>";
        }
    }
    
    // Step 3: Verify the updates
    echo "<h2>Step 3: Verification</h2>";
    $stmt = $pdo->prepare("SELECT * FROM admin ORDER BY id");
    $stmt->execute();
    $updatedUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background-color: #f2f2f2;'>";
    echo "<th style='padding: 10px;'>ID</th>";
    echo "<th style='padding: 10px;'>Full Name</th>";
    echo "<th style='padding: 10px;'>Username</th>";
    echo "<th style='padding: 10px;'>Updated Role</th>";
    echo "<th style='padding: 10px;'>Display Name</th>";
    echo "<th style='padding: 10px;'>Badge Preview</th>";
    echo "</tr>";
    
    foreach ($updatedUsers as $user) {
        $displayName = getRoleDisplayName($user['role']);
        $badgeClass = $user['role'] === 'superadmin' ? 'danger' : 'info';
        
        echo "<tr>";
        echo "<td style='padding: 10px;'>" . $user['id'] . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td style='padding: 10px;'><code>" . htmlspecialchars($user['role']) . "</code></td>";
        echo "<td style='padding: 10px;'><strong>" . htmlspecialchars($displayName) . "</strong></td>";
        echo "<td style='padding: 10px;'>";
        echo "<span class='badge badge-{$badgeClass}' style='background-color: " . ($badgeClass === 'danger' ? '#dc3545' : '#17a2b8') . "; color: white; padding: 5px 10px; border-radius: 4px;'>";
        echo htmlspecialchars($displayName);
        echo "</span>";
        echo "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    echo "<div style='margin: 20px 0; padding: 20px; border: 2px solid #4CAF50; border-radius: 5px; background-color: #f0f8f0;'>";
    echo "<h3>✅ User Roles Fixed!</h3>";
    echo "<p>All user roles have been updated in the database. Now when you view the user management page, you should see:</p>";
    echo "<ul>";
    echo "<li><strong>Computer Operator</strong> for operator users</li>";
    echo "<li><strong>Super Administrator</strong> for admin users</li>";
    echo "<li>Proper role names instead of blue dots</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<p><a href='user_management.php?refresh=" . time() . "' style='color: #4CAF50; font-weight: bold;'>🔄 Go to User Management (Force Refresh)</a></p>";
    echo "<p><a href='test_role_display.php' style='color: #2196F3; font-weight: bold;'>🧪 Test Role Display Again</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
.badge { font-size: 12px; }
</style>
