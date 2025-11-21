<?php
// Test email functionality
require 'vendor/autoload.php';

// Email configuration for Gmail
$email_config = [
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_username' => 'tmcr_info@bccbsis.com',
    'smtp_password' => 'your_app_password_here',
    'smtp_secure' => 'tls',
    'from_email' => 'tmcr_info@bccbsis.com',
    'from_name' => 'Bago City Assessor Office',
    'enable_emails' => true,
    'email_logging' => true,
    'use_phpmailer' => true,
    'fallback_to_basic_mail' => false,
    'smtp_debug' => true
];

function sendTestEmail($to_email, $subject, $message) {
    global $email_config;
    
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        $mail->isSMTP();
        $mail->Host = $email_config['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $email_config['smtp_username'];
        $mail->Password = $email_config['smtp_password'];
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $email_config['smtp_port'];
        
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        $mail->SMTPDebug = 2;
        $mail->Debugoutput = 'html';
        
        $mail->setFrom($email_config['from_email'], $email_config['from_name']);
        $mail->addAddress($to_email);
        $mail->addReplyTo($email_config['from_email'], $email_config['from_name']);
        
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;
        $mail->AltBody = strip_tags($message);
        
        $result = $mail->send();
        
        if ($result) {
            echo "<h2 style='color: green;'>✅ Email sent successfully!</h2>";
            echo "<p><strong>To:</strong> $to_email</p>";
            echo "<p><strong>Subject:</strong> $subject</p>";
        } else {
            echo "<h2 style='color: red;'>❌ Email failed to send</h2>";
        }
        
    } catch (Exception $e) {
        echo "<h2 style='color: red;'>❌ Error: " . $e->getMessage() . "</h2>";
    }
}

// Test email
if (isset($_POST['test_email'])) {
    $to_email = $_POST['to_email'] ?? 'test@example.com';
    $subject = 'Test Email from Bago City Assessor Office';
    $message = '
    <h2>Test Email</h2>
    <p>This is a test email from the Bago City Assessor Office system.</p>
    <p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>
    <p>If you receive this email, the Gmail configuration is working correctly!</p>
    ';
    
    sendTestEmail($to_email, $subject, $message);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Email Configuration</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .form-group { margin: 15px 0; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="email"] { width: 300px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .config { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0; }
    </style>
</head>
<body>
    <h1>📧 Test Email Configuration</h1>
    
    <div class="config">
        <h3>Current Gmail Configuration:</h3>
        <p><strong>SMTP Host:</strong> <?php echo $email_config['smtp_host']; ?></p>
        <p><strong>SMTP Port:</strong> <?php echo $email_config['smtp_port']; ?></p>
        <p><strong>SMTP Security:</strong> <?php echo $email_config['smtp_secure']; ?></p>
        <p><strong>From Email:</strong> <?php echo $email_config['from_email']; ?></p>
        <p><strong>From Name:</strong> <?php echo $email_config['from_name']; ?></p>
    </div>
    
    <form method="POST">
        <div class="form-group">
            <label for="to_email">Test Email Address:</label>
            <input type="email" id="to_email" name="to_email" value="test@example.com" required>
        </div>
        
        <button type="submit" name="test_email">Send Test Email</button>
    </form>
    
    <div style="margin-top: 30px;">
        <h3>📋 Email Features Available:</h3>
        <ul>
            <li>✅ Registration Approval Emails</li>
            <li>✅ Registration Decline Emails</li>
            <li>✅ HTML Email Templates</li>
            <li>✅ PHPMailer Integration</li>
            <li>✅ Gmail SMTP Support</li>
        </ul>
    </div>
</body>
</html>