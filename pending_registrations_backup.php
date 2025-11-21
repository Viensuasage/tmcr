<?php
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
        
        // Create HTML email template if registration data is provided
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
        
        // Log specific error details for debugging
        if (strpos($error_message, 'Could not authenticate') !== false) {
            error_log("SMTP Authentication failed for $to_email - Check Gmail App Password settings");
        } elseif (strpos($error_message, 'Connection refused') !== false) {
            error_log("SMTP Connection failed for $to_email - Check network/firewall settings");
        } elseif (strpos($error_message, 'Invalid credentials') !== false) {
            error_log("SMTP Invalid credentials for $to_email - Username or password incorrect");
        }
        
        return false;
    }
}

// Function to send email using basic mail() function (fallback)
function sendEmailWithBasicMail($to_email, $subject, $message, $registration_data = null)
{
    global $email_config;
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: ' . $email_config['from_name'] . ' <' . $email_config['from_email'] . '>',
        'Reply-To: ' . $email_config['from_email'],
        'X-Mailer: PHP/' . phpversion()
    ];
    
    // Create HTML email template if registration data is provided
    if ($registration_data) {
        $html_message = createEmailTemplate($subject, $message, $registration_data);
    } else {
        $html_message = $message;
    }
    
    // Send email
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
            /* Remove body font override to let AdminLTE 3 handle it */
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

// Ensure the pending_registrations table exists
try {
    $create_table = "CREATE TABLE IF NOT EXISTS pending_registrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fname VARCHAR(100) NOT NULL,
        mname VARCHAR(100),
        lname VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        address TEXT NOT NULL,
        tin VARCHAR(50),
        telephone VARCHAR(20),
        contact VARCHAR(20),
        pin VARCHAR(50) NOT NULL,
        tdn VARCHAR(50) NOT NULL,
        lot_no VARCHAR(50),
        title_no VARCHAR(50),
        kind_of_property VARCHAR(100) NOT NULL,
        classification VARCHAR(100) NOT NULL,
        barangay VARCHAR(100) NOT NULL,
        area DECIMAL(10,2) NOT NULL,
        actual_use VARCHAR(100),
        boundaries TEXT,
        remarks TEXT,
        co_owners JSON,
        status ENUM('pending', 'approved', 'declined', 'needs_correction') DEFAULT 'pending',
        admin_remarks TEXT,
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        processed_at TIMESTAMP NULL,
        processed_by INT,
        latitude DECIMAL(10,8),
        longitude DECIMAL(11,8),
        additional_properties TEXT,
        district VARCHAR(100)
    )";
    
    $pdo->exec($create_table);
    error_log("pending_registrations table checked/created successfully");
    
    // Create co_owners table if it doesn't exist
    $create_co_owners_table = "CREATE TABLE IF NOT EXISTS co_owners (
        id INT AUTO_INCREMENT PRIMARY KEY,
        registration_id INT NOT NULL,
        owner_id INT NULL,
        fname VARCHAR(100) NOT NULL,
        mname VARCHAR(100),
        lname VARCHAR(100) NOT NULL,
        contact VARCHAR(20),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (registration_id) REFERENCES pending_registrations(id) ON DELETE CASCADE,
        FOREIGN KEY (owner_id) REFERENCES owner(owner_id) ON DELETE CASCADE
    )";
    
    $pdo->exec($create_co_owners_table);
    error_log("co_owners table checked/created successfully");
    
    // Add owner_id column if it doesn't exist (for existing tables)
    try {
        $pdo->exec("ALTER TABLE co_owners ADD COLUMN IF NOT EXISTS owner_id INT NULL");
        $pdo->exec("ALTER TABLE co_owners ADD CONSTRAINT IF NOT EXISTS fk_co_owners_owner FOREIGN KEY (owner_id) REFERENCES owner(owner_id) ON DELETE CASCADE");
    } catch (PDOException $e) {
        // Column might already exist, ignore error
        error_log("owner_id column might already exist: " . $e->getMessage());
    }
    
    // Test database connection and table access
    $test_query = $pdo->query("SELECT COUNT(*) FROM pending_registrations");
    $count = $test_query->fetchColumn();
    error_log("Database connection test successful. Records in pending_registrations: " . $count);
    
    // If no records exist, create a sample record for testing
    if ($count == 0) {
        try {
            $sample_data = [
                'fname' => 'John',
                'mname' => 'M',
                'lname' => 'Doe',
                'email' => 'john.doe@example.com',
                'address' => '123 Sample Street, Sample City',
                'tin' => '123-456-789',
                'telephone' => '123-456-7890',
                'contact' => '098-765-4321',
                'pin' => 'SAMPLE001',
                'tdn' => 'TDN001',
                'lot_no' => 'LOT001',
                'title_no' => 'TITLE001',
                'kind_of_property' => 'Residential',
                'classification' => 'Residential',
                'barangay' => 'Sample Barangay',
                'area' => 100.00,
                'actual_use' => 'Residential',
                'boundaries' => 'North: Street A, South: Street B, East: Street C, West: Street D',
                'remarks' => 'Sample registration for testing purposes',
                'co_owners' => json_encode([]),
                'status' => 'pending'
            ];
            
            $insert_sql = "INSERT INTO pending_registrations (
                fname, mname, lname, email, address, tin, telephone, contact, 
                pin, tdn, lot_no, title_no, kind_of_property, classification, 
                barangay, area, actual_use, boundaries, remarks, co_owners, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $insert_stmt = $pdo->prepare($insert_sql);
            $insert_stmt->execute(array_values($sample_data));
            
            error_log("Sample registration record created successfully");
            $_SESSION['success'] = "Sample registration record created for testing";
        } catch (Exception $e) {
            error_log("Error creating sample record: " . $e->getMessage());
        }
    }
} catch (Exception $e) {
    error_log("Error with pending_registrations table: " . $e->getMessage());
    // Show error to user
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}

// Check if user is logged in and has appropriate role
if (!isLoggedIn()) {
    header("Location: index.php");
    exit;
}

if (!in_array(getUserRole(), ['superadmin', 'computer_operator'])) {
    $_SESSION['error'] = "Access denied. You don't have permission to view this page.";
    header("Location: dashboard.php");
    exit;
}

// Log user session info for debugging
error_log("User logged in - ID: " . getUserId() . ", Role: " . getUserRole());

