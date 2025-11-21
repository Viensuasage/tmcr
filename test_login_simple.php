<?php
session_start();
require 'db_connect.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    echo "Debug: Username = '" . $username . "'<br>";
    echo "Debug: Password = '" . $password . "'<br>";
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM property_owners WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $owner = $stmt->fetch();
        
        if ($owner) {
            echo "Debug: Owner found - " . $owner['username'] . "<br>";
            echo "Debug: Checking password...<br>";
            
            if (password_verify($password, $owner['password'])) {
                echo "Debug: Password verified!<br>";
                $success = "Login successful! Redirecting...";
                $_SESSION['owner_id'] = $owner['id'];
                $_SESSION['owner_username'] = $owner['username'];
                $_SESSION['owner_name'] = $owner['first_name'] . ' ' . $owner['last_name'];
                
                // Redirect after 2 seconds
                echo "<script>setTimeout(function(){ window.location.href='owner_dashboard.php'; }, 2000);</script>";
            } else {
                $error = "Password incorrect";
                echo "Debug: Password verification failed<br>";
            }
        } else {
            $error = "Username not found or account inactive";
            echo "Debug: Owner not found<br>";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Simple Login Test</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 400px; margin: 50px auto; padding: 20px; }
        .form-group { margin-bottom: 15px; }
        input[type="text"], input[type="password"] { width: 100%; padding: 8px; margin-top: 5px; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; cursor: pointer; width: 100%; }
        .error { color: red; margin-bottom: 15px; }
        .success { color: green; margin-bottom: 15px; }
        .debug { background: #f8f9fa; padding: 10px; margin: 10px 0; border-radius: 5px; }
    </style>
</head>
<body>
    <h2>Simple Owner Login Test</h2>
    
    <div class="debug">
        <strong>Test Credentials:</strong><br>
        Username: <code>paul</code><br>
        Password: <code>password123</code>
    </div>
    
    <?php if ($error): ?>
        <div class="error">❌ <?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="success">✅ <?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label>Username:</label>
            <input type="text" name="username" value="paul" required>
        </div>
        
        <div class="form-group">
            <label>Password:</label>
            <input type="password" name="password" value="password123" required>
        </div>
        
        <button type="submit">Login Test</button>
    </form>
    
    <hr>
    <p><strong>Instructions:</strong></p>
    <ol>
        <li>The form is pre-filled with the correct credentials</li>
        <li>Click "Login Test" to test the login</li>
        <li>Check the debug output above for details</li>
        <li>If successful, you'll be redirected to the dashboard</li>
    </ol>
</body>
</html>
