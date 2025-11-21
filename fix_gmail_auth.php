<?php
// Comprehensive Gmail authentication fix
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

echo "<h2>Gmail Authentication Fix</h2>";

// Test different Gmail configurations
$configs = [
    [
        'name' => 'TLS (Port 587)',
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => PHPMailer::ENCRYPTION_STARTTLS
    ],
    [
        'name' => 'SSL (Port 465)',
        'host' => 'smtp.gmail.com',
        'port' => 465,
        'encryption' => PHPMailer::ENCRYPTION_SMTPS
    ]
];

$smtp_username = 'tmcr_info@bccbsis.com';
$smtp_password = 'v=IC1Tcc6Z7'; // Your current password
$to_email = 'patriciovivien04@gmail.com';

echo "<div style='background: #fff3cd; padding: 15px; border: 1px solid #ffeaa7; border-radius: 5px; margin: 15px 0;'>";
echo "<h4>⚠️ Gmail Authentication Issue</h4>";
echo "<p><strong>Problem:</strong> Gmail is rejecting authentication with regular passwords.</p>";
echo "<p><strong>Solution:</strong> You need to use an App Password instead of your regular Gmail password.</p>";
echo "</div>";

echo "<h3>Step-by-Step Fix:</h3>";
echo "<ol>";
echo "<li><strong>Enable 2-Factor Authentication:</strong>";
echo "<ul><li>Go to <a href='https://myaccount.google.com/security' target='_blank'>Google Account Security</a></li>";
echo "<li>Turn on 2-Step Verification</li></ul></li>";

echo "<li><strong>Generate App Password:</strong>";
echo "<ul><li>In Google Account → Security → App passwords</li>";
echo "<li>Select 'Mail' and generate password</li>";
echo "<li>Copy the 16-character password (like: abcd efgh ijkl mnop)</li></ul></li>";

echo "<li><strong>Update Configuration:</strong>";
echo "<ul><li>Replace the password in email_config.json</li>";
echo "<li>Use the App Password instead of your regular password</li></ul></li>";
echo "</ol>";

// Test current configuration
echo "<h3>Testing Current Configuration:</h3>";

foreach ($configs as $config) {
    echo "<div style='border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h4>Testing {$config['name']}</h4>";
    
    try {
        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $smtp_username;
        $mail->Password = $smtp_password;
        $mail->SMTPSecure = $config['encryption'];
        $mail->Port = $config['port'];
        
        // Debug settings
        $mail->SMTPDebug = 2; // Enable verbose debug output
        $mail->Debugoutput = function($str, $level) {
            echo "<div style='background: #f8f9fa; padding: 5px; margin: 2px 0; font-family: monospace; font-size: 12px;'>";
            echo htmlspecialchars($str);
            echo "</div>";
        };
        
        // Recipients
        $mail->setFrom($smtp_username, 'Bago City Assessor Office');
        $mail->addAddress($to_email);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Test Email - ' . $config['name'];
        $mail->Body = '<h2>Test Email</h2><p>This is a test from ' . $config['name'] . '</p>';
        
        $mail->send();
        
        echo "<div style='background: #d4edda; padding: 10px; border-radius: 3px; margin: 10px 0;'>";
        echo "✅ <strong>SUCCESS:</strong> Email sent successfully with {$config['name']}!";
        echo "</div>";
        
    } catch (Exception $e) {
        echo "<div style='background: #f8d7da; padding: 10px; border-radius: 3px; margin: 10px 0;'>";
        echo "❌ <strong>FAILED:</strong> " . $e->getMessage();
        echo "</div>";
    }
    
    echo "</div>";
}

echo "<div style='background: #e3f2fd; padding: 15px; border: 1px solid #bbdefb; border-radius: 5px; margin: 15px 0;'>";
echo "<h4>📧 Quick Fix for pending_registrations.php</h4>";
echo "<p>Update your email configuration in <code>email_config.json</code>:</p>";
echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 3px;'>";
echo '{
    "smtp_host": "smtp.gmail.com",
    "smtp_port": 587,
    "smtp_username": "tmcr_info@bccbsis.com",
    "smtp_password": "YOUR_APP_PASSWORD_HERE",
    "from_email": "tmcr_info@bccbsis.com",
    "from_name": "Bago City Assessor Office",
    "enable_emails": true,
    "email_logging": true
}';
echo "</pre>";
echo "<p><strong>Replace</strong> <code>YOUR_APP_PASSWORD_HERE</code> with your 16-character App Password.</p>";
echo "</div>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
h2, h3, h4 { color: #333; }
code { background: #f5f5f5; padding: 2px 4px; border-radius: 3px; }
pre { overflow-x: auto; }
</style>