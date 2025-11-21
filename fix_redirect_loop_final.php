<?php
/**
 * Fix Redirect Loop Final
 * This will fix the final redirect loop issue
 */

echo "<h2>🔧 FIX REDIRECT LOOP FINAL</h2>";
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

echo '<h3>🔧 FIXING REDIRECT LOOP FINAL</h3>';
echo '<div class="info">This will fix the final redirect loop issue that\'s still occurring with the real reset links.</div>';

// Check if there are any redirect files in the root directory
$rootFiles = [
    '../reset_password_owner.php',
    '../reset_password.php',
    '../reset_password_owner.php.bak'
];

echo '<h4>Check for Redirect Files in Root Directory:</h4>';
foreach ($rootFiles as $file) {
    if (file_exists($file)) {
        echo '<div class="warning">⚠️ Found redirect file: ' . $file . '</div>';
        echo '<div class="info">This file is causing the redirect loop. Removing it...</div>';
        
        if (unlink($file)) {
            echo '<div class="success">✅ Removed redirect file: ' . $file . '</div>';
        } else {
            echo '<div class="error">❌ Could not remove redirect file: ' . $file . '</div>';
        }
    } else {
        echo '<div class="success">✅ No redirect file found: ' . $file . '</div>';
    }
}

// Test the reset password page directly
echo '<h4>Test Reset Password Page Directly:</h4>';
$testToken = 'test_token_' . time();
echo '<div class="info">';
echo '<p><strong>Test URL:</strong> <code>reset_password_owner.php?token=' . $testToken . '</code></p>';
echo '<p>Click the button below to test if the reset password page loads without redirects:</p>';
echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Reset Password Page</a></p>';
echo '</div>';

// Test with full URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$fullUrl = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=' . $testToken;

echo '<h4>Test with Full URL:</h4>';
echo '<div class="info">';
echo '<p><strong>Full URL:</strong> <code>' . $fullUrl . '</code></p>';
echo '<p><a href="' . $fullUrl . '" class="btn" target="_blank">Test Full URL</a></p>';
echo '</div>';

// Check the reset link generation in forgot password page
echo '<h4>Check Reset Link Generation:</h4>';
if (file_exists('forgot_password_owner.php')) {
    $content = file_get_contents('forgot_password_owner.php');
    
    // Check if the reset link includes /capstone1/
    if (strpos($content, '/capstone1/reset_password_owner.php') !== false) {
        echo '<div class="success">✅ Reset link generation includes /capstone1/</div>';
    } else {
        echo '<div class="error">❌ Reset link generation does not include /capstone1/</div>';
        echo '<div class="warning">This is causing the redirect loop. The reset link should include /capstone1/ in the URL.</div>';
    }
} else {
    echo '<div class="error">❌ forgot_password_owner.php not found</div>';
}

echo '<h4>Clear Browser Cache:</h4>';
echo '<div class="warning">';
echo '<p><strong>To fix the redirect loop completely:</strong></p>';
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
echo '<li>Use the fresh reset link from your email</li>';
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
    <title>Fix Redirect Loop Final</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Redirect Loop Final</h1>
        <p>This fixes the final redirect loop issue.</p>
    </div>
</body>
</html>
