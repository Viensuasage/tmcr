<?php
// Quick Gmail fix - try different authentication methods
require 'vendor/autoload.php';

echo "<h2>Quick Gmail Fix Test</h2>";

// Test different configurations
$configs = [
    [
        'name' => 'Current Configuration (Port 465, SSL)',
        'host' => 'smtp.gmail.com',
        'port' => 465,
        'secure' => PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS,
        'username' => 'tmcr_info@bccbsis.com',
        'password' => 'v=IC1Tcc6Z7'
    ],
    [
        'name' => 'Alternative Configuration (Port 587, TLS)',
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'secure' => PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS,
        'username' => 'tmcr_info@bccbsis.com',
        'password' => 'v=IC1Tcc6Z7'
    ]
];

foreach ($configs as $config) {
    echo "<div style='border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>" . $config['name'] . "</h3>";
    
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        $mail->SMTPSecure = $config['secure'];
        $mail->Port = $config['port'];
        
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Test connection
        $mail->smtpConnect();
        $mail->smtpClose();
        
        echo "<div style='background: #d4edda; color: #155724; padding: 10px; border-radius: 3px;'>";
        echo "✅ <strong>SUCCESS!</strong> This configuration works!";
        echo "</div>";
        
    } catch (Exception $e) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; border-radius: 3px;'>";
        echo "❌ <strong>FAILED:</strong> " . $e->getMessage();
        echo "</div>";
    }
    
    echo "</div>";
}
?>

<div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>🔧 Gmail Authentication Solutions:</h4>
    
    <div style="background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 10px 0;">
        <h5>Option 1: Enable Less Secure App Access (Easiest)</h5>
        <ol>
            <li>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></li>
            <li>Sign in with <code>tmcr_info@bccbsis.com</code></li>
            <li>Find "Less secure app access"</li>
            <li>Turn it ON</li>
            <li>Test again</li>
        </ol>
    </div>
    
    <div style="background: #f3e5f5; padding: 15px; border-radius: 5px; margin: 10px 0;">
        <h5>Option 2: Generate App Password (More Secure)</h5>
        <ol>
            <li>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></li>
            <li>Enable 2-Step Verification</li>
            <li>Go to "App passwords"</li>
            <li>Generate new password</li>
            <li>Replace password in code</li>
        </ol>
    </div>
    
    <div style="background: #e8f5e8; padding: 15px; border-radius: 5px; margin: 10px 0;">
        <h5>Option 3: Use Different Email Provider</h5>
        <p>If Gmail continues to be problematic, we can configure a different email provider like:</p>
        <ul>
            <li>Outlook/Hotmail SMTP</li>
            <li>Yahoo SMTP</li>
            <li>Your hosting provider's SMTP</li>
        </ul>
    </div>
</div>

<div style="background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>📧 Current Status:</h4>
    <p><strong>Password:</strong> <code>v=IC1Tcc6Z7</code></p>
    <p><strong>Email:</strong> <code>tmcr_info@bccbsis.com</code></p>
    <p><strong>Issue:</strong> Gmail requires App Password or Less Secure App Access</p>
    <p><strong>Next Step:</strong> Choose one of the options above to fix authentication</p>
</div>
