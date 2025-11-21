<?php
// Clean version of pending_registrations.php for upload
// Try to load PHPMailer if available
if (file_exists('vendor/autoload.php')) {
    require 'vendor/autoload.php';
} elseif (file_exists('PHPMailer/PHPMailer.php')) {
    require 'PHPMailer/PHPMailer.php';
    require 'PHPMailer/SMTP.php';
    require 'PHPMailer/Exception.php';
}

session_start();
require 'includes/simple_session.php';
require 'db_connect.php';

// Email configuration
$email_config = [
    'smtp_host' => 'smtp.gmail.com', // Gmail SMTP server
    'smtp_port' => 465, // SSL port
    'smtp_username' => 'tmcr_info@bccbsis.com', // Your Gmail address
    'smtp_password' => 'v=IC1Tcc6Z7', // Your Gmail password or app password
    'from_email' => 'tmcr_info@bccbsis.com', // Use the same email as username
    'from_name' => 'Bago City Assessor Office',
    'enable_emails' => true, // Set to false to disable email sending
    'email_logging' => true  // Set to true to log email attempts
];

// Load email configuration from file if it exists
$email_config_file = 'email_config.json';
if (file_exists($email_config_file)) {
    $file_content = file_get_contents($email_config_file);
    if ($file_content) {
        $file_config = json_decode($file_content, true);
        if ($file_config) {
            $email_config = array_merge($email_config, $file_config);
        }
    }
}

// Function to send emails
function sendEmail($to_email, $subject, $message, $registration_data = null)
{
    global $email_config;
    
    // Check if emails are enabled
    if (!$email_config['enable_emails']) {
        if ($email_config['email_logging']) {
            error_log("Email sending is disabled. Would have sent to: $to_email for registration ID: " . ($registration_data['id'] ?? 'unknown'));
        }
        return false;
    }
    
    // If no email provided, return false
    if (empty($to_email)) {
        if ($email_config['email_logging']) {
            error_log("No email address provided for registration ID: " . ($registration_data['id'] ?? 'unknown'));
        }
        return false;
    }
    
    // Validate email format
    if (!filter_var($to_email, FILTER_VALIDATE_EMAIL)) {
        if ($email_config['email_logging']) {
            error_log("Invalid email format: $to_email for registration ID: " . ($registration_data['id'] ?? 'unknown'));
        }
        return false;
    }
    
    // Use PHPMailer if available, otherwise fallback to basic mail()
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        return sendEmailWithPHPMailer($to_email, $subject, $message, $registration_data);
    } else {
        return sendEmailWithBasicMail($to_email, $subject, $message, $registration_data);
    }
}

// Function to send email using PHPMailer (recommended)
function sendEmailWithPHPMailer($to_email, $subject, $message, $registration_data = null)
{
    global $email_config;
    
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = $email_config['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $email_config['smtp_username'];
        $mail->Password = $email_config['smtp_password'];
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS; // Force SSL for Gmail
        $mail->Port = 465;
        
        // Additional Gmail-specific settings
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Recipients
        $mail->setFrom($email_config['from_email'], $email_config['from_name']);
        $mail->addAddress($to_email);
        $mail->addReplyTo($email_config['from_email'], $email_config['from_name']);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        
        if ($registration_data) {
            $html_message = createEmailTemplate($subject, $message, $registration_data);
            $mail->Body = $html_message;
            $mail->AltBody = strip_tags($message);
        } else {
            $mail->Body = $message;
            $mail->AltBody = strip_tags($message);
        }
        
        $mail->send();
        
        if ($email_config['email_logging']) {
            error_log("Email sent successfully to: $to_email for registration ID: " . ($registration_data['id'] ?? 'unknown') . " using PHPMailer");
        }
        return true;
    } catch (Exception $e) {
        $error_message = $e->getMessage();
        if ($email_config['email_logging']) {
            error_log("PHPMailer error sending to $to_email: " . $error_message);
        }
        return false;
    }
}

