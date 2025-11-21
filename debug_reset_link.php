<?php
/**
 * Debug Reset Link Generation
 * This will show exactly what reset link is being generated
 */

echo "<h2>🔍 DEBUG RESET LINK GENERATION</h2>";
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

echo '<h3>🔍 DEBUGGING RESET LINK GENERATION</h3>';
echo '<div class="info">This will show exactly what reset link is being generated and help identify the issue.</div>';

// Show current server information
echo '<h4>Current Server Information:</h4>';
echo '<div class="info">';
echo '<ul>';
echo '<li><strong>HTTP_HOST:</strong> ' . $_SERVER['HTTP_HOST'] . '</li>';
echo '<li><strong>REQUEST_URI:</strong> ' . $_SERVER['REQUEST_URI'] . '</li>';
echo '<li><strong>SCRIPT_NAME:</strong> ' . $_SERVER['SCRIPT_NAME'] . '</li>';
echo '<li><strong>PHP_SELF:</strong> ' . $_SERVER['PHP_SELF'] . '</li>';
echo '<li><strong>SERVER_NAME:</strong> ' . $_SERVER['SERVER_NAME'] . '</li>';
echo '</ul>';
echo '</div>';

// Test the exact same code from forgot_password_owner.php
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$testToken = 'debug_token_12345';
$resetLink = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=' . $testToken;

echo '<h4>Generated Reset Link:</h4>';
echo '<div class="success">';
echo '<p><strong>Reset Link:</strong></p>';
echo '<div class="code">' . htmlspecialchars($resetLink) . '</div>';
echo '</div>';

// Test if the reset password page exists
echo '<h4>File Existence Check:</h4>';
$resetFile = 'reset_password_owner.php';
if (file_exists($resetFile)) {
    echo '<div class="success">✅ reset_password_owner.php exists</div>';
} else {
    echo '<div class="error">❌ reset_password_owner.php does not exist</div>';
}

// Test direct access to reset password page
echo '<h4>Direct Access Test:</h4>';
echo '<p>Test if the reset password page loads correctly:</p>';
echo '<p>';
echo '<a href="reset_password_owner.php?token=debug_token_12345" class="btn" target="_blank">Test Reset Password Page</a>';
echo '</p>';

// Show the actual email content that would be sent
echo '<h4>Email Content Preview:</h4>';
echo '<div class="info">';
echo '<p><strong>This is what the email would contain:</strong></p>';
echo '<div style="border: 1px solid #ccc; padding: 15px; background: #f8f9fa; border-radius: 5px;">';
echo '<p><strong>Subject:</strong> Password Reset Request - TMCR & GIS Property Owner Portal</p>';
echo '<p><strong>Reset Link:</strong></p>';
echo '<div class="code">' . htmlspecialchars($resetLink) . '</div>';
echo '<p><strong>Button Link:</strong> <a href="' . $resetLink . '" target="_blank">Reset Password</a></p>';
echo '</div>';
echo '</div>';

// Test the forgot password page
echo '<h4>Test Forgot Password Page:</h4>';
echo '<p>Go to the forgot password page to generate a real reset link:</p>';
echo '<p>';
echo '<a href="forgot_password_owner.php" class="btn">Go to Forgot Password</a>';
echo '</p>';

echo '<div class="warning">';
echo '<h4>⚠️ TROUBLESHOOTING STEPS:</h4>';
echo '<ol>';
echo '<li>Make sure you\'re accessing the page from <code>http://localhost/capstone1/</code></li>';
echo '<li>Check if <code>reset_password_owner.php</code> exists in the same folder</li>';
echo '<li>Generate a fresh reset link from the forgot password page</li>';
echo '<li>Make sure the reset link includes <code>/capstone1/</code> in the URL</li>';
echo '<li>Check your email for the actual reset link that was sent</li>';
echo '</ol>';
echo '</div>';

echo '<div class="success">';
echo '<h4>🎉 DEBUG COMPLETE!</h4>';
echo '<p>Use the information above to identify and fix the reset link issue.</p>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Debug Reset Link</title>
</head>
<body>
    <div class="container">
        <h1>🔍 Debug Reset Link</h1>
        <p>This helps debug the reset link generation issue.</p>
    </div>
</body>
</html>
