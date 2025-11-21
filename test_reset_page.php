<?php
/**
 * Test Reset Password Page
 * This will test if the reset password page loads correctly
 */

echo "<h2>🧪 TEST RESET PASSWORD PAGE</h2>";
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

echo '<h3>🧪 TESTING RESET PASSWORD PAGE</h3>';
echo '<div class="info">This will test if the reset password page loads correctly with a test token.</div>';

// Test different URL formats
$testToken = 'test_token_12345';
$baseUrl = 'http://localhost/capstone1';

echo '<h4>Test Different URL Formats:</h4>';

// Test 1: Direct access (should work)
echo '<div class="info">';
echo '<h5>Test 1: Direct Access (Should Work)</h5>';
echo '<p>URL: <code>reset_password_owner.php?token=' . $testToken . '</code></p>';
echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Direct Access</a></p>';
echo '</div>';

// Test 2: Full URL (should work)
echo '<div class="info">';
echo '<h5>Test 2: Full URL (Should Work)</h5>';
echo '<p>URL: <code>' . $baseUrl . '/reset_password_owner.php?token=' . $testToken . '</code></p>';
echo '<p><a href="' . $baseUrl . '/reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Full URL</a></p>';
echo '</div>';

// Test 3: Without capstone1 (should fail)
echo '<div class="warning">';
echo '<h5>Test 3: Without /capstone1/ (Should Fail)</h5>';
echo '<p>URL: <code>http://localhost/reset_password_owner.php?token=' . $testToken . '</code></p>';
echo '<p><a href="http://localhost/reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Without /capstone1/</a></p>';
echo '<p><em>This should show a 404 error</em></p>';
echo '</div>';

echo '<h4>File Existence Check:</h4>';
$files = [
    'reset_password_owner.php',
    'forgot_password_owner.php',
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

echo '<h4>Test the Complete Flow:</h4>';
echo '<div class="info">';
echo '<p><strong>Step 1:</strong> Go to the forgot password page</p>';
echo '<p><a href="forgot_password_owner.php" class="btn">Go to Forgot Password</a></p>';
echo '<p><strong>Step 2:</strong> Enter a Gmail address and submit</p>';
echo '<p><strong>Step 3:</strong> Check your email for the reset link</p>';
echo '<p><strong>Step 4:</strong> Click the reset link (it should include /capstone1/)</p>';
echo '<p><strong>Step 5:</strong> Set a new password</p>';
echo '</div>';

echo '<div class="success">';
echo '<h4>🎉 RESET PASSWORD PAGE TESTING COMPLETE!</h4>';
echo '<p>Use the tests above to verify the reset password page is working correctly.</p>';
echo '<p><strong>If the direct access test works but the email link doesn\'t:</strong></p>';
echo '<ul>';
echo '<li>The issue is with the reset link generation in the email</li>';
echo '<li>Make sure you\'re using a fresh reset link from the forgot password page</li>';
echo '<li>Check that the email contains the correct URL with /capstone1/</li>';
echo '</ul>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Reset Page</title>
</head>
<body>
    <div class="container">
        <h1>🧪 Test Reset Page</h1>
        <p>This tests the reset password page functionality.</p>
    </div>
</body>
</html>
