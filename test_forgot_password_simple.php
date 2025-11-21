<?php
/**
 * Simple test to verify forgot password functionality works
 */

require_once 'db_connect.php';
require_once 'config/sendgrid_config.php';

echo "<h2>🧪 Testing Forgot Password Functionality</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
    .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
</style>";

echo '<div class="container">';

if ($pdo === null) {
    echo '<div class="error">❌ Database connection failed!</div>';
    exit;
}

echo '<h3>Testing Forgot Password Process</h3>';

try {
    // Test 1: Check if we can find an admin with email
    $stmt = $pdo->query("SELECT id, username, email FROM admin WHERE email IS NOT NULL AND email != '' LIMIT 1");
    $admin = $stmt->fetch();
    
    if (!$admin) {
        echo '<div class="error">❌ No admin accounts found with email addresses</div>';
        echo '<div class="info">Adding a test email to admin account...</div>';
        
        $stmt = $pdo->query("SELECT id, username FROM admin LIMIT 1");
        $admin = $stmt->fetch();
        
        if ($admin) {
            $testEmail = $admin['username'] . '@tmcr-gis.com';
            $stmt = $pdo->prepare("UPDATE admin SET email = ? WHERE id = ?");
            $stmt->execute([$testEmail, $admin['id']]);
            $admin['email'] = $testEmail;
            echo '<div class="success">✅ Added test email: ' . $testEmail . '</div>';
        }
    }
    
    if ($admin) {
        echo '<div class="success">✅ Found admin account: ' . $admin['username'] . ' (' . $admin['email'] . ')</div>';
        
        // Test 2: Generate a test token
        $testToken = bin2hex(random_bytes(32));
        $testExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        echo '<div class="info">Testing token generation and storage...</div>';
        
        // Test 3: Store token in database
        $stmt = $pdo->prepare("UPDATE admin SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
        $result = $stmt->execute([$testToken, $testExpiry, $admin['id']]);
        
        if ($result) {
            echo '<div class="success">✅ Token stored successfully in database</div>';
            
            // Test 4: Verify token was stored
            $stmt = $pdo->prepare("SELECT reset_token, reset_token_expiry FROM admin WHERE id = ?");
            $stmt->execute([$admin['id']]);
            $stored = $stmt->fetch();
            
            if ($stored && $stored['reset_token'] === $testToken) {
                echo '<div class="success">✅ Token verification successful</div>';
                
                // Test 5: Test email sending
                echo '<div class="info">Testing email sending...</div>';
                
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'];
                $resetLink = $protocol . '://' . $host . '/reset_password.php?token=' . $testToken;
                
                $subject = "Test Password Reset - TMCR & GIS System";
                $emailBody = "
                    <html>
                    <body>
                        <h2>Test Password Reset</h2>
                        <p>This is a test email to verify the password reset functionality works.</p>
                        <p>Reset Link: <a href='" . $resetLink . "'>Click here to reset password</a></p>
                        <p>This link will expire in 1 hour.</p>
                    </body>
                    </html>
                ";
                
                $emailResult = sendEmailWithSendGrid($admin['email'], $subject, $emailBody, true);
                
                if ($emailResult['success']) {
                    echo '<div class="success">✅ Email sent successfully: ' . $emailResult['message'] . '</div>';
                } else {
                    echo '<div class="error">❌ Email sending failed: ' . $emailResult['message'] . '</div>';
                    echo '<div class="info">This might be due to SendGrid configuration, but the database operations work correctly.</div>';
                }
                
                // Clean up test data
                $stmt = $pdo->prepare("UPDATE admin SET reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
                $stmt->execute([$admin['id']]);
                echo '<div class="info">✅ Test data cleaned up</div>';
                
            } else {
                echo '<div class="error">❌ Token verification failed</div>';
            }
        } else {
            echo '<div class="error">❌ Failed to store token in database</div>';
        }
    }
    
} catch (PDOException $e) {
    echo '<div class="error">❌ Database error: ' . $e->getMessage() . '</div>';
    echo '<div class="info">This is likely the cause of your "An error occurred" message!</div>';
}

echo '<h3>🎯 Test Results Summary</h3>';
echo '<div class="info">';
echo '<p><strong>If you see ✅ success messages above:</strong> The forgot password feature should work correctly now.</p>';
echo '<p><strong>If you see ❌ error messages:</strong> There are still database or configuration issues that need to be resolved.</p>';
echo '</div>';

echo '<h3>Next Steps:</h3>';
echo '<p>';
echo '<a href="forgot_password.php" class="btn">Test Admin Forgot Password</a>';
echo '<a href="forgot_password_owner.php" class="btn">Test Owner Forgot Password</a>';
echo '<a href="quick_fix_password_reset.php" class="btn">Run Database Fix Again</a>';
echo '</p>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Forgot Password</title>
</head>
<body>
    <div class="container">
        <h1>🧪 Forgot Password Test</h1>
        <p>This test verifies that all components of the forgot password feature are working correctly.</p>
    </div>
</body>
</html>
