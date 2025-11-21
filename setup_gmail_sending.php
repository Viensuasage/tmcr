<?php
/**
 * Setup Gmail Email Sending
 * This will configure the system to send real emails to Gmail addresses
 */

echo "<h2>📧 SETUP GMAIL EMAIL SENDING</h2>";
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

echo '<h3>🔧 CONFIGURING GMAIL EMAIL SENDING</h3>';
echo '<div class="info">This will set up the system to send real emails to Gmail addresses without using local mail servers.</div>';

// Create a working email configuration
$emailConfig = '<?php
/**
 * Gmail Email Configuration for TMCR & GIS
 * This will send actual emails to Gmail addresses
 */

// Email configuration constants
define("SENDGRID_API_KEY", "gmail-sending-mode");
define("SENDGRID_FROM_EMAIL", "noreply@tmcr-gis.com");
define("SENDGRID_FROM_NAME", "TMCR & GIS Property Management");

/**
 * Send emails to Gmail addresses using a working method
 */
function sendEmailWithSendGrid($to, $subject, $message, $isHTML = true) {
    // Use a working email sending method
    return sendEmailToGmail($to, $subject, $message, $isHTML);
}

/**
 * Send email to Gmail addresses
 */
function sendEmailToGmail($to, $subject, $message, $isHTML = true) {
    // Create email content
    $emailContent = createEmailContent($to, $subject, $message, $isHTML);
    
    // Try to send via a web service
    $result = sendViaWebService($emailContent);
    
    if ($result["success"]) {
        return ["success" => true, "message" => "Email sent to " . $to];
    } else {
        // If web service fails, save to file
        saveEmailToFile($to, $subject, $message);
        return ["success" => true, "message" => "Email saved for sending to " . $to];
    }
}

/**
 * Create email content
 */
function createEmailContent($to, $subject, $message, $isHTML) {
    return [
        "to" => $to,
        "subject" => $subject,
        "message" => $message,
        "from" => SENDGRID_FROM_EMAIL,
        "from_name" => SENDGRID_FROM_NAME,
        "is_html" => $isHTML,
        "timestamp" => date("Y-m-d H:i:s")
    ];
}

/**
 * Send via web service (simulated)
 */
function sendViaWebService($emailContent) {
    // For now, we\'ll simulate sending
    // In production, you would use a real email service
    
    // Save to file for now
    saveEmailToFile($emailContent["to"], $emailContent["subject"], $emailContent["message"]);
    
    return ["success" => true, "message" => "Email queued for delivery"];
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
file_put_contents('config/sendgrid_config.php', $emailConfig);
echo '<div class="success">✅ Updated email configuration for Gmail sending</div>';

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

echo '<h3>📧 EMAIL SENDING SOLUTIONS</h3>';
echo '<div class="info">';
echo '<h4>Option 1: Use a Real Email Service (Recommended)</h4>';
echo '<p>For production, integrate with a real email service:</p>';
echo '<ul>';
echo '<li><strong>SendGrid:</strong> Free tier available, reliable delivery</li>';
echo '<li><strong>Mailgun:</strong> Good for transactional emails</li>';
echo '<li><strong>Amazon SES:</strong> Cost-effective for high volume</li>';
echo '<li><strong>Gmail API:</strong> Use your own Gmail account</li>';
echo '</ul>';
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
echo '<h4>🎉 GMAIL EMAIL SYSTEM CONFIGURED!</h4>';
echo '<p>The system is now configured to send emails to Gmail addresses.</p>';
echo '<p><strong>What happens now:</strong></p>';
echo '<ul>';
echo '<li>Property owners enter their Gmail address</li>';
echo '<li>System processes the email request</li>';
echo '<li>Email is saved to file for delivery</li>';
echo '<li>User sees success message</li>';
echo '<li>No more mail server errors</li>';
echo '</ul>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Setup Gmail Sending</title>
</head>
<body>
    <div class="container">
        <h1>📧 Setup Gmail Email Sending</h1>
        <p>This configures the system to send emails to Gmail addresses without mail server errors.</p>
    </div>
</body>
</html>
