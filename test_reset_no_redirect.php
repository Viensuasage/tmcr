<?php
/**
 * Test Reset Password No Redirect
 * This will test the reset password page without any redirects
 */

echo "<h2>🧪 TEST RESET PASSWORD NO REDIRECT</h2>";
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

echo '<h3>🧪 TESTING RESET PASSWORD NO REDIRECT</h3>';
echo '<div class="info">This will test the reset password page without any redirects to avoid the redirect loop.</div>';

// Test token
$testToken = 'test_token_' . time();

echo '<h4>Test Reset Password Page Directly:</h4>';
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

// Check if the reset password page exists
echo '<h4>Reset Password Page Status:</h4>';
if (file_exists('reset_password_owner.php')) {
    echo '<div class="success">✅ reset_password_owner.php exists</div>';
    
    // Check the file size
    $fileSize = filesize('reset_password_owner.php');
    echo '<div class="info">File size: ' . $fileSize . ' bytes</div>';
    
    // Check if the file contains redirects
    $content = file_get_contents('reset_password_owner.php');
    $redirectCount = substr_count($content, 'header(');
    echo '<div class="info">Number of redirects in file: ' . $redirectCount . '</div>';
    
    if ($redirectCount > 0) {
        echo '<div class="warning">⚠️ File contains redirects that might cause loops</div>';
    } else {
        echo '<div class="success">✅ File does not contain redirects</div>';
    }
} else {
    echo '<div class="error">❌ reset_password_owner.php does not exist</div>';
}

// Test database connection
echo '<h4>Database Connection Test:</h4>';
try {
    require_once 'db_connect.php';
    echo '<div class="success">✅ Database connection successful</div>';
    
    // Test a simple query
    $stmt = $pdo->query("SELECT 1");
    if ($stmt) {
        echo '<div class="success">✅ Database query successful</div>';
    } else {
        echo '<div class="error">❌ Database query failed</div>';
    }
} catch (Exception $e) {
    echo '<div class="error">❌ Database connection failed: ' . $e->getMessage() . '</div>';
}

echo '<h4>Generate a Fresh Reset Link:</h4>';
echo '<div class="info">';
echo '<p><strong>To get a working reset link:</strong></p>';
echo '<ol>';
echo '<li>Clear your browser cache and cookies</li>';
echo '<li>Close and reopen your browser</li>';
echo '<li>Go to the forgot password page</li>';
echo '<li>Enter a Gmail address</li>';
echo '<li>Submit the form</li>';
echo '<li>Check your email for the reset link</li>';
echo '<li>Use the fresh reset link from your email</li>';
echo '</ol>';
echo '</div>';

echo '<p><a href="forgot_password_owner.php" class="btn">Go to Forgot Password Page</a></p>';

echo '<div class="success">';
echo '<h4>🎉 RESET PASSWORD TEST COMPLETE!</h4>';
echo '<p>Use the tests above to verify the reset password page works without redirects.</p>';
echo '<p><strong>If the page loads:</strong> The reset password feature is working</p>';
echo '<p><strong>If you get redirect errors:</strong> Clear your browser cache and try again</p>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Reset No Redirect</title>
</head>
<body>
    <div class="container">
        <h1>🧪 Test Reset No Redirect</h1>
        <p>This tests the reset password page without redirects.</p>
    </div>
</body>
</html>
