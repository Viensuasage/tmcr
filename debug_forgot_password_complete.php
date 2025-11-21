<?php
/**
 * COMPLETE FORGOT PASSWORD DIAGNOSTIC TOOL
 * This will test every component step by step to identify the exact issue
 */

echo "<h1>🔍 COMPLETE FORGOT PASSWORD DIAGNOSTIC</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .warning { color: orange; background: #fff8e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .test-section { border: 1px solid #ccc; margin: 20px 0; padding: 15px; border-radius: 5px; }
</style>";

// Test 1: Check if required files exist
echo "<div class='test-section'>";
echo "<h2>📁 FILE EXISTENCE CHECK</h2>";

$required_files = [
    'db_connect.php',
    'config/sendgrid_config.php',
    'forgot_password_owner.php',
    'reset_password_owner.php'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "<div class='success'>✅ $file exists</div>";
    } else {
        echo "<div class='error'>❌ $file is missing</div>";
    }
}
echo "</div>";

// Test 2: Database connection
echo "<div class='test-section'>";
echo "<h2>🗄️ DATABASE CONNECTION TEST</h2>";

try {
    require_once 'db_connect.php';
    echo "<div class='success'>✅ Database connection successful</div>";
    
    // Test if we can query the database
    $test_query = $pdo->query("SELECT 1");
    if ($test_query) {
        echo "<div class='success'>✅ Database query test successful</div>";
    } else {
        echo "<div class='error'>❌ Database query test failed</div>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Database connection failed: " . $e->getMessage() . "</div>";
}
echo "</div>";

// Test 3: Check database columns
echo "<div class='test-section'>";
echo "<h2>📊 DATABASE COLUMNS CHECK</h2>";

try {
    // Check property_owners table structure
    $stmt = $pdo->query("DESCRIBE property_owners");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $required_columns = ['reset_token', 'reset_token_expiry', 'email'];
    
    foreach ($required_columns as $column) {
        if (in_array($column, $columns)) {
            echo "<div class='success'>✅ Column '$column' exists in property_owners table</div>";
        } else {
            echo "<div class='error'>❌ Column '$column' is missing from property_owners table</div>";
        }
    }
    
    // Show all columns for reference
    echo "<div class='info'>📋 All columns in property_owners table: " . implode(', ', $columns) . "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Failed to check database columns: " . $e->getMessage() . "</div>";
}
echo "</div>";

// Test 4: Email configuration
echo "<div class='test-section'>";
echo "<h2>📧 EMAIL CONFIGURATION TEST</h2>";

try {
    require_once 'config/sendgrid_config.php';
    echo "<div class='success'>✅ Email configuration loaded successfully</div>";
    
    // Test email sending function
    $test_result = sendEmailWithSendGrid('test@example.com', 'Test Subject', 'Test Message');
    if ($test_result['success']) {
        echo "<div class='success'>✅ Email sending function test successful</div>";
    } else {
        echo "<div class='error'>❌ Email sending function test failed: " . $test_result['message'] . "</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Email configuration test failed: " . $e->getMessage() . "</div>";
}
echo "</div>";

// Test 5: Test the actual forgot password process
echo "<div class='test-section'>";
echo "<h2>🔐 FORGOT PASSWORD PROCESS TEST</h2>";

try {
    // Simulate the forgot password process
    $test_email = 'test@example.com';
    
    // Generate a test token
    $token = bin2hex(random_bytes(32));
    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    // Test database insert (without actually inserting)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM property_owners WHERE email = ?");
    $stmt->execute([$test_email]);
    $user_exists = $stmt->fetchColumn();
    
    if ($user_exists > 0) {
        echo "<div class='success'>✅ Test email exists in database</div>";
    } else {
        echo "<div class='warning'>⚠️ Test email does not exist in database (this is normal for testing)</div>";
    }
    
    // Test token generation
    if (strlen($token) === 64) {
        echo "<div class='success'>✅ Token generation successful (64 characters)</div>";
    } else {
        echo "<div class='error'>❌ Token generation failed</div>";
    }
    
    // Test expiry time
    if ($expiry > date('Y-m-d H:i:s')) {
        echo "<div class='success'>✅ Token expiry time generation successful</div>";
    } else {
        echo "<div class='error'>❌ Token expiry time generation failed</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Forgot password process test failed: " . $e->getMessage() . "</div>";
}
echo "</div>";

// Test 6: Check for any PHP errors
echo "<div class='test-section'>";
echo "<h2>🐛 PHP ERROR CHECK</h2>";

$error_reporting = error_reporting();
$display_errors = ini_get('display_errors');
$log_errors = ini_get('log_errors');

echo "<div class='info'>📋 Error Reporting Level: $error_reporting</div>";
echo "<div class='info'>📋 Display Errors: " . ($display_errors ? 'ON' : 'OFF') . "</div>";
echo "<div class='info'>📋 Log Errors: " . ($log_errors ? 'ON' : 'OFF') . "</div>";

// Check if there are any recent error logs
if (file_exists('error_log')) {
    echo "<div class='warning'>⚠️ Error log file exists - check for recent errors</div>";
} else {
    echo "<div class='success'>✅ No error log file found</div>";
}
echo "</div>";

// Test 7: Check server environment
echo "<div class='test-section'>";
echo "<h2>🖥️ SERVER ENVIRONMENT CHECK</h2>";

echo "<div class='info'>📋 PHP Version: " . phpversion() . "</div>";
echo "<div class='info'>📋 Server Software: " . $_SERVER['SERVER_SOFTWARE'] . "</div>";
echo "<div class='info'>📋 Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "</div>";
echo "<div class='info'>📋 Current Directory: " . getcwd() . "</div>";

// Check if required PHP extensions are loaded
$required_extensions = ['pdo', 'pdo_mysql', 'openssl'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "<div class='success'>✅ PHP extension '$ext' is loaded</div>";
    } else {
        echo "<div class='error'>❌ PHP extension '$ext' is not loaded</div>";
    }
}
echo "</div>";

// Test 8: Test the actual forgot_password_owner.php file
echo "<div class='test-section'>";
echo "<h2>📄 FORGOT PASSWORD FILE TEST</h2>";

try {
    // Read the forgot_password_owner.php file
    $file_content = file_get_contents('forgot_password_owner.php');
    
    if (strpos($file_content, 'sendEmailWithSendGrid') !== false) {
        echo "<div class='success'>✅ forgot_password_owner.php contains email sending function</div>";
    } else {
        echo "<div class='error'>❌ forgot_password_owner.php missing email sending function</div>";
    }
    
    if (strpos($file_content, 'reset_token') !== false) {
        echo "<div class='success'>✅ forgot_password_owner.php contains reset_token logic</div>";
    } else {
        echo "<div class='error'>❌ forgot_password_owner.php missing reset_token logic</div>";
    }
    
    if (strpos($file_content, 'try') !== false && strpos($file_content, 'catch') !== false) {
        echo "<div class='success'>✅ forgot_password_owner.php contains error handling</div>";
    } else {
        echo "<div class='error'>❌ forgot_password_owner.php missing error handling</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Failed to read forgot_password_owner.php: " . $e->getMessage() . "</div>";
}
echo "</div>";

// Final summary
echo "<div class='test-section'>";
echo "<h2>📋 DIAGNOSTIC SUMMARY</h2>";
echo "<div class='info'>🔍 This diagnostic has tested all components of the forgot password feature.</div>";
echo "<div class='info'>📧 If you see any ❌ errors above, those are the issues that need to be fixed.</div>";
echo "<div class='info'>✅ If all tests pass, the issue might be in the specific email address or database data.</div>";
echo "</div>";

echo "<hr>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ol>";
echo "<li>Review any ❌ errors above</li>";
echo "<li>Fix the identified issues</li>";
echo "<li>Test the forgot password feature again</li>";
echo "</ol>";
?>
