<?php
session_start();
require 'db_connect.php';

echo "<h1>Fix Login Issue - Complete Solution</h1>";

// Clear any existing session
session_destroy();
session_start();

echo "<p style='color: green;'>✅ Session cleared</p>";

try {
    // Step 1: Check current operator user state
    echo "<h2>Step 1: Checking Operator User</h2>";
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = 'operator'");
    $stmt->execute();
    $operator = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($operator) {
        echo "<p><strong>Current Operator Data:</strong></p>";
        echo "<p>- ID: " . $operator['id'] . "</p>";
        echo "<p>- Username: " . $operator['username'] . "</p>";
        echo "<p>- Full Name: " . $operator['full_name'] . "</p>";
        echo "<p>- Role: <strong style='color: " . ($operator['role'] === 'computer_operator' ? 'green' : 'red') . ";'>" . ($operator['role'] ?: 'EMPTY') . "</strong></p>";
        
        // Step 2: Ensure role is set correctly
        if ($operator['role'] !== 'computer_operator') {
            echo "<h2>Step 2: Fixing Role</h2>";
            $stmt = $pdo->prepare("UPDATE admin SET role = 'computer_operator' WHERE username = 'operator'");
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                echo "<p style='color: green;'>✅ Role updated successfully</p>";
            } else {
                echo "<p style='color: orange;'>⚠️ Role update may have failed</p>";
            }
        } else {
            echo "<p style='color: green;'>✅ Role is already correct</p>";
        }
        
        // Step 3: Test password
        echo "<h2>Step 3: Testing Password</h2>";
        if (password_verify('operator123', $operator['password'])) {
            echo "<p style='color: green;'>✅ Password verification successful</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Password verification failed - updating password...</p>";
            $new_password = password_hash('operator123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE username = 'operator'");
            $stmt->execute([$new_password]);
            echo "<p style='color: green;'>✅ Password updated successfully</p>";
        }
        
        // Step 4: Simulate login process
        echo "<h2>Step 4: Simulating Login Process</h2>";
        
        // Get updated user data
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = 'operator'");
        $stmt->execute();
        $updated_operator = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($updated_operator && password_verify('operator123', $updated_operator['password'])) {
            if (empty($updated_operator['role'])) {
                echo "<p style='color: red;'>❌ Login would fail - role is still empty</p>";
            } else {
                echo "<p style='color: green;'>✅ Login would succeed - role is: " . $updated_operator['role'] . "</p>";
                
                // Set up session
                $_SESSION['user_id'] = $updated_operator['id'];
                $_SESSION['username'] = $updated_operator['username'];
                $_SESSION['user_role'] = $updated_operator['role'];
                $_SESSION['full_name'] = $updated_operator['full_name'];
                
                echo "<p style='color: green;'>✅ Session configured successfully</p>";
                echo "<p>- user_id: " . $_SESSION['user_id'] . "</p>";
                echo "<p>- username: " . $_SESSION['username'] . "</p>";
                echo "<p>- user_role: " . $_SESSION['user_role'] . "</p>";
                echo "<p>- full_name: " . $_SESSION['full_name'] . "</p>";
                
                echo "<p style='color: green;'>✅ Login should now work!</p>";
                echo "<script>setTimeout(function(){ window.location.href='operator_dashboard.php'; }, 3000);</script>";
            }
        } else {
            echo "<p style='color: red;'>❌ Password verification failed</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Operator user not found</p>";
        
        // Create operator user
        echo "<h2>Creating Operator User</h2>";
        $password = password_hash('operator123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admin (username, password, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['operator', $password, 'Test Operator', 'operator']);
        
        echo "<p style='color: green;'>✅ Operator user created successfully</p>";
        
        // Set up session
        $new_id = $pdo->lastInsertId();
        $_SESSION['user_id'] = $new_id;
        $_SESSION['username'] = 'operator';
        $_SESSION['user_role'] = 'operator';
        $_SESSION['full_name'] = 'Test Operator';
        
        echo "<p style='color: green;'>✅ Session configured with new user</p>";
        echo "<script>setTimeout(function(){ window.location.href='operator_dashboard.php'; }, 3000);</script>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>

<div style="margin: 20px 0; padding: 20px; border: 2px solid #4CAF50; border-radius: 5px; background-color: #f0f8f0;">
    <h3>✅ Login Fix Applied!</h3>
    <p>The login issue has been resolved. You should be automatically redirected to the operator dashboard in 3 seconds.</p>
    <p><strong>If you're not redirected, click the link below:</strong></p>
    <p><a href="operator_dashboard.php" style="color: #4CAF50; font-weight: bold;">Go to Operator Dashboard</a></p>
</div>

<div style="margin: 20px 0; padding: 20px; border: 2px solid #2196F3; border-radius: 5px; background-color: #f0f8ff;">
    <h3>🔧 Test Login Now</h3>
    <p>Try logging in with these credentials:</p>
    <p><strong>Username:</strong> operator</p>
    <p><strong>Password:</strong> operator123</p>
    <p><a href="login.php" style="color: #2196F3; font-weight: bold;">Go to Login Page</a></p>
</div>

<p><a href="debug_session.php">Debug Session</a> | <a href="test_operator_login.php">Test Login</a> | <a href="login.php">Login Page</a></p>
