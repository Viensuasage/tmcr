<?php
// Start output buffering to prevent any HTML output from interfering with JSON responses
ob_start();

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

// Email configuration - Hostinger SMTP
$email_config = [
    'smtp_host' => 'smtp.hostinger.com', // Hostinger SMTP server
    'smtp_port' => 587, // TLS port (try 465 for SSL if this fails)
    'smtp_username' => 'tmcr_info@bccbsis.com', // Your Hostinger email address
    'smtp_password' => 'v=IC1Tcc6Z7', // Your Hostinger email password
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
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; // Use TLS for Hostinger
        $mail->Port = $email_config['smtp_port'];
        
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

// Function to search for existing properties
function searchExistingProperties($pin, $tdn, $pdo) {
    $results = [];
    
    try {
        // Search by PIN
        if (!empty($pin)) {
            $pin_stmt = $pdo->prepare("
                SELECT p.*, o.Fname, o.Mname, o.Lname, o.Address, o.TIN
                FROM property p 
                JOIN owner o ON p.Owner_ID = o.Owner_ID 
                WHERE p.PIN = ? OR p.Property_Identification_No = ?
            ");
            $pin_stmt->execute([$pin, $pin]);
            $pin_results = $pin_stmt->fetchAll(PDO::FETCH_ASSOC);
            $results = array_merge($results, $pin_results);
        }
        
        // Search by TDN
        if (!empty($tdn)) {
            $tdn_stmt = $pdo->prepare("
                SELECT p.*, o.Fname, o.Mname, o.Lname, o.Address, o.TIN
                FROM property p 
                JOIN owner o ON p.Owner_ID = o.Owner_ID 
                WHERE p.TDN = ?
            ");
            $tdn_stmt->execute([$tdn]);
            $tdn_results = $tdn_stmt->fetchAll(PDO::FETCH_ASSOC);
            $results = array_merge($results, $tdn_results);
        }
        
        // Remove duplicates
        $results = array_unique($results, SORT_REGULAR);
        
    } catch (PDOException $e) {
        error_log("Error searching properties: " . $e->getMessage());
    }
    
    return $results;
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
        status ENUM('pending', 'approved', 'declined', 'needs_correction', 'cancelled') DEFAULT 'pending',
        admin_remarks TEXT,
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        processed_at TIMESTAMP NULL,
        processed_by INT,
        latitude DECIMAL(10,8),
        longitude DECIMAL(11,8),
        additional_properties TEXT,
        district VARCHAR(100),
        region VARCHAR(100),
        province VARCHAR(100),
        city VARCHAR(100),
        street_address TEXT,
        region_text VARCHAR(100),
        province_text VARCHAR(100),
        city_text VARCHAR(100),
        barangay_text VARCHAR(100),
        property_barangay VARCHAR(100),
        property_barangay_text VARCHAR(100),
        unit_value DECIMAL(15,2),
        total_land_value DECIMAL(15,2),
        tct_cloa_no VARCHAR(50),
        general_discretion VARCHAR(100),
        structure_type VARCHAR(100),
        building_permit_number VARCHAR(100),
        condominium_certificate VARCHAR(100),
        certificate_completion_issued VARCHAR(10),
        date_constructed_completed DATE,
        date_occupied DATE,
        building_age INT,
        number_of_storeys INT,
        area_1st_floor DECIMAL(10,2),
        area_2nd_floor DECIMAL(10,2),
        area_3rd_floor DECIMAL(10,2),
        area_4th_floor DECIMAL(10,2),
        total_area DECIMAL(10,2),
        structural_materials TEXT,
        submitted_by_owner_id INT NULL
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
    
    // Add owner_id column if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE co_owners ADD COLUMN IF NOT EXISTS owner_id INT NULL");
    } catch (PDOException $e) {
        error_log("owner_id column might already exist: " . $e->getMessage());
    }
    
    // Skip foreign key constraint for now to avoid errors
    // Foreign key constraints can be added later if needed
    
    // Add submitted_by_owner_id column if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS submitted_by_owner_id INT NULL");
    } catch (PDOException $e) {
        error_log("submitted_by_owner_id column might already exist: " . $e->getMessage());
    }
    
    // Skip foreign key constraint for now to avoid errors
    // Foreign key constraints can be added later if needed
    
    // Update status ENUM to include 'cancelled' status
    try {
        $pdo->exec("ALTER TABLE pending_registrations MODIFY COLUMN status ENUM('pending', 'approved', 'declined', 'needs_correction', 'cancelled') DEFAULT 'pending'");
        error_log("Status ENUM updated to include 'cancelled' status");
    } catch (PDOException $e) {
        error_log("Status ENUM might already be updated: " . $e->getMessage());
    }
    
} catch (Exception $e) {
    error_log("Error with pending_registrations table: " . $e->getMessage());
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}

// Check if user is logged in and has appropriate role
if (!isLoggedIn()) {
    header("Location: index.php");
    exit;
}

if (!in_array(getUserRole(), ['superadmin', 'admin'])) {
    $_SESSION['error'] = "Access denied. You don't have permission to view this page.";
    header("Location: dashboard.php");
    exit;
}

// Handle search action
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'search') {
    $pin = $_POST['pin'] ?? '';
    $tdn = $_POST['tdn'] ?? '';
    
    $results = searchExistingProperties($pin, $tdn, $pdo);
    
    if (empty($results)) {
        echo "No existing properties found with PIN: " . htmlspecialchars($pin) . " or TDN: " . htmlspecialchars($tdn);
    } else {
        foreach ($results as $property) {
            echo "<div style='border-bottom: 1px solid #ddd; padding: 10px 0;'>";
            echo "<strong>Property ID:</strong> " . htmlspecialchars($property['Property_ID']) . "<br>";
            echo "<strong>Owner:</strong> " . htmlspecialchars($property['Fname'] . ' ' . $property['Mname'] . ' ' . $property['Lname']) . "<br>";
            echo "<strong>PIN:</strong> " . htmlspecialchars($property['PIN'] ?: $property['Property_Identification_No']) . "<br>";
            echo "<strong>TDN:</strong> " . htmlspecialchars($property['TDN']) . "<br>";
            echo "<strong>Barangay:</strong> " . htmlspecialchars($property['Barangay']) . "<br>";
            echo "<strong>Area:</strong> " . htmlspecialchars($property['Area']) . " sq.m<br>";
            echo "<strong>Address:</strong> " . htmlspecialchars($property['Address']) . "<br>";
            echo "</div>";
        }
    }
    exit;
}


