<?php
session_start();
require 'db_connect.php';
require_once 'validate_coordinates.php';

// Check if database connection is available
if ($pdo === null) {
    die("Database connection failed. Please check your database configuration and try again.");
}

// Handle correction data from declined registration or edit_id for resubmission
$correction_data = null;
$edit_id = null;

// Check for edit_id parameter (for resubmission)
if (isset($_GET['edit_id']) && !empty($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
}

// Check for correction_id parameter (for corrections)
if (isset($_GET['correction_id']) && !empty($_GET['correction_id'])) {
    $edit_id = (int)$_GET['correction_id'];
}

if ($edit_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE id = ? AND (status = 'declined' OR status = 'cancelled')");
        $stmt->execute([$edit_id]);
        $correction_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($correction_data) {
            // Fetch co-owners if any
            $co_owners_stmt = $pdo->prepare("SELECT * FROM co_owners WHERE registration_id = ?");
            $co_owners_stmt->execute([$edit_id]);
            $correction_data['co_owners_list'] = $co_owners_stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        error_log("Error fetching correction data: " . $e->getMessage());
    }
}

// Fetch owner information if logged in (for pre-populating form)
$owner_data = null;
if (isset($_SESSION['owner_id']) && !empty($_SESSION['owner_id']) && $correction_data === null) {
    try {
        $owner_stmt = $pdo->prepare("SELECT first_name, middle_name, last_name, email FROM property_owners WHERE id = ?");
        $owner_stmt->execute([$_SESSION['owner_id']]);
        $owner_data = $owner_stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching owner data: " . $e->getMessage());
    }
}

// Function to get barangay code from name
function getBarangayCodeFromName($name) {
    $barangayMapping = [
        'POBLACION' => '0001',
        'ABUANAN' => '0002',
        'ALIANZA' => '0003',
        'ATIPULUAN' => '0004',
        'BACONG-MONTILLA' => '0005',
        'BAGROY' => '0006',
        'BALINGASAG' => '0007',
        'BINUBUHAN' => '0008',
        'BUSAY' => '0009',
        'CALUMANGAN' => '0010',
        'CARIDAD' => '0011',
        'DULAO' => '0012',
        'ILIJAN' => '0013',
        'LAG-ASAN' => '0014',
        'MA-AO BO' => '0015',
        'DON JORGE L. ARANETA' => '0016',
        'MAILUM' => '0017',
        'MALINGIN' => '0018',
        'NAPOLES' => '0019',
        'PACOL' => '0020',
        'SAGASA' => '0021',
        'SAMPNIT' => '0022',
        'TABUNAN' => '0023',
        'TALOC' => '0024'
    ];
    return isset($barangayMapping[$name]) ? $barangayMapping[$name] : $name;
}

// Function to get barangay name from code
function getBarangayNameFromCode($code) {
    $barangayMapping = [
        '0001' => 'POBLACION',
        '0002' => 'ABUANAN',
        '0003' => 'ALIANZA',
        '0004' => 'ATIPULUAN',
        '0005' => 'BACONG-MONTILLA',
        '0006' => 'BAGROY',
        '0007' => 'BALINGASAG',
        '0008' => 'BINUBUHAN',
        '0009' => 'BUSAY',
        '0010' => 'CALUMANGAN',
        '0011' => 'CARIDAD',
        '0012' => 'DULAO',
        '0013' => 'ILIJAN',
        '0014' => 'LAG-ASAN',
        '0015' => 'MA-AO BO',
        '0016' => 'DON JORGE L. ARANETA',
        '0017' => 'MAILUM',
        '0018' => 'MALINGIN',
        '0019' => 'NAPOLES',
        '0020' => 'PACOL',
        '0021' => 'SAGASA',
        '0022' => 'SAMPNIT',
        '0023' => 'TABUNAN',
        '0024' => 'TALOC'
    ];
    return isset($barangayMapping[$code]) ? $barangayMapping[$code] : $code;
}

// Function to get district from barangay code
function getBarangayDistrict($barangayCode) {
    // District 1 barangays
    $district1Barangays = ['0001', '0006', '0007', '0009', '0010', '0011', '0012', '0014', '0018', '0019', '0020', '0021', '0022', '0023', '0024'];
    
    // District 2 barangays
    $district2Barangays = ['0002', '0003', '0004', '0005', '0008', '0013', '0015', '0016', '0017'];
    
    if (in_array($barangayCode, $district1Barangays)) {
        return '01';
    } elseif (in_array($barangayCode, $district2Barangays)) {
        return '02';
    }
    
    return null; // Invalid barangay code
}

// Function to upload owner ID
function uploadOwnerId($file_input_name = 'owner_id_image', $owner_id = null) {
    // Get owner ID from session if not provided
    if ($owner_id === null) {
        $owner_id = isset($_SESSION['owner_id']) ? $_SESSION['owner_id'] : 'unknown';
    }
    
    // Check if file was uploaded
    if (!isset($_FILES[$file_input_name]) || $_FILES[$file_input_name]['error'] !== UPLOAD_ERR_OK) {
        $error_code = isset($_FILES[$file_input_name]) ? $_FILES[$file_input_name]['error'] : 'NO_FILE';
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'PHP extension stopped the upload'
        ];
        $error_msg = isset($error_messages[$error_code]) ? $error_messages[$error_code] : "File upload error: $error_code";
        error_log("❌ Owner ID upload failed: $error_msg");
        return ['success' => false, 'error' => $error_msg, 'path' => null];
    }
    
    // Set up upload directory
    $upload_dir = 'uploads/owner_id/';
    if (!file_exists($upload_dir)) {
        if (!mkdir($upload_dir, 0777, true)) {
            error_log("❌ Failed to create owner ID upload directory: $upload_dir");
            return ['success' => false, 'error' => 'Failed to create upload directory', 'path' => null];
        }
    }
    
    // Validate file type and size
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    $file_type = $_FILES[$file_input_name]['type'];
    $file_size = $_FILES[$file_input_name]['size'];
    $file_name = $_FILES[$file_input_name]['name'];
    $tmp_name = $_FILES[$file_input_name]['tmp_name'];
    
    // Check file type
    if (!in_array(strtolower($file_type), $allowed_types)) {
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_extension, $allowed_extensions)) {
            error_log("❌ Invalid owner ID file type: $file_type (extension: $file_extension)");
            return ['success' => false, 'error' => 'Invalid file type. Please upload JPG, PNG, or GIF images only.', 'path' => null];
        }
    }
    
    // Check file size
    if ($file_size > $max_size) {
        error_log("❌ Owner ID file too large: $file_size bytes (max: $max_size)");
        return ['success' => false, 'error' => 'File size exceeds 5MB limit', 'path' => null];
    }
    
    // Generate unique filename
    $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
    $new_filename = 'owner_id_' . $owner_id . '_' . uniqid() . '_' . time() . '.' . $file_extension;
    $upload_path = $upload_dir . $new_filename;
    
    // Move uploaded file
    if (move_uploaded_file($tmp_name, $upload_path)) {
        // Verify file was actually saved
        if (file_exists($upload_path) && filesize($upload_path) > 0) {
            // Verify image integrity
            $imageInfo = getimagesize($upload_path);
            if ($imageInfo !== false) {
                error_log("✅ Owner ID uploaded successfully: $upload_path (Size: " . filesize($upload_path) . " bytes)");
                error_log("   Dimensions: {$imageInfo[0]}x{$imageInfo[1]}, Type: {$imageInfo['mime']}");
                return ['success' => true, 'error' => null, 'path' => $upload_path];
            } else {
                unlink($upload_path);
                error_log("❌ Owner ID image is corrupted");
                return ['success' => false, 'error' => 'Uploaded file is not a valid image', 'path' => null];
            }
        } else {
            error_log("❌ Owner ID file moved but not found: $upload_path");
            return ['success' => false, 'error' => 'File upload verification failed', 'path' => null];
        }
    } else {
        error_log("❌ Failed to move owner ID file: $tmp_name to $upload_path");
        return ['success' => false, 'error' => 'Failed to save uploaded file', 'path' => null];
    }
}

// Create pending_registrations table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS pending_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fname VARCHAR(100) NOT NULL,
    mname VARCHAR(100),
    lname VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    tin VARCHAR(30),
    telephone VARCHAR(20),
    contact VARCHAR(50),
    pin VARCHAR(100) NOT NULL,
    lot_no VARCHAR(100) NOT NULL,
    block_no VARCHAR(100),
    title_no VARCHAR(100) NOT NULL,
    tdn VARCHAR(100) NOT NULL,
    kind_of_property VARCHAR(100) NOT NULL,
    classification VARCHAR(100) NOT NULL,
    barangay VARCHAR(100) NOT NULL,
    area DECIMAL(10,2) NOT NULL,
    actual_use VARCHAR(100),
         boundaries TEXT,
     remarks TEXT,
     latitude VARCHAR(20),
     longitude VARCHAR(20),
          co_owners TEXT,
      additional_properties TEXT,
     status ENUM('pending', 'approved', 'declined') DEFAULT 'pending',
    admin_remarks TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    processed_by INT NULL
)";
 $pdo->exec($create_table);
 
 // Add missing columns if they don't exist
 try {
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS additional_properties TEXT");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS district VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS email VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS region VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS province VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS city VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS street_address VARCHAR(255)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS region_text VARCHAR(255)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS province_text VARCHAR(255)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS city_text VARCHAR(255)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS barangay_text VARCHAR(255)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS property_barangay VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS property_barangay_text VARCHAR(255)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS tct_cloa_no VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS unit_value DECIMAL(15,2) DEFAULT 0");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS total_land_value DECIMAL(15,2) DEFAULT 0");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS owner_id_image VARCHAR(255)");
     
     // Building specific fields
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS general_discretion VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS structure_type VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS building_permit_number VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS condominium_certificate VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS certificate_completion_issued VARCHAR(10)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS date_constructed_completed DATE");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS date_occupied DATE");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS building_age INT DEFAULT 0");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS number_of_storeys INT DEFAULT 0");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS area_1st_floor DECIMAL(15,2) DEFAULT 0");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS area_2nd_floor DECIMAL(15,2) DEFAULT 0");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS area_3rd_floor DECIMAL(15,2) DEFAULT 0");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS area_4th_floor DECIMAL(15,2) DEFAULT 0");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS total_area DECIMAL(15,2) DEFAULT 0");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS structural_materials TEXT");
 } catch (PDOException $e) {
     // Column might already exist, ignore error
 }

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $errors = [];
    $success = false;
    
    // Check if this is a correction submission or edit
    $correction_id = isset($_POST['correction_id']) ? (int)$_POST['correction_id'] : null;
    $edit_id = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : null;
    
    // Validate and sanitize data
    $fname = trim($_POST['first_name'] ?? '');
    $mname = trim($_POST['middle_name'] ?? '');
    $lname = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $province = trim($_POST['province'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $barangay_name = trim($_POST['barangay'] ?? ''); // Owner's barangay name
    $barangay = getBarangayCodeFromName($barangay_name); // Convert to code for processing
    
    // Property location barangay
    $property_barangay_name = trim($_POST['property_barangay'] ?? ''); // Property's barangay name
    $property_barangay = getBarangayCodeFromName($property_barangay_name); // Convert to code for processing
    $street_address = trim($_POST['street_address'] ?? '');
    $region_text = trim($_POST['region_text'] ?? '');
    $province_text = trim($_POST['province_text'] ?? '');
    $city_text = trim($_POST['city_text'] ?? '');
    $barangay_text = trim($_POST['barangay_text'] ?? '');
    $property_barangay_text = trim($_POST['property_barangay_text'] ?? '');
    $pin = trim($_POST['pin'] ?? '');
    $lot_no = trim($_POST['lot_no'] ?? '');
    $block_no = trim($_POST['block_no'] ?? '');
    $tct_cloa_no = trim($_POST['tct_cloa_no'] ?? '');
    $kind_of_property = 'Building'; // Fixed for building registration
    $classification = $_POST['classification'] ?? '';
    $barangay = getBarangayCodeFromName($_POST['barangay'] ?? '');
    $area = floatval($_POST['area'] ?? 0);
    $unit_value = floatval($_POST['unit_value'] ?? 0);
    $total_building_value = $area * $unit_value;
    $actual_use = trim($_POST['actual_use'] ?? '');
    
    // Building specific fields
    $general_discretion = trim($_POST['general_discretion'] ?? '');
    $structure_type = trim($_POST['structure_type'] ?? '');
    $building_permit_number = trim($_POST['building_permit_number'] ?? '');
    $condominium_certificate = trim($_POST['condominium_certificate'] ?? '');
    $certificate_completion_issued = trim($_POST['certificate_completion_issued'] ?? '');
    $date_constructed_completed = trim($_POST['date_constructed_completed'] ?? '');
    $date_occupied = trim($_POST['date_occupied'] ?? '');
    $building_age = intval($_POST['building_age'] ?? 0);
    $number_of_storeys = intval($_POST['number_of_storeys'] ?? 0);
    $area_1st_floor = floatval($_POST['area_1st_floor'] ?? 0);
    $area_2nd_floor = floatval($_POST['area_2nd_floor'] ?? 0);
    $area_3rd_floor = floatval($_POST['area_3rd_floor'] ?? 0);
    $area_4th_floor = floatval($_POST['area_4th_floor'] ?? 0);
    $total_area = floatval($_POST['total_area'] ?? 0);
    
    
    // Handle structural material data
    $roof_materials = isset($_POST['roof_materials']) ? $_POST['roof_materials'] : [];
    $roof_others_specify = trim($_POST['roof_others_specify'] ?? '');
    
    $flooring_1st = isset($_POST['flooring_1st']) ? $_POST['flooring_1st'] : [];
    $flooring_2nd = isset($_POST['flooring_2nd']) ? $_POST['flooring_2nd'] : [];
    $flooring_3rd = isset($_POST['flooring_3rd']) ? $_POST['flooring_3rd'] : [];
    $flooring_4th = isset($_POST['flooring_4th']) ? $_POST['flooring_4th'] : [];
    $flooring_others_specify = trim($_POST['flooring_others_specify'] ?? '');
    
    $walls_1st = isset($_POST['walls_1st']) ? $_POST['walls_1st'] : [];
    $walls_2nd = isset($_POST['walls_2nd']) ? $_POST['walls_2nd'] : [];
    $walls_3rd = isset($_POST['walls_3rd']) ? $_POST['walls_3rd'] : [];
    $walls_4th = isset($_POST['walls_4th']) ? $_POST['walls_4th'] : [];
    $walls_others_specify = trim($_POST['walls_others_specify'] ?? '');
    
    // Convert arrays to JSON for database storage
    $structural_materials = json_encode([
        'roof' => [
            'materials' => $roof_materials,
            'others_specify' => $roof_others_specify
        ],
        'flooring' => [
            '1st_floor' => $flooring_1st,
            '2nd_floor' => $flooring_2nd,
            '3rd_floor' => $flooring_3rd,
            '4th_floor' => $flooring_4th,
            'others_specify' => $flooring_others_specify
        ],
        'walls' => [
            '1st_floor' => $walls_1st,
            '2nd_floor' => $walls_2nd,
            '3rd_floor' => $walls_3rd,
            '4th_floor' => $walls_4th,
            'others_specify' => $walls_others_specify
        ]
    ]);
    
    // Handle image uploads
    $uploaded_images = [];
    if (isset($_FILES['property_images']) && !empty($_FILES['property_images']['name'][0])) {
        $upload_dir = 'uploads/property_images/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        for ($i = 0; $i < count($_FILES['property_images']['name']); $i++) {
            if ($_FILES['property_images']['error'][$i] === UPLOAD_ERR_OK) {
                $file_type = $_FILES['property_images']['type'][$i];
                $file_size = $_FILES['property_images']['size'][$i];
                
                if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
                    $file_extension = pathinfo($_FILES['property_images']['name'][$i], PATHINFO_EXTENSION);
                    $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['property_images']['tmp_name'][$i], $upload_path)) {
                        $uploaded_images[] = $upload_path;
                    } else {
                        $errors[] = "Failed to upload image: " . $_FILES['property_images']['name'][$i];
                    }
                } else {
                    $errors[] = "Invalid image file: " . $_FILES['property_images']['name'][$i] . " (Max 5MB, JPG/PNG/GIF only)";
                }
            }
        }
    }
    
    $uploaded_images_json = json_encode($uploaded_images);
    
    // Handle ID image upload with Enhanced OCR and Quality Preservation
    $uploaded_id_image = null;
    if (isset($_FILES['id_image']) && $_FILES['id_image']['error'] === UPLOAD_ERR_OK) {
        $id_upload_dir = 'uploads/id_images/';
        if (!file_exists($id_upload_dir)) {
            mkdir($id_upload_dir, 0777, true);
        }
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $file_type = $_FILES['id_image']['type'];
        $file_size = $_FILES['id_image']['size'];
        
        if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
            $file_extension = pathinfo($_FILES['id_image']['name'], PATHINFO_EXTENSION);
            $new_filename = 'id_' . uniqid() . '_' . time() . '.' . $file_extension;
            $upload_path = $id_upload_dir . $new_filename;
            
            // Move uploaded file preserving quality (no compression)
            if (move_uploaded_file($_FILES['id_image']['tmp_name'], $upload_path)) {
                // Verify image integrity and quality
                $imageInfo = getimagesize($upload_path);
                if ($imageInfo !== false) {
                    // Image is valid and readable
                $uploaded_id_image = $upload_path;
                    error_log("ID image uploaded successfully: {$upload_path}");
                    error_log("Image dimensions: {$imageInfo[0]}x{$imageInfo[1]}, Type: {$imageInfo['mime']}");
                } else {
                    // Image is corrupted
                    unlink($upload_path); // Delete corrupted file
                    $errors[] = "Uploaded ID image is corrupted or unreadable. Please try again with a clear photo.";
                }
            } else {
                $errors[] = "Failed to upload ID image";
            }
        } else {
            $errors[] = "Invalid ID image file (Max 5MB, JPG/PNG/GIF only)";
        }
    } else if (isset($_FILES['id_image']) && $_FILES['id_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $errors[] = "ID image upload error: " . $_FILES['id_image']['error'];
    }
    
    // Handle owner ID image upload
    $uploaded_owner_id_image = null;
    $owner_id_upload_result = uploadOwnerId('owner_id_image');
    if ($owner_id_upload_result['success']) {
        $uploaded_owner_id_image = $owner_id_upload_result['path'];
        error_log("✅ Owner ID image uploaded successfully: " . $uploaded_owner_id_image);
    } elseif ($owner_id_upload_result['error'] && $owner_id_upload_result['error'] !== 'No file was uploaded') {
        $errors[] = "Owner ID upload failed: " . $owner_id_upload_result['error'];
        error_log("❌ Owner ID upload error: " . $owner_id_upload_result['error']);
    }
    
    // Validate ID image was uploaded successfully before processing with OCR
    if ($uploaded_id_image) {
                // Process with enhanced OCR if available
                if (file_exists(__DIR__ . '/ocr/enhanced_ocr_processor.php')) {
                    try {
                        require_once __DIR__ . '/ocr/enhanced_ocr_processor.php';
                        $enhancedProcessor = new EnhancedOCRProcessor($pdo);
                        
                        // Prepare form data for OCR validation
                        $formData = [
                            'current_full_name' => trim($lname . ', ' . $fname . ', ' . $mname),
                            'current_address' => $address,
                            'validation_mode' => 'current_only'
                        ];
                        
                        $ocrResult = $enhancedProcessor->processID($upload_path, $formData);
                        error_log("Building Registration Enhanced OCR Result: " . json_encode($ocrResult));
                        
                        // ID validation removed for form submission - ID is processed and stored but doesn't block registration
                        // Validation still available via "Validate ID" button for user verification
                        if ($ocrResult['success'] && $ocrResult['validation']) {
                            $validation = $ocrResult['validation'];
                            error_log("✅ Building Registration: ID processed and stored (validation not enforced during submission)");
                            error_log("ID Validation Result: " . ($validation['overall_match'] ? 'MATCH' : 'NO MATCH') . " (informational only)");
                        } else {
                            error_log("⚠️ Building Registration: ID processing completed with warnings (submission allowed)");
                        }
                    } catch (Exception $e) {
                        error_log("Building Registration OCR processing exception: " . $e->getMessage() . " (submission allowed)");
                    }
        }
    }
    
     $latitude = trim($_POST['latitude'] ?? $_POST['latitude-hidden'] ?? '');
     $longitude = trim($_POST['longitude'] ?? $_POST['longitude-hidden'] ?? '');
     $drawn_polygon_coordinates = trim($_POST['drawn_polygon_coordinates'] ?? '');
     $survey_boundaries_data = trim($_POST['survey_boundaries_data'] ?? '');
     
     // ⭐ CRITICAL: Validate that drawn_polygon_coordinates is valid JSON if provided
     error_log("=== POLYGON COORDINATES VALIDATION ===");
     error_log("PIN: " . ($_POST['pin'] ?? 'unknown'));
     error_log("drawn_polygon_coordinates received: " . (empty($drawn_polygon_coordinates) ? 'EMPTY' : 'PRESENT'));
     error_log("Length: " . strlen($drawn_polygon_coordinates) . " characters");
     if (!empty($drawn_polygon_coordinates)) {
         error_log("First 200 chars: " . substr($drawn_polygon_coordinates, 0, 200));
         error_log("Last 200 chars: " . (strlen($drawn_polygon_coordinates) > 200 ? substr($drawn_polygon_coordinates, -200) : $drawn_polygon_coordinates));
         
         $testDecode = json_decode($drawn_polygon_coordinates, true);
         if ($testDecode === null && json_last_error() !== JSON_ERROR_NONE) {
             // Invalid JSON - log error but don't fail submission (user might not have drawn a polygon)
             error_log("❌ Invalid drawn_polygon_coordinates JSON - Error: " . json_last_error_msg());
             error_log("Raw value: " . substr($drawn_polygon_coordinates, 0, 500));
             // Set to empty string so it doesn't cause issues
             $drawn_polygon_coordinates = '';
         } else if (!is_array($testDecode) || count($testDecode) < 3) {
             // Valid JSON but not a valid polygon (needs at least 3 points)
             error_log("❌ Invalid polygon coordinates (not an array or < 3 points)");
             error_log("Type: " . gettype($testDecode) . ", Count: " . (is_array($testDecode) ? count($testDecode) : 'N/A'));
             $drawn_polygon_coordinates = '';
         } else {
             // Valid - ensure it's properly formatted JSON string
             $drawn_polygon_coordinates = json_encode($testDecode);
             $pointCount = count($testDecode);
             error_log("✅✅✅ VALID polygon coordinates received!");
             error_log("   Points: " . $pointCount);
             error_log("   First point: [" . $testDecode[0][0] . ", " . $testDecode[0][1] . "]");
             error_log("   Last point: [" . $testDecode[$pointCount-1][0] . ", " . $testDecode[$pointCount-1][1] . "]");
             error_log("   JSON length: " . strlen($drawn_polygon_coordinates) . " characters");
             error_log("   ⭐ THIS POLYGON WILL BE SAVED TO DATABASE");
             error_log("   ⭐ THIS POLYGON WILL APPEAR IN map_view.php AFTER ADMIN APPROVAL");
         }
     } else {
         // Log warning if coordinates are expected but missing
         error_log("⚠️ WARNING: drawn_polygon_coordinates is EMPTY");
         error_log("   This might mean:");
         error_log("   1. User didn't draw a polygon (optional feature)");
         error_log("   2. Coordinates weren't saved to hidden field 'drawn-polygon-coordinates'");
         error_log("   3. Form submission didn't include the field");
         error_log("   ⚠️ Registration will be saved WITHOUT polygon coordinates");
     }
     error_log("=== END POLYGON COORDINATES VALIDATION ===");
     
     // Boundary fields
     $north_boundary = trim($_POST['north_boundary'] ?? '');
     $east_boundary = trim($_POST['east_boundary'] ?? '');
     $south_boundary = trim($_POST['south_boundary'] ?? '');
     $west_boundary = trim($_POST['west_boundary'] ?? '');
     
     // Combine boundaries into a single string
     $boundaries = '';
     if (!empty($north_boundary) || !empty($east_boundary) || !empty($south_boundary) || !empty($west_boundary)) {
         $boundary_parts = [];
         if (!empty($north_boundary)) $boundary_parts[] = "North: " . $north_boundary;
         if (!empty($east_boundary)) $boundary_parts[] = "East: " . $east_boundary;
         if (!empty($south_boundary)) $boundary_parts[] = "South: " . $south_boundary;
         if (!empty($west_boundary)) $boundary_parts[] = "West: " . $west_boundary;
         $boundaries = implode('; ', $boundary_parts);
     }
     
     // Debug: Log what coordinates were received
     error_log("Received coordinates - Latitude: " . var_export($latitude, true) . ", Longitude: " . var_export($longitude, true));
     error_log("POST data for coordinates: " . var_export($_POST, true));
     
     // If coordinates are empty, try to generate from barangay
     if (empty($latitude) || empty($longitude)) {
         // Simple coordinate generation based on barangay
         $barangay_coordinates = [
             '0001' => [10.5379, 122.8353], // POBLACION
             '0002' => [10.5427, 122.8434], // ABUANAN
             '0003' => [10.5500, 122.8500], // ALIANZA
             '0004' => [10.5350, 122.8350], // ATIPULUAN
             '0005' => [10.5450, 122.8450], // BACONG-MONTILLA
             '0006' => [10.5400, 122.8400], // BAGROY
             '0007' => [10.5550, 122.8550], // BALINGASAG
             '0008' => [10.5300, 122.8300], // BINUBUHAN
             '0009' => [10.5500, 122.8500], // BUSAY
             '0010' => [10.5450, 122.8450], // CALUMANGAN
             '0011' => [10.5400, 122.8400], // CARIDAD
             '0012' => [10.5500, 122.8500], // DULAO
             '0013' => [10.5300, 122.8300], // ILIJAN
             '0014' => [10.5550, 122.8550], // LAG-ASAN
             '0015' => [10.5400, 122.8400], // MA-AO BO
             '0016' => [10.5350, 122.8350], // DON JORGE L. ARANETA
             '0017' => [10.4637, 122.9111], // MAILUM
             '0018' => [10.5500, 122.8500], // MALINGIN
             '0019' => [10.4654, 122.9017], // NAPOLES
             '0020' => [10.5450, 122.8450], // PACOL
             '0021' => [10.5400, 122.8400], // SAGASA
             '0022' => [10.5301, 122.8596], // SAMPNIT
             '0023' => [10.5350, 122.8350], // TABUNAN
             '0024' => [10.5500, 122.8500]  // TALOC
         ];
         
         if (isset($barangay_coordinates[$barangay])) {
             $latitude = $barangay_coordinates[$barangay][0];
             $longitude = $barangay_coordinates[$barangay][1];
             error_log("Generated coordinates from barangay $barangay: $latitude, $longitude");
         } else {
             // Default to Bago City center
             $latitude = 10.5379;
             $longitude = 122.8353;
             error_log("Using default Bago City coordinates: $latitude, $longitude");
         }
     }
    
    // Validation removed - form will accept all inputs
    
    // Initialize additional properties array
    $additional_properties = [];
    
    // Check for duplicate submissions - PREVENT DUPLICATE DATA
    if (!$correction_id && !$edit_id) {
        // Check if this exact registration already exists (same PIN)
        $check_pin = $pdo->prepare("SELECT id FROM pending_registrations WHERE pin = ? AND status != 'declined'");
        $check_pin->execute([$pin]);
        if ($check_pin->fetchColumn()) {
            $errors[] = "A registration with this PIN ($pin) already exists in pending registrations. Please use a different PIN or contact the administrator.";
        }
        
        // Also check in approved properties
        $check_property = $pdo->prepare("SELECT Property_Identification_No FROM property WHERE Property_Identification_No = ?");
        $check_property->execute([$pin]);
        if ($check_property->fetchColumn()) {
            $errors[] = "A property with this PIN ($pin) is already registered in the system. Please use a different PIN.";
        }
        
        // Check for duplicate owner + property combination within last 5 minutes (prevent double-click/refresh)
        $check_recent = $pdo->prepare("
            SELECT id FROM pending_registrations 
            WHERE fname = ? AND lname = ? AND email = ? 
            AND pin = ? AND area = ? 
            AND submitted_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
            AND status != 'declined'
        ");
        $check_recent->execute([$fname, $lname, $email, $pin, $area]);
        if ($check_recent->fetchColumn()) {
            $errors[] = "This registration was already submitted recently. Please check your pending registrations or wait a few minutes before resubmitting.";
        }
    }
    
         // Handle co-owners
     $co_owners = $_POST['co_owners'] ?? [];
     $co_owners_json = json_encode($co_owners);
     
     // Handle additional properties
     $additional_properties = [];
     
     // Collect additional properties data
     $property_count = 0;
     foreach ($_POST as $key => $value) {
         if (strpos($key, 'additional_pin_') === 0) {
             $property_count++;
             $property_index = str_replace('additional_pin_', '', $key);
             
             if (!empty($value)) {
                 // Handle additional co-owners for this property
                 $additional_co_owners = [];
                 foreach ($_POST as $co_key => $co_value) {
                     if (strpos($co_key, "additional_co_owners_{$property_index}[") === 0) {
                         // Parse the co-owner data
                         preg_match('/additional_co_owners_' . $property_index . '\[(\d+)\]\[(\w+)\]/', $co_key, $matches);
                         if (count($matches) === 3) {
                             $co_owner_index = $matches[1];
                             $co_owner_field = $matches[2];
                             $additional_co_owners[$co_owner_index][$co_owner_field] = trim($co_value);
                         }
                     }
                 }
                 
                 $additional_properties[$property_index] = [
                     'district' => trim($_POST["additional_district_{$property_index}"] ?? ''),
                     'barangay' => getBarangayCodeFromName(trim($_POST["additional_barangay_{$property_index}"] ?? '')),
                     'pin' => trim($_POST["additional_pin_{$property_index}"] ?? ''),
                     'tct_cloa_no' => trim($_POST["additional_tct_cloa_no_{$property_index}"] ?? ''),
                     'lot_no' => trim($_POST["additional_lot_no_{$property_index}"] ?? ''),
                     'block_no' => trim($_POST["additional_block_no_{$property_index}"] ?? ''),
                     'date' => trim($_POST["additional_date_{$property_index}"] ?? ''),
                     'city_province' => trim($_POST["additional_city_province_{$property_index}"] ?? ''),
                     'classification' => trim($_POST["additional_classification_{$property_index}"] ?? ''),
                     'area' => floatval($_POST["additional_area_{$property_index}"] ?? 0),
                     'unit_value' => floatval($_POST["additional_unit_value_{$property_index}"] ?? 0),
                     'actual_use' => trim($_POST["additional_actual_use_{$property_index}"] ?? ''),
                     'co_owners' => $additional_co_owners
                 ];
             }
         }
     }
     
     $additional_properties_json = json_encode($additional_properties);
    
    // Validate polygon coordinates for duplicates (if provided)
    if (empty($errors) && !empty($drawn_polygon_coordinates)) {
        // Ensure function is available
        if (!function_exists('validatePolygonCoordinates')) {
            // Try to include the file again if function doesn't exist
            $validate_file = __DIR__ . '/validate_coordinates.php';
            if (file_exists($validate_file)) {
                require_once $validate_file;
            } else {
                // Try relative path
                require_once 'validate_coordinates.php';
            }
        }
        
        if (function_exists('validatePolygonCoordinates')) {
            $polygonValidation = validatePolygonCoordinates($drawn_polygon_coordinates, $edit_id ?: $correction_id);
            
            if ($polygonValidation['exists']) {
                $errors[] = $polygonValidation['message'];
            }
        } else {
            // If function still doesn't exist, log error but don't block submission
            error_log("Warning: validatePolygonCoordinates function not found. Polygon validation skipped.");
        }
    }
    
    if (empty($errors)) {
        try {
            if ($correction_id || $edit_id) {
                // Update existing registration for correction or edit
                $update_id = $correction_id ?: $edit_id;
                $stmt = $pdo->prepare("UPDATE pending_registrations SET 
                    fname = ?, mname = ?, lname = ?, email = ?, address = ?, 
                    pin = ?, lot_no = ?, block_no = ?, tct_cloa_no = ?, kind_of_property = ?, classification = ?,
                    district = ?, barangay = ?, area = ?, actual_use = ?, boundaries = ?, latitude = ?, longitude = ?, 
                    co_owners = ?, additional_properties = ?, region = ?, province = ?, city = ?, 
                    street_address = ?, region_text = ?, province_text = ?, city_text = ?, barangay_text = ?,
                    property_barangay = ?, property_barangay_text = ?, unit_value = ?, total_land_value = ?,
                    general_discretion = ?, structure_type = ?, building_permit_number = ?,
                    condominium_certificate = ?, certificate_completion_issued = ?, date_constructed_completed = ?,
                    date_occupied = ?, building_age = ?, number_of_storeys = ?, area_1st_floor = ?,
                    area_2nd_floor = ?, area_3rd_floor = ?, area_4th_floor = ?, total_area = ?,
                    structural_materials = ?, property_images = ?, id_image = ?, owner_id_image = ?, drawn_polygon_coordinates = ?, survey_boundaries_data = ?, status = 'pending', admin_remarks = NULL, processed_at = NULL, processed_by = NULL
                    WHERE id = ?");
                
                $stmt->execute([
                    $fname, $mname, $lname, $email, $address,
                    $pin, $lot_no, $tct_cloa_no, $kind_of_property, $classification,
                    $_POST['district'] ?? '', $barangay, $area, $actual_use, $boundaries, $latitude, $longitude, $co_owners_json, $additional_properties_json,
                    $region, $province, $city, $street_address, $region_text, $province_text, $city_text, $barangay_text,
                    $property_barangay, $property_barangay_text, $unit_value, $total_building_value,
                    $general_discretion, $structure_type, $building_permit_number,
                    $condominium_certificate, $certificate_completion_issued, $date_constructed_completed,
                    $date_occupied, $building_age, $number_of_storeys, $area_1st_floor,
                    $area_2nd_floor, $area_3rd_floor, $area_4th_floor, $total_area,
                    $structural_materials, $uploaded_images_json, $uploaded_id_image, $uploaded_owner_id_image, $drawn_polygon_coordinates, $survey_boundaries_data, $update_id
                ]);
                
                $success = true;
                $registration_id = $update_id;
                
                // Redirect to prevent form resubmission on page refresh
                $_SESSION['registration_success'] = true;
                $_SESSION['registration_id'] = $registration_id;
                $_SESSION['registration_data'] = [
                    'pin' => $pin,
                    'fname' => $fname,
                    'mname' => $mname,
                    'lname' => $lname,
                    'property_barangay_text' => $property_barangay_text,
                    'property_barangay' => $property_barangay,
                    'area' => $area
                ];
                header("Location: building_registration.php?success=1");
                exit();
                
            } else {
                // Insert new registration
                // Track which owner account submitted this registration (if logged in)
                $submitted_by_owner_id = isset($_SESSION['owner_id']) ? $_SESSION['owner_id'] : null;
                
                $stmt = $pdo->prepare("INSERT INTO pending_registrations (
                    fname, mname, lname, email, address,
                    pin, lot_no, block_no, tct_cloa_no, kind_of_property, classification,
                    district, barangay, area, actual_use, boundaries, latitude, longitude, co_owners, additional_properties,
                    region, province, city, street_address, region_text, province_text, city_text, barangay_text,
                    property_barangay, property_barangay_text, unit_value, total_land_value,
                    general_discretion, structure_type, building_permit_number,
                    condominium_certificate, certificate_completion_issued, date_constructed_completed,
                    date_occupied, building_age, number_of_storeys, area_1st_floor,
                    area_2nd_floor, area_3rd_floor, area_4th_floor, total_area,
                    structural_materials, submitted_by_owner_id, property_images, id_image, owner_id_image, drawn_polygon_coordinates, survey_boundaries_data
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                $stmt->execute([
                    $fname, $mname, $lname, $email, $address,
                    $pin, $lot_no, $block_no, $tct_cloa_no, $kind_of_property, $classification,
                    $_POST['district'] ?? '', $barangay, $area, $actual_use, $boundaries, $latitude, $longitude, $co_owners_json, $additional_properties_json,
                    $region, $province, $city, $street_address, $region_text, $province_text, $city_text, $barangay_text,
                    $property_barangay, $property_barangay_text, $unit_value, $total_building_value,
                    $general_discretion, $structure_type, $building_permit_number,
                    $condominium_certificate, $certificate_completion_issued, $date_constructed_completed,
                    $date_occupied, $building_age, $number_of_storeys, $area_1st_floor,
                    $area_2nd_floor, $area_3rd_floor, $area_4th_floor, $total_area,
                    $structural_materials, $submitted_by_owner_id, $uploaded_images_json, $uploaded_id_image, $uploaded_owner_id_image, $drawn_polygon_coordinates, $survey_boundaries_data
                ]);
                
                $success = true;
                $registration_id = $pdo->lastInsertId();
                
                // Redirect to prevent form resubmission on page refresh
                $_SESSION['registration_success'] = true;
                $_SESSION['registration_id'] = $registration_id;
                $_SESSION['registration_data'] = [
                    'pin' => $pin,
                    'fname' => $fname,
                    'mname' => $mname,
                    'lname' => $lname,
                    'property_barangay_text' => $property_barangay_text,
                    'property_barangay' => $property_barangay,
                    'area' => $area
                ];
                header("Location: building_registration.php?success=1");
                exit();
            }
            
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

// Check if we were redirected after successful submission
if (isset($_GET['success']) && $_GET['success'] == '1' && isset($_SESSION['registration_success'])) {
    $success = true;
    $registration_id = $_SESSION['registration_id'] ?? null;
    
    // Restore registration data from session for display
    if (isset($_SESSION['registration_data'])) {
        $pin = $_SESSION['registration_data']['pin'] ?? '';
        $fname = $_SESSION['registration_data']['fname'] ?? '';
        $mname = $_SESSION['registration_data']['mname'] ?? '';
        $lname = $_SESSION['registration_data']['lname'] ?? '';
        $property_barangay_text = $_SESSION['registration_data']['property_barangay_text'] ?? '';
        $property_barangay = $_SESSION['registration_data']['property_barangay'] ?? '';
        $area = $_SESSION['registration_data']['area'] ?? '';
    }
    
    // Clear the session variables to prevent showing success message again
    unset($_SESSION['registration_success']);
    unset($_SESSION['registration_id']);
    unset($_SESSION['registration_data']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Suppress browser tracking prevention warnings - MUST be first script -->
    <script>
        // Suppress browser tracking prevention warnings (harmless browser security messages)
        // This must run before any other scripts to catch all warnings
        (function() {
            // Store original console methods
            const originalWarn = console.warn;
            const originalError = console.error;
            const originalLog = console.log;
            
            // Override console.warn
            console.warn = function(...args) {
                const message = args[0];
                if (message && (typeof message === 'string' || message.toString)) {
                    const msgStr = message.toString();
                    if (msgStr.includes('Tracking Prevention') || 
                        msgStr.includes('tracking prevention') ||
                        msgStr.includes('TRACKING PREVENTION')) {
                        return; // Suppress tracking prevention warnings
                    }
                }
                originalWarn.apply(console, args);
            };
            
            // Override console.error
            console.error = function(...args) {
                const message = args[0];
                if (message && (typeof message === 'string' || message.toString)) {
                    const msgStr = message.toString();
                    if (msgStr.includes('Tracking Prevention') || 
                        msgStr.includes('tracking prevention') ||
                        msgStr.includes('TRACKING PREVENTION')) {
                        return; // Suppress tracking prevention errors
                    }
                }
                originalError.apply(console, args);
            };
            
            // Also try to intercept via console.log (some browsers log warnings here)
            console.log = function(...args) {
                const message = args[0];
                if (message && (typeof message === 'string' || message.toString)) {
                    const msgStr = message.toString();
                    if (msgStr.includes('Tracking Prevention') || 
                        msgStr.includes('tracking prevention') ||
                        msgStr.includes('TRACKING PREVENTION')) {
                        return; // Suppress tracking prevention logs
                    }
                }
                originalLog.apply(console, args);
            };
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Real Property Field Appraisal & Assessment Sheet - Land (v<?php echo time(); ?>)</title>
    <!-- AdminLTE 3 CSS (includes Bootstrap 4) -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
     <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            margin: 0;
            padding: 0;
            color: #333;
            line-height: 1.6;
        }
        
        .form-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
        }
        
        .form-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .form-header {
            padding: 30px;
            text-align: center;
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            border-bottom: 1px solid #dee2e6;
        }
        
        .form-header h1 {
            margin: 0 0 10px 0;
            font-size: 28px;
            font-weight: 600;
            color: white;
        }
        
        .form-header p {
            margin: 0;
            color: rgba(255, 255, 255, 0.9);
            font-size: 16px;
        }
        
        .form-body {
            padding: 30px;
        }
        
        .form-section {
            margin: 40px 0;
            padding: 40px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid #f1f3f4;
            transition: all 0.3s ease;
        }
        
        .subsection {
            margin: 30px 0;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #007bff;
        }
        
        .subsection-title {
            color: #495057;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #dee2e6;
        }
        
        .selected-action-display {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            border-radius: 6px;
            padding: 10px 15px;
            margin: 15px 0;
            display: inline-block;
        }
        
        .action-label {
            font-weight: 600;
            color: #1976d2;
        }
        
        .action-value {
            font-weight: 700;
            color: #0d47a1;
            margin-left: 8px;
        }
        
        #propertyInfoDisplay .alert {
            border-left: 4px solid #17a2b8;
        }
        
        #propertyInfoDisplay p {
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        #propertyInfoDisplay strong {
            color: #495057;
            font-weight: 600;
        }
        
        .form-section:hover {
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
            transform: translateY(-2px);
        }
        
        .section-title {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
            margin: 0 0 30px 0;
            padding-bottom: 15px;
            border-bottom: 3px solid #007bff;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .section-title i {
            color: #007bff;
            font-size: 22px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
            align-items: start;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            position: relative;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group.half-width {
            grid-column: span 1;
        }
        
        .form-group.third-width {
            grid-column: span 1;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #007bff;
            font-size: 14px;
        }
        
        .form-label.required::after {
            content: " *";
            color: #e74c3c;
            font-weight: bold;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 400;
            transition: border-color 0.2s ease;
            background: white;
            color: #333;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
        }
        
        .form-control:hover {
            border-color: #adb5bd;
        }
        
        .form-control:disabled {
            background: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }
        
        .form-control::placeholder {
            color: #666666 !important;
            font-weight: 400 !important;
            opacity: 1 !important;
        }
        
        /* Specific styling for select dropdowns */
        select.form-control {
            cursor: pointer;
            background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px 12px;
            padding-right: 40px;
            padding-top: 14px;
            padding-bottom: 14px;
            line-height: 1.5;
            height: auto;
            min-height: 48px;
            display: flex;
            align-items: center;
            vertical-align: middle;
        }
        
        select.form-control option {
            padding: 8px 12px;
            font-size: 16px;
            font-weight: 400 !important;
            color: #000000 !important;
            background: white !important;
        }
        
        .input-group {
            position: relative;
            display: flex;
            align-items: center;
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .input-group:hover {
            border-color: #007bff;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .input-group:focus-within {
            border-color: #007bff;
            box-shadow: 0 0 0 4px rgba(0, 123, 255, 0.1), 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .input-icon {
            position: absolute;
            left: 16px;
            color: #007bff;
            z-index: 2;
            font-size: 16px;
            transition: color 0.3s ease;
        }
        
        .input-group:focus-within .input-icon {
            color: #0056b3;
        }
        
        .input-group .form-control {
            padding-left: 50px;
            padding-top: 14px;
            padding-bottom: 14px;
            border: none;
            box-shadow: none;
            background: white !important;
            color: #000000 !important;
            font-weight: 400 !important;
            opacity: 1 !important;
            text-shadow: none !important;
            line-height: 1.5;
            height: auto;
            min-height: 48px;
            display: flex;
            align-items: center;
            vertical-align: middle;
        }
        
        .input-group .form-control:focus {
            transform: none;
            box-shadow: none;
        }
        
        .input-group select.form-control {
            background: white !important;
            color: #000000 !important;
            font-weight: 400 !important;
        }
        
        .input-group select.form-control option {
            background: white !important;
            color: #000000 !important;
            font-weight: 400 !important;
        }
        
        .form-text {
            font-size: 12px;
            color: #6c757d;
            margin-top: 5px;
            font-style: italic;
        }
        
        /* Force text visibility - override any external styles */
        input[type="text"], input[type="email"], select, textarea {
            color: #000000 !important;
            font-weight: 400 !important;
            opacity: 1 !important;
            text-shadow: none !important;
        }
        
        input[type="text"]::placeholder, input[type="email"]::placeholder, textarea::placeholder {
            color: #666666 !important;
            font-weight: 400 !important;
            opacity: 1 !important;
        }
        
        select option {
            color: #000000 !important;
            font-weight: 400 !important;
            background: white !important;
        }
        
        /* Additional text visibility rules */
        .form-control, select, input, textarea {
            color: #000000 !important;
            font-weight: 400 !important;
        }
        
        .form-control::placeholder, select::placeholder, input::placeholder, textarea::placeholder {
            color: #666666 !important;
            font-weight: 400 !important;
        }
        
        /* Force dropdown text visibility */
        select, select.form-control {
            color: #333333 !important;
            font-weight: 400 !important;
        }
        
        select option {
            color: #333333 !important;
            font-weight: 400 !important;
        }
        
        /* Specific override for dropdown selected text */
        select option:checked, select option[selected] {
            color: #333333 !important;
            font-weight: 400 !important;
        }
        
        /* Fix disabled select text visibility */
        select:disabled, select.form-control:disabled {
            color: #333333 !important;
            font-weight: 400 !important;
            opacity: 1 !important;
            -webkit-text-fill-color: #333333 !important;
            -webkit-opacity: 1 !important;
        }
        
        /* Force disabled select text color */
        select[disabled] {
            color: #333333 !important;
            font-weight: 400 !important;
        }
        
        /* Override browser default disabled styling */
        select:disabled option {
            color: #333333 !important;
            font-weight: 400 !important;
        }
        
        /* More aggressive overrides for disabled elements */
        select[disabled] * {
            color: #333333 !important;
            font-weight: 400 !important;
        }
        
        /* Webkit specific overrides */
        select[disabled]::-webkit-select {
            color: #333333 !important;
            font-weight: 400 !important;
        }
        
        /* Firefox specific overrides */
        select[disabled]::-moz-select {
            color: #333333 !important;
            font-weight: 400 !important;
        }
        
        /* Additional browser-specific overrides */
        select[disabled] {
            -webkit-text-fill-color: #333333 !important;
            -moz-text-fill-color: #333333 !important;
        }
        
        /* Fix select text alignment and clipping */
        select {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            background-clip: padding-box;
            box-sizing: border-box;
        }
        
        /* Ensure proper text alignment in select elements */
        select.form-control, select {
            text-indent: 0;
            text-overflow: '';
            white-space: nowrap;
            overflow: hidden;
            text-align: left;
        }
        
        /* Cross-browser select styling fixes */
        select::-ms-expand {
            display: none;
        }
        
        select::-webkit-select {
            -webkit-appearance: none;
        }
        
        /* Fix for Firefox */
        select::-moz-focus-inner {
            border: 0;
        }
        
        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #0056b3 0%, #004085 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
        }
        
        .btn-secondary:hover {
            background: linear-gradient(135deg, #5a6268 0%, #495057 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }
        
        .btn-success:hover {
            background: linear-gradient(135deg, #20c997 0%, #17a2b8 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .form-section {
                padding: 25px;
                margin: 25px 0;
            }
            
            .section-title {
                font-size: 20px;
            }
            
            .form-control {
                padding: 12px 14px;
            }
            
            .input-group .form-control {
                padding-left: 45px;
            }
            
            .input-icon {
                left: 14px;
                font-size: 14px;
            }
        }
        
        .land-sketch {
            border: 2px dashed #dee2e6;
            height: 250px;
            margin: 20px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            border-radius: 8px;
            color: #6c757d;
            font-style: italic;
        }
        
        .land-appraisal-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin: 20px 0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .land-appraisal-table th,
        .land-appraisal-table td {
            border: 1px solid #dee2e6;
            padding: 15px 12px;
            text-align: center;
            font-size: 14px;
            vertical-align: middle;
        }
        
        .land-appraisal-table th {
            background: #f8f9fa;
            color: #333;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 12px;
            border: 1px solid #dee2e6;
        }
        
        .land-appraisal-table tr:nth-child(even) {
            background: #f8f9fa;
        }
        
        .land-appraisal-table tr:hover {
            background: #e9ecef;
            transition: background 0.2s ease;
        }
        
        .totals-row {
            font-weight: 700;
            background: #f8f9fa;
            color: #333;
            border: 1px solid #dee2e6;
        }
        
        .btn-submit {
            background: #007bff;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            margin-top: 30px;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .btn-submit:hover {
            background: #0056b3;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .btn-submit:active {
            transform: translateY(0);
        }
        
        .alert {
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            font-size: 14px;
            border: none;
            position: relative;
            overflow: hidden;
        }
        
        .alert::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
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
        
        .required::after {
            content: " *";
            color: #dc3545;
            font-weight: 700;
        }
        
        /* Loading state for PIN field */
        .form-control.is-loading {
            background: #f8f9fa;
            border-color: #ffc107;
            color: #6c757d;
            font-style: italic;
        }

        .form-text {
            font-size: 12px;
            color: #6c757d;
            margin-top: 8px;
            font-style: italic;
        }
        
        /* Additional Properties Styling */
        .additional-property {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin: 15px 0;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }
        
        .additional-property:hover {
            border-color: #007bff;
            box-shadow: 0 2px 10px rgba(0, 123, 255, 0.1);
        }
        
        .property-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .property-header h5 {
            margin: 0;
            color: #495057;
            font-weight: 600;
        }
        
        .remove-property-btn {
            background: #dc3545;
            border: none;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            transition: all 0.3s ease;
        }
        
        .remove-property-btn:hover {
            background: #c82333;
            transform: translateY(-1px);
        }
        
        #add-property-btn {
            background: #28a745;
            border: none;
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            z-index: 10;
            pointer-events: auto;
        }
        
        #add-property-btn:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }
        
        #show-map-for-barangay-button {
            cursor: pointer !important;
            pointer-events: auto !important;
            position: relative;
            z-index: 10;
            transition: all 0.3s ease;
        }
        
        #show-map-for-barangay-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(23, 162, 184, 0.3);
        }

         
         /* Co-owner styling */
                 .co-owner-entry {
            border: 1px solid #dee2e6;
            padding: 25px;
            margin: 20px 0;
            border-radius: 8px;
            background: #f8f9fa;
            position: relative;
            overflow: hidden;
        }
         
                 .co-owner-entry::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: #007bff;
        }
         
         .btn-sm {
             padding: 8px 16px;
             font-size: 12px;
             margin: 8px 0;
            border-radius: 6px;
             font-weight: 600;
             text-transform: uppercase;
             letter-spacing: 0.5px;
            transition: all 0.2s ease;
             border: none;
         }
         
         .btn-success {
            background: #28a745;
             color: white;
            box-shadow: 0 2px 4px rgba(40, 167, 69, 0.2);
         }
         
         .btn-success:hover {
            background: #218838;
             transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
         }
         
         .btn-info {
            background: #17a2b8;
             color: white;
            box-shadow: 0 2px 4px rgba(23, 162, 184, 0.2);
         }
         
         .btn-info:hover {
            background: #138496;
             transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(23, 162, 184, 0.3);
         }
         
         .btn-danger {
            background: #dc3545;
             color: white;
            box-shadow: 0 2px 4px rgba(220, 53, 69, 0.2);
         }
         
         .btn-danger:hover {
            background: #c82333;
             transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
         }
         
         .btn-primary {
            background: #007bff;
             color: white;
            box-shadow: 0 2px 4px rgba(0, 123, 255, 0.2);
         }
         
         .btn-primary:hover {
            background: #0056b3;
             transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 123, 255, 0.3);
         }
         
         .btn-secondary {
            background: #6c757d;
             color: white;
            box-shadow: 0 2px 4px rgba(108, 117, 125, 0.2);
         }
         
         .btn-secondary:hover {
            background: #5a6268;
             transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(108, 117, 125, 0.3);
         }
         
         .form-footer {
             display: flex;
             justify-content: space-between;
             align-items: center;
             gap: 15px;
             margin-top: 30px;
             padding: 20px 0;
         }
         
         .form-footer .btn {
             flex: 1;
             max-width: 200px;
         }
         
         /* Map and Coordinates styling */
         .coordinates-display {
             display: flex;
             gap: 10px;
             margin-bottom: 5px;
            flex-wrap: wrap;
         }
         
         .coordinates-display input {
             flex: 1;
         }
         
         #property-map {
             position: relative;
             background: #f8f9fa;
             display: flex;
             align-items: center;
             justify-content: center;
             color: #6c757d;
             font-style: italic;
         }
         
         #property-map::before {
             content: "Loading map...";
         }
         
         #property-map.loaded::before {
             display: none;
         }
        
        /* 3D Map Effects */
        .map-3d {
            transform: perspective(1000px) rotateX(15deg);
            transition: transform 0.5s ease;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        
        
        /* Enhanced map container */
        #map {
            transition: all 0.5s ease;
            border-radius: 10px;
            overflow: hidden;
        }
        
        
        /* Property view map 3D effects */
        #property-view-map {
            transition: all 0.5s ease;
            border-radius: 10px;
            overflow: hidden;
        }
        
        #property-view-map.map-3d {
            transform: perspective(1000px) rotateX(15deg);
            transition: transform 0.5s ease;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        
         
         .map-marker {
             position: absolute;
             width: 20px;
             height: 20px;
             background: #dc3545;
             border: 2px solid white;
             border-radius: 50%;
             transform: translate(-50%, -50%);
             cursor: pointer;
             z-index: 1000;
         }
         
         .map-marker::after {
             content: '';
             position: absolute;
             bottom: -8px;
             left: 50%;
             transform: translateX(-50%);
             width: 0;
             height: 0;
             border-left: 6px solid transparent;
             border-right: 6px solid transparent;
             border-top: 8px solid #dc3545;
         }
         
         /* Success page styling */
         .badge {
             display: inline-block;
             padding: 8px 16px;
             font-size: 12px;
             font-weight: 700;
             line-height: 1;
             text-align: center;
             white-space: nowrap;
             vertical-align: baseline;
            border-radius: 6px;
             text-transform: uppercase;
             letter-spacing: 0.5px;
             box-shadow: 0 2px 4px rgba(0,0,0,0.1);
         }
         
         .bg-warning {
            background: #ffc107 !important;
             color: #000 !important;
            box-shadow: 0 2px 4px rgba(255, 193, 7, 0.2);
         }
         
         .card {
             position: relative;
             display: flex;
             flex-direction: column;
             min-width: 0;
             word-wrap: break-word;
             background: white;
             background-clip: border-box;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
             overflow: hidden;
             margin: 20px 0;
         }
         
                 .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: #007bff;
        }
         
                 .card-header {
            padding: 20px 25px;
            margin-bottom: 0;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            font-weight: 600;
            color: #333;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
         
         .card-body {
             flex: 1 1 auto;
             padding: 25px;
         }
         
         .list-unstyled {
             list-style: none;
             padding-left: 0;
         }
         
         .list-unstyled li {
             margin-bottom: 15px;
             padding: 12px 0;
            border-bottom: 1px solid #dee2e6;
             display: flex;
             justify-content: space-between;
             align-items: center;
         }
         
         .list-unstyled li:last-child {
             border-bottom: none;
         }
         
         .list-unstyled li strong {
            color: #333;
             font-weight: 600;
             text-transform: uppercase;
             letter-spacing: 0.5px;
         }
         
         .row {
             display: flex;
             flex-wrap: wrap;
             margin-right: -15px;
             margin-left: -15px;
         }
         
         .col-md-6 {
             flex: 0 0 50%;
             max-width: 50%;
             padding-right: 15px;
             padding-left: 15px;
         }
         
         @media (max-width: 768px) {
             .col-md-6 {
                 flex: 0 0 100%;
                 max-width: 100%;
             }
             
             .form-row {
                 flex-direction: column;
             }
             
             .form-container {
                 margin: 15px;
                 padding: 20px;
             }
         }
         
         /* Property marker styling */
                 .property-marker {
            background: #dc3545;
            border: 3px solid white;
            border-radius: 50%;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
            animation: pulse 2s infinite;
        }
         
         @keyframes pulse {
             0% { transform: scale(1); }
             50% { transform: scale(1.1); }
             100% { transform: scale(1); }
         }


         /* Enhanced input styling for better UX */
         .form-control:focus {
             border-color: #007bff;
             box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
         }
         
         /* Image Upload Styles */
         .upload-sections-grid {
             display: grid;
             grid-template-columns: 1fr 1fr;
             gap: 30px;
         }
         
         @media (max-width: 768px) {
             .upload-sections-grid {
                 grid-template-columns: 1fr;
                 gap: 20px;
             }
         }
         
         .add-more-container {
             display: block !important;
             visibility: visible !important;
             width: 100%;
             padding: 10px;
         }
         
         .add-more-container button {
             display: inline-block !important;
             visibility: visible !important;
             opacity: 1 !important;
         }
         
         .image-upload-container {
             border: 2px dashed #dee2e6;
             border-radius: 8px;
             padding: 20px;
             text-align: center;
             background: #f8f9fa;
             transition: border-color 0.3s ease;
             min-height: 150px;
             display: block;
             position: relative;
         }
         
         .image-upload-container:hover {
             border-color: #007bff;
         }
         
         .image-preview-container {
             margin-top: 15px;
         }
         
         .image-preview-grid {
             display: grid;
             grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
             gap: 15px;
         }
         
         .image-preview-item {
             position: relative;
             border: 1px solid #dee2e6;
             border-radius: 8px;
             overflow: hidden;
             background: white;
         }
         
         .image-preview-item img {
             width: 100%;
             height: auto;
             max-height: 300px;
             object-fit: contain;
             display: block;
         }
         
         /* Special styling for owner ID preview to show full card */
         #owner-id-preview-grid .image-preview-item img {
             width: 100%;
             height: auto;
             max-height: 400px;
             object-fit: contain;
             display: block;
         }
         
         .remove-btn {
             position: absolute;
             top: 5px;
             right: 5px;
             background: #dc3545;
             color: white;
             border: none;
             border-radius: 50%;
             width: 25px;
             height: 25px;
             cursor: pointer;
             display: flex;
             align-items: center;
             justify-content: center;
             font-size: 12px;
         }
         
         .remove-btn:hover {
             background: #c82333;
         }
         
        .id-preview-container {
            text-align: center;
        }
        
        .id-preview-box {
            border: 2px solid #007bff;
        }
        
        .upload-area {
            border: 2px dashed #007bff;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }
        
        .upload-area:hover {
            border-color: #0056b3;
            background: #e3f2fd;
        }
        
        .upload-area i {
            font-size: 2rem;
            color: #007bff;
            margin-bottom: 10px;
        }
        
        .upload-area p {
            margin: 10px 0;
            font-weight: 500;
            color: #333;
        }
        
        .upload-area small {
            color: #666;
        }
        
        .file-info {
            font-size: 0.8rem;
            color: #666;
            margin-top: 5px;
            text-align: center;
        }
         
         /* Structural Material Checklist Styles */
         .material-checklist {
             display: grid;
             grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
             gap: 10px;
             margin-top: 15px;
         }
         
         .material-checklist .form-check {
             background: #f8f9fa;
             padding: 10px;
             border-radius: 5px;
             border: 1px solid #dee2e6;
         }
         
         .material-checklist .form-check:hover {
             background: #e9ecef;
         }
         
         .material-checklist .form-check-input {
             margin-top: 0.3em;
         }
         
         .material-checklist .form-check-label {
             font-weight: 500;
             margin-left: 8px;
         }
         

    </style>
</head>
<body>
    <div class="form-container">
            <div class="form-card">
        <div class="form-header">
                    <h1><i class="fas fa-building"></i> Building Registration</h1>
                    <p>Complete the form below to register a new building property</p>
        </div>
                
                <div class="form-body">
                    <!-- Success/Error Messages -->
                    <?php if (isset($success) && $success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-left: 5px solid #28a745; background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-check-circle fa-2x text-success me-3"></i>
                                <div>
                                    <h5 class="alert-heading mb-1">
                                        <i class="fas fa-paper-plane"></i> Registration Submitted Successfully!
                                    </h5>
                                    <p class="mb-2">Your building registration has been submitted and is now pending for admin approval.</p>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <small class="text-muted">
                                                <i class="fas fa-clock"></i> Submitted: <?php echo date('M d, Y H:i'); ?>
                                            </small>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted">
                                                <i class="fas fa-info-circle"></i> Registration ID: #<?php echo isset($registration_id) ? $registration_id : 'N/A'; ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        
                        <!-- Additional Success Actions -->
                        <div class="alert alert-info" style="margin-top: 15px;">
                            <h6><i class="fas fa-lightbulb"></i> What's Next?</h6>
                            <ul class="mb-0">
                                <li>Your registration will be reviewed by our admin team</li>
                                <li>You will receive an email notification once approved</li>
                                <li>You can check the status in the "Pending Registrations" section</li>
                                <li>Contact our office if you have any questions</li>
                            </ul>
                        </div>
                        
                        <script>
                            // Auto-redirect to dashboard after 5 seconds
                            setTimeout(function() {
                                window.location.href = 'owner_dashboard.php';
                            }, 5000);
                        </script>
                    <?php endif; ?>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle"></i> Registration Errors:
                            <ul style="margin: 5px 0; padding-left: 20px;">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    <?php endif; ?>
        
                          <?php if (!isset($success) || !$success): ?>
                          <form method="POST" id="registrationForm" class="needs-validation" novalidate enctype="multipart/form-data" onsubmit="return validateAllPropertyFields()">
                              
                              <!-- Hidden fields for coordinates -->
                              <input type="hidden" name="latitude" id="latitude-hidden" value="">
                              <input type="hidden" name="longitude" id="longitude-hidden" value="">
                              
                              <!-- Coordinate Validation Display -->
                              <div id="coordinate-validation" class="alert alert-info" style="display: none; margin-bottom: 20px;">
                                  <i class="fas fa-info-circle"></i> Select a location on the map to validate coordinates.
                              </div>
                              
                              
                              <!-- Correction data handling -->
                              <?php if ($correction_data): ?>
                                  <input type="hidden" name="correction_id" value="<?php echo $correction_data['id']; ?>">
                                  <input type="hidden" name="edit_id" value="<?php echo $correction_data['id']; ?>">
                                  <input type="hidden" id="correction_co_owners" value="<?php echo htmlspecialchars(json_encode($correction_data['co_owners_list'] ?? [])); ?>">
                                  <div class="alert alert-warning mb-4">
                                      <h5><i class="fas fa-exclamation-triangle me-2"></i>Registration Correction Required</h5>
                                      <p class="mb-2"><strong>Issues to correct:</strong></p>
                                      <p class="mb-0"><?php echo htmlspecialchars($correction_data['admin_remarks']); ?></p>
                                  </div>
                              <?php endif; ?>
              
              <!-- Main Form Card -->
              <div class="form-section">
                <h3 class="section-title"><i class="fas fa-user"></i> Building Registration Form</h3>
                
                <!-- Personal Information Subsection -->
                <div class="subsection">
                  <h4 class="subsection-title"><i class="fas fa-user"></i> Personal Information</h4>
              
              <div class="form-row">
                  <div class="form-group">
                    <label class="form-label required">Last Name</label>
                    <div class="input-group">
                      <i class="fas fa-user input-icon"></i>
                      <input type="text" name="last_name" class="form-control" required placeholder="Enter last name" 
                             value="<?php echo $correction_data ? htmlspecialchars($correction_data['lname']) : (isset($owner_data['last_name']) ? htmlspecialchars($owner_data['last_name']) : ''); ?>"
                             <?php echo ($correction_data === null && $owner_data && isset($owner_data['last_name'])) ? 'readonly style="background-color: #e9ecef; cursor: not-allowed;"' : ''; ?>>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label required">First Name</label>
                    <div class="input-group">
                      <i class="fas fa-user input-icon"></i>
                      <input type="text" name="first_name" class="form-control" required placeholder="Enter first name"
                             value="<?php echo $correction_data ? htmlspecialchars($correction_data['fname']) : (isset($owner_data['first_name']) ? htmlspecialchars($owner_data['first_name']) : ''); ?>"
                             <?php echo ($correction_data === null && $owner_data && isset($owner_data['first_name'])) ? 'readonly style="background-color: #e9ecef; cursor: not-allowed;"' : ''; ?>>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Middle Name</label>
                    <div class="input-group">
                      <i class="fas fa-user input-icon"></i>
                      <input type="text" name="middle_name" class="form-control" placeholder="Enter middle name (optional)"
                             value="<?php echo $correction_data ? htmlspecialchars($correction_data['mname']) : (isset($owner_data['middle_name']) ? htmlspecialchars($owner_data['middle_name']) : ''); ?>"
                             <?php echo ($correction_data === null && $owner_data && isset($owner_data['middle_name'])) ? 'readonly style="background-color: #e9ecef; cursor: not-allowed;"' : ''; ?>>
                    </div>
                  </div>
              </div>
              
              <div class="form-row">
                  <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <div class="input-group">
                      <i class="fas fa-envelope input-icon"></i>
                      <input type="email" name="email" class="form-control" 
                             placeholder="Enter email address (optional)"
                             value="<?php echo $correction_data ? htmlspecialchars($correction_data['email'] ?? '') : (isset($owner_data['email']) ? htmlspecialchars($owner_data['email']) : ''); ?>"
                             title="Please enter a valid email address"
                             value="<?php echo $correction_data ? htmlspecialchars($correction_data['email']) : ''; ?>">
                    </div>
                  </div>
              </div>
              

              
              <div class="form-row">
                  <div class="form-group">
                    <label class="form-label required">Region</label>
                    <div class="input-group">
                      <i class="fas fa-map input-icon"></i>
                      <select name="region" id="region" class="form-control" required>
                        <option value="">-- Select Region --</option>
                        <option value="06" <?php echo ($correction_data && $correction_data['region'] == '06') ? 'selected' : ''; ?>>Region VI (Western Visayas)</option>
                      </select>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label required">Province</label>
                    <div class="input-group">
                      <i class="fas fa-map-marker input-icon"></i>
                      <select name="province" id="province" class="form-control" required disabled>
                        <option value="">-- Select Province --</option>
                        <option value="0645" <?php echo ($correction_data && $correction_data['province'] == '0645') ? 'selected' : ''; ?>>Negros Occidental</option>
                      </select>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label required">City/Municipality</label>
                    <div class="input-group">
                      <i class="fas fa-city input-icon"></i>
                      <select name="city" id="city" class="form-control" required disabled>
                        <option value="">-- Select City --</option>
                        <option value="06452000" <?php echo ($correction_data && $correction_data['city'] == '06452000') ? 'selected' : ''; ?>>Bago City</option>
                      </select>
                    </div>
                  </div>
              </div>
              
              <div class="form-row">
                  <div class="form-group">
                    <label class="form-label required">Barangay</label>
                    <div class="input-group">
                      <i class="fas fa-map-marker-alt input-icon"></i>
                      <select name="barangay" id="barangay" class="form-control" required disabled>
                        <option value="">-- Select Barangay --</option>
                        <option value="0001" <?php echo ($correction_data && $correction_data['barangay'] == '0001') ? 'selected' : ''; ?>>POBLACION</option>
                        <option value="0002" <?php echo ($correction_data && $correction_data['barangay'] == '0002') ? 'selected' : ''; ?>>ABUANAN</option>
                        <option value="0003" <?php echo ($correction_data && $correction_data['barangay'] == '0003') ? 'selected' : ''; ?>>ALIANZA</option>
                        <option value="0004" <?php echo ($correction_data && $correction_data['barangay'] == '0004') ? 'selected' : ''; ?>>ATIPULUAN</option>
                        <option value="0005" <?php echo ($correction_data && $correction_data['barangay'] == '0005') ? 'selected' : ''; ?>>BACONG-MONTILLA</option>
                        <option value="0006" <?php echo ($correction_data && $correction_data['barangay'] == '0006') ? 'selected' : ''; ?>>BAGROY</option>
                        <option value="0007" <?php echo ($correction_data && $correction_data['barangay'] == '0007') ? 'selected' : ''; ?>>BALINGASAG</option>
                        <option value="0008" <?php echo ($correction_data && $correction_data['barangay'] == '0008') ? 'selected' : ''; ?>>BINUBUHAN</option>
                        <option value="0009" <?php echo ($correction_data && $correction_data['barangay'] == '0009') ? 'selected' : ''; ?>>BUSAY</option>
                        <option value="0010" <?php echo ($correction_data && $correction_data['barangay'] == '0010') ? 'selected' : ''; ?>>CALUMANGAN</option>
                        <option value="0011" <?php echo ($correction_data && $correction_data['barangay'] == '0011') ? 'selected' : ''; ?>>CARIDAD</option>
                        <option value="0012" <?php echo ($correction_data && $correction_data['barangay'] == '0012') ? 'selected' : ''; ?>>DULAO</option>
                        <option value="0013" <?php echo ($correction_data && $correction_data['barangay'] == '0013') ? 'selected' : ''; ?>>ILIJAN</option>
                        <option value="0014" <?php echo ($correction_data && $correction_data['barangay'] == '0014') ? 'selected' : ''; ?>>LAG-ASAN</option>
                        <option value="0015" <?php echo ($correction_data && $correction_data['barangay'] == '0015') ? 'selected' : ''; ?>>MA-AO BO</option>
                        <option value="0016" <?php echo ($correction_data && $correction_data['barangay'] == '0016') ? 'selected' : ''; ?>>DON JORGE L. ARANETA</option>
                        <option value="0017" <?php echo ($correction_data && $correction_data['barangay'] == '0017') ? 'selected' : ''; ?>>MAILUM</option>
                        <option value="0018" <?php echo ($correction_data && $correction_data['barangay'] == '0018') ? 'selected' : ''; ?>>MALINGIN</option>
                        <option value="0019" <?php echo ($correction_data && $correction_data['barangay'] == '0019') ? 'selected' : ''; ?>>NAPOLES</option>
                        <option value="0020" <?php echo ($correction_data && $correction_data['barangay'] == '0020') ? 'selected' : ''; ?>>PACOL</option>
                        <option value="0021" <?php echo ($correction_data && $correction_data['barangay'] == '0021') ? 'selected' : ''; ?>>SAGASA</option>
                        <option value="0022" <?php echo ($correction_data && $correction_data['barangay'] == '0022') ? 'selected' : ''; ?>>SAMPNIT</option>
                        <option value="0023" <?php echo ($correction_data && $correction_data['barangay'] == '0023') ? 'selected' : ''; ?>>TABUNAN</option>
                        <option value="0024" <?php echo ($correction_data && $correction_data['barangay'] == '0024') ? 'selected' : ''; ?>>TALOC</option>
                      </select>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Street Address</label>
                    <div class="input-group">
                      <i class="fas fa-home input-icon"></i>
                      <input type="text" name="street_address" class="form-control" placeholder="Enter street address (optional)" value="<?php echo $correction_data ? htmlspecialchars($correction_data['address']) : ''; ?>">
                    </div>
                  </div>
              </div>
                </div> <!-- End Personal Information Subsection -->
              
              <!-- Hidden fields to store the selected values -->
              <input type="hidden" name="region_text" id="region-text">
              <input type="hidden" name="province_text" id="province-text">
              <input type="hidden" name="city_text" id="city-text">
              <input type="hidden" name="barangay_text" id="barangay-text">
              <input type="hidden" name="property_barangay_text" id="property-barangay-text">
              <input type="hidden" name="address" id="address-combined">
              
              <!-- Property Location and Information Subsection -->
              <div class="subsection">
                <h4 class="subsection-title"><i class="fas fa-map-marker-alt"></i> Property Location and Information</h4>
               
               <div class="form-row">
                   <div class="form-group">
                     <label class="form-label required">PIN (Property Identification Number)</label>
                     <div class="input-group">
                       <i class="fas fa-map-marker-alt input-icon"></i>
                       <input type="text" name="pin" id="pin_input" class="form-control" required 
                              pattern="^144-\d{2}-\d{4}-\d{1,2}-\d{1,3}$" 
                              title="PIN format: 144-district-barangay-section-parcel (e.g., 144-01-0001-12-345)" 
                              placeholder="Enter PIN: 144-01-0001-12-345"
                              onchange="validateAndAutoFillPIN(this); locateLotByPINFromMainForm(this.value); checkAndGenerateShape();"
                              oninput="validateAndAutoFillPIN(this); locateLotByPINFromMainForm(this.value); checkAndGenerateShape();"
                              value="<?php echo $correction_data ? htmlspecialchars($correction_data['pin']) : ''; ?>"
                              maxlength="18" inputmode="numeric" autocomplete="off">
                     </div>
                   </div>
               </div>
               
               <div class="form-row">
                   <div class="form-group">
                     <label class="form-label">DISTRICT</label>
                     <div class="input-group">
                       <i class="fas fa-map input-icon"></i>
                       <select name="property_district" id="property_district" class="form-control" onchange="updatePropertyBarangays(this.value)">
                         <option value="">-- Select District --</option>
                           <option value="01" <?php echo ($correction_data && $correction_data['district'] == '01') ? 'selected' : ''; ?>>District 1</option>
                           <option value="02" <?php echo ($correction_data && $correction_data['district'] == '02') ? 'selected' : ''; ?>>District 2</option>
                       </select>
                   </div>
                   </div>
                   
                   <div class="form-group">
                     <label class="form-label required">BARANGAY</label>
                     <div class="input-group">
                       <i class="fas fa-map-marker input-icon"></i>
                      <select name="property_barangay" id="property_barangay" class="form-control" required
                              onchange="updatePropertyPIN(this.value); checkAndGenerateShape(); showBarangayPinpoint(this.value); autoFillReferencePointFromBarangay(this.value);">
                        <option value="">-- Select Barangay --</option>
                      </select>
                     </div>
                   </div>
               </div>
               
               <div class="form-row">
                   <div class="form-group">
                     <label class="form-label required">LOT NUMBER</label>
                     <div class="input-group">
                       <i class="fas fa-map-pin input-icon"></i>
                       <input type="text" name="lot_no" class="form-control" required 
                              pattern="^[A-Za-z0-9\-\/]+$"
                              title="Lot number can contain letters, numbers, hyphens, and forward slashes"
                              oninput="formatLotNumber(this)"
                              onblur=""
                              placeholder="Enter lot number"
                              value="<?php echo $correction_data ? htmlspecialchars($correction_data['lot_no']) : ''; ?>">
                     </div>
                   </div>
                   
                   <div class="form-group">
                     <label class="form-label">BLOCK NUMBER</label>
                     <div class="input-group">
                       <i class="fas fa-cube input-icon"></i>
                       <input type="text" name="block_no" class="form-control"
                              pattern="^[A-Za-z0-9\-\/]+$"
                              title="Block number can contain letters, numbers, hyphens, and forward slashes"
                              oninput="formatBlockNumber(this)"
                              placeholder="Enter block number (optional)"
                              value="<?php echo $correction_data ? htmlspecialchars($correction_data['block_no']) : ''; ?>">
                     </div>
                   </div>
               </div>
               
               <div class="form-row">
                   <div class="form-group">
                       <label class="form-label required">TCT/CLOA No./Tittle No.</label>
                     <div class="input-group">
                       <i class="fas fa-file-alt input-icon"></i>
                       <input type="text" name="tct_cloa_no" class="form-control" required 
                              pattern="^T-\d{5}$" 
                              title="TCT/CLOA Number must be in format T-23467" 
                              oninput="formatTitleNumber(this)" 
                              onblur="" maxlength="7"
                              placeholder="Enter TCT/CLOA number">
                     </div>
                   </div>
                   
                   <div class="form-group">
                       <label class="form-label">Date</label>
                     <div class="input-group">
                       <i class="fas fa-calendar input-icon"></i>
                       <input type="date" name="date" class="form-control" 
                              onchange=""
                              onblur=""
                              value="<?php echo date('Y-m-d'); ?>">
                     </div>
                   </div>
               </div>
               
               <!-- Technical Description for Main Property -->
               <div class="form-row">
                   <div class="form-group full-width">
                     <label class="form-label">Reference Point (Starting Location)</label>
                     <div class="input-group">
                       <i class="fas fa-compass input-icon"></i>
                       <input type="text" name="reference_point" id="reference-point" class="form-control" 
                              placeholder="Enter coordinates: 10.5379, 122.8353"
                              value=""
                              onchange="checkAndGenerateShape(); autoRegenerateShapeOnAreaChange(); showCoordinateMarkerAuto(this.value);" 
                              oninput="autoRegenerateShapeOnAreaChange(); showCoordinateMarkerAuto(this.value);"
                              onkeyup="showCoordinateMarkerAuto(this.value);">
                     </div>
                     <div class="form-text">Fixed starting location - preferably with map coordinates to anchor the lot on the ground. <strong>Pinpoint appears automatically as you type!</strong></div>
                   </div>
               </div>
               
               <!-- Survey-Guided Boundary Drawing Section -->
               <div style="background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%); border: 2px solid #dee2e6; border-radius: 8px; padding: 20px; margin-top: 20px; margin-bottom: 20px;">
                   <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                       <div style="background: #2196f3; color: white; width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                           <i class="fas fa-drafting-compass"></i>
                       </div>
                       <div>
                           <h5 style="margin: 0; font-size: 18px; font-weight: 600; color: #1976d2;">Survey-Guided Boundary Drawing</h5>
                           <p style="margin: 0; font-size: 13px; color: #666;">Enter bearing and distance for each boundary line. System will guide you with visual aids.</p>
                       </div>
                   </div>
                   
                   <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                       <button type="button" class="btn" id="start-guided-survey-btn" style="background: #28a745; color: white; border: none; border-radius: 6px; padding: 8px 16px;">
                           <i class="fas fa-play"></i> START GUIDED SURVEY
                       </button>
                       <button type="button" class="btn" id="add-boundary-line-btn" onclick="addBoundaryLine()" style="background: #007bff; color: white; border: none; border-radius: 6px; padding: 8px 16px;">
                           <i class="fas fa-plus"></i> ADD BOUNDARY LINE
                       </button>
                       <button type="button" class="btn" id="preview-survey-shape-btn" style="background: #ffc107; color: black; border: none; border-radius: 6px; padding: 8px 16px;">
                           <i class="fas fa-eye"></i> PREVIEW SHAPE
                       </button>
                       <button type="button" class="btn" id="clear-survey-boundaries-btn" style="background: #dc3545; color: white; border: none; border-radius: 6px; padding: 8px 16px;">
                           <i class="fas fa-trash"></i> CLEAR ALL
                       </button>
                   </div>
                   
                   <!-- Real-time Area Comparison -->
                   <div id="survey-area-feedback" style="display: none; padding: 12px; background: white; border-radius: 6px; margin-bottom: 15px; border-left: 4px solid #4caf50;">
                       <div style="display: flex; justify-content: space-between; align-items: center;">
                           <div>
                               <span style="font-size: 12px; color: #666;">Target Area:</span>
                               <strong style="font-size: 16px; color: #2196f3; margin-left: 8px;"><span id="target-survey-area">0</span> m²</strong>
                           </div>
                           <div>
                               <span style="font-size: 12px; color: #666;">Current Shape:</span>
                               <strong style="font-size: 16px; color: #4caf50; margin-left: 8px;"><span id="current-survey-area">0</span> m²</strong>
                           </div>
                           <div>
                               <span style="font-size: 12px; color: #666;">Difference:</span>
                               <strong style="font-size: 16px; margin-left: 8px;"><span id="survey-area-difference">0%</span></strong>
                           </div>
                       </div>
                       <div id="survey-area-status" style="margin-top: 8px; padding: 6px; border-radius: 4px; text-align: center; font-weight: bold;"></div>
                   </div>
                   
                   <!-- Boundary Lines Container (Auto-populated from drawn polygon) -->
                   <div id="boundary-lines-container" style="margin-top: 20px;">
                       <!-- Boundary lines will be automatically added here when polygon is drawn on the map -->
                   </div>
                   
                   <!-- Hidden fields for survey boundaries -->
                   <input type="hidden" name="survey_boundaries_data" id="survey-boundaries-data">
               </div>
               
                </div> <!-- End Property Location Subsection -->
                
                <!-- Land Appraisal Subsection -->
                <div class="subsection">
                  <h4 class="subsection-title"><i class="fas fa-calculator"></i> Building Appraisal</h4>
                  
                  <div class="form-row">
                    <div class="form-group">
                      <label class="form-label required">Classification</label>
                      <div class="input-group">
                        <i class="fas fa-tag input-icon"></i>
                        <select name="classification" class="form-control" required onchange="updateNewClassificationFromMain(this.value)">
                          <option value="">-- Select Classification --</option>
                                    <option value="Agricultural" <?php echo ($correction_data && $correction_data['classification'] == 'Agricultural') ? 'selected' : ''; ?>>Agricultural</option>
                                    <option value="Residential" <?php echo ($correction_data && $correction_data['classification'] == 'Residential') ? 'selected' : ''; ?>>Residential</option>
                                    <option value="Commercial" <?php echo ($correction_data && $correction_data['classification'] == 'Commercial') ? 'selected' : ''; ?>>Commercial</option>
                                    <option value="Industrial" <?php echo ($correction_data && $correction_data['classification'] == 'Industrial') ? 'selected' : ''; ?>>Industrial</option>
                                    <option value="Special" <?php echo ($correction_data && $correction_data['classification'] == 'Special') ? 'selected' : ''; ?>>Special</option>
                                </select>
                      </div>
                      <div class="invalid-feedback">Please select a classification</div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label required">Area (sq. m.)</label>
                                <div class="input-group">
                        <i class="fas fa-ruler-combined input-icon"></i>
                        <input type="number" name="area" id="area_input" class="form-control" step="0.01" min="0" placeholder="Enter area in square meters" required 
                               onchange="autoRegenerateShapeOnAreaChange(); checkAndGenerateShape();"
                               oninput="autoRegenerateShapeOnAreaChange(); checkAndGenerateShape();"
                               value="<?php echo $correction_data ? $correction_data['area'] : ''; ?>">
                                    <div class="input-group-append">
                          <button type="button" class="btn btn-outline-primary btn-sm" onclick="generatePolygonFromArea()" title="Generate polygon on map">
                                            <i class="fas fa-map-marked-alt"></i>
                                        </button>
                                    </div>
                                </div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label">Unit Value</label>
                      <div class="input-group">
                        <i class="fas fa-dollar-sign input-icon"></i>
                        <input type="number" name="unit_value" class="form-control" step="0.01" min="0" placeholder="₱">
                      </div>
                    </div>
                  </div>
                  
                  <div class="form-row">
                    <div class="form-group">
                      <label class="form-label">Actual Use</label>
                      <div class="input-group">
                        <i class="fas fa-building input-icon"></i>
                        <input type="text" name="actual_use" class="form-control" placeholder="Enter actual use" value="<?php echo $correction_data ? htmlspecialchars($correction_data['actual_use']) : ''; ?>">
                      </div>
                    </div>
                    
                  </div>
                  
                  <!-- Building Specific Information -->
                  <div class="form-row">
                    <div class="form-group">
                      <label class="form-label required">General Discretion</label>
                      <div class="input-group">
                        <i class="fas fa-clipboard-list input-icon"></i>
                        <select name="general_discretion" class="form-control" required>
                          <option value="">-- Select General Discretion --</option>
                          <option value="New Construction">New Construction</option>
                          <option value="Renovation">Renovation</option>
                          <option value="Addition">Addition</option>
                          <option value="Demolition">Demolition</option>
                          <option value="Repair">Repair</option>
                        </select>
                      </div>
                    </div>
                    
                    
                    <div class="form-group">
                      <label class="form-label required">Structure Type</label>
                      <div class="input-group">
                        <i class="fas fa-cube input-icon"></i>
                        <select name="structure_type" class="form-control" required>
                          <option value="">-- Select Structure Type --</option>
                          <option value="Concrete">Concrete</option>
                          <option value="Steel">Steel</option>
                          <option value="Wood">Wood</option>
                          <option value="Masonry">Masonry</option>
                          <option value="Mixed">Mixed</option>
                        </select>
                      </div>
                    </div>
                  </div>
                  
                  <div class="form-row">
                    <div class="form-group">
                      <label class="form-label">Building Permit Number</label>
                      <div class="input-group">
                        <i class="fas fa-file-alt input-icon"></i>
                        <input type="text" name="building_permit_number" class="form-control" placeholder="Enter building permit number">
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label">Condominium Certificate</label>
                      <div class="input-group">
                        <i class="fas fa-certificate input-icon"></i>
                        <input type="text" name="condominium_certificate" class="form-control" placeholder="Enter condominium certificate number">
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label">Certificate of Completion Issued</label>
                      <div class="input-group">
                        <i class="fas fa-check-circle input-icon"></i>
                        <input type="text" name="certificate_completion_issued" class="form-control" value="YES" readonly style="background: #e8f5e9; color: #2e7d32; font-weight: 600;">
                      </div>
                    </div>
                  </div>
                  
                  <div class="form-row">
                    <div class="form-group">
                      <label class="form-label">Date Constructed/Completed</label>
                      <div class="input-group">
                        <i class="fas fa-calendar input-icon"></i>
                        <input type="date" name="date_constructed_completed" class="form-control">
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label">Date Occupied</label>
                      <div class="input-group">
                        <i class="fas fa-calendar-check input-icon"></i>
                        <input type="date" name="date_occupied" class="form-control">
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label">Building Age (Years)</label>
                      <div class="input-group">
                        <i class="fas fa-clock input-icon"></i>
                        <input type="number" name="building_age" class="form-control" min="0" placeholder="Enter building age in years">
                      </div>
                    </div>
                  </div>
                  
                  <div class="form-row">
                    <div class="form-group">
                      <label class="form-label required">Number of Storeys</label>
                      <div class="input-group">
                        <i class="fas fa-layer-group input-icon"></i>
                        <input type="number" name="number_of_storeys" class="form-control" min="1" max="50" placeholder="Enter number of storeys" required>
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label">Area of 1st Floor (sq. m.)</label>
                      <div class="input-group">
                        <i class="fas fa-ruler input-icon"></i>
                        <input type="number" name="area_1st_floor" class="form-control" step="0.01" min="0" placeholder="Enter 1st floor area">
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label">Area of 2nd Floor (sq. m.)</label>
                      <div class="input-group">
                        <i class="fas fa-ruler input-icon"></i>
                        <input type="number" name="area_2nd_floor" class="form-control" step="0.01" min="0" placeholder="Enter 2nd floor area">
                      </div>
                    </div>
                  </div>
                  
                  <div class="form-row">
                    <div class="form-group">
                      <label class="form-label">Area of 3rd Floor (sq. m.)</label>
                      <div class="input-group">
                        <i class="fas fa-ruler input-icon"></i>
                        <input type="number" name="area_3rd_floor" class="form-control" step="0.01" min="0" placeholder="Enter 3rd floor area">
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label">Area of 4th Floor (sq. m.)</label>
                      <div class="input-group">
                        <i class="fas fa-ruler input-icon"></i>
                        <input type="number" name="area_4th_floor" class="form-control" step="0.01" min="0" placeholder="Enter 4th floor area">
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label">Total Area (sq. m.)</label>
                      <div class="input-group">
                        <i class="fas fa-calculator input-icon"></i>
                        <input type="number" name="total_area" id="total_area_calculated" class="form-control" step="0.01" min="0" placeholder="Auto-calculated" readonly>
                      </div>
                    </div>
                  </div>
                  
                  
                  <!-- Structural Material Checklists -->
                  <div class="form-section" style="margin-top: 30px;">
                    <h4 class="subsection-title"><i class="fas fa-clipboard-list"></i> Structural Material (Checklists)</h4>
                    
                    <!-- Roof Materials -->
                    <div class="form-row">
                      <div class="col-12">
                        <h5><i class="fas fa-home"></i> Roof</h5>
                        <div class="material-checklist">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="roof_materials[]" value="Reinforced Concrete" id="roof_reinforced_concrete">
                            <label class="form-check-label" for="roof_reinforced_concrete">Reinforced Concrete</label>
                          </div>
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="roof_materials[]" value="G.I. Sheet" id="roof_gi_sheet">
                            <label class="form-check-label" for="roof_gi_sheet">G.I. Sheet</label>
                          </div>
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="roof_materials[]" value="Aluminum" id="roof_aluminum">
                            <label class="form-check-label" for="roof_aluminum">Aluminum</label>
                          </div>
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="roof_materials[]" value="Asbestos" id="roof_asbestos">
                            <label class="form-check-label" for="roof_asbestos">Asbestos</label>
                          </div>
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="roof_materials[]" value="Tiles" id="roof_tiles">
                            <label class="form-check-label" for="roof_tiles">Tiles</label>
                          </div>
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="roof_materials[]" value="Long Span" id="roof_long_span">
                            <label class="form-check-label" for="roof_long_span">Long Span</label>
                          </div>
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="roof_materials[]" value="Concrete Deck" id="roof_concrete_deck">
                            <label class="form-check-label" for="roof_concrete_deck">Concrete Deck</label>
                          </div>
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="roof_materials[]" value="Nipa/Anahaw/Cogon" id="roof_nipa">
                            <label class="form-check-label" for="roof_nipa">Nipa/Anahaw/Cogon</label>
                          </div>
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="roof_materials[]" value="Others" id="roof_others">
                            <label class="form-check-label" for="roof_others">Others (Specify)</label>
                          </div>
                          <div class="form-group" id="roof_others_specify" style="display: none; margin-top: 10px;">
                            <input type="text" name="roof_others_specify" class="form-control" placeholder="Please specify other roof material">
                          </div>
                        </div>
                      </div>
                    </div>
                    
                    <!-- Flooring Materials -->
                    <div class="form-row" style="margin-top: 20px;">
                      <div class="col-12">
                        <h5><i class="fas fa-layer-group"></i> Flooring</h5>
                        <div class="table-responsive">
                          <table class="table table-bordered">
                            <thead class="table-light">
                              <tr>
                                <th>Material</th>
                                <th>1st Flr.</th>
                                <th>2nd Flr.</th>
                                <th>3rd Flr.</th>
                                <th>4th Flr.</th>
                              </tr>
                            </thead>
                            <tbody>
                              <tr>
                                <td>Reinforced Concrete (for upper floors)</td>
                                <td><input type="checkbox" name="flooring_1st[]" value="Reinforced Concrete"></td>
                                <td><input type="checkbox" name="flooring_2nd[]" value="Reinforced Concrete"></td>
                                <td><input type="checkbox" name="flooring_3rd[]" value="Reinforced Concrete"></td>
                                <td><input type="checkbox" name="flooring_4th[]" value="Reinforced Concrete"></td>
                              </tr>
                              <tr>
                                <td>Plain Cement</td>
                                <td><input type="checkbox" name="flooring_1st[]" value="Plain Cement"></td>
                                <td><input type="checkbox" name="flooring_2nd[]" value="Plain Cement"></td>
                                <td><input type="checkbox" name="flooring_3rd[]" value="Plain Cement"></td>
                                <td><input type="checkbox" name="flooring_4th[]" value="Plain Cement"></td>
                              </tr>
                              <tr>
                                <td>Marble</td>
                                <td><input type="checkbox" name="flooring_1st[]" value="Marble"></td>
                                <td><input type="checkbox" name="flooring_2nd[]" value="Marble"></td>
                                <td><input type="checkbox" name="flooring_3rd[]" value="Marble"></td>
                                <td><input type="checkbox" name="flooring_4th[]" value="Marble"></td>
                              </tr>
                              <tr>
                                <td>Wood</td>
                                <td><input type="checkbox" name="flooring_1st[]" value="Wood"></td>
                                <td><input type="checkbox" name="flooring_2nd[]" value="Wood"></td>
                                <td><input type="checkbox" name="flooring_3rd[]" value="Wood"></td>
                                <td><input type="checkbox" name="flooring_4th[]" value="Wood"></td>
                              </tr>
                              <tr>
                                <td>Tiles</td>
                                <td><input type="checkbox" name="flooring_1st[]" value="Tiles"></td>
                                <td><input type="checkbox" name="flooring_2nd[]" value="Tiles"></td>
                                <td><input type="checkbox" name="flooring_3rd[]" value="Tiles"></td>
                                <td><input type="checkbox" name="flooring_4th[]" value="Tiles"></td>
                              </tr>
                              <tr>
                                <td>Others (Specify)</td>
                                <td><input type="checkbox" name="flooring_1st[]" value="Others"></td>
                                <td><input type="checkbox" name="flooring_2nd[]" value="Others"></td>
                                <td><input type="checkbox" name="flooring_3rd[]" value="Others"></td>
                                <td><input type="checkbox" name="flooring_4th[]" value="Others"></td>
                              </tr>
                            </tbody>
                          </table>
                        </div>
                        <div class="form-group" style="margin-top: 10px;">
                          <label class="form-label">Others Specify (Flooring)</label>
                          <input type="text" name="flooring_others_specify" class="form-control" placeholder="Please specify other flooring materials">
                        </div>
                      </div>
                    </div>
                    
                    <!-- Walls & Partition Materials -->
                    <div class="form-row" style="margin-top: 20px;">
                      <div class="col-12">
                        <h5><i class="fas fa-cube"></i> Walls & Partition</h5>
                        <div class="table-responsive">
                          <table class="table table-bordered">
                            <thead class="table-light">
                              <tr>
                                <th>Material</th>
                                <th>1st Flr.</th>
                                <th>2nd Flr.</th>
                                <th>3rd Flr.</th>
                                <th>4th Flr.</th>
                              </tr>
                            </thead>
                            <tbody>
                              <tr>
                                <td>Reinforced Concrete</td>
                                <td><input type="checkbox" name="walls_1st[]" value="Reinforced Concrete"></td>
                                <td><input type="checkbox" name="walls_2nd[]" value="Reinforced Concrete"></td>
                                <td><input type="checkbox" name="walls_3rd[]" value="Reinforced Concrete"></td>
                                <td><input type="checkbox" name="walls_4th[]" value="Reinforced Concrete"></td>
                              </tr>
                              <tr>
                                <td>Plain Cement</td>
                                <td><input type="checkbox" name="walls_1st[]" value="Plain Cement"></td>
                                <td><input type="checkbox" name="walls_2nd[]" value="Plain Cement"></td>
                                <td><input type="checkbox" name="walls_3rd[]" value="Plain Cement"></td>
                                <td><input type="checkbox" name="walls_4th[]" value="Plain Cement"></td>
                              </tr>
                              <tr>
                                <td>Wood</td>
                                <td><input type="checkbox" name="walls_1st[]" value="Wood"></td>
                                <td><input type="checkbox" name="walls_2nd[]" value="Wood"></td>
                                <td><input type="checkbox" name="walls_3rd[]" value="Wood"></td>
                                <td><input type="checkbox" name="walls_4th[]" value="Wood"></td>
                              </tr>
                              <tr>
                                <td>CHB</td>
                                <td><input type="checkbox" name="walls_1st[]" value="CHB"></td>
                                <td><input type="checkbox" name="walls_2nd[]" value="CHB"></td>
                                <td><input type="checkbox" name="walls_3rd[]" value="CHB"></td>
                                <td><input type="checkbox" name="walls_4th[]" value="CHB"></td>
                              </tr>
                              <tr>
                                <td>G.I. Sheet</td>
                                <td><input type="checkbox" name="walls_1st[]" value="G.I. Sheet"></td>
                                <td><input type="checkbox" name="walls_2nd[]" value="G.I. Sheet"></td>
                                <td><input type="checkbox" name="walls_3rd[]" value="G.I. Sheet"></td>
                                <td><input type="checkbox" name="walls_4th[]" value="G.I. Sheet"></td>
                              </tr>
                              <tr>
                                <td>Build a wall</td>
                                <td><input type="checkbox" name="walls_1st[]" value="Build a wall"></td>
                                <td><input type="checkbox" name="walls_2nd[]" value="Build a wall"></td>
                                <td><input type="checkbox" name="walls_3rd[]" value="Build a wall"></td>
                                <td><input type="checkbox" name="walls_4th[]" value="Build a wall"></td>
                              </tr>
                              <tr>
                                <td>Sawali</td>
                                <td><input type="checkbox" name="walls_1st[]" value="Sawali"></td>
                                <td><input type="checkbox" name="walls_2nd[]" value="Sawali"></td>
                                <td><input type="checkbox" name="walls_3rd[]" value="Sawali"></td>
                                <td><input type="checkbox" name="walls_4th[]" value="Sawali"></td>
                              </tr>
                              <tr>
                                <td>Bamboo</td>
                                <td><input type="checkbox" name="walls_1st[]" value="Bamboo"></td>
                                <td><input type="checkbox" name="walls_2nd[]" value="Bamboo"></td>
                                <td><input type="checkbox" name="walls_3rd[]" value="Bamboo"></td>
                                <td><input type="checkbox" name="walls_4th[]" value="Bamboo"></td>
                              </tr>
                              <tr>
                                <td>Others (Specify)</td>
                                <td><input type="checkbox" name="walls_1st[]" value="Others"></td>
                                <td><input type="checkbox" name="walls_2nd[]" value="Others"></td>
                                <td><input type="checkbox" name="walls_3rd[]" value="Others"></td>
                                <td><input type="checkbox" name="walls_4th[]" value="Others"></td>
                              </tr>
                            </tbody>
                          </table>
                        </div>
                        <div class="form-group" style="margin-top: 10px;">
                          <label class="form-label">Others Specify (Walls & Partition)</label>
                          <input type="text" name="walls_others_specify" class="form-control" placeholder="Please specify other wall materials">
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <!-- Co-Ownership Button within Land Appraisal -->
                  <div style="text-align: center; margin: 20px 0;">
                    <button type="button" class="btn btn-primary btn-sm" id="toggle-co-ownership">
                        <i class="fas fa-toggle-on"></i> Enable Co-Ownership
                    </button>
                  </div>
                  
                  <div id="co-owners-container" style="display: none;">
                      <div class="co-owner-entry" data-index="0">
                          <div class="form-row">
                              <div class="form-group">
                            <label class="form-label">Co-Owner Last Name</label>
                            <div class="input-group">
                              <i class="fas fa-user input-icon"></i>
                              <input type="text" name="co_owners[0][lname]" class="form-control" placeholder="Enter co-owner last name">
                              </div>
                          </div>
                          
                              <div class="form-group">
                            <label class="form-label">Co-Owner First Name</label>
                            <div class="input-group">
                              <i class="fas fa-user input-icon"></i>
                              <input type="text" name="co_owners[0][fname]" class="form-control" placeholder="Enter co-owner first name">
                              </div>
                          </div>
                          
                              <div class="form-group">
                            <label class="form-label">Co-Owner Middle Name</label>
                            <div class="input-group">
                              <i class="fas fa-user input-icon"></i>
                              <input type="text" name="co_owners[0][mname]" class="form-control" placeholder="Enter co-owner middle name">
                              </div>
                              </div>
                          </div>
                        
                          <div class="form-row">
                              <div class="form-group">
                            <label class="form-label">Co-Owner Contact</label>
                            <div class="input-group">
                              <i class="fas fa-phone input-icon"></i>
                              <input type="text" name="co_owners[0][contact]" class="form-control" placeholder="Enter co-owner contact">
                              </div>
                          </div>
                      </div>
                      
                        <div class="form-row">
                          <div class="form-group full-width">
                            <label class="form-label">Co-Owner Address</label>
                            <div class="input-group">
                              <i class="fas fa-map-marker-alt input-icon"></i>
                              <textarea name="co_owners[0][address]" class="form-control" rows="2" placeholder="Enter co-owner address"></textarea>
                            </div>
                          </div>
                        </div>
                      </div>
                      
                      <div style="text-align: center; margin: 20px 0;">
                          <button type="button" class="btn btn-success btn-sm" id="add-co-owner">
                              <i class="fas fa-plus"></i> Add Another Co-Owner
                          </button>
                      </div>
                      </div>

                </div>
                
                </div> <!-- End Land Appraisal Subsection -->
                
                <!-- Multiple Properties Subsection -->
                <div class="subsection">
                  <h4 class="subsection-title"><i class="fas fa-plus-circle"></i> Additional Properties (Optional)</h4>
                  
                  <div style="text-align: center; margin: 20px 0; position: relative; z-index: 100;">
                    <button type="button" class="btn btn-success btn-sm" id="add-property-btn" style="cursor: pointer; pointer-events: auto; position: relative; z-index: 101;" onclick="addAdditionalProperty()">
                        <i class="fas fa-plus"></i> Add Another Property
                    </button>
                  </div>
                  
                  <div id="additional-properties-container">
                    <!-- Additional properties will be added here dynamically -->
                  </div>
                </div>

                
                </div> <!-- End Multiple Properties Subsection -->
                
                </div> <!-- End Main Form Section -->
                    
                    
                    <!-- Submit Registration Button (Initially Hidden) -->
                    <div id="submit-registration-section" style="display: none; margin-top: 20px; text-align: center;">
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <strong>Property boundary drawn successfully!</strong> You can now submit your registration.
                        </div>
                        <button type="button" class="btn btn-success btn-lg" onclick="submitRegistrationWithPolygon()">
                            <i class="fas fa-paper-plane"></i> Submit Registration
                            </button>
                        <p class="text-muted mt-2">
                            <small>Click this button to submit your building registration with the drawn property boundary.</small>
                        </p>
                        </div>
                    
                </div>
                
                <!-- Advanced Land Lot Mapping System (Moved Below All Fields) -->
                <div id="interactive-map-section" style="display: block; margin-top: 30px;">
                  <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-map-marked-alt"></i> Advanced Land Lot Mapping & Technical Sketching</h3>
                    
                    <!-- Manual Drawing Controls -->
                    <div style="background: #f8f9fa; border: 2px solid #dee2e6; border-radius: 8px; padding: 25px; margin-bottom: 20px;">
                        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #e9ecef;">
                            <div style="background: #007bff; color: white; width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                                <i class="fas fa-draw-polygon"></i>
                            </div>
                            <div>
                                <h5 style="margin: 0; font-size: 18px; font-weight: 600; color: #2c3e50;">Manual Property Shape Drawing</h5>
                                <p style="margin: 0; font-size: 13px; color: #6c757d;">Draw your property shape manually on the map using the drawing tools below. The system will calculate and display the area in real-time as you draw.</p>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <button type="button" class="btn btn-primary" id="start-drawing-btn" style="border-radius: 6px; padding: 10px 20px; font-weight: 500;">
                                <i class="fas fa-pencil-alt"></i> START DRAWING POLYGON
                            </button>
                            <button type="button" class="btn btn-secondary" id="clear-all-btn" style="border-radius: 6px; padding: 10px 20px; font-weight: 500;">
                                <i class="fas fa-eraser"></i> CLEAR ALL
                            </button>
                            <button type="button" class="btn btn-warning" id="edit-shape-btn" style="display: none; border-radius: 6px; padding: 10px 20px; font-weight: 500;">
                                <i class="fas fa-edit"></i> Edit Shape
                            </button>
                            <button type="button" class="btn btn-danger" id="delete-shape-btn" style="display: none; border-radius: 6px; padding: 10px 20px; font-weight: 500;">
                                <i class="fas fa-trash-alt"></i> Delete Shape
                            </button>
                            <button type="button" class="btn btn-success" id="save-drawn-shape-btn" style="display: none; border-radius: 6px; padding: 10px 20px; font-weight: 500;">
                                <i class="fas fa-save"></i> Save Shape
                            </button>
                        </div>
                    </div>
                    
                    <!-- Real-time Area Display -->
                    <div id="drawing-area-display" style="display: none; padding: 15px; background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%); border-radius: 8px; margin-bottom: 15px; border-left: 5px solid #ff9800;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h6 style="margin: 0 0 5px 0; color: #e65100;"><i class="fas fa-ruler-combined"></i> Current Drawing Area</h6>
                                <p style="margin: 0; font-size: 24px; font-weight: bold; color: #bf360c;">
                                    <span id="current-drawing-area">0</span> sq.m.
                                </p>
                            </div>
                            <div style="text-align: right;">
                                <p style="margin: 0; font-size: 14px; color: #666;">Target Area:</p>
                                <p style="margin: 0; font-size: 18px; font-weight: bold; color: #2196f3;">
                                    <span id="target-area-display">0</span> sq.m.
                                </p>
                            </div>
                        </div>
                        <div id="area-match-indicator" style="margin-top: 10px; padding: 8px; border-radius: 4px; text-align: center; font-weight: bold;"></div>
                    </div>
                    
                    <!-- Hidden fields for form submission -->
                    <input type="hidden" name="interactive-latitude" id="interactive-latitude-hidden">
                    <input type="hidden" name="interactive-longitude" id="interactive-longitude-hidden">
                    <input type="hidden" name="drawn_polygon_coordinates" id="drawn-polygon-coordinates" value="<?php echo !empty($form_data['drawn_polygon_coordinates']) ? htmlspecialchars($form_data['drawn_polygon_coordinates'], ENT_QUOTES) : (!empty($edit_data['drawn_polygon_coordinates']) ? htmlspecialchars($edit_data['drawn_polygon_coordinates'], ENT_QUOTES) : ''); ?>">
                    
                    <!-- Advanced Interactive Map -->
                    <div id="interactive-property-map" style="height: 600px; border: 2px solid #ddd; border-radius: 8px; background-color: #f8f9fa;">
                        <div id="interactive-map-loading" style="display: flex; align-items: center; justify-content: center; height: 100%; font-size: 16px; color: #666;">
                            <i class="fas fa-spinner fa-spin"></i> Loading advanced mapping system...
                        </div>
                    </div>
                    
                    
                    <div class="mt-2">
                        <small class="text-muted">
                            <i class="fas fa-lightbulb"></i> 
                            <strong>Advanced Features:</strong> 
                            Enter a PIN in the main form to automatically locate the lot on the map. 
                            Select a lot shape from the dropdown to apply it to your property location. 
                            The system supports automatic positioning and area calculation.
                        </small>
                    </div>
                  </div>
                </div>
                
                <!-- Property Images Upload and Owner ID Upload Section -->
                <div class="form-section" style="margin-top: 30px;">
                    <div class="upload-sections-grid">
                        <!-- Property Images Upload Section -->
                        <div>
                            <h4 class="subsection-title"><i class="fas fa-images"></i> Property Images Upload</h4>
                            <div class="form-group">
                                <label class="form-label">Upload Property Images</label>
                                <div class="image-upload-container">
                                    <input type="file" name="property_images[]" id="property-images" multiple accept="image/*" class="form-control-file" onchange="handleFileSelection(this)" style="display: none;">
                                    
                                    <!-- Add Images Button -->
                                    <div class="add-more-container" id="add-more-container" style="text-align: center;">
                                        <button type="button" class="btn btn-primary" onclick="document.getElementById('property-images').click()">
                                            <i class="fas fa-plus"></i> Add Property Images
                                        </button>
                                        <div class="form-text mt-2">Maximum 5 images, 5MB each (JPG, PNG, GIF)</div>
                                    </div>
                                </div>
                                
                                <div class="image-preview-container" id="image-preview-container" style="display: none; margin-top: 15px;">
                                    <h6>Selected Images (<span id="image-count">0</span>/5):</h6>
                                    <div class="image-preview-grid" id="image-preview-grid"></div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Owner ID Upload Section -->
                        <div>
                            <h4 class="subsection-title"><i class="fas fa-id-card"></i> Owner ID Upload</h4>
                            <div class="form-group">
                                <label class="form-label">Upload Owner ID</label>
                                <div class="image-upload-container">
                                    <input type="file" name="owner_id_image" id="owner-id-image" accept="image/*" class="form-control-file" onchange="event.stopPropagation(); previewOwnerId(this);" data-input-type="owner-id" style="display: none;">
                                    
                                    <!-- Add ID Button -->
                                    <div class="add-more-container" id="owner-id-add-more-container" style="text-align: center;">
                                        <button type="button" class="btn btn-primary" id="owner-id-upload-btn">
                                            <i class="fas fa-plus"></i> Add Owner ID
                                        </button>
                                        <div class="form-text mt-2">Single image, 5MB max (JPG, PNG, GIF)</div>
                                    </div>
                                </div>
                                
                                <div class="image-preview-container" id="owner-id-preview-container" style="display: none; margin-top: 15px;">
                                    <h6>Selected ID Image:</h6>
                                    <div class="image-preview-grid" id="owner-id-preview-grid" style="grid-template-columns: 1fr;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tip and Submit Section -->
                <div style="background-color: #f8f9fa; padding: 20px; margin-top: 20px; border-radius: 8px;">
                    <p style="margin: 0 0 15px 0; font-size: 1em; color: #343a40;">
                        <i class="fas fa-lightbulb" style="color: #ffc107; margin-right: 8px;"></i> 
                        <strong>Tip:</strong> The map will automatically focus on your selected barangay. You can draw your property boundary within the barangay limits.
                    </p>

                    <div class="alert alert-info" role="alert" style="margin: 15px 0; background-color: #e0f7fa; border: 1px solid #b2ebf2; color: #00796b; border-left: 4px solid #2EC0B9; border-radius: 6px; padding: 15px;">
                        <i class="fas fa-info-circle" style="margin-right: 8px;"></i> 
                        <strong>Ready to Submit?</strong> Complete all required fields and draw your property boundary to submit your registration.
                    </div>

                    <div class="submit-registration-section" style="text-align: center; margin-top: 20px;">
                        <button type="submit" class="btn btn-primary" id="submit-building-registration" style="background-color: #007bff; border-color: #007bff; padding: 12px 30px; font-size: 1.1em; border-radius: 6px; font-weight: bold;">
                            <i class="fas fa-paper-plane" style="margin-right: 8px;"></i> SUBMIT BUILDING REGISTRATION
                        </button>
                        <p style="margin-top: 15px; font-size: 0.9em; color: #6c757d;">
                            Make sure all required fields are filled and property boundary is drawn before submitting.
                        </p>
                    </div>
                </div>
                
                <!-- Save Button -->
                <div style="text-align: center; margin-top: 30px;">
                <div class="form-footer" style="text-align: center; margin-top: 40px; padding: 20px;">
                  <a href="property_selection.php" class="btn btn-secondary" style="padding: 12px 30px; font-size: 16px; font-weight: 600; border-radius: 8px; box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);">
                    <i class="fas fa-arrow-left"></i> Back to Property Selection
                  </a>
                </div>
            </form>
            <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
        </div>
    
         <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
         <!-- AdminLTE 3 JS (includes Bootstrap 4) -->
         <script src="dist/js/adminlte.min.js"></script>
     <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
     <!-- Leaflet Draw for Manual Shape Drawing -->
     <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css" />
     <script src="https://cdn.jsdelivr.net/npm/@turf/turf@6/turf.min.js"></script>
     <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
     <!-- Leaflet Draw JS -->
     <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>
     <!-- Universal OCR Integration -->
     <script src="ocr/universal_ocr_integration.js"></script>
     <script>
         // Suppress browser tracking prevention warnings (harmless browser security messages)
         (function() {
             const originalWarn = console.warn;
             const originalError = console.error;
             
             console.warn = function(...args) {
                 if (args[0] && typeof args[0] === 'string' && args[0].includes('Tracking Prevention')) {
                     return; // Suppress tracking prevention warnings
                 }
                 originalWarn.apply(console, args);
             };
             
             console.error = function(...args) {
                 if (args[0] && typeof args[0] === 'string' && args[0].includes('Tracking Prevention')) {
                     return; // Suppress tracking prevention errors
                 }
                 originalError.apply(console, args);
             };
         })();
         
                          // ===========================
         // Debug and Form Check
         // ===========================
         console.log('Land Registration Page Loaded');
         console.log('Form element:', document.getElementById('registrationForm'));
         console.log('Form sections:', document.querySelectorAll('.form-section'));
         
         // Function to populate form with correction data
        function populateFormWithCorrectionData() {
            const correctionData = <?php echo json_encode($correction_data); ?>;
            if (!correctionData) return;
            
            console.log('Populating form with correction data:', correctionData);
            
            // Populate basic fields
            const fields = [
                'first_name', 'middle_name', 'last_name', 'email', 'address', 'pin', 'lot_no', 'block_no', 'tct_cloa_no',
                'classification', 'area', 'actual_use', 'reference_point', 'unit_value', 'total_building_value',
                'street_address', 'date', 'tin', 'telephone', 'contact', 'remarks', 'boundaries',
                'general_discretion', 'structure_type', 'building_permit_number', 'condominium_certificate',
                'certificate_completion_issued', 'date_constructed_completed', 'date_occupied', 'building_age',
                'number_of_storeys', 'area_1st_floor', 'area_2nd_floor', 'area_3rd_floor', 'area_4th_floor',
                'total_area', 'structural_materials', 'boundary_north', 'boundary_east', 'boundary_south', 'boundary_west',
                'district'
            ];
            
            fields.forEach(field => {
                const element = document.querySelector(`[name="${field}"]`);
                if (element && correctionData[field]) {
                    element.value = correctionData[field];
                }
            });
            
            // Handle boundary fields with hyphens
            const boundaryFields = [
                { dbField: 'boundary_north', formField: 'boundary-north' },
                { dbField: 'boundary_east', formField: 'boundary-east' },
                { dbField: 'boundary_south', formField: 'boundary-south' },
                { dbField: 'boundary_west', formField: 'boundary-west' }
            ];
            
            boundaryFields.forEach(({ dbField, formField }) => {
                const element = document.querySelector(`[name="${formField}"]`);
                if (element && correctionData[dbField]) {
                    element.value = correctionData[dbField];
                }
            });
            
            // Populate location fields
            if (correctionData.region) {
                const regionSelect = document.querySelector('[name="region"]');
                if (regionSelect) regionSelect.value = correctionData.region;
            }
            
            if (correctionData.province) {
                const provinceSelect = document.querySelector('[name="province"]');
                if (provinceSelect) provinceSelect.value = correctionData.province;
            }
            
            if (correctionData.city) {
                const citySelect = document.querySelector('[name="city"]');
                if (citySelect) citySelect.value = correctionData.city;
            }
            
            if (correctionData.barangay) {
                const barangaySelect = document.querySelector('[name="barangay"]');
                if (barangaySelect) barangaySelect.value = correctionData.barangay;
            }
            
            if (correctionData.property_barangay) {
                const propertyBarangaySelect = document.querySelector('[name="property_barangay"]');
                if (propertyBarangaySelect) propertyBarangaySelect.value = correctionData.property_barangay;
            }
            
            // Populate text fields for location
            if (correctionData.region_text) {
                document.getElementById('region-text').value = correctionData.region_text;
            }
            
            if (correctionData.province_text) {
                document.getElementById('province-text').value = correctionData.province_text;
            }
            
            if (correctionData.city_text) {
                document.getElementById('city-text').value = correctionData.city_text;
            }
            
            if (correctionData.barangay_text) {
                document.getElementById('barangay-text').value = correctionData.barangay_text;
            }
            
            if (correctionData.property_barangay_text) {
                document.getElementById('property-barangay-text').value = correctionData.property_barangay_text;
            }
            
            // Populate combined address
            if (correctionData.address) {
                document.getElementById('address-combined').value = correctionData.address;
            }
            
            // Populate coordinates
            if (correctionData.latitude) {
                document.getElementById('latitude-hidden').value = correctionData.latitude;
                if (document.getElementById('interactive-latitude-hidden')) {
                    document.getElementById('interactive-latitude-hidden').value = correctionData.interactive_latitude || correctionData.latitude;
                }
            }
            
            if (correctionData.longitude) {
                document.getElementById('longitude-hidden').value = correctionData.longitude;
                if (document.getElementById('interactive-longitude-hidden')) {
                    document.getElementById('interactive-longitude-hidden').value = correctionData.interactive_longitude || correctionData.longitude;
                }
            }
            
            // Populate co-owners if any
            const coOwnersData = document.getElementById('correction_co_owners');
            if (coOwnersData && coOwnersData.value) {
                try {
                    const coOwners = JSON.parse(coOwnersData.value);
                    if (coOwners && coOwners.length > 0) {
                        coOwners.forEach((coOwner, index) => {
                            if (index === 0) {
                                // Populate first co-owner fields
                                const nameField = document.querySelector('[name="co_owners[0][name]"]');
                                const addressField = document.querySelector('[name="co_owners[0][address]"]');
                                if (nameField) nameField.value = coOwner.name || '';
                                if (addressField) addressField.value = coOwner.address || '';
                            } else {
                                // Add additional co-owners
                                addCoOwner();
                                const nameField = document.querySelector(`[name="co_owners[${index}][name]"]`);
                                const addressField = document.querySelector(`[name="co_owners[${index}][address]"]`);
                                if (nameField) nameField.value = coOwner.name || '';
                                if (addressField) addressField.value = coOwner.address || '';
                            }
                        });
                    }
                } catch (e) {
                    console.error('Error parsing co-owners data:', e);
                }
            }
            
            // Restore uploaded images if any
            if (correctionData.property_images) {
                try {
                    const propertyImages = JSON.parse(correctionData.property_images);
                    if (Array.isArray(propertyImages) && propertyImages.length > 0) {
                        console.log('Restoring property images:', propertyImages);
                        // Note: Full image restoration would require more complex implementation
                        // For now, we log that images were found
                    }
                } catch (e) {
                    console.error('Error parsing property images:', e);
                }
            }
            
            if (correctionData.id_image) {
                console.log('ID image found:', correctionData.id_image);
                // Note: Full image restoration would require more complex implementation
            }
            
            console.log('Form populated with correction data');
        }
        
        // Check if form is visible
        // ⭐ FORM SUBMIT HANDLER - Verify coordinates are included before submission
        const registrationForm = document.getElementById('registrationForm');
        if (registrationForm) {
            registrationForm.addEventListener('submit', function(e) {
                console.log('🔍 Form submission detected - Verifying polygon coordinates...');
                
                const coordField = document.getElementById('drawn-polygon-coordinates');
                if (!coordField) {
                    console.error('❌ CRITICAL ERROR: drawn-polygon-coordinates field not found!');
                    alert('Error: Polygon coordinate field not found. Please refresh the page and try again.');
                    e.preventDefault();
                    return false;
                }
                
                // Check if coordinates exist in the hidden field
                const coordValue = coordField.value.trim();
                if (!coordValue || coordValue === '' || coordValue === 'null') {
                    console.log('ℹ️ Form submission: No polygon coordinates detected');
                    console.log('   User may not have drawn a polygon, or coordinates were cleared.');
                    console.log('   Form will submit without polygon coordinates.');
                } else {
                    try {
                        const parsed = JSON.parse(coordValue);
                        if (Array.isArray(parsed) && parsed.length >= 3) {
                            console.log('✅ Form submission: Polygon coordinates VERIFIED');
                            console.log('   Points:', parsed.length);
                            console.log('   Coordinates will be saved to database');
                            console.log('   First point:', parsed[0]);
                            console.log('   Last point:', parsed[parsed.length - 1]);
                            
                            // Double-check the field value is still set (in case something cleared it)
                            if (coordField.value.trim() !== coordValue) {
                                console.error('❌ ERROR: Coordinate field value changed during form submission!');
                                coordField.value = coordValue; // Restore it
                            }
                        } else {
                            console.warn('⚠️ Form submission: Invalid coordinates format');
                            console.warn('   Expected array with 3+ points, got:', typeof parsed, parsed);
                        }
                    } catch (err) {
                        console.error('❌ Form submission: Invalid JSON in coordinates field:', err);
                        console.error('   Raw value:', coordValue.substring(0, 200));
                    }
                }
                
                // Log form submission to help debug
                console.log('📤 Form submitting...');
            });
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM Content Loaded');
            
            // Populate form with correction data if available
            <?php if ($correction_data): ?>
                populateFormWithCorrectionData();
            <?php endif; ?>
            
            const form = document.getElementById('registrationForm');
            if (form) {
                console.log('Form found:', form);
                console.log('Form display:', window.getComputedStyle(form).display);
                 console.log('Form visibility:', window.getComputedStyle(form).visibility);
                 console.log('Form sections count:', document.querySelectorAll('.form-section').length);
                 
                 // Check if form sections are visible
                 const sections = document.querySelectorAll('.form-section');
                 sections.forEach((section, index) => {
                     console.log(`Section ${index + 1}:`, section);
                     console.log(`Section ${index + 1} display:`, window.getComputedStyle(section).display);
                     console.log(`Section ${index + 1} visibility:`, window.getComputedStyle(section).visibility);
                 });
             } else {
                 console.error('Form not found!');
             }
             
            // Initialize map when DOM is loaded
            console.log('Initializing map...');
            setTimeout(function() {
                if (typeof initializeGoogleMap === 'function') {
                    initializeGoogleMap();
                } else {
                    console.error('initializeMap function not found');
                }
            }, 1000);
            
            // Additional fallback initialization
            setTimeout(function() {
                const mapContainer = document.getElementById('interactive-property-map');
                if (mapContainer && !window.map) {
                    console.log('Fallback map initialization...');
                    if (typeof initializeGoogleMap === 'function') {
                        initializeGoogleMap();
                    }
                }
            }, 2000);
             
            // Property info listeners removed - no longer needed
         });
         
         // ===========================
        // Form Validation
         // ===========================
         
         function validateAllPropertyFields() {
             // Get form values
             const classification = document.querySelector('select[name="classification"]')?.value || '-';
             const area = document.querySelector('input[name="area"]')?.value || '-';
             const pin = document.querySelector('input[name="pin"]')?.value || '-';
             const lotNo = document.querySelector('input[name="lot_no"]')?.value || '-';
             const propertyBarangay = document.querySelector('select[name="property_barangay"]')?.value || '-';
             const streetAddress = document.querySelector('input[name="street_address"]')?.value || '';
             
             // Update display elements
             document.getElementById('displayClassification').textContent = classification || '-';
             document.getElementById('displayArea').textContent = area ? area + ' sq.m' : '-';
             document.getElementById('displayPIN').textContent = pin || '-';
             document.getElementById('displayLotNo').textContent = lotNo || '-';
             
             // Build location string
             let location = '';
             if (streetAddress) {
                 location += streetAddress + ', ';
             }
             if (propertyBarangay) {
                 location += propertyBarangay + ', Bago City, Negros Occidental';
             }
             document.getElementById('displayLocation').textContent = location || '-';
         }
         
        // Function removed - no longer needed
         
         // Function to add revision-specific fields
         function addRevisionFields() {
             const actionSpecificFields = document.getElementById('actionSpecificFields');
             actionSpecificFields.innerHTML = `
                 <div class="alert alert-warning">
                     <h5><i class="fas fa-edit"></i> Revision Requirements</h5>
                     <div class="form-row">
                         <div class="form-group">
                             <label class="form-label required">Revision Reason</label>
                             <div class="input-group">
                                 <i class="fas fa-comment input-icon"></i>
                                 <select name="revision_reason" class="form-control" required onchange="handleRevisionReasonChange(this.value)">
                                     <option value="">-- Select Reason --</option>
                                     <option value="classification_change">Classification Change</option>
                                     <option value="owner_update">Owner Information Update</option>
                                 </select>
                             </div>
                         </div>
                     </div>
                 </div>
             `;
             actionSpecificFields.style.display = 'block';
         }
         
         // Function to handle revision reason change
         function handleRevisionReasonChange(reason) {
             const revisionReasonField = document.getElementById('revision_reason');
             
             // Update hidden field for revision reason
             if (revisionReasonField) {
                 revisionReasonField.value = reason;
             }
             
             // For classification change, we'll use the main classification from land appraisal
             if (reason === 'classification_change') {
                 // Get the main classification value and set it as the new classification
                 const mainClassification = document.querySelector('select[name="classification"]');
                 const newClassificationField = document.getElementById('new_classification');
                 
                 if (mainClassification && newClassificationField) {
                     // Convert to lowercase to match the expected format
                     const classificationValue = mainClassification.value.toLowerCase();
                     newClassificationField.value = classificationValue;
                     
                 }
             } else {
                 // Clear new classification for other revision reasons
                 const newClassificationField = document.getElementById('new_classification');
                 if (newClassificationField) {
                     newClassificationField.value = '';
                 }
             }
         }
         
         // Function to update new classification hidden field
         function updateNewClassification(classification) {
             const newClassificationField = document.getElementById('new_classification');
             if (newClassificationField) {
                 newClassificationField.value = classification;
             }
         }
         
         // Function to update new classification from main classification dropdown
         function updateNewClassificationFromMain(classification) {
             const newClassificationField = document.getElementById('new_classification');
             const revisionReasonField = document.getElementById('revision_reason');
             
             // Only update if we're in revision mode with classification change
             if (newClassificationField && revisionReasonField && revisionReasonField.value === 'classification_change') {
                 // Convert to lowercase to match the expected format
                 const classificationValue = classification.toLowerCase();
                 newClassificationField.value = classificationValue;
                 
                 console.log('Updated new classification from main dropdown:', classificationValue);
             }
         }
         
         
         // Function to add consolidation-specific fields
         function addConsolidationFields() {
             const actionSpecificFields = document.getElementById('actionSpecificFields');
             actionSpecificFields.innerHTML = `
                 <div class="alert alert-info">
                     <h5><i class="fas fa-compress-arrows-alt"></i> Consolidation Details</h5>
                     <div class="form-row">
                         <div class="form-group">
                             <label class="form-label required">Number of Properties to Consolidate</label>
                             <div class="input-group">
                                 <i class="fas fa-hashtag input-icon"></i>
                                 <input type="number" name="consolidation_count" class="form-control" min="2" max="5" placeholder="Enter number of properties" required>
                             </div>
                         </div>
                         <div class="form-group">
                             <label class="form-label required">Consolidation Plan Number</label>
                             <div class="input-group">
                                 <i class="fas fa-map input-icon"></i>
                                 <input type="text" name="consolidation_plan" class="form-control" placeholder="Enter consolidation plan number" required>
                             </div>
                         </div>
                         <div class="form-group">
                             <label class="form-label">Surveyor Name</label>
                             <div class="input-group">
                                 <i class="fas fa-user-tie input-icon"></i>
                                 <input type="text" name="consolidation_surveyor" class="form-control" placeholder="Enter surveyor name">
                             </div>
                         </div>
                     </div>
                     <div class="form-row">
                         <div class="form-group">
                             <label class="form-label">Consolidation Date</label>
                             <div class="input-group">
                                 <i class="fas fa-calendar input-icon"></i>
                                 <input type="date" name="consolidation_date" class="form-control">
                             </div>
                         </div>
                         <div class="form-group">
                             <label class="form-label">Approval Number</label>
                             <div class="input-group">
                                 <i class="fas fa-certificate input-icon"></i>
                                 <input type="text" name="consolidation_approval" class="form-control" placeholder="Enter approval number">
                             </div>
                         </div>
                         <div class="form-group">
                             <!-- Empty space -->
                         </div>
                     </div>
                 </div>
             `;
             actionSpecificFields.style.display = 'block';
         }
         
         
         // ===========================
         // Building Area Calculation
         // ===========================
         
         function calculateTotalArea() {
             const area1st = parseFloat(document.querySelector('input[name="area_1st_floor"]')?.value || 0);
             const area2nd = parseFloat(document.querySelector('input[name="area_2nd_floor"]')?.value || 0);
             const area3rd = parseFloat(document.querySelector('input[name="area_3rd_floor"]')?.value || 0);
             const area4th = parseFloat(document.querySelector('input[name="area_4th_floor"]')?.value || 0);
             
             const totalArea = area1st + area2nd + area3rd + area4th;
             
             const totalAreaField = document.getElementById('total_area_calculated');
             if (totalAreaField) {
                 totalAreaField.value = totalArea.toFixed(2);
             }
             
             // Also update the main area field if it exists
             const mainAreaField = document.querySelector('input[name="area"]');
             if (mainAreaField && totalArea > 0) {
                 mainAreaField.value = totalArea.toFixed(2);
             }
         }
         
         // Add event listeners for area calculation
         document.addEventListener('DOMContentLoaded', function() {
             const areaFields = [
                 'input[name="area_1st_floor"]',
                 'input[name="area_2nd_floor"]',
                 'input[name="area_3rd_floor"]',
                 'input[name="area_4th_floor"]'
             ];
             
             areaFields.forEach(selector => {
                 const field = document.querySelector(selector);
                 if (field) {
                     field.addEventListener('input', calculateTotalArea);
                     field.addEventListener('change', calculateTotalArea);
                 }
             });
             
             // Handle roof materials "Others" checkbox
             const roofOthersCheckbox = document.getElementById('roof_others');
             const roofOthersSpecify = document.getElementById('roof_others_specify');
             
             if (roofOthersCheckbox && roofOthersSpecify) {
                 roofOthersCheckbox.addEventListener('change', function() {
                     if (this.checked) {
                         roofOthersSpecify.style.display = 'block';
                     } else {
                         roofOthersSpecify.style.display = 'none';
                         roofOthersSpecify.querySelector('input').value = '';
                     }
                 });
             }
             
             // Handle additional properties area calculation
             setupAdditionalPropertyAreaCalculation();
         });
         
         // Function to setup area calculation for additional properties
         function setupAdditionalPropertyAreaCalculation() {
             // This will be called when additional properties are added
         }
         
         // Function to calculate total area for additional properties
         function calculateAdditionalTotalArea(propertyCount) {
             const area1st = parseFloat(document.querySelector(`input[name="additional_area_1st_floor_${propertyCount}"]`)?.value || 0);
             const area2nd = parseFloat(document.querySelector(`input[name="additional_area_2nd_floor_${propertyCount}"]`)?.value || 0);
             const area3rd = parseFloat(document.querySelector(`input[name="additional_area_3rd_floor_${propertyCount}"]`)?.value || 0);
             const area4th = parseFloat(document.querySelector(`input[name="additional_area_4th_floor_${propertyCount}"]`)?.value || 0);
             
             const totalArea = area1st + area2nd + area3rd + area4th;
             
             const totalAreaField = document.getElementById(`additional_total_area_calculated_${propertyCount}`);
             if (totalAreaField) {
                 totalAreaField.value = totalArea.toFixed(2);
             }
         }
         
         // Function to handle additional property roof "Others" checkbox
         function setupAdditionalRoofOthersHandler(propertyCount) {
             const roofOthersCheckbox = document.getElementById(`additional_roof_others_${propertyCount}`);
             const roofOthersSpecify = document.getElementById(`additional_roof_others_specify_${propertyCount}`);
             
             if (roofOthersCheckbox && roofOthersSpecify) {
                 roofOthersCheckbox.addEventListener('change', function() {
                     if (this.checked) {
                         roofOthersSpecify.style.display = 'block';
                     } else {
                         roofOthersSpecify.style.display = 'none';
                         roofOthersSpecify.querySelector('input').value = '';
                     }
                 });
             }
         }
         
        // Duplicate validation function removed
         
        // Old manage property dropdown code removed
         
                          // ===========================
         // Map Initialization
         // ===========================
         
         // Bago City bounds
         const bagoBounds = L.latLngBounds(
             [10.45, 122.80], // Southwest
             [10.56, 122.97]  // Northeast
         );
         
         // Barangay boundaries (more accurate polygons for each barangay in Bago City)
         const barangayBoundaries = {
             "ABUANAN": [
                 [10.5377, 122.8384], [10.5377, 122.8484], [10.5477, 122.8484], [10.5477, 122.8384]
             ],
             "ALIANZA": [
                 [10.5450, 122.8450], [10.5450, 122.8550], [10.5550, 122.8550], [10.5550, 122.8450]
             ],
             "ATIPULUAN": [
                 [10.5300, 122.8300], [10.5300, 122.8400], [10.5400, 122.8400], [10.5400, 122.8300]
             ],
             "BACONG-MONTILLA": [
                 [10.5400, 122.8400], [10.5400, 122.8500], [10.5500, 122.8500], [10.5500, 122.8400]
             ],
             "BAGROY": [
                 [10.5350, 122.8350], [10.5350, 122.8450], [10.5450, 122.8450], [10.5450, 122.8350]
             ],
             "BALINGASAG": [
                 [10.5500, 122.8500], [10.5500, 122.8600], [10.5600, 122.8600], [10.5600, 122.8500]
             ],
             "BINUBUHAN": [
                 [10.5250, 122.8250], [10.5250, 122.8350], [10.5350, 122.8350], [10.5350, 122.8250]
             ],
             "BUSAY": [
                 [10.5450, 122.8450], [10.5450, 122.8550], [10.5550, 122.8550], [10.5550, 122.8450]
             ],
             "CALUMANGAN": [
                 [10.5400, 122.8400], [10.5400, 122.8500], [10.5500, 122.8500], [10.5500, 122.8400]
             ],
             "CARIDAD": [
                 [10.5350, 122.8350], [10.5350, 122.8450], [10.5450, 122.8450], [10.5450, 122.8350]
             ],
             "DON JORGE L. ARANETA": [
                 [10.5300, 122.8300], [10.5300, 122.8400], [10.5400, 122.8400], [10.5400, 122.8300]
             ],
             "DULAO": [
                 [10.5450, 122.8450], [10.5450, 122.8550], [10.5550, 122.8550], [10.5550, 122.8450]
             ],
             "ILIJAN": [
                 [10.5250, 122.8250], [10.5250, 122.8350], [10.5350, 122.8350], [10.5350, 122.8250]
             ],
             "LAG-ASAN": [
                 [10.5500, 122.8500], [10.5500, 122.8600], [10.5600, 122.8600], [10.5600, 122.8500]
             ],
             "MA-AO BO": [
                 [10.5350, 122.8350], [10.5350, 122.8450], [10.5450, 122.8450], [10.5450, 122.8350]
             ],
             "MAILUM": [
                 [10.4587, 122.9061], [10.4587, 122.9161], [10.4687, 122.9161], [10.4687, 122.9061]
             ],
             "MALINGIN": [
                 [10.5450, 122.8450], [10.5450, 122.8550], [10.5550, 122.8550], [10.5550, 122.8450]
             ],
             "NAPOLES": [
                 [10.4604, 122.8967], [10.4604, 122.9067], [10.4704, 122.9067], [10.4704, 122.8967]
             ],
             "PACOL": [
                 [10.5400, 122.8400], [10.5400, 122.8500], [10.5500, 122.8500], [10.5500, 122.8400]
             ],
             "POBLACION": [
                 [10.5377, 122.8384], [10.5377, 122.8484], [10.5477, 122.8484], [10.5477, 122.8384]
             ],
             "SAGASA": [
                 [10.5350, 122.8350], [10.5350, 122.8450], [10.5450, 122.8450], [10.5450, 122.8350]
             ],
             "SAMPNIT": [
                 [10.5251, 122.8546], [10.5251, 122.8646], [10.5351, 122.8646], [10.5351, 122.8546]
             ],
             "TABUNAN": [
                 [10.5300, 122.8300], [10.5300, 122.8400], [10.5400, 122.8400], [10.5400, 122.8300]
             ],
             "TALOC": [
                 [10.5450, 122.8450], [10.5450, 122.8550], [10.5550, 122.8550], [10.5550, 122.8450]
             ]
         };
         
         let map, currentBarangayBoundary, marker;
         let selectedCoordinates = null;
         let coordinateMarker = null;
         let coordinateDebounceTimer = null;
         let referenceDots = [];
         let lotShapePolygon = null;
         
        // Initialize Google Maps (alias for initializeMap)
        function initializeGoogleMap() {
            console.log('Initializing Google Map...');
            return initializeMap();
        }
        
        // Function to show pinpoint when barangay is selected
        function showBarangayPinpoint(barangayName) {
            if (!barangayName || barangayName === '' || barangayName === '-- Auto-filled from PIN --' || barangayName === '-- Select Barangay --') {
                return;
            }
            
            // Barangay coordinates from database
            const barangayCoordinates = {
                'POBLACION': {lat: 10.53633, lng: 122.83119},
                'BAGROY': {lat: 10.47723, lng: 122.87849},
                'BALINGASAG': {lat: 10.52863, lng: 122.84357},
                'BUSAY': {lat: 10.53710, lng: 122.89165},
                'CALUMANGAN': {lat: 10.51234, lng: 122.85678},
                'CARIDAD': {lat: 10.52345, lng: 122.86789},
                'DULAO': {lat: 10.53456, lng: 122.87890},
                'ILIJAN': {lat: 10.54567, lng: 122.88901},
                'LAG-ASAN': {lat: 10.55678, lng: 122.89012},
                'MA-AO BO': {lat: 10.56789, lng: 122.90123},
                'DON JORGE L. ARANETA': {lat: 10.57890, lng: 122.91234},
                'MAILUM': {lat: 10.58901, lng: 122.92345},
                'MALINGIN': {lat: 10.59012, lng: 122.93456},
                'NAPOLES': {lat: 10.50123, lng: 122.94567},
                'PACOL': {lat: 10.51234, lng: 122.95678},
                'SAGASA': {lat: 10.52345, lng: 122.96789},
                'SAMPNIT': {lat: 10.53456, lng: 122.97890},
                'TABUNAN': {lat: 10.54567, lng: 122.98901},
                'TALOC': {lat: 10.55678, lng: 122.99012}
            };
            
            const coords = barangayCoordinates[barangayName];
            if (coords && window.map) {
                // Remove existing barangay marker
                if (window.barangayMarker) {
                    window.map.removeLayer(window.barangayMarker);
                }
                
                // Add new barangay marker
                window.barangayMarker = L.marker([coords.lat, coords.lng], {
                    icon: L.divIcon({
                        className: 'barangay-marker',
                        html: '<div style="width: 20px; height: 20px; background: #007bff; border: 3px solid #fff; border-radius: 50%; box-shadow: 0 2px 6px rgba(0,0,0,0.3);"></div>',
                        iconSize: [20, 20]
                    })
                }).addTo(window.map);
                
                // Center map on barangay
                window.map.setView([coords.lat, coords.lng], 15);
                
                console.log('Barangay pinpoint added for:', barangayName);
            }
        }
        
        // Initialize map when DOM is loaded
        function initializeMap() {
            console.log('Initializing map...');
            
            // Check if map is already initialized
            if (window.map && window.map._leaflet_id) {
                console.log('Map already initialized, skipping...');
                return window.map;
            }
            
            // Check if Leaflet is loaded
            if (typeof L === 'undefined') {
                console.error('Leaflet library not loaded!');
                return;
            }
             
             // Check if map container exists - try interactive map first, then fallback to property-map
             let mapContainer = document.getElementById('interactive-property-map');
             if (!mapContainer) {
                 mapContainer = document.getElementById('property-map');
             }
             if (!mapContainer) {
                 console.error('Map container not found!');
                 return;
             }
             
             console.log('Map container found:', mapContainer);
             
             // Check if container already has a map instance and remove it
             if (mapContainer._leaflet_id) {
                 console.log('Container already has a map, removing old instance...');
                 try {
                     // Get the map instance and remove it
                     const oldMap = mapContainer._leaflet_id;
                     if (window.map) {
                         window.map.remove();
                         window.map = null;
                     }
                 } catch (e) {
                     console.error('Error removing old map:', e);
                 }
             }
             
             // Initialize the map immediately
             try {
                 const mapId = mapContainer.id;
                 map = L.map(mapId).setView([10.5379, 122.8353], 13);
                 window.map = map; // Store globally
                 console.log('Map initialized successfully:', map);
                 
                // Enhanced Map Layers with Satellite Imagery
                // The system uses Property Identification Number (PIN) coordinates from the database
                // to anchor property reference points on the map. Google Hybrid provides
                // high-resolution satellite imagery with labels for accurate property visualization.
                
                // Google Satellite (using alternative free provider)
                const googleSatellite = L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', {
                    attribution: '© Google',
                    maxZoom: 20
                });
                
                // Google Hybrid (satellite with labels)
                const googleHybrid = L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
                    attribution: '© Google',
                    maxZoom: 20
                });
                
                // Google Terrain
                const googleTerrain = L.tileLayer('https://mt1.google.com/vt/lyrs=p&x={x}&y={y}&z={z}', {
                    attribution: '© Google',
                    maxZoom: 20
                });
                
                // Layer control with Google map options
                L.control.layers({
                    "🛰️ Google Hybrid": googleHybrid,
                    "🛰️ Google Satellite": googleSatellite,
                    "🗺️ Google Terrain": googleTerrain
                }).addTo(map);
                
                // Set Google Hybrid as default layer
                console.log('Adding Google Hybrid tiles...');
                googleHybrid.addTo(map);
                 
                 
                 
                 // Hide loading message
                 const mapLoading = document.getElementById('interactive-map-loading') || document.getElementById('map-loading');
                 if (mapLoading) {
                     mapLoading.style.display = 'none';
                     console.log('Loading message hidden');
                 }
                 
                 // Ensure map container is visible and properly sized
                 mapContainer.style.display = 'block';
                 mapContainer.style.height = '500px';
                 mapContainer.style.width = '100%';
                 console.log('Map container styled:', mapContainer.style.cssText);
                 
                 // Set map bounds to Bago City
                 const bagoBounds = L.latLngBounds(
                     L.latLng(10.3, 122.6),
                     L.latLng(10.8, 123.0)
                 );
                 map.setMaxBounds(bagoBounds);
                 map.setMinZoom(10);
                 
                 // Add a test marker to confirm map is working
                 const testMarker = L.marker([10.5379, 122.8353]).addTo(map);
                 testMarker.bindPopup('Bago City Center - Map is working!').openPopup();
                 console.log('Test marker added to confirm map functionality');
                 
                 
                 // Force map to invalidate size after a short delay
                 setTimeout(function() {
                     if (map) {
                         map.invalidateSize();
                         console.log('Map size invalidated');
                     }
                 }, 100);
                 
                 // ==============================================
                 // MANUAL DRAWING FUNCTIONALITY WITH LEAFLET DRAW
                 // ==============================================
                 
                 // Initialize drawing layer
                 window.drawnItems = new L.FeatureGroup();
                 map.addLayer(window.drawnItems);
                 
                 // Create drawing control (hidden by default, activated by button)
                 window.drawControl = new L.Control.Draw({
                     edit: {
                         featureGroup: window.drawnItems,
                         remove: true
                     },
                     draw: {
                         polygon: {
                             allowIntersection: false,
                             showArea: true,
                             metric: true,
                             shapeOptions: {
                                 color: '#ff0000',
                                 weight: 3,
                                 fillOpacity: 0.3
                             }
                         },
                         polyline: false,
                         rectangle: false,
                         circle: false,
                         marker: false,
                         circlemarker: false
                     }
                 });
                 
                 // Start drawing button event - Set up directly like land_registration.php
                 const startDrawingBtn = document.getElementById('start-drawing-btn');
                 if (startDrawingBtn) {
                     startDrawingBtn.addEventListener('click', function() {
                         console.log('✅ Start drawing clicked - initializing polygon drawing mode');
                         
                         // Add draw control to map
                         if (!map.hasLayer(window.drawControl)) {
                             map.addControl(window.drawControl);
                             console.log('✅ Draw control added to map');
                         }
                         
                         // Trigger polygon drawing mode and store the handler
                         window.activeDrawHandler = new L.Draw.Polygon(map, window.drawControl.options.draw.polygon);
                         window.activeDrawHandler.enable();
                         console.log('✅ Polygon drawing mode enabled - click on map to start drawing');
                         
                         // Show area display
                         const areaDisplay = document.getElementById('drawing-area-display');
                         if (areaDisplay) {
                             areaDisplay.style.display = 'block';
                         }
                         
                         // Get target area from input
                         const targetArea = parseFloat(document.getElementById('area_input').value) || 0;
                         const targetAreaDisplay = document.getElementById('target-area-display');
                         if (targetAreaDisplay) {
                             targetAreaDisplay.textContent = targetArea.toFixed(2);
                         }
                         
                         showNotification('Click on the map to start drawing your property shape. Complete the shape by clicking the first point again.', 'info');
                     });
                     console.log('✅ Start drawing button event listener attached');
                 } else {
                     console.warn('⚠️ Start drawing button not found during map initialization');
                 }
                 
                 // Initialize manual drawing for other buttons (Edit, Delete, Clear, Save)
                 setTimeout(function() {
                     if (typeof initializeManualDrawing === 'function') {
                         initializeManualDrawing();
                         console.log('✅ Manual drawing initialized');
                     } else {
                         console.error('❌ initializeManualDrawing function not found');
                     }
                 }, 100);
                 
                 // Mark map as loaded
                 const propertyMap = document.getElementById('property-map');
                 if (propertyMap) {
                     propertyMap.classList.add('loaded');
                 }
                 
                 // Return the initialized map
                 return map;
                 
             } catch (error) {
                 console.error('Error initializing map:', error);
                 // Show error message in the map container
                 const mapLoading = document.getElementById('interactive-map-loading') || document.getElementById('map-loading');
                 if (mapLoading) {
                     mapLoading.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error loading map: ' + error.message;
                     mapLoading.style.color = '#dc3545';
                 }
                 return null;
             }
         }

         // Automatic function with debouncing for real-time updates
         function showCoordinateMarkerAuto(coordString) {
             // Clear previous timer
             if (coordinateDebounceTimer) {
                 clearTimeout(coordinateDebounceTimer);
             }
             
             // Set new timer to show marker after 500ms of no typing
             coordinateDebounceTimer = setTimeout(function() {
                 showCoordinateMarker(coordString);
             }, 500);
         }

         // Function to show pinpoint marker when coordinates are entered
         function showCoordinateMarker(coordString) {
             if (!map || !coordString || coordString.trim() === '') {
                 return;
             }
             
             // Parse coordinates from string (format: "10.5379, 122.8353" or "10.5379,122.8353")
             const coords = coordString.split(',').map(c => parseFloat(c.trim()));
             
             if (coords.length !== 2 || isNaN(coords[0]) || isNaN(coords[1])) {
                 console.log('Invalid coordinate format');
                 return;
             }
             
             const lat = coords[0];
             const lng = coords[1];
             
             // Validate coordinates are reasonable for Bago City area
             if (lat < 10.4 || lat > 10.6 || lng < 122.8 || lng > 123.1) {
                 console.log('Coordinates outside Bago City area');
                 return;
             }
             
             // Remove existing coordinate marker if any
             if (coordinateMarker) {
                 map.removeLayer(coordinateMarker);
             }
             
             // Create custom pinpoint icon
             const pinIcon = L.divIcon({
                 className: 'coordinate-pin-marker',
                 html: `
                     <div style="position: relative;">
                         <div style="
                             background-color: #dc3545;
                             width: 30px;
                             height: 30px;
                             border-radius: 50% 50% 50% 0;
                             transform: rotate(-45deg);
                             border: 3px solid white;
                             box-shadow: 0 3px 6px rgba(0,0,0,0.4);
                             position: absolute;
                             left: -15px;
                             top: -30px;
                         ">
                             <div style="
                                 width: 12px;
                                 height: 12px;
                                 background-color: white;
                                 border-radius: 50%;
                                 position: absolute;
                                 top: 6px;
                                 left: 6px;
                             "></div>
                         </div>
                         <div style="
                             background-color: #dc3545;
                             width: 4px;
                             height: 10px;
                             position: absolute;
                             left: -2px;
                             top: -10px;
                         "></div>
                     </div>
                 `,
                 iconSize: [30, 40],
                 iconAnchor: [15, 40],
                 popupAnchor: [0, -40]
             });
             
             // Create marker
             coordinateMarker = L.marker([lat, lng], {
                 icon: pinIcon,
                 zIndexOffset: 1000 // Ensure it appears above other markers
             }).addTo(map);
             
             // Get property information for popup
             const pinInput = document.querySelector('input[name="pin"]');
             const barangaySelect = document.querySelector('select[name="property_barangay"]');
             const districtSelect = document.querySelector('select[name="property_district"]');
             const areaInput = document.querySelector('input[name="area"]');
             const classificationSelect = document.querySelector('select[name="classification"]');
             const ownerLnameInput = document.querySelector('input[name="last_name"]');
             const ownerFnameInput = document.querySelector('input[name="first_name"]');
             const ownerMnameInput = document.querySelector('input[name="middle_name"]');
             
             const pin = pinInput ? pinInput.value.trim() : '';
             const barangay = barangaySelect ? barangaySelect.options[barangaySelect.selectedIndex].text : '';
             const district = districtSelect ? districtSelect.options[districtSelect.selectedIndex].text : '';
             const area = areaInput ? areaInput.value : '';
             const classification = classificationSelect ? classificationSelect.options[classificationSelect.selectedIndex].text : '';
             const fname = ownerFnameInput ? ownerFnameInput.value.trim() : '';
             const mname = ownerMnameInput ? ownerMnameInput.value.trim() : '';
             const lname = ownerLnameInput ? ownerLnameInput.value.trim() : '';
             const ownerName = [fname, mname, lname].filter(n => n).join(' ') || 'Not specified';
             
             // Create popup content
             const popupContent = `
                 <div style="min-width: 200px;">
                     <div style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 8px; margin: -10px -10px 10px -10px; border-radius: 5px 5px 0 0;">
                         <h6 style="margin: 0; font-size: 14px; font-weight: bold;">
                             <i class="fas fa-map-pin"></i> Reference Point
                         </h6>
                     </div>
                     
                     <div style="padding: 5px 0;">
                         ${ownerName.trim() ? `<p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-user" style="color: #dc3545;"></i> Owner:</strong> ${ownerName.trim()}</p>` : ''}
                         ${pin ? `<p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-hashtag" style="color: #dc3545;"></i> PIN:</strong> ${pin}</p>` : ''}
                         ${classification && classification !== '-- Select Classification --' ? `<p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-tags" style="color: #dc3545;"></i> Classification:</strong> ${classification}</p>` : ''}
                         ${barangay && barangay !== '-- Select Property Barangay --' ? `<p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-map-marker-alt" style="color: #dc3545;"></i> Location:</strong> ${barangay}</p>` : ''}
                         ${area ? `<p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-ruler" style="color: #dc3545;"></i> Area:</strong> ${area} sq.m.</p>` : ''}
                         <p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-crosshairs" style="color: #dc3545;"></i> Coordinates:</strong><br>${lat.toFixed(6)}, ${lng.toFixed(6)}</p>
                     </div>
                     
                     <div style="background: #f8f9fa; padding: 6px; border-radius: 3px; margin-top: 8px;">
                         <p style="margin: 0; font-size: 10px; color: #666; text-align: center;">
                             <i class="fas fa-info-circle"></i> Starting point for property boundary
                         </p>
                     </div>
                 </div>
             `;
             
             // Bind popup and open it
             coordinateMarker.bindPopup(popupContent, {
                 maxWidth: 300,
                 className: 'coordinate-popup'
             }).openPopup();
             
             // Add click event to show reference dots and lot shape (only if boundary fields are filled)
             coordinateMarker.on('click', function() {
                 showReferenceDotsAndLotShape(lat, lng);
             });
             
             // Zoom to the marker location
             map.setView([lat, lng], 16, {
                 animate: true,
                 duration: 1
             });
             
             console.log(`Coordinate marker placed at: ${lat}, ${lng}`);
         }

         // Function to show reference dots and lot shape based on technical description
         function showReferenceDotsAndLotShape(centerLat, centerLng) {
             // Check if boundary fields are filled first
             const boundaryNorth = document.getElementById('boundary-north');
             const boundaryEast = document.getElementById('boundary-east');
             const boundarySouth = document.getElementById('boundary-south');
             const boundaryWest = document.getElementById('boundary-west');
             
             if (!boundaryNorth || !boundaryEast || !boundarySouth || !boundaryWest) {
                 console.log('Boundary fields not found');
                 return;
             }
             
             const northValue = boundaryNorth.value.trim();
             const eastValue = boundaryEast.value.trim();
             const southValue = boundarySouth.value.trim();
             const westValue = boundaryWest.value.trim();
             
             // Only proceed if at least one boundary is filled
             if (!northValue && !eastValue && !southValue && !westValue) {
                 console.log('No boundary data available');
                 return;
             }
             
             console.log('Showing reference dots and lot shape for coordinates:', centerLat, centerLng);
             
             // Clear existing reference dots and lot shape
             clearReferenceDots();
             
             // Add reference point marker
             const referenceDot = L.circleMarker([centerLat, centerLng], {
                 radius: 8,
                 fillColor: '#ff6b6b',
                 color: '#fff',
                 weight: 3,
                 opacity: 1,
                 fillOpacity: 0.8
             }).addTo(map);
             
             referenceDots.push(referenceDot);
             
             // Generate lot shape from technical description
             generateLotShapeFromDescription(centerLat, centerLng);
         }

         // Function to generate lot shape from technical description
         function generateLotShapeFromDescription(centerLat, centerLng) {
             const boundaryNorth = document.getElementById('boundary-north');
             const boundaryEast = document.getElementById('boundary-east');
             const boundarySouth = document.getElementById('boundary-south');
             const boundaryWest = document.getElementById('boundary-west');
             
             if (!boundaryNorth || !boundaryEast || !boundarySouth || !boundaryWest) {
                 return;
             }
             
             const northValue = boundaryNorth.value.trim();
             const eastValue = boundaryEast.value.trim();
             const southValue = boundarySouth.value.trim();
             const westValue = boundaryWest.value.trim();
             
             // Parse boundary values and generate polygon
             const coordinates = [];
             
             // Start from center and work outward based on boundary descriptions
             if (northValue && eastValue && southValue && westValue) {
                 // Parse distances (assuming format like "N 90° E, 40.00m")
                 const parseDistance = (value) => {
                     const match = value.match(/(\d+\.?\d*)\s*m/i);
                     return match ? parseFloat(match[1]) : 0;
                 };
                 
                 const northDist = parseDistance(northValue);
                 const eastDist = parseDistance(eastValue);
                 const southDist = parseDistance(southValue);
                 const westDist = parseDistance(westValue);
                 
                 if (northDist > 0 && eastDist > 0 && southDist > 0 && westDist > 0) {
                     // Convert meters to degrees (approximate)
                     const latDegreePerMeter = 1 / 111320;
                     const lngDegreePerMeter = 1 / (111320 * Math.cos(centerLat * Math.PI / 180));
                     
                     // Generate rectangular lot shape
                     const northOffset = northDist * latDegreePerMeter;
                     const southOffset = southDist * latDegreePerMeter;
                     const eastOffset = eastDist * lngDegreePerMeter;
                     const westOffset = westDist * lngDegreePerMeter;
                     
                     coordinates.push(
                         [centerLat + northOffset, centerLng - westOffset], // Northwest
                         [centerLat + northOffset, centerLng + eastOffset], // Northeast
                         [centerLat - southOffset, centerLng + eastOffset], // Southeast
                         [centerLat - southOffset, centerLng - westOffset]  // Southwest
                     );
                 }
             }
             
             // If we have coordinates, create the polygon
             if (coordinates.length >= 3) {
                 // Remove existing lot shape
                 if (lotShapePolygon) {
                     map.removeLayer(lotShapePolygon);
                 }
                 
                 // Create new lot shape polygon
                 lotShapePolygon = L.polygon(coordinates, {
                     color: '#007bff',
                     weight: 2,
                     fillColor: '#007bff',
                     fillOpacity: 0.2
                 }).addTo(map);
                 
                 // Add reference dots at each corner
                 coordinates.forEach((coord, index) => {
                     const cornerDot = L.circleMarker(coord, {
                         radius: 6,
                         fillColor: '#007bff',
                         color: '#fff',
                         weight: 2,
                         opacity: 1,
                         fillOpacity: 0.8
                     }).addTo(map);
                     
                     referenceDots.push(cornerDot);
                     
                     // Add corner labels
                     const cornerLabel = L.marker(coord, {
                         icon: L.divIcon({
                             className: 'corner-label',
                             html: `<div style="background: rgba(0,123,255,0.8); color: white; padding: 2px 6px; border-radius: 3px; font-size: 10px; font-weight: bold;">${index + 1}</div>`,
                             iconSize: [20, 15],
                             iconAnchor: [10, 7]
                         })
                     }).addTo(map);
                     
                     referenceDots.push(cornerLabel);
                 });
                 
                 // Fit map to show the entire lot shape
                 if (lotShapePolygon) {
                     map.fitBounds(lotShapePolygon.getBounds(), { padding: [20, 20] });
                 }
                 
                 console.log('Lot shape generated from technical description');
             }
         }

         // Function to clear reference dots
         function clearReferenceDots() {
             referenceDots.forEach(dot => {
                 if (map && dot) {
                     map.removeLayer(dot);
                 }
             });
             referenceDots = [];
             
             if (lotShapePolygon) {
                 map.removeLayer(lotShapePolygon);
                 lotShapePolygon = null;
             }
         }

         // Draw property boundaries from coordinates
         function drawPropertyBoundaries(boundaryCoords, property) {
             console.log('📐 Drawing property boundaries from coordinates');
             
             if (!Array.isArray(boundaryCoords) || boundaryCoords.length < 3) {
                 console.log('❌ Invalid boundary coordinates');
                 return;
             }
             
             // Remove existing property polygon if any
             if (window.propertyPolygon) {
                 map.removeLayer(window.propertyPolygon);
             }
             
             // Create property boundary polygon
             window.propertyPolygon = L.polygon(boundaryCoords, {
                 color: '#ff6b6b',
                 weight: 3,
                 fillColor: '#ff6b6b',
                 fillOpacity: 0.3
             }).addTo(map);
             
             // Add property marker at center
             const center = window.propertyPolygon.getBounds().getCenter();
             const propertyMarker = L.marker([center.lat, center.lng], {
                 icon: L.divIcon({
                     className: 'property-marker',
                     html: '<div style="background: #ff6b6b; color: white; padding: 5px 10px; border-radius: 20px; font-weight: bold; border: 2px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);">🏠</div>',
                     iconSize: [40, 40],
                     iconAnchor: [20, 40]
                 })
             }).addTo(map);
             
             // Fit map to show the entire property
             map.fitBounds(window.propertyPolygon.getBounds(), { padding: [20, 20] });
             
             console.log('✅ Property boundaries drawn successfully');
         }

         // ==============================================
         // MANUAL DRAWING FUNCTIONALITY
         // ==============================================
         function initializeManualDrawing() {
            console.log('Initializing manual drawing functionality...');
            
            // Check if drawing buttons exist
            const startDrawingBtn = document.getElementById('start-drawing-btn');
            if (!startDrawingBtn) {
                console.log('⚠️ Drawing buttons not found, skipping drawing initialization');
                return;
            }
            
            // Note: drawnItems and drawControl are already initialized in initializeMap()
            // We just need to set up the button event handlers here
            
            // Make sure drawnItems exists on the map (if not already added)
            if (!window.drawnItems || !map.hasLayer(window.drawnItems)) {
                if (!window.drawnItems) {
                    window.drawnItems = new L.FeatureGroup();
                }
                if (map && !map.hasLayer(window.drawnItems)) {
                    map.addLayer(window.drawnItems);
                    console.log('✅ Added drawnItems layer to map');
                }
            }
            
            // Make sure drawControl exists
            if (!window.drawControl) {
                console.error('❌ Draw control not initialized! It should be created in initializeMap()');
                return;
            }
            
            console.log('✅ Draw control and drawnItems are ready');
            
            // Note: Start drawing button event is now set up directly in initializeMap()
            // (above, right after creating drawControl) to match land_registration.php
            // This ensures it's attached immediately when map is ready
             
             // Edit shape button event
             const editShapeBtn = document.getElementById('edit-shape-btn');
             if (editShapeBtn) {
                 editShapeBtn.addEventListener('click', function() {
                     console.log('Edit shape clicked');
                     
                     if (window.drawnItems.getLayers().length === 0) {
                         showNotification('No shape to edit. Please draw a shape first.', 'warning');
                         return;
                     }
                     
                     // Enable edit mode
                     new L.EditToolbar.Edit(map, {
                         featureGroup: window.drawnItems
                     }).enable();
                     
                     showNotification('Edit mode enabled. Drag the vertices to adjust your shape.', 'info');
                 });
             }
             
             // Delete shape button event
             const deleteShapeBtn = document.getElementById('delete-shape-btn');
             if (deleteShapeBtn) {
                 deleteShapeBtn.addEventListener('click', function() {
                     console.log('Delete shape clicked');
                     
                     // Cancel any active drawing operation
                     if (window.activeDrawHandler) {
                         try {
                             window.activeDrawHandler.disable();
                             window.activeDrawHandler = null;
                         } catch (e) {
                             console.log('Error disabling draw handler:', e);
                         }
                     }
                     
                     // Clear drawn items
                     if (window.drawnItems) {
                         window.drawnItems.eachLayer(function(layer) {
                             map.removeLayer(layer);
                         });
                         window.drawnItems.clearLayers();
                     }
                     
                     // Remove locked polygon if exists
                     if (window.lockedPolygon) {
                         try {
                             map.removeLayer(window.lockedPolygon);
                             window.lockedPolygon = null;
                         } catch (e) {
                             console.log('Error removing locked polygon:', e);
                         }
                     }
                     
                    // Hide UI elements
                    document.getElementById('drawing-area-display').style.display = 'none';
                    const saveBtn = document.getElementById('save-drawn-shape-btn');
                    const editBtn = document.getElementById('edit-shape-btn');
                    const delBtn = document.getElementById('delete-shape-btn');
                    const startBtn = document.getElementById('start-drawing-btn');
                    if (saveBtn) saveBtn.style.display = 'none';
                    if (editBtn) editBtn.style.display = 'none';
                    if (delBtn) delBtn.style.display = 'none';
                    if (startBtn) startBtn.style.display = 'inline-block'; // Show start button again
                    
                    // Clear coordinates
                    const coordField = document.getElementById('drawn-polygon-coordinates');
                    if (coordField) {
                        coordField.value = '';
                    }
                    
                    // Clean up any active drawing handlers
                    try {
                        map.off(L.Draw.Event.DRAWVERTEX);
                        map.off(L.Draw.Event.DRAWSTART);
                        
                        // ⭐ Re-initialize drawnItems if needed
                        if (!window.drawnItems || !map.hasLayer(window.drawnItems)) {
                            window.drawnItems = new L.FeatureGroup();
                            map.addLayer(window.drawnItems);
                            console.log('✅ Re-initialized drawnItems layer');
                        }
                        
                        // Remove old draw control if it exists
                        if (window.drawControl) {
                            try {
                                map.removeControl(window.drawControl);
                            } catch (e) {
                                console.log('Error removing old draw control:', e);
                            }
                        }
                        
                        // ⭐ RE-CREATE drawing controls to allow new drawing
                        window.drawControl = new L.Control.Draw({
                            edit: {
                                featureGroup: window.drawnItems,
                                remove: true
                            },
                            draw: {
                                polygon: {
                                    allowIntersection: false,
                                    showArea: true,
                                    metric: true,
                                    shapeOptions: {
                                        color: '#ff0000',
                                        weight: 3,
                                        fillOpacity: 0.3
                                    }
                                },
                                polyline: false,
                                rectangle: false,
                                circle: false,
                                marker: false,
                                circlemarker: false
                            }
                        });
                        
                        console.log('✅ Drawing controls re-enabled');
                        
                    } catch (e) {
                        console.log('Draw control cleanup:', e);
                    }
                    
                    showNotification('Shape deleted successfully! You can now draw a new polygon.', 'success');
                 });
             }
             
             // Clear all button event
             document.getElementById('clear-all-btn').addEventListener('click', function() {
                    console.log('Clear all clicked');
                    
                    // Cancel any active drawing operation (dashed lines, partial shapes)
                    if (window.activeDrawHandler) {
                        try {
                            window.activeDrawHandler.disable();
                            window.activeDrawHandler = null;
                            console.log('Active drawing handler disabled');
                        } catch (e) {
                            console.log('Error disabling draw handler:', e);
                        }
                    }
                    
                    // Disable any active editing mode FIRST (this removes the white square vertex handles)
                    try {
                        if (window.editToolbar) {
                            window.editToolbar.disable();
                        }
                        // Fire events to stop all editing
                        map.fire('draw:editstop');
                        map.fire('draw:deletestop');
                        map.fire('draw:drawstop');
                    } catch (e) {
                        console.log('Error stopping edit mode:', e);
                    }
                    
                    // Remove each layer individually from the map first
                    if (window.drawnItems) {
                        window.drawnItems.eachLayer(function(layer) {
                            map.removeLayer(layer);
                        });
                        // Then clear the feature group
                        window.drawnItems.clearLayers();
                    }
                    
                    // Remove locked polygon if exists
                    if (window.lockedPolygon) {
                        try {
                            map.removeLayer(window.lockedPolygon);
                            window.lockedPolygon = null;
                        } catch (e) {
                            console.log('Error removing locked polygon:', e);
                        }
                    }
                    
                    // Remove all temporary drawing overlays (dashed lines, markers, white squares, etc.)
                    map.eachLayer(function(layer) {
                        // Remove all polygon, polyline, and path layers that are part of drawing
                        if (layer instanceof L.Polygon || layer instanceof L.Polyline) {
                            if (layer.options && (layer.options.color === '#3388ff' || !layer.options.permanent)) {
                                map.removeLayer(layer);
                            }
                        }
                        // Remove white square markers (vertex handles)
                        if (layer instanceof L.Marker) {
                            if (layer.options && layer.options.icon && layer.options.icon.options) {
                                // Remove markers that are part of drawing/editing (white squares)
                                if (layer.options.icon.options.className && 
                                    (layer.options.icon.options.className.includes('leaflet-edit-marker') || 
                                     layer.options.icon.options.className.includes('leaflet-vertex') ||
                                     layer.options.icon.options.className.includes('leaflet-draw-tooltip'))) {
                                    map.removeLayer(layer);
                                }
                            }
                            // Also check if it's a drawing marker by checking the icon element
                            if (layer._icon && layer._icon.className && 
                                (layer._icon.className.includes('leaflet-marker-icon') && 
                                 layer._icon.className.includes('leaflet-edit-marker'))) {
                                map.removeLayer(layer);
                            }
                        }
                        if (layer instanceof L.Path && layer.options && layer.options.interactive === false) {
                            map.removeLayer(layer);
                        }
                        // Remove drawing guide layers
                        if (layer._leaflet_id && layer._leaflet_id.toString().includes('guide')) {
                            map.removeLayer(layer);
                        }
                    });
                    
                    // AGGRESSIVE CLEANUP: Remove ALL white square vertex markers
                    // Method 1: Direct DOM selection and removal
                    const allVertexMarkers = document.querySelectorAll('.leaflet-marker-pane > *');
                    allVertexMarkers.forEach(function(element) {
                        if (element && element.style && 
                            (element.style.marginLeft === '-12px' || element.style.marginTop === '-12px' ||
                             element.className.includes('leaflet-marker-icon') ||
                             element.className.includes('leaflet-vertex') ||
                             element.className.includes('leaflet-edit'))) {
                            if (element.parentNode) {
                                element.parentNode.removeChild(element);
                            }
                        }
                    });
                    
                    // Method 2: Clear entire marker pane content (nuclear option for vertex markers)
                    setTimeout(function() {
                        const markerPane = document.querySelector('.leaflet-marker-pane');
                        if (markerPane) {
                            // Only remove editing-related markers, preserve other map markers
                            const allChildren = Array.from(markerPane.children);
                            allChildren.forEach(function(child) {
                                if (child.style && (child.style.marginLeft === '-12px' || child.style.marginTop === '-12px')) {
                                    markerPane.removeChild(child);
                                }
                            });
                        }
                    }, 50);
                    
                    // Remove any lingering tooltips, popups, and editing UI elements
                    const editMarkers = document.querySelectorAll('.leaflet-marker-icon.leaflet-edit-marker-selected, .leaflet-marker-icon.leaflet-edit-marker-middle, .leaflet-edit-marker, .leaflet-vertex-icon');
                    editMarkers.forEach(function(marker) {
                        if (marker && marker.parentNode) {
                            marker.parentNode.removeChild(marker);
                        }
                    });
                    
                    // Remove large white square tooltips and ALL drawing UI elements
                    const drawingUIElements = document.querySelectorAll(
                        '.leaflet-draw-tooltip, ' +
                        '.leaflet-draw-actions, ' +
                        '.leaflet-draw-toolbar, ' +
                        '.leaflet-popup, ' +
                        '.leaflet-tooltip, ' +
                        '.leaflet-draw-guide-dash, ' +
                        '[class*="leaflet-draw"]'
                    );
                    drawingUIElements.forEach(function(element) {
                        if (element && element.parentNode) {
                            element.parentNode.removeChild(element);
                        }
                    });
                    
                    // Remove tooltip containers
                    const tooltipContainers = document.querySelectorAll('.leaflet-tooltip-pane .leaflet-tooltip, .leaflet-marker-pane .leaflet-tooltip, .leaflet-popup-pane .leaflet-popup');
                    tooltipContainers.forEach(function(tooltip) {
                        if (tooltip && tooltip.parentNode) {
                            tooltip.parentNode.removeChild(tooltip);
                        }
                    });
                    
                    // Close any open popups on the map
                    if (map) {
                        map.closePopup();
                        map.eachLayer(function(layer) {
                            if (layer.closePopup) {
                                layer.closePopup();
                            }
                            if (layer.closeTooltip) {
                                layer.closeTooltip();
                            }
                        });
                    }
                        
                        // Hide UI elements
                        document.getElementById('drawing-area-display').style.display = 'none';
                        document.getElementById('save-drawn-shape-btn').style.display = 'none';
                        document.getElementById('edit-shape-btn').style.display = 'none';
                        document.getElementById('delete-shape-btn').style.display = 'none';
                        
                        // Clear stored coordinates
                        document.getElementById('drawn-polygon-coordinates').value = '';
                        
                        // Remove any active drawing handlers
                        try {
                            map.off(L.Draw.Event.DRAWVERTEX);
                            map.off(L.Draw.Event.DRAWSTART);
                            
                            // Remove draw control if it exists
                            if (window.drawControl) {
                                map.removeControl(window.drawControl);
                            }
                        } catch (e) {
                            console.log('Draw control cleanup:', e);
                        }
                        
                        // Re-initialize the draw control for fresh drawing
                        window.drawControl = new L.Control.Draw({
                            edit: {
                                featureGroup: window.drawnItems,
                                remove: true
                            },
                            draw: {
                                polygon: {
                                    allowIntersection: false,
                                    showArea: true,
                                    metric: true,
                                    shapeOptions: {
                                        color: '#ff0000',
                                        weight: 3,
                                        fillOpacity: 0.3
                                    }
                                },
                                polyline: false,
                                rectangle: false,
                                circle: false,
                                marker: false,
                                circlemarker: false
                            }
                        });
                        
                        // Force map to refresh and remove any cached layers
                        setTimeout(function() {
                            if (map) {
                                map.invalidateSize();
                                console.log('Map refreshed after clearing shapes');
                            }
                        }, 100);
                        
                        showNotification('All shapes cleared! Click "START DRAWING POLYGON" to draw again.', 'success');
                });
             
             // Save drawn shape button event
             const saveShapeBtn = document.getElementById('save-drawn-shape-btn');
             if (saveShapeBtn) {
                 saveShapeBtn.addEventListener('click', function() {
                     // Coordinates already saved in drawn-polygon-coordinates hidden field
                     showNotification('Shape saved successfully! The coordinates will be submitted with the form.', 'success');
                     saveShapeBtn.style.display = 'none';
                 });
             }
             
             // Add event listener to area input field for dynamic resizing
             const areaInputField = document.getElementById('area_input');
             if (areaInputField) {
                 areaInputField.addEventListener('input', function() {
                     console.log('Area changed:', this.value);
                     const newArea = parseFloat(this.value);
                     
                     // If there's already a drawn polygon, resize it to match the new area
                     if (window.lockedPolygon || (window.drawnItems && window.drawnItems.getLayers().length > 0)) {
                         resizeDrawnPolygonToArea(newArea);
                     }
                 });
             }
             
             // Function to resize drawn polygon to match target area
             function resizeDrawnPolygonToArea(targetArea) {
                 if (!targetArea || targetArea <= 0) return;
                 if (!map || typeof map === 'undefined') return;
                 
                 let polygonLayer = null;
                 let coordinates = null;
                 
                 // Check if there's a locked polygon
                 if (window.lockedPolygon && map.hasLayer(window.lockedPolygon)) {
                     polygonLayer = window.lockedPolygon;
                     const latlngs = polygonLayer.getLatLngs()[0];
                     coordinates = latlngs.map(latlng => [latlng.lat, latlng.lng]);
                 } 
                 // Check if there's a temporary polygon layer (during creation)
                 else if (window.tempPolygonLayer && map.hasLayer(window.tempPolygonLayer)) {
                     polygonLayer = window.tempPolygonLayer;
                     const latlngs = polygonLayer.getLatLngs();
                     const polygonLatLngs = Array.isArray(latlngs[0]) ? latlngs[0] : latlngs;
                     coordinates = polygonLatLngs.map(latlng => [latlng.lat, latlng.lng]);
                 }
                 // Check if there's a polygon in drawnItems
                 else if (window.drawnItems && window.drawnItems.getLayers().length > 0) {
                     polygonLayer = window.drawnItems.getLayers()[0];
                     const latlngs = polygonLayer.getLatLngs();
                     const polygonLatLngs = Array.isArray(latlngs[0]) ? latlngs[0] : latlngs;
                     coordinates = polygonLatLngs.map(latlng => [latlng.lat, latlng.lng]);
                 }
                 
                 if (!coordinates || coordinates.length < 3) return;
                 
                 // Ensure polygon is closed
                 const firstCoord = coordinates[0];
                 const lastCoord = coordinates[coordinates.length - 1];
                 if (Math.abs(lastCoord[0] - firstCoord[0]) > 1e-10 || Math.abs(lastCoord[1] - firstCoord[1]) > 1e-10) {
                     coordinates.push([firstCoord[0], firstCoord[1]]);
                 }
                 
                 // Calculate current area using turf
                 const normalizedCoords = [...coordinates];
                 const polygon = turf.polygon([normalizedCoords.map(coord => [coord[1], coord[0]])]);
                 const currentArea = turf.area(polygon);
                 
                 if (currentArea <= 0) return;
                 
                 // Calculate scale factor
                 const scaleFactor = Math.sqrt(targetArea / currentArea);
                 
                 // Get polygon center
                 const center = polygonLayer.getBounds().getCenter();
                 const centerLat = center.lat;
                 const centerLng = center.lng;
                 
                 // Resize polygon from center
                 const resizedCoordinates = coordinates.map(coord => {
                     const lat = coord[0];
                     const lng = coord[1];
                     
                     // Calculate offset from center
                     const latOffset = lat - centerLat;
                     const lngOffset = lng - centerLng;
                     
                     // Apply scale factor
                     const newLat = centerLat + (latOffset * scaleFactor);
                     const newLng = centerLng + (lngOffset * scaleFactor);
                     
                     return [newLat, newLng];
                 });
                 
                 // Remove closing point if it exists (we'll add it back)
                 if (resizedCoordinates.length > 0) {
                     const first = resizedCoordinates[0];
                     const last = resizedCoordinates[resizedCoordinates.length - 1];
                     if (Math.abs(first[0] - last[0]) < 1e-10 && Math.abs(first[1] - last[1]) < 1e-10) {
                         resizedCoordinates.pop();
                     }
                 }
                 
                 // Remove old polygon
                 if (window.lockedPolygon && map.hasLayer(window.lockedPolygon)) {
                     map.removeLayer(window.lockedPolygon);
                 }
                 if (window.drawnItems) {
                     window.drawnItems.clearLayers();
                 }
                 
                 // Create new polygon with resized coordinates
                 const newPolygon = L.polygon(resizedCoordinates, {
                     color: '#ff0000',
                     weight: 3,
                     fillColor: '#ff0000',
                     fillOpacity: 0.3,
                     interactive: false,
                     bubblingMouseEvents: false,
                     className: 'locked-polygon'
                 }).addTo(map);
                 
                 newPolygon.off();
                 if (newPolygon._path) {
                     newPolygon._path.style.pointerEvents = 'none';
                 }
                 
                 // Calculate actual area of resized polygon
                 const resizedNormalized = [...resizedCoordinates];
                 resizedNormalized.push([resizedCoordinates[0][0], resizedCoordinates[0][1]]);
                 const resizedPolygon = turf.polygon([resizedNormalized.map(coord => [coord[1], coord[0]])]);
                 const actualArea = turf.area(resizedPolygon);
                 
                 // Update display
                 if (document.getElementById('current-drawing-area')) {
                     document.getElementById('current-drawing-area').textContent = actualArea.toFixed(2);
                 }
                 if (document.getElementById('target-area-display')) {
                     document.getElementById('target-area-display').textContent = targetArea.toFixed(2);
                 }
                 
                const areaDifference = Math.abs(actualArea - targetArea);
                const percentDifference = targetArea > 0 ? (areaDifference / targetArea) * 100 : 0;
                
                // Update locked polygon reference
                 window.lockedPolygon = newPolygon;
                 
                 // Update coordinates in hidden field
                 const coordinatesForSave = resizedCoordinates.map(coord => [coord[0], coord[1]]);
                 const coordField = document.getElementById('drawn-polygon-coordinates');
                 if (coordField) {
                     coordField.value = JSON.stringify(coordinatesForSave);
                 }
                 
                 // Update center coordinates
                 const newCenter = newPolygon.getBounds().getCenter();
                 const latField = document.getElementById('interactive-latitude') || document.getElementById('latitude');
                 const lngField = document.getElementById('interactive-longitude') || document.getElementById('longitude');
                 
                 if (latField) latField.value = newCenter.lat.toFixed(6);
                 if (lngField) lngField.value = newCenter.lng.toFixed(6);
                 
                 // Update hidden fields
                 const latHiddenField = document.getElementById('latitude-hidden');
                 const lngHiddenField = document.getElementById('longitude-hidden');
                 const interactiveLatHiddenField = document.getElementById('interactive-latitude-hidden');
                 const interactiveLngHiddenField = document.getElementById('interactive-longitude-hidden');
                 
                 if (latHiddenField) latHiddenField.value = newCenter.lat.toFixed(6);
                 if (lngHiddenField) lngHiddenField.value = newCenter.lng.toFixed(6);
                 if (interactiveLatHiddenField) interactiveLatHiddenField.value = newCenter.lat.toFixed(6);
                 if (interactiveLngHiddenField) interactiveLngHiddenField.value = newCenter.lng.toFixed(6);
                 
                 console.log('Polygon resized to match area:', targetArea, 'sqm. Actual area:', actualArea.toFixed(2), 'sqm');
             }
             
             // Event when drawing is created (polygon closed)
             map.on(L.Draw.Event.CREATED, function (event) {
                 const layer = event.layer;
                 
                 console.log('✅ Polygon drawing completed and closed!');
                 
                 // Clear the active draw handler
                 if (window.activeDrawHandler) {
                     window.activeDrawHandler = null;
                 }
                 
                 // Clear previous drawings
                 window.drawnItems.clearLayers();
                 
                 // Add the new drawing
                 window.drawnItems.addLayer(layer);
                 
                // Get coordinates
                const latlngs = layer.getLatLngs()[0];
                let coordinates = latlngs.map(latlng => [latlng.lat, latlng.lng]);
                
                // Ensure polygon is closed (first and last points are the same) for Turf.js
                if (coordinates.length > 0) {
                    const first = coordinates[0];
                    const last = coordinates[coordinates.length - 1];
                    if (Math.abs(first[0] - last[0]) > 1e-9 || Math.abs(first[1] - last[1]) > 1e-9) {
                        coordinates.push([first[0], first[1]]); // Close the polygon
                    }
                }
                 
                 // Calculate area using turf
                 const normalizedCoords = [...coordinates];
                 const polygon = turf.polygon([normalizedCoords.map(coord => [coord[1], coord[0]])]);
                 let area = turf.area(polygon); // Returns area in square meters
                 let finalCoordinates = coordinates;
                 
                 // Get target area
                 const targetArea = parseFloat(document.getElementById('area_input').value) || 0;
                 
                 // If target area is set, automatically resize the polygon to match it
                 if (targetArea > 0 && area > 0) {
                     // Calculate scale factor to match target area
                     const scaleFactor = Math.sqrt(targetArea / area);
                     
                     // Get polygon center
                     const bounds = layer.getBounds();
                     const center = bounds.getCenter();
                     const centerLat = center.lat;
                     const centerLng = center.lng;
                     
                     // Resize polygon from center
                     finalCoordinates = coordinates.map(coord => {
                         const lat = coord[0];
                         const lng = coord[1];
                         
                         // Calculate offset from center
                         const latOffset = lat - centerLat;
                         const lngOffset = lng - centerLng;
                         
                         // Apply scale factor
                         const newLat = centerLat + (latOffset * scaleFactor);
                         const newLng = centerLng + (lngOffset * scaleFactor);
                         
                         return [newLat, newLng];
                     });
                     
                     // Recalculate area with resized coordinates
                     const resizedNormalized = [...finalCoordinates];
                     if (resizedNormalized.length > 0) {
                         const first = resizedNormalized[0];
                         const last = resizedNormalized[resizedNormalized.length - 1];
                         if (Math.abs(first[0] - last[0]) > 1e-10 || Math.abs(first[1] - last[1]) > 1e-10) {
                             resizedNormalized.push([first[0], first[1]]);
                         }
                     }
                     const resizedPolygon = turf.polygon([resizedNormalized.map(coord => [coord[1], coord[0]])]);
                     area = turf.area(resizedPolygon);
                     
                     // Update the layer with resized coordinates
                     layer.setLatLngs([finalCoordinates.map(coord => L.latLng(coord[0], coord[1]))]);
                 }
                 
                 // Display current area
                 const currentAreaDisplay = document.getElementById('current-drawing-area');
                 if (currentAreaDisplay) {
                     currentAreaDisplay.textContent = area.toFixed(2);
                 }
                 const areaDisplay = document.getElementById('drawing-area-display');
                 if (areaDisplay) {
                     areaDisplay.style.display = 'block';
                 }
                 
                 const targetAreaDisplay = document.getElementById('target-area-display');
                 if (targetAreaDisplay) {
                     targetAreaDisplay.textContent = targetArea.toFixed(2);
                 }
                 
                // Check if area matches (within 5% tolerance)
                const areaDifference = Math.abs(area - targetArea);
                const percentDifference = targetArea > 0 ? (areaDifference / targetArea * 100) : 0;
                
               // ⭐ CRITICAL: AUTOMATICALLY SAVE coordinates to hidden field
                const coordField = document.getElementById('drawn-polygon-coordinates');
                if (!coordField) {
                    console.error('❌ CRITICAL ERROR: drawn-polygon-coordinates field not found!');
                    alert('Error: Cannot save polygon coordinates. Please refresh the page.');
                    return;
                }
                
                // Convert coordinates to JSON string (use finalCoordinates which may be resized)
                const coordinatesJSON = JSON.stringify(finalCoordinates);
                
                // Save to hidden field
                coordField.value = coordinatesJSON;
                
                // Verify it was saved correctly
                if (coordField.value === coordinatesJSON) {
                    console.log('✅ Coordinates SUCCESSFULLY saved to hidden field');
                    console.log('   Points:', finalCoordinates.length);
                    console.log('   JSON length:', coordinatesJSON.length, 'characters');
                    console.log('   First point:', finalCoordinates[0]);
                    console.log('   Last point:', finalCoordinates[finalCoordinates.length - 1]);
                    console.log('   ⭐ These coordinates will be submitted with the form');
                    
                    // Verify the field is part of the form
                    const form = document.getElementById('registrationForm');
                    if (form) {
                        if (form.contains(coordField)) {
                            console.log('✅ Hidden field is properly attached to form - WILL be submitted');
                        } else {
                            console.error('❌ CRITICAL ERROR: Hidden field is NOT inside the form!');
                            console.error('   Field parent:', coordField.parentElement);
                            console.error('   Form element:', form);
                            // Try to move it into the form as a last resort
                            form.appendChild(coordField);
                            console.log('   ⚠️ Attempted to move field into form');
                        }
                    }
                    
                    // Set a data attribute to verify later
                    coordField.setAttribute('data-polygon-saved', 'true');
                    coordField.setAttribute('data-point-count', finalCoordinates.length);
                    
                } else {
                    console.error('❌ ERROR: Failed to save coordinates to hidden field!');
                    console.error('   Attempted to save:', coordinatesJSON.substring(0, 100));
                    console.error('   Field value after save:', coordField.value.substring(0, 100));
                }
                
                // ⭐ AUTOMATICALLY LOCK THE POLYGON - No more editing!
                // Remove ALL edit handlers, markers, and interactive elements FIRST
                map.removeLayer(layer); // Remove the original editable layer completely
                window.drawnItems.removeLayer(layer); // Remove from drawnItems
                
                // Remove ALL vertex markers, dots, and squares
                map.eachLayer(function(mapLayer) {
                    // Remove all marker icons (red dots, green squares, white squares)
                    if (mapLayer instanceof L.Marker) {
                        map.removeLayer(mapLayer);
                    }
                    // Remove all edit handles and vertices
                    if (mapLayer._icon && mapLayer._icon.className && 
                        (mapLayer._icon.className.includes('leaflet-marker-icon') || 
                         mapLayer._icon.className.includes('leaflet-vertex') ||
                         mapLayer._icon.className.includes('leaflet-edit'))) {
                        map.removeLayer(mapLayer);
                    }
                });
                
                // Remove vertex markers from DOM directly (nuclear option)
                setTimeout(function() {
                    const allMarkers = document.querySelectorAll(
                        '.leaflet-marker-icon, ' +
                        '.leaflet-vertex-icon, ' +
                        '.leaflet-edit-marker, ' +
                        '.leaflet-marker-pane > *'
                    );
                    allMarkers.forEach(function(marker) {
                        if (marker && marker.parentNode) {
                            marker.parentNode.removeChild(marker);
                        }
                    });
                }, 50);
                
                // Create a CLEAN locked polygon with NO interactive elements (use finalCoordinates which may be resized)
                const lockedPolygon = L.polygon(finalCoordinates, {
                    color: '#ff0000', // Red color to show it's saved (same as land_registration.php)
                    weight: 3,
                    fillColor: '#ff0000',
                    fillOpacity: 0.3,
                    interactive: false, // Make it non-interactive (locked)
                    bubblingMouseEvents: false, // Disable all mouse events
                    className: 'locked-polygon' // Custom class for identification
                }).addTo(map);
                
                // Disable ALL interactions on the locked polygon
                lockedPolygon.off(); // Remove all event listeners
                if (lockedPolygon._path) {
                    lockedPolygon._path.style.pointerEvents = 'none';
                }
                
                // Add locked icon popup (only shows on click of area, not vertices)
                lockedPolygon.bindPopup(`
                    <div style="font-family: Arial, sans-serif;">
                        <h6 style="margin: 0 0 8px 0; color: #ff0000;">
                            <i class="fas fa-lock"></i> Property Boundary Saved & Locked
                        </h6>
                        <p style="margin: 3px 0;"><strong>Area:</strong> ${area.toFixed(2)} sq.m.</p>
                        <p style="margin: 3px 0;"><strong>Target:</strong> ${targetArea.toFixed(2)} sq.m.</p>
                        <p style="margin: 3px 0;"><strong>Difference:</strong> ${percentDifference.toFixed(1)}%</p>
                        <p style="margin: 8px 0 0 0; font-size: 11px; color: #666;">
                            <i class="fas fa-check-circle"></i> Boundary is locked and cannot be moved
                        </p>
                    </div>
                `);
                     
                     // Store locked polygon reference
                     window.lockedPolygon = lockedPolygon;
                     
                     // ⭐ HIDE edit/delete buttons (only show delete to start over if needed)
                     document.getElementById('save-drawn-shape-btn').style.display = 'none'; // Already auto-saved
                     document.getElementById('edit-shape-btn').style.display = 'none'; // No editing allowed
                     document.getElementById('delete-shape-btn').style.display = 'inline-block'; // Allow redraw if needed
                     
                     // ⭐ DISABLE drawing controls (prevent new drawings)
                     if (window.drawControl) {
                         map.removeControl(window.drawControl);
                         console.log('✅ Drawing controls removed - polygon is locked');
                     }
                     
                     // ⭐ AUTO-POPULATE BOUNDARY LINES FROM DRAWN POLYGON (use finalCoordinates which may be resized)
                     try {
                         populateReferencePointFromPolygon(finalCoordinates);
                         populateBoundaryLinesFromPolygon(finalCoordinates);
                     } catch (populateError) {
                         console.error('Error populating reference point or boundary lines from polygon:', populateError);
                     }
                     
                     // ⭐ Show success notification with lock icon
                     showNotification('✅ Boundary saved and locked! Area: ' + area.toFixed(2) + ' sq.m. - No more editing allowed', 'success');
                     
                     console.log('🔒 Polygon is now LOCKED and SAVED. Cannot be moved or edited.');
             });
             
             // Event when drawing is edited
             map.on(L.Draw.Event.EDITED, function (event) {
                 const layers = event.layers;
                 layers.eachLayer(function (layer) {
                     const latlngs = layer.getLatLngs()[0];
                     const coordinates = latlngs.map(latlng => [latlng.lat, latlng.lng]);
                     
                     // Recalculate area
                     const polygon = turf.polygon([coordinates.map(coord => [coord[1], coord[0]])]);
                     const area = turf.area(polygon);
                     
                     // Update display
                     document.getElementById('current-drawing-area').textContent = area.toFixed(2);
                     
                     // Save updated coordinates
                     document.getElementById('drawn-polygon-coordinates').value = JSON.stringify(coordinates);
                     
                     showNotification('Shape updated! New area: ' + area.toFixed(2) + ' sq.m.', 'info');
                 });
             });
             
             // Event when drawing is deleted
             map.on(L.Draw.Event.DELETED, function (event) {
                 document.getElementById('drawing-area-display').style.display = 'none';
                 document.getElementById('save-drawn-shape-btn').style.display = 'none';
                 document.getElementById('drawn-polygon-coordinates').value = '';
                 showNotification('Shape deleted', 'info');
             });
             
             // Keyboard shortcuts for drawing
             document.addEventListener('keydown', function(e) {
                 // ESC key - Cancel current drawing operation
                 if (e.key === 'Escape') {
                     if (window.drawnItems.getLayers().length > 0) {
                         console.log('ESC pressed - canceling operation');
                     }
                 }
                 
                 // Delete key - Delete selected shape
                 if ((e.key === 'Delete' || e.key === 'Backspace') && e.target.tagName !== 'INPUT' && e.target.tagName !== 'TEXTAREA') {
                     e.preventDefault();
                     if (window.drawnItems.getLayers().length > 0) {
                         if (confirm('Delete the drawn shape?')) {
                             document.getElementById('delete-shape-btn').click();
                         }
                     }
                 }
             });
             
             console.log('✅ Manual drawing functionality initialized');
         }

         // Generate approximate boundary from area
         function generateApproximateBoundary(centerLat, centerLng, area, property) {
             console.log('📐 Generating approximate boundary from area');
             
             // Calculate approximate dimensions (assuming square shape)
             const sideLength = Math.sqrt(area); // in meters
             const latOffset = sideLength / 111320; // Convert meters to degrees
             const lngOffset = sideLength / (111320 * Math.cos(centerLat * Math.PI / 180));
             
             // Create square boundary coordinates
             const boundaryCoords = [
                 [centerLat - latOffset, centerLng - lngOffset], // Southwest
                 [centerLat - latOffset, centerLng + lngOffset], // Southeast
                 [centerLat + latOffset, centerLng + lngOffset], // Northeast
                 [centerLat + latOffset, centerLng - lngOffset]  // Northwest
             ];
             
             // Draw the approximate boundary
             drawPropertyBoundaries(boundaryCoords, property);
             
             console.log('✅ Approximate boundary generated');
         }

         // Generate map from property data
         function generateMapFromPropertyData(property) {
             console.log('🗺️ Generating map from property data');
             
             // Ensure map is initialized
             if (!map) {
                 console.log('⚠️ Map not initialized, initializing now...');
                 initializeMap();
             }
             
             // Clear existing layers
             clearMapElements();
             
             // Use property coordinates or accurate barangay coordinates as fallback
             let centerLat = property.latitude;
             let centerLng = property.longitude;
             
             if (!centerLat || !centerLng) {
                 centerLat = property.barangay_lat;
                 centerLng = property.barangay_lng;
             }
             
             // If still no coordinates, try to get from accurate barangay database
             if (!centerLat || !centerLng) {
                 const barangayData = barangayCoordinates[property.barangay?.toUpperCase()];
                 if (barangayData) {
                     centerLat = barangayData.lat;
                     centerLng = barangayData.lng;
                     console.log('📍 Using accurate barangay coordinates:', centerLat, centerLng);
                 }
             }
             
             if (!centerLat || !centerLng) {
                 console.log('❌ No coordinates available for property');
                 return;
             }
             
             console.log('📍 Property coordinates:', centerLat, centerLng);
             
             // Center map on property location
             map.setView([centerLat, centerLng], 18);
             
             // Add property marker
             const propertyMarker = L.marker([centerLat, centerLng], {
                 icon: L.divIcon({
                     className: 'property-marker',
                     html: '<div style="background: #ff6b6b; color: white; padding: 5px 10px; border-radius: 20px; font-weight: bold; border: 2px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);">🏠</div>',
                     iconSize: [40, 40],
                     iconAnchor: [20, 40]
                 })
             }).addTo(map);
             
             // Add property popup with accuracy information
             const popupContent = `
                 <div style="font-family: Arial, sans-serif; line-height: 1.4;">
                     <h4 style="margin: 0 0 8px 0; color: #2a3f54; font-size: 16px;">Property: ${property.pin}</h4>
                     <div style="margin-bottom: 6px;">
                         <strong>Lot No:</strong> ${property.lot_no || 'N/A'}
                     </div>
                     <div style="margin-bottom: 6px;">
                         <strong>Area:</strong> ${property.area || 'N/A'} sq.m.
                     </div>
                     <div style="margin-bottom: 6px;">
                         <strong>Barangay:</strong> ${property.barangay || 'N/A'}
                     </div>
                     <div style="margin-bottom: 6px;">
                         <strong>Coordinates:</strong> ${centerLat.toFixed(6)}, ${centerLng.toFixed(6)}
                     </div>
                     <div style="margin-bottom: 6px;">
                         <strong>Accuracy:</strong> ±50 meters
                     </div>
                     <div style="margin-bottom: 6px;">
                         <strong>Source:</strong> ${property.latitude && property.longitude ? 'Property coordinates' : 'Barangay center'}
                     </div>
                 </div>
             `;
             
             propertyMarker.bindPopup(popupContent);
             
             // Draw property boundaries if available
             if (property.boundaries && Array.isArray(property.boundaries) && property.boundaries.length > 0) {
                 drawPropertyBoundaries(property.boundaries, property);
             } else if (property.area) {
                 // Generate approximate boundary from area
                 generateApproximateBoundary(centerLat, centerLng, property.area, property);
             }
             
             // Show map section
             const mapSection = document.getElementById('interactive-map-section');
             if (mapSection) {
                 mapSection.style.display = 'block';
                 mapSection.scrollIntoView({ behavior: 'smooth' });
             }
             
         }

         // Function to clear map elements
         function clearMapElements() {
             // Clear coordinate marker
             if (coordinateMarker) {
                 map.removeLayer(coordinateMarker);
                 coordinateMarker = null;
             }
             
             // Clear reference dots and lot shape
             clearReferenceDots();
             
             // Clear property polygon
             if (window.propertyPolygon) {
                 map.removeLayer(window.propertyPolygon);
                 window.propertyPolygon = null;
             }
             
             // Clear any existing markers
             if (marker) {
                 map.removeLayer(marker);
                 marker = null;
             }
         }

         // Google Maps helper functions
         function clearAllOverlays() {
             // Clear all existing overlays from the map
             if (map && map.overlays) {
                 map.overlays.forEach(overlay => {
                     overlay.setMap(null);
                 });
                 map.overlays = [];
             }
         }

         function updateGoogleMapsAreaAndCoordinates(overlay, type) {
             let area = 0;
             let coordinates = '';
             
             if (type === 'polygon') {
                 const path = overlay.getPath();
                 const areaInSqM = google.maps.geometry.spherical.computeArea(path);
                 area = areaInSqM;
                 
                 // Convert to coordinate string
                 const coords = [];
                 for (let i = 0; i < path.getLength(); i++) {
                     const point = path.getAt(i);
                     coords.push(`${point.lat()},${point.lng()}`);
                 }
                 coordinates = coords.join(';');
                 
             } else if (type === 'rectangle') {
                 const bounds = overlay.getBounds();
                 const ne = bounds.getNorthEast();
                 const sw = bounds.getSouthWest();
                 const areaInSqM = google.maps.geometry.spherical.computeArea([
                     new google.maps.LatLng(ne.lat(), sw.lng()),
                     new google.maps.LatLng(ne.lat(), ne.lng()),
                     new google.maps.LatLng(sw.lat(), ne.lng()),
                     new google.maps.LatLng(sw.lat(), sw.lng())
                 ]);
                 area = areaInSqM;
                 coordinates = `${ne.lat()},${ne.lng()};${ne.lat()},${sw.lng()};${sw.lat()},${sw.lng()};${sw.lat()},${ne.lng()}`;
             }
             
             // Update form fields
             const areaField = document.querySelector('input[name="area"]');
             if (areaField) {
                 areaField.value = area.toFixed(2);
             }
             
             // Store coordinates for form submission
             const coordsField = document.querySelector('input[name="coordinates"]') || document.getElementById('coordinates');
             if (coordsField) {
                 coordsField.value = coordinates;
             }
         }

         // Initialize map when DOM is loaded
        // Barangay coordinates from database
        const barangayCoordinates = {
            'POBLACION': {lat: 10.53633, lng: 122.83119},
            'BAGROY': {lat: 10.47723, lng: 122.87849},
            'BALINGASAG': {lat: 10.52863, lng: 122.84357},
            'BUSAY': {lat: 10.53710, lng: 122.89165},
            'CALUMANGAN': {lat: 10.55950, lng: 122.88468},
            'CARIDAD': {lat: 10.48460, lng: 122.89427},
            'DULAO': {lat: 10.55787, lng: 122.96048},
            'LAG-ASAN': {lat: 10.51967, lng: 122.84563},
            'MALINGIN': {lat: 10.51065, lng: 122.92283},
            'NAPOLES': {lat: 10.51722, lng: 122.89300},
            'PACOL': {lat: 10.50202, lng: 122.85760},
            'SAGASA': {lat: 10.46547, lng: 122.89444},
            'SAMPNIT': {lat: 10.53848, lng: 122.85661},
            'TABUNAN': {lat: 10.57018, lng: 122.93799},
            'TALOC': {lat: 10.57821, lng: 122.90961},
            'ABUANAN': {lat: 10.52795, lng: 122.98467},
            'ALIANZA': {lat: 10.47199, lng: 122.92417},
            'ATIPULUAN': {lat: 10.51030, lng: 122.94939},
            'BACONG-MONTILLA': {lat: 10.52336, lng: 123.03887},
            'BINUBUHAN': {lat: 10.53000, lng: 122.83000},
            'ILIJAN': {lat: 10.44645, lng: 123.04298},
            'MA-AO BO': {lat: 10.48761, lng: 122.99443},
            'DON JORGE L. ARANETA': {lat: 10.46139, lng: 122.94751},
            'MAILUM': {lat: 10.46999, lng: 123.04834}
        };

        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded, initializing map...');
            initializeMap();
        });

         // Function to update area and GeoJSON coordinates
         function updateAreaAndGeojson(layer) {
             if (!layer) return;
             
             try {
                 // Calculate area using Turf.js
                 let area = 0;
                 let coordinates = '';
                 
                 if (layer instanceof L.Polygon) {
                     const coordinates_array = layer.getLatLngs()[0].map(latlng => [latlng.lng, latlng.lat]);
                     coordinates_array.push(coordinates_array[0]); // Close the polygon
                     
                     const polygon = turf.polygon([coordinates_array]);
                     area = turf.area(polygon);
                     
                     // Format coordinates for display
                     coordinates = coordinates_array.map(coord => `${coord[1].toFixed(6)}, ${coord[0].toFixed(6)}`).join('; ');
                     
                 } else if (layer instanceof L.Rectangle) {
                     const bounds = layer.getBounds();
                     const southwest = bounds.getSouthWest();
                     const northeast = bounds.getNorthEast();
                     
                     const coordinates_array = [
                         [southwest.lng, southwest.lat],
                         [northeast.lng, southwest.lat],
                         [northeast.lng, northeast.lat],
                         [southwest.lng, northeast.lat],
                         [southwest.lng, southwest.lat]
                     ];
                     
                     const polygon = turf.polygon([coordinates_array]);
                     area = turf.area(polygon);
                     
                     coordinates = coordinates_array.map(coord => `${coord[1].toFixed(6)}, ${coord[0].toFixed(6)}`).join('; ');
                     
                 } else if (layer instanceof L.Marker) {
                     const latlng = layer.getLatLng();
                     coordinates = `${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
                     area = 0; // Markers don't have area
                 }
                 
                 // Update area field
                 const areaField = document.querySelector('input[name="area"]');
                 if (areaField && area > 0) {
                     areaField.value = Math.round(area);
                 }
                 
                 // Update coordinates field
                 const coordsField = document.getElementById('coordinates') || document.getElementById('interactive-coordinates');
                 if (coordsField) {
                     coordsField.value = coordinates;
                 }
                 
                 // Update hidden form fields for submission
                 const latField = document.getElementById('interactive-latitude') || document.getElementById('latitude');
                 const lngField = document.getElementById('interactive-longitude') || document.getElementById('longitude');
                 const latHiddenField = document.getElementById('interactive-latitude-hidden');
                 const lngHiddenField = document.getElementById('interactive-longitude-hidden');
                 
                 if (layer instanceof L.Marker) {
                     const latlng = layer.getLatLng();
                     if (latField) latField.value = latlng.lat.toFixed(6);
                     if (lngField) lngField.value = latlng.lng.toFixed(6);
                     if (latHiddenField) latHiddenField.value = latlng.lat.toFixed(6);
                     if (lngHiddenField) lngHiddenField.value = latlng.lng.toFixed(6);
                 } else {
                     // For polygons and rectangles, use the centroid
                     let center;
                     if (layer instanceof L.Polygon) {
                         center = layer.getBounds().getCenter();
                     } else if (layer instanceof L.Rectangle) {
                         center = layer.getBounds().getCenter();
                     }
                     
                     if (center) {
                         if (latField) latField.value = center.lat.toFixed(6);
                         if (lngField) lngField.value = center.lng.toFixed(6);
                         if (latHiddenField) latHiddenField.value = center.lat.toFixed(6);
                         if (lngHiddenField) lngHiddenField.value = center.lng.toFixed(6);
                     }
                 }
                 
                 console.log('Area and coordinates updated:', { area: Math.round(area), coordinates });
                 
             } catch (error) {
                 console.error('Error updating area and coordinates:', error);
             }
         }

     // Generate polygon from area function
     function generatePolygonFromArea() {
         console.log('Square polygon generation disabled - Use Survey-Guided Boundary Drawing instead');
         
         // Square polygon generation disabled
         // Use the Survey-Guided Boundary Drawing system to create property boundaries
         
         showNotification('Please use the Survey-Guided Boundary Drawing system to plot your property shape.', 'info');
     }

    function getBarangayCenter(barangayName) {
        if (window.barangayDatabase && window.barangayDatabase[barangayName]) {
            return window.barangayDatabase[barangayName];
        }
        // Fallback to local barangayCoordinates if window.barangayDatabase is not set or doesn't contain the barangay
        if (barangayCoordinates[barangayName]) {
            return barangayCoordinates[barangayName];
        }
        console.warn(`Barangay center not found for ${barangayName}`);
        return null;
    }



     // Function to check if polygon is within barangay boundaries
     function isPolygonInBarangay(polygon, barangayName) {
         if (!barangayBoundaries[barangayName]) return true; // Allow if no boundary defined
         
         const barangayPolygon = L.polygon(barangayBoundaries[barangayName]);
         const polygonBounds = polygon.getBounds();
         const barangayBounds = barangayPolygon.getBounds();
         
         // Check if the polygon bounds are within the barangay bounds
         return barangayBounds.contains(polygonBounds);
     }
     
     // Function to check if rectangle is within barangay boundaries
     function isRectangleInBarangay(rectangle, barangayName) {
         if (!barangayBoundaries[barangayName]) return true; // Allow if no boundary defined
         
         const barangayPolygon = L.polygon(barangayBoundaries[barangayName]);
         const rectangleBounds = rectangle.getBounds();
         const barangayBounds = barangayPolygon.getBounds();
         
         // Check if the rectangle bounds are within the barangay bounds
         return barangayBounds.contains(rectangleBounds);
     }
     
     // Function to adjust shape to fit within barangay boundaries and match input area
     function adjustShapeToBarangayAndArea(originalLayer, barangayName, targetArea) {
         if (!barangayBoundaries[barangayName]) return null;
         
         const barangayPolygon = L.polygon(barangayBoundaries[barangayName]);
         const barangayBounds = barangayPolygon.getBounds();
         const barangayCenter = barangayBounds.getCenter();
         
         // Calculate the scale factor to match the target area
         const originalArea = turf.area(originalLayer.toGeoJSON());
         const scaleFactor = Math.sqrt(targetArea / originalArea);
         
         // Get the center of the original shape
         const originalCenter = originalLayer.getBounds().getCenter();
         
         // Calculate the maximum allowed size within barangay bounds
         const barangayWidth = barangayBounds.getWest() - barangayBounds.getEast();
         const barangayHeight = barangayBounds.getNorth() - barangayBounds.getSouth();
         const maxDimension = Math.min(Math.abs(barangayWidth), Math.abs(barangayHeight)) * 0.8; // 80% of barangay size
         
         // Calculate the side length for a square with the target area
         const targetSideLength = Math.sqrt(targetArea);
         
         // Convert square meters to degrees (approximate)
         const latDegreePerMeter = 1 / 111320;
         const lngDegreePerMeter = 1 / (111320 * Math.cos(barangayCenter.lat * Math.PI / 180));
         
         const latDelta = (targetSideLength * latDegreePerMeter) / 2;
         const lngDelta = (targetSideLength * lngDegreePerMeter) / 2;
         
         // Check if the calculated size fits within barangay bounds
         const maxLatDelta = Math.abs(barangayHeight) * 0.4; // 40% of barangay height
         const maxLngDelta = Math.abs(barangayWidth) * 0.4; // 40% of barangay width
         
         const finalLatDelta = Math.min(latDelta, maxLatDelta);
         const finalLngDelta = Math.min(lngDelta, maxLngDelta);
         
         // Create a square polygon centered in the barangay
         const adjustedCoords = [
             [barangayCenter.lat - finalLatDelta, barangayCenter.lng - finalLngDelta],
             [barangayCenter.lat - finalLatDelta, barangayCenter.lng + finalLngDelta],
             [barangayCenter.lat + finalLatDelta, barangayCenter.lng + finalLngDelta],
             [barangayCenter.lat + finalLatDelta, barangayCenter.lng - finalLngDelta]
         ];
         
         // Create the adjusted polygon
         const adjustedPolygon = L.polygon(adjustedCoords, {
             color: '#007bff',
             weight: 2,
             fillColor: '#007bff',
             fillOpacity: 0.3
         });
         
         // Verify the adjusted polygon is within barangay bounds
         if (isPolygonInBarangay(adjustedPolygon, barangayName)) {
             return adjustedPolygon;
         }
         
         // If still not within bounds, create a smaller polygon
         const smallerLatDelta = finalLatDelta * 0.7;
         const smallerLngDelta = finalLngDelta * 0.7;
         
         const smallerCoords = [
             [barangayCenter.lat - smallerLatDelta, barangayCenter.lng - smallerLngDelta],
             [barangayCenter.lat - smallerLatDelta, barangayCenter.lng + smallerLngDelta],
             [barangayCenter.lat + smallerLatDelta, barangayCenter.lng + smallerLngDelta],
             [barangayCenter.lat + smallerLatDelta, barangayCenter.lng - smallerLngDelta]
         ];
         
         const smallerPolygon = L.polygon(smallerCoords, {
             color: '#007bff',
             weight: 2,
             fillColor: '#007bff',
             fillOpacity: 0.3
         });
         
         return smallerPolygon;
     }

     // Function to update area and geojson
     function updateAreaAndGeojson(layer) {
         const area = turf.area(layer.toGeoJSON());
         const areaInSqm = Math.round(area);
         
         // Update the area field with the calculated area
         const areaField = document.querySelector('input[name="area"]');
         if (areaField) {
             areaField.value = areaInSqm;
         }
         
         // Update coordinates with the center of the drawn shape
         const center = layer.getBounds().getCenter();
         const latField = document.getElementById('interactive-latitude') || document.getElementById('latitude');
         const lngField = document.getElementById('interactive-longitude') || document.getElementById('longitude');
         
         if (latField) latField.value = center.lat.toFixed(6);
         if (lngField) lngField.value = center.lng.toFixed(6);
         
         // Update hidden fields for form submission
         const latHiddenField = document.getElementById('latitude-hidden');
         const lngHiddenField = document.getElementById('longitude-hidden');
         const interactiveLatHiddenField = document.getElementById('interactive-latitude-hidden');
         const interactiveLngHiddenField = document.getElementById('interactive-longitude-hidden');
         
         if (latHiddenField) latHiddenField.value = center.lat.toFixed(6);
         if (lngHiddenField) lngHiddenField.value = center.lng.toFixed(6);
         if (interactiveLatHiddenField) interactiveLatHiddenField.value = center.lat.toFixed(6);
         if (interactiveLngHiddenField) interactiveLngHiddenField.value = center.lng.toFixed(6);
         
         // Store coordinates
         selectedCoordinates = { lat: center.lat, lng: center.lng };
         
         // Remove existing marker
         if (marker) {
             map.removeLayer(marker);
         }
         
         // Add new marker at center
         marker = L.marker([center.lat, center.lng]).addTo(map);
         
         
         // Show submit registration button after polygon is drawn
         showSubmitRegistrationButton();
     }
     
     // Function to show submit registration button
     function showSubmitRegistrationButton() {
         const submitSection = document.getElementById('submit-registration-section');
         if (submitSection) {
             submitSection.style.display = 'block';
             submitSection.scrollIntoView({ behavior: 'smooth' });
         }
     }
     
    // Function to submit registration with polygon data
    window.submitRegistrationWithPolygon = function() {
        // Validate that we have coordinates
        const latField = document.getElementById('interactive-latitude') || document.getElementById('latitude');
        const lngField = document.getElementById('interactive-longitude') || document.getElementById('longitude');
        
        if (!latField.value || !lngField.value) {
            return;
        }
        
        // Validate that we have an area
        const areaField = document.querySelector('input[name="area"]');
        if (!areaField.value || parseFloat(areaField.value) <= 0) {
            return;
        }
        
        // Show confirmation dialog
        if (confirm('Are you sure you want to submit this building registration with the drawn property boundary? This action cannot be undone.')) {
            // Disable the polygon submit button to prevent double submissions
            const polygonBtn = document.querySelector('button[onclick="submitRegistrationWithPolygon()"]');
            if (polygonBtn) {
                polygonBtn.disabled = true;
                polygonBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
            }
            
            // Also disable the regular submit button
            const submitBtn = document.getElementById('submit-building-registration');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 8px;"></i> Submitting...';
            }
            
            // Submit the form
            document.getElementById('registrationForm').submit();
        }
    }

     // Function to generate polygon from coordinates and area
     function generatePolygonFromCoordinates() {
         console.log('Square polygon generation disabled - Use Survey-Guided Boundary Drawing instead');
         
         // Square polygon generation disabled
         // Use the Survey-Guided Boundary Drawing system to create property boundaries
         
         showNotification('Please use the Survey-Guided Boundary Drawing system to plot your property shape.', 'info');
     }

     // Function to reload map
     function reloadMap() {
         console.log('Reloading map...');
         
         // Check if map exists and destroy it
         if (map) {
             map.remove();
             console.log('Existing map removed');
         }
         
         // Show loading message
         const mapLoading = document.getElementById('map-loading');
         if (mapLoading) {
             mapLoading.style.display = 'flex';
             mapLoading.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Reloading map...';
             mapLoading.style.color = '#666';
         }
         
         // Reinitialize map after a short delay
         setTimeout(function() {
             initializeGoogleMap();
         }, 500);
     }
         
                   // Show mapping section function (for manual triggering if needed)
          window.showMappingSection = function() {
              // Hide the registration form
              document.getElementById('registrationForm').style.display = 'none';
              // Show the mapping section
              document.getElementById('mapping-section').style.display = 'block';
              // Initialize map when section is shown
              if (!map) {
                  initializeGoogleMap();
              }
              // Scroll to mapping section
              document.getElementById('mapping-section').scrollIntoView({ behavior: 'smooth' });
          };
          
          // Clear coordinates function
          function clearCoordinates() {
                      const latField = document.getElementById('latitude-hidden');
        const lngField = document.getElementById('longitude-hidden');
              const interactiveLatField = document.getElementById('interactive-latitude');
              const interactiveLngField = document.getElementById('interactive-longitude');
              
              // Clear visible fields
              if (latField) latField.value = '';
              if (lngField) lngField.value = '';
              if (interactiveLatField) interactiveLatField.value = '';
              if (interactiveLngField) interactiveLngField.value = '';
              
              // Clear hidden fields for form submission
              const latHiddenField = document.getElementById('latitude-hidden');
              const lngHiddenField = document.getElementById('longitude-hidden');
              const interactiveLatHiddenField = document.getElementById('interactive-latitude-hidden');
              const interactiveLngHiddenField = document.getElementById('interactive-longitude-hidden');
              
              if (latHiddenField) latHiddenField.value = '';
              if (lngHiddenField) lngHiddenField.value = '';
              if (interactiveLatHiddenField) interactiveLatHiddenField.value = '';
              if (interactiveLngHiddenField) interactiveLngHiddenField.value = '';
              
              if (marker) {
                  map.removeLayer(marker);
                  marker = null;
              }
              
              selectedCoordinates = null;
              
              // Hide submit registration button when coordinates are cleared
              const submitSection = document.getElementById('submit-registration-section');
              if (submitSection) {
                  submitSection.style.display = 'none';
              }
              
                     }
           
           // Submit land registration function
           window.submitLandRegistration = function() {
               const registrationId = <?php echo isset($registration_id) ? $registration_id : 'null'; ?>;
               
               if (!registrationId) {
                   return;
               }
               
               // Show confirmation dialog
               if (confirm('Are you sure you want to submit this land registration? This action cannot be undone.')) {
                   // Send request to submit the registration
                   fetch('submit_land_registration.php', {
                       method: 'POST',
                       headers: {
                           'Content-Type': 'application/json',
                       },
                       body: JSON.stringify({
                           registration_id: registrationId
                       })
                   })
                   .then(response => response.json())
                   .then(data => {
                       if (data.success) {
                           // Disable submit button
                           document.querySelector('button[onclick="submitLandRegistration()"]').disabled = true;
                           document.querySelector('button[onclick="submitLandRegistration()"]').innerHTML = '<i class="fas fa-check"></i> Registration Submitted';
                           
                           // Show final success message
                           setTimeout(() => {
                               alert('Land registration has been submitted successfully! Your registration is now pending for admin approval.');
                               window.location.href = 'property_selection.php';
                           }, 2000);
                       } else {
                       }
                   })
                   .catch(error => {
                       console.error('Error:', error);
                   });
               }
           };
           
           // Save coordinates function
          function saveCoordinates() {
                      const latitude = document.getElementById('latitude-hidden').value;
        const longitude = document.getElementById('longitude-hidden').value;
              
              if (!latitude || !longitude) {
                  return;
              }
              
              // Send coordinates to server to update the registration
              const registrationId = <?php echo isset($registration_id) ? $registration_id : 'null'; ?>;
              
              if (!registrationId) {
                  return;
              }
              
              fetch('update_coordinates.php', {
                  method: 'POST',
                  headers: {
                      'Content-Type': 'application/json',
                  },
                  body: JSON.stringify({
                      registration_id: registrationId,
                      latitude: latitude,
                      longitude: longitude
                  })
              })
              .then(response => response.json())
              .then(data => {
                  if (data.success) {
                      // Disable save button after successful save
                      document.getElementById('save-coordinates').disabled = true;
                      document.getElementById('save-coordinates').innerHTML = '<i class="fas fa-check"></i> Coordinates Saved';
                      
                      // Show the Submit Land button
                      document.getElementById('submit-land-section').style.display = 'block';
                  } else {
                  }
              })
              .catch(error => {
                  console.error('Error:', error);
              });
          }
         
         // Calculate totals when values change
         document.addEventListener('DOMContentLoaded', function() {
            const areaInput = document.querySelector('input[name="area"]');
            const unitValueInput = document.querySelector('input[name="unit_value"]');
            const baseMarketValueInput = document.querySelector('input[name="base_market_value"]');
            const totalAreaInput = document.querySelector('input[name="total_area"]');
            const totalBaseMarketValueInput = document.querySelector('input[name="total_base_market_value"]');
            
            function calculateLandTotals() {
                if (!areaInput || !unitValueInput || !totalAreaInput || !baseMarketValueInput || !totalBaseMarketValueInput) {
                    return;
                }
                
                const area = parseFloat(areaInput.value) || 0;
                const unitValue = parseFloat(unitValueInput.value) || 0;
                const baseMarketValue = area * unitValue;
                
                totalAreaInput.value = area.toFixed(2);
                baseMarketValueInput.value = baseMarketValue.toFixed(2);
                totalBaseMarketValueInput.value = baseMarketValue.toFixed(2);
            }
            
            if (areaInput) {
                areaInput.addEventListener('input', calculateLandTotals);
            }
            if (unitValueInput) {
                unitValueInput.addEventListener('input', calculateLandTotals);
            }
            
            // Calculate improvement totals
            const improvementNumberInput = document.querySelector('input[name="improvement_number"]');
            const improvementUnitValueInput = document.querySelector('input[name="improvement_unit_value"]');
            const improvementMarketValueInput = document.querySelector('input[name="improvement_market_value"]');
            const totalImprovementValueInput = document.querySelector('input[name="total_improvement_value"]');
            
            function calculateImprovementTotals() {
                if (!improvementNumberInput || !improvementUnitValueInput || !improvementMarketValueInput || !totalImprovementValueInput) {
                    return;
                }
                
                const number = parseFloat(improvementNumberInput.value) || 0;
                const unitValue = parseFloat(improvementUnitValueInput.value) || 0;
                const marketValue = number * unitValue;
                
                improvementMarketValueInput.value = marketValue.toFixed(2);
                totalImprovementValueInput.value = marketValue.toFixed(2);
            }
            
            if (improvementNumberInput) {
                improvementNumberInput.addEventListener('input', calculateImprovementTotals);
            }
            if (improvementUnitValueInput) {
                improvementUnitValueInput.addEventListener('input', calculateImprovementTotals);
            }
             
                                // Initialize map and event listeners if mapping section exists (after form submission)
         if (document.getElementById('mapping-section')) {
             // Add event listener for clear coordinates button
             const clearCoordinatesBtn = document.getElementById('clear-coordinates');
             if (clearCoordinatesBtn) {
                 clearCoordinatesBtn.addEventListener('click', clearCoordinates);
             }
             
             // Add event listener for save coordinates button
             const saveCoordinatesBtn = document.getElementById('save-coordinates');
             if (saveCoordinatesBtn) {
                 saveCoordinatesBtn.addEventListener('click', saveCoordinates);
             }
             
             // Initialize map if it hasn't been initialized yet
             if (!map) {
                 initializeGoogleMap();
             }
             
             // Drawing event listeners are now set up in initializeGoogleMap() to avoid duplicates
         }
         
         // Handle barangay selection for map functionality
         document.addEventListener('change', function(e) {
             if (e.target.matches('select[name="property_barangay"]')) {
                 const brgyOption = e.target.options[e.target.selectedIndex];
                 
                 if (brgyOption.value) {
                     const brgyName = brgyOption.text.trim();
                     
                     // Show the new map button
                     const showMapButton = document.getElementById('show-map-for-barangay-button');
                     if (showMapButton) {
                         showMapButton.style.display = 'inline-block';
                     }
                     
                 } else {
                     // Hide the map button if no barangay selected
                     const showMapButton = document.getElementById('show-map-for-barangay-button');
                     if (showMapButton) {
                         showMapButton.style.display = 'none';
                     }
                 }
             }
         });
         
         // Function to focus map on specific barangay
         function focusMapOnBarangay(barangayName) {
             if (!map) {
                 console.error('Map not available');
                 return;
             }
             
             // Remove previous barangay boundary
             if (currentBarangayBoundary) {
                 map.removeLayer(currentBarangayBoundary);
             }
             
             // Add new barangay boundary
             if (barangayBoundaries[barangayName]) {
                 currentBarangayBoundary = L.polygon(barangayBoundaries[barangayName], {
                     color: '#28a745',
                     weight: 3,
                     fillColor: '#28a745',
                     fillOpacity: 0.2
                 }).addTo(map);
                 
                 // Fit map to barangay boundary with some padding
                 const bounds = currentBarangayBoundary.getBounds();
                 map.fitBounds(bounds, { padding: [20, 20] });
                 
                 // Auto-populate coordinates with barangay center
                 const center = bounds.getCenter();
                 const latField = document.getElementById('interactive-latitude') || document.getElementById('latitude');
                 const lngField = document.getElementById('interactive-longitude') || document.getElementById('longitude');
                 
                 if (latField && lngField) {
                     latField.value = center.lat.toFixed(6);
                     lngField.value = center.lng.toFixed(6);
                     
                     // Update hidden fields for form submission
                     const latHiddenField = document.getElementById('latitude-hidden');
                     const lngHiddenField = document.getElementById('longitude-hidden');
                     const interactiveLatHiddenField = document.getElementById('interactive-latitude-hidden');
                     const interactiveLngHiddenField = document.getElementById('interactive-longitude-hidden');
                     
                     if (latHiddenField) latHiddenField.value = center.lat.toFixed(6);
                     if (lngHiddenField) lngHiddenField.value = center.lng.toFixed(6);
                     if (interactiveLatHiddenField) interactiveLatHiddenField.value = center.lat.toFixed(6);
                     if (interactiveLngHiddenField) interactiveLngHiddenField.value = center.lng.toFixed(6);
                 }
                 
                 // Add a marker at the center
                 if (marker) {
                     map.removeLayer(marker);
                 }
                 marker = L.marker(center).addTo(map);
                 marker.bindPopup(`<b>${barangayName}</b><br>Center Point`).openPopup();
                 
                 selectedCoordinates = { lat: center.lat, lng: center.lng };
             }
             
             
             // Show mapping section if it's hidden
             const mappingSection = document.getElementById('mapping-section');
             if (mappingSection && mappingSection.style.display === 'none') {
                 mappingSection.style.display = 'block';
                 // Scroll to mapping section
                 mappingSection.scrollIntoView({ behavior: 'smooth' });
             }
         }
         });
        

        // Format PIN as user types: 144-##-###-##-### (16-17 characters total)
        function formatPIN(input) {
            let value = input.value.replace(/[^\d]/g, '');
            
            // Limit to 17 characters (3+2+3+2+3-4)
            if (value.length > 17) {
                value = value.substring(0, 17);
            }
            
            // Apply formatting: 144-##-###-##-###
            let formatted = '';
            for (let i = 0; i < value.length; i++) {
                if (i === 3 || i === 5 || i === 8 || i === 10) {
                    formatted += '-';
                }
                formatted += value[i];
            }
            
            input.value = formatted;
        }

        // Format TCT/CLOA Number as user types: T-#####
        function formatTitleNumber(input) {
            let value = input.value.replace(/[^0-9]/g, ''); // Remove all non-digit characters
            
            // Limit to 5 characters after the dash
            if (value.length > 5) {
                value = value.substring(0, 5);
            }
            
            // Apply formatting: T-#####
            let formatted = 'T-';
            for (let i = 0; i < value.length; i++) {
                formatted += value[i];
            }
            
            input.value = formatted;
        }

        // Format Lot Number - allows alphanumeric with hyphens and forward slashes
        function formatLotNumber(input) {
            let value = input.value.toUpperCase();
            
            // Remove any characters that are not alphanumeric, hyphens, or forward slashes
            value = value.replace(/[^A-Z0-9\-\/]/g, '');
            
            // Limit length to prevent extremely long inputs
            if (value.length > 20) {
                value = value.substring(0, 20);
            }
            
            input.value = value;
        }


                 // Barangay to PIN and Area mapping for automatic generation (new format: 144-DD-BBB-SS-PPP)
         const barangayData = {
             "ABUANAN": { pin: "144-02-002-01-001", area: 150.50 },
             "ALIANZA": { pin: "144-02-003-01-001", area: 200.75 }, 
             "ATIPULUAN": { pin: "144-02-004-01-001", area: 175.25 },
             "BACONG-MONTILLA": { pin: "144-02-005-01-001", area: 225.00 },
             "BAGROY": { pin: "144-01-006-01-001", area: 180.30 },
             "BALINGASAG": { pin: "144-01-007-01-001", area: 195.45 },
             "BINUBUHAN": { pin: "144-02-008-01-001", area: 165.80 },
             "BUSAY": { pin: "144-01-009-01-001", area: 210.20 },
             "CALUMANGAN": { pin: "144-01-010-01-001", area: 185.60 },
             "CARIDAD": { pin: "144-01-011-01-001", area: 170.90 },
             "DON JORGE L. ARANETA": { pin: "144-02-016-01-001", area: 240.15 },
             "DULAO": { pin: "144-01-012-01-001", area: 190.40 },
             "ILIJAN": { pin: "144-02-013-01-001", area: 155.70 },
             "LAG-ASAN": { pin: "144-01-014-01-001", area: 205.85 },
             "MA-AO BO": { pin: "144-02-015-01-001", area: 220.30 },
             "MAILUM": { pin: "144-02-017-01-001", area: 235.60 },
             "MALINGIN": { pin: "144-01-018-01-001", area: 160.25 },
             "NAPOLES": { pin: "144-01-019-01-001", area: 185.90 },
             "PACOL": { pin: "144-01-020-01-001", area: 200.45 },
             "POBLACION": { pin: "144-01-001-01-001", area: 250.75 },
             "SAGASA": { pin: "144-01-021-01-001", area: 175.20 },
             "SAMPNIT": { pin: "144-01-022-01-001", area: 190.80 },
             "TABUNAN": { pin: "144-01-023-01-001", area: 165.40 },
             "TALOC": { pin: "144-01-024-01-001", area: 180.65 }
         };




        // Function to update barangay options for additional properties
        function updateAdditionalBarangayOptions(districtSelect, propertyIndex) {
            const barangaySelect = document.getElementById(`additional_barangay_${propertyIndex}`);
            if (!barangaySelect) return;
            
            const selectedDistrict = districtSelect.value;
            
            // Clear current options
            barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';
            
            // Barangay mapping based on district
            const barangayMapping = {
                '01': [
                    { code: '006', name: 'BAGROY' },
                    { code: '007', name: 'BALINGASAG' },
                    { code: '009', name: 'BUSAY' },
                    { code: '010', name: 'CALUMANGAN' },
                    { code: '011', name: 'CARIDAD' },
                    { code: '012', name: 'DULAO' },
                    { code: '014', name: 'LAG-ASAN' },
                    { code: '018', name: 'MALINGIN' },
                    { code: '019', name: 'NAPOLES' },
                    { code: '020', name: 'PACOL' },
                    { code: '001', name: 'POBLACION' },
                    { code: '021', name: 'SAGASA' },
                    { code: '022', name: 'SAMPNIT' },
                    { code: '023', name: 'TABUNAN' },
                    { code: '024', name: 'TALOC' }
                ],
                '02': [
                    { code: '002', name: 'ABUANAN' },
                    { code: '003', name: 'ALIANZA' },
                    { code: '004', name: 'ATIPULUAN' },
                    { code: '005', name: 'BACONG-MONTILLA' },
                    { code: '008', name: 'BINUBUHAN' },
                    { code: '016', name: 'DON JORGE L. ARANETA' },
                    { code: '013', name: 'ILIJAN' },
                    { code: '015', name: 'MA-AO BO' },
                    { code: '017', name: 'MAILUM' }
                ]
            };
            
            // Add barangays for the selected district
            const barangays = barangayMapping[selectedDistrict];
            if (barangays) {
                barangays.forEach(barangay => {
                    const option = document.createElement('option');
                    option.value = barangay.name;
                    option.textContent = barangay.name;
                    option.setAttribute('data-district', selectedDistrict);
                    option.setAttribute('data-code', barangay.code);
                    barangaySelect.appendChild(option);
                });
            }
        }

        // Function to generate PIN for additional properties (matching main form behavior)
        function generateAdditionalPINFromBarangay(barangaySelect, propertyIndex) {
            console.log('generateAdditionalPINFromBarangay called with:', barangaySelect, propertyIndex);
            
            const brgyOption = barangaySelect.options[barangaySelect.selectedIndex];
            const pinField = document.querySelector(`input[name="additional_pin_${propertyIndex}"]`);
            const areaField = document.querySelector(`input[name="additional_area_${propertyIndex}"]`);
            const districtSelect = document.querySelector(`select[name="additional_district_${propertyIndex}"]`);
            
            console.log('Additional Property - Barangay option:', brgyOption);
            console.log('Additional Property - PIN field:', pinField);
            console.log('Additional Property - Area field:', areaField);
            console.log('Additional Property - District select:', districtSelect);
            
            if (!pinField || !areaField) {
                console.error('PIN or Area field not found for property', propertyIndex);
                return;
            }
            
            if (brgyOption.value && districtSelect.value) {
                const brgyName = brgyOption.text.trim();
                const districtCode = districtSelect.value;
                const barangayCode = brgyOption.getAttribute('data-code');
                
                console.log('Additional Property - Selected barangay:', brgyName);
                console.log('Additional Property - District code:', districtCode);
                console.log('Additional Property - Barangay code:', barangayCode);
                
                // Generate base PIN: 144-district-barangay- (matching main form)
                const basePIN = `144-${districtCode}-${barangayCode}-`;
                
                console.log('Additional Property - Generated base PIN:', basePIN);
                
                // Set the base PIN and enable the field for manual input
                pinField.value = basePIN;
                pinField.classList.remove('is-loading', 'is-invalid');
                pinField.classList.add('is-valid');
                pinField.disabled = false;
                
                // Set the area from barangayData
                if (barangayData[brgyName]) {
                    const area = barangayData[brgyName].area;
                    areaField.value = area.toFixed(2);
                    areaField.classList.remove('is-loading', 'is-invalid');
                    areaField.classList.add('is-valid');
                    
                    // Show success notification
                } else {
                    // If no area data, just show PIN success
                }
                
            }
        }

        // Function to update barangay options when district changes
        function updateBarangayOptions(districtSelect) {
            const barangaySelect = document.getElementById('property_barangay');
            if (!barangaySelect) return;
            
            const selectedDistrict = districtSelect.value;
            
            // Clear current options
            barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
            
            // Barangay mapping based on district (new format: 3-digit codes)
            const barangayMapping = {
                '01': [
                    { code: '006', name: 'BAGROY' },
                    { code: '007', name: 'BALINGASAG' },
                    { code: '009', name: 'BUSAY' },
                    { code: '010', name: 'CALUMANGAN' },
                    { code: '011', name: 'CARIDAD' },
                    { code: '012', name: 'DULAO' },
                    { code: '014', name: 'LAG-ASAN' },
                    { code: '018', name: 'MALINGIN' },
                    { code: '019', name: 'NAPOLES' },
                    { code: '020', name: 'PACOL' },
                    { code: '001', name: 'POBLACION' },
                    { code: '021', name: 'SAGASA' },
                    { code: '022', name: 'SAMPNIT' },
                    { code: '023', name: 'TABUNAN' },
                    { code: '024', name: 'TALOC' }
                ],
                '02': [
                    { code: '002', name: 'ABUANAN' },
                    { code: '003', name: 'ALIANZA' },
                    { code: '004', name: 'ATIPULUAN' },
                    { code: '005', name: 'BACONG-MONTILLA' },
                    { code: '008', name: 'BINUBUHAN' },
                    { code: '016', name: 'DON JORGE L. ARANETA' },
                    { code: '013', name: 'ILIJAN' },
                    { code: '015', name: 'MA-AO BO' },
                    { code: '017', name: 'MAILUM' }
                ]
            };
            
            // Add barangays for the selected district
            const barangays = barangayMapping[selectedDistrict];
            if (barangays) {
                barangays.forEach(barangay => {
                    const option = document.createElement('option');
                    option.value = barangay.name;
                    option.textContent = barangay.name;
                    option.setAttribute('data-district', selectedDistrict);
                    option.setAttribute('data-code', barangay.code);
                    barangaySelect.appendChild(option);
                });
                
                // Reset barangay validation
                barangaySelect.classList.remove('is-valid', 'is-invalid');
                barangaySelect.setAttribute('data-selected', 'false');
                
                // Add event listener for barangay selection if not already added
                if (!barangaySelect.hasAttribute('data-pin-listener-added')) {
                    barangaySelect.addEventListener('change', function() {
                        generatePINFromBarangay(this);
                    });
                    barangaySelect.setAttribute('data-pin-listener-added', 'true');
                }
            }
        }

                 // Function to generate PIN and Area based on selected barangay (like add_owner.php)
         function generatePINFromBarangay(barangaySelect) {
             console.log('generatePINFromBarangay called with:', barangaySelect);
             
             const brgyOption = barangaySelect.options[barangaySelect.selectedIndex];
             const pinField = document.querySelector('input[name="pin"]');
             const areaField = document.querySelector('input[name="area"]');
             const districtSelect = document.querySelector('select[name="property_district"]');
             
             console.log('Barangay option:', brgyOption);
             console.log('PIN field:', pinField);
             console.log('Area field:', areaField);
             console.log('District select:', districtSelect);
             
             if (!pinField || !areaField) {
                 console.error('PIN or Area field not found');
                 return;
             }
             
             if (brgyOption.value && districtSelect.value) {
                 const brgyName = brgyOption.text.trim();
                 const districtCode = districtSelect.value;
                 const barangayCode = brgyOption.getAttribute('data-code');
                 
                 console.log('Selected barangay:', brgyName);
                 console.log('District code:', districtCode);
                 console.log('Barangay code:', barangayCode);
                 
                 // Generate base PIN: 144-district-barangay- (like add_owner.php)
                 const basePIN = `144-${districtCode}-${barangayCode}-`;
                 
                 console.log('Generated base PIN:', basePIN);
                 
                 // Set the base PIN and enable the field for manual input
                 pinField.value = basePIN;
                 pinField.classList.remove('is-loading', 'is-invalid');
                             pinField.classList.add('is-valid');
                             pinField.disabled = false;
                             
                 // Set the area from barangayData
                 if (barangayData[brgyName]) {
                     const area = barangayData[brgyName].area;
                             areaField.value = area.toFixed(2);
                     areaField.classList.remove('is-loading', 'is-invalid');
                             areaField.classList.add('is-valid');
                             
                             // Show success notification
                         } else {
                     // If no area data, just show PIN success
                         areaField.value = '';
                     areaField.classList.remove('is-valid', 'is-invalid', 'is-loading');
                 }
                 
                 // Focus on the PIN field so user can add section and parcel
                 pinField.focus();
                 
                 // Move cursor to end of the base PIN
                 const length = pinField.value.length;
                 pinField.setSelectionRange(length, length);
                 
             } else {
                 console.log('No barangay or district selected, clearing fields');
                 // Clear fields when no barangay is selected
                 pinField.value = '';
                 pinField.disabled = true;
                 pinField.classList.remove('is-valid', 'is-invalid', 'is-loading');
                 pinField.placeholder = 'Select barangay first to generate PIN';
                 
                 areaField.value = '';
                 areaField.classList.remove('is-valid', 'is-invalid', 'is-loading');
                 areaField.placeholder = 'Enter area in square meters';
             }
         }


                 // Initialize validation for all existing fields on page load
         document.addEventListener('DOMContentLoaded', function() {
             // Add event listeners for interactive map buttons
             const clearInteractiveCoordinatesBtn = document.getElementById('clear-interactive-coordinates');
             const copyCoordinatesToFormBtn = document.getElementById('copy-coordinates-to-form');
             
             if (clearInteractiveCoordinatesBtn) {
                 clearInteractiveCoordinatesBtn.addEventListener('click', function() {
                     const latField = document.getElementById('interactive-latitude');
                     const lngField = document.getElementById('interactive-longitude');
                     
                     if (latField) latField.value = '';
                     if (lngField) lngField.value = '';
                     
                     if (marker) {
                         map.removeLayer(marker);
                         marker = null;
                     }
                     
                     selectedCoordinates = null;
                 });
             }
             
             if (copyCoordinatesToFormBtn) {
                 copyCoordinatesToFormBtn.addEventListener('click', function() {
                     const interactiveLat = document.getElementById('interactive-latitude');
                     const interactiveLng = document.getElementById('interactive-longitude');
                     const formLat = document.getElementById('latitude-hidden');
                     const formLng = document.getElementById('longitude-hidden');
                     
                     if (interactiveLat && interactiveLng && formLat && formLng) {
                         formLat.value = interactiveLat.value;
                         formLng.value = interactiveLng.value;
                     } else {
                     }
                 });
             }
            // Add event listeners for district dropdown changes (to update barangay) - using vanilla JS
            document.addEventListener('change', function(e) {
                if (e.target.matches('select[name="property_district"]')) {
                    updateBarangayOptions(e.target);
                }
                if (e.target.matches('select[name="property_barangay"]')) {
                    generatePINFromBarangay(e.target);
                }
            });
            
            // Add event listeners to initial barangay dropdowns
            const barangaySelect = document.querySelector('select[name="property_barangay"]');
            if (barangaySelect && !barangaySelect.hasAttribute('data-pin-listener-added')) {
                barangaySelect.addEventListener('change', function() {
                    generatePINFromBarangay(this);
                    
                    // Show/hide the map button based on barangay selection
                    const showMapButton = document.getElementById('show-map-for-barangay-button');
                    if (showMapButton) {
                        if (this.value && this.value !== '') {
                            showMapButton.style.display = 'inline-block';
                        } else {
                            showMapButton.style.display = 'none';
                        }
                    }
                });
                barangaySelect.setAttribute('data-pin-listener-added', 'true');
            }
            
                         // Test function for PIN generation
             window.testPINGeneration = function() {
                 console.log('Test PIN generation clicked');
                 const barangaySelect = document.querySelector('select[name="property_barangay"]');
                 if (barangaySelect && barangaySelect.value) {
                     console.log('Testing with selected barangay:', barangaySelect.options[barangaySelect.selectedIndex].text);
                     generatePINFromBarangay(barangaySelect);
                 } else {
                     console.log('No barangay selected for testing');
                     alert('Please select a barangay first to test PIN generation');
                 }
             };
             
                           // Co-Owner Management
              let coOwnerIndex = 1;
              let coOwnershipEnabled = false;
              
              // Toggle co-ownership functionality
              const toggleCoOwnershipBtn = document.getElementById('toggle-co-ownership');
              if (toggleCoOwnershipBtn) {
                  toggleCoOwnershipBtn.addEventListener('click', function() {
                  const container = document.getElementById('co-owners-container');
                  const toggleBtn = this;
                  
                  if (!coOwnershipEnabled) {
                      // Enable co-ownership
                      container.style.display = 'block';
                      toggleBtn.innerHTML = '<i class="fas fa-toggle-off"></i> Disable Co-Ownership';
                      toggleBtn.className = 'btn btn-secondary btn-sm';
                      coOwnershipEnabled = true;
                  } else {
                      // Disable co-ownership
                      container.style.display = 'none';
                      toggleBtn.innerHTML = '<i class="fas fa-toggle-on"></i> Enable Co-Ownership';
                      toggleBtn.className = 'btn btn-primary btn-sm';
                      coOwnershipEnabled = false;
                      
                      // Clear all co-owner fields
                      const coOwnerInputs = container.querySelectorAll('input, textarea');
                      coOwnerInputs.forEach(input => {
                          input.value = '';
                      });
                      
                      // Remove additional co-owners (keep only the first one)
                      const additionalCoOwners = container.querySelectorAll('.co-owner-entry:not([data-index="0"])');
                      additionalCoOwners.forEach(coOwner => {
                          coOwner.remove();
                      });
                      
                      // Reset index
                      coOwnerIndex = 1;
                  }
              });
              }
              
              const addCoOwnerBtn = document.getElementById('add-co-owner');
              if (addCoOwnerBtn) {
                  addCoOwnerBtn.addEventListener('click', function() {
                  const container = document.getElementById('co-owners-container');
                  const newCoOwner = document.createElement('div');
                  newCoOwner.className = 'co-owner-entry';
                  newCoOwner.setAttribute('data-index', coOwnerIndex);
                  
                  newCoOwner.innerHTML = `
                      <div class="form-row">
                          <div class="form-group">
                              <label class="form-label">Co-Owner Last Name</label>
                              <div class="input-group">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" name="co_owners[${coOwnerIndex}][lname]" class="form-control" placeholder="Enter co-owner last name">
                              </div>
                          </div>
                          <div class="form-group">
                              <label class="form-label">Co-Owner First Name</label>
                              <div class="input-group">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" name="co_owners[${coOwnerIndex}][fname]" class="form-control" placeholder="Enter co-owner first name">
                              </div>
                          </div>
                      </div>
                      <div class="form-row">
                          <div class="form-group">
                              <label class="form-label">Co-Owner Middle Name</label>
                              <div class="input-group">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" name="co_owners[${coOwnerIndex}][mname]" class="form-control" placeholder="Enter co-owner middle name">
                          </div>
                          </div>
                          
                          <div class="form-group">
                              <label class="form-label">Co-Owner Contact</label>
                              <div class="input-group">
                                <i class="fas fa-phone input-icon"></i>
                                <input type="text" name="co_owners[${coOwnerIndex}][contact]" class="form-control" placeholder="Enter co-owner contact">
                              </div>
                          </div>
                          
                          <div class="form-group">
                              <!-- Empty space to maintain 3-column layout -->
                          </div>
                      </div>
                      <div class="form-row">
                          <div class="form-group">
                              <!-- Empty space to maintain 3-column layout -->
                          </div>
                          
                          <div class="form-group">
                              <!-- Empty space to maintain 3-column layout -->
                          </div>
                          
                          <div class="form-group">
                              <!-- Empty space to maintain 3-column layout -->
                          </div>
                      </div>
                      
                      <div class="form-row">
                          <div class="form-group full-width">
                              <label class="form-label">Co-Owner Address</label>
                              <div class="input-group">
                                <i class="fas fa-map-marker-alt input-icon"></i>
                                <textarea name="co_owners[${coOwnerIndex}][address]" class="form-control" rows="2" placeholder="Enter co-owner address"></textarea>
                              </div>
                          </div>
                      </div>
                      <div class="form-row">
                          <div class="form-group">
                              <button type="button" class="btn btn-danger btn-sm remove-co-owner">
                                  <i class="fas fa-trash"></i> Remove Co-Owner
                              </button>
                          </div>
                          
                          <div class="form-group">
                              <!-- Empty space to maintain 3-column layout -->
                          </div>
                          
                          <div class="form-group">
                              <!-- Empty space to maintain 3-column layout -->
                          </div>
                      </div>
                  `;
                  
                  container.appendChild(newCoOwner);
                  coOwnerIndex++;
              });
              }
              
              // Remove co-owner functionality
              document.addEventListener('click', function(e) {
                  if (e.target.classList.contains('remove-co-owner') || e.target.closest('.remove-co-owner')) {
                      const coOwnerEntry = e.target.closest('.co-owner-entry');
                      coOwnerEntry.remove();
                  }
              });
             
              // Show Map Button functionality
              const showMapBtn = document.getElementById('show-map-for-barangay-button');
              if (showMapBtn) {
                  showMapBtn.addEventListener('click', function() {
                      console.log('Show Map button clicked via event listener');
                      showMapForBarangay();
                  });
              }
              
              // Make function globally accessible
              window.showMapForBarangay = function() {
                  console.log('showMapForBarangay function called');
                  const barangaySelect = document.querySelector('select[name="property_barangay"]');
                  if (barangaySelect && barangaySelect.value) {
                      const barangayName = barangaySelect.value; // Now the value is the name
                      console.log('Selected barangay:', barangayName);
                      
                      // Show the interactive map section
                      const interactiveMapSection = document.getElementById('interactive-map-section');
                      if (interactiveMapSection) {
                          interactiveMapSection.style.display = 'block';
                          interactiveMapSection.scrollIntoView({ behavior: 'smooth' });
                          console.log('Interactive map section shown');
                      } else {
                          console.error('Interactive map section not found');
                      }
                      
                      // Initialize map if it doesn't exist yet
                      if (typeof initializeGoogleMap === 'function' && !window.map) {
                          console.log('Map not initialized, initializing now...');
                          initializeGoogleMap();
                          
                          // Wait for map to be ready
                          setTimeout(() => {
                              if (typeof focusMapOnBarangay === 'function') {
                                  focusMapOnBarangay(barangayName);
                              }
                          }, 500);
                      } else if (typeof focusMapOnBarangay === 'function') {
                          focusMapOnBarangay(barangayName);
                      }
                  } else {
                      alert('Please select a barangay first to show the map.');
                  }
              };
             
             
        });
        
        // ===========================
        // Property View Map Functions (for success page)
        // ===========================
        
        let propertyViewMap, propertyMarker, propertyPolygon;
        
        // Initialize property view map for success page
        function initializePropertyViewMap() {
            console.log('Initializing property view map...');
            
            // Check if we're on the success page
            const propertyViewMapContainer = document.getElementById('property-view-map');
            if (!propertyViewMapContainer) {
                console.log('Property view map container not found - not on success page');
                return;
            }
            
            // Function to get barangay name from code
            function getBarangayNameFromCode(code) {
                const barangayCodeMapping = {
                    '0001': 'POBLACION',
                    '0002': 'ABUANAN',
                    '0003': 'ALIANZA',
                    '0004': 'ATIPULUAN',
                    '0005': 'BACONG-MONTILLA',
                    '0006': 'BAGROY',
                    '0007': 'BALINGASAG',
                    '0008': 'BINUBUHAN',
                    '0009': 'BUSAY',
                    '0010': 'CALUMANGAN',
                    '0011': 'CARIDAD',
                    '0012': 'DULAO',
                    '0013': 'ILIJAN',
                    '0014': 'LAG-ASAN',
                    '0015': 'MA-AO BO',
                    '0016': 'DON JORGE L. ARANETA',
                    '0017': 'MAILUM',
                    '0018': 'MALINGIN',
                    '0019': 'NAPOLES',
                    '0020': 'PACOL',
                    '0021': 'SAGASA',
                    '0022': 'SAMPNIT',
                    '0023': 'TABUNAN',
                    '0024': 'TALOC'
                };
                
                // If the code is not found, try to extract the 4-digit code from longer codes
                if (!barangayCodeMapping[code]) {
                    console.log('Barangay code not found in mapping:', code);
                    // Try to extract 4-digit code from longer codes like "042114023"
                    if (code && code.length > 4) {
                        // Look for 4-digit patterns in the code
                        const match = code.match(/(\d{4})/g);
                        if (match) {
                            for (let fourDigitCode of match) {
                                if (barangayCodeMapping[fourDigitCode]) {
                                    console.log('Found 4-digit code in longer code:', fourDigitCode, '->', barangayCodeMapping[fourDigitCode]);
                                    return barangayCodeMapping[fourDigitCode];
                                }
                            }
                        }
                    }
                }
                
                return barangayCodeMapping[code] || code;
            }
            
            // Get property data from PHP variables
            const propertyData = {
                latitude: <?php echo isset($latitude) && !empty($latitude) ? floatval($latitude) : 'null'; ?>,
                longitude: <?php echo isset($longitude) && !empty($longitude) ? floatval($longitude) : 'null'; ?>,
                barangay: <?php echo isset($property_barangay) ? json_encode($property_barangay) : 'null'; ?>,
                barangayName: <?php echo isset($property_barangay_text) && !empty($property_barangay_text) ? json_encode($property_barangay_text) : (isset($property_barangay) ? json_encode(getBarangayNameFromCode($property_barangay)) : 'null'); ?>,
                pin: <?php echo isset($pin) ? json_encode($pin) : 'null'; ?>,
                area: <?php echo isset($area) ? floatval($area) : 'null'; ?>,
                owner: <?php echo isset($lname) && isset($fname) ? json_encode($lname . ', ' . $fname . ' ' . ($mname ?? '')) : 'null'; ?>
            };
            
            // Debug: Log the property data
            console.log('Property data received:', propertyData);
            console.log('Barangay code from PHP:', propertyData.barangay);
            console.log('Barangay name from PHP:', propertyData.barangayName);
            console.log('Latitude:', propertyData.latitude, 'Type:', typeof propertyData.latitude);
            console.log('Longitude:', propertyData.longitude, 'Type:', typeof propertyData.longitude);
            
            console.log('Property data:', propertyData);
            
            if (!propertyData.latitude || !propertyData.longitude) {
                console.log('No coordinates available, trying to generate from barangay...');
                
                // Try to get coordinates from barangay center
                if (propertyData.barangay && barangayBoundaries[propertyData.barangay]) {
                    const barangayCoords = barangayBoundaries[propertyData.barangay];
                    const centerLat = (barangayCoords[0][0] + barangayCoords[2][0]) / 2;
                    const centerLng = (barangayCoords[0][1] + barangayCoords[2][1]) / 2;
                    
                    propertyData.latitude = centerLat;
                    propertyData.longitude = centerLng;
                    
                    console.log('Generated coordinates from barangay center:', propertyData.latitude, propertyData.longitude);
                } else {
                    console.error('No coordinates available and cannot generate from barangay');
                    const loadingDiv = document.getElementById('view-map-loading');
                    if (loadingDiv) {
                        loadingDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> No coordinates available for this property';
                        loadingDiv.style.color = '#dc3545';
                    }
                    return;
                }
            }
            
            try {
                // Initialize the map
                propertyViewMap = L.map('property-view-map').setView([propertyData.latitude, propertyData.longitude], 16);
                
                // Enhanced Map Layers with Satellite Imagery
                // The system uses Property Identification Number (PIN) coordinates from the database
                // to anchor property reference points on the map. Google Hybrid provides
                // high-resolution satellite imagery with labels for accurate property visualization.
                
                // Google Satellite (using alternative free provider)
                const googleSatellite = L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', {
                    attribution: '© Google',
                    maxZoom: 20
                });
                
                // Google Hybrid (satellite with labels)
                const googleHybrid = L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
                    attribution: '© Google',
                    maxZoom: 20
                });
                
                // Google Terrain
                const googleTerrain = L.tileLayer('https://mt1.google.com/vt/lyrs=p&x={x}&y={y}&z={z}', {
                    attribution: '© Google',
                    maxZoom: 20
                });
                
                // Add layer control
                L.control.layers({
                    "🛰️ Google Hybrid": googleHybrid,
                    "🛰️ Google Satellite": googleSatellite,
                    "🗺️ Google Terrain": googleTerrain
                }).addTo(propertyViewMap);
                
                // Add default Google Hybrid view
                googleHybrid.addTo(propertyViewMap);
                
                
                // Add Bago City boundary
                const bagoCityBoundary = {
                    "type": "Feature",
                    "geometry": {
                        "type": "Polygon",
                        "coordinates": [[
                            [122.75, 10.48],
                            [122.93, 10.48],
                            [122.93, 10.61],
                            [122.75, 10.61],
                            [122.75, 10.48]
                        ]]
                    }
                };
                
                L.geoJSON(bagoCityBoundary, {
                    style: {
                        color: "green",
                        weight: 2,
                        fillOpacity: 0.1
                    }
                }).addTo(propertyViewMap);
                
                // Add barangay boundary if available
                if (propertyData.barangay && barangayBoundaries[propertyData.barangay]) {
                    const barangayPolygon = L.polygon(barangayBoundaries[propertyData.barangay], {
                        color: '#28a745',
                        weight: 3,
                        fillColor: '#28a745',
                        fillOpacity: 0.2
                    }).addTo(propertyViewMap);
                    
                    // Fit map to barangay boundary
                    propertyViewMap.fitBounds(barangayPolygon.getBounds(), { padding: [20, 20] });
                }
                
                // Add property marker
                propertyMarker = L.marker([propertyData.latitude, propertyData.longitude], {
                    icon: L.divIcon({
                        className: 'property-marker',
                        html: '<div style="background: #ff6b6b; color: white; padding: 5px 10px; border-radius: 20px; font-weight: bold; border: 2px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);">🏠</div>',
                        iconSize: [40, 40],
                        iconAnchor: [20, 40]
                    })
                }).addTo(propertyViewMap);
                
                // Create property polygon based on area
                if (propertyData.area) {
                    const sideLength = Math.sqrt(propertyData.area); // meters
                    const latDegreePerMeter = 1 / 111320;
                    const lngDegreePerMeter = 1 / (111320 * Math.cos(propertyData.latitude * Math.PI / 180));
                    
                    const latDelta = (sideLength * latDegreePerMeter) / 2;
                    const lngDelta = (sideLength * lngDegreePerMeter) / 2;
                    
                    const polygonCoords = [
                        [propertyData.latitude - latDelta, propertyData.longitude - lngDelta],
                        [propertyData.latitude - latDelta, propertyData.longitude + lngDelta],
                        [propertyData.latitude + latDelta, propertyData.longitude + lngDelta],
                        [propertyData.latitude + latDelta, propertyData.longitude - lngDelta]
                    ];
                    
                    propertyPolygon = L.polygon(polygonCoords, {
                        color: '#ff6b6b',
                        weight: 3,
                        fillColor: '#ff6b6b',
                        fillOpacity: 0.3
                    }).addTo(propertyViewMap);
                    
                    // Fit map to show both marker and polygon
                    const bounds = L.latLngBounds(polygonCoords);
                    propertyViewMap.fitBounds(bounds, { padding: [20, 20] });
                }
                
                // Create popup content
                const popupContent = `
                    <div style="min-width: 200px;">
                        <h6 style="margin: 0 0 10px 0; color: #ff6b6b;">🏠 Your Property</h6>
                        <p style="margin: 5px 0;"><strong>Owner:</strong> ${propertyData.owner || 'N/A'}</p>
                        <p style="margin: 5px 0;"><strong>PIN:</strong> ${propertyData.pin || 'N/A'}</p>
                        <p style="margin: 5px 0;"><strong>Barangay:</strong> ${propertyData.barangayName || getBarangayNameFromCode(propertyData.barangay) || 'N/A'}</p>
                        <p style="margin: 5px 0;"><strong>Area:</strong> ${propertyData.area || 'N/A'} sq.m.</p>
                        <p style="margin: 5px 0;"><strong>Status:</strong> <span style="color: #ffc107; font-weight: bold;">Pending Approval</span></p>
                        <hr style="margin: 10px 0;">
                        <small style="color: #666;">Coordinates: ${propertyData.latitude}, ${propertyData.longitude}</small>
                    </div>
                `;
                
                propertyMarker.bindPopup(popupContent).openPopup();
                
                // Hide loading message
                const loadingDiv = document.getElementById('view-map-loading');
                if (loadingDiv) {
                    loadingDiv.style.display = 'none';
                }
                
                console.log('Property view map initialized successfully');
                
            } catch (error) {
                console.error('Error initializing property view map:', error);
                const loadingDiv = document.getElementById('view-map-loading');
                if (loadingDiv) {
                    loadingDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error loading map: ' + error.message;
                    loadingDiv.style.color = '#dc3545';
                }
            }
        }
        
        // Print property view function
        function printPropertyView() {
            const printWindow = window.open('', '_blank');
            const propertyData = {
                owner: <?php echo isset($lname) && isset($fname) ? json_encode($lname . ', ' . $fname . ' ' . ($mname ?? '')) : 'null'; ?>,
                pin: <?php echo isset($pin) ? json_encode($pin) : 'null'; ?>,
                barangay: <?php echo isset($property_barangay) ? json_encode($property_barangay) : 'null'; ?>,
                barangayName: <?php echo isset($property_barangay_text) && !empty($property_barangay_text) ? json_encode($property_barangay_text) : (isset($property_barangay) ? json_encode(getBarangayNameFromCode($property_barangay)) : 'null'); ?>,
                area: <?php echo isset($area) ? json_encode($area) : 'null'; ?>,
                coordinates: <?php echo isset($latitude) && isset($longitude) ? json_encode($latitude . ', ' . $longitude) : 'null'; ?>
            };
            
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Property Registration - ${propertyData.pin}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
                        .property-info { margin: 20px 0; }
                        .property-info h3 { color: #333; }
                        .info-row { display: flex; margin: 10px 0; }
                        .info-label { font-weight: bold; width: 150px; }
                        .info-value { flex: 1; }
                        .status { color: #ffc107; font-weight: bold; }
                        .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
                        @media print { body { margin: 0; } }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h1>Property Registration Certificate</h1>
                        <h3>Bago City, Negros Occidental</h3>
                    </div>
                    
                    <div class="property-info">
                        <h3>Property Details</h3>
                        <div class="info-row">
                            <div class="info-label">Owner:</div>
                            <div class="info-value">${propertyData.owner || 'N/A'}</div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">PIN:</div>
                            <div class="info-value">${propertyData.pin || 'N/A'}</div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Barangay:</div>
                            <div class="info-value">${propertyData.barangayName || getBarangayNameFromCode(propertyData.barangay) || 'N/A'}</div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Area:</div>
                            <div class="info-value">${propertyData.area || 'N/A'} sq.m.</div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Coordinates:</div>
                            <div class="info-value">${propertyData.coordinates || 'N/A'}</div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Status:</div>
                            <div class="info-value status">Pending Approval</div>
                        </div>
                    </div>
                    
                    <div class="footer">
                        <p>This document was generated on ${new Date().toLocaleDateString()}</p>
                        <p>Property registration submitted to Bago City Assessor's Office</p>
                    </div>
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.focus();
            
            // Auto print after a short delay
            setTimeout(() => {
                printWindow.print();
            }, 500);
        }
        
        // Share property location function
        function sharePropertyLocation() {
            // Function to get barangay name from code
            function getBarangayNameFromCode(code) {
                const barangayCodeMapping = {
                    '0001': 'POBLACION',
                    '0002': 'ABUANAN',
                    '0003': 'ALIANZA',
                    '0004': 'ATIPULUAN',
                    '0005': 'BACONG-MONTILLA',
                    '0006': 'BAGROY',
                    '0007': 'BALINGASAG',
                    '0008': 'BINUBUHAN',
                    '0009': 'BUSAY',
                    '0010': 'CALUMANGAN',
                    '0011': 'CARIDAD',
                    '0012': 'DULAO',
                    '0013': 'ILIJAN',
                    '0014': 'LAG-ASAN',
                    '0015': 'MA-AO BO',
                    '0016': 'DON JORGE L. ARANETA',
                    '0017': 'MAILUM',
                    '0018': 'MALINGIN',
                    '0019': 'NAPOLES',
                    '0020': 'PACOL',
                    '0021': 'SAGASA',
                    '0022': 'SAMPNIT',
                    '0023': 'TABUNAN',
                    '0024': 'TALOC'
                };
                
                // If the code is not found, try to extract the 4-digit code from longer codes
                if (!barangayCodeMapping[code]) {
                    if (code && code.length > 4) {
                        const match = code.match(/(\d{4})/g);
                        if (match) {
                            for (let fourDigitCode of match) {
                                if (barangayCodeMapping[fourDigitCode]) {
                                    return barangayCodeMapping[fourDigitCode];
                                }
                            }
                        }
                    }
                }
                
                return barangayCodeMapping[code] || code;
            }
            
            const propertyData = {
                owner: <?php echo isset($lname) && isset($fname) ? json_encode($lname . ', ' . $fname . ' ' . ($mname ?? '')) : 'null'; ?>,
                pin: <?php echo isset($pin) ? json_encode($pin) : 'null'; ?>,
                barangay: <?php echo isset($property_barangay) ? json_encode($property_barangay) : 'null'; ?>,
                barangayName: <?php echo isset($property_barangay_text) && !empty($property_barangay_text) ? json_encode($property_barangay_text) : (isset($property_barangay) ? json_encode(getBarangayNameFromCode($property_barangay)) : 'null'); ?>,
                coordinates: <?php echo isset($latitude) && isset($longitude) ? json_encode($latitude . ', ' . $longitude) : 'null'; ?>
            };
            
            const shareText = `Property Location: ${propertyData.owner}'s property (PIN: ${propertyData.pin}) in ${propertyData.barangayName || getBarangayNameFromCode(propertyData.barangay)}, Bago City. Coordinates: ${propertyData.coordinates}`;
            const googleMapsUrl = `https://www.google.com/maps?q=${propertyData.coordinates}`;
            
            if (navigator.share) {
                navigator.share({
                    title: 'Property Location',
                    text: shareText,
                    url: googleMapsUrl
                }).catch(console.error);
            } else {
                // Fallback: copy to clipboard
                const fullText = `${shareText}\n\nView on Google Maps: ${googleMapsUrl}`;
                navigator.clipboard.writeText(fullText).then(() => {
                }).catch(() => {
                    // Fallback for older browsers
                    const textArea = document.createElement('textarea');
                    textArea.value = fullText;
                    document.body.appendChild(textArea);
                    textArea.select();
                    document.execCommand('copy');
                    document.body.removeChild(textArea);
                });
            }
        }
        
        // Multiple Properties Functionality
        let propertyCount = 0;
        
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM Content Loaded - Multiple Properties');
            
            // Wait a bit for all elements to be fully loaded
            setTimeout(function() {
            const addPropertyBtn = document.getElementById('add-property-btn');
            const container = document.getElementById('additional-properties-container');
            
            console.log('Add Property Button:', addPropertyBtn);
            console.log('Container:', container);
            
            if (addPropertyBtn) {
                console.log('Add Property Button found, adding event listener');
                    
                    // Test if button is clickable
                    addPropertyBtn.style.pointerEvents = 'auto';
                    addPropertyBtn.style.cursor = 'pointer';
                    
                    addPropertyBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                    console.log('Add Property Button clicked');
                    addAdditionalProperty();
                });
                    
                    // Also add a test click handler
                    addPropertyBtn.addEventListener('mousedown', function() {
                        console.log('Button mousedown detected');
                    });
                    
            } else {
                console.error('Add Property Button not found!');
                    
                    // Try to find it with different selectors
                    const btnByClass = document.querySelector('.btn-success');
                    const btnByText = Array.from(document.querySelectorAll('button')).find(btn => btn.textContent.includes('Add Another Property'));
                    console.log('Button by class:', btnByClass);
                    console.log('Button by text:', btnByText);
                }
            }, 100);
        });
        
        // Make function globally accessible
        window.addAdditionalProperty = function() {
            console.log('addAdditionalProperty called');
            propertyCount++;
            const container = document.getElementById('additional-properties-container');
            console.log('Container found:', container);
            
            const propertyDiv = document.createElement('div');
            propertyDiv.className = 'additional-property';
            propertyDiv.id = `property-${propertyCount}`;
            propertyDiv.innerHTML = `
                <div class="property-header">
                    <h5><i class="fas fa-home"></i> Additional Property ${propertyCount}</h5>
                    <button type="button" class="btn btn-danger btn-sm remove-property-btn" onclick="removeProperty(${propertyCount})">
                        <i class="fas fa-trash"></i> Remove
                    </button>
                </div>
                
                <!-- Property Location and Information -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-map-marker-alt"></i> Property Location and Information</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">PIN (Property Identification Number)</label>
                            <div class="input-group">
                                <i class="fas fa-map-marker-alt input-icon"></i>
                                <input type="text" name="additional_pin_${propertyCount}" id="additional_pin_${propertyCount}" class="form-control" required 
                                       pattern="^144-\d{2}-\d{4}-\d{1,2}-\d{1,3}$" 
                                       title="PIN format: 144-district-barangay-section-parcel (e.g., 144-01-0012-12-345)" 
                                       placeholder="Enter PIN: 144-01-0012-12-345"
                                       onchange="validateAndAutoFillAdditionalPIN(this, ${propertyCount}); locateAdditionalLotByPIN(this.value, ${propertyCount}); checkAdditionalGenerateShape(${propertyCount});"
                                       oninput="validateAndAutoFillAdditionalPIN(this, ${propertyCount}); locateAdditionalLotByPIN(this.value, ${propertyCount}); checkAdditionalGenerateShape(${propertyCount});"
                                       maxlength="18" inputmode="numeric" autocomplete="off">
                            </div>
                            <div id="additional-pin-validation-${propertyCount}" class="text-danger" style="display: none;"></div>
                        </div>
                        
                        <div class="form-group">
                            <!-- Empty space to maintain 3-column layout -->
                        </div>
                        
                        <div class="form-group">
                            <!-- Empty space to maintain 3-column layout -->
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">District</label>
                            <div class="input-group">
                                <i class="fas fa-map input-icon"></i>
                                <select name="additional_district_${propertyCount}" id="additional_district_${propertyCount}" class="form-control" 
                                        onchange="updateAdditionalBarangayOptions(this, ${propertyCount})">
                                    <option value="">-- Select District --</option>
                                    <option value="01">District 1</option>
                                    <option value="02">District 2</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required">Barangay</label>
                            <div class="input-group">
                                <i class="fas fa-map-marker input-icon"></i>
                                <select name="additional_barangay_${propertyCount}" id="additional_barangay_${propertyCount}" class="form-control" required
                                        onchange="generateAdditionalPINFromBarangay(this, ${propertyCount})">
                                    <option value="">-- Select Barangay --</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <!-- Empty space to maintain 3-column layout -->
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">TCT/CLOA No.</label>
                            <div class="input-group">
                                <i class="fas fa-file-alt input-icon"></i>
                                <input type="text" name="additional_tct_cloa_no_${propertyCount}" class="form-control" required 
                                       pattern="^T-\\d{5}$" 
                                       title="TCT/CLOA Number must be in format T-23467" 
                                       oninput="formatTitleNumber(this)" 
                                       onblur="" maxlength="7"
                                       placeholder="Enter TCT/CLOA number">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required">Lot No.</label>
                            <div class="input-group">
                                <i class="fas fa-hashtag input-icon"></i>
                                <input type="text" name="additional_lot_no_${propertyCount}" class="form-control" required
                                       pattern="^[A-Za-z0-9\\-\\/]+$"
                                       title="Lot number can contain letters, numbers, hyphens, and forward slashes"
                                       oninput="formatLotNumber(this)"
                                       onblur=""
                                       placeholder="Enter lot number">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <!-- Empty space to maintain 3-column layout -->
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Date</label>
                            <div class="input-group">
                                <i class="fas fa-calendar input-icon"></i>
                                <input type="date" name="additional_date_${propertyCount}" class="form-control" 
                                       onchange=""
                                       onblur=""
                                       value="${new Date().toISOString().split('T')[0]}">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">City/Province</label>
                            <div class="input-group">
                                <i class="fas fa-city input-icon"></i>
                                <input type="text" name="additional_city_province_${propertyCount}" class="form-control" value="BAGO CITY, NEGROS OCCIDENTAL" readonly>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <!-- Empty space to maintain 3-column layout -->
                        </div>
                    </div>
                </div>
                
                <!-- Advanced Land Lot Mapping & Technical Sketching -->
                <div id="interactive-map-section-additional-${propertyCount}" style="display: block; margin-top: 30px;">
                    <div class="form-section">
                        <h3 class="section-title"><i class="fas fa-map-marked-alt"></i> Advanced Land Lot Mapping & Technical Sketching - Additional Property ${propertyCount}</h3>
                        
                        <!-- Reference Point -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="form-label">Reference Point (Starting Location)</label>
                                    <div class="input-group">
                                        <i class="fas fa-compass input-icon"></i>
                                        <input type="text" name="additional_reference_point_${propertyCount}" id="additional_reference_point_${propertyCount}" class="form-control" 
                                               placeholder="Enter coordinates: 10.5379, 122.8353"
                                               onchange="showAdditionalCoordinateMarker(this.value, ${propertyCount}); checkAdditionalGenerateShape(${propertyCount});"
                                               oninput="showAdditionalCoordinateMarker(this.value, ${propertyCount}); checkAdditionalGenerateShape(${propertyCount});"
                                               value="">
                                    </div>
                                    <div class="form-text">Fixed starting location - preferably with map coordinates to anchor the lot on the ground.</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Enhanced Survey-Based Boundary System for Additional Property -->
                        <div style="background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%); border: 2px solid #dee2e6; border-radius: 8px; padding: 20px; margin-bottom: 20px;">
                            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                                <div style="background: #2196f3; color: white; width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                                    <i class="fas fa-drafting-compass"></i>
                                    </div>
                                <div>
                                    <h5 style="margin: 0; font-size: 18px; font-weight: 600; color: #1976d2;">Survey-Guided Boundary Drawing (Additional Property)</h5>
                                    <p style="margin: 0; font-size: 13px; color: #666;">Enter bearing and distance for each boundary line. System will guide you with visual aids.</p>
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                                <button type="button" class="btn" id="start-guided-survey-btn-${propertyCount}" 
                                        onclick="console.log('START clicked for property ${propertyCount}'); if(window.additionalSurveyData && window.additionalSurveyData[${propertyCount}]) { window.additionalSurveyData[${propertyCount}].boundaryCounter = 0; addAdditionalBoundaryLine(${propertyCount}); } else { console.error('Data not initialized'); }"
                                        style="background: #28a745; color: white; border: none; border-radius: 6px; padding: 8px 16px;">
                                    <i class="fas fa-play"></i> START GUIDED SURVEY
                                </button>
                                <button type="button" class="btn" id="add-boundary-line-btn-${propertyCount}" 
                                        onclick="console.log('ADD clicked for property ${propertyCount}'); addAdditionalBoundaryLine(${propertyCount});"
                                        style="background: #007bff; color: white; border: none; border-radius: 6px; padding: 8px 16px;">
                                    <i class="fas fa-plus"></i> ADD BOUNDARY LINE
                                </button>
                                <button type="button" class="btn" id="preview-survey-shape-btn-${propertyCount}" 
                                        onclick="console.log('PREVIEW clicked for property ${propertyCount}'); updateAdditionalSurveyGuides(${propertyCount});"
                                        style="background: #ffc107; color: black; border: none; border-radius: 6px; padding: 8px 16px;">
                                    <i class="fas fa-eye"></i> PREVIEW SHAPE
                                </button>
                                <button type="button" class="btn" id="clear-survey-boundaries-btn-${propertyCount}" 
                                        onclick="console.log('CLEAR clicked for property ${propertyCount}'); clearAdditionalSurveyBoundaries(${propertyCount});"
                                        style="background: #dc3545; color: white; border: none; border-radius: 6px; padding: 8px 16px;">
                                    <i class="fas fa-trash"></i> CLEAR ALL
                                </button>
                                    </div>
                            
                            <!-- Real-time Area Comparison -->
                            <div id="survey-area-feedback-${propertyCount}" style="display: none; padding: 12px; background: white; border-radius: 6px; margin-bottom: 15px; border-left: 4px solid #2196f3;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <span style="font-size: 12px; color: #666;">Target Area:</span>
                                        <strong style="font-size: 16px; color: #2196f3; margin-left: 8px;"><span id="target-survey-area-${propertyCount}">0</span> m²</strong>
                                </div>
                                    <div>
                                        <span style="font-size: 12px; color: #666;">Current Shape:</span>
                                        <strong style="font-size: 16px; color: #4caf50; margin-left: 8px;"><span id="current-survey-area-${propertyCount}">0</span> m²</strong>
                            </div>
                                    <div>
                                        <span style="font-size: 12px; color: #666;">Difference:</span>
                                        <strong style="font-size: 16px; margin-left: 8px;"><span id="survey-area-difference-${propertyCount}">0%</span></strong>
                        </div>
                                    </div>
                                <div id="survey-area-status-${propertyCount}" style="margin-top: 8px; padding: 6px; border-radius: 4px; text-align: center; font-weight: bold;"></div>
                            </div>
                            
                            <!-- Dynamic Boundary Lines Container -->
                            <div id="boundary-lines-container-${propertyCount}">
                                <!-- Boundary lines will be added here dynamically -->
                        </div>
                        
                            <!-- Hidden fields for legacy compatibility -->
                            <input type="hidden" name="additional_survey_boundaries_data_${propertyCount}" id="survey-boundaries-data-${propertyCount}">
                            <input type="hidden" name="additional_drawn_polygon_coordinates_${propertyCount}" id="drawn-polygon-coordinates-${propertyCount}">
                        </div>

                        
                    </div>
                </div>
                
                <!-- Building Appraisal -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-calculator"></i> Building Appraisal</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Classification</label>
                            <div class="input-group">
                                <i class="fas fa-tag input-icon"></i>
                                <select name="additional_classification_${propertyCount}" class="form-control" required
                                        onchange="">
                                    <option value="">-- Select Classification --</option>
                                    <option value="Agricultural">Agricultural</option>
                                    <option value="Residential">Residential</option>
                                    <option value="Commercial">Commercial</option>
                                    <option value="Industrial">Industrial</option>
                                    <option value="Institutional">Institutional</option>
                                    <option value="Forest">Forest</option>
                                    <option value="Mineral">Mineral</option>
                                    <option value="National Park">National Park</option>
                                    <option value="Reclamation">Reclamation</option>
                                    <option value="Fishpond">Fishpond</option>
                                    <option value="Marshland">Marshland</option>
                                    <option value="Mangrove">Mangrove</option>
                                    <option value="Easement">Easement</option>
                                    <option value="Road Right of Way">Road Right of Way</option>
                                    <option value="River">River</option>
                                    <option value="Creek">Creek</option>
                                    <option value="Lake">Lake</option>
                                    <option value="Cemetery">Cemetery</option>
                                    <option value="Buffer Zone">Buffer Zone</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required">Area (sq.m.)</label>
                            <div class="input-group">
                                <i class="fas fa-ruler input-icon"></i>
                                <input type="number" name="additional_area_${propertyCount}" class="form-control" required
                                       step="0.01" min="0" placeholder="Enter area in square meters"
                                       onchange="checkAdditionalGenerateShape(${propertyCount})"
                                       oninput="checkAdditionalGenerateShape(${propertyCount})">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Unit Value</label>
                            <div class="input-group">
                                <i class="fas fa-dollar-sign input-icon"></i>
                                <input type="number" name="additional_unit_value_${propertyCount}" class="form-control" step="0.01" min="0" placeholder="₱">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Actual Use</label>
                            <div class="input-group">
                                <i class="fas fa-building input-icon"></i>
                                <input type="text" name="additional_actual_use_${propertyCount}" class="form-control"
                                       placeholder="Enter actual use">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <!-- Empty space to maintain 3-column layout -->
                        </div>
                        
                        <div class="form-group">
                            <!-- Empty space to maintain 3-column layout -->
                        </div>
                    </div>
                    
                    <!-- Building Specific Information -->
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">General Discretion</label>
                            <div class="input-group">
                                <i class="fas fa-clipboard-list input-icon"></i>
                                <select name="additional_general_discretion_${propertyCount}" class="form-control" required>
                                    <option value="">-- Select General Discretion --</option>
                                    <option value="New Construction">New Construction</option>
                                    <option value="Renovation">Renovation</option>
                                    <option value="Addition">Addition</option>
                                    <option value="Demolition">Demolition</option>
                                    <option value="Repair">Repair</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required">Structure Type</label>
                            <div class="input-group">
                                <i class="fas fa-cube input-icon"></i>
                                <select name="additional_structure_type_${propertyCount}" class="form-control" required>
                                    <option value="">-- Select Structure Type --</option>
                                    <option value="Concrete">Concrete</option>
                                    <option value="Steel">Steel</option>
                                    <option value="Wood">Wood</option>
                                    <option value="Masonry">Masonry</option>
                                    <option value="Mixed">Mixed</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Building Permit Number</label>
                            <div class="input-group">
                                <i class="fas fa-file-alt input-icon"></i>
                                <input type="text" name="additional_building_permit_number_${propertyCount}" class="form-control" placeholder="Enter building permit number">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Condominium Certificate</label>
                            <div class="input-group">
                                <i class="fas fa-certificate input-icon"></i>
                                <input type="text" name="additional_condominium_certificate_${propertyCount}" class="form-control" placeholder="Enter condominium certificate number">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Certificate of Completion Issued</label>
                            <div class="input-group">
                                <i class="fas fa-check-circle input-icon"></i>
                                <input type="text" name="additional_certificate_completion_issued_${propertyCount}" class="form-control" value="YES" readonly style="background: #e8f5e9; color: #2e7d32; font-weight: 600;">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Date Constructed/Completed</label>
                            <div class="input-group">
                                <i class="fas fa-calendar input-icon"></i>
                                <input type="date" name="additional_date_constructed_completed_${propertyCount}" class="form-control">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Date Occupied</label>
                            <div class="input-group">
                                <i class="fas fa-calendar-check input-icon"></i>
                                <input type="date" name="additional_date_occupied_${propertyCount}" class="form-control">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Building Age (Years)</label>
                            <div class="input-group">
                                <i class="fas fa-clock input-icon"></i>
                                <input type="number" name="additional_building_age_${propertyCount}" class="form-control" min="0" placeholder="Enter building age in years">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Number of Storeys</label>
                            <div class="input-group">
                                <i class="fas fa-layer-group input-icon"></i>
                                <input type="number" name="additional_number_of_storeys_${propertyCount}" class="form-control" min="1" max="50" placeholder="Enter number of storeys" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Area of 1st Floor (sq. m.)</label>
                            <div class="input-group">
                                <i class="fas fa-ruler input-icon"></i>
                                <input type="number" name="additional_area_1st_floor_${propertyCount}" class="form-control" step="0.01" min="0" placeholder="Enter 1st floor area">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Area of 2nd Floor (sq. m.)</label>
                            <div class="input-group">
                                <i class="fas fa-ruler input-icon"></i>
                                <input type="number" name="additional_area_2nd_floor_${propertyCount}" class="form-control" step="0.01" min="0" placeholder="Enter 2nd floor area">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Area of 3rd Floor (sq. m.)</label>
                            <div class="input-group">
                                <i class="fas fa-ruler input-icon"></i>
                                <input type="number" name="additional_area_3rd_floor_${propertyCount}" class="form-control" step="0.01" min="0" placeholder="Enter 3rd floor area">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Area of 4th Floor (sq. m.)</label>
                            <div class="input-group">
                                <i class="fas fa-ruler input-icon"></i>
                                <input type="number" name="additional_area_4th_floor_${propertyCount}" class="form-control" step="0.01" min="0" placeholder="Enter 4th floor area">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Total Area (sq. m.)</label>
                            <div class="input-group">
                                <i class="fas fa-calculator input-icon"></i>
                                <input type="number" name="additional_total_area_${propertyCount}" id="additional_total_area_calculated_${propertyCount}" class="form-control" step="0.01" min="0" placeholder="Auto-calculated" readonly>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Structural Material Checklists for Additional Property -->
                    <div class="form-section" style="margin-top: 30px;">
                        <h4 class="subsection-title"><i class="fas fa-clipboard-list"></i> Structural Material (Checklists)</h4>
                        
                        <!-- Roof Materials -->
                        <div class="form-row">
                            <div class="col-12">
                                <h5><i class="fas fa-home"></i> Roof</h5>
                                <div class="material-checklist">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="additional_roof_materials_${propertyCount}[]" value="Reinforced Concrete" id="additional_roof_reinforced_concrete_${propertyCount}">
                                        <label class="form-check-label" for="additional_roof_reinforced_concrete_${propertyCount}">Reinforced Concrete</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="additional_roof_materials_${propertyCount}[]" value="G.I. Sheet" id="additional_roof_gi_sheet_${propertyCount}">
                                        <label class="form-check-label" for="additional_roof_gi_sheet_${propertyCount}">G.I. Sheet</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="additional_roof_materials_${propertyCount}[]" value="Aluminum" id="additional_roof_aluminum_${propertyCount}">
                                        <label class="form-check-label" for="additional_roof_aluminum_${propertyCount}">Aluminum</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="additional_roof_materials_${propertyCount}[]" value="Asbestos" id="additional_roof_asbestos_${propertyCount}">
                                        <label class="form-check-label" for="additional_roof_asbestos_${propertyCount}">Asbestos</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="additional_roof_materials_${propertyCount}[]" value="Tiles" id="additional_roof_tiles_${propertyCount}">
                                        <label class="form-check-label" for="additional_roof_tiles_${propertyCount}">Tiles</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="additional_roof_materials_${propertyCount}[]" value="Long Span" id="additional_roof_long_span_${propertyCount}">
                                        <label class="form-check-label" for="additional_roof_long_span_${propertyCount}">Long Span</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="additional_roof_materials_${propertyCount}[]" value="Concrete Deck" id="additional_roof_concrete_deck_${propertyCount}">
                                        <label class="form-check-label" for="additional_roof_concrete_deck_${propertyCount}">Concrete Deck</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="additional_roof_materials_${propertyCount}[]" value="Nipa/Anahaw/Cogon" id="additional_roof_nipa_${propertyCount}">
                                        <label class="form-check-label" for="additional_roof_nipa_${propertyCount}">Nipa/Anahaw/Cogon</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="additional_roof_materials_${propertyCount}[]" value="Others" id="additional_roof_others_${propertyCount}">
                                        <label class="form-check-label" for="additional_roof_others_${propertyCount}">Others (Specify)</label>
                                    </div>
                                    <div class="form-group" id="additional_roof_others_specify_${propertyCount}" style="display: none; margin-top: 10px;">
                                        <input type="text" name="additional_roof_others_specify_${propertyCount}" class="form-control" placeholder="Please specify other roof material">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Flooring Materials -->
                        <div class="form-row" style="margin-top: 20px;">
                            <div class="col-12">
                                <h5><i class="fas fa-layer-group"></i> Flooring</h5>
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Material</th>
                                                <th>1st Flr.</th>
                                                <th>2nd Flr.</th>
                                                <th>3rd Flr.</th>
                                                <th>4th Flr.</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>Reinforced Concrete (for upper floors)</td>
                                                <td><input type="checkbox" name="additional_flooring_1st_${propertyCount}[]" value="Reinforced Concrete"></td>
                                                <td><input type="checkbox" name="additional_flooring_2nd_${propertyCount}[]" value="Reinforced Concrete"></td>
                                                <td><input type="checkbox" name="additional_flooring_3rd_${propertyCount}[]" value="Reinforced Concrete"></td>
                                                <td><input type="checkbox" name="additional_flooring_4th_${propertyCount}[]" value="Reinforced Concrete"></td>
                                            </tr>
                                            <tr>
                                                <td>Plain Cement</td>
                                                <td><input type="checkbox" name="additional_flooring_1st_${propertyCount}[]" value="Plain Cement"></td>
                                                <td><input type="checkbox" name="additional_flooring_2nd_${propertyCount}[]" value="Plain Cement"></td>
                                                <td><input type="checkbox" name="additional_flooring_3rd_${propertyCount}[]" value="Plain Cement"></td>
                                                <td><input type="checkbox" name="additional_flooring_4th_${propertyCount}[]" value="Plain Cement"></td>
                                            </tr>
                                            <tr>
                                                <td>Marble</td>
                                                <td><input type="checkbox" name="additional_flooring_1st_${propertyCount}[]" value="Marble"></td>
                                                <td><input type="checkbox" name="additional_flooring_2nd_${propertyCount}[]" value="Marble"></td>
                                                <td><input type="checkbox" name="additional_flooring_3rd_${propertyCount}[]" value="Marble"></td>
                                                <td><input type="checkbox" name="additional_flooring_4th_${propertyCount}[]" value="Marble"></td>
                                            </tr>
                                            <tr>
                                                <td>Wood</td>
                                                <td><input type="checkbox" name="additional_flooring_1st_${propertyCount}[]" value="Wood"></td>
                                                <td><input type="checkbox" name="additional_flooring_2nd_${propertyCount}[]" value="Wood"></td>
                                                <td><input type="checkbox" name="additional_flooring_3rd_${propertyCount}[]" value="Wood"></td>
                                                <td><input type="checkbox" name="additional_flooring_4th_${propertyCount}[]" value="Wood"></td>
                                            </tr>
                                            <tr>
                                                <td>Tiles</td>
                                                <td><input type="checkbox" name="additional_flooring_1st_${propertyCount}[]" value="Tiles"></td>
                                                <td><input type="checkbox" name="additional_flooring_2nd_${propertyCount}[]" value="Tiles"></td>
                                                <td><input type="checkbox" name="additional_flooring_3rd_${propertyCount}[]" value="Tiles"></td>
                                                <td><input type="checkbox" name="additional_flooring_4th_${propertyCount}[]" value="Tiles"></td>
                                            </tr>
                                            <tr>
                                                <td>Others (Specify)</td>
                                                <td><input type="checkbox" name="additional_flooring_1st_${propertyCount}[]" value="Others"></td>
                                                <td><input type="checkbox" name="additional_flooring_2nd_${propertyCount}[]" value="Others"></td>
                                                <td><input type="checkbox" name="additional_flooring_3rd_${propertyCount}[]" value="Others"></td>
                                                <td><input type="checkbox" name="additional_flooring_4th_${propertyCount}[]" value="Others"></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="form-group" style="margin-top: 10px;">
                                    <label class="form-label">Others Specify (Flooring)</label>
                                    <input type="text" name="additional_flooring_others_specify_${propertyCount}" class="form-control" placeholder="Please specify other flooring materials">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Walls & Partition Materials -->
                        <div class="form-row" style="margin-top: 20px;">
                            <div class="col-12">
                                <h5><i class="fas fa-cube"></i> Walls & Partition</h5>
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Material</th>
                                                <th>1st Flr.</th>
                                                <th>2nd Flr.</th>
                                                <th>3rd Flr.</th>
                                                <th>4th Flr.</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>Reinforced Concrete</td>
                                                <td><input type="checkbox" name="additional_walls_1st_${propertyCount}[]" value="Reinforced Concrete"></td>
                                                <td><input type="checkbox" name="additional_walls_2nd_${propertyCount}[]" value="Reinforced Concrete"></td>
                                                <td><input type="checkbox" name="additional_walls_3rd_${propertyCount}[]" value="Reinforced Concrete"></td>
                                                <td><input type="checkbox" name="additional_walls_4th_${propertyCount}[]" value="Reinforced Concrete"></td>
                                            </tr>
                                            <tr>
                                                <td>Plain Cement</td>
                                                <td><input type="checkbox" name="additional_walls_1st_${propertyCount}[]" value="Plain Cement"></td>
                                                <td><input type="checkbox" name="additional_walls_2nd_${propertyCount}[]" value="Plain Cement"></td>
                                                <td><input type="checkbox" name="additional_walls_3rd_${propertyCount}[]" value="Plain Cement"></td>
                                                <td><input type="checkbox" name="additional_walls_4th_${propertyCount}[]" value="Plain Cement"></td>
                                            </tr>
                                            <tr>
                                                <td>Wood</td>
                                                <td><input type="checkbox" name="additional_walls_1st_${propertyCount}[]" value="Wood"></td>
                                                <td><input type="checkbox" name="additional_walls_2nd_${propertyCount}[]" value="Wood"></td>
                                                <td><input type="checkbox" name="additional_walls_3rd_${propertyCount}[]" value="Wood"></td>
                                                <td><input type="checkbox" name="additional_walls_4th_${propertyCount}[]" value="Wood"></td>
                                            </tr>
                                            <tr>
                                                <td>CHB</td>
                                                <td><input type="checkbox" name="additional_walls_1st_${propertyCount}[]" value="CHB"></td>
                                                <td><input type="checkbox" name="additional_walls_2nd_${propertyCount}[]" value="CHB"></td>
                                                <td><input type="checkbox" name="additional_walls_3rd_${propertyCount}[]" value="CHB"></td>
                                                <td><input type="checkbox" name="additional_walls_4th_${propertyCount}[]" value="CHB"></td>
                                            </tr>
                                            <tr>
                                                <td>G.I. Sheet</td>
                                                <td><input type="checkbox" name="additional_walls_1st_${propertyCount}[]" value="G.I. Sheet"></td>
                                                <td><input type="checkbox" name="additional_walls_2nd_${propertyCount}[]" value="G.I. Sheet"></td>
                                                <td><input type="checkbox" name="additional_walls_3rd_${propertyCount}[]" value="G.I. Sheet"></td>
                                                <td><input type="checkbox" name="additional_walls_4th_${propertyCount}[]" value="G.I. Sheet"></td>
                                            </tr>
                                            <tr>
                                                <td>Build a wall</td>
                                                <td><input type="checkbox" name="additional_walls_1st_${propertyCount}[]" value="Build a wall"></td>
                                                <td><input type="checkbox" name="additional_walls_2nd_${propertyCount}[]" value="Build a wall"></td>
                                                <td><input type="checkbox" name="additional_walls_3rd_${propertyCount}[]" value="Build a wall"></td>
                                                <td><input type="checkbox" name="additional_walls_4th_${propertyCount}[]" value="Build a wall"></td>
                                            </tr>
                                            <tr>
                                                <td>Sawali</td>
                                                <td><input type="checkbox" name="additional_walls_1st_${propertyCount}[]" value="Sawali"></td>
                                                <td><input type="checkbox" name="additional_walls_2nd_${propertyCount}[]" value="Sawali"></td>
                                                <td><input type="checkbox" name="additional_walls_3rd_${propertyCount}[]" value="Sawali"></td>
                                                <td><input type="checkbox" name="additional_walls_4th_${propertyCount}[]" value="Sawali"></td>
                                            </tr>
                                            <tr>
                                                <td>Bamboo</td>
                                                <td><input type="checkbox" name="additional_walls_1st_${propertyCount}[]" value="Bamboo"></td>
                                                <td><input type="checkbox" name="additional_walls_2nd_${propertyCount}[]" value="Bamboo"></td>
                                                <td><input type="checkbox" name="additional_walls_3rd_${propertyCount}[]" value="Bamboo"></td>
                                                <td><input type="checkbox" name="additional_walls_4th_${propertyCount}[]" value="Bamboo"></td>
                                            </tr>
                                            <tr>
                                                <td>Others (Specify)</td>
                                                <td><input type="checkbox" name="additional_walls_1st_${propertyCount}[]" value="Others"></td>
                                                <td><input type="checkbox" name="additional_walls_2nd_${propertyCount}[]" value="Others"></td>
                                                <td><input type="checkbox" name="additional_walls_3rd_${propertyCount}[]" value="Others"></td>
                                                <td><input type="checkbox" name="additional_walls_4th_${propertyCount}[]" value="Others"></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="form-group" style="margin-top: 10px;">
                                    <label class="form-label">Others Specify (Walls & Partition)</label>
                                    <input type="text" name="additional_walls_others_specify_${propertyCount}" class="form-control" placeholder="Please specify other wall materials">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Co-Ownership Button within Land Appraisal -->
                    <div style="text-align: center; margin: 20px 0;">
                        <button type="button" class="btn btn-primary btn-sm" id="toggle-co-ownership-${propertyCount}" 
                                onclick="toggleAdditionalCoOwnership(${propertyCount})">
                            <i class="fas fa-toggle-on"></i> Enable Co-Ownership
                        </button>
                    </div>
                    
                    <div id="additional-co-owners-container-${propertyCount}" style="display: none;">
                        <div class="co-owner-entry" data-index="0">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Co-Owner Last Name</label>
                                    <div class="input-group">
                                        <i class="fas fa-user input-icon"></i>
                                        <input type="text" name="additional_co_owners_${propertyCount}[0][lname]" class="form-control" placeholder="Enter co-owner last name">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Co-Owner First Name</label>
                                    <div class="input-group">
                                        <i class="fas fa-user input-icon"></i>
                                        <input type="text" name="additional_co_owners_${propertyCount}[0][fname]" class="form-control" placeholder="Enter co-owner first name">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Co-Owner Middle Name</label>
                                    <div class="input-group">
                                        <i class="fas fa-user input-icon"></i>
                                        <input type="text" name="additional_co_owners_${propertyCount}[0][mname]" class="form-control" placeholder="Enter co-owner middle name">
                                    </div>
                                </div>
                            </div>
                          
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Co-Owner Contact</label>
                                    <div class="input-group">
                                        <i class="fas fa-phone input-icon"></i>
                                        <input type="text" name="additional_co_owners_${propertyCount}[0][contact]" class="form-control" placeholder="Enter co-owner contact">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <!-- Empty space to maintain 3-column layout -->
                                </div>
                                
                                <div class="form-group">
                                    <!-- Empty space to maintain 3-column layout -->
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group full-width">
                                    <label class="form-label">Co-Owner Address</label>
                                    <div class="input-group">
                                        <i class="fas fa-map-marker-alt input-icon"></i>
                                        <textarea name="additional_co_owners_${propertyCount}[0][address]" class="form-control" rows="2" placeholder="Enter co-owner address"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div style="text-align: center; margin: 20px 0;">
                            <button type="button" class="btn btn-success btn-sm" onclick="addAdditionalCoOwner(${propertyCount})">
                                <i class="fas fa-plus"></i> Add Another Co-Owner
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Property Images Upload Section for Additional Property -->
                <div class="form-section" style="margin-top: 30px;">
                    <h4 class="subsection-title"><i class="fas fa-images"></i> Property Images Upload</h4>
                    <div class="form-group">
                        <label class="form-label">Upload Property Images</label>
                        <div class="image-upload-container">
                            <input type="file" name="additional_property_images_${propertyCount}[]" id="additional-property-images-${propertyCount}" multiple accept="image/*" class="form-control-file" onchange="handleAdditionalPropertyFileSelection(this)" style="display: none;">
                            
                            <!-- Add Images Button -->
                            <div class="add-more-container" id="additional-add-more-container-${propertyCount}" style="text-align: center;">
                                <button type="button" class="btn btn-primary" onclick="document.getElementById('additional-property-images-${propertyCount}').click()">
                                    <i class="fas fa-plus"></i> Add Property Images
                                </button>
                                <div class="form-text mt-2">Maximum 5 images, 5MB each (JPG, PNG, GIF)</div>
                            </div>
                        </div>
                        
                        <div class="image-preview-container" id="additional-image-preview-container-${propertyCount}" style="display: none; margin-top: 15px;">
                            <h6>Selected Images (<span id="additional-image-count-${propertyCount}">0</span>/5):</h6>
                            <div class="image-preview-grid" id="additional-image-preview-grid-${propertyCount}"></div>
                        </div>
                    </div>
                </div>
            `;
            
            container.appendChild(propertyDiv);
            console.log('✅ Additional Property HTML appended to container');
            console.log('🔍 PropertyDiv ID:', propertyDiv.id);
            console.log('🔍 PropertyDiv added to DOM:', document.getElementById(`property-${propertyCount}`) !== null);
            
            // IMMEDIATELY initialize the data structure (before event listeners)
            if (!window.additionalSurveyData) {
                window.additionalSurveyData = {};
                console.log('✅ Created global additionalSurveyData object');
            }
            
            window.additionalSurveyData[propertyCount] = {
                markers: [],
                guideLines: [],
                polygon: null,
                startMarker: null,
                boundaryCounter: 0
            };
            console.log('✅ Pre-initialized data structure for property', propertyCount);
            
            // Verify survey elements were created
            setTimeout(() => {
                console.log('🔍 Verifying survey elements for property', propertyCount);
                console.log('  - Start button:', document.getElementById(`start-guided-survey-btn-${propertyCount}`) !== null);
                console.log('  - Add button:', document.getElementById(`add-boundary-line-btn-${propertyCount}`) !== null);
                console.log('  - Container:', document.getElementById(`boundary-lines-container-${propertyCount}`) !== null);
            }, 50);
            
            // Setup area calculation for this additional property
            const areaFields = [
                `input[name="additional_area_1st_floor_${propertyCount}"]`,
                `input[name="additional_area_2nd_floor_${propertyCount}"]`,
                `input[name="additional_area_3rd_floor_${propertyCount}"]`,
                `input[name="additional_area_4th_floor_${propertyCount}"]`
            ];
            
            areaFields.forEach(selector => {
                const field = document.querySelector(selector);
                if (field) {
                    field.addEventListener('input', () => calculateAdditionalTotalArea(propertyCount));
                    field.addEventListener('change', () => calculateAdditionalTotalArea(propertyCount));
                }
            });
            
            // Setup roof "Others" handler for this additional property
            setupAdditionalRoofOthersHandler(propertyCount);
            
            // Initialize survey system for this additional property
            console.log('⏰ Setting up initialization for Additional Property', propertyCount);
            
            // Use multiple attempts to ensure DOM is ready
            let attempts = 0;
            const maxAttempts = 10;
            const tryInitialize = () => {
                attempts++;
                console.log(`🔄 Attempt ${attempts} to initialize Additional Property`, propertyCount);
                
                // Check if the buttons exist in DOM
                const startBtn = document.getElementById(`start-guided-survey-btn-${propertyCount}`);
                const addBtn = document.getElementById(`add-boundary-line-btn-${propertyCount}`);
                const container = document.getElementById(`boundary-lines-container-${propertyCount}`);
                
                console.log('🔍 DOM Check:', {
                    startBtn: !!startBtn,
                    addBtn: !!addBtn,
                    container: !!container,
                    attempt: attempts
                });
                
                if (startBtn && addBtn && container) {
                    console.log('✅ All elements found! Initializing...');
                    if (typeof initializeAdditionalPropertySurvey === 'function') {
                        initializeAdditionalPropertySurvey(propertyCount);
                    } else {
                        console.error('❌ initializeAdditionalPropertySurvey function not found!');
                    }
                } else if (attempts < maxAttempts) {
                    console.log(`⏳ Elements not ready yet, retrying in 100ms... (${maxAttempts - attempts} attempts left)`);
                    setTimeout(tryInitialize, 100);
                } else {
                    console.error('❌ Failed to find elements after', maxAttempts, 'attempts');
                    console.error('Missing elements:', {
                        startBtn: !startBtn,
                        addBtn: !addBtn,
                        container: !container
                    });
                }
            };
            
            // Start initialization with small delay
            setTimeout(tryInitialize, 100);
            
            // Update the add button text
            const addBtn = document.getElementById('add-property-btn');
            if (addBtn) {
                addBtn.innerHTML = `<i class="fas fa-plus"></i> Add Another Property (${propertyCount + 1})`;
            }
        }
        
        // Make function globally accessible
        window.removeProperty = function(propertyId) {
            const propertyDiv = document.getElementById(`property-${propertyId}`);
            if (propertyDiv) {
                propertyDiv.remove();
                
                // Update the add button text
                const addBtn = document.getElementById('add-property-btn');
                if (addBtn) {
                    const remainingProperties = document.querySelectorAll('.additional-property').length;
                    if (remainingProperties === 0) {
                        addBtn.innerHTML = `<i class="fas fa-plus"></i> Add Another Property`;
                    } else {
                        addBtn.innerHTML = `<i class="fas fa-plus"></i> Add Another Property (${remainingProperties + 1})`;
                    }
                }
            }
        }

        // Additional Property Co-Ownership Management
        let additionalCoOwnerIndexes = {}; // Track co-owner indexes for each property
        
        // Toggle co-ownership for additional properties
        // Make function globally accessible
        window.toggleAdditionalCoOwnership = function(propertyIndex) {
            const container = document.getElementById(`additional-co-owners-container-${propertyIndex}`);
            const toggleBtn = document.getElementById(`toggle-co-ownership-${propertyIndex}`);
            
            if (!container || !toggleBtn) return;
            
            const isEnabled = container.style.display !== 'none';
            
            if (isEnabled) {
                // Disable co-ownership
                container.style.display = 'none';
                toggleBtn.innerHTML = '<i class="fas fa-toggle-on"></i> Enable Co-Ownership';
                toggleBtn.className = 'btn btn-primary btn-sm';
                
                // Clear all co-owner fields
                const coOwnerInputs = container.querySelectorAll('input, textarea');
                coOwnerInputs.forEach(input => {
                    input.value = '';
                });
                
                // Remove additional co-owners (keep only the first one)
                const additionalCoOwners = container.querySelectorAll('.co-owner-entry:not([data-index="0"])');
                additionalCoOwners.forEach(coOwner => {
                    coOwner.remove();
                });
                
                // Reset index
                additionalCoOwnerIndexes[propertyIndex] = 1;
            } else {
                // Enable co-ownership
                container.style.display = 'block';
                toggleBtn.innerHTML = '<i class="fas fa-toggle-off"></i> Disable Co-Ownership';
                toggleBtn.className = 'btn btn-secondary btn-sm';
                
                // Initialize index if not exists
                if (!additionalCoOwnerIndexes[propertyIndex]) {
                    additionalCoOwnerIndexes[propertyIndex] = 1;
                }
            }
        }
        
        // Add additional co-owner for specific property
        function addAdditionalCoOwner(propertyIndex) {
            const container = document.getElementById(`additional-co-owners-container-${propertyIndex}`);
            if (!container) return;
            
            // Initialize index if not exists
            if (!additionalCoOwnerIndexes[propertyIndex]) {
                additionalCoOwnerIndexes[propertyIndex] = 1;
            }
            
            const coOwnerIndex = additionalCoOwnerIndexes[propertyIndex];
            const newCoOwner = document.createElement('div');
            newCoOwner.className = 'co-owner-entry';
            newCoOwner.setAttribute('data-index', coOwnerIndex);
            
            newCoOwner.innerHTML = `
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Co-Owner Last Name</label>
                        <div class="input-group">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" name="additional_co_owners_${propertyIndex}[${coOwnerIndex}][lname]" class="form-control" placeholder="Enter co-owner last name">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Co-Owner First Name</label>
                        <div class="input-group">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" name="additional_co_owners_${propertyIndex}[${coOwnerIndex}][fname]" class="form-control" placeholder="Enter co-owner first name">
                        </div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Co-Owner Middle Name</label>
                        <div class="input-group">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" name="additional_co_owners_${propertyIndex}[${coOwnerIndex}][mname]" class="form-control" placeholder="Enter co-owner middle name">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Co-Owner Contact</label>
                        <div class="input-group">
                            <i class="fas fa-phone input-icon"></i>
                            <input type="text" name="additional_co_owners_${propertyIndex}[${coOwnerIndex}][contact]" class="form-control" placeholder="Enter co-owner contact">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeAdditionalCoOwner(${propertyIndex}, ${coOwnerIndex})">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group full-width">
                        <label class="form-label">Co-Owner Address</label>
                        <div class="input-group">
                            <i class="fas fa-map-marker-alt input-icon"></i>
                            <textarea name="additional_co_owners_${propertyIndex}[${coOwnerIndex}][address]" class="form-control" rows="2" placeholder="Enter co-owner address"></textarea>
                        </div>
                    </div>
                </div>
            `;
            
            // Insert before the "Add Another Co-Owner" button
            const addButton = container.querySelector('div[style*="text-align: center"]');
            container.insertBefore(newCoOwner, addButton);
            
            // Increment index for next co-owner
            additionalCoOwnerIndexes[propertyIndex]++;
        }
        
        // Remove additional co-owner
        function removeAdditionalCoOwner(propertyIndex, coOwnerIndex) {
            const container = document.getElementById(`additional-co-owners-container-${propertyIndex}`);
            if (!container) return;
            
            const coOwnerEntry = container.querySelector(`[data-index="${coOwnerIndex}"]`);
            if (coOwnerEntry) {
                coOwnerEntry.remove();
            }
        }

    </script>
    
    <!-- Philippine Address Selector Script -->
    <script src="js/ph-address-selector.js"></script>
    <script>
        // CRITICAL: Define updateCompleteSequence FIRST to prevent ReferenceError
        function updateCompleteSequence() {
            const north = document.getElementById('boundary-north')?.value || '';
            const east = document.getElementById('boundary-east')?.value || '';
            const south = document.getElementById('boundary-south')?.value || '';
            const west = document.getElementById('boundary-west')?.value || '';
            
            const lines = [];
            if (north.trim()) lines.push('Line 1: ' + north);
            if (east.trim()) lines.push('Line 2: ' + east);
            if (south.trim()) lines.push('Line 3: ' + south);
            if (west.trim()) lines.push('Line 4: ' + west);
            
            const sequence = lines.join('\n');
            const completeSequenceField = document.getElementById('complete_sequence');
            if (completeSequenceField) {
                completeSequenceField.value = sequence;
            }
        }
        
        // Make it globally accessible immediately
        window.updateCompleteSequence = updateCompleteSequence;
        
        // Force text visibility on dropdowns
        document.addEventListener('DOMContentLoaded', function() {
            // Force text color on all select elements
            const selects = document.querySelectorAll('select');
            selects.forEach(function(select) {
                select.style.color = '#333333';
                select.style.fontWeight = '400';
                select.style.opacity = '1';
                select.style.webkitTextFillColor = '#333333';
                select.style.webkitOpacity = '1';
                select.style.lineHeight = '1.5';
                select.style.height = 'auto';
                select.style.minHeight = '48px';
                select.style.display = 'flex';
                select.style.alignItems = 'center';
                select.style.verticalAlign = 'middle';
                select.style.textAlign = 'left';
                select.style.textIndent = '0';
                select.style.whiteSpace = 'nowrap';
                select.style.overflow = 'hidden';
                select.style.textOverflow = '';
                
                // Force color on options
                const options = select.querySelectorAll('option');
                options.forEach(function(option) {
                    option.style.color = '#333333';
                    option.style.fontWeight = '400';
                    option.style.lineHeight = '1.5';
                    option.style.padding = '8px 12px';
                });
            });
            
            // Force text color on all form controls
            const formControls = document.querySelectorAll('.form-control');
            formControls.forEach(function(control) {
                control.style.color = '#333333';
                control.style.fontWeight = '400';
                control.style.opacity = '1';
                control.style.webkitTextFillColor = '#333333';
                control.style.webkitOpacity = '1';
                control.style.lineHeight = '1.5';
                control.style.height = 'auto';
                control.style.minHeight = '48px';
                control.style.display = 'flex';
                control.style.alignItems = 'center';
                control.style.verticalAlign = 'middle';
                control.style.textAlign = 'left';
                control.style.textIndent = '0';
                control.style.whiteSpace = 'nowrap';
                control.style.overflow = 'hidden';
                control.style.textOverflow = '';
            });
            
            // Special handling for disabled elements
            const disabledSelects = document.querySelectorAll('select:disabled, select[disabled]');
            disabledSelects.forEach(function(select) {
                select.style.color = '#333333';
                select.style.fontWeight = '400';
                select.style.opacity = '1';
                select.style.webkitTextFillColor = '#333333';
                select.style.webkitOpacity = '1';
            });
        });
        
        // Enhanced address selector with combined address field
        $(document).ready(function() {
            // Wait a bit to ensure the Philippine address selector is loaded
            setTimeout(function() {
                // Check if my_handlers exists
                if (typeof my_handlers !== 'undefined') {
                    console.log('Philippine address selector loaded successfully');
                    
                    // Override the original onchange_barangay to update combined address
                    my_handlers.onchange_barangay = function() {
                        // set selected text to input
                        var barangay_text = $(this).find("option:selected").text();
                        let barangay_input = $('#barangay-text');
                        barangay_input.val(barangay_text);
                        
                        // Update combined address field
                        updateCombinedAddress();
                    };
                    
                    // Function to update the combined address field
                    function updateCombinedAddress() {
                        var region = $('#region-text').val();
                        var province = $('#province-text').val();
                        var city = $('#city-text').val();
                        var barangay = $('#barangay-text').val();
                        var street = $('input[name="street_address"]').val();
                        
                        var addressParts = [];
                        if (street) addressParts.push(street);
                        if (barangay) addressParts.push(barangay);
                        if (city) addressParts.push(city);
                        if (province) addressParts.push(province);
                        if (region) addressParts.push(region);
                        
                        var combinedAddress = addressParts.join(', ');
                        $('#address-combined').val(combinedAddress);
                    }
                    
                    // Update combined address when street address changes
                    $('input[name="street_address"]').on('input', updateCombinedAddress);
                } else {
                    console.error('Philippine address selector not loaded properly');
                }
            }, 500);
        });
        
        // Bago City District and Barangay Mapping - Global variables
        window.districtMapping = {
            '01': '01', // District 1
            '02': '02'  // District 2
        };
        
        window.barangayMapping = {
            '01': [
                { code: '0006', name: 'BAGROY' },
                { code: '0007', name: 'BALINGASAG' },
                { code: '0009', name: 'BUSAY' },
                { code: '0010', name: 'CALUMANGAN' },
                { code: '0011', name: 'CARIDAD' },
                { code: '0012', name: 'DULAO' },
                { code: '0014', name: 'LAG-ASAN' },
                { code: '0018', name: 'MALINGIN' },
                { code: '0019', name: 'NAPOLES' },
                { code: '0020', name: 'PACOL' },
                { code: '0001', name: 'POBLACION' },
                { code: '0021', name: 'SAGASA' },
                { code: '0022', name: 'SAMPNIT' },
                { code: '0023', name: 'TABUNAN' },
                { code: '0024', name: 'TALOC' }
            ],
            '02': [
                { code: '0002', name: 'ABUANAN' },
                { code: '0003', name: 'ALIANZA' },
                { code: '0004', name: 'ATIPULUAN' },
                { code: '0005', name: 'BACONG-MONTILLA' },
                { code: '0008', name: 'BINUBUHAN' },
                { code: '0016', name: 'DON JORGE L. ARANETA' },
                { code: '0013', name: 'ILIJAN' },
                { code: '0015', name: 'MA-AO BO' },
                { code: '0017', name: 'MAILUM' }
            ]
        };
        
        
        // Simple functions for property location
        function updatePropertyBarangays(districtValue) {
            console.log('updatePropertyBarangays called with:', districtValue);
            
            var barangaySelect = document.getElementById('property_barangay');
            var pinInput = document.querySelector('input[name="pin"]');
            
            if (!barangaySelect) {
                console.error('Barangay select not found!');
                return;
            }
            
            // Clear existing options
            barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';
            if (pinInput) pinInput.value = '';
            
            // Barangay data
            var barangays = {
                '01': [
                    {code: '0006', name: 'BAGROY'},
                    {code: '0007', name: 'BALINGASAG'},
                    {code: '0009', name: 'BUSAY'},
                    {code: '0010', name: 'CALUMANGAN'},
                    {code: '0011', name: 'CARIDAD'},
                    {code: '0012', name: 'DULAO'},
                    {code: '0014', name: 'LAG-ASAN'},
                    {code: '0018', name: 'MALINGIN'},
                    {code: '0019', name: 'NAPOLES'},
                    {code: '0020', name: 'PACOL'},
                    {code: '0001', name: 'POBLACION'},
                    {code: '0021', name: 'SAGASA'},
                    {code: '0022', name: 'SAMPNIT'},
                    {code: '0023', name: 'TABUNAN'},
                    {code: '0024', name: 'TALOC'}
                ],
                '02': [
                    {code: '0002', name: 'ABUANAN'},
                    {code: '0003', name: 'ALIANZA'},
                    {code: '0004', name: 'ATIPULUAN'},
                    {code: '0005', name: 'BACONG-MONTILLA'},
                    {code: '0008', name: 'BINUBUHAN'},
                    {code: '0016', name: 'DON JORGE L. ARANETA'},
                    {code: '0013', name: 'ILIJAN'},
                    {code: '0015', name: 'MA-AO BO'},
                    {code: '0017', name: 'MAILUM'}
                ]
            };
            
            // Populate barangay options
            if (districtValue && barangays[districtValue]) {
                console.log('Adding barangays for district:', districtValue);
                barangays[districtValue].forEach(function(barangay) {
                    console.log('Adding barangay:', barangay.name);
                    var option = document.createElement('option');
                    option.value = barangay.name;
                    option.textContent = barangay.name;
                    option.setAttribute('data-code', barangay.code);
                    barangaySelect.appendChild(option);
                });
                console.log('Total options added:', barangaySelect.options.length);
            } else {
                console.log('No barangays found for district:', districtValue);
            }
        }
        
        function updatePropertyPIN(barangayValue) {
            console.log('updatePropertyPIN called with:', barangayValue);
            
            var districtSelect = document.getElementById('property_district');
            var pinInput = document.getElementById('pin_input');
            var barangaySelect = document.getElementById('property_barangay');
            var propertyBarangayTextInput = document.getElementById('property-barangay-text');
            
            // Update property barangay text field
            if (barangaySelect && propertyBarangayTextInput) {
                var selectedOption = barangaySelect.options[barangaySelect.selectedIndex];
                if (selectedOption && selectedOption.text) {
                    propertyBarangayTextInput.value = selectedOption.text.trim();
                }
            }
            
            if (districtSelect && districtSelect.value && barangayValue && pinInput && barangaySelect) {
                // Get the selected option to access the data-code attribute for PIN generation
                var selectedOption = barangaySelect.options[barangaySelect.selectedIndex];
                var barangayCode = selectedOption.getAttribute('data-code');
                
                // Create the base PIN with all numbers: 144 + district + barangay code
                var baseNumbers = '144' + districtSelect.value + barangayCode;
                pinInput.value = baseNumbers;
                console.log('Generated base numbers:', baseNumbers);
                console.log('Using barangay code for PIN:', barangayCode);
                
                // Apply formatting using the main validation function
                validateAndAutoFillPIN(pinInput);
                
                // Focus the input and position cursor at the end for manual entry
                pinInput.focus();
                pinInput.setSelectionRange(pinInput.value.length, pinInput.value.length);
                
                // Show the map button when barangay is selected
                var showMapButton = document.getElementById('show-map-for-barangay-button');
                if (showMapButton) {
                    showMapButton.style.display = 'inline-block';
                    console.log('Show Map button displayed');
                } else {
                    console.error('Show Map button not found!');
                }
                
                // Show notification with barangay name (for display)
                var brgyName = selectedOption.text.trim();
            } else {
                if (pinInput) pinInput.value = '';
                
                // Hide the map button if no barangay selected
                var showMapButton = document.getElementById('show-map-for-barangay-button');
                if (showMapButton) {
                    showMapButton.style.display = 'none';
                }
            }
        }
        
        
        // ===========================
        // Form Data Persistence
        // ===========================
        
        // Save form data to localStorage
        function saveFormData() {
            const form = document.getElementById('registrationForm');
            if (!form) return;
            
            const formData = new FormData(form);
            const data = {};
            
            // Save all form fields
            for (let [key, value] of formData.entries()) {
                data[key] = value;
            }
            
            // Save additional property data
            const additionalProperties = [];
            const propertyContainers = document.querySelectorAll('.additional-property');
            propertyContainers.forEach((container, index) => {
                const propertyData = {};
                const inputs = container.querySelectorAll('input, select, textarea');
                inputs.forEach(input => {
                    if (input.name && input.name.includes('additional_')) {
                        propertyData[input.name] = input.value;
                    }
                });
                if (Object.keys(propertyData).length > 0) {
                    additionalProperties.push(propertyData);
                }
            });
            
            if (additionalProperties.length > 0) {
                data.additionalProperties = additionalProperties;
            }
            
            // Save co-owners data
            const coOwners = [];
            const coOwnerContainers = document.querySelectorAll('.co-owner-item');
            coOwnerContainers.forEach((container, index) => {
                const coOwnerData = {};
                const inputs = container.querySelectorAll('input, textarea');
                inputs.forEach(input => {
                    if (input.name && input.name.includes('co_owners')) {
                        coOwnerData[input.name] = input.value;
                    }
                });
                if (Object.keys(coOwnerData).length > 0) {
                    coOwners.push(coOwnerData);
                }
            });
            
            if (coOwners.length > 0) {
                data.coOwners = coOwners;
            }
            
            // Save timestamp
            data.savedAt = new Date().toISOString();
            
            localStorage.setItem('landRegistrationFormData', JSON.stringify(data));
            console.log('Form data saved to localStorage');
        }
        
        // Restore form data from localStorage
        function restoreFormData() {
            const savedData = localStorage.getItem('landRegistrationFormData');
            if (!savedData) return;
            
            try {
                const data = JSON.parse(savedData);
                console.log('Restoring form data:', data);
                
                // Restore main form fields
                Object.keys(data).forEach(key => {
                    if (key === 'additionalProperties' || key === 'coOwners' || key === 'savedAt') return;
                    
                    const element = document.querySelector(`[name="${key}"]`);
                    if (element) {
                        // Skip file inputs - they cannot be set programmatically for security reasons
                        if (element.type === 'file') {
                            return;
                        }
                        
                        if (element.type === 'checkbox' || element.type === 'radio') {
                            element.checked = data[key] === 'on' || data[key] === element.value;
                        } else {
                            element.value = data[key];
                            
                            // Trigger change events for selects to update dependent fields
                            if (element.tagName === 'SELECT') {
                                element.dispatchEvent(new Event('change'));
                            }
                        }
                    }
                });
                
                // Restore additional properties
                if (data.additionalProperties && data.additionalProperties.length > 0) {
                    data.additionalProperties.forEach((propertyData, index) => {
                        // Add property if it doesn't exist
                        if (index > 0) {
                            const addBtn = document.querySelector('.add-property-btn');
                            if (addBtn) {
                                addBtn.click();
                            }
                        }
                        
                        // Wait a bit for the new property to be added
                        setTimeout(() => {
                            Object.keys(propertyData).forEach(key => {
                                const element = document.querySelector(`[name="${key}"]`);
                                if (element) {
                                    // Skip file inputs
                                    if (element.type === 'file') return;
                                    
                                    element.value = propertyData[key];
                                    if (element.tagName === 'SELECT') {
                                        element.dispatchEvent(new Event('change'));
                                    }
                                }
                            });
                        }, 100 * (index + 1));
                    });
                }
                
                // Restore co-owners
                if (data.coOwners && data.coOwners.length > 0) {
                    data.coOwners.forEach((coOwnerData, index) => {
                        // Add co-owner if it doesn't exist
                        if (index > 0) {
                            const addCoOwnerBtn = document.querySelector('.add-co-owner-btn');
                            if (addCoOwnerBtn) {
                                addCoOwnerBtn.click();
                            }
                        }
                        
                        // Wait a bit for the new co-owner to be added
                        setTimeout(() => {
                            Object.keys(coOwnerData).forEach(key => {
                                const element = document.querySelector(`[name="${key}"]`);
                                if (element) {
                                    // Skip file inputs
                                    if (element.type === 'file') return;
                                    
                                    element.value = coOwnerData[key];
                                }
                            });
                        }, 100 * (index + 1));
                    });
                }
                
                
            } catch (error) {
                console.error('Error restoring form data:', error);
            }
        }
        
        // Clear saved form data
        function clearFormData() {
            localStorage.removeItem('landRegistrationFormData');
            console.log('Form data cleared from localStorage');
        }
        
        
        // Auto-save form data every 30 seconds
        
        // Initialize form persistence
        document.addEventListener('DOMContentLoaded', function() {
            // Check if this is a successful submission from PHP
            <?php if (isset($success) && $success): ?>
                console.log('PHP Success detected, clearing form data');
                clearFormData();
            <?php else: ?>
                // Restore form data on page load only if not successful
                restoreFormData();
            <?php endif; ?>
            
            // Force map initialization
            setTimeout(function() {
                console.log('Force initializing map...');
                if (typeof initializeGoogleMap === 'function') {
                    initializeGoogleMap();
                }
            }, 3000);
            
            
            
            // Save form data when form is submitted successfully
            const form = document.getElementById('registrationForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    // Disable submit button to prevent double submissions
                    const submitBtn = document.getElementById('submit-building-registration');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 8px;"></i> Submitting...';
                    }
                    
                    // Don't clear data immediately - wait to see if submission was successful
                    // The data will be cleared only if the page shows success indicators
                });
            }
            
            // Check for success indicators and clear data only on successful submission
            function checkForSuccessAndClearData() {
                // Check for success indicators in the page
                const successAlert = document.querySelector('.alert-success');
                const successText = document.body.textContent.includes('Registration Submitted Successfully');
                const hasErrors = document.querySelector('.alert-danger') || document.body.textContent.includes('Registration Errors:');
                
                // Also check if there are any error messages
                if (hasErrors) {
                    console.log('Errors detected, keeping form data');
                    return;
                }
                
                if (successAlert || successText) {
                    console.log('Success detected, clearing form data');
                    clearFormData();
                } else {
                    console.log('No success detected, keeping form data');
                }
            }
            
            // Check for success after page load (in case of redirect back with success)
            setTimeout(checkForSuccessAndClearData, 500);
        });
        
        // Barangay mapping for dynamic dropdown population
        window.barangayMapping = {
            '01': [
                {name: 'POBLACION', code: '0001'}, {name: 'BAGROY', code: '0006'}, {name: 'BALINGASAG', code: '0007'},
                {name: 'BUSAY', code: '0009'}, {name: 'CALUMANGAN', code: '0010'}, {name: 'CARIDAD', code: '0011'},
                {name: 'DULAO', code: '0012'}, {name: 'LAG-ASAN', code: '0014'}, {name: 'MALINGIN', code: '0018'},
                {name: 'NAPOLES', code: '0019'}, {name: 'PACOL', code: '0020'}, {name: 'SAGASA', code: '0021'},
                {name: 'SAMPNIT', code: '0022'}, {name: 'TABUNAN', code: '0023'}, {name: 'TALOC', code: '0024'}
            ],
            '02': [
                {name: 'ABUANAN', code: '0002'}, {name: 'ALIANZA', code: '0003'}, {name: 'ATIPULUAN', code: '0004'},
                {name: 'BACONG-MONTILLA', code: '0005'}, {name: 'BINUBUHAN', code: '0008'}, {name: 'ILIJAN', code: '0013'},
                {name: 'MA-AO BO', code: '0015'}, {name: 'DON JORGE L. ARANETA', code: '0016'}, {name: 'MAILUM', code: '0017'}
            ]
        };
        
        
        // PIN validation and auto-fill function (exact copy from land_registration.php)
        function validateAndAutoFillPIN(input) {
            // Keep only digits, we'll re-insert hyphens at fixed positions
            var digitsOnly = input.value.replace(/[^0-9]/g, '');

            // Enforce first three digits are exactly 144
            if (digitsOnly.length >= 1 && digitsOnly[0] !== '1' ||
                digitsOnly.length >= 2 && digitsOnly.substring(0,2) !== '14' ||
                digitsOnly.length >= 3 && digitsOnly.substring(0,3) !== '144') {
                // Block invalid city code immediately
                digitsOnly = '144' + digitsOnly.substring(3);
            }

            // Limit to 14 digits total (3+2+4+2+3)
            if (digitsOnly.length > 14) {
                digitsOnly = digitsOnly.substring(0, 14);
            }

            // Rebuild formatted string with hyphens at 4, 7, 12, 15 (0-based positions in full string)
            // Segments: 144 | 01 | 0012 | 99 | 999
            var seg1 = digitsOnly.substring(0, 3);
            var seg2 = digitsOnly.length > 3 ? digitsOnly.substring(3, Math.min(5, digitsOnly.length)) : '';
            var seg3 = digitsOnly.length > 5 ? digitsOnly.substring(5, Math.min(9, digitsOnly.length)) : '';
            var seg4 = digitsOnly.length > 9 ? digitsOnly.substring(9, Math.min(11, digitsOnly.length)) : '';
            var seg5 = digitsOnly.length > 11 ? digitsOnly.substring(11, Math.min(14, digitsOnly.length)) : '';

            var formatted = seg1;
            if (seg2) formatted += '-' + seg2;
            if (seg3) formatted += '-' + seg3;
            if (seg4) formatted += '-' + seg4;
            if (seg5) formatted += '-' + seg5;

            // Apply formatted value and cap length at 18 (with hyphens)
            if (formatted.length > 18) formatted = formatted.substring(0, 18);
            input.value = formatted;

            // Grab UI helpers
            var validationMessage = document.getElementById('pin-validation-message');
            var districtSelect = document.getElementById('property_district');
            var barangaySelect = document.getElementById('property_barangay');

            // If full format reached (18 chars), run strict validation
            if (formatted.length === 18) {
                var pinPattern = /^144-(\d{2})-(\d{4})-(\d{1,2})-(\d{1,3})$/;
                var match = formatted.match(pinPattern);
                if (match) {
                    var districtCode = match[1];
                    var barangayCode = match[2];
                    var sectionCode = match[3];
                    var parcelCode = match[4];
                    
                    var isValid = true;
                    var errorMessage = '';

                    // District must be 01 or 02
                    if (!['01','02'].includes(districtCode)) {
                        isValid = false;
                        errorMessage = 'District code must be 01 or 02';
                    }
                    // Section max 2 digits and ≤ 99
                    else if (sectionCode.length > 2 || parseInt(sectionCode, 10) > 99) {
                        isValid = false;
                        errorMessage = 'Section must be maximum 2 digits and not exceed 99';
                    }
                    // Parcel max 3 digits and ≤ 999
                    else if (parcelCode.length > 3 || parseInt(parcelCode, 10) > 999) {
                        isValid = false;
                        errorMessage = 'Parcel must be maximum 3 digits and not exceed 999';
                    } else {
                        // Barangay code validity and district matching
                        var barangayMapping = {
                            '0001': 'POBLACION', '0002': 'ABUANAN', '0003': 'ALIANZA', '0004': 'ATIPULUAN',
                            '0005': 'BACONG-MONTILLA', '0006': 'BAGROY', '0007': 'BALINGASAG', '0008': 'BINUBUHAN',
                            '0009': 'BUSAY', '0010': 'CALUMANGAN', '0011': 'CARIDAD', '0012': 'DULAO',
                            '0013': 'ILIJAN', '0014': 'LAG-ASAN', '0015': 'MA-AO BO', '0016': 'DON JORGE L. ARANETA',
                            '0017': 'MAILUM', '0018': 'MALINGIN', '0019': 'NAPOLES', '0020': 'PACOL',
                            '0021': 'SAGASA', '0022': 'SAMPNIT', '0023': 'TABUNAN', '0024': 'TALOC'
                        };
                        var district1Barangays = ['0006','0007','0009','0010','0011','0012','0014','0018','0019','0020','0001','0021','0022','0023','0024'];
                        var district2Barangays = ['0002','0003','0004','0005','0008','0016','0013','0015','0017'];

                        var barangayName = barangayMapping[barangayCode];
                        if (!barangayName) {
                            isValid = false;
                            errorMessage = 'Invalid barangay code: ' + barangayCode;
                        } else {
                            var barangayDistrict = district1Barangays.includes(barangayCode) ? '01'
                                                   : district2Barangays.includes(barangayCode) ? '02' : null;
                            if (barangayDistrict !== districtCode) {
                                isValid = false;
                                errorMessage = 'Barangay ' + barangayName + ' does not belong to District ' + districtCode;
                            }
                        }
                    }

                    if (isValid) {
                        // Auto-fill District field
                        districtSelect.value = districtCode;
                        districtSelect.style.borderColor = '#28a745';
                        
                        // Auto-fill Barangay field with barangay name
                        var barangayName = '';
                        // Use the local barangayMapping object
                        var barangayMapping = {
                            '0001': 'POBLACION', '0002': 'ABUANAN', '0003': 'ALIANZA', '0004': 'ATIPULUAN',
                            '0005': 'BACONG-MONTILLA', '0006': 'BAGROY', '0007': 'BALINGASAG', '0008': 'BINUBUHAN',
                            '0009': 'BUSAY', '0010': 'CALUMANGAN', '0011': 'CARIDAD', '0012': 'DULAO',
                            '0013': 'ILIJAN', '0014': 'LAG-ASAN', '0015': 'MA-AO BO', '0016': 'DON JORGE L. ARANETA',
                            '0017': 'MAILUM', '0018': 'MALINGIN', '0019': 'NAPOLES', '0020': 'PACOL',
                            '0021': 'SAGASA', '0022': 'SAMPNIT', '0023': 'TABUNAN', '0024': 'TALOC'
                        };
                        barangayName = barangayMapping[barangayCode] || barangayCode;
                        barangaySelect.innerHTML = '<option value="' + barangayName + '">' + barangayName + '</option>';
                        barangaySelect.value = barangayName;
                        barangaySelect.style.borderColor = '#28a745';
                        
                        // Auto-fill reference point with exact barangay coordinates
                        if (typeof autoFillReferencePointFromBarangay === 'function') {
                            autoFillReferencePointFromBarangay(barangayName);
                        }
                        
                        input.style.borderColor = '#28a745';
                        if (validationMessage) validationMessage.style.display = 'none';
                    } else {
                        input.style.borderColor = '#dc3545';
                        if (validationMessage) {
                            validationMessage.textContent = errorMessage;
                            validationMessage.style.display = 'block';
                        }
                    }
                } else {
                    input.style.borderColor = '#dc3545';
                    if (validationMessage) {
                        validationMessage.textContent = 'Invalid PIN format. Use 144-01-0012-99-999';
                        validationMessage.style.display = 'block';
                    }
                }
            } else {
                // Partial input: clear error and keep neutral styling
                input.style.borderColor = '';
                if (validationMessage) validationMessage.style.display = 'none';
            }
        }
        
        
        // Validate and auto-fill additional property PIN
        function validateAndAutoFillAdditionalPIN(input, propertyIndex) {
            // Keep only digits, we'll re-insert hyphens at fixed positions
            var digitsOnly = input.value.replace(/[^0-9]/g, '');

            // Enforce first three digits are exactly 144
            if (digitsOnly.length >= 1 && digitsOnly[0] !== '1' ||
                digitsOnly.length >= 2 && digitsOnly[1] !== '4' ||
                digitsOnly.length >= 3 && digitsOnly[2] !== '4') {
                input.value = '144';
                digitsOnly = '144';
            }

            // Format as 144-DD-BBBB-SS-PPP
            var formatted = '';
            if (digitsOnly.length > 0) {
                formatted = '144';
                if (digitsOnly.length > 3) {
                    formatted += '-' + digitsOnly.substring(3, 5); // District
                    if (digitsOnly.length > 5) {
                        formatted += '-' + digitsOnly.substring(5, 9); // Barangay
                        if (digitsOnly.length > 9) {
                            formatted += '-' + digitsOnly.substring(9, 11); // Section
                            if (digitsOnly.length > 11) {
                                formatted += '-' + digitsOnly.substring(11, 14); // Parcel
                            }
                        }
                    }
                }
            }

            input.value = formatted;
                
            // Get validation elements
            var validationMessage = document.getElementById('additional-pin-validation-' + propertyIndex);
            var districtSelect = document.querySelector('select[name="additional_district_' + propertyIndex + '"]');
            var barangaySelect = document.querySelector('select[name="additional_barangay_' + propertyIndex + '"]');

            // Validate only when full length is reached
            if (formatted.length === 18) {
                var pinPattern = /^144-(\d{2})-(\d{4})-(\d{1,2})-(\d{1,3})$/;
                var match = formatted.match(pinPattern);
                if (match) {
                    var districtCode = match[1];
                    var barangayCode = match[2];
                    var sectionCode = match[3];
                    var parcelCode = match[4];
                    
                    var isValid = true;
                    var errorMessage = '';

                    // Validate district (must be 01 or 02)
                    if (districtCode !== '01' && districtCode !== '02') {
                        isValid = false;
                        errorMessage = 'District must be 01 or 02';
                    }
                    // Validate barangay code (4 digits)
                    else if (barangayCode.length !== 4) {
                        isValid = false;
                        errorMessage = 'Barangay code must be 4 digits';
                    }
                    // Validate section (max 2 digits, up to 99)
                    else if (sectionCode.length > 2 || parseInt(sectionCode, 10) > 99) {
                        isValid = false;
                        errorMessage = 'Section must be maximum 2 digits and not exceed 99';
                    }
                    // Validate parcel (max 3 digits, up to 999)
                    else if (parcelCode.length > 3 || parseInt(parcelCode, 10) > 999) {
                        isValid = false;
                        errorMessage = 'Parcel must be maximum 3 digits and not exceed 999';
                    }
                    // Check if barangay belongs to correct district
                    else {
                        var barangayMapping = {
                            '0001': 'POBLACION', '0002': 'ABUANAN', '0003': 'ALIANZA', '0004': 'ATIPULUAN',
                            '0005': 'BACONG-MONTILLA', '0006': 'BAGROY', '0007': 'BALINGASAG', '0008': 'BINUBUHAN',
                            '0009': 'BUSAY', '0010': 'CALUMANGAN', '0011': 'CARIDAD', '0012': 'DULAO',
                            '0013': 'ILIJAN', '0014': 'LAG-ASAN', '0015': 'MA-AO BO', '0016': 'DON JORGE L. ARANETA',
                            '0017': 'MAILUM', '0018': 'MALINGIN', '0019': 'NAPOLES', '0020': 'PACOL',
                            '0021': 'SAGASA', '0022': 'SAMPNIT', '0023': 'TABUNAN', '0024': 'TALOC'
                        };
                        var district1Barangays = ['0006','0007','0009','0010','0011','0012','0014','0018','0019','0020','0001','0021','0022','0023','0024'];
                        var district2Barangays = ['0002','0003','0004','0005','0008','0016','0013','0015','0017'];
                        
                        var barangayName = barangayMapping[barangayCode];
                        if (!barangayName) {
                            isValid = false;
                            errorMessage = 'Invalid barangay code: ' + barangayCode;
                        } else {
                            var barangayDistrict = district1Barangays.includes(barangayCode) ? '01'
                                                   : district2Barangays.includes(barangayCode) ? '02' : null;
                            if (barangayDistrict !== districtCode) {
                                isValid = false;
                                errorMessage = 'Barangay ' + barangayName + ' does not belong to District ' + districtCode;
                            }
                        }
                    }

                    if (isValid) {
                        input.style.borderColor = '#28a745';
                        if (validationMessage) validationMessage.style.display = 'none';
                        
                        // Auto-fill district and barangay
                        if (districtSelect) {
                            districtSelect.value = districtCode;
                            districtSelect.style.borderColor = '#28a745';
                        }
                        
                        if (barangaySelect) {
                            var barangayName = barangayMapping[barangayCode] || barangayCode;
                            barangaySelect.innerHTML = '<option value="' + barangayName + '">' + barangayName + '</option>';
                            barangaySelect.value = barangayName;
                            barangaySelect.style.borderColor = '#28a745';
                        }
                        
                        console.log('✅ Additional PIN validated and auto-filled:', formatted);
                    } else {
                        input.style.borderColor = '#dc3545';
                        if (validationMessage) {
                            validationMessage.textContent = errorMessage;
                            validationMessage.style.display = 'block';
                        }
                    }
                } else {
                    input.style.borderColor = '#dc3545';
                    if (validationMessage) {
                        validationMessage.textContent = 'Invalid PIN format. Use 144-01-0012-99-999';
                        validationMessage.style.display = 'block';
                    }
                }
            } else {
                // Partial input: clear error and keep neutral styling
                input.style.borderColor = '';
                if (validationMessage) validationMessage.style.display = 'none';
                
                // Clear District and Barangay fields if PIN is incomplete
                if (digitsOnly.length < 9) {
                    if (districtSelect) {
                        districtSelect.value = '';
                        districtSelect.style.borderColor = '';
                    }
                    if (barangaySelect) {
                        barangaySelect.innerHTML = '<option value="">Auto-filled from PIN</option>';
                        barangaySelect.value = '';
                        barangaySelect.style.borderColor = '';
                    }
                }
            }
        }
        
        // Test function for hyphenation
        window.testHyphenation = function() {
            var pinInput = document.getElementById('pin_input');
            if (pinInput) {
                console.log('Testing hyphenation...');
                pinInput.value = '144';
                validateAndAutoFillPIN(pinInput);
                console.log('After 144:', pinInput.value);
                
                pinInput.value = '14401';
                validateAndAutoFillPIN(pinInput);
                console.log('After 14401:', pinInput.value);
                
                pinInput.value = '144010012';
                validateAndAutoFillPIN(pinInput);
                console.log('After 144010012:', pinInput.value);
                
                pinInput.value = '14401001299';
                validateAndAutoFillPIN(pinInput);
                console.log('After 14401001299:', pinInput.value);
                
                pinInput.value = '14401001299999';
                validateAndAutoFillPIN(pinInput);
                console.log('After 14401001299999:', pinInput.value);
            }
        };
        
        // Locate additional lot by PIN with exact database coordinates and area-based shape generation
        function locateAdditionalLotByPIN(pin, propertyIndex) {
            console.log('Auto-locating additional lot from PIN:', pin, 'Property Index:', propertyIndex);
            
            // Parse PIN format: 144-DD-BBB-SS-PPP (City-District-Barangay-Section-Parcel)
            const pinPattern = /^144-(\d{2})-(\d{4})-(\d{1,2})-(\d{1,3})$/;
            const match = pin.match(pinPattern);
            
            if (!match) {
                console.log('Invalid PIN format');
                return;
            }
            
            const district = match[1];
            const barangayCode = match[2];
            const section = match[3];
            const parcel = match[4];
            
            console.log('Parsed PIN:', { district, barangayCode, section, parcel });
            
            // Get barangay coordinates from database
            const barangayData = barangayDatabase[barangayCode];
            if (!barangayData) {
                console.log('Barangay not found in database:', barangayCode);
                return;
            }
            
            const lotLat = barangayData.lat;
            const lotLng = barangayData.lng;
            const barangayName = barangayData.name;
            
            console.log('Barangay coordinates:', { lotLat, lotLng, barangayName });
            
            // Add marker for the additional lot - small and clean
            const additionalLotMarker = L.marker([lotLat, lotLng], {
                icon: L.divIcon({
                    html: `<div style="
                        background: #ff6b35;
                        color: white;
                        border: 2px solid white;
                        border-radius: 50%;
                        width: 20px;
                        height: 20px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-weight: bold;
                        font-size: 12px;
                        box-shadow: 0 2px 4px rgba(0,0,0,0.3);
                        z-index: 1000;
                    ">🏢</div>`,
                    className: 'additional-property-location-marker',
                    iconSize: [20, 20],
                    iconAnchor: [10, 10]
                })
            }).bindPopup(`
                <div style="font-family: Arial, sans-serif; line-height: 1.4; min-width: 280px;">
                    <div style="background: linear-gradient(135deg, #ff6b35 0%, #e55a2b 100%); color: white; padding: 12px; margin: -10px -10px 15px -10px; border-radius: 8px 8px 0 0;">
                        <h4 style="margin: 0; font-size: 16px;">🏢 Additional Property ${propertyIndex}</h4>
                        <p style="margin: 5px 0 0 0; font-size: 11px; opacity: 0.9;">${barangayName}, Bago City</p>
                    </div>
                    
                    <div style="margin-bottom: 10px; padding: 10px; background: #f8f9fa; border-radius: 4px;">
                        <p style="margin: 4px 0; font-size: 13px;"><strong>👤 Owner:</strong> ${getAdditionalOwnerName(propertyIndex)}</p>
                        <p style="margin: 4px 0; font-size: 13px;"><strong>📋 Classification:</strong> ${getAdditionalClassification(propertyIndex)}</p>
                    </div>
                    
                    <div style="margin-bottom: 10px;">
                        <p style="margin: 4px 0; font-size: 12px;"><strong>📍 PIN:</strong> ${pin}</p>
                        <p style="margin: 4px 0; font-size: 12px;"><strong>🏗️ Building Type:</strong> ${getAdditionalBuildingType(propertyIndex)}</p>
                        <p style="margin: 4px 0; font-size: 12px;"><strong>🏘️ Lot No:</strong> ${getAdditionalLotNo(propertyIndex)}</p>
                        <p style="margin: 4px 0; font-size: 12px;"><strong>🏢 Block No:</strong> ${getAdditionalBlockNo(propertyIndex)}</p>
                    </div>
                    
                    <div style="margin-bottom: 10px; padding: 10px; background: #fff3e0; border-radius: 4px;">
                        <p style="margin: 4px 0; font-size: 13px;"><strong>📏 Area:</strong> ${getAdditionalArea(propertyIndex)} sq m</p>
                        <p style="margin: 4px 0; font-size: 12px;"><strong>🏗️ Actual Use:</strong> ${getAdditionalActualUse(propertyIndex)}</p>
                        <p style="margin: 4px 0; font-size: 12px;"><strong>📐 Shape:</strong> PIN Location</p>
                    </div>
                    
                    <div style="margin-bottom: 10px;">
                        <p style="margin: 4px 0; font-size: 12px;"><strong>📍 District:</strong> ${district}</p>
                        <p style="margin: 4px 0; font-size: 12px;"><strong>📍 Section:</strong> ${section}</p>
                        <p style="margin: 4px 0; font-size: 12px;"><strong>📍 Parcel:</strong> ${parcel}</p>
                    </div>
                    
                    <div style="background: #f1f3f5; padding: 8px; border-radius: 4px; margin-top: 10px;">
                        <p style="margin: 3px 0; font-size: 11px; color: #666;"><strong>📍 Exact Coordinates:</strong></p>
                        <p style="margin: 3px 0; font-size: 10px; color: #ff6b35; font-family: monospace;">Lat: ${lotLat.toFixed(6)}</p>
                        <p style="margin: 3px 0; font-size: 10px; color: #ff6b35; font-family: monospace;">Lng: ${lotLng.toFixed(6)}</p>
                    </div>
                    
                    <p style="margin: 8px 0 0 0; font-size: 10px; color: #ff6b35; text-align: center;"><strong>✅ Source:</strong> Database Coordinates</p>
                </div>
            `).openPopup();
            
            // Center map on the lot location
            if (map) {
                map.setView([lotLat, lotLng], 16);
            }
            
            // Generate shape if area is provided
            const areaField = document.querySelector(`input[name="additional_area_${propertyIndex}"]`);
            if (areaField && areaField.value && !isNaN(parseFloat(areaField.value))) {
                const area = parseFloat(areaField.value);
                console.log('Area found, generating shape based on exact coordinates and area:', area, 'sqm');
                generateAdditionalShapeFromAreaAndCoordinates(lotLat, lotLng, area, barangayName, propertyIndex);
            }
        }
        
        // Generate shape from area and coordinates for additional properties
        function generateAdditionalShapeFromAreaAndCoordinates(centerLat, centerLng, area, barangayName, propertyIndex) {
            console.log('Generating additional shape from area and coordinates:', { centerLat, centerLng, area, barangayName, propertyIndex });
            
            if (!map) {
                console.log('Map not initialized');
                return;
            }
            
            // Calculate side length for square (area = side^2, so side = sqrt(area))
            const sideLengthMeters = Math.sqrt(area);
            
            // Convert meters to degrees (approximate: 1 degree ≈ 111,320 meters)
            const sideLengthDegrees = sideLengthMeters / 111320;
            
            // Calculate square corners
            const halfSide = sideLengthDegrees / 2;
            const squareCoordinates = [
                [centerLat + halfSide, centerLng - halfSide], // Northeast
                [centerLat + halfSide, centerLng + halfSide], // Northwest
                [centerLat - halfSide, centerLng + halfSide], // Southwest
                [centerLat - halfSide, centerLng - halfSide]  // Southeast
            ];
            
            // Create polygon
            const additionalPropertyPolygon = L.polygon(squareCoordinates, {
                color: '#ff6b35',
                weight: 3,
                opacity: 0.8,
                fillColor: '#ff6b35',
                fillOpacity: 0.2
            }).bindPopup(`
                <div style="font-family: Arial, sans-serif; text-align: center; min-width: 200px;">
                    <h4 style="margin: 0 0 10px 0; color: #ff6b35;">🏢 Additional Property ${propertyIndex}</h4>
                    <p style="margin: 5px 0;"><strong>📍 Location:</strong> ${barangayName}</p>
                    <p style="margin: 5px 0;"><strong>📏 Area:</strong> ${area.toFixed(2)} sq m</p>
                    <p style="margin: 5px 0;"><strong>📐 Shape:</strong> Generated from Area</p>
                    <p style="margin: 5px 0; font-size: 12px; color: #666;">Side Length: ${sideLengthMeters.toFixed(2)}m</p>
                </div>
            `);
            
            // Add to map
            additionalPropertyPolygon.addTo(map);
            
            // Store reference for removal
            if (!window.additionalPropertyShapes) {
                window.additionalPropertyShapes = {};
            }
            window.additionalPropertyShapes[propertyIndex] = additionalPropertyPolygon;
            
            console.log('Additional property shape generated and added to map');
        }
        
        // Check and generate shape for additional properties
        function checkAdditionalGenerateShape(propertyIndex) {
            const pinField = document.querySelector(`input[name="additional_pin_${propertyIndex}"]`);
            const areaField = document.querySelector(`input[name="additional_area_${propertyIndex}"]`);
            const boundaryNorth = document.querySelector(`input[name="additional_boundary_north_${propertyIndex}"]`)?.value || '';
            const boundaryEast = document.querySelector(`input[name="additional_boundary_east_${propertyIndex}"]`)?.value || '';
            const boundarySouth = document.querySelector(`input[name="additional_boundary_south_${propertyIndex}"]`)?.value || '';
            const boundaryWest = document.querySelector(`input[name="additional_boundary_west_${propertyIndex}"]`)?.value || '';
            
            if (!pinField || !pinField.value) return;
            
            const pin = pinField.value;
            const hasArea = areaField && areaField.value && !isNaN(parseFloat(areaField.value));
            const hasTechnicalDescription = boundaryNorth || boundaryEast || boundarySouth || boundaryWest;
            
            // Parse PIN to get coordinates
            const pinPattern = /^144-(\d{2})-(\d{4})-(\d{1,2})-(\d{1,3})$/;
            const match = pin.match(pinPattern);
            
            if (!match) return;
            
            const barangayCode = match[2];
            const barangayData = barangayDatabase[barangayCode];
            
            if (!barangayData) return;
            
            if (hasTechnicalDescription) {
                console.log('Technical description found, generating polygon for additional property:', propertyIndex);
                const technicalDescription = buildAdditionalTechnicalDescriptionFromForm(propertyIndex);
                if (technicalDescription) {
                    generateAdditionalPolygonFromTechnicalDescription(technicalDescription, propertyIndex);
                }
            } else if (hasArea) {
                console.log('Area found, generating shape from coordinates for additional property:', propertyIndex);
                const area = parseFloat(areaField.value);
                generateAdditionalShapeFromAreaAndCoordinates(
                    barangayData.lat, 
                    barangayData.lng, 
                    area, 
                    barangayData.name, 
                    propertyIndex
                );
            }
        }
        
        // Helper functions to get additional property form data for popup
        function getAdditionalOwnerName(propertyIndex) {
            const fname = document.querySelector(`input[name="additional_fname_${propertyIndex}"]`)?.value || '';
            const mname = document.querySelector(`input[name="additional_mname_${propertyIndex}"]`)?.value || '';
            const lname = document.querySelector(`input[name="additional_lname_${propertyIndex}"]`)?.value || '';
            return [fname, mname, lname].filter(n => n).join(' ') || 'Not specified';
        }
        
        function getAdditionalClassification(propertyIndex) {
            const classification = document.querySelector(`select[name="additional_classification_${propertyIndex}"]`)?.value || '';
            return classification || 'Not specified';
        }
        
        function getAdditionalBuildingType(propertyIndex) {
            const buildingType = document.querySelector(`select[name="additional_building_type_${propertyIndex}"]`)?.value || '';
            return buildingType || 'Not specified';
        }
        
        function getAdditionalLotNo(propertyIndex) {
            const lotNo = document.querySelector(`input[name="additional_lot_no_${propertyIndex}"]`)?.value || '';
            return lotNo || 'Not specified';
        }
        
        function getAdditionalBlockNo(propertyIndex) {
            const blockNo = document.querySelector(`input[name="additional_block_no_${propertyIndex}"]`)?.value || '';
            return blockNo || 'N/A';
        }
        
        function getAdditionalArea(propertyIndex) {
            const area = document.querySelector(`input[name="additional_area_${propertyIndex}"]`)?.value || '';
            return area ? parseFloat(area).toFixed(2) : '0.00';
        }
        
        function getAdditionalActualUse(propertyIndex) {
            const actualUse = document.querySelector(`input[name="additional_actual_use_${propertyIndex}"]`)?.value || '';
            return actualUse || 'Not specified';
        }
        
        // Generate shape from technical description for additional properties
        function generateAdditionalShapeFromTechnicalDescriptionIfAvailable(propertyIndex) {
            const boundaryNorth = document.querySelector(`input[name="additional_boundary_north_${propertyIndex}"]`)?.value || '';
            const boundaryEast = document.querySelector(`input[name="additional_boundary_east_${propertyIndex}"]`)?.value || '';
            const boundarySouth = document.querySelector(`input[name="additional_boundary_south_${propertyIndex}"]`)?.value || '';
            const boundaryWest = document.querySelector(`input[name="additional_boundary_west_${propertyIndex}"]`)?.value || '';
            
            if (boundaryNorth || boundaryEast || boundarySouth || boundaryWest) {
                console.log('Technical description found for additional property:', propertyIndex);
                const technicalDescription = buildAdditionalTechnicalDescriptionFromForm(propertyIndex);
                if (technicalDescription) {
                    generateAdditionalPolygonFromTechnicalDescription(technicalDescription, propertyIndex);
                }
            }
        }
        
        // Build technical description from additional property form
        function buildAdditionalTechnicalDescriptionFromForm(propertyIndex) {
            const boundaryNorth = document.querySelector(`input[name="additional_boundary_north_${propertyIndex}"]`)?.value || '';
            const boundaryEast = document.querySelector(`input[name="additional_boundary_east_${propertyIndex}"]`)?.value || '';
            const boundarySouth = document.querySelector(`input[name="additional_boundary_south_${propertyIndex}"]`)?.value || '';
            const boundaryWest = document.querySelector(`input[name="additional_boundary_west_${propertyIndex}"]`)?.value || '';
            
            const boundaries = [boundaryNorth, boundaryEast, boundarySouth, boundaryWest].filter(b => b.trim());
            
            if (boundaries.length > 0) {
                return boundaries.join('; ');
            }
            return null;
        }
        
        // Show coordinate marker for additional properties
        function showAdditionalCoordinateMarker(coordinateText, propertyIndex) {
            if (!coordinateText || !coordinateText.trim()) return;
            
            const coords = coordinateText.split(',').map(coord => parseFloat(coord.trim()));
            if (coords.length === 2 && !isNaN(coords[0]) && !isNaN(coords[1])) {
                const [lat, lng] = coords;
                
                // Remove existing additional coordinate marker
                if (window.additionalCoordinateMarker) {
                    map.removeLayer(window.additionalCoordinateMarker);
                }
                
                // Add new coordinate marker - small and clean
                window.additionalCoordinateMarker = L.marker([lat, lng], {
                    icon: L.divIcon({
                        html: `<div style="
                            background: #ffc107;
                            color: white;
                            border: 2px solid white;
                            border-radius: 50%;
                            width: 16px;
                            height: 16px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-weight: bold;
                            font-size: 10px;
                            box-shadow: 0 2px 4px rgba(0,0,0,0.3);
                            z-index: 1000;
                        ">📍</div>`,
                        className: 'additional-reference-point-marker',
                        iconSize: [16, 16],
                        iconAnchor: [8, 8]
                    })
                }).bindPopup(`
                    <div style="font-family: Arial, sans-serif; min-width: 180px;">
                        <h4 style="margin: 0 0 8px 0; color: #ff6b35;">Reference Point - Additional Property ${propertyIndex}</h4>
                        <p style="margin: 3px 0;"><strong>Coordinates:</strong><br>${lat.toFixed(6)}, ${lng.toFixed(6)}</p>
                        <p style="margin: 3px 0; font-size: 12px; color: #666;">Auto-detected from input</p>
                    </div>
                `).addTo(map);
                
                // Center map on the coordinate
                if (map) {
                    map.setView([lat, lng], 16);
                }
            }
        }
        
        // Generate polygon from technical description for additional properties
        function generateAdditionalPolygonFromTechnicalDescription(technicalDescription, propertyIndex) {
            console.log('Generating additional polygon from technical description:', technicalDescription, 'Property Index:', propertyIndex);
            
            if (!map) {
                console.log('Map not initialized');
                return;
            }
            
            const polygon = generateAdditionalPolygonFromTechnicalDescriptionInternal(technicalDescription);
            if (polygon && polygon.length > 2) {
                plotAdditionalTechnicalDescriptionPolygon(polygon, technicalDescription, propertyIndex);
            }
        }
        
        // Internal function to generate polygon from technical description for additional properties
        function generateAdditionalPolygonFromTechnicalDescriptionInternal(technicalDescription) {
            const lines = technicalDescription.split(';').map(line => line.trim()).filter(line => line);
            
            if (lines.length < 3) {
                console.log('Not enough boundary lines for polygon');
                return null;
            }
            
            // Start at origin (0,0) - we'll translate later
            let currentLat = 0;
            let currentLng = 0;
            const points = [[currentLat, currentLng]];
            
            for (const line of lines) {
                const { bearing, distance } = parseBearingDistance(line);
                if (bearing !== null && distance !== null) {
                    const newPosition = calculateNewPosition(currentLat, currentLng, bearing, distance);
                    currentLat = newPosition.lat;
                    currentLng = newPosition.lng;
                    points.push([currentLat, currentLng]);
                }
            }
            
            return points;
        }
        
        // Plot technical description polygon for additional properties
        function plotAdditionalTechnicalDescriptionPolygon(polygon, technicalDescription, propertyIndex) {
            // Remove existing additional technical description polygon
            if (window.additionalTechnicalDescriptionPolygon) {
                map.removeLayer(window.additionalTechnicalDescriptionPolygon);
            }
            
            // Create polygon with orange styling for additional properties
            window.additionalTechnicalDescriptionPolygon = L.polygon(polygon, {
                color: '#ff6b35',
                weight: 3,
                opacity: 0.8,
                fillColor: '#ff6b35',
                fillOpacity: 0.2
            }).bindPopup(`
                <div style="font-family: Arial, sans-serif; text-align: center; min-width: 250px;">
                    <h4 style="margin: 0 0 10px 0; color: #ff6b35;">🏢 Additional Property ${propertyIndex}</h4>
                    <p style="margin: 5px 0;"><strong>📐 Shape:</strong> Technical Description</p>
                    <p style="margin: 5px 0;"><strong>📏 Sides:</strong> ${polygon.length}</p>
                    <div style="margin-top: 10px; font-size: 12px; color: #666; text-align: left;">
                        <strong>Boundary Lines:</strong><br>
                        ${technicalDescription.split(';').map(line => `• ${line.trim()}`).join('<br>')}
                    </div>
                </div>
            `).addTo(map);
            
            // Add corner markers
            polygon.forEach((point, index) => {
                L.marker([point[0], point[1]], {
                    icon: L.divIcon({
                        html: `<div style="
                            background: #ff6b35;
                            color: white;
                            border: 2px solid white;
                            border-radius: 50%;
                            width: 12px;
                            height: 12px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-weight: bold;
                            font-size: 8px;
                            box-shadow: 0 2px 4px rgba(0,0,0,0.3);
                        ">${index + 1}</div>`,
                        className: 'additional-corner-marker',
                        iconSize: [12, 12],
                        iconAnchor: [6, 6]
                    })
                }).bindPopup(`
                    <div style="font-family: Arial, sans-serif; text-align: center;">
                        <h4 style="margin: 0 0 8px 0; color: #ff6b35;">Corner ${index + 1}</h4>
                        <p style="margin: 3px 0; font-size: 12px;">Additional Property ${propertyIndex}</p>
                        <p style="margin: 3px 0; font-size: 10px; color: #666;">${point[0].toFixed(6)}, ${point[1].toFixed(6)}</p>
                    </div>
                `).addTo(map);
            });
            
            console.log('Additional technical description polygon plotted');
        }
        
        // Clear additional map elements
        function clearAdditionalMapElements() {
            if (window.additionalCoordinateMarker) {
                map.removeLayer(window.additionalCoordinateMarker);
                window.additionalCoordinateMarker = null;
            }
            if (window.additionalTechnicalDescriptionPolygon) {
                map.removeLayer(window.additionalTechnicalDescriptionPolygon);
                window.additionalTechnicalDescriptionPolygon = null;
            }
            // Clear additional property shapes
            if (window.additionalPropertyShapes) {
                Object.values(window.additionalPropertyShapes).forEach(shape => {
                    map.removeLayer(shape);
                });
                window.additionalPropertyShapes = {};
            }
        }
        
        // Generate shape from technical description and area for additional properties
        function generateAdditionalShapeFromTechnicalDescriptionAndArea(propertyIndex) {
            const pinField = document.querySelector(`input[name="additional_pin_${propertyIndex}"]`);
            const areaField = document.querySelector(`input[name="additional_area_${propertyIndex}"]`);
            const boundaryNorth = document.querySelector(`input[name="additional_boundary_north_${propertyIndex}"]`)?.value || '';
            const boundaryEast = document.querySelector(`input[name="additional_boundary_east_${propertyIndex}"]`)?.value || '';
            const boundarySouth = document.querySelector(`input[name="additional_boundary_south_${propertyIndex}"]`)?.value || '';
            const boundaryWest = document.querySelector(`input[name="additional_boundary_west_${propertyIndex}"]`)?.value || '';
            
            if (!pinField || !pinField.value) return;
            
            const pin = pinField.value;
            const pinPattern = /^144-(\d{2})-(\d{4})-(\d{1,2})-(\d{1,3})$/;
            const match = pin.match(pinPattern);
            
            if (!match) return;
            
            const barangayCode = match[2];
            const barangayData = barangayDatabase[barangayCode];
            
            if (!barangayData) return;
            
            const hasTechnicalDescription = boundaryNorth || boundaryEast || boundarySouth || boundaryWest;
            const hasArea = areaField && areaField.value && !isNaN(parseFloat(areaField.value));
            
            if (hasTechnicalDescription) {
                console.log('Generating additional shape from technical description for property:', propertyIndex);
                const technicalDescription = buildAdditionalTechnicalDescriptionFromForm(propertyIndex);
                if (technicalDescription) {
                    generateAdditionalPolygonFromTechnicalDescription(technicalDescription, propertyIndex);
                }
            } else if (hasArea) {
                console.log('Generating additional shape from area for property:', propertyIndex);
                const area = parseFloat(areaField.value);
                generateAdditionalShapeFromAreaAndCoordinates(barangayData.lat, barangayData.lng, area, barangayData.name, propertyIndex);
            } else {
                console.log('No technical description or area available for additional property:', propertyIndex);
            }
        }
        
        // Auto-regenerate additional shape on area change
        function autoRegenerateAdditionalShapeOnAreaChange(propertyIndex) {
            setTimeout(() => {
                generateAdditionalShapeFromTechnicalDescriptionAndArea(propertyIndex);
            }, 100);
        }
        
        // Update complete sequence for additional properties
        function updateAdditionalCompleteSequence(propertyIndex) {
            const north = document.querySelector(`input[name="additional_boundary_north_${propertyIndex}"]`)?.value || '';
            const east = document.querySelector(`input[name="additional_boundary_east_${propertyIndex}"]`)?.value || '';
            const south = document.querySelector(`input[name="additional_boundary_south_${propertyIndex}"]`)?.value || '';
            const west = document.querySelector(`input[name="additional_boundary_west_${propertyIndex}"]`)?.value || '';
            
            // Format the sequence with proper line labels
            const lines = [];
            if (north.trim()) lines.push(`Line 1: ${north}`);
            if (east.trim()) lines.push(`Line 2: ${east}`);
            if (south.trim()) lines.push(`Line 3: ${south}`);
            if (west.trim()) lines.push(`Line 4: ${west}`);
            
            const sequence = lines.join('\n');
            
            const completeSequenceField = document.querySelector(`textarea[name="additional_complete_sequence_${propertyIndex}"]`);
            if (completeSequenceField) {
                completeSequenceField.value = sequence;
            }
        }
        
        
        // Make functions globally accessible
        window.updatePropertyBarangays = updatePropertyBarangays;
        window.updatePropertyPIN = updatePropertyPIN;
        window.validateAndAutoFillPIN = validateAndAutoFillPIN;
        window.validateAndAutoFillAdditionalPIN = validateAndAutoFillAdditionalPIN;
        window.locateAdditionalLotByPIN = locateAdditionalLotByPIN;
        window.generateAdditionalShapeFromAreaAndCoordinates = generateAdditionalShapeFromAreaAndCoordinates;
        window.generateAdditionalShapeFromTechnicalDescriptionIfAvailable = generateAdditionalShapeFromTechnicalDescriptionIfAvailable;
        window.buildAdditionalTechnicalDescriptionFromForm = buildAdditionalTechnicalDescriptionFromForm;
        window.showAdditionalCoordinateMarker = showAdditionalCoordinateMarker;
        window.generateAdditionalPolygonFromTechnicalDescription = generateAdditionalPolygonFromTechnicalDescription;
        window.plotAdditionalTechnicalDescriptionPolygon = plotAdditionalTechnicalDescriptionPolygon;
        window.clearAdditionalMapElements = clearAdditionalMapElements;
        window.generateAdditionalShapeFromTechnicalDescriptionAndArea = generateAdditionalShapeFromTechnicalDescriptionAndArea;
        window.autoRegenerateAdditionalShapeOnAreaChange = autoRegenerateAdditionalShapeOnAreaChange;
        window.updateAdditionalCompleteSequence = updateAdditionalCompleteSequence;
        window.checkAdditionalGenerateShape = checkAdditionalGenerateShape;
        window.saveFormData = saveFormData;
        window.testHyphenation = testHyphenation;
        
        window.restoreFormData = restoreFormData;
        window.clearFormData = clearFormData;
        
        // Global functions for district and barangay (matching land_registration.php)
        window.updateBarangayOptions = function(districtSelect) {
            console.log('=== updateBarangayOptions called ===');
            console.log('District select value:', districtSelect.value);
            console.log('District select element:', districtSelect);
            
            const districtCode = districtSelect.value;
            const barangaySelect = document.getElementById('property_barangay');
            const pinInput = document.querySelector('input[name="pin"]');
            
            console.log('District code:', districtCode);
            console.log('Barangay select element:', barangaySelect);
            console.log('PIN input element:', pinInput);
            
            if (!barangaySelect) {
                console.error('Barangay select element not found!');
                return;
            }
            
            // Clear existing options
            barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';
            if (pinInput) pinInput.value = '';
            
            if (districtCode && window.barangayMapping[districtCode]) {
                console.log('Found barangays for district:', window.barangayMapping[districtCode]);
                
                // Populate barangay options
                window.barangayMapping[districtCode].forEach(function(barangay) {
                    console.log('Adding barangay:', barangay.name, 'with code:', barangay.code);
                    const option = document.createElement('option');
                    option.value = barangay.name;
                    option.textContent = barangay.name;
                    option.setAttribute('data-code', barangay.code);
                    barangaySelect.appendChild(option);
                });
                
                console.log('Total options in barangay select:', barangaySelect.options.length);
                console.log('Barangay select innerHTML:', barangaySelect.innerHTML);
            } else {
                console.log('No barangays found for district:', districtCode);
                console.log('Available districts:', Object.keys(window.barangayMapping));
            }
        };
        
        // Function to generate PIN from barangay selection
        window.generatePINFromBarangay = function(barangaySelect) {
            console.log('=== generatePINFromBarangay called ===');
            console.log('Barangay select value:', barangaySelect.value);
            
            const districtSelect = document.getElementById('property_district');
            const pinInput = document.querySelector('input[name="pin"]');
            
            if (districtSelect && districtSelect.value && barangaySelect.value && pinInput) {
                const districtCode = districtSelect.value;
                // Get the barangay code from data-code attribute, not the value
                const selectedOption = barangaySelect.options[barangaySelect.selectedIndex];
                const barangayCode = selectedOption.getAttribute('data-code');
                const pin = `144-${districtCode}-${barangayCode}`;
                pinInput.value = pin;
                console.log('Generated PIN:', pin);
                console.log('Using barangay code:', barangayCode);
            } else {
                if (pinInput) pinInput.value = '';
                console.log('Missing required values for PIN generation');
            }
        };
        
        // ===========================
        // Map Integration from land_registration.php
        // ===========================
        
        // Global map variables (already declared above)
        let technicalSketch;
        
        // Advanced mapping system variables
        let lotShapes = {};
        let pinDatabase = {};
        let barangayDatabase = {};
        
        // Initialize advanced mapping system
        function initializeAdvancedMapping() {
            console.log('Initializing advanced mapping system...');
            
            // Initialize map when DOM is loaded
            setTimeout(() => {
                initializeGoogleMap();
            }, 1000);
            
            // Setup PIN auto-location
            setupPINAutoLocation();
            
            // Setup barangay database
            setupBarangayDatabase();
        }
        
        // Setup PIN auto-location functionality
        function setupPINAutoLocation() {
            const pinInput = document.getElementById('pin_input');
            if (pinInput) {
                pinInput.addEventListener('input', function() {
                    const pin = this.value.trim();
                    if (pin.length >= 10) { // Minimum PIN length
                        autoLocateFromPIN(pin);
                    }
                });
            }
        }
        
        // Setup barangay database with coordinates
        function setupBarangayDatabase() {
            // Barangay coordinates from tmcr_gis_db (exact database coordinates)
            barangayDatabase = {
                '0001': { name: 'POBLACION', lat: 10.53633, lng: 122.83119 },
                '0002': { name: 'ABUANAN', lat: 10.52795, lng: 122.98467 },
                '0003': { name: 'ALIANZA', lat: 10.47199, lng: 122.92417 },
                '0004': { name: 'ATIPULUAN', lat: 10.51030, lng: 122.94939 },
                '0005': { name: 'BACONG-MONTILLA', lat: 10.52336, lng: 123.03887 },
                '0006': { name: 'BAGROY', lat: 10.47723, lng: 122.87849 },
                '0007': { name: 'BALINGASAG', lat: 10.52863, lng: 122.84357 },
                '0008': { name: 'BINUBUHAN', lat: 10.53000, lng: 122.83000 },
                '0009': { name: 'BUSAY', lat: 10.53710, lng: 122.89165 },
                '0010': { name: 'CALUMANGAN', lat: 10.55950, lng: 122.88468 },
                '0011': { name: 'CARIDAD', lat: 10.48460, lng: 122.89427 },
                '0012': { name: 'DULAO', lat: 10.55787, lng: 122.96048 },
                '0013': { name: 'ILIJAN', lat: 10.44645, lng: 123.04298 },
                '0014': { name: 'LAG-ASAN', lat: 10.51967, lng: 122.84563 },
                '0015': { name: 'MA-AO BO', lat: 10.48761, lng: 122.99443 },
                '0016': { name: 'DON JORGE L. ARANETA', lat: 10.46139, lng: 122.94751 },
                '0017': { name: 'MAILUM', lat: 10.46999, lng: 123.04834 },
                '0018': { name: 'MALINGIN', lat: 10.51065, lng: 122.92283 },
                '0019': { name: 'NAPOLES', lat: 10.51722, lng: 122.89300 },
                '0020': { name: 'PACOL', lat: 10.50202, lng: 122.85760 },
                '0021': { name: 'SAGASA', lat: 10.46547, lng: 122.89444 },
                '0022': { name: 'SAMPNIT', lat: 10.53848, lng: 122.85661 },
                '0023': { name: 'TABUNAN', lat: 10.57018, lng: 122.93799 },
                '0024': { name: 'TALOC', lat: 10.57821, lng: 122.90961 }
            };
        }
        
        // EXACT coordinates from SQL database (u520834156_dbtmcr25.sql lines 212-237)
        // Using barangay names as keys (same as land_registration.php)
        const STATIC_BARANGAY_COORDINATES = {
            'POBLACION': { lat: 10.53633, lng: 122.83119 },
            'BAGROY': { lat: 10.47723, lng: 122.87849 },
            'BALINGASAG': { lat: 10.52863, lng: 122.84357 },
            'BUSAY': { lat: 10.53710, lng: 122.89165 },
            'CALUMANGAN': { lat: 10.55950, lng: 122.88468 },
            'CARIDAD': { lat: 10.48460, lng: 122.89427 },
            'DULAO': { lat: 10.55787, lng: 122.96048 },
            'LAG-ASAN': { lat: 10.51967, lng: 122.84563 },
            'MALINGIN': { lat: 10.51065, lng: 122.92283 },
            'NAPOLES': { lat: 10.51722, lng: 122.89300 },
            'PACOL': { lat: 10.50202, lng: 122.85760 },
            'SAGASA': { lat: 10.46547, lng: 122.89444 },
            'SAMPNIT': { lat: 10.53848, lng: 122.85661 },
            'TABUNAN': { lat: 10.57018, lng: 122.93799 },
            'TALOC': { lat: 10.57821, lng: 122.90961 },
            'ABUANAN': { lat: 10.52795, lng: 122.98467 },
            'ALIANZA': { lat: 10.47199, lng: 122.92417 },
            'ATIPULUAN': { lat: 10.51030, lng: 122.94939 },
            'BACONG-MONTILLA': { lat: 10.52336, lng: 123.03887 },
            'BINUBUHAN': { lat: 10.53000, lng: 122.83000 },
            'ILIJAN': { lat: 10.44645, lng: 123.04298 },
            'MA-AO BO': { lat: 10.48761, lng: 122.99443 },
            'DON JORGE L. ARANETA': { lat: 10.46139, lng: 122.94751 },
            'MAILUM': { lat: 10.46999, lng: 123.04834 }
        };
        
        console.log('✅ STATIC_BARANGAY_COORDINATES loaded with EXACT SQL database coordinates');
        
        // Function to resolve barangay coordinates (works with both code and name)
        function resolveBarangayCoordinates(barangayNameOrCode) {
            if (!barangayNameOrCode) return null;
            const normalized = barangayNameOrCode.trim().toUpperCase();
            
            // First try to find by name in STATIC_BARANGAY_COORDINATES
            if (STATIC_BARANGAY_COORDINATES[normalized]) {
                const coords = STATIC_BARANGAY_COORDINATES[normalized];
                console.log(`📍 Using static SQL coordinates for ${barangayNameOrCode}:`, coords);
                return {
                    lat: parseFloat(coords.lat),
                    lng: parseFloat(coords.lng)
                };
            }
            
            // Try to find by code in barangayDatabase
            if (barangayDatabase && barangayDatabase[barangayNameOrCode]) {
                const coords = barangayDatabase[barangayNameOrCode];
                console.log(`📍 Using database coordinates for ${barangayNameOrCode}:`, coords);
                return {
                    lat: parseFloat(coords.lat),
                    lng: parseFloat(coords.lng)
                };
            }
            
            // Try to find by name in barangayDatabase (search through all entries)
            if (barangayDatabase) {
                for (const code in barangayDatabase) {
                    if (barangayDatabase[code].name && barangayDatabase[code].name.toUpperCase() === normalized) {
                        const coords = barangayDatabase[code];
                        console.log(`📍 Using database coordinates (by name) for ${barangayNameOrCode}:`, coords);
                        return {
                            lat: parseFloat(coords.lat),
                            lng: parseFloat(coords.lng)
                        };
                    }
                }
            }
            
            console.warn(`⚠️ No coordinates found for barangay: ${barangayNameOrCode}`);
            return null;
        }
        
        // Make function globally accessible
        window.resolveBarangayCoordinates = resolveBarangayCoordinates;
        
        // Function to auto-fill reference point from barangay selection
        function autoFillReferencePointFromBarangay(barangayNameOrCode, options = {}) {
            const { triggerMapUpdate = true } = options;
            const coords = resolveBarangayCoordinates(barangayNameOrCode);

            if (!coords) {
                console.warn(`No coordinates available for barangay: ${barangayNameOrCode}`);
                return;
            }

            const referencePointField = document.getElementById('reference-point');
            if (!referencePointField) {
                console.warn('Reference point field not found.');
                return;
            }

            const formattedCoords = `${parseFloat(coords.lat).toFixed(6)}, ${parseFloat(coords.lng).toFixed(6)}`;
            referencePointField.value = formattedCoords;
            referencePointField.dataset.autofilled = 'true';

            if (triggerMapUpdate) {
                if (typeof showCoordinateMarker === 'function') {
                    showCoordinateMarker(formattedCoords);
                } else if (typeof showCoordinateMarkerAuto === 'function') {
                    showCoordinateMarkerAuto(formattedCoords);
                }

                referencePointField.dispatchEvent(new Event('input', { bubbles: true }));
                referencePointField.dispatchEvent(new Event('change', { bubbles: true }));
            }

            console.log(`Reference point auto-filled for ${barangayNameOrCode}: ${formattedCoords}`);
        }
        
        // Make function globally accessible
        window.autoFillReferencePointFromBarangay = autoFillReferencePointFromBarangay;
        
        // Locate lot by PIN from main form with exact database coordinates and area-based shape generation
        function locateLotByPINFromMainForm(pin) {
            console.log('Auto-locating lot from main form PIN:', pin);
            
            // Parse PIN format: 144-DD-BBB-SS-PPP (City-District-Barangay-Section-Parcel)
            const pinParts = pin.split('-');
            if (pinParts.length !== 5 || pinParts[0] !== '144') {
                return; // Invalid PIN format
            }
            
            const city = pinParts[0]; // 144
            const district = pinParts[1]; // DD
            const barangayCode = pinParts[2]; // BBB
            const section = pinParts[3]; // SS
            const parcel = pinParts[4]; // PPP
            
            console.log('PIN Parts:', { city, district, barangayCode, section, parcel });
            
            // Get barangay name from code
            const barangayName = getBarangayNameFromCode(barangayCode);
            if (!barangayName) {
                console.error('Invalid barangay code:', barangayCode);
                return; // Invalid barangay code
            }
            
            // Get exact coordinates from database
            const barangayCoords = barangayDatabase[barangayCode];
            if (!barangayCoords) {
                console.error('Barangay coordinates not found in database:', barangayCode);
                return; // Barangay coordinates not found
            }
            
            // Use exact database coordinates as the lot location
            const lotLat = barangayCoords.lat;
            const lotLng = barangayCoords.lng;
            
            console.log(`Locating lot at exact database coordinates: ${barangayName} - Lat: ${lotLat}, Lng: ${lotLng}`);
            
            // Center map on exact location
            if (map) {
                map.setView([lotLat, lotLng], 18);
                
                // Clear existing markers and shapes
                clearMapElements();
                
                // Add marker for the lot - small and clean
                const lotMarker = L.marker([lotLat, lotLng], {
                    icon: L.divIcon({
                        html: `<div style="
                            background: #007bff;
                            color: white;
                            border: 2px solid white;
                            border-radius: 50%;
                            width: 20px;
                            height: 20px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-weight: bold;
                            font-size: 12px;
                            box-shadow: 0 2px 4px rgba(0,0,0,0.3);
                            z-index: 1000;
                        ">🏠</div>`,
                        className: 'property-location-marker',
                        iconSize: [20, 20],
                        iconAnchor: [10, 10]
                    })
                }).bindPopup(`
                    <div style="font-family: Arial, sans-serif; line-height: 1.4; min-width: 280px;">
                        <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 12px; margin: -10px -10px 15px -10px; border-radius: 8px 8px 0 0;">
                            <h4 style="margin: 0; font-size: 16px;">🏢 Building Property Details</h4>
                            <p style="margin: 5px 0 0 0; font-size: 11px; opacity: 0.9;">${barangayName}, Bago City</p>
                        </div>
                        
                        <div style="margin-bottom: 10px; padding: 10px; background: #f8f9fa; border-radius: 4px;">
                            <p style="margin: 4px 0; font-size: 13px;"><strong>👤 Owner:</strong> ${getOwnerName()}</p>
                            <p style="margin: 4px 0; font-size: 13px;"><strong>📋 Classification:</strong> ${getClassification()}</p>
                        </div>
                        
                        <div style="margin-bottom: 10px;">
                            <p style="margin: 4px 0; font-size: 12px;"><strong>📍 PIN:</strong> ${pin}</p>
                            <p style="margin: 4px 0; font-size: 12px;"><strong>🏗️ Building Type:</strong> ${getBuildingType()}</p>
                            <p style="margin: 4px 0; font-size: 12px;"><strong>🏘️ Lot No:</strong> ${getLotNo()}</p>
                            <p style="margin: 4px 0; font-size: 12px;"><strong>🏢 Block No:</strong> ${getBlockNo()}</p>
                        </div>
                        
                        <div style="margin-bottom: 10px; padding: 10px; background: #e3f2fd; border-radius: 4px;">
                            <p style="margin: 4px 0; font-size: 13px;"><strong>📏 Area:</strong> ${getArea()} sq m</p>
                            <p style="margin: 4px 0; font-size: 12px;"><strong>🏗️ Actual Use:</strong> ${getActualUse()}</p>
                            <p style="margin: 4px 0; font-size: 12px;"><strong>📐 Shape:</strong> PIN Location</p>
                        </div>
                        
                        <div style="margin-bottom: 10px;">
                            <p style="margin: 4px 0; font-size: 12px;"><strong>📍 District:</strong> ${district}</p>
                            <p style="margin: 4px 0; font-size: 12px;"><strong>📍 Section:</strong> ${section}</p>
                            <p style="margin: 4px 0; font-size: 12px;"><strong>📍 Parcel:</strong> ${parcel}</p>
                        </div>
                        
                        <div style="background: #f1f3f5; padding: 8px; border-radius: 4px; margin-top: 10px;">
                            <p style="margin: 3px 0; font-size: 11px; color: #666;"><strong>📍 Exact Coordinates:</strong></p>
                            <p style="margin: 3px 0; font-size: 10px; color: #007bff; font-family: monospace;">Lat: ${lotLat.toFixed(6)}</p>
                            <p style="margin: 3px 0; font-size: 10px; color: #007bff; font-family: monospace;">Lng: ${lotLng.toFixed(6)}</p>
                        </div>
                        
                        <p style="margin: 8px 0 0 0; font-size: 10px; color: #28a745; text-align: center;"><strong>✅ Source:</strong> Database Coordinates</p>
                    </div>
                `).openPopup();
                
                // Update hidden coordinates for form submission
                document.getElementById('interactive-latitude-hidden').value = lotLat;
                document.getElementById('interactive-longitude-hidden').value = lotLng;
                
                // Check if area is entered to generate shape
                const areaField = document.querySelector('[name="area"]');
                if (areaField && areaField.value && !isNaN(parseFloat(areaField.value))) {
                    const area = parseFloat(areaField.value);
                    console.log('Area found, generating shape based on exact coordinates and area:', area, 'sqm');
                    generateShapeFromAreaAndCoordinates(lotLat, lotLng, area, barangayName);
                } else {
                    showNotification(`Lot located at exact ${barangayName} coordinates. Enter area to generate property shape.`, 'info');
                }
                
                showNotification(`Lot located at exact database coordinates for ${barangayName}`, 'success');
            }
        }

        // Generate shape from area and coordinates
        function generateShapeFromAreaAndCoordinates(centerLat, centerLng, area, barangayName) {
            console.log('Square polygon generation disabled - Use Survey-Guided Boundary Drawing instead');
            
            // Square polygon generation disabled
            // Use the Survey-Guided Boundary Drawing system to create property boundaries
            
            showNotification(`Location set for ${barangayName}. Use Survey-Guided Boundary Drawing to plot the exact property shape.`, 'info');
        }

        // Get barangay name from code
        function getBarangayNameFromCode(code) {
            const barangayMapping = {
                '0001': 'POBLACION',
                '0002': 'ABUANAN',
                '0003': 'ALIANZA',
                '0004': 'ATIPULUAN',
                '0005': 'BACONG-MONTILLA',
                '0006': 'BAGROY',
                '0007': 'BALINGASAG',
                '0008': 'BINUBUHAN',
                '0009': 'BUSAY',
                '0010': 'CALUMANGAN',
                '0011': 'CARIDAD',
                '0012': 'DULAO',
                '0013': 'ILIJAN',
                '0014': 'LAG-ASAN',
                '0015': 'MA-AO BO',
                '0016': 'DON JORGE L. ARANETA',
                '0017': 'MAILUM',
                '0018': 'MALINGIN',
                '0019': 'NAPOLES',
                '0020': 'PACOL',
                '0021': 'SAGASA',
                '0022': 'SAMPNIT',
                '0023': 'TABUNAN',
                '0024': 'TALOC'
            };
            return barangayMapping[code] || null;
        }

        // Show coordinate marker automatically as user types
        function showCoordinateMarkerAuto(coordinateString) {
            if (!coordinateString || !coordinateString.trim()) {
                return;
            }
            
            const coords = coordinateString.trim().split(/[,\s]+/).map(coord => parseFloat(coord.trim()));
            if (coords.length === 2 && !isNaN(coords[0]) && !isNaN(coords[1])) {
                const lat = coords[0];
                const lng = coords[1];
                
                if (map) {
                    // Clear existing coordinate markers
                    if (window.coordinateMarker) {
                        map.removeLayer(window.coordinateMarker);
                    }
                    
                    // Add new coordinate marker - small and clean
                    window.coordinateMarker = L.marker([lat, lng], {
                        icon: L.divIcon({
                            html: `<div style="
                                background: #ffc107;
                                color: white;
                                border: 2px solid white;
                                border-radius: 50%;
                                width: 16px;
                                height: 16px;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                font-weight: bold;
                                font-size: 10px;
                                box-shadow: 0 2px 4px rgba(0,0,0,0.3);
                                z-index: 1000;
                            ">📍</div>`,
                            className: 'reference-point-marker',
                            iconSize: [16, 16],
                            iconAnchor: [8, 8]
                        })
                    }).bindPopup(`
                        <div style="font-family: Arial, sans-serif; min-width: 180px;">
                            <h4 style="margin: 0 0 8px 0; color: #28a745;">Reference Point</h4>
                            <p style="margin: 3px 0;"><strong>Coordinates:</strong><br>${lat.toFixed(6)}, ${lng.toFixed(6)}</p>
                            <p style="margin: 3px 0; font-size: 12px; color: #666;">Auto-detected from input</p>
                        </div>
                    `).addTo(map);
                    
                    // Center map on the coordinate
                    map.setView([lat, lng], 16);
                }
            }
        }

        // Generate shape from technical description if available
        function generateShapeFromTechnicalDescriptionIfAvailable(centerLat, centerLng, pin, barangayName) {
            console.log('Checking for technical description to generate shape...');
            
            // Check if reference point is provided
            const referencePoint = document.getElementById('reference-point');
            if (referencePoint && referencePoint.value.trim()) {
                console.log('Reference point found, using exact coordinates');
                const coords = referencePoint.value.trim().split(/[,\s]+/).map(coord => parseFloat(coord.trim()));
                if (coords.length === 2 && !isNaN(coords[0]) && !isNaN(coords[1])) {
                    centerLat = coords[0];
                    centerLng = coords[1];
                    console.log('Using exact reference point coordinates:', centerLat, centerLng);
                }
            }
            
            // Check for technical description in form fields
            const technicalDescription = buildTechnicalDescriptionFromForm();
            if (technicalDescription && technicalDescription.trim()) {
                console.log('Technical description found, generating polygon...');
                
                // Generate polygon from technical description
                const polygon = generatePolygonFromTechnicalDescriptionInternal(technicalDescription, centerLat, centerLng);
                
                if (polygon && polygon.length > 2) {
                    console.log('Successfully generated polygon with', polygon.length, 'points');
                    
                    // Plot the polygon on the map
                    plotTechnicalDescriptionPolygon(polygon, centerLat, centerLng);
                    
                    // Update the map view to show the entire polygon
                    if (map) {
                        const bounds = L.latLngBounds(polygon);
                        map.fitBounds(bounds, { padding: [20, 20] });
                    }
                    
                } else {
                    console.log('Could not generate polygon from technical description');
                }
            } else {
                console.log('No technical description found, showing PIN location only');
            }
        }

        // Build technical description from form fields
        function buildTechnicalDescriptionFromForm() {
            let technicalDescription = '';
            
            // Check individual boundary fields
            const boundaries = [
                { field: 'boundary-north', label: 'North' },
                { field: 'boundary-east', label: 'East' },
                { field: 'boundary-south', label: 'South' },
                { field: 'boundary-west', label: 'West' }
            ];
            
            boundaries.forEach(boundary => {
                const field = document.getElementById(boundary.field);
                if (field && field.value.trim()) {
                    technicalDescription += field.value.trim() + '\n';
                }
            });
            return technicalDescription.trim();
        }

        // Enhanced coordinate validation and precision function
        function validateAndEnhanceCoordinates(lat, lng, pin, barangayName) {
            console.log('Validating and enhancing coordinates for PIN:', pin);
            
            // Validate coordinate ranges for Bago City, Negros Occidental
            const bagoCityBounds = {
                north: 10.6000,
                south: 10.4000,
                east: 122.9500,
                west: 122.8000
            };
            
            let isValidLocation = true;
            let enhancedLat = lat;
            let enhancedLng = lng;
            
            // Check if coordinates are within Bago City bounds
            if (lat < bagoCityBounds.south || lat > bagoCityBounds.north || 
                lng < bagoCityBounds.west || lng > bagoCityBounds.east) {
                console.warn('Coordinates outside Bago City bounds, using barangay center');
                isValidLocation = false;
            }
            
            // If coordinates are invalid, use barangay center with slight offset based on PIN
            if (!isValidLocation) {
                const barangayCoords = barangayDatabase[barangayName];
                if (barangayCoords) {
                    // Add small offset based on section and parcel numbers
                    const section = parseInt(pin.split('-')[3]) || 1;
                    const parcel = parseInt(pin.split('-')[4]) || 1;
                    
                    // Create unique offset for each property (within 100m radius)
                    const offsetLat = (section * 0.0001) + (parcel * 0.00001);
                    const offsetLng = (parcel * 0.0001) + (section * 0.00001);
                    
                    enhancedLat = barangayCoords.lat + offsetLat;
                    enhancedLng = barangayCoords.lng + offsetLng;
                    
                    console.log(`Enhanced coordinates for PIN ${pin}: ${enhancedLat}, ${enhancedLng}`);
                }
            }
            
            return {
                lat: enhancedLat,
                lng: enhancedLng,
                isValid: isValidLocation,
                source: isValidLocation ? 'exact' : 'enhanced'
            };
        }

        // Function to locate exact property position with technical description
        function locateExactPropertyPosition(pin, technicalDescription) {
            console.log('Locating exact property position for PIN:', pin);
            
            // Parse PIN to get location info
            const pinParts = pin.split('-');
            if (pinParts.length !== 5) {
                console.error('Invalid PIN format');
                return null;
            }
            
            const barangayCode = pinParts[2];
            const barangayName = getBarangayNameFromCode(barangayCode);
            
            if (!barangayName) {
                console.error('Invalid barangay code');
                return null;
            }
            
            // Get base coordinates
            const barangayCoords = barangayDatabase[barangayCode];
            if (!barangayCoords) {
                console.error('Barangay coordinates not found');
                return null;
            }
            
            let centerLat = barangayCoords.lat;
            let centerLng = barangayCoords.lng;
            
            // Check for reference point in technical description
            const referencePoint = document.getElementById('reference-point');
            if (referencePoint && referencePoint.value.trim()) {
                const coords = referencePoint.value.trim().split(/[,\s]+/).map(coord => parseFloat(coord.trim()));
                if (coords.length === 2 && !isNaN(coords[0]) && !isNaN(coords[1])) {
                    centerLat = coords[0];
                    centerLng = coords[1];
                    console.log('Using exact reference point coordinates');
                }
            }
            
            // Validate and enhance coordinates
            const validatedCoords = validateAndEnhanceCoordinates(centerLat, centerLng, pin, barangayName);
            
            // Generate polygon if technical description is available
            let polygon = null;
            if (technicalDescription && technicalDescription.trim()) {
                polygon = generatePolygonFromTechnicalDescriptionInternal(
                    technicalDescription, 
                    validatedCoords.lat, 
                    validatedCoords.lng
                );
            }
            
            return {
                coordinates: {
                    lat: validatedCoords.lat,
                    lng: validatedCoords.lng
                },
                polygon: polygon,
                barangay: barangayName,
                pin: pin,
                hasShape: polygon && polygon.length > 2
            };
        }

        // Scale polygon based on area
        function scalePolygonByArea(polygon, targetAreaSqm) {
            if (!polygon || polygon.length < 3) return polygon;
            
            // Calculate current area
            const currentArea = calculatePolygonArea(polygon);
            
            if (currentArea <= 0) return polygon;
            
            // Calculate scale factor (approximate)
            const scaleFactor = Math.sqrt(targetAreaSqm / currentArea);
            
            console.log('Scaling polygon:', { currentArea, targetAreaSqm, scaleFactor });
            
            // Get polygon center
            const center = getPolygonCenter(polygon);
            
            // Scale each point relative to center
            return polygon.map(point => [
                center.lat + (point[0] - center.lat) * scaleFactor,
                center.lng + (point[1] - center.lng) * scaleFactor
            ]);
        }

        // Calculate polygon area using the shoelace formula
        function calculatePolygonArea(polygon) {
            if (!polygon || polygon.length < 3) return 0;
            
            let area = 0;
            const n = polygon.length;
            
            for (let i = 0; i < n; i++) {
                const j = (i + 1) % n;
                area += polygon[i][1] * polygon[j][0];
                area -= polygon[j][1] * polygon[i][0];
            }
            
            // Convert from square degrees to square meters (approximate)
            const metersPerDegree = 111320; // meters per degree at equator
            return Math.abs(area / 2) * (metersPerDegree * metersPerDegree);
        }

        // Get polygon center point
        function getPolygonCenter(polygon) {
            if (!polygon || polygon.length === 0) return { lat: 0, lng: 0 };
            
            let latSum = 0, lngSum = 0;
            polygon.forEach(point => {
                latSum += point[0];
                lngSum += point[1];
            });
            
            return {
                lat: latSum / polygon.length,
                lng: lngSum / polygon.length
            };
        }

        // Parse bearing and distance from boundary description
        function parseBearingDistance(boundaryText, direction) {
            if (!boundaryText) return { bearing: 0, distance: 0 };
            
            // Extract bearing and distance using regex
            const bearingMatch = boundaryText.match(/[NS]\s*\d+°?\s*[EW]?/i);
            const distanceMatch = boundaryText.match(/(\d+\.?\d*)\s*m/i);
            
            let bearing = 0;
            let distance = 0;
            
            if (bearingMatch) {
                const bearingStr = bearingMatch[0].toUpperCase();
                if (bearingStr.includes('N') && bearingStr.includes('E')) {
                    bearing = 45; // Northeast
                } else if (bearingStr.includes('N') && bearingStr.includes('W')) {
                    bearing = 315; // Northwest
                } else if (bearingStr.includes('S') && bearingStr.includes('E')) {
                    bearing = 135; // Southeast
                } else if (bearingStr.includes('S') && bearingStr.includes('W')) {
                    bearing = 225; // Southwest
                } else if (bearingStr.includes('N')) {
                    bearing = 0; // North
                } else if (bearingStr.includes('S')) {
                    bearing = 180; // South
                } else if (bearingStr.includes('E')) {
                    bearing = 90; // East
                } else if (bearingStr.includes('W')) {
                    bearing = 270; // West
                }
            }
            
            if (distanceMatch) {
                distance = parseFloat(distanceMatch[1]);
            }
            
            return { bearing, distance };
        }

        // Generate polygon from technical description internal
        function generatePolygonFromTechnicalDescriptionInternal(technicalDescription, centerLat, centerLng) {
            console.log('Generating polygon from technical description:', technicalDescription);
            
            const lines = technicalDescription.split('\n').filter(line => line.trim());
            const points = [];
            
            // Start from center point
            let currentLat = centerLat;
            let currentLng = centerLng;
            points.push([currentLat, currentLng]);
            
            // Process each boundary line
            lines.forEach((line, index) => {
                const { bearing, distance } = parseBearingDistance(line);
                
                if (distance > 0) {
                    // Convert bearing to radians
                    const bearingRad = (bearing * Math.PI) / 180;
                    
                    // Convert distance from meters to degrees
                    const metersPerDegree = 111320;
                    const latOffset = (distance * Math.cos(bearingRad)) / metersPerDegree;
                    const lngOffset = (distance * Math.sin(bearingRad)) / (metersPerDegree * Math.cos(currentLat * Math.PI / 180));
                    
                    // Calculate new point
                    currentLat += latOffset;
                    currentLng += lngOffset;
                    
                    points.push([currentLat, currentLng]);
                }
            });
            
            // Close the polygon if it has enough points
            if (points.length >= 3) {
                // Add the starting point to close the polygon
                points.push(points[0]);
                console.log('Generated polygon with', points.length, 'points');
                return points;
            }
            
            return null;
        }

        // Plot technical description polygon on map
        function plotTechnicalDescriptionPolygon(polygon, centerLat, centerLng) {
            if (!map || !polygon || polygon.length < 3) return;
            
            console.log('Plotting technical description polygon:', polygon);
            
            // Clear existing technical description layer
            if (window.technicalDescriptionLayer) {
                map.removeLayer(window.technicalDescriptionLayer);
            }
            
            // Create polygon layer
            window.technicalDescriptionLayer = L.polygon(polygon, {
                color: '#007bff',
                weight: 3,
                opacity: 0.8,
                fillColor: '#007bff',
                fillOpacity: 0.2
            }).addTo(map);
            
            // Add popup with property information
            const area = calculatePolygonArea(polygon);
            window.technicalDescriptionLayer.bindPopup(`
                <div style="font-family: Arial, sans-serif; min-width: 200px;">
                    <h4 style="margin: 0 0 8px 0; color: #007bff;">Property Boundary</h4>
                    <p style="margin: 3px 0;"><strong>Area:</strong> ${Math.round(area)} sqm</p>
                    <p style="margin: 3px 0;"><strong>Center:</strong><br>${centerLat.toFixed(6)}, ${centerLng.toFixed(6)}</p>
                    <p style="margin: 3px 0;"><strong>Vertices:</strong> ${polygon.length}</p>
                </div>
            `);
            
            // Update hidden form fields with polygon coordinates
            const coordinatesString = polygon.map(coord => `${coord[0]},${coord[1]}`).join(';');
            const coordinatesField = document.getElementById('polygon-coordinates-hidden');
            if (coordinatesField) {
                coordinatesField.value = coordinatesString;
            }
            
            // Update hidden latitude/longitude fields with center
            const latField = document.getElementById('interactive-latitude-hidden');
            const lngField = document.getElementById('interactive-longitude-hidden');
            if (latField) latField.value = centerLat;
            if (lngField) lngField.value = centerLng;
            
        }

        // Clear map elements
        function clearMapElements() {
            if (window.technicalDescriptionLayer) {
                map.removeLayer(window.technicalDescriptionLayer);
            }
            if (window.coordinateMarker) {
                map.removeLayer(window.coordinateMarker);
            }
            if (window.barangayMarker) {
                map.removeLayer(window.barangayMarker);
            }
        }

        // Generate shape from technical description when both barangay and area are provided
        function generateShapeFromTechnicalDescriptionAndArea() {
            console.log('=== generateShapeFromTechnicalDescriptionAndArea called ===');
            
            // Check if barangay is selected
            const barangaySelect = document.querySelector('select[name="property_barangay"]');
            const barangayValue = barangaySelect ? barangaySelect.value : '';
            
            if (!barangayValue) {
                console.log('No barangay selected - waiting for barangay selection');
                return;
            }
            
            // Get area value
            const areaField = document.querySelector('input[name="area"]');
            const area = parseFloat(areaField.value);
            
            if (!area || area <= 0) {
                console.log('No valid area entered - waiting for area input');
                return;
            }
            
            console.log('Both barangay and area provided - proceeding with generation');
            console.log('Barangay:', barangayValue);
            console.log('Area:', area);
            
            // Check for manual coordinates in reference point field first
            const referencePointField = document.getElementById('reference-point');
            const referencePoint = referencePointField ? referencePointField.value : '';
            
            let centerLat, centerLng;
            let usingManualCoordinates = false;
            
            // Try to parse manual coordinates from reference point
            if (referencePoint && referencePoint.trim() !== '') {
                const coords = referencePoint.trim().split(/[,\s]+/).map(coord => parseFloat(coord.trim()));
                if (coords.length === 2 && !isNaN(coords[0]) && !isNaN(coords[1])) {
                    centerLat = coords[0];
                    centerLng = coords[1];
                    usingManualCoordinates = true;
                    console.log('Using manual coordinates from reference point:', centerLat, centerLng);
                } else {
                    console.warn('Invalid coordinates in reference point, using barangay center');
                }
            }
            
            // Fallback to barangay coordinates if no valid manual coordinates
            if (!usingManualCoordinates) {
                const barangayName = barangaySelect.options[barangaySelect.selectedIndex].text.trim();
                console.log('Selected barangay:', barangayName, 'Code:', barangayValue);
                
                // Get barangay coordinates from database
                const barangayCoords = getBarangayCenter(barangayName);
                if (!barangayCoords) {
                console.error('Barangay coordinates not found for:', barangayName);
                    return;
                }
                
                centerLat = barangayCoords.lat;
                centerLng = barangayCoords.lng;
                console.log('Using barangay coordinates:', centerLat, centerLng);
            }
            
            // Build technical description from form fields
            const technicalDescription = buildTechnicalDescriptionFromForm();
            console.log('Generated technical description:', technicalDescription);
            console.log('Center coordinates:', centerLat, centerLng);
            console.log('Target area:', area);
            
            // Generate polygon using existing function
            console.log('Calling generatePolygonFromTechnicalDescriptionInternal...');
            const polygon = generatePolygonFromTechnicalDescriptionInternal(technicalDescription, centerLat, centerLng);
            console.log('Polygon generation result:', polygon);
            
            if (polygon && polygon.length > 2) {
                console.log('Successfully generated polygon with', polygon.length, 'points:', polygon);
                
                // Calculate actual area from generated polygon
                const actualArea = calculatePolygonArea(polygon);
                console.log('Actual calculated area:', actualArea, 'square meters');
                
                // Scale the polygon to match the entered area if needed
                let finalPolygon = polygon;
                if (Math.abs(actualArea - area) > 1) { // If difference is more than 1 sqm
                    console.log('Scaling polygon to match entered area');
                    const scaleFactor = Math.sqrt(area / actualArea);
                    finalPolygon = scalePolygonByArea(polygon, area);
                    console.log('Scaled polygon:', finalPolygon);
                }
                
                // Add barangay marker for reference
                const barangayName = barangaySelect.options[barangaySelect.selectedIndex].text.trim();
                addBarangayMarker(barangayName, centerLat, centerLng);
                
                // Center map on exact coordinates
                centerMapOnExactLocation(centerLat, centerLng);
                
                // Plot polygon on map
                console.log('Calling plotTechnicalDescriptionPolygon...');
                plotTechnicalDescriptionPolygon(finalPolygon, centerLat, centerLng);
                
            } else {
                console.log('No technical description polygon - Fallback rectangle disabled');
                console.log('Use Survey-Guided Boundary Drawing system to plot boundaries');
                
                // Add barangay marker for reference only (no square polygon)
                const barangayName = barangaySelect.options[barangaySelect.selectedIndex].text.trim();
                addBarangayMarker(barangayName, centerLat, centerLng);
                
                // Center map on exact barangay coordinates
                centerMapOnExactLocation(centerLat, centerLng);
                
                showNotification('Location set. Use Survey-Guided Boundary Drawing to plot your property boundaries.', 'info');
                
            }
        }

        // Check if both barangay and area are provided, then generate shape
        function checkAndGenerateShape() {
            console.log('=== checkAndGenerateShape called ===');
            
            // Clear any existing timeout to prevent multiple calls
            if (window.shapeGenerationTimeout) {
                clearTimeout(window.shapeGenerationTimeout);
            }
            
            // Add a small delay to prevent too many rapid calls
            window.shapeGenerationTimeout = setTimeout(() => {
                // Check if barangay is selected
                const barangaySelect = document.querySelector('select[name="property_barangay"]');
                const barangayValue = barangaySelect ? barangaySelect.value : '';
                
                // Check if area is entered
                const areaField = document.querySelector('input[name="area"]');
                const area = areaField ? parseFloat(areaField.value) : 0;
                
                console.log('Barangay selected:', barangayValue);
                console.log('Area entered:', area);
                
                if (barangayValue && area > 0) {
                    console.log('Both barangay and area provided - generating shape at barangay location');
                    
                    // Try technical description first, but always generate something
                    generateShapeFromTechnicalDescriptionAndArea();
                } else if (barangayValue && !area) {
                    console.log('Barangay selected but no area - waiting for area input');
                } else if (!barangayValue && area > 0) {
                    console.log('Area entered but no barangay - waiting for barangay selection');
                } else {
                    console.log('Neither barangay nor area provided - waiting for input');
                }
            }, 500);
        }

        // Auto-regenerate shape when area changes
        function autoRegenerateShapeOnAreaChange() {
            // Regenerate shape when area changes
            console.log('📊 Area changed - regenerating shape');
            
            // Small delay to prevent too many rapid updates
            if (window.areaChangeTimeout) {
                clearTimeout(window.areaChangeTimeout);
            }
            
            window.areaChangeTimeout = setTimeout(() => {
                checkAndGenerateShape();
            }, 500); // 500ms delay for smooth updates
        }

        // Helper functions to get form data for popup
        function getOwnerName() {
            const fname = document.querySelector('input[name="first_name"]')?.value || '';
            const mname = document.querySelector('input[name="middle_name"]')?.value || '';
            const lname = document.querySelector('input[name="last_name"]')?.value || '';
            return [fname, mname, lname].filter(n => n).join(' ') || 'Not specified';
        }
        
        function getClassification() {
            const classification = document.querySelector('select[name="classification"]')?.value || '';
            return classification || 'Not specified';
        }
        
        function getBuildingType() {
            const buildingType = document.querySelector('select[name="building_type"]')?.value || '';
            return buildingType || 'Not specified';
        }
        
        function getLotNo() {
            const lotNo = document.querySelector('input[name="lot_no"]')?.value || '';
            return lotNo || 'Not specified';
        }
        
        function getBlockNo() {
            const blockNo = document.querySelector('input[name="block_no"]')?.value || '';
            return blockNo || 'N/A';
        }
        
        function getArea() {
            const area = document.querySelector('input[name="area"]')?.value || '';
            return area ? parseFloat(area).toFixed(2) : '0.00';
        }
        
        function getActualUse() {
            const actualUse = document.querySelector('input[name="actual_use"]')?.value || '';
            return actualUse || 'Not specified';
        }

        // Auto-locate property from PIN (legacy function - keeping for compatibility)
        function autoLocateFromPIN(pin) {
            locateLotByPINFromMainForm(pin);
        }
        
        // Add barangay marker - small and clean
        function addBarangayMarker(barangayName, lat, lng) {
            if (map && marker) {
                map.removeLayer(marker);
            }
            
            if (map) {
                // Create small, clean marker
                marker = L.marker([lat, lng], {
                    icon: L.divIcon({
                        html: `<div style="
                            background: #28a745;
                            color: white;
                            border: 2px solid white;
                            border-radius: 50%;
                            width: 18px;
                            height: 18px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-weight: bold;
                            font-size: 10px;
                            box-shadow: 0 2px 4px rgba(0,0,0,0.3);
                            z-index: 1000;
                        ">📍</div>`,
                        className: 'barangay-marker',
                        iconSize: [18, 18],
                        iconAnchor: [9, 9]
                    })
                }).addTo(map);
                
                // Add detailed popup with registered building information
                marker.bindPopup(`
                    <div style="font-family: Arial, sans-serif; line-height: 1.4; min-width: 280px;">
                        <div style="background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%); color: white; padding: 12px; margin: -10px -10px 15px -10px; border-radius: 8px 8px 0 0;">
                            <h4 style="margin: 0; font-size: 16px;">🏢 Registered Building Details</h4>
                            <p style="margin: 5px 0 0 0; font-size: 11px; opacity: 0.9;">${barangayName}, Bago City</p>
                        </div>
                        
                        <div style="margin-bottom: 10px; padding: 10px; background: #f8f9fa; border-radius: 4px;">
                            <p style="margin: 4px 0; font-size: 13px;"><strong>👤 Owner:</strong> ${getOwnerName()}</p>
                            <p style="margin: 4px 0; font-size: 13px;"><strong>📋 Classification:</strong> ${getClassification()}</p>
                        </div>
                        
                        <div style="margin-bottom: 10px;">
                            <p style="margin: 4px 0; font-size: 12px;"><strong>🏗️ Building Type:</strong> ${getBuildingType()}</p>
                            <p style="margin: 4px 0; font-size: 12px;"><strong>🏘️ Lot No:</strong> ${getLotNo()}</p>
                            <p style="margin: 4px 0; font-size: 12px;"><strong>🏢 Block No:</strong> ${getBlockNo()}</p>
                        </div>
                        
                        <div style="margin-bottom: 10px; padding: 10px; background: #e8f5e8; border-radius: 4px;">
                            <p style="margin: 4px 0; font-size: 13px;"><strong>📏 Area:</strong> ${getArea()} sq m</p>
                            <p style="margin: 4px 0; font-size: 12px;"><strong>🏗️ Actual Use:</strong> ${getActualUse()}</p>
                            <p style="margin: 4px 0; font-size: 12px;"><strong>📍 Location:</strong> ${barangayName}</p>
                        </div>
                        
                        <div style="background: #f1f3f5; padding: 8px; border-radius: 4px; margin-top: 10px;">
                            <p style="margin: 3px 0; font-size: 11px; color: #666;"><strong>📍 Barangay Center Coordinates:</strong></p>
                            <p style="margin: 3px 0; font-size: 10px; color: #28a745; font-family: monospace;">Lat: ${lat.toFixed(6)}</p>
                            <p style="margin: 3px 0; font-size: 10px; color: #28a745; font-family: monospace;">Lng: ${lng.toFixed(6)}</p>
                        </div>
                        
                        <p style="margin: 8px 0 0 0; font-size: 10px; color: #28a745; text-align: center;"><strong>✅ Source:</strong> Building Registration Data</p>
                    </div>
                `);
                
                map.setView([lat, lng], 16);
            }
        }
        
        // Center map on exact location
        function centerMapOnExactLocation(lat, lng) {
            if (map) {
                map.setView([lat, lng], 16);
                selectedCoordinates = { lat, lng };
                
                // Update hidden form fields
                document.getElementById('interactive-latitude-hidden').value = lat;
                document.getElementById('interactive-longitude-hidden').value = lng;
            }
        }
        
        
        // Add Bago City marker
        function addBagoCityMarker() {
            if (map) {
                const bagoMarker = new google.maps.Marker({
                    position: { lat: 10.53633, lng: 122.83119 },
                    map: map,
                    title: 'Bago City Center'
                });
                
                const infoWindow = new google.maps.InfoWindow({
                    content: '<b>Bago City Center</b><br>Map is working!'
                });
                
                bagoMarker.addListener('click', () => {
                    infoWindow.open(map, bagoMarker);
                });
            }
        }
        
        // Function to show notifications
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = `
                ${message}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            `;
            
            document.body.appendChild(notification);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 5000);
        }
        
        // ==============================================
        // SURVEY-GUIDED BOUNDARY DRAWING SYSTEM
        // ==============================================
        
        // Global variables for survey system
        window.surveyBoundaries = [];
        window.surveyMarkers = [];
        window.surveyLines = [];
        window.surveyPolygon = null;
        window.surveyStartMarker = null;
        window.surveyGuideLines = [];
        let boundaryCounter = 0;
        
        // Initialize with first boundary line
        function initializeSurveySystem() {
            boundaryCounter = 0;
            window.addBoundaryLine();
        }
        
        // Reset boundary lines container
        function resetBoundaryLines() {
            boundaryCounter = 0;
            const container = document.getElementById('boundary-lines-container');
            if (container) {
                container.innerHTML = '';
            }
            window.surveyBoundaries = [];
            window.surveyGuideLines = [];
            window.surveyMarkers = [];
        }
        
        // Format azimuth (bearing in degrees) to quadrant notation (e.g., N 45° E)
        function formatAzimuthToQuadrant(azimuth) {
            if (azimuth == null || isNaN(azimuth)) return '';
            let angle = ((azimuth % 360) + 360) % 360;
            let direction1 = '';
            let direction2 = '';
            let degrees = 0;

            if (angle >= 0 && angle < 90) {
                direction1 = 'N';
                direction2 = 'E';
                degrees = angle;
            } else if (angle >= 90 && angle < 180) {
                direction1 = 'S';
                direction2 = 'E';
                degrees = 180 - angle;
            } else if (angle >= 180 && angle < 270) {
                direction1 = 'S';
                direction2 = 'W';
                degrees = angle - 180;
            } else {
                direction1 = 'N';
                direction2 = 'W';
                degrees = 360 - angle;
            }

            return `${direction1} ${degrees.toFixed(2)}° ${direction2}`;
        }
        
        // Populate reference point from polygon centroid
        function populateReferencePointFromPolygon(coords) {
            try {
                if (!coords || coords.length < 3) return;
                
                // Ensure polygon is closed (first and last points are the same)
                const uniqueCoords = [...coords];
                const first = uniqueCoords[0];
                const last = uniqueCoords[uniqueCoords.length - 1];
                if (first && last && Math.abs(first[0] - last[0]) < 1e-9 && Math.abs(first[1] - last[1]) < 1e-9) {
                    uniqueCoords.pop();
                }
                
                if (uniqueCoords.length < 3) return;
                
                // Calculate centroid using Turf.js
                const polygon = turf.polygon([uniqueCoords.map(coord => [coord[1], coord[0]])]);
                const centroid = turf.centroid(polygon);
                const centerLat = centroid.geometry.coordinates[1];
                const centerLng = centroid.geometry.coordinates[0];
                
                // Populate reference point field
                const referencePointField = document.getElementById('reference-point');
                if (referencePointField) {
                    referencePointField.value = `${centerLat.toFixed(6)}, ${centerLng.toFixed(6)}`;
                    console.log('✅ Reference point auto-filled from polygon centroid:', referencePointField.value);
                }
            } catch (error) {
                console.error('Error populating reference point from polygon:', error);
            }
        }
        
        // Populate boundary lines from drawn polygon
        function populateBoundaryLinesFromPolygon(coords) {
            if (!coords || coords.length < 3) {
                console.warn('Not enough coordinates to populate boundary lines.');
                return;
            }

            const uniqueCoords = [...coords];
            const first = uniqueCoords[0];
            const last = uniqueCoords[uniqueCoords.length - 1];
            if (first && last && Math.abs(first[0] - last[0]) < 1e-9 && Math.abs(first[1] - last[1]) < 1e-9) {
                uniqueCoords.pop();
            }

            if (uniqueCoords.length < 3) return;

            // Reset boundary lines
            resetBoundaryLines();

            // Loop through each edge of the polygon
            for (let i = 0; i < uniqueCoords.length; i++) {
                const current = uniqueCoords[i];
                const next = uniqueCoords[(i + 1) % uniqueCoords.length];

                // Convert to [lng, lat] format for Turf.js
                const start = [current[1], current[0]];
                const end = [next[1], next[0]];

                let distanceMeters = 0;
                let azimuth = 0;
                try {
                    // Calculate distance and bearing using Turf.js
                    distanceMeters = turf.distance(start, end, { units: 'meters' });
                    azimuth = turf.bearing(start, end);
                } catch (calcErr) {
                    console.error('Error computing segment metrics:', calcErr);
                    continue;
                }

                // Add boundary line input
                window.addBoundaryLine();
                const index = boundaryCounter;
                const bearingInput = document.getElementById(`bearing-${index}`);
                const distanceInput = document.getElementById(`distance-${index}`);

                // Populate bearing and distance
                if (bearingInput) {
                    bearingInput.value = formatAzimuthToQuadrant(azimuth);
                }
                if (distanceInput) {
                    distanceInput.value = distanceMeters.toFixed(2);
                }
            }

            // Update survey guides if function exists
            if (typeof updateSurveyGuides === 'function') {
                updateSurveyGuides();
            }
            
            console.log('✅ Boundary lines auto-populated from drawn polygon');
        }
        
        // Make functions globally accessible
        window.populateReferencePointFromPolygon = populateReferencePointFromPolygon;
        window.populateBoundaryLinesFromPolygon = populateBoundaryLinesFromPolygon;
        window.resetBoundaryLines = resetBoundaryLines;
        window.formatAzimuthToQuadrant = formatAzimuthToQuadrant;
        
        // Add new boundary line input
        window.addBoundaryLine = function addBoundaryLine() {
            boundaryCounter++;
            const container = document.getElementById('boundary-lines-container');
            
            const boundaryHTML = `
                <div class="boundary-line-item" id="boundary-item-${boundaryCounter}" 
                     style="background: white; padding: 15px; border-radius: 6px; margin-bottom: 10px; border-left: 4px solid #2196f3; position: relative;">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                        <div style="background: #2196f3; color: white; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 14px;">
                            ${boundaryCounter}
                        </div>
                        <strong style="font-size: 14px; color: #333;">Boundary Line ${boundaryCounter}</strong>
                        <button type="button" class="btn btn-sm btn-danger" onclick="removeBoundaryLine(${boundaryCounter})" 
                                style="margin-left: auto; padding: 4px 8px;">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div>
                            <label style="font-size: 12px; color: #666; display: block; margin-bottom: 4px;">Bearing (e.g., N 45° E)</label>
                            <input type="text" id="bearing-${boundaryCounter}" class="form-control form-control-sm" 
                                   placeholder="N 45° E" onchange="updateSurveyGuides()" oninput="updateSurveyGuides()">
                        </div>
                        <div>
                            <label style="font-size: 12px; color: #666; display: block; margin-bottom: 4px;">Distance (meters)</label>
                            <input type="number" id="distance-${boundaryCounter}" class="form-control form-control-sm" 
                                   placeholder="50.00" step="0.01" min="0" onchange="updateSurveyGuides()" oninput="updateSurveyGuides()">
                        </div>
                    </div>
                    
                    <div style="margin-top: 8px; padding: 8px; background: #f5f5f5; border-radius: 4px; font-size: 11px; color: #666;">
                        <i class="fas fa-info-circle"></i> <strong>Guide:</strong> 
                        Enter bearing (N/S degrees E/W) and distance. The system will draw guide lines automatically.
                    </div>
                </div>
            `;
            
            container.insertAdjacentHTML('beforeend', boundaryHTML);
            
            // Auto-focus on the new bearing input
            setTimeout(() => {
                document.getElementById(`bearing-${boundaryCounter}`)?.focus();
            }, 100);
        }
        
        // Remove boundary line
        window.removeBoundaryLine = function(lineNumber) {
            const item = document.getElementById(`boundary-item-${lineNumber}`);
            if (item) {
                item.remove();
                updateSurveyGuides();
            }
        };
        
        // Parse bearing text to degrees
        function parseBearingToDegrees(bearingText) {
            if (!bearingText) return null;
            
            const text = bearingText.toUpperCase().trim();
            let bearing = 0;
            
            // Parse various bearing formats
            if (text.includes('N') && text.includes('E')) {
                const match = text.match(/N\s*(\d+(?:\.\d+)?)\s*°?\s*E/);
                bearing = match ? parseFloat(match[1]) : 90;
            } else if (text.includes('S') && text.includes('E')) {
                const match = text.match(/S\s*(\d+(?:\.\d+)?)\s*°?\s*E/);
                bearing = match ? 180 - parseFloat(match[1]) : 180;
            } else if (text.includes('S') && text.includes('W')) {
                const match = text.match(/S\s*(\d+(?:\.\d+)?)\s*°?\s*W/);
                bearing = match ? 180 + parseFloat(match[1]) : 270;
            } else if (text.includes('N') && text.includes('W')) {
                const match = text.match(/N\s*(\d+(?:\.\d+)?)\s*°?\s*W/);
                bearing = match ? 360 - parseFloat(match[1]) : 0;
            } else if (text.includes('N') && !text.includes('E') && !text.includes('W')) {
                bearing = 0;
            } else if (text.includes('E') && !text.includes('N') && !text.includes('S')) {
                bearing = 90;
            } else if (text.includes('S') && !text.includes('E') && !text.includes('W')) {
                bearing = 180;
            } else if (text.includes('W') && !text.includes('N') && !text.includes('S')) {
                bearing = 270;
            }
            
            return bearing;
        }
        
        // Calculate next point from bearing and distance
        function calculateNextPoint(currentLat, currentLng, bearing, distanceMeters) {
            const metersPerDegree = 111320; // Approximate at equator
            const distanceInDegrees = distanceMeters / metersPerDegree;
            const bearingInRadians = (bearing * Math.PI) / 180;
            
            const deltaLat = distanceInDegrees * Math.cos(bearingInRadians);
            const deltaLng = distanceInDegrees * Math.sin(bearingInRadians) / Math.cos(currentLat * Math.PI / 180);
            
            return {
                lat: currentLat + deltaLat,
                lng: currentLng + deltaLng
            };
        }
        
        // Update survey guides in real-time
        window.updateSurveyGuides = function() {
            // Clear existing guides
            clearSurveyGuides();
            
            // Get reference point
            const refPoint = document.getElementById('reference-point')?.value;
            if (!refPoint) {
                console.log('No reference point set');
                return;
            }
            
            const coords = refPoint.split(/[,\s]+/).map(c => parseFloat(c.trim()));
            if (coords.length !== 2 || isNaN(coords[0]) || isNaN(coords[1])) {
                return;
            }
            
            let currentLat = coords[0];
            let currentLng = coords[1];
            const points = [[currentLat, currentLng]];
            
            // Show starting point marker
            if (!window.surveyStartMarker) {
                window.surveyStartMarker = L.marker([currentLat, currentLng], {
                    icon: L.divIcon({
                        className: 'survey-start-marker',
                        html: `<div style="background: #4caf50; color: white; width: 40px; height: 40px; border-radius: 50%; 
                                     display: flex; align-items: center; justify-content: center; font-weight: bold; 
                                     border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3);">
                                  START
                               </div>`,
                        iconSize: [40, 40],
                        iconAnchor: [20, 20]
                    })
                }).addTo(map);
                
                window.surveyStartMarker.bindPopup(`
                    <div style="font-family: Arial, sans-serif;">
                        <h6 style="margin: 0 0 8px 0; color: #2c3e50;">Survey Starting Point</h6>
                        <p style="margin: 3px 0;"><strong>Coordinates:</strong> ${currentLat.toFixed(6)}, ${currentLng.toFixed(6)}</p>
                        <p style="margin: 3px 0; color: #4caf50;"><i class="fas fa-info-circle"></i> Begin your survey here</p>
                    </div>
                `);
            }
            
            // Process each boundary line
            const boundaryItems = document.querySelectorAll('.boundary-line-item');
            boundaryItems.forEach((item, index) => {
                const itemId = item.id.split('-')[2];
                const bearingInput = document.getElementById(`bearing-${itemId}`);
                const distanceInput = document.getElementById(`distance-${itemId}`);
                
                if (!bearingInput || !distanceInput) return;
                
                const bearingText = bearingInput.value;
                const distance = parseFloat(distanceInput.value);
                
                if (!bearingText || !distance || distance <= 0) return;
                
                const bearing = parseBearingToDegrees(bearingText);
                if (bearing === null) return;
                
                const nextPoint = calculateNextPoint(currentLat, currentLng, bearing, distance);
                points.push([nextPoint.lat, nextPoint.lng]);
                
                // Blue guide lines removed - only red polygon will be shown when drawn on map
                
                // Add direction label
                const midLat = (currentLat + nextPoint.lat) / 2;
                const midLng = (currentLng + nextPoint.lng) / 2;
                
                const label = L.marker([midLat, midLng], {
                    icon: L.divIcon({
                        className: 'survey-label',
                        html: `<div style="background: rgba(33, 150, 243, 0.9); color: white; padding: 4px 8px; 
                                     border-radius: 4px; font-size: 11px; white-space: nowrap; font-weight: bold;">
                                  ➜ ${bearingText} - ${distance.toFixed(1)}m
                               </div>`,
                        iconSize: [0, 0]
                    })
                }).addTo(map);
                
                window.surveyMarkers.push(label);
                
                // Update for next iteration
                currentLat = nextPoint.lat;
                currentLng = nextPoint.lng;
            });
            
            // Calculate and display area if we have enough points
            if (points.length >= 3) {
                calculateSurveyArea(points);
                
                // Draw preview polygon
                if (window.surveyPolygon) {
                    map.removeLayer(window.surveyPolygon);
                }
                
                window.surveyPolygon = L.polygon(points, {
                    color: '#ff9800',
                    weight: 2,
                    fillColor: '#ff9800',
                    fillOpacity: 0.2,
                    dashArray: '5, 5'
                }).addTo(map);
                
                // Fit map to show all points
                const bounds = L.latLngBounds(points);
                map.fitBounds(bounds, { padding: [50, 50] });
                
                // Check if polygon is closed (last point near start point)
                const startPoint = points[0];
                const lastPoint = points[points.length - 1];
                const distance = calculateDistance(startPoint[0], startPoint[1], lastPoint[0], lastPoint[1]);
                
                // If distance is less than 5 meters, consider it closed
                if (distance < 5) {
                    lockSurveyPolygon(points);
                }
            }
        };
        
        // Calculate distance between two points (in meters)
        function calculateDistance(lat1, lng1, lat2, lng2) {
            const R = 6371000; // Earth's radius in meters
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLng = (lng2 - lng1) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                      Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                      Math.sin(dLng/2) * Math.sin(dLng/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c;
        }
        
        // Lock survey polygon when closed
        function lockSurveyPolygon(points) {
            console.log('🔒 Polygon closed - Locking shape');
            
            // Remove all draggable markers
            window.surveyMarkers.forEach(marker => {
                if (marker && map.hasLayer(marker)) {
                    map.removeLayer(marker);
                }
            });
            window.surveyMarkers = [];
            
            // Remove guide lines
            window.surveyGuideLines.forEach(line => {
                if (line && map.hasLayer(line)) {
                    map.removeLayer(line);
                }
            });
            window.surveyGuideLines = [];
            
            // Replace preview polygon with final locked polygon
            if (window.surveyPolygon) {
                map.removeLayer(window.surveyPolygon);
            }
            
            // Create final locked polygon
            window.surveyPolygon = L.polygon(points, {
                color: '#ff0000', // Red color (same as land_registration.php)
                weight: 3,
                fillColor: '#ff0000',
                fillOpacity: 0.3,
                interactive: true
            }).addTo(map);
            
            // Add completion marker at polygon center
            const bounds = L.latLngBounds(points);
            const center = bounds.getCenter();
            
            const lockMarker = L.marker([center.lat, center.lng], {
                icon: L.divIcon({
                    className: 'survey-lock-marker',
                    html: `<div style="background: #ff0000; color: white; padding: 8px 12px; border-radius: 20px; 
                                 font-weight: bold; border: 2px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3); 
                                 white-space: nowrap;">
                              <i class="fas fa-lock"></i> SHAPE LOCKED
                           </div>`,
                    iconSize: [0, 0]
                })
            }).addTo(map);
            
            window.surveyMarkers.push(lockMarker);
            
            // Disable all boundary input fields
            const boundaryInputs = document.querySelectorAll('.boundary-line-item input');
            boundaryInputs.forEach(input => {
                input.disabled = true;
                input.style.background = '#f0f0f0';
            });
            
            // Disable Add and Clear buttons
            document.getElementById('add-boundary-line-btn').disabled = true;
            document.getElementById('clear-survey-boundaries-btn').disabled = true;
            
            // Save final coordinates
            saveFinalSurveyCoordinates(points);
            
            // Show success notification
            showNotification('✅ Polygon closed and locked! Shape is finalized and ready for submission.', 'success');
            
            // Add unlock button to toolbar
            addUnlockButton();
        }
        
        // Save final survey coordinates
        function saveFinalSurveyCoordinates(points) {
            // Save to drawn polygon coordinates field
            const coordinates = points.map(p => [p[0], p[1]]);
            document.getElementById('drawn-polygon-coordinates').value = JSON.stringify(coordinates);
            
            // Also save survey data
            saveSurveyData();
            
            console.log('✅ Survey coordinates saved:', coordinates);
        }
        
        // Add unlock button to allow editing if needed
        function addUnlockButton() {
            // Check if button already exists
            if (document.getElementById('unlock-survey-btn')) return;
            
            const buttonContainer = document.querySelector('#start-guided-survey-btn').parentElement;
            const unlockButton = document.createElement('button');
            unlockButton.type = 'button';
            unlockButton.id = 'unlock-survey-btn';
            unlockButton.className = 'btn btn-info';
            unlockButton.style.cssText = 'border-radius: 6px; padding: 8px 16px;';
            unlockButton.innerHTML = '<i class="fas fa-unlock"></i> Unlock to Edit';
            
            unlockButton.addEventListener('click', function() {
                unlockSurveyPolygon();
            });
            
            buttonContainer.appendChild(unlockButton);
        }
        
        // Unlock survey polygon for editing
        function unlockSurveyPolygon() {
            console.log('🔓 Unlocking polygon for editing');
            
            // Re-enable all boundary input fields
            const boundaryInputs = document.querySelectorAll('.boundary-line-item input');
            boundaryInputs.forEach(input => {
                input.disabled = false;
                input.style.background = 'white';
            });
            
            // Re-enable buttons
            document.getElementById('add-boundary-line-btn').disabled = false;
            document.getElementById('clear-survey-boundaries-btn').disabled = false;
            
            // Remove unlock button
            const unlockBtn = document.getElementById('unlock-survey-btn');
            if (unlockBtn) unlockBtn.remove();
            
            // Refresh guides to show editable state
            updateSurveyGuides();
            
            showNotification('🔓 Polygon unlocked - You can now edit the boundaries', 'info');
        }
        
        // Calculate area and compare with target
        function calculateSurveyArea(points) {
            if (points.length < 3) return;
            
            // Use Turf.js for accurate area calculation
            const polygon = turf.polygon([points.map(p => [p[1], p[0]])]);
            const area = turf.area(polygon);
            
            // Get target area
            const targetArea = parseFloat(document.getElementById('area_input')?.value) || 0;
            
            // Update display
            document.getElementById('target-survey-area').textContent = targetArea.toFixed(2);
            document.getElementById('current-survey-area').textContent = area.toFixed(2);
            
            const difference = Math.abs(area - targetArea);
            const percentDiff = targetArea > 0 ? (difference / targetArea * 100) : 0;
            
            document.getElementById('survey-area-difference').textContent = percentDiff.toFixed(1) + '%';
            
            const statusDiv = document.getElementById('survey-area-status');
            const feedbackDiv = document.getElementById('survey-area-feedback');
            feedbackDiv.style.display = 'block';
            
            if (percentDiff <= 2) {
                statusDiv.style.background = '#4caf50';
                statusDiv.style.color = 'white';
                statusDiv.innerHTML = '<i class="fas fa-check-circle"></i> Excellent! Area matches target (within 2%)';
            } else if (percentDiff <= 5) {
                statusDiv.style.background = '#8bc34a';
                statusDiv.style.color = 'white';
                statusDiv.innerHTML = '<i class="fas fa-check"></i> Good match! Area within acceptable range (5%)';
            } else if (percentDiff <= 10) {
                statusDiv.style.background = '#ff9800';
                statusDiv.style.color = 'white';
                statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Close - Consider adjusting boundaries';
            } else {
                statusDiv.style.background = '#f44336';
                statusDiv.style.color = 'white';
                statusDiv.innerHTML = '<i class="fas fa-times-circle"></i> Area differs significantly - Please verify measurements';
            }
        }
        
        // Clear all survey guides
        function clearSurveyGuides() {
            // Remove markers
            window.surveyMarkers.forEach(marker => map.removeLayer(marker));
            window.surveyMarkers = [];
            
            // Remove guide lines
            window.surveyGuideLines.forEach(line => map.removeLayer(line));
            window.surveyGuideLines = [];
            
            // Remove polygon
            if (window.surveyPolygon) {
                map.removeLayer(window.surveyPolygon);
                window.surveyPolygon = null;
            }
            
            // Remove start marker
            if (window.surveyStartMarker) {
                map.removeLayer(window.surveyStartMarker);
                window.surveyStartMarker = null;
            }
        }
        
        // Track active button
        let activeButtonId = null;
        
        // Function to disable all buttons except the active one
        function disableAllButtonsExcept(activeId) {
            const buttons = [
                'start-guided-survey-btn',
                'add-boundary-line-btn',
                'preview-survey-shape-btn',
                'clear-survey-boundaries-btn'
            ];
            
            buttons.forEach(btnId => {
                const btn = document.getElementById(btnId);
                if (btn) {
                    if (btnId === activeId) {
                        btn.disabled = false;
                        btn.style.opacity = '1';
                        btn.style.cursor = 'pointer';
                    } else {
                        btn.disabled = true;
                        btn.style.opacity = '0.5';
                        btn.style.cursor = 'not-allowed';
                    }
                }
            });
        }
        
        // Function to enable all buttons
        function enableAllButtons() {
            const buttons = [
                'start-guided-survey-btn',
                'add-boundary-line-btn',
                'preview-survey-shape-btn',
                'clear-survey-boundaries-btn'
            ];
            
            buttons.forEach(btnId => {
                const btn = document.getElementById(btnId);
                if (btn) {
                    btn.disabled = false;
                    btn.style.opacity = '1';
                    btn.style.cursor = 'pointer';
                }
            });
            activeButtonId = null;
        }
        
        function setupMainSurveyButtons() {
            const startBtn = document.getElementById('start-guided-survey-btn');
            if (startBtn) {
                startBtn.onclick = function() {
                    // Disable all other buttons
                    activeButtonId = 'start-guided-survey-btn';
                    disableAllButtonsExcept(activeButtonId);
                    
                    // Display "scan the code" message
                    showNotification('📱 Scan the code', 'info');
                    
                    const refPoint = document.getElementById('reference-point')?.value;
                    if (!refPoint || refPoint.trim() === '') {
                        showNotification('⚠️ Please enter a Reference Point first! Click on the map or enter coordinates manually.', 'error');
                        document.getElementById('reference-point')?.focus();
                        document.getElementById('reference-point')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        enableAllButtons();
                        return;
                    }

                    initializeSurveySystem();
                    showNotification('✅ Survey system initialized! Add boundary lines and the system will guide you.', 'success');
                    
                    // Re-enable buttons after action completes
                    setTimeout(() => {
                        enableAllButtons();
                    }, 2000);
                };
            }

            const addBoundaryBtn = document.getElementById('add-boundary-line-btn');
            if (addBoundaryBtn) {
                addBoundaryBtn.onclick = function() {
                    // Disable all other buttons
                    activeButtonId = 'add-boundary-line-btn';
                    disableAllButtonsExcept(activeButtonId);
                    
                    // Display "scan the code" message
                    showNotification('📱 Scan the code', 'info');
                    
                    window.addBoundaryLine();
                    
                    // Re-enable buttons after action completes
                    setTimeout(() => {
                        enableAllButtons();
                    }, 2000);
                };
            }

            const previewBtn = document.getElementById('preview-survey-shape-btn');
            if (previewBtn) {
                previewBtn.onclick = function() {
                    // Disable all other buttons
                    activeButtonId = 'preview-survey-shape-btn';
                    disableAllButtonsExcept(activeButtonId);
                    
                    // Display "scan the code" message
                    showNotification('📱 Scan the code', 'info');
                    
                    const refPoint = document.getElementById('reference-point')?.value;
                    if (!refPoint || refPoint.trim() === '') {
                        showNotification('⚠️ Please enter a Reference Point first! (e.g., 10.5379, 122.8353)', 'error');
                        document.getElementById('reference-point')?.focus();
                        enableAllButtons();
                        return;
                    }

                    const boundaryItems = document.querySelectorAll('.boundary-line-item');
                    if (boundaryItems.length === 0) {
                        showNotification('⚠️ Please add at least one boundary line first!', 'error');
                        enableAllButtons();
                        return;
                    }

                    let hasValidBoundaries = false;
                    boundaryItems.forEach(item => {
                        const itemId = item.id.split('-')[2];
                        const bearing = document.getElementById(`bearing-${itemId}`)?.value;
                        const distance = document.getElementById(`distance-${itemId}`)?.value;
                        if (bearing && distance && parseFloat(distance) > 0) {
                            hasValidBoundaries = true;
                        }
                    });

                    if (!hasValidBoundaries) {
                        showNotification('⚠️ Please fill in Bearing and Distance for at least one boundary line!', 'error');
                        enableAllButtons();
                        return;
                    }

                    updateSurveyGuides();
                    showNotification('✅ Survey shape updated with current boundaries', 'success');
                    
                    // Re-enable buttons after action completes
                    setTimeout(() => {
                        enableAllButtons();
                    }, 2000);
                };
            }

            const clearBtn = document.getElementById('clear-survey-boundaries-btn');
            if (clearBtn) {
                clearBtn.onclick = function() {
                    // Disable all other buttons
                    activeButtonId = 'clear-survey-boundaries-btn';
                    disableAllButtonsExcept(activeButtonId);
                    
                    // Display "scan the code" message
                    showNotification('📱 Scan the code', 'info');
                    
                    if (confirm('Clear all survey boundaries? This will remove all boundary lines.')) {
                        document.getElementById('boundary-lines-container').innerHTML = '';
                        clearSurveyGuides();
                        document.getElementById('survey-area-feedback').style.display = 'none';
                        boundaryCounter = 0;
                        showNotification('All survey boundaries cleared', 'success');
                    }
                    
                    // Re-enable buttons after action completes
                    setTimeout(() => {
                        enableAllButtons();
                    }, 2000);
                };
            }

            const boundaryContainer = document.getElementById('boundary-lines-container');
            if (boundaryContainer && boundaryContainer.children.length === 0) {
                window.addBoundaryLine();
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', setupMainSurveyButtons);
        } else {
            setupMainSurveyButtons();
        }
        
        // Save survey data to hidden fields
        function saveSurveyData() {
            const boundaries = [];
            const boundaryItems = document.querySelectorAll('.boundary-line-item');
            
            boundaryItems.forEach(item => {
                const itemId = item.id.split('-')[2];
                const bearing = document.getElementById(`bearing-${itemId}`)?.value;
                const distance = document.getElementById(`distance-${itemId}`)?.value;
                
                if (bearing && distance) {
                    boundaries.push({
                        bearing: bearing,
                        distance: parseFloat(distance)
                    });
                }
            });
            
            // Save to hidden field
            document.getElementById('survey-boundaries-data').value = JSON.stringify(boundaries);
            
            // Update legacy fields (first 4 for compatibility)
            if (boundaries.length > 0) document.getElementById('boundary-north').value = `${boundaries[0].bearing}, ${boundaries[0].distance}m`;
            if (boundaries.length > 1) document.getElementById('boundary-east').value = `${boundaries[1].bearing}, ${boundaries[1].distance}m`;
            if (boundaries.length > 2) document.getElementById('boundary-south').value = `${boundaries[2].bearing}, ${boundaries[2].distance}m`;
            if (boundaries.length > 3) document.getElementById('boundary-west').value = `${boundaries[3].bearing}, ${boundaries[3].distance}m`;
        }
        
        // Auto-save on form submission
        document.querySelector('form')?.addEventListener('submit', function() {
            saveSurveyData();
        });
        
        // ==============================================
        // ADDITIONAL PROPERTY SURVEY SYSTEM
        // ==============================================
        
        // Track active button for additional properties
        let activeAdditionalButtonId = {};
        
        // Function to disable all additional property buttons except the active one
        function disableAllAdditionalButtonsExcept(propertyId, activeId) {
            const buttons = [
                `start-guided-survey-btn-${propertyId}`,
                `add-boundary-line-btn-${propertyId}`,
                `preview-survey-shape-btn-${propertyId}`,
                `clear-survey-boundaries-btn-${propertyId}`
            ];
            
            buttons.forEach(btnId => {
                const btn = document.getElementById(btnId);
                if (btn) {
                    if (btnId === activeId) {
                        btn.disabled = false;
                        btn.style.opacity = '1';
                        btn.style.cursor = 'pointer';
                    } else {
                        btn.disabled = true;
                        btn.style.opacity = '0.5';
                        btn.style.cursor = 'not-allowed';
                    }
                }
            });
        }
        
        // Function to enable all additional property buttons
        function enableAllAdditionalButtons(propertyId) {
            const buttons = [
                `start-guided-survey-btn-${propertyId}`,
                `add-boundary-line-btn-${propertyId}`,
                `preview-survey-shape-btn-${propertyId}`,
                `clear-survey-boundaries-btn-${propertyId}`
            ];
            
            buttons.forEach(btnId => {
                const btn = document.getElementById(btnId);
                if (btn) {
                    btn.disabled = false;
                    btn.style.opacity = '1';
                    btn.style.cursor = 'pointer';
                }
            });
            activeAdditionalButtonId[propertyId] = null;
        }
        
        // Initialize survey system for additional property
        window.initializeAdditionalPropertySurvey = function(propertyId) {
            console.log('🔧 Initializing survey system for additional property:', propertyId);
            
            // Global variables for this additional property
            if (!window.additionalSurveyData) {
                window.additionalSurveyData = {};
                console.log('✅ Created global additionalSurveyData object');
            }
            
            window.additionalSurveyData[propertyId] = {
                markers: [],
                guideLines: [],
                polygon: null,
                startMarker: null,
                boundaryCounter: 0
            };
            console.log('✅ Initialized data structure for property', propertyId);
            
            // Start guided survey button
            const startBtn = document.getElementById(`start-guided-survey-btn-${propertyId}`);
            console.log('🔍 Looking for start button with ID:', `start-guided-survey-btn-${propertyId}`);
            console.log('🔍 Start button found:', startBtn);
            if (startBtn) {
                startBtn.addEventListener('click', function() {
                    // Disable all other buttons
                    activeAdditionalButtonId[propertyId] = `start-guided-survey-btn-${propertyId}`;
                    disableAllAdditionalButtonsExcept(propertyId, activeAdditionalButtonId[propertyId]);
                    
                    // Display "scan the code" message
                    showNotification('📱 Scan the code', 'info');
                    
                    // Check if reference point is set
                    const refPoint = document.getElementById(`additional_reference_point_${propertyId}`)?.value;
                    if (!refPoint || refPoint.trim() === '') {
                        showNotification('⚠️ Please enter a Reference Point first for this additional property!', 'error');
                        document.getElementById(`additional_reference_point_${propertyId}`)?.focus();
                        enableAllAdditionalButtons(propertyId);
                        return;
                    }
                    initializeAdditionalSurveySystem(propertyId);
                    showNotification(`✅ Survey system initialized for Additional Property ${propertyId}!`, 'success');
                    
                    // Re-enable buttons after action completes
                    setTimeout(() => {
                        enableAllAdditionalButtons(propertyId);
                    }, 2000);
                });
                console.log('✅ Start button event listener attached');
            } else {
                console.error('❌ Start button NOT found for property', propertyId);
            }
            
            // Add boundary line button
            const addBtn = document.getElementById(`add-boundary-line-btn-${propertyId}`);
            console.log('🔍 Add button found:', addBtn);
            if (addBtn) {
                addBtn.addEventListener('click', function() {
                    // Disable all other buttons
                    activeAdditionalButtonId[propertyId] = `add-boundary-line-btn-${propertyId}`;
                    disableAllAdditionalButtonsExcept(propertyId, activeAdditionalButtonId[propertyId]);
                    
                    // Display "scan the code" message
                    showNotification('📱 Scan the code', 'info');
                    
                    console.log('➕ Add boundary line clicked for property', propertyId);
                    addAdditionalBoundaryLine(propertyId);
                    
                    // Re-enable buttons after action completes
                    setTimeout(() => {
                        enableAllAdditionalButtons(propertyId);
                    }, 2000);
                });
                console.log('✅ Add button event listener attached');
            } else {
                console.error('❌ Add button NOT found for property', propertyId);
            }
            
            // Preview shape button
            const previewBtn = document.getElementById(`preview-survey-shape-btn-${propertyId}`);
            console.log('🔍 Preview button found:', previewBtn);
            if (previewBtn) {
                previewBtn.addEventListener('click', function() {
                    // Disable all other buttons
                    activeAdditionalButtonId[propertyId] = `preview-survey-shape-btn-${propertyId}`;
                    disableAllAdditionalButtonsExcept(propertyId, activeAdditionalButtonId[propertyId]);
                    
                    // Display "scan the code" message
                    showNotification('📱 Scan the code', 'info');
                    
                    // Check if reference point is set
                    const refPoint = document.getElementById(`additional_reference_point_${propertyId}`)?.value;
                    if (!refPoint || refPoint.trim() === '') {
                        showNotification('⚠️ Please enter a Reference Point first!', 'error');
                        enableAllAdditionalButtons(propertyId);
                        return;
                    }
                    updateAdditionalSurveyGuides(propertyId);
                    showNotification(`✅ Survey shape updated for Additional Property ${propertyId}`, 'success');
                    
                    // Re-enable buttons after action completes
                    setTimeout(() => {
                        enableAllAdditionalButtons(propertyId);
                    }, 2000);
                });
                console.log('✅ Preview button event listener attached');
            } else {
                console.error('❌ Preview button NOT found for property', propertyId);
            }
            
            // Clear survey boundaries button
            const clearBtn = document.getElementById(`clear-survey-boundaries-btn-${propertyId}`);
            console.log('🔍 Clear button found:', clearBtn);
            if (clearBtn) {
                clearBtn.addEventListener('click', function() {
                    // Disable all other buttons
                    activeAdditionalButtonId[propertyId] = `clear-survey-boundaries-btn-${propertyId}`;
                    disableAllAdditionalButtonsExcept(propertyId, activeAdditionalButtonId[propertyId]);
                    
                    // Display "scan the code" message
                    showNotification('📱 Scan the code', 'info');
                    
                    if (confirm('Clear all survey boundaries for this additional property?')) {
                        clearAdditionalSurveyBoundaries(propertyId);
                    }
                    
                    // Re-enable buttons after action completes
                    setTimeout(() => {
                        enableAllAdditionalButtons(propertyId);
                    }, 2000);
                });
                console.log('✅ Clear button event listener attached');
            } else {
                console.error('❌ Clear button NOT found for property', propertyId);
            }
            
            console.log('✅ Survey system initialization COMPLETE for Additional Property', propertyId);
            console.log('📊 All buttons checked:', {
                start: !!startBtn,
                add: !!addBtn,
                preview: !!previewBtn,
                clear: !!clearBtn
            });
            
            // Visual confirmation that initialization completed
            showNotification(`✅ Survey system ready for Additional Property ${propertyId}!`, 'info');
        };
        
        // Initialize with first boundary line for additional property
        window.initializeAdditionalSurveySystem = function(propertyId) {
            window.additionalSurveyData[propertyId].boundaryCounter = 0;
            addAdditionalBoundaryLine(propertyId);
        };
        
        // Add new boundary line for additional property
        window.addAdditionalBoundaryLine = function(propertyId) {
            console.log('➕ Adding boundary line for additional property:', propertyId);
            const data = window.additionalSurveyData[propertyId];
            data.boundaryCounter++;
            const boundaryNum = data.boundaryCounter;
            const container = document.getElementById(`boundary-lines-container-${propertyId}`);
            
            console.log('🔍 Container ID:', `boundary-lines-container-${propertyId}`);
            console.log('🔍 Container found:', container);
            
            if (!container) {
                console.error('❌ Container not found for property:', propertyId);
                return;
            }
            
            console.log('✅ Adding boundary line #', boundaryNum);
            
            const boundaryHTML = `
                <div class="boundary-line-item" id="boundary-item-${propertyId}-${boundaryNum}" 
                     style="background: white; padding: 15px; border-radius: 6px; margin-bottom: 10px; border-left: 4px solid #2196f3; position: relative;">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                        <div style="background: #2196f3; color: white; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 14px;">
                            ${boundaryNum}
                        </div>
                        <strong style="font-size: 14px; color: #333;">Boundary Line ${boundaryNum}</strong>
                        <button type="button" class="btn btn-sm btn-danger" onclick="removeAdditionalBoundaryLine(${propertyId}, ${boundaryNum})" 
                                style="margin-left: auto; padding: 4px 8px;">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div>
                            <label style="font-size: 12px; color: #666; display: block; margin-bottom: 4px;">Bearing (e.g., N 45° E)</label>
                            <input type="text" id="bearing-${propertyId}-${boundaryNum}" class="form-control form-control-sm" 
                                   placeholder="N 45° E" onchange="updateAdditionalSurveyGuides(${propertyId})" oninput="updateAdditionalSurveyGuides(${propertyId})">
                        </div>
                        <div>
                            <label style="font-size: 12px; color: #666; display: block; margin-bottom: 4px;">Distance (meters)</label>
                            <input type="number" id="distance-${propertyId}-${boundaryNum}" class="form-control form-control-sm" 
                                   placeholder="50.00" step="0.01" min="0" onchange="updateAdditionalSurveyGuides(${propertyId})" oninput="updateAdditionalSurveyGuides(${propertyId})">
                        </div>
                    </div>
                    
                    <div style="margin-top: 8px; padding: 8px; background: #f5f5f5; border-radius: 4px; font-size: 11px; color: #666;">
                        <i class="fas fa-info-circle"></i> <strong>Guide:</strong> 
                        Enter bearing (N/S degrees E/W) and distance. The system will draw guide lines on the map.
                    </div>
                </div>
            `;
            
            container.insertAdjacentHTML('beforeend', boundaryHTML);
            console.log('✅ Boundary line HTML added to container');
            
            // Auto-focus on the new bearing input
            setTimeout(() => {
                const bearingInput = document.getElementById(`bearing-${propertyId}-${boundaryNum}`);
                if (bearingInput) {
                    bearingInput.focus();
                    console.log('✅ Focused on bearing input for line', boundaryNum);
                } else {
                    console.error('❌ Could not focus on bearing input');
                }
            }, 100);
            
            console.log('✅ Boundary Line', boundaryNum, 'added successfully for Additional Property', propertyId);
        };
        
        // Remove boundary line for additional property
        window.removeAdditionalBoundaryLine = function(propertyId, lineNumber) {
            const item = document.getElementById(`boundary-item-${propertyId}-${lineNumber}`);
            if (item) {
                item.remove();
                updateAdditionalSurveyGuides(propertyId);
            }
        };
        
        // Update survey guides for additional property
        window.updateAdditionalSurveyGuides = function(propertyId) {
            console.log('🗺️ Updating survey guides for additional property:', propertyId);
            
            // Check if map exists
            if (typeof map === 'undefined' || !map) {
                console.error('❌ Map is not initialized! Cannot draw survey guides.');
                showNotification('⚠️ Map is not ready. Please wait for the map to load or scroll down to the map section.', 'error');
                return;
            }
            console.log('✅ Map is available');
            
            // Clear existing guides for this property
            clearAdditionalSurveyGuides(propertyId);
            
            // Get reference point
            const refPoint = document.getElementById(`additional_reference_point_${propertyId}`)?.value;
            if (!refPoint) {
                console.log('⚠️ No reference point set for additional property', propertyId);
                return;
            }
            console.log('✅ Reference point:', refPoint);
            
            const coords = refPoint.split(/[,\s]+/).map(c => parseFloat(c.trim()));
            if (coords.length !== 2 || isNaN(coords[0]) || isNaN(coords[1])) {
                return;
            }
            
            let currentLat = coords[0];
            let currentLng = coords[1];
            const points = [[currentLat, currentLng]];
            const data = window.additionalSurveyData[propertyId];
            
            // Show starting point marker (purple for additional property)
            data.startMarker = L.marker([currentLat, currentLng], {
                icon: L.divIcon({
                    className: 'survey-start-marker',
                    html: `<div style="background: #2196f3; color: white; width: 40px; height: 40px; border-radius: 50%; 
                                 display: flex; align-items: center; justify-content: center; font-weight: bold; 
                                 border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3); font-size: 11px;">
                              START
                           </div>`,
                    iconSize: [40, 40],
                    iconAnchor: [20, 20]
                })
            }).addTo(map);
            
            data.startMarker.bindPopup(`
                <div style="font-family: Arial, sans-serif;">
                    <h6 style="margin: 0 0 8px 0; color: #2c3e50;">Additional Property ${propertyId} - Start Point</h6>
                    <p style="margin: 3px 0;"><strong>Coordinates:</strong> ${currentLat.toFixed(6)}, ${currentLng.toFixed(6)}</p>
                    <p style="margin: 3px 0; color: #2196f3;"><i class="fas fa-info-circle"></i> Begin your survey here</p>
                </div>
            `);
            
            // Process each boundary line
            const boundaryItems = document.querySelectorAll(`[id^="boundary-item-${propertyId}-"]`);
            boundaryItems.forEach((item, index) => {
                const itemId = item.id.split('-').slice(2).join('-');
                const bearingInput = document.getElementById(`bearing-${itemId}`);
                const distanceInput = document.getElementById(`distance-${itemId}`);
                
                if (!bearingInput || !distanceInput) return;
                
                const bearingText = bearingInput.value;
                const distance = parseFloat(distanceInput.value);
                
                if (!bearingText || !distance || distance <= 0) return;
                
                const bearing = parseBearingToDegrees(bearingText);
                if (bearing === null) return;
                
                const nextPoint = calculateNextPoint(currentLat, currentLng, bearing, distance);
                points.push([nextPoint.lat, nextPoint.lng]);
                
                // Draw guide line (dashed, blue)
                const guideLine = L.polyline([[currentLat, currentLng], [nextPoint.lat, nextPoint.lng]], {
                    color: '#2196f3',
                    weight: 3,
                    dashArray: '10, 10',
                    opacity: 0.8
                }).addTo(map);
                
                data.guideLines.push(guideLine);
                
                // Add arrow marker at end (blue)
                const arrow = L.marker([nextPoint.lat, nextPoint.lng], {
                    icon: L.divIcon({
                        className: 'survey-point-marker',
                        html: `<div style="background: #2196f3; color: white; width: 32px; height: 32px; border-radius: 50%; 
                                     display: flex; align-items: center; justify-content: center; font-weight: bold; 
                                     border: 2px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); font-size: 14px;">
                                  ${index + 1}
                               </div>`,
                        iconSize: [32, 32],
                        iconAnchor: [16, 16]
                    })
                }).addTo(map);
                
                arrow.bindPopup(`
                    <div style="font-family: Arial, sans-serif;">
                        <h6 style="margin: 0 0 8px 0; color: #2c3e50;">Additional Property ${propertyId} - Point ${index + 1}</h6>
                        <p style="margin: 3px 0;"><strong>Bearing:</strong> ${bearingText}</p>
                        <p style="margin: 3px 0;"><strong>Distance:</strong> ${distance.toFixed(2)} m</p>
                        <p style="margin: 3px 0;"><strong>Coordinates:</strong> ${nextPoint.lat.toFixed(6)}, ${nextPoint.lng.toFixed(6)}</p>
                    </div>
                `);
                
                data.markers.push(arrow);
                
                // Add direction label
                const midLat = (currentLat + nextPoint.lat) / 2;
                const midLng = (currentLng + nextPoint.lng) / 2;
                
                const label = L.marker([midLat, midLng], {
                    icon: L.divIcon({
                        className: 'survey-label',
                        html: `<div style="background: rgba(33, 150, 243, 0.9); color: white; padding: 4px 8px; 
                                     border-radius: 4px; font-size: 11px; white-space: nowrap; font-weight: bold;">
                                  ➜ ${bearingText} - ${distance.toFixed(1)}m
                               </div>`,
                        iconSize: [0, 0]
                    })
                }).addTo(map);
                
                data.markers.push(label);
                
                // Update for next iteration
                currentLat = nextPoint.lat;
                currentLng = nextPoint.lng;
            });
            
            // Calculate and display area if we have enough points
            if (points.length >= 3) {
                calculateAdditionalSurveyArea(propertyId, points);
                
                // Draw preview polygon (purple)
                if (data.polygon) {
                    map.removeLayer(data.polygon);
                }
                
                data.polygon = L.polygon(points, {
                    color: '#2196f3',
                    weight: 2,
                    fillColor: '#2196f3',
                    fillOpacity: 0.2,
                    dashArray: '5, 5'
                }).addTo(map);
                
                // Fit map to show all points
                const bounds = L.latLngBounds(points);
                map.fitBounds(bounds, { padding: [50, 50] });
                
                // Check if polygon is closed
                const startPoint = points[0];
                const lastPoint = points[points.length - 1];
                const distance = calculateDistance(startPoint[0], startPoint[1], lastPoint[0], lastPoint[1]);
                
                // If distance is less than 5 meters, consider it closed and lock
                if (distance < 5) {
                    lockAdditionalSurveyPolygon(propertyId, points);
                }
            }
        };
        
        // Calculate area for additional property
        window.calculateAdditionalSurveyArea = function(propertyId, points) {
            if (points.length < 3) return;
            
            // Use Turf.js for accurate area calculation
            const polygon = turf.polygon([points.map(p => [p[1], p[0]])]);
            const area = turf.area(polygon);
            
            // Get target area
            const targetArea = parseFloat(document.getElementById(`additional_area_${propertyId}`)?.value) || 0;
            
            // Update display
            document.getElementById(`target-survey-area-${propertyId}`).textContent = targetArea.toFixed(2);
            document.getElementById(`current-survey-area-${propertyId}`).textContent = area.toFixed(2);
            
            const difference = Math.abs(area - targetArea);
            const percentDiff = targetArea > 0 ? (difference / targetArea * 100) : 0;
            
            document.getElementById(`survey-area-difference-${propertyId}`).textContent = percentDiff.toFixed(1) + '%';
            
            const statusDiv = document.getElementById(`survey-area-status-${propertyId}`);
            const feedbackDiv = document.getElementById(`survey-area-feedback-${propertyId}`);
            feedbackDiv.style.display = 'block';
            
            if (percentDiff <= 2) {
                statusDiv.style.background = '#4caf50';
                statusDiv.style.color = 'white';
                statusDiv.innerHTML = '<i class="fas fa-check-circle"></i> Excellent! Area matches target (within 2%)';
            } else if (percentDiff <= 5) {
                statusDiv.style.background = '#8bc34a';
                statusDiv.style.color = 'white';
                statusDiv.innerHTML = '<i class="fas fa-check"></i> Good match! Area within acceptable range (5%)';
            } else if (percentDiff <= 10) {
                statusDiv.style.background = '#ff9800';
                statusDiv.style.color = 'white';
                statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Close - Consider adjusting boundaries';
            } else {
                statusDiv.style.background = '#f44336';
                statusDiv.style.color = 'white';
                statusDiv.innerHTML = '<i class="fas fa-times-circle"></i> Area differs significantly - Please verify measurements';
            }
        };
        
        // Lock additional property survey polygon
        window.lockAdditionalSurveyPolygon = function(propertyId, points) {
            console.log(`🔒 Polygon closed - Locking shape for additional property ${propertyId}`);
            
            const data = window.additionalSurveyData[propertyId];
            
            // Remove all markers and guide lines
            data.markers.forEach(marker => {
                if (marker && map.hasLayer(marker)) {
                    map.removeLayer(marker);
                }
            });
            data.markers = [];
            
            data.guideLines.forEach(line => {
                if (line && map.hasLayer(line)) {
                    map.removeLayer(line);
                }
            });
            data.guideLines = [];
            
            // Replace polygon with locked version
            if (data.polygon) {
                map.removeLayer(data.polygon);
            }
            
            data.polygon = L.polygon(points, {
                color: '#2196f3',
                weight: 3,
                fillColor: '#2196f3',
                fillOpacity: 0.3,
                interactive: true
            }).addTo(map);
            
            // Add lock marker
            const bounds = L.latLngBounds(points);
            const center = bounds.getCenter();
            
            const lockMarker = L.marker([center.lat, center.lng], {
                icon: L.divIcon({
                    className: 'survey-lock-marker',
                    html: `<div style="background: #2196f3; color: white; padding: 8px 12px; border-radius: 20px; 
                                 font-weight: bold; border: 2px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3); 
                                 white-space: nowrap; font-size: 11px;">
                              <i class="fas fa-lock"></i> LOCKED
                           </div>`,
                    iconSize: [0, 0]
                })
            }).addTo(map);
            
            data.markers.push(lockMarker);
            
            // Disable inputs
            const boundaryInputs = document.querySelectorAll(`[id^="boundary-item-${propertyId}-"] input`);
            boundaryInputs.forEach(input => {
                input.disabled = true;
                input.style.background = '#f0f0f0';
            });
            
            // Disable buttons
            document.getElementById(`add-boundary-line-btn-${propertyId}`).disabled = true;
            document.getElementById(`clear-survey-boundaries-btn-${propertyId}`).disabled = true;
            
            // Save coordinates
            saveAdditionalFinalSurveyCoordinates(propertyId, points);
            
            showNotification(`✅ Additional Property ${propertyId} polygon locked and ready!`, 'success');
        };
        
        // Save final coordinates for additional property
        window.saveAdditionalFinalSurveyCoordinates = function(propertyId, points) {
            const coordinates = points.map(p => [p[0], p[1]]);
            const coordField = document.getElementById(`drawn-polygon-coordinates-${propertyId}`);
            if (coordField) {
                coordField.value = JSON.stringify(coordinates);
            }
            saveAdditionalSurveyData(propertyId);
            console.log(`✅ Additional property ${propertyId} coordinates saved:`, coordinates);
        };
        
        // Save additional property survey data
        window.saveAdditionalSurveyData = function(propertyId) {
            const boundaries = [];
            const boundaryItems = document.querySelectorAll(`[id^="boundary-item-${propertyId}-"]`);
            
            boundaryItems.forEach(item => {
                const itemId = item.id.split('-').slice(2).join('-');
                const bearing = document.getElementById(`bearing-${itemId}`)?.value;
                const distance = document.getElementById(`distance-${itemId}`)?.value;
                
                if (bearing && distance) {
                    boundaries.push({
                        bearing: bearing,
                        distance: parseFloat(distance)
                    });
                }
            });
            
            const dataField = document.getElementById(`survey-boundaries-data-${propertyId}`);
            if (dataField) {
                dataField.value = JSON.stringify(boundaries);
            }
        };
        
        // Clear additional property survey guides
        window.clearAdditionalSurveyGuides = function(propertyId) {
            const data = window.additionalSurveyData[propertyId];
            if (!data) return;
            
            // Remove markers
            data.markers.forEach(marker => {
                if (marker && map.hasLayer(marker)) {
                    map.removeLayer(marker);
                }
            });
            data.markers = [];
            
            // Remove guide lines
            data.guideLines.forEach(line => {
                if (line && map.hasLayer(line)) {
                    map.removeLayer(line);
                }
            });
            data.guideLines = [];
            
            // Remove polygon
            if (data.polygon) {
                map.removeLayer(data.polygon);
                data.polygon = null;
            }
            
            // Remove start marker
            if (data.startMarker) {
                map.removeLayer(data.startMarker);
                data.startMarker = null;
            }
        };
        
        // Clear additional property survey boundaries
        window.clearAdditionalSurveyBoundaries = function(propertyId) {
            const container = document.getElementById(`boundary-lines-container-${propertyId}`);
            if (container) {
                container.innerHTML = '';
            }
            clearAdditionalSurveyGuides(propertyId);
            const feedbackDiv = document.getElementById(`survey-area-feedback-${propertyId}`);
            if (feedbackDiv) {
                feedbackDiv.style.display = 'none';
            }
            window.additionalSurveyData[propertyId].boundaryCounter = 0;
            showNotification(`All survey boundaries cleared for Additional Property ${propertyId}`, 'success');
        };
        
        // Initialize advanced mapping when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM Content Loaded - Initializing advanced mapping...');
            
            // Initialize advanced mapping system
            initializeAdvancedMapping();
            
            // Setup drag and drop for property images
            setupDragAndDrop();
            
            // Setup button event listeners
            const clearButton = document.getElementById('clear-interactive-coordinates');
            const copyButton = document.getElementById('copy-coordinates-to-form');
            
            if (clearButton) {
                clearButton.addEventListener('click', function() {
                    if (marker) {
                        map.removeLayer(marker);
                        marker = null;
                    }
                    selectedCoordinates = null;
                    document.getElementById('interactive-latitude-hidden').value = '';
                    document.getElementById('interactive-longitude-hidden').value = '';
                    showNotification('Coordinates cleared', 'info');
                });
            }
            
            if (copyButton) {
                copyButton.addEventListener('click', function() {
                    if (selectedCoordinates) {
                        const referencePointInput = document.getElementById('reference-point');
                        if (referencePointInput) {
                            referencePointInput.value = `${selectedCoordinates.lat}, ${selectedCoordinates.lng}`;
                            showNotification('Coordinates copied to reference point', 'success');
                        }
                    } else {
                        showNotification('No coordinates selected', 'warning');
                    }
                });
            }
        });
        
        // Setup drag and drop functionality
        function setupDragAndDrop() {
            const uploadArea = document.getElementById('property-upload-area');
            const fileInput = document.getElementById('property-images');
            
            if (uploadArea && fileInput) {
                // Prevent default drag behaviors
                ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                    uploadArea.addEventListener(eventName, preventDefaults, false);
                    document.body.addEventListener(eventName, preventDefaults, false);
                });
                
                // Highlight drop area when item is dragged over it
                ['dragenter', 'dragover'].forEach(eventName => {
                    uploadArea.addEventListener(eventName, highlight, false);
                });
                
                ['dragleave', 'drop'].forEach(eventName => {
                    uploadArea.addEventListener(eventName, unhighlight, false);
                });
                
                // Handle dropped files
                uploadArea.addEventListener('drop', handleDrop, false);
            }
        }
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        function highlight(e) {
            const uploadArea = document.getElementById('property-upload-area');
            if (uploadArea) {
                uploadArea.style.borderColor = '#0056b3';
                uploadArea.style.backgroundColor = '#e3f2fd';
            }
        }
        
        function unhighlight(e) {
            const uploadArea = document.getElementById('property-upload-area');
            if (uploadArea) {
                uploadArea.style.borderColor = '#007bff';
                uploadArea.style.backgroundColor = '#f8f9fa';
            }
        }
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length > 0) {
                const fileInput = document.getElementById('property-images');
                addFilesToInput(fileInput, files);
            }
        }
        
        function addFilesToInput(input, newFiles) {
            // Don't process owner ID input
            if (!input || input.id === 'owner-id-image' || input.name === 'owner_id_image') {
                console.log('addFilesToInput: Skipping owner ID input');
                return;
            }
            
            const currentFiles = Array.from(input.files || []);
            const allFiles = [...currentFiles, ...Array.from(newFiles)];
            
            // Limit to 5 files maximum
            const limitedFiles = allFiles.slice(0, 5);
            
            const dt = new DataTransfer();
            limitedFiles.forEach(file => dt.items.add(file));
            input.files = dt.files;
            
            previewImages(input);
        }
        
        function handleFileSelection(input) {
            // Only handle property images, not owner ID
            if (!input || input.id === 'owner-id-image' || input.name === 'owner_id_image') {
                console.log('handleFileSelection: Skipping - this is owner ID input');
                return;
            }
            
            if (input.files && input.files.length > 0) {
                // If this is the first selection, just use the files directly
                if (!window.selectedFiles) {
                    window.selectedFiles = [];
                }
                
                // Add new files to existing ones
                const newFiles = Array.from(input.files);
                window.selectedFiles = [...window.selectedFiles, ...newFiles];
                
                // Limit to 5 files maximum
                window.selectedFiles = window.selectedFiles.slice(0, 5);
                
                // Update the input with all selected files
                const dt = new DataTransfer();
                window.selectedFiles.forEach(file => dt.items.add(file));
                input.files = dt.files;
                
                previewImages(input);
            }
        }
        
        // Flag to prevent duplicate execution
        let isProcessingOwnerId = false;
        
        // Preview owner ID image - WORKS ON FIRST UPLOAD
        function previewOwnerId(input) {
            console.log('previewOwnerId called for:', input.id, input.name);
            
            // Prevent duplicate execution
            if (isProcessingOwnerId) {
                console.log('⚠️ Already processing owner ID, skipping duplicate call');
                return;
            }
            
            // Ensure this is the owner ID input
            if (!input || (input.id !== 'owner-id-image' && input.name !== 'owner_id_image')) {
                console.log('⚠️ previewOwnerId: Not owner ID input, skipping');
                return;
            }
            
            if (!input.files || input.files.length === 0) {
                console.log('⚠️ No owner ID file selected');
                return;
            }
            
            // Set processing flag
            isProcessingOwnerId = true;
            
            // Prevent any other handlers from processing this
            if (input.id === 'owner-id-image') {
                input.setAttribute('data-owner-id', 'true');
            }
            
            // Ensure property images container doesn't show this image
            const propertyPreviewContainer = document.getElementById('image-preview-container');
            if (propertyPreviewContainer) {
                const propertyGrid = document.getElementById('image-preview-grid');
                if (propertyGrid) {
                    // Remove any owner ID images that might have been accidentally added
                    const allItems = propertyGrid.querySelectorAll('.image-preview-item');
                    allItems.forEach(item => {
                        const img = item.querySelector('img');
                        if (img && img.alt === 'Owner ID') {
                            item.remove();
                        }
                    });
                }
            }
            
            const file = input.files[0];
            
            // Check if it's an image
            if (!file.type.startsWith('image/')) {
                alert('Please select an image file: ' + file.name);
                input.value = '';
                return;
            }
            
            // Check file size (5MB limit)
            if (file.size > 5 * 1024 * 1024) {
                alert('Image size must be less than 5MB: ' + file.name);
                input.value = '';
                return;
            }
            
            // Get preview elements
            const previewContainer = document.getElementById('owner-id-preview-container');
            const previewGrid = document.getElementById('owner-id-preview-grid');
            const addMoreContainer = document.getElementById('owner-id-add-more-container');
            
            if (!previewContainer || !previewGrid) {
                console.error('Preview container or grid not found!');
                return;
            }
            
            // Show preview container IMMEDIATELY
            previewContainer.style.display = 'block';
            previewContainer.style.visibility = 'visible';
            previewContainer.style.opacity = '1';
            
            // Clear preview grid
            previewGrid.innerHTML = '';
            previewGrid.style.display = 'grid';
            previewGrid.style.visibility = 'visible';
            
            // Hide the add button
            if (addMoreContainer) {
                addMoreContainer.style.display = 'none';
            }
            
            // Ensure input is enabled
            input.disabled = false;
            
            console.log('Loading image...');
            
            // Get preview elements FIRST and clear immediately
            const container = document.getElementById('owner-id-preview-container');
            const grid = document.getElementById('owner-id-preview-grid');
            
            if (!container || !grid) {
                console.error('Preview elements not found!');
                isProcessingOwnerId = false;
                return;
            }
            
            // Clear grid IMMEDIATELY before processing
            grid.innerHTML = '';
            
            // Create FileReader
            const reader = new FileReader();
            reader.onload = function(e) {
                console.log('FileReader onload triggered');
                
                // Get fresh references
                const container = document.getElementById('owner-id-preview-container');
                const grid = document.getElementById('owner-id-preview-grid');
                
                if (!container || !grid) {
                    console.error('Preview elements not found!');
                    isProcessingOwnerId = false;
                    return;
                }
                
                // Clear grid again to ensure no duplicates
                grid.innerHTML = '';
                
                // Create and add image item - ONLY ONE
                const imageItem = document.createElement('div');
                imageItem.className = 'image-preview-item';
                imageItem.innerHTML = `
                    <img src="${e.target.result}" alt="Owner ID">
                    <button type="button" class="remove-btn" onclick="removeOwnerId()" title="Remove ID image">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="file-info">
                        <small>${file.name}</small>
                        <small>${(file.size / 1024).toFixed(2)} KB</small>
                    </div>
                `;
                
                // Add the image item
                grid.appendChild(imageItem);
                
                // Ensure container is visible
                container.style.display = 'block';
                container.style.visibility = 'visible';
                container.style.opacity = '1';
                
                console.log('Owner ID preview displayed successfully');
                console.log('Image items count:', grid.querySelectorAll('.image-preview-item').length);
                
                // Reset processing flag
                isProcessingOwnerId = false;
                
                // Cleanup duplicates after a short delay
                setTimeout(() => {
                    // Remove any images from upload container
                    const uploadContainer = input.closest('.image-upload-container');
                    if (uploadContainer) {
                        const imagesInUpload = uploadContainer.querySelectorAll('img[src^="data:image"], .image-preview-item');
                        imagesInUpload.forEach(item => {
                            if (item.tagName === 'IMG' || item.classList.contains('image-preview-item')) {
                                item.remove();
                            }
                        });
                    }
                    
                    // Remove old ID preview containers
                    const oldIdPreviews = document.querySelectorAll('[id*="id-preview-container"]:not([id*="owner-id-preview"]), .id-preview-container:not(#owner-id-preview-container), .id-preview-box');
                    oldIdPreviews.forEach(preview => {
                        if (preview.id && !preview.id.includes('owner-id-preview')) {
                            preview.remove();
                        }
                    });
                    
                    // Ensure only 1 image in owner preview grid
                    const finalItems = grid.querySelectorAll('.image-preview-item');
                    if (finalItems.length > 1) {
                        console.log('Removing duplicate items');
                        for (let i = 1; i < finalItems.length; i++) {
                            finalItems[i].remove();
                        }
                    }
                }, 100);
            };
            
            reader.onerror = function() {
                console.error('Error reading file');
                alert('Error reading image file. Please try again.');
                isProcessingOwnerId = false;
                if (addMoreContainer) {
                    addMoreContainer.style.display = 'block';
                }
            };
            
            // Read the file immediately
            reader.readAsDataURL(file);
        }
        
        // Remove owner ID image
        function removeOwnerId() {
            const input = document.getElementById('owner-id-image');
            const previewContainer = document.getElementById('owner-id-preview-container');
            const previewGrid = document.getElementById('owner-id-preview-grid');
            const addMoreContainer = document.getElementById('owner-id-add-more-container');
            
            if (input) {
                input.value = '';
            }
            
            if (previewGrid) {
                previewGrid.innerHTML = '';
            }
            
            if (previewContainer) {
                previewContainer.style.display = 'none';
            }
            
            if (addMoreContainer) {
                addMoreContainer.style.display = 'block';
            }
            
            // Reset processing flag
            isProcessingOwnerId = false;
        }
        
        // Ensure owner ID upload button is clickable and visible
        document.addEventListener('DOMContentLoaded', function() {
            const ownerIdButton = document.getElementById('owner-id-upload-btn');
            const ownerIdInput = document.getElementById('owner-id-image');
            const ownerIdContainer = document.getElementById('owner-id-add-more-container');
            
            // Force visibility of the container and button
            if (ownerIdContainer) {
                ownerIdContainer.style.display = 'block';
                ownerIdContainer.style.visibility = 'visible';
                ownerIdContainer.style.opacity = '1';
            }
            
            if (ownerIdButton) {
                ownerIdButton.style.display = 'inline-block';
                ownerIdButton.style.visibility = 'visible';
                ownerIdButton.style.opacity = '1';
                ownerIdButton.style.cursor = 'pointer';
                ownerIdButton.style.pointerEvents = 'auto';
            }
            
            if (ownerIdButton && ownerIdInput) {
                // Remove any existing event listeners by cloning
                const newButton = ownerIdButton.cloneNode(true);
                ownerIdButton.parentNode.replaceChild(newButton, ownerIdButton);
                
                // Add click event listener - prevent form submission
                newButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    
                    // Trigger file input click
                    if (ownerIdInput) {
                        ownerIdInput.click();
                    }
                    
                    return false;
                }, true); // Use capture phase
            }
        });
        
        function handleAdditionalPropertyFileSelection(input) {
            if (input.files && input.files.length > 0) {
                const propertyId = input.id.replace('additional-property-images-', '');
                
                // Initialize global array for this property if it doesn't exist
                if (!window.additionalSelectedFiles) {
                    window.additionalSelectedFiles = {};
                }
                if (!window.additionalSelectedFiles[propertyId]) {
                    window.additionalSelectedFiles[propertyId] = [];
                }
                
                // Add new files to existing ones
                const newFiles = Array.from(input.files);
                window.additionalSelectedFiles[propertyId] = [...window.additionalSelectedFiles[propertyId], ...newFiles];
                
                // Limit to 5 files maximum
                window.additionalSelectedFiles[propertyId] = window.additionalSelectedFiles[propertyId].slice(0, 5);
                
                // Update the input with all selected files
                const dt = new DataTransfer();
                window.additionalSelectedFiles[propertyId].forEach(file => dt.items.add(file));
                input.files = dt.files;
                
                previewAdditionalPropertyImages(input);
            }
        }
        
        function previewAdditionalPropertyImages(input) {
            const propertyId = input.id.replace('additional-property-images-', '');
            const previewContainer = document.getElementById(`additional-image-preview-container-${propertyId}`);
            const previewGrid = document.getElementById(`additional-image-preview-grid-${propertyId}`);
            const imageCount = document.getElementById(`additional-image-count-${propertyId}`);
            const addMoreContainer = document.getElementById(`additional-add-more-container-${propertyId}`);
            
            if (input.files && input.files.length > 0) {
                previewContainer.style.display = 'block';
                previewGrid.innerHTML = '';
                
                // Update image count
                imageCount.textContent = input.files.length;
                
                // Update button text based on image count
                const addButton = addMoreContainer.querySelector('button');
                if (input.files.length < 5) {
                    addMoreContainer.style.display = 'block';
                    addButton.innerHTML = '<i class="fas fa-plus"></i> Add More Images';
                } else {
                    addMoreContainer.style.display = 'none';
                }
                
                Array.from(input.files).forEach((file, index) => {
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const previewItem = document.createElement('div');
                            previewItem.className = 'image-preview-item';
                            previewItem.innerHTML = `
                                <img src="${e.target.result}" alt="Preview ${index + 1}">
                                <button type="button" class="remove-btn" onclick="removeAdditionalPropertyImage(${propertyId}, ${index})" title="Remove image">
                                    <i class="fas fa-times"></i>
                                </button>
                                <div class="file-info">
                                    ${file.name}<br>
                                    ${(file.size / 1024 / 1024).toFixed(2)} MB
                                </div>
                            `;
                            previewGrid.appendChild(previewItem);
                        };
                        reader.readAsDataURL(file);
                    }
                });
            } else {
                previewContainer.style.display = 'none';
                addMoreContainer.style.display = 'none';
                imageCount.textContent = '0';
            }
        }
        
        function removeAdditionalPropertyImage(propertyId, index) {
            const input = document.getElementById(`additional-property-images-${propertyId}`);
            const addMoreContainer = document.getElementById(`additional-add-more-container-${propertyId}`);
            
            // Update the global selectedFiles array for this property
            if (window.additionalSelectedFiles && window.additionalSelectedFiles[propertyId]) {
                window.additionalSelectedFiles[propertyId].splice(index, 1);
                
                // Update the input with remaining files
                const dt = new DataTransfer();
                window.additionalSelectedFiles[propertyId].forEach(file => dt.items.add(file));
                input.files = dt.files;
            }
            
            // Update image count
            const imageCount = document.getElementById(`additional-image-count-${propertyId}`);
            imageCount.textContent = input.files.length;
            
            // Update button text and visibility
            const addButton = addMoreContainer.querySelector('button');
            if (input.files.length < 5 && input.files.length > 0) {
                addMoreContainer.style.display = 'block';
                addButton.innerHTML = '<i class="fas fa-plus"></i> Add More Images';
            } else if (input.files.length === 0) {
                addMoreContainer.style.display = 'block';
                addButton.innerHTML = '<i class="fas fa-plus"></i> Add Property Images';
                if (window.additionalSelectedFiles && window.additionalSelectedFiles[propertyId]) {
                    window.additionalSelectedFiles[propertyId] = []; // Reset the global array
                }
            } else {
                addMoreContainer.style.display = 'none';
            }
            
            // Re-render previews
            previewAdditionalPropertyImages(input);
        }
        
        // Image Upload Functions
        function previewImages(input) {
            // Only process property images, not owner ID
            if (!input || input.id !== 'property-images' && !input.id.includes('additional-property-images')) {
                console.log('previewImages: Skipping - not a property images input:', input?.id);
                return;
            }
            
            const previewContainer = document.getElementById('image-preview-container');
            const previewGrid = document.getElementById('image-preview-grid');
            const imageCount = document.getElementById('image-count');
            const addMoreContainer = document.getElementById('add-more-container');
            
            if (input.files && input.files.length > 0) {
                previewContainer.style.display = 'block';
                previewGrid.innerHTML = '';
                
                // Update image count
                imageCount.textContent = input.files.length;
                
                // Update button text based on image count
                const addButton = addMoreContainer.querySelector('button');
                if (input.files.length < 5) {
                    addMoreContainer.style.display = 'block';
                    addButton.innerHTML = '<i class="fas fa-plus"></i> Add More Images';
                } else {
                    addMoreContainer.style.display = 'none';
                }
                
                Array.from(input.files).forEach((file, index) => {
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const previewItem = document.createElement('div');
                            previewItem.className = 'image-preview-item';
                            previewItem.innerHTML = `
                                <img src="${e.target.result}" alt="Preview ${index + 1}">
                                <button type="button" class="remove-btn" onclick="removeImage(${index})" title="Remove image">
                                    <i class="fas fa-times"></i>
                                </button>
                                <div class="file-info">
                                    ${file.name}<br>
                                    ${(file.size / 1024 / 1024).toFixed(2)} MB
                                </div>
                            `;
                            previewGrid.appendChild(previewItem);
                        };
                        reader.readAsDataURL(file);
                    }
                });
            } else {
                previewContainer.style.display = 'none';
                addMoreContainer.style.display = 'none';
                imageCount.textContent = '0';
            }
        }
        
        function removeImage(index) {
            const input = document.getElementById('property-images');
            const addMoreContainer = document.getElementById('add-more-container');
            
            // Update the global selectedFiles array
            if (window.selectedFiles) {
                window.selectedFiles.splice(index, 1);
                
                // Update the input with remaining files
                const dt = new DataTransfer();
                window.selectedFiles.forEach(file => dt.items.add(file));
                input.files = dt.files;
            }
            
            // Update image count
            const imageCount = document.getElementById('image-count');
            imageCount.textContent = input.files.length;
            
            // Update button text and visibility
            const addButton = addMoreContainer.querySelector('button');
            if (input.files.length < 5 && input.files.length > 0) {
                addMoreContainer.style.display = 'block';
                addButton.innerHTML = '<i class="fas fa-plus"></i> Add More Images';
            } else if (input.files.length === 0) {
                addMoreContainer.style.display = 'block';
                addButton.innerHTML = '<i class="fas fa-plus"></i> Add Property Images';
                window.selectedFiles = []; // Reset the global array
            } else {
                addMoreContainer.style.display = 'none';
            }
            
            // Re-render previews
            previewImages(input);
        }
        
        // Flag to prevent multiple executions
        let isPreviewingID = false;
        let previewIDImageCallCount = 0;
        let lastProcessedFile = null;
        
        /**
         * Clear ID Image
         * Removes uploaded ID, clears preview and validation results
         */
        function clearIDImage() {
            console.log('Clearing ID image...');
            
            // Clear file input and ensure it's enabled
            const fileInput = document.getElementById('idImage');
            if (fileInput) {
                fileInput.value = '';
                fileInput.disabled = false; // Ensure input is enabled
                console.log('File input cleared and enabled');
            }
            
            // Hide and clear preview
            const previewContainer = document.getElementById('id-preview-container');
            if (previewContainer) {
                previewContainer.style.display = 'none';
            }
            
            // Hide validation results
            const validationResult = document.getElementById('validationResult');
            if (validationResult) {
                validationResult.style.display = 'none';
                validationResult.innerHTML = '';
            }
            
            // Hide clear button
            const clearBtn = document.getElementById('clearIdBtn');
            if (clearBtn) {
                clearBtn.style.display = 'none';
            }
            
            // Disable validate button
            const validateBtn = document.getElementById('validateIdBtn');
            if (validateBtn) {
                validateBtn.disabled = true;
            }
            
            // Reset the preview flag
            isPreviewingID = false;
            
            console.log('✅ ID image cleared - You can now choose a new file!');
            
            // Show a brief success notification
            const notification = document.createElement('div');
            notification.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #28a745; color: white; padding: 15px 20px; border-radius: 5px; z-index: 9999; box-shadow: 0 2px 10px rgba(0,0,0,0.2);';
            notification.innerHTML = '<i class="fas fa-check-circle"></i> ID cleared. You can now upload a new photo.';
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.transition = 'opacity 0.3s';
                notification.style.opacity = '0';
                setTimeout(() => notification.remove(), 300);
            }, 2000);
        }
        
        /**
         * Validate and Preview ID Image
         * Checks image quality, size, and format before preview
         */
        function validateAndPreviewIDImage(input) {
            // Skip if this is the owner ID image input
            if (input.id === 'owner-id-image' || input.name === 'owner_id_image') {
                console.log('validateAndPreviewIDImage: Skipping owner ID image input');
                return;
            }
            
            console.log('validateAndPreviewIDImage called for:', input.id);
            
            const file = input.files[0];
            
            if (!file) {
                return;
            }
            
            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (!allowedTypes.includes(file.type)) {
                alert('Invalid file type. Please upload a JPG, PNG, or GIF image.');
                input.value = '';
                return;
            }
            
            // Validate file size (max 5MB)
            const maxSize = 5 * 1024 * 1024; // 5MB in bytes
            if (file.size > maxSize) {
                alert('File size exceeds 5MB. Please upload a smaller image.');
                input.value = '';
                return;
            }
            
            // Check if file size is reasonable (not too small - might be corrupted)
            const minSize = 10 * 1024; // 10KB minimum
            if (file.size < minSize) {
                alert('File size is too small. Please upload a clear, readable ID image.');
                input.value = '';
                return;
            }
            
            // Validate image dimensions using FileReader
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.onload = function() {
                    // Check minimum dimensions (at least 400x300 for readability)
                    if (img.width < 400 || img.height < 300) {
                        alert('Image resolution is too low. Please upload a higher quality image (minimum 400x300 pixels) for successful OCR validation.');
                        input.value = '';
                        return;
                    }
                    
                    // Log image quality info
                    console.log('Image validated - Size:', (file.size / 1024).toFixed(2), 'KB, Dimensions:', img.width, 'x', img.height);
                    
                    // Image passed all checks, proceed with preview
                    previewIDImage(input);
                    
                    // Show the Remove button
                    const clearBtn = document.getElementById('clearIdBtn');
                    if (clearBtn) {
                        clearBtn.style.display = 'inline-block';
                    }
                };
                
                img.onerror = function() {
                    alert('Unable to read image file. The image may be corrupted. Please try uploading a different image.');
                    input.value = '';
                };
                
                img.src = e.target.result;
            };
            
            reader.onerror = function() {
                alert('Error reading file. Please try again.');
                input.value = '';
            };
            
            reader.readAsDataURL(file);
        }
        
        function previewIDImage(input) {
            // Skip if this is the owner ID image input
            if (input.id === 'owner-id-image' || input.name === 'owner_id_image') {
                console.log('previewIDImage: Skipping owner ID image input');
                return;
            }
            
            previewIDImageCallCount++;
            console.log('previewIDImage called #' + previewIDImageCallCount, 'for:', input.id, input.name);
            
            // Prevent multiple executions
            if (isPreviewingID) {
                console.log('previewIDImage already running, skipping...');
                return;
            }
            
            // Check if this is the same file as last time
            const currentFile = input.files[0];
            if (currentFile && lastProcessedFile && currentFile.name === lastProcessedFile.name && currentFile.size === lastProcessedFile.size) {
                console.log('Same file as last time, skipping...');
                return;
            }
            
            isPreviewingID = true;
            console.log('previewIDImage called for:', input.id, input.name);
            
            // Disable the input to prevent multiple events
            input.disabled = true;
            console.log('Input disabled to prevent multiple events');
            
            // Store the current file to prevent reprocessing
            lastProcessedFile = currentFile;
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                
                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Please select a valid image file (JPG, PNG, GIF).');
                    input.value = '';
                    input.disabled = false;
                    isPreviewingID = false;
                    return;
                }
                
                // Validate file size (5MB max)
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size must be less than 5MB.');
                    input.value = '';
                    input.disabled = false;
                    isPreviewingID = false;
                    return;
                }
                
                // Remove only ID-specific preview elements (not property image previews or owner ID previews)
                // Exclude owner-id-preview elements
                const idPreviews = document.querySelectorAll('[id*="id-preview"]:not([id*="owner-id-preview"]), .id-preview-container:not(#owner-id-preview-container), .id-preview-box');
                idPreviews.forEach(preview => {
                    // Double check it's not an owner ID preview
                    if (preview.id && preview.id.includes('owner-id')) {
                        return; // Skip owner ID previews
                    }
                    console.log('REMOVING ID preview element:', preview.id, preview.className);
                    if (preview.parentNode) {
                        preview.parentNode.removeChild(preview);
                    }
                });
                
                // Wait a bit to ensure DOM cleanup is complete
                setTimeout(() => {
                    // Double-check and remove any remaining ID previews only (exclude owner ID previews)
                    const remainingIdPreviews = document.querySelectorAll('[id*="id-preview"]:not([id*="owner-id-preview"]), .id-preview-container:not(#owner-id-preview-container), .id-preview-box');
                    remainingIdPreviews.forEach(preview => {
                        // Double check it's not an owner ID preview
                        if (preview.id && preview.id.includes('owner-id')) {
                            return; // Skip owner ID previews
                        }
                        console.log('REMOVING remaining ID preview element:', preview.id, preview.className);
                        if (preview.parentNode) {
                            preview.parentNode.removeChild(preview);
                        }
                    });
                }, 50);
                
                // Wait for cleanup to complete, then create new preview
                setTimeout(() => {
                    // Create a completely new ID preview container with unique ID
                    const timestamp = Date.now();
                    const newPreviewContainer = document.createElement('div');
                    newPreviewContainer.id = 'id-preview-container-' + timestamp;
                    newPreviewContainer.className = 'id-preview-container';
                    newPreviewContainer.style.cssText = 'display:none; margin-top:15px; text-align:center;';
                    
                    const newPreviewBox = document.createElement('div');
                    newPreviewBox.className = 'id-preview-box';
                    newPreviewBox.style.cssText = 'border:2px solid #007bff; border-radius:8px; padding:15px; display:inline-block;';
                    
                    const newPreviewImg = document.createElement('img');
                    newPreviewImg.id = 'id-preview-img-' + timestamp;
                    newPreviewImg.alt = 'ID Preview';
                    newPreviewImg.style.cssText = 'max-width:100%; max-height:200px; border-radius:6px;';
                    
                    newPreviewBox.appendChild(newPreviewImg);
                    newPreviewContainer.appendChild(newPreviewBox);
                    
                    // Insert after the file input container
                    const fileInputContainer = input.closest('.image-upload-container');
                    if (fileInputContainer && fileInputContainer.parentNode) {
                        fileInputContainer.parentNode.insertBefore(newPreviewContainer, fileInputContainer.nextSibling);
                        console.log('New ID preview container created with unique ID:', newPreviewContainer.id);
                    }
                    
                    // Process the file after container is created
                    processFileWithContainer(file, newPreviewContainer, newPreviewImg, timestamp, input);
                }, 100);
                
                // File processing is now handled in processFileWithContainer function
            } else {
                // Hide preview if no file selected
                const previewContainer = document.getElementById('id-preview-container');
                const validateBtn = document.getElementById('validateIdBtn');
                
                if (previewContainer) {
                    previewContainer.style.display = 'none';
                }
                if (validateBtn) {
                    validateBtn.disabled = true;
                }
                
                // Re-enable input and reset flag
                input.disabled = false;
                isPreviewingID = false;
            }
        }
        
        // Process file with the newly created container
        function processFileWithContainer(file, previewContainer, previewImg, timestamp, input) {
            const reader = new FileReader();
            reader.onload = function(e) {
                // Use the newly created preview container with unique ID
                if (previewContainer && previewImg) {
                    previewImg.src = e.target.result;
                    previewContainer.style.display = 'block';
                    console.log('ID preview displayed in new container with unique ID:', previewContainer.id);
                }
                
                const validateBtn = document.getElementById('validateIdBtn');
                if (validateBtn) {
                    validateBtn.disabled = false;
                }
                
                // Re-enable input and reset flag
                input.disabled = false;
                setTimeout(() => {
                    isPreviewingID = false;
                }, 100);
            };
            reader.readAsDataURL(file);
        }
        
        // Extract name from raw OCR text as fallback
        function extractNameFromRawText(rawText, formName) {
            if (!rawText || !formName) return false;
            
            console.log('Extracting name from raw text:', rawText.substring(0, 200));
            
            // Get name parts from form
            const formParts = formName.toLowerCase().split(',').map(part => part.trim()).filter(part => part.length > 0);
            console.log('Form name parts:', formParts);
            
            // Look for each name part in the raw text
            const foundParts = formParts.filter(part => {
                const found = rawText.toLowerCase().includes(part);
                console.log(`Looking for "${part}" in raw text:`, found);
                return found;
            });
            
            console.log('Found name parts in raw text:', foundParts);
            
            // If we found at least 2 name parts, consider it a match
            return foundParts.length >= 2;
        }
        
        // Extract address from raw OCR text as fallback
        function extractAddressFromRawText(rawText, formAddress) {
            if (!rawText || !formAddress) return false;
            
            console.log('Extracting address from raw text:', rawText.substring(0, 200));
            
            // Get address parts from form (Barangay, City/Municipality, Province)
            const formParts = formAddress.toLowerCase().split(',').map(part => part.trim()).filter(part => part.length > 0);
            console.log('Form address parts:', formParts);
            
            // Look for each address part in the raw text
            const foundParts = formParts.filter(part => {
                const found = rawText.toLowerCase().includes(part);
                
                // Special handling for city variations
                let cityFound = false;
                if (part.includes('city')) {
                    const cityName = part.replace(/\s*city\s*/gi, '').trim();
                    cityFound = rawText.toLowerCase().includes(cityName) || 
                               rawText.toLowerCase().includes(`city of ${cityName}`) ||
                               rawText.toLowerCase().includes(`${cityName} city`);
                }
                
                // Special handling for barangay variations (e.g., "Lag-Asan" might be corrupted as "ASAN")
                let barangayFound = false;
                if (part.includes('lag') || part.includes('asan')) {
                    const barangayName = part.replace(/lag-?/gi, '').trim();
                    barangayFound = rawText.toLowerCase().includes(barangayName) || 
                                  rawText.toLowerCase().includes(`lag${barangayName}`) ||
                                  rawText.toLowerCase().includes(`lag-${barangayName}`);
                }
                
                const finalFound = found || cityFound || barangayFound;
                console.log(`Looking for "${part}" in raw text: found=${found}, city=${cityFound}, barangay=${barangayFound}, final=${finalFound}`);
                return finalFound;
            });
            
            console.log('Found address parts in raw text:', foundParts);
            
            // For address validation, all 3 components (Barangay, City, Province) should match
            return foundParts.length >= 3;
        }
        
        // Compare names (case-insensitive, handles variations)
        function compareNames(formName, extractedName) {
            console.log('=== NAME COMPARISON DEBUG ===');
            console.log('Form Name:', formName);
            console.log('Extracted Name:', extractedName);
            
            if (!formName || !extractedName) {
                console.log('Name comparison failed: missing data', { formName, extractedName });
                return false;
            }
            
            // Normalize names (remove extra spaces, convert to lowercase, remove special characters)
            const normalize = (str) => str.toLowerCase()
                .replace(/[^\w\s,]/g, '') // Remove special characters except spaces and commas
                .replace(/\s+/g, ' ')
                .trim();
            
            const normalizedForm = normalize(formName);
            const normalizedExtracted = normalize(extractedName);
            
            console.log('Normalized names:', { normalizedForm, normalizedExtracted });
            
            // Check for exact match
            if (normalizedForm === normalizedExtracted) {
                console.log('Exact name match found');
                return true;
            }
            
            // Split into parts and compare each part
            const formParts = normalizedForm.split(',').map(part => part.trim()).filter(part => part.length > 0);
            const extractedParts = normalizedExtracted.split(',').map(part => part.trim()).filter(part => part.length > 0);
            
            console.log('Name parts:', { formParts, extractedParts });
            
            // Check if all form name parts exist in extracted name (flexible matching)
            const allPartsMatch = formParts.every(formPart => {
                const found = extractedParts.some(extractedPart => {
                    // Check for exact match or if one contains the other
                    return extractedPart === formPart || 
                           extractedPart.includes(formPart) || 
                           formPart.includes(extractedPart);
                });
                console.log(`Part "${formPart}" match:`, found);
                return found;
            });
            
            console.log('All name parts match:', allPartsMatch);
            return allPartsMatch;
        }
        
        // Compare addresses (case-insensitive, handles variations)
        function compareAddresses(formAddress, extractedAddress) {
            console.log('=== ADDRESS COMPARISON DEBUG ===');
            console.log('Form Address:', formAddress);
            console.log('Extracted Address:', extractedAddress);
            
            if (!formAddress || !extractedAddress) {
                console.log('Address comparison failed: missing data', { formAddress, extractedAddress });
                return false;
            }
            
            // Normalize addresses (remove extra spaces, convert to lowercase, remove special characters)
            const normalize = (str) => str.toLowerCase()
                .replace(/[^\w\s,]/g, '') // Remove special characters except spaces and commas
                .replace(/\s+/g, ' ')
                .trim();
            
            const normalizedForm = normalize(formAddress);
            const normalizedExtracted = normalize(extractedAddress);
            
            console.log('Normalized addresses:', { normalizedForm, normalizedExtracted });
            
            // Check for exact match
            if (normalizedForm === normalizedExtracted) {
                console.log('Exact address match found');
                return true;
            }
            
            // Split into parts and compare each part
            const formParts = normalizedForm.split(',').map(part => part.trim()).filter(part => part.length > 0);
            const extractedParts = normalizedExtracted.split(',').map(part => part.trim()).filter(part => part.length > 0);
            
            console.log('Address parts:', { formParts, extractedParts });
            
            // Check if form address parts exist in extracted address (order-independent matching)
            // All 3 components (Barangay, City, Province) should match regardless of order
            const matchedParts = formParts.filter(formPart => {
                const found = extractedParts.some(extractedPart => {
                    // Check for exact match or if one contains the other
                    const exactMatch = extractedPart === formPart || 
                                     extractedPart.includes(formPart) || 
                                     formPart.includes(extractedPart);
                    
                    // Special handling for city variations (e.g., "Any City" vs "CITY OF ANY")
                    let cityMatch = false;
                    if (formPart.includes('city') || extractedPart.includes('city')) {
                        const formCity = formPart.replace(/\s*city\s*/gi, '').trim();
                        const extractedCity = extractedPart.replace(/\s*city\s*of\s*/gi, '').trim();
                        cityMatch = formCity === extractedCity || 
                                   formCity.includes(extractedCity) || 
                                   extractedCity.includes(formCity);
                    }
                    
                    // Additional flexible matching for common variations
                    let flexibleMatch = false;
                    if (!exactMatch && !cityMatch) {
                        // Try removing common words and comparing
                        const cleanForm = formPart.replace(/\s*(city|municipality|province)\s*/gi, '').trim();
                        const cleanExtracted = extractedPart.replace(/\s*(city|municipality|province|of)\s*/gi, '').trim();
                        flexibleMatch = cleanForm === cleanExtracted || 
                                      cleanForm.includes(cleanExtracted) || 
                                      cleanExtracted.includes(cleanForm);
                    }
                    
                    const finalMatch = exactMatch || cityMatch || flexibleMatch;
                    console.log(`Address part "${formPart}" vs "${extractedPart}": exact=${exactMatch}, city=${cityMatch}, flexible=${flexibleMatch}, final=${finalMatch}`);
                    return finalMatch;
                });
                console.log(`Address part "${formPart}" match:`, found);
                return found;
            });
            
            console.log('Matched address parts:', matchedParts.length, 'out of', formParts.length);
            
            // For address validation, all 3 components (Barangay, City, Province) should match
            const addressMatch = matchedParts.length === formParts.length;
            console.log('Address match result (all components required):', addressMatch);
            return addressMatch;
        }
        
        // ULTRA STRICT field validation with WORD BOUNDARY checks - NO FALSE POSITIVES!
        function validateField(formValue, extractedValue, rawText, fieldName) {
            console.log(`\n=== ULTRA STRICT Validating ${fieldName} ===`);
            console.log('Form Value:', formValue);
            console.log('Extracted Value:', extractedValue);
            console.log('Raw Text Length:', rawText ? rawText.length : 0);
            
            // If form value is empty, FAIL validation (all fields are required)
            if (!formValue || formValue.trim() === '') {
                console.log(`❌ ${fieldName} is empty in form - VALIDATION FAILED`);
                return false; // All fields are REQUIRED
            }
            
            // Normalize function - aggressive cleaning
            const normalize = (str) => {
                if (!str) return '';
                return str.toLowerCase()
                    .replace(/[^a-z0-9\s]/g, '') // Remove ALL special characters
                    .replace(/\s+/g, ' ') // Normalize spaces
                    .trim();
            };
            
            const normalizedForm = normalize(formValue);
            
            // CRITICAL CHECK: If extractedValue exists, it MUST match formValue first
            // This prevents wrong IDs from passing validation
            if (extractedValue && extractedValue.trim() !== '') {
                const normalizedExtracted = normalize(extractedValue);
                console.log('Extracted Value Exists - Validating against it FIRST');
                console.log('Normalized Form:', normalizedForm);
                console.log('Normalized Extracted:', normalizedExtracted);
                
                // Split both into words for comparison
                const formWords = normalizedForm.split(' ').filter(word => word.length >= 3);
                const extractedWords = normalizedExtracted.split(' ').filter(word => word.length >= 3);
                
                if (formWords.length === 0 || extractedWords.length === 0) {
                    console.log(`❌ ${fieldName}: Cannot compare - words too short`);
                    return false;
                }
                
                // Check if ALL form words exist in extracted value
                const allWordsFound = formWords.every(formWord => {
                    return extractedWords.some(extractedWord => {
                        return extractedWord === formWord || extractedWord.startsWith(formWord);
                    });
                });
                
                if (!allWordsFound) {
                    console.log(`❌ ${fieldName}: Extracted value does NOT match form value`);
                    console.log(`   Form: "${normalizedForm}"`);
                    console.log(`   Extracted: "${normalizedExtracted}"`);
                    console.log(`   VALIDATION FAILED - ID does not match!`);
                    return false; // FAIL if extracted value doesn't match
                }
                
                console.log(`✅ ${fieldName}: Extracted value MATCHES form value`);
                return true; // PASS if extracted value matches
            }
            
            // Fallback: Only use rawText if extractedValue is missing
            // But require strict validation
            console.log('Extracted Value Missing - Using rawText fallback (STRICT MODE)');
            
            // CRITICAL: If NO raw text at all, document is invalid
            if (!rawText || rawText.trim().length < 50) {
                console.log(`❌ ${fieldName}: Insufficient OCR data - Document may not be a valid ID (text length: ${rawText ? rawText.length : 0})`);
                return false;
            }
            
            const normalizedRaw = normalize(rawText);
            
            console.log('Normalized Form:', normalizedForm);
            console.log('Raw Text Sample:', normalizedRaw.substring(0, 200));
            
            // ULTRA STRICT: Split form value into individual words (minimum 3 chars)
            const formWords = normalizedForm.split(' ').filter(word => word.length >= 3);
            
            if (formWords.length === 0) {
                console.log(`❌ ${fieldName}: No valid words to validate (too short)`);
                return false;
            }
            
            console.log(`${fieldName} - Checking ${formWords.length} words with WORD BOUNDARY:`, formWords);
            
            // Split OCR text into words for exact matching
            const rawWords = normalizedRaw.split(' ').filter(word => word.length >= 2);
            console.log(`OCR contains ${rawWords.length} words`);
            
            // Check EVERY SINGLE WORD with WORD BOUNDARY (no partial matches)
            const notFoundWords = [];
            const foundWords = [];
            
            for (const formWord of formWords) {
                // Check if word exists as a COMPLETE WORD in the OCR text (not just substring)
                const wordFound = rawWords.some(rawWord => {
                    // Exact match or word starts with the form word (e.g., "bago" matches "bago" or "bagocity")
                    return rawWord === formWord || rawWord.startsWith(formWord);
                });
                
                if (wordFound) {
                    foundWords.push(formWord);
                    console.log(`✓ Found WORD: "${formWord}"`);
                } else {
                    notFoundWords.push(formWord);
                    console.log(`✗ NOT Found: "${formWord}" (checked as complete word)`);
                }
            }
            
            const matchPercentage = (foundWords.length / formWords.length) * 100;
            console.log(`Match: ${foundWords.length}/${formWords.length} words (${matchPercentage.toFixed(0)}%)`);
            
            // ULTRA STRICT REQUIREMENT: ALL words must be found as COMPLETE WORDS (100%)
            if (foundWords.length === formWords.length) {
                console.log(`✅ ${fieldName}: ALL WORDS FOUND AS COMPLETE WORDS - MATCH!`);
                return true;
            }
            
            console.log(`❌ ${fieldName}: FAILED - Missing words:`, notFoundWords);
            console.log(`   Found: ${matchPercentage.toFixed(0)}%, Required: 100%`);
            console.log(`   OCR Words Sample:`, rawWords.slice(0, 20).join(', '));
            return false;
        }
        
        function validateID() {
            const fileInput = document.getElementById('idImage');
            const file = fileInput.files[0];
            
            if (!file) {
                alert('Please select an ID image first.');
                return;
            }
            
            // Get ONLY field values that ACTUALLY appear on Philippine National IDs
            // Based on Philippine National ID format:
            // ✅ Last Name (APELYIDO)
            // ✅ First Name (MGA PANGALAN)
            // ✅ Middle Name (GITNANG APELYIDO)
            // ✅ Address shows: Barangay, City, Province (NOT Region)
            // ❌ Region is NOT on Philippine National IDs
            // ❌ Email is never on IDs
            // ❌ Street Address is partial/optional
            
            const formFirstName = document.querySelector('input[name="first_name"]')?.value?.trim() || '';
            const formMiddleName = document.querySelector('input[name="middle_name"]')?.value?.trim() || '';
            const formLastName = document.querySelector('input[name="last_name"]')?.value?.trim() || '';
            const formProvince = document.querySelector('#province-text')?.value?.trim() || '';
            const formCity = document.querySelector('#city-text')?.value?.trim() || '';
            const formBarangay = document.querySelector('#barangay-text')?.value?.trim() || '';
            
            // Validate that all required ID fields are filled
            if (!formFirstName || !formLastName) {
                alert('Please fill in Last Name and First Name before validating ID.');
                return;
            }
            
            if (!formProvince || !formCity || !formBarangay) {
                alert('Please fill in Province, City/Municipality, and Barangay before validating ID.');
                return;
            }
            
            // Create full name for validation (Last Name, First Name, Middle Name)
            const lastName = formLastName;
            const firstName = formFirstName;
            const middleName = formMiddleName;
            const fullName = `${lastName}, ${firstName}, ${middleName}`;
            
            // Get address components for legacy compatibility
            const barangay = formBarangay;
            const city = formCity;
            const province = formProvince;
            const fullAddress = `${barangay}, ${city}, ${province}`;
            
            console.log('=== VALIDATING ONLY FIELDS ON PHILIPPINE NATIONAL ID ===');
            console.log('Form values (what user entered):', { 
                lastName: formLastName,
                firstName: formFirstName,
                middleName: formMiddleName,
                province: formProvince,
                city: formCity,
                barangay: formBarangay
            });
            console.log('NOT validating (not on PH IDs):', {
                region: 'NOT shown on Philippine National IDs',
                email: 'Never on government IDs',
                streetAddress: 'Partial/optional'
            });
            
            // Prepare form data for validation - ONLY Philippine National ID fields
            const formData = new FormData();
            formData.append('id_image', file);
            formData.append('validation_mode', 'current_only');
            formData.append('first_name', formFirstName);
            formData.append('middle_name', formMiddleName);
            formData.append('last_name', formLastName);
            formData.append('province', formProvince);
            formData.append('city', formCity);
            formData.append('barangay', formBarangay);
            // Legacy fields for backward compatibility
            formData.append('current_full_name', fullName);
            formData.append('current_address', fullAddress);
            
            // Show validation results section
            const resultDiv = document.getElementById('validationResult');
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<div class="alert alert-info"><i class="fas fa-spinner fa-spin"></i> Validating ID...</div>';
            
            // Send to OCR processor
            fetch('ocr/process_id.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('OCR Response status:', response.status);
                console.log('OCR Response headers:', response.headers);
                
                // Check if response is OK before parsing JSON
                if (!response.ok) {
                    // Server returned an error (500, 404, etc.)
                    console.error('OCR server error:', response.status, response.statusText);
                    // Try to get error text if available
                    return response.text().then(text => {
                        console.error('OCR error response:', text);
                        // Return a safe error object
                        throw new Error(`Server error: ${response.status}`);
                    });
                }
                
                // Check content type to ensure it's JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    console.error('OCR response is not JSON:', contentType);
                    return response.text().then(text => {
                        console.error('OCR non-JSON response:', text.substring(0, 500));
                        throw new Error('Server returned invalid response');
                    });
                }
                
                // Parse JSON only if we have valid JSON response
                return response.json();
            })
            .then(data => {
                console.log('========================================');
                console.log('🔍 VALIDATION RESPONSE RECEIVED');
                console.log('========================================');
                console.log('Full Response Object:', JSON.stringify(data, null, 2));
                console.log('data.fallback_mode =', data.fallback_mode, '(type:', typeof data.fallback_mode + ')');
                console.log('data.warning =', data.warning, '(type:', typeof data.warning + ')');
                console.log('data.success =', data.success);
                console.log('data.extracted_data =', data.extracted_data);
                console.log('========================================');
                
                // Check for fallback mode FIRST (OCR system not available) before validating
                // Fallback mode is when: fallback_mode is true OR validation shows fallback mode in debug_info
                const isFallbackMode = (data.fallback_mode === true || data.fallback_mode === 'true' || data.fallback_mode === 1) ||
                                     (data.validation && data.validation.debug_info && data.validation.debug_info.fallback_mode === true);

                console.log('🔍 Fallback Mode Check:', isFallbackMode);
                console.log('   data.fallback_mode:', data.fallback_mode);
                console.log('   validation.debug_info.fallback_mode:', data.validation?.debug_info?.fallback_mode);

                if (isFallbackMode) {
                    console.log('⚠️ FALLBACK MODE DETECTED - OCR NOT AVAILABLE');
                    // In fallback mode, OCR cannot validate the ID, so validation must fail
                    console.log('❌ Cannot validate ID without OCR - validation failed');
                    resultDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> <strong>Mismatch</strong></div>';
                    resultDiv.style.display = 'block';
                    return;
                }
                
                console.log('⚠️ NOT in fallback mode - checking server validation result');
                
                // Check if server already validated (trust server validation)
                if (data.success && data.validation && typeof data.validation.overall_match !== 'undefined') {
                    console.log('✅ Server validation result received');
                    console.log('Validation object:', data.validation);
                    console.log('overall_match:', data.validation.overall_match);
                    console.log('current_owner_match:', data.validation.current_owner_match);
                    console.log('name_match:', data.validation.name_match);
                    console.log('address_match:', data.validation.address_match);
                    
                    // STRICT: Check if BOTH name and address match (both must be explicitly true)
                    const serverNameMatch = data.validation.name_match === true || data.validation.current_owner_match === true;
                    const serverAddressMatch = data.validation.address_match === true;
                    const overallMatch = data.validation.overall_match === true;
                    
                    console.log('Server validation breakdown:', {
                        serverNameMatch,
                        serverAddressMatch,
                        overallMatch
                    });
                    
                    // CRITICAL: Require BOTH name AND address to match (no exceptions)
                    // Only accept if ALL three are explicitly true
                    if (overallMatch === true && serverNameMatch === true && serverAddressMatch === true) {
                        console.log('✅✅✅ SERVER SAYS: ID VALIDATION PASSED (All checks passed)!');
                        resultDiv.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> <strong>Match</strong></div>';
                        resultDiv.style.display = 'block';
                        return;
                    } else {
                        console.log('❌ SERVER SAYS: ID VALIDATION FAILED');
                        console.log('   overall_match:', overallMatch);
                        console.log('   name_match:', serverNameMatch);
                        console.log('   address_match:', serverAddressMatch);
                        resultDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> <strong>Mismatch</strong></div>';
                        resultDiv.style.display = 'block';
                        return;
                    }
                }
                
                // Fallback to client-side validation if server didn't validate
                console.log('⚠️ No server validation - proceeding with STRICT field-by-field validation');
                
                // Check if we got extracted text from OCR (handle different response formats)
                if (data.success && (data.extracted_text || data.extractedText || data.text || data.data || data.raw_text)) {
                    // Get extracted data from ID (handle different response formats)
                    const extractedData = data.extracted_data || data.extractedData || data.extracted_text || data.extractedText || data.text || data.data || {};
                    const rawText = data.raw_text || '';
                    
                    console.log('=== DETAILED FIELD-BY-FIELD VALIDATION ===');
                    console.log('Extracted data object:', extractedData);
                    console.log('Raw OCR Text:', rawText.substring(0, 300));
                    
                    // Validate ONLY fields that ACTUALLY appear on Philippine National IDs
                    // Based on Philippine National ID format (6 fields only):
                    // ✅ Last Name, First Name, Middle Name, Barangay, City, Province
                    // ❌ Region is NOT on Philippine National IDs
                    
                    console.log('=== VALIDATING ONLY PHILIPPINE NATIONAL ID FIELDS ===');
                    
                    const validationResults = {
                        lastName: validateField(formLastName, extractedData.last_name || extractedData.lastName, rawText, 'Last Name'),
                        firstName: validateField(formFirstName, extractedData.first_name || extractedData.firstName, rawText, 'First Name'),
                        middleName: validateField(formMiddleName, extractedData.middle_name || extractedData.middleName, rawText, 'Middle Name'),
                        province: validateField(formProvince, extractedData.province, rawText, 'Province'),
                        city: validateField(formCity, extractedData.city || extractedData.municipality, rawText, 'City/Municipality'),
                        barangay: validateField(formBarangay, extractedData.barangay, rawText, 'Barangay')
                        // NOTE: Region is NOT on Philippine National IDs - NOT VALIDATED
                    };
                    
                    console.log('Field Validation Results (Philippine ID fields only):', validationResults);
                    console.log('Skipped (not on PH IDs):', {region: 'Not shown', email: 'Never shown', streetAddress: 'Optional'});
                    
                    // Check which REQUIRED fields failed (only those on Philippine IDs)
                    const failedFields = [];
                    if (!validationResults.lastName) failedFields.push('Last Name');
                    if (!validationResults.firstName) failedFields.push('First Name');
                    if (!validationResults.middleName) failedFields.push('Middle Name');
                    if (!validationResults.province) failedFields.push('Province');
                    if (!validationResults.city) failedFields.push('City/Municipality');
                    if (!validationResults.barangay) failedFields.push('Barangay');
                    
                    console.log('=== FINAL VALIDATION RESULTS ===');
                    console.log('Failed Fields:', failedFields);
                    console.log('All Fields Match:', failedFields.length === 0);
                    
                    // ALL required ID fields must match for successful validation
                    if (failedFields.length === 0) {
                        // All ID fields match - SUCCESS
                        console.log('✅ ID Validation PASSED - All Philippine ID fields match EXACTLY');
                        resultDiv.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> <strong>Match</strong></div>';
                    } else {
                        // Some ID fields don't match - MISMATCH
                        console.log('❌ ID Validation FAILED - Field mismatch detected');
                        resultDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> <strong>Mismatch</strong></div>';
                    }
            } else {
                    // OCR failed or no extracted text
                    console.log('❌ ID Validation ERROR:', data);
                    
                    // Real OCR failure - no fallback auto-approval
                    let errorMessage = 'Unable to extract information from ID.';
                    
                    if (data.error) {
                        errorMessage = data.error;
                    } else if (data.message) {
                        errorMessage = data.message;
                    } else if (!data.success) {
                        errorMessage = 'OCR processing failed. Please try again.';
                    } else {
                        errorMessage = 'No text was extracted from the ID image. Please ensure the image is clear and contains readable text.';
                    }
                    
                    resultDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> <strong>Mismatch</strong></div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                console.error('Error message:', error.message);
                if (error.stack) {
                    console.error('Error stack:', error.stack);
                }
                
                // Show user-friendly error message
                resultDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> <strong>Mismatch</strong></div>';
                resultDiv.style.display = 'block';
            });
        }
        
    </script>
</body>
</html>
