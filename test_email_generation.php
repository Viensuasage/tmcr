<?php
/**
 * Test Email Generation
 * This will test the exact same code that generates the reset link
 */

echo "<h2>📧 TEST EMAIL GENERATION</h2>";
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

echo '<h3>📧 TESTING EMAIL GENERATION</h3>';
echo '<div class="info">This will test the exact same code that generates the reset link in the forgot password page.</div>';

// Use the exact same code from forgot_password_owner.php
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$testToken = 'test_token_' . time();
$resetLink = $protocol . '://' . $host . '/capstone1/reset_password_owner.php?token=' . $testToken;

echo '<h4>Server Information:</h4>';
echo '<div class="info">';
echo '<ul>';
echo '<li><strong>Protocol:</strong> ' . $protocol . '</li>';
echo '<li><strong>Host:</strong> ' . $host . '</li>';
echo '<li><strong>Current URL:</strong> ' . $_SERVER['REQUEST_URI'] . '</li>';
echo '</ul>';
echo '</div>';

echo '<h4>Generated Reset Link:</h4>';
echo '<div class="success">';
echo '<p><strong>Reset Link:</strong></p>';
echo '<div class="code">' . htmlspecialchars($resetLink) . '</div>';
echo '</div>';

echo '<h4>Test the Reset Link:</h4>';
echo '<p>Click the button below to test if the reset link works:</p>';
echo '<p>';
echo '<a href="' . $resetLink . '" class="btn" target="_blank">Test Reset Link</a>';
echo '</p>';

echo '<h4>Alternative Test (Direct Access):</h4>';
echo '<p>Test direct access to the reset password page:</p>';
echo '<p>';
echo '<a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Direct Access</a>';
echo '</p>';

// Show what the email would contain
echo '<h4>Email Content Preview:</h4>';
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

echo '<h4>Debug Information:</h4>';
echo '<div class="warning">';
echo '<p><strong>If the reset link doesn\'t work, check:</strong></p>';
echo '<ul>';
echo '<li>Does the URL include <code>/capstone1/</code>?</li>';
echo '<li>Does <code>reset_password_owner.php</code> exist in the capstone1 folder?</li>';
echo '<li>Are you accessing from <code>http://localhost/capstone1/</code>?</li>';
echo '</ul>';
echo '</div>';

echo '<div class="success">';
echo '<h4>🎉 EMAIL GENERATION TEST COMPLETE!</h4>';
echo '<p>Use the information above to verify the reset link is working correctly.</p>';
echo '<p><strong>Next steps:</strong></p>';
echo '<ol>';
echo '<li>Test the reset link above</li>';
echo '<li>If it works, the issue is with the email generation</li>';
echo '<li>If it doesn\'t work, check the file paths</li>';
echo '<li>Generate a fresh reset link from the forgot password page</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Email Generation</title>
</head>
<body>
    <div class="container">
        <h1>📧 Test Email Generation</h1>
        <p>This tests the email generation code.</p>
    </div>
</body>
</html>