// Handle get registration details action
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'get_registration_details') {
    error_log("=== SERVER: get_registration_details action received ===");
    error_log("POST data: " . print_r($_POST, true));
    error_log("Registration ID from POST: " . ($_POST['registration_id'] ?? 'NOT SET'));
    
    // Function to convert absolute path to relative path (shared function)
    function getRelativePathFromDB($path) {
        if (empty($path)) {
            return '';
        }
        
        // Normalize slashes
        $normalized = str_replace('\\', '/', $path);
        $normalized = str_replace('\\/', '/', $normalized); // Clean escaped slashes
        $normalized = trim($normalized);
        
        // If it's already relative (starts with uploads/), return as-is (most common case)
        if (strpos($normalized, 'uploads/') === 0) {
            return $normalized;
        }
        
        // If it's an absolute path, convert to relative
        $doc_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
        if (!empty($doc_root) && strpos($normalized, $doc_root) === 0) {
            $relative = substr($normalized, strlen($doc_root));
            return ltrim($relative, '/');
        }
        
        // If path contains 'uploads/', extract from there
        $pos = strpos($normalized, 'uploads/');
        if ($pos !== false) {
            return substr($normalized, $pos);
        }
        
        // Return as-is (should already be relative)
        return $normalized;
    }
    
    $registration_id = $_POST['registration_id'] ?? '';
    
    // Validate registration ID
    if (empty($registration_id) || $registration_id === '0' || $registration_id === 0 || !is_numeric($registration_id) || $registration_id < 1) {
        error_log("Invalid registration ID: " . $registration_id);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid registration ID: ' . $registration_id]);
        exit;
    }
    
    error_log("Valid registration ID: " . $registration_id);
    
    try {
        // First, ensure the image columns exist in the database
        try {
            error_log("Attempting to add/upgrade image columns to database...");
            // Try to add as LONGTEXT first
            try {
                $result1 = $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS property_images LONGTEXT");
                $result2 = $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS id_image LONGTEXT");
                
                // Try to upgrade existing TEXT columns to LONGTEXT
                try {
                    $pdo->exec("ALTER TABLE pending_registrations MODIFY COLUMN property_images LONGTEXT");
                    $pdo->exec("ALTER TABLE pending_registrations MODIFY COLUMN id_image LONGTEXT");
                    error_log("Upgraded image columns to LONGTEXT to prevent truncation");
                } catch (Exception $e) {
                    // Columns might not exist or already be LONGTEXT
                }
            } catch (Exception $e) {
                error_log("Error adding LONGTEXT columns: " . $e->getMessage());
                // Fallback to TEXT if LONGTEXT fails
            $result1 = $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS property_images TEXT");
            $result2 = $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS id_image TEXT");
            }
            error_log("Column addition results: property_images=" . $result1 . ", id_image=" . $result2);
            
            // Check if there are any existing registrations with image data
            $check_images = $pdo->prepare("SELECT id, property_images, id_image FROM pending_registrations WHERE id = ?");
            $check_images->execute([$registration_id]);
            $image_data = $check_images->fetch(PDO::FETCH_ASSOC);
            
            error_log("Database check for registration $registration_id:");
            error_log("Property images in DB: " . ($image_data['property_images'] ?? 'NULL'));
            error_log("ID image in DB: " . ($image_data['id_image'] ?? 'NULL'));
            
            // Check if columns exist in the table
            $check_columns = $pdo->query("SHOW COLUMNS FROM pending_registrations LIKE 'property_images'");
            $property_images_column_exists = $check_columns->fetch();
            error_log("Property images column exists: " . ($property_images_column_exists ? 'YES' : 'NO'));
            
            $check_columns = $pdo->query("SHOW COLUMNS FROM pending_registrations LIKE 'id_image'");
            $id_image_column_exists = $check_columns->fetch();
            error_log("ID image column exists: " . ($id_image_column_exists ? 'YES' : 'NO'));
            
            // Show all columns in the table for debugging
            $all_columns = $pdo->query("SHOW COLUMNS FROM pending_registrations");
            $columns = $all_columns->fetchAll(PDO::FETCH_COLUMN);
            error_log("All columns in pending_registrations table: " . implode(', ', $columns));
            
        } catch (Exception $e) {
            error_log("Error adding image columns: " . $e->getMessage());
            error_log("Error details: " . $e->getTraceAsString());
            // Columns might already exist, continue
        }
        
        // First check if registration exists
        $check_exists = $pdo->prepare("SELECT id FROM pending_registrations WHERE id = ?");
        $check_exists->execute([$registration_id]);
        $exists = $check_exists->fetchColumn();
        
        if (!$exists) {
            error_log("Registration with ID $registration_id does not exist in database");
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Registration not found']);
            exit;
        }
        
        error_log("Registration exists, fetching details...");
        
        // Enhanced query to get registration details with better data handling
        // CRITICAL: First verify the columns exist and check raw data for machinery registrations
        try {
            $verify_cols = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'pending_registrations' AND COLUMN_NAME IN ('property_images', 'id_image', 'owner_id_image')");
            $verify_cols->execute();
            $existing_cols = $verify_cols->fetchAll(PDO::FETCH_COLUMN);
            error_log("Database columns check - Found columns: " . implode(', ', $existing_cols));
            
            // Direct query to check raw data for this registration
            $raw_check = $pdo->prepare("SELECT id, kind_of_property, property_images, id_image, owner_id_image, LENGTH(property_images) as prop_len, LENGTH(id_image) as id_len, LENGTH(owner_id_image) as owner_id_len FROM pending_registrations WHERE id = ?");
            $raw_check->execute([$registration_id]);
            $raw_data = $raw_check->fetch(PDO::FETCH_ASSOC);
            if ($raw_data) {
                error_log("=== DIRECT DATABASE CHECK FOR REGISTRATION ID " . $registration_id . " ===");
                error_log("Kind of Property: " . ($raw_data['kind_of_property'] ?? 'NULL'));
                error_log("property_images length in DB: " . ($raw_data['prop_len'] ?? 0));
                error_log("id_image length in DB: " . ($raw_data['id_len'] ?? 0));
                error_log("owner_id_image length in DB: " . ($raw_data['owner_id_len'] ?? 0));
                error_log("property_images value (first 200 chars): " . substr($raw_data['property_images'] ?? '', 0, 200));
                error_log("id_image value: " . ($raw_data['id_image'] ?? 'NULL'));
                error_log("owner_id_image value: " . ($raw_data['owner_id_image'] ?? 'NULL'));
                if (($raw_data['kind_of_property'] ?? '') === 'Machinery') {
                    error_log("🔧 MACHINERY: Direct DB check shows:");
                    error_log("   property_images exists: " . (isset($raw_data['property_images']) ? 'YES' : 'NO'));
                    error_log("   id_image exists: " . (isset($raw_data['id_image']) ? 'YES' : 'NO'));
                    error_log("   owner_id_image exists: " . (isset($raw_data['owner_id_image']) ? 'YES' : 'NO'));
                    error_log("   property_images is NULL: " . ($raw_data['property_images'] === null ? 'YES' : 'NO'));
                    error_log("   id_image is NULL: " . ($raw_data['id_image'] === null ? 'YES' : 'NO'));
                    error_log("   owner_id_image is NULL: " . ($raw_data['owner_id_image'] === null ? 'YES' : 'NO'));
                }
                error_log("==========================================");
            }
        } catch (Exception $e) {
            error_log("⚠️ Could not verify database columns: " . $e->getMessage());
        }
        
        $stmt = $pdo->prepare("
            SELECT 
                pr.*,
                pr.property_images,
                pr.id_image,
                pr.owner_id_image,
                CASE 
                    WHEN pr.unit_value IS NOT NULL AND pr.unit_value > 0 THEN pr.unit_value
                    WHEN pr.area IS NOT NULL AND pr.area > 0 THEN pr.area * 1000
                    ELSE 0
                END as unit_value,
                COALESCE(pr.actual_use, 'Not specified') as actual_use,
                CASE 
                    WHEN pr.total_land_value IS NOT NULL AND pr.total_land_value > 0 THEN pr.total_land_value
                    WHEN pr.area IS NOT NULL AND pr.area > 0 THEN pr.area * 1000
                    ELSE 0
                END as total_land_value,
                COALESCE(
                    GROUP_CONCAT(
                        CONCAT(
                            COALESCE(co.fname, ''), ' ', 
                            COALESCE(co.mname, ''), ' ', 
                            COALESCE(co.lname, '')
                        ) SEPARATOR ', '
                    ),
                    CASE 
                        WHEN pr.co_owners IS NOT NULL AND pr.co_owners != '' AND pr.co_owners != '[]' AND pr.co_owners != 'null' 
                        THEN 'Co-owners in JSON data'
                        ELSE 'None'
                    END
                ) as co_owner_names
            FROM pending_registrations pr
            LEFT JOIN co_owners co ON pr.id = co.registration_id
            WHERE pr.id = ?
            GROUP BY pr.id
        ");
        $stmt->execute([$registration_id]);
        $registration = $stmt->fetch(PDO::FETCH_ASSOC);
        
        error_log("Query executed, registration fetched: " . ($registration ? 'YES' : 'NO'));
        
        if ($registration) {
            // Debug logging for image data
            $kind_of_property = $registration['kind_of_property'] ?? 'Unknown';
            error_log("Registration ID: " . $registration_id);
            error_log("Kind of Property: " . $kind_of_property);
            error_log("Property Images: " . ($registration['property_images'] ?? 'NULL'));
            error_log("ID Image: " . ($registration['id_image'] ?? 'NULL'));
            error_log("Owner ID Image: " . ($registration['owner_id_image'] ?? 'NULL'));
            error_log("All registration keys: " . implode(', ', array_keys($registration)));
            
            // CRITICAL: Special logging for Machinery registrations right after query
            if ($kind_of_property === 'Machinery') {
                error_log("🔧🔧🔧 MACHINERY REGISTRATION - RAW DATA FROM DATABASE 🔧🔧🔧");
                error_log("   Registration ID: " . $registration_id);
                error_log("   property_images (raw): " . var_export($registration['property_images'] ?? null, true));
                error_log("   id_image (raw): " . var_export($registration['id_image'] ?? null, true));
                error_log("   owner_id_image (raw): " . var_export($registration['owner_id_image'] ?? null, true));
                error_log("   property_images type: " . gettype($registration['property_images'] ?? null));
                error_log("   id_image type: " . gettype($registration['id_image'] ?? null));
                error_log("   owner_id_image type: " . gettype($registration['owner_id_image'] ?? null));
                error_log("   property_images length: " . (is_string($registration['property_images'] ?? null) ? strlen($registration['property_images']) : 'N/A'));
                error_log("   id_image length: " . (is_string($registration['id_image'] ?? null) ? strlen($registration['id_image']) : 'N/A'));
                error_log("   owner_id_image length: " . (is_string($registration['owner_id_image'] ?? null) ? strlen($registration['owner_id_image']) : 'N/A'));
                error_log("   Has property_images key: " . (isset($registration['property_images']) ? 'YES' : 'NO'));
                error_log("   Has id_image key: " . (isset($registration['id_image']) ? 'YES' : 'NO'));
                error_log("   Has owner_id_image key: " . (isset($registration['owner_id_image']) ? 'YES' : 'NO'));
            }
            
            // Enhanced debugging for image fields
            error_log("=== IMAGE FIELDS DEBUG ===");
            error_log("Property Images Type: " . gettype($registration['property_images'] ?? null));
            error_log("Property Images Length: " . strlen($registration['property_images'] ?? ''));
            error_log("Property Images Empty: " . (empty($registration['property_images']) ? 'YES' : 'NO'));
            error_log("Property Images Value: " . ($registration['property_images'] ?? 'NULL'));
            error_log("ID Image Type: " . gettype($registration['id_image'] ?? null));
            error_log("ID Image Length: " . strlen($registration['id_image'] ?? ''));
            error_log("ID Image Empty: " . (empty($registration['id_image']) ? 'YES' : 'NO'));
            error_log("ID Image Value: " . ($registration['id_image'] ?? 'NULL'));
            error_log("Owner ID Image Type: " . gettype($registration['owner_id_image'] ?? null));
            error_log("Owner ID Image Length: " . strlen($registration['owner_id_image'] ?? ''));
            error_log("Owner ID Image Empty: " . (empty($registration['owner_id_image']) ? 'YES' : 'NO'));
            error_log("Owner ID Image Value: " . ($registration['owner_id_image'] ?? 'NULL'));
            
            // Check all available fields in the registration data
            error_log("=== ALL REGISTRATION FIELDS ===");
            foreach ($registration as $key => $value) {
                if (strpos($key, 'image') !== false || strpos($key, 'photo') !== false || strpos($key, 'upload') !== false) {
                    error_log("Image-related field '$key': " . (is_string($value) ? $value : gettype($value)));
                }
            }
            error_log("=========================");
            
            // Debug logging
            error_log("Registration data retrieved for ID: " . $registration_id);
            error_log("Unit value: " . ($registration['unit_value'] ?? 'NULL'));
            error_log("Total land value: " . ($registration['total_land_value'] ?? 'NULL'));
            error_log("Area: " . ($registration['area'] ?? 'NULL'));
            error_log("Co-owner names: " . ($registration['co_owner_names'] ?? 'NULL'));
            error_log("Co-owners JSON: " . ($registration['co_owners'] ?? 'NULL'));
            
            // property_images is stored as JSON string in DB, decode it so JS receives an array
            // Also convert any absolute paths to relative paths and update the database
            // CRITICAL: Check for empty string, null, '[]', and 'null' string (same as JavaScript check)
            $property_images_raw = $registration['property_images'] ?? null;
            $is_empty = empty($property_images_raw) || 
                       (is_string($property_images_raw) && 
                        (trim($property_images_raw) === '' || 
                         trim($property_images_raw) === '[]' || 
                         strtolower(trim($property_images_raw)) === 'null'));
            
            if (!$is_empty) {
                $original_value = $property_images_raw;
                error_log("Property Images Raw from DB (ID " . $registration['id'] . "): " . var_export($original_value, true));
                error_log("Property Images Type from DB: " . gettype($original_value));
                error_log("Property Images Length: " . (is_string($original_value) ? strlen($original_value) : 'N/A'));
                
                // First, try direct json_decode
                $decoded_images = json_decode($registration['property_images'], true);
                
                // Check if decode was successful
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_images)) {
                    // Successfully decoded - convert absolute paths to relative paths
                    foreach ($decoded_images as &$img_path) {
                        // Clean escaped slashes
                        $img_path = str_replace('\\/', '/', $img_path);
                        // Ensure no leading/trailing spaces
                        $img_path = trim($img_path);
                        // Convert absolute paths to relative paths
                        $img_path = getRelativePathFromDB($img_path);
                    }
                    unset($img_path); // Break reference
                    
                    $registration['property_images'] = $decoded_images;
                    error_log("✅ Decoded property_images to array with " . count($decoded_images) . " items");
                    error_log("   Images (converted to relative): " . implode(', ', $decoded_images));
                    
                    // Check if any paths were converted (had absolute paths)
                    $original_decoded = json_decode($original_value, true);
                    $has_absolute_paths = false;
                    if (is_array($original_decoded) && count($original_decoded) === count($decoded_images)) {
                        foreach ($original_decoded as $idx => $orig_path) {
                            if ($orig_path !== $decoded_images[$idx]) {
                                $has_absolute_paths = true;
                                break;
                            }
                        }
                    }
                    
                    // If paths were converted, update the database to store relative paths
                    if ($has_absolute_paths) {
                        try {
                            $updated_json = json_encode($decoded_images, JSON_UNESCAPED_SLASHES);
                            $update_paths = $pdo->prepare("UPDATE pending_registrations SET property_images = ? WHERE id = ?");
                            $update_paths->bindValue(1, $updated_json, PDO::PARAM_STR);
                            $update_paths->bindValue(2, $registration_id, PDO::PARAM_INT);
                            $update_paths->execute();
                            error_log("✅ Updated property_images in database with relative paths for registration ID: " . $registration_id);
                        } catch (Exception $e) {
                            error_log("⚠️ Could not update property_images paths in database: " . $e->getMessage());
                        }
                    }
                } else {
                    // Failed to decode - try alternative methods
                    error_log("⚠️ Failed to decode property_images JSON: " . json_last_error_msg());
                    error_log("   Attempting alternative parsing...");
                    
                    // Try stripping any extra characters and re-decoding
                    $cleaned = trim($original_value);
                    $cleaned = trim($cleaned, '"'); // Remove surrounding quotes if present
                    $cleaned = str_replace('\\/', '/', $cleaned); // Normalize slashes
                    
                    $decoded_images = json_decode($cleaned, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_images)) {
                        // Convert absolute paths to relative paths
                        foreach ($decoded_images as &$img_path) {
                            $img_path = getRelativePathFromDB($img_path);
                        }
                        unset($img_path);
                        $registration['property_images'] = $decoded_images;
                        error_log("✅ Successfully decoded after cleanup with " . count($decoded_images) . " items (paths converted to relative)");
                        
                        // Update database with relative paths
                        try {
                            $updated_json = json_encode($decoded_images, JSON_UNESCAPED_SLASHES);
                            $update_paths = $pdo->prepare("UPDATE pending_registrations SET property_images = ? WHERE id = ?");
                            $update_paths->bindValue(1, $updated_json, PDO::PARAM_STR);
                            $update_paths->bindValue(2, $registration_id, PDO::PARAM_INT);
                            $update_paths->execute();
                            error_log("✅ Updated property_images in database with relative paths (after cleanup) for registration ID: " . $registration_id);
                        } catch (Exception $e) {
                            error_log("⚠️ Could not update property_images paths in database: " . $e->getMessage());
                        }
                    } else {
                        // Last resort: try to manually parse if it looks like an array string
                        if (preg_match('/\[.*\]/', $cleaned)) {
                            error_log("⚠️ Attempting manual array extraction from: " . $cleaned);
                            // Extract paths from string format like ["path1", "path2"]
                            if (preg_match_all('/"([^"]+)"/', $cleaned, $matches)) {
                                // Convert absolute paths to relative paths
                                $extracted_paths = [];
                                foreach ($matches[1] as $path) {
                                    $extracted_paths[] = getRelativePathFromDB($path);
                                }
                                $registration['property_images'] = $extracted_paths;
                                error_log("✅ Manually extracted " . count($extracted_paths) . " image paths (converted to relative)");
                                
                                // Update database with relative paths
                                try {
                                    $updated_json = json_encode($extracted_paths, JSON_UNESCAPED_SLASHES);
                                    $update_paths = $pdo->prepare("UPDATE pending_registrations SET property_images = ? WHERE id = ?");
                                    $update_paths->bindValue(1, $updated_json, PDO::PARAM_STR);
                                    $update_paths->bindValue(2, $registration_id, PDO::PARAM_INT);
                                    $update_paths->execute();
                                    error_log("✅ Updated property_images in database with relative paths (after manual extraction) for registration ID: " . $registration_id);
                                } catch (Exception $e) {
                                    error_log("⚠️ Could not update property_images paths in database: " . $e->getMessage());
                                }
                            } else {
                                error_log("❌ Could not extract image paths");
                                $registration['property_images'] = [];
                            }
                        } else {
                            error_log("❌ Could not decode property_images - setting to empty array");
                            $registration['property_images'] = [];
                        }
                    }
                }
            } else {
                $registration['property_images'] = []; // Ensure it's an array, not null
                $kind_of_property = $registration['kind_of_property'] ?? 'Unknown';
                error_log("Property images empty/null for registration ID " . $registration['id'] . " (Kind: " . $kind_of_property . ")");
                if ($kind_of_property === 'Machinery') {
                    error_log("🔧 MACHINERY: property_images field is empty in database");
                    error_log("   Raw value from DB: " . var_export($property_images_raw, true));
                    error_log("   This means images were not saved during registration submission");
                }
            }
            
            // id_image is stored as string in DB, keep it as string (not JSON array)
            // Convert absolute path to relative if needed and update database
            $original_id_image = $registration['id_image'] ?? null;
            
            // CRITICAL: Enhanced ID image handling - same as building registration
            $kind_of_property = $registration['kind_of_property'] ?? 'Unknown';
            error_log("=== ID IMAGE RETRIEVAL ===");
            error_log("Registration ID: " . $registration_id);
            error_log("Kind of Property: " . $kind_of_property);
            error_log("Original id_image from DB: " . ($original_id_image !== null ? $original_id_image : 'NULL'));
            error_log("id_image type: " . gettype($original_id_image));
            error_log("id_image length: " . (is_string($original_id_image) ? strlen($original_id_image) : 'N/A'));
            
            // CRITICAL: Special logging for Machinery registrations
            if ($kind_of_property === 'Machinery') {
                error_log("🔧 MACHINERY: Checking ID image retrieval");
                error_log("   Raw id_image from DB: " . var_export($original_id_image, true));
                error_log("   Is null: " . ($original_id_image === null ? 'YES' : 'NO'));
                error_log("   Is empty string: " . (is_string($original_id_image) && trim($original_id_image) === '' ? 'YES' : 'NO'));
                error_log("   Is 'null' string: " . (is_string($original_id_image) && strtolower(trim($original_id_image)) === 'null' ? 'YES' : 'NO'));
            }
            
            // Normalize null, empty string, or string "null" to empty string
            if ($original_id_image === null || 
                (is_string($original_id_image) && (trim($original_id_image) === '' || 
                 strtolower(trim($original_id_image)) === 'null'))) {
                $registration['id_image'] = ''; // Always use empty string, never null or "null"
                error_log("ID image normalized to empty string (was null/empty/null string) for registration ID: " . $registration_id);
                if ($kind_of_property === 'Machinery') {
                    error_log("🔧 MACHINERY: ID image was empty/null in database - this means it was not saved during registration");
                }
            } else if (!empty($registration['id_image']) && is_string($registration['id_image'])) {
                // Convert absolute path to relative path if needed
                $relative_id_image = getRelativePathFromDB($registration['id_image']);
                
                // CRITICAL: If getRelativePathFromDB returns empty but original is not empty,
                // it means the path is already relative - use original
                if (empty($relative_id_image) && !empty($original_id_image)) {
                    // Path is already relative (starts with uploads/), use as-is
                    $relative_id_image = trim($original_id_image);
                    error_log("getRelativePathFromDB returned empty, but original is not empty - using original (already relative): " . $relative_id_image);
                }
                
                $registration['id_image'] = $relative_id_image;
                error_log("Final id_image (after conversion): " . ($registration['id_image'] ?: 'EMPTY'));
                
                // If path was converted (from absolute to relative), update database
                if ($original_id_image !== $relative_id_image && !empty($relative_id_image) && !empty($original_id_image)) {
                    try {
                        $update_id = $pdo->prepare("UPDATE pending_registrations SET id_image = ? WHERE id = ?");
                        $update_id->bindValue(1, $relative_id_image, PDO::PARAM_STR);
                        $update_id->bindValue(2, $registration_id, PDO::PARAM_INT);
                        $update_id->execute();
                        error_log("✅ Updated id_image in database with relative path for registration ID: " . $registration_id);
                    } catch (Exception $e) {
                        error_log("⚠️ Could not update id_image path in database: " . $e->getMessage());
                    }
                }
            } else {
                $registration['id_image'] = ''; // Ensure empty string, not null
                error_log("ID image is invalid/empty in database for registration ID: " . $registration_id);
            }
            
            error_log("Final registration['id_image']: '" . ($registration['id_image'] ?: 'EMPTY') . "' (type: " . gettype($registration['id_image']) . ")");
            error_log("============================");
            
            // Handle owner_id_image - same as id_image
            $original_owner_id_image = $registration['owner_id_image'] ?? null;
            error_log("=== OWNER ID IMAGE RETRIEVAL ===");
            error_log("Registration ID: " . $registration_id);
            error_log("Kind of Property: " . $kind_of_property);
            error_log("Original owner_id_image from DB: " . ($original_owner_id_image !== null ? $original_owner_id_image : 'NULL'));
            error_log("owner_id_image type: " . gettype($original_owner_id_image));
            error_log("owner_id_image length: " . (is_string($original_owner_id_image) ? strlen($original_owner_id_image) : 'N/A'));
            
            // CRITICAL: Special logging for Machinery registrations
            if ($kind_of_property === 'Machinery') {
                error_log("🔧 MACHINERY: Checking Owner ID image retrieval");
                error_log("   Raw owner_id_image from DB: " . var_export($original_owner_id_image, true));
                error_log("   Is null: " . ($original_owner_id_image === null ? 'YES' : 'NO'));
                error_log("   Is empty string: " . (is_string($original_owner_id_image) && trim($original_owner_id_image) === '' ? 'YES' : 'NO'));
                error_log("   Is 'null' string: " . (is_string($original_owner_id_image) && strtolower(trim($original_owner_id_image)) === 'null' ? 'YES' : 'NO'));
            }
            
            // Normalize null, empty string, or string "null" to empty string
            if ($original_owner_id_image === null || 
                (is_string($original_owner_id_image) && (trim($original_owner_id_image) === '' || 
                 strtolower(trim($original_owner_id_image)) === 'null'))) {
                $registration['owner_id_image'] = ''; // Always use empty string, never null or "null"
                error_log("Owner ID image normalized to empty string (was null/empty/null string) for registration ID: " . $registration_id);
                if ($kind_of_property === 'Machinery') {
                    error_log("🔧 MACHINERY: Owner ID image was empty/null in database - this means it was not saved during registration");
                }
            } else if (!empty($registration['owner_id_image']) && is_string($registration['owner_id_image'])) {
                // Convert absolute path to relative path if needed
                $relative_owner_id_image = getRelativePathFromDB($registration['owner_id_image']);
                
                // CRITICAL: If getRelativePathFromDB returns empty but original is not empty,
                // it means the path is already relative - use original
                if (empty($relative_owner_id_image) && !empty($original_owner_id_image)) {
                    // Path is already relative (starts with uploads/), use as-is
                    $relative_owner_id_image = trim($original_owner_id_image);
                    error_log("getRelativePathFromDB returned empty, but original is not empty - using original (already relative): " . $relative_owner_id_image);
                }
                
                $registration['owner_id_image'] = $relative_owner_id_image;
                error_log("Final owner_id_image (after conversion): " . ($registration['owner_id_image'] ?: 'EMPTY'));
                
                // If path was converted (from absolute to relative), update database
                if ($original_owner_id_image !== $relative_owner_id_image && !empty($relative_owner_id_image) && !empty($original_owner_id_image)) {
                    try {
                        $update_owner_id = $pdo->prepare("UPDATE pending_registrations SET owner_id_image = ? WHERE id = ?");
                        $update_owner_id->bindValue(1, $relative_owner_id_image, PDO::PARAM_STR);
                        $update_owner_id->bindValue(2, $registration_id, PDO::PARAM_INT);
                        $update_owner_id->execute();
                        error_log("✅ Updated owner_id_image in database with relative path for registration ID: " . $registration_id);
                    } catch (Exception $e) {
                        error_log("⚠️ Could not update owner_id_image path in database: " . $e->getMessage());
                    }
                }
            } else {
                $registration['owner_id_image'] = ''; // Ensure empty string, not null
                error_log("Owner ID image is invalid/empty in database for registration ID: " . $registration_id);
            }
            
            error_log("Final registration['owner_id_image']: '" . ($registration['owner_id_image'] ?: 'EMPTY') . "' (type: " . gettype($registration['owner_id_image']) . ")");
            error_log("============================");
            
            // CRITICAL: Ensure property_images is always an array (never null or empty string)
            if (!is_array($registration['property_images'])) {
                error_log("⚠️ WARNING: property_images is not an array! Type: " . gettype($registration['property_images']));
                $registration['property_images'] = [];
            }
            
            // CRITICAL: Ensure id_image is always a string (never null)
            if ($registration['id_image'] === null) {
                $registration['id_image'] = '';
            }
            
            // CRITICAL: Ensure owner_id_image is always a string (never null)
            if ($registration['owner_id_image'] === null) {
                $registration['owner_id_image'] = '';
            }
            
            // CRITICAL: Ensure id_image is always included in response (even if empty)
            // Normalize null, empty, or string "null" to empty string for consistent handling
            if (!isset($registration['id_image']) || 
                $registration['id_image'] === null ||
                (is_string($registration['id_image']) && (trim($registration['id_image']) === '' || strtolower(trim($registration['id_image'])) === 'null'))) {
                $registration['id_image'] = ''; // Always empty string, never null or "null"
                if (!isset($registration['id_image'])) {
                    error_log("⚠️ WARNING: id_image was not set in registration array, setting to empty string");
                } else {
                    error_log("ℹ️ id_image normalized from null/empty/null string to empty string");
                }
            }
            
            // CRITICAL: Ensure owner_id_image is always included in response (even if empty)
            if (!isset($registration['owner_id_image']) || 
                $registration['owner_id_image'] === null ||
                (is_string($registration['owner_id_image']) && (trim($registration['owner_id_image']) === '' || strtolower(trim($registration['owner_id_image'])) === 'null'))) {
                $registration['owner_id_image'] = ''; // Always empty string, never null or "null"
                if (!isset($registration['owner_id_image'])) {
                    error_log("⚠️ WARNING: owner_id_image was not set in registration array, setting to empty string");
                } else {
                    error_log("ℹ️ owner_id_image normalized from null/empty/null string to empty string");
                }
            }
            
            // Additional debug logging before sending response
            error_log("=== FINAL RESPONSE DATA ===");
            error_log("Registration ID: " . $registration_id);
            error_log("Kind of Property: " . ($registration['kind_of_property'] ?? 'NOT SET'));
            error_log("Property images type: " . gettype($registration['property_images']));
            error_log("Property images count: " . (is_array($registration['property_images']) ? count($registration['property_images']) : 'N/A'));
            
            // CRITICAL: Special logging for Machinery registrations
            if (($registration['kind_of_property'] ?? '') === 'Machinery') {
                error_log("🔧🔧🔧 MACHINERY REGISTRATION - FINAL DATA BEFORE JSON ENCODING 🔧🔧🔧");
                error_log("   Registration ID: " . $registration_id);
                error_log("   property_images: " . (is_array($registration['property_images']) ? json_encode($registration['property_images'], JSON_UNESCAPED_SLASHES) : var_export($registration['property_images'], true)));
                error_log("   property_images is array: " . (is_array($registration['property_images']) ? 'YES' : 'NO'));
                error_log("   property_images count: " . (is_array($registration['property_images']) ? count($registration['property_images']) : 'N/A'));
                error_log("   id_image: " . var_export($registration['id_image'] ?? null, true));
                error_log("   owner_id_image: " . var_export($registration['owner_id_image'] ?? null, true));
                error_log("   id_image type: " . gettype($registration['id_image'] ?? null));
                error_log("   owner_id_image type: " . gettype($registration['owner_id_image'] ?? null));
                error_log("   id_image length: " . (is_string($registration['id_image'] ?? null) ? strlen($registration['id_image']) : 'N/A'));
                error_log("   owner_id_image length: " . (is_string($registration['owner_id_image'] ?? null) ? strlen($registration['owner_id_image']) : 'N/A'));
                if (is_array($registration['property_images'])) {
                    error_log("   property_images array length: " . count($registration['property_images']));
                    foreach ($registration['property_images'] as $idx => $img) {
                        error_log("     Image[$idx]: " . $img);
                    }
                }
                error_log("   All keys in registration array: " . implode(', ', array_keys($registration)));
                error_log("🔧🔧🔧 END MACHINERY DATA CHECK 🔧🔧🔧");
            }
            error_log("Property images in response: " . (is_array($registration['property_images']) ? json_encode($registration['property_images'], JSON_UNESCAPED_SLASHES) : $registration['property_images']));
            error_log("ID image in response: '" . ($registration['id_image'] ?: 'EMPTY') . "'");
            error_log("ID image length: " . strlen($registration['id_image'] ?? ''));
            error_log("ID image isset: " . (isset($registration['id_image']) ? 'YES' : 'NO'));
            error_log("ID image is empty: " . (empty($registration['id_image']) ? 'YES' : 'NO'));
            error_log("ID image === '': " . ($registration['id_image'] === '' ? 'YES' : 'NO'));
            error_log("ID image === null: " . ($registration['id_image'] === null ? 'YES' : 'NO'));
            error_log("Owner ID image in response: '" . ($registration['owner_id_image'] ?: 'EMPTY') . "'");
            error_log("Owner ID image length: " . strlen($registration['owner_id_image'] ?? ''));
            error_log("Owner ID image isset: " . (isset($registration['owner_id_image']) ? 'YES' : 'NO'));
            error_log("Owner ID image is empty: " . (empty($registration['owner_id_image']) ? 'YES' : 'NO'));
            error_log("Owner ID image === '': " . ($registration['owner_id_image'] === '' ? 'YES' : 'NO'));
            error_log("Owner ID image === null: " . ($registration['owner_id_image'] === null ? 'YES' : 'NO'));
            error_log("Total fields in response: " . count($registration));
            
            // Create a test version of what will be sent
            $testJson = json_encode($registration, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $testDecoded = json_decode($testJson, true);
            error_log("JSON encoding test - property_images after decode: " . (is_array($testDecoded['property_images'] ?? null) ? 'ARRAY with ' . count($testDecoded['property_images']) . ' items' : 'NOT ARRAY'));
            error_log("JSON encoding test - property_images value: " . json_encode($testDecoded['property_images'] ?? null, JSON_UNESCAPED_SLASHES));
            
            // CRITICAL: Verify all image fields are present in the JSON response for machinery registrations
            if (($registration['kind_of_property'] ?? '') === 'Machinery') {
                error_log("🔧 MACHINERY: Verifying JSON response includes all image fields");
                error_log("   Has property_images in test JSON: " . (isset($testDecoded['property_images']) ? 'YES' : 'NO'));
                error_log("   Has id_image in test JSON: " . (isset($testDecoded['id_image']) ? 'YES' : 'NO'));
                error_log("   Has owner_id_image in test JSON: " . (isset($testDecoded['owner_id_image']) ? 'YES' : 'NO'));
                error_log("   property_images in test JSON: " . (is_array($testDecoded['property_images'] ?? null) ? 'ARRAY[' . count($testDecoded['property_images']) . ']' : var_export($testDecoded['property_images'] ?? null, true)));
                error_log("   id_image in test JSON: " . var_export($testDecoded['id_image'] ?? null, true));
                error_log("   owner_id_image in test JSON: " . var_export($testDecoded['owner_id_image'] ?? null, true));
                
                // CRITICAL: Ensure all fields are explicitly set (same as land and building)
                // Force set even if they exist to ensure they're in the final array
                $registration['property_images'] = is_array($registration['property_images'] ?? null) ? $registration['property_images'] : [];
                $registration['id_image'] = is_string($registration['id_image'] ?? null) ? $registration['id_image'] : '';
                $registration['owner_id_image'] = is_string($registration['owner_id_image'] ?? null) ? $registration['owner_id_image'] : '';
                
                error_log("   ✅ FORCED SET: property_images=" . (is_array($registration['property_images']) ? 'ARRAY[' . count($registration['property_images']) . ']' : 'NOT ARRAY'));
                error_log("   ✅ FORCED SET: id_image='" . $registration['id_image'] . "' (length: " . strlen($registration['id_image']) . ")");
                error_log("   ✅ FORCED SET: owner_id_image='" . $registration['owner_id_image'] . "' (length: " . strlen($registration['owner_id_image']) . ")");
            }
            
            // CRITICAL: For ALL property types, ensure image fields are always set (not just machinery)
            // This ensures consistency across all property types
            if (!isset($registration['property_images']) || !is_array($registration['property_images'])) {
                $registration['property_images'] = [];
            }
            if (!isset($registration['id_image']) || !is_string($registration['id_image'])) {
                $registration['id_image'] = '';
            }
            if (!isset($registration['owner_id_image']) || !is_string($registration['owner_id_image'])) {
                $registration['owner_id_image'] = '';
            }
            
            error_log("=========================");
            
            header('Content-Type: application/json');
            $finalJson = json_encode($registration, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            
            // CRITICAL: Final verification for machinery registrations
            if (($registration['kind_of_property'] ?? '') === 'Machinery') {
                $finalDecoded = json_decode($finalJson, true);
                error_log("🔧 MACHINERY: Final JSON response verification");
                error_log("   JSON length: " . strlen($finalJson));
                error_log("   property_images in final JSON: " . (isset($finalDecoded['property_images']) ? (is_array($finalDecoded['property_images']) ? 'ARRAY[' . count($finalDecoded['property_images']) . ']' : 'NOT ARRAY') : 'MISSING'));
                error_log("   id_image in final JSON: " . (isset($finalDecoded['id_image']) ? 'PRESENT (' . strlen($finalDecoded['id_image']) . ' chars)' : 'MISSING'));
                error_log("   owner_id_image in final JSON: " . (isset($finalDecoded['owner_id_image']) ? 'PRESENT (' . strlen($finalDecoded['owner_id_image']) . ' chars)' : 'MISSING'));
            }
            
            echo $finalJson;
        } else {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Registration not found']);
        }
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// Handle get active TDN year action
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'get_active_tdn_year') {
    // Clear any previous output
    ob_clean();
    
    try {
        // Debug logging
        error_log("get_active_tdn_year called");
        
        // Get the currently active year from TDN Management
        $active_year_stmt = $pdo->prepare("
            SELECT DISTINCT SUBSTRING(tdn_number, 1, 4) as active_year 
            FROM tdn_management 
            WHERE status = 'active' AND tdn_number IS NOT NULL AND tdn_number != ''
            LIMIT 1
        ");
        $active_year_stmt->execute();
        $active_year = $active_year_stmt->fetchColumn();
        
        error_log("Active year found: " . ($active_year ?: 'None'));
        
        if ($active_year) {
            // Get the next available sequential number for this year
            $stmt = $pdo->prepare("
                SELECT 
                    CASE 
                        WHEN LENGTH(tdn_number) >= 4 THEN 
                            CAST(SUBSTRING(tdn_number, -4) AS UNSIGNED)
                        ELSE 0
                    END as seq_num
                FROM tdn_management 
                WHERE tdn_number LIKE ? AND tdn_number IS NOT NULL AND tdn_number != ''
                AND LENGTH(tdn_number) >= 4
                AND CAST(SUBSTRING(tdn_number, -4) AS UNSIGNED) > 0
                UNION
                SELECT 
                    CASE 
                        WHEN LENGTH(CAST(tdn AS CHAR CHARACTER SET utf8mb4)) >= 4 THEN 
                            CAST(SUBSTRING(CAST(tdn AS CHAR CHARACTER SET utf8mb4), -4) AS UNSIGNED)
                        ELSE 0
                    END as seq_num
                FROM pending_registrations 
                WHERE CAST(tdn AS CHAR CHARACTER SET utf8mb4) LIKE ? AND tdn IS NOT NULL AND tdn != ''
                AND LENGTH(CAST(tdn AS CHAR CHARACTER SET utf8mb4)) >= 4
                AND CAST(SUBSTRING(CAST(tdn AS CHAR CHARACTER SET utf8mb4), -4) AS UNSIGNED) > 0
                ORDER BY seq_num DESC
            ");
            $stmt->execute([$active_year . '%', $active_year . '%']);
            $used_numbers = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Find the next available sequential number
            $next_available = 0;
            if (!empty($used_numbers)) {
                $max_used = max($used_numbers);
                $next_available = $max_used + 1;
            }
            
            // Get the PIN from the registration to extract barangay code
            $registration_id = $_POST['registration_id'] ?? '';
            $barangay_code = '001'; // Default barangay code
            
            if ($registration_id) {
                $pin_stmt = $pdo->prepare("SELECT pin FROM pending_registrations WHERE id = ?");
                $pin_stmt->execute([$registration_id]);
                $pin = $pin_stmt->fetchColumn();
                
                if ($pin) {
                    // Extract barangay code from PIN (assuming format like 144-01-0021-85-937)
                    // Barangay code is typically the 3rd part (0021)
                    $pin_parts = explode('-', $pin);
                    if (count($pin_parts) >= 3) {
                        $barangay_code = $pin_parts[2]; // Third part is barangay code
                    }
                }
            }
            
            // Clear output buffer and set headers
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-cache, must-revalidate');
            
            echo json_encode([
                'success' => true, 
                'active_year' => $active_year,
                'next_available' => $next_available,
                'barangay_code' => $barangay_code
            ], JSON_UNESCAPED_UNICODE);
        } else {
            // Clear output buffer and set headers
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-cache, must-revalidate');
            
            echo json_encode(['success' => false, 'message' => 'No active TDN year found'], JSON_UNESCAPED_UNICODE);
        }
    } catch (PDOException $e) {
        error_log("Database error in get_active_tdn_year: " . $e->getMessage());
        
        // Clear output buffer and set headers
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        error_log("General error in get_active_tdn_year: " . $e->getMessage());
        
        // Clear output buffer and set headers
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// Handle save TDN to registration action
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'save_tdn_to_registration') {
    // Clear any previous output
    ob_clean();
    
    $registration_id = $_POST['registration_id'] ?? '';
    $tdn = $_POST['tdn'] ?? '';
    
    error_log("save_tdn_to_registration called with registration_id: $registration_id, tdn: $tdn");
    
    if (!$registration_id || !$tdn) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        echo json_encode(['success' => false, 'message' => 'Registration ID and TDN are required'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    try {
        // First, check if the registration exists
        $check_stmt = $pdo->prepare("SELECT id FROM pending_registrations WHERE id = ?");
        $check_stmt->execute([$registration_id]);
        $exists = $check_stmt->fetchColumn();
        
        if (!$exists) {
            error_log("Registration not found: $registration_id");
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-cache, must-revalidate');
            echo json_encode(['success' => false, 'message' => 'Registration not found'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // Check if TDN column exists
        $columns_stmt = $pdo->prepare("SHOW COLUMNS FROM pending_registrations LIKE 'tdn'");
        $columns_stmt->execute();
        $tdn_column_exists = $columns_stmt->fetch();
        
        if (!$tdn_column_exists) {
            error_log("TDN column does not exist in pending_registrations table");
            // Add the TDN column if it doesn't exist
            $alter_stmt = $pdo->prepare("ALTER TABLE pending_registrations ADD COLUMN tdn VARCHAR(50) DEFAULT NULL");
            $alter_stmt->execute();
            error_log("Added TDN column to pending_registrations table");
        }
        
        // Update the registration with the TDN
        $stmt = $pdo->prepare("UPDATE pending_registrations SET tdn = ? WHERE id = ?");
        $result = $stmt->execute([$tdn, $registration_id]);
        
        if ($result && $stmt->rowCount() > 0) {
            // Log the TDN assignment
            error_log("TDN assigned to registration $registration_id: $tdn");
            
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-cache, must-revalidate');
            echo json_encode(['success' => true, 'message' => 'TDN saved successfully: ' . $tdn], JSON_UNESCAPED_UNICODE);
        } else {
            error_log("No rows affected when updating registration $registration_id with TDN $tdn");
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-cache, must-revalidate');
            echo json_encode(['success' => false, 'message' => 'No changes made to registration'], JSON_UNESCAPED_UNICODE);
        }
    } catch (PDOException $e) {
        error_log("Error saving TDN to registration: " . $e->getMessage());
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        error_log("General error saving TDN to registration: " . $e->getMessage());
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// Handle get next TDN action - Updated to use new TDN Management system
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'get_next_tdn') {
    $barangay_code = $_POST['barangay_code'] ?? '';
    
    if ($barangay_code) {
        try {
            // Get the currently active year from TDN Management
            $active_year_stmt = $pdo->prepare("
                SELECT DISTINCT SUBSTRING(tdn_number, 1, 4) as active_year 
                FROM tdn_management 
                WHERE status = 'active' AND tdn_number IS NOT NULL AND tdn_number != ''
                LIMIT 1
            ");
            $active_year_stmt->execute();
            $active_year = $active_year_stmt->fetchColumn();
            
            if (!$active_year) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'No active TDN year found. Please activate a year in TDN Management first.']);
                exit;
            }
            
            // Get next sequential number for the active year
            $stmt = $pdo->prepare("
                SELECT 
                    CASE 
                        WHEN LENGTH(tdn_number) >= 4 THEN 
                            CAST(SUBSTRING(tdn_number, -4) AS UNSIGNED)
                        ELSE 0
                    END as seq_num
                FROM tdn_management 
                WHERE tdn_number LIKE ? AND tdn_number IS NOT NULL AND tdn_number != ''
                UNION
                SELECT 
                    CASE 
                        WHEN LENGTH(CAST(tdn AS CHAR CHARACTER SET utf8mb4)) >= 4 THEN 
                            CAST(SUBSTRING(CAST(tdn AS CHAR CHARACTER SET utf8mb4), -4) AS UNSIGNED)
                        ELSE 0
                    END as seq_num
                FROM pending_registrations 
                WHERE CAST(tdn AS CHAR CHARACTER SET utf8mb4) LIKE ? AND tdn IS NOT NULL AND tdn != ''
                ORDER BY seq_num
            ");
            $stmt->execute([$active_year . '%', $active_year . '%']);
            $used_numbers = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $next_available = 1;
            if (!empty($used_numbers)) {
                $max_used = max($used_numbers);
                $next_available = $max_used + 1;
            }
            
            // Generate TDN with barangay code: YYYY-BC-XXXX
            $next_tdn = $active_year . '-' . $barangay_code . '-' . sprintf('%04d', $next_available);
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'tdn' => $next_tdn]);
            
        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Barangay code required']);
    }
    exit;
}

// Handle TDN save action
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'save_tdn') {
    $registration_id = $_POST['registration_id'] ?? '';
    $generated_tdn = $_POST['generated_tdn'] ?? '';
    
    if ($registration_id && $generated_tdn) {
        try {
            // Update the pending registration with the generated TDN
            $stmt = $pdo->prepare("UPDATE pending_registrations SET tdn = ? WHERE id = ?");
            $stmt->execute([$generated_tdn, $registration_id]);
            
            $_SESSION['success'] = "TDN saved successfully! TDN: " . htmlspecialchars($generated_tdn);
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error saving TDN: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Invalid data provided for TDN save.";
    }
    
    header("Location: pending_registrations.php");
    exit;
}

// Handle approval/decline actions
// NOTE: Admins can only APPROVE or DECLINE registrations
// Only property owners can CANCEL their own registrations (in owner_revision_status.php)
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
                    $owner_action = ''; // Track what happened with the owner
                    $property_action = ''; // Track what happened with the property
                    
                    // Use provided TDN or generate one if not provided
                    $provided_tdn = $_POST['tdn'] ?? '';
                    if (!empty($provided_tdn)) {
                        // Use the provided TDN
                        $update_tdn = $pdo->prepare("UPDATE pending_registrations SET tdn = ? WHERE id = ?");
                        $update_tdn->execute([$provided_tdn, $registration_id]);
                        $registration['tdn'] = $provided_tdn;
                    } elseif (empty($registration['tdn'])) {
                        // Get the currently active year from TDN Management
                        $active_year_stmt = $pdo->prepare("
                            SELECT DISTINCT SUBSTRING(tdn_number, 1, 4) as active_year 
                            FROM tdn_management 
                            WHERE status = 'active' AND tdn_number IS NOT NULL AND tdn_number != ''
                            LIMIT 1
                        ");
                        $active_year_stmt->execute();
                        $active_year = $active_year_stmt->fetchColumn();
                        
                        if ($active_year) {
                            // Extract barangay code from PIN (assuming first 4 digits)
                            $barangay_code = substr($registration['pin'], 0, 4);
                            
                            // Get next sequential number for the active year
                            $stmt = $pdo->prepare("
                                SELECT 
                                    CASE 
                                        WHEN LENGTH(tdn_number) >= 4 THEN 
                                            CAST(SUBSTRING(tdn_number, -4) AS UNSIGNED)
                                        ELSE 0
                                    END as seq_num
                                FROM tdn_management 
                                WHERE tdn_number LIKE ? AND tdn_number IS NOT NULL AND tdn_number != ''
                                UNION
                                SELECT 
                                    CASE 
                                        WHEN LENGTH(CAST(tdn AS CHAR CHARACTER SET utf8mb4)) >= 4 THEN 
                                            CAST(SUBSTRING(CAST(tdn AS CHAR CHARACTER SET utf8mb4), -4) AS UNSIGNED)
                                        ELSE 0
                                    END as seq_num
                                FROM pending_registrations 
                                WHERE CAST(tdn AS CHAR CHARACTER SET utf8mb4) LIKE ? AND tdn IS NOT NULL AND tdn != ''
                                ORDER BY seq_num
                            ");
                            $stmt->execute([$active_year . '%', $active_year . '%']);
                            $used_numbers = $stmt->fetchAll(PDO::FETCH_COLUMN);
                            
                            $next_available = 1;
                            if (!empty($used_numbers)) {
                                $max_used = max($used_numbers);
                                $next_available = $max_used + 1;
                            }
                            
                            // Generate TDN with barangay code: YYYY-BC-XXXX
                            $generated_tdn = $active_year . '-' . $barangay_code . '-' . sprintf('%04d', $next_available);
                            
                            // Update the registration with the generated TDN
                            $update_tdn = $pdo->prepare("UPDATE pending_registrations SET tdn = ? WHERE id = ?");
                            $update_tdn->execute([$generated_tdn, $registration_id]);
                            $registration['tdn'] = $generated_tdn;
                        }
                    }
                    
                    // Check if TIN already exists in owner table
                    if (!empty($registration['tin'])) {
                        $check_tin = $pdo->prepare("SELECT COUNT(*) FROM owner WHERE TIN = ?");
                        $check_tin->execute([$registration['tin']]);
                        $tin_exists = $check_tin->fetchColumn() > 0;
                        
                        if ($tin_exists) {
                            // TIN already exists, update the existing owner record
                            $owner_action = 'updated_existing_owner';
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
                                $property_action = 'updated_existing_property';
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
                                $property_action = 'added_new_property';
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
                            // TIN doesn't exist, check if owner with same name and address exists
                            $check_name = $pdo->prepare("
                                SELECT owner_id FROM owner 
                                WHERE Fname = ? AND Mname = ? AND Lname = ? 
                                AND (
                                    Address LIKE ? 
                                    OR Address LIKE ? 
                                    OR Address LIKE ?
                                )
                            ");
                            $province_search = '%' . ($registration['province'] ?? $registration['province_text'] ?? '') . '%';
                            $city_search = '%' . ($registration['city'] ?? $registration['city_text'] ?? '') . '%';
                            $barangay_search = '%' . ($registration['barangay'] ?? $registration['barangay_text'] ?? '') . '%';
                            $check_name->execute([
                                $registration['fname'], 
                                $registration['mname'], 
                                $registration['lname'],
                                $province_search,
                                $city_search,
                                $barangay_search
                            ]);
                            $existing_owner = $check_name->fetch(PDO::FETCH_ASSOC);
                            
                            if ($existing_owner) {
                                // Owner with same name exists, use existing owner_id
                                $owner_id = $existing_owner['owner_id'];
                                $owner_action = 'updated_existing_owner';
                                error_log("Consolidating property under existing owner ID: $owner_id for registration ID: $registration_id");
                                
                                // Update existing owner with new TIN if provided
                                if (!empty($registration['tin'])) {
                                    $update_owner = $pdo->prepare("UPDATE owner SET TIN = ?, Address = ?, Telephone_No = ?, Contact = ? WHERE owner_id = ?");
                                    $update_owner->execute([
                                        $registration['tin'],
                                        $registration['address'],
                                        $registration['telephone'],
                                        $registration['contact'],
                                        $owner_id
                                    ]);
                                }
                            } else {
                                // No existing owner with same name, create new owner
                                $owner_action = 'created_new_owner';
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
                            }
                            
                            // Update co_owners table to link with the new owner_id
                            $update_co_owners_stmt = $pdo->prepare("UPDATE co_owners SET owner_id = ? WHERE registration_id = ?");
                            $update_co_owners_stmt->execute([$owner_id, $registration_id]);
                            
                            // Check if property already exists for this owner
                            $check_property = $pdo->prepare("SELECT COUNT(*) FROM property WHERE Owner_ID = ? AND PIN = ?");
                            $check_property->execute([$owner_id, $registration['pin']]);
                            $property_exists = $check_property->fetchColumn() > 0;
                            
                            if ($property_exists) {
                                // Update existing property
                                $property_action = 'updated_existing_property';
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
                                $property_action = 'added_new_property';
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
                        }
                    } else {
                        // No TIN provided, check if owner with same name and address exists
                        $check_name = $pdo->prepare("
                            SELECT owner_id FROM owner 
                            WHERE Fname = ? AND Mname = ? AND Lname = ? 
                            AND (
                                Address LIKE ? 
                                OR Address LIKE ? 
                                OR Address LIKE ?
                            )
                        ");
                        $province_search = '%' . ($registration['province'] ?? $registration['province_text'] ?? '') . '%';
                        $city_search = '%' . ($registration['city'] ?? $registration['city_text'] ?? '') . '%';
                        $barangay_search = '%' . ($registration['barangay'] ?? $registration['barangay_text'] ?? '') . '%';
                        $check_name->execute([
                            $registration['fname'], 
                            $registration['mname'], 
                            $registration['lname'],
                            $province_search,
                            $city_search,
                            $barangay_search
                        ]);
                        $existing_owner = $check_name->fetch(PDO::FETCH_ASSOC);
                        
                        if ($existing_owner) {
                            // Owner with same name exists, use existing owner_id
                            $owner_id = $existing_owner['owner_id'];
                            $owner_action = 'updated_existing_owner';
                            error_log("Consolidating property under existing owner ID: $owner_id for registration ID: $registration_id (no TIN)");
                            
                            // Update existing owner with new address/contact info
                            $update_owner = $pdo->prepare("UPDATE owner SET Address = ?, Telephone_No = ?, Contact = ? WHERE owner_id = ?");
                            $update_owner->execute([
                                $registration['address'],
                                $registration['telephone'],
                                $registration['contact'],
                                $owner_id
                            ]);
                        } else {
                            // No existing owner with same name, create new owner
                            $owner_action = 'created_new_owner';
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
                        }
                        
                        // Update co_owners table to link with the new owner_id
                        $update_co_owners_stmt = $pdo->prepare("UPDATE co_owners SET owner_id = ? WHERE registration_id = ?");
                        $update_co_owners_stmt->execute([$owner_id, $registration_id]);
                        
                        // Check if property already exists for this owner
                        $check_property = $pdo->prepare("SELECT COUNT(*) FROM property WHERE Owner_ID = ? AND PIN = ?");
                        $check_property->execute([$owner_id, $registration['pin']]);
                        $property_exists = $check_property->fetchColumn() > 0;
                        
                        if ($property_exists) {
                            // Update existing property
                            $property_action = 'updated_existing_property';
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
                            $property_action = 'added_new_property';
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
                    
                    // Generate specific success message based on what happened
                    if ($owner_action === 'updated_existing_owner') {
                        if ($property_action === 'updated_existing_property') {
                            $message = "Registration approved successfully! Updated existing owner and property record.";
                        } else {
                            $message = "Registration approved successfully! Updated existing owner and added new property.";
                        }
                    } else {
                        if ($property_action === 'updated_existing_property') {
                            $message = "Registration approved successfully! Created new owner and updated existing property.";
                        } else {
                            $message = "Registration approved successfully! Created new owner and property record.";
                        }
                    }
                    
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
                    
                    // Send decline email
                    if (!empty($registration['email'])) {
                        $email_subject = "Property Registration Update - Bago City Assessor Office";
                        $email_message = "Dear " . htmlspecialchars($registration['fname'] . ' ' . $registration['lname']) . ",\n\n"
                                      . "We regret to inform you that your property registration has been declined by the Bago City Assessor Office.\n\n"
                                      . "Reason: " . htmlspecialchars($admin_remarks ?: 'Please review your information for accuracy') . "\n\n"
                                      . "Please contact our office for more information about the required corrections.\n\n"
                                      . "Best regards,\nBago City Assessor Office";
                        
                        sendEmail($registration['email'], $email_subject, $email_message, $registration);
                    }
                }
                
                // Update registration status
                $update_stmt = $pdo->prepare("UPDATE pending_registrations SET 
                    status = ?, admin_remarks = ?, processed_at = NOW(), processed_by = ? 
                    WHERE id = ?");
                $update_stmt->execute([$status, $admin_remarks, getUserId(), $registration_id]);
                
                // Create notification for property owner if they have an account
                if (!empty($registration['submitted_by_owner_id'])) {
                    if ($action === 'approve') {
                        $notif_title = "Property Registration Approved";
                        $notif_message = "Your property registration (TDN: " . ($registration['tdn'] ?: 'N/A') . ", PIN: " . ($registration['pin'] ?: 'N/A') . ") has been approved and is now active.";
                        $notif_type = "success";
                    } elseif ($action === 'decline') {
                        $notif_title = "Property Registration Declined";
                        $notif_message = "Your property registration (TDN: " . ($registration['tdn'] ?: 'N/A') . ", PIN: " . ($registration['pin'] ?: 'N/A') . ") has been declined. Reason: " . ($admin_remarks ?: 'Please contact the office for details.');
                        $notif_type = "danger";
                    }
                    
                    // Check if notification already exists to prevent duplicates
                    $check_notif = $pdo->prepare("SELECT id FROM owner_notifications WHERE owner_id = ? AND reference_type = 'property_registration' AND reference_id = ?");
                    $check_notif->execute([$registration['submitted_by_owner_id'], $registration_id]);
                    
                    if (!$check_notif->fetch()) {
                        $notif_stmt = $pdo->prepare("INSERT INTO owner_notifications 
                            (owner_id, type, title, message, reference_type, reference_id, created_at) 
                            VALUES (?, ?, ?, ?, 'property_registration', ?, NOW())");
                        $notif_stmt->execute([
                            $registration['submitted_by_owner_id'],
                            $notif_type,
                            $notif_title,
                            $notif_message,
                            $registration_id
                        ]);
                    }
                }
                
                $pdo->commit();
                
                // Add email notification info to success message
                $email_info = "";
                if (!empty($registration['email'])) {
                    if ($action === 'approve') {
                        $email_info = " An approval notification has been sent to " . htmlspecialchars($registration['email']) . ".";
                    } elseif ($action === 'decline') {
                        $email_info = " A decline notification has been sent to " . htmlspecialchars($registration['email']) . ".";
                    }
                } else {
                    $email_info = " No email notification sent (no email address provided).";
                }
                
                $_SESSION['success'] = $message . $email_info;
            } else {
                // Registration not found or already processed - silently continue
                $pdo->rollback();
                // No error message - just continue to the page
            }
        } catch (PDOException $e) {
            $pdo->rollback();
            error_log("Database error processing registration ID {$registration_id}: " . $e->getMessage());
            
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
    
    // Check if this is an AJAX request
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        // Clear any output buffer to prevent HTML from being sent
        if (ob_get_level()) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        echo json_encode(['success' => true, 'message' => 'Registration processed successfully', 'tdn' => $registration['tdn']], JSON_UNESCAPED_UNICODE);
        exit;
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


$page_title = "Pending Registrations";
?>

<?php include 'includes/header.php'; ?>

<script>
// Simple modal system that works without jQuery/Bootstrap
function showSimpleModal(title, content, onSubmit, submitText, submitClass, dataAttributes = {}) {
    // Create modal HTML if it doesn't exist
    var existingModal = document.getElementById('simpleModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    var hideFooter = dataAttributes && dataAttributes['hide-footer'];
    var hideHeaderClose = dataAttributes && dataAttributes['hide-header-close'];
    console.log('showSimpleModal - hideFooter:', hideFooter, 'hideHeaderClose:', hideHeaderClose, 'dataAttributes:', dataAttributes, 'title:', title);
    
    var headerCloseButton = hideHeaderClose ? '' : `
        <button type="button" onclick="closeSimpleModal()" style="padding: 8px 15px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 14px; display: flex; align-items: center; gap: 5px;">
            <i class="fa fa-times"></i> Close
        </button>
    `;
    
    var modalHTML = `
        <div id="simpleModal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: flex; align-items: center; justify-content: center; padding: 20px; overflow-y: auto; overflow-x: hidden; scrollbar-width: thin; scrollbar-color: #007bff #f1f1f1;">
            <div style="background: white; border-radius: 8px; width: 95%; max-width: 1200px; max-height: 90vh; position: relative; z-index: 10001; box-shadow: 0 4px 20px rgba(0,0,0,0.3); display: flex; flex-direction: column; overflow: visible;">
                <div style="background: #007bff; color: white; padding: 12px 15px; border-radius: 8px 8px 0 0; display: flex; align-items: center; justify-content: space-between;">
                    <div style="display: flex; align-items: center;">
                        <i class="fa fa-info-circle" style="margin-right: 10px; font-size: 18px;"></i>
                        <h4 style="margin: 0; font-size: 18px; font-weight: bold;">${title}</h4>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        ${headerCloseButton}
                    </div>
                </div>
                <div id="modalContent" style="padding: 15px; flex: 1; overflow-y: auto; overflow-x: hidden; position: relative; height: auto; max-height: calc(90vh - 120px); min-height: 400px; scrollbar-width: thin; scrollbar-color: #007bff #f1f1f1;">
                    <style>
                        #modalContent {
                            scrollbar-width: thin;
                            scrollbar-color: #007bff #f1f1f1;
                            overflow-y: auto !important;
                            max-height: calc(90vh - 120px) !important;
                            min-height: 400px !important;
                            height: auto !important;
                        }
                        #modalContent::-webkit-scrollbar { 
                            width: 8px;
                        }
                        #modalContent::-webkit-scrollbar-track { 
                            background: #f1f1f1; 
                            border-radius: 4px;
                        }
                        #modalContent::-webkit-scrollbar-thumb { 
                            background: #007bff; 
                            border-radius: 4px;
                        }
                        #modalContent::-webkit-scrollbar-thumb:hover { 
                            background: #0056b3; 
                        }

                        /* Ensure modal container is properly sized */
                        #simpleModal {
                            max-height: 100vh !important;
                            overflow-y: auto !important;
                        }

                        #simpleModal > div {
                            max-height: 90vh !important;
                            display: flex !important;
                            flex-direction: column !important;
                            overflow: visible !important;
                        }

                        /* Mobile responsiveness */
                        @media (max-width: 768px) {
                            #simpleModal > div {
                                width: 98% !important;
                                max-height: 90vh !important;
                                margin: 5px !important;
                            }
                            #modalContent {
                                max-height: calc(90vh - 100px) !important;
                                min-height: 300px !important;
                                height: auto !important;
                                padding: 10px !important;
                            }
                            #simpleModal {
                                padding: 10px !important;
                            }
                        }

                        @media (max-width: 480px) {
                            #simpleModal > div {
                                width: 100% !important;
                                max-height: 100vh !important;
                                margin: 0 !important;
                                border-radius: 0 !important;
                            }
                            #modalContent {
                                max-height: calc(100vh - 80px) !important;
                                min-height: 250px !important;
                                height: auto !important;
                                padding: 8px !important;
                            }
                            #simpleModal {
                                padding: 0 !important;
                            }
                            /* Stack image sections vertically on mobile */
                            .image-sections-grid {
                                grid-template-columns: 1fr !important;
                                gap: 8px !important;
                            }
                        }

                        /* Ensure proper scrolling on all devices */
                        #modalContent {
                            -webkit-overflow-scrolling: touch !important;
                            overscroll-behavior: contain !important;
                        }

                        /* Force scrollbar to be visible when needed */
                        #modalContent::-webkit-scrollbar {
                            -webkit-appearance: none;
                            width: 8px;
                        }
                        
                        /* Scroll indicator */
                        .scroll-indicator {
                            position: fixed;
                            right: 25px;
                            top: 50%;
                            transform: translateY(-50%);
                            background: rgba(0,123,255,0.9);
                            color: white;
                            padding: 10px 6px;
                            border-radius: 6px;
                            font-size: 14px;
                            z-index: 10003;
                            opacity: 0;
                            transition: opacity 0.3s ease;
                            pointer-events: none;
                        }
                        .scroll-indicator.show { opacity: 1; }
                        
                        /* Scroll to top button */
                        .scroll-to-top {
                            position: fixed;
                            right: 25px;
                            bottom: 30px;
                            background: rgba(0,123,255,0.9);
                            color: white;
                            padding: 12px;
                            border-radius: 50%;
                            cursor: pointer;
                            opacity: 0;
                            transition: opacity 0.3s ease;
                            z-index: 10004;
                            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
                            border: none;
                            font-size: 16px;
                        }
                        .scroll-to-top:hover {
                            background: rgba(0,123,255,1);
                            transform: scale(1.1);
                        }
                        .scroll-to-top.show { opacity: 1; }
                        
                        /* Modal scrolling - FORCE SCROLLING */
                        #simpleModal {
                            overflow-y: scroll !important;
                            scrollbar-width: auto;
                            scrollbar-color: #007bff #f1f1f1;
                        }
                        #simpleModal::-webkit-scrollbar {
                            width: 16px;
                        }
                        #simpleModal::-webkit-scrollbar-track {
                            background: #f1f1f1;
                            border-radius: 8px;
                        }
                        #simpleModal::-webkit-scrollbar-thumb {
                            background: #007bff;
                            border-radius: 8px;
                            border: 2px solid #f1f1f1;
                        }
                        #simpleModal::-webkit-scrollbar-thumb:hover {
                            background: #0056b3;
                        }
                        
                        /* Ensure modal content can expand */
                        .modal-content-wrapper {
                            min-height: auto !important;
                            height: auto !important;
                            overflow: visible !important;
                        }
                        
                        /* Force modal to be scrollable */
                        body.modal-open {
                            overflow: hidden;
                        }
                        
                        /* Ensure modal content is always scrollable */
                        #modalContent {
                            overflow-y: auto !important;
                            scrollbar-width: thin !important;
                            scrollbar-color: #007bff #f1f1f1 !important;
                            max-height: calc(90vh - 120px) !important;
                            min-height: 400px !important;
                            height: auto !important;
                        }
                        
                        #modalContent::-webkit-scrollbar {
                            width: 12px !important;
                            background: #f1f1f1 !important;
                        }
                        
                        #modalContent::-webkit-scrollbar-thumb {
                            background: #007bff !important;
                            border-radius: 6px !important;
                            border: 2px solid #f1f1f1 !important;
                        }
                        
                        #modalContent::-webkit-scrollbar-thumb:hover {
                            background: #0056b3 !important;
                        }
                        
                        #modalContent::-webkit-scrollbar-track {
                            background: #f1f1f1 !important;
                            border-radius: 6px !important;
                        }
                    </style>
                    <div class="scroll-indicator" id="scrollIndicator">
                        <i class="fa fa-chevron-up"></i><br>
                        <i class="fa fa-chevron-down"></i>
                    </div>
                    <button class="scroll-to-top" id="scrollToTop" type="button">
                        <i class="fa fa-chevron-up"></i>
                    </button>
                    <div class="modal-content-wrapper" style="padding: 15px;">
                        ${content}
                    </div>
                </div>
                <div style="flex-shrink: 0; border-top: 1px solid #dee2e6; padding: 10px 20px; background: #f8f9fa;">
                    ${title === 'Decline Registration' ? `
                        <div style="display: flex; justify-content: center; align-items: center;">
                            <button type="button" onclick="${onSubmit}()" style="padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 14px;">
                                <i class="fa fa-times-circle"></i> ${submitText || 'Decline Registration'}
                            </button>
                        </div>
                    ` : `
                        <p style="margin: 0; color: #495057; font-size: 12px; text-align: center;">
                            <i class="fa fa-info-circle" style="color: #007bff;"></i> Registration details loaded successfully
                        </p>
                    `}
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Debug: Check if Save TDN button was created
    setTimeout(function() {
        var saveButton = document.getElementById('saveTDNButton');
        console.log('Save TDN button found after modal creation:', saveButton);
        console.log('Modal title when checking button:', title);
        if (saveButton) {
            console.log('Save TDN button is visible:', saveButton.offsetParent !== null);
            console.log('Save TDN button parent:', saveButton.parentElement);
        } else {
            console.log('Save TDN button not found - title was:', title);
        }
    }, 100);
    
    // Add body class to prevent background scrolling
    document.body.classList.add('modal-open');

    // Force modal to be visible and ensure it's not hidden
    setTimeout(function() {
        var modal = document.getElementById('simpleModal');
        if (modal) {
            modal.style.display = 'flex';
            modal.style.visibility = 'visible';
            modal.style.opacity = '1';
            console.log('Modal forced to be visible');

            // Check if modal is actually visible
            var computedStyle = window.getComputedStyle(modal);
            console.log('Modal computed display:', computedStyle.display);
            console.log('Modal computed visibility:', computedStyle.visibility);
            console.log('Modal computed opacity:', computedStyle.opacity);
        } else {
            console.error('Modal element not found after creation');
        }
    }, 100);
    
    // Add data attributes to the modal
    var modal = document.getElementById('simpleModal');
    if (modal && dataAttributes) {
        for (const key in dataAttributes) {
            if (dataAttributes.hasOwnProperty(key)) {
                modal.setAttribute(key, dataAttributes[key]);
            }
        }
    }
    
    // Modal setup complete
    if (modal) {
        console.log('Modal created successfully');

        // Additional fallback to ensure modal is visible
        setTimeout(function() {
            if (modal && modal.style.display !== 'flex') {
                console.log('Forcing modal display as fallback');
                modal.style.display = 'flex';
                modal.style.position = 'fixed';
                modal.style.top = '0';
                modal.style.left = '0';
                modal.style.width = '100%';
                modal.style.height = '100%';
                modal.style.zIndex = '10000';
                modal.style.background = 'rgba(0,0,0,0.5)';
                modal.style.alignItems = 'flex-start';
                modal.style.justifyContent = 'center';
                modal.style.padding = '20px';
                modal.style.overflowY = 'auto';

                // Final fallback - if modal still not visible, show content in alert
                setTimeout(function() {
                    var computedStyle = window.getComputedStyle(modal);
                    if (computedStyle.display !== 'flex' || computedStyle.visibility === 'hidden') {
                        console.error('Modal still not visible after all attempts');
                        alert('Modal display issue detected. Please check console for details. Modal content length: ' + content.length);
                    }
                }, 1000);
            }
        }, 500);
    } else {
        console.error('Modal creation failed - modal element is null');
    }
    
    // Add scroll functionality and indicator
    var modalContent = modal.querySelector('#modalContent');
    var scrollIndicator = document.querySelector('#scrollIndicator');
    var scrollToTop = document.querySelector('#scrollToTop');
    
    if (modal) {
        // Show scroll indicator if content is scrollable
        function checkScrollability() {
            if (modal.scrollHeight > modal.clientHeight) {
                if (scrollIndicator) scrollIndicator.classList.add('show');
            } else {
                if (scrollIndicator) scrollIndicator.classList.remove('show');
            }
        }
        
        // Check on load and after content loads
        setTimeout(checkScrollability, 100);
        setTimeout(checkScrollability, 500);
        
        // Debug: Log scroll information
        console.log('Modal scroll height:', modal.scrollHeight);
        console.log('Modal client height:', modal.clientHeight);
        console.log('Modal offset height:', modal.offsetHeight);
        console.log('Content is scrollable:', modal.scrollHeight > modal.clientHeight);
        
        // Add scroll event listener to the modal container
        modal.addEventListener('scroll', function() {
            console.log('Modal scroll event triggered, scrollTop:', modal.scrollTop);
            
            // Show scroll-to-top button when scrolled down
            if (modal.scrollTop > 100) {
                if (scrollToTop) scrollToTop.classList.add('show');
            } else {
                if (scrollToTop) scrollToTop.classList.remove('show');
            }
            
            // Show scroll indicator after scrolling stops
            if (scrollIndicator) {
                scrollIndicator.style.opacity = '0';
                clearTimeout(modal.scrollTimeout);
                modal.scrollTimeout = setTimeout(function() {
                    if (modal.scrollHeight > modal.clientHeight) {
                        scrollIndicator.style.opacity = '0.8';
                    }
                }, 1000);
            }
        });
        
        // Add keyboard scroll support
        modal.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowDown' || e.key === 'PageDown') {
                modal.scrollTop += 50;
                e.preventDefault();
            } else if (e.key === 'ArrowUp' || e.key === 'PageUp') {
                modal.scrollTop -= 50;
                e.preventDefault();
            }
        });
        
        // Make modal focusable for keyboard scrolling
        modal.setAttribute('tabindex', '0');
        
        // Add scroll-to-top functionality
        if (scrollToTop) {
            scrollToTop.addEventListener('click', function() {
                console.log('Scroll to top clicked');
                modal.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        }
        
        // Force a scroll check after a delay to ensure content is loaded
        setTimeout(function() {
            console.log('Final scroll check - Height:', modal.scrollHeight, 'Client Height:', modal.clientHeight);
            checkScrollability();
            
            // Modal setup complete
            console.log('Modal scroll setup complete');
            
            // Debug: Log all modal styles
            console.log('Modal overflow-y:', modal.style.overflowY);
            console.log('Modal height:', modal.style.height);
            console.log('Modal computed styles:', window.getComputedStyle(modal).overflowY);
            console.log('Modal scroll height:', modal.scrollHeight);
            console.log('Modal client height:', modal.clientHeight);
        }, 1000);
    }
    
    // Fix dropdown containment after modal is created
    setTimeout(function() {
        console.log('Modal created, checking for elements...');
        
        // Check if custom dropdown elements exist
        var customDropdown = document.getElementById('customDropdown');
        var dropdownOptions = document.getElementById('dropdownOptions');
        var selectedReason = document.getElementById('selectedReason');
        
        console.log('customDropdown element:', customDropdown);
        console.log('dropdownOptions element:', dropdownOptions);
        console.log('selectedReason element:', selectedReason);
        
        if (customDropdown) {
            console.log('Custom dropdown found, adding event listeners...');
            // Custom dropdown is present, add event listeners
            customDropdown.addEventListener('click', function(e) {
                e.stopPropagation();
                console.log('Custom dropdown clicked');
                window.toggleCustomDropdown();
            });
            
            // Also add onclick handler as backup
            customDropdown.onclick = function(e) {
                e.stopPropagation();
                console.log('Custom dropdown onclick triggered');
                window.toggleCustomDropdown();
            };
        }
        
        // Add event listeners to dropdown options
        var dropdownOptions = document.querySelectorAll('.dropdown-option');
        console.log('Found dropdown options:', dropdownOptions.length);
        dropdownOptions.forEach(function(option) {
            option.addEventListener('click', function(e) {
                e.stopPropagation();
                var value = this.getAttribute('data-value');
                var text = this.textContent;
                console.log('Option clicked:', value, text);
                window.selectReason(value, text);
            });
        });
        
        var selectElements = modal.querySelectorAll('select');
        console.log('Found select elements:', selectElements.length);
        selectElements.forEach(function(select) {
            console.log('Processing select element:', select);
            // Add event listeners to handle dropdown containment
            select.addEventListener('focus', function() {
                this.style.zIndex = '10005';
                this.style.position = 'relative';
            });
            
            select.addEventListener('blur', function() {
                this.style.zIndex = '10003';
            });
            
            // Force dropdown to stay within modal bounds
            select.style.contain = 'layout style paint';
            select.style.clipPath = 'inset(0)';
        });
        
        // Add click outside handler for custom dropdown
        document.addEventListener('click', function(event) {
            var dropdown = document.getElementById('dropdownOptions');
            var customDropdown = document.getElementById('customDropdown');
            
            if (dropdown && customDropdown && 
                !dropdown.contains(event.target) && 
                !customDropdown.contains(event.target)) {
                dropdown.style.display = 'none';
            }
        });
        
        // Add event listeners to custom dropdown options
        var dropdownOptions = document.querySelectorAll('#dropdownOptions div');
        dropdownOptions.forEach(function(option) {
            option.addEventListener('click', function(e) {
                e.stopPropagation();
                var value = this.getAttribute('onclick').match(/selectCustomOption\('([^']+)', '([^']+)'\)/);
                if (value) {
                    window.selectCustomOption(value[1], value[2]);
                }
            });
        });
        
        // Test if dropdown is working
        setTimeout(function() {
            var dropdown = document.getElementById('dropdownOptions');
            var customDropdown = document.getElementById('customDropdown');
            console.log('Testing dropdown elements:');
            console.log('customDropdown:', customDropdown);
            console.log('dropdownOptions:', dropdown);
            
            if (customDropdown) {
                console.log('Custom dropdown found, adding direct event listener...');
                customDropdown.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Custom dropdown clicked via event listener');
                    window.toggleCustomDropdown();
                });
            }
            
            // Test if functions exist
            console.log('toggleCustomDropdown function:', typeof window.toggleCustomDropdown);
            console.log('selectCustomOption function:', typeof window.selectCustomOption);
        }, 500);
    }, 100);
}

function closeSimpleModal() {
    // Auto-save TDN if it exists before closing
    autoSaveTDNOnClose();
    
    // Remove body class to restore background scrolling
    document.body.classList.remove('modal-open');
    
    var modal = document.getElementById('simpleModal');
    if (modal) {
        modal.remove();
    }
}


function submitSimpleModal() {
    var modal = document.getElementById('simpleModal');
    if (!modal) return;
    
    // Get the remarks from the textarea
    var remarksTextarea = document.getElementById('modalRemarks');
    var remarks = remarksTextarea ? remarksTextarea.value : '';
    
    // Get the modal title to determine the action
    var modalTitle = modal.querySelector('h4').textContent;
    var isApproval = modalTitle.includes('Approve');
    var isDecline = modalTitle.includes('Decline');
    
    // Validate required fields for decline
    if (isDecline && remarks.trim() === '') {
        alert('Please provide a reason for declining this registration.');
        return;
    }
    
    // Get the registration ID from the modal data attribute
    var registrationId = modal.getAttribute('data-registration-id');
    if (!registrationId) {
        alert('Error: Could not find registration ID.');
        return;
    }
    
    // Create and submit the form
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = 'pending_registrations.php';
    form.style.display = 'none';
    
    var registrationIdInput = document.createElement('input');
    registrationIdInput.type = 'hidden';
    registrationIdInput.name = 'registration_id';
    registrationIdInput.value = registrationId;
    
    var actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = isApproval ? 'approve' : 'decline';
    
    var remarksInput = document.createElement('input');
    remarksInput.type = 'hidden';
    remarksInput.name = 'admin_remarks';
    remarksInput.value = remarks;
    
    form.appendChild(registrationIdInput);
    form.appendChild(actionInput);
    form.appendChild(remarksInput);
    
    document.body.appendChild(form);
    form.submit();
}

// Function to open decline modal popup
window.openDeclineModal = function() {
    console.log('openDeclineModal called');
    
    // Get the registration ID from the current modal
    var currentModal = document.getElementById('simpleModal');
    var registrationId = null;
    if (currentModal) {
        registrationId = currentModal.getAttribute('data-registration-id');
    }
    
    if (!registrationId) {
        alert('Registration ID not found. Please try again.');
        return;
    }
    
    var content = `
        <div style="padding: 20px;">
            <div style="background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; padding: 15px; margin-bottom: 20px;">
                <h5 style="color: #721c24; margin: 0 0 10px 0;"><i class="fa fa-exclamation-triangle"></i> Decline Registration</h5>
                <p style="color: #721c24; margin: 0; font-size: 14px;">Please provide a reason for declining this registration. This action cannot be undone.</p>
            </div>
            
            <div style="margin-bottom: 20px;">
                <label for="declineReason" style="display: block; margin-bottom: 8px; font-weight: bold; color: #495057;">Select Decline Reason (Required):</label>
                <div style="margin-bottom: 10px;">
                    <label style="display: flex; align-items: center; padding: 10px; background: #fff; border: 1px solid #ced4da; border-radius: 4px; cursor: pointer; margin-bottom: 5px;">
                        <input type="radio" name="declineReason" value="Property information is incomplete. Kindly proceed to the Assessor's Office for verification and interview." style="margin-right: 10px;">
                        <span style="font-size: 14px;">Property information is incomplete. Kindly proceed to the Assessor's Office for verification and interview.</span>
                    </label>
                </div>
                <div style="margin-bottom: 10px;">
                    <label style="display: flex; align-items: center; padding: 10px; background: #fff; border: 1px solid #ced4da; border-radius: 4px; cursor: pointer; margin-bottom: 5px;">
                        <input type="radio" name="declineReason" value="The uploaded property photo is incorrect. Please provide the correct image." style="margin-right: 10px;">
                        <span style="font-size: 14px;">The uploaded property photo is incorrect. Please provide the correct image.</span>
                    </label>
                </div>
            </div>
            
            <div style="margin-bottom: 20px;">
                <label for="declineRemarks" style="display: block; margin-bottom: 8px; font-weight: bold; color: #495057;">Additional Remarks (Optional):</label>
                <textarea id="declineRemarks" style="width: 100%; height: 80px; padding: 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; resize: vertical;" placeholder="Provide additional details about why this registration is being declined..."></textarea>
            </div>
            
            <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; padding: 15px;">
                <h6 style="color: #856404; margin: 0 0 10px 0; font-size: 14px;"><i class="fa fa-info-circle"></i> Important Notice</h6>
                <ul style="color: #856404; margin: 0; padding-left: 20px; font-size: 13px;">
                    <li>This action will permanently decline the registration</li>
                    <li>The property owner will be notified of the decline</li>
                    <li>You can provide feedback for the property owner to resubmit</li>
                </ul>
            </div>
        </div>
    `;
    
    console.log('Creating decline modal with registration ID:', registrationId);
    showSimpleModal('Decline Registration', content, 'submitDeclineModal', 'Decline Registration', 'btn-danger', {'data-registration-id': registrationId});
};

// Function to submit decline modal
window.submitDeclineModal = function() {
    console.log('submitDeclineModal called');
    
    // Get the registration ID from the current modal
    var currentModal = document.getElementById('simpleModal');
    var registrationId = null;
    if (currentModal) {
        registrationId = currentModal.getAttribute('data-registration-id');
    }
    
    if (!registrationId) {
        alert('Registration ID not found. Please try again.');
        return;
    }
    
    // Get selected reason
    var selectedReason = document.querySelector('input[name="declineReason"]:checked');
    if (!selectedReason) {
        alert('Please select a reason for declining the registration.');
        return;
    }
    
    // Get additional remarks
    var remarks = document.getElementById('declineRemarks').value.trim();
    
    // Confirm the action
    if (!confirm('Are you sure you want to decline this registration? This action cannot be undone.')) {
        return;
    }
    
    // Show processing message
    var processingContent = `
        <div style="text-align: center; padding: 20px;">
            <i class="fa fa-spinner fa-spin" style="font-size: 24px; color: #dc3545;"></i>
            <p style="margin-top: 10px;">Processing registration decline...</p>
        </div>
    `;
    
    // Update modal content
    var modalContent = document.getElementById('modalContent');
    if (modalContent) {
        modalContent.innerHTML = processingContent;
    }
    
    // Process the decline
    var formData = new FormData();
    formData.append('action', 'decline');
    formData.append('registration_id', registrationId);
    formData.append('admin_remarks', selectedReason.value + (remarks ? '\n\nAdditional Remarks: ' + remarks : ''));
    
    fetch('pending_registrations.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Registration declined successfully.');
            closeSimpleModal();
            location.reload(); // Refresh the page to update the list
        } else {
            alert('Error declining registration: ' + (data.message || 'Unknown error'));
            // Restore original content
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error declining registration. Please try again.');
        location.reload();
    });
};

// Define functions immediately in head - they will be available when buttons are clicked
window.searchProperties = function(id, ownerName, pin, tdn) {
    console.log('Search function called with ID:', id, 'Name:', ownerName, 'PIN:', pin, 'TDN:', tdn);
    
    // Make AJAX request to search for existing properties
    var formData = new FormData();
    formData.append('action', 'search');
    formData.append('pin', pin || '');
    formData.append('tdn', tdn || '');
    
    fetch('pending_registrations.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        // Parse the response and show results
        var content = `
            <div style="margin: 15px 0;">
                <h5><i class="fa fa-search"></i> Search Results for ${ownerName}</h5>
                <p><strong>Registration ID:</strong> ${id}</p>
                <p><strong>PIN:</strong> ${pin || 'N/A'}</p>
                <p><strong>TDN:</strong> ${tdn || 'N/A'}</p>
            </div>
        `;
        
        if (data.includes('No existing properties found')) {
            content += `
                <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 15px 0;">
                    <p style="color: #155724; margin: 0;"><i class="fa fa-check-circle"></i> No existing properties found with this PIN or TDN.</p>
                </div>
            `;
        } else {
            content += `
                <div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 5px; margin: 15px 0;">
                    <h6 style="color: #721c24; margin-top: 0;"><i class="fa fa-exclamation-triangle"></i> Existing Properties Found:</h6>
                    <div style="max-height: 200px; overflow-y: auto;">
                        ${data}
                    </div>
                </div>
            `;
        }
        
        content += `
            <div style="margin: 15px 0;">
                <label for="modalRemarks">Admin Remarks:</label>
                <textarea id="modalRemarks" style="width: 100%; height: 80px; margin-top: 5px;" placeholder="Add any remarks about the search results..."></textarea>
            </div>
        `;
        
        // Add action buttons based on search results
        var hasConflicts = !data.includes('No existing properties found');
        if (hasConflicts) {
            content += `
                <div style="margin: 15px 0; text-align: center;">
                    <button type="button" class="btn btn-danger" onclick="submitActionFromSearch(${id}, 'decline', 'modalRemarks')" style="margin-right: 10px;">
                        <i class="fa fa-times"></i> Decline Registration
                    </button>
                    <button type="button" class="btn btn-warning" onclick="submitActionFromSearch(${id}, 'approve', 'modalRemarks')">
                        <i class="fa fa-check"></i> Approve Anyway
                    </button>
                </div>
            `;
        } else {
            content += `
                <div style="margin: 15px 0; text-align: center;">
                    <button type="button" class="btn btn-success" onclick="submitActionFromSearch(${id}, 'approve', 'modalRemarks')" style="margin-right: 10px;">
                        <i class="fa fa-check"></i> Approve Registration
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="submitActionFromSearch(${id}, 'decline', 'modalRemarks')">
                        <i class="fa fa-times"></i> Decline
                    </button>
                </div>
            `;
        }
        
        showSimpleModal('Property Search Results', content, 'closeSimpleModal', 'Close', 'btn-default');
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error searching for existing properties. Please try again.');
    });
};

// Function to submit action from search results
window.submitActionFromSearch = function(registrationId, action, remarksId) {
    var remarksTextarea = document.getElementById(remarksId);
    var remarks = remarksTextarea ? remarksTextarea.value : '';
    
    // Validate required fields for decline
    if (action === 'decline' && remarks.trim() === '') {
        alert('Please provide a reason for declining this registration.');
        return;
    }
    
    // For approve action, use the new processing/success flow
    if (action === 'approve') {
        // Show processing message
        var processingContent = `
            <div style="text-align: center; padding: 20px;">
                <i class="fa fa-spinner fa-spin" style="font-size: 24px; color: #007bff;"></i>
                <p style="margin-top: 10px;">Processing registration approval...</p>
            </div>
        `;
        
        showSimpleModal('Processing...', processingContent, 'closeSimpleModal', 'Close', 'btn-default', {'hide-footer': true});
        
        // Process the approval
        var formData = new FormData();
        formData.append('action', 'approve');
        formData.append('registration_id', registrationId);
        formData.append('admin_remarks', remarks);
        
        fetch('pending_registrations.php', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success message
                var successContent = `
                    <div style="text-align: center; padding: 20px;">
                        <i class="fa fa-check-circle" style="font-size: 48px; color: #28a745;"></i>
                        <h4 style="color: #28a745; margin-top: 15px;">Registration Approved Successfully!</h4>
                        <p>Registration has been approved.</p>
                    </div>
                `;
                
                // Update modal content
                var modal = document.getElementById('simpleModal');
                if (modal) {
                    var modalContent = modal.querySelector('#modalContent');
                    if (modalContent) {
                        modalContent.innerHTML = successContent;
                    }
                    var modalTitle = modal.querySelector('h4');
                    if (modalTitle) {
                        modalTitle.textContent = 'Success';
                    }
                    
                    // Hide the header buttons for success message
                    var headerButtons = modal.querySelector('div[style*="display: flex; gap: 10px;"]');
                    if (headerButtons) {
                        headerButtons.style.display = 'none';
                    }
                }
                
                // Auto close after 2 seconds
                setTimeout(function() {
                    closeSimpleModal();
                    window.location.reload();
                }, 2000);
            } else {
                alert('Error approving registration: ' + (data.message || 'Unknown error'));
                closeSimpleModal();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error approving registration: ' + error.message);
            closeSimpleModal();
        });
        return;
    }
    
    // For decline action, use the old form submission method
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = 'pending_registrations.php';
    form.style.display = 'none';
    
    var registrationIdInput = document.createElement('input');
    registrationIdInput.type = 'hidden';
    registrationIdInput.name = 'registration_id';
    registrationIdInput.value = registrationId;
    
    var actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = action;
    
    var remarksInput = document.createElement('input');
    remarksInput.type = 'hidden';
    remarksInput.name = 'admin_remarks';
    remarksInput.value = remarks;
    
    form.appendChild(registrationIdInput);
    form.appendChild(actionInput);
    form.appendChild(remarksInput);
    
    document.body.appendChild(form);
    form.submit();
};

// Function to generate TDN
window.generateTDN = function(barangayCode) {
    var generatedTDNDiv = document.getElementById('generatedTDN');
    var tdnValueSpan = document.getElementById('tdnValue');
    
    if (!generatedTDNDiv || !tdnValueSpan) {
        // Elements not found, create them dynamically
        var modal = document.getElementById('simpleModal');
        if (!modal) {
            alert('Error: Modal not found.');
            return;
        }
        
        // Find the TDN section and create the generated TDN display
        var tdnSection = modal.querySelector('[style*="background: #fff3cd"]');
        if (tdnSection) {
            var generatedDiv = document.createElement('div');
            generatedDiv.id = 'generatedTDN';
            generatedDiv.style.cssText = 'margin-top: 10px; padding: 10px; background: #e9ecef; border-radius: 3px; font-family: monospace; font-weight: bold; color: #495057; display: block;';
            generatedDiv.innerHTML = 'Generated TDN: <span id="tdnValue"></span>';
            tdnSection.appendChild(generatedDiv);
            
            // Update references
            generatedTDNDiv = document.getElementById('generatedTDN');
            tdnValueSpan = document.getElementById('tdnValue');
        }
    }
    
    if (!generatedTDNDiv || !tdnValueSpan) {
        alert('Error: Could not create TDN display elements.');
        return;
    }
    
    // Auto-generate next sequential TDN instead of manual input
    // Make AJAX call to get next TDN
    var formData = new FormData();
    formData.append('action', 'get_next_tdn');
    formData.append('barangay_code', barangayCode);
    
    fetch('pending_registrations.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.tdn) {
            var generatedTDN = data.tdn;
            
            // Display the generated TDN with save button
            tdnValueSpan.textContent = generatedTDN;
            generatedTDNDiv.style.display = 'block';
            
            // Add save button if it doesn't exist
            var saveButtonContainer = document.getElementById('saveButtonContainer');
            if (!saveButtonContainer) {
                var saveContainer = document.createElement('div');
                saveContainer.id = 'saveButtonContainer';
                saveContainer.style.marginTop = '10px';
                saveContainer.innerHTML = `
                    <button type="button" onclick="saveGeneratedTDN('${generatedTDN}')" style="padding: 8px 15px; background: #28a745; color: white; border: none; border-radius: 3px; cursor: pointer; margin-right: 10px;">
                        <i class="fa fa-save"></i> Save TDN
                    </button>
                    <button type="button" onclick="copyTDNToClipboard('${generatedTDN}')" style="padding: 8px 15px; background: #007bff; color: white; border: none; border-radius: 3px; cursor: pointer;">
                        <i class="fa fa-copy"></i> Copy
                    </button>
                `;
                generatedTDNDiv.appendChild(saveContainer);
            } else {
                // Update existing save button with new TDN
                saveButtonContainer.innerHTML = `
                    <button type="button" onclick="saveGeneratedTDN('${generatedTDN}')" style="padding: 8px 15px; background: #28a745; color: white; border: none; border-radius: 3px; cursor: pointer; margin-right: 10px;">
                        <i class="fa fa-save"></i> Save TDN
                    </button>
                    <button type="button" onclick="copyTDNToClipboard('${generatedTDN}')" style="padding: 8px 15px; background: #007bff; color: white; border: none; border-radius: 3px; cursor: pointer;">
                        <i class="fa fa-copy"></i> Copy
                    </button>
                `;
            }
        } else {
            alert('Error generating TDN: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error generating TDN. Please try again.');
    });
};

// Function to save generated TDN
window.saveGeneratedTDN = function(tdn) {
    // Get the registration ID from the modal data attribute
    var modal = document.getElementById('simpleModal');
    if (!modal) return;
    
    var registrationId = modal.dataset.registrationId;
    if (!registrationId) {
        alert('Error: Could not find registration ID from modal data attribute.');
        return;
    }
    
    // Create and submit form to save TDN
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = 'pending_registrations.php';
    form.style.display = 'none';
    
    var registrationIdInput = document.createElement('input');
    registrationIdInput.type = 'hidden';
    registrationIdInput.name = 'registration_id';
    registrationIdInput.value = registrationId;
    
    var tdnInput = document.createElement('input');
    tdnInput.type = 'hidden';
    tdnInput.name = 'generated_tdn';
    tdnInput.value = tdn;
    
    var actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'save_tdn';
    
    form.appendChild(registrationIdInput);
    form.appendChild(tdnInput);
    form.appendChild(actionInput);
    
    document.body.appendChild(form);
    form.submit();
};

// Function to auto-save TDN when modal is closed
window.autoSaveTDNOnClose = function() {
    var modal = document.getElementById('simpleModal');
    if (!modal) return;
    
    var tdnValueSpan = document.getElementById('tdnValue');
    if (!tdnValueSpan || tdnValueSpan.textContent.trim() === '') return;
    
    var generatedTDN = tdnValueSpan.textContent.trim();
    var registrationId = modal.dataset.registrationId;
    
    if (registrationId && generatedTDN) {
        // Create and submit form to save TDN
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = 'pending_registrations.php';
        form.style.display = 'none';
        
        var registrationIdInput = document.createElement('input');
        registrationIdInput.type = 'hidden';
        registrationIdInput.name = 'registration_id';
        registrationIdInput.value = registrationId;
        
        var tdnInput = document.createElement('input');
        tdnInput.type = 'hidden';
        tdnInput.name = 'generated_tdn';
        tdnInput.value = generatedTDN;
        
        var actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'save_tdn';
        
        form.appendChild(registrationIdInput);
        form.appendChild(tdnInput);
        form.appendChild(actionInput);
        
        document.body.appendChild(form);
        form.submit();
    }
};

// Function to copy TDN to clipboard
window.copyTDNToClipboard = function(tdn) {
    navigator.clipboard.writeText(tdn).then(function() {
        // Show success message
        alert('TDN copied to clipboard: ' + tdn);
    }).catch(function(err) {
        console.error('Could not copy to clipboard: ', err);
        // Fallback: select the text
        var tdnValueSpan = document.getElementById('tdnValue');
        if (tdnValueSpan) {
            var range = document.createRange();
            range.selectNode(tdnValueSpan);
            window.getSelection().removeAllRanges();
            window.getSelection().addRange(range);
            alert('TDN selected: ' + tdn + '\nPress Ctrl+C to copy');
        }
    });
};

window.approveRegistration = function(id, ownerName) {
    console.log('Approve function called with ID:', id, 'Name:', ownerName);
    
    // Show processing message
    var processingContent = `
        <div style="text-align: center; padding: 15px;">
            <i class="fa fa-spinner fa-spin" style="font-size: 18px; color: #007bff;"></i>
            <p style="margin-top: 8px; font-size: 14px;">Processing approval and generating TDN...</p>
        </div>
    `;
    
    showSimpleModal('Processing...', processingContent, 'closeSimpleModal', 'Close', 'btn-default', {'hide-footer': true, 'hide-header-close': true});
    
    // First, generate TDN automatically
    var params = new URLSearchParams();
    params.append('action', 'get_active_tdn_year');
    params.append('registration_id', id);
    
    fetch('pending_registrations.php', {
        method: 'POST',
        body: params
    })
    .then(response => response.json())
    .then(tdnData => {
        console.log('TDN generation response:', tdnData);
        
        if (tdnData.success && tdnData.active_year) {
            // Generate the complete TDN number: Year-BarangayCode-AvailableTDN
            var nextAvailable = tdnData.next_available || 1;
            var barangayCode = tdnData.barangay_code || '001';
            var generatedTDN = tdnData.active_year + '-' + barangayCode + '-' + String(nextAvailable).padStart(4, '0');
            
            console.log('Generated TDN for approval:', generatedTDN);
            
            // Now process the approval with the generated TDN
            var formData = new FormData();
            formData.append('action', 'approve');
            formData.append('registration_id', id);
            formData.append('admin_remarks', 'Registration approved by administrator with TDN: ' + generatedTDN);
            formData.append('tdn', generatedTDN);
            
            return fetch('pending_registrations.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });
        } else {
            throw new Error('Failed to generate TDN: ' + (tdnData.message || 'Unknown error'));
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message with TDN
            var successContent = `
                <div style="text-align: center; padding: 15px;">
                    <i class="fa fa-check-circle" style="font-size: 32px; color: #28a745;"></i>
                    <h5 style="color: #28a745; margin-top: 10px;">Registration Approved!</h5>
                    <p style="margin-bottom: 10px;">Registration for <strong>${ownerName}</strong> has been approved.</p>
                    <div style="background: #f8f9fa; padding: 10px; border-radius: 4px; margin-top: 10px; border-left: 3px solid #28a745;">
                        <p style="margin: 0; font-weight: bold; color: #28a745; font-size: 14px;">TDN: <span style="font-family: monospace; font-size: 14px;">${data.tdn || 'Generated'}</span></p>
                    </div>
                </div>
            `;
            
            // Update modal content
            var modal = document.getElementById('simpleModal');
            if (modal) {
                var modalContent = modal.querySelector('#modalContent');
                if (modalContent) {
                    modalContent.innerHTML = successContent;
                }
                var modalTitle = modal.querySelector('h4');
                if (modalTitle) {
                    modalTitle.textContent = 'Success';
                }
                
                // Hide the header buttons for success message
                var headerButtons = modal.querySelector('div[style*="display: flex; gap: 10px;"]');
                if (headerButtons) {
                    headerButtons.style.display = 'none';
                }
            }
            
            // Auto close after 2 seconds
            setTimeout(function() {
                closeSimpleModal();
                window.location.reload();
            }, 2000);
        } else {
            alert('Error approving registration: ' + (data.message || 'Unknown error'));
            closeSimpleModal();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error approving registration: ' + error.message);
        closeSimpleModal();
    });
};

window.declineRegistration = function(id, ownerName) {
    console.log('Decline function called with ID:', id, 'Name:', ownerName);
    
    var content = `
        <p><strong>Processing registration for:</strong> ${ownerName}</p>
        <p><strong>Registration ID:</strong> ${id}</p>
        <div style="margin: 10px 0; position: relative; z-index: 10003;">
            <label style="font-weight: bold; margin-bottom: 10px; display: block;">Select Decline Reason (Required):</label>
            <div style="position: relative; width: 100%;">
                <label style="display: block; margin-bottom: 10px; padding: 12px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; background: #f9f9f9; line-height: 1.4;">
                    <input type="radio" name="declineReason" value="incomplete_property_info" style="margin-right: 10px; vertical-align: top; margin-top: 2px;">
                    <span style="font-size: 13px; display: inline-block; width: calc(100% - 25px);">Property information is incomplete. Kindly proceed to the Assessor's Office for verification and interview.</span>
                </label>
                <label style="display: block; margin-bottom: 10px; padding: 12px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; background: #f9f9f9; line-height: 1.4;">
                    <input type="radio" name="declineReason" value="incorrect_photo" style="margin-right: 10px; vertical-align: top; margin-top: 2px;">
                    <span style="font-size: 13px; display: inline-block; width: calc(100% - 25px);">The uploaded property photo is incorrect. Please provide the correct image.</span>
                </label>
            </div>
        </div>
    `;
    
    console.log('Creating modal with content:', content);
    showSimpleModal('Decline Registration', content, 'submitDeclineModal', 'Decline Registration', 'btn-danger', {'data-registration-id': id});
};


// Custom dropdown functions
function toggleCustomDropdown() {
    console.log('toggleCustomDropdown called');
    var dropdown = document.getElementById('dropdownOptions');
    console.log('dropdown element found:', dropdown);
    if (dropdown) {
        var isVisible = dropdown.style.display === 'block';
        dropdown.style.display = isVisible ? 'none' : 'block';
        console.log('Custom dropdown display set to:', dropdown.style.display);
        console.log('Dropdown is now visible:', dropdown.style.display === 'block');
    } else {
        console.error('dropdownOptions element not found');
    }
}

function selectCustomOption(value, text) {
    console.log('selectCustomOption called with:', value, text);
    var selectedReason = document.getElementById('selectedReason');
    var hiddenInput = document.getElementById('declineReason');
    var dropdown = document.getElementById('dropdownOptions');
    
    console.log('Elements found:');
    console.log('selectedReason:', selectedReason);
    console.log('hiddenInput:', hiddenInput);
    console.log('dropdown:', dropdown);
    
    if (selectedReason) {
        selectedReason.textContent = text;
        console.log('Updated selectedReason to:', text);
    }
    if (hiddenInput) {
        hiddenInput.value = value;
        console.log('Updated hiddenInput to:', value);
    }
    if (dropdown) {
        dropdown.style.display = 'none';
        console.log('Hidden dropdown');
    }
    console.log('Custom option selected:', text);
}

// Make functions globally available
window.toggleCustomDropdown = toggleCustomDropdown;
window.selectCustomOption = selectCustomOption;

// Function to submit decline modal with validation
window.submitDeclineModal = function() {
    var modal = document.getElementById('simpleModal');
    if (!modal) return;
    
    var selectedRadio = document.querySelector('input[name="declineReason"]:checked');
    
    if (!selectedRadio) {
        alert('Please select a decline reason.');
        return;
    }
    
    var selectedValue = selectedRadio.value;
    var selectedText = selectedRadio.nextElementSibling.textContent;
    
    // Get the registration ID from the modal data attribute
    var registrationId = modal.getAttribute('data-registration-id');
    if (!registrationId) {
        alert('Error: Could not find registration ID.');
        return;
    }
    
    // Create and submit the form
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = 'pending_registrations.php';
    form.style.display = 'none';
    
    var registrationIdInput = document.createElement('input');
    registrationIdInput.type = 'hidden';
    registrationIdInput.name = 'registration_id';
    registrationIdInput.value = registrationId;
    
    var actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'decline';
    
    var remarksInput = document.createElement('input');
    remarksInput.type = 'hidden';
    remarksInput.name = 'admin_remarks';
    remarksInput.value = selectedText;
    
    form.appendChild(registrationIdInput);
    form.appendChild(actionInput);
    form.appendChild(remarksInput);
    
    document.body.appendChild(form);
    form.submit();
};

window.manageProperty = function(id, ownerName, pin, tdn, classification, area, barangay) {
    console.log('Manage Property function called with ID:', id, 'Name:', ownerName);
    
    // Create property management interface
    var content = `
        <div style="margin: 15px 0;">
            <h5><i class="fa fa-cogs"></i> Property Management</h5>
            
            <div style="background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #2196f3;">
                <h6 style="color: #1976d2; margin-top: 0;"><i class="fa fa-info-circle"></i> Current Property Information</h6>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Property Type:</strong> Land</p>
                        <p><strong>Classification:</strong> ${classification || 'N/A'}</p>
                        <p><strong>Area:</strong> ${area ? area + ' sq.m' : 'N/A'}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>PIN:</strong> ${pin || 'N/A'}</p>
                        <p><strong>TDN:</strong> ${tdn || 'Not generated'}</p>
                        <p><strong>Location:</strong> ${barangay || 'N/A'}, Bago City, Negros Occidental</p>
                    </div>
                </div>
            </div>
            
            
            
            <div style="margin: 15px 0;">
                <label for="modalRemarks">Admin Remarks:</label>
                <textarea id="modalRemarks" style="width: 100%; height: 80px; margin-top: 5px;" placeholder="Add any remarks about the property management action..."></textarea>
            </div>
        </div>
    `;
    
    showSimpleModal('Manage Property - ' + ownerName, content, 'closeSimpleModal', 'Close', 'btn-default', {'data-registration-id': id});
};




// Function to get district and barangay from PIN
function getDistrictFromPIN(pin) {
    if (!pin) return 'N/A';
    
    // Extract barangay code from PIN (assuming format like 144-01-0021-85-937)
    // Barangay code is typically the 3rd part (0021)
    var pinParts = pin.split('-');
    if (pinParts.length >= 3) {
        var barangayCode = pinParts[2];
        
        // Map barangay codes to districts and specific barangay names
        var barangayMapping = {
            '0001': { district: 'District 1', barangay: 'POBLACION' },
            '0002': { district: 'District 2', barangay: 'ABUANAN' },
            '0003': { district: 'District 2', barangay: 'ALIANZA' },
            '0004': { district: 'District 2', barangay: 'ATIPULUAN' },
            '0005': { district: 'District 2', barangay: 'BACONG-MONTILLA' },
            '0006': { district: 'District 1', barangay: 'BAGROY' },
            '0007': { district: 'District 1', barangay: 'BALINGASAG' },
            '0008': { district: 'District 2', barangay: 'BINUBUHAN' },
            '0009': { district: 'District 1', barangay: 'BUSAY' },
            '0010': { district: 'District 1', barangay: 'CALUMANGAN' },
            '0011': { district: 'District 1', barangay: 'CARIDAD' },
            '0012': { district: 'District 1', barangay: 'DULAO' },
            '0013': { district: 'District 2', barangay: 'ILIJAN' },
            '0014': { district: 'District 1', barangay: 'LAG-ASAN' },
            '0015': { district: 'District 2', barangay: 'MA-AO' },
            '0016': { district: 'District 2', barangay: 'DON JORGE L. ARANETA' },
            '0017': { district: 'District 2', barangay: 'MAILUM' },
            '0018': { district: 'District 1', barangay: 'MALINGIN' },
            '0019': { district: 'District 1', barangay: 'NAPOLES' },
            '0020': { district: 'District 1', barangay: 'PACOL' },
            '0021': { district: 'District 1', barangay: 'SAGASA' },
            '0022': { district: 'District 1', barangay: 'SAMPNIT' },
            '0023': { district: 'District 1', barangay: 'TABUNAN' },
            '0024': { district: 'District 1', barangay: 'TALOC' }
        };
        
        var mapping = barangayMapping[barangayCode];
        if (mapping) {
            return mapping.district;
        }
    }
    
    return 'N/A';
}

function getBarangayFromPIN(pin) {
    if (!pin) return 'N/A';
    
    // Extract barangay code from PIN (assuming format like 144-01-0021-85-937)
    // Barangay code is typically the 3rd part (0021)
    var pinParts = pin.split('-');
    if (pinParts.length >= 3) {
        var barangayCode = pinParts[2];
        
        // Map barangay codes to districts and specific barangay names
        var barangayMapping = {
            '0001': { district: 'District 1', barangay: 'POBLACION' },
            '0002': { district: 'District 2', barangay: 'ABUANAN' },
            '0003': { district: 'District 2', barangay: 'ALIANZA' },
            '0004': { district: 'District 2', barangay: 'ATIPULUAN' },
            '0005': { district: 'District 2', barangay: 'BACONG-MONTILLA' },
            '0006': { district: 'District 1', barangay: 'BAGROY' },
            '0007': { district: 'District 1', barangay: 'BALINGASAG' },
            '0008': { district: 'District 2', barangay: 'BINUBUHAN' },
            '0009': { district: 'District 1', barangay: 'BUSAY' },
            '0010': { district: 'District 1', barangay: 'CALUMANGAN' },
            '0011': { district: 'District 1', barangay: 'CARIDAD' },
            '0012': { district: 'District 1', barangay: 'DULAO' },
            '0013': { district: 'District 2', barangay: 'ILIJAN' },
            '0014': { district: 'District 1', barangay: 'LAG-ASAN' },
            '0015': { district: 'District 2', barangay: 'MA-AO' },
            '0016': { district: 'District 2', barangay: 'DON JORGE L. ARANETA' },
            '0017': { district: 'District 2', barangay: 'MAILUM' },
            '0018': { district: 'District 1', barangay: 'MALINGIN' },
            '0019': { district: 'District 1', barangay: 'NAPOLES' },
            '0020': { district: 'District 1', barangay: 'PACOL' },
            '0021': { district: 'District 1', barangay: 'SAGASA' },
            '0022': { district: 'District 1', barangay: 'SAMPNIT' },
            '0023': { district: 'District 1', barangay: 'TABUNAN' },
            '0024': { district: 'District 1', barangay: 'TALOC' }
        };
        
        var mapping = barangayMapping[barangayCode];
        if (mapping) {
            return mapping.barangay;
        }
    }
    
    return 'N/A';
}

// Helper function to get base path for images (consistent across all image paths)
function getImageBasePath() {
    var pathname = window.location.pathname; // e.g., "/capstone1/pending_registrations.php" or "/pending_registrations.php"
    
    // Remove the PHP filename if it exists
    pathname = pathname.replace(/\/[^\/]*\.php$/, '');
    
    // Extract project folder (first non-empty part after /)
    var parts = pathname.split('/').filter(function(p) { return p.length > 0; });
    if (parts.length > 0) {
        var projectFolder = parts[0];
        return '/' + projectFolder + '/';
    }
    // If no project folder, return root path
    return '/';
}

// Helper function to normalize image path (consistent across all image paths)
// Follows Registration 106 format: DB stores "uploads/property_images/file.jpg"
// Returns: "/capstone1/uploads/property_images/file.jpg"
function normalizeImagePath(imagePath) {
    console.log('📁 normalizeImagePath() called with:', imagePath);
    
    if (!imagePath || typeof imagePath !== 'string' || imagePath.trim() === '') {
        console.warn('normalizeImagePath: Invalid imagePath:', imagePath);
        return '';
    }
    
    // If already a full URL, return as-is
    if (imagePath.startsWith('http://') || imagePath.startsWith('https://')) {
        console.log('   Already a full URL, returning as-is');
        return imagePath;
    }
    
    // Get base path first
    var basePath = getImageBasePath(); // Returns "/capstone1/" or "/"
    console.log('   Base path:', basePath);
    
    // If already starts with basePath, clean it and return
    if (imagePath.startsWith(basePath)) {
        var cleaned = imagePath.replace(/([^:])\/\//g, '$1/');
        console.log('   Already starts with basePath, returning cleaned:', cleaned);
        return cleaned;
    }
    
    // Remove escape sequences from JSON (uploads\/property_images\/file.jpg → uploads/property_images/file.jpg)
    var cleanPath = imagePath.replace(/\\\//g, '/');
    console.log('   After removing escape sequences:', cleanPath);
    
    // Remove any leading slashes (input like "uploads/property_images/file.jpg" or "/uploads/...")
    cleanPath = cleanPath.replace(/^\/+/, '');
    console.log('   After removing leading slashes:', cleanPath);
    
    // If path already starts with basePath (without trailing slash), remove it to avoid duplication
    var basePathNoSlash = basePath.replace(/\/$/, ''); // Remove trailing slash
    if (basePathNoSlash && cleanPath.startsWith(basePathNoSlash)) {
        cleanPath = cleanPath.substring(basePathNoSlash.length);
        cleanPath = cleanPath.replace(/^\/+/, ''); // Remove any leading slashes after removal
        console.log('   Removed basePath from start:', cleanPath);
    }
    
    // CRITICAL: If path already starts with "uploads/", prepend base path
    if (cleanPath.startsWith('uploads/')) {
        var finalPath = basePath + cleanPath;
        finalPath = finalPath.replace(/([^:])\/\//g, '$1/'); // Remove double slashes
        console.log('   ✅ Path starts with uploads/, returning:', finalPath);
        return finalPath; // Already absolute (starts with /)
    }
    
    // If path starts with "property_images/" or "id_images/", add "uploads/" prefix
        if (cleanPath.startsWith('property_images/') || cleanPath.startsWith('id_images/')) {
            cleanPath = 'uploads/' + cleanPath;
        console.log('   Added uploads/ prefix:', cleanPath);
    } else if (cleanPath.indexOf('uploads/') === -1) {
        // Path doesn't contain "uploads/" at all, assume it needs the prefix
        // But first check if it looks like a Windows absolute path
        if (cleanPath.match(/^[A-Z]:\\/i) || cleanPath.match(/^[A-Z]:\//i) || cleanPath.indexOf('xampp') !== -1 || cleanPath.indexOf('htdocs') !== -1) {
            // This is an absolute path, try to extract relative part
            var uploadsPos = cleanPath.indexOf('uploads/');
            if (uploadsPos !== -1) {
                cleanPath = cleanPath.substring(uploadsPos);
                console.log('   Extracted relative path from absolute:', cleanPath);
        } else {
                console.warn('normalizeImagePath: Absolute path detected but no uploads/ found:', imagePath);
                return ''; // Can't process this
            }
        } else {
            // Relative path without uploads/ prefix, add it
            cleanPath = 'uploads/' + cleanPath;
            console.log('   Added uploads/ prefix (relative path):', cleanPath);
        }
    }
    
    // Combine base path with cleaned path
    var finalPath = basePath + cleanPath;
    finalPath = finalPath.replace(/([^:])\/\//g, '$1/'); // Remove double slashes
    console.log('   ✅ Final normalized path:', finalPath);
    return finalPath; // Always absolute (basePath starts with /)
}

window.viewRegistrationDetails = function(id) {
    console.log('=== VIEW REGISTRATION DETAILS ===');
    console.log('Registration ID:', id);
    
    // Show loading modal first
    var loadingContent = `
        <div style="text-align: center; padding: 20px;">
            <i class="fa fa-spinner fa-spin" style="font-size: 24px; color: #007bff;"></i>
            <p style="margin-top: 10px;">Loading registration details...</p>
        </div>
    `;
    showSimpleModal('Loading...', loadingContent, 'closeSimpleModal', 'Close', 'btn-default', {'data-registration-id': id, 'hide-footer': true});
    
    // Fetch complete registration data via AJAX
    console.log('Creating FormData for AJAX request...');
    var formData = new FormData();
    formData.append('action', 'get_registration_details');
    formData.append('registration_id', id);
    
    console.log('FormData created, making AJAX request...');
    console.log('Action:', 'get_registration_details');
    console.log('Registration ID:', id);
    
    // Add timeout to prevent infinite loading
    var timeoutId = setTimeout(function() {
        alert('Request timed out. Please try again.');
        closeSimpleModal();
    }, 10000); // 10 second timeout
    
    fetch('pending_registrations.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('AJAX Response status:', response.status);
        console.log('AJAX Response ok:', response.ok);
        console.log('AJAX Response headers:', response.headers);
        if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.status);
        }
        return response.text(); // Get as text first to see raw response
    })
    .then(text => {
        console.log('Raw AJAX response text:', text);
        console.log('Response text length:', text.length);
        
        try {
            var data = JSON.parse(text);
            console.log('Parsed JSON data:', data);
            return data;
        } catch (e) {
            console.error('JSON parsing error:', e);
            console.error('Raw response that failed to parse:', text);
            throw new Error('Failed to parse JSON response: ' + e.message);
        }
    })
    .then(data => {
        clearTimeout(timeoutId); // Clear timeout on success
        console.log('AJAX Response data received:', data);
        console.log('Data type:', typeof data);
        console.log('Data keys:', Object.keys(data));
        
        // Log image data for debugging
        console.log('Image data:', {
            'property_images type': typeof data.property_images,
            'property_images is array': Array.isArray(data.property_images),
            'property_images count': Array.isArray(data.property_images) ? data.property_images.length : 0,
            'id_image type': typeof data.id_image,
            'id_image length': data.id_image ? data.id_image.length : 0
        });
        
        if (data.error) {
            console.error('Registration details error:', data.error);
            alert('Error loading registration details: ' + data.error);
            closeSimpleModal();
            return;
        }
        
        // Process images for registration
        console.log('Processing images for registration:', data.id);
        
        // SIMPLIFIED IMAGE DETECTION: Direct field access
        // property_images is now an ARRAY from server (after our fix), not a string
        console.log('=== RAW DATA FROM SERVER ===');
        console.log('data.property_images:', data.property_images);
        console.log('data.property_images type:', typeof data.property_images);
        console.log('data.id_image:', data.id_image);
        console.log('data.id_image type:', typeof data.id_image);
        console.log('data.kind_of_property:', data.kind_of_property);
        
        var propertyImagesField = data.property_images || [];
        
        // CRITICAL: Check owner_id_image first, then fall back to id_image
        var idImageField = '';
        
        // Check owner_id_image first
        if (data.owner_id_image !== null && 
            data.owner_id_image !== undefined &&
            typeof data.owner_id_image === 'string') {
            var trimmedOwnerId = data.owner_id_image.trim();
            // Only use if it's not empty and not the string "null"
            if (trimmedOwnerId !== '' && trimmedOwnerId.toLowerCase() !== 'null') {
                idImageField = trimmedOwnerId;
                console.log('✅ Using owner_id_image:', idImageField);
            }
        }
        
        // Fall back to id_image if owner_id_image is not available
        if (idImageField === '' && data.id_image !== null && 
            data.id_image !== undefined &&
            typeof data.id_image === 'string') {
            var trimmed = data.id_image.trim();
            // Only use if it's not empty and not the string "null"
            if (trimmed !== '' && trimmed.toLowerCase() !== 'null') {
                idImageField = trimmed;
                console.log('✅ Using id_image (fallback):', idImageField);
            }
        }
        
        // CRITICAL: Debug ID image field immediately
        console.log('🔍 ID IMAGE FIELD DEBUG:');
        console.log('   data.id_image (raw):', data.id_image);
        console.log('   idImageField (normalized):', idImageField);
        console.log('   idImageField type:', typeof idImageField);
        console.log('   idImageField === "":', idImageField === '');
        if (typeof idImageField === 'string' && idImageField !== '') {
            console.log('   idImageField.length:', idImageField.length);
            console.log('   idImageField starts with uploads/:', idImageField.startsWith('uploads/'));
        }
        
        // Ensure propertyImagesField is an array
        if (!Array.isArray(propertyImagesField)) {
            if (typeof propertyImagesField === 'string' && propertyImagesField.trim() !== '' && propertyImagesField.trim() !== '[]' && propertyImagesField.trim() !== 'null') {
                try {
                    propertyImagesField = JSON.parse(propertyImagesField);
                    if (!Array.isArray(propertyImagesField)) {
                        console.log('⚠️ Parsed property_images but result is not array');
                        propertyImagesField = [];
                    }
                } catch (e) {
                    console.error('❌ Error parsing property_images JSON:', e);
                    propertyImagesField = [];
                }
            } else {
                console.log('⚠️ property_images is empty/null/invalid');
                propertyImagesField = [];
            }
        }
        
        console.log('Final propertyImagesField:', propertyImagesField);
        console.log('Final idImageField:', idImageField);
        
        
        // Fix image paths - ensure they have proper path prefix
        // propertyImagesField is now an ARRAY (not a string) after server fix
        var propertyImagesArray = null;
        if (Array.isArray(propertyImagesField)) {
            // Already an array, use it directly
            propertyImagesArray = propertyImagesField;
            console.log('propertyImagesField is already an array with', propertyImagesArray.length, 'items');
        } else if (typeof propertyImagesField === 'string' && propertyImagesField.trim() !== '' && propertyImagesField.trim() !== '[]' && propertyImagesField.trim() !== 'null') {
            // Still a string, try to parse it
            try {
                propertyImagesArray = JSON.parse(propertyImagesField);
                if (Array.isArray(propertyImagesArray)) {
                    console.log('Parsed propertyImagesField string to array');
                }
            } catch (e) {
                console.error('Error parsing property images:', e);
            }
        }
        
        // Paths from database are already relative (uploads/property_images/...)
        // Don't modify them - they're correct as-is (same as building registration)
        if (propertyImagesArray && Array.isArray(propertyImagesArray) && propertyImagesArray.length > 0) {
            propertyImagesField = propertyImagesArray; // Use directly - paths are already correct
            console.log('✅ Using property images array directly:', propertyImagesField);
        } else {
            propertyImagesField = []; // Ensure it's an empty array if invalid
        }
        
        // ID image path is already relative - validate but don't clear yet (check happens later)
        if (idImageField && typeof idImageField === 'string' && idImageField.trim() !== '' && idImageField.trim() !== 'null' && idImageField.trim() !== 'NULL') {
            // Path is already correct (uploads/id_images/...) - use as-is
            console.log('✅ ID image path is valid:', idImageField);
        } else {
            // Don't clear here - let the detection logic handle it later
            console.log('⚠️ ID image field appears empty/invalid (will be validated later):', idImageField);
        }
        
        // Debug information for troubleshooting
        console.log('=== REGISTRATION DATA DEBUG ===');
        console.log('Property Images Field:', propertyImagesField);
        console.log('ID Image Field:', idImageField);
        console.log('Property Images Type:', typeof propertyImagesField);
        console.log('ID Image Type:', typeof idImageField);
        console.log('Property Images Length:', propertyImagesField ? propertyImagesField.length : 0);
        console.log('ID Image Length:', idImageField ? idImageField.length : 0);
        console.log('All data keys:', Object.keys(data));
        console.log('Raw property_images from data:', data.property_images);
        console.log('Raw id_image from data:', data.id_image);
        console.log('===============================');
        
        
        
        // Try-catch wrapper for the entire content generation
        try {
        
        // Generate property images HTML before creating the main content
        var propertyImagesHTML = '';
        var idImageHTML = '';
        
        // Enhanced property images detection - more permissive
        console.log('=== PROPERTY IMAGES DETECTION ===');
        console.log('propertyImagesField:', propertyImagesField);
        console.log('propertyImagesField type:', typeof propertyImagesField);
        console.log('propertyImagesField length:', propertyImagesField ? propertyImagesField.length : 0);
        
        // Check if propertyImagesField is valid (handles both array and string)
        var hasValidPropertyImages = false;
        if (Array.isArray(propertyImagesField) && propertyImagesField.length > 0) {
            hasValidPropertyImages = true;
        } else if (typeof propertyImagesField === 'string' && 
                   propertyImagesField.trim() !== '' && 
                   propertyImagesField.trim() !== '[]' && 
                   propertyImagesField.trim() !== 'null' &&
                   propertyImagesField.trim() !== 'NULL' &&
                   propertyImagesField.length > 2) {
            // Try to parse as JSON string
            try {
                var parsed = JSON.parse(propertyImagesField);
                if (Array.isArray(parsed) && parsed.length > 0) {
                    propertyImagesField = parsed; // Convert to array
                    hasValidPropertyImages = true;
                }
            } catch (e) {
                console.error('Error parsing propertyImagesField:', e);
            }
        }
        
        if (hasValidPropertyImages) {
            console.log('✅ Property images detected, generating HTML');
            console.log('Calling generatePropertyImagesHTML with:', propertyImagesField);
            var imagesHTML = window.generatePropertyImagesHTML(propertyImagesField);
            console.log('Generated imagesHTML:', imagesHTML);
            
            propertyImagesHTML = '<div style="background: #e8f5e8; padding: 12px; border-radius: 6px; border-left: 3px solid #28a745; box-shadow: 0 1px 4px rgba(40,167,69,0.2);">';
            propertyImagesHTML += '<h6 style="margin: 0 0 10px 0; color: #155724; font-weight: bold; font-size: 13px;"><i class="fa fa-images"></i> Property Documentation</h6>';
            propertyImagesHTML += '<div id="property-images-container" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; justify-items: center; align-items: start;">';
            propertyImagesHTML += imagesHTML;
            propertyImagesHTML += '</div></div>';
        } else {
            console.log('❌ Property images not detected or empty');
        }
        
        // Enhanced ID image detection - more permissive (SAME AS PROPERTY IMAGES)
        console.log('=== ID IMAGE DETECTION ===');
        console.log('idImageField:', idImageField);
        console.log('idImageField type:', typeof idImageField);
        console.log('idImageField === null:', idImageField === null);
        console.log('idImageField === undefined:', idImageField === undefined);
        console.log('idImageField length:', idImageField ? idImageField.length : 0);
        if (typeof idImageField === 'string') {
            console.log('idImageField.trim():', idImageField.trim());
            console.log('idImageField.trim() === "":', idImageField.trim() === '');
            console.log('idImageField.trim() === "null":', idImageField.trim() === 'null');
        }
        
        // Check for ID image (same validation as property images - be more permissive)
        var hasValidIDImage = false;
        
        // First check: is it a valid non-empty string?
        if (idImageField !== null && 
            idImageField !== undefined &&
            typeof idImageField === 'string') {
            
            var trimmedIdImage = idImageField.trim();
            
            // Second check: is it not empty and not "null" string?
            if (trimmedIdImage !== '' && 
                trimmedIdImage !== 'null' &&
                trimmedIdImage !== 'NULL' &&
                trimmedIdImage !== 'undefined' &&
                trimmedIdImage.length > 0) {
                
                hasValidIDImage = true;
                console.log('✅ ID image validation PASSED');
            } else {
                console.log('❌ ID image validation FAILED: empty or null string');
            }
        } else {
            console.log('❌ ID image validation FAILED: not a string, null, or undefined');
            console.log('   typeof idImageField:', typeof idImageField);
            console.log('   idImageField === null:', idImageField === null);
            console.log('   idImageField === undefined:', idImageField === undefined);
        }
        
        if (hasValidIDImage) {
            
            console.log('✅ ID image detected, generating HTML');
            idImageHTML = '<div style="background: #fff3cd; padding: 12px; border-radius: 6px; border-left: 3px solid #ffc107; box-shadow: 0 1px 4px rgba(255,193,7,0.3);">';
            idImageHTML += '<h6 style="margin: 0 0 10px 0; color: #856404; font-weight: bold; font-size: 13px;"><i class="fa fa-id-card" style="margin-right: 5px;"></i> Owner ID Verification</h6>';
            idImageHTML += '<div style="text-align: center; padding: 8px; background: #fff; border-radius: 6px; border: 1px solid #ffc107;">';
            // Fix ID image path with base path
            console.log('🔧 NORMALIZING ID IMAGE PATH:', idImageField);
            var basePathID = getImageBasePath();
            console.log('   Base path:', basePathID);
            var idImagePathFixed = normalizeImagePath(idImageField);
            console.log('   Normalized path:', idImagePathFixed);
            
            if (!idImagePathFixed || idImagePathFixed === '') {
                console.error('❌ Failed to normalize ID image path:', idImageField);
                // Try manual fallback (SAME AS PROPERTY IMAGES)
                if (idImageField && typeof idImageField === 'string') {
                    var fallbackPath = idImageField.replace(/\\\//g, '/').replace(/^\/+/, '');
                    if (fallbackPath.startsWith('uploads/')) {
                        idImagePathFixed = basePathID + fallbackPath;
                        console.log('   Manual fallback path:', idImagePathFixed);
                    } else if (fallbackPath.startsWith('id_images/')) {
                        idImagePathFixed = basePathID + 'uploads/' + fallbackPath;
                        console.log('   Manual fallback with uploads/ prefix:', idImagePathFixed);
                    } else {
                        // Last resort - add uploads/ prefix if it's a short path
                        idImagePathFixed = basePathID + 'uploads/' + fallbackPath;
                        console.log('   Last resort fallback path:', idImagePathFixed);
                    }
                }
            }
            
            // Final check - if still empty, don't display
            if (!idImagePathFixed || idImagePathFixed === '') {
                console.error('❌ CRITICAL: Could not create valid ID image path from:', idImageField);
                hasValidIDImage = false;
            }
            
            // Only proceed if we have a valid path
            if (hasValidIDImage && idImagePathFixed && idImagePathFixed !== '') {
            var escapedIdPathFixed = idImagePathFixed.replace(/'/g, "\\'");
                // normalizeImagePath returns absolute path
                var finalIdImagePathHTML = idImagePathFixed;
                
                console.log('✅ Final ID image path:', finalIdImagePathHTML);
                console.log('✅ Full URL:', window.location.origin + finalIdImagePathHTML);
                
                // Build ID image tag with proper quote escaping (for idImageHTML variable)
                var idImageTagHTML = '<img src="' + finalIdImagePathHTML.replace(/"/g, '&quot;') + '" ';
                idImageTagHTML += 'alt="Owner ID" ';
                idImageTagHTML += 'data-original-path="' + idImageField.replace(/"/g, '&quot;') + '" ';
                idImageTagHTML += 'data-normalized-path="' + idImagePathFixed.replace(/"/g, '&quot;') + '" ';
                idImageTagHTML += 'data-final-path="' + finalIdImagePathHTML.replace(/"/g, '&quot;') + '" ';
                idImageTagHTML += 'style="max-width: 100%; max-height: 120px; height: auto; object-fit: contain; border: 2px solid #ffc107; border-radius: 6px; box-shadow: 0 2px 8px rgba(255,193,7,0.4); cursor: pointer; transition: transform 0.3s ease; background: #f8f9fa;" ';
                
                // Build onclick handler - use finalIdImagePathHTML
                var escapedFinalIdPathHTML = finalIdImagePathHTML.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                var idOnClickHTML = 'openImageModal(&quot;' + escapedFinalIdPathHTML + '&quot;, &quot;Owner ID&quot;)';
                idImageTagHTML += 'onclick="' + idOnClickHTML + '" ';
                
                // Build other event handlers
                idImageTagHTML += 'onmouseover="this.style.transform=&quot;scale(1.05)&quot;" ';
                idImageTagHTML += 'onmouseout="this.style.transform=&quot;scale(1)&quot;" ';
                
                // Build error handler - hide sensitive path information
                var idErrorHTML = '(function(img){var srcAttr=img.getAttribute(&quot;src&quot;);var originalPath=img.getAttribute(&quot;data-original-path&quot;);var finalPath=img.getAttribute(&quot;data-final-path&quot;);var fullUrl=window.location.origin+(srcAttr||&quot;&quot;);console.error(&quot;❌ FAILED ID Image:&quot;,srcAttr);console.error(&quot;   Original DB path:&quot;,originalPath);console.error(&quot;   Final path used:&quot;,finalPath);console.error(&quot;   Full URL attempted:&quot;,fullUrl);img.style.display=&quot;none&quot;;var fallback=img.nextElementSibling;if(fallback){fallback.style.display=&quot;flex&quot;;}})(this)';
                idImageTagHTML += 'onerror="' + idErrorHTML + '" ';
                
                // Build load handler
                var idLoadHTML = 'console.log(&quot;✅ SUCCESS ID Image loaded:&quot;,this.src);this.style.borderColor=&quot;#28a745&quot;;this.style.borderWidth=&quot;3px&quot;';
                idImageTagHTML += 'onload="' + idLoadHTML + '">';
                
                idImageHTML += idImageTagHTML;
            idImageHTML += '<div class="image-error-fallback" style="display: none; min-height: 120px; background: #f8f9fa; border: 2px dashed #dc3545; border-radius: 6px; align-items: center; justify-content: center; flex-direction: column; color: #dc3545; padding: 10px; text-align: center;">';
            idImageHTML += '<i class="fa fa-exclamation-triangle" style="font-size: 20px; margin-bottom: 5px;"></i>';
            idImageHTML += '<p style="margin: 0; font-size: 10px; font-weight: bold;">File Not Found on Server</p>';
            idImageHTML += '</div>';
            idImageHTML += '<p style="margin-top: 6px; color: #856404; font-size: 11px; font-weight: bold;">Government-Issued ID</p>';
            idImageHTML += '<p style="margin-top: 2px; color: #666; font-size: 10px;">Click image to view full size</p>';
            idImageHTML += '</div></div>';
            } else {
                console.log('❌ ID image path is invalid or empty, cannot display');
                idImageHTML = ''; // Clear the HTML if path is invalid
            }
        } else {
            console.log('❌ ID image not detected or empty');
            console.log('   idImageField value:', idImageField);
            console.log('   idImageField type:', typeof idImageField);
            if (typeof idImageField === 'string') {
                console.log('   idImageField trimmed:', idImageField.trim());
                console.log('   idImageField length:', idImageField.length);
            }
        }
        
        
        
        // SIMPLIFIED APPROACH: Create basic content and append images
        var basicContent = '<div style="margin: 0; padding: 5px;">';
        
        
        
        // Owner Information - More compact
        basicContent += '<div style="background: #f8f9fa; padding: 12px; border-radius: 6px; margin-bottom: 12px; border-left: 3px solid #007bff; box-shadow: 0 1px 4px rgba(0,123,255,0.1);">';
        basicContent += '<h6 style="margin: 0 0 10px 0; color: #495057; font-weight: bold; font-size: 13px;"><i class="fa fa-user"></i> Owner Information</h6>';
        basicContent += '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 12px;">';
        basicContent += '<div><strong>Full Name:</strong><br>' + (data.lname || '') + ', ' + (data.fname || '') + ' ' + (data.mname || '') + '</div>';
        basicContent += '<div><strong>Email:</strong><br>' + (data.email || 'N/A') + '</div>';
        basicContent += '<div style="grid-column: 1 / -1;"><strong>Address:</strong><br>' + (data.address || 'N/A') + '</div>';
        basicContent += '</div></div>';
        
        // REMOVED: Comprehensive Data Summary Section
        // This section has been removed as requested
        
        // Property Information - More compact
        basicContent += '<div style="background: #f8f9fa; padding: 12px; border-radius: 6px; margin-bottom: 12px; border-left: 3px solid #28a745; box-shadow: 0 1px 4px rgba(40,167,69,0.1);">';
        basicContent += '<h6 style="margin: 0 0 10px 0; color: #495057; font-weight: bold; font-size: 13px;"><i class="fa fa-home"></i> Property Information</h6>';
        basicContent += '<div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; font-size: 12px;">';
        basicContent += '<div><strong>PIN:</strong><br>' + (data.pin || '') + '</div>';
        basicContent += '<div><strong>Lot No:</strong><br>' + (data.lot_no || 'N/A') + '</div>';
        basicContent += '<div><strong>Title No:</strong><br>' + (data.tct_cloa_no || data.title_no || 'N/A') + '</div>';
        basicContent += '<div><strong>Kind:</strong><br>' + (data.kind_of_property || 'N/A') + '</div>';
        basicContent += '<div><strong>Classification:</strong><br>' + (data.classification || 'N/A') + '</div>';
        basicContent += '<div><strong>Area:</strong><br>' + (data.area ? data.area + ' sq.m' : 'N/A') + '</div>';
        basicContent += '</div></div>';
        
        // Building Details Section (for Building registrations)
        if (data.kind_of_property === 'Building') {
            basicContent += '<div style="background: #f8f9fa; padding: 12px; border-radius: 6px; margin-bottom: 12px; border-left: 3px solid #17a2b8; box-shadow: 0 1px 4px rgba(23,162,184,0.1);">';
            basicContent += '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 12px;">';
            
            // Basic Building Info
            basicContent += '<div><strong>Block No:</strong><br>' + (data.block_no || 'N/A') + '</div>';
            basicContent += '<div><strong>District:</strong><br>' + getDistrictFromPIN(data.pin) + '</div>';
            basicContent += '<div><strong>Property Barangay:</strong><br>' + getBarangayFromPIN(data.pin) + '</div>';
            basicContent += '<div><strong>Actual Use:</strong><br>' + (data.actual_use || 'Not specified') + '</div>';
            basicContent += '<div><strong>Unit Value:</strong><br>' + (data.unit_value && data.unit_value > 0 ? '₱' + parseFloat(data.unit_value).toLocaleString('en-US', {minimumFractionDigits: 2}) : '₱0.00') + '</div>';
            basicContent += '<div><strong>Total Value:</strong><br>' + (data.total_land_value && data.total_land_value > 0 ? '₱' + parseFloat(data.total_land_value).toLocaleString('en-US', {minimumFractionDigits: 2}) : '₱0.00') + '</div>';
            
            // Building Appraisal Details
            basicContent += '<div><strong>General Discretion:</strong><br>' + (data.general_discretion || 'N/A') + '</div>';
            basicContent += '<div><strong>Structure Type:</strong><br>' + (data.structure_type || 'N/A') + '</div>';
            basicContent += '<div><strong>Building Permit No:</strong><br>' + (data.building_permit_number || 'N/A') + '</div>';
            basicContent += '<div><strong>Condominium Certificate:</strong><br>' + (data.condominium_certificate || 'N/A') + '</div>';
            basicContent += '<div><strong>Certificate Completion:</strong><br>' + (data.certificate_completion_issued || 'N/A') + '</div>';
            basicContent += '<div><strong>Date Constructed:</strong><br>' + (data.date_constructed_completed || 'N/A') + '</div>';
            
            // Building Specifications
            basicContent += '<div><strong>Date Occupied:</strong><br>' + (data.date_occupied || 'N/A') + '</div>';
            basicContent += '<div><strong>Building Age:</strong><br>' + (data.building_age ? data.building_age + ' years' : 'N/A') + '</div>';
            basicContent += '<div><strong>Number of Storeys:</strong><br>' + (data.number_of_storeys || 'N/A') + '</div>';
            basicContent += '<div><strong>1st Floor Area:</strong><br>' + (data.area_1st_floor ? data.area_1st_floor + ' sq.m' : 'N/A') + '</div>';
            basicContent += '<div><strong>2nd Floor Area:</strong><br>' + (data.area_2nd_floor ? data.area_2nd_floor + ' sq.m' : 'N/A') + '</div>';
            basicContent += '<div><strong>3rd Floor Area:</strong><br>' + (data.area_3rd_floor ? data.area_3rd_floor + ' sq.m' : 'N/A') + '</div>';
            
            // Additional Floor Areas
            basicContent += '<div><strong>4th Floor Area:</strong><br>' + (data.area_4th_floor ? data.area_4th_floor + ' sq.m' : 'N/A') + '</div>';
            basicContent += '<div><strong>Total Building Area:</strong><br>' + (data.total_area ? data.total_area + ' sq.m' : 'N/A') + '</div>';
            
            // Location Details - Always show property barangay with Bago City, Negros Occidental
            var propertyBarangay = getBarangayFromPIN(data.pin) || data.property_barangay_text || 'N/A';
            basicContent += '<div style="grid-column: 1 / -1;"><strong>Location:</strong><br>' + 
                propertyBarangay + ', Bago City, Negros Occidental</div>';
            
            // Coordinates
            if (data.latitude && data.longitude) {
                basicContent += '<div style="grid-column: 1 / -1;"><strong>Coordinates:</strong><br>' + data.latitude + ', ' + data.longitude + '</div>';
            }
            
            // Boundaries
            if (data.boundaries) {
                basicContent += '<div style="grid-column: 1 / -1;"><strong>Boundaries:</strong><br>' + data.boundaries + '</div>';
            }
            
            basicContent += '</div></div>';
        }
        
        // Land Details Section (for Land registrations)
        if (data.kind_of_property === 'Land') {
            basicContent += '<div style="background: #f8f9fa; padding: 12px; border-radius: 6px; margin-bottom: 12px; border-left: 3px solid #28a745; box-shadow: 0 1px 4px rgba(40,167,69,0.1);">';
            basicContent += '<h6 style="margin: 0 0 10px 0; color: #495057; font-weight: bold; font-size: 13px;"><i class="fa fa-map"></i> Land Details</h6>';
            basicContent += '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 12px;">';
            
            // Basic Land Info
            basicContent += '<div><strong>Block No:</strong><br>' + (data.block_no || 'N/A') + '</div>';
            basicContent += '<div><strong>District:</strong><br>' + getDistrictFromPIN(data.pin) + '</div>';
            basicContent += '<div><strong>Property Barangay:</strong><br>' + getBarangayFromPIN(data.pin) + '</div>';
            basicContent += '<div><strong>Actual Use:</strong><br>' + (data.actual_use || 'Not specified') + '</div>';
            basicContent += '<div><strong>Unit Value:</strong><br>' + (data.unit_value && data.unit_value > 0 ? '₱' + parseFloat(data.unit_value).toLocaleString('en-US', {minimumFractionDigits: 2}) : '₱0.00') + '</div>';
            basicContent += '<div><strong>Total Value:</strong><br>' + (data.total_land_value && data.total_land_value > 0 ? '₱' + parseFloat(data.total_land_value).toLocaleString('en-US', {minimumFractionDigits: 2}) : '₱0.00') + '</div>';
            
            // Location Details - Always show property barangay with Bago City, Negros Occidental
            var propertyBarangay = getBarangayFromPIN(data.pin) || data.property_barangay_text || 'N/A';
            basicContent += '<div style="grid-column: 1 / -1;"><strong>Location:</strong><br>' + 
                propertyBarangay + ', Bago City, Negros Occidental</div>';
            
            // Coordinates
            if (data.latitude && data.longitude) {
                basicContent += '<div style="grid-column: 1 / -1;"><strong>Coordinates:</strong><br>' + data.latitude + ', ' + data.longitude + '</div>';
            }
            
            // Boundaries
            if (data.boundaries) {
                basicContent += '<div style="grid-column: 1 / -1;"><strong>Boundaries:</strong><br>' + data.boundaries + '</div>';
            }
            
            basicContent += '</div></div>';
        }
        
        // Machinery Details Section (for Machinery registrations)
        if (data.kind_of_property === 'Machinery') {
            basicContent += '<div style="background: #f8f9fa; padding: 12px; border-radius: 6px; margin-bottom: 12px; border-left: 3px solid #fd7e14; box-shadow: 0 1px 4px rgba(253,126,20,0.1);">';
            basicContent += '<h6 style="margin: 0 0 10px 0; color: #495057; font-weight: bold; font-size: 13px;"><i class="fa fa-cogs"></i> Machinery Details</h6>';
            basicContent += '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 12px;">';
            
            // Basic Machinery Info
            basicContent += '<div><strong>Block No:</strong><br>' + (data.block_no || 'N/A') + '</div>';
            basicContent += '<div><strong>District:</strong><br>' + getDistrictFromPIN(data.pin) + '</div>';
            basicContent += '<div><strong>Property Barangay:</strong><br>' + getBarangayFromPIN(data.pin) + '</div>';
            basicContent += '<div><strong>Actual Use:</strong><br>' + (data.actual_use || 'Not specified') + '</div>';
            basicContent += '<div><strong>Unit Value:</strong><br>' + (data.unit_value && data.unit_value > 0 ? '₱' + parseFloat(data.unit_value).toLocaleString('en-US', {minimumFractionDigits: 2}) : '₱0.00') + '</div>';
            basicContent += '<div><strong>Total Value:</strong><br>' + (data.total_land_value && data.total_land_value > 0 ? '₱' + parseFloat(data.total_land_value).toLocaleString('en-US', {minimumFractionDigits: 2}) : '₱0.00') + '</div>';
            
            // Machinery Management
            basicContent += '<div><strong>Manage Property Action:</strong><br>' + (data.manage_property_action || 'N/A') + '</div>';
            basicContent += '<div><strong>Revision Reason:</strong><br>' + (data.revision_reason || 'N/A') + '</div>';
            basicContent += '<div><strong>New Classification:</strong><br>' + (data.new_classification || 'N/A') + '</div>';
            
            // Location Details - Always show property barangay with Bago City, Negros Occidental
            var propertyBarangay = getBarangayFromPIN(data.pin) || data.property_barangay_text || 'N/A';
            basicContent += '<div style="grid-column: 1 / -1;"><strong>Location:</strong><br>' + 
                propertyBarangay + ', Bago City, Negros Occidental</div>';
            
            // Coordinates
            if (data.latitude && data.longitude) {
                basicContent += '<div style="grid-column: 1 / -1;"><strong>Coordinates:</strong><br>' + data.latitude + ', ' + data.longitude + '</div>';
            }
            
            // Boundaries
            if (data.boundaries) {
                basicContent += '<div style="grid-column: 1 / -1;"><strong>Boundaries:</strong><br>' + data.boundaries + '</div>';
            }
            
            basicContent += '</div></div>';
        }
        
        // Co-Owners Section
        var hasValidCoOwners = false;
        var coOwnersData = [];
        
        // Check if there are valid co-owners in JSON data
        if (data.co_owners && data.co_owners.trim() !== '' && data.co_owners.trim() !== '[]' && data.co_owners.trim() !== 'null') {
            try {
                coOwnersData = JSON.parse(data.co_owners);
                if (coOwnersData && coOwnersData.length > 0) {
                    // Filter out empty co-owners
                    coOwnersData = coOwnersData.filter(function(coOwner) {
                        return (coOwner.fname && coOwner.fname.trim() !== '') || 
                               (coOwner.lname && coOwner.lname.trim() !== '');
                    });
                    hasValidCoOwners = coOwnersData.length > 0;
                }
            } catch (e) {
                console.error('Error parsing co-owners data:', e);
            }
        }
        
        // Check if there are valid co-owners from database query
        if (!hasValidCoOwners && data.co_owner_names && data.co_owner_names !== 'None' && data.co_owner_names !== 'Co-owners in JSON data') {
            hasValidCoOwners = true;
        }
        
        // Display co-owners section
        basicContent += '<div style="background: #f8f9fa; padding: 12px; border-radius: 6px; margin-bottom: 12px; border-left: 3px solid #6f42c1; box-shadow: 0 1px 4px rgba(111,66,193,0.1);">';
        basicContent += '<h6 style="margin: 0 0 10px 0; color: #495057; font-weight: bold; font-size: 13px;"><i class="fa fa-users"></i> Co-Owners</h6>';
        
        if (hasValidCoOwners) {
            if (coOwnersData.length > 0) {
                // Display co-owners from JSON data
                basicContent += '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 12px;">';
                
                coOwnersData.forEach(function(coOwner, index) {
                    var fullName = (coOwner.fname || '') + ' ' + (coOwner.mname || '') + ' ' + (coOwner.lname || '');
                    fullName = fullName.trim();
                    
                    basicContent += '<div style="border: 1px solid #dee2e6; padding: 8px; border-radius: 4px; background: white;">';
                    basicContent += '<strong>Co-Owner ' + (index + 1) + ':</strong><br>';
                    basicContent += '<strong>Name:</strong> ' + (fullName || 'None') + '<br>';
                    basicContent += '<strong>Contact:</strong> ' + (coOwner.contact || 'None') + '<br>';
                    basicContent += '<strong>Address:</strong> ' + (coOwner.address || 'None');
                    basicContent += '</div>';
                });
                
                basicContent += '</div>';
            } else {
                // Display co-owners from database query
                basicContent += '<div style="border: 1px solid #dee2e6; padding: 8px; border-radius: 4px; background: white;">';
                basicContent += '<strong>Co-Owners:</strong> ' + data.co_owner_names;
                basicContent += '</div>';
            }
        } else {
            // No co-owners
            basicContent += '<div style="border: 1px solid #dee2e6; padding: 8px; border-radius: 4px; background: white; text-align: center; color: #6c757d;">';
            basicContent += '<strong>No co-owner</strong>';
            basicContent += '</div>';
        }
        
        basicContent += '</div>';
        
        // REMOVED: Duplicate Property Documentation & ID Verification section
        // This was causing duplicates - now handled by FORCE DISPLAY section below
                
        // REMOVED: Adding image sections to basicContent
        // This was causing duplicates - now handled by FORCE DISPLAY section below
        
        // FORCE DISPLAY: Always show the Property Documentation & ID Verification section
        console.log('=== FORCE DISPLAY SECTION ===');
        console.log('Property Type:', data.kind_of_property);
        console.log('Registration ID:', data.id);
        console.log('data.property_images:', data.property_images);
        console.log('data.property_images type:', typeof data.property_images);
        console.log('data.property_images isArray:', Array.isArray(data.property_images));
        console.log('data.id_image:', data.id_image);
        console.log('data.owner_id_image:', data.owner_id_image);
        if (data.kind_of_property === 'Machinery') {
            console.log('🔧 MACHINERY REGISTRATION - Special handling');
            console.log('   Full data object keys:', Object.keys(data));
            console.log('   property_images value:', JSON.stringify(data.property_images));
            console.log('   id_image value:', data.id_image);
            console.log('   owner_id_image value:', data.owner_id_image);
        }
        
        // Always add the section header
        basicContent += '<div style="background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6; margin: 15px 0;">';
        basicContent += '<h5 style="margin: 0 0 15px 0; color: #495057; font-weight: bold; font-size: 16px;"><i class="fa fa-camera" style="margin-right: 8px; color: #007bff;"></i> Property Documentation & ID Verification</h5>';
        
        // Create side-by-side layout with equal card sizes
        basicContent += '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; align-items: stretch;">';
        
        // LEFT SIDE: Property Images
        basicContent += '<div style="display: flex; flex-direction: column; min-height: 300px;">';
        var hasPropertyImages = false;
        var propertyImagesForDisplay = null;
        
        // Handle all possible formats
        console.log('Property images data type:', typeof data.property_images, 'Is Array?', Array.isArray(data.property_images));
        
        // CRITICAL: For Machinery registrations, ensure we're checking the data correctly
        if (data.kind_of_property === 'Machinery') {
            console.log('🔧 MACHINERY: Checking property_images before processing');
            console.log('   Raw value:', data.property_images);
            console.log('   Type:', typeof data.property_images);
            console.log('   Is null:', data.property_images === null);
            console.log('   Is undefined:', data.property_images === undefined);
            console.log('   Is empty string:', data.property_images === '');
            console.log('   Length:', data.property_images ? (Array.isArray(data.property_images) ? data.property_images.length : data.property_images.length) : 'N/A');
        }
        
        // Check if property_images exists and has content (handle both array and string)
        if (data.property_images !== null && data.property_images !== undefined && data.property_images !== '') {
            var isValid = false;
            
            if (Array.isArray(data.property_images)) {
                // Already an array - check if it has items
                if (data.property_images.length > 0) {
                    isValid = true;
                    propertyImagesForDisplay = data.property_images;
                    console.log('✅ FORCE DISPLAY: Property images is array with', data.property_images.length, 'items');
                    data.property_images.forEach(function(img, idx) {
                        console.log('  Image[' + idx + ']:', img, '(Type:', typeof img + ')');
                    });
                } else {
                    console.log('⚠️ FORCE DISPLAY: Property images is empty array []');
                }
            } else if (typeof data.property_images === 'string') {
                // Handle string format (for backward compatibility)
                var trimmed = data.property_images.trim();
                console.log('📝 FORCE DISPLAY: Property images is string. Length:', trimmed.length, 'Value:', trimmed);
                
                isValid = trimmed !== '' && 
                         trimmed !== 'null' && 
                         trimmed !== '[]' && 
                         trimmed !== 'NULL' &&
                         trimmed.toLowerCase() !== 'null' &&
                         trimmed.length > 2;
                         
                if (isValid) {
                    try {
                        propertyImagesForDisplay = JSON.parse(data.property_images);
                        if (Array.isArray(propertyImagesForDisplay) && propertyImagesForDisplay.length > 0) {
                            console.log('✅ FORCE DISPLAY: Parsed string to array with', propertyImagesForDisplay.length, 'items');
                        } else {
                            console.log('⚠️ FORCE DISPLAY: Parsed string but result is not array or is empty');
                            isValid = false;
                        }
                    } catch (e) {
                        console.error('❌ FORCE DISPLAY: Failed to parse property_images string:', e);
                        isValid = false;
                    }
                } else {
                    console.log('⚠️ FORCE DISPLAY: String is invalid/empty:', trimmed);
                }
            } else {
                console.log('⚠️ FORCE DISPLAY: Property images is unexpected type:', typeof data.property_images);
            }
            
            if (isValid && propertyImagesForDisplay && Array.isArray(propertyImagesForDisplay) && propertyImagesForDisplay.length > 0) {
                console.log('✅✅✅ FORCE DISPLAY: Property images VALID, generating HTML with', propertyImagesForDisplay.length, 'images');
                hasPropertyImages = true;
                var forceImagesHTML = window.generatePropertyImagesHTML(propertyImagesForDisplay);
                basicContent += '<div style="background: #e8f5e8; padding: 12px; border-radius: 6px; border-left: 3px solid #28a745; box-shadow: 0 1px 4px rgba(40,167,69,0.2); flex: 1; display: flex; flex-direction: column;">';
                basicContent += '<h6 style="margin: 0 0 10px 0; color: #155724; font-weight: bold; font-size: 13px;"><i class="fa fa-images"></i> Property Documentation</h6>';
                basicContent += '<div id="property-images-container" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; justify-items: center; align-items: start; overflow-y: auto; max-height: none;">';
                basicContent += forceImagesHTML;
                basicContent += '</div></div>';
            } else {
                console.log('❌ FORCE DISPLAY: Property images invalid or empty after processing');
                hasPropertyImages = false;
            }
        } else {
            console.log('❌ FORCE DISPLAY: data.property_images is null, undefined, or empty string');
            hasPropertyImages = false;
        }
        
        if (!hasPropertyImages) {
            console.log('FORCE DISPLAY: No property images found');
            basicContent += '<div style="background: #f8d7da; padding: 12px; border-radius: 6px; border-left: 3px solid #dc3545; flex: 1; display: flex; flex-direction: column; justify-content: center;">';
            basicContent += '<h6 style="margin: 0 0 10px 0; color: #721c24; font-weight: bold; font-size: 13px;"><i class="fa fa-exclamation-triangle"></i> Property Documentation</h6>';
            basicContent += '<p style="margin: 0; color: #721c24; font-size: 12px;">No property images uploaded for this registration.</p>';
            basicContent += '</div>';
        }
        basicContent += '</div>'; // Close left side
        
        // RIGHT SIDE: ID Image - Use the already validated idImageField from earlier
        basicContent += '<div style="display: flex; flex-direction: column; min-height: 300px;">';
        var hasIdImage = false;
        
        // CRITICAL: Always re-validate ID image data to ensure it works for all property types (Land, Building, etc.)
        // This ensures consistency regardless of when/how the data was processed earlier
        console.log('FORCE DISPLAY: Checking Owner ID image for property type:', data.kind_of_property);
        console.log('   idImageField (from earlier validation):', typeof idImageField !== 'undefined' ? idImageField : 'UNDEFINED');
        console.log('   data.owner_id_image:', data.owner_id_image);
        console.log('   data.id_image:', data.id_image);
        console.log('   typeof data.owner_id_image:', typeof data.owner_id_image);
        console.log('   typeof data.id_image:', typeof data.id_image);
        console.log('   data.owner_id_image value:', data.owner_id_image);
        console.log('   data.id_image value:', data.id_image);
        
        // Always re-validate from source data to ensure we get the correct value
        // This is especially important for Land properties where data might be processed differently
        var idImageFieldForDisplay = '';
        var idImageType = '';
        
        // Check owner_id_image first (prioritize this field)
        if (data.owner_id_image !== null && 
            data.owner_id_image !== undefined &&
            typeof data.owner_id_image === 'string') {
            
            var trimmedOwnerIdImage = data.owner_id_image.trim();
            
            if (trimmedOwnerIdImage !== '' && 
                trimmedOwnerIdImage !== 'null' &&
                trimmedOwnerIdImage !== 'NULL' &&
                trimmedOwnerIdImage !== 'undefined' &&
                trimmedOwnerIdImage.length > 0) {
                
                idImageFieldForDisplay = data.owner_id_image;
                idImageType = 'owner_id_image';
                console.log('✅ FORCE DISPLAY: Owner ID image found and valid:', idImageFieldForDisplay);
            } else {
                console.log('⚠️ FORCE DISPLAY: owner_id_image exists but is empty/invalid:', trimmedOwnerIdImage);
            }
        } else {
            console.log('⚠️ FORCE DISPLAY: owner_id_image is null/undefined or not a string');
        }
        
        // Fall back to id_image if owner_id_image is not available
        if (!idImageFieldForDisplay && data.id_image !== null && 
            data.id_image !== undefined &&
            typeof data.id_image === 'string') {
            
            var trimmedIdImageForce = data.id_image.trim();
            
            if (trimmedIdImageForce !== '' && 
                trimmedIdImageForce !== 'null' &&
                trimmedIdImageForce !== 'NULL' &&
                trimmedIdImageForce !== 'undefined' &&
                trimmedIdImageForce.length > 0) {
                
                idImageFieldForDisplay = data.id_image;
                idImageType = 'id_image';
                console.log('✅ FORCE DISPLAY: ID image found and valid (fallback):', idImageFieldForDisplay);
            } else {
                console.log('⚠️ FORCE DISPLAY: id_image exists but is empty/invalid:', trimmedIdImageForce);
            }
        } else if (!idImageFieldForDisplay) {
            console.log('⚠️ FORCE DISPLAY: id_image is null/undefined or not a string');
        }
        
        // Final check - if we still don't have an image, log detailed debug info
        if (!idImageFieldForDisplay || idImageFieldForDisplay === '') {
            console.log('❌ FORCE DISPLAY: No valid ID image found after all checks');
            console.log('   Property type:', data.kind_of_property);
            console.log('   owner_id_image raw:', data.owner_id_image);
            console.log('   id_image raw:', data.id_image);
        } else {
            console.log('✅✅✅ FORCE DISPLAY: ID image validated successfully:', idImageFieldForDisplay, 'Type:', idImageType);
        }
        
        if (idImageFieldForDisplay && idImageFieldForDisplay !== '') {
            console.log('FORCE DISPLAY: ID image found (' + idImageType + ')');
            hasIdImage = true;
            basicContent += '<div style="background: #fff3cd; padding: 12px; border-radius: 6px; border-left: 3px solid #ffc107; box-shadow: 0 1px 4px rgba(255,193,7,0.3); flex: 1; display: flex; flex-direction: column;">';
            basicContent += '<h6 style="margin: 0 0 10px 0; color: #856404; font-weight: bold; font-size: 13px;"><i class="fa fa-id-card" style="margin-right: 5px;"></i> Owner ID Verification</h6>';
            basicContent += '<div style="text-align: center; padding: 8px; background: #fff; border-radius: 6px; border: 1px solid #ffc107; flex: 1; display: flex; flex-direction: column; justify-content: center;">';
            // Fix ID image path with base path
            console.log('🔧 NORMALIZING ID IMAGE PATH (basicContent):', idImageFieldForDisplay);
            var basePathIDBasic = getImageBasePath();
            console.log('   Base path:', basePathIDBasic);
            var idImagePath = normalizeImagePath(idImageFieldForDisplay);
            console.log('   Normalized path:', idImagePath);
            
            if (!idImagePath || idImagePath === '') {
                console.error('❌ Failed to normalize ID image path:', idImageFieldForDisplay);
                // Try manual fallback - more robust path handling
                if (idImageFieldForDisplay && typeof idImageFieldForDisplay === 'string') {
                    var fallbackPath = idImageFieldForDisplay.replace(/\\\//g, '/').replace(/^\/+/, '');
                    if (fallbackPath.startsWith('uploads/')) {
                        idImagePath = basePathIDBasic + fallbackPath;
                        console.log('   Manual fallback path (uploads/):', idImagePath);
                    } else if (fallbackPath.startsWith('id_images/')) {
                        idImagePath = basePathIDBasic + 'uploads/' + fallbackPath;
                        console.log('   Manual fallback path (id_images/):', idImagePath);
                    } else if (fallbackPath.length > 0) {
                        // Last resort - add uploads/ prefix
                        idImagePath = basePathIDBasic + 'uploads/' + fallbackPath;
                        console.log('   Last resort fallback path:', idImagePath);
                    }
                }
            }
            
            console.log('✅ Final ID image path (basicContent):', idImagePath);
            console.log('✅ Full URL:', window.location.origin + idImagePath);
            
            // Validate that the path is correct
            if (!idImagePath || idImagePath === '') {
                console.error('❌ ERROR: normalizeImagePath returned empty string for:', idImageFieldForDisplay);
                hasIdImage = false;
                basicContent += '<div style="background: #f8d7da; padding: 12px; border-radius: 6px; border-left: 3px solid #dc3545; flex: 1; display: flex; flex-direction: column; justify-content: center;">';
                basicContent += '<h6 style="margin: 0 0 10px 0; color: #721c24; font-weight: bold; font-size: 13px;"><i class="fa fa-exclamation-triangle"></i> Owner ID Verification</h6>';
                basicContent += '<p style="margin: 0; color: #721c24; font-size: 12px;">Invalid image path in database.</p>';
                basicContent += '</div></div>';
            } else {
            var escapedIdPath = idImagePath.replace(/'/g, "\\'");
            var originalIdPath = idImageFieldForDisplay;
            
                // normalizeImagePath returns absolute path
                var finalIdImagePath = idImagePath;
                
                console.log('📸 ID image path:', finalIdImagePath);
                
                // Build ID image tag with proper quote escaping
                var idImgTag = '<img src="' + finalIdImagePath.replace(/"/g, '&quot;') + '" ';
                idImgTag += 'alt="Owner ID" ';
                idImgTag += 'data-original-path="' + originalIdPath.replace(/"/g, '&quot;') + '" ';
                idImgTag += 'data-normalized-path="' + idImagePath.replace(/"/g, '&quot;') + '" ';
                idImgTag += 'data-final-path="' + finalIdImagePath.replace(/"/g, '&quot;') + '" ';
                idImgTag += 'style="max-width: 100%; max-height: 200px; height: auto; object-fit: contain; border: 2px solid #ffc107; border-radius: 6px; box-shadow: 0 2px 8px rgba(255,193,7,0.4); cursor: pointer; transition: transform 0.3s ease; background: #f8f9fa;" ';
                
                // Build onclick handler - use finalIdImagePath
                var escapedFinalIdPath = finalIdImagePath.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                var idOnClickHandler = 'openImageModal(&quot;' + escapedFinalIdPath + '&quot;, &quot;Owner ID&quot;)';
                idImgTag += 'onclick="' + idOnClickHandler + '" ';
                
                // Build other event handlers
                idImgTag += 'onmouseover="this.style.transform=&quot;scale(1.05)&quot;" ';
                idImgTag += 'onmouseout="this.style.transform=&quot;scale(1)&quot;" ';
                
                // Build error handler - hide sensitive path information
                var idErrorHandler = '(function(img){var srcAttr=img.getAttribute(&quot;src&quot;);var originalPath=img.getAttribute(&quot;data-original-path&quot;);var finalPath=img.getAttribute(&quot;data-final-path&quot;);var fullUrl=window.location.origin+(srcAttr||&quot;&quot;);console.error(&quot;❌ FAILED ID Image:&quot;,srcAttr);console.error(&quot;   Original DB path:&quot;,originalPath);console.error(&quot;   Final path used:&quot;,finalPath);console.error(&quot;   Full URL attempted:&quot;,fullUrl);img.style.display=&quot;none&quot;;var fallback=img.nextElementSibling;if(fallback){fallback.style.display=&quot;flex&quot;;}})(this)';
                idImgTag += 'onerror="' + idErrorHandler + '" ';
                
                // Build load handler
                var idLoadHandler = 'console.log(&quot;✅ SUCCESS ID Image loaded:&quot;,this.src);this.style.borderColor=&quot;#28a745&quot;;this.style.borderWidth=&quot;3px&quot;';
                idImgTag += 'onload="' + idLoadHandler + '">';
                
                basicContent += idImgTag;
            basicContent += '<div class="image-error-fallback" style="display: none; min-height: 150px; background: #f8f9fa; border: 2px dashed #dc3545; border-radius: 6px; align-items: center; justify-content: center; flex-direction: column; color: #dc3545; padding: 10px; text-align: center;">';
            basicContent += '<i class="fa fa-exclamation-triangle" style="font-size: 20px; margin-bottom: 5px;"></i>';
            basicContent += '<p style="margin: 0; font-size: 10px; font-weight: bold;">File Not Found on Server</p>';
            basicContent += '</div>';
            basicContent += '<p style="margin-top: 6px; color: #856404; font-size: 11px; font-weight: bold;">Government-Issued ID</p>';
            basicContent += '<p style="margin-top: 2px; color: #666; font-size: 10px;">Click image to view full size</p>';
            basicContent += '</div></div>';
            }
        } else {
            console.log('FORCE DISPLAY: No ID image found');
            basicContent += '<div style="background: #f8d7da; padding: 12px; border-radius: 6px; border-left: 3px solid #dc3545; flex: 1; display: flex; flex-direction: column; justify-content: center;">';
            basicContent += '<h6 style="margin: 0 0 10px 0; color: #721c24; font-weight: bold; font-size: 13px;"><i class="fa fa-exclamation-triangle"></i> Owner ID Verification</h6>';
            basicContent += '<p style="margin: 0; color: #721c24; font-size: 12px;">No ID document uploaded for this registration.</p>';
            basicContent += '</div>';
        }
        basicContent += '</div>'; // Close right side
        
        basicContent += '</div>'; // Close side-by-side grid
        
        // Close the main section
        basicContent += '</div>';
        
        // Add Decline Button in the content area
        basicContent += '<div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #dc3545; box-shadow: 0 2px 8px rgba(220,53,69,0.2);">';
        basicContent += '<h6 style="margin: 0 0 15px 0; color: #dc3545; font-weight: bold; font-size: 14px; text-align: center;"><i class="fa fa-exclamation-triangle" style="margin-right: 8px;"></i> Registration Actions</h6>';
        basicContent += '<div style="text-align: center;">';
        basicContent += '<button type="button" onclick="openDeclineModal()" style="padding: 12px 25px; background: #dc3545; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 14px; display: inline-flex; align-items: center; gap: 8px; transition: background-color 0.3s ease;" onmouseover="this.style.backgroundColor=\'#c82333\'" onmouseout="this.style.backgroundColor=\'#dc3545\'">';
        basicContent += '<i class="fa fa-times-circle"></i> Decline Registration';
        basicContent += '</button>';
        basicContent += '</div>';
        basicContent += '</div>';
        
        console.log('FORCE DISPLAY: Section added with property images:', hasPropertyImages, 'ID image:', hasIdImage);
        
        console.log('=== IMAGE SECTIONS ADDED ===');
        
        
        // Structural Materials Section (for Building registrations)
        if (data.kind_of_property === 'Building' && data.structural_materials) {
            try {
                var structuralData = JSON.parse(data.structural_materials);
                console.log('Structural materials data:', structuralData);
                
                basicContent += '<div style="background: #e7f3ff; padding: 12px; border-radius: 6px; margin-bottom: 12px; border-left: 3px solid #0066cc; box-shadow: 0 1px 4px rgba(0,102,204,0.2);">';
                basicContent += '<h6 style="margin: 0 0 10px 0; color: #004085; font-weight: bold; font-size: 13px;"><i class="fa fa-building" style="margin-right: 5px;"></i> Structural Materials</h6>';
                
                // Roof Materials
                if (structuralData.roof && structuralData.roof.materials && structuralData.roof.materials.length > 0) {
                    basicContent += '<div style="margin-bottom: 8px;"><strong style="color: #004085; font-size: 11px;">Roof:</strong> ';
                    basicContent += structuralData.roof.materials.join(', ');
                    if (structuralData.roof.others_specify) {
                        basicContent += ' (' + structuralData.roof.others_specify + ')';
                    }
                    basicContent += '</div>';
                }
                
                // Flooring Materials
                var flooringInfo = [];
                if (structuralData.flooring) {
                    if (structuralData.flooring['1st_floor'] && structuralData.flooring['1st_floor'].length > 0) {
                        flooringInfo.push('1st Floor: ' + structuralData.flooring['1st_floor'].join(', '));
                    }
                    if (structuralData.flooring['2nd_floor'] && structuralData.flooring['2nd_floor'].length > 0) {
                        flooringInfo.push('2nd Floor: ' + structuralData.flooring['2nd_floor'].join(', '));
                    }
                    if (structuralData.flooring['3rd_floor'] && structuralData.flooring['3rd_floor'].length > 0) {
                        flooringInfo.push('3rd Floor: ' + structuralData.flooring['3rd_floor'].join(', '));
                    }
                    if (structuralData.flooring['4th_floor'] && structuralData.flooring['4th_floor'].length > 0) {
                        flooringInfo.push('4th Floor: ' + structuralData.flooring['4th_floor'].join(', '));
                    }
                    if (structuralData.flooring.others_specify) {
                        flooringInfo.push('Others: ' + structuralData.flooring.others_specify);
                    }
                }
                
                if (flooringInfo.length > 0) {
                    basicContent += '<div style="margin-bottom: 8px;"><strong style="color: #004085; font-size: 11px;">Flooring:</strong> ';
                    basicContent += flooringInfo.join(' | ');
                    basicContent += '</div>';
                }
                
                // Walls & Partitions
                var wallsInfo = [];
                if (structuralData.walls) {
                    if (structuralData.walls['1st_floor'] && structuralData.walls['1st_floor'].length > 0) {
                        wallsInfo.push('1st Floor: ' + structuralData.walls['1st_floor'].join(', '));
                    }
                    if (structuralData.walls['2nd_floor'] && structuralData.walls['2nd_floor'].length > 0) {
                        wallsInfo.push('2nd Floor: ' + structuralData.walls['2nd_floor'].join(', '));
                    }
                    if (structuralData.walls['3rd_floor'] && structuralData.walls['3rd_floor'].length > 0) {
                        wallsInfo.push('3rd Floor: ' + structuralData.walls['3rd_floor'].join(', '));
                    }
                    if (structuralData.walls['4th_floor'] && structuralData.walls['4th_floor'].length > 0) {
                        wallsInfo.push('4th Floor: ' + structuralData.walls['4th_floor'].join(', '));
                    }
                    if (structuralData.walls.others_specify) {
                        wallsInfo.push('Others: ' + structuralData.walls.others_specify);
                    }
                }
                
                if (wallsInfo.length > 0) {
                    basicContent += '<div style="margin-bottom: 8px;"><strong style="color: #004085; font-size: 11px;">Walls & Partitions:</strong> ';
                    basicContent += wallsInfo.join(' | ');
                    basicContent += '</div>';
                }
                
                basicContent += '</div>';
                console.log('Structural materials section added to content');
            } catch (e) {
                console.error('Error parsing structural materials:', e);
                console.log('Raw structural materials data:', data.structural_materials);
            }
        }
        
        // REMOVED: ALWAYS generate image sections
        // This was causing duplicates - now handled by FORCE DISPLAY section only

        
        basicContent += '</div>';
        
        
        
        // Add scroll-to-top button
        basicContent += '<button onclick="document.getElementById(\'modalContent\').scrollTo({top: 0, behavior: \'smooth\'})" style="position: fixed; bottom: 20px; right: 20px; background: #007bff; color: white; border: none; border-radius: 50%; width: 40px; height: 40px; cursor: pointer; display: none; z-index: 10002; box-shadow: 0 2px 10px rgba(0,0,0,0.3);" id="scrollToTopBtn" title="Scroll to top"><i class="fa fa-chevron-up"></i></button>';
        
        // Update modal content directly
        var modal = document.getElementById('simpleModal');
        if (modal) {
            // Try multiple selectors for modal content
            var modalContent = modal.querySelector('#modalContent') || modal.querySelector('.modal-content-wrapper') || modal.querySelector('[class*="modal-content"]') || modal.querySelector('div[style*="padding"]');
            if (modalContent) {
                modalContent.innerHTML = basicContent;
                
                
                // Force scrollbar to be visible and ensure scrolling works
                modalContent.style.overflowY = 'auto';
                modalContent.style.scrollbarWidth = 'thin';
                modalContent.style.scrollbarColor = '#007bff #f1f1f1';
                modalContent.style.maxHeight = 'calc(90vh - 120px)';
                modalContent.style.minHeight = '400px';
                modalContent.style.height = 'auto';
                
                // Force the modal container to allow scrolling
                var modal = document.getElementById('simpleModal');
                if (modal) {
                    modal.style.overflowY = 'auto';
                    modal.style.scrollbarWidth = 'thin';
                    modal.style.scrollbarColor = '#007bff #f1f1f1';
                    
                    // Force the inner modal div to allow content expansion
                    var modalInner = modal.querySelector('div');
                    if (modalInner) {
                        modalInner.style.overflow = 'visible';
                        modalInner.style.maxHeight = '90vh';
                    }
                }
                
                // Auto-scroll to show image sections if they exist
                setTimeout(function() {
                    var imageSections = modalContent.querySelectorAll('[style*="Property Documentation"], [style*="ID Image Status"]');
                    if (imageSections.length > 0) {
                        imageSections[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }

                    // Add scroll-to-top button functionality
                    var scrollToTopBtn = modalContent.querySelector('#scrollToTopBtn');
                    if (scrollToTopBtn) {
                        modalContent.addEventListener('scroll', function() {
                            if (modalContent.scrollTop > 200) {
                                scrollToTopBtn.style.display = 'block';
                            } else {
                                scrollToTopBtn.style.display = 'none';
                            }
                        });
                    }
                }, 500);
                
                // Set modal title
                var modalTitle = modal.querySelector('h4');
                if (modalTitle) {
                    modalTitle.textContent = 'Registration Details';
                }
                
                // Buttons are now added directly in the footer - no need to modify existing buttons
                
                
                modal.setAttribute('data-registration-id', id);
                
                // Fetch and display the available TDN
                fetchAndDisplayTDN(id);
                
                return; // Exit early
            } else {
                console.log('Modal content element not found!');
                // Try to find and update any content area
                var allDivs = modal.querySelectorAll('div');
                for (var i = 0; i < allDivs.length; i++) {
                    var div = allDivs[i];
                    if (div.style.padding || div.className.includes('content') || div.id.includes('content')) {
                        div.innerHTML = basicContent;
                        console.log('Content updated in fallback div:', div);
                        return;
                    }
                }
            }
        } else {
            console.log('Modal not found!');
        }
        
        console.log('Modal not found or modalContent not found!');
        
        // FALLBACK: Try to find any content area and inject images
        console.log('Attempting fallback injection...');
        
        // Try multiple selectors for modal content
        var selectors = ['#modalContent', '.modal-content', '.modal-body', '[id*="modal"]', '[class*="modal"]'];
        var contentArea = null;
        
        for (var i = 0; i < selectors.length; i++) {
            contentArea = document.querySelector(selectors[i]);
            if (contentArea) {
                console.log('Found content area with selector: ' + selectors[i]);
                break;
            }
        }
        
        if (contentArea) {
            // Inject images directly into any found content area
            if (propertyImagesHTML) {
                contentArea.innerHTML += propertyImagesHTML;
            }
            if (idImageHTML) {
                contentArea.innerHTML += idImageHTML;
            }
            return;
        } else {
        }
        
        // Create detailed view with complete data - using string concatenation instead of template literals
        var content = '<div style="margin: 15px 0;">';
        
        // Owner Information
        content += '<div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 15px;">';
        content += '<h6 style="margin: 0 0 10px 0; color: #495057; font-weight: bold;"><i class="fa fa-user"></i> Owner Information</h6>';
        content += '<table style="width: 100%; border-collapse: collapse;">';
        content += '<tr><td style="padding: 8px; border-bottom: 1px solid #dee2e6; width: 30%;"><strong>Owner:</strong></td><td style="padding: 8px; border-bottom: 1px solid #dee2e6;">' + (data.lname || '') + ', ' + (data.fname || '') + ' ' + (data.mname || '') + '</td></tr>';
        content += '<tr><td style="padding: 8px; border-bottom: 1px solid #dee2e6;"><strong>Email:</strong></td><td style="padding: 8px; border-bottom: 1px solid #dee2e6;">' + (data.email || 'N/A') + '</td></tr>';
        content += '<tr><td style="padding: 8px;"><strong>Address:</strong></td><td style="padding: 8px;">' + (data.address || 'N/A') + '</td></tr>';
        content += '</table></div>';
        
        // Property Information
        content += '<div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 15px; border-left: 4px solid #007bff;">';
        content += '<h6 style="margin: 0 0 10px 0; color: #495057; font-weight: bold;"><i class="fa fa-home"></i> Property Information</h6>';
        
        content += '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">';
        content += '<div style="background: #fff; padding: 15px; border-radius: 5px; border: 1px solid #dee2e6;">';
        content += '<h6 style="margin: 0 0 10px 0; color: #495057; font-size: 14px; font-weight: bold;"><i class="fa fa-id-card"></i> Identification</h6>';
        content += '<table style="width: 100%; border-collapse: collapse;">';
        content += '<tr><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;"><strong>TDN:</strong></td><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa; font-family: monospace; font-weight: bold; color: #007bff;" data-tdn-display>' + (data.tdn || '') + '</td></tr>';
        content += '<tr><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;"><strong>PIN:</strong></td><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa; font-family: monospace;">' + (data.pin || '') + '</td></tr>';
        content += '<tr><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;"><strong>Lot No:</strong></td><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;">' + (data.lot_no || 'N/A') + '</td></tr>';
        content += '<tr><td style="padding: 6px 0;"><strong>Title No:</strong></td><td style="padding: 6px 0; font-family: monospace;">' + (data.tct_cloa_no || data.title_no || 'N/A') + '</td></tr>';
        content += '</table></div>';
        
        content += '<div style="background: #fff; padding: 15px; border-radius: 5px; border: 1px solid #dee2e6;">';
        content += '<h6 style="margin: 0 0 10px 0; color: #495057; font-size: 14px; font-weight: bold;"><i class="fa fa-info-circle"></i> Property Details</h6>';
        content += '<table style="width: 100%; border-collapse: collapse;">';
        content += '<tr><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;"><strong>Kind:</strong></td><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;">' + (data.kind_of_property || 'N/A') + '</td></tr>';
        content += '<tr><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;"><strong>Classification:</strong></td><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;">' + (data.classification || 'N/A') + '</td></tr>';
        content += '<tr><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;"><strong>Area:</strong></td><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;">' + (data.area ? data.area + ' sq.m' : 'N/A') + '</td></tr>';
        content += '<tr><td style="padding: 6px 0;"><strong>Unit Value:</strong></td><td style="padding: 6px 0; color: #28a745; font-weight: bold;">' + (data.unit_value && parseFloat(data.unit_value) > 0 ? '₱' + parseFloat(data.unit_value).toLocaleString() + ' per sq.m' : 'Not assessed') + '</td></tr>';
        content += '</table></div></div>';
        
        content += '<div style="background: #fff; padding: 15px; border-radius: 5px; border: 1px solid #dee2e6; margin-top: 10px;">';
        content += '<h6 style="margin: 0 0 10px 0; color: #495057; font-size: 14px; font-weight: bold;"><i class="fa fa-map-marker"></i> Location</h6>';
        content += '<table style="width: 100%; border-collapse: collapse;">';
        content += '<tr><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;"><strong>Barangay:</strong></td><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;">' + getBarangayFromPIN(data.pin) + '</td></tr>';
        content += '<tr><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;"><strong>District:</strong></td><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;">' + getDistrictFromPIN(data.pin) + '</td></tr>';
        content += '<tr><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;"><strong>Actual Use:</strong></td><td style="padding: 6px 0; border-bottom: 1px solid #f8f9fa;">' + (data.actual_use || 'Not specified') + '</td></tr>';
        content += '<tr><td style="padding: 6px 0;"><strong>Boundaries:</strong></td><td style="padding: 6px 0;">' + (data.boundaries || 'N/A') + '</td></tr>';
        content += '</table></div></div>';
        
        // TDN Information
        content += '<div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin-bottom: 15px; border: 1px solid #ffc107;">';
        content += '<h6 style="margin: 0 0 10px 0; color: #856404; font-weight: bold;"><i class="fa fa-file-text"></i> TDN Information</h6>';
        content += '<div style="background: #fff; padding: 15px; border-radius: 5px; border: 1px solid #ffeaa7;">';
        content += '<label style="display: block; margin-bottom: 10px; color: #856404; font-weight: bold;"><strong>Available TDN from TDN Management:</strong></label>';
        content += '<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">';
        content += '<input type="text" id="tdnYear" value="Loading TDN from TDN Management..." readonly style="padding: 10px; border: 2px solid #ddd; border-radius: 5px; background: #f8f9fa; font-family: monospace; font-weight: bold; flex: 1; font-size: 16px;">';
        content += '<button type="button" onclick="copyTDNToClipboard(document.getElementById(\'tdnYear\').value)" style="padding: 10px 15px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 14px;"><i class="fa fa-copy"></i> Copy TDN</button>';
        content += '<button type="button" onclick="generateNewTDN()" style="padding: 10px 15px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 14px;"><i class="fa fa-refresh"></i> Generate TDN</button>';
        content += '</div>';
        content += '<p style="margin: 0; color: #666; font-size: 12px;"><i class="fa fa-info-circle"></i> This TDN is automatically generated from TDN Management system. Click "Generate TDN" to create a new one.</p>';
        content += '</div></div>';
        
        // Status Information
        content += '<div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 15px;">';
        content += '<h6 style="margin: 0 0 10px 0; color: #495057; font-weight: bold;"><i class="fa fa-clock-o"></i> Status Information</h6>';
        content += '<table style="width: 100%; border-collapse: collapse;">';
        content += '<tr><td style="padding: 8px; border-bottom: 1px solid #dee2e6; width: 30%;"><strong>Status:</strong></td><td style="padding: 8px; border-bottom: 1px solid #dee2e6;">' + (data.status || 'N/A') + '</td></tr>';
        content += '<tr><td style="padding: 8px; border-bottom: 1px solid #dee2e6;"><strong>Submitted:</strong></td><td style="padding: 8px; border-bottom: 1px solid #dee2e6;">' + (data.submitted_at ? new Date(data.submitted_at).toLocaleString() : 'N/A') + '</td></tr>';
        if (data.processed_at) {
            content += '<tr><td style="padding: 8px; border-bottom: 1px solid #dee2e6;"><strong>Processed:</strong></td><td style="padding: 8px; border-bottom: 1px solid #dee2e6;">' + new Date(data.processed_at).toLocaleString() + '</td></tr>';
        }
        if (data.admin_remarks) {
            content += '<tr><td style="padding: 8px; border-bottom: 1px solid #dee2e6;"><strong>Admin Remarks:</strong></td><td style="padding: 8px; border-bottom: 1px solid #dee2e6;">' + data.admin_remarks + '</td></tr>';
        }
        content += '</table></div>';
        
        // Add the image sections
        content += propertyImagesHTML;
        content += idImageHTML;
        
        content += '</div>';
        
        
        // Recreate the modal with footer (Save TDN button) visible
        showSimpleModal('Registration Details', content, 'closeSimpleModal', 'Close', 'btn-default', {'data-registration-id': id, 'hide-footer': false});
        
        // Update the Save TDN button to use the correct registration ID
        setTimeout(function() {
            var modal = document.getElementById('simpleModal');
            if (modal) {
                var saveButton = modal.querySelector('#saveTDNButton');
                if (saveButton) {
                    saveButton.setAttribute('onclick', 'saveTDNOnly(' + id + ')');
                    console.log('Save TDN button updated with registration ID:', id);
                } else {
                    console.log('Save TDN button not found in modal');
                }
                
                // Set the registration ID as data attribute for the Save button
                modal.setAttribute('data-registration-id', id);
                
                // Fetch active TDN year for the TDN input field
                fetchActiveTDNYear(id);
            }
        }, 100);
        
        } catch (error) {
            console.error('Error in content generation:', error);
            alert('DEBUG: Error in content generation: ' + error.message);
            
            // Fallback: create simple content without images
            var fallbackContent = '<div style="margin: 15px 0;">';
            fallbackContent += '<div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 15px;">';
            fallbackContent += '<h6 style="margin: 0 0 10px 0; color: #495057; font-weight: bold;"><i class="fa fa-user"></i> Owner Information</h6>';
            fallbackContent += '<table style="width: 100%; border-collapse: collapse;">';
            fallbackContent += '<tr><td style="padding: 8px; border-bottom: 1px solid #dee2e6; width: 30%;"><strong>Owner:</strong></td><td style="padding: 8px; border-bottom: 1px solid #dee2e6;">' + (data.lname || '') + ', ' + (data.fname || '') + ' ' + (data.mname || '') + '</td></tr>';
            fallbackContent += '<tr><td style="padding: 8px; border-bottom: 1px solid #dee2e6;"><strong>Email:</strong></td><td style="padding: 8px; border-bottom: 1px solid #dee2e6;">' + (data.email || 'N/A') + '</td></tr>';
            fallbackContent += '<tr><td style="padding: 8px;"><strong>Address:</strong></td><td style="padding: 8px;">' + (data.address || 'N/A') + '</td></tr>';
            fallbackContent += '</table></div>';
            
            // Add simple image sections
            if (propertyImagesField) {
                fallbackContent += '<div style="background: #e8f5e8; padding: 15px; border-radius: 5px; margin-bottom: 15px; border-left: 4px solid #28a745;">';
                fallbackContent += '<h6 style="margin: 0 0 15px 0; color: #155724; font-weight: bold;"><i class="fa fa-images"></i> Property Images</h6>';
                fallbackContent += '<p>Property images available but failed to load properly.</p>';
                fallbackContent += '</div>';
            }
            
            if (idImageField) {
                fallbackContent += '<div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin-bottom: 15px; border-left: 4px solid #ffc107;">';
                fallbackContent += '<h6 style="margin: 0 0 15px 0; color: #856404; font-weight: bold;"><i class="fa fa-id-card"></i> Owner ID Image</h6>';
                fallbackContent += '<p>ID image available but failed to load properly.</p>';
                fallbackContent += '</div>';
            }
            
            fallbackContent += '</div>';
            
            var modal = document.getElementById('simpleModal');
            if (modal) {
                var modalContent = modal.querySelector('#modalContent');
                if (modalContent) {
                    modalContent.innerHTML = fallbackContent;
                }
            }
        }
    })
    .catch(error => {
        clearTimeout(timeoutId); // Clear timeout on error
        console.error('AJAX Error:', error);
        console.error('Error message:', error.message);
        console.error('Error stack:', error.stack);
        closeSimpleModal();
        alert('Error loading registration details: ' + error.message);
    });
};

// Function to generate property images HTML - Enhanced Version
window.generatePropertyImagesHTML = function(propertyImagesJson) {
    console.log('=== generatePropertyImagesHTML CALLED ===');
    console.log('Input propertyImagesJson:', propertyImagesJson);
    console.log('Input type:', typeof propertyImagesJson);
    console.log('Input length:', propertyImagesJson ? propertyImagesJson.length : 0);
    
    try {
        let images;
        // Handle both array and JSON string formats
        if (Array.isArray(propertyImagesJson)) {
            images = propertyImagesJson; // Already an array
            console.log('Input is already an array');
        } else if (typeof propertyImagesJson === 'string') {
            images = JSON.parse(propertyImagesJson); // Parse JSON string
            console.log('Parsed JSON string to array');
        } else {
            console.error('Invalid propertyImagesJson type:', typeof propertyImagesJson);
            images = [];
        }
        console.log('Final images array:', images);
        console.log('Images array length:', images.length);
        console.log('Is array:', Array.isArray(images));
        
        if (!Array.isArray(images) || images.length === 0) {
            console.log('No images found, returning empty message');
            return '<div style="text-align: center; padding: 20px; color: #666; background: #f8f9fa; border-radius: 6px; border: 1px dashed #dee2e6;"><i class="fa fa-images" style="font-size: 24px; margin-bottom: 8px; color: #6c757d;"></i><p style="margin: 0; font-size: 12px;">No property images uploaded</p></div>';
        }
        
        var htmlResult = '';
        htmlResult += '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 10px;">';
        
        console.log('Creating containers for', images.length, 'images');
        for (var i = 0; i < images.length; i++) {
            var imagePath = images[i];
            var index = i + 1;
            
            // Ensure imagePath is a string
            if (typeof imagePath !== 'string') {
                console.warn('Image path at index', i, 'is not a string:', imagePath, 'Type:', typeof imagePath);
                imagePath = String(imagePath);
            }
            
            console.log('Creating container', index, 'for image:', imagePath, 'Type:', typeof imagePath);
            
            // Fix image path - ensure it has correct prefix and base path
            console.log('🔧 NORMALIZING PATH for image:', imagePath);
            var basePath = getImageBasePath();
            console.log('   Base path:', basePath);
            var correctedImagePath = normalizeImagePath(imagePath);
            console.log('   Normalized path:', correctedImagePath);
            
            if (!correctedImagePath || correctedImagePath === '') {
                console.error('❌ Failed to normalize image path:', imagePath);
                // Try to construct path manually
                if (imagePath.startsWith('uploads/')) {
                    correctedImagePath = basePath + imagePath;
                    console.log('   Manual fallback path:', correctedImagePath);
                } else {
                continue; // Skip this image
                }
            }
            
            console.log('✅ Final path to use:', correctedImagePath);
            console.log('✅ Full URL:', window.location.origin + correctedImagePath);
            
            htmlResult += '<div style="text-align: center; padding: 10px; background: #fff; border-radius: 8px; border: 2px solid #28a745; box-shadow: 0 2px 8px rgba(40,167,69,0.2); transition: transform 0.3s ease, box-shadow 0.3s ease; display: flex; flex-direction: column; align-items: center;" onmouseover="this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 4px 12px rgba(40,167,69,0.4)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'0 2px 8px rgba(40,167,69,0.2)\'">';
            
            // Enhanced image with better error handling and path correction
            // Escape single quotes in path for onclick handler
            var escapedPath = correctedImagePath.replace(/'/g, "\\'");
            // Log the exact path being used BEFORE creating the img tag
            console.log('🔍 CREATING IMG TAG for Property Image ' + index + ':');
            console.log('   correctedImagePath:', correctedImagePath);
            console.log('   Full URL would be:', window.location.origin + correctedImagePath);
            console.log('   Image will load from:', correctedImagePath);
            
            // Try multiple path variations to find the image
            var pathVariations = [
                correctedImagePath,  // Primary path (normalized)
                imagePath,  // Original path from DB
                '/' + imagePath,  // Root-relative original
                getImageBasePath() + imagePath.replace(/^\/+/, ''),  // Base + original (no leading slash)
                (imagePath.startsWith('uploads/') ? getImageBasePath() + imagePath : correctedImagePath)  // If already has uploads/, use it
            ];
            
            // Remove duplicates
            pathVariations = [...new Set(pathVariations)];
            
            // normalizeImagePath returns absolute path like "/capstone1/uploads/..."
            var finalImagePath = correctedImagePath;
            
            console.log('📸 Property Image ' + index + ' path:', finalImagePath);
            
            // Build image tag with proper quote escaping
            var imgTag = '<img src="' + finalImagePath.replace(/"/g, '&quot;') + '" ';
            imgTag += 'alt="Property Image ' + index + '" ';
            imgTag += 'data-original-path="' + imagePath.replace(/"/g, '&quot;') + '" ';
            imgTag += 'data-normalized-path="' + correctedImagePath.replace(/"/g, '&quot;') + '" ';
            imgTag += 'data-final-path="' + finalImagePath.replace(/"/g, '&quot;') + '" ';
            imgTag += 'data-path-variations="' + JSON.stringify(pathVariations).replace(/"/g, '&quot;') + '" ';
            imgTag += 'style="width: 100%; max-height: 200px; height: auto; object-fit: contain; border-radius: 6px; margin-bottom: 8px; cursor: pointer; transition: transform 0.3s ease; border: 1px solid #e0e0e0; background: #f8f9fa;" ';
            
            // Build onclick handler with proper escaping - use finalImagePath
            var escapedFinalPath = finalImagePath.replace(/'/g, "\\'").replace(/"/g, '&quot;');
            var onClickHandler = 'openImageModal(&quot;' + escapedFinalPath + '&quot;, &quot;Property Image ' + index + '&quot;)';
            imgTag += 'onclick="' + onClickHandler + '" ';
            
            // Build other event handlers with proper escaping
            imgTag += 'onmouseover="this.style.transform=&quot;scale(1.05)&quot;" ';
            imgTag += 'onmouseout="this.style.transform=&quot;scale(1)&quot;" ';
            
            // Build error handler - hide sensitive path information
            var errorHandler = '(function(img){var srcAttr=img.getAttribute(&quot;src&quot;);var originalPath=img.getAttribute(&quot;data-original-path&quot;);var finalPath=img.getAttribute(&quot;data-final-path&quot;);var fullUrl=window.location.origin+(srcAttr||&quot;&quot;);console.error(&quot;❌ FAILED Property Image ' + index + ':&quot;,srcAttr);console.error(&quot;   Original DB path:&quot;,originalPath);console.error(&quot;   Final path used:&quot;,finalPath);console.error(&quot;   Full URL attempted:&quot;,fullUrl);img.style.display=&quot;none&quot;;var fallback=img.nextElementSibling;if(fallback){fallback.style.display=&quot;flex&quot;;}})(this)';
            imgTag += 'onerror="' + errorHandler + '" ';
            
            // Build load handler
            var loadHandler = 'console.log(&quot;✅ SUCCESS Property Image ' + index + ' loaded:&quot;,this.src);this.style.borderColor=&quot;#28a745&quot;;this.style.borderWidth=&quot;3px&quot;';
            imgTag += 'onload="' + loadHandler + '">';
            
            htmlResult += imgTag;
            
            // Error fallback for each image (hidden by default, shown only on image error)
            htmlResult += '<div class="image-error-fallback" style="display: none; min-height: 150px; background: #f8f9fa; border: 2px dashed #dc3545; border-radius: 6px; align-items: center; justify-content: center; flex-direction: column; color: #dc3545; margin-bottom: 8px; padding: 10px; text-align: center;">';
            htmlResult += '<i class="fa fa-exclamation-triangle" style="font-size: 20px; margin-bottom: 5px;"></i>';
            htmlResult += '<p style="margin: 0; font-size: 10px; font-weight: bold;">File Not Found on Server</p>';
            htmlResult += '<p style="margin: 2px 0 0 0; font-size: 8px; color: #999; word-break: break-all; max-width: 100%;">The image file may have been deleted or not uploaded.</p>';
            htmlResult += '</div>';
            
            // Image info with enhanced styling
            htmlResult += '<p style="margin: 0; color: #155724; font-size: 11px; font-weight: bold;">Property Image ' + index + '</p>';
            htmlResult += '<p style="margin: 2px 0 0 0; color: #666; font-size: 9px;">Click to view full size</p>';
            htmlResult += '</div>';
        }
        
        htmlResult += '</div>';
        
        // REMOVED: Summary information
        // No longer displaying success message for property images
        
        console.log('Generated HTML for', images.length, 'images');
        console.log('Final HTML length:', htmlResult.length);
        return htmlResult;
    } catch (error) {
        console.error('Error parsing property images:', error);
        return '<div style="text-align: center; padding: 20px; color: #dc3545; background: #f8d7da; border-radius: 6px; border: 1px solid #dc3545;"><i class="fa fa-exclamation-triangle" style="font-size: 24px; margin-bottom: 8px;"></i><p style="margin: 0; font-size: 12px; font-weight: bold;">Error loading property images</p><p style="margin: 5px 0 0 0; font-size: 10px;">Please check the image data format</p></div>';
    }
}

// Function to open image in modal
window.openImageModal = function(imageSrc, title) {
    
    // Remove any existing image modal
    var existingImageModal = document.getElementById('imageModal');
    if (existingImageModal) {
        existingImageModal.remove();
    }
    
    var modalHTML = `
        <div id="imageModal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 10001; display: flex; align-items: center; justify-content: center; padding: 20px;">
            <div style="background: white; border-radius: 8px; width: 90%; max-width: 800px; max-height: 90vh; position: relative; box-shadow: 0 4px 20px rgba(0,0,0,0.5); display: flex; flex-direction: column;">
                <div style="background: #007bff; color: white; padding: 12px 15px; border-radius: 8px 8px 0 0; display: flex; align-items: center; justify-content: space-between;">
                    <div style="display: flex; align-items: center;">
                        <i class="fa fa-image" style="margin-right: 10px; font-size: 18px;"></i>
                        <h4 style="margin: 0; font-size: 18px; font-weight: bold;">${title}</h4>
                    </div>
                    <button type="button" onclick="closeImageModal()" style="padding: 8px 15px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 14px; display: flex; align-items: center; gap: 5px; transition: background-color 0.3s ease;" onmouseover="this.style.backgroundColor='#c82333'" onmouseout="this.style.backgroundColor='#dc3545'">
                        <i class="fa fa-times" style="margin-right: 5px;"></i> Close
                    </button>
                </div>
                <div style="padding: 20px; text-align: center; flex: 1; overflow-y: auto;">
                    <img src="${imageSrc}" alt="${title}" style="max-width: 100%; max-height: 70vh; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    document.body.classList.add('modal-open');
    
    // Close modal when clicking outside the image
    document.getElementById('imageModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeImageModal();
        }
    });
    
    // Close modal with Escape key
    var escapeHandler = function(e) {
        if (e.key === 'Escape') {
            closeImageModal();
            document.removeEventListener('keydown', escapeHandler);
        }
    };
    document.addEventListener('keydown', escapeHandler);
}

// Function to close image modal
window.closeImageModal = function() {
    document.body.classList.remove('modal-open');
    var modal = document.getElementById('imageModal');
    if (modal) {
        modal.remove();
    }
}

// Function to fetch active TDN year
window.fetchActiveTDNYear = function(registrationId) {
    console.log('fetchActiveTDNYear called with registration ID:', registrationId);
    
    // Use URLSearchParams instead of FormData for better compatibility
    var params = new URLSearchParams();
    params.append('action', 'get_active_tdn_year');
    params.append('registration_id', registrationId);
    
    fetch('pending_registrations.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: params
    })
    .then(response => {
        console.log('Response status:', response.status);
        console.log('Response ok:', response.ok);
        if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log('Active TDN year data:', data);
        if (data.success && data.active_year) {
            var tdnYearInput = document.getElementById('tdnYear');
            if (tdnYearInput) {
                // Show the complete available TDN number: Year-BarangayCode-AvailableTDN
                var nextAvailable = data.next_available || 0;
                var barangayCode = data.barangay_code || '001';
                var completeTdnNumber = data.active_year + '-' + barangayCode + '-' + String(nextAvailable).padStart(4, '0');
                tdnYearInput.value = completeTdnNumber;
                console.log('Updated TDN year input to complete TDN:', tdnYearInput.value);
            } else {
                console.log('tdnYear input not found');
            }
        } else {
            var tdnYearInput = document.getElementById('tdnYear');
            if (tdnYearInput) {
                tdnYearInput.value = 'No active year';
                console.log('No active year found, set to:', tdnYearInput.value);
            }
        }
    })
    .catch(error => {
        console.error('Error fetching active TDN year:', error);
        var tdnYearInput = document.getElementById('tdnYear');
        if (tdnYearInput) {
            // Fallback to current year
            var currentYear = new Date().getFullYear();
            tdnYearInput.value = currentYear + '-001-0001';
            console.log('Fallback to current year:', tdnYearInput.value);
        }
    });
};

// Function to save TDN only (without approving registration)
function saveTDNOnly(registrationId) {
    console.log('saveTDNOnly called with registration ID:', registrationId);
    
    // If no registration ID provided, try to get it from modal data attribute
    if (!registrationId) {
        var modal = document.getElementById('simpleModal');
        if (modal) {
            registrationId = modal.getAttribute('data-registration-id');
            console.log('Registration ID from modal data attribute:', registrationId);
        }
    }
    
    if (!registrationId) {
        alert('Registration ID not found. Please try again.');
        return;
    }
    
    // Get the TDN from the display input
    var tdnDisplay = document.getElementById('tdnDisplay');
    if (!tdnDisplay) {
        alert('TDN display not found');
        return;
    }
    
    var tdnValue = tdnDisplay.value.trim();
    console.log('TDN value to save:', tdnValue);
    
    if (!tdnValue || tdnValue === 'Loading TDN...' || tdnValue === 'No TDN available' || tdnValue === 'Error loading TDN') {
        alert('Please generate a TDN first before saving');
        return;
    }
    
    console.log('Sending save TDN request with registration_id:', registrationId, 'tdn:', tdnValue);
    
    // Save TDN to registration without approving
    var formData = new FormData();
    formData.append('action', 'save_tdn_to_registration');
    formData.append('registration_id', registrationId);
    formData.append('tdn', tdnValue);
    
    fetch('pending_registrations.php', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(response => {
        console.log('Save TDN response status:', response.status);
        console.log('Save TDN response headers:', response.headers);
        if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.status);
        }
        return response.text();
    })
    .then(responseText => {
        console.log('Save TDN raw response:', responseText);
        
        try {
            var result = JSON.parse(responseText);
            console.log('Save TDN parsed result:', result);
            
            if (result.success) {
                alert('TDN saved successfully: ' + tdnValue);
                console.log('TDN saved successfully:', tdnValue);
                
                // Optionally close the modal and refresh the page to show updated TDN
                if (confirm('TDN saved successfully! Would you like to close the modal and refresh the page to see the updated TDN in the table?')) {
                    closeSimpleModal();
                    location.reload();
                }
            } else {
                alert('Error saving TDN: ' + (result.message || 'Unknown error'));
                console.error('TDN save failed:', result.message);
            }
        } catch (jsonError) {
            console.error('JSON parsing error in save TDN:', jsonError);
            console.error('Response text that failed to parse:', responseText);
            alert('Error saving TDN: Invalid response from server');
        }
    })
    .catch(error => {
        console.error('Error saving TDN:', error);
        alert('Error saving TDN: ' + error.message);
    });
}


// Function to fetch and display TDN in the modal
window.fetchAndDisplayTDN = function(registrationId) {
    console.log('fetchAndDisplayTDN called with registration ID:', registrationId);
    
    // Use URLSearchParams instead of FormData for better compatibility
    var params = new URLSearchParams();
    params.append('action', 'get_active_tdn_year');
    params.append('registration_id', registrationId);
    
    fetch('pending_registrations.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: params
    })
    .then(response => {
        console.log('TDN fetch response status:', response.status);
        if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.status);
        }
        return response.text();
    })
    .then(responseText => {
        console.log('TDN fetch raw response:', responseText);
        
        try {
            var data = JSON.parse(responseText);
            console.log('TDN fetch parsed data:', data);
            
            var tdnDisplay = document.getElementById('tdnDisplay');
            if (tdnDisplay) {
                if (data.success && data.active_year) {
                    // Generate the complete TDN number: Year-BarangayCode-AvailableTDN
                    var nextAvailable = data.next_available || 1;
                    var barangayCode = data.barangay_code || '001';
                    var completeTdnNumber = data.active_year + '-' + barangayCode + '-' + String(nextAvailable).padStart(4, '0');
                    
                    tdnDisplay.value = completeTdnNumber;
                    console.log('TDN displayed in modal:', completeTdnNumber);
                } else {
                    tdnDisplay.value = 'No TDN available';
                    console.log('TDN display error:', data.message);
                }
            } else {
                console.log('TDN display element not found');
            }
        } catch (jsonError) {
            console.error('JSON parsing error in TDN fetch:', jsonError);
            var tdnDisplay = document.getElementById('tdnDisplay');
            if (tdnDisplay) {
                tdnDisplay.value = 'Error loading TDN';
            }
        }
    })
    .catch(error => {
        console.error('Error fetching TDN for display:', error);
        var tdnDisplay = document.getElementById('tdnDisplay');
        if (tdnDisplay) {
            tdnDisplay.value = 'Error loading TDN';
        }
    });
};

// Function to generate new TDN
window.generateNewTDN = function() {
    var tdnDisplay = document.getElementById('tdnDisplay');
    if (!tdnDisplay) return;
    
    // Get the modal to find the registration ID
    var modal = document.getElementById('simpleModal');
    if (!modal) return;
    
    var registrationId = modal.getAttribute('data-registration-id');
    if (!registrationId) return;
    
    // Show loading state
    tdnDisplay.value = 'Generating...';
    
    // Fetch new TDN from server
    var params = new URLSearchParams();
    params.append('action', 'get_active_tdn_year');
    params.append('registration_id', registrationId);
    
    fetch('pending_registrations.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: params
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.status);
        }
        return response.text();
    })
    .then(responseText => {
        try {
            var data = JSON.parse(responseText);
            
            if (data.success && data.active_year) {
                // Generate the complete TDN number: Year-BarangayCode-AvailableTDN
                var nextAvailable = data.next_available || 1;
                var barangayCode = data.barangay_code || '001';
                var completeTdnNumber = data.active_year + '-' + barangayCode + '-' + String(nextAvailable).padStart(4, '0');
                
                tdnDisplay.value = completeTdnNumber;
                console.log('New TDN generated:', completeTdnNumber);
            } else {
                tdnDisplay.value = 'Error generating TDN';
                console.log('TDN generation error:', data.message);
            }
        } catch (jsonError) {
            console.error('JSON parsing error in TDN generation:', jsonError);
            tdnDisplay.value = 'Error generating TDN';
        }
    })
    .catch(error => {
        console.error('Error generating new TDN:', error);
        tdnDisplay.value = 'Error generating TDN';
    });
};

// Function to update TDN display in Property Information section
window.updateTDNDisplay = function() {
    var tdnYearInput = document.getElementById('tdnYear');
    if (!tdnYearInput) return;
    
    var tdnValue = tdnYearInput.value;
    
    // Update TDN in Property Information section
    var tdnDisplayElements = document.querySelectorAll('[data-tdn-display]');
    tdnDisplayElements.forEach(function(element) {
        element.textContent = tdnValue;
        element.style.color = '#007bff';
        element.style.fontWeight = 'bold';
    });
};

// Function to save TDN to registration
window.saveTDNToRegistration = function() {
    var tdnValue = document.getElementById('tdnYear').value;
    var registrationId = document.querySelector('[data-registration-id]')?.getAttribute('data-registration-id');
    
    if (!tdnValue || tdnValue === 'Loading...' || tdnValue === 'No active year') {
        alert('No valid TDN available to save');
        return;
    }
    
    if (!registrationId) {
        alert('Registration ID not found');
        return;
    }
    
    // Show loading state
    var saveButton = event.target;
    var originalText = saveButton.innerHTML;
    saveButton.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';
    saveButton.disabled = true;
    
    // Save TDN to registration
    var formData = new FormData();
    formData.append('action', 'save_tdn_to_registration');
    formData.append('registration_id', registrationId);
    formData.append('tdn', tdnValue);
    
    fetch('pending_registrations.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('TDN saved successfully!');
            closeSimpleModal();
            // Refresh the page to show updated data
            window.location.reload();
        } else {
            alert('Error saving TDN: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error saving TDN:', error);
        alert('Error saving TDN: ' + error.message);
    })
    .finally(() => {
        // Restore button state
        saveButton.innerHTML = originalText;
        saveButton.disabled = false;
    });
};

window.filterRegistrations = function() {
    var statusFilter = document.getElementById('statusFilter');
    
    if (!statusFilter) {
        console.error('Status filter element not found');
        return;
    }
    
    var statusFilterValue = statusFilter.value;
    
    var params = [];
    if (statusFilterValue && statusFilterValue !== 'pending') params.push('status=' + encodeURIComponent(statusFilterValue));
    
    var queryString = params.length > 0 ? '?' + params.join('&') : '';
    window.location.href = 'pending_registrations.php' + queryString;
};

// Also define as regular functions for compatibility
function approveRegistration(id, ownerName) {
    window.approveRegistration(id, ownerName);
}

function declineRegistration(id, ownerName) {
    window.declineRegistration(id, ownerName);
}

function viewRegistrationDetails(id) {
    window.viewRegistrationDetails(id);
}


function filterRegistrations() {
    window.filterRegistrations();
}

function searchProperties(id, ownerName, pin, tdn) {
    window.searchProperties(id, ownerName, pin, tdn);
}

function submitActionFromSearch(registrationId, action, remarksId) {
    window.submitActionFromSearch(registrationId, action, remarksId);
}

function generateTDN(barangayCode) {
    window.generateTDN(barangayCode);
}

function saveGeneratedTDN(tdn) {
    window.saveGeneratedTDN(tdn);
}

function copyTDNToClipboard(tdn) {
    window.copyTDNToClipboard(tdn);
}

function autoSaveTDNOnClose() {
    window.autoSaveTDNOnClose();
}

function manageProperty(id, ownerName, pin, tdn, classification, area, barangay) {
    window.manageProperty(id, ownerName, pin, tdn, classification, area, barangay);
}



function submitDeclineModal() {
    window.submitDeclineModal();
}

function showTdnRequiredPopup(registrationId, ownerName) {
    var content = `
        <div style="margin: 15px 0;">
            <div style="background: #fff3cd; padding: 20px; border-radius: 5px; margin: 15px 0; border: 1px solid #ffeaa7; text-align: center;">
                <i class="fa fa-exclamation-triangle" style="font-size: 48px; color: #856404; margin-bottom: 15px;"></i>
                <h5 style="color: #856404; margin-bottom: 15px;">TDN Required</h5>
                <p style="color: #856404; font-size: 16px; margin-bottom: 20px;">
                    Cannot approve registration for <strong>${ownerName}</strong>.<br>
                    Please generate a TDN (Tax Declaration Number) first before approving this registration.
                </p>
            </div>
        </div>
    `;
    
    showSimpleModal('TDN Required - ' + ownerName, content, 'closeSimpleModal', 'OK', 'btn-primary');
}


// Immediate debugging
console.log('=== FUNCTIONS DEFINED IN HEAD ===');
console.log('approveRegistration defined:', typeof approveRegistration);
console.log('declineRegistration defined:', typeof declineRegistration);
console.log('viewRegistrationDetails defined:', typeof viewRegistrationDetails);
console.log('filterRegistrations defined:', typeof filterRegistrations);
console.log('searchProperties defined:', typeof searchProperties);
console.log('submitActionFromSearch defined:', typeof submitActionFromSearch);
console.log('generateTDN defined:', typeof generateTDN);
console.log('saveGeneratedTDN defined:', typeof saveGeneratedTDN);
console.log('generatePropertyImagesHTML defined:', typeof window.generatePropertyImagesHTML);
console.log('openImageModal defined:', typeof window.openImageModal);
console.log('copyTDNToClipboard defined:', typeof copyTDNToClipboard);
console.log('autoSaveTDNOnClose defined:', typeof autoSaveTDNOnClose);
console.log('manageProperty defined:', typeof manageProperty);
console.log('showTdnRequiredPopup defined:', typeof showTdnRequiredPopup);
console.log('jQuery available:', typeof $ !== 'undefined');
console.log('Bootstrap modal available:', typeof $ !== 'undefined' && typeof $.fn.modal !== 'undefined');
console.log('================================');
</script>

<body class="hold-transition sidebar-mini layout-fixed">
<style>
/* Blue Raspberry table headers */
.table thead {
  background: linear-gradient(135deg, #00BFFF 0%, #1E90FF 50%, #4169E1 100%) !important;
  box-shadow: 0 4px 15px rgba(0, 191, 255, 0.3);
}

.table thead th {
  color: white !important;
  font-weight: 700 !important;
  border: none !important;
  padding: 20px 15px !important;
  text-shadow: 0 2px 4px rgba(0,0,0,0.3);
  font-size: 14px;
  letter-spacing: 0.5px;
}

/* Enhanced table body styling */
.table tbody tr {
  transition: all 0.3s ease;
}

.table tbody tr:hover {
  background-color: #f0f8ff !important;
  transform: translateY(-1px);
  box-shadow: 0 2px 8px rgba(0, 191, 255, 0.2);
}

.table tbody td {
  padding: 15px;
  vertical-align: middle;
  border-color: #e3f2fd;
}

/* Modal containment */
#simpleModal {
  z-index: 10000 !important;
  overflow: auto !important;
  position: fixed !important;
  top: 0 !important;
  left: 0 !important;
  width: 100% !important;
  height: 100% !important;
}

#simpleModal > div {
  z-index: 10001 !important;
  overflow: visible !important;
  position: relative !important;
}

#simpleModal #modalContent {
  z-index: 10002 !important;
  overflow-y: auto !important;
  position: relative !important;
}

/* Radio button styling */
#simpleModal input[type="radio"] {
  margin-right: 8px !important;
}

#simpleModal label {
  cursor: pointer !important;
  transition: background-color 0.2s !important;
}

#simpleModal label:hover {
  background-color: #e9ecef !important;
}

