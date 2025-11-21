<?php
/**
 * TEST EYE ICON POSITIONING
 * This will show the current eye icon positioning
 */

echo "<h1>👁️ EYE ICON POSITION TEST</h1>";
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
    .input-group {
        position: relative;
        margin: 20px 0;
    }
    .input-group i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #7f8c8d;
        font-size: 16px;
    }
    .input-group .toggle-password {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #7f8c8d;
        font-size: 16px;
        cursor: pointer;
        z-index: 2;
    }
    .form-control {
        width: 100%;
        padding: 15px 50px 15px 45px;
        border: 2px solid #e1e8ed;
        border-radius: 12px;
        font-size: 16px;
        background: #f8f9fa;
    }
</style>";

echo "<div class='test-container'>";
echo "<h2>🔍 Eye Icon Position Test</h2>";
echo "<p>This shows where the eye icons should be positioned:</p>";

echo "<div class='input-group'>";
echo "<i class='fas fa-lock'></i>";
echo "<input type='password' class='form-control' placeholder='Test password field'>";
echo "<i class='fas fa-eye toggle-password'></i>";
echo "</div>";

echo "<p><strong>Expected positions:</strong></p>";
echo "<ul>";
echo "<li>🔒 Lock icon: LEFT side (15px from left)</li>";
echo "<li>👁️ Eye icon: RIGHT side (15px from right)</li>";
echo "</ul>";
echo "</div>";

echo "<div class='test-container'>";
echo "<h2>📋 Current Code Status:</h2>";
echo "<p><strong>CSS for eye icon:</strong></p>";
echo "<code>.toggle-password { right: 15px; }</code>";
echo "<br><br>";
echo "<p><strong>If you see the eye icon on the LEFT, it means:</strong></p>";
echo "<ol>";
echo "<li>The updated file hasn't been uploaded to live server</li>";
echo "<li>Browser cache needs to be cleared</li>";
echo "</ol>";
echo "</div>";

echo "<div class='test-container'>";
echo "<h2>🚀 Solution:</h2>";
echo "<p><strong>Upload the updated files to your live server:</strong></p>";
echo "<ul>";
echo "<li><code>reset_password_owner.php</code></li>";
echo "<li><code>forgot_password_owner.php</code></li>";
echo "</ul>";
echo "<p><strong>Then clear browser cache (Ctrl + F5)</strong></p>";
echo "</div>";
?>
