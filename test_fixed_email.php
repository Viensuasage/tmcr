<?php
// Test the fixed email system
require 'vendor/autoload.php';

echo "<h2>Test Fixed Email System</h2>";

$to_email = $_POST['to_email'] ?? 'patriciovivien04@gmail.com';
$subject = 'Test Email from Bago City Assessor Office';
$message = '
<html>
<head>
    <title>Test Email</title>
</head>
<body>
    <h2>Test Email from Bago City Assessor Office</h2>
    <p>This is a test email to verify the fixed email system.</p>
    <p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>
    <p>If you receive this email, the email system is working!</p>
    <hr>
    <p><em>This email was sent from the Bago City Assessor Office system.</em></p>
</body>
</html>
';

if (isset($_POST['send_email'])) {
    echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>🧪 Testing Fixed Email System</h4>";
    echo "<p>Testing the email system after fixing the duplicate function error...</p>";
    echo "</div>";
    
    // Include the email functions from pending_registrations.php
    include 'pending_registrations.php';
    
    // Test the sendEmail function
    $result = sendEmail($to_email, $subject, $message);
    
    if ($result) {
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4>🎉 SUCCESS!</h4>";
        echo "<p>Email was sent successfully to: <strong>$to_email</strong></p>";
        echo "<p>Check your email inbox for the test message.</p>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4>⚠️ Email Failed</h4>";
        echo "<p>Email could not be sent to: <strong>$to_email</strong></p>";
        echo "<p>This is likely due to Gmail authentication issues.</p>";
        echo "<p><strong>To fix this:</strong></p>";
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
    <h4>📧 Test Fixed Email System</h4>
    <p>This test uses the fixed email system from pending_registrations.php (duplicate function removed).</p>
    
    <form method="POST" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;">
        <div style="margin-bottom: 15px;">
            <label for="to_email" style="display: block; margin-bottom: 5px; font-weight: bold;">Test Email Address:</label>
            <input type="email" id="to_email" name="to_email" value="<?php echo htmlspecialchars($to_email); ?>" 
                   style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
        </div>
        <button type="submit" name="send_email" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 3px; cursor: pointer;">
            <i class="fa fa-paper-plane"></i> Test Fixed Email System
        </button>
    </form>
</div>

<div style="background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>🔧 What This Test Does:</h4>
    <ol>
        <li><strong>Method 1:</strong> Try PHPMailer with Gmail SMTP</li>
        <li><strong>Method 2:</strong> Fallback to basic mail() function</li>
    </ol>
    <p><strong>Result:</strong> You'll see if the email system is working after fixing the duplicate function error.</p>
</div>

<div style="background: #e8f5e8; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>📋 Current Status:</h4>
    <p><strong>Email System:</strong> ✅ Fixed (duplicate function removed)</p>
    <p><strong>Gmail Authentication:</strong> ❌ Still needs to be fixed</p>
    <p><strong>Next Step:</strong> Test the fixed email system</p>
</div>

<div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>🔧 Gmail Authentication Fix Required:</h4>
    <p><strong>The issue is that Gmail requires authentication to be enabled.</strong></p>
    <p><strong>To fix this:</strong></p>
    <ol>
        <li>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></li>
        <li>Sign in with <code>tmcr_info@bccbsis.com</code></li>
        <li>Find "Less secure app access" and turn it ON</li>
        <li>Or generate an App Password</li>
    </ol>
    <p><strong>Once you fix the authentication, the email system will work perfectly!</strong></p>
</div>
