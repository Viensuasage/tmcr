<?php
// File-based email system for testing (no SMTP required)
$to_email = $_POST['to_email'] ?? 'test@example.com';
$subject = 'Test Email from Bago City Assessor Office';
$message = '
<html>
<head>
    <title>Test Email</title>
</head>
<body>
    <h2>Test Email from Bago City Assessor Office</h2>
    <p>This is a test email to verify email functionality.</p>
    <p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>
    <p>If you receive this email, the email system is working!</p>
    <hr>
    <p><em>This email was sent from the Bago City Assessor Office system.</em></p>
</body>
</html>
';

if (isset($_POST['send_email'])) {
    // Create email directory if it doesn't exist
    $email_dir = 'emails';
    if (!is_dir($email_dir)) {
        mkdir($email_dir, 0755, true);
    }
    
    // Create email file
    $email_file = $email_dir . '/email_' . date('Y-m-d_H-i-s') . '.html';
    $email_content = "
    <div style='border: 1px solid #ddd; padding: 20px; margin: 10px; background: #f9f9f9;'>
        <h3>📧 Email Details</h3>
        <p><strong>To:</strong> $to_email</p>
        <p><strong>Subject:</strong> $subject</p>
        <p><strong>Sent:</strong> " . date('Y-m-d H:i:s') . "</p>
        <hr>
        $message
    </div>
    ";
    
    file_put_contents($email_file, $email_content);
    
    echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>
            <h3>✅ Email saved successfully!</h3>
            <p><strong>To:</strong> $to_email</p>
            <p><strong>Subject:</strong> $subject</p>
            <p><strong>File:</strong> $email_file</p>
            <p>This email was saved to the server instead of being sent via SMTP.</p>
          </div>";
}

// List existing emails
$email_dir = 'emails';
$emails = [];
if (is_dir($email_dir)) {
    $files = scandir($email_dir);
    foreach ($files as $file) {
        if (strpos($file, 'email_') === 0) {
            $emails[] = $file;
        }
    }
    rsort($emails); // Sort by newest first
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>File-Based Email Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f8f9fa; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .form-group { margin: 15px 0; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="email"] { width: 300px; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #007bff; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; margin-right: 10px; }
        button:hover { background: #0056b3; }
        .info { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .email-list { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .email-item { background: white; padding: 10px; margin: 5px 0; border-radius: 3px; border: 1px solid #ddd; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📧 File-Based Email Test</h1>
        
        <div class="info">
            <h3>📋 How This Works:</h3>
            <p>This system saves emails as HTML files instead of sending them via SMTP.</p>
            <p>This is useful for testing email functionality without configuring SMTP.</p>
        </div>
        
        <form method="POST">
            <div class="form-group">
                <label for="to_email">Test Email Address:</label>
                <input type="email" id="to_email" name="to_email" value="test@example.com" required>
            </div>
            
            <button type="submit" name="send_email">Save Test Email</button>
        </form>
        
        <?php if (!empty($emails)): ?>
        <div class="email-list">
            <h3>📁 Saved Emails (<?php echo count($emails); ?>):</h3>
            <?php foreach (array_slice($emails, 0, 5) as $email): ?>
                <div class="email-item">
                    <strong><?php echo $email; ?></strong>
                    <a href="emails/<?php echo $email; ?>" target="_blank" style="float: right; color: #007bff;">View</a>
                </div>
            <?php endforeach; ?>
            <?php if (count($emails) > 5): ?>
                <p><em>... and <?php echo count($emails) - 5; ?> more</em></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <div class="info">
            <h3>🔧 For Production Use:</h3>
            <p>To send real emails, you need to:</p>
            <ul>
                <li>Configure Gmail SMTP with App Password</li>
                <li>Use a different email service</li>
                <li>Set up a local mail server</li>
            </ul>
        </div>
    </div>
</body>
</html>
