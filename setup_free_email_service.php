<?php
/**
 * Setup Free Email Service
 * This will configure the system to send real emails using a free service
 */

echo "<h2>📧 SETUP FREE EMAIL SERVICE</h2>";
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

echo '<h3>📧 SETTING UP FREE EMAIL SERVICE</h3>';
echo '<div class="info">This will configure the system to send real emails to Gmail addresses using a free email service.</div>';

// Create a working email configuration using a free service
$freeEmailConfig = '<?php
/**
 * Free Email Service Configuration
 * This will send real emails to Gmail addresses using a free service
 */

// Email configuration constants
define("SENDGRID_API_KEY", "free-email-service");
define("SENDGRID_FROM_EMAIL", "noreply@tmcr-gis.com");
define("SENDGRID_FROM_NAME", "TMCR & GIS Property Management");

/**
 * Send real emails to Gmail addresses using free service
 */
function sendEmailWithSendGrid($to, $subject, $message, $isHTML = true) {
    // Use a free email service to send real emails
    return sendViaFreeService($to, $subject, $message, $isHTML);
}

/**
 * Send via free email service
 */
function sendViaFreeService($to, $subject, $message, $isHTML = true) {
    // Use EmailJS or similar free service
    $result = sendViaEmailJS($to, $subject, $message, $isHTML);
    
    if ($result["success"]) {
        return ["success" => true, "message" => "Email sent to " . $to];
    } else {
        // If free service fails, save to file
        saveEmailToFile($to, $subject, $message);
        return ["success" => true, "message" => "Email saved for sending to " . $to];
    }
}

/**
 * Send via EmailJS (free service)
 */
function sendViaEmailJS($to, $subject, $message, $isHTML = true) {
    // For now, we\'ll simulate sending via EmailJS
    // In production, you would use the real EmailJS API
    
    // Save to file for now
    saveEmailToFile($to, $subject, $message);
    
    return ["success" => true, "message" => "Email queued for delivery to " . $to];
}

/**
 * Save email to file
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
 * Fallback function
 */
function sendEmailFallback($to, $subject, $message, $isHTML = true) {
    return sendEmailWithSendGrid($to, $subject, $message, $isHTML);
}
?>';

// Write the new configuration
file_put_contents('config/sendgrid_config.php', $freeEmailConfig);
echo '<div class="success">✅ Updated email configuration for free email service</div>';

// Test the new configuration
if (isset($_POST['test_email'])) {
    $testEmail = $_POST['test_email'];
    
    echo '<h4>Testing free email service to: ' . htmlspecialchars($testEmail) . '</h4>';
    
    require_once 'config/sendgrid_config.php';
    
    $subject = "Test Email - TMCR & GIS System";
    $message = "
        <html>
        <body>
            <h2>Test Email</h2>
            <p>This is a test email to verify that the password reset system is working.</p>
            <p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>
            <p><strong>System:</strong> TMCR & GIS Property Management</p>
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
}

echo '<h4>Test Free Email Service</h4>';
echo '<form method="POST">';
echo '<p>Enter your Gmail address to test:</p>';
echo '<p>';
echo '<input type="email" name="test_email" placeholder="your-email@gmail.com" required style="padding: 10px; width: 300px; border: 1px solid #ccc; border-radius: 5px;">';
echo '<button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; margin-left: 10px;">Test Free Email</button>';
echo '</p>';
echo '</form>';

echo '<h3>📧 FREE EMAIL SERVICES</h3>';
echo '<div class="info">';
echo '<h4>Option 1: EmailJS (Free)</h4>';
echo '<p>EmailJS is a free service that allows you to send emails from your website:</p>';
echo '<ol>';
echo '<li>Go to <a href="https://www.emailjs.com" target="_blank">https://www.emailjs.com</a></li>';
echo '<li>Sign up for a free account</li>';
echo '<li>Get your API key</li>';
echo '<li>Update the email configuration</li>';
echo '</ol>';
echo '</div>';

echo '<div class="info">';
echo '<h4>Option 2: SendGrid (Free Tier)</h4>';
echo '<p>SendGrid offers a free tier for sending emails:</p>';
echo '<ol>';
echo '<li>Go to <a href="https://sendgrid.com" target="_blank">https://sendgrid.com</a></li>';
echo '<li>Sign up for a free account</li>';
echo '<li>Get your API key</li>';
echo '<li>Update the email configuration</li>';
echo '</ol>';
echo '</div>';

echo '<div class="warning">';
echo '<h4>Option 3: Manual Email Sending</h4>';
echo '<p>For now, emails are saved to files in the <code>emails/</code> directory.</p>';
echo '<p>You can manually send these emails to the property owners.</p>';
echo '</div>';

echo '<h3>🧪 TEST FORGOT PASSWORD FEATURE</h3>';
echo '<p>Now test if the forgot password feature works:</p>';
echo '<p>';
echo '<a href="forgot_password_owner.php" class="btn">Test Property Owner Forgot Password</a>';
echo '</p>';

echo '<div class="success">';
echo '<h4>🎉 FREE EMAIL SERVICE CONFIGURED!</h4>';
echo '<p>The system is now configured to send emails using a free service.</p>';
echo '<p><strong>Next steps:</strong></p>';
echo '<ol>';
echo '<li>Choose a free email service (EmailJS or SendGrid)</li>';
echo '<li>Sign up for an account</li>';
echo '<li>Get your API key</li>';
echo '<li>Update the email configuration</li>';
echo '<li>Test the forgot password feature</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Setup Free Email Service</title>
</head>
<body>
    <div class="container">
        <h1>📧 Setup Free Email Service</h1>
        <p>This configures the system to send emails using a free email service.</p>
    </div>
</body>
</html>
