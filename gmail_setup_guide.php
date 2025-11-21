<?php
echo "<h2>🔧 Gmail Setup Guide - Fix Authentication Error</h2>";

echo "<div style='background: #fff3cd; padding: 20px; border: 1px solid #ffeaa7; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>⚠️ Current Problem</h3>";
echo "<p><strong>Error:</strong> 535-5.7.8 Username and Password not accepted</p>";
echo "<p><strong>Cause:</strong> Gmail requires App Passwords for SMTP (not your regular password)</p>";
echo "</div>";

echo "<div style='background: #e3f2fd; padding: 20px; border: 1px solid #bbdefb; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>📧 Step-by-Step Solution</h3>";

echo "<h4>Step 1: Enable 2-Factor Authentication</h4>";
echo "<ol>";
echo "<li>Go to <a href='https://myaccount.google.com/security' target='_blank' style='color: #1976d2;'>Google Account Security</a></li>";
echo "<li>Click <strong>'2-Step Verification'</strong></li>";
echo "<li>Turn it <strong>ON</strong> if not already enabled</li>";
echo "<li>Follow the setup process (you'll need your phone)</li>";
echo "</ol>";

echo "<h4>Step 2: Generate App Password</h4>";
echo "<ol>";
echo "<li>In the same Security page, look for <strong>'App passwords'</strong></li>";
echo "<li>Click <strong>'App passwords'</strong></li>";
echo "<li>Select <strong>'Mail'</strong> as the app</li>";
echo "<li>Click <strong>'Generate'</strong></li>";
echo "<li>Copy the <strong>16-character password</strong> (like: abcd efgh ijkl mnop)</li>";
echo "<li><strong>Important:</strong> Save this password - you won't see it again!</li>";
echo "</ol>";

echo "<h4>Step 3: Update Configuration</h4>";
echo "<p>Replace the password in your files:</p>";
echo "</div>";

echo "<div style='background: #f8f9fa; padding: 20px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>📝 Files to Update</h3>";

echo "<h4>1. Update email_config.json:</h4>";
echo "<pre style='background: #f5f5f5; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
echo '{
    "smtp_host": "smtp.gmail.com",
    "smtp_port": 587,
    "smtp_username": "tmcr_info@bccbsis.com",
    "smtp_password": "YOUR_16_CHARACTER_APP_PASSWORD_HERE",
    "from_email": "tmcr_info@bccbsis.com",
    "from_name": "Bago City Assessor Office",
    "enable_emails": true,
    "email_logging": true
}';
echo "</pre>";

echo "<h4>2. Update pending_registrations.php (line 20):</h4>";
echo "<pre style='background: #f5f5f5; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
echo "'smtp_password' => 'YOUR_16_CHARACTER_APP_PASSWORD_HERE', // Replace with App Password";
echo "</pre>";

echo "<h4>3. Test the Configuration:</h4>";
echo "<p>After updating, visit: <a href='test_gmail_working.php' style='color: #1976d2;'>test_gmail_working.php</a></p>";
echo "</div>";

echo "<div style='background: #d4edda; padding: 20px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>✅ What This Will Fix</h3>";
echo "<ul>";
echo "<li>❌ <strong>Before:</strong> 535-5.7.8 Username and Password not accepted</li>";
echo "<li>✅ <strong>After:</strong> Emails will be sent successfully to Gmail</li>";
echo "<li>✅ <strong>Result:</strong> Property registration emails will be delivered</li>";
echo "</ul>";
echo "</div>";

echo "<div style='background: #f8d7da; padding: 20px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>🚨 Important Notes</h3>";
echo "<ul>";
echo "<li><strong>App Password is different</strong> from your Gmail login password</li>";
echo "<li><strong>16 characters</strong> with spaces (like: abcd efgh ijkl mnop)</li>";
echo "<li><strong>No spaces</strong> when entering in code (abcd efgh ijkl mnop → abcdefghijklmnop)</li>";
echo "<li><strong>2-Factor Authentication must be ON</strong> to generate App Passwords</li>";
echo "</ul>";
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
    font-family: 'Courier New', monospace;
}
pre { 
    overflow-x: auto; 
    font-family: 'Courier New', monospace;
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
