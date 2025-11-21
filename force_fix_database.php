<?php
/**
 * FORCE FIX - This will definitely add the missing columns
 * Run this script to fix the database structure
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔧 FORCE FIX DATABASE</h2>";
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

echo '<h3>🔧 FORCE FIXING DATABASE STRUCTURE</h3>';
echo '<div class="error">This will directly execute SQL commands to add the missing columns.</div>';

$successCount = 0;
$errorCount = 0;

// SQL commands to execute
$sqlCommands = [
    "ALTER TABLE `admin` ADD COLUMN `reset_token` VARCHAR(100) DEFAULT NULL",
    "ALTER TABLE `admin` ADD COLUMN `reset_token_expiry` DATETIME DEFAULT NULL", 
    "ALTER TABLE `admin` ADD COLUMN `email` VARCHAR(255) DEFAULT NULL",
    "UPDATE `admin` SET `email` = CONCAT(username, '@tmcr-gis.com') WHERE `email` IS NULL OR `email` = ''",
    "ALTER TABLE `admin` ADD INDEX `idx_reset_token` (`reset_token`)"
];

echo '<h4>Executing SQL Commands:</h4>';

foreach ($sqlCommands as $index => $sql) {
    try {
        echo '<div class="info">Command ' . ($index + 1) . ': ' . htmlspecialchars($sql) . '</div>';
        $pdo->exec($sql);
        echo '<div class="success">✅ Success</div>';
        $successCount++;
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false || 
            strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo '<div class="info">⚠️ Column already exists (this is OK)</div>';
            $successCount++;
        } else {
            echo '<div class="error">❌ Error: ' . $e->getMessage() . '</div>';
            $errorCount++;
        }
    }
}

// Check property_owners table
echo '<h4>Checking property_owners table...</h4>';
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'property_owners'");
    if ($stmt->rowCount() > 0) {
        echo '<div class="info">Property owners table exists, adding columns...</div>';
        
        $propertyOwnerCommands = [
            "ALTER TABLE `property_owners` ADD COLUMN `reset_token` VARCHAR(100) DEFAULT NULL",
            "ALTER TABLE `property_owners` ADD COLUMN `reset_token_expiry` DATETIME DEFAULT NULL",
            "ALTER TABLE `property_owners` ADD INDEX `idx_reset_token` (`reset_token`)"
        ];
        
        foreach ($propertyOwnerCommands as $sql) {
            try {
                $pdo->exec($sql);
                echo '<div class="success">✅ ' . htmlspecialchars($sql) . '</div>';
                $successCount++;
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate column name') !== false || 
                    strpos($e->getMessage(), 'Duplicate key name') !== false) {
                    echo '<div class="info">⚠️ Column already exists</div>';
                    $successCount++;
                } else {
                    echo '<div class="error">❌ Error: ' . $e->getMessage() . '</div>';
                    $errorCount++;
                }
            }
        }
    } else {
        echo '<div class="info">Property owners table does not exist (this is OK)</div>';
    }
} catch (PDOException $e) {
    echo '<div class="error">❌ Error checking property_owners: ' . $e->getMessage() . '</div>';
}

// Test the fix
echo '<h4>Testing the fix...</h4>';
try {
    // Test inserting a reset token
    $testToken = 'test_' . time();
    $testExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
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

// Show admin accounts
echo '<h4>Current admin accounts:</h4>';
try {
    $stmt = $pdo->query("SELECT id, username, email FROM admin");
    $admins = $stmt->fetchAll();
    
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr><th>ID</th><th>Username</th><th>Email</th></tr>';
    foreach ($admins as $admin) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($admin['id']) . '</td>';
        echo '<td>' . htmlspecialchars($admin['username']) . '</td>';
        echo '<td>' . htmlspecialchars($admin['email'] ?: 'NOT SET') . '</td>';
        echo '</tr>';
    }
    echo '</table>';
} catch (PDOException $e) {
    echo '<div class="error">❌ Error fetching admin accounts: ' . $e->getMessage() . '</div>';
}

// Summary
echo '<h3>📊 SUMMARY</h3>';
echo '<div class="info">';
echo '<p><strong>Successful operations:</strong> ' . $successCount . '</p>';
echo '<p><strong>Errors encountered:</strong> ' . $errorCount . '</p>';
echo '</div>';

if ($errorCount == 0) {
    echo '<div class="success">';
    echo '<h4>🎉 FIX COMPLETE!</h4>';
    echo '<p>The database structure has been fixed. The "An error occurred" message should now be resolved.</p>';
    echo '<p><strong>What was fixed:</strong></p>';
    echo '<ul>';
    echo '<li>Added reset_token column to admin table</li>';
    echo '<li>Added reset_token_expiry column to admin table</li>';
    echo '<li>Added email column to admin table</li>';
    echo '<li>Added email addresses to admin accounts</li>';
    echo '<li>Added database indexes</li>';
    echo '</ul>';
    echo '</div>';
} else {
    echo '<div class="error">';
    echo '<h4>⚠️ SOME ERRORS OCCURRED</h4>';
    echo '<p>Some operations failed. This might be due to database permissions or existing columns.</p>';
    echo '<p>Try running this script again, or manually run the SQL commands in phpMyAdmin.</p>';
    echo '</div>';
}

echo '<h3>🧪 TEST THE FIX</h3>';
echo '<p>Now test if the forgot password feature works:</p>';
echo '<p>';
echo '<a href="forgot_password.php" class="btn">Test Admin Forgot Password</a>';
echo '<a href="test_forgot_password_simple.php" class="btn">Run Test Again</a>';
echo '</p>';

echo '<div class="info">';
echo '<h4>📝 If you still get the "An error occurred" message:</h4>';
echo '<ol>';
echo '<li>Make sure you ran this script successfully</li>';
echo '<li>Check that all columns were added (see the table above)</li>';
echo '<li>Try clearing your browser cache</li>';
echo '<li>Check your server\'s PHP error logs</li>';
echo '</ol>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Force Fix Database</title>
</head>
<body>
    <div class="container">
        <h1>🔧 Force Fix Database</h1>
        <p>This script will force the database structure to be fixed by directly executing SQL commands.</p>
    </div>
</body>
</html>
