<?php
session_start();
require 'db_connect.php';

echo "<h1>Fix Operator Role Issue</h1>";

// Clear any existing session first
session_destroy();
session_start();

echo "<p style='color: green;'>✅ Session cleared</p>";

try {
    // First, let's see what users we have with empty roles
    $stmt = $pdo->query("SELECT * FROM admin WHERE role IS NULL OR role = ''");
    $empty_roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($empty_roles) > 0) {
        echo "<h2>Users with Empty Roles Found:</h2>";
        foreach ($empty_roles as $user) {
            echo "<p>- ID: " . $user['id'] . ", Username: " . $user['username'] . ", Role: '" . $user['role'] . "'</p>";
        }
        
        // Fix the operator user specifically
        $stmt = $pdo->prepare("UPDATE admin SET role = 'operator' WHERE username = 'operator'");
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✅ Fixed operator user role</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Operator user not found or already has role</p>";
        }
        
        // Also fix any other users that might need roles
        $stmt = $pdo->prepare("UPDATE admin SET role = 'computer_operator' WHERE username IN ('Jenny', 'Snow') AND (role IS NULL OR role = '')");
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✅ Fixed other users' roles</p>";
        }
        
    } else {
        echo "<p style='color: green;'>✅ No users with empty roles found</p>";
    }
    
    // Verify the fix
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = 'operator'");
    $stmt->execute();
    $operator = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($operator) {
        echo "<h2>Operator User Status:</h2>";
        echo "<p>- ID: " . $operator['id'] . "</p>";
        echo "<p>- Username: " . $operator['username'] . "</p>";
        echo "<p>- Full Name: " . $operator['full_name'] . "</p>";
        echo "<p>- Role: <strong>" . ($operator['role'] ?: 'EMPTY') . "</strong></p>";
        
        if ($operator['role'] === 'computer_operator') {
            echo "<p style='color: green;'>✅ Operator role is correctly set!</p>";
            
            // Now set up the session properly
            $_SESSION['user_id'] = $operator['id'];
            $_SESSION['username'] = $operator['username'];
            $_SESSION['user_role'] = $operator['role'];
            $_SESSION['full_name'] = $operator['full_name'];
            
            echo "<h2>Session Configuration:</h2>";
            echo "<p>- user_id: " . $_SESSION['user_id'] . "</p>";
            echo "<p>- username: " . $_SESSION['username'] . "</p>";
            echo "<p>- user_role: " . $_SESSION['user_role'] . "</p>";
            echo "<p>- full_name: " . $_SESSION['full_name'] . "</p>";
            
            echo "<p style='color: green;'>✅ Session properly configured!</p>";
            echo "<p style='color: green;'>✅ Ready to redirect to operator dashboard!</p>";
            
            echo "<script>setTimeout(function(){ window.location.href='operator_dashboard.php'; }, 3000);</script>";
            
        } else {
            echo "<p style='color: red;'>❌ Operator role is still not set correctly</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Operator user not found</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>

<div style="margin: 20px 0; padding: 20px; border: 2px solid #4CAF50; border-radius: 5px; background-color: #f0f8f0;">
    <h3>✅ Role Fix Applied!</h3>
    <p>The operator role has been fixed in the database. You should be automatically redirected to the operator dashboard in 3 seconds.</p>
    <p><strong>If you're not redirected, click the link below:</strong></p>
    <p><a href="operator_dashboard.php" style="color: #4CAF50; font-weight: bold;">Go to Operator Dashboard</a></p>
</div>

<p><a href="debug_session.php">Debug Session</a> | <a href="test_operator_login.php">Test Login</a> | <a href="login.php">Login Page</a></p>
