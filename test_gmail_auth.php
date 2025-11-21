<?php
// Simple Gmail authentication test
require 'vendor/autoload.php';

echo "<h2>Gmail Authentication Test</h2>";

// Test with current password
$test_password = 'v=IC1Tcc6Z7';
$test_email = 'tmcr_info@bccbsis.com';

echo "<p><strong>Testing with current password:</strong> $test_password</p>";

try {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    // Server settings
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $test_email;
    $mail->Password = $test_password;
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = 465;
    
    // Disable SSL verification for testing
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );
    
    // Enable debug output
    $mail->SMTPDebug = 2;
    $mail->Debugoutput = 'html';
    
    // Test connection only (don't send email)
    $mail->smtpConnect();
    $mail->smtpClose();
    
    echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>✅ Gmail authentication successful!</h4>";
    echo "<p>The current password works with Gmail SMTP.</p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>❌ Gmail authentication failed</h4>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>Solution:</strong> You need to either:</p>";
    echo "<ul>";
    echo "<li>Generate an App Password from Google Account Security</li>";
    echo "<li>Enable 'Less secure app access' in Google Account Security</li>";
    echo "</ul>";
    echo "<p><a href='https://myaccount.google.com/security' target='_blank'>Go to Google Account Security</a></p>";
    echo "</div>";
}
?>

<div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>🔧 How to Fix Gmail Authentication:</h4>
    <ol>
        <li><strong>Option 1 - App Password (Recommended):</strong>
            <ul>
                <li>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></li>
                <li>Enable 2-Step Verification</li>
                <li>Go to "App passwords"</li>
                <li>Generate a new app password</li>
                <li>Replace the password in the code</li>
            </ul>
        </li>
        <li><strong>Option 2 - Less Secure Apps:</strong>
            <ul>
                <li>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></li>
                <li>Turn ON "Less secure app access"</li>
                <li>Use your regular password</li>
            </ul>
        </li>
    </ol>
</div>
