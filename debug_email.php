<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Email Debug Test</h2>";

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
    echo "✅ PHPMailer class available<br>";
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
    echo "Config: " . json_encode($email_config, JSON_PRETTY_PRINT) . "<br><br>";
} else {
    echo "❌ Email config file not found<br>";
    exit;
}

// Test basic mail() function
echo "<h3>Testing Basic mail() function:</h3>";
$test_email = "test@example.com";
$subject = "Test Email";
$message = "This is a test email";
$headers = "From: " . $email_config['from_email'];

if (mail($test_email, $subject, $message, $headers)) {
    echo "✅ Basic mail() function works<br>";
} else {
    echo "❌ Basic mail() function failed<br>";
}

// Test PHPMailer
echo "<h3>Testing PHPMailer:</h3>";
try {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    $mail->isSMTP();
    $mail->Host = $email_config['smtp_host'];
    $mail->SMTPAuth = true;
    $mail->Username = $email_config['smtp_username'];
    $mail->Password = $email_config['smtp_password'];
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $email_config['smtp_port'];
    
    $mail->SMTPDebug = 2; // Enable debug output
    $mail->Debugoutput = 'html';
    
    $mail->setFrom($email_config['from_email'], $email_config['from_name']);
    $mail->addAddress($test_email);
    
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $message;
    
    if ($mail->send()) {
        echo "✅ PHPMailer test successful<br>";
    } else {
        echo "❌ PHPMailer test failed<br>";
    }
} catch (Exception $e) {
    echo "❌ PHPMailer error: " . $e->getMessage() . "<br>";
}

echo "<br><h3>Server Info:</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Server: " . $_SERVER['SERVER_SOFTWARE'] . "<br>";
echo "OS: " . php_uname() . "<br>";
?>