// Handle approval/decline actions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $registration_id = $_POST['registration_id'] ?? '';
    $action = $_POST['action'] ?? '';
    $admin_remarks = trim($_POST['admin_remarks'] ?? '');
    
    if ($registration_id && $action) {
        try {
            $pdo->beginTransaction();
            
            // Get registration details
            $stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE id = ? AND status = 'pending'");
            $stmt->execute([$registration_id]);
            $registration = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($registration) {
                if ($action === 'approve') {
                    // Check if TIN already exists in owner table
                    if (!empty($registration['tin'])) {
                        $check_tin = $pdo->prepare("SELECT COUNT(*) FROM owner WHERE TIN = ?");
                        $check_tin->execute([$registration['tin']]);
                        $tin_exists = $check_tin->fetchColumn() > 0;
                        
                        if ($tin_exists) {
                            // TIN already exists, update the existing owner record instead
                            $update_owner = $pdo->prepare("UPDATE owner SET 
                                PIN = ?, Lot_No = ?, Title_No = ?, TDN = ?, 
                                Fname = ?, Mname = ?, Lname = ?, Address = ?, 
                                Telephone_No = ?, Contact = ?, Kind_of_Property = ?
                                WHERE TIN = ?");
                            
                            $update_owner->execute([
                                $registration['pin'],
                                $registration['lot_no'],
                                $registration['title_no'],
                                $registration['tdn'],
                                $registration['fname'],
                                $registration['mname'],
                                $registration['lname'],
                                $registration['address'],
                                $registration['telephone'],
                                $registration['contact'],
                                $registration['kind_of_property'],
                                $registration['tin']
                            ]);
                            
                            // Get the existing owner ID
                            $get_owner = $pdo->prepare("SELECT Owner_ID FROM owner WHERE TIN = ?");
                            $get_owner->execute([$registration['tin']]);
                            $owner_id = $get_owner->fetchColumn();
                            
                            // Check if property already exists for this owner
                            $check_property = $pdo->prepare("SELECT COUNT(*) FROM property WHERE Owner_ID = ? AND PIN = ?");
                            $check_property->execute([$owner_id, $registration['pin']]);
                            $property_exists = $check_property->fetchColumn() > 0;
                            
                            if ($property_exists) {
                                // Update existing property
                                $update_property = $pdo->prepare("UPDATE property SET 
                                    TDN = ?, Classification = ?, Area = ?, Barangay = ?, 
                                    Lot_No = ?, Title_No = ?, Kind_of_Property = ?, 
                                    Actual_Use = ?, Boundaries = ?, Remarks = ?
                                    WHERE Owner_ID = ? AND PIN = ?");
                                
                                $update_property->execute([
                                    $registration['tdn'],
                                    $registration['classification'],
                                    $registration['area'],
                                    $registration['barangay'],
                                    $registration['lot_no'],
                                    $registration['title_no'],
                                    $registration['kind_of_property'],
                                    $registration['actual_use'],
                                    $registration['boundaries'],
                                    $registration['remarks'],
                                    $owner_id,
                                    $registration['pin']
                                ]);
                            } else {
                                // Insert new property
                                $property_stmt = $pdo->prepare("INSERT INTO property (
                                    Owner_ID, Property_Identification_No, TDN, Classification, 
                                    Area, Barangay, Lot_No, Title_No, Kind_of_Property, 
                                    Actual_Use, Boundaries, Remarks, PIN
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                                
                                $property_stmt->execute([
                                    $owner_id,
                                    $registration['pin'],
                                    $registration['tdn'],
                                    $registration['classification'],
                                    $registration['area'],
                                    $registration['barangay'],
                                    $registration['lot_no'],
                                    $registration['title_no'],
                                    $registration['kind_of_property'],
                                    $registration['actual_use'],
                                    $registration['boundaries'],
                                    $registration['remarks'],
                                    $registration['pin']
                                ]);
                            }
                        } else {
                            // TIN doesn't exist, insert new owner
                    $owner_stmt = $pdo->prepare("INSERT INTO owner (
                        PIN, Lot_No, Title_No, TDN, Fname, Mname, Lname, 
                        Address, TIN, Telephone_No, Contact, Kind_of_Property
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    
                    $owner_stmt->execute([
                                $registration['pin'],
                                $registration['lot_no'],
                                $registration['title_no'],
                                $registration['tdn'],
                                $registration['fname'],
                                $registration['mname'],
                                $registration['lname'],
                                $registration['address'],
                                $registration['tin'],
                                $registration['telephone'],
                                $registration['contact'],
                                $registration['kind_of_property']
                    ]);
                    
                    $owner_id = $pdo->lastInsertId();
                    
                    // Update co_owners table to link with the new owner_id
                    $update_co_owners_stmt = $pdo->prepare("UPDATE co_owners SET owner_id = ? WHERE registration_id = ?");
                    $update_co_owners_stmt->execute([$owner_id, $registration_id]);
                    
                    // Insert into property table
                    $property_stmt = $pdo->prepare("INSERT INTO property (
                        Owner_ID, Property_Identification_No, TDN, Classification, 
                        Area, Barangay, Lot_No, Title_No, Kind_of_Property, 
                        Actual_Use, Boundaries, Remarks, PIN
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    
                    $property_stmt->execute([
                                $owner_id,
                                $registration['pin'],
                                $registration['tdn'],
                                $registration['classification'],
                                $registration['area'],
                                $registration['barangay'],
                                $registration['lot_no'],
                                $registration['title_no'],
                                $registration['kind_of_property'],
                                $registration['actual_use'],
                                $registration['boundaries'],
                                $registration['remarks'],
                                $registration['pin']
                    ]);
                        }
                    } else {
                        // No TIN provided, insert new owner without TIN
                        $owner_stmt = $pdo->prepare("INSERT INTO owner (
                            PIN, Lot_No, Title_No, TDN, Fname, Mname, Lname, 
                            Address, Telephone_No, Contact, Kind_of_Property
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        
                        $owner_stmt->execute([
                            $registration['pin'],
                            $registration['lot_no'],
                            $registration['title_no'],
                            $registration['tdn'],
                            $registration['fname'],
                            $registration['mname'],
                            $registration['lname'],
                            $registration['address'],
                            $registration['telephone'],
                            $registration['contact'],
                            $registration['kind_of_property']
                        ]);
                        
                        $owner_id = $pdo->lastInsertId();
                        
                        // Update co_owners table to link with the new owner_id
                        $update_co_owners_stmt = $pdo->prepare("UPDATE co_owners SET owner_id = ? WHERE registration_id = ?");
                        $update_co_owners_stmt->execute([$owner_id, $registration_id]);
                        
                        // Insert into property table
                        $property_stmt = $pdo->prepare("INSERT INTO property (
                            Owner_ID, Property_Identification_No, TDN, Classification, 
                            Area, Barangay, Lot_No, Title_No, Kind_of_Property, 
                            Actual_Use, Boundaries, Remarks, PIN
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        
                        $property_stmt->execute([
                            $owner_id,
                            $registration['pin'],
                            $registration['tdn'],
                            $registration['classification'],
                            $registration['area'],
                            $registration['barangay'],
                            $registration['lot_no'],
                            $registration['title_no'],
                            $registration['kind_of_property'],
                            $registration['actual_use'],
                            $registration['boundaries'],
                            $registration['remarks'],
                            $registration['pin']
                        ]);
                    }
                    
                    // Handle co-owners if any
                    if (!empty($registration['co_owners'])) {
                        $co_owners = json_decode($registration['co_owners'], true);
                        if (is_array($co_owners)) {
                            foreach ($co_owners as $co_owner) {
                                if (!empty($co_owner['fname']) && !empty($co_owner['lname'])) {
                                    // Insert co-owner into co_owners table
                                    $co_owner_stmt = $pdo->prepare("INSERT INTO co_owners (
                                        registration_id, fname, mname, lname, contact, address
                                    ) VALUES (?, ?, ?, ?, ?, ?)");
                                    
                                    $co_owner_stmt->execute([
                                        $registration_id,
                                        trim($co_owner['fname']),
                                        trim($co_owner['mname'] ?? ''),
                                        trim($co_owner['lname']),
                                        trim($co_owner['contact'] ?? ''),
                                        trim($co_owner['address'] ?? '')
                                    ]);
                                }
                            }
                        }
                    }
                    
                    $status = 'approved';
                    $message = "Registration approved successfully!";
                    
                    // Send approval email
                    if (!empty($registration['email'])) {
                        $email_subject = "Property Registration Approved - Bago City Assessor Office";
                        $email_message = "Dear " . htmlspecialchars($registration['fname'] . ' ' . $registration['lname']) . ",\n\n"
                                      . "Congratulations! Your property registration has been approved by the Bago City Assessor Office.\n\n"
                                      . "Your property is now officially registered in our system. You can visit our office to collect your official documents.\n\n"
                                      . "If you have any questions, please don't hesitate to contact us.\n\n"
                                      . "Best regards,\nBago City Assessor Office";
                        
                        sendEmail($registration['email'], $email_subject, $email_message, $registration);
                    }
                } elseif ($action === 'decline') {
                    $status = 'declined';
                    $message = "Registration declined.";
                    
                    // Send decline email with original registration form link
                    if (!empty($registration['email'])) {
                        // Determine which registration form to link to based on property type
                        $form_link = "";
                        switch (strtolower($registration['kind_of_property'])) {
                            case 'land':
                                $form_link = "land_registration.php";
                                break;
                            case 'building':
                                $form_link = "building_registration.php";
                                break;
                            case 'machinery':
                                $form_link = "machinery_registration.php";
                                break;
                            default:
                                $form_link = "client_registration.php";
                                break;
                        }
                        $correction_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/" . $form_link . "?correction_id=" . $registration_id;
                        
                        $email_subject = "Property Registration Update - Bago City Assessor Office";
                        $email_message = "Dear " . htmlspecialchars($registration['fname'] . ' ' . $registration['lname']) . ",\n\n"
                                      . "We regret to inform you that your property registration has been declined by the Bago City Assessor Office.\n\n"
                                      . "Reason: " . htmlspecialchars($admin_remarks ?: 'Please review your information for accuracy') . "\n\n"
                                      . "However, you can correct the issues and resubmit your registration. Please click the link below to access the original registration form with your data pre-filled. You can make the necessary corrections and resubmit:\n\n"
                                      . "Registration Form: " . $correction_link . "\n\n"
                                      . "Your original data has been preserved and will be available when you open the form. Please make the requested corrections and resubmit.\n\n"
                                      . "If you have any questions, please don't hesitate to contact us.\n\n"
                                      . "Best regards,\nBago City Assessor Office";
                        
                        sendEmail($registration['email'], $email_subject, $email_message, $registration);
                    }
                }
                
                // Update registration status
                $update_stmt = $pdo->prepare("UPDATE pending_registrations SET 
                    status = ?, admin_remarks = ?, processed_at = NOW(), processed_by = ? 
                    WHERE id = ?");
                $update_stmt->execute([$status, $admin_remarks, getUserId(), $registration_id]);
                
                $pdo->commit();
                
                // Add email notification info to success message
                $email_info = "";
                if (!empty($registration['email'])) {
                    if ($action === 'approve') {
                        $email_info = " An approval notification has been sent to " . htmlspecialchars($registration['email']) . ".";
                    } elseif ($action === 'decline') {
                        $email_info = " A decline notification with correction form link has been sent to " . htmlspecialchars($registration['email']) . ".";
                    }
                } else {
                    $email_info = " No email notification sent (no email address provided).";
                }
                
                $_SESSION['success'] = $message . $email_info;
            } else {
                $pdo->rollback();
                $_SESSION['error'] = "Registration not found or already processed.";
            }
        } catch (PDOException $e) {
            $pdo->rollback();
            error_log("Database error processing registration ID {$registration_id}: " . $e->getMessage());
            error_log("SQL State: " . $e->getCode());
            error_log("Registration data: " . print_r($registration, true));
            
            // Provide more user-friendly error messages
            if ($e->getCode() == 23000) {
                if (strpos($e->getMessage(), 'TIN') !== false) {
                    $_SESSION['error'] = "This TIN (Tax Identification Number) is already registered in the system. The registration cannot be approved.";
                } elseif (strpos($e->getMessage(), 'PIN') !== false) {
                    $_SESSION['error'] = "This PIN (Property Identification Number) is already registered in the system. The registration cannot be approved.";
                } elseif (strpos($e->getMessage(), 'TDN') !== false) {
                    $_SESSION['error'] = "This TDN (Tax Declaration Number) is already registered in the system. The registration cannot be approved.";
                } else {
                    $_SESSION['error'] = "Duplicate entry detected. This registration cannot be approved due to conflicting data.";
                }
            } else {
            $_SESSION['error'] = "Error processing registration: " . $e->getMessage();
            }
        }
    }
    
    header("Location: pending_registrations.php");
    exit;
}

// Pagination settings
$records_per_page = 10;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $records_per_page;

// Fetch pending registrations with pagination
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? 'pending';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(fname LIKE ? OR lname LIKE ? OR pin LIKE ? OR tdn LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

if ($status_filter !== 'all') {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM pending_registrations $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Ensure current page is within valid range
if ($current_page < 1) $current_page = 1;
if ($total_pages > 0 && $current_page > $total_pages) $current_page = $total_pages;

// Fetch paginated registrations with co-owners
$sql = "SELECT pr.*, 
        COALESCE(
            GROUP_CONCAT(CONCAT(co.fname, ' ', COALESCE(co.mname, ''), ' ', co.lname) SEPARATOR ', '),
            CASE 
                WHEN pr.co_owners IS NOT NULL AND pr.co_owners != '[]' AND pr.co_owners != 'null' 
                THEN 'Co-owners in JSON data'
                ELSE NULL 
            END
        ) as co_owner_names
        FROM pending_registrations pr 
        LEFT JOIN co_owners co ON pr.id = co.registration_id 
        $where_clause 
        GROUP BY pr.id 
        ORDER BY pr.submitted_at DESC 
        LIMIT $records_per_page OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug: Log the query and results
error_log("SQL Query: " . $sql);
error_log("Parameters: " . print_r($params, true));
error_log("Registrations found: " . count($registrations));
if (empty($registrations)) {
    error_log("No registrations found. Checking if table exists...");
    try {
        $check_table = $pdo->query("SHOW TABLES LIKE 'pending_registrations'");
        $table_exists = $check_table->rowCount() > 0;
        error_log("Table pending_registrations exists: " . ($table_exists ? 'Yes' : 'No'));
        
        if ($table_exists) {
            $count_all = $pdo->query("SELECT COUNT(*) FROM pending_registrations")->fetchColumn();
            error_log("Total records in table: " . $count_all);
        }
    } catch (Exception $e) {
        error_log("Error checking table: " . $e->getMessage());
    }
}

$page_title = "Pending Registrations";
?>

<?php include 'includes/header.php'; ?>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
<?php include 'includes/sidebar.php'; ?>

<!-- JavaScript functions loaded early to ensure they're available -->
<script>
// Email System Functions - Loaded early to ensure availability
function testEmailSystem() {
    console.log('🧪 Testing email system...');
    
    // First test the simple JSON endpoint
    console.log('📡 Testing JSON endpoint: test_json.php');
    
    fetch('test_json.php')
    .then(response => {
        console.log('📡 Response status:', response.status);
        console.log('📡 Response headers:', response.headers);
        console.log('📡 Response URL:', response.url);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        return response.text().then(text => {
            console.log('📡 Raw response text:', text.substring(0, 200));
            
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('📡 JSON parse error:', e);
                console.error('📡 Full response text:', text);
                throw new Error('Invalid JSON response: ' + text.substring(0, 100));
            }
        });
    })
    .then(data => {
        console.log('✅ JSON test successful:', data);
        
        // Now test the email system
        return testEmailSystemInternal();
    })
    .catch(error => {
        console.error('❌ JSON test failed:', error);
        alert('❌ JSON system test failed: ' + error.message + '\n\nPlease check the console for details.');
    });
}

function testEmailSystemInternal() {
    // Test with a sample email
    const testEmail = 'paulj.candelario@gmail.com'; // Use your email for testing
    const testSubject = 'Test Email - Bago City Assessor Office';
    const testMessage = 'This is a test email to verify the email system is working.';
    
        console.log('📧 Testing email system with:', {
            testEmail,
            testSubject,
            testMessage
        });
    
    // Send test email via AJAX
    return fetch('test_email.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            to_email: testEmail,
            subject: testSubject,
            message: testMessage
        })
    })
    .then(response => {
        console.log('📧 Email test response status:', response.status);
        console.log('📧 Email test response headers:', response.headers);
        return response.text().then(text => {
            console.log('📧 Email test response text:', text);
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('📧 Failed to parse JSON response:', e);
                throw new Error('Invalid JSON response: ' + text.substring(0, 100));
            }
        });
    })
    .then(data => {
        if (data.success) {
            alert('✅ Test email sent successfully! Check the console for details.');
            console.log('Test email result:', data);
        } else {
            // Create detailed error message
            let errorMessage = '❌ Test email failed!\n\n';
            errorMessage += 'ERROR: ' + (data.error || 'Unknown error') + '\n\n';
            
            if (data.details && Array.isArray(data.details)) {
                errorMessage += 'DETAILS:\n';
                data.details.forEach(detail => {
                    errorMessage += '• ' + detail + '\n';
                });
                errorMessage += '\n';
            }
            
            if (data.solution) {
                errorMessage += 'SOLUTION:\n' + data.solution + '\n\n';
            }
            
            if (data.technical_error) {
                errorMessage += 'TECHNICAL ERROR:\n' + data.technical_error;
            }
            
            // Show detailed error in alert
            alert(errorMessage);
            
            // Also log to console for debugging
            console.error('Test email error details:', data);
            
            // Display error in the email configuration section
            showEmailError(data);
        }
    })
    .catch(error => {
        console.error('Test email error:', error);
        alert('❌ Test email failed: ' + error.message);
        
        // Display error in the email configuration section
        showEmailError({
            error: 'Network or JavaScript Error',
            details: ['Failed to communicate with the email server', 'Check your internet connection', 'Verify the server is running'],
            solution: 'Check your network connection and try again',
            technical_error: error.message
        });
    });
}

// Function to display email errors in the configuration section
function showEmailError(errorData) {
    const errorDisplay = document.getElementById('emailErrorDisplay');
    const errorContent = document.getElementById('emailErrorContent');
    
    if (errorDisplay && errorContent) {
        let errorHtml = '<strong>' + (errorData.error || 'Unknown Error') + '</strong><br><br>';
        
        if (errorData.details && Array.isArray(errorData.details)) {
            errorHtml += '<strong>Details:</strong><br>';
            errorData.details.forEach(detail => {
                errorHtml += '• ' + detail + '<br>';
            });
            errorHtml += '<br>';
        }
        
        if (errorData.solution) {
            errorHtml += '<strong>Solution:</strong><br>' + errorData.solution + '<br><br>';
        }
        
        if (errorData.technical_error) {
            errorHtml += '<strong>Technical Error:</strong><br>';
            errorHtml += '<code style="font-size: 12px;">' + errorData.technical_error + '</code>';
        }
        
        errorContent.innerHTML = errorHtml;
        errorDisplay.style.display = 'block';
        
        // Auto-hide after 30 seconds
        setTimeout(() => {
            errorDisplay.style.display = 'none';
        }, 30000);
    }
}

// Function to clear email error display
function clearEmailError() {
    const errorDisplay = document.getElementById('emailErrorDisplay');
    if (errorDisplay) {
        errorDisplay.style.display = 'none';
    }
}

function toggleEmailSystem() {
    console.log('🔄 Toggling email system...');
    
    // Toggle via AJAX
    fetch('toggle_email_system.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('✅ Email system toggled successfully! Please refresh the page to see the updated status.');
            console.log('Toggle result:', data);
        } else {
            alert('❌ Failed to toggle email system: ' + (data.error || 'Unknown error'));
            console.error('Toggle error:', data);
        }
    })
    .catch(error => {
        console.error('Toggle error:', error);
        alert('❌ Failed to toggle email system: ' + error.message);
    });
}

// NEW WORKING Approve Registration Function
function approveRegistration(id, ownerName) {
    console.log('✅ Approving registration:', id, ownerName);
    
    // Get modal elements
    let modal = document.getElementById('approvalModal');
    let registrationId = document.getElementById('registrationId');
    let actionType = document.getElementById('actionType');
    let modalTitle = document.getElementById('modalTitle');
    let submitBtn = document.getElementById('submitBtn');
    let registrationName = document.getElementById('registrationName');
    
    // Check if all elements exist, if not, try to create them
    if (!modal || !registrationId || !actionType || !modalTitle || !submitBtn || !registrationName) {
        console.warn('⚠️ Modal elements not found, attempting to create them...');
        createMissingModals();
        
        // Wait a bit and try again
        setTimeout(() => {
            approveRegistration(id, ownerName);
        }, 200);
        return;
    }
    
    // Set form values
    registrationId.value = id;
    actionType.value = 'approve';
    modalTitle.textContent = 'Approve Registration';
    submitBtn.className = 'btn btn-success';
    submitBtn.textContent = 'Approve Registration';
    registrationName.textContent = 'Processing registration for: ' + ownerName;
    
    // Debug: Log modal state before showing
    console.log('🔍 Modal state before showing:', {
        modal: modal,
        display: modal.style.display,
        classes: modal.className,
        zIndex: modal.style.zIndex
    });
    
    // Show modal using new system
    showModal('approvalModal');
    
    // Debug: Log modal state after showing
    setTimeout(() => {
        console.log('🔍 Modal state after showing:', {
            modal: modal,
            display: modal.style.display,
            classes: modal.className,
            zIndex: modal.style.zIndex
        });
    }, 100);
}

// NEW WORKING Decline Registration Function
function declineRegistration(id, ownerName) {
    console.log('✅ Declining registration:', id, ownerName);
    
    // Get modal elements
    let modal = document.getElementById('approvalModal');
    let registrationId = document.getElementById('registrationId');
    let actionType = document.getElementById('actionType');
    let modalTitle = document.getElementById('modalTitle');
    let submitBtn = document.getElementById('submitBtn');
    let registrationName = document.getElementById('registrationName');
    
    // Check if all elements exist, if not, try to create them
    if (!modal || !registrationId || !actionType || !modalTitle || !submitBtn || !registrationName) {
        console.warn('⚠️ Modal elements not found, attempting to create them...');
        createMissingModals();
        
        // Wait a bit and try again
        setTimeout(() => {
            declineRegistration(id, ownerName);
        }, 200);
        return;
    }
    
    // Set form values
    registrationId.value = id;
    actionType.value = 'decline';
    modalTitle.textContent = 'Decline Registration';
    submitBtn.className = 'btn btn-danger';
    submitBtn.textContent = 'Decline Registration';
    registrationName.textContent = 'Processing registration for: ' + ownerName;
    
    // Debug: Log modal state before showing
    console.log('🔍 Modal state before showing:', {
        modal: modal,
        display: modal.style.display,
        classes: modal.className,
        zIndex: modal.style.zIndex
    });
    
    // Show modal using new system
    showModal('approvalModal');
    
    // Debug: Log modal state after showing
    setTimeout(() => {
        console.log('🔍 Modal state after showing:', {
            modal: modal,
            display: modal.style.display,
            classes: modal.className,
            zIndex: modal.style.zIndex
        });
    }, 100);
}

// NEW WORKING View Registration Details Function
function viewRegistrationDetails(id) {
    console.log('✅ Viewing registration details:', id);
    
    // Get modal elements
    let modal = document.getElementById('detailsModal');
    let detailsContent = document.getElementById('detailsContent');
    
    // Check if elements exist, if not, try to create them
    if (!modal || !detailsContent) {
        console.warn('⚠️ Details modal elements not found, attempting to create them...');
        createMissingModals();
        
        // Wait a bit and try again
        setTimeout(() => {
            viewRegistrationDetails(id);
        }, 200);
        return;
    }
    
    // Show loading state
    detailsContent.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><p class="mt-2">Loading details...</p></div>';
    
    // Show modal using new system
    showModal('detailsModal');
    
    // Load registration details via AJAX
    fetch('get_registration_details.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                throw new Error(data.error);
            }
            if (detailsContent) {
                detailsContent.innerHTML = data.html;
            }
        })
        .catch(error => {
            if (detailsContent) {
                detailsContent.innerHTML = 
                    '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Error loading details: ' + error.message + '</div>';
            }
        });
}

