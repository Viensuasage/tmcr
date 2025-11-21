<?php
// File-based email system - works when SMTP fails
echo "<h2>📁 File-Based Email System</h2>";
echo "<p>This system saves emails to files when SMTP doesn't work.</p>";

// Create emails directory if it doesn't exist
if (!file_exists('emails')) {
    mkdir('emails', 0755, true);
    echo "<div style='background: #d4edda; padding: 10px; border-radius: 3px; margin: 10px 0;'>";
    echo "✅ Created emails directory";
    echo "</div>";
}

// Function to save email to file
function saveEmailToFile($to_email, $subject, $message, $from_email = 'tmcr_info@bccbsis.com', $from_name = 'TMCR System') {
    $timestamp = date('Y-m-d H:i:s');
    $filename = 'emails/email_' . date('Y-m-d_H-i-s') . '_' . uniqid() . '.html';
    
    $email_content = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>$subject</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .header { background: #007bff; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; }
        .footer { background: #f8f9fa; padding: 15px; text-align: center; font-size: 12px; color: #6c757d; }
    </style>
</head>
<body>
    <div class='header'>
        <h1>TMCR Property Registration System</h1>
        <p>Email Notification</p>
    </div>
    <div class='content'>
        <h2>$subject</h2>
        $message
    </div>
    <div class='footer'>
        <p>This email was saved to file because SMTP is not available.</p>
        <p>Generated: $timestamp</p>
        <p>To: $to_email | From: $from_name &lt;$from_email&gt;</p>
    </div>
</body>
</html>
    ";
    
    if (file_put_contents($filename, $email_content)) {
        return [
            'success' => true,
            'filename' => $filename,
            'message' => 'Email saved to file successfully'
        ];
    } else {
        return [
            'success' => false,
            'message' => 'Failed to save email to file'
        ];
    }
}

// Test the file-based email system
$test_email = 'patriciovivien04@gmail.com';
$test_subject = 'Test Email - File-Based System';
$test_message = '
<p>This is a test email using the file-based system.</p>
<p><strong>Features:</strong></p>
<ul>
    <li>✅ Works without SMTP</li>
    <li>✅ Saves emails as HTML files</li>
    <li>✅ Includes all email content</li>
    <li>✅ Timestamped and organized</li>
</ul>
<p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>
';

$result = saveEmailToFile($test_email, $test_subject, $test_message);

if ($result['success']) {
    echo "<div style='background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>✅ File-Based Email Working!</h3>";
    echo "<p><strong>Email saved to:</strong> " . $result['filename'] . "</p>";
    echo "<p><strong>Status:</strong> " . $result['message'] . "</p>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>❌ File-Based Email Failed</h3>";
    echo "<p><strong>Error:</strong> " . $result['message'] . "</p>";
    echo "</div>";
}

// Show saved emails
echo "<h3>📧 Saved Emails</h3>";
$email_files = glob('emails/*.html');
if (count($email_files) > 0) {
    echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
    echo "<p><strong>Found " . count($email_files) . " saved emails:</strong></p>";
    echo "<ul>";
    foreach ($email_files as $file) {
        $filename = basename($file);
        $filesize = filesize($file);
        $filetime = date('Y-m-d H:i:s', filemtime($file));
        echo "<li><a href='$file' target='_blank' style='color: #1976d2;'>$filename</a> ($filesize bytes) - $filetime</li>";
    }
    echo "</ul>";
    echo "</div>";
} else {
    echo "<p>No saved emails found.</p>";
}

// Integration with pending_registrations.php
echo "<div style='background: #e3f2fd; padding: 20px; border: 1px solid #bbdefb; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>🔧 Integration with pending_registrations.php</h3>";
echo "<p>To use this file-based system in your main application:</p>";
echo "<ol>";
echo "<li>Add the <code>saveEmailToFile()</code> function to <code>pending_registrations.php</code></li>";
echo "<li>Modify the <code>sendEmail()</code> function to use file-based emails as fallback</li>";
echo "<li>Emails will be saved to the <code>emails/</code> folder</li>";
echo "<li>You can view them by opening the HTML files</li>";
echo "</ol>";
echo "</div>";

// Code for integration
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
echo "<h4>Code to add to pending_registrations.php:</h4>";
echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto;'>";
echo '// Add this function to pending_registrations.php
function saveEmailToFile($to_email, $subject, $message, $from_email = "tmcr_info@bccbsis.com", $from_name = "TMCR System") {
    $timestamp = date("Y-m-d H:i:s");
    $filename = "emails/email_" . date("Y-m-d_H-i-s") . "_" . uniqid() . ".html";
    
    $email_content = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset=\"UTF-8\">
        <title>$subject</title>
    </head>
    <body>
        <h2>$subject</h2>
        $message
        <p><strong>To:</strong> $to_email</p>
        <p><strong>From:</strong> $from_name &lt;$from_email&gt;</p>
        <p><strong>Time:</strong> $timestamp</p>
    </body>
    </html>
    ";
    
    if (!file_exists("emails")) {
        mkdir("emails", 0755, true);
    }
    
    return file_put_contents($filename, $email_content);
}

// Modify sendEmail function to use file-based as fallback
function sendEmail($to_email, $subject, $message, $registration_data = null) {
    // Try SMTP first
    if (class_exists("PHPMailer\\PHPMailer\\PHPMailer")) {
        try {
            return sendEmailWithPHPMailer($to_email, $subject, $message, $registration_data);
        } catch (Exception $e) {
            // If SMTP fails, save to file
            return saveEmailToFile($to_email, $subject, $message);
        }
    } else {
        // If PHPMailer not available, save to file
        return saveEmailToFile($to_email, $subject, $message);
    }
}';
echo "</pre>";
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
    font-family: "Courier New", monospace;
}
pre { 
    overflow-x: auto; 
    font-family: "Courier New", monospace;
    font-size: 14px;
}
a { 
    color: #1976d2; 
    text-decoration: none; 
}
a:hover { 
    text-decoration: underline; 
}
</style>
