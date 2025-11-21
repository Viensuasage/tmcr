<?php
/**
 * Test Email Fix
 * This will test if the email system is now working
 */

require_once 'db_connect.php';
require_once 'config/sendgrid_config.php';

echo "<h2>🧪 TEST EMAIL FIX</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
</style>";

echo '<div class="container">';

echo '<h3>🔧 TESTING EMAIL SYSTEM</h3>';

if (isset($_POST['test_email'])) {
    $testEmail = $_POST['test_email'];
    
    echo '<h4>Testing email to: ' . htmlspecialchars($testEmail) . '</h4>';
    
    $subject = "Test Email - TMCR & GIS System";
    $message = "
        <html>
        <body>
            <h2>Test Email</h2>
            <p>This is a test email to verify that the password reset system is working.</p>
            <p>In development mode, emails are saved to files instead of being sent.</p>
            <p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>
            <p><strong>System:</strong> TMCR & GIS Property Management</p>
        </body>
        </html>
    ";
    
    $result = sendEmailWithSendGrid($testEmail, $subject, $message, true);
    
    if ($result['success']) {
        echo '<div class="success">✅ Email system is now working!</div>';
        echo '<div class="info">Method: ' . $result['message'] . '</div>';
    } else {
        echo '<div class="error">❌ Email test failed: ' . $result['message'] . '</div>';
    }
}

echo '<h4>Test Email Sending</h4>';
echo '<form method="POST">';
echo '<p>Enter your email address to test:</p>';
echo '<p>';
echo '<input type="email" name="test_email" placeholder="your-email@example.com" required style="padding: 10px; width: 300px; border: 1px solid #ccc; border-radius: 5px;">';
echo '<button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; margin-left: 10px;">Test Email</button>';
echo '</p>';
echo '</form>';

echo '<h3>🧪 TEST FORGOT PASSWORD FEATURE</h3>';
echo '<p>Now test if the forgot password feature works:</p>';
echo '<p>';
echo '<a href="forgot_password_owner.php" class="btn">Test Property Owner Forgot Password</a>';
echo '</p>';

echo '<div class="info">';
echo '<h4>📝 How the Email System Works Now:</h4>';
echo '<ul>';
echo '<li>Emails are saved to files in the <code>emails/</code> directory</li>';
echo '<li>Email content is displayed on screen for development</li>';
echo '<li>No mail server configuration needed</li>';
echo '<li>Perfect for XAMPP development environment</li>';
echo '</ul>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Email Fix</title>
</head>
<body>
    <div class="container">
        <h1>🧪 Test Email Fix</h1>
        <p>This page tests if the email system is now working correctly.</p>
    </div>
</body>
</html>
