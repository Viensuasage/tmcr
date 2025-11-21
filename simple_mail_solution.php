<?php
// Simple mail solution - bypass SMTP authentication issues
echo "<h2>Simple Mail Solution</h2>";

// Test basic PHP mail() function
$to_email = $_POST['to_email'] ?? 'test@example.com';
$subject = 'Test Email from Bago City Assessor Office';
$message = '
<html>
<head>
    <title>Test Email</title>
</head>
<body>
    <h2>Test Email from Bago City Assessor Office</h2>
    <p>This is a test email to verify email functionality.</p>
    <p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>
    <p>If you receive this email, the email system is working!</p>
    <hr>
    <p><em>This email was sent from the Bago City Assessor Office system.</em></p>
</body>
</html>
';

if (isset($_POST['send_email'])) {
    // Set headers for HTML email
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: Bago City Assessor Office <tmcr_info@bccbsis.com>',
        'Reply-To: tmcr_info@bccbsis.com',
        'X-Mailer: PHP/' . phpversion()
    ];
    
    // Send email using basic mail() function
    $mail_sent = mail($to_email, $subject, $message, implode("\r\n", $headers));
    
    if ($mail_sent) {
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4>✅ Email sent successfully!</h4>";
        echo "<p>Email sent to: <strong>$to_email</strong></p>";
        echo "<p>Subject: <strong>$subject</strong></p>";
        echo "<p>Time: <strong>" . date('Y-m-d H:i:s') . "</strong></p>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4>❌ Email sending failed</h4>";
        echo "<p>Error: <strong>mail() function failed</strong></p>";
        echo "<p>This usually means your server doesn't have a mail server configured.</p>";
        echo "</div>";
    }
}
?>

<div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>📧 Simple Mail Test</h4>
    <p>This test uses PHP's built-in <code>mail()</code> function instead of SMTP authentication.</p>
    
    <form method="POST" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;">
        <div style="margin-bottom: 15px;">
            <label for="to_email" style="display: block; margin-bottom: 5px; font-weight: bold;">Test Email Address:</label>
            <input type="email" id="to_email" name="to_email" value="<?php echo htmlspecialchars($to_email); ?>" 
                   style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
        </div>
        <button type="submit" name="send_email" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 3px; cursor: pointer;">
            <i class="fa fa-paper-plane"></i> Send Test Email
        </button>
    </form>
</div>

<div style="background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>🔧 Gmail SMTP Fix (Still Recommended)</h4>
    <p>For the best email functionality, you should still fix Gmail authentication:</p>
    <ol>
        <li>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></li>
        <li>Sign in with <code>tmcr_info@bccbsis.com</code></li>
        <li>Find "Less secure app access"</li>
        <li>Turn it ON</li>
        <li>Test Gmail SMTP again</li>
    </ol>
</div>

<div style="background: #e8f5e8; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>📋 Current Status</h4>
    <p><strong>Gmail SMTP:</strong> ❌ Authentication Failed</p>
    <p><strong>Basic mail():</strong> 🧪 Testing now</p>
    <p><strong>Next Step:</strong> Test basic mail() function above</p>
</div>