#simpleModal input[type="radio"]:checked + span {
  font-weight: bold !important;
}

/* Custom dropdown styling */
#customDropdown {
  border: 1px solid #ddd !important;
  border-radius: 4px !important;
  background: white !important;
  cursor: pointer !important;
  user-select: none !important;
  transition: border-color 0.2s !important;
}

#customDropdown:hover {
  border-color: #007bff !important;
}

#dropdownOptions {
  position: absolute !important;
  top: 100% !important;
  left: 0 !important;
  right: 0 !important;
  background: white !important;
  border: 1px solid #ddd !important;
  border-top: none !important;
  border-radius: 0 0 4px 4px !important;
  z-index: 10005 !important;
  max-height: 150px !important;
  overflow-y: auto !important;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1) !important;
  contain: layout style paint !important;
}

#dropdownOptions div {
  padding: 8px !important;
  cursor: pointer !important;
  border-bottom: 1px solid #eee !important;
  transition: background-color 0.2s !important;
  white-space: normal !important;
  word-wrap: break-word !important;
}

#dropdownOptions div:hover {
  background-color: #f8f9fa !important;
}

#dropdownOptions div:last-child {
  border-bottom: none !important;
}
</style>
<div class="wrapper">
<?php include 'includes/sidebar.php'; ?>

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

            <div class="card">
                <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Client Registration Requests</h3>
                        <div class="d-flex gap-2">
                            <label class="form-label" style="margin-right: 10px; margin-top: 5px; font-weight: bold;">Property Status:</label>
                            <select class="form-control form-control-sm" id="statusFilter" onchange="filterRegistrations()" style="width: 150px;">
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="declined" <?php echo $status_filter === 'declined' ? 'selected' : ''; ?>>Declined</option>
                                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" style="background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                            <thead>
                                <tr>
                                    <th>Owner Name</th>
                                    <th>Email</th>
                                    <th>PIN</th>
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
                                        <td colspan="9" class="text-center">No registrations found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($registrations as $reg): ?>
                                        <tr>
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
                                            <td><?php echo htmlspecialchars($reg['pin'] ?: ''); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($reg['kind_of_property']); ?></strong><br>
                                                <small><?php echo htmlspecialchars($reg['classification']); ?> - <?php echo htmlspecialchars($reg['barangay']); ?></small><br>
                                                <small>Area: <?php echo number_format($reg['area'], 2); ?> sq.m</small>
                                            </td>
                                            <td>
                                                <?php 
                                                $co_owners_display = '';
                                                
                                                if (!empty($reg['co_owner_names']) && $reg['co_owner_names'] !== 'Co-owners in JSON data') {
                                                    $co_owners_display = $reg['co_owner_names'];
                                                } elseif (!empty($reg['co_owners'])) {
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
                                                        <button class="btn btn-success btn-sm" onclick="approveRegistration(<?php echo $reg['id']; ?>, '<?php echo htmlspecialchars($reg['fname'] . ' ' . $reg['lname'], ENT_QUOTES); ?>')" style="margin-bottom: 2px;">
                                                            <i class="fa fa-check"></i> Approve
                                                        </button>
                                                    <?php endif; ?>
                                                    <button class="btn btn-info btn-sm" onclick="viewRegistrationDetails(<?php echo $reg['id']; ?>)" style="margin-bottom: 2px;">
                                                        <i class="fa fa-eye"></i> View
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
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="text-muted">
                                Showing <?php echo (int)$offset + 1; ?> to <?php echo min((int)$offset + (int)$records_per_page, (int)$total_records); ?> 
                                of <?php echo (int)$total_records; ?> registrations
                            </div>
                            <nav aria-label="Registration pagination">
                                <ul class="pagination mb-0">
                                    <?php if ($current_page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page - 1])); ?>">Previous</a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $current_page - 2); $i <= min($total_pages, $current_page + 2); $i++): ?>
                                        <li class="page-item <?php echo $i === $current_page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($current_page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page + 1])); ?>">Next</a>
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

