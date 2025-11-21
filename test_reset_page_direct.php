<?php
/**
 * Test Reset Password Page Direct Access
 * This will test if the reset password page loads correctly with a test token
 */

echo "<h2>🧪 TEST RESET PASSWORD PAGE DIRECT ACCESS</h2>";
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

echo '<h3>🧪 TESTING RESET PASSWORD PAGE DIRECT ACCESS</h3>';
echo '<div class="info">This will test if the reset password page loads correctly with a test token.</div>';

// Test token
$testToken = 'test_token_' . time();

echo '<h4>Test Direct Access to Reset Password Page:</h4>';
echo '<div class="info">';
echo '<p><strong>Test URL:</strong> <code>reset_password_owner.php?token=' . $testToken . '</code></p>';
echo '<p>Click the button below to test if the reset password page loads:</p>';
echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Reset Password Page</a></p>';
echo '</div>';

echo '<h4>Test with Different URL Formats:</h4>';

// Test 1: Direct access (should work)
echo '<div class="info">';
echo '<h5>Test 1: Direct Access (Should Work)</h5>';
echo '<p>URL: <code>reset_password_owner.php?token=' . $testToken . '</code></p>';
echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Direct Access</a></p>';
echo '</div>';

// Test 2: Full URL (should work)
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$fullUrl = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=' . $testToken;

echo '<div class="info">';
echo '<h5>Test 2: Full URL (Should Work)</h5>';
echo '<p>URL: <code>' . $fullUrl . '</code></p>';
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

echo '<h4>Current Directory Information:</h4>';
echo '<div class="info">';
echo '<p><strong>Current Directory:</strong> ' . getcwd() . '</p>';
echo '<p><strong>Current URL:</strong> ' . $_SERVER['REQUEST_URI'] . '</p>';
echo '<p><strong>Script Name:</strong> ' . $_SERVER['SCRIPT_NAME'] . '</p>';
echo '</div>';

echo '<div class="success">';
echo '<h4>🎉 RESET PASSWORD PAGE TEST COMPLETE!</h4>';
echo '<p>Use the tests above to verify the reset password page loads correctly.</p>';
echo '<p><strong>If the page loads:</strong> The reset password feature is working</p>';
echo '<p><strong>If the page doesn\'t load:</strong> There\'s an issue with the reset password page</p>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Reset Page Direct</title>
</head>
<body>
    <div class="container">
        <h1>🧪 Test Reset Page Direct</h1>
        <p>This tests direct access to the reset password page.</p>
    </div>
</body>
</html>
