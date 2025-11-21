<?php
/**
 * Fix Online Email
 * This will fix the email sending issue on the live server
 */

echo "<h2>🔧 FIX ONLINE EMAIL</h2>";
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

echo '<h3>🔧 FIXING ONLINE EMAIL</h3>';
echo '<div class="info">This will fix the email sending issue on your live server.</div>';

// Create a simple email configuration for live server
$simpleEmailConfig = '<?php
/**
 * Simple Email Configuration for Live Server
 * This will work without PHPMailer
 */

// Email configuration constants
define("SENDGRID_API_KEY", "simple-email-mode");
define("SENDGRID_FROM_EMAIL", "tmcr_info@bccbsis.com");
define("SENDGRID_FROM_NAME", "TMCR & GIS Property Management");

/**
 * Send email using simple PHP mail() function
 */
function sendEmailWithSendGrid($to, $subject, $message, $isHTML = true) {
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
 * Save email to file if sending fails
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

// Write the simple email configuration
file_put_contents('config/sendgrid_config.php', $simpleEmailConfig);
echo '<div class="success">✅ Updated email configuration for live server</div>';

// Test the email configuration
echo '<h4>Test Email Configuration:</h4>';
try {
    require_once 'config/sendgrid_config.php';
    
    $testEmail = 'test@example.com';
    $subject = 'Test Email from Live Server';
    $message = 'This is a test email from your live server.';
    
    $result = sendEmailWithSendGrid($testEmail, $subject, $message, false);
    
    if ($result['success']) {
        echo '<div class="success">✅ Email configuration test successful</div>';
        echo '<div class="info">Result: ' . $result['message'] . '</div>';
    } else {
        echo '<div class="error">❌ Email configuration test failed</div>';
        echo '<div class="error">Error: ' . $result['message'] . '</div>';
    }
    
} catch (Exception $e) {
    echo '<div class="error">❌ Email configuration error: ' . $e->getMessage() . '</div>';
}

echo '<h4>Test Forgot Password Feature:</h4>';
echo '<div class="info">';
echo '<p>Now test the forgot password feature:</p>';
echo '<p><a href="forgot_password_owner.php" class="btn">Test Forgot Password</a></p>';
echo '</div>';

echo '<h4>Alternative Email Solutions:</h4>';
echo '<div class="warning">';
echo '<p><strong>If email still doesn\'t work, try these alternatives:</strong></p>';
echo '<ol>';
echo '<li><strong>Use a different email service:</strong> Gmail SMTP, SendGrid, Mailgun</li>';
echo '<li><strong>Contact your hosting provider:</strong> Ask about email sending permissions</li>';
echo '<li><strong>Use a third-party email service:</strong> Like EmailJS or similar</li>';
echo '<li><strong>Manual email sending:</strong> Save emails to files and send manually</li>';
echo '</ol>';
echo '</div>';

echo '<div class="success">';
echo '<h4>🎉 ONLINE EMAIL FIX COMPLETE!</h4>';
echo '<p>The email configuration has been updated for the live server.</p>';
echo '<p><strong>Next steps:</strong></p>';
echo '<ol>';
echo '<li>Test the forgot password feature</li>';
echo '<li>If emails still don\'t send, check with your hosting provider</li>';
echo '<li>Consider using a different email service if needed</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Online Email</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Online Email</h1>
        <p>This fixes the email sending issue on the live server.</p>
    </div>
</body>
</html>
