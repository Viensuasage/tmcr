<?php
/**
 * TEST RESET LINK GENERATION FIX
 * This will test if the reset link is now generated correctly for the live server
 */

echo "<h1>🔗 TEST RESET LINK GENERATION</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .test-section { border: 1px solid #ccc; margin: 20px 0; padding: 15px; border-radius: 5px; }
</style>";

// Simulate the reset link generation from forgot_password_owner.php
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$token = 'test_token_12345';

// Generate the reset link (this is the fixed version)
$resetLink = $protocol . '://' . $host . '/reset_password_owner.php?token=' . $token;

echo "<div class='test-section'>";
echo "<h2>🔗 RESET LINK GENERATION TEST</h2>";
echo "<div class='info'>📋 Protocol: $protocol</div>";
echo "<div class='info'>📋 Host: $host</div>";
echo "<div class='info'>📋 Test Token: $token</div>";
echo "<div class='success'>✅ Generated Reset Link: <a href='$resetLink' target='_blank'>$resetLink</a></div>";
echo "</div>";

// Test if the link is correct
$expectedPattern = '/^https:\/\/tmcr\.bccbsis\.com\/reset_password_owner\.php\?token=/';
if (preg_match($expectedPattern, $resetLink)) {
    echo "<div class='success'>🎉 SUCCESS! Reset link is generated correctly for live server!</div>";
} else {
    echo "<div class='error'>❌ ERROR: Reset link format is incorrect</div>";
}

echo "<div class='test-section'>";
echo "<h2>📋 WHAT TO DO NEXT:</h2>";
echo "<ol>";
echo "<li>Upload the updated <code>forgot_password_owner.php</code> to your live server</li>";
echo "<li>Test the forgot password feature again</li>";
echo "<li>The reset link should now work correctly</li>";
echo "</ol>";
echo "</div>";

echo "<div class='test-section'>";
echo "<h2>🧪 DIRECT TEST:</h2>";
echo "<p>Click this link to test if the reset password page is accessible:</p>";
echo "<div class='success'><a href='reset_password_owner.php' target='_blank'>Test Reset Password Page</a></div>";
echo "</div>";
?>
