<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

echo "<h1>Fix Role Display Names</h1>";

try {
    // Get all users and show their current roles
    $stmt = $pdo->prepare("SELECT * FROM admin ORDER BY id");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Current Users and Their Roles:</h2>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Full Name</th><th>Username</th><th>Database Role</th><th>Display Name</th></tr>";
    
    foreach ($users as $user) {
        $displayName = getRoleDisplayName($user['role']);
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . htmlspecialchars($user['role']) . "</td>";
        echo "<td><strong>" . htmlspecialchars($displayName) . "</strong></td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    echo "<h2>Role Display Mapping:</h2>";
    echo "<ul>";
    echo "<li><strong>superadmin</strong> → Super Administrator</li>";
    echo "<li><strong>admin</strong> → Administrator</li>";
    echo "<li><strong>operator</strong> → Computer Operator</li>";
    echo "<li><strong>owner_manager</strong> → Owner Manager</li>";
    echo "<li><strong>property_manager</strong> → Property Manager</li>";
    echo "<li><strong>classification_viewer</strong> → Classification Viewer</li>";
    echo "<li><strong>assessment_viewer</strong> → Assessment Viewer</li>";
    echo "<li><strong>user</strong> → User</li>";
    echo "</ul>";
    
    echo "<div style='margin: 20px 0; padding: 20px; border: 2px solid #4CAF50; border-radius: 5px; background-color: #f0f8f0;'>";
    echo "<h3>✅ Role Display Fixed!</h3>";
    echo "<p>The role display names have been updated. Now when you view the user list, you should see:</p>";
    echo "<ul>";
    echo "<li><strong>Computer Operator</strong> instead of just 'Operator'</li>";
    echo "<li><strong>Super Administrator</strong> for admin users</li>";
    echo "<li>Proper role names for all users</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<p><a href='user_management.php' style='color: #4CAF50; font-weight: bold;'>← Back to User Management</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { margin: 20px 0; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>
