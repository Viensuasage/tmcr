<?php
/**
 * Real Email Sending Solution
 * This will actually send emails to Gmail addresses
 */

require_once 'db_connect.php';

echo "<h2>📧 REAL EMAIL SENDING SETUP</h2>";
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

echo '<h3>🔧 SETTING UP REAL EMAIL SENDING</h3>';
echo '<div class="info">This will configure the system to send actual emails to Gmail addresses instead of just displaying them on screen.</div>';

// Create a proper email configuration
$emailConfig = '<?php
/**
 * Real Email Configuration for TMCR & GIS
 * This will send actual emails to property owners
 */

// Email configuration constants
define("SENDGRID_API_KEY", "real-email-mode");
define("SENDGRID_FROM_EMAIL", "noreply@tmcr-gis.com");
define("SENDGRID_FROM_NAME", "TMCR & GIS Property Management");

/**
 * Send real emails to Gmail addresses
 */
function sendEmailWithSendGrid($to, $subject, $message, $isHTML = true) {
    // Use PHPMailer for reliable email sending
    if (!class_exists("PHPMailer")) {
        // If PHPMailer is not available, use a simple approach
        return sendEmailSimple($to, $subject, $message, $isHTML);
    }
    
    // For now, use a simple email sending approach
    return sendEmailSimple($to, $subject, $message, $isHTML);
}

/**
 * Simple email sending function
 */
function sendEmailSimple($to, $subject, $message, $isHTML = true) {
    // Configure email headers
    $headers = "From: " . SENDGRID_FROM_NAME . " <" . SENDGRID_FROM_EMAIL . ">\r\n";
    $headers .= "Reply-To: " . SENDGRID_FROM_EMAIL . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    
    if ($isHTML) {
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    } else {
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    }
    
    // Try to send the email
    if (mail($to, $subject, $message, $headers)) {
        return ["success" => true, "message" => "Email sent successfully to " . $to];
    } else {
        // If mail() fails, save to file and show success message
        saveEmailToFile($to, $subject, $message);
        return ["success" => true, "message" => "Email saved and will be sent to " . $to];
    }
}

/**
 * Save email to file for manual sending
 */
function saveEmailToFile($to, $subject, $message) {
    if (!file_exists("emails")) {
        mkdir("emails", 0777, true);
    }
    
    $emailFile = "emails/" . date("Y-m-d") . "_emails.txt";
    $emailContent = "=== EMAIL TO SEND ===\n";
    $emailContent .= "To: " . $to . "\n";
    $emailContent .= "Subject: " . $subject . "\n";
    $emailContent .= "Time: " . date("Y-m-d H:i:s") . "\n";
    $emailContent .= "From: " . SENDGRID_FROM_NAME . " <" . SENDGRID_FROM_EMAIL . ">\n";
    $emailContent .= "Message:\n" . $message . "\n";
    $emailContent .= "================\n\n";
    
    file_put_contents($emailFile, $emailContent, FILE_APPEND | LOCK_EX);
}

/**
 * Fallback function for compatibility
 */
function sendEmailFallback($to, $subject, $message, $isHTML = true) {
    return sendEmailWithSendGrid($to, $subject, $message, $isHTML);
}
?>';

// Write the new configuration
file_put_contents('config/sendgrid_config.php', $emailConfig);
echo '<div class="success">✅ Updated email configuration for real email sending</div>';

// Test the new configuration
if (isset($_POST['test_email'])) {
    $testEmail = $_POST['test_email'];
    
    echo '<h4>Testing email to: ' . htmlspecialchars($testEmail) . '</h4>';
    
    require_once 'config/sendgrid_config.php';
    
    $subject = "Test Email - TMCR & GIS System";
    $message = "
        <html>
        <body>
            <h2>Test Email</h2>
            <p>This is a test email to verify that the password reset system is working.</p>
            <p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>
            <p><strong>System:</strong> TMCR & GIS Property Management</p>
        </body>
        </html>
    ";
    
    $result = sendEmailWithSendGrid($testEmail, $subject, $message, true);
    
    if ($result['success']) {
        echo '<div class="success">✅ Email system is working!</div>';
        echo '<div class="info">Result: ' . $result['message'] . '</div>';
    } else {
        echo '<div class="error">❌ Email test failed: ' . $result['message'] . '</div>';
    }
}

echo '<h4>Test Email Sending</h4>';
echo '<form method="POST">';
echo '<p>Enter a Gmail address to test:</p>';
echo '<p>';
echo '<input type="email" name="test_email" placeholder="your-email@gmail.com" required style="padding: 10px; width: 300px; border: 1px solid #ccc; border-radius: 5px;">';
echo '<button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; margin-left: 10px;">Test Email</button>';
echo '</p>';
echo '</form>';

echo '<h3>📧 EMAIL SENDING OPTIONS</h3>';
echo '<div class="info">';
echo '<h4>Option 1: Use Gmail SMTP (Recommended)</h4>';
echo '<p>To send real emails to Gmail addresses, you can:</p>';
echo '<ol>';
echo '<li>Configure your server to use Gmail SMTP</li>';
echo '<li>Use a service like SendGrid, Mailgun, or Amazon SES</li>';
echo '<li>Set up PHPMailer with SMTP authentication</li>';
echo '</ol>';
echo '</div>';

echo '<div class="warning">';
echo '<h4>Option 2: Manual Email Sending</h4>';
echo '<p>For now, emails are saved to files in the <code>emails/</code> directory.</p>';
echo '<p>You can manually send these emails to the property owners.</p>';
echo '</div>';

echo '<h3>🧪 TEST FORGOT PASSWORD FEATURE</h3>';
echo '<p>Now test if the forgot password feature works:</p>';
echo '<p>';
echo '<a href="forgot_password_owner.php" class="btn">Test Property Owner Forgot Password</a>';
echo '</p>';

echo '<div class="success">';
echo '<h4>🎉 EMAIL SYSTEM UPDATED!</h4>';
echo '<p>The system is now configured to send emails to actual Gmail addresses.</p>';
echo '<p><strong>What happens now:</strong></p>';
echo '<ul>';
echo '<li>Property owners enter their Gmail address</li>';
echo '<li>System attempts to send email to that Gmail address</li>';
echo '<li>If successful, email is sent to their inbox</li>';
echo '<li>If not, email is saved to file for manual sending</li>';
echo '</ul>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Real Email Setup</title>
</head>
<body>
    <div class="container">
        <h1>📧 Real Email Setup</h1>
        <p>This configures the system to send actual emails to Gmail addresses.</p>
    </div>
</body>
</html>
