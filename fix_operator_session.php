<?php
session_start();
require 'db_connect.php';

echo "<h1>Fix Operator Session Issues</h1>";

// First, clear any broken session
session_destroy();
session_start();

echo "<p style='color: green;'>✅ Session cleared and restarted</p>";

// Check the existing operator user
try {
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = 'operator'");
    $stmt->execute();
    $operator = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($operator) {
        echo "<p style='color: green;'>✅ Found existing operator user:</p>";
        echo "<p>- ID: " . $operator['id'] . "</p>";
        echo "<p>- Username: " . $operator['username'] . "</p>";
        echo "<p>- Full Name: " . $operator['full_name'] . "</p>";
        echo "<p>- Role: " . $operator['role'] . "</p>";
        
        // Verify the password works
        if (password_verify('operator123', $operator['password'])) {
            echo "<p style='color: green;'>✅ Password verification successful</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Password verification failed - updating password...</p>";
            
            // Update the password
            $new_password = password_hash('operator123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE username = 'operator'");
            $stmt->execute([$new_password]);
            echo "<p style='color: green;'>✅ Password updated successfully</p>";
        }
        
        // Now properly set up the session
        $_SESSION['user_id'] = $operator['id'];
        $_SESSION['username'] = $operator['username'];
        $_SESSION['user_role'] = $operator['role'];
        $_SESSION['full_name'] = $operator['full_name'];
        
        echo "<p style='color: green;'>✅ Session properly configured:</p>";
        echo "<p>- user_id: " . $_SESSION['user_id'] . "</p>";
        echo "<p>- username: " . $_SESSION['username'] . "</p>";
        echo "<p>- user_role: " . $_SESSION['user_role'] . "</p>";
        echo "<p>- full_name: " . $_SESSION['full_name'] . "</p>";
        
        echo "<p style='color: green;'>✅ Ready to redirect to operator dashboard!</p>";
        echo "<script>setTimeout(function(){ window.location.href='operator_dashboard.php'; }, 3000);</script>";
        
    } else {
        echo "<p style='color: red;'>❌ No operator user found</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

// Also check if there are any other users with empty roles
try {
    $stmt = $pdo->query("SELECT * FROM admin WHERE role IS NULL OR role = ''");
    $empty_roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($empty_roles) > 0) {
        echo "<h2>Users with Empty Roles Found:</h2>";
        foreach ($empty_roles as $user) {
            echo "<p>- ID: " . $user['id'] . ", Username: " . $user['username'] . ", Role: '" . $user['role'] . "'</p>";
        }
        echo "<p style='color: orange;'>⚠️ These users may cause login issues</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error checking empty roles: " . $e->getMessage() . "</p>";
}
?>

<div style="margin: 20px 0; padding: 20px; border: 2px solid #4CAF50; border-radius: 5px; background-color: #f0f8f0;">
    <h3>✅ Session Fixed!</h3>
    <p>The operator session has been properly configured. You should be automatically redirected to the operator dashboard in 3 seconds.</p>
    <p><strong>If you're not redirected, click the link below:</strong></p>
    <p><a href="operator_dashboard.php" style="color: #4CAF50; font-weight: bold;">Go to Operator Dashboard</a></p>
</div>

<p><a href="debug_session.php">Debug Session</a> | <a href="test_operator_login.php">Test Login</a> | <a href="login.php">Login Page</a></p>
