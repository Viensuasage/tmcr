<?php
session_start();
require 'db_connect.php';

echo "<h1>Operator Login Test</h1>";

// Check if admin table exists and has operator users
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'admin'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✅ Admin table exists</p>";
        
        // Check for operator users
        $stmt = $pdo->query("SELECT * FROM admin WHERE role = 'operator'");
        $operators = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($operators) > 0) {
            echo "<p style='color: green;'>✅ Found " . count($operators) . " operator user(s):</p>";
            foreach ($operators as $operator) {
                echo "<p>- Username: " . $operator['username'] . ", Name: " . $operator['full_name'] . "</p>";
            }
        } else {
            echo "<p style='color: orange;'>⚠️ No operator users found. Creating a test operator...</p>";
            
            // Create a test operator user
            $test_username = 'operator';
            $test_password = password_hash('operator123', PASSWORD_DEFAULT);
            $test_full_name = 'Test Operator';
            
            $stmt = $pdo->prepare("INSERT INTO admin (username, password, full_name, role) VALUES (?, ?, ?, 'operator')");
            $stmt->execute([$test_username, $test_password, $test_full_name]);
            
            echo "<p style='color: green;'>✅ Created test operator user:</p>";
            echo "<p>- Username: <strong>operator</strong></p>";
            echo "<p>- Password: <strong>operator123</strong></p>";
            echo "<p>- Full Name: <strong>Test Operator</strong></p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Admin table does not exist</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

// Test session functionality
echo "<h2>Session Test</h2>";
if (isset($_SESSION['user_id'])) {
    echo "<p style='color: green;'>✅ Session has user_id: " . $_SESSION['user_id'] . "</p>";
} else {
    echo "<p style='color: orange;'>⚠️ No user_id in session</p>";
}

if (isset($_SESSION['user_role'])) {
    echo "<p style='color: green;'>✅ Session has user_role: " . $_SESSION['user_role'] . "</p>";
} else {
    echo "<p style='color: orange;'>⚠️ No user_role in session</p>";
}

// Test login simulation
echo "<h2>Login Test</h2>";
if (isset($_POST['test_login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            
            echo "<p style='color: green;'>✅ Login successful! Redirecting to operator dashboard...</p>";
            echo "<script>setTimeout(function(){ window.location.href='operator_dashboard.php'; }, 2000);</script>";
        } else {
            echo "<p style='color: red;'>❌ Login failed - invalid credentials</p>";
        }
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
    }
}

// Clear session
if (isset($_POST['clear_session'])) {
    session_destroy();
    echo "<p style='color: green;'>✅ Session cleared</p>";
    echo "<script>location.reload();</script>";
}
?>

<form method="POST" style="margin: 20px 0; padding: 20px; border: 1px solid #ccc; border-radius: 5px;">
    <h3>Test Login</h3>
    <p><strong>Username:</strong> <input type="text" name="username" value="operator" required></p>
    <p><strong>Password:</strong> <input type="password" name="password" value="operator123" required></p>
    <p><button type="submit" name="test_login">Test Login</button></p>
</form>

<form method="POST" style="margin: 20px 0;">
    <button type="submit" name="clear_session">Clear Session</button>
</form>

<p><a href="login.php">Go to Login Page</a></p>
<p><a href="operator_dashboard.php">Go to Operator Dashboard</a></p>
<p><a href="debug_session.php">Debug Session</a></p>
