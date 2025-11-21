<?php
/**
 * Test Reset Password Final
 * This will test the reset password page directly
 */

echo "<h2>🧪 TEST RESET PASSWORD FINAL</h2>";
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

echo '<h3>🧪 TESTING RESET PASSWORD FINAL</h3>';
echo '<div class="info">This will test the reset password page directly without any redirects.</div>';

// Test token
$testToken = 'test_token_' . time();

echo '<h4>Test Direct Access to Reset Password Page:</h4>';
echo '<div class="info">';
echo '<p><strong>Test URL:</strong> <code>reset_password_owner.php?token=' . $testToken . '</code></p>';
echo '<p>Click the button below to test if the reset password page loads:</p>';
echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Reset Password Page</a></p>';
echo '</div>';

echo '<h4>Test with Full URL:</h4>';
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$fullUrl = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=' . $testToken;

echo '<div class="info">';
echo '<p><strong>Full URL:</strong> <code>' . $fullUrl . '</code></p>';
echo '<p><a href="' . $fullUrl . '" class="btn" target="_blank">Test Full URL</a></p>';
echo '</div>';

echo '<h4>File Existence Check:</h4>';
$files = [
    'reset_password_owner.php',
    'db_connect.php',
    'config/sendgrid_config.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo '<div class="success">✅ ' . $file . ' exists</div>';
    } else {
        echo '<div class="error">❌ ' . $file . ' does not exist</div>';
    }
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

echo '<div class="warning">';
echo '<h4>⚠️ IMPORTANT:</h4>';
echo '<p>The reset link should be:</p>';
echo '<p><code>http://localhost/capstone1/reset_password_owner.php?token=...</code></p>';
echo '<p><strong>NOT:</strong></p>';
echo '<p><code>http://localhost/capstone1/capstone1/reset_password_owner.php?token=...</code></p>';
echo '</div>';

echo '<div class="success">';
echo '<h4>🎉 RESET PASSWORD TEST COMPLETE!</h4>';
echo '<p>Use the tests above to verify the reset password page works.</p>';
echo '<p><strong>If the page loads:</strong> The reset password feature is working</p>';
echo '<p><strong>If the page doesn\'t load:</strong> Check the file paths and database connection</p>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Reset Final</title>
</head>
<body>
    <div class="container">
        <h1>🧪 Test Reset Final</h1>
        <p>This tests the reset password page directly.</p>
    </div>
</body>
</html>
