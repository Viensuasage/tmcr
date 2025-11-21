<?php
/**
 * Debug script for Forgot Password feature
 * This will help identify the exact issue causing the error
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Forgot Password Debug Information</h2>";
echo "<pre>";

// Test 1: Check database connection
echo "=== DATABASE CONNECTION TEST ===\n";
require_once 'db_connect.php';

if ($pdo === null) {
    echo "❌ ERROR: Database connection failed!\n";
    echo "Check your db_connect.php configuration.\n\n";
    exit;
} else {
    echo "✅ Database connection successful\n\n";
}

// Test 2: Check if admin table exists and has required columns
echo "=== ADMIN TABLE STRUCTURE TEST ===\n";
try {
    $stmt = $pdo->query("DESCRIBE admin");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Admin table columns: " . implode(', ', $columns) . "\n";
    
    $requiredColumns = ['reset_token', 'reset_token_expiry', 'email'];
    $missingColumns = array_diff($requiredColumns, $columns);
    
    if (empty($missingColumns)) {
        echo "✅ Admin table has all required columns\n";
    } else {
        echo "❌ MISSING COLUMNS in admin table: " . implode(', ', $missingColumns) . "\n";
        echo "SOLUTION: Run the database migration file: add_password_reset_tokens.sql\n";
    }
} catch (PDOException $e) {
    echo "❌ ERROR checking admin table: " . $e->getMessage() . "\n";
}
echo "\n";

// Test 3: Check if property_owners table exists
echo "=== PROPERTY OWNERS TABLE TEST ===\n";
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'property_owners'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Property owners table exists\n";
        
        $stmt = $pdo->query("DESCRIBE property_owners");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "Property owners columns: " . implode(', ', $columns) . "\n";
        
        $requiredColumns = ['reset_token', 'reset_token_expiry'];
        $missingColumns = array_diff($requiredColumns, $columns);
        
        if (empty($missingColumns)) {
            echo "✅ Property owners table has all required columns\n";
        } else {
            echo "❌ MISSING COLUMNS in property_owners table: " . implode(', ', $missingColumns) . "\n";
        }
    } else {
        echo "⚠️  Property owners table does not exist (this is OK if you only use admin login)\n";
    }
} catch (PDOException $e) {
    echo "❌ ERROR checking property_owners table: " . $e->getMessage() . "\n";
}
echo "\n";

// Test 4: Check SendGrid configuration
echo "=== SENDGRID CONFIGURATION TEST ===\n";
if (file_exists('config/sendgrid_config.php')) {
    echo "✅ SendGrid config file exists\n";
    
    require_once 'config/sendgrid_config.php';
    
    if (defined('SENDGRID_API_KEY')) {
        $apiKey = SENDGRID_API_KEY;
        echo "API Key: " . substr($apiKey, 0, 10) . "...\n";
        
        if (strpos($apiKey, 'SG.') === 0 || strlen($apiKey) > 50) {
            echo "✅ API key appears to be valid\n";
        } else {
            echo "❌ API key appears to be invalid (should start with 'SG.' or be longer than 50 chars)\n";
            echo "CURRENT VALUE: " . $apiKey . "\n";
            echo "SOLUTION: Get a real SendGrid API key from https://sendgrid.com\n";
        }
    } else {
        echo "❌ SENDGRID_API_KEY constant not defined\n";
    }
    
    if (defined('SENDGRID_FROM_EMAIL')) {
        echo "From Email: " . SENDGRID_FROM_EMAIL . "\n";
    }
} else {
    echo "❌ SendGrid config file not found: config/sendgrid_config.php\n";
}
echo "\n";

// Test 5: Check if admin has email addresses
echo "=== ADMIN EMAIL TEST ===\n";
try {
    $stmt = $pdo->query("SELECT id, username, email FROM admin");
    $admins = $stmt->fetchAll();
    
    echo "Admin accounts:\n";
    foreach ($admins as $admin) {
        echo "- ID: {$admin['id']}, Username: {$admin['username']}, Email: " . ($admin['email'] ?: 'NOT SET') . "\n";
    }
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM admin WHERE email IS NOT NULL AND email != ''");
    $count = $stmt->fetchColumn();
    
    if ($count > 0) {
        echo "✅ {$count} admin(s) have email addresses\n";
    } else {
        echo "❌ No admin accounts have email addresses set\n";
        echo "SOLUTION: Add email addresses to admin accounts:\n";
        echo "UPDATE admin SET email = 'admin@example.com' WHERE username = 'admin';\n";
    }
} catch (PDOException $e) {
    echo "❌ ERROR checking admin emails: " . $e->getMessage() . "\n";
}
echo "\n";

// Test 6: Test a simple database operation
echo "=== DATABASE OPERATION TEST ===\n";
try {
    // Try to insert a test token (we'll delete it immediately)
    $testToken = 'test_' . time();
    $testExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    $stmt = $pdo->prepare("UPDATE admin SET reset_token = ?, reset_token_expiry = ? WHERE id = 1");
    $result = $stmt->execute([$testToken, $testExpiry]);
    
    if ($result) {
        echo "✅ Database write operation successful\n";
        
        // Clean up test data
        $stmt = $pdo->prepare("UPDATE admin SET reset_token = NULL, reset_token_expiry = NULL WHERE id = 1");
        $stmt->execute();
        echo "✅ Test data cleaned up\n";
    } else {
        echo "❌ Database write operation failed\n";
    }
} catch (PDOException $e) {
    echo "❌ ERROR in database operation: " . $e->getMessage() . "\n";
    echo "This is likely the cause of your 'An error occurred' message!\n";
}
echo "\n";

// Test 7: Check if required files exist
echo "=== REQUIRED FILES TEST ===\n";
$requiredFiles = [
    'forgot_password.php',
    'reset_password.php', 
    'forgot_password_owner.php',
    'reset_password_owner.php',
    'config/sendgrid_config.php'
];

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "✅ {$file} exists\n";
    } else {
        echo "❌ {$file} missing\n";
    }
}
echo "\n";

echo "=== SUMMARY ===\n";
echo "If you see any ❌ errors above, those need to be fixed for the forgot password feature to work.\n";
echo "The most common issues are:\n";
echo "1. Database migration not run (missing columns)\n";
echo "2. SendGrid API key not configured properly\n";
echo "3. Admin accounts don't have email addresses\n";
echo "\n";
echo "Run this script again after fixing the issues to verify everything works.\n";

echo "</pre>";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Debug Forgot Password</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>Forgot Password Debug Results</h1>
    <p>This script checks all components needed for the forgot password feature.</p>
    
    <h3>Quick Fixes:</h3>
    <ol>
        <li><strong>Run Database Migration:</strong> Execute <code>add_password_reset_tokens.sql</code> in phpMyAdmin</li>
        <li><strong>Configure SendGrid:</strong> Update API key in <code>config/sendgrid_config.php</code></li>
        <li><strong>Add Admin Emails:</strong> Run SQL: <code>UPDATE admin SET email = 'admin@example.com' WHERE username = 'admin';</code></li>
    </ol>
    
    <p><a href="test_password_reset.php">Run Full System Test</a> | <a href="forgot_password.php">Test Forgot Password</a></p>
</body>
</html>
