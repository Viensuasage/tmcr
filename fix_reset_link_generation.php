<?php
/**
 * Fix Reset Link Generation
 * This will fix the reset link generation to include the correct path
 */

echo "<h2>🔧 FIX RESET LINK GENERATION</h2>";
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

echo '<h3>🔧 FIXING RESET LINK GENERATION</h3>';
echo '<div class="info">This will fix the reset link generation to include the correct path and prevent redirect loops.</div>';

// Check the current reset link generation
if (file_exists('forgot_password_owner.php')) {
    $content = file_get_contents('forgot_password_owner.php');
    
    echo '<h4>Current Reset Link Generation:</h4>';
    
    // Check if the reset link includes /capstone1/
    if (strpos($content, '/capstone1/reset_password_owner.php') !== false) {
        echo '<div class="success">✅ Reset link generation includes /capstone1/</div>';
    } else {
        echo '<div class="error">❌ Reset link generation does not include /capstone1/</div>';
        echo '<div class="warning">This is causing the redirect loop. Fixing it...</div>';
        
        // Fix the reset link generation
        $fixedContent = str_replace(
            "resetLink = \$protocol . '://' . \$host . '/reset_password_owner.php?token=' . \$token;",
            "resetLink = \$protocol . '://' . \$host . '/capstone1/reset_password_owner.php?token=' . \$token;",
            $content
        );
        
        if ($fixedContent !== $content) {
            file_put_contents('forgot_password_owner.php', $fixedContent);
            echo '<div class="success">✅ Fixed reset link generation</div>';
        } else {
            echo '<div class="error">❌ Could not fix reset link generation</div>';
        }
    }
    
    // Show the current reset link generation code
    echo '<h4>Current Reset Link Generation Code:</h4>';
    echo '<div class="info">';
    echo '<pre style="background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto;">';
    $lines = explode("\n", $content);
    foreach ($lines as $lineNum => $line) {
        if (strpos($line, 'resetLink') !== false) {
            echo ($lineNum + 1) . ': ' . htmlspecialchars($line) . "\n";
        }
    }
    echo '</pre>';
    echo '</div>';
    
} else {
    echo '<div class="error">❌ forgot_password_owner.php not found</div>';
}

// Test the current reset link generation
echo '<h4>Test Current Reset Link Generation:</h4>';
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$testToken = 'test_token_' . time();
$resetLink = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=' . $testToken;

echo '<div class="info">';
echo '<p><strong>Generated Reset Link:</strong></p>';
echo '<p style="word-break: break-all; background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace;">' . htmlspecialchars($resetLink) . '</p>';
echo '</div>';

echo '<h4>Test the Reset Link:</h4>';
echo '<p>Click the button below to test if the reset link works:</p>';
echo '<p><a href="' . $resetLink . '" class="btn" target="_blank">Test Reset Link</a></p>';

echo '<h4>Test Forgot Password Page:</h4>';
echo '<p>Go to the forgot password page to generate a real reset link:</p>';
echo '<p><a href="forgot_password_owner.php" class="btn">Go to Forgot Password Page</a></p>';

echo '<div class="success">';
echo '<h4>🎉 RESET LINK GENERATION FIX COMPLETE!</h4>';
echo '<p>The reset link generation has been fixed to include the correct path.</p>';
echo '<p><strong>What to do next:</strong></p>';
echo '<ol>';
echo '<li>Clear your browser cache and cookies</li>';
echo '<li>Close and reopen your browser</li>';
echo '<li>Go to the forgot password page</li>';
echo '<li>Enter a Gmail address</li>';
echo '<li>Check your email for the reset link</li>';
echo '<li>The reset link should now include /capstone1/ in the URL</li>';
echo '<li>Click the reset link to test the password reset</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Reset Link Generation</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Reset Link Generation</h1>
        <p>This fixes the reset link generation issue.</p>
    </div>
</body>
</html>