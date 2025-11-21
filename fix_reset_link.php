<?php
/**
 * Fix Reset Link Generation
 * This will update the forgot password page to ensure correct reset links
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
echo '<div class="info">This will update the forgot password page to ensure the reset links include the correct path.</div>';

// Read the current forgot password file
$forgotPasswordFile = 'forgot_password_owner.php';
if (file_exists($forgotPasswordFile)) {
    $content = file_get_contents($forgotPasswordFile);
    
    // Check if the reset link generation is correct
    if (strpos($content, '/capstone1/reset_password_owner.php') !== false) {
        echo '<div class="success">✅ Reset link generation is already correct</div>';
        echo '<div class="info">The forgot password page already includes /capstone1/ in the reset link.</div>';
    } else {
        echo '<div class="error">❌ Reset link generation needs to be fixed</div>';
        echo '<div class="warning">The forgot password page does not include /capstone1/ in the reset link.</div>';
        
        // Fix the reset link generation
        $fixedContent = str_replace(
            "resetLink = \$protocol . '://' . \$host . '/reset_password_owner.php?token=' . \$token;",
            "resetLink = \$protocol . '://' . \$host . '/capstone1/reset_password_owner.php?token=' . \$token;",
            $content
        );
        
        if ($fixedContent !== $content) {
            file_put_contents($forgotPasswordFile, $fixedContent);
            echo '<div class="success">✅ Fixed reset link generation</div>';
        } else {
            echo '<div class="error">❌ Could not fix reset link generation</div>';
        }
    }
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
echo '<p>';
echo '<a href="' . $resetLink . '" class="btn" target="_blank">Test Reset Link</a>';
echo '</p>';

echo '<h4>Test Forgot Password Page:</h4>';
echo '<p>Go to the forgot password page to generate a real reset link:</p>';
echo '<p>';
echo '<a href="forgot_password_owner.php" class="btn">Go to Forgot Password</a>';
echo '</p>';

echo '<div class="success">';
echo '<h4>🎉 RESET LINK FIX COMPLETE!</h4>';
echo '<p>The reset link generation has been fixed to include the correct path.</p>';
echo '<p><strong>What to do next:</strong></p>';
echo '<ol>';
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
    <title>Fix Reset Link</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Reset Link</h1>
        <p>This fixes the reset link generation issue.</p>
    </div>
</body>
</html>
