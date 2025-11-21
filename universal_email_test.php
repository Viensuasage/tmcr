<?php
// Universal email test - works with multiple providers
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

echo "<h2>🌐 Universal Email Test</h2>";
echo "<p>Testing multiple email providers to find what works on your server.</p>";

// Test configurations for different providers
$email_configs = [
    'Gmail' => [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => PHPMailer::ENCRYPTION_STARTTLS,
        'username' => 'tmcr_info@bccbsis.com',
        'password' => 'v=IC1Tcc6Z7'
    ],
    'Gmail SSL' => [
        'host' => 'smtp.gmail.com',
        'port' => 465,
        'encryption' => PHPMailer::ENCRYPTION_SMTPS,
        'username' => 'tmcr_info@bccbsis.com',
        'password' => 'v=IC1Tcc6Z7'
    ],
    'Outlook' => [
        'host' => 'smtp-mail.outlook.com',
        'port' => 587,
        'encryption' => PHPMailer::ENCRYPTION_STARTTLS,
        'username' => 'tmcr_info@bccbsis.com',
        'password' => 'v=IC1Tcc6Z7'
    ],
    'Yahoo' => [
        'host' => 'smtp.mail.yahoo.com',
        'port' => 587,
        'encryption' => PHPMailer::ENCRYPTION_STARTTLS,
        'username' => 'tmcr_info@bccbsis.com',
        'password' => 'v=IC1Tcc6Z7'
    ]
];

$to_email = 'patriciovivien04@gmail.com';

echo "<div style='background: #e3f2fd; padding: 15px; border: 1px solid #bbdefb; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>🔍 Testing Multiple Email Providers</h3>";
echo "<p>This will test different SMTP configurations to find what works on your server.</p>";
echo "</div>";

foreach ($email_configs as $provider => $config) {
    echo "<div style='border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; background: #f8f9fa;'>";
    echo "<h4>Testing {$provider}</h4>";
    echo "<p><strong>Host:</strong> {$config['host']}:{$config['port']}</p>";
    
    try {
        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        $mail->SMTPSecure = $config['encryption'];
        $mail->Port = $config['port'];
        
        // Timeout settings
        $mail->Timeout = 30;
        $mail->SMTPKeepAlive = true;
        
        // Debug settings
        $mail->SMTPDebug = 0; // Set to 2 for verbose debug
        
        // Recipients
        $mail->setFrom($config['username'], 'TMCR Test');
        $mail->addAddress($to_email);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = "Test from {$provider} - " . date('H:i:s');
        $mail->Body = "
        <h2>Test Email from {$provider}</h2>
        <p>This is a test email sent via {$provider} SMTP.</p>
        <p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>
        <p><strong>Provider:</strong> {$provider}</p>
        ";
        
        $mail->send();
        
        echo "<div style='background: #d4edda; padding: 10px; border-radius: 3px; margin: 10px 0;'>";
        echo "✅ <strong>SUCCESS:</strong> Email sent via {$provider}!";
        echo "</div>";
        
    } catch (Exception $e) {
        echo "<div style='background: #f8d7da; padding: 10px; border-radius: 3px; margin: 10px 0;'>";
        echo "❌ <strong>FAILED:</strong> " . $e->getMessage();
        echo "</div>";
    }
    
    echo "</div>";
}

// Test basic PHP mail() function
echo "<div style='border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; background: #f8f9fa;'>";
echo "<h4>Testing Basic PHP mail() Function</h4>";

$subject = "Test from PHP mail() - " . date('H:i:s');
$message = "
<html>
<head><title>Test Email</title></head>
<body>
<h2>Test Email from PHP mail()</h2>
<p>This is a test email sent using PHP's built-in mail() function.</p>
<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>
</body>
</html>
";

$headers = [
    'MIME-Version: 1.0',
    'Content-type: text/html; charset=UTF-8',
    'From: TMCR System <tmcr_info@bccbsis.com>',
    'Reply-To: tmcr_info@bccbsis.com',
    'X-Mailer: PHP/' . phpversion()
];

$mail_sent = mail($to_email, $subject, $message, implode("\r\n", $headers));

if ($mail_sent) {
    echo "<div style='background: #d4edda; padding: 10px; border-radius: 3px; margin: 10px 0;'>";
    echo "✅ <strong>SUCCESS:</strong> PHP mail() function worked!";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; padding: 10px; border-radius: 3px; margin: 10px 0;'>";
    echo "❌ <strong>FAILED:</strong> PHP mail() function failed";
    echo "</div>";
}

echo "</div>";

// Alternative solutions
echo "<div style='background: #fff3cd; padding: 20px; border: 1px solid #ffeaa7; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>🛠️ Alternative Solutions</h3>";
echo "<p>If all SMTP methods fail, try these alternatives:</p>";
echo "<ul>";
echo "<li><strong>Use a different email service:</strong> SendGrid, Mailgun, Amazon SES</li>";
echo "<li><strong>Use your hosting provider's SMTP:</strong> Check with your web host</li>";
echo "<li><strong>Use a local mail server:</strong> Configure XAMPP to send emails</li>";
echo "<li><strong>Use file-based logging:</strong> Save emails to files instead of sending</li>";
echo "</ul>";
echo "</div>";

// File-based email backup
echo "<div style='background: #e3f2fd; padding: 20px; border: 1px solid #bbdefb; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>📁 File-Based Email Backup</h3>";
echo "<p>If SMTP doesn't work, we can save emails to files:</p>";

$email_content = "
Subject: Test Email - " . date('Y-m-d H:i:s') . "
To: $to_email
From: TMCR System <tmcr_info@bccbsis.com>

This is a test email saved to file.
Time: " . date('Y-m-d H:i:s') . "
Content: This email would have been sent if SMTP was working.
";

$email_file = 'emails/email_' . date('Y-m-d_H-i-s') . '.txt';
if (!file_exists('emails')) {
    mkdir('emails', 0755, true);
}

if (file_put_contents($email_file, $email_content)) {
    echo "<div style='background: #d4edda; padding: 10px; border-radius: 3px; margin: 10px 0;'>";
    echo "✅ <strong>SUCCESS:</strong> Email saved to file: $email_file";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; padding: 10px; border-radius: 3px; margin: 10px 0;'>";
    echo "❌ <strong>FAILED:</strong> Could not save email to file";
    echo "</div>";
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
</style>
