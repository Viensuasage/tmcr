<?php
/**
 * Password Reset Feature Test Script
 * This script helps verify that the password reset feature is properly configured
 */

require_once 'db_connect.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset Test - TMCR & GIS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2c3e50;
            border-bottom: 3px solid #007bff;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }
        h2 {
            color: #34495e;
            margin-top: 30px;
            font-size: 20px;
        }
        .test-section {
            background: #f8f9fa;
            border-left: 4px solid #007bff;
            padding: 15px;
            margin: 15px 0;
            border-radius: 4px;
        }
        .success {
            background: #d4edda;
            border-left-color: #28a745;
            color: #155724;
        }
        .error {
            background: #f8d7da;
            border-left-color: #dc3545;
            color: #721c24;
        }
        .warning {
            background: #fff3cd;
            border-left-color: #ffc107;
            color: #856404;
        }
        .info {
            background: #d1ecf1;
            border-left-color: #17a2b8;
            color: #0c5460;
        }
        .icon {
            font-size: 20px;
            margin-right: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        th {
            background: #007bff;
            color: white;
            font-weight: 600;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 5px;
            transition: all 0.3s;
        }
        .btn:hover {
            background: #0056b3;
            transform: translateY(-2px);
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #218838;
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            color: #e83e8c;
        }
        .checklist {
            list-style: none;
            padding: 0;
        }
        .checklist li {
            padding: 8px 0;
            display: flex;
            align-items: center;
        }
        .checklist li::before {
            content: '✓';
            display: inline-block;
            width: 25px;
            height: 25px;
            background: #28a745;
            color: white;
            text-align: center;
            line-height: 25px;
            border-radius: 50%;
            margin-right: 10px;
            font-weight: bold;
        }
        .checklist li.unchecked::before {
            content: '✗';
            background: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-shield-alt"></i> Password Reset Feature - System Check</h1>
        
        <div class="test-section info">
            <i class="fas fa-info-circle icon"></i>
            <strong>Purpose:</strong> This script verifies that the password reset feature is properly configured and ready to use.
        </div>

        <?php
        $allTestsPassed = true;
        
        // Test 1: Database Connection
        echo '<h2>1. Database Connection</h2>';
        if ($pdo !== null) {
            echo '<div class="test-section success">';
            echo '<i class="fas fa-check-circle icon"></i>';
            echo '<strong>Success:</strong> Database connection established.';
            echo '</div>';
        } else {
            echo '<div class="test-section error">';
            echo '<i class="fas fa-times-circle icon"></i>';
            echo '<strong>Error:</strong> Database connection failed. Check db_connect.php configuration.';
            echo '</div>';
            $allTestsPassed = false;
        }

        if ($pdo !== null) {
            // Test 2: Check if admin table has required columns
            echo '<h2>2. Admin Table Structure</h2>';
            try {
                $stmt = $pdo->query("DESCRIBE admin");
                $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                $requiredColumns = ['reset_token', 'reset_token_expiry', 'email'];
                $missingColumns = array_diff($requiredColumns, $columns);
                
                if (empty($missingColumns)) {
                    echo '<div class="test-section success">';
                    echo '<i class="fas fa-check-circle icon"></i>';
                    echo '<strong>Success:</strong> Admin table has all required columns for password reset.';
                    echo '</div>';
                } else {
                    echo '<div class="test-section error">';
                    echo '<i class="fas fa-times-circle icon"></i>';
                    echo '<strong>Error:</strong> Missing columns in admin table: ' . implode(', ', $missingColumns);
                    echo '<br><br><strong>Action Required:</strong> Run the SQL migration file: <code>add_password_reset_tokens.sql</code>';
                    echo '</div>';
                    $allTestsPassed = false;
                }
            } catch (PDOException $e) {
                echo '<div class="test-section error">';
                echo '<i class="fas fa-times-circle icon"></i>';
                echo '<strong>Error:</strong> Could not check admin table structure: ' . htmlspecialchars($e->getMessage());
                echo '</div>';
                $allTestsPassed = false;
            }

            // Test 3: Check if property_owners table exists and has required columns
            echo '<h2>3. Property Owners Table Structure</h2>';
            try {
                $stmt = $pdo->query("SHOW TABLES LIKE 'property_owners'");
                if ($stmt->rowCount() > 0) {
                    $stmt = $pdo->query("DESCRIBE property_owners");
                    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    $requiredColumns = ['reset_token', 'reset_token_expiry', 'email'];
                    $missingColumns = array_diff($requiredColumns, $columns);
                    
                    if (empty($missingColumns)) {
                        echo '<div class="test-section success">';
                        echo '<i class="fas fa-check-circle icon"></i>';
                        echo '<strong>Success:</strong> Property owners table has all required columns.';
                        echo '</div>';
                    } else {
                        echo '<div class="test-section error">';
                        echo '<i class="fas fa-times-circle icon"></i>';
                        echo '<strong>Error:</strong> Missing columns in property_owners table: ' . implode(', ', $missingColumns);
                        echo '<br><br><strong>Action Required:</strong> Run the SQL migration file: <code>add_password_reset_tokens.sql</code>';
                        echo '</div>';
                        $allTestsPassed = false;
                    }
                } else {
                    echo '<div class="test-section warning">';
                    echo '<i class="fas fa-exclamation-triangle icon"></i>';
                    echo '<strong>Warning:</strong> Property owners table does not exist. This is okay if you only use admin login.';
                    echo '</div>';
                }
            } catch (PDOException $e) {
                echo '<div class="test-section error">';
                echo '<i class="fas fa-times-circle icon"></i>';
                echo '<strong>Error:</strong> Could not check property_owners table: ' . htmlspecialchars($e->getMessage());
                echo '</div>';
            }

            // Test 4: Check admin emails
            echo '<h2>4. Admin Email Configuration</h2>';
            try {
                $stmt = $pdo->query("SELECT id, username, email FROM admin WHERE email IS NOT NULL AND email != ''");
                $adminsWithEmail = $stmt->fetchAll();
                
                $stmtTotal = $pdo->query("SELECT COUNT(*) FROM admin");
                $totalAdmins = $stmtTotal->fetchColumn();
                
                if (count($adminsWithEmail) > 0) {
                    echo '<div class="test-section success">';
                    echo '<i class="fas fa-check-circle icon"></i>';
                    echo '<strong>Success:</strong> ' . count($adminsWithEmail) . ' out of ' . $totalAdmins . ' admin(s) have email addresses configured.';
                    echo '<table>';
                    echo '<tr><th>ID</th><th>Username</th><th>Email</th></tr>';
                    foreach ($adminsWithEmail as $admin) {
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($admin['id']) . '</td>';
                        echo '<td>' . htmlspecialchars($admin['username']) . '</td>';
                        echo '<td>' . htmlspecialchars($admin['email']) . '</td>';
                        echo '</tr>';
                    }
                    echo '</table>';
                    echo '</div>';
                } else {
                    echo '<div class="test-section warning">';
                    echo '<i class="fas fa-exclamation-triangle icon"></i>';
                    echo '<strong>Warning:</strong> No admin accounts have email addresses configured.';
                    echo '<br><br><strong>Action Required:</strong> Add email addresses to admin accounts using phpMyAdmin or SQL:';
                    echo '<br><code>UPDATE admin SET email = \'admin@example.com\' WHERE username = \'admin\';</code>';
                    echo '</div>';
                }
            } catch (PDOException $e) {
                echo '<div class="test-section error">';
                echo '<i class="fas fa-times-circle icon"></i>';
                echo '<strong>Error:</strong> Could not check admin emails: ' . htmlspecialchars($e->getMessage());
                echo '</div>';
            }

            // Test 5: Check SendGrid configuration
            echo '<h2>5. Email Service Configuration</h2>';
            if (file_exists('config/sendgrid_config.php')) {
                require_once 'config/sendgrid_config.php';
                
                if (defined('SENDGRID_API_KEY')) {
                    $apiKey = SENDGRID_API_KEY;
                    
                    // Check if it looks like a real API key (should start with SG.)
                    if (strpos($apiKey, 'SG.') === 0 || strlen($apiKey) > 50) {
                        echo '<div class="test-section success">';
                        echo '<i class="fas fa-check-circle icon"></i>';
                        echo '<strong>Success:</strong> SendGrid API key is configured.';
                        echo '<br><strong>From Email:</strong> ' . htmlspecialchars(SENDGRID_FROM_EMAIL);
                        echo '<br><strong>From Name:</strong> ' . htmlspecialchars(SENDGRID_FROM_NAME);
                        echo '</div>';
                    } else {
                        echo '<div class="test-section error">';
                        echo '<i class="fas fa-times-circle icon"></i>';
                        echo '<strong>Error:</strong> SendGrid API key appears to be invalid or placeholder.';
                        echo '<br><br><strong>Current Value:</strong> ' . htmlspecialchars(substr($apiKey, 0, 20)) . '...';
                        echo '<br><br><strong>Action Required:</strong> Get a valid API key from SendGrid and update <code>config/sendgrid_config.php</code>';
                        echo '</div>';
                        $allTestsPassed = false;
                    }
                } else {
                    echo '<div class="test-section error">';
                    echo '<i class="fas fa-times-circle icon"></i>';
                    echo '<strong>Error:</strong> SENDGRID_API_KEY constant not defined.';
                    echo '</div>';
                    $allTestsPassed = false;
                }
            } else {
                echo '<div class="test-section error">';
                echo '<i class="fas fa-times-circle icon"></i>';
                echo '<strong>Error:</strong> SendGrid configuration file not found: <code>config/sendgrid_config.php</code>';
                echo '</div>';
                $allTestsPassed = false;
            }

            // Test 6: Check required files exist
            echo '<h2>6. Required Files</h2>';
            $requiredFiles = [
                'forgot_password.php' => 'Admin forgot password page',
                'reset_password.php' => 'Admin reset password page',
                'forgot_password_owner.php' => 'Owner forgot password page',
                'reset_password_owner.php' => 'Owner reset password page',
            ];
            
            $missingFiles = [];
            echo '<table>';
            echo '<tr><th>File</th><th>Description</th><th>Status</th></tr>';
            foreach ($requiredFiles as $file => $description) {
                echo '<tr>';
                echo '<td><code>' . htmlspecialchars($file) . '</code></td>';
                echo '<td>' . htmlspecialchars($description) . '</td>';
                if (file_exists($file)) {
                    echo '<td style="color: #28a745;"><i class="fas fa-check-circle"></i> Exists</td>';
                } else {
                    echo '<td style="color: #dc3545;"><i class="fas fa-times-circle"></i> Missing</td>';
                    $missingFiles[] = $file;
                }
                echo '</tr>';
            }
            echo '</table>';
            
            if (empty($missingFiles)) {
                echo '<div class="test-section success">';
                echo '<i class="fas fa-check-circle icon"></i>';
                echo '<strong>Success:</strong> All required files are present.';
                echo '</div>';
            } else {
                echo '<div class="test-section error">';
                echo '<i class="fas fa-times-circle icon"></i>';
                echo '<strong>Error:</strong> Missing required files: ' . implode(', ', $missingFiles);
                echo '</div>';
                $allTestsPassed = false;
            }
        }

        // Final Summary
        echo '<h2>Summary</h2>';
        if ($allTestsPassed) {
            echo '<div class="test-section success">';
            echo '<i class="fas fa-check-circle icon"></i>';
            echo '<strong>All Tests Passed!</strong> The password reset feature is properly configured and ready to use.';
            echo '<br><br>';
            echo '<a href="login.php" class="btn">Test Admin Login</a>';
            echo '<a href="owner_login.php" class="btn btn-success">Test Owner Login</a>';
            echo '</div>';
        } else {
            echo '<div class="test-section error">';
            echo '<i class="fas fa-times-circle icon"></i>';
            echo '<strong>Configuration Issues Found:</strong> Please review the errors above and take the required actions.';
            echo '<br><br><strong>Next Steps:</strong>';
            echo '<ul class="checklist">';
            echo '<li>Run the database migration file</li>';
            echo '<li>Configure SendGrid API key</li>';
            echo '<li>Add email addresses to admin accounts</li>';
            echo '<li>Run this test script again</li>';
            echo '</ul>';
            echo '</div>';
        }
        ?>

        <h2>Quick Links</h2>
        <div class="test-section info">
            <strong>Documentation:</strong> <a href="FORGOT_PASSWORD_SETUP.md" target="_blank">View Setup Guide</a>
            <br><br>
            <strong>Test Password Reset:</strong>
            <br>
            <a href="forgot_password.php" class="btn">Admin Password Reset</a>
            <a href="forgot_password_owner.php" class="btn btn-success">Owner Password Reset</a>
        </div>
    </div>
</body>
</html>