// Filter Registrations Function
function filterRegistrations() {
    const searchTerm = document.getElementById('searchInput').value;
    const statusFilter = document.getElementById('statusFilter').value;
    
    // Build query parameters
    const params = new URLSearchParams();
    if (searchTerm) params.append('search', searchTerm);
    if (statusFilter && statusFilter !== 'pending') params.append('status', statusFilter);
    
    // Redirect to filtered results
    window.location.href = 'pending_registrations.php?' + params.toString();
}

// NEW WORKING MODAL SYSTEM FUNCTIONS
function showModal(modalId) {
    console.log('🚀 Showing modal:', modalId);
    
    const modal = document.getElementById(modalId);
    const backdrop = document.getElementById('modalBackdrop');
    
    if (!modal) {
        console.error('❌ Modal not found:', modalId);
        return;
    }
    
    // Show modal
    modal.style.display = 'block';
    modal.classList.add('show');
    modal.setAttribute('aria-hidden', 'false');
    
    // Show backdrop
    if (backdrop) {
        backdrop.style.display = 'block';
        backdrop.classList.add('show');
    }
    
    // Add body classes
    document.body.classList.add('modal-open');
    
    console.log('✅ Modal shown successfully:', modalId);
}

function hideModal(modalId) {
    console.log('🚀 Hiding modal:', modalId);
    
    const modal = document.getElementById(modalId);
    const backdrop = document.getElementById('modalBackdrop');
    
    if (!modal) {
        console.error('❌ Modal not found:', modalId);
        return;
    }
    
    // Hide modal
    modal.style.display = 'none';
    modal.classList.remove('show');
    modal.setAttribute('aria-hidden', 'true');
    
    // Hide backdrop
    if (backdrop) {
        backdrop.style.display = 'none';
        backdrop.classList.remove('show');
    }
    
    // Remove body classes
    document.body.classList.remove('modal-open');
    
    console.log('✅ Modal hidden successfully:', modalId);
}

