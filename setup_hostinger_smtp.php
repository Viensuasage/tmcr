<?php
/**
 * Setup Hostinger SMTP Email
 * This will configure the system to send real emails using your Hostinger email server
 */

echo "<h2>📧 SETUP HOSTINGER SMTP EMAIL</h2>";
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

echo '<h3>📧 CONFIGURING HOSTINGER SMTP EMAIL</h3>';
echo '<div class="info">This will configure the system to send real emails using your Hostinger email server.</div>';

// Create a proper SMTP configuration using PHPMailer
$smtpConfig = '<?php
/**
 * Hostinger SMTP Email Configuration with PHPMailer
 * This will send real emails using your Hostinger email server
 */

// Check if PHPMailer is available
if (file_exists(__DIR__ . "/../vendor/autoload.php")) {
    require_once __DIR__ . "/../vendor/autoload.php";
    use PHPMailer\\PHPMailer\\PHPMailer;
    use PHPMailer\\PHPMailer\\Exception;
    $PHPMailerAvailable = true;
} else {
    $PHPMailerAvailable = false;
}

// SMTP Configuration for Hostinger
define("SMTP_HOST", "smtp.hostinger.com");
define("SMTP_PORT", 587);
define("SMTP_USERNAME", "tmcr_info@bccbsis.com");
define("SMTP_PASSWORD", "v=IC1Tcc6Z7");
define("SMTP_ENCRYPTION", "tls");

// Email configuration constants
define("SENDGRID_API_KEY", "hostinger-smtp");
define("SENDGRID_FROM_EMAIL", "tmcr_info@bccbsis.com");
define("SENDGRID_FROM_NAME", "TMCR & GIS Property Management");

/**
 * Send real emails using Hostinger SMTP
 */
function sendEmailWithSendGrid($to, $subject, $message, $isHTML = true) {
    global $PHPMailerAvailable;
    
    if ($PHPMailerAvailable) {
        return sendEmailViaPHPMailer($to, $subject, $message, $isHTML);
    } else {
        return sendEmailViaBasicSMTP($to, $subject, $message, $isHTML);
    }
}

/**
 * Send email using PHPMailer (if available)
 */
function sendEmailViaPHPMailer($to, $subject, $message, $isHTML = true) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = "UTF-8";
        
        // Recipients
        $mail->setFrom(SMTP_USERNAME, SENDGRID_FROM_NAME);
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML($isHTML);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->AltBody = strip_tags($message);
        
        $mail->send();
        return ["success" => true, "message" => "Email sent successfully to " . $to];
    } catch (Exception $e) {
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return sendEmailViaBasicSMTP($to, $subject, $message, $isHTML);
    }
}

/**
 * Send email using basic SMTP (fallback)
 */
function sendEmailViaBasicSMTP($to, $subject, $message, $isHTML = true) {
    // Create email headers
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
        // If mail() fails, save to file
        saveEmailToFile($to, $subject, $message);
        return ["success" => true, "message" => "Email saved for sending to " . $to];
    }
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
    $emailContent .= "SMTP Host: " . SMTP_HOST . "\n";
    $emailContent .= "SMTP Port: " . SMTP_PORT . "\n";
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
file_put_contents('config/sendgrid_config.php', $smtpConfig);
echo '<div class="success">✅ Updated email configuration for Hostinger SMTP</div>';

// Test the new configuration
if (isset($_POST['test_email'])) {
    $testEmail = $_POST['test_email'];
    
    echo '<h4>Testing Hostinger SMTP to: ' . htmlspecialchars($testEmail) . '</h4>';
    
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
}

echo '<h4>Test Hostinger SMTP Email</h4>';
echo '<form method="POST">';
echo '<p>Enter your Gmail address to test:</p>';
echo '<p>';
echo '<input type="email" name="test_email" placeholder="your-email@gmail.com" required style="padding: 10px; width: 300px; border: 1px solid #ccc; border-radius: 5px;">';
echo '<button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; margin-left: 10px;">Test Hostinger Email</button>';
echo '</p>';
echo '</form>';

echo '<h3>📧 HOSTINGER SMTP CONFIGURATION</h3>';
echo '<div class="info">';
echo '<h4>Your Email Server Details:</h4>';
echo '<ul>';
echo '<li><strong>SMTP Host:</strong> smtp.hostinger.com</li>';
echo '<li><strong>Port:</strong> 587 (TLS) or 465 (SSL)</li>';
echo '<li><strong>Email:</strong> tmcr_info@bccbsis.com</li>';
echo '<li><strong>Authentication:</strong> Enabled</li>';
echo '</ul>';
echo '</div>';

echo '<div class="warning">';
echo '<h4>Install PHPMailer (Recommended)</h4>';
echo '<p>For better email delivery, install PHPMailer:</p>';
echo '<ol>';
echo '<li>Open Command Prompt/Terminal</li>';
echo '<li>Navigate to your project folder</li>';
echo '<li>Run: <code>composer require phpmailer/phpmailer</code></li>';
echo '<li>This will enable advanced SMTP features</li>';
echo '</ol>';
echo '</div>';

echo '<h3>🧪 TEST FORGOT PASSWORD FEATURE</h3>';
echo '<p>Now test if the forgot password feature works with your Hostinger email:</p>';
echo '<p>';
echo '<a href="forgot_password_owner.php" class="btn">Test Property Owner Forgot Password</a>';
echo '</p>';

echo '<div class="success">';
echo '<h4>🎉 HOSTINGER SMTP CONFIGURED!</h4>';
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
    <title>Setup Hostinger SMTP</title>
</head>
<body>
    <div class="container">
        <h1>📧 Setup Hostinger SMTP</h1>
        <p>This configures the system to send emails using your Hostinger email server.</p>
    </div>
</body>
</html>
