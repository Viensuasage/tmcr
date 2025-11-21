<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

echo "<h1>Test Role Display</h1>";

try {
    // Get all users
    $stmt = $pdo->prepare("SELECT * FROM admin ORDER BY id");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Current Role Display Test:</h2>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background-color: #f2f2f2;'>";
    echo "<th style='padding: 10px;'>ID</th>";
    echo "<th style='padding: 10px;'>Full Name</th>";
    echo "<th style='padding: 10px;'>Username</th>";
    echo "<th style='padding: 10px;'>Database Role</th>";
    echo "<th style='padding: 10px;'>Display Name (getRoleDisplayName)</th>";
    echo "<th style='padding: 10px;'>Badge Display</th>";
    echo "</tr>";
    
    foreach ($users as $user) {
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
    
    echo "<h2>Function Test:</h2>";
            echo "<p><strong>getRoleDisplayName('computer_operator'):</strong> " . getRoleDisplayName('computer_operator') . "</p>";
    echo "<p><strong>getRoleDisplayName('superadmin'):</strong> " . getRoleDisplayName('superadmin') . "</p>";
    echo "<p><strong>getRoleDisplayName('admin'):</strong> " . getRoleDisplayName('admin') . "</p>";
    
    echo "<div style='margin: 20px 0; padding: 20px; border: 2px solid #4CAF50; border-radius: 5px; background-color: #f0f8f0;'>";
    echo "<h3>✅ Role Display Test Results</h3>";
    echo "<p>If you see 'Computer Operator' in the Display Name column above, the function is working correctly.</p>";
    echo "<p>If you're still seeing blue dots in the user management page, try:</p>";
    echo "<ul>";
    echo "<li><strong>Hard refresh:</strong> Ctrl+F5 or Ctrl+Shift+R</li>";
    echo "<li><strong>Clear browser cache</strong></li>";
    echo "<li><strong>Try incognito/private browsing mode</strong></li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<p><a href='user_management.php?refresh=" . time() . "' style='color: #4CAF50; font-weight: bold;'>🔄 Force Refresh User Management</a></p>";
    echo "<p><a href='user_management.php' style='color: #2196F3; font-weight: bold;'>← Back to User Management</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
.badge { font-size: 12px; }
</style>
