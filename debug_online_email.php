<?php
/**
 * Debug Online Email
 * This will help debug why email sending is failing on the live server
 */

echo "<h2>🔍 DEBUG ONLINE EMAIL</h2>";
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

echo '<h3>🔍 DEBUGGING ONLINE EMAIL</h3>';
echo '<div class="info">This will help debug why email sending is failing on the live server.</div>';

// Check server information
echo '<h4>Server Information:</h4>';
echo '<div class="info">';
echo '<ul>';
echo '<li><strong>PHP Version:</strong> ' . phpversion() . '</li>';
echo '<li><strong>Server:</strong> ' . $_SERVER['SERVER_SOFTWARE'] . '</li>';
echo '<li><strong>Domain:</strong> ' . $_SERVER['HTTP_HOST'] . '</li>';
echo '<li><strong>Current URL:</strong> ' . $_SERVER['REQUEST_URI'] . '</li>';
echo '</ul>';
echo '</div>';

// Check if PHPMailer is available
echo '<h4>PHPMailer Check:</h4>';
if (file_exists('vendor/autoload.php')) {
    echo '<div class="success">✅ PHPMailer autoload file exists</div>';
    try {
        require_once 'vendor/autoload.php';
        echo '<div class="success">✅ PHPMailer loaded successfully</div>';
    } catch (Exception $e) {
        echo '<div class="error">❌ PHPMailer load failed: ' . $e->getMessage() . '</div>';
    }
} else {
    echo '<div class="error">❌ PHPMailer not found (vendor/autoload.php missing)</div>';
    echo '<div class="warning">You need to install PHPMailer on your live server</div>';
}

// Check email configuration
echo '<h4>Email Configuration Check:</h4>';
if (file_exists('config/sendgrid_config.php')) {
    echo '<div class="success">✅ Email config file exists</div>';
    
    // Test the email configuration
    try {
        require_once 'config/sendgrid_config.php';
        echo '<div class="success">✅ Email config loaded successfully</div>';
        
        // Test email sending
        echo '<h4>Test Email Sending:</h4>';
        $testEmail = 'test@example.com';
        $subject = 'Test Email from Live Server';
        $message = 'This is a test email from your live server.';
        
        $result = sendEmailWithSendGrid($testEmail, $subject, $message, false);
        
        if ($result['success']) {
            echo '<div class="success">✅ Email sending test successful</div>';
            echo '<div class="info">Result: ' . $result['message'] . '</div>';
        } else {
            echo '<div class="error">❌ Email sending test failed</div>';
            echo '<div class="error">Error: ' . $result['message'] . '</div>';
        }
        
    } catch (Exception $e) {
        echo '<div class="error">❌ Email config error: ' . $e->getMessage() . '</div>';
    }
} else {
    echo '<div class="error">❌ Email config file not found</div>';
}

// Check database connection
echo '<h4>Database Connection Check:</h4>';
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

// Check if required database columns exist
echo '<h4>Database Columns Check:</h4>';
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

echo '<h4>Common Issues and Solutions:</h4>';
echo '<div class="warning">';
echo '<p><strong>Common issues on live servers:</strong></p>';
echo '<ul>';
echo '<li>PHPMailer not installed</li>';
echo '<li>SMTP credentials incorrect</li>';
echo '<li>Email sending disabled by hosting provider</li>';
echo '<li>Database columns missing</li>';
echo '<li>File permissions issues</li>';
echo '</ul>';
echo '</div>';

echo '<h4>Solutions:</h4>';
echo '<div class="info">';
echo '<p><strong>To fix email sending on live server:</strong></p>';
echo '<ol>';
echo '<li>Install PHPMailer: <code>composer require phpmailer/phpmailer</code></li>';
echo '<li>Check SMTP settings in config/sendgrid_config.php</li>';
echo '<li>Verify Hostinger email credentials</li>';
echo '<li>Add required database columns</li>';
echo '<li>Check file permissions</li>';
echo '</ol>';
echo '</div>';

echo '<div class="success">';
echo '<h4>🎉 ONLINE EMAIL DEBUG COMPLETE!</h4>';
echo '<p>Use the information above to identify and fix the email sending issue on your live server.</p>';
echo '</div>';

echo '</div>';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Debug Online Email</title>
</head>
<body>
    <div class="container">
        <h1>🔍 Debug Online Email</h1>
        <p>This helps debug email sending issues on the live server.</p>
    </div>
</body>
</html>
