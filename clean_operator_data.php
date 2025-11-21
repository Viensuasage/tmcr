<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

echo "<h1>Clean Operator Data - Delete Old Records</h1>";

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
    echo "<th style='padding: 10px;'>Status</th>";
    echo "</tr>";
    
    foreach ($users as $user) {
        $status = '';
        if ($user['username'] === 'Vien') {
            $status = '🔒 KEEP (Super Admin)';
        } elseif (empty($user['role'])) {
            $status = '🗑️ DELETE (Empty Role)';
        } else {
            $status = '🔍 REVIEW';
        }
        
        echo "<tr>";
        echo "<td style='padding: 10px;'>" . $user['id'] . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td style='padding: 10px;'><code>" . htmlspecialchars($user['role'] ?: 'NULL') . "</code></td>";
        echo "<td style='padding: 10px;'><strong>$status</strong></td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Step 2: Delete all problematic operator records
    echo "<h2>Step 2: Delete Old Operator Data</h2>";
    
    // Delete all users except the superadmin
    $deleteSql = "DELETE FROM admin WHERE username != 'Vien'";
    echo "<p><strong>Executing:</strong> <code>" . htmlspecialchars($deleteSql) . "</code></p>";
    
    try {
        $result = $pdo->exec($deleteSql);
        echo "<p style='color: green;'>✅ Deleted $result old operator records</p>";
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Delete failed: " . $e->getMessage() . "</p>";
    }
    
    // Step 3: Create fresh operator records
    echo "<h2>Step 3: Create Fresh Operator Records</h2>";
    
    $newOperators = [
        ['full_name' => 'Test Operator', 'username' => 'operator', 'password' => password_hash('operator123', PASSWORD_DEFAULT), 'role' => 'computer_operator'],
        ['full_name' => 'Jenny', 'username' => 'Jenny', 'password' => password_hash('jenny123', PASSWORD_DEFAULT), 'role' => 'computer_operator'],
        ['full_name' => 'Snow Alvarez', 'username' => 'Snow', 'password' => password_hash('snow123', PASSWORD_DEFAULT), 'role' => 'computer_operator'],
        ['full_name' => 'Shane', 'username' => 'Shane', 'password' => password_hash('shane123', PASSWORD_DEFAULT), 'role' => 'computer_operator']
    ];
    
    foreach ($newOperators as $operator) {
        $insertSql = "INSERT INTO admin (full_name, username, password, role) VALUES (?, ?, ?, ?)";
        echo "<p><strong>Creating:</strong> " . htmlspecialchars($operator['full_name']) . " as " . htmlspecialchars($operator['role']) . "</p>";
        
        try {
            $stmt = $pdo->prepare($insertSql);
            $stmt->execute([$operator['full_name'], $operator['username'], $operator['password'], $operator['role']]);
            echo "<p style='color: green;'>✅ Successfully created " . htmlspecialchars($operator['full_name']) . "</p>";
        } catch (PDOException $e) {
            echo "<p style='color: red;'>❌ Failed to create " . htmlspecialchars($operator['full_name']) . ": " . $e->getMessage() . "</p>";
        }
    }
    
    // Step 4: Final verification
    echo "<h2>Step 4: Final Database State</h2>";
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
        echo "<h3>🎉 SUCCESS! Database Cleaned and Fixed!</h3>";
        echo "<p>All old operator data has been deleted and fresh records created with proper roles.</p>";
        echo "<p>New operator credentials:</p>";
        echo "<ul>";
        echo "<li><strong>Test Operator:</strong> username: operator, password: operator123</li>";
        echo "<li><strong>Jenny:</strong> username: Jenny, password: jenny123</li>";
        echo "<li><strong>Snow Alvarez:</strong> username: Snow, password: snow123</li>";
        echo "<li><strong>Shane:</strong> username: Shane, password: shane123</li>";
        echo "</ul>";
        echo "<p>Now when you view the user management page, you should see:</p>";
        echo "<ul>";
        echo "<li><strong>Computer Operator</strong> badges for all operator users</li>";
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
