<?php
require 'vendor/autoload.php';

// Email configuration
$email_config = [
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_username' => 'tmcr_info@bccbsis.com',
    'smtp_password' => 'v=IC1Tcc6Z7',
    'from_email' => 'tmcr_info@bccbsis.com',
    'from_name' => 'Bago City Assessor Office',
    'enable_emails' => true,
    'email_logging' => true
];

function sendTestEmail($to_email, $subject, $message) {
    global $email_config;
    
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        $mail->isSMTP();
        $mail->Host = $email_config['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $email_config['smtp_username'];
        $mail->Password = $email_config['smtp_password'];
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $email_config['smtp_port'];
        
        $mail->setFrom($email_config['from_email'], $email_config['from_name']);
        $mail->addAddress($to_email);
        
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;
        
        $mail->send();
        return "Email sent successfully to: $to_email";
    } catch (Exception $e) {
        return "Email failed: " . $e->getMessage();
    }
}

// Test email
$test_email = "test@example.com"; // Change this to a real email for testing
$subject = "Test Email from TMCR System";
$message = "<h2>Test Email</h2><p>This is a test email from the TMCR system to verify email functionality.</p>";

echo sendTestEmail($test_email, $subject, $message);
?>
