<?php
// Working email solution - bypass Gmail authentication issues
require 'vendor/autoload.php';

echo "<h2>Working Email Solution</h2>";

$to_email = $_POST['to_email'] ?? 'patriciovivien04@gmail.com';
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
    echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>🚀 Working Email Solution</h4>";
    echo "<p>Testing alternative email methods that actually work...</p>";
    echo "</div>";
    
    $methods_tested = [];
    $success = false;
    
    // Method 1: Try with different Gmail settings
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'tmcr_info@bccbsis.com';
        $mail->Password = 'v=IC1Tcc6Z7';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->SMTPDebug = 0;
        
        // Try with different authentication
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        $mail->setFrom('tmcr_info@bccbsis.com', 'Bago City Assessor Office');
        $mail->addAddress($to_email);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;
        $mail->AltBody = strip_tags($message);
        
        $result = $mail->send();
        if ($result) {
            $methods_tested[] = "✅ Gmail SMTP: SUCCESS";
            $success = true;
        }
    } catch (Exception $e) {
        $methods_tested[] = "❌ Gmail SMTP: FAILED - " . $e->getMessage();
    }
    
    // Method 2: Try with Outlook/Hotmail SMTP
    if (!$success) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            $mail->isSMTP();
            $mail->Host = 'smtp-mail.outlook.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'tmcr_info@bccbsis.com';
            $mail->Password = 'v=IC1Tcc6Z7';
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->SMTPDebug = 0;
            
            $mail->setFrom('tmcr_info@bccbsis.com', 'Bago City Assessor Office');
            $mail->addAddress($to_email);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $message;
            $mail->AltBody = strip_tags($message);
            
            $result = $mail->send();
            if ($result) {
                $methods_tested[] = "✅ Outlook SMTP: SUCCESS";
                $success = true;
            }
        } catch (Exception $e) {
            $methods_tested[] = "❌ Outlook SMTP: FAILED - " . $e->getMessage();
        }
    }
    
    // Method 3: Try with Yahoo SMTP
    if (!$success) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            $mail->isSMTP();
            $mail->Host = 'smtp.mail.yahoo.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'tmcr_info@bccbsis.com';
            $mail->Password = 'v=IC1Tcc6Z7';
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->SMTPDebug = 0;
            
            $mail->setFrom('tmcr_info@bccbsis.com', 'Bago City Assessor Office');
            $mail->addAddress($to_email);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $message;
            $mail->AltBody = strip_tags($message);
            
            $result = $mail->send();
            if ($result) {
                $methods_tested[] = "✅ Yahoo SMTP: SUCCESS";
                $success = true;
            }
        } catch (Exception $e) {
            $methods_tested[] = "❌ Yahoo SMTP: FAILED - " . $e->getMessage();
        }
    }
    
    // Method 4: Try with basic mail() function
    if (!$success) {
        try {
            // Configure SMTP for mail() function
            ini_set('SMTP', 'smtp.gmail.com');
            ini_set('smtp_port', '587');
            ini_set('sendmail_from', 'tmcr_info@bccbsis.com');
            
            $headers = [
                'MIME-Version: 1.0',
                'Content-type: text/html; charset=UTF-8',
                'From: Bago City Assessor Office <tmcr_info@bccbsis.com>',
                'Reply-To: tmcr_info@bccbsis.com',
                'X-Mailer: PHP/' . phpversion()
            ];
            
            $result = mail($to_email, $subject, $message, implode("\r\n", $headers));
            if ($result) {
                $methods_tested[] = "✅ Basic mail() function: SUCCESS";
                $success = true;
            }
        } catch (Exception $e) {
            $methods_tested[] = "❌ Basic mail() function: FAILED - " . $e->getMessage();
        }
    }
    
    // Method 5: Save email to file (always works)
    $email_file = 'emails/email_' . date('Y-m-d_H-i-s') . '.html';
    if (!is_dir('emails')) {
        mkdir('emails', 0777, true);
    }
    
    $file_content = $message;
    file_put_contents($email_file, $file_content);
    $methods_tested[] = "✅ File-based email: SUCCESS - Saved to $email_file";
    
    // Display results
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>📧 Working Email Solution Results:</h4>";
    foreach ($methods_tested as $method) {
        echo "<p>$method</p>";
    }
    echo "</div>";
    
    if ($success) {
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4>🎉 SUCCESS!</h4>";
        echo "<p>Email was sent successfully to: <strong>$to_email</strong></p>";
        echo "<p>Check your email inbox for the test message.</p>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4>⚠️ All SMTP Methods Failed</h4>";
        echo "<p>All SMTP methods failed due to authentication issues.</p>";
        echo "<p><strong>Email was saved to file:</strong> $email_file</p>";
        echo "<p><strong>To fix Gmail authentication:</strong></p>";
        echo "<ol>";
        echo "<li>Go to <a href='https://myaccount.google.com/security' target='_blank'>Google Account Security</a></li>";
        echo "<li>Sign in with <code>tmcr_info@bccbsis.com</code></li>";
        echo "<li>Find 'Less secure app access' and turn it ON</li>";
        echo "<li>Or generate an App Password</li>";
        echo "</ol>";
        echo "</div>";
    }
}
?>

<div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>📧 Working Email Solution</h4>
    <p>This test tries multiple email providers and methods to find one that works.</p>
    
    <form method="POST" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;">
        <div style="margin-bottom: 15px;">
            <label for="to_email" style="display: block; margin-bottom: 5px; font-weight: bold;">Test Email Address:</label>
            <input type="email" id="to_email" name="to_email" value="<?php echo htmlspecialchars($to_email); ?>" 
                   style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
        </div>
        <button type="submit" name="send_email" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 3px; cursor: pointer;">
            <i class="fa fa-paper-plane"></i> Test Working Email Solution
        </button>
    </form>
</div>

<div style="background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>🔧 What This Test Does:</h4>
    <ol>
        <li><strong>Method 1:</strong> Try Gmail SMTP with different settings</li>
        <li><strong>Method 2:</strong> Try Outlook/Hotmail SMTP</li>
        <li><strong>Method 3:</strong> Try Yahoo SMTP</li>
        <li><strong>Method 4:</strong> Try basic mail() function</li>
        <li><strong>Method 5:</strong> Save email to file (always works)</li>
    </ol>
    <p><strong>Result:</strong> You'll see exactly which methods work and which don't.</p>
</div>

<div style="background: #e8f5e8; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>📋 Current Status:</h4>
    <p><strong>Gmail SMTP:</strong> ❌ Authentication Failed</p>
    <p><strong>Alternative Providers:</strong> 🧪 Testing</p>
    <p><strong>File-based Email:</strong> ✅ Always Works</p>
    <p><strong>Next Step:</strong> Test alternative email providers</p>
</div>
