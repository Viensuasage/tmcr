<?php
/**
 * Fix Email Sending Issue
 * This will test and fix the email configuration
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>📧 FIX EMAIL SENDING</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
    .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
</style>";

echo '<div class="container">';

echo '<h3>🔍 DIAGNOSING EMAIL ISSUE</h3>';
echo '<div class="info">The database is fixed, but emails aren\'t being sent. Let\'s check the email configuration.</div>';

// Check SendGrid configuration
echo '<h4>1. Checking SendGrid Configuration</h4>';

if (file_exists('config/sendgrid_config.php')) {
    echo '<div class="info">✅ SendGrid config file exists</div>';
    
    require_once 'config/sendgrid_config.php';
    
    if (defined('SENDGRID_API_KEY')) {
        $apiKey = SENDGRID_API_KEY;
        echo '<div class="info">API Key: ' . substr($apiKey, 0, 10) . '...</div>';
        
        if ($apiKey === 'SG.your-actual-sendgrid-api-key-here' || strpos($apiKey, 'SG.') !== 0) {
            echo '<div class="warning">⚠️ SendGrid API key is not configured properly</div>';
            echo '<div class="info">The system will use PHP mail() as fallback</div>';
        } else {
            echo '<div class="success">✅ SendGrid API key appears to be configured</div>';
        }
    } else {
        echo '<div class="error">❌ SENDGRID_API_KEY not defined</div>';
    }
    
    if (defined('SENDGRID_FROM_EMAIL')) {
        echo '<div class="info">From Email: ' . SENDGRID_FROM_EMAIL . '</div>';
    }
} else {
    echo '<div class="error">❌ SendGrid config file not found</div>';
}

// Test email sending
echo '<h4>2. Testing Email Sending</h4>';

if (isset($_POST['test_email'])) {
    $testEmail = $_POST['test_email'];
    
    if (filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
        echo '<div class="info">Sending test email to: ' . $testEmail . '</div>';
        
        $subject = "Test Email - TMCR & GIS Password Reset";
        $message = "
            <html>
            <body>
                <h2>Test Email</h2>
                <p>This is a test email to verify that the password reset email system is working.</p>
                <p>If you receive this email, the system is configured correctly.</p>
                <p>Time: " . date('Y-m-d H:i:s') . "</p>
            </body>
            </html>
        ";
        
        $result = sendEmailWithSendGrid($testEmail, $subject, $message, true);
        
        if ($result['success']) {
            echo '<div class="success">✅ Email sent successfully!</div>';
            echo '<div class="info">Method: ' . $result['message'] . '</div>';
        } else {
            echo '<div class="error">❌ Email sending failed: ' . $result['message'] . '</div>';
        }
    } else {
        echo '<div class="error">❌ Invalid email address</div>';
    }
}

// Show email configuration options
echo '<h4>3. Email Configuration Options</h4>';

echo '<div class="info">';
echo '<h5>Option 1: Configure SendGrid (Recommended)</h5>';
echo '<ol>';
echo '<li>Go to <a href="https://sendgrid.com" target="_blank">https://sendgrid.com</a></li>';
echo '<li>Sign up for a free account</li>';
echo '<li>Get your API key from the dashboard</li>';
echo '<li>Update the API key in <code>config/sendgrid_config.php</code></li>';
echo '</ol>';
echo '</div>';

echo '<div class="info">';
echo '<h5>Option 2: Use PHP mail() (Fallback)</h5>';
echo '<p>The system will automatically use PHP mail() if SendGrid is not configured.</p>';
echo '<p>Make sure your server can send emails via PHP mail().</p>';
echo '</div>';

// Test form
echo '<h4>4. Test Email Sending</h4>';
echo '<form method="POST">';
echo '<p>Enter your email address to test:</p>';
echo '<input type="email" name="test_email" placeholder="your-email@example.com" required style="padding: 10px; width: 300px; border: 1px solid #ccc; border-radius: 5px;">';
echo '<button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; margin-left: 10px;">Send Test Email</button>';
echo '</form>';

// Show current configuration
echo '<h4>5. Current Configuration</h4>';
echo '<div class="info">';
echo '<p><strong>SendGrid API Key:</strong> ' . (defined('SENDGRID_API_KEY') ? substr(SENDGRID_API_KEY, 0, 20) . '...' : 'Not defined') . '</p>';
echo '<p><strong>From Email:</strong> ' . (defined('SENDGRID_FROM_EMAIL') ? SENDGRID_FROM_EMAIL : 'Not defined') . '</p>';
echo '<p><strong>From Name:</strong> ' . (defined('SENDGRID_FROM_NAME') ? SENDGRID_FROM_NAME : 'Not defined') . '</p>';
echo '</div>';

// Quick fix for SendGrid
echo '<h4>6. Quick Fix for SendGrid</h4>';
echo '<div class="warning">';
echo '<p><strong>If you want to use SendGrid:</strong></p>';
echo '<ol>';
echo '<li>Get a free SendGrid account at <a href="https://sendgrid.com" target="_blank">https://sendgrid.com</a></li>';
echo '<li>Create an API key in your SendGrid dashboard</li>';
echo '<li>Update this line in <code>config/sendgrid_config.php</code>:</li>';
echo '</ol>';
echo '<pre>define(\'SENDGRID_API_KEY\', \'SG.your-actual-api-key-here\');</pre>';
echo '</div>';

echo '<div class="info">';
echo '<h5>Alternative: Use PHP mail() without SendGrid</h5>';
echo '<p>The system will automatically fall back to PHP mail() if SendGrid is not configured.</p>';
echo '<p>This should work on most servers without additional configuration.</p>';
echo '</div>';

echo '<h3>🧪 TEST THE FORGOT PASSWORD FEATURE</h3>';
echo '<p>After fixing the email configuration, test the forgot password feature:</p>';
echo '<p>';
echo '<a href="forgot_password.php" class="btn">Test Admin Forgot Password</a>';
echo '<a href="forgot_password_owner.php" class="btn">Test Owner Forgot Password</a>';
echo '</p>';

echo '<div class="success">';
echo '<h4>📧 Email Sending Solutions</h4>';
echo '<ol>';
echo '<li><strong>Quick Fix:</strong> The system will use PHP mail() as fallback</li>';
echo '<li><strong>Best Solution:</strong> Configure SendGrid for reliable email delivery</li>';
echo '<li><strong>Test:</strong> Use the test form above to verify email sending works</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Email Sending</title>
</head>
<body>
    <div class="container">
        <h1>📧 Fix Email Sending</h1>
        <p>This page helps diagnose and fix email sending issues for the password reset feature.</p>
    </div>
</body>
</html>
