<?php
/**
 * Fix Database Columns
 * This will add the required columns for password reset functionality
 */

echo "<h2>🔧 FIX DATABASE COLUMNS</h2>";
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

echo '<h3>🔧 FIXING DATABASE COLUMNS</h3>';
echo '<div class="info">This will add the required columns for password reset functionality.</div>';

try {
    require_once 'db_connect.php';
    echo '<div class="success">✅ Database connection successful</div>';
    
    // Check if property_owners table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'property_owners'");
    if ($stmt->rowCount() > 0) {
        echo '<div class="success">✅ property_owners table exists</div>';
        
        // Check current columns
        $stmt = $pdo->query("DESCRIBE property_owners");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo '<h4>Current Columns:</h4>';
        echo '<div class="info">';
        foreach ($columns as $column) {
            echo '<div>• ' . $column . '</div>';
        }
        echo '</div>';
        
        // Add missing columns
        $addedColumns = [];
        
        if (!in_array('reset_token', $columns)) {
            try {
                $pdo->exec("ALTER TABLE property_owners ADD COLUMN reset_token VARCHAR(255) NULL");
                echo '<div class="success">✅ Added reset_token column</div>';
                $addedColumns[] = 'reset_token';
            } catch (Exception $e) {
                echo '<div class="error">❌ Failed to add reset_token column: ' . $e->getMessage() . '</div>';
            }
        } else {
            echo '<div class="success">✅ reset_token column already exists</div>';
        }
        
        if (!in_array('reset_token_expiry', $columns)) {
            try {
                $pdo->exec("ALTER TABLE property_owners ADD COLUMN reset_token_expiry DATETIME NULL");
                echo '<div class="success">✅ Added reset_token_expiry column</div>';
                $addedColumns[] = 'reset_token_expiry';
            } catch (Exception $e) {
                echo '<div class="error">❌ Failed to add reset_token_expiry column: ' . $e->getMessage() . '</div>';
            }
        } else {
            echo '<div class="success">✅ reset_token_expiry column already exists</div>';
        }
        
        if (!in_array('email', $columns)) {
            try {
                $pdo->exec("ALTER TABLE property_owners ADD COLUMN email VARCHAR(255) NULL");
                echo '<div class="success">✅ Added email column</div>';
                $addedColumns[] = 'email';
            } catch (Exception $e) {
                echo '<div class="error">❌ Failed to add email column: ' . $e->getMessage() . '</div>';
            }
        } else {
            echo '<div class="success">✅ email column already exists</div>';
        }
        
        if (!empty($addedColumns)) {
            echo '<div class="success">✅ Added columns: ' . implode(', ', $addedColumns) . '</div>';
        }
        
        // Test the reset password page
        echo '<h4>Test Reset Password Page:</h4>';
        echo '<div class="info">';
        echo '<p>Now test the reset password page with a test token:</p>';
        echo '<p><a href="reset_password_owner.php?token=test_token_123" class="btn" target="_blank">Test Reset Password Page</a></p>';
        echo '</div>';
        
    } else {
        echo '<div class="error">❌ property_owners table does not exist</div>';
        echo '<div class="warning">You need to create the property_owners table first.</div>';
    }
    
} catch (Exception $e) {
    echo '<div class="error">❌ Database error: ' . $e->getMessage() . '</div>';
}

echo '<h4>Generate a Reset Token:</h4>';
echo '<div class="info">';
echo '<p><strong>To test the password reset:</strong></p>';
echo '<ol>';
echo '<li>Go to the forgot password page</li>';
echo '<li>Enter a Gmail address</li>';
echo '<li>Submit the form</li>';
echo '<li>Check your email for the reset link</li>';
echo '<li>Click the reset link to test the password reset page</li>';
echo '</ol>';
echo '</div>';

echo '<p><a href="forgot_password_owner.php" class="btn">Go to Forgot Password Page</a></p>';

echo '<div class="success">';
echo '<h4>🎉 DATABASE COLUMNS FIX COMPLETE!</h4>';
echo '<p>The database columns have been added for password reset functionality.</p>';
echo '<p><strong>Next steps:</strong></p>';
echo '<ol>';
echo '<li>Test the reset password page with a test token</li>';
echo '<li>Generate a real reset token from the forgot password page</li>';
echo '<li>Test the complete password reset flow</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Database Columns</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Database Columns</h1>
        <p>This fixes the database columns for password reset.</p>
    </div>
</body>
</html>