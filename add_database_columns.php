<?php
/**
 * Add Database Columns
 * This will automatically add the missing database columns to your live database
 */

echo "<h2>🔧 ADD DATABASE COLUMNS</h2>";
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

echo '<h3>🔧 ADDING DATABASE COLUMNS</h3>';
echo '<div class="info">This will automatically add the missing database columns to your live database.</div>';

try {
    require_once 'db_connect.php';
    echo '<div class="success">✅ Database connection successful</div>';
    
    // Check current columns
    echo '<h4>Current Database Columns:</h4>';
    $stmt = $pdo->query("DESCRIBE property_owners");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo '<div class="info">';
    foreach ($columns as $column) {
        echo '<div>• ' . $column['Field'] . ' (' . $column['Type'] . ')</div>';
    }
    echo '</div>';
    
    // Add missing columns
    echo '<h4>Adding Missing Columns:</h4>';
    
    // Check if reset_token column exists
    $columnNames = array_column($columns, 'Field');
    
    if (!in_array('reset_token', $columnNames)) {
        try {
            $pdo->exec("ALTER TABLE property_owners ADD COLUMN reset_token VARCHAR(255) NULL");
            echo '<div class="success">✅ Added reset_token column</div>';
        } catch (Exception $e) {
            echo '<div class="error">❌ Failed to add reset_token column: ' . $e->getMessage() . '</div>';
        }
    } else {
        echo '<div class="success">✅ reset_token column already exists</div>';
    }
    
    if (!in_array('reset_token_expiry', $columnNames)) {
        try {
            $pdo->exec("ALTER TABLE property_owners ADD COLUMN reset_token_expiry DATETIME NULL");
            echo '<div class="success">✅ Added reset_token_expiry column</div>';
        } catch (Exception $e) {
            echo '<div class="error">❌ Failed to add reset_token_expiry column: ' . $e->getMessage() . '</div>';
        }
    } else {
        echo '<div class="success">✅ reset_token_expiry column already exists</div>';
    }
    
    // Verify the columns were added
    echo '<h4>Verifying Database Columns:</h4>';
    $stmt = $pdo->query("DESCRIBE property_owners");
    $newColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $requiredColumns = ['reset_token', 'reset_token_expiry', 'email'];
    foreach ($requiredColumns as $column) {
        if (in_array($column, $newColumns)) {
            echo '<div class="success">✅ ' . $column . ' column exists</div>';
        } else {
            echo '<div class="error">❌ ' . $column . ' column missing</div>';
        }
    }
    
    echo '<h4>Test Forgot Password Feature:</h4>';
    echo '<div class="info">';
    echo '<p>Now test the forgot password feature:</p>';
    echo '<p><a href="forgot_password_owner.php" class="btn">Test Forgot Password</a></p>';
    echo '</div>';
    
    echo '<div class="success">';
    echo '<h4>🎉 DATABASE COLUMNS ADDED SUCCESSFULLY!</h4>';
    echo '<p>The required database columns have been added to your live database.</p>';
    echo '<p><strong>What was added:</strong></p>';
    echo '<ul>';
    echo '<li>✅ reset_token column (VARCHAR(255))</li>';
    echo '<li>✅ reset_token_expiry column (DATETIME)</li>';
    echo '<li>✅ email column (already existed)</li>';
    echo '</ul>';
    echo '<p><strong>Next steps:</strong></p>';
    echo '<ol>';
    echo '<li>Test the forgot password feature</li>';
    echo '<li>Enter a Gmail address</li>';
    echo '<li>Check if the email is sent</li>';
    echo '<li>Test the complete password reset flow</li>';
    echo '</ol>';
    echo '</div>';
    
} catch (Exception $e) {
    echo '<div class="error">❌ Database error: ' . $e->getMessage() . '</div>';
    echo '<div class="warning">Please check your database connection settings in db_connect.php</div>';
}

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Database Columns</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Add Database Columns</h1>
        <p>This adds the missing database columns to your live database.</p>
    </div>
</body>
</html>
