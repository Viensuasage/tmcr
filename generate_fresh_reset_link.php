<?php
/**
 * Generate Fresh Reset Link
 * This will generate a fresh reset link with the correct URL
 */

echo "<h2>🔗 GENERATE FRESH RESET LINK</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
    .code { background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace; word-break: break-all; }
</style>";

echo '<div class="container">';

echo '<h3>🔗 GENERATING FRESH RESET LINK</h3>';
echo '<div class="info">This will generate a fresh reset link with the correct URL path.</div>';

// Generate a fresh reset link
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$testToken = 'fresh_token_' . time();
$resetLink = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=' . $testToken;

echo '<h4>Fresh Reset Link Generated:</h4>';
echo '<div class="success">';
echo '<p><strong>Reset Link:</strong></p>';
echo '<div class="code">' . htmlspecialchars($resetLink) . '</div>';
echo '</div>';

echo '<h4>Test the Fresh Reset Link:</h4>';
echo '<p>Click the button below to test if the fresh reset link works:</p>';
echo '<p><a href="' . $resetLink . '" class="btn" target="_blank">Test Fresh Reset Link</a></p>';

echo '<h4>Alternative Test (Direct Access):</h4>';
echo '<p>Test direct access to the reset password page:</p>';
echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Direct Access</a></p>';

echo '<h4>Generate a Real Reset Link:</h4>';
echo '<div class="info">';
echo '<p><strong>To get a real reset link:</strong></p>';
echo '<ol>';
echo '<li>Go to the forgot password page</li>';
echo '<li>Enter a Gmail address</li>';
echo '<li>Submit the form</li>';
echo '<li>Check your email for the reset link</li>';
echo '<li>Use the fresh reset link from your email</li>';
echo '</ol>';
echo '</div>';

echo '<p><a href="forgot_password_owner.php" class="btn">Go to Forgot Password Page</a></p>';

echo '<div class="warning">';
echo '<h4>⚠️ IMPORTANT NOTES:</h4>';
echo '<ul>';
echo '<li>Make sure you\'re using a FRESH reset link from the forgot password page</li>';
echo '<li>Don\'t use old reset links from previous emails</li>';
echo '<li>The reset link should include <code>/capstone1/</code> in the URL</li>';
echo '<li>If you see <code>/capstone1/capstone1/</code> in the URL, that\'s wrong</li>';
echo '</ul>';
echo '</div>';

echo '<div class="success">';
echo '<h4>🎉 FRESH RESET LINK GENERATED!</h4>';
echo '<p>Use the fresh reset link above to test the password reset feature.</p>';
echo '<p><strong>Next steps:</strong></p>';
echo '<ol>';
echo '<li>Test the fresh reset link above</li>';
echo '<li>If it works, generate a real reset link from the forgot password page</li>';
echo '<li>Use the real reset link from your email</li>';
echo '<li>Set a new password</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Generate Fresh Reset Link</title>
</head>
<body>
    <div class="container">
        <h1>🔗 Generate Fresh Reset Link</h1>
        <p>This generates a fresh reset link with the correct URL.</p>
    </div>
</body>
</html>
