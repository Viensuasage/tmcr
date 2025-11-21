<?php
/**
 * Test Complete Reset Password Flow
 * This will test the entire reset password flow
 */

echo "<h2>🔄 TEST COMPLETE RESET PASSWORD FLOW</h2>";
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

echo '<h3>🔄 TESTING COMPLETE RESET PASSWORD FLOW</h3>';
echo '<div class="info">This will test the entire reset password flow from start to finish.</div>';

// Test 1: Check if all required files exist
echo '<h4>Step 1: Check Required Files</h4>';
$requiredFiles = [
    'forgot_password_owner.php',
    'reset_password_owner.php',
    'db_connect.php',
    'config/sendgrid_config.php'
];

$allFilesExist = true;
foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo '<div class="success">✅ ' . $file . ' exists</div>';
    } else {
        echo '<div class="error">❌ ' . $file . ' does not exist</div>';
        $allFilesExist = false;
    }
}

if ($allFilesExist) {
    echo '<div class="success">✅ All required files exist</div>';
} else {
    echo '<div class="error">❌ Some required files are missing</div>';
}

// Test 2: Test reset link generation
echo '<h4>Step 2: Test Reset Link Generation</h4>';
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$testToken = 'test_token_' . time();
$resetLink = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=' . $testToken;

echo '<div class="info">';
echo '<p><strong>Generated Reset Link:</strong></p>';
echo '<p style="word-break: break-all; background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace;">' . htmlspecialchars($resetLink) . '</p>';
echo '</div>';

// Test 3: Test direct access to reset password page
echo '<h4>Step 3: Test Reset Password Page Access</h4>';
echo '<p>Test direct access to the reset password page:</p>';
echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Reset Password Page</a></p>';

// Test 4: Test the complete flow
echo '<h4>Step 4: Test Complete Flow</h4>';
echo '<div class="info">';
echo '<p><strong>Complete Reset Password Flow:</strong></p>';
echo '<ol>';
echo '<li>Go to forgot password page</li>';
echo '<li>Enter Gmail address</li>';
echo '<li>Check email for reset link</li>';
echo '<li>Click reset link</li>';
echo '<li>Set new password</li>';
echo '<li>Login with new password</li>';
echo '</ol>';
echo '</div>';

echo '<h4>Test the Forgot Password Page:</h4>';
echo '<p><a href="forgot_password_owner.php" class="btn">Go to Forgot Password</a></p>';

// Test 5: Show what the email would contain
echo '<h4>Step 5: Email Content Preview</h4>';
echo '<div class="info">';
echo '<p><strong>This is what the email would contain:</strong></p>';
echo '<div style="border: 1px solid #ccc; padding: 15px; background: #f8f9fa; border-radius: 5px; margin: 10px 0;">';
echo '<h5>Password Reset Request</h5>';
echo '<p>Hello Test User,</p>';
echo '<p>We received a request to reset your password for your Property Owner account in the TMCR & GIS Property Management System.</p>';
echo '<p>Click the button below to reset your password:</p>';
echo '<p style="text-align: center;">';
echo '<a href="' . $resetLink . '" style="display: inline-block; padding: 12px 30px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0;">Reset Password</a>';
echo '</p>';
echo '<p>Or copy and paste this link into your browser:</p>';
echo '<p style="word-break: break-all; color: #28a745;">' . $resetLink . '</p>';
echo '<p><strong>This link will expire in 1 hour.</strong></p>';
echo '</div>';
echo '</div>';

echo '<div class="success">';
echo '<h4>🎉 COMPLETE RESET PASSWORD FLOW TEST!</h4>';
echo '<p>The reset password system is ready to test.</p>';
echo '<p><strong>Next steps:</strong></p>';
echo '<ol>';
echo '<li>Go to the forgot password page</li>';
echo '<li>Enter a Gmail address</li>';
echo '<li>Check your email for the reset link</li>';
echo '<li>Click the reset link (it should include /capstone1/)</li>';
echo '<li>Set a new password</li>';
echo '<li>Login with the new password</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Complete Reset</title>
</head>
<body>
    <div class="container">
        <h1>🔄 Test Complete Reset</h1>
        <p>This tests the complete reset password flow.</p>
    </div>
</body>
</html>
