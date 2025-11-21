<?php
// Test email system on localhost
require 'vendor/autoload.php';

echo "<h2>Test Email System on Localhost</h2>";

$to_email = $_POST['to_email'] ?? 'patriciovivien04@gmail.com';
$subject = 'Test Email from Bago City Assessor Office';
$message = '
<html>
<head>
    <title>Test Email</title>
</head>
<body>
    <h2>Test Email from Bago City Assessor Office</h2>
    <p>This is a test email to verify email functionality on localhost.</p>
    <p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>
    <p>If you receive this email, the email system is working!</p>
    <hr>
    <p><em>This email was sent from the Bago City Assessor Office system.</em></p>
</body>
</html>
';

if (isset($_POST['send_email'])) {
    echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>🧪 Testing Email System on Localhost</h4>";
    echo "<p>Testing the email system from pending_registrations.php...</p>";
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
        echo "<p>Check the email logs for more details.</p>";
        echo "</div>";
    }
    
    // Check if email was saved to file
    $email_files = glob('emails/*.html');
    if (!empty($email_files)) {
        $latest_file = end($email_files);
        echo "<div style='background: #e8f5e8; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4>📁 Email Saved to File:</h4>";
        echo "<p><strong>File:</strong> $latest_file</p>";
        echo "<p><a href='$latest_file' target='_blank'>View Email File</a></p>";
        echo "</div>";
    }
}
?>

<div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>📧 Test Email System on Localhost</h4>
    <p>This test uses the exact same email system from pending_registrations.php.</p>
    
    <form method="POST" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;">
        <div style="margin-bottom: 15px;">
            <label for="to_email" style="display: block; margin-bottom: 5px; font-weight: bold;">Test Email Address:</label>
            <input type="email" id="to_email" name="to_email" value="<?php echo htmlspecialchars($to_email); ?>" 
                   style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
        </div>
        <button type="submit" name="send_email" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 3px; cursor: pointer;">
            <i class="fa fa-paper-plane"></i> Test Email System on Localhost
        </button>
    </form>
</div>

<div style="background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>🔧 What This Test Does:</h4>
    <ol>
        <li><strong>Method 1:</strong> Try Gmail SMTP with TLS (Port 587)</li>
        <li><strong>Method 2:</strong> Try Gmail SMTP with SSL (Port 465)</li>
        <li><strong>Method 3:</strong> Try Gmail SMTP with timeout settings</li>
        <li><strong>Method 4:</strong> Save email to file (always works)</li>
    </ol>
    <p><strong>Result:</strong> You'll see if the email system is working on localhost.</p>
</div>

<div style="background: #e8f5e8; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;">
    <h4>📋 Current Status:</h4>
    <p><strong>Email System:</strong> 🧪 Testing on localhost</p>
    <p><strong>Gmail Authentication:</strong> ❌ May fail on localhost</p>
    <p><strong>File-based Email:</strong> ✅ Always works</p>
    <p><strong>Next Step:</strong> Test the email system</p>
</div>
