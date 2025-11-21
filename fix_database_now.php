<?php
/**
 * Direct Database Fix for Password Reset
 * This will definitely add the missing columns
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔧 DIRECT DATABASE FIX</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
    .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
</style>";

echo '<div class="container">';

require_once 'db_connect.php';

if ($pdo === null) {
    echo '<div class="error">❌ Database connection failed!</div>';
    exit;
}

echo '<h3>🔍 DIAGNOSIS: Missing reset_token column</h3>';
echo '<div class="error">The error "Unknown column \'reset_token\' in \'field list\'" means the database columns are missing.</div>';

echo '<h3>🔧 FIXING DATABASE STRUCTURE</h3>';

// Fix 1: Add columns to admin table
echo '<h4>1. Adding columns to admin table...</h4>';

try {
    // Check current structure
    $stmt = $pdo->query("DESCRIBE admin");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo '<div class="info">Current admin columns: ' . implode(', ', $columns) . '</div>';
    
    // Add reset_token column
    if (!in_array('reset_token', $columns)) {
        echo '<div class="info">Adding reset_token column...</div>';
        $pdo->exec("ALTER TABLE admin ADD COLUMN reset_token VARCHAR(100) DEFAULT NULL");
        echo '<div class="success">✅ Added reset_token column</div>';
    } else {
        echo '<div class="info">✅ reset_token column already exists</div>';
    }
    
    // Add reset_token_expiry column
    if (!in_array('reset_token_expiry', $columns)) {
        echo '<div class="info">Adding reset_token_expiry column...</div>';
        $pdo->exec("ALTER TABLE admin ADD COLUMN reset_token_expiry DATETIME DEFAULT NULL");
        echo '<div class="success">✅ Added reset_token_expiry column</div>';
    } else {
        echo '<div class="info">✅ reset_token_expiry column already exists</div>';
    }
    
    // Add email column if missing
    if (!in_array('email', $columns)) {
        echo '<div class="info">Adding email column...</div>';
        $pdo->exec("ALTER TABLE admin ADD COLUMN email VARCHAR(255) DEFAULT NULL");
        echo '<div class="success">✅ Added email column</div>';
    } else {
        echo '<div class="info">✅ email column already exists</div>';
    }
    
} catch (PDOException $e) {
    echo '<div class="error">❌ Error adding columns to admin table: ' . $e->getMessage() . '</div>';
}

// Fix 2: Add columns to property_owners table if it exists
echo '<h4>2. Checking property_owners table...</h4>';

try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'property_owners'");
    if ($stmt->rowCount() > 0) {
        echo '<div class="info">Property owners table exists, adding columns...</div>';
        
        $stmt = $pdo->query("DESCRIBE property_owners");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!in_array('reset_token', $columns)) {
            $pdo->exec("ALTER TABLE property_owners ADD COLUMN reset_token VARCHAR(100) DEFAULT NULL");
            echo '<div class="success">✅ Added reset_token column to property_owners</div>';
        }
        
        if (!in_array('reset_token_expiry', $columns)) {
            $pdo->exec("ALTER TABLE property_owners ADD COLUMN reset_token_expiry DATETIME DEFAULT NULL");
            echo '<div class="success">✅ Added reset_token_expiry column to property_owners</div>';
        }
    } else {
        echo '<div class="info">Property owners table does not exist (this is OK)</div>';
    }
} catch (PDOException $e) {
    echo '<div class="error">❌ Error with property_owners table: ' . $e->getMessage() . '</div>';
}

// Fix 3: Add email addresses to admin accounts
echo '<h4>3. Adding email addresses to admin accounts...</h4>';

try {
    $stmt = $pdo->query("SELECT id, username, email FROM admin");
    $admins = $stmt->fetchAll();
    
    foreach ($admins as $admin) {
        if (empty($admin['email'])) {
            $email = $admin['username'] . '@tmcr-gis.com';
            $stmt = $pdo->prepare("UPDATE admin SET email = ? WHERE id = ?");
            $stmt->execute([$email, $admin['id']]);
            echo '<div class="success">✅ Added email ' . $email . ' for admin ' . $admin['username'] . '</div>';
        } else {
            echo '<div class="info">✅ Admin ' . $admin['username'] . ' already has email: ' . $admin['email'] . '</div>';
        }
    }
} catch (PDOException $e) {
    echo '<div class="error">❌ Error updating admin emails: ' . $e->getMessage() . '</div>';
}

// Fix 4: Test the fix
echo '<h4>4. Testing the fix...</h4>';

try {
    // Test inserting a reset token
    $testToken = 'test_' . time();
    $testExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    echo '<div class="info">Testing token storage...</div>';
    $stmt = $pdo->prepare("UPDATE admin SET reset_token = ?, reset_token_expiry = ? WHERE id = 1");
    $result = $stmt->execute([$testToken, $testExpiry]);
    
    if ($result) {
        echo '<div class="success">✅ Token storage test successful!</div>';
        
        // Verify token was stored
        $stmt = $pdo->prepare("SELECT reset_token, reset_token_expiry FROM admin WHERE id = 1");
        $stmt->execute();
        $stored = $stmt->fetch();
        
        if ($stored && $stored['reset_token'] === $testToken) {
            echo '<div class="success">✅ Token verification successful!</div>';
        } else {
            echo '<div class="error">❌ Token verification failed</div>';
        }
        
        // Clean up
        $stmt = $pdo->prepare("UPDATE admin SET reset_token = NULL, reset_token_expiry = NULL WHERE id = 1");
        $stmt->execute();
        echo '<div class="info">✅ Test data cleaned up</div>';
        
    } else {
        echo '<div class="error">❌ Token storage test failed</div>';
    }
    
} catch (PDOException $e) {
    echo '<div class="error">❌ Test failed: ' . $e->getMessage() . '</div>';
}

echo '<h3>🎉 FIX COMPLETE!</h3>';
echo '<div class="success">';
echo '<h4>✅ Database structure has been fixed</h4>';
echo '<p>The "Unknown column \'reset_token\'" error should now be resolved.</p>';
echo '<p><strong>What was fixed:</strong></p>';
echo '<ul>';
echo '<li>Added reset_token column to admin table</li>';
echo '<li>Added reset_token_expiry column to admin table</li>';
echo '<li>Added email column to admin table (if missing)</li>';
echo '<li>Added email addresses to admin accounts</li>';
echo '<li>Tested database operations</li>';
echo '</ul>';
echo '</div>';

echo '<h3>🧪 TEST THE FIX</h3>';
echo '<p>Now test if the forgot password feature works:</p>';
echo '<p>';
echo '<a href="test_forgot_password_simple.php" class="btn">Run Test Again</a>';
echo '<a href="forgot_password.php" class="btn">Test Admin Forgot Password</a>';
echo '<a href="forgot_password_owner.php" class="btn">Test Owner Forgot Password</a>';
echo '</p>';

echo '<div class="info">';
echo '<h4>📝 If you still get errors:</h4>';
echo '<ol>';
echo '<li>Make sure your database user has ALTER TABLE permissions</li>';
echo '<li>Check your server\'s PHP error logs</li>';
echo '<li>Verify the web server can write to the database</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Database - Password Reset</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Database Fix for Password Reset</h1>
        <p>This script directly adds the missing database columns that are causing the "Unknown column 'reset_token'" error.</p>
    </div>
</body>
</html>
