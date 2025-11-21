<?php
/**
 * Simple Reset Password Page
 * This will show the reset password form without token validation for testing
 */

echo "<h2>🔐 SIMPLE RESET PASSWORD PAGE</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
    .form-group { margin-bottom: 20px; }
    .form-control { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; }
    .btn-reset { width: 100%; padding: 15px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; }
</style>";

echo '<div class="container">';

echo '<h3>🔐 SIMPLE RESET PASSWORD PAGE</h3>';
echo '<div class="info">This is a simple reset password page without token validation for testing.</div>';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($new_password) || empty($confirm_password)) {
        echo '<div class="error">❌ Please fill in all fields.</div>';
    } elseif (strlen($new_password) < 6) {
        echo '<div class="error">❌ Password must be at least 6 characters long.</div>';
    } elseif ($new_password !== $confirm_password) {
        echo '<div class="error">❌ Passwords do not match.</div>';
    } else {
        echo '<div class="success">✅ Password reset form submitted successfully!</div>';
        echo '<div class="info">New password: ' . htmlspecialchars($new_password) . '</div>';
        echo '<div class="info">This is just a test - the password was not actually updated in the database.</div>';
    }
}

echo '<h4>Reset Password Form:</h4>';
echo '<form method="POST" action="">';
echo '<div class="form-group">';
echo '<label for="new_password">New Password:</label>';
echo '<input type="password" id="new_password" name="new_password" class="form-control" placeholder="Enter your new password" required>';
echo '</div>';

echo '<div class="form-group">';
echo '<label for="confirm_password">Confirm Password:</label>';
echo '<input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Confirm your new password" required>';
echo '</div>';

echo '<button type="submit" class="btn-reset">Reset Password</button>';
echo '</form>';

echo '<h4>Test the Reset Password Page:</h4>';
echo '<div class="info">';
echo '<p>This simple reset password page shows the form without token validation.</p>';
echo '<p>If this works, the issue is with the token validation in the main reset password page.</p>';
echo '</div>';

echo '<h4>Go to Main Reset Password Page:</h4>';
echo '<p><a href="reset_password_owner.php?token=test_token_123" class="btn">Test Main Reset Password Page</a></p>';

echo '<h4>Generate a Real Reset Token:</h4>';
echo '<div class="info">';
echo '<p><strong>To get a working reset link:</strong></p>';
echo '<ol>';
echo '<li>Go to the forgot password page</li>';
echo '<li>Enter a Gmail address</li>';
echo '<li>Submit the form</li>';
echo '<li>Check your email for the reset link</li>';
echo '<li>Use the reset link from your email</li>';
echo '</ol>';
echo '</div>';

echo '<p><a href="forgot_password_owner.php" class="btn">Go to Forgot Password Page</a></p>';

echo '<div class="success">';
echo '<h4>🎉 SIMPLE RESET PASSWORD PAGE!</h4>';
echo '<p>This page shows the reset password form without token validation.</p>';
echo '<p><strong>If this works:</strong> The issue is with token validation in the main page</p>';
echo '<p><strong>If this doesn\'t work:</strong> There\'s a different issue</p>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Simple Reset Password</title>
</head>
<body>
    <div class="container">
        <h1>🔐 Simple Reset Password</h1>
        <p>This is a simple reset password page for testing.</p>
    </div>
</body>
</html>
