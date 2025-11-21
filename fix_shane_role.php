<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

echo "<h1>Fix Shane's Role - Direct Database Update</h1>";

try {
    // Step 1: Show current state
    echo "<h2>Step 1: Current Database State</h2>";
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = 'Shane'");
    $stmt->execute();
    $shane = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($shane) {
        echo "<p><strong>Shane's current data:</strong></p>";
        echo "<ul>";
        echo "<li><strong>ID:</strong> " . $shane['id'] . "</li>";
        echo "<li><strong>Full Name:</strong> " . htmlspecialchars($shane['full_name']) . "</li>";
        echo "<li><strong>Username:</strong> " . htmlspecialchars($shane['username']) . "</li>";
        echo "<li><strong>Current Role:</strong> <code>" . htmlspecialchars($shane['role'] ?: 'NULL') . "</code></li>";
        echo "<li><strong>Display Name:</strong> " . htmlspecialchars(getRoleDisplayName($shane['role'])) . "</li>";
        echo "</ul>";
        
        // Step 2: Update Shane's role
        echo "<h2>Step 2: Update Shane's Role</h2>";
        
        $updateSql = "UPDATE admin SET role = 'computer_operator' WHERE username = 'Shane'";
        echo "<p><strong>Executing:</strong> <code>" . htmlspecialchars($updateSql) . "</code></p>";
        
        $result = $pdo->exec($updateSql);
        echo "<p style='color: green;'>✅ Updated Shane's role. Rows affected: $result</p>";
        
        // Step 3: Verify the update
        echo "<h2>Step 3: Verify Update</h2>";
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = 'Shane'");
        $stmt->execute();
        $updatedShane = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($updatedShane) {
            echo "<p><strong>Shane's updated data:</strong></p>";
            echo "<ul>";
            echo "<li><strong>ID:</strong> " . $updatedShane['id'] . "</li>";
            echo "<li><strong>Full Name:</strong> " . htmlspecialchars($updatedShane['full_name']) . "</li>";
            echo "<li><strong>Username:</strong> " . htmlspecialchars($updatedShane['username']) . "</li>";
            echo "<li><strong>New Role:</strong> <code>" . htmlspecialchars($updatedShane['role'] ?: 'NULL') . "</code></li>";
            echo "<li><strong>Display Name:</strong> <strong style='color: green;'>" . htmlspecialchars(getRoleDisplayName($updatedShane['role'])) . "</strong></li>";
            echo "</ul>";
            
            if ($updatedShane['role'] === 'computer_operator') {
                echo "<div style='margin: 20px 0; padding: 20px; border: 2px solid #4CAF50; border-radius: 5px; background-color: #f0f8f0;'>";
                echo "<h3>🎉 SUCCESS! Shane's Role Fixed!</h3>";
                echo "<p>Shane now has the 'computer_operator' role and should display 'Computer Operator' in the user management page.</p>";
                echo "</div>";
            } else {
                echo "<div style='margin: 20px 0; padding: 20px; border: 2px solid #f44336; border-radius: 5px; background-color: #ffebee;'>";
                echo "<h3>❌ FAILED: Role Update Not Successful</h3>";
                echo "<p>The role update did not work as expected. Shane's role is still: " . htmlspecialchars($updatedShane['role'] ?: 'NULL') . "</p>";
                echo "</div>";
            }
        }
    } else {
        echo "<p style='color: red;'>❌ User 'Shane' not found in database.</p>";
    }
    
    // Step 4: Show all users for comparison
    echo "<h2>Step 4: All Users Status</h2>";
    $stmt = $pdo->prepare("SELECT * FROM admin ORDER BY id");
    $stmt->execute();
    $allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background-color: #f2f2f2;'>";
    echo "<th style='padding: 10px;'>ID</th>";
    echo "<th style='padding: 10px;'>Full Name</th>";
    echo "<th style='padding: 10px;'>Username</th>";
    echo "<th style='padding: 10px;'>Role</th>";
    echo "<th style='padding: 10px;'>Display Name</th>";
    echo "<th style='padding: 10px;'>Status</th>";
    echo "</tr>";
    
    foreach ($allUsers as $user) {
        $displayName = getRoleDisplayName($user['role']);
        $status = '';
        $statusColor = '';
        
        if (empty($user['role'])) {
            $status = '❌ EMPTY ROLE';
            $statusColor = 'red';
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
