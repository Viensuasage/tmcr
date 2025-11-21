<?php
// Test Gmail email sending with proper configuration
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Email configuration
$smtp_username = 'tmcr_info@bccbsis.com';
$smtp_password = 'YOUR_APP_PASSWORD_HERE'; // Replace with your Gmail App Password
$to_email = 'patriciovivien04@gmail.com'; // Your test email

echo "<h2>Gmail Email Test</h2>";

if ($smtp_password === 'YOUR_APP_PASSWORD_HERE') {
    echo "<div style='background: #fff3cd; padding: 15px; border: 1px solid #ffeaa7; border-radius: 5px; margin: 15px 0;'>";
    echo "<h4>⚠️ Setup Required</h4>";
    echo "<p><strong>Step 1:</strong> Enable 2-Factor Authentication on your Gmail account</p>";
    echo "<p><strong>Step 2:</strong> Generate an App Password:</p>";
    echo "<ol>";
    echo "<li>Go to Google Account Settings</li>";
    echo "<li>Security → 2-Step Verification</li>";
    echo "<li>App passwords → Generate password for 'Mail'</li>";
    echo "<li>Copy the 16-character password</li>";
    echo "</ol>";
    echo "<p><strong>Step 3:</strong> Replace 'YOUR_APP_PASSWORD_HERE' in this file with your App Password</p>";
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
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // Use TLS instead of SSL
    $mail->Port = 587; // Use port 587 for TLS
    
    // Recipients
    $mail->setFrom($smtp_username, 'Bago City Assessor Office');
    $mail->addAddress($to_email);
    
    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Test Email from TMCR System';
    $mail->Body = '
    <h2>Test Email Success!</h2>
    <p>This is a test email from the TMCR Property Registration System.</p>
    <p><strong>Sent at:</strong> ' . date('Y-m-d H:i:s') . '</p>
    <p>If you receive this email, the system is working correctly!</p>
    ';
    
    $mail->send();
    
    echo "<div style='background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h4>✅ Email Sent Successfully!</h4>";
    echo "<p>Email sent to: <strong>$to_email</strong></p>";
    echo "<p>Check your inbox for the test email.</p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h4>❌ Email Failed</h4>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>Common Solutions:</strong></p>";
    echo "<ul>";
    echo "<li>Make sure you're using an App Password (not your regular Gmail password)</li>";
    echo "<li>Enable 2-Factor Authentication on your Gmail account</li>";
    echo "<li>Check that the email address is correct</li>";
    echo "</ul>";
    echo "</div>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h2 { color: #333; }
</style>
