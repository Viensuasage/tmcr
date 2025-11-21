<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

echo "<h1>Force Fix User Roles - Aggressive Approach</h1>";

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
    echo "<th style='padding: 10px;'>Current Role (Raw)</th>";
    echo "<th style='padding: 10px;'>Target Role</th>";
    echo "</tr>";
    
    foreach ($users as $user) {
        // Determine target role
        $targetRole = '';
        if ($user['username'] === 'Vien' || $user['username'] === 'vivien') {
            $targetRole = 'superadmin';
        } elseif ($user['username'] === 'operator') {
            $targetRole = 'operator';
        } else {
            $targetRole = 'operator';
        }
        
        echo "<tr>";
        echo "<td style='padding: 10px;'>" . $user['id'] . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td style='padding: 10px;'>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td style='padding: 10px;'><code>" . htmlspecialchars($user['role'] ?: 'NULL/EMPTY') . "</code></td>";
        echo "<td style='padding: 10px;'><strong>" . htmlspecialchars($targetRole) . "</strong></td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Step 2: Force update with multiple approaches
    echo "<h2>Step 2: Force Updating Roles</h2>";
    
    foreach ($users as $user) {
        $targetRole = '';
        if ($user['username'] === 'Vien' || $user['username'] === 'vivien') {
            $targetRole = 'superadmin';
        } elseif ($user['username'] === 'operator') {
            $targetRole = 'operator';
        } else {
            $targetRole = 'operator';
        }
        
        echo "<h3>Updating: " . htmlspecialchars($user['full_name']) . " (" . htmlspecialchars($user['username']) . ")</h3>";
        
        // Try multiple update approaches
        $updateSuccess = false;
        
        // Approach 1: Standard UPDATE
        try {
            $stmt = $pdo->prepare("UPDATE admin SET role = ? WHERE id = ?");
            $stmt->execute([$targetRole, $user['id']]);
            if ($stmt->rowCount() > 0) {
                echo "<p style='color: green;'>✅ Approach 1: Standard UPDATE successful</p>";
                $updateSuccess = true;
            } else {
                echo "<p style='color: orange;'>⚠️ Approach 1: No rows affected</p>";
            }
        } catch (PDOException $e) {
            echo "<p style='color: red;'>❌ Approach 1 failed: " . $e->getMessage() . "</p>";
        }
        
        // Approach 2: Force update even if same value
        if (!$updateSuccess) {
            try {
                $stmt = $pdo->prepare("UPDATE admin SET role = ? WHERE id = ? AND (role IS NULL OR role = '' OR role != ?)");
                $stmt->execute([$targetRole, $user['id'], $targetRole]);
                if ($stmt->rowCount() > 0) {
                    echo "<p style='color: green;'>✅ Approach 2: Conditional UPDATE successful</p>";
                    $updateSuccess = true;
                } else {
                    echo "<p style='color: orange;'>⚠️ Approach 2: No rows affected</p>";
                }
            } catch (PDOException $e) {
                echo "<p style='color: red;'>❌ Approach 2 failed: " . $e->getMessage() . "</p>";
            }
        }
        
        // Approach 3: Direct SQL execution
        if (!$updateSuccess) {
            try {
                $sql = "UPDATE admin SET role = '$targetRole' WHERE id = " . $user['id'];
                $result = $pdo->exec($sql);
                if ($result !== false) {
                    echo "<p style='color: green;'>✅ Approach 3: Direct SQL successful</p>";
                    $updateSuccess = true;
                } else {
                    echo "<p style='color: orange;'>⚠️ Approach 3: Direct SQL failed</p>";
                }
            } catch (PDOException $e) {
                echo "<p style='color: red;'>❌ Approach 3 failed: " . $e->getMessage() . "</p>";
            }

        }
        
        if ($updateSuccess) {
            echo "<p style='color: green; font-weight: bold;'>✅ SUCCESS: Role updated to '$targetRole'</p>";
        } else {
            echo "<p style='color: red; font-weight: bold;'>❌ FAILED: Could not update role</p>";
        }
        
        echo "<hr>";
    }
    
    // Step 3: Final verification
    echo "<h2>Step 3: Final Verification</h2>";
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
    
    foreach ($finalUsers as $user) {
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
    
    // Check if all roles are set
    $emptyRoles = 0;
    foreach ($finalUsers as $user) {
        if (empty($user['role'])) {
            $emptyRoles++;
        }
    }
    
    if ($emptyRoles === 0) {
        echo "<div style='margin: 20px 0; padding: 20px; border: 2px solid #4CAF50; border-radius: 5px; background-color: #f0f8f0;'>";
        echo "<h3>🎉 SUCCESS! All User Roles Fixed!</h3>";
        echo "<p>All users now have proper roles assigned. The user management page should now show:</p>";
        echo "<ul>";
        echo "<li><strong>Computer Operator</strong> badges for operator users</li>";
        echo "<li><strong>Super Administrator</strong> badge for admin users</li>";
        echo "<li>No more blue dots - actual role names will display</li>";
        echo "</ul>";
        echo "</div>";
    } else {
        echo "<div style='margin: 20px 0; padding: 20px; border: 2px solid #f44336; border-radius: 5px; background-color: #ffebee;'>";
        echo "<h3>⚠️ WARNING: $emptyRoles Users Still Have Empty Roles</h3>";
        echo "<p>Some users still don't have roles assigned. This might be a database issue.</p>";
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
</style>
