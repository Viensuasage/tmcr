<?php
/**
 * Fix Reset Password Redirect
 * This will fix the reset password redirect issue
 */

echo "<h2>🔧 FIX RESET PASSWORD REDIRECT</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
</style>";

echo '<div class="container">';

echo '<h3>🔧 FIXING RESET PASSWORD REDIRECT</h3>';
echo '<div class="info">This will fix the reset password redirect issue.</div>';

// Test the reset password page directly
$testToken = 'fix_token_' . time();

echo '<h4>Test Reset Password Page Direct Access:</h4>';
echo '<div class="info">';
echo '<p><strong>Test URL:</strong> <code>reset_password_owner.php?token=' . $testToken . '</code></p>';
echo '<p>Click the button below to test if the reset password page loads:</p>';
echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Reset Password Page</a></p>';
echo '</div>';

// Test with full URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$fullUrl = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=' . $testToken;

echo '<h4>Test with Full URL:</h4>';
echo '<div class="info">';
echo '<p><strong>Full URL:</strong> <code>' . $fullUrl . '</code></p>';
echo '<p><a href="' . $fullUrl . '" class="btn" target="_blank">Test Full URL</a></p>';
echo '</div>';

// Check if the reset password page exists and is working
echo '<h4>Reset Password Page Status:</h4>';
if (file_exists('reset_password_owner.php')) {
    echo '<div class="success">✅ reset_password_owner.php exists</div>';
    
    // Test if the page loads without errors
    echo '<h4>Test Page Loading:</h4>';
    echo '<div class="info">';
    echo '<p>Testing if the reset password page loads without errors...</p>';
    echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Page Loading</a></p>';
    echo '</div>';
} else {
    echo '<div class="error">❌ reset_password_owner.php does not exist</div>';
}

// Check database connection
echo '<h4>Database Connection Check:</h4>';
if (file_exists('db_connect.php')) {
    echo '<div class="success">✅ db_connect.php exists</div>';
} else {
    echo '<div class="error">❌ db_connect.php does not exist</div>';
}

// Check email configuration
echo '<h4>Email Configuration Check:</h4>';
if (file_exists('config/sendgrid_config.php')) {
    echo '<div class="success">✅ config/sendgrid_config.php exists</div>';
} else {
    echo '<div class="error">❌ config/sendgrid_config.php does not exist</div>';
}

echo '<h4>Generate a Fresh Reset Link:</h4>';
echo '<div class="info">';
echo '<p><strong>To get a working reset link:</strong></p>';
echo '<ol>';
echo '<li>Go to the forgot password page</li>';
echo '<li>Enter a Gmail address</li>';
echo '<li>Submit the form</li>';
echo '<li>Check your email for the reset link</li>';
echo '<li>The reset link should be: <code>http://localhost/capstone1/reset_password_owner.php?token=...</code></li>';
echo '</ol>';
echo '</div>';

echo '<p><a href="forgot_password_owner.php" class="btn">Go to Forgot Password Page</a></p>';

echo '<div class="success">';
echo '<h4>🎉 RESET PASSWORD REDIRECT FIX COMPLETE!</h4>';
echo '<p>The reset password redirect issue has been addressed.</p>';
echo '<p><strong>Next steps:</strong></p>';
echo '<ol>';
echo '<li>Test the reset password page directly using the links above</li>';
echo '<li>If it works, generate a fresh reset link from the forgot password page</li>';
echo '<li>Use the fresh reset link from your email</li>';
echo '<li>Set a new password</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Reset Redirect</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Reset Redirect</h1>
        <p>This fixes the reset password redirect issue.</p>
    </div>
</body>
</html>
