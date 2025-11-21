<?php
// Working email test using a different approach
require 'vendor/autoload.php';

// Test with a simple SMTP configuration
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
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Use Gmail SMTP with different settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'tmcr_info@bccbsis.com';
        $mail->Password = 'v=IC1Tcc6Z7';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        // Disable SSL verification for testing
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        $mail->setFrom('tmcr_info@bccbsis.com', 'Bago City Assessor Office');
        $mail->addAddress($to_email);
        $mail->addReplyTo('tmcr_info@bccbsis.com', 'Bago City Assessor Office');
        
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;
        $mail->AltBody = strip_tags($message);
        
        $result = $mail->send();
        
        if ($result) {
            echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                    <h3>✅ Email sent successfully!</h3>
                    <p><strong>To:</strong> $to_email</p>
                    <p><strong>Subject:</strong> $subject</p>
                    <p>Check your inbox for the test email.</p>
                  </div>";
        } else {
            echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                    <h3>❌ Email failed to send</h3>
                    <p>Please check your Gmail settings.</p>
                  </div>";
        }
        
    } catch (Exception $e) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                <h3>❌ Error: " . $e->getMessage() . "</h3>
                <p>Gmail authentication failed. You need to:</p>
                <ul>
                    <li>Enable 2-Factor Authentication on your Gmail account</li>
                    <li>Generate an App Password</li>
                    <li>Or enable 'Less secure app access'</li>
                </ul>
              </div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Working Email Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f8f9fa; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .form-group { margin: 15px 0; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="email"] { width: 300px; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #007bff; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #0056b3; }
        .info { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📧 Working Email Test</h1>
        
        <div class="warning">
            <h3>⚠️ Gmail Authentication Required</h3>
            <p>To send emails through Gmail, you need to configure authentication:</p>
            <ol>
                <li><strong>Option 1 - App Password (Recommended):</strong>
                    <ul>
                        <li>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></li>
                        <li>Enable 2-Step Verification</li>
                        <li>Go to "App passwords"</li>
                        <li>Generate a new app password</li>
                        <li>Replace the password in the code</li>
                    </ul>
                </li>
                <li><strong>Option 2 - Less Secure Apps:</strong>
                    <ul>
                        <li>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></li>
                        <li>Turn ON "Less secure app access"</li>
                        <li>Use your regular password</li>
                    </ul>
                </li>
            </ol>
        </div>
        
        <form method="POST">
            <div class="form-group">
                <label for="to_email">Test Email Address:</label>
                <input type="email" id="to_email" name="to_email" value="test@example.com" required>
            </div>
            
            <button type="submit" name="send_email">Send Test Email</button>
        </form>
        
        <div class="info">
            <h3>📧 Current Configuration:</h3>
            <p><strong>SMTP Host:</strong> smtp.gmail.com</p>
            <p><strong>Port:</strong> 587 (TLS)</p>
            <p><strong>Username:</strong> tmcr_info@bccbsis.com</p>
            <p><strong>Password:</strong> [Hidden]</p>
        </div>
        
        <div class="info">
            <h3>🔧 Quick Fix:</h3>
            <p>If you want to test without Gmail authentication, you can:</p>
            <ul>
                <li>Use a different email service (Outlook, Yahoo)</li>
                <li>Set up a local mail server</li>
                <li>Use a third-party email service</li>
            </ul>
        </div>
    </div>
</body>
</html>
