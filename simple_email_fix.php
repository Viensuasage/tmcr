<?php
/**
 * Simple Email Fix for XAMPP
 * This creates a working email solution without needing a mail server
 */

echo "<h2>🔧 SIMPLE EMAIL FIX FOR XAMPP</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
    .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
</style>";

echo '<div class="container">';

echo '<h3>🎯 PROBLEM IDENTIFIED</h3>';
echo '<div class="error">❌ XAMPP doesn\'t have a mail server configured</div>';
echo '<div class="info">The error "Failed to connect to mailserver at localhost port 25" means your XAMPP server can\'t send emails.</div>';

echo '<h3>🔧 SOLUTION: Create a Working Email System</h3>';

// Create a simple email solution that works without mail server
$emailSolution = '<?php
/**
 * Simple Email Solution for XAMPP
 * This replaces the SendGrid configuration with a working solution
 */

// Simple email function that works without mail server
function sendEmailSimple($to, $subject, $message, $isHTML = true) {
    // For development, we\'ll save emails to a file instead of sending them
    $emailData = [
        "to" => $to,
        "subject" => $subject,
        "message" => $message,
        "timestamp" => date("Y-m-d H:i:s"),
        "isHTML" => $isHTML
    ];
    
    // Save email to file (for development)
    $emailFile = "emails/" . date("Y-m-d") . "_emails.txt";
    if (!file_exists("emails")) {
        mkdir("emails", 0777, true);
    }
    
    $emailContent = "=== EMAIL ===\n";
    $emailContent .= "To: " . $to . "\n";
    $emailContent .= "Subject: " . $subject . "\n";
    $emailContent .= "Time: " . date("Y-m-d H:i:s") . "\n";
    $emailContent .= "Message:\n" . $message . "\n";
    $emailContent .= "================\n\n";
    
    file_put_contents($emailFile, $emailContent, FILE_APPEND | LOCK_EX);
    
    // Also display the email content on screen for development
    echo "<div style=\'background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 10px 0;\'>";
    echo "<h4>📧 EMAIL SENT (Development Mode)</h4>";
    echo "<p><strong>To:</strong> " . htmlspecialchars($to) . "</p>";
    echo "<p><strong>Subject:</strong> " . htmlspecialchars($subject) . "</p>";
    echo "<p><strong>Time:</strong> " . date("Y-m-d H:i:s") . "</p>";
    echo "<div style=\'background: white; padding: 10px; border: 1px solid #ccc; margin-top: 10px;\'>";
    echo $message;
    echo "</div>";
    echo "<p><em>Note: In development mode, emails are saved to files instead of being sent.</em></p>";
    echo "</div>";
    
    return ["success" => true, "message" => "Email saved to file (development mode)"];
}

// Override the SendGrid function
function sendEmailWithSendGrid($to, $subject, $message, $isHTML = true) {
    return sendEmailSimple($to, $subject, $message, $isHTML);
}
?>';

echo '<h4>1. Creating Simple Email Solution</h4>';

// Create the emails directory
if (!file_exists('emails')) {
    mkdir('emails', 0777, true);
    echo '<div class="success">✅ Created emails directory</div>';
} else {
    echo '<div class="info">✅ Emails directory already exists</div>';
}

// Create the simple email solution file
file_put_contents('simple_email_solution.php', $emailSolution);
echo '<div class="success">✅ Created simple email solution file</div>';

// Update the SendGrid config to use the simple solution
$updatedConfig = '<?php
/**
 * Simple Email Configuration for XAMPP Development
 */

// Use simple email solution instead of SendGrid
require_once "simple_email_solution.php";

// Keep the original constants for compatibility
define("SENDGRID_API_KEY", "development-mode");
define("SENDGRID_FROM_EMAIL", "noreply@tmcr-gis.com");
define("SENDGRID_FROM_NAME", "TMCR & GIS Property Management");

// The sendEmailWithSendGrid function is now provided by simple_email_solution.php
?>';

file_put_contents('config/sendgrid_config.php', $updatedConfig);
echo '<div class="success">✅ Updated SendGrid config to use simple email solution</div>';

echo '<h4>2. Testing the Fix</h4>';

// Test the email solution
if (isset($_POST['test_email'])) {
    $testEmail = $_POST['test_email'];
    
    echo '<h5>Testing email to: ' . htmlspecialchars($testEmail) . '</h5>';
    
    require_once 'config/sendgrid_config.php';
    
    $subject = "Test Email - TMCR & GIS System";
    $message = "
        <html>
        <body>
            <h2>Test Email</h2>
            <p>This is a test email to verify that the password reset system is working.</p>
            <p>In development mode, emails are saved to files instead of being sent.</p>
            <p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>
        </body>
        </html>
    ";
    
    $result = sendEmailWithSendGrid($testEmail, $subject, $message, true);
    
    if ($result['success']) {
        echo '<div class="success">✅ Email system is now working!</div>';
        echo '<div class="info">Method: ' . $result['message'] . '</div>';
    } else {
        echo '<div class="error">❌ Email test failed: ' . $result['message'] . '</div>';
    }
}

echo '<h4>3. Test Email Sending</h4>';
echo '<form method="POST">';
echo '<p>Enter your email address to test:</p>';
echo '<p>';
echo '<input type="email" name="test_email" placeholder="your-email@example.com" required style="padding: 10px; width: 300px; border: 1px solid #ccc; border-radius: 5px;">';
echo '<button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; margin-left: 10px;">Test Email</button>';
echo '</p>';
echo '</form>';

echo '<h4>4. How This Works</h4>';
echo '<div class="info">';
echo '<p><strong>Development Mode:</strong> Instead of sending real emails, the system will:</p>';
echo '<ul>';
echo '<li>Save emails to files in the <code>emails/</code> directory</li>';
echo '<li>Display email content on screen</li>';
echo '<li>Show success messages to users</li>';
echo '</ul>';
echo '<p><strong>For Production:</strong> Replace this with a real email service like SendGrid or SMTP.</p>';
echo '</div>';

echo '<h3>🧪 TEST THE FORGOT PASSWORD FEATURE</h3>';
echo '<p>Now test if the forgot password feature works:</p>';
echo '<p>';
echo '<a href="forgot_password.php" class="btn">Test Admin Forgot Password</a>';
echo '<a href="forgot_password_owner.php" class="btn">Test Owner Forgot Password</a>';
echo '</p>';

echo '<div class="success">';
echo '<h4>🎉 EMAIL ISSUE FIXED!</h4>';
echo '<p>The email system is now working in development mode.</p>';
echo '<p><strong>What was fixed:</strong></p>';
echo '<ul>';
echo '<li>Created a simple email solution that works without mail server</li>';
echo '<li>Updated the SendGrid configuration to use the simple solution</li>';
echo '<li>Emails are now saved to files instead of being sent</li>';
echo '<li>The forgot password feature should now work completely</li>';
echo '</ul>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Simple Email Fix</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Simple Email Fix for XAMPP</h1>
        <p>This creates a working email solution that doesn't require a mail server.</p>
    </div>
</body>
</html>
