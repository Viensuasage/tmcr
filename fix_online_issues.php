<?php
// Fix common online issues
echo "<h2>🔧 Fixing Online Issues</h2>";

// 1. Fix registration ID 0 issue
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>🗑️ Removing Invalid Registration ID 0</h3>";

try {
    require 'db_connect.php';
    
    // Check for ID 0
    $check_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM pending_registrations WHERE id = 0");
    $check_stmt->execute();
    $id0_count = $check_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($id0_count > 0) {
        // Delete registration with ID 0
        $delete_stmt = $pdo->prepare("DELETE FROM pending_registrations WHERE id = 0");
        $delete_stmt->execute();
        echo "<p style='color: green;'>✅ Removed $id0_count registration(s) with ID 0</p>";
    } else {
        echo "<p style='color: green;'>✅ No registrations with ID 0 found</p>";
    }
    
    // Fix AUTO_INCREMENT if needed
    $check_auto = $pdo->query("SHOW CREATE TABLE pending_registrations");
    $table_info = $check_auto->fetch(PDO::FETCH_ASSOC);
    
    if (strpos($table_info['Create Table'], 'AUTO_INCREMENT') === false) {
        $fix_auto = $pdo->prepare("ALTER TABLE pending_registrations MODIFY COLUMN id INT AUTO_INCREMENT PRIMARY KEY");
        $fix_auto->execute();
        echo "<p style='color: green;'>✅ Fixed AUTO_INCREMENT on id column</p>";
    } else {
        echo "<p style='color: green;'>✅ AUTO_INCREMENT is properly set</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// 2. Test email configuration
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>📧 Email Configuration Test</h3>";

if (file_exists('email_config.json')) {
    $email_config = json_decode(file_get_contents('email_config.json'), true);
    if ($email_config) {
        echo "<p style='color: green;'>✅ Email config file found</p>";
        echo "<p><strong>SMTP Host:</strong> " . $email_config['smtp_host'] . "</p>";
        echo "<p><strong>Port:</strong> " . $email_config['smtp_port'] . "</p>";
        echo "<p><strong>Username:</strong> " . $email_config['smtp_username'] . "</p>";
    } else {
        echo "<p style='color: red;'>❌ Email config file is invalid</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Email config file not found</p>";
}
echo "</div>";

// 3. Test PHPMailer
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>📦 PHPMailer Test</h3>";

if (file_exists('vendor/autoload.php')) {
    require 'vendor/autoload.php';
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        echo "<p style='color: green;'>✅ PHPMailer is available</p>";
        
        // Test email sending
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = 'smtp.hostinger.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'tmcr_info@bccbsis.com';
            $mail->Password = 'v=IC1Tcc6Z7';
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            
            $mail->setFrom('tmcr_info@bccbsis.com', 'TMCR System');
            $mail->addAddress('patriciovivien04@gmail.com');
            $mail->isHTML(true);
            $mail->Subject = 'Online Test - ' . date('H:i:s');
            $mail->Body = '<h2>Online Test Successful!</h2><p>This email was sent from the online server.</p>';
            
            $mail->send();
            echo "<p style='color: green;'>✅ Test email sent successfully!</p>";
            
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Email test failed: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ PHPMailer class not found</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Composer autoload not found</p>";
}
echo "</div>";

// 4. Check file permissions
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>📁 File Permissions</h3>";

$files = ['pending_registrations.php', 'email_config.json', 'vendor/autoload.php'];
foreach ($files as $file) {
    if (file_exists($file)) {
        $perms = fileperms($file);
        $readable = is_readable($file) ? '✅' : '❌';
        echo "<p>$readable <strong>$file</strong></p>";
    } else {
        echo "<p>❌ <strong>$file</strong> - Not found</p>";
    }
}
echo "</div>";

// 5. Test AJAX endpoint
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>🔄 AJAX Test</h3>";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'test_registration') {
    $registration_id = $_POST['registration_id'] ?? '';
    
    if (empty($registration_id) || $registration_id === '0' || $registration_id === 0) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid registration ID: ' . $registration_id]);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE id = ?");
        $stmt->execute([$registration_id]);
        $registration = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($registration) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'data' => $registration]);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Registration not found']);
        }
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

echo "<p>Testing AJAX endpoint with registration ID 1...</p>";
echo "<button onclick='testRegistrationAjax()' style='padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer;'>Test Registration AJAX</button>";
echo "<div id='ajax-result' style='margin-top: 10px;'></div>";
echo "</div>";

echo "<div style='background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>✅ Online Fixes Applied</h3>";
echo "<p>If all tests show ✅, your online system should be working now!</p>";
echo "<p><strong>Next:</strong> Try accessing <a href='pending_registrations.php' style='color: #1976d2;'>pending_registrations.php</a></p>";
echo "</div>";
?>

<script>
function testRegistrationAjax() {
    var formData = new FormData();
    formData.append('action', 'test_registration');
    formData.append('registration_id', '1');
    
    fetch('fix_online_issues.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('ajax-result').innerHTML = '<p style="color: green;">✅ AJAX working - Registration found: ' + data.data.fname + ' ' + data.data.lname + '</p>';
        } else {
            document.getElementById('ajax-result').innerHTML = '<p style="color: red;">❌ AJAX error: ' + data.error + '</p>';
        }
    })
    .catch(error => {
        document.getElementById('ajax-result').innerHTML = '<p style="color: red;">❌ AJAX failed: ' + error.message + '</p>';
    });
}
</script>

<style>
body { 
    font-family: Arial, sans-serif; 
    margin: 20px; 
    line-height: 1.6; 
    background: #f8f9fa;
}
h2, h3 { color: #333; }
a { color: #1976d2; text-decoration: none; }
a:hover { text-decoration: underline; }
</style>
