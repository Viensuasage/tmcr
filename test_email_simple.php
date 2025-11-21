<?php
/**
 * Simple Email Test
 * This will test if emails can be sent
 */

require_once 'db_connect.php';
require_once 'config/sendgrid_config.php';

echo "<h2>📧 SIMPLE EMAIL TEST</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
</style>";

echo '<div class="container">';

if (isset($_POST['test_email'])) {
    $testEmail = $_POST['test_email'];
    
    echo '<h3>🧪 Testing Email to: ' . htmlspecialchars($testEmail) . '</h3>';
    
    $subject = "Test Email - TMCR & GIS System";
    $message = "
        <html>
        <body>
            <h2>Test Email</h2>
            <p>This is a test email to verify that the password reset system is working.</p>
            <p>If you receive this email, the system is configured correctly.</p>
            <p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>
            <p><strong>System:</strong> TMCR & GIS Property Management</p>
        </body>
        </html>
    ";
    
    $result = sendEmailWithSendGrid($testEmail, $subject, $message, true);
    
    if ($result['success']) {
        echo '<div class="success">✅ Email sent successfully!</div>';
        echo '<div class="info">Method: ' . $result['message'] . '</div>';
        echo '<div class="info">Check your email inbox (and spam folder) for the test email.</div>';
    } else {
        echo '<div class="error">❌ Email sending failed: ' . $result['message'] . '</div>';
        echo '<div class="info">This means the email system needs to be configured.</div>';
    }
}

echo '<h3>📧 Test Email Sending</h3>';
echo '<p>Enter your email address to test if the system can send emails:</p>';

echo '<form method="POST">';
echo '<p>';
echo '<input type="email" name="test_email" placeholder="your-email@example.com" required style="padding: 10px; width: 300px; border: 1px solid #ccc; border-radius: 5px;">';
echo '<button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; margin-left: 10px;">Send Test Email</button>';
echo '</p>';
echo '</form>';

echo '<h3>🔧 Email Configuration Status</h3>';

if (defined('SENDGRID_API_KEY')) {
    $apiKey = SENDGRID_API_KEY;
    if ($apiKey === 'SG.your-actual-sendgrid-api-key-here' || strpos($apiKey, 'SG.') !== 0) {
        echo '<div class="info">⚠️ SendGrid API key is not configured (using PHP mail() fallback)</div>';
    } else {
        echo '<div class="success">✅ SendGrid API key is configured</div>';
    }
} else {
    echo '<div class="error">❌ SendGrid API key not defined</div>';
}

echo '<div class="info">';
echo '<h4>📝 How to Fix Email Issues:</h4>';
echo '<ol>';
echo '<li><strong>Option 1:</strong> Configure SendGrid (recommended for production)</li>';
echo '<li><strong>Option 2:</strong> Use PHP mail() (should work on most servers)</li>';
echo '<li><strong>Option 3:</strong> Check server email configuration</li>';
echo '</ol>';
echo '</div>';

echo '<h3>🧪 Test Forgot Password</h3>';
echo '<p>After testing email, try the forgot password feature:</p>';
echo '<p>';
echo '<a href="forgot_password.php" class="btn">Test Admin Forgot Password</a>';
echo '<a href="forgot_password_owner.php" class="btn">Test Owner Forgot Password</a>';
echo '</p>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Email</title>
</head>
<body>
    <div class="container">
        <h1>📧 Email Test</h1>
        <p>This page tests if the email system is working for password reset functionality.</p>
    </div>
</body>
</html>
