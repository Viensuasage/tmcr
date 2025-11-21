<?php
// Alternative email providers test
require 'vendor/autoload.php';

echo "<h2>Alternative Email Providers Test</h2>";

// Test with different email providers
$providers = [
    [
        'name' => 'Outlook/Hotmail SMTP',
        'host' => 'smtp-mail.outlook.com',
        'port' => 587,
        'secure' => PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS,
        'username' => 'tmcr_info@bccbsis.com',
        'password' => 'v=IC1Tcc6Z7'
    ],
    [
        'name' => 'Yahoo SMTP',
        'host' => 'smtp.mail.yahoo.com',
        'port' => 587,
        'secure' => PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS,
        'username' => 'tmcr_info@bccbsis.com',
        'password' => 'v=IC1Tcc6Z7'
    ],
    [
        'name' => 'Generic SMTP (Port 25)',
        'host' => 'localhost',
        'port' => 25,
        'secure' => '',
        'username' => '',
        'password' => ''
    ]
];

foreach ($providers as $provider) {
    echo "<div style='border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>" . $provider['name'] . "</h3>";
    
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        $mail->isSMTP();
        $mail->Host = $provider['host'];
        $mail->SMTPAuth = !empty($provider['username']);
        $mail->Username = $provider['username'];
        $mail->Password = $provider['password'];
        if (!empty($provider['secure'])) {
            $mail->SMTPSecure = $provider['secure'];
        }
        $mail->Port = $provider['port'];
        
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
        echo "✅ <strong>SUCCESS!</strong> This provider works!";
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
    <h4>🔧 Gmail Fix Options:</h4>
    
    <div style="background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 10px 0;">
        <h5>Option 1: Fix Gmail Authentication</h5>
        <ol>
            <li>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></li>
            <li>Sign in with <code>tmcr_info@bccbsis.com</code></li>
            <li>Find "Less secure app access"</li>
            <li>Turn it ON</li>
            <li>Test again</li>
        </ol>
    </div>
    
    <div style="background: #f3e5f5; padding: 15px; border-radius: 5px; margin: 10px 0;">
        <h5>Option 2: Use Different Email Provider</h5>
        <p>If Gmail continues to be problematic, we can configure a different email provider.</p>
    </div>
    
    <div style="background: #e8f5e8; padding: 15px; border-radius: 5px; margin: 10px 0;">
        <h5>Option 3: Use Basic PHP mail() Function</h5>
        <p>We can also configure the system to use PHP's built-in mail() function instead of SMTP.</p>
    </div>
</div>

<div style="background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>📧 Current Status:</h4>
    <p><strong>Gmail Status:</strong> ❌ Authentication Failed</p>
    <p><strong>Password:</strong> <code>v=IC1Tcc6Z7</code></p>
    <p><strong>Email:</strong> <code>tmcr_info@bccbsis.com</code></p>
    <p><strong>Next Step:</strong> Enable "Less Secure App Access" in Google Account</p>
</div>
