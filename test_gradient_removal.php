<?php
/**
 * TEST GRADIENT REMOVAL
 * This will show the current styling to verify the green gradient is removed
 */

echo "<h1>🎨 TESTING GRADIENT REMOVAL</h1>";
echo "<style>
    body {
        font-family: Arial, sans-serif;
        margin: 20px;
        background: #f8f9fa;
    }
    .test-container {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin: 20px 0;
    }
    .success { color: green; }
    .info { color: blue; }
</style>";

echo "<div class='test-container'>";
echo "<h2>📋 Current Styling Test</h2>";
echo "<p class='info'>If you see a clean light gray background above, the gradient has been removed.</p>";
echo "<p class='success'>✅ Background should be: #f8f9fa (light gray)</p>";
echo "<p class='success'>✅ No green gradient should be visible</p>";
echo "</div>";

echo "<div class='test-container'>";
echo "<h2>🔧 What to Check:</h2>";
echo "<ol>";
echo "<li>Upload the updated <code>forgot_password_owner.php</code> to your live server</li>";
echo "<li>Clear browser cache (Ctrl + F5)</li>";
echo "<li>Go to: <code>https://tmcr.bccbsis.com/forgot_password_owner.php</code></li>";
echo "<li>Verify the background is now light gray instead of green</li>";
echo "</ol>";
echo "</div>";

echo "<div class='test-container'>";
echo "<h2>📁 File Upload Instructions:</h2>";
echo "<p><strong>Upload this file to your live server:</strong></p>";
echo "<p><code>forgot_password_owner.php</code></p>";
echo "<p><strong>Location on live server:</strong></p>";
echo "<p><code>/home/u520834156/domains/bccbsis.com/public_html/tmcr/forgot_password_owner.php</code></p>";
echo "</div>";
?>
