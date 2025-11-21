<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Composer Email Test</h2>";

// Load Composer autoloader
if (file_exists('vendor/autoload.php')) {
    require 'vendor/autoload.php';
    echo "✅ Composer autoloader loaded successfully<br>";
} else {
    echo "❌ Composer autoloader not found. Please run 'composer install'<br>";
    exit;
}

// Check if PHPMailer is available
if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    echo "✅ PHPMailer class found<br>";
} else {
    echo "❌ PHPMailer class not found<br>";
    exit;
}

// Load email configuration
$email_config_file = 'email_config.json';
if (file_exists($email_config_file)) {
    $file_content = file_get_contents($email_config_file);
    $email_config = json_decode($file_content, true);
    echo "✅ Email config loaded<br>";
} else {
    echo "❌ Email config file not found<br>";
    exit;
}

// Test PHPMailer with Composer
echo "<h3>Testing PHPMailer with Composer:</h3>";
try {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    $mail->isSMTP();
    $mail->Host = $email_config['smtp_host'];
    $mail->SMTPAuth = true;
    $mail->Username = $email_config['smtp_username'];
    $mail->Password = $email_config['smtp_password'];
    $mail->SMTPSecure = $email_config['smtp_secure'] === 'ssl' ? 
        PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : 
        PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $email_config['smtp_port'];
    
    $mail->SMTPDebug = 2; // Enable debug output
    $mail->Debugoutput = 'html';
    
    $mail->setFrom($email_config['from_email'], $email_config['from_name']);
    $mail->addAddress('test@example.com'); // Change this to a real email for testing
    
    $mail->isHTML(true);
    $mail->Subject = 'Test Email from Composer';
    $mail->Body = '<h2>Test Email</h2><p>This email was sent using PHPMailer via Composer.</p>';
    
    if ($mail->send()) {
        echo "✅ Email sent successfully!<br>";
    } else {
        echo "❌ Email sending failed<br>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<br><h3>Configuration:</h3>";
echo "<pre>" . json_encode($email_config, JSON_PRETTY_PRINT) . "</pre>";

echo "<br><h3>Server Info:</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Composer Version: " . (class_exists('Composer\InstalledVersions') ? 'Available' : 'Not Available') . "<br>";
?>
