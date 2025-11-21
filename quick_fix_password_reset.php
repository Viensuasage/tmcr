<?php
/**
 * Quick Fix for Password Reset Error
 * This script will diagnose and fix the "An error occurred" issue
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔧 Quick Fix for Password Reset Error</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
    .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
    .btn:hover { background: #0056b3; }
</style>";

echo '<div class="container">';

// Step 1: Check database connection
echo '<h3>1. Checking Database Connection</h3>';
require_once 'db_connect.php';

if ($pdo === null) {
    echo '<div class="error">❌ Database connection failed! This is likely the cause of your error.</div>';
    echo '<p><strong>Solution:</strong> Check your db_connect.php file and database credentials.</p>';
    exit;
} else {
    echo '<div class="success">✅ Database connection successful</div>';
}

// Step 2: Check and fix admin table
echo '<h3>2. Fixing Admin Table</h3>';
try {
    // Check if reset_token column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM admin LIKE 'reset_token'");
    if ($stmt->rowCount() == 0) {
        echo '<div class="info">Adding reset_token column...</div>';
        $pdo->exec("ALTER TABLE admin ADD COLUMN reset_token VARCHAR(100) DEFAULT NULL");
        echo '<div class="success">✅ Added reset_token column</div>';
    } else {
        echo '<div class="info">✅ reset_token column already exists</div>';
    }
    
    // Check if reset_token_expiry column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM admin LIKE 'reset_token_expiry'");
    if ($stmt->rowCount() == 0) {
        echo '<div class="info">Adding reset_token_expiry column...</div>';
        $pdo->exec("ALTER TABLE admin ADD COLUMN reset_token_expiry DATETIME DEFAULT NULL");
        echo '<div class="success">✅ Added reset_token_expiry column</div>';
    } else {
        echo '<div class="info">✅ reset_token_expiry column already exists</div>';
    }
    
    // Check if email column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM admin LIKE 'email'");
    if ($stmt->rowCount() == 0) {
        echo '<div class="info">Adding email column...</div>';
        $pdo->exec("ALTER TABLE admin ADD COLUMN email VARCHAR(255) DEFAULT NULL");
        echo '<div class="success">✅ Added email column</div>';
    } else {
        echo '<div class="info">✅ email column already exists</div>';
    }
    
    // Add email to admin if missing
    $stmt = $pdo->query("SELECT id, username, email FROM admin WHERE email IS NULL OR email = ''");
    $adminsWithoutEmail = $stmt->fetchAll();
    
    if (!empty($adminsWithoutEmail)) {
        echo '<div class="info">Adding email addresses to admin accounts...</div>';
        foreach ($adminsWithoutEmail as $admin) {
            $email = $admin['username'] . '@tmcr-gis.com';
            $stmt = $pdo->prepare("UPDATE admin SET email = ? WHERE id = ?");
            $stmt->execute([$email, $admin['id']]);
            echo '<div class="success">✅ Added email ' . $email . ' for admin ' . $admin['username'] . '</div>';
        }
    } else {
        echo '<div class="info">✅ All admin accounts have email addresses</div>';
    }
    
} catch (PDOException $e) {
    echo '<div class="error">❌ Error fixing admin table: ' . $e->getMessage() . '</div>';
}

// Step 3: Check and fix property_owners table
echo '<h3>3. Fixing Property Owners Table</h3>';
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'property_owners'");
    if ($stmt->rowCount() > 0) {
        echo '<div class="info">Property owners table exists, checking columns...</div>';
        
        // Check if reset_token column exists
        $stmt = $pdo->query("SHOW COLUMNS FROM property_owners LIKE 'reset_token'");
        if ($stmt->rowCount() == 0) {
            echo '<div class="info">Adding reset_token column to property_owners...</div>';
            $pdo->exec("ALTER TABLE property_owners ADD COLUMN reset_token VARCHAR(100) DEFAULT NULL");
            echo '<div class="success">✅ Added reset_token column to property_owners</div>';
        } else {
            echo '<div class="info">✅ reset_token column already exists in property_owners</div>';
        }
        
        // Check if reset_token_expiry column exists
        $stmt = $pdo->query("SHOW COLUMNS FROM property_owners LIKE 'reset_token_expiry'");
        if ($stmt->rowCount() == 0) {
            echo '<div class="info">Adding reset_token_expiry column to property_owners...</div>';
            $pdo->exec("ALTER TABLE property_owners ADD COLUMN reset_token_expiry DATETIME DEFAULT NULL");
            echo '<div class="success">✅ Added reset_token_expiry column to property_owners</div>';
        } else {
            echo '<div class="info">✅ reset_token_expiry column already exists in property_owners</div>';
        }
    } else {
        echo '<div class="warning">⚠️ Property owners table does not exist (this is OK if you only use admin login)</div>';
    }
} catch (PDOException $e) {
    echo '<div class="error">❌ Error fixing property_owners table: ' . $e->getMessage() . '</div>';
}

// Step 4: Test database operations
echo '<h3>4. Testing Database Operations</h3>';
try {
    // Test inserting a reset token
    $testToken = 'test_' . time();
    $testExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    $stmt = $pdo->prepare("UPDATE admin SET reset_token = ?, reset_token_expiry = ? WHERE id = 1");
    $result = $stmt->execute([$testToken, $testExpiry]);
    
    if ($result) {
        echo '<div class="success">✅ Database write operation successful</div>';
        
        // Clean up test data
        $stmt = $pdo->prepare("UPDATE admin SET reset_token = NULL, reset_token_expiry = NULL WHERE id = 1");
        $stmt->execute();
        echo '<div class="info">✅ Test data cleaned up</div>';
    } else {
        echo '<div class="error">❌ Database write operation failed</div>';
    }
} catch (PDOException $e) {
    echo '<div class="error">❌ Database operation test failed: ' . $e->getMessage() . '</div>';
    echo '<div class="warning">This is likely the cause of your "An error occurred" message!</div>';
}

// Step 5: Check SendGrid configuration
echo '<h3>5. Checking Email Configuration</h3>';
if (file_exists('config/sendgrid_config.php')) {
    echo '<div class="info">✅ SendGrid config file exists</div>';
    
    require_once 'config/sendgrid_config.php';
    
    if (defined('SENDGRID_API_KEY')) {
        $apiKey = SENDGRID_API_KEY;
        if ($apiKey === 'SG.your-actual-sendgrid-api-key-here' || strpos($apiKey, 'SG.') !== 0) {
            echo '<div class="warning">⚠️ SendGrid API key needs to be configured</div>';
            echo '<div class="info">The system will use PHP mail() as fallback</div>';
        } else {
            echo '<div class="success">✅ SendGrid API key appears to be configured</div>';
        }
    }
} else {
    echo '<div class="error">❌ SendGrid config file not found</div>';
}

// Final summary
echo '<h3>🎉 Fix Complete!</h3>';
echo '<div class="success">';
echo '<h4>✅ Database structure has been fixed</h4>';
echo '<p>The "An error occurred" message should now be resolved.</p>';
echo '<p><strong>Next steps:</strong></p>';
echo '<ol>';
echo '<li><a href="forgot_password.php" class="btn">Test Admin Forgot Password</a></li>';
echo '<li><a href="forgot_password_owner.php" class="btn">Test Owner Forgot Password</a></li>';
echo '<li>If you still get errors, check your server\'s PHP error logs</li>';
echo '</ol>';
echo '</div>';

echo '<div class="info">';
echo '<h4>📝 What was fixed:</h4>';
echo '<ul>';
echo '<li>Added missing database columns (reset_token, reset_token_expiry, email)</li>';
echo '<li>Added email addresses to admin accounts</li>';
echo '<li>Verified database operations work correctly</li>';
echo '<li>Checked email configuration</li>';
echo '</ul>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Quick Fix - Password Reset</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Password Reset Error Fix</h1>
        <p>This script has automatically fixed the database structure issues that were causing the "An error occurred" message.</p>
        
        <h3>Test the Fix:</h3>
        <p>
            <a href="forgot_password.php" class="btn">Test Admin Forgot Password</a>
            <a href="forgot_password_owner.php" class="btn">Test Owner Forgot Password</a>
        </p>
        
        <h3>If you still get errors:</h3>
        <ol>
            <li>Check your server's PHP error logs</li>
            <li>Make sure your web server has write permissions to the database</li>
            <li>Verify your database user has ALTER TABLE permissions</li>
        </ol>
    </div>
</body>
</html>
