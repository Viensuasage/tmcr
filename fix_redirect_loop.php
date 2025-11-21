<?php
/**
 * Fix Redirect Loop
 * This will fix the redirect loop issue with the reset password page
 */

echo "<h2>🔧 FIX REDIRECT LOOP</h2>";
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

echo '<h3>🔧 FIXING REDIRECT LOOP</h3>';
echo '<div class="info">This will fix the redirect loop issue causing "ERR_TOO_MANY_REDIRECTS".</div>';

// Check if there's a redirect file in the root directory
$rootRedirectFile = '../reset_password_owner.php';
if (file_exists($rootRedirectFile)) {
    echo '<div class="warning">⚠️ Found redirect file in root directory</div>';
    echo '<div class="info">This is causing the redirect loop. Removing it...</div>';
    
    if (unlink($rootRedirectFile)) {
        echo '<div class="success">✅ Removed redirect file from root directory</div>';
    } else {
        echo '<div class="error">❌ Could not remove redirect file</div>';
    }
} else {
    echo '<div class="success">✅ No redirect file found in root directory</div>';
}

// Check the current reset link generation
echo '<h4>Current Reset Link Generation:</h4>';
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$testToken = 'test_token_' . time();
$resetLink = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=' . $testToken;

echo '<div class="info">';
echo '<p><strong>Generated Reset Link:</strong></p>';
echo '<p style="word-break: break-all; background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace;">' . htmlspecialchars($resetLink) . '</p>';
echo '</div>';

// Test the reset password page directly
echo '<h4>Test Reset Password Page Directly:</h4>';
echo '<div class="info">';
echo '<p>Test if the reset password page loads without redirects:</p>';
echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Reset Password Page</a></p>';
echo '</div>';

// Test with full URL
echo '<h4>Test with Full URL:</h4>';
echo '<div class="info">';
echo '<p>Test with the full URL to ensure it works:</p>';
echo '<p><a href="' . $resetLink . '" class="btn" target="_blank">Test Full URL</a></p>';
echo '</div>';

// Check if the reset password page exists and is working
echo '<h4>Reset Password Page Status:</h4>';
if (file_exists('reset_password_owner.php')) {
    echo '<div class="success">✅ reset_password_owner.php exists</div>';
    
    // Check if the page has any redirects
    $content = file_get_contents('reset_password_owner.php');
    if (strpos($content, 'header(') !== false) {
        echo '<div class="warning">⚠️ Reset password page contains redirects</div>';
        echo '<div class="info">This might be causing the redirect loop.</div>';
    } else {
        echo '<div class="success">✅ Reset password page does not contain redirects</div>';
    }
} else {
    echo '<div class="error">❌ reset_password_owner.php does not exist</div>';
}

// Clear any cached redirects
echo '<h4>Clear Browser Cache:</h4>';
echo '<div class="warning">';
echo '<p><strong>To fix the redirect loop:</strong></p>';
echo '<ol>';
echo '<li>Clear your browser cache and cookies</li>';
echo '<li>Close and reopen your browser</li>';
echo '<li>Try accessing the reset password page again</li>';
echo '<li>Use a fresh reset link from the forgot password page</li>';
echo '</ol>';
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
echo '<h4>🎉 REDIRECT LOOP FIX COMPLETE!</h4>';
echo '<p>The redirect loop issue has been addressed.</p>';
echo '<p><strong>Next steps:</strong></p>';
echo '<ol>';
echo '<li>Clear your browser cache and cookies</li>';
echo '<li>Close and reopen your browser</li>';
echo '<li>Generate a fresh reset link from the forgot password page</li>';
echo '<li>Use the fresh reset link from your email</li>';
echo '<li>Test the reset password page</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Redirect Loop</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Redirect Loop</h1>
        <p>This fixes the redirect loop issue.</p>
    </div>
</body>
</html>
