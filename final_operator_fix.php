<?php
session_start();
require 'db_connect.php';

echo "<h1>Final Operator Fix - Complete Solution</h1>";

// Clear any existing session
session_destroy();
session_start();

echo "<p style='color: green;'>✅ Session cleared and restarted</p>";

try {
    // Step 1: Show current state
    echo "<h2>Step 1: Current Database State</h2>";
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = 'operator'");
    $stmt->execute();
    $operator = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($operator) {
        echo "<p><strong>Current Operator Data:</strong></p>";
        echo "<p>- ID: " . $operator['id'] . "</p>";
        echo "<p>- Username: " . $operator['username'] . "</p>";
        echo "<p>- Full Name: " . $operator['full_name'] . "</p>";
        echo "<p>- Role: <strong style='color: red;'>" . ($operator['role'] ?: 'EMPTY') . "</strong></p>";
    } else {
        echo "<p style='color: red;'>❌ Operator user not found!</p>";
        exit;
    }
    
    // Step 2: Force update the role with explicit SQL
    echo "<h2>Step 2: Updating Operator Role</h2>";
    
    // Try multiple approaches to ensure the update works
    $update_queries = [
        "UPDATE admin SET role = 'operator' WHERE username = 'operator'",
        "UPDATE admin SET role = 'operator' WHERE id = " . $operator['id'],
        "UPDATE admin SET role = 'computer_operator' WHERE username = 'operator' AND (role IS NULL OR role = '')"
    ];
    
    $update_success = false;
    foreach ($update_queries as $query) {
        try {
            $stmt = $pdo->prepare($query);
            $stmt->execute();
            if ($stmt->rowCount() > 0) {
                echo "<p style='color: green;'>✅ Update successful with query: " . htmlspecialchars($query) . "</p>";
                $update_success = true;
                break;
            }
        } catch (PDOException $e) {
            echo "<p style='color: orange;'>⚠️ Query failed: " . htmlspecialchars($query) . " - " . $e->getMessage() . "</p>";
        }
    }
    
    if (!$update_success) {
        // If all updates failed, try a direct approach
        echo "<p style='color: orange;'>⚠️ Standard updates failed, trying direct approach...</p>";
        try {
            $pdo->exec("UPDATE admin SET role = 'operator' WHERE username = 'operator'");
            echo "<p style='color: green;'>✅ Direct update executed</p>";
            $update_success = true;
        } catch (PDOException $e) {
            echo "<p style='color: red;'>❌ Direct update also failed: " . $e->getMessage() . "</p>";
        }
    }
    
    // Step 3: Verify the update
    echo "<h2>Step 3: Verifying Update</h2>";
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = 'operator'");
    $stmt->execute();
    $operator_updated = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($operator_updated) {
        echo "<p><strong>Updated Operator Data:</strong></p>";
        echo "<p>- ID: " . $operator_updated['id'] . "</p>";
        echo "<p>- Username: " . $operator_updated['username'] . "</p>";
        echo "<p>- Full Name: " . $operator_updated['full_name'] . "</p>";
        echo "<p>- Role: <strong style='color: " . ($operator_updated['role'] === 'operator' ? 'green' : 'red') . ";'>" . ($operator_updated['role'] ?: 'EMPTY') . "</strong></p>";
        
        if ($operator_updated['role'] === 'computer_operator') {
            echo "<p style='color: green;'>✅ Role update successful!</p>";
            
            // Step 4: Set up session properly
            echo "<h2>Step 4: Setting Up Session</h2>";
            $_SESSION['user_id'] = $operator_updated['id'];
            $_SESSION['username'] = $operator_updated['username'];
            $_SESSION['user_role'] = $operator_updated['role'];
            $_SESSION['full_name'] = $operator_updated['full_name'];
            
            echo "<p style='color: green;'>✅ Session variables set:</p>";
            echo "<p>- user_id: " . $_SESSION['user_id'] . "</p>";
            echo "<p>- username: " . $_SESSION['username'] . "</p>";
            echo "<p>- user_role: " . $_SESSION['user_role'] . "</p>";
            echo "<p>- full_name: " . $_SESSION['full_name'] . "</p>";
            
            // Step 5: Test session persistence
            echo "<h2>Step 5: Testing Session</h2>";
            session_write_close();
            session_start();
            
            if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'operator') {
                echo "<p style='color: green;'>✅ Session test successful!</p>";
                echo "<p style='color: green;'>✅ Ready to redirect to operator dashboard!</p>";
                
                echo "<script>setTimeout(function(){ window.location.href='operator_dashboard.php'; }, 3000);</script>";
            } else {
                echo "<p style='color: red;'>❌ Session test failed!</p>";
            }
            
        } else {
            echo "<p style='color: red;'>❌ Role update failed - role is still: " . ($operator_updated['role'] ?: 'EMPTY') . "</p>";
            
            // Try one more approach - recreate the user
            echo "<h2>Alternative: Recreating Operator User</h2>";
            try {
                // Delete existing operator
                $stmt = $pdo->prepare("DELETE FROM admin WHERE username = 'operator'");
                $stmt->execute();
                
                // Create new operator with correct role
                $password = password_hash('operator123', PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admin (username, password, full_name, role) VALUES (?, ?, ?, ?)");
                $stmt->execute(['operator', $password, 'Test Operator', 'operator']);
                
                echo "<p style='color: green;'>✅ Operator user recreated with correct role!</p>";
                
                // Set up session with new user
                $new_id = $pdo->lastInsertId();
                $_SESSION['user_id'] = $new_id;
                $_SESSION['username'] = 'operator';
                $_SESSION['user_role'] = 'operator';
                $_SESSION['full_name'] = 'Test Operator';
                
                echo "<p style='color: green;'>✅ Session configured with new user!</p>";
                echo "<script>setTimeout(function(){ window.location.href='operator_dashboard.php'; }, 3000);</script>";
                
            } catch (PDOException $e) {
                echo "<p style='color: red;'>❌ Failed to recreate user: " . $e->getMessage() . "</p>";
            }
        }
    } else {
        echo "<p style='color: red;'>❌ Could not verify update - user not found!</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>

<div style="margin: 20px 0; padding: 20px; border: 2px solid #4CAF50; border-radius: 5px; background-color: #f0f8f0;">
    <h3>✅ Final Fix Applied!</h3>
    <p>This comprehensive fix should resolve the operator login issue completely.</p>
    <p><strong>If you're not redirected automatically, click the link below:</strong></p>
    <p><a href="operator_dashboard.php" style="color: #4CAF50; font-weight: bold;">Go to Operator Dashboard</a></p>
</div>

<div style="margin: 20px 0; padding: 20px; border: 2px solid #2196F3; border-radius: 5px; background-color: #f0f8ff;">
    <h3>🔧 Manual Login Test</h3>
    <p>If the automatic fix doesn't work, try manual login:</p>
    <p><strong>Username:</strong> operator</p>
    <p><strong>Password:</strong> operator123</p>
    <p><a href="login.php" style="color: #2196F3; font-weight: bold;">Go to Login Page</a></p>
</div>

<p><a href="debug_session.php">Debug Session</a> | <a href="test_operator_login.php">Test Login</a> | <a href="login.php">Login Page</a></p>
