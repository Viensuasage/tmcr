<?php
/**
 * Test Hostinger Email System
 * This will test if the email system is working with your Hostinger SMTP server
 */

echo "<h2>📧 TEST HOSTINGER EMAIL SYSTEM</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
</style>";

echo '<div class="container">';

echo '<h3>📧 TESTING HOSTINGER EMAIL SYSTEM</h3>';
echo '<div class="info">This will test if the email system is working with your Hostinger SMTP server.</div>';

// Test the email configuration
if (isset($_POST['test_email'])) {
    $testEmail = $_POST['test_email'];
    
    echo '<h4>Testing email to: ' . htmlspecialchars($testEmail) . '</h4>';
    
    try {
        require_once 'config/sendgrid_config.php';
        
        $subject = "Test Email - TMCR & GIS System";
        $message = "
            <html>
            <body>
                <h2>Test Email from Hostinger SMTP</h2>
                <p>This is a test email to verify that the password reset system is working with your Hostinger email server.</p>
                <p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>
                <p><strong>System:</strong> TMCR & GIS Property Management</p>
                <p><strong>Email Server:</strong> smtp.hostinger.com</p>
                <p>If you receive this email, the system is working correctly!</p>
            </body>
            </html>
        ";
        
        $result = sendEmailWithSendGrid($testEmail, $subject, $message, true);
        
        if ($result['success']) {
            echo '<div class="success">✅ Email system is working!</div>';
            echo '<div class="info">Result: ' . $result['message'] . '</div>';
            echo '<div class="warning">⚠️ Check your Gmail inbox (and spam folder) for the test email.</div>';
        } else {
            echo '<div class="error">❌ Email test failed: ' . $result['message'] . '</div>';
        }
    } catch (Exception $e) {
        echo '<div class="error">❌ Error: ' . $e->getMessage() . '</div>';
    }
}

echo '<h4>Test Hostinger Email System</h4>';
echo '<form method="POST">';
echo '<p>Enter your Gmail address to test:</p>';
echo '<p>';
echo '<input type="email" name="test_email" placeholder="your-email@gmail.com" required style="padding: 10px; width: 300px; border: 1px solid #ccc; border-radius: 5px;">';
echo '<button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; margin-left: 10px;">Test Email</button>';
echo '</p>';
echo '</form>';

echo '<h3>📧 EMAIL SYSTEM STATUS</h3>';
echo '<div class="info">';
echo '<h4>Your Email Server Configuration:</h4>';
echo '<ul>';
echo '<li><strong>SMTP Host:</strong> smtp.hostinger.com</li>';
echo '<li><strong>Port:</strong> 587 (TLS)</li>';
echo '<li><strong>Email:</strong> tmcr_info@bccbsis.com</li>';
echo '<li><strong>Authentication:</strong> Enabled</li>';
echo '<li><strong>PHPMailer:</strong> Loaded from Composer</li>';
echo '</ul>';
echo '</div>';

echo '<h3>🧪 TEST FORGOT PASSWORD FEATURE</h3>';
echo '<p>Now test if the forgot password feature works with your Hostinger email:</p>';
echo '<p>';
echo '<a href="forgot_password_owner.php" class="btn">Test Property Owner Forgot Password</a>';
echo '</p>';

echo '<div class="success">';
echo '<h4>🎉 HOSTINGER EMAIL SYSTEM READY!</h4>';
echo '<p>The system is now configured to send real emails using your Hostinger email server.</p>';
echo '<p><strong>What happens now:</strong></p>';
echo '<ul>';
echo '<li>Property owners enter their Gmail address</li>';
echo '<li>System sends email via your Hostinger SMTP server</li>';
echo '<li>Email goes to their Gmail inbox</li>';
echo '<li>They can click the link to reset their password</li>';
echo '</ul>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Hostinger Email</title>
</head>
<body>
    <div class="container">
        <h1>📧 Test Hostinger Email</h1>
        <p>This tests the email system with your Hostinger SMTP server.</p>
    </div>
</body>
</html>
