<?php
// Simple email test using basic PHP mail() function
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
    <p>If you receive this email, the basic email system is working!</p>
    <hr>
    <p><em>This email was sent from the Bago City Assessor Office system.</em></p>
</body>
</html>
';

$headers = [
    'MIME-Version: 1.0',
    'Content-type: text/html; charset=UTF-8',
    'From: Bago City Assessor Office <tmcr_info@bccbsis.com>',
    'Reply-To: tmcr_info@bccbsis.com',
    'X-Mailer: PHP/' . phpversion()
];

if (isset($_POST['send_email'])) {
    $result = mail($to_email, $subject, $message, implode("\r\n", $headers));
    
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
                <p>Please check your server's mail configuration.</p>
              </div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Simple Email Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f8f9fa; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .form-group { margin: 15px 0; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="email"] { width: 300px; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #007bff; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #0056b3; }
        .info { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📧 Simple Email Test</h1>
        
        <div class="info">
            <h3>📋 Email Configuration:</h3>
            <p><strong>Method:</strong> Basic PHP mail() function</p>
            <p><strong>From:</strong> tmcr_info@bccbsis.com</p>
            <p><strong>Server:</strong> Local XAMPP mail server</p>
        </div>
        
        <form method="POST">
            <div class="form-group">
                <label for="to_email">Test Email Address:</label>
                <input type="email" id="to_email" name="to_email" value="test@example.com" required>
            </div>
            
            <button type="submit" name="send_email">Send Test Email</button>
        </form>
        
        <div class="info">
            <h3>📧 Email Features:</h3>
            <ul>
                <li>✅ Basic PHP mail() function</li>
                <li>✅ HTML email formatting</li>
                <li>✅ Professional headers</li>
                <li>✅ No SMTP authentication required</li>
            </ul>
        </div>
        
        <div class="info">
            <h3>🔧 If This Works:</h3>
            <p>The basic email system is functional. You can use this for:</p>
            <ul>
                <li>Registration approval emails</li>
                <li>Registration decline emails</li>
                <li>System notifications</li>
            </ul>
        </div>
    </div>
</body>
</html>