function hideAllModals() {
    console.log('🚀 Hiding all modals');
    
    const modals = document.querySelectorAll('.modal');
    const backdrop = document.getElementById('modalBackdrop');
    
    modals.forEach(modal => {
        modal.style.display = 'none';
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
    });
    
    if (backdrop) {
        backdrop.style.display = 'none';
        backdrop.classList.remove('show');
    }
    
    document.body.classList.remove('modal-open');
    
    console.log('✅ All modals hidden');
}



console.log('✅ All action functions loaded successfully!');

// Debug test functions
function testModalSystem() {
    console.log('🧪 Testing modal system...');
    console.log('Available modals:', document.querySelectorAll('.modal').length);
    console.log('Modal backdrop:', document.getElementById('modalBackdrop'));
    console.log('Body classes:', document.body.className);
    
    // Test showing a simple alert
    alert('Modal system test - check console for details');
}

function testApproveModal() {
    console.log('🧪 Testing approve modal...');
    approveRegistration(999, 'Test User');
}

function testDeclineModal() {
    console.log('🧪 Testing decline modal...');
    declineRegistration(999, 'Test User');
}

function checkModalElements() {
    console.log('🔍 Checking modal elements...');
    const elements = [
        'approvalModal', 'detailsModal', 'modalBackdrop',
        'registrationId', 'actionType', 'modalTitle', 'submitBtn', 'registrationName'
    ];
    
    elements.forEach(id => {
        const element = document.getElementById(id);
        console.log(`${id}:`, element ? '✅ Found' : '❌ Missing', element);
    });
}

// Ensure functions are only called when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ DOM fully loaded - all functions are now safe to use');
    
        // Initialize modals with a small delay to ensure all elements are rendered
        setTimeout(() => {
    initializeModals();
        }, 100);
    
    // Also try again after a longer delay to ensure everything is loaded
    setTimeout(() => {
        console.log('🔄 Re-checking modals after delay...');
        initializeModals();
    }, 500);
    
    // Add backdrop click handler to close modals
    const backdrop = document.getElementById('modalBackdrop');
    if (backdrop) {
        backdrop.addEventListener('click', function() {
            hideAllModals();
        });
    }
});

