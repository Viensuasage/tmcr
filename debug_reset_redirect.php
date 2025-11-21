<?php
/**
 * Debug Reset Password Redirect
 * This will help identify why the reset password page is not redirecting properly
 */

echo "<h2>🔍 DEBUG RESET PASSWORD REDIRECT</h2>";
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

echo '<h3>🔍 DEBUGGING RESET PASSWORD REDIRECT</h3>';
echo '<div class="info">This will help identify why the reset password page is not redirecting properly.</div>';

// Check current server information
echo '<h4>Current Server Information:</h4>';
echo '<div class="info">';
echo '<ul>';
echo '<li><strong>HTTP_HOST:</strong> ' . $_SERVER['HTTP_HOST'] . '</li>';
echo '<li><strong>REQUEST_URI:</strong> ' . $_SERVER['REQUEST_URI'] . '</li>';
echo '<li><strong>SCRIPT_NAME:</strong> ' . $_SERVER['SCRIPT_NAME'] . '</li>';
echo '<li><strong>Current Directory:</strong> ' . getcwd() . '</li>';
echo '</ul>';
echo '</div>';

// Test different URL formats
$testToken = 'debug_token_' . time();
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];

echo '<h4>Test Different URL Formats:</h4>';

// Test 1: Direct access (should work)
echo '<div class="info">';
echo '<h5>Test 1: Direct Access (Should Work)</h5>';
echo '<p>URL: <code>reset_password_owner.php?token=' . $testToken . '</code></p>';
echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Direct Access</a></p>';
echo '</div>';

// Test 2: Full URL (should work)
$fullUrl = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=' . $testToken;
echo '<div class="info">';
echo '<h5>Test 2: Full URL (Should Work)</h5>';
echo '<p>URL: <code>' . $fullUrl . '</code></p>';
echo '<p><a href="' . $fullUrl . '" class="btn" target="_blank">Test Full URL</a></p>';
echo '</div>';

// Test 3: Without capstone1 (should fail)
$wrongUrl = $protocol . '://' . $host . '/reset_password_owner.php?token=' . $testToken;
echo '<div class="warning">';
echo '<h5>Test 3: Without /capstone1/ (Should Fail)</h5>';
echo '<p>URL: <code>' . $wrongUrl . '</code></p>';
echo '<p><a href="' . $wrongUrl . '" class="btn" target="_blank">Test Wrong URL</a></p>';
echo '<p><em>This should show a 404 error</em></p>';
echo '</div>';

// Check file existence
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

// Test the reset password page directly
echo '<h4>Test Reset Password Page Directly:</h4>';
echo '<div class="info">';
echo '<p>Test if the reset password page loads without any redirects:</p>';
echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Reset Password Page</a></p>';
echo '</div>';

// Show what the email link should look like
echo '<h4>Email Link Format:</h4>';
echo '<div class="info">';
echo '<p><strong>The reset link in the email should be:</strong></p>';
echo '<p><code>' . $fullUrl . '</code></p>';
echo '<p><strong>NOT:</strong></p>';
echo '<p><code>' . $wrongUrl . '</code></p>';
echo '</div>';

echo '<h4>Generate a Fresh Reset Link:</h4>';
echo '<div class="info">';
echo '<p><strong>To get a working reset link:</strong></p>';
echo '<ol>';
echo '<li>Go to the forgot password page</li>';
echo '<li>Enter a Gmail address</li>';
echo '<li>Submit the form</li>';
echo '<li>Check your email for the reset link</li>';
echo '<li>Make sure the link includes <code>/capstone1/</code></li>';
echo '</ol>';
echo '</div>';

echo '<p><a href="forgot_password_owner.php" class="btn">Go to Forgot Password Page</a></p>';

echo '<div class="success">';
echo '<h4>🎉 DEBUG COMPLETE!</h4>';
echo '<p>Use the information above to identify and fix the redirect issue.</p>';
echo '<p><strong>Common issues:</strong></p>';
echo '<ul>';
echo '<li>Reset link missing <code>/capstone1/</code> in the URL</li>';
echo '<li>Using old reset links from before the fix</li>';
echo '<li>Reset password page not loading due to database issues</li>';
echo '<li>Missing required files</li>';
echo '</ul>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Debug Reset Redirect</title>
</head>
<body>
    <div class="container">
        <h1>🔍 Debug Reset Redirect</h1>
        <p>This helps debug the reset password redirect issue.</p>
    </div>
</body>
</html>
