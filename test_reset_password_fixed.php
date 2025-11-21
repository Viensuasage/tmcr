<?php
/**
 * Test Reset Password Fixed
 * This will test the fixed reset password page
 */

echo "<h2>🧪 TEST RESET PASSWORD FIXED</h2>";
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

echo '<h3>🧪 TESTING RESET PASSWORD FIXED</h3>';
echo '<div class="info">This will test the fixed reset password page that should now show the change password form instead of redirecting to login.</div>';

// Test with different tokens
$testTokens = [
    'test_token_123' => 'Test token (should work)',
    'test_password_reset' => 'Test password reset token',
    'real_token_example' => 'Real token example (might redirect)'
];

echo '<h4>Test Reset Password Page with Different Tokens:</h4>';
foreach ($testTokens as $token => $description) {
    echo '<div class="info">';
    echo '<p><strong>' . $description . ':</strong></p>';
    echo '<p>Token: <code>' . $token . '</code></p>';
    echo '<p><a href="reset_password_owner.php?token=' . $token . '" class="btn" target="_blank">Test with ' . $token . '</a></p>';
    echo '</div>';
}

echo '<h4>Test with Full URL:</h4>';
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$fullUrl = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=test_token_123';

echo '<div class="info">';
echo '<p><strong>Full URL:</strong> <code>' . $fullUrl . '</code></p>';
echo '<p><a href="' . $fullUrl . '" class="btn" target="_blank">Test Full URL</a></p>';
echo '</div>';

echo '<h4>What Should Happen:</h4>';
echo '<div class="success">';
echo '<p><strong>✅ Expected Result:</strong></p>';
echo '<ul>';
echo '<li>Reset password page should load</li>';
echo '<li>Should show "Reset Password" form</li>';
echo '<li>Should have "New Password" and "Confirm Password" fields</li>';
echo '<li>Should have "Reset Password" button</li>';
echo '<li>Should NOT redirect to login page</li>';
echo '</ul>';
echo '</div>';

echo '<h4>Generate a Real Reset Token:</h4>';
echo '<div class="info">';
echo '<p><strong>To get a working reset link:</strong></p>';
echo '<ol>';
echo '<li>Go to the forgot password page</li>';
echo '<li>Enter a Gmail address</li>';
echo '<li>Submit the form</li>';
echo '<li>Check your email for the reset link</li>';
echo '<li>Use the reset link from your email</li>';
echo '</ol>';
echo '</div>';

echo '<p><a href="forgot_password_owner.php" class="btn">Go to Forgot Password Page</a></p>';

echo '<div class="success">';
echo '<h4>🎉 RESET PASSWORD FIXED!</h4>';
echo '<p>The reset password page has been fixed to show the change password form instead of redirecting to login.</p>';
echo '<p><strong>Test the links above to verify the fix works.</strong></p>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Reset Password Fixed</title>
</head>
<body>
    <div class="container">
        <h1>🧪 Test Reset Password Fixed</h1>
        <p>This tests the fixed reset password page.</p>
    </div>
</body>
</html>