// Function to initialize and verify modals
function initializeModals() {
    console.log('🔧 Initializing modals...');
    
        // Verify all required elements exist - with delay to ensure DOM is loaded
        setTimeout(() => {
    const requiredElements = [
        'registrationId', 'actionType', 'modalTitle', 'submitBtn', 
        'registrationName', 'detailsContent', 'approvalModal', 'detailsModal'
    ];
    
    const missingElements = requiredElements.filter(id => !document.getElementById(id));
    
    if (missingElements.length > 0) {
        console.warn('⚠️ Missing elements:', missingElements);
        console.log('🔍 Searching for modals in DOM...');
        
        // Check if modals exist anywhere in the DOM
        const allModals = document.querySelectorAll('.modal');
        console.log('Found modals:', allModals.length);
        allModals.forEach((modal, index) => {
            console.log(`Modal ${index}:`, modal.id, modal.className);
        });
        
        // Check if any elements with similar IDs exist
        const similarElements = document.querySelectorAll('[id*="registration"], [id*="modal"], [id*="action"]');
        console.log('Similar elements found:', similarElements.length);
        similarElements.forEach(el => {
            console.log('Similar element:', el.id, el.tagName);
        });
        
        // Check the entire body for any modal-related content
        console.log('🔍 Checking entire body for modal content...');
        const bodyHTML = document.body.innerHTML;
        if (bodyHTML.includes('approvalModal')) {
            console.log('✅ approvalModal found in body HTML');
        } else {
            console.log('❌ approvalModal NOT found in body HTML');
        }
        if (bodyHTML.includes('detailsModal')) {
            console.log('✅ detailsModal found in body HTML');
        } else {
            console.log('❌ detailsModal NOT found in body HTML');
        }
        
        // Try to force modal initialization
        console.log('🔄 Attempting to force modal initialization...');
        forceModalInit();
        
        // If still missing, try to create the modals dynamically
        if (missingElements.length > 0) {
            console.log('🔄 Creating missing modal elements dynamically...');
            createMissingModals();
        }
        
    } else {
        console.log('✅ All required modal elements found');
        console.log('🎉 Modals are ready to use!');
    }
        }, 500); // 500ms delay to ensure DOM is loaded
}

// Force modal initialization if elements are missing
function forceModalInit() {
    console.log('🔄 Force initializing modals...');
    
    // Check if Bootstrap is available
    if (typeof $ !== 'undefined' && $.fn && $.fn.modal) {
        console.log('✅ Bootstrap jQuery available');
        
        // Try to initialize modals manually
        try {
            $('.modal').modal({
                show: false,
                backdrop: true,
                keyboard: true
            });
            console.log('✅ Bootstrap modals initialized manually');
        } catch (e) {
            console.error('❌ Error initializing Bootstrap modals:', e);
        }
    } else {
        console.log('⚠️ Bootstrap jQuery not available, using vanilla JS fallback');
        
        // Add vanilla JS modal functionality
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            // Add click outside to close
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.style.display = 'none';
                    this.classList.remove('show');
                    document.body.classList.remove('modal-open');
                }
            });
            
            // Add close button functionality
            const closeBtn = modal.querySelector('.close');
            if (closeBtn) {
                closeBtn.addEventListener('click', function() {
                    modal.style.display = 'none';
                    modal.classList.remove('show');
                    document.body.classList.remove('modal-open');
                });
            }
        });
        
        console.log('✅ Vanilla JS modal fallback initialized');
    }
}

