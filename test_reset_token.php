<?php
/**
 * Test Reset Token
 * This will test if the reset token is working properly
 */

echo "<h2>🔍 TEST RESET TOKEN</h2>";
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

echo '<h3>🔍 TESTING RESET TOKEN</h3>';
echo '<div class="info">This will test if the reset token is working properly and why it\'s redirecting to login.</div>';

// Test token
$testToken = 'test_token_' . time();

echo '<h4>Test Reset Password Page with Token:</h4>';
echo '<div class="info">';
echo '<p><strong>Test URL:</strong> <code>reset_password_owner.php?token=' . $testToken . '</code></p>';
echo '<p>Click the button below to test if the reset password page loads:</p>';
echo '<p><a href="reset_password_owner.php?token=' . $testToken . '" class="btn" target="_blank">Test Reset Password Page</a></p>';
echo '</div>';

// Check database connection
echo '<h4>Database Connection Test:</h4>';
try {
    require_once 'db_connect.php';
    echo '<div class="success">✅ Database connection successful</div>';
    
    // Check if property_owners table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'property_owners'");
    if ($stmt->rowCount() > 0) {
        echo '<div class="success">✅ property_owners table exists</div>';
        
        // Check if reset_token column exists
        $stmt = $pdo->query("DESCRIBE property_owners");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (in_array('reset_token', $columns)) {
            echo '<div class="success">✅ reset_token column exists</div>';
        } else {
            echo '<div class="error">❌ reset_token column does not exist</div>';
        }
        
        if (in_array('reset_token_expiry', $columns)) {
            echo '<div class="success">✅ reset_token_expiry column exists</div>';
        } else {
            echo '<div class="error">❌ reset_token_expiry column does not exist</div>';
        }
        
    } else {
        echo '<div class="error">❌ property_owners table does not exist</div>';
    }
    
} catch (Exception $e) {
    echo '<div class="error">❌ Database connection failed: ' . $e->getMessage() . '</div>';
}

// Test with a real token from database
echo '<h4>Test with Real Token:</h4>';
try {
    $stmt = $pdo->prepare("SELECT id, username, reset_token, reset_token_expiry FROM property_owners WHERE reset_token IS NOT NULL AND reset_token_expiry > NOW() LIMIT 1");
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo '<div class="success">✅ Found valid reset token in database</div>';
        echo '<div class="info">';
        echo '<p><strong>User ID:</strong> ' . $user['id'] . '</p>';
        echo '<p><strong>Username:</strong> ' . $user['username'] . '</p>';
        echo '<p><strong>Token:</strong> ' . substr($user['reset_token'], 0, 20) . '...</p>';
        echo '<p><strong>Expiry:</strong> ' . $user['reset_token_expiry'] . '</p>';
        echo '</div>';
        
        echo '<p><a href="reset_password_owner.php?token=' . $user['reset_token'] . '" class="btn" target="_blank">Test with Real Token</a></p>';
    } else {
        echo '<div class="warning">⚠️ No valid reset tokens found in database</div>';
        echo '<div class="info">You need to generate a reset token first by using the forgot password feature.</div>';
    }
    
} catch (Exception $e) {
    echo '<div class="error">❌ Error checking database: ' . $e->getMessage() . '</div>';
}

echo '<h4>Generate a Reset Token:</h4>';
echo '<div class="info">';
echo '<p><strong>To get a valid reset token:</strong></p>';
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
echo '<h4>🎉 RESET TOKEN TEST COMPLETE!</h4>';
echo '<p>Use the information above to identify why the reset token is not working.</p>';
echo '<p><strong>Common issues:</strong></p>';
echo '<ul>';
echo '<li>Database columns missing (reset_token, reset_token_expiry)</li>';
echo '<li>Token expired or invalid</li>';
echo '<li>Database connection issues</li>';
echo '<li>Using test token instead of real token</li>';
echo '</ul>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Reset Token</title>
</head>
<body>
    <div class="container">
        <h1>🔍 Test Reset Token</h1>
        <p>This tests the reset token functionality.</p>
    </div>
</body>
</html>
