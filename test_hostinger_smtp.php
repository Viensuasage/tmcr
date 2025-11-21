<?php
// Test Hostinger SMTP specifically
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

echo "<h2>📧 Hostinger SMTP Test</h2>";
echo "<p>Testing your Hostinger email configuration.</p>";

// Hostinger configuration
$smtp_host = 'smtp.hostinger.com';
$smtp_username = 'tmcr_info@bccbsis.com';
$smtp_password = 'v=IC1Tcc6Z7';
$to_email = 'patriciovivien04@gmail.com';

// Test both ports
$ports_to_test = [
    ['port' => 587, 'encryption' => PHPMailer::ENCRYPTION_STARTTLS, 'name' => 'TLS (Port 587)'],
    ['port' => 465, 'encryption' => PHPMailer::ENCRYPTION_SMTPS, 'name' => 'SSL (Port 465)']
];

foreach ($ports_to_test as $config) {
    echo "<div style='border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; background: #f8f9fa;'>";
    echo "<h4>Testing {$config['name']}</h4>";
    echo "<p><strong>Host:</strong> $smtp_host:{$config['port']}</p>";
    echo "<p><strong>Username:</strong> $smtp_username</p>";
    
    try {
        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = $smtp_host;
        $mail->SMTPAuth = true;
        $mail->Username = $smtp_username;
        $mail->Password = $smtp_password;
        $mail->SMTPSecure = $config['encryption'];
        $mail->Port = $config['port'];
        
        // Timeout settings
        $mail->Timeout = 30;
        $mail->SMTPKeepAlive = true;
        
        // Debug settings (set to 2 for verbose debug)
        $mail->SMTPDebug = 0;
        
        // Recipients
        $mail->setFrom($smtp_username, 'TMCR System');
        $mail->addAddress($to_email);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = "Hostinger Test - {$config['name']} - " . date('H:i:s');
        $mail->Body = "
        <h2>🎉 Hostinger SMTP Test Successful!</h2>
        <p>This email was sent using Hostinger SMTP.</p>
        <p><strong>Configuration:</strong></p>
        <ul>
            <li><strong>Host:</strong> $smtp_host</li>
            <li><strong>Port:</strong> {$config['port']}</li>
            <li><strong>Encryption:</strong> {$config['name']}</li>
            <li><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</li>
        </ul>
        <p><strong>Status:</strong> ✅ Email delivery is working!</p>
        ";
        
        $mail->send();
        
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 3px; margin: 10px 0;'>";
        echo "<h3>✅ SUCCESS!</h3>";
        echo "<p><strong>Email sent successfully using {$config['name']}!</strong></p>";
        echo "<p>Check your inbox at: <strong>$to_email</strong></p>";
        echo "<p>Your Hostinger SMTP is working correctly.</p>";
        echo "</div>";
        
        // If this port works, break the loop
        break;
        
    } catch (Exception $e) {
        echo "<div style='background: #f8d7da; padding: 15px; border-radius: 3px; margin: 10px 0;'>";
        echo "<h3>❌ FAILED</h3>";
        echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
        echo "<p><strong>Port {$config['port']} is not working.</strong></p>";
        echo "</div>";
    }
    
    echo "</div>";
}

// Show configuration summary
echo "<div style='background: #e3f2fd; padding: 20px; border: 1px solid #bbdefb; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>📋 Configuration Summary</h3>";
echo "<p><strong>Your Hostinger SMTP Settings:</strong></p>";
echo "<ul>";
echo "<li><strong>SMTP Host:</strong> smtp.hostinger.com</li>";
echo "<li><strong>Ports:</strong> 587 (TLS) or 465 (SSL)</li>";
echo "<li><strong>Username:</strong> tmcr_info@bccbsis.com</li>";
echo "<li><strong>Password:</strong> v=IC1Tcc6Z7</li>";
echo "</ul>";
echo "<p><strong>Status:</strong> " . (isset($mail) && $mail ? "✅ Working" : "❌ Not Working") . "</p>";
echo "</div>";

// Next steps
echo "<div style='background: #fff3cd; padding: 20px; border: 1px solid #ffeaa7; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>🎯 Next Steps</h3>";
if (isset($mail) && $mail) {
    echo "<p><strong>✅ Great! Your Hostinger SMTP is working.</strong></p>";
    echo "<p>Now your <code>pending_registrations.php</code> will send emails successfully when:</p>";
    echo "<ul>";
    echo "<li>Property registrations are approved</li>";
    echo "<li>Property registrations are declined</li>";
    echo "<li>Any other email notifications are triggered</li>";
    echo "</ul>";
} else {
    echo "<p><strong>❌ Hostinger SMTP is not working.</strong></p>";
    echo "<p>Try these solutions:</p>";
    echo "<ul>";
    echo "<li>Check if your Hostinger email account is active</li>";
    echo "<li>Verify the password is correct</li>";
    echo "<li>Contact Hostinger support for SMTP settings</li>";
    echo "<li>Use the file-based email system as backup</li>";
    echo "</ul>";
}
echo "</div>";
?>

<style>
body { 
    font-family: Arial, sans-serif; 
    margin: 20px; 
    line-height: 1.6; 
    background: #f8f9fa;
}
h2, h3, h4 { color: #333; }
code { 
    background: #f5f5f5; 
    padding: 2px 4px; 
    border-radius: 3px; 
    font-family: 'Courier New', monospace;
}
</style>