// Function to create missing modal elements dynamically
function createMissingModals() {
    console.log('🔧 Creating missing modal elements...');
    
    // Create approval modal if missing
    if (!document.getElementById('approvalModal')) {
        console.log('🔄 Creating approvalModal...');
        const approvalModal = document.createElement('div');
        approvalModal.id = 'approvalModal';
        approvalModal.className = 'modal';
        approvalModal.setAttribute('tabindex', '-1');
        approvalModal.setAttribute('role', 'dialog');
        approvalModal.setAttribute('aria-labelledby', 'modalTitle');
        approvalModal.setAttribute('aria-hidden', 'true');
        
        approvalModal.innerHTML = `
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Process Registration</h5>
                        <button type="button" class="close" onclick="hideModal('approvalModal')" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form method="POST" id="approvalForm">
                        <div class="modal-body">
                            <input type="hidden" name="registration_id" id="registrationId">
                            <input type="hidden" name="action" id="actionType">
                            
                            <div class="alert alert-info" id="registrationInfo">
                                <i class="fas fa-info-circle"></i> <span id="registrationName"></span>
                            </div>
                            
                            <div class="form-group">
                                <label for="admin_remarks">Admin Remarks (Optional)</label>
                                <textarea class="form-control" name="admin_remarks" id="admin_remarks" rows="3" 
                                          placeholder="Add any remarks or notes about this registration..."></textarea>
                            </div>
                            
                            <div id="registrationDetails"></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" onclick="hideModal('approvalModal')">Cancel</button>
                            <button type="submit" class="btn" id="submitBtn">Submit</button>
                        </div>
                    </form>
                </div>
            </div>
        `;
        
        document.body.appendChild(approvalModal);
        console.log('✅ approvalModal created and added to DOM');
    }
    
    // Create details modal if missing
    if (!document.getElementById('detailsModal')) {
        console.log('🔄 Creating detailsModal...');
        const detailsModal = document.createElement('div');
        detailsModal.id = 'detailsModal';
        detailsModal.className = 'modal';
        detailsModal.setAttribute('tabindex', '-1');
        detailsModal.setAttribute('role', 'dialog');
        detailsModal.setAttribute('aria-labelledby', 'detailsModalTitle');
        detailsModal.setAttribute('aria-hidden', 'true');
        
        detailsModal.innerHTML = `
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="detailsModalTitle">Registration Details</h5>
                        <button type="button" class="close" onclick="hideModal('detailsModal')" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body" id="detailsContent">
                        <!-- Details will be loaded here -->
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(detailsModal);
        console.log('✅ detailsModal created and added to DOM');
    }
    
    // Create modal backdrop if missing
    if (!document.getElementById('modalBackdrop')) {
        console.log('🔄 Creating modalBackdrop...');
        const backdrop = document.createElement('div');
        backdrop.id = 'modalBackdrop';
        backdrop.className = 'modal-backdrop';
        backdrop.style.display = 'none';
        document.body.appendChild(backdrop);
        console.log('✅ modalBackdrop created and added to DOM');
    }
    
    // Re-check if all elements now exist
    setTimeout(() => {
        const allElements = [
            'registrationId', 'actionType', 'modalTitle', 'submitBtn', 
            'registrationName', 'detailsContent', 'approvalModal', 'detailsModal', 'modalBackdrop'
        ];
        
        const stillMissing = allElements.filter(id => !document.getElementById(id));
        if (stillMissing.length === 0) {
            console.log('🎉 All modal elements successfully created!');
                // Re-initialize event listeners if function exists
                if (typeof initializeModalEventListeners === 'function') {
            initializeModalEventListeners();
                } else {
                    console.log('initializeModalEventListeners function not yet defined, will be called later');
                }
        } else {
            console.warn('⚠️ Still missing elements:', stillMissing);
        }
    }, 100);
}
</script>

<style>
            .container {
                max-width: 1200px;
                margin: 20px auto;
                padding: 20px;
            }
            
            .card {
                background: white;
    border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    overflow: hidden;
                margin-bottom: 30px;
            }
            
            .card-header {
                padding: 20px 25px;
                background: #f8f9fa;
                border-bottom: 1px solid #dee2e6;
                font-weight: 600;
                color: #333;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .card-title {
                margin: 0;
                font-size: 20px;
                font-weight: 600;
                color: #333;
            }
            
            .card-body {
                padding: 25px;
            }
            
            .table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
            }
            
            .table th,
            .table td {
                padding: 12px 15px;
                text-align: left;
                border-bottom: 1px solid #dee2e6;
                vertical-align: middle;
            }
            
            .table th {
                background: #f8f9fa;
                color: #333;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                font-size: 12px;
            }
            
            .table tr:hover {
                background: #f8f9fa;
                transition: background 0.2s ease;
            }
            
            .btn {
                padding: 8px 16px;
                border: none;
                border-radius: 6px;
                font-size: 14px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s ease;
                text-decoration: none;
                display: inline-block;
                margin: 2px;
            }
            
            .btn-primary {
                background: #007bff;
    color: white;
            }
            
            .btn-primary:hover {
                background: #0056b3;
                transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            }
            
            .btn-success {
                background: #28a745;
    color: white;
}

            .btn-success:hover {
                background: #218838;
                transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            }
            
            .btn-danger {
                background: #dc3545;
    color: white;
            }
            
            .btn-danger:hover {
                background: #c82333;
                transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            }
            
            .btn-info {
                background: #17a2b8;
    color: white;
            }
            
            .btn-info:hover {
                background: #138496;
                transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            }
            
            .btn-secondary {
                background: #6c757d;
    color: white;
            }
            
            .btn-secondary:hover {
                background: #5a6268;
                transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            }
            
            .modal {
                display: none;
                position: fixed;
                z-index: 1050;
                left: 0;
                top: 0;
                width: 100%;
                height: 100%;
                background-color: transparent;
            }
            
            .modal.show {
                display: block !important;
            }
            
            .modal-backdrop {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(0, 0, 0, 0.5);
                z-index: 1040;
                display: none;
            }
            
            .modal-backdrop.show {
                display: block !important;
            }
            
            /* Ensure modal content is visible */
            .modal.show .modal-content {
                display: block !important;
                visibility: visible !important;
                opacity: 1 !important;
            }
            
            .modal-content {
                background-color: white;
                margin: 5% auto;
                padding: 0;
                border-radius: 8px;
                width: 90%;
                max-width: 600px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
                animation: modalSlideIn 0.3s ease-out;
                position: relative;
                z-index: 1051;
            }
            
            @keyframes modalSlideIn {
                from {
                    opacity: 0;
                    transform: translateY(-50px);
                }

                to {
    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            .modal-header {
                padding: 20px 25px;
                background: #f8f9fa;
                border-bottom: 1px solid #dee2e6;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .modal-title {
                margin: 0;
                font-size: 18px;
                font-weight: 600;
                color: #333;
            }
            
            .close {
                color: #aaa;
                font-size: 28px;
                font-weight: bold;
                cursor: pointer;
                line-height: 1;
            }
            
            .close:hover {
                color: #333;
            }
            
            .modal-body {
                padding: 25px;
            }
            
            .modal-footer {
                padding: 20px 25px;
                background: #f8f9fa;
                border-top: 1px solid #dee2e6;
                text-align: right;
            }
            
            .form-group {
                margin-bottom: 20px;
            }
            
            .form-label {
                display: block;
                margin-bottom: 8px;
                font-weight: 600;
                color: #333;
                font-size: 14px;
            }
            
            .form-control {
                width: 100%;
                padding: 10px 12px;
                border: 1px solid #dee2e6;
                border-radius: 6px;
                font-size: 14px;
                transition: border-color 0.2s ease;
                background: white;
                color: #333;
                box-sizing: border-box;
            }
            
            .form-control:focus {
                outline: none;
                border-color: #007bff;
                box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
            }
            
            .form-control:disabled {
                background: #f8f9fa;
                color: #6c757d;
                cursor: not-allowed;
            }
            
            .alert {
                padding: 15px 20px;
                margin: 20px 0;
                border-radius: 6px;
                font-size: 14px;
    border: none;
                position: relative;
            }
            
            .alert-success {
                background: #d4edda;
                color: #155724;
                border-left: 4px solid #28a745;
            }
            
            .alert-danger {
                background: #f8d7da;
                color: #721c24;
                border-left: 4px solid #dc3545;
            }
            
            .alert-info {
                background: #d1ecf1;
                color: #0c5460;
                border-left: 4px solid #17a2b8;
            }
            
            .badge {
                display: inline-block;
                padding: 6px 12px;
                font-size: 11px;
                font-weight: 600;
                line-height: 1;
                text-align: center;
                white-space: nowrap;
                vertical-align: baseline;
                border-radius: 6px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            
            .badge-pending {
                background: #ffc107;
                color: #000;
            }
            
            .badge-approved {
                background: #28a745;
    color: white;
}

            .badge-declined {
                background: #dc3545;
                color: white;
            }
            
            .text-center {
                text-align: center;
            }
            
            .text-right {
                text-align: right;
            }
            
            .mb-3 {
                margin-bottom: 1rem;
            }
            
            .mt-3 {
                margin-top: 1rem;
            }
            
            .d-flex {
                display: flex;
            }
            
            .justify-content-between {
                justify-content: space-between;
            }
            
            .align-items-center {
                align-items: center;
            }
            
            .gap-2 {
                gap: 0.5rem;
            }
            
            @media (max-width: 768px) {
                .container {
                    margin: 10px;
                    padding: 15px;
                }
                
                .table {
                    font-size: 12px;
                }
                
                .table th,
                .table td {
                    padding: 8px 10px;
                }
                
                .btn {
                    padding: 6px 12px;
                    font-size: 12px;
                }
                
                .modal-content {
                    width: 95%;
                    margin: 10% auto;
                }
}

    /* Professional Registration Details Modal Styles */
    .registration-details-container {
        padding: 0;
    }

    .property-action-card {
        border: none;
        box-shadow: 0 4px 20px rgba(0, 123, 255, 0.15);
        border-radius: 12px;
        overflow: hidden;
    }

    .info-card {
        border: none;
        box-shadow: 0 2px 15px rgba(0, 0, 0, 0.08);
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 20px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .info-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 25px rgba(0, 0, 0, 0.12);
    }

    .card-header {
        padding: 15px 20px;
        border-bottom: none;
        font-weight: 600;
        font-size: 16px;
        text-transform: none;
        letter-spacing: 0.5px;
    }

    .bg-gradient-primary {
        background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    }

    .bg-gradient-info {
        background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    }

    .bg-gradient-success {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    }

    .bg-gradient-warning {
        background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
    }

    .bg-gradient-secondary {
        background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
    }

    .bg-gradient-dark {
        background: linear-gradient(135deg, #343a40 0%, #23272b 100%);
    }

    .bg-gradient-light {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        color: #495057 !important;
    }

    .info-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 15px;
    }

    .info-item {
        display: flex;
        flex-direction: column;
        padding: 12px 0;
        border-bottom: 1px solid #f1f3f4;
    }

    .info-item:last-child {
        border-bottom: none;
    }

    .info-label {
        font-weight: 600;
        color: #495057;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 5px;
    }

    .info-value {
        color: #212529;
        font-size: 14px;
        font-weight: 500;
        word-break: break-word;
    }

    .badge {
        display: inline-block;
        padding: 8px 16px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-radius: 20px;
        border: none;
    }

    .badge-action {
        background: linear-gradient(45deg, #007bff, #0056b3);
        color: white;
    }

    .badge-new {
        background: linear-gradient(45deg, #28a745, #20c997);
        color: white;
    }

    .badge-reason {
        background: linear-gradient(45deg, #17a2b8, #138496);
        color: white;
    }

    .badge-classification {
        background: linear-gradient(45deg, #ffc107, #e0a800);
        color: #212529;
    }

    .badge-status {
        padding: 6px 12px;
        font-size: 11px;
        border-radius: 15px;
    }

    .badge-warning {
        background: linear-gradient(45deg, #ffc107, #e0a800);
        color: #212529;
    }

    .badge-success {
        background: linear-gradient(45deg, #28a745, #20c997);
        color: white;
    }

    .badge-danger {
        background: linear-gradient(45deg, #dc3545, #c82333);
        color: white;
    }

    .boundaries-content,
    .remarks-content {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        border-left: 4px solid #007bff;
        font-size: 14px;
        line-height: 1.6;
        color: #495057;
    }

    .co-owners-table {
        margin: 0;
    }

    .co-owners-table thead th {
        background: #f8f9fa;
        color: #495057;
        font-weight: 600;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #dee2e6;
        padding: 12px 15px;
    }

    .co-owners-table tbody td {
        padding: 12px 15px;
        border-bottom: 1px solid #f1f3f4;
        font-size: 14px;
    }

    .co-owners-table tbody tr:hover {
        background-color: #f8f9fa;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .info-grid {
            grid-template-columns: 1fr;
        }

        .card-header {
            padding: 12px 15px;
            font-size: 14px;
        }

        .card-body {
            padding: 15px;
        }

        .info-item {
            padding: 10px 0;
        }

        .badge {
            padding: 6px 12px;
            font-size: 11px;
                }
}
</style>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><?php echo $page_title; ?></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <?php echo $_SESSION['success'];
                    unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <?php echo $_SESSION['error'];
                    unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- PIN Search Section -->
            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-search"></i> Search by PIN (Property Identification Number)</h3>
                </div>
                <div class="card-body">
                    <form id="pinSearchForm" class="form-inline">
                        <div class="form-group mr-3">
                            <label for="pinSearch" class="mr-2">Enter PIN:</label>
                            <input type="text" id="pinSearch" name="pin" class="form-control" placeholder="Property Identification Number" required>
                        </div>
                        <button type="submit" class="btn btn-info">
                            <i class="fas fa-search"></i> Search
                        </button>
                        <button type="button" class="btn btn-secondary ml-2" id="testPinBtn">
                            <i class="fas fa-bug"></i> Test
                        </button>
                    </form>
                    
                    <!-- Search Results -->
                    <div id="pinSearchResults" class="mt-3" style="display: none;">
                        <!-- Results will be displayed here -->
                    </div>
                </div>
            </div>


            

            
            <div class="card">
                <div class="card-header" style="background: #007bff !important; color: white !important;">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title" style="color: white !important;">Client Registration Requests</h3>
                        <div class="d-flex gap-2">
                            <select class="form-control form-control-sm" id="statusFilter" onchange="filterRegistrations()">
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="declined" <?php echo $status_filter === 'declined' ? 'selected' : ''; ?>>Declined</option>
                                <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All</option>
                            </select>
                            <div class="input-group input-group-sm" style="width: 250px;">
                                <input type="text" class="form-control" id="searchInput" placeholder="Search by name, PIN, TDN..." value="<?php echo htmlspecialchars($search); ?>">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-light" type="button" onclick="filterRegistrations()">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Registrations Table -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Owner Name</th>
                                    <th>Email</th>
                                    <th>PIN</th>
                                    <th>Property Action</th>
                                    <th>Property Details</th>
                                    <th>Co-Owners</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($registrations)): ?>
                                    <tr>
                                        <td colspan="10" class="text-center">
                                            No registrations found
                                            <?php if (isset($_SESSION['debug'])): ?>
                                                <br><small class="text-muted">Debug: Query returned <?php echo count($registrations); ?> results</small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($registrations as $reg): ?>
                                        <tr>
                                            <td><?php echo $reg['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($reg['fname'] . ' ' . $reg['lname']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($reg['address']); ?></small>
                                            </td>
                                            <td>
                                                <?php if (!empty($reg['email'])): ?>
                                                    <a href="mailto:<?php echo htmlspecialchars($reg['email']); ?>" class="text-primary">
                                                        <?php echo htmlspecialchars($reg['email']); ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">No email</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($reg['pin']); ?></td>
                                            <td>
                                                <?php if (!empty($reg['manage_property_action'])): ?>
                                                    <span class="badge badge-primary" style="background: linear-gradient(45deg, #007bff, #0056b3); color: white; padding: 4px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; text-transform: uppercase;">
                                                        <?php echo ucwords(str_replace('_', ' ', $reg['manage_property_action'])); ?>
                                                    </span>
                                                    <?php if (!empty($reg['revision_reason'])): ?>
                                                        <br><small class="text-muted"><?php echo ucwords(str_replace('_', ' ', $reg['revision_reason'])); ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">New Declaration</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($reg['kind_of_property']); ?></strong><br>
                                                <small><?php echo htmlspecialchars($reg['classification']); ?> - <?php echo htmlspecialchars($reg['barangay']); ?></small><br>
                                                <small>Area: <?php echo number_format($reg['area'], 2); ?> sq.m</small>
                                            </td>
                                            <td>
                                                <?php 
                                                $co_owners_display = '';
                                                
                                                // First check if we have co-owners from the co_owners table
                                                if (!empty($reg['co_owner_names']) && $reg['co_owner_names'] !== 'Co-owners in JSON data') {
                                                    $co_owners_display = $reg['co_owner_names'];
                                                }
                                                // If not, check JSON data
                                                elseif (!empty($reg['co_owners'])) {
                                                    $co_owners_json = json_decode($reg['co_owners'], true);
                                                    if (is_array($co_owners_json) && !empty($co_owners_json)) {
                                                        $co_owner_names = [];
                                                        foreach ($co_owners_json as $co_owner) {
                                                            if (!empty($co_owner['fname']) && !empty($co_owner['lname'])) {
                                                                $name = trim($co_owner['fname'] . ' ' . ($co_owner['mname'] ?? '') . ' ' . $co_owner['lname']);
                                                                $co_owner_names[] = $name;
                                                            }
                                                        }
                                                        $co_owners_display = implode(', ', $co_owner_names);
                                                    }
                                                }
                                                
                                                if (!empty($co_owners_display)): ?>
                                                    <span class="text-info"><?php echo htmlspecialchars($co_owners_display); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">None</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($reg['status'] === 'pending'): ?>
                                                    <span class="badge badge-warning">Pending</span>
                                                <?php elseif ($reg['status'] === 'approved'): ?>
                                                    <span class="badge badge-success">Approved</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Declined</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('M d, Y H:i', strtotime($reg['submitted_at'])); ?></td>
                                            <td>
                                                <div class="btn-group-vertical btn-group-sm" role="group">
                                                    <?php if ($reg['status'] === 'pending'): ?>
                                                        <button class="btn btn-success btn-sm mb-1" onclick="approveRegistration(<?php echo $reg['id']; ?>, '<?php echo htmlspecialchars($reg['fname'] . ' ' . $reg['lname']); ?>')">
                                                            <i class="fas fa-check"></i> Approve
                                                        </button>
                                                        <button class="btn btn-danger btn-sm mb-1" onclick="declineRegistration(<?php echo $reg['id']; ?>, '<?php echo htmlspecialchars($reg['fname'] . ' ' . $reg['lname']); ?>')">
                                                            <i class="fas fa-times"></i> Decline
                                                        </button>
                                                    <?php endif; ?>
                                                     <button class="btn btn-info btn-sm" onclick="viewRegistrationDetails(<?php echo $reg['id']; ?>)">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_records > 0): ?>
                        <div class="d-flex justify-content-between align-items-center mt-3 p-3 bg-light border rounded">
                            <div class="text-muted">
                                Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $records_per_page, $total_records); ?> 
                                of <?php echo $total_records; ?> registrations
                            </div>
                            <nav aria-label="Registration pagination">
                                <ul class="pagination mb-0">
                                    <!-- Previous button -->
                                    <?php if ($current_page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page - 1])); ?>">
                                                <i class="fas fa-chevron-left"></i> Previous
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <li class="page-item disabled">
                                            <span class="page-link"><i class="fas fa-chevron-left"></i> Previous</span>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <!-- Page numbers -->
                                    <?php
                                    $start_page = max(1, $current_page - 2);
                                    $end_page = min($total_pages, $current_page + 2);
                                    
                                    if ($start_page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>">1</a>
                                        </li>
                                        <?php if ($start_page > 2): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                                        <li class="page-item <?php echo $i === $current_page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($end_page < $total_pages): ?>
                                        <?php if ($end_page < $total_pages - 1): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>
                                        <?php endif; ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $total_pages])); ?>"><?php echo $total_pages; ?></a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <!-- Next button -->
                                    <?php if ($current_page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page + 1])); ?>">
                                                Next <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <li class="page-item disabled">
                                            <span class="page-link">Next <i class="fas fa-chevron-right"></i></span>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- NEW WORKING MODAL SYSTEM -->
<?php 
echo "<!-- PHP is working - Modal section reached -->";
error_log("Modal section reached in PHP");
?>

<!-- Dynamic modals are created by JavaScript - no static modals needed -->

<!-- Dynamic modals and backdrop are created by JavaScript -->



<!-- Event Listeners and Additional Functionality -->
<script>
// Add event listeners for search and filter
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, setting up event listeners...');
    
    // Add search functionality
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                filterRegistrations();
            }
        });
        console.log('Search input event listener added');
    }
    
    // Add filter functionality
    const statusFilter = document.getElementById('statusFilter');
    if (statusFilter) {
        statusFilter.addEventListener('change', filterRegistrations);
        console.log('Status filter event listener added');
    }

        // Add PIN search functionality
        const pinSearchForm = document.getElementById('pinSearchForm');
        console.log('PIN search form element:', pinSearchForm);
        if (pinSearchForm) {
            console.log('✅ PIN search form found, adding event listener...');
            pinSearchForm.addEventListener('submit', function(e) {
                e.preventDefault();
                console.log('PIN search form submitted');
                
                const pin = document.getElementById('pinSearch').value.trim();
                const resultsDiv = document.getElementById('pinSearchResults');
                
                if (!pin) {
                    alert('Please enter a PIN to search.');
                    return;
                }
                
                // Show loading state
                resultsDiv.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Searching for PIN: ' + pin + '</div>';
                resultsDiv.style.display = 'block';
                
                // Perform AJAX search
                console.log('Making AJAX request to search_pin.php with PIN:', pin);
                fetch('search_pin.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'pin=' + encodeURIComponent(pin)
                })
                .then(response => {
                    console.log('Response received, status:', response.status);
                    console.log('Response headers:', response.headers);
                    return response.text().then(text => {
                        console.log('Raw response text:', text);
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            console.error('JSON parse error:', e);
                            console.error('Response text that failed to parse:', text);
                            throw new Error('Invalid JSON response: ' + text.substring(0, 200));
                        }
                    });
                })
                .then(data => {
                    console.log('Parsed PIN search response:', data);
                    if (data.success) {
                        console.log('Search successful, displaying results...');
                        window.displayPinSearchResults(data);
                    } else {
                        console.log('Search failed:', data.error);
                        resultsDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> ' + (data.error || 'Search failed. Please try again.') + '</div>';
                    }
                })
                .catch(error => {
                    console.error('PIN search error:', error);
                    resultsDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Search failed: ' + error.message + '</div>';
                });
            });
            console.log('PIN search event listener added');
        }

        // Add test button event listener
        const testPinBtn = document.getElementById('testPinBtn');
        console.log('Test button element:', testPinBtn);
        if (testPinBtn) {
            testPinBtn.addEventListener('click', function() {
                console.log('Test button clicked');
                window.testPinSearch();
            });
            console.log('Test button event listener added');
    }
    
    // Test if functions are accessible
    console.log('Function test:');
    console.log('approveRegistration:', typeof approveRegistration);
    console.log('declineRegistration:', typeof declineRegistration);
    console.log('viewRegistrationDetails:', typeof viewRegistrationDetails);
    console.log('filterRegistrations:', typeof filterRegistrations);
        console.log('displayPinSearchResults:', typeof window.displayPinSearchResults);
        console.log('testPinSearch:', typeof window.testPinSearch);
    });

    // Function to display PIN search results - Make globally accessible
    window.displayPinSearchResults = function(data) {
        console.log('Displaying PIN search results:', data);
        const resultsDiv = document.getElementById('pinSearchResults');
        
        if (!resultsDiv) {
            console.error('❌ Results div not found!');
            return;
        }
        
        let html = '<div class="card">';
        html += '<div class="card-header bg-info text-white">';
        html += '<h5 class="mb-0"><i class="fas fa-search"></i> Search Results for PIN: <strong>' + data.pin + '</strong></h5>';
        html += '</div>';
        html += '<div class="card-body">';
        
        // Property Management Results
        html += '<div class="row mb-3">';
        html += '<div class="col-md-6">';
        html += '<h6><i class="fas fa-building text-primary"></i> Property Management</h6>';
        if (data.property_exists) {
            html += '<div class="alert alert-success">';
            html += '<i class="fas fa-check-circle"></i> <strong>Property Found!</strong><br>';
            html += '<strong>Owner:</strong> ' + data.property_details.owner_name + '<br>';
            html += '<strong>Classification:</strong> ' + data.property_details.classification + '<br>';
            html += '<strong>Area:</strong> ' + data.property_details.area + ' sqm<br>';
            html += '<strong>Barangay:</strong> ' + data.property_details.barangay + '<br>';
            html += '<strong>TDN:</strong> ' + data.property_details.tdn;
            html += '</div>';
        } else {
            html += '<div class="alert alert-warning">';
            html += '<i class="fas fa-exclamation-circle"></i> <strong>Property Not Found</strong><br>';
            html += 'This PIN does not exist in Property Management.';
            html += '</div>';
        }
        html += '</div>';
        
        // Owner Management Results
        html += '<div class="col-md-6">';
        html += '<h6><i class="fas fa-user text-success"></i> Owner Management</h6>';
        if (data.owner_exists) {
            html += '<div class="alert alert-success">';
            html += '<i class="fas fa-check-circle"></i> <strong>Owner Found!</strong><br>';
            html += '<strong>Name:</strong> ' + data.owner_details.owner_name + '<br>';
            html += '<strong>Address:</strong> ' + data.owner_details.address + '<br>';
            html += '<strong>Contact:</strong> ' + data.owner_details.contact + '<br>';
            html += '<strong>TIN:</strong> ' + data.owner_details.tin;
            html += '</div>';
        } else {
            html += '<div class="alert alert-warning">';
            html += '<i class="fas fa-exclamation-circle"></i> <strong>Owner Not Found</strong><br>';
            html += 'This PIN does not exist in Owner Management.';
            html += '</div>';
        }
        html += '</div>';
        html += '</div>';
        
        // Summary
        const propertyExists = data.property_exists;
        const ownerExists = data.owner_exists;
        
        html += '<div class="mt-3">';
        html += '<h6><i class="fas fa-info-circle text-info"></i> Summary</h6>';
        
        if (propertyExists && ownerExists) {
            html += '<div class="alert alert-success">';
            html += '<i class="fas fa-check-double"></i> <strong>Complete Record Found!</strong><br>';
            html += 'This PIN exists in both Property Management and Owner Management.';
            html += '</div>';
        } else if (propertyExists || ownerExists) {
            html += '<div class="alert alert-warning">';
            html += '<i class="fas fa-exclamation-triangle"></i> <strong>Partial Record Found</strong><br>';
            html += 'This PIN exists in only one of the management systems.';
            html += '</div>';
        } else {
            html += '<div class="alert alert-danger">';
            html += '<i class="fas fa-times-circle"></i> <strong>No Records Found</strong><br>';
            html += 'This PIN does not exist in either Property Management or Owner Management.';
            html += '</div>';
        }
        
        html += '</div>';
        html += '</div>';
        html += '</div>';
        
        resultsDiv.innerHTML = html;
        resultsDiv.style.display = 'block';
    }

    // Test function for debugging - Make globally accessible
    window.testPinSearch = function() {
        console.log('Testing PIN search functionality...');
        const resultsDiv = document.getElementById('pinSearchResults');
        
        if (!resultsDiv) {
            console.error('❌ Results div not found for test!');
            alert('Results div not found!');
            return;
        }
        
        // Test with a sample PIN
        const testPin = 'TEST123';
        resultsDiv.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Testing with PIN: ' + testPin + '</div>';
        resultsDiv.style.display = 'block';
        
        fetch('search_pin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'pin=' + encodeURIComponent(testPin)
        })
        .then(response => {
            console.log('Test response status:', response.status);
            return response.text().then(text => {
                console.log('Test raw response:', text);
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('Test JSON parse error:', e);
                    console.error('Test response text:', text);
                    throw new Error('Invalid JSON response');
                }
            });
        })
        .then(data => {
            console.log('Test parsed data:', data);
            if (data.success) {
                window.displayPinSearchResults(data);
            } else {
                resultsDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Test failed: ' + (data.error || 'Unknown error') + '</div>';
            }
        })
        .catch(error => {
            console.error('Test error:', error);
            resultsDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Test failed: ' + error.message + '</div>';
        });
    }

    // Initialize modal event listeners after all functions are defined
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof initializeModalEventListeners === 'function') {
                initializeModalEventListeners();
            }
        });
    } else {
        // Document is already loaded
        if (typeof initializeModalEventListeners === 'function') {
            initializeModalEventListeners();
        }
    }
</script>

<script>
// Function to initialize modal event listeners
function initializeModalEventListeners() {
    console.log('🔧 Initializing modal event listeners...');
    
// Add confirmation for approve/decline actions
    const approvalForm = document.getElementById('approvalForm');
    if (approvalForm) {
        approvalForm.addEventListener('submit', function(e) {
            const action = document.getElementById('actionType').value;
            const actionText = action === 'approve' ? 'approve' : 'decline';
            
            if (!confirm(`Are you sure you want to ${actionText} this registration? This action cannot be undone.`)) {
                e.preventDefault();
            }
        });
        console.log('✅ Approval form event listener added');
    }
    
    // NEW WORKING modal close functionality
    const closeButtons = document.querySelectorAll('.modal .close');
    closeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                hideModal(modal.id);
            }
        });
    });
    console.log('✅ Close button event listeners added');
    
    // Close modal when clicking outside
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                hideModal(this.id);
            }
        });
    });
    console.log('✅ Click outside modal event listeners added');
    
    // Close modal when pressing Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideAllModals();
        }
    });
    console.log('✅ Escape key event listener added');
    
    console.log('✅ All modal event listeners initialized');
}

// Add confirmation for approve/decline actions
document.addEventListener('DOMContentLoaded', function() {
        // Initialize event listeners immediately if function exists
        if (typeof initializeModalEventListeners === 'function') {
    initializeModalEventListeners();
        } else {
            console.log('initializeModalEventListeners not yet defined, will be called later');
        }
    
    // Also try to initialize after a delay to catch any dynamically created elements
    setTimeout(() => {
        console.log('🔄 Re-initializing event listeners after delay...');
            if (typeof initializeModalEventListeners === 'function') {
        initializeModalEventListeners();
            }
    }, 1000);
});

// Email functions are now loaded in the early script section above
</script>

</div> <!-- End content-wrapper -->
</div> <!-- End wrapper -->
</body>
<?php 
echo "<!-- Footer include reached -->";
error_log("Footer include reached in PHP");
include 'includes/footer.php'; 
echo "<!-- Footer include completed -->";
?>