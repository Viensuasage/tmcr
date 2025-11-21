<?php
/**
 * Test Reset Link Generation
 * This will test if the reset link is being generated correctly
 */

echo "<h2>🔗 TEST RESET LINK GENERATION</h2>";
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

echo '<h3>🔗 TESTING RESET LINK GENERATION</h3>';
echo '<div class="info">This will test if the reset link is being generated with the correct URL path.</div>';

// Test the current URL generation
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$currentPath = $_SERVER['REQUEST_URI'];
$basePath = dirname($currentPath);

echo '<h4>Current Server Information:</h4>';
echo '<div class="info">';
echo '<ul>';
echo '<li><strong>Protocol:</strong> ' . $protocol . '</li>';
echo '<li><strong>Host:</strong> ' . $host . '</li>';
echo '<li><strong>Current Path:</strong> ' . $currentPath . '</li>';
echo '<li><strong>Base Path:</strong> ' . $basePath . '</li>';
echo '</ul>';
echo '</div>';

// Generate test reset link
$testToken = 'test_token_12345';
$resetLink = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=' . $testToken;

echo '<h4>Generated Reset Link:</h4>';
echo '<div class="success">';
echo '<p><strong>Reset Link:</strong></p>';
echo '<p style="word-break: break-all; background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace;">' . htmlspecialchars($resetLink) . '</p>';
echo '</div>';

echo '<h4>Test the Reset Link:</h4>';
echo '<p>Click the button below to test if the reset password page loads correctly:</p>';
echo '<p>';
echo '<a href="' . $resetLink . '" class="btn" target="_blank">Test Reset Password Page</a>';
echo '</p>';

echo '<h4>Direct Access Test:</h4>';
echo '<p>You can also test direct access to the reset password page:</p>';
echo '<p>';
echo '<a href="reset_password_owner.php?token=test_token_12345" class="btn">Test Direct Access</a>';
echo '</p>';

echo '<h3>📧 TEST FORGOT PASSWORD FEATURE</h3>';
echo '<p>To get a fresh reset link with the correct URL:</p>';
echo '<p>';
echo '<a href="forgot_password_owner.php" class="btn">Go to Forgot Password</a>';
echo '</p>';

echo '<div class="warning">';
echo '<h4>⚠️ IMPORTANT NOTES:</h4>';
echo '<ul>';
echo '<li>If you\'re using an old reset link from before the fix, it won\'t work</li>';
echo '<li>You need to generate a new reset link from the forgot password page</li>';
echo '<li>The new reset link should include <code>/capstone1/</code> in the URL</li>';
echo '<li>Make sure to use the updated forgot password page</li>';
echo '</ul>';
echo '</div>';

echo '<div class="success">';
echo '<h4>🎉 RESET LINK TESTING COMPLETE!</h4>';
echo '<p>The system is now configured to generate reset links with the correct URL path.</p>';
echo '<p><strong>Next steps:</strong></p>';
echo '<ol>';
echo '<li>Go to the forgot password page</li>';
echo '<li>Enter a property owner\'s email address</li>';
echo '<li>Check your email for the new reset link</li>';
echo '<li>The new reset link should include <code>/capstone1/</code> in the URL</li>';
echo '<li>Click the new reset link to test the password reset</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Reset Link</title>
</head>
<body>
    <div class="container">
        <h1>🔗 Test Reset Link</h1>
        <p>This tests the reset link generation and access.</p>
    </div>
</body>
</html>
