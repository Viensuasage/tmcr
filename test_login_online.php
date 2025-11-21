<?php
session_start();
require_once 'db_connect.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    echo "<div style='background: #f0f0f0; padding: 10px; margin: 10px 0; border: 1px solid #ccc;'>";
    echo "<strong>DEBUG INFO:</strong><br>";
    echo "Username received: '{$username}'<br>";
    echo "Password received: '{$password}'<br>";
    echo "Password length: " . strlen($password) . "<br>";
    echo "</div>";
    
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
                
                if ($user) {
                    echo "<div style='background: #e8f5e8; padding: 10px; margin: 10px 0; border: 1px solid #4caf50;'>";
                    echo "<strong>USER FOUND:</strong><br>";
                    echo "ID: {$user['id']}<br>";
                    echo "Username: '{$user['username']}'<br>";
                    echo "Role: {$user['role']}<br>";
                    echo "Password hash exists: " . (!empty($user['password']) ? 'Yes' : 'No') . "<br>";
                    echo "</div>";
                    
                    if (password_verify($password, $user['password'])) {
                        echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border: 1px solid #28a745;'>";
                        echo "<strong>PASSWORD VERIFICATION SUCCESSFUL!</strong><br>";
                        echo "Login should work - redirecting to dashboard...<br>";
                        echo "</div>";
                        
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['name'] = $user['username'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['full_name'] = $user['full_name'];
                        header("Location: dashboard.php");
                        exit;
                    } else {
                        $error = "Invalid username or password.";
                        echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border: 1px solid #dc3545;'>";
                        echo "<strong>PASSWORD VERIFICATION FAILED!</strong><br>";
                        echo "This means the password is incorrect.<br>";
                        echo "</div>";
                    }
                } else {
                    $error = "User not found.";
                    echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border: 1px solid #dc3545;'>";
                    echo "<strong>USER NOT FOUND!</strong><br>";
                    echo "Available users:<br>";
                    $stmt = $pdo->query("SELECT username, role FROM admin");
                    $allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($allUsers as $admin) {
                        echo "- Username: '{$admin['username']}', Role: {$admin['role']}<br>";
                    }
                    echo "</div>";
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
                echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border: 1px solid #dc3545;'>";
                echo "<strong>DATABASE ERROR:</strong> " . $e->getMessage() . "<br>";
                echo "</div>";
            }
        } else {
            $error = "Database connection failed.";
            echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border: 1px solid #dc3545;'>";
            echo "<strong>DATABASE CONNECTION FAILED!</strong><br>";
            echo "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Login - TMCR & GIS</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 50px; background: #f5f5f5; }
        .form-container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
        .form-group { margin: 15px 0; }
        .form-control { padding: 12px; width: 100%; border: 1px solid #ddd; border-radius: 4px; font-size: 16px; }
        .btn { padding: 12px 24px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; width: 100%; }
        .btn:hover { background: #0056b3; }
        .error { color: #dc3545; margin: 10px 0; padding: 10px; background: #f8d7da; border: 1px solid #dc3545; border-radius: 4px; }
        .success { color: #155724; margin: 10px 0; padding: 10px; background: #d4edda; border: 1px solid #28a745; border-radius: 4px; }
        .debug-info { background: #f8f9fa; padding: 15px; margin: 15px 0; border: 1px solid #dee2e6; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="form-container">
        <h1>🔧 Test Login - TMCR & GIS</h1>
        
        <?php if (!empty($error)): ?>
            <div class="error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="success">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label><strong>Username:</strong></label>
                <input type="text" name="username" class="form-control" value="superadmin" required>
            </div>
            
            <div class="form-group">
                <label><strong>Password:</strong></label>
                <input type="password" name="password" class="form-control" value="tmcrsuperadmin@2025" required>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn">🔐 Test Login</button>
            </div>
        </form>
        
        <div class="debug-info">
            <strong>🧪 Test Credentials:</strong><br>
            <strong>Username:</strong> superadmin<br>
            <strong>Password:</strong> tmcrsuperadmin@2025<br><br>
            
            <strong>📋 Alternative Accounts to Try:</strong><br>
            • alvarez / password<br>
            • HEHHE / password<br>
            • Jenny / password<br><br>
            
            <a href="login.php" style="color: #007bff;">← Back to Original Login</a>
        </div>
    </div>
</body>
</html>