<!-- Modals -->
<!-- Approval Modal -->
<div class="modal fade" id="approvalModal" tabindex="-1" role="dialog" aria-labelledby="approvalModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title" id="approvalModalLabel">Process Registration</h4>
            </div>
            <form method="POST" id="approvalForm">
                <div class="modal-body">
                    <input type="hidden" name="registration_id" id="registrationId">
                    <input type="hidden" name="action" id="actionType">
                    
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> <span id="registrationName"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="admin_remarks">Admin Remarks (Optional)</label>
                        <textarea class="form-control" name="admin_remarks" id="admin_remarks" rows="3" 
                                  placeholder="Add any remarks or notes about this registration..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn" id="submitBtn">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1" role="dialog" aria-labelledby="detailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title" id="detailsModalLabel">Registration Details</h4>
                <button type="button" class="btn btn-warning btn-sm" id="saveTDNButton" onclick="saveTDNOnly()" style="margin-left: 10px;">
                    <i class="fa fa-save"></i> Save TDN
                </button>
            </div>
            <div class="modal-body" id="detailsContent">
                <!-- Details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
// Document ready handlers only - functions are defined in head
$(document).ready(function() {
    console.log('Document ready, setting up event listeners for Bootstrap 3');
    
    // Search on Enter key
    $('#searchInput').keyup(function(e) {
        if (e.which === 13) { // Enter key
            filterRegistrations();
        }
    });
    
    // Confirmation for form submission
    $('#approvalForm').submit(function(e) {
        var action = $('#actionType').val();
        var actionText = action === 'approve' ? 'approve' : 'decline';
        
        if (!confirm('Are you sure you want to ' + actionText + ' this registration? This action cannot be undone.')) {
            e.preventDefault();
        }
    });
    
    // Add click handlers for modal close buttons
    $('.close, .btn-default').click(function() {
        $('#approvalModal, #detailsModal').modal('hide');
    });
    
    // Test that buttons exist and functions are available
    console.log('Action buttons found:', $('button[onclick*="approveRegistration"], button[onclick*="declineRegistration"], button[onclick*="viewRegistrationDetails"], button[onclick*="searchProperties"]').length);
    console.log('approveRegistration function available:', typeof window.approveRegistration);
    
    // Check if functions are defined
    console.log('Functions available:');
    console.log('- approveRegistration:', typeof approveRegistration);
    console.log('- declineRegistration:', typeof declineRegistration);
    console.log('- viewRegistrationDetails:', typeof viewRegistrationDetails);
    console.log('- searchProperties:', typeof searchProperties);
    console.log('- generateTDN:', typeof generateTDN);
    console.log('- saveGeneratedTDN:', typeof saveGeneratedTDN);
    console.log('- copyTDNToClipboard:', typeof copyTDNToClipboard);
    console.log('- autoSaveTDNOnClose:', typeof autoSaveTDNOnClose);
    console.log('- manageProperty:', typeof manageProperty);
    
    // Verify modal elements exist
    console.log('Modal elements check:');
    console.log('- approvalModal exists:', $('#approvalModal').length > 0);
    console.log('- detailsModal exists:', $('#detailsModal').length > 0);
    console.log('- registrationId exists:', $('#registrationId').length > 0);
    console.log('- actionType exists:', $('#actionType').length > 0);
    console.log('- submitBtn exists:', $('#submitBtn').length > 0);
});
</script>

</div>
</div>
</body>
<?php include 'includes/footer.php'; ?>
