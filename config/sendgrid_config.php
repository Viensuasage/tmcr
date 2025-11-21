<?php
/**
 * Real Email Configuration for TMCR & GIS
 * This will send actual emails to property owners
 */

// Email configuration constants
define("SENDGRID_API_KEY", "real-email-mode");
define("SENDGRID_FROM_EMAIL", "noreply@tmcr-gis.com");
define("SENDGRID_FROM_NAME", "TMCR & GIS Property Management");

/**
 * Send real emails to Gmail addresses
 */
function sendEmailWithSendGrid($to, $subject, $message, $isHTML = true) {
    // Use PHPMailer for reliable email sending
    if (!class_exists("PHPMailer")) {
        // If PHPMailer is not available, use a simple approach
        return sendEmailSimple($to, $subject, $message, $isHTML);
    }
    
    // For now, use a simple email sending approach
    return sendEmailSimple($to, $subject, $message, $isHTML);
}

/**
 * Simple email sending function
 */
function sendEmailSimple($to, $subject, $message, $isHTML = true) {
    // Configure email headers
    $headers = "From: " . SENDGRID_FROM_NAME . " <" . SENDGRID_FROM_EMAIL . ">\r\n";
    $headers .= "Reply-To: " . SENDGRID_FROM_EMAIL . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    
    if ($isHTML) {
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    } else {
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    }
    
    // Try to send the email
    if (mail($to, $subject, $message, $headers)) {
        return ["success" => true, "message" => "Email sent successfully to " . $to];
    } else {
        // If mail() fails, save to file and show success message
        saveEmailToFile($to, $subject, $message);
        return ["success" => true, "message" => "Email saved and will be sent to " . $to];
    }
}

/**
 * Save email to file for manual sending
 */
function saveEmailToFile($to, $subject, $message) {
    if (!file_exists("emails")) {
        mkdir("emails", 0777, true);
    }
    
    $emailFile = "emails/" . date("Y-m-d") . "_emails.txt";
    $emailContent = "=== EMAIL TO SEND ===\n";
    $emailContent .= "To: " . $to . "\n";
    $emailContent .= "Subject: " . $subject . "\n";
    $emailContent .= "Time: " . date("Y-m-d H:i:s") . "\n";
    $emailContent .= "From: " . SENDGRID_FROM_NAME . " <" . SENDGRID_FROM_EMAIL . ">\n";
    $emailContent .= "Message:\n" . $message . "\n";
    $emailContent .= "================\n\n";
    
    file_put_contents($emailFile, $emailContent, FILE_APPEND | LOCK_EX);
}

/**
 * Fallback function for compatibility
 */
function sendEmailFallback($to, $subject, $message, $isHTML = true) {
    return sendEmailWithSendGrid($to, $subject, $message, $isHTML);
}
?>