<?php
// Final email test with proper Gmail App Password
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

echo "<h2>📧 Final Email Test</h2>";

// Configuration
$smtp_username = 'tmcr_info@bccbsis.com';
$smtp_password = 'YOUR_16_CHARACTER_APP_PASSWORD_HERE'; // Replace with your App Password
$to_email = 'patriciovivien04@gmail.com';

if ($smtp_password === 'YOUR_16_CHARACTER_APP_PASSWORD_HERE') {
    echo "<div style='background: #fff3cd; padding: 20px; border: 1px solid #ffeaa7; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>⚠️ Setup Required</h3>";
    echo "<p><strong>You need to:</strong></p>";
    echo "<ol>";
    echo "<li>Get your Gmail App Password (16 characters)</li>";
    echo "<li>Replace 'YOUR_16_CHARACTER_APP_PASSWORD_HERE' in this file</li>";
    echo "<li>Visit <a href='gmail_setup_guide.php' style='color: #1976d2;'>gmail_setup_guide.php</a> for detailed instructions</li>";
    echo "</ol>";
    echo "</div>";
    exit;
}

try {
    $mail = new PHPMailer(true);
    
    // Server settings
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $smtp_username;
    $mail->Password = $smtp_password;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    
    // Recipients
    $mail->setFrom($smtp_username, 'Bago City Assessor Office');
    $mail->addAddress($to_email);
    
    // Content
    $mail->isHTML(true);
    $mail->Subject = '✅ TMCR Email Test - SUCCESS!';
    $mail->Body = '
    <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
        <h2 style="color: #28a745;">🎉 Email Test Successful!</h2>
        <p>This email confirms that your TMCR Property Registration System is now sending emails correctly.</p>
        
        <div style="background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 15px 0;">
            <h3 style="color: #155724; margin-top: 0;">✅ Configuration Working</h3>
            <ul style="color: #155724;">
                <li>Gmail SMTP: Connected</li>
                <li>Authentication: Successful</li>
                <li>Email Delivery: Working</li>
            </ul>
        </div>
        
        <p><strong>Sent at:</strong> ' . date('Y-m-d H:i:s') . '</p>
        <p><strong>From:</strong> TMCR Property Registration System</p>
        
        <div style="background: #e3f2fd; padding: 15px; border: 1px solid #bbdefb; border-radius: 5px; margin: 15px 0;">
            <p style="color: #1976d2; margin: 0;"><strong>Next Steps:</strong> Your property registration emails will now be delivered successfully!</p>
        </div>
    </div>
    ';
    
    $mail->send();
    
    echo "<div style='background: #d4edda; padding: 20px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>🎉 SUCCESS! Email Sent Successfully!</h3>";
    echo "<p><strong>Email sent to:</strong> $to_email</p>";
    echo "<p><strong>Check your inbox</strong> - you should receive the test email!</p>";
    echo "<p><strong>Status:</strong> Gmail authentication is now working correctly.</p>";
    echo "</div>";
    
    echo "<div style='background: #e3f2fd; padding: 20px; border: 1px solid #bbdefb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>📧 Your System is Ready!</h3>";
    echo "<p>Now your <strong>pending_registrations.php</strong> will send emails successfully when:</p>";
    echo "<ul>";
    echo "<li>Property registrations are approved</li>";
    echo "<li>Property registrations are declined</li>";
    echo "<li>Any other email notifications are triggered</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 20px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>❌ Email Failed</h3>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>Common Issues:</strong></p>";
    echo "<ul>";
    echo "<li>App Password is incorrect (should be 16 characters)</li>";
    echo "<li>2-Factor Authentication not enabled on Gmail</li>";
    echo "<li>App Password not generated properly</li>";
    echo "</ul>";
    echo "<p><strong>Solution:</strong> Visit <a href='gmail_setup_guide.php' style='color: #1976d2;'>gmail_setup_guide.php</a> for step-by-step instructions.</p>";
    echo "</div>";
}
?>

<style>
body { 
    font-family: Arial, sans-serif; 
    margin: 20px; 
    line-height: 1.6; 
    background: #f8f9fa;
}
h2, h3 { color: #333; }
a { 
    color: #1976d2; 
    text-decoration: none; 
}
a:hover { 
    text-decoration: underline; 
}
</style>