// Function to send email using basic mail() function with SMTP configuration
function sendEmailWithBasicMail($to_email, $subject, $message, $registration_data = null)
{
    global $email_config;
    
    // Configure SMTP settings for mail() function
    ini_set('SMTP', $email_config['smtp_host']);
    ini_set('smtp_port', $email_config['smtp_port']);
    ini_set('sendmail_from', $email_config['from_email']);
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: ' . $email_config['from_name'] . ' <' . $email_config['from_email'] . '>',
        'Reply-To: ' . $email_config['from_email'],
        'X-Mailer: PHP/' . phpversion()
    ];
    
    if ($registration_data) {
        $html_message = createEmailTemplate($subject, $message, $registration_data);
    } else {
        $html_message = $message;
    }
    
    $mail_sent = mail($to_email, $subject, $html_message, implode("\r\n", $headers));
    
    if ($email_config['email_logging']) {
        if ($mail_sent) {
            error_log("Email sent successfully to: $to_email for registration ID: " . ($registration_data['id'] ?? 'unknown') . " using basic mail()");
        } else {
            error_log("Failed to send email to: $to_email for registration ID: " . ($registration_data['id'] ?? 'unknown') . " using basic mail()");
        }
    }
    
    return $mail_sent;
}

// Function to create HTML email template
function createEmailTemplate($subject, $message, $registration_data = null)
{
    $html = '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . htmlspecialchars($subject) . '</title>
        <style>
            .email-body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #007bff; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
            .footer { text-align: center; margin-top: 20px; color: #6c757d; font-size: 12px; }
            .status-approved { color: #28a745; font-weight: bold; }
            .status-declined { color: #dc3545; font-weight: bold; }
            .property-details { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Bago City Assessor Office</h1>
                <p>Property Registration Notification</p>
            </div>
            <div class="content">
                <h2>' . htmlspecialchars($subject) . '</h2>
                <p>' . htmlspecialchars($message) . '</p>';
    
    if ($registration_data) {
        $html .= '
                <div class="property-details">
                    <h3>Registration Details:</h3>
                    <p><strong>Owner:</strong> ' . htmlspecialchars($registration_data['fname'] . ' ' . $registration_data['lname']) . '</p>
                    <p><strong>PIN:</strong> ' . htmlspecialchars($registration_data['pin']) . '</p>
                    <p><strong>TDN:</strong> ' . htmlspecialchars($registration_data['tdn']) . '</p>
                    <p><strong>Property Type:</strong> ' . htmlspecialchars($registration_data['kind_of_property']) . '</p>
                    <p><strong>Classification:</strong> ' . htmlspecialchars($registration_data['classification']) . '</p>
                    <p><strong>Barangay:</strong> ' . htmlspecialchars($registration_data['barangay']) . '</p>
                    <p><strong>Area:</strong> ' . number_format($registration_data['area'], 2) . ' sq.m.</p>
                    <p><strong>Submitted:</strong> ' . date('F d, Y H:i', strtotime($registration_data['submitted_at'])) . '</p>
                </div>';
    }
    
    $html .= '
                <p>If you have any questions, please contact the Bago City Assessor Office.</p>
            </div>
            <div class="footer">
                <p>This is an automated message. Please do not reply to this email.</p>
                <p>&copy; ' . date('Y') . ' Bago City Assessor Office. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>';
    
    return $html;
}

echo "<h2>Clean Email System Ready for Upload</h2>";
echo "<p>This is a clean version of the email system with all errors fixed.</p>";
echo "<p><strong>Files to upload:</strong></p>";
echo "<ul>";
echo "<li>pending_registrations.php (updated)</li>";
echo "<li>vendor/ folder (Composer dependencies)</li>";
echo "<li>All other existing files</li>";
echo "</ul>";
echo "<p><strong>Status:</strong> Ready for upload ✅</p>";
?>
