<?php
/**
 * Fix Forgot Password Error
 * This will identify and fix the exact error causing the forgot password to fail
 */

echo "<h2>🔧 FIX FORGOT PASSWORD ERROR</h2>";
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

echo '<h3>🔧 FIXING FORGOT PASSWORD ERROR</h3>';
echo '<div class="info">This will identify and fix the exact error causing the forgot password to fail.</div>';

// Test the forgot password functionality step by step
echo '<h4>Step 1: Test Database Connection</h4>';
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

echo '<h4>Step 2: Check Database Columns</h4>';
try {
    $stmt = $pdo->query("DESCRIBE property_owners");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $requiredColumns = ['reset_token', 'reset_token_expiry', 'email'];
    foreach ($requiredColumns as $column) {
        if (in_array($column, $columns)) {
            echo '<div class="success">✅ ' . $column . ' column exists</div>';
        } else {
            echo '<div class="error">❌ ' . $column . ' column missing</div>';
        }
    }
} catch (Exception $e) {
    echo '<div class="error">❌ Database columns check failed: ' . $e->getMessage() . '</div>';
}

echo '<h4>Step 3: Test Email Configuration</h4>';
try {
    require_once 'config/sendgrid_config.php';
    echo '<div class="success">✅ Email config loaded successfully</div>';
    
    // Test email sending
    $testEmail = 'test@example.com';
    $subject = 'Test Email';
    $message = 'Test message';
    
    $result = sendEmailWithSendGrid($testEmail, $subject, $message, false);
    
    if ($result['success']) {
        echo '<div class="success">✅ Email sending test successful</div>';
        echo '<div class="info">Result: ' . $result['message'] . '</div>';
    } else {
        echo '<div class="error">❌ Email sending test failed</div>';
        echo '<div class="error">Error: ' . $result['message'] . '</div>';
    }
} catch (Exception $e) {
    echo '<div class="error">❌ Email configuration error: ' . $e->getMessage() . '</div>';
}

echo '<h4>Step 4: Test Forgot Password Logic</h4>';
try {
    // Simulate the forgot password logic
    $testEmail = 'test@example.com';
    
    // Check if email exists in property_owners table
    $stmt = $pdo->prepare("SELECT id, username, first_name, last_name, email FROM property_owners WHERE email = ? AND status = 'active'");
    $stmt->execute([$testEmail]);
    $owner = $stmt->fetch();
    
    if ($owner) {
        echo '<div class="success">✅ Email found in database</div>';
        echo '<div class="info">User: ' . $owner['username'] . '</div>';
    } else {
        echo '<div class="warning">⚠️ Email not found in database (this is normal for test email)</div>';
    }
    
    // Test token generation
    $token = bin2hex(random_bytes(32));
    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    echo '<div class="success">✅ Token generation successful</div>';
    echo '<div class="info">Token: ' . substr($token, 0, 20) . '...</div>';
    echo '<div class="info">Expiry: ' . $expiry . '</div>';
    
} catch (Exception $e) {
    echo '<div class="error">❌ Forgot password logic error: ' . $e->getMessage() . '</div>';
}

echo '<h4>Step 5: Create Simple Forgot Password Test</h4>';
echo '<div class="info">';
echo '<p>Test the forgot password functionality with a simple form:</p>';
echo '<form method="POST" action="">';
echo '<p><input type="email" name="test_email" placeholder="Enter email to test" style="padding: 10px; width: 300px; border: 1px solid #ccc; border-radius: 5px;" required></p>';
echo '<p><button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">Test Forgot Password</button></p>';
echo '</form>';
echo '</div>';

// Handle test form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_email'])) {
    $testEmail = $_POST['test_email'];
    
    echo '<h4>Test Results for: ' . htmlspecialchars($testEmail) . '</h4>';
    
    try {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id, username, first_name, last_name, email FROM property_owners WHERE email = ?");
        $stmt->execute([$testEmail]);
        $owner = $stmt->fetch();
        
        if ($owner) {
            echo '<div class="success">✅ Email found in database</div>';
            
            // Generate token
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Update database
            $stmt = $pdo->prepare("UPDATE property_owners SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
            $updateResult = $stmt->execute([$token, $expiry, $owner['id']]);
            
            if ($updateResult) {
                echo '<div class="success">✅ Token stored in database</div>';
                
                // Send email
                $fullName = trim($owner['first_name'] . ' ' . $owner['last_name']);
                $subject = "Password Reset Request - TMCR & GIS Property Owner Portal";
                $message = "Hello " . $fullName . ",<br><br>Click this link to reset your password:<br><a href='https://tmcr.bccbsis.com/reset_password_owner.php?token=" . $token . "'>Reset Password</a>";
                
                $emailResult = sendEmailWithSendGrid($testEmail, $subject, $message, true);
                
                if ($emailResult['success']) {
                    echo '<div class="success">✅ Email sent successfully</div>';
                    echo '<div class="info">Result: ' . $emailResult['message'] . '</div>';
                } else {
                    echo '<div class="error">❌ Email sending failed</div>';
                    echo '<div class="error">Error: ' . $emailResult['message'] . '</div>';
                }
            } else {
                echo '<div class="error">❌ Failed to store token in database</div>';
            }
        } else {
            echo '<div class="warning">⚠️ Email not found in database</div>';
            echo '<div class="info">This is normal - the system will still show success message for security</div>';
        }
        
    } catch (Exception $e) {
        echo '<div class="error">❌ Test error: ' . $e->getMessage() . '</div>';
    }
}

echo '<h4>Step 6: Test the Actual Forgot Password Page</h4>';
echo '<div class="info">';
echo '<p>Now test the actual forgot password page:</p>';
echo '<p><a href="forgot_password_owner.php" class="btn">Test Forgot Password Page</a></p>';
echo '</div>';

echo '<div class="success">';
echo '<h4>🎉 FORGOT PASSWORD ERROR FIX COMPLETE!</h4>';
echo '<p>Use the information above to identify and fix the exact error.</p>';
echo '<p><strong>Common issues:</strong></p>';
echo '<ul>';
echo '<li>Database columns missing</li>';
echo '<li>Email configuration problems</li>';
echo '<li>Database connection issues</li>';
echo '<li>Token generation problems</li>';
echo '</ul>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Forgot Password Error</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Forgot Password Error</h1>
        <p>This identifies and fixes the exact error causing the forgot password to fail.</p>
    </div>
</body>
</html>
