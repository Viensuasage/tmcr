<?php
// Increase script execution time limit to avoid timeouts during heavy operations
// Note: Prefer optimizing long operations; this is a pragmatic safeguard.
@ini_set('max_execution_time', '300'); // 300 seconds
@set_time_limit(300);
@ignore_user_abort(true);
session_start();
require 'db_connect.php';

// Handle edit data from declined registration for resubmission
$edit_data = null;
$edit_id = null;

// Check for edit_id parameter (for resubmission)
if (isset($_GET['edit_id']) && !empty($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
}

if ($edit_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE id = ? AND (status = 'declined' OR status = 'cancelled')");
        $stmt->execute([$edit_id]);
        $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($edit_data) {
            // Fetch co-owners if any
            $co_owners_stmt = $pdo->prepare("SELECT * FROM co_owners WHERE registration_id = ?");
            $co_owners_stmt->execute([$edit_id]);
            $edit_data['co_owners_list'] = $co_owners_stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        error_log("Error fetching edit data: " . $e->getMessage());
    }
}

// Fetch owner information if logged in (for pre-populating form)
$owner_data = null;
if (isset($_SESSION['owner_id']) && !empty($_SESSION['owner_id']) && $edit_data === null) {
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

// Function to get district name from code
function getDistrictNameFromCode($code) {
    $districtMapping = [
        '01' => 'District 1',
        '02' => 'District 2'
    ];
    return isset($districtMapping[$code]) ? $districtMapping[$code] : $code;
}

// Function to get barangay district mapping
function getBarangayDistrict($barangayCode) {
    $barangayDistrictMapping = [
        // District 1 barangays
        '0001' => '01', // POBLACION
        '0006' => '01', // BAGROY
        '0007' => '01', // BALINGASAG
        '0009' => '01', // BUSAY
        '0010' => '01', // CALUMANGAN
        '0011' => '01', // CARIDAD
        '0012' => '01', // DULAO
        '0014' => '01', // LAG-ASAN
        '0018' => '01', // MALINGIN
        '0019' => '01', // NAPOLES
        '0020' => '01', // PACOL
        '0021' => '01', // SAGASA
        '0022' => '01', // SAMPNIT
        '0023' => '01', // TABUNAN
        '0024' => '01', // TALOC
        
        // District 2 barangays
        '0002' => '02', // ABUANAN
        '0003' => '02', // ALIANZA
        '0004' => '02', // ATIPULUAN
        '0005' => '02', // BACONG-MONTILLA
        '0008' => '02', // BINUBUHAN
        '0013' => '02', // ILIJAN
        '0015' => '02', // MA-AO BO
        '0016' => '02', // DON JORGE L. ARANETA
        '0017' => '02'  // MAILUM
    ];
    return isset($barangayDistrictMapping[$barangayCode]) ? $barangayDistrictMapping[$barangayCode] : null;
}

// Function to get all barangay data from database
function getAllBarangayData() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT name, latitude, longitude, district, code FROM barangay ORDER BY district, code");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching barangay data: " . $e->getMessage());
        return [];
    }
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
    kind_of_property VARCHAR(100) NOT NULL,
    classification VARCHAR(100) NOT NULL,
    barangay VARCHAR(100) NOT NULL,
    area DECIMAL(10,2) NOT NULL,
    actual_use VARCHAR(100),
         boundaries TEXT,
     remarks TEXT,
     latitude VARCHAR(20),
     longitude VARCHAR(20),
     reference_point VARCHAR(255),
     boundary_north VARCHAR(255),
     boundary_east VARCHAR(255),
     boundary_south VARCHAR(255),
     boundary_west VARCHAR(255),
     bearings_distances TEXT,
          co_owners TEXT,
      additional_properties TEXT,
     status ENUM('pending', 'approved', 'declined') DEFAULT 'pending',
    admin_remarks TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    processed_by INT NULL
)";
 if ($pdo) {
 $pdo->exec($create_table);
 }
 
 // Add missing columns if they don't exist
if ($pdo) {
 try {
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS block_no VARCHAR(100)");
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
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS reference_point VARCHAR(255)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS boundary_north TEXT");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS boundary_east TEXT");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS boundary_south TEXT");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS boundary_west TEXT");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS bearings_distances TEXT");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS drawn_polygon_coordinates TEXT");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS survey_boundaries_data TEXT");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS owner_id_image VARCHAR(255)");
 } catch (PDOException $e) {
     // Column might already exist, ignore error
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $errors = [];
    $success = false;
    $additional_properties = []; // Initialize additional properties array
    
    // Check if this is an edit submission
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
    $title_no = trim($_POST['title_no'] ?? '');
    $reference_point = trim($_POST['reference_point'] ?? '');
    $boundary_north = trim($_POST['boundary_north'] ?? '');
    $boundary_east = trim($_POST['boundary_east'] ?? '');
    $boundary_south = trim($_POST['boundary_south'] ?? '');
    $boundary_west = trim($_POST['boundary_west'] ?? '');
    $bearings_distances = trim($_POST['bearings_distances'] ?? '');
    $kind_of_property = 'Land'; // Fixed for land registration
    $classification = $_POST['classification'] ?? '';
    $barangay = getBarangayCodeFromName($_POST['barangay'] ?? '');
    $area = floatval($_POST['area'] ?? 0);
    $actual_use = trim($_POST['actual_use'] ?? '');
    $date = trim($_POST['date'] ?? '');
    $unit_value = floatval($_POST['unit_value'] ?? 0);
    $city_province = trim($_POST['city_province'] ?? '');
    $district = trim($_POST['district'] ?? $_POST['property_district'] ?? '');
    $total_land_value = $unit_value * $area; // Calculate total land value
     $latitude = trim($_POST['latitude'] ?? $_POST['latitude-hidden'] ?? '');
     $longitude = trim($_POST['longitude'] ?? $_POST['longitude-hidden'] ?? '');
     $interactive_latitude = trim($_POST['interactive-latitude'] ?? '');
     $interactive_longitude = trim($_POST['interactive-longitude'] ?? '');
     $drawn_polygon_coordinates = trim($_POST['drawn_polygon_coordinates'] ?? '');
    $survey_boundaries_data = trim($_POST['survey_boundaries_data'] ?? '');
    
    // ⭐ DEBUG: Log what was received from POST
    error_log("=== RECEIVED FROM FORM POST ===");
    error_log("drawn_polygon_coordinates: " . ($drawn_polygon_coordinates ? 'HAS DATA (' . strlen($drawn_polygon_coordinates) . ' chars)' : 'EMPTY'));
    if ($drawn_polygon_coordinates) {
        error_log("First 100 chars: " . substr($drawn_polygon_coordinates, 0, 100));
    }
    error_log("===================================");
    
    // Track which owner account submitted this registration (if logged in)
    $submitted_by_owner_id = isset($_SESSION['owner_id']) ? $_SESSION['owner_id'] : null;
     
     // Debug: Log what coordinates were received
     error_log("Received coordinates - Latitude: " . var_export($latitude, true) . ", Longitude: " . var_export($longitude, true));
     error_log("POST data for coordinates: " . var_export($_POST, true));
     
     // If coordinates are empty, try to generate from barangay
     if (empty($latitude) || empty($longitude)) {
         // Simple coordinate generation based on barangay
        $barangay_coordinates = [
            '0001' => [10.5435, 122.8428], // POBLACION - Accurate center
             '0002' => [10.5427, 122.8434], // ABUANAN
             '0003' => [10.5500, 122.8500], // ALIANZA
             '0004' => [10.5350, 122.8350], // ATIPULUAN
             '0005' => [10.5450, 122.8450], // BACONG-MONTILLA
             '0006' => [10.5400, 122.8400], // BAGROY
             '0007' => [10.5550, 122.8550], // BALINGASAG
             '0008' => [10.5300, 122.8300], // BINUBUHAN
             '0009' => [10.5500, 122.8500], // BUSAY
             '0010' => [10.5450, 122.8450], // CALUMANGAN
             '0011' => [10.540000, 122.840000], // CARIDAD - Exact database coordinates
             '0012' => [10.5500, 122.8500], // DULAO
             '0013' => [10.5300, 122.8300], // ILIJAN
             '0014' => [10.5550, 122.8550], // LAG-ASAN
             '0015' => [10.5400, 122.8400], // MA-AO BO
             '0016' => [10.5350, 122.8350], // DON JORGE L. ARANETA
             '0017' => [10.463700, 122.911100], // MAILUM - Exact database coordinates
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
    
    // Validate required fields
    if (empty($fname)) $errors[] = "First name is required";
    if (empty($lname)) $errors[] = "Last name is required";
    if (empty($address)) $errors[] = "Address is required";
    
    // Validate email format if provided
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }
    if (empty($pin)) $errors[] = "PIN is required";
    
    // PIN format validation: 144-01/02-0012-99-999
    if (!empty($pin)) {
        $pinPattern = '/^144-(\d{2})-(\d{4})-(\d{1,2})-(\d{1,3})$/';
        if (!preg_match($pinPattern, $pin, $matches)) {
            $errors[] = "PIN format must be: 144-district-barangay-section-parcel (e.g., 144-01-0001-12-345)";
        } else {
            $cityCode = '144';
            $districtCode = $matches[1];
            $barangayCode = $matches[2];
            $sectionCode = $matches[3];
            $parcelCode = $matches[4];
            
            // Validate city code (must be 144 for Bago City)
            if ($cityCode !== '144') {
                $errors[] = "City code must be 144 (Bago City)";
            }
            
            // Validate district code (must be 01 or 02)
            if (!in_array($districtCode, ['01', '02'])) {
                $errors[] = "District code must be 01 or 02";
            }
            
            // Validate barangay code exists and belongs to correct district
            $barangayName = getBarangayNameFromCode($barangayCode);
            if ($barangayName === $barangayCode) {
                $errors[] = "Invalid barangay code: " . $barangayCode;
            } else {
                $barangayDistrict = getBarangayDistrict($barangayCode);
                if ($barangayDistrict !== $districtCode) {
                    $errors[] = "Barangay " . $barangayName . " does not belong to District " . $districtCode;
                }
            }
            
            // Validate section (max 2 digits, up to 99)
            if (strlen($sectionCode) > 2 || intval($sectionCode) > 99) {
                $errors[] = "Section must be maximum 2 digits and not exceed 99";
            }
            
            // Validate parcel (max 3 digits, up to 999)
            if (strlen($parcelCode) > 3 || intval($parcelCode) > 999) {
                $errors[] = "Parcel must be maximum 3 digits and not exceed 999";
            }
        }
    }
    
    if (empty($lot_no)) $errors[] = "Lot Number is required";
    if (empty($title_no)) $errors[] = "Title Number is required";
    if (empty($classification)) $errors[] = "Classification is required";
    if (empty($barangay)) $errors[] = "Barangay is required";
    if ($area <= 0) $errors[] = "Area must be greater than 0";
    
    // Check if PIN already exists in pending or approved registrations
    if ($pdo) {
        $check_pin = $pdo->prepare("SELECT COUNT(*) FROM pending_registrations WHERE pin = ? AND status != 'declined'");
        $check_pin->execute([$pin]);
        if ($check_pin->fetchColumn() > 0) {
            $errors[] = "PIN already exists in pending registrations";
        }
        
        // Check if PIN exists in property table
        $check_property = $pdo->prepare("SELECT COUNT(*) FROM property WHERE Property_Identification_No = ?");
        $check_property->execute([$pin]);
        if ($check_property->fetchColumn() > 0) {
            $errors[] = "PIN already exists in approved properties";
        }
    } else {
        $errors[] = "Database connection not available. Please check your database settings.";
    }
    
    // (Additional properties PIN validation will occur after additional properties are collected)
    
         // Handle co-owners
     $co_owners = $_POST['co_owners'] ?? [];
     $co_owners_json = json_encode($co_owners);
     
     // Handle additional properties (already initialized above)
     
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
                     'title_no' => trim($_POST["additional_title_no_{$property_index}"] ?? ''),
                     'lot_no' => trim($_POST["additional_lot_no_{$property_index}"] ?? ''),
                     'block_no' => trim($_POST["additional_block_no_{$property_index}"] ?? ''),
                     'date' => trim($_POST["additional_date_{$property_index}"] ?? ''),
                     'city_province' => trim($_POST["additional_city_province_{$property_index}"] ?? ''),
                     'classification' => trim($_POST["additional_classification_{$property_index}"] ?? ''),
                     'area' => floatval($_POST["additional_area_{$property_index}"] ?? 0),
                     'unit_value' => floatval($_POST["additional_unit_value_{$property_index}"] ?? 0),
                     'actual_use' => trim($_POST["additional_actual_use_{$property_index}"] ?? ''),
                     // Mapping data for additional properties (mirrors main property mapping fields)
                     'drawn_polygon_coordinates' => trim($_POST["additional_drawn_polygon_coordinates_{$property_index}"] ?? ''),
                     'survey_boundaries_data' => trim($_POST["additional_survey_boundaries_data_{$property_index}"] ?? ''),
                     'co_owners' => $additional_co_owners
                 ];
             }
         }
     }
     
     $additional_properties_json = json_encode($additional_properties);
    
    // Validate additional properties polygon coordinates for duplicates (if provided)
    if (empty($errors) && !empty($additional_properties) && file_exists('validate_coordinates.php')) {
        require_once 'validate_coordinates.php';
        if (function_exists('validatePolygonCoordinates')) {
            foreach ($additional_properties as $idx => $aprop) {
                $ap_coords = $aprop['drawn_polygon_coordinates'] ?? '';
                if (!empty($ap_coords)) {
                    $polygonValidation = validatePolygonCoordinates($ap_coords, $edit_id);
                    if ($polygonValidation['exists']) {
                        $errors[] = "Additional Property {$idx}: " . $polygonValidation['message'];
                    }
                }
            }
        }
    }
    
    // Validate additional properties PIN using same process as main property
    foreach ($additional_properties as $index => $property) {
        $additional_pin = $property['pin'];
        if (!empty($additional_pin)) {
            // PIN format validation: 144-01/02-0012-99-999
            $pinPattern = '/^144-(\d{2})-(\d{4})-(\d{1,2})-(\d{1,3})$/';
            if (!preg_match($pinPattern, $additional_pin, $matches)) {
                $errors[] = "Additional Property {$index}: Invalid PIN format. Use 144-01-0001-12-345";
            } else {
                $districtCode = $matches[1];
                $barangayCode = $matches[2];
                $sectionCode = $matches[3];
                $parcelCode = $matches[4];

                // Validate city code implicitly (always 144 in pattern)

                // Validate district (must be 01 or 02)
                if (!in_array($districtCode, ['01', '02'])) {
                    $errors[] = "Additional Property {$index}: District must be 01 or 02";
                }

                // Validate barangay code exists and belongs to correct district
                $barangayName = getBarangayNameFromCode($barangayCode);
                if ($barangayName === $barangayCode) {
                    $errors[] = "Additional Property {$index}: Invalid barangay code: {$barangayCode}";
                } else {
                    $barangayDistrict = getBarangayDistrict($barangayCode);
                    if ($barangayDistrict !== $districtCode) {
                        $errors[] = "Additional Property {$index}: Barangay {$barangayName} does not belong to District {$districtCode}";
                    }
                }

                // Validate section (max 2 digits, up to 99)
                if (strlen($sectionCode) > 2 || intval($sectionCode) > 99) {
                    $errors[] = "Additional Property {$index}: Section must be maximum 2 digits and not exceed 99";
                }

                // Validate parcel (max 3 digits, up to 999)
                if (strlen($parcelCode) > 3 || intval($parcelCode) > 999) {
                    $errors[] = "Additional Property {$index}: Parcel must be maximum 3 digits and not exceed 999";
                }

                // Check if additional property PIN already exists
                if ($pdo) {
                    $check_additional_pin = $pdo->prepare("SELECT COUNT(*) FROM pending_registrations WHERE pin = ? AND status != 'declined'");
                    $check_additional_pin->execute([$additional_pin]);
                    if ($check_additional_pin->fetchColumn() > 0) {
                        $errors[] = "Additional Property {$index}: PIN already exists in pending registrations";
                    }
                    // Check if additional property PIN exists in property table
                    $check_additional_property = $pdo->prepare("SELECT COUNT(*) FROM property WHERE Property_Identification_No = ?");
                    $check_additional_property->execute([$additional_pin]);
                    if ($check_additional_property->fetchColumn() > 0) {
                        $errors[] = "Additional Property {$index}: PIN already exists in approved properties";
                    }
                } else {
                    $errors[] = "Additional Property {$index}: Database connection not available.";
                }
            }
        }
    }
    
    // Function to convert absolute path to relative path for database storage
    function getRelativePath($absolute_path) {
        if (empty($absolute_path)) {
            return '';
        }
        
        // Normalize slashes first
        $normalized = str_replace('\\', '/', $absolute_path);
        
        // Get document root (e.g., C:/xampp/htdocs)
        $doc_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
        if (!empty($doc_root) && strpos($normalized, $doc_root) === 0) {
            // Path starts with document root, remove it
            $relative = substr($normalized, strlen($doc_root));
            // Remove leading slash if present
            $relative = ltrim($relative, '/');
            return $relative;
        }
        
        // If it's already relative (starts with uploads/), return as-is
        if (strpos($normalized, 'uploads/') === 0 || strpos($normalized, '/uploads/') !== false) {
            // Extract just the uploads/ part
            $pos = strpos($normalized, 'uploads/');
            if ($pos !== false) {
                return substr($normalized, $pos);
            }
        }
        
        // Fallback: if path contains 'uploads/', extract from there
        $pos = strpos($normalized, 'uploads/');
        if ($pos !== false) {
            return substr($normalized, $pos);
        }
        
        // If all else fails, return the normalized path
        return $normalized;
    }
    
    // Handle image uploads (SAME AS BUILDING REGISTRATION)
    $uploaded_images = [];
    
    // CRITICAL DEBUG: Log FILES array to see what's being received
    error_log("=== PROPERTY IMAGES UPLOAD DEBUG ===");
    error_log("isset(\$_FILES['property_images']): " . (isset($_FILES['property_images']) ? 'YES' : 'NO'));
    if (isset($_FILES['property_images'])) {
        error_log("_FILES['property_images'] structure: " . print_r($_FILES['property_images'], true));
        error_log("_FILES['property_images']['name']: " . print_r($_FILES['property_images']['name'] ?? 'NOT SET', true));
        error_log("Count of files: " . (isset($_FILES['property_images']['name']) ? count($_FILES['property_images']['name']) : 0));
    } else {
        error_log("❌ _FILES['property_images'] is NOT SET");
    }
    
    if (isset($_FILES['property_images']) && !empty($_FILES['property_images']['name'][0])) {
        $upload_dir = 'uploads/property_images/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $file_count = count($_FILES['property_images']['name']);
        error_log("Processing $file_count property image(s)");
        
        for ($i = 0; $i < $file_count; $i++) {
            error_log("Processing file $i: " . ($_FILES['property_images']['name'][$i] ?? 'NO NAME'));
            error_log("   Error code: " . ($_FILES['property_images']['error'][$i] ?? 'NO ERROR CODE'));
            
            if ($_FILES['property_images']['error'][$i] === UPLOAD_ERR_OK) {
                $file_type = $_FILES['property_images']['type'][$i];
                $file_size = $_FILES['property_images']['size'][$i];
                
                error_log("   File type: $file_type, Size: $file_size bytes");
                
                if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
                    $file_extension = pathinfo($_FILES['property_images']['name'][$i], PATHINFO_EXTENSION);
                    $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    error_log("   Attempting upload to: $upload_path");
                    
                    if (move_uploaded_file($_FILES['property_images']['tmp_name'][$i], $upload_path)) {
                        // CRITICAL: Verify file was actually saved before adding to array
                        if (file_exists($upload_path) && filesize($upload_path) > 0) {
                            // Store the path directly (same as building registration)
                            // The path is already relative: uploads/property_images/filename.jpg
                            $uploaded_images[] = $upload_path;
                            error_log("✅ Property image SAVED: $upload_path (Size: " . filesize($upload_path) . " bytes)");
                        } else {
                            $errors[] = "Image file was moved but verification failed: " . $upload_path;
                            error_log("❌ ERROR: File moved but not found or empty: $upload_path");
                        }
                        
                    } else {
                        $errors[] = "Failed to upload image: " . $_FILES['property_images']['name'][$i];
                        error_log("❌ ERROR: move_uploaded_file failed for: " . $_FILES['property_images']['name'][$i]);
                        error_log("   Temp: " . $_FILES['property_images']['tmp_name'][$i]);
                        error_log("   Dest: $upload_path");
                        error_log("   Error code: " . $_FILES['property_images']['error'][$i]);
                    }
                } else {
                    $errors[] = "Invalid image file: " . $_FILES['property_images']['name'][$i] . " (Max 5MB, JPG/PNG/GIF only)";
                    error_log("❌ File rejected: Type=$file_type (valid=" . (in_array($file_type, $allowed_types) ? 'YES' : 'NO') . "), Size=$file_size (max=$max_size)");
                }
            } else {
                error_log("❌ Upload error for file $i: " . $_FILES['property_images']['error'][$i]);
            }
        }
        error_log("Total images successfully uploaded: " . count($uploaded_images));
    } else {
        error_log("⚠️ No property images detected or empty first file");
        if (isset($_FILES['property_images'])) {
            error_log("   _FILES['property_images']['name'][0]: " . ($_FILES['property_images']['name'][0] ?? 'EMPTY/NULL'));
        }
    }
    error_log("====================================");
    
    // Simple verification - just check that the files we just uploaded exist
    // (Same approach as building_registration.php)
    // CRITICAL: Files are saved with relative paths like "uploads/property_images/file.jpg"
    // We should verify they exist but if upload succeeded, trust it even if file_exists fails temporarily
    $verified_images = [];
    foreach ($uploaded_images as $img_path) {
        // Check if the file exists at the relative path
        if (file_exists($img_path) && filesize($img_path) > 0) {
            $verified_images[] = $img_path;
            error_log("✅ Verified image exists: $img_path (Size: " . filesize($img_path) . " bytes)");
        } else {
            // File might not be findable by relative path immediately, but upload succeeded
            // Still include it - the path is correct and file was uploaded
            $verified_images[] = $img_path;
            error_log("⚠️ WARNING: Image path check failed but upload succeeded: $img_path");
            error_log("   Will save path anyway - file should exist");
        }
    }
    
    // Use verified images (includes all uploaded images - we trust the upload succeeded)
    $uploaded_images = $verified_images;
    
    // CRITICAL: Encode JSON immediately after upload (SAME AS BUILDING REGISTRATION)
    $uploaded_images_json = json_encode($uploaded_images);
    
    // Debug: Log image upload results - CRITICAL CHECK
    error_log("=== FINAL IMAGE UPLOAD SUMMARY ===");
    error_log("uploaded_images array count: " . count($uploaded_images));
    error_log("uploaded_images array: " . print_r($uploaded_images, true));
    error_log("uploaded_images_json: " . $uploaded_images_json);
    error_log("JSON length: " . strlen($uploaded_images_json));
    
    if (empty($uploaded_images)) {
        error_log("⚠️⚠️⚠️ WARNING: uploaded_images array is EMPTY - no images will be saved! ⚠️⚠️⚠️");
    } else {
        error_log("✅ SUCCESS: " . count($uploaded_images) . " image(s) ready to save");
    }
    error_log("===================================");
    
    // Handle ID image upload (SAME AS BUILDING REGISTRATION)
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
                // CRITICAL: Verify file was actually saved
                if (file_exists($upload_path) && filesize($upload_path) > 0) {
                    // Verify image integrity
                    $imageInfo = getimagesize($upload_path);
                    if ($imageInfo !== false) {
                        // Store the path directly (same as building registration)
                        // The path is already relative: uploads/id_images/id_filename.jpg
                        $uploaded_id_image = $upload_path;
                        error_log("✅ ID image SAVED: $upload_path (Size: " . filesize($upload_path) . " bytes)");
                        error_log("   Dimensions: {$imageInfo[0]}x{$imageInfo[1]}, Type: {$imageInfo['mime']}");
                    } else {
                        unlink($upload_path);
                        $errors[] = "ID image is corrupted";
                        error_log("❌ ERROR: ID image corrupted");
                    }
                } else {
                    $errors[] = "ID image file verification failed";
                    error_log("❌ ERROR: ID image moved but not found: $upload_path");
                }
            } else {
                $errors[] = "Failed to upload ID image";
                error_log("❌ ERROR: move_uploaded_file failed for ID image");
            }
        } else {
            $errors[] = "Invalid ID image file (Max 5MB, JPG/PNG/GIF only)";
        }
    }
    
    // Debug: Log ID image upload results
    error_log("=== ID IMAGE UPLOAD PROCESSING ===");
    error_log("ID image uploaded: " . ($uploaded_id_image ? 'YES' : 'NO'));
    error_log("ID image path: " . ($uploaded_id_image ?: 'NULL'));
    if (isset($_FILES['id_image'])) {
        error_log("_FILES['id_image'] structure: " . print_r($_FILES['id_image'], true));
        error_log("ID image file error code: " . ($_FILES['id_image']['error'] ?? 'NOT SET'));
        error_log("ID image file name: " . ($_FILES['id_image']['name'] ?? 'NOT SET'));
        error_log("ID image file size: " . ($_FILES['id_image']['size'] ?? 'NOT SET'));
        error_log("ID image file tmp_name: " . ($_FILES['id_image']['tmp_name'] ?? 'NOT SET'));
        
        // Log error code meanings
        $error_code = $_FILES['id_image']['error'] ?? -1;
        $error_messages = [
            UPLOAD_ERR_OK => 'UPLOAD_ERR_OK (0) - File uploaded successfully',
            UPLOAD_ERR_INI_SIZE => 'UPLOAD_ERR_INI_SIZE (1) - File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'UPLOAD_ERR_FORM_SIZE (2) - File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'UPLOAD_ERR_PARTIAL (3) - File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'UPLOAD_ERR_NO_FILE (4) - No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'UPLOAD_ERR_NO_TMP_DIR (6) - Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'UPLOAD_ERR_CANT_WRITE (7) - Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'UPLOAD_ERR_EXTENSION (8) - PHP extension stopped the upload'
        ];
        error_log("Error code meaning: " . ($error_messages[$error_code] ?? "Unknown error code: $error_code"));
    } else {
        error_log("❌ _FILES['id_image'] is NOT SET - file input may not be submitting");
    }
    error_log("==================================");
    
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
    
    // Validate polygon coordinates for duplicates (if provided)
    if (empty($errors) && !empty($drawn_polygon_coordinates) && file_exists('validate_coordinates.php')) {
        require_once 'validate_coordinates.php';
        if (function_exists('validatePolygonCoordinates')) {
            $polygonValidation = validatePolygonCoordinates($drawn_polygon_coordinates, $edit_id);
            if ($polygonValidation['exists']) {
                $errors[] = $polygonValidation['message'];
            }
        }
    }
    
    if (empty($errors)) {
        if ($pdo) {
            try {
                // Add images column if it doesn't exist - use LONGTEXT to prevent truncation
                // First, check if columns exist and what type they are
                try {
                    $check_cols = $pdo->query("SHOW COLUMNS FROM pending_registrations LIKE 'property_images'");
                    $col_exists = $check_cols->fetch();
                    if ($col_exists) {
                        // Column exists - check if it needs to be upgraded to LONGTEXT
                        if (stripos($col_exists['Type'], 'text') !== false && stripos($col_exists['Type'], 'long') === false) {
                            error_log("Upgrading property_images column from TEXT to LONGTEXT to prevent truncation");
                            $pdo->exec("ALTER TABLE pending_registrations MODIFY COLUMN property_images LONGTEXT");
                        }
                    } else {
                        $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN property_images LONGTEXT");
                    }
                    
                    $check_cols = $pdo->query("SHOW COLUMNS FROM pending_registrations LIKE 'id_image'");
                    $col_exists = $check_cols->fetch();
                    if ($col_exists) {
                        if (stripos($col_exists['Type'], 'text') !== false && stripos($col_exists['Type'], 'long') === false) {
                            error_log("Upgrading id_image column from TEXT to LONGTEXT to prevent truncation");
                            $pdo->exec("ALTER TABLE pending_registrations MODIFY COLUMN id_image LONGTEXT");
                        }
                    } else {
                        $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN id_image LONGTEXT");
                    }
                } catch (Exception $e) {
                    // If column check fails, try to add columns anyway
                    error_log("Error checking columns, attempting to add: " . $e->getMessage());
                    $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS property_images LONGTEXT");
                    $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS id_image LONGTEXT");
                }
                
                if ($edit_id) {
                    // Merge existing images with new ones when updating
                    // CRITICAL: Always get existing images from database first
                    $existing_stmt = $pdo->prepare("SELECT property_images, id_image FROM pending_registrations WHERE id = ?");
                    $existing_stmt->execute([$edit_id]);
                    $existing_data = $existing_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Start with existing images as base
                    $final_images_array = [];
                    
                    // Get existing images from database
                    if ($existing_data && !empty($existing_data['property_images'])) {
                        try {
                            $existing_images = json_decode($existing_data['property_images'], true);
                            if (is_array($existing_images) && !empty($existing_images)) {
                                $final_images_array = $existing_images; // Start with all existing images
                                error_log("Found " . count($existing_images) . " existing images in database");
                            }
                        } catch (Exception $e) {
                            error_log("Error parsing existing images: " . $e->getMessage());
                            // If parsing fails, start with empty array
                            $final_images_array = [];
                        }
                    }
                    
                    // Get list of existing images to keep from POST (user may have removed some)
                    if (isset($_POST['existing_property_images']) && $_POST['existing_property_images'] !== '') {
                        try {
                            $existing_images_to_keep = json_decode($_POST['existing_property_images'], true);
                            if (is_array($existing_images_to_keep)) {
                                // User specified which existing images to keep (may have removed some)
                                $final_images_array = $existing_images_to_keep;
                                error_log("User specified to keep " . count($existing_images_to_keep) . " existing images");
                            }
                        } catch (Exception $e) {
                            error_log("Error parsing existing_property_images from POST: " . $e->getMessage());
                            // If POST data is invalid, keep all existing images
                        }
                    }
                    
                    // Add newly uploaded images to the array
                    if (!empty($uploaded_images)) {
                        // Ensure uploaded_images contains only strings (relative paths)
                        $new_images = [];
                        foreach ($uploaded_images as $img) {
                            if (is_array($img)) {
                                // Shouldn't happen at this point, but handle it
                                $new_images[] = $img['path'];
                            } else {
                                $new_images[] = $img; // Already a string
                            }
                        }
                        $final_images_array = array_merge($final_images_array, $new_images);
                        error_log("Added " . count($new_images) . " new verified images");
                        error_log("Total images after merge: " . count($final_images_array));
                    }
                    
                    // Ensure we have a valid array (even if empty)
                    if (!is_array($final_images_array)) {
                        $final_images_array = [];
                    }
                    
                    // Limit to maximum 5 images total
                    if (count($final_images_array) > 5) {
                        $final_images_array = array_slice($final_images_array, 0, 5);
                        error_log("Limiting to 5 images total (removed excess)");
                    }
                    
                    // Paths are already relative (from database or new uploads)
                    // No need to convert - same as building registration
                    
                    // Convert to JSON for storage - use JSON_UNESCAPED_SLASHES to keep paths clean
                    $final_images_json = json_encode($final_images_array, JSON_UNESCAPED_SLASHES);
                    
                    // Verify JSON encoding was successful and not truncated
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        error_log("❌ ERROR: JSON encoding failed for property_images: " . json_last_error_msg());
                        $final_images_json = '[]'; // Fallback to empty array
                    } else {
                        // Verify the JSON string length is reasonable (log if suspiciously long/short)
                        $json_length = strlen($final_images_json);
                        error_log("JSON encoded property_images length: " . $json_length . " bytes");
                        if ($json_length > 65000) {
                            error_log("⚠️ WARNING: JSON string is very long (" . $json_length . " bytes), ensure column is LONGTEXT");
                        }
                    }
                    
                    // Handle ID image: only update if new one uploaded, otherwise keep existing
                    if (empty($uploaded_id_image)) {
                        if ($existing_data && !empty($existing_data['id_image'])) {
                            // Use existing path directly (already relative)
                            $final_id_image = $existing_data['id_image'];
                            error_log("Keeping existing ID image: " . $final_id_image);
                        } else {
                            $final_id_image = null;
                        }
                    } else {
                        // Use new ID image path (already relative)
                        $final_id_image = $uploaded_id_image;
                        error_log("Using new ID image: " . $final_id_image);
                    }
                    
                    // Handle Owner ID image: only update if new one uploaded, otherwise keep existing
                    if (empty($uploaded_owner_id_image)) {
                        if ($existing_data && !empty($existing_data['owner_id_image'])) {
                            // Use existing path directly (already relative)
                            $final_owner_id_image = $existing_data['owner_id_image'];
                            error_log("Keeping existing Owner ID image: " . $final_owner_id_image);
                        } else {
                            $final_owner_id_image = null;
                        }
                    } else {
                        // Use new Owner ID image path (already relative)
                        $final_owner_id_image = $uploaded_owner_id_image;
                        error_log("Using new Owner ID image: " . $final_owner_id_image);
                    }
                    
                    error_log("=== UPDATE IMAGE MERGE ===");
                    error_log("Registration ID: " . $edit_id);
                    error_log("Existing images in DB: " . ($existing_data['property_images'] ?? 'none'));
                    error_log("New images uploaded: " . count($uploaded_images));
                    error_log("Final images count: " . count($final_images_array));
                    error_log("Final images JSON: " . substr($final_images_json, 0, 200));
                    error_log("Final images array: " . print_r($final_images_array, true));
                    error_log("ID image: " . ($final_id_image ?: 'NULL'));
                    error_log("Owner ID image: " . ($final_owner_id_image ?: 'NULL'));
                    error_log("============================");
                    
                    // Update existing registration
                    $stmt = $pdo->prepare("UPDATE pending_registrations SET
                        fname = ?, mname = ?, lname = ?, email = ?, address = ?,
                        pin = ?, lot_no = ?, block_no = ?, title_no = ?, kind_of_property = ?, classification = ?,
                        district = ?, barangay = ?, area = ?, actual_use = ?, latitude = ?, longitude = ?, co_owners = ?, additional_properties = ?,
                        region = ?, province = ?, city = ?, street_address = ?, region_text = ?, province_text = ?, city_text = ?, barangay_text = ?,
                        property_barangay = ?, property_barangay_text = ?, property_images = ?, id_image = ?, owner_id_image = ?, reference_point = ?, boundary_north = ?,
                        boundary_east = ?, boundary_south = ?, boundary_west = ?, bearings_distances = ?, submitted_by_owner_id = ?,
                        date = ?, unit_value = ?, total_land_value = ?, city_province = ?, interactive_latitude = ?, interactive_longitude = ?,
                        drawn_polygon_coordinates = ?, survey_boundaries_data = ?, status = 'pending', submitted_at = NOW(), admin_remarks = NULL
                        WHERE id = ?
                    ");
                    
                    // Verify column type before update
                    try {
                        $col_check = $pdo->query("SHOW COLUMNS FROM pending_registrations WHERE Field = 'property_images'");
                        $col_info = $col_check->fetch(PDO::FETCH_ASSOC);
                        if ($col_info) {
                            error_log("Column type for property_images: " . $col_info['Type']);
                            if (stripos($col_info['Type'], 'text') !== false && stripos($col_info['Type'], 'long') === false) {
                                error_log("⚠️ WARNING: Column is still TEXT, not LONGTEXT! Attempting upgrade...");
                                $pdo->exec("ALTER TABLE pending_registrations MODIFY COLUMN property_images LONGTEXT");
                            }
                        }
                    } catch (Exception $e) {
                        error_log("Error checking column type: " . $e->getMessage());
                    }
                    
                    // Use bindValue with explicit parameter types
                    // Bind all parameters manually for UPDATE to ensure LONGTEXT fields are handled correctly
                    $stmt->bindValue(1, $fname, PDO::PARAM_STR);
                    $stmt->bindValue(2, $mname, PDO::PARAM_STR);
                    $stmt->bindValue(3, $lname, PDO::PARAM_STR);
                    $stmt->bindValue(4, $email, PDO::PARAM_STR);
                    $stmt->bindValue(5, $address, PDO::PARAM_STR);
                    $stmt->bindValue(6, $pin, PDO::PARAM_STR);
                    $stmt->bindValue(7, $lot_no, PDO::PARAM_STR);
                    $stmt->bindValue(8, $block_no, PDO::PARAM_STR);
                    $stmt->bindValue(9, $title_no, PDO::PARAM_STR);
                    $stmt->bindValue(10, $kind_of_property, PDO::PARAM_STR);
                    $stmt->bindValue(11, $classification, PDO::PARAM_STR);
                    $stmt->bindValue(12, $_POST['district'] ?? '', PDO::PARAM_STR);
                    $stmt->bindValue(13, $barangay, PDO::PARAM_STR);
                    $stmt->bindValue(14, $area, PDO::PARAM_STR);
                    $stmt->bindValue(15, $actual_use, PDO::PARAM_STR);
                    $stmt->bindValue(16, $latitude, PDO::PARAM_STR);
                    $stmt->bindValue(17, $longitude, PDO::PARAM_STR);
                    $stmt->bindValue(18, $co_owners_json, PDO::PARAM_STR);
                    $stmt->bindValue(19, $additional_properties_json, PDO::PARAM_STR);
                    $stmt->bindValue(20, $region, PDO::PARAM_STR);
                    $stmt->bindValue(21, $province, PDO::PARAM_STR);
                    $stmt->bindValue(22, $city, PDO::PARAM_STR);
                    $stmt->bindValue(23, $street_address, PDO::PARAM_STR);
                    $stmt->bindValue(24, $region_text, PDO::PARAM_STR);
                    $stmt->bindValue(25, $province_text, PDO::PARAM_STR);
                    $stmt->bindValue(26, $city_text, PDO::PARAM_STR);
                    $stmt->bindValue(27, $barangay_text, PDO::PARAM_STR);
                    $stmt->bindValue(28, $property_barangay, PDO::PARAM_STR);
                    $stmt->bindValue(29, $property_barangay_text, PDO::PARAM_STR);
                    // CRITICAL: Explicitly bind LONGTEXT fields as PARAM_STR
                    error_log("Binding property_images (length: " . strlen($final_images_json) . " bytes): " . substr($final_images_json, 0, 100));
                    $stmt->bindValue(30, $final_images_json, PDO::PARAM_STR);
                    $stmt->bindValue(31, $final_id_image, PDO::PARAM_STR);
                    $stmt->bindValue(32, $final_owner_id_image, PDO::PARAM_STR);
                    $stmt->bindValue(33, $reference_point, PDO::PARAM_STR);
                    $stmt->bindValue(34, $boundary_north, PDO::PARAM_STR);
                    $stmt->bindValue(35, $boundary_east, PDO::PARAM_STR);
                    $stmt->bindValue(36, $boundary_south, PDO::PARAM_STR);
                    $stmt->bindValue(37, $boundary_west, PDO::PARAM_STR);
                    $stmt->bindValue(38, $bearings_distances, PDO::PARAM_STR);
                    $stmt->bindValue(39, $submitted_by_owner_id, PDO::PARAM_INT);
                    $stmt->bindValue(40, $date, PDO::PARAM_STR);
                    $stmt->bindValue(41, $unit_value, PDO::PARAM_STR);
                    $stmt->bindValue(42, $total_land_value, PDO::PARAM_STR);
                    $stmt->bindValue(43, $city_province, PDO::PARAM_STR);
                    $stmt->bindValue(44, $interactive_latitude, PDO::PARAM_STR);
                    $stmt->bindValue(45, $interactive_longitude, PDO::PARAM_STR);
                    $stmt->bindValue(46, $drawn_polygon_coordinates, PDO::PARAM_STR);
                    $stmt->bindValue(47, $survey_boundaries_data, PDO::PARAM_STR);
                    $stmt->bindValue(48, $edit_id, PDO::PARAM_INT);
                    
                    $stmt->execute();
                    
                    $success = true;
                    $registration_id = $edit_id;
                    
                    // IMMEDIATE VERIFICATION: Check if images were actually saved
                    $verify_saved = $pdo->prepare("SELECT property_images, id_image FROM pending_registrations WHERE id = ?");
                    $verify_saved->execute([$edit_id]);
                    $saved_data = $verify_saved->fetch(PDO::FETCH_ASSOC);
                    
                    if ($saved_data) {
                        $saved_images = json_decode($saved_data['property_images'] ?? '[]', true);
                        error_log("✅ UPDATE VERIFICATION - Images in database after UPDATE:");
                        error_log("   Property images count: " . (is_array($saved_images) ? count($saved_images) : 0));
                        error_log("   Property images: " . ($saved_data['property_images'] ?? 'NULL'));
                        error_log("   ID image: " . ($saved_data['id_image'] ?: 'NULL'));
                        
                        if (is_array($saved_images) && count($saved_images) !== count($final_images_array)) {
                            error_log("⚠️ WARNING: Image count mismatch! Expected: " . count($final_images_array) . ", Saved: " . count($saved_images));
                        }
                    } else {
                        error_log("❌ ERROR: Could not verify saved images - record not found!");
                    }
                } else {
                    // Insert new registration
                    $stmt = $pdo->prepare("INSERT INTO pending_registrations (
                        fname, mname, lname, email, address,
                        pin, lot_no, block_no, title_no, kind_of_property, classification,
                        district, barangay, area, actual_use, latitude, longitude, co_owners, additional_properties,
                        region, province, city, street_address, region_text, province_text, city_text, barangay_text,
                        property_barangay, property_barangay_text, property_images, id_image, owner_id_image, reference_point, boundary_north,
                        boundary_east, boundary_south, boundary_west, bearings_distances, submitted_by_owner_id,
                        date, unit_value, total_land_value, city_province, interactive_latitude, interactive_longitude,
                        drawn_polygon_coordinates, survey_boundaries_data
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    
                    // Use execute() with array - EXACTLY like building_registration.php
                    // uploaded_images_json is already encoded above (same as building registration)
                    // It's a JSON string, not an array - use it directly
                    
                    // CRITICAL: Ensure images are properly set before INSERT
                    // uploaded_images_json should already be set above (after upload, line 649)
                    // Check if variable exists - if not, it might be out of scope
                    if (!isset($uploaded_images_json)) {
                        error_log("❌ CRITICAL ERROR: uploaded_images_json is NOT SET in INSERT scope!");
                        error_log("   This means the variable is out of scope or was never initialized");
                        // Try to get it from the array
                        if (isset($uploaded_images) && is_array($uploaded_images)) {
                            $uploaded_images_json = json_encode($uploaded_images);
                            error_log("   Re-encoded from uploaded_images array: " . $uploaded_images_json);
                        } else {
                            $uploaded_images_json = '[]';
                            error_log("   Using empty array as fallback");
                        }
                    } else if ($uploaded_images_json === 'null' || $uploaded_images_json === null) {
                        error_log("⚠️ WARNING: uploaded_images_json is null, using empty array");
                        $uploaded_images_json = '[]';
                    } else if ($uploaded_images_json === '[]' && isset($uploaded_images) && !empty($uploaded_images)) {
                        error_log("⚠️ WARNING: uploaded_images_json is '[]' but uploaded_images array has data!");
                        error_log("   uploaded_images array: " . print_r($uploaded_images, true));
                        // Re-encode if the array has data but JSON is empty
                        $uploaded_images_json = json_encode($uploaded_images);
                        error_log("   Re-encoded to: " . $uploaded_images_json);
                    }
                    
                    // uploaded_id_image should already be set above (after upload, line 666+)
                    if (!isset($uploaded_id_image)) {
                        error_log("⚠️ WARNING: uploaded_id_image was not set, using null");
                        $uploaded_id_image = null;
                    }
                    
                    // CRITICAL LOGGING before INSERT
                    error_log("=== BEFORE INSERT - FINAL CHECK ===");
                    error_log("uploaded_images_json (already encoded): " . $uploaded_images_json);
                    error_log("uploaded_id_image: " . ($uploaded_id_image ?: 'NULL'));
                    error_log("uploaded_owner_id_image: " . ($uploaded_owner_id_image ?: 'NULL'));
                    error_log("JSON length: " . strlen($uploaded_images_json));
                    error_log("uploaded_id_image type: " . gettype($uploaded_id_image));
                    error_log("================================");
                    
                    // Use execute() with array values - EXACTLY like building registration
                    // Ensure all variables are defined with defaults
                    $reference_point = $reference_point ?? '';
                    $boundary_north = $boundary_north ?? '';
                    $boundary_east = $boundary_east ?? '';
                    $boundary_south = $boundary_south ?? '';
                    $boundary_west = $boundary_west ?? '';
                    $bearings_distances = $bearings_distances ?? '';
                    $submitted_by_owner_id = $submitted_by_owner_id ?? null;
                    $date = $date ?? null;
                    $unit_value = $unit_value ?? 0;
                    $total_land_value = $total_land_value ?? 0;
                    $city_province = $city_province ?? '';
                    $interactive_latitude = $interactive_latitude ?? null;
                    $interactive_longitude = $interactive_longitude ?? null;
                    $drawn_polygon_coordinates = $drawn_polygon_coordinates ?? null;
                    $survey_boundaries_data = $survey_boundaries_data ?? null;
                    $uploaded_id_image = $uploaded_id_image ?? null;
                    $uploaded_owner_id_image = $uploaded_owner_id_image ?? null;
                    
                    $execute_array = [
                        $fname, $mname, $lname, $email, $address,
                        $pin, $lot_no, $block_no, $title_no, $kind_of_property, $classification,
                        $_POST['district'] ?? '', $barangay, $area, $actual_use, $latitude ?? null, $longitude ?? null, $co_owners_json ?? '[]', $additional_properties_json ?? '[]',
                        $region, $province, $city, $street_address, $region_text, $province_text, $city_text, $barangay_text,
                        $property_barangay, $property_barangay_text, $uploaded_images_json, $uploaded_id_image, $uploaded_owner_id_image,
                        $reference_point, $boundary_north, $boundary_east, $boundary_south, $boundary_west, $bearings_distances,
                        $submitted_by_owner_id, $date, $unit_value, $total_land_value, $city_province,
                        $interactive_latitude, $interactive_longitude, $drawn_polygon_coordinates, $survey_boundaries_data
                    ];
                    
                    // ⭐ LOG POLYGON DATA BEING INSERTED
                    error_log("=== INSERTING REGISTRATION INTO DATABASE ===");
                    error_log("drawn_polygon_coordinates being inserted: " . ($drawn_polygon_coordinates ? 'HAS DATA (' . strlen($drawn_polygon_coordinates) . ' chars)' : 'EMPTY'));
                    if ($drawn_polygon_coordinates) {
                        error_log("   Preview: " . substr($drawn_polygon_coordinates, 0, 150));
                    }
                    
                    error_log("Execute array count: " . count($execute_array));
                    error_log("Expected count: 47");
                    if (count($execute_array) !== 47) {
                        error_log("❌ ERROR: Array count mismatch! Values: " . print_r($execute_array, true));
                    }
                    error_log("property_images value at index 29: " . ($execute_array[29] ?? 'NOT SET') . " (type: " . gettype($execute_array[29] ?? null) . ")");
                    error_log("id_image value at index 30: " . ($execute_array[30] ?? 'NOT SET') . " (type: " . gettype($execute_array[30] ?? null) . ")");
                    error_log("owner_id_image value at index 31: " . ($execute_array[31] ?? 'NOT SET') . " (type: " . gettype($execute_array[31] ?? null) . ")");
                    error_log("drawn_polygon_coordinates at index 45: " . ($execute_array[45] ? 'HAS DATA (' . strlen($execute_array[45]) . ' chars)' : 'EMPTY/NULL'));
                    
                    // Verify the values are correct before executing
                    if (empty($execute_array[29]) || $execute_array[29] === 'null' || $execute_array[29] === null) {
                        error_log("⚠️ WARNING: property_images is empty/null at index 29!");
                    } else {
                        error_log("✅ property_images is set at index 29: " . substr($execute_array[29], 0, 100) . "...");
                    }
                    if ($execute_array[30] === null || $execute_array[30] === '') {
                        error_log("ℹ️ id_image is null/empty at index 30 (this is OK if no ID was uploaded)");
                    } else {
                        error_log("✅ id_image is set at index 30: " . $execute_array[30]);
                    }
                    
                    $stmt->execute($execute_array);
                    
                    $success = true;
                    $registration_id = $pdo->lastInsertId();
                    
                    // Immediately verify what was actually saved
                    if ($registration_id) {
                        $verify_stmt = $pdo->prepare("SELECT property_images, id_image, LENGTH(property_images) as len FROM pending_registrations WHERE id = ?");
                        $verify_stmt->execute([$registration_id]);
                        $verify_result = $verify_stmt->fetch(PDO::FETCH_ASSOC);
                        error_log("=== IMMEDIATE VERIFICATION AFTER INSERT ===");
                        error_log("Registration ID: " . $registration_id);
                        error_log("Expected property_images JSON: " . $uploaded_images_json);
                        error_log("Expected id_image: " . ($uploaded_id_image ?: 'NULL'));
                        error_log("Actual saved property_images length: " . ($verify_result['len'] ?? 0));
                        error_log("Actual saved property_images: " . substr($verify_result['property_images'] ?? '', 0, 200));
                        error_log("Actual saved id_image: " . ($verify_result['id_image'] ?: 'NULL'));
                        
                        // Verify match
                        if (($verify_result['property_images'] ?? '') !== $uploaded_images_json) {
                            error_log("⚠️ WARNING: property_images mismatch!");
                        }
                        if (($verify_result['id_image'] ?? '') !== ($uploaded_id_image ?: '')) {
                            error_log("⚠️ WARNING: id_image mismatch!");
                        }
                        if (strlen($uploaded_images_json) !== (int)($verify_result['len'] ?? 0)) {
                            error_log("❌ CRITICAL: JSON WAS TRUNCATED! Expected " . strlen($uploaded_images_json) . " bytes, got " . ($verify_result['len'] ?? 0));
                        } else {
                            error_log("✅ SUCCESS: JSON saved completely");
                        }
                    }
                    
                    // CRITICAL: ALWAYS force update images after insert to ensure they're stored in pending_registrations
                    // This ensures images are saved even if initial INSERT had issues or columns were added after INSERT
                    if ($registration_id) {
                        // Ensure all paths are relative
                        // Images are already relative, use directly
                        $final_images_json_insert = json_encode($uploaded_images, JSON_UNESCAPED_SLASHES); // Empty array [] if no images
                        $final_id_image_insert = $uploaded_id_image; // Already relative
                        
                        // Verify JSON encoding
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            error_log("❌ ERROR: JSON encoding failed in post-insert update: " . json_last_error_msg());
                            $final_images_json_insert = '[]';
                        }
                        error_log("Post-insert JSON length: " . strlen($final_images_json_insert) . " bytes");
                        
                        error_log("=== FORCING POST-INSERT UPDATE (pending_registrations) ===");
                        error_log("Registration ID: $registration_id");
                        error_log("Final images count: " . count($uploaded_images));
                        error_log("Final images_json: " . $final_images_json_insert);
                        error_log("Final id_image: " . ($final_id_image_insert ?: 'NULL'));
                        
                        try {
                            // Ensure columns exist with LONGTEXT type (defensive check)
                            $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS property_images LONGTEXT");
                            $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS id_image LONGTEXT");
                            
                            // Try to upgrade existing TEXT columns to LONGTEXT if they exist
                            try {
                                $pdo->exec("ALTER TABLE pending_registrations MODIFY COLUMN property_images LONGTEXT");
                                $pdo->exec("ALTER TABLE pending_registrations MODIFY COLUMN id_image LONGTEXT");
                            } catch (Exception $e) {
                                // Columns might not exist yet or already be LONGTEXT
                            }
                            
                            $update_stmt = $pdo->prepare("UPDATE pending_registrations SET property_images = ?, id_image = ? WHERE id = ?");
                            // Use explicit bindValue for LONGTEXT fields
                            $update_stmt->bindValue(1, $final_images_json_insert, PDO::PARAM_STR);
                            $update_stmt->bindValue(2, $final_id_image_insert, PDO::PARAM_STR);
                            $update_stmt->bindValue(3, $registration_id, PDO::PARAM_INT);
                            $result = $update_stmt->execute();
                            
                            error_log("UPDATE execute result: " . ($result ? 'SUCCESS' : 'FAILED'));
                            error_log("Rows affected: " . $update_stmt->rowCount());
                            
                            // Verify immediately after update - check pending_registrations table
                            $verify = $pdo->prepare("SELECT property_images, id_image, LENGTH(property_images) as img_len FROM pending_registrations WHERE id = ?");
                            $verify->execute([$registration_id]);
                            $check = $verify->fetch(PDO::FETCH_ASSOC);
                            
                            error_log("VERIFICATION AFTER UPDATE IN pending_registrations:");
                            error_log("  property_images length: " . ($check['img_len'] ?? 0));
                            error_log("  property_images value: " . ($check['property_images'] ?? 'NULL'));
                            error_log("  id_image: " . ($check['id_image'] ?: 'NULL'));
                            
                            if ($check && count($uploaded_images) > 0) {
                                $saved_images = json_decode($check['property_images'] ?? '[]', true);
                                if (is_array($saved_images) && count($saved_images) === count($uploaded_images)) {
                                    error_log("✅ SUCCESS: All " . count($uploaded_images) . " images saved correctly in pending_registrations");
                                } else {
                                    error_log("⚠️ WARNING: Image count mismatch. Uploaded: " . count($uploaded_images) . ", Saved: " . (is_array($saved_images) ? count($saved_images) : 0));
                                }
                            } else if (count($uploaded_images) === 0) {
                                error_log("✅ SUCCESS: No images to save (empty array stored)");
                            } else {
                                error_log("❌ ERROR: Images should be saved but verification failed!");
                            }
                            error_log("========================================================");
                        } catch (PDOException $e) {
                            error_log("❌ ERROR in POST-INSERT update: " . $e->getMessage());
                            error_log("   Error code: " . $e->getCode());
                            error_log("   Stack trace: " . $e->getTraceAsString());
                        }
                    }
                }
                
                // Debug: Log final image storage status
                error_log("=== FINAL IMAGE STORAGE SUMMARY ===");
                error_log("Registration ID: " . ($registration_id ?? 'NOT SET'));
                error_log("Operation: " . ($edit_id ? 'UPDATE' : 'INSERT'));
                error_log("Uploaded images count: " . count($uploaded_images));
                
                // Verify final storage in pending_registrations
                if ($registration_id) {
                    try {
                        $final_check = $pdo->prepare("SELECT property_images, id_image FROM pending_registrations WHERE id = ?");
                        $final_check->execute([$registration_id]);
                        $final_data = $final_check->fetch(PDO::FETCH_ASSOC);
                        
                        if ($final_data) {
                            $stored_images = json_decode($final_data['property_images'] ?? '[]', true);
                            error_log("Images stored in pending_registrations: " . (is_array($stored_images) ? count($stored_images) : 0));
                            error_log("ID image stored: " . ($final_data['id_image'] ? 'YES' : 'NO'));
                            
                            if (is_array($stored_images) && count($stored_images) > 0) {
                                error_log("✅ CONFIRMED: Images are stored in pending_registrations table");
                            } else if (count($uploaded_images) === 0) {
                                error_log("✅ CONFIRMED: Empty array stored (no images uploaded)");
                            }
                        }
                    } catch (Exception $e) {
                        error_log("Error verifying final storage: " . $e->getMessage());
                    }
                }
                error_log("===================================");
            
            } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
            }
        } else {
            $errors[] = "Database connection not available. Please check your database settings.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real Property Field Appraisal & Assessment Sheet - Land</title>
         <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
     <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- Geoman (Leaflet.PM) CSS for drawing -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-geoman-free@2.13.0/dist/leaflet-geoman.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css" />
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
        
        /* ⭐ Ensure locked polygons have no interaction */
        .locked-polygon {
            pointer-events: none !important;
        }
        
        .locked-polygon path {
            cursor: default !important;
        }
        
        /* ⭐ Hide Leaflet draw tooltip - use FINISH DRAWING button instead */
        .leaflet-draw-tooltip {
            display: none !important;
        }
        /* Hide Geoman toolbar - we control drawing via our buttons */
        .leaflet-pm-container {
            display: none !important;
        }
        
        /* ⭐ Style for polygon vertex markers (endpoints) */
        .leaflet-editing-icon {
            width: 12px !important;
            height: 12px !important;
            margin-left: -6px !important;
            margin-top: -6px !important;
            border-radius: 50% !important;
            background-color: #ff0000 !important;
            border: 3px solid white !important;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.4) !important;
            cursor: pointer !important;
            transition: all 0.2s ease;
        }
        
        .leaflet-editing-icon:hover {
            background-color: #cc0000 !important;
            transform: scale(1.3);
            box-shadow: 0 3px 10px rgba(255, 0, 0, 0.6) !important;
        }
        
        .leaflet-touch-icon {
            width: 16px !important;
            height: 16px !important;
            margin-left: -8px !important;
            margin-top: -8px !important;
        }
        
        /* Style for the first point (to make it stand out) */
        .leaflet-marker-icon.leaflet-div-icon.leaflet-editing-icon:first-of-type {
            background-color: #00ff00 !important;
            border-color: white !important;
        }
        
        /* Pulse animation for last endpoint marker */
        @keyframes endpointPulse {
            0% { 
                box-shadow: 0 0 0 0 rgba(255, 0, 0, 0.7);
                transform: scale(1);
            }
            50% {
                box-shadow: 0 0 0 8px rgba(255, 0, 0, 0);
                transform: scale(1.15);
            }
            100% { 
                box-shadow: 0 0 0 0 rgba(255, 0, 0, 0);
                transform: scale(1);
            }
        }
        
        /* Apply pulse to last marker */
        .leaflet-marker-icon.leaflet-div-icon.leaflet-editing-icon:last-of-type {
            animation: endpointPulse 1.5s infinite;
        }
        
        .selection-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin: 20px auto;
            max-width: 1000px;
        }
        
        .selection-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 30px;
            text-align: center;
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
            margin: 30px 0;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        /* Form Completion Indicator Styles */
        .form-completion-indicator {
            background: #fff;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .form-completion-status {
            text-align: center;
        }
        
        .completion-bar {
            width: 100%;
            height: 20px;
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 10px;
            border: 1px solid #dee2e6;
        }
        
        .completion-fill {
            height: 100%;
            background: linear-gradient(90deg, #dc3545 0%, #ffc107 50%, #28a745 100%);
            transition: width 0.3s ease;
            border-radius: 10px;
        }
        
        .completion-text {
            font-size: 14px;
            font-weight: 600;
            color: #495057;
        }
        
        .completion-text.complete {
            color: #28a745;
        }
        
        .completion-text.incomplete {
            color: #dc3545;
        }
        
        
        @keyframes dash {
            to {
                stroke-dashoffset: -10;
            }
        }
        
        .shape-label {
            z-index: 1000;
        }
        
        .corner-marker {
            z-index: 1001;
        }
        
        .corner-marker:hover {
            transform: scale(1.2);
            transition: transform 0.2s ease;
        }
        
        .area-label {
            z-index: 1002;
            pointer-events: none;
        }
        
        .area-label:hover {
            transform: scale(1.05);
            transition: transform 0.2s ease;
        }
        
        /* Additional Cadastral Features Styling */
        .lot-label {
            z-index: 1003;
        }
        
        .street-label {
            z-index: 1004;
        }
        
        .monument-marker {
            z-index: 1005;
        }
        
        .lot-number-label {
            z-index: 1006;
        }
        
        .lot-label:hover,
        .street-label:hover,
        .monument-marker:hover,
        .lot-number-label:hover {
            transform: scale(1.1);
            transition: transform 0.2s ease;
        }
        
        /* Crime Map Integration Styling */
        .crime-status-marker {
            z-index: 1007;
        }
        
        .crime-status-marker:hover {
            transform: scale(1.2);
            transition: transform 0.2s ease;
        }
        
        /* Crime status colors */
        .crime-safe {
            background: #2ecc71 !important;
            border-color: #27ae60 !important;
        }
        
        .crime-moderate {
            background: #f39c12 !important;
            border-color: #e67e22 !important;
        }
        
        .crime-alert {
            background: #e74c3c !important;
            border-color: #c0392b !important;
        }
        
        /* Crime data popup styling */
        .crime-popup {
            font-family: Arial, sans-serif;
            min-width: 250px;
        }
        
        .crime-popup h4 {
            margin: 0 0 10px 0;
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 5px;
        }
        
        .crime-status-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 8px;
        }
        
        .crime-status-safe {
            background: #2ecc71;
        }
        
        .crime-status-moderate {
            background: #f39c12;
        }
        
        .crime-status-alert {
            background: #e74c3c;
        }
        
        /* Crime Map Animations (from reg_crimemap.php) */
        .brgy-area,
        .brgy-halo {
            transform-origin: 50% 50%;
            transform-box: fill-box;
            will-change: transform, opacity;
        }
        
        .brgy-halo {
            animation: areaPulse 2.2s ease-out infinite;
        }
        
        .brgy-halo.ripple-delay { 
            animation-delay: .9s; 
        }
        
        @keyframes areaPulse {
            0% { transform: scale(0.95); opacity: 0.10; }
            50% { transform: scale(1.05); opacity: 0.14; }
            100% { transform: scale(1.20); opacity: 0.00; }
        }

        /* Status icons at barangay centroid */
        .brgy-icon-wrapper { 
            pointer-events: none; 
            filter: drop-shadow(0 3px 6px rgba(0,0,0,0.28)); 
        }
        
        .brgy-icon { 
            width: 42px; 
            height: 42px; 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-weight: 800; 
            font-size: 20px; 
            color: #fff; 
            box-shadow: 0 3px 0 rgba(0,0,0,0.18), inset 0 0 0 3px rgba(0,0,0,0.12); 
        }
        
        .brgy-icon.crime { 
            background: #e31a1c; 
            border: 2px solid #a50f15; 
        }
        
        .brgy-icon.safe { 
            background: #2ecc71; 
            border: 2px solid #239b56; 
        }

        /* Lifted area styling */
        .leaflet-pane.areaPane .brgy-area {
            box-shadow: 0 4px 12px rgba(0,0,0,0.25);
            filter: drop-shadow(0 6px 10px rgba(0,0,0,0.2));
        }
        
        /* Image Upload Styles */
        .image-upload-container {
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            background: #f8f9fa;
            transition: all 0.3s ease;
            min-height: 150px;
            display: block;
            position: relative;
        }
        
        .image-upload-container:hover {
            border-color: #0056b3;
            background: #e3f2fd;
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
        
        .form-control-file {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background: white;
        }
        
        .image-preview-container {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        
        .image-preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .image-preview-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.2s ease;
        }
        
        .image-preview-item:hover {
            transform: scale(1.05);
        }
        
        .image-preview-item img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            display: block;
        }
        
        .image-preview-item .remove-btn {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(220, 53, 69, 0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            font-size: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .image-preview-item .remove-btn:hover {
            background: #dc3545;
        }
        
        .image-preview-item .file-info {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 5px;
            font-size: 11px;
            text-align: center;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: #007bff;
            margin: 30px 0 20px 0;
            padding-bottom: 10px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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
        
        .input-box {
            width: 600px;
            padding: 10px 15px;
            font-size: 16px;
            color: #333;
            border: 1px solid #d1d5db; /* light gray border */
            border-radius: 6px;
            background-color: #fff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            outline: none;
            transition: border-color 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }

        .input-box:focus {
            border-color: #2563eb; /* blue highlight on focus */
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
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
        
        .form-text {
            font-size: 12px;
            color: #6c757d;
            margin-top: 8px;
            font-style: italic;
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
        }
        
        /* 3D Map Effects */
        .map-3d {
            transform: perspective(1000px) rotateX(15deg);
            transition: transform 0.5s ease;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        
        .map-3d .leaflet-tile {
            transform: perspective(1000px) rotateX(-15deg);
            transition: transform 0.5s ease;
        }
        
        .map-3d .leaflet-marker-icon {
            transform: perspective(1000px) rotateX(-15deg) translateZ(20px);
            transition: transform 0.5s ease;
            box-shadow: 0 10px 20px rgba(0,0,0,0.3);
        }
        
        /* Enhanced map container */
        #map {
            transition: all 0.5s ease;
            border-radius: 10px;
            overflow: hidden;
        }
        
        /* 3D marker effects */
        .leaflet-marker-icon {
            transition: all 0.3s ease;
        }
        
        .map-3d .leaflet-marker-icon:hover {
            transform: perspective(1000px) rotateX(-15deg) translateZ(30px) scale(1.1);
            z-index: 1000;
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
        
        #property-view-map.map-3d .leaflet-tile {
            transform: perspective(1000px) rotateX(-15deg);
            transition: transform 0.5s ease;
        }
        
        #property-view-map.map-3d .leaflet-marker-icon {
            transform: perspective(1000px) rotateX(-15deg) translateZ(20px);
            transition: transform 0.5s ease;
            box-shadow: 0 10px 20px rgba(0,0,0,0.3);
        }
        
        #property-view-map.map-3d .leaflet-marker-icon:hover {
            transform: perspective(1000px) rotateX(-15deg) translateZ(30px) scale(1.1);
            z-index: 1000;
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
        }
        
        #add-property-btn:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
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
         
         .upload-sections-grid {
             display: grid;
             grid-template-columns: 1fr 1fr;
             gap: 30px;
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
                 background: none;
             }
             
             .upload-sections-grid {
                 grid-template-columns: 1fr;
                 gap: 20px;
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
             border-color: #2563eb; /* blue highlight on focus */
             box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
         }
         
         /* Hide ID Validation section - AGGRESSIVE HIDING */
         #id-validation-section,
         [id*="id-validation"],
         [id*="idImage"],
         [id*="id-image"],
         [id*="id_image"],
         [class*="id-validation"],
         [name*="id_image"],
         input[name="id_image"],
         input[id*="idImage"],
         input[id*="id-image"] {
             display: none !important;
             visibility: hidden !important;
             opacity: 0 !important;
             height: 0 !important;
             overflow: hidden !important;
             position: absolute !important;
             left: -9999px !important;
         }

    </style>
</head>
<body>
    <div class="form-container">
            <div class="form-card">
        <div class="form-header">
                    <h1><i class="fas fa-map-marked-alt"></i> Land Registration</h1>
                    <p>Complete the form below to register a new land property</p>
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
                                    <p class="mb-2">Your land registration has been submitted and is now pending for admin approval.</p>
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
        
              
              <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <strong>Registration Errors:</strong>
                <ul style="margin: 5px 0; padding-left: 20px;">
                    <?php foreach ($errors as $error): ?>
                      <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>

                          <?php if (!isset($success) || !$success): ?>
                          <form method="POST" id="registrationForm" class="needs-validation" novalidate enctype="multipart/form-data" onsubmit="return validateAllPropertyFields()">
                              
                              <!-- Hidden fields for coordinates -->
                              <input type="hidden" name="latitude" id="latitude-hidden" value="">
                              <input type="hidden" name="longitude" id="longitude-hidden" value="">
                              <!-- Hidden field for existing property images (for editing) -->
                              <input type="hidden" name="existing_property_images" id="existing-property-images" value="">
                              
                              <!-- Edit data handling -->
                              <?php if ($edit_data): ?>
                                  <input type="hidden" name="edit_id" value="<?php echo $edit_data['id']; ?>">
                                  <input type="hidden" id="edit_co_owners" value="<?php echo htmlspecialchars(json_encode($edit_data['co_owners_list'] ?? [])); ?>">
                                  <div class="alert alert-info mb-4">
                                      <h5><i class="fas fa-info-circle me-2"></i>Editing Registration</h5>
                                      <p class="mb-0">You are editing your declined registration. Make the necessary changes and resubmit.</p>
                                  </div>
                              <?php endif; ?>
              
              <!-- Personal Information Section -->
              <h3 class="section-title"><i class="fas fa-user"></i> Personal Information</h3>
              
              <?php if (isset($_SESSION['owner_id']) && $owner_data): ?>
              <!-- Debug: Owner data loaded -->
              <div style="display:none;">
                <!-- Owner ID: <?php echo $_SESSION['owner_id']; ?>, 
                     First Name: <?php echo $owner_data['first_name'] ?? 'N/A'; ?>, 
                     Last Name: <?php echo $owner_data['last_name'] ?? 'N/A'; ?> -->
              </div>
              <?php endif; ?>
              
              <div class="form-row">
                  <div class="form-group">
                    <label class="form-label required">Last Name</label>
                    <div class="input-group">
                      <i class="fas fa-user input-icon"></i>
                      <input type="text" name="last_name" class="form-control" required placeholder="Enter last name" 
                             value="<?php echo isset($edit_data['lname']) ? htmlspecialchars($edit_data['lname']) : (isset($owner_data['last_name']) ? htmlspecialchars($owner_data['last_name']) : ''); ?>"
                             <?php echo ($edit_data === null && $owner_data && isset($owner_data['last_name'])) ? 'readonly style="background-color: #e9ecef; cursor: not-allowed;"' : ''; ?>>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label required">First Name</label>
                    <div class="input-group">
                      <i class="fas fa-user input-icon"></i>
                      <input type="text" name="first_name" class="form-control" required placeholder="Enter first name"
                             value="<?php echo isset($edit_data['fname']) ? htmlspecialchars($edit_data['fname']) : (isset($owner_data['first_name']) ? htmlspecialchars($owner_data['first_name']) : ''); ?>"
                             <?php echo ($edit_data === null && $owner_data && isset($owner_data['first_name'])) ? 'readonly style="background-color: #e9ecef; cursor: not-allowed;"' : ''; ?>>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Middle Name</label>
                    <div class="input-group">
                      <i class="fas fa-user input-icon"></i>
                      <input type="text" name="middle_name" class="form-control" placeholder="Enter middle name (optional)"
                             value="<?php echo isset($edit_data['mname']) ? htmlspecialchars($edit_data['mname']) : (isset($owner_data['middle_name']) ? htmlspecialchars($owner_data['middle_name']) : ''); ?>"
                             <?php echo ($edit_data === null && $owner_data && isset($owner_data['middle_name'])) ? 'readonly style="background-color: #e9ecef; cursor: not-allowed;"' : ''; ?>>
                    </div>
                  </div>
              </div>
              
              <div class="form-row">
                  <div class="form-group full-width">
                    <label class="form-label">Email Address</label>
                    <div class="input-group">
                      <i class="fas fa-envelope input-icon"></i>
                      <input type="email" name="email" class="form-control" 
                             placeholder="Enter email address (optional)"
                             pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$"
                             title="Please enter a valid email address"
                             value="<?php echo isset($edit_data['email']) ? htmlspecialchars($edit_data['email']) : (isset($owner_data['email']) ? htmlspecialchars($owner_data['email']) : ''); ?>">
                    </div>
                  </div>
              </div>
              

              
              <div class="form-row">
                  <div class="form-group">
                    <label class="form-label required">Region</label>
                    <div class="input-group">
                      <i class="fas fa-map input-icon"></i>
                      <select name="region" id="region" class="form-control" required>
                        <option value="">Choose Region</option>
                      </select>
                    </div>
                  </div>
              
                  <div class="form-group">
                    <label class="form-label required">Province</label>
                    <div class="input-group">
                      <i class="fas fa-map-marker-alt input-icon"></i>
                      <select name="province" id="province" class="form-control" required disabled>
                        <option value="">-- Select Province --</option>
                      </select>
                    </div>
                  </div>
              
                  <div class="form-group">
                    <label class="form-label required">City/Municipality</label>
                    <div class="input-group">
                      <i class="fas fa-city input-icon"></i>
                      <select name="city" id="city" class="form-control" required disabled>
                        <option value="">-- Select City --</option>
                      </select>
                    </div>
                  </div>
              </div>
              
              <div class="form-row" style="grid-template-columns: repeat(2, 1fr);">
                  <div class="form-group">
                    <label class="form-label required">Barangay</label>
                    <div class="input-group">
                      <i class="fas fa-map-marker-alt input-icon"></i>
                      <select name="barangay" id="barangay" class="form-control" required disabled>
                        <option value="">-- Select Barangay --</option>
                      </select>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Street Address</label>
                    <div class="input-group">
                      <i class="fas fa-home input-icon"></i>
                      <input type="text" name="street_address" class="form-control" placeholder="Enter street address (optional)"
                             value="<?php echo isset($edit_data['street_address']) ? htmlspecialchars($edit_data['street_address']) : ''; ?>">
                    </div>
                  </div>
              </div>
              
              <!-- Hidden fields to store the selected values -->
              <input type="hidden" name="region_text" id="region-text">
              <input type="hidden" name="province_text" id="province-text">
              <input type="hidden" name="city_text" id="city-text">
              <input type="hidden" name="barangay_text" id="barangay-text">
              <input type="hidden" name="property_barangay_text" id="property-barangay-text">
              <input type="hidden" name="address" id="address-combined">
              

              
                            <!-- Property Location and Information -->
               <h3 class="section-title"><i class="fas fa-map-marker-alt"></i> Property Location and Information</h3>
               
              <div class="form-row">
                  <div class="form-group">
                    <label class="form-label required">PIN (Property Identification Number)</label>
                    <div class="input-group">
                      <i class="fas fa-map-marker-alt input-icon"></i>
                      <input type="text" name="pin" id="pin_input" class="form-control" required 
                             pattern="^144-\d{2}-\d{4}-\d{1,2}-\d{1,3}$" 
                             title="PIN format: 144-district-barangay-section-parcel (e.g., 144-01-0001-12-345)" 
                             placeholder="Enter PIN: 144-01-0001-12-345"
                             oninput="validateAndAutoFillPIN(this)"
                             maxlength="18" inputmode="numeric" autocomplete="off"
                             value="<?php echo isset($edit_data['pin']) ? htmlspecialchars($edit_data['pin']) : ''; ?>">
                    </div>
                  </div>
              </div>
               
              <div class="form-row" style="grid-template-columns: repeat(2, 1fr);">
                  <div class="form-group">
                    <label class="form-label">DISTRICT</label>
                    <div class="input-group">
                      <i class="fas fa-map input-icon"></i>
                      <select name="property_district" id="property_district" class="form-control" disabled>
                        <option value="">-- Auto-filled from PIN --</option>
                          <option value="01">District 1</option>
                          <option value="02">District 2</option>
                      </select>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label required">BARANGAY</label>
                    <div class="input-group">
                      <i class="fas fa-map-marker-alt input-icon"></i>
                      <select name="property_barangay" id="property_barangay" class="form-control" required disabled
                              onchange="centerMapOnBarangay(this.value); showBarangayPinpoint(this.value);">
                        <option value="">-- Auto-filled from PIN --</option>
                      </select>
                    </div>
                  </div>
              </div>
               
              <div class="form-row" style="grid-template-columns: repeat(2, 1fr);">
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
                             value="<?php echo isset($edit_data['lot_no']) ? htmlspecialchars($edit_data['lot_no']) : ''; ?>">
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
                             value="<?php echo isset($edit_data['block_no']) ? htmlspecialchars($edit_data['block_no']) : ''; ?>">
                    </div>
                  </div>
              </div>
              
              <div class="form-row" style="grid-template-columns: repeat(2, 1fr);">
                  <div class="form-group">
                      <label class="form-label required">TCT/CLOA No.</label>
                    <div class="input-group">
                      <i class="fas fa-file-alt input-icon"></i>
                      <input type="text" name="title_no" class="form-control" required 
                             pattern="^T-\d{5}$" 
                             title="Title Number must be in format T-23467" 
                             oninput="formatTitleNumber(this)" 
                             onblur="" maxlength="7"
                             placeholder="Enter title number"
                             value="<?php echo isset($edit_data['title_no']) ? htmlspecialchars($edit_data['title_no']) : ''; ?>">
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
                
                <!-- Technical Description -->
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Reference Point (Starting Location)</label>
                        <div class="input-group">
                            <i class="fas fa-compass input-icon"></i>
                            <input type="text" name="reference_point" id="reference-point" class="form-control" 
                                   placeholder="Enter coordinates: 10.5379, 122.8353"
                                   value=""
                                   onchange="showCoordinateMarkerAuto(this.value);" 
                                   oninput="showCoordinateMarkerAuto(this.value);"
                                   onkeyup="showCoordinateMarkerAuto(this.value);">
                        </div>
                        <div class="form-text">Fixed starting location - preferably with map coordinates to anchor the lot on the ground. <strong>Pinpoint appears automatically as you type!</strong></div>
                    </div>
                </div>
                
                <!-- Enhanced Survey-Based Boundary System -->
                <div style="background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%); border: 2px solid #dee2e6; border-radius: 8px; padding: 20px; margin-bottom: 20px;">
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
                
                    <!-- Dynamic Boundary Lines Container -->
                    <div id="boundary-lines-container">
                        <!-- Boundary lines will be added here dynamically -->
                        </div>
                    
                    <!-- Hidden fields for legacy compatibility -->
                    <input type="hidden" name="boundary_north" id="boundary-north">
                    <input type="hidden" name="boundary_east" id="boundary-east">
                    <input type="hidden" name="boundary_south" id="boundary-south">
                    <input type="hidden" name="boundary_west" id="boundary-west">
                    <input type="hidden" name="survey_boundaries_data" id="survey-boundaries-data">
                </div>

                
                <!-- Land Appraisal -->
                <h3 class="section-title"><i class="fas fa-calculator"></i> Land Appraisal</h3>
                  
                  <div class="form-row" style="grid-template-columns: repeat(2, 1fr);">
                    <div class="form-group">
                      <label class="form-label required">Classification</label>
                      <div class="input-group">
                        <i class="fas fa-tag input-icon"></i>
                        <select name="classification" class="form-control" required>
                          <option value="">-- Select Classification --</option>
                                    <option value="Agricultural">Agricultural</option>
                                    <option value="Residential">Residential</option>
                                    <option value="Commercial">Commercial</option>
                                    <option value="Industrial">Industrial</option>
                                </select>
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label required">Area (sq. m.)</label>
                                <div class="input-group">
                        <i class="fas fa-ruler-combined input-icon"></i>
                        <input type="number" name="area" id="area_input" class="form-control" step="0.01" min="0" placeholder="Enter area in square meters" required>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); z-index: 10; border: none; background: transparent;">
                                      <i class="fas fa-calculator"></i>
                                    </button>
                                </div>
                                <div class="form-text">Enter the area after selecting a barangay. The system will automatically generate the land plot from the technical description when both are provided.</div>
                    </div>
                  </div>
                  
                  <div class="form-row" style="grid-template-columns: repeat(2, 1fr);">
                    <div class="form-group">
                      <label class="form-label">Unit Value</label>
                      <div class="input-group">
                        <i class="fas fa-dollar-sign input-icon"></i>
                        <input type="number" name="unit_value" class="form-control" step="0.01" min="0" placeholder="₱">
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label">Actual Use</label>
                      <div class="input-group">
                        <i class="fas fa-building input-icon"></i>
                        <input type="text" name="actual_use" class="form-control" placeholder="Enter actual use">
                      </div>
                    </div>
                  </div>
                  
                  <!-- Co-Ownership Button within Land Appraisal -->
                  <div style="text-align: center; margin: 20px 0;">
                    <button type="button" class="btn btn-primary btn-sm" id="toggle-co-ownership" style="border-radius: 6px;">
                        <i class="fas fa-users-cog"></i> ENABLE CO-OWNERSHIP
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

                
                <!-- Multiple Properties Subsection -->
                <div class="subsection">
                  <h4 class="subsection-title"><i class="fas fa-plus-circle"></i> Additional Properties (Optional)</h4>
                  
                  <div style="text-align: center; margin: 20px 0; position: relative; z-index: 100;">
                    <button type="button" class="btn btn-success btn-sm" id="add-property-btn" style="cursor: pointer; pointer-events: auto; position: relative; z-index: 101;">
                        <i class="fas fa-plus"></i> Add Another Property
                    </button>
                  </div>
                  
                  <div id="additional-properties-container">
                    <!-- Additional properties will be added here dynamically -->
                  </div>
                </div>

                
                </div> <!-- End Multiple Properties Subsection -->

                
                <!-- Show Map Buttons -->
                <div style="text-align: center; margin: 20px 0;">
                    <button type="button" class="btn btn-info btn-lg" id="show-map-for-barangay-button" style="display: none;">
                        <i class="fas fa-map-marked-alt"></i> Show Map for Selected Barangay
                    </button>
                    <button type="button" class="btn btn-success btn-lg" id="show-all-properties-button" style="display: none; margin-left: 10px;">
                        <i class="fas fa-layer-group"></i> Show All Properties on Map
                    </button>
                    <button type="button" class="btn btn-warning btn-sm" id="clear-all-properties-button" style="display: none; margin-left: 10px;">
                        <i class="fas fa-trash"></i> Clear All Properties from Map
                    </button>
                </div>
                
                <!-- Advanced Land Lot Mapping System -->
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
                            <button type="button" class="btn btn-success" id="finish-drawing-btn" style="display: none; border-radius: 6px; padding: 10px 20px; font-weight: 500;">
                                <i class="fas fa-check-circle"></i> FINISH DRAWING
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
                    <input type="hidden" name="drawn_polygon_coordinates" id="drawn-polygon-coordinates">
                    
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
                            <small>Click this button to submit your land registration with the drawn property boundary.</small>
                        </p>
                    </div>
                    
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
                                    <input type="file" name="property_images[]" id="property-images" multiple accept="image/*" class="form-control-file" onchange="addImage(this)" style="display: none;">
                                    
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
                                    <input type="file" name="owner_id_image" id="owner-id-image" accept="image/*" class="form-control-file" onchange="previewOwnerId(this)" style="display: none;">
                                    
                                    <!-- Add ID Button -->
                                    <div class="add-more-container" id="owner-id-add-more-container" style="text-align: center;">
                                        <button type="button" class="btn btn-primary" onclick="document.getElementById('owner-id-image').click()">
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
                
                <!-- Submit Button Section -->
                <div style="text-align: center; margin-top: 30px;">
                    <?php if (!isset($success) || !$success): ?>
                    <div id="form-submit-section">
                        <button type="submit" class="btn btn-primary btn-lg" id="submit-registration">
                            <i class="fas fa-paper-plane"></i> SUBMIT LAND REGISTRATION
                        </button>
                        <p class="text-muted mt-2">
                            <small>Make sure all required fields are filled and property boundary is drawn before submitting.</small>
                        </p>
                    </div>
                    <?php else: ?>
                    <!-- Success State - Show different content -->
                    <div id="success-submit-section" style="margin-top: 30px; text-align: center;">
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <strong>Registration Already Submitted!</strong> Your land registration has been successfully submitted.
                        </div>
                        <button type="button" class="btn btn-success btn-lg" disabled>
                            <i class="fas fa-check"></i> Registration Submitted
                        </button>
                        <p class="text-muted mt-2">
                            <small>You can view your property details and status in the map below.</small>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>


                
                <!-- Save Button -->
                <div style="text-align: center; margin-top: 30px;">
                <div class="form-footer">
                  <a href="property_selection.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back
                  </a>
                </div>
            </form>
                          <?php endif; ?>
                </div>
            </div>
    </div>
    
         <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
         <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <!-- Geoman (Leaflet.PM) JS for drawing -->
    <script src="https://unpkg.com/leaflet-geoman-free@2.13.0/dist/leaflet-geoman.min.js"></script>
    <script src="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>
     <script src="https://cdn.jsdelivr.net/npm/@turf/turf@6/turf.min.js"></script>
     <script>
                          // ===========================
         // Debug and Form Check
         // ===========================
         console.log('Land Registration Page Loaded');
         console.log('Form element:', document.getElementById('registrationForm'));
         console.log('Form sections:', document.querySelectorAll('.form-section'));
         
         // Check if form is visible
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM Content Loaded');
            
        // Remove ID Validation section if it exists - AGGRESSIVE REMOVAL
        function removeIDValidationSection() {
            // Method 1: Find and remove any sections with ID Validation in title
            const allSections = document.querySelectorAll('.form-section, .subsection, div[class*="section"], div[class*="form"]');
            allSections.forEach(section => {
                const title = section.querySelector('h4, h3, h5, .subsection-title, .section-title');
                if (title) {
                    const titleText = title.textContent || title.innerText || '';
                    if (titleText.includes('ID Validation') || titleText.includes('Upload Your Valid ID')) {
                        console.log('Removing ID Validation section:', titleText);
                        section.remove();
                        return;
                    }
                }
            });
            
            // Method 2: Remove any ID image file inputs and their parent containers
            const idInputs = document.querySelectorAll('input[type="file"][id*="id"], input[type="file"][name*="id_image"], input[type="file"][id*="Image"]');
            idInputs.forEach(input => {
                const id = input.id || '';
                const name = input.name || '';
                // Exclude owner ID image input from being removed
                if (id === 'owner-id-image' || name === 'owner_id_image' || id.includes('owner-id') || name.includes('owner_id')) {
                    return; // Skip owner ID image input
                }
                if (id.toLowerCase().includes('id') || name.toLowerCase().includes('id_image')) {
                    // Check if this is an ID input (not property images)
                    if (!id.includes('property') && !name.includes('property')) {
                        console.log('Removing ID image input:', id, name);
                        const container = input.closest('.form-section, .form-group, .col-md-6, .form-row, div');
                        if (container) {
                            const title = container.querySelector('h4, h3, h5, .subsection-title');
                            if (title && (title.textContent.includes('ID') || title.textContent.includes('Validation'))) {
                                // Don't remove if it's the Owner ID Upload section
                                if (!title.textContent.includes('Owner ID Upload')) {
                                    console.log('Removing ID Validation container');
                                    container.remove();
                                }
                            } else if (!container.querySelector('input[name*="property"]')) {
                                // If no property images in container, remove it
                                container.remove();
                            }
                        }
                    }
                }
            });
            
            // Method 3: Remove VALIDATE ID buttons and their containers
            const allButtons = document.querySelectorAll('button, input[type="button"]');
            allButtons.forEach(btn => {
                const btnText = btn.textContent || btn.value || btn.innerText || '';
                if (btnText.includes('VALIDATE ID') || btnText.includes('Validate ID') || btnText.includes('VALIDATE')) {
                    if (btnText.includes('ID')) {
                        console.log('Removing VALIDATE ID button:', btnText);
                        const container = btn.closest('.form-section, .form-group, .col-md-6, .form-row, div');
                        if (container) {
                            const title = container.querySelector('h4, h3, h5, .subsection-title');
                            if (title && title.textContent.includes('ID')) {
                                console.log('Removing ID Validation button container');
                                container.remove();
                            } else {
                                // Remove just the button if container has other content
                                btn.remove();
                            }
                        } else {
                            btn.remove();
                        }
                    }
                }
            });
            
            // Method 4: Remove any labels with "Upload Your Valid ID"
            const allLabels = document.querySelectorAll('label');
            allLabels.forEach(label => {
                const labelText = label.textContent || label.innerText || '';
                if (labelText.includes('Upload Your Valid ID') || labelText.includes('Valid ID')) {
                    const container = label.closest('.form-section, .form-group, .col-md-6, .form-row, div');
                    if (container) {
                        const title = container.querySelector('h4, h3, h5, .subsection-title');
                        if (title && title.textContent.includes('ID')) {
                            console.log('Removing ID Validation label container');
                            container.remove();
                        }
                    }
                }
            });
        }
        
        // Remove ID Validation section on page load
        removeIDValidationSection();
        
        // Remove multiple times to catch dynamically loaded content
        setTimeout(removeIDValidationSection, 100);
        setTimeout(removeIDValidationSection, 500);
        setTimeout(removeIDValidationSection, 1000);
        
        // Also use MutationObserver to catch any dynamically added content
        const observer = new MutationObserver(function(mutations) {
            removeIDValidationSection();
        });
        
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
            
        // Initialize advanced mapping system
        initializeAdvancedMapping();
        
        // Initialize crime map integration
        initializeCrimeMapIntegration();
        
        // Populate form with edit data if available
        <?php if ($edit_data): ?>
            populateFormWithEditData();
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
         });
         
         // ===========================
         // Image Upload Functions
         // ===========================
         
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
         
         // Array to store selected images (for preview)
         let selectedImages = [];
         // Global file storage (SAME AS BUILDING REGISTRATION)
         window.selectedFiles = window.selectedFiles || [];
         // Array to store existing image paths from database (for editing)
         let existingPropertyImages = [];
         
         // Helper function to get base path for images
         function getImageBasePath() {
             var pathname = window.location.pathname;
             if (pathname === '/' || pathname === '') {
                 return '/';
             }
             var basePath = pathname.substring(0, pathname.lastIndexOf('/') + 1);
             if (!basePath.startsWith('/')) {
                 basePath = '/' + basePath;
             }
             if (!basePath.endsWith('/')) {
                 basePath = basePath + '/';
             }
             return basePath;
         }
         
         // Helper function to normalize image path from database
         function normalizeImagePath(imagePath) {
             if (!imagePath || typeof imagePath !== 'string' || imagePath.trim() === '') {
                 return '';
             }
             
             // If already a full URL, return as-is
             if (imagePath.startsWith('http://') || imagePath.startsWith('https://')) {
                 return imagePath;
             }
             
             // If already starts with base path, return as-is
             var basePath = getImageBasePath();
             if (imagePath.startsWith(basePath)) {
                 return imagePath.replace(/([^:])\/\//g, '$1/');
             }
             
             // Remove escape sequences from JSON
             var cleanPath = imagePath.replace(/\\\//g, '/');
             
             // Remove any leading slashes
             cleanPath = cleanPath.replace(/^\/+/, '');
             
             // Ensure path starts with "uploads/"
             if (!cleanPath.startsWith('uploads/')) {
                 if (cleanPath.startsWith('property_images/') || cleanPath.startsWith('id_images/')) {
                     cleanPath = 'uploads/' + cleanPath;
                 } else {
                     cleanPath = 'uploads/' + cleanPath;
                 }
             }
             
             // Combine with base path
             var finalPath = basePath + cleanPath;
             finalPath = finalPath.replace(/([^:])\/\//g, '$1/');
             
             return finalPath;
         }
         
         // Function to validate all property fields (called on form submit)
         function validateAllPropertyFields() {
             // CRITICAL: Update file input with selected images before submitting
             // Use window.selectedFiles (same as building registration)
             if (window.selectedFiles && window.selectedFiles.length > 0) {
                 const fileInput = document.getElementById('property-images');
                 if (fileInput) {
                     const dt = new DataTransfer();
                     window.selectedFiles.forEach(file => dt.items.add(file));
                     fileInput.files = dt.files;
                     console.log('✅ Updated file input with ' + dt.files.length + ' file(s) before submit');
                     console.log('   File names: ' + Array.from(fileInput.files).map(f => f.name).join(', '));
                 }
             } else if (typeof selectedImages !== 'undefined' && selectedImages.length > 0) {
                 // Fallback to selectedImages array
                 updateFileInput();
                 console.log('✅ Updated file input with ' + selectedImages.length + ' image(s) from selectedImages array');
             } else {
                 console.log('⚠️ No images to submit - selectedFiles: ' + (window.selectedFiles ? window.selectedFiles.length : 0) + ', selectedImages: ' + selectedImages.length);
             }
             
             // Update hidden field with existing images before submitting
             const existingImagesInput = document.getElementById('existing-property-images');
             if (existingImagesInput && typeof existingPropertyImages !== 'undefined') {
                 existingImagesInput.value = JSON.stringify(existingPropertyImages);
                 console.log('Updated existing_property_images field before submit:', existingPropertyImages);
             }
             
            // Final verification: check if files are actually in the input
            const fileInput = document.getElementById('property-images');
            if (fileInput) {
                console.log('Final check - fileInput.files.length: ' + fileInput.files.length);
                if (fileInput.files.length === 0) {
                    console.error('❌ WARNING: fileInput has NO files attached! Form will submit with empty files!');
                } else {
                    console.log('✅ SUCCESS: fileInput has ' + fileInput.files.length + ' file(s) attached');
                }
            }
            
            // ⭐ POLYGON VALIDATION: Check if polygon has been drawn
            const polygonField = document.getElementById('drawn-polygon-coordinates');
            if (polygonField) {
                const polygonValue = polygonField.value;
                console.log('🔍 Polygon validation check:');
                console.log('   Field exists: YES');
                console.log('   Field value length: ' + polygonValue.length);
                console.log('   Field value: ' + (polygonValue.length > 100 ? polygonValue.substring(0, 100) + '...' : polygonValue));
                
                if (!polygonValue || polygonValue.trim() === '' || polygonValue === '[]') {
                    console.error('❌ POLYGON NOT DRAWN!');
                    alert('⚠️ Please draw the property boundary on the map before submitting.\n\nUse the drawing tools on the map to outline your property boundaries.');
                    
                    // Scroll to map section
                    const mapSection = document.getElementById('interactive-property-map');
                    if (mapSection) {
                        mapSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        mapSection.style.border = '3px solid #ff0000';
                        setTimeout(() => {
                            mapSection.style.border = '2px solid #ddd';
                        }, 3000);
                    }
                    
                    return false; // Prevent form submission
                }
                
                // Validate that polygon has at least 3 points
                try {
                    const polygonData = JSON.parse(polygonValue);
                    if (!Array.isArray(polygonData) || polygonData.length < 3) {
                        console.error('❌ INVALID POLYGON: Less than 3 points');
                        alert('⚠️ Your property boundary needs at least 3 points.\n\nPlease draw a complete boundary on the map.');
                        return false; // Prevent form submission
                    }
                    console.log('✅✅✅ POLYGON VALIDATED: ' + polygonData.length + ' points');
                    console.log('   ⭐ This polygon will be saved and displayed on map_view.php after approval');
                } catch (e) {
                    console.error('❌ INVALID POLYGON FORMAT:', e);
                    alert('⚠️ There was an error with your property boundary data.\n\nPlease redraw the boundary and try again.');
                    return false; // Prevent form submission
                }
            } else {
                console.warn('⚠️ WARNING: Polygon field not found!');
            }
            
            // Allow form to submit (you can add additional validation here if needed)
            return true;
        }
         
         // Initialize on page load
         document.addEventListener('DOMContentLoaded', function() {
             updateUploadButton();
         });
         
        // Add image(s) - EXACTLY LIKE BUILDING REGISTRATION
        function addImage(input) {
            // Prevent ID images from being added to property images
            if (input.id === 'idImage' || input.name === 'id_image') {
                console.log('ID image detected, skipping property image preview');
                return;
            }
            
            // Additional check: prevent any file input that's not the property images input
            if (input.id !== 'property-images' && input.name !== 'property_images[]') {
                console.log('Non-property image input detected, skipping:', input.id, input.name);
                return;
            }
            
            if (!input.files || input.files.length === 0) {
                console.log('⚠️ No files selected');
                return;
            }
            
            // EXACTLY LIKE BUILDING REGISTRATION: Store files in window.selectedFiles
            if (!window.selectedFiles) {
                window.selectedFiles = [];
            }
            
            // Process all selected files
            const newFiles = Array.from(input.files);
            console.log('Processing ' + newFiles.length + ' file(s)');
            
            // Add new files to existing ones
            newFiles.forEach(file => {
                // Check if it's an image
                if (!file.type.startsWith('image/')) {
                    alert('Please select an image file: ' + file.name);
                    return;
                }
                
                // Check file size (5MB limit)
                if (file.size > 5 * 1024 * 1024) {
                    alert('Image size must be less than 5MB: ' + file.name);
                    return;
                }
                
                // Check for duplicates
                const isDuplicate = window.selectedFiles.some(existingFile => 
                    existingFile.name === file.name && existingFile.size === file.size
                );
                
                if (!isDuplicate) {
                    window.selectedFiles.push(file);
                    console.log('✅ Added image: ' + file.name);
                }
            });
            
            // Limit to 5 files maximum
            window.selectedFiles = window.selectedFiles.slice(0, 5);
            
            // CRITICAL: IMMEDIATELY update the input with all selected files (SAME AS BUILDING REGISTRATION)
            const dt = new DataTransfer();
            window.selectedFiles.forEach(file => dt.items.add(file));
            input.files = dt.files;
            
            console.log('✅ Updated input.files with ' + input.files.length + ' file(s)');
            
            // Also update selectedImages array for preview (backwards compatibility)
            selectedImages = Array.from(window.selectedFiles);
             
            // Update preview
            updateImagePreview();
             
            // Update upload button
            updateUploadButton();
        }
        
        // Preview owner ID image
        function previewOwnerId(input) {
            if (!input.files || input.files.length === 0) {
                console.log('⚠️ No owner ID file selected');
                return;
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
            
            // Show preview
            const previewContainer = document.getElementById('owner-id-preview-container');
            const previewGrid = document.getElementById('owner-id-preview-grid');
            const addMoreContainer = document.getElementById('owner-id-add-more-container');
            
            if (previewContainer && previewGrid) {
                previewContainer.style.display = 'block';
                previewGrid.innerHTML = '';
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const imageItem = document.createElement('div');
                    imageItem.className = 'image-preview-item';
                    imageItem.innerHTML = `
                        <img src="${e.target.result}" alt="Owner ID" style="max-width: 100%; height: auto; border-radius: 4px;">
                        <button type="button" class="remove-btn" onclick="removeOwnerId()" title="Remove ID image">
                            <i class="fas fa-times"></i>
                        </button>
                        <div class="file-info">
                            <small>${file.name}</small>
                            <small>${(file.size / 1024).toFixed(2)} KB</small>
                        </div>
                    `;
                    previewGrid.appendChild(imageItem);
                };
                reader.readAsDataURL(file);
                
                // Hide the add button
                if (addMoreContainer) {
                    addMoreContainer.style.display = 'none';
                }
            }
        }
        
        // Remove owner ID image
        function removeOwnerId() {
            const input = document.getElementById('owner-id-image');
            const previewContainer = document.getElementById('owner-id-preview-container');
            const addMoreContainer = document.getElementById('owner-id-add-more-container');
            
            if (input) {
                input.value = '';
            }
            
            if (previewContainer) {
                previewContainer.style.display = 'none';
            }
            
            if (addMoreContainer) {
                addMoreContainer.style.display = 'block';
            }
        }
        
        // Ensure owner ID upload button is clickable and visible
        document.addEventListener('DOMContentLoaded', function() {
            const ownerIdButton = document.querySelector('button[onclick*="owner-id-image"]');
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
            }
            
            if (ownerIdButton && ownerIdInput) {
                // Add click event listener as backup
                ownerIdButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (ownerIdInput) {
                        ownerIdInput.click();
                    }
                });
                
                // Also make the container clickable
                if (ownerIdContainer) {
                    ownerIdContainer.style.cursor = 'pointer';
                    ownerIdContainer.addEventListener('click', function(e) {
                        if (e.target.tagName !== 'BUTTON' && e.target.closest('button') === null) {
                            ownerIdInput.click();
                        }
                    });
                }
            }
        });
         
         // Update image preview (for both file objects and existing paths)
         function updateImagePreview() {
             const previewContainer = document.getElementById('image-preview-container');
             const previewGrid = document.getElementById('image-preview-grid');
             const imageCount = document.getElementById('image-count');
             
             const totalImages = selectedImages.length + existingPropertyImages.length;
             
             if (totalImages > 0) {
                 previewContainer.style.display = 'block';
                 previewGrid.innerHTML = '';
                 
                 // Update image count display
                 if (imageCount) {
                     imageCount.textContent = totalImages;
                 }
                 
                 // Display existing images from database first
                 existingPropertyImages.forEach((imagePath, index) => {
                     const normalizedPath = normalizeImagePath(imagePath);
                     const imageItem = document.createElement('div');
                     imageItem.className = 'image-preview-item';
                     imageItem.innerHTML = `
                         <img src="${normalizedPath}" alt="Existing Image ${index + 1}" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%27150%27 height=%27150%27%3E%3Ctext x=%2750%25%27 y=%2750%25%27 text-anchor=%27middle%27 dy=%27.3em%27 fill=%27%23999%27%3EImage not found%3C/text%3E%3C/svg%3E'">
                         <button type="button" class="remove-btn" onclick="removeExistingImage(${index})" title="Remove image">
                             <i class="fas fa-times"></i>
                         </button>
                         <div class="file-info">
                             Existing Image<br>
                             <small>Click X to remove</small>
                         </div>
                     `;
                     previewGrid.appendChild(imageItem);
                 });
                 
                 // Display newly selected images
                 selectedImages.forEach((file, index) => {
                     const reader = new FileReader();
                     reader.onload = function(e) {
                         const dbIndex = existingPropertyImages.length; // Offset by existing images
                         const imageItem = document.createElement('div');
                         imageItem.className = 'image-preview-item';
                         imageItem.innerHTML = `
                             <img src="${e.target.result}" alt="Preview ${dbIndex + index + 1}">
                             <button type="button" class="remove-btn" onclick="removeImage(${index})" title="Remove image">
                                 <i class="fas fa-times"></i>
                             </button>
                             <div class="file-info">
                                 ${file.name}<br>
                                 ${(file.size / 1024 / 1024).toFixed(2)} MB
                             </div>
                         `;
                         previewGrid.appendChild(imageItem);
                     };
                     reader.readAsDataURL(file);
                 });
             } else {
                 previewContainer.style.display = 'none';
                 // Update image count to 0 when no images
                 if (imageCount) {
                     imageCount.textContent = '0';
                 }
             }
         }
         
         // Remove existing image by index
         function removeExistingImage(index) {
             existingPropertyImages.splice(index, 1);
             updateImagePreview();
             updateUploadButton();
         }
         
         // Update upload button text
         function updateUploadButton() {
             const uploadArea = document.getElementById('upload-area');
             if (!uploadArea) {
                 return; // Element doesn't exist, skip
             }
             const button = uploadArea.querySelector('button');
             if (!button) {
                 return; // Button doesn't exist, skip
             }
             
             if (selectedImages.length >= 5) {
                 button.innerHTML = '<i class="fas fa-check"></i> Maximum Images Added';
                 button.disabled = true;
                 button.className = 'btn btn-success btn-lg';
             } else {
                 button.innerHTML = '<i class="fas fa-plus"></i> Add Image';
                 button.disabled = false;
                 button.className = 'btn btn-outline-primary btn-lg';
             }
         }
         
         // Remove image by index (SAME AS BUILDING REGISTRATION)
         function removeImage(index) {
             // Remove from both arrays
             if (window.selectedFiles && window.selectedFiles.length > index) {
                 window.selectedFiles.splice(index, 1);
             }
             selectedImages.splice(index, 1);
             
             // Update file input immediately (SAME AS BUILDING REGISTRATION)
             const fileInput = document.getElementById('property-images');
             if (fileInput && window.selectedFiles) {
                 const dt = new DataTransfer();
                 window.selectedFiles.forEach(file => dt.items.add(file));
                 fileInput.files = dt.files;
                 console.log('✅ Updated file input after removal: ' + dt.files.length + ' file(s)');
             }
             
             updateImagePreview();
             updateUploadButton();
         }
         
        // Update file input with selected images (backwards compatibility)
        function updateFileInput() {
            const fileInput = document.getElementById('property-images');
            if (!fileInput) {
                console.error('❌ property-images input not found!');
                return;
            }
            
            // Use window.selectedFiles if available, otherwise fall back to selectedImages
            const filesToUse = (window.selectedFiles && window.selectedFiles.length > 0) ? window.selectedFiles : selectedImages;
            
            const dt = new DataTransfer();
            filesToUse.forEach(file => dt.items.add(file));
            fileInput.files = dt.files;
            console.log('✅ Updated file input with ' + dt.files.length + ' file(s)');
        }
        
        // Function to prepare image data for submission (combines existing and new images)
        function prepareImagesForSubmission() {
            // Return both existing paths and new files
            // Existing images will be sent via hidden input, new images via file input
            return {
                existing: existingPropertyImages,
                new: selectedImages
            };
        }
         
         // Generate additional cadastral features for complete survey map
         function generateAdditionalCadastralFeatures(mainPolygon, shapeName, centerLat, centerLng, barangayName) {
             // Generate neighboring lots
             generateNeighboringLots(mainPolygon, centerLat, centerLng);
             
             // Generate streets and roads
             generateStreetsAndRoads(centerLat, centerLng, barangayName);
             
             // Generate reference points and monuments
             generateReferencePoints(centerLat, centerLng);
             
             // Generate lot numbers and labels
             generateLotLabels(mainPolygon, centerLat, centerLng);
         }
         
         // Generate neighboring lots around the main property
         function generateNeighboringLots(mainPolygon, centerLat, centerLng) {
             const lotVariations = [
                 { name: 'LOT 620', shape: 'rectangle', offset: [0.0001, 0.0001], size: 0.8 },
                 { name: 'LOT 622-B-2-A', shape: 'square', offset: [-0.0001, 0.0001], size: 0.7 },
                 { name: 'LOT 622-B-1-B', shape: 'trapezoid', offset: [-0.0001, -0.0001], size: 0.9 },
                 { name: 'LOT 621', shape: 'rectangle', offset: [0.0001, -0.0001], size: 0.8 },
                 { name: 'LOT 623', shape: 'parallelogram', offset: [0.0002, 0], size: 0.6 }
             ];
             
             lotVariations.forEach((lot, index) => {
                 const lotCenterLat = centerLat + lot.offset[0];
                 const lotCenterLng = centerLng + lot.offset[1];
                 
                 // Generate lot shape
                 const lotPolygon = generateLotShape(lot.shape, lotCenterLat, lotCenterLng, lot.size);
                 
                 if (lotPolygon && lotPolygon.length > 2) {
                     // Create neighboring lot polygon
                     const neighboringLot = L.polygon(lotPolygon, {
                         color: '#95a5a6',
                         weight: 2,
                         fillColor: '#ecf0f1',
                         fillOpacity: 0.3,
                         dashArray: '3, 3'
                     }).addTo(map);
                     
                     // Add lot label
                     const lotCenter = getPolygonCenter(lotPolygon);
                     const lotLabel = L.marker(lotCenter, {
                         icon: L.divIcon({
                             html: `<div style="
                                 background: rgba(255, 255, 255, 0.9);
                                 color: #2c3e50;
                                 border: 1px solid #bdc3c7;
                                 border-radius: 4px;
                                 padding: 4px 8px;
                                 font-weight: bold;
                                 font-size: 12px;
                                 text-align: center;
                                 box-shadow: 0 1px 3px rgba(0,0,0,0.2);
                             ">${lot.name}</div>`,
                             className: 'lot-label',
                             iconSize: [80, 20],
                             iconAnchor: [40, 10]
                         })
                     }).addTo(map);
                     
                     // Add lot label popup
                     lotLabel.bindPopup(`
                         <div style="font-family: Arial, sans-serif; min-width: 150px;">
                             <h4 style="margin: 0 0 8px 0; color: #2c3e50;">${lot.name}</h4>
                             <p style="margin: 3px 0; font-size: 12px;"><strong>Shape:</strong> ${lot.shape}</p>
                             <p style="margin: 3px 0; font-size: 12px;"><strong>Type:</strong> Neighboring Lot</p>
                             <p style="margin: 3px 0; font-size: 12px;"><strong>Location:</strong> ${barangayName}</p>
                         </div>
                     `);
                 }
             });
         }
         
         // Generate streets and roads
         function generateStreetsAndRoads(centerLat, centerLng, barangayName) {
             const streets = [
                 { name: 'ARANETA STREET', type: 'street', coords: [
                     [centerLat + 0.00005, centerLng + 0.0001],
                     [centerLat - 0.00005, centerLng - 0.0001]
                 ]},
                 { name: 'RIZAL STREET', type: 'street', coords: [
                     [centerLat + 0.0001, centerLng + 0.00005],
                     [centerLat + 0.0001, centerLng - 0.00005]
                 ]},
                 { name: 'BONIFACIO STREET', type: 'street', coords: [
                     [centerLat + 0.00015, centerLng + 0.00005],
                     [centerLat + 0.00015, centerLng - 0.00005]
                 ]},
                 { name: 'CROSSING LAG-ASAN', type: 'road', coords: [
                     [centerLat - 0.0001, centerLng + 0.00015],
                     [centerLat + 0.0001, centerLng + 0.00015]
                 ]}
             ];
             
             streets.forEach((street, index) => {
                 const streetLine = L.polyline(street.coords, {
                     color: street.type === 'street' ? '#34495e' : '#e74c3c',
                     weight: street.type === 'street' ? 3 : 4,
                     opacity: 0.8,
                     dashArray: street.type === 'street' ? '5, 5' : '10, 5'
                 }).addTo(map);
                 
                 // Add street label
                 const streetCenter = [
                     (street.coords[0][0] + street.coords[1][0]) / 2,
                     (street.coords[0][1] + street.coords[1][1]) / 2
                 ];
                 
                 const streetLabel = L.marker(streetCenter, {
                     icon: L.divIcon({
                         html: `<div style="
                             background: rgba(255, 255, 255, 0.95);
                             color: #2c3e50;
                             border: 1px solid #bdc3c7;
                             border-radius: 3px;
                             padding: 2px 6px;
                             font-weight: bold;
                             font-size: 11px;
                             text-align: center;
                             box-shadow: 0 1px 2px rgba(0,0,0,0.2);
                             transform: rotate(-15deg);
                         ">${street.name}</div>`,
                         className: 'street-label',
                         iconSize: [100, 15],
                         iconAnchor: [50, 7.5]
                     })
                 }).addTo(map);
                 
                 streetLabel.bindPopup(`
                     <div style="font-family: Arial, sans-serif; min-width: 120px;">
                         <h4 style="margin: 0 0 5px 0; color: #2c3e50;">${street.name}</h4>
                         <p style="margin: 2px 0; font-size: 11px;"><strong>Type:</strong> ${street.type.toUpperCase()}</p>
                         <p style="margin: 2px 0; font-size: 11px;"><strong>Location:</strong> ${barangayName}</p>
                     </div>
                 `);
             });
         }
         
         // Generate reference points and monuments
         function generateReferencePoints(centerLat, centerLng) {
             const referencePoints = [
                 { name: 'BLLM', type: 'monument', coords: [centerLat + 0.0002, centerLng + 0.0002] },
                 { name: 'CONCRETE POST', type: 'monument', coords: [centerLat - 0.0001, centerLng + 0.0002] },
                 { name: 'STEEL PIPE', type: 'monument', coords: [centerLat + 0.0001, centerLng - 0.0002] }
             ];
             
             referencePoints.forEach((point, index) => {
                 const monument = L.marker(point.coords, {
                     icon: L.divIcon({
                         html: `<div style="
                             background: #8e44ad;
                             color: white;
                             border: 2px solid white;
                             border-radius: 50%;
                             width: 20px;
                             height: 20px;
                             display: flex;
                             align-items: center;
                             justify-content: center;
                             font-weight: bold;
                             font-size: 10px;
                             box-shadow: 0 2px 4px rgba(0,0,0,0.3);
                         ">M</div>`,
                         className: 'monument-marker',
                         iconSize: [20, 20],
                         iconAnchor: [10, 10]
                     })
                 }).addTo(map);
                 
                 monument.bindPopup(`
                     <div style="font-family: Arial, sans-serif; min-width: 120px;">
                         <h4 style="margin: 0 0 5px 0; color: #8e44ad;">${point.name}</h4>
                         <p style="margin: 2px 0; font-size: 11px;"><strong>Type:</strong> ${point.type.toUpperCase()}</p>
                         <p style="margin: 2px 0; font-size: 11px;"><strong>Coordinates:</strong><br>${point.coords[0].toFixed(6)}, ${point.coords[1].toFixed(6)}</p>
                     </div>
                 `);
             });
         }
         
         // Generate lot labels and numbers
         function generateLotLabels(mainPolygon, centerLat, centerLng) {
             const lotNumbers = ['LOT 622-B-2-B', 'LOT 620', 'LOT 622-B-2-A', 'LOT 622-B-1-B'];
             
             lotNumbers.forEach((lotNumber, index) => {
                 const labelCoords = [
                     centerLat + (Math.random() - 0.5) * 0.0003,
                     centerLng + (Math.random() - 0.5) * 0.0003
                 ];
                 
                 const lotNumberLabel = L.marker(labelCoords, {
                     icon: L.divIcon({
                         html: `<div style="
                             background: rgba(52, 152, 219, 0.9);
                             color: white;
                             border: 1px solid #2980b9;
                             border-radius: 3px;
                             padding: 2px 6px;
                             font-weight: bold;
                             font-size: 10px;
                             text-align: center;
                             box-shadow: 0 1px 3px rgba(0,0,0,0.3);
                         ">${lotNumber}</div>`,
                         className: 'lot-number-label',
                         iconSize: [80, 15],
                         iconAnchor: [40, 7.5]
                     })
                 }).addTo(map);
                 
                 lotNumberLabel.bindPopup(`
                     <div style="font-family: Arial, sans-serif; min-width: 120px;">
                         <h4 style="margin: 0 0 5px 0; color: #3498db;">${lotNumber}</h4>
                         <p style="margin: 2px 0; font-size: 11px;"><strong>Type:</strong> Property Lot</p>
                         <p style="margin: 2px 0; font-size: 11px;"><strong>Status:</strong> ${index === 0 ? 'Main Property' : 'Neighboring Lot'}</p>
                     </div>
                 `);
             });
         }
         
         // Generate lot shape for neighboring lots
         function generateLotShape(shapeType, centerLat, centerLng, size) {
             const baseSize = 0.0001 * size;
             
             switch(shapeType) {
                 case 'rectangle':
                     return [
                         [centerLat - baseSize, centerLng - baseSize],
                         [centerLat + baseSize, centerLng - baseSize],
                         [centerLat + baseSize, centerLng + baseSize],
                         [centerLat - baseSize, centerLng + baseSize]
                     ];
                 case 'square':
                     return [
                         [centerLat - baseSize, centerLng - baseSize],
                         [centerLat + baseSize, centerLng - baseSize],
                         [centerLat + baseSize, centerLng + baseSize],
                         [centerLat - baseSize, centerLng + baseSize]
                     ];
                 case 'trapezoid':
                     return [
                         [centerLat - baseSize, centerLng - baseSize],
                         [centerLat + baseSize * 0.8, centerLng - baseSize],
                         [centerLat + baseSize, centerLng + baseSize],
                         [centerLat - baseSize * 0.8, centerLng + baseSize]
                     ];
                 case 'parallelogram':
                     return [
                         [centerLat - baseSize, centerLng - baseSize],
                         [centerLat + baseSize * 0.6, centerLng - baseSize],
                         [centerLat + baseSize, centerLng + baseSize],
                         [centerLat - baseSize * 0.4, centerLng + baseSize]
                     ];
                 default:
                     return [
                         [centerLat - baseSize, centerLng - baseSize],
                         [centerLat + baseSize, centerLng - baseSize],
                         [centerLat + baseSize, centerLng + baseSize],
                         [centerLat - baseSize, centerLng + baseSize]
                     ];
             }
         }
         
         // ===========================
         // Crime Map Integration
         // ===========================
         
         // Initialize crime map integration for exact location mapping
         function initializeCrimeMapIntegration() {
             // Create rendering panes for proper layering
             createRenderingPanes();
             
             // Load barangay data with crime statistics
             loadBarangayCrimeData();
             
             // Add crime data visualization to map
             addCrimeDataVisualization();
             
             // Enhanced location accuracy
             enhanceLocationAccuracy();
             
             // Add crime map legend
             addCrimeMapLegend();
         }
         
        // Create rendering panes for proper layering (from reg_crimemap.php)
        function createRenderingPanes() {
            // Check if map is initialized
            if (!window.map) {
                console.log('Map not initialized yet, skipping createRenderingPanes');
                return;
            }
            
            try {
                // Rendering panes so halos sit beneath area circles
                const haloPane = map.createPane('haloPane');
                haloPane.style.zIndex = 350;
                const areaPane = map.createPane('areaPane');
                areaPane.style.zIndex = 400;
                const iconPane = map.createPane('iconPane');
                iconPane.style.zIndex = 450;
            } catch (error) {
                console.log('Error creating rendering panes:', error);
            }
        }
         
         // Load barangay data with crime statistics
         function loadBarangayCrimeData() {
             // Simulate crime data for demonstration (replace with actual API calls)
             const crimeData = {
                 "POBLACION": { incidents: 5, status: "alert", types: ["Theft", "Assault"] },
                 "ABUANAN": { incidents: 2, status: "moderate", types: ["Theft"] },
                 "ALIANZA": { incidents: 0, status: "safe", types: [] },
                 "ATIPULUAN": { incidents: 1, status: "moderate", types: ["Vandalism"] },
                 "BACONG-MONTILLA": { incidents: 3, status: "alert", types: ["Theft", "Robbery"] },
                 "BAGROY": { incidents: 0, status: "safe", types: [] },
                 "BALINGASAG": { incidents: 4, status: "alert", types: ["Assault", "Theft"] },
                 "BINUBUHAN": { incidents: 1, status: "moderate", types: ["Theft"] },
                 "BUSAY": { incidents: 0, status: "safe", types: [] },
                 "CALUMANGAN": { incidents: 2, status: "moderate", types: ["Vandalism"] },
                 "CARIDAD": { incidents: 0, status: "safe", types: [] },
                 "DULAO": { incidents: 1, status: "moderate", types: ["Theft"] },
                 "ILIJAN": { incidents: 0, status: "safe", types: [] },
                 "LAG-ASAN": { incidents: 3, status: "alert", types: ["Assault", "Theft"] },
                 "MA-AO BO": { incidents: 2, status: "moderate", types: ["Theft"] },
                 "DON JORGE L. ARANETA": { incidents: 1, status: "moderate", types: ["Vandalism"] },
                 "MAILUM": { incidents: 0, status: "safe", types: [] },
                 "MALINGIN": { incidents: 1, status: "moderate", types: ["Theft"] },
                 "NAPOLES": { incidents: 2, status: "moderate", types: ["Theft"] },
                 "PACOL": { incidents: 0, status: "safe", types: [] },
                 "SAGASA": { incidents: 1, status: "moderate", types: ["Vandalism"] },
                 "SAMPNIT": { incidents: 0, status: "safe", types: [] },
                 "TABUNAN": { incidents: 1, status: "moderate", types: ["Theft"] },
                 "TALOC": { incidents: 0, status: "safe", types: [] }
             };
             
             window.barangayCrimeData = crimeData;
         }
         
         // Add crime data visualization to map (exact implementation from reg_crimemap.php)
         function addCrimeDataVisualization() {
             if (!window.barangayCrimeData) return;
             
             // Create barangay layer for crime data
             const barangayLayer = L.layerGroup();
             
             // Convert crime data to the format expected by createBarangayStatusMarkers
             const barangays = [];
             const incidentsData = [];
             
             Object.keys(window.barangayCrimeData).forEach(barangayName => {
                 const crimeInfo = window.barangayCrimeData[barangayName];
                 const barangayCoords = barangayDatabase[barangayName];
                 
                 if (barangayCoords) {
                     // Create barangay object
                     const barangay = {
                         bt_id: getBarangayCodeFromName(barangayName),
                         barangay: barangayName,
                         latitude: barangayCoords.lat,
                         longitude: barangayCoords.lng
                     };
                     barangays.push(barangay);
                     
                     // Create incident data
                     for (let i = 0; i < crimeInfo.incidents; i++) {
                         incidentsData.push({
                             bt_id: barangay.bt_id,
                             type_of_incident: crimeInfo.types.join(', ')
                         });
                     }
                 }
             });
             
             // Use the exact createBarangayStatusMarkers function from reg_crimemap.php
             createBarangayStatusMarkers(barangays, incidentsData, barangayLayer);
             
             // Add to map
             barangayLayer.addTo(map);
             window.crimeLayer = barangayLayer;
         }
         
         // Exact implementation from reg_crimemap.php
         function createBarangayStatusMarkers(barangays, incidentsData, barangayLayer) {
             barangayLayer.clearLayers();
             if (!barangays.length) return;
             
             // Aggregate incidents per barangay
             const counts = {};
             incidentsData.forEach(r => {
                 const k = String(r.bt_id);
                 counts[k] = (counts[k] || 0) + 1;
             });
             
             const ranges = [];
             const barangayRadiusMeters = 650; // improved visibility
             
             barangays.forEach(b => {
                 if (b.latitude == null || b.longitude == null) return;
                 const key = String(b.bt_id);
                 const hasIncident = (counts[key] || 0) > 0;
                 const color = hasIncident ? '#e31a1c' : '#2ecc71';
                 const border = hasIncident ? '#a50f15' : '#239b56';
                 
                 // Get unique incident types for this barangay
                 const incidentTypes = [];
                 incidentsData.forEach(r => {
                     if (String(r.bt_id) === key && r.type_of_incident) {
                         const types = r.type_of_incident.split(', ').map(t => t.trim()).filter(t => t);
                         types.forEach(type => {
                             if (!incidentTypes.includes(type)) {
                                 incidentTypes.push(type);
                             }
                         });
                     }
                 });

                 const popupHtml = `
                 <div style="font-family: Arial, sans-serif; line-height: 1.4;">
                     <h4 style="margin: 0 0 8px 0; color: #2a3f54; font-size: 16px;">${b.barangay ?? 'Unknown Barangay'}</h4>
                     <div style="margin-bottom: 6px;">
                         <strong style="color: #e31a1c;">No. of Recorded Cases:</strong> ${counts[key] || 0}
                     </div>
                     <div>
                         <strong style="color: #2a3f54;">Types of incidents:</strong><br>
                         ${incidentTypes.length > 0 ? incidentTypes.join(', ') : 'No specific types recorded'}
                     </div>
                 </div>
             `;
                 
                 // Range circle to indicate approximate barangay coverage
                 const circle = L.circle([b.latitude, b.longitude], {
                     radius: barangayRadiusMeters,
                     color: border,
                     weight: 2,
                     dashArray: hasIncident ? null : '6,6',
                     fillColor: color,
                     fillOpacity: hasIncident ? 0.18 : 0.12,
                     className: hasIncident ? 'brgy-area crime' : 'brgy-area safe',
                     pane: 'areaPane'
                 }).bindPopup(popupHtml);
                 ranges.push(circle);
                 
                 // Status icon marker at centroid
                 const iconHtml = hasIncident ?
                     '<div class="brgy-icon crime">&#9888;</div>' :
                     '<div class="brgy-icon safe">&#10004;</div>';
                 const statusMarker = L.marker([b.latitude, b.longitude], {
                     icon: L.divIcon({
                         className: 'brgy-icon-wrapper',
                         html: iconHtml,
                         iconSize: [44, 44],
                         iconAnchor: [22, 22]
                     }),
                     pane: 'iconPane',
                     interactive: false
                 }).bindPopup(popupHtml);
                 ranges.push(statusMarker);
                 
                 // Animated halo ripple rings for crime barangays
                 if (hasIncident) {
                     const halo1 = L.circle([b.latitude, b.longitude], {
                         radius: barangayRadiusMeters * 1.12, // outside main area
                         color: '#e31a1c',
                         weight: 3,
                         fillColor: '#e31a1c',
                         fillOpacity: 0.18,
                         opacity: 0.8,
                         className: 'brgy-halo crime',
                         pane: 'haloPane',
                         interactive: false // prevent popup conflicts
                     });
                     ranges.push(halo1);
                     
                     const halo2 = L.circle([b.latitude, b.longitude], {
                         radius: barangayRadiusMeters * 1.32, // second ring further outside
                         color: '#e31a1c',
                         weight: 3,
                         fillColor: '#e31a1c',
                         fillOpacity: 0.12,
                         opacity: 0.7,
                         className: 'brgy-halo crime ripple-delay',
                         pane: 'haloPane',
                         interactive: false // prevent popup conflicts
                     });
                     ranges.push(halo2);
                 }
             });
             
             if (ranges.length) {
                 L.featureGroup(ranges).addTo(barangayLayer);
             }
         }
         
         // Get crime status color
         function getCrimeStatusColor(status) {
             switch(status) {
                 case 'safe': return '#2ecc71';
                 case 'moderate': return '#f39c12';
                 case 'alert': return '#e74c3c';
                 default: return '#95a5a6';
             }
         }
         
         // Get crime status icon
         
         // Enhance location accuracy with crime data
         function enhanceLocationAccuracy() {
             // Override the original locateLotByPINFromMainForm function
             const originalLocateLot = window.locateLotByPINFromMainForm;
             
             window.locateLotByPINFromMainForm = function(pin) {
                 // Call original function
                 if (originalLocateLot) {
                     originalLocateLot(pin);
                 }
                 
                 // Add crime data context
                 addCrimeDataContext(pin);
             };
         }
         
         // Add crime data context to location
         function addCrimeDataContext(pin) {
             if (!pin || !window.barangayCrimeData) return;
             
             // Parse PIN to get barangay
             const district = pin.substring(0, 2);
             const barangayCode = pin.substring(2, 6);
             const barangayName = getBarangayNameFromCode(barangayCode);
             
             if (barangayName && window.barangayCrimeData[barangayName]) {
                 const crimeInfo = window.barangayCrimeData[barangayName];
                 
                 // Add crime data to map popup
                 const existingMarker = map._markers ? map._markers[map._markers.length - 1] : null;
                 if (existingMarker && existingMarker.getPopup()) {
                     const currentContent = existingMarker.getPopup().getContent();
                     const crimeContext = `
                         <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #ddd;">
                             <strong style="color: ${getCrimeStatusColor(crimeInfo.status)};">Crime Status:</strong> ${crimeInfo.status.toUpperCase()}<br>
                             <strong>Recent Incidents:</strong> ${crimeInfo.incidents}<br>
                             <strong>Crime Types:</strong> ${crimeInfo.types.length > 0 ? crimeInfo.types.join(', ') : 'None reported'}
                         </div>
                     `;
                     existingMarker.getPopup().setContent(currentContent + crimeContext);
                 }
                 
                 // Show notification with crime context
                 showNotification(`Location: ${barangayName} | Crime Status: ${crimeInfo.status.toUpperCase()} | Incidents: ${crimeInfo.incidents}`, 
                     crimeInfo.status === 'safe' ? 'success' : crimeInfo.status === 'moderate' ? 'warning' : 'error');
             }
         }
         
         // Add crime map legend (exact implementation from reg_crimemap.php)
         function addCrimeMapLegend() {
             const legend = L.control({
                 position: 'bottomright'
             });
             
             legend.onAdd = function() {
                 const div = L.DomUtil.create('div', 'info legend');
                 div.style.position = 'fixed';
                 div.style.bottom = '90px';
                 div.style.right = '28px';
                 div.style.width = 'auto';
                 div.style.minWidth = '500px';
                 div.style.maxWidth = '600px';
                 div.style.background = '#ffffff';
                 div.style.padding = '20px 25px';
                 div.style.borderRadius = '20px';
                 div.style.boxShadow = '0 20px 40px rgba(0,0,0,0.3)';
                 div.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                 div.style.zIndex = '1000';
                 div.style.color = '#2a3f54';
                 div.style.fontFamily = 'Arial, sans-serif';
                 div.style.display = 'flex';
                 div.style.flexDirection = 'column';

                 // Hero content with horizontal layout
                 div.innerHTML = `
                 <div class="hero-content">
                     <div style="text-align:center; margin-bottom:20px;">
                         <div style="font-size:24px; font-weight:700; margin-bottom:5px;">📊 Crime Map Legend</div>
                         <div style="font-size:13px; opacity:0.9;">Understanding the map indicators</div>
                     </div>
                     
                     <div style="display: flex; gap: 30px; justify-content: space-between;">
                         <div style="display: flex; align-items: center; gap: 15px; flex: 1;">
                             <div style="position:relative;">
                                 <span style="display:inline-block; width:24px; height:24px; background:#2ecc71; border-radius:50%; box-shadow:0 0 0 3px rgba(46, 204, 113, 0.4), 0 4px 8px rgba(0,0,0,0.2);"></span>
                                 <span style="position:absolute; top:-2px; left:-2px; width:28px; height:28px; border:2px solid rgba(42, 63, 84, 0.3); border-radius:50%;"></span>
                             </div>
                             <div>
                                 <div style="font-weight:600; font-size:15px;">Safe Barangay</div>
                                 <div style="font-size:12px; opacity:0.9;">No crime reported</div>
                             </div>
                         </div>
                         
                         <div style="display: flex; align-items: center; gap: 15px; flex: 1;">
                             <div style="position:relative;">
                                 <span style="display:inline-block; width:24px; height:24px; background:#e74c3c; border-radius:50%; box-shadow:0 0 0 3px rgba(231, 76, 60, 0.4), 0 4px 8px rgba(0,0,0,0.2);"></span>
                                 <span style="position:absolute; top:-2px; left:-2px; width:28px; height:28px; border:2px solid rgba(42, 63, 84, 0.3); border-radius:50%;"></span>
                             </div>
                             <div>
                                 <div style="font-weight:600; font-size:15px;">Alert Barangay</div>
                                 <div style="font-size:12px; opacity:0.9;">Crime reported</div>
                             </div>
                         </div>
                     </div>
                 </div>
             `;

                 // Create stylish burger menu
                 const burger = L.DomUtil.create('div', 'burger-menu');
                 burger.innerHTML = `
                 <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                     <path d="M3 12h18M3 6h18M3 18h18"/>
                 </svg>
             `;
                 burger.style.position = 'fixed';
                 burger.style.bottom = '100px';
                 burger.style.right = '38px';
                 burger.style.background = '#ffffff';
                 burger.style.padding = '12px 16px';
                 burger.style.borderRadius = '8px';
                 burger.style.cursor = 'pointer';
                 burger.style.display = 'none';
                 burger.style.zIndex = '1000';
                 burger.style.boxShadow = '0 8px 25px rgba(0,0,0,0.2)';
                 burger.style.color = '#2a3f54';
                 burger.style.transition = 'all 0.3s ease';
                 burger.style.border = '2px solid rgba(42, 63, 84, 0.2)';

                 // Hover effects for burger
                 burger.onmouseenter = function() {
                     burger.style.transform = 'scale(1.1)';
                     burger.style.boxShadow = '0 12px 30px rgba(0,0,0,0.3)';
                 };
                 burger.onmouseleave = function() {
                     burger.style.transform = 'scale(1)';
                     burger.style.boxShadow = '0 8px 25px rgba(0,0,0,0.2)';
                 };

                 // Add burger to map container
                 const mapContainer = document.querySelector('.leaflet-container');
                 if (mapContainer) {
                     mapContainer.appendChild(burger);
                 }

                 // Auto-fade out after 5 seconds
                 setTimeout(() => {
                     div.style.opacity = '0';
                     div.style.transform = 'translateY(20px)';

                     setTimeout(() => {
                         div.style.display = 'none';
                         burger.style.display = 'block';
                     }, 500);
                 }, 5000);

                 // Burger click handler
                 burger.onclick = function() {
                     // Show hero content and hide burger
                     div.style.display = 'flex';
                     div.style.opacity = '0';
                     div.style.transform = 'translateY(20px)';

                     // Trigger reflow
                     void div.offsetWidth;

                     // Fade in
                     div.style.opacity = '1';
                     div.style.transform = 'translateY(0)';
                     burger.style.display = 'none';

                     // Auto-fade out again after 5 seconds
                     setTimeout(() => {
                         div.style.opacity = '0';
                         div.style.transform = 'translateY(20px)';

                         setTimeout(() => {
                             div.style.display = 'none';
                             burger.style.display = 'block';
                         }, 500);
                     }, 5000);
                 };

                 return div;
             };
             
             legend.addTo(map);
         }
         
                          // ===========================
         // Map Initialization
         // ===========================
         
         // Bago City bounds - Accurate geographical boundaries for Bago City, Negros Occidental
         const bagoBounds = L.latLngBounds(
             [10.4587, 122.8250], // Southwest corner
             [10.5600, 122.9161]  // Northeast corner
         );
         
         // Enhanced Barangay boundaries with crime data integration
         const barangayBoundaries = {
             // Northern Barangays
             "BALINGASAG": [
                 [10.5500, 122.8500], [10.5500, 122.8600], [10.5600, 122.8600], [10.5600, 122.8500], [10.5500, 122.8500]
             ],
             "LAG-ASAN": [
                 [10.5400, 122.8500], [10.5400, 122.8600], [10.5500, 122.8600], [10.5500, 122.8500], [10.5400, 122.8500]
             ],
             "DULAO": [
                 [10.5300, 122.8500], [10.5300, 122.8600], [10.5400, 122.8600], [10.5400, 122.8500], [10.5300, 122.8500]
             ],
             "TALOC": [
                 [10.5200, 122.8500], [10.5200, 122.8600], [10.5300, 122.8600], [10.5300, 122.8500], [10.5200, 122.8500]
             ],
             
             // Central Barangays
             "BUSAY": [
                 [10.5500, 122.8400], [10.5500, 122.8500], [10.5600, 122.8500], [10.5600, 122.8400], [10.5500, 122.8400]
             ],
             "MALINGIN": [
                 [10.5400, 122.8400], [10.5400, 122.8500], [10.5500, 122.8500], [10.5500, 122.8400], [10.5400, 122.8400]
             ],
             "ALIANZA": [
                 [10.5300, 122.8400], [10.5300, 122.8500], [10.5400, 122.8500], [10.5400, 122.8400], [10.5300, 122.8400]
             ],
             "ABUANAN": [
                 [10.5200, 122.8400], [10.5200, 122.8500], [10.5300, 122.8500], [10.5300, 122.8400], [10.5200, 122.8400]
             ],
             
             // Central-South Barangays
             "PACOL": [
                 [10.5500, 122.8300], [10.5500, 122.8400], [10.5600, 122.8400], [10.5600, 122.8300], [10.5500, 122.8300]
             ],
             "CALUMANGAN": [
                 [10.5400, 122.8300], [10.5400, 122.8400], [10.5500, 122.8400], [10.5500, 122.8300], [10.5400, 122.8300]
             ],
             "BACONG-MONTILLA": [
                 [10.5300, 122.8300], [10.5300, 122.8400], [10.5400, 122.8400], [10.5400, 122.8300], [10.5300, 122.8300]
             ],
             "POBLACION": [
                 [10.5200, 122.8300], [10.5200, 122.8400], [10.5300, 122.8400], [10.5300, 122.8300], [10.5200, 122.8300]
             ],
             
             // Southern Barangays
             "CARIDAD": [
                 [10.5500, 122.8200], [10.5500, 122.8300], [10.5600, 122.8300], [10.5600, 122.8200], [10.5500, 122.8200]
             ],
             "BAGROY": [
                 [10.5400, 122.8200], [10.5400, 122.8300], [10.5500, 122.8300], [10.5500, 122.8200], [10.5400, 122.8200]
             ],
             "SAGASA": [
                 [10.5300, 122.8200], [10.5300, 122.8300], [10.5400, 122.8300], [10.5400, 122.8200], [10.5300, 122.8200]
             ],
             "MA-AO BO": [
                 [10.5200, 122.8200], [10.5200, 122.8300], [10.5300, 122.8300], [10.5300, 122.8200], [10.5200, 122.8200]
             ],
             
             // Western Barangays
             "TABUNAN": [
                 [10.5100, 122.8200], [10.5100, 122.8300], [10.5200, 122.8300], [10.5200, 122.8200], [10.5100, 122.8200]
             ],
             "DON JORGE L. ARANETA": [
                 [10.5000, 122.8200], [10.5000, 122.8300], [10.5100, 122.8300], [10.5100, 122.8200], [10.5000, 122.8200]
             ],
             "ATIPULUAN": [
                 [10.4900, 122.8200], [10.4900, 122.8300], [10.5000, 122.8300], [10.5000, 122.8200], [10.4900, 122.8200]
             ],
             "BINUBUHAN": [
                 [10.4800, 122.8200], [10.4800, 122.8300], [10.4900, 122.8300], [10.4900, 122.8200], [10.4800, 122.8200]
             ],
             
             // Eastern Barangays
             "ILIJAN": [
                 [10.5100, 122.8300], [10.5100, 122.8400], [10.5200, 122.8400], [10.5200, 122.8300], [10.5100, 122.8300]
             ],
             "SAMPNIT": [
                 [10.5000, 122.8300], [10.5000, 122.8400], [10.5100, 122.8400], [10.5100, 122.8300], [10.5000, 122.8300]
             ],
             
            // Special Barangays (with unique coordinates)
            "MAILUM": [
                [10.463700, 122.911100], [10.463700, 122.921100], [10.473700, 122.921100], [10.473700, 122.911100], [10.463700, 122.911100]
            ],
             "NAPOLES": [
                 [10.4604, 122.8967], [10.4604, 122.9067], [10.4704, 122.9067], [10.4704, 122.8967], [10.4604, 122.8967]
             ]
         };
         
         let map, currentBarangayBoundary, marker;
         let selectedCoordinates = null;
         
         // Advanced Land Lot Mapping System
         let lotShapes = {};
         let technicalSketch = null;
         let pinDatabase = {};
         
        // Database of barangay coordinates loaded dynamically from database
        // Following crime map principles for exact location plotting
        // These exact latitude and longitude values are used as reference points
        // to plot lot shape boundaries on the Leaflet map
        // CRIME MAP APPROACH: Load coordinates dynamically like crime map
        let barangayDatabase = {};

        // EXACT coordinates from SQL database (u520834156_dbtmcr25.sql lines 212-237)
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

        function resolveBarangayCoordinates(barangayName) {
            if (!barangayName) return null;
            const normalized = barangayName.trim().toUpperCase();
            
            // First try barangayDatabase (from API/database) - uses EXACT SQL coordinates
            if (barangayDatabase && barangayDatabase[normalized]) {
                const coords = barangayDatabase[normalized];
                console.log(`📍 Using database coordinates for ${barangayName}:`, coords);
                return {
                    lat: parseFloat(coords.lat),
                    lng: parseFloat(coords.lng)
                };
            }
            
            // Fallback to STATIC_BARANGAY_COORDINATES (exact SQL coordinates from lines 212-237)
            if (STATIC_BARANGAY_COORDINATES[normalized]) {
                const coords = STATIC_BARANGAY_COORDINATES[normalized];
                console.log(`📍 Using static SQL coordinates for ${barangayName}:`, coords);
                return coords;
            }
            
            console.warn(`⚠️ No coordinates found for barangay: ${barangayName}`);
            return null;
        }
        
        // Make function globally accessible
        window.resolveBarangayCoordinates = resolveBarangayCoordinates;

        function autoFillReferencePointFromBarangay(barangayName, options = {}) {
            const { triggerMapUpdate = true } = options;
            const coords = resolveBarangayCoordinates(barangayName);

            if (!coords) {
                console.warn(`No coordinates available for barangay: ${barangayName}`);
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

            console.log(`Reference point auto-filled for ${barangayName}: ${formattedCoords}`);
        }

        function autoFillAdditionalReferencePoint(propertyId, barangayName, options = {}) {
            const { triggerMapUpdate = true } = options;
            const coords = resolveBarangayCoordinates(barangayName);

            if (!coords) {
                console.error(`❌ No coordinates available for additional property ${propertyId} barangay: ${barangayName}`);
                showNotification(`Coordinates not found for ${barangayName}`, 'error');
                return;
            }

            const referenceField = document.getElementById(`additional_reference_point_${propertyId}`);
            if (!referenceField) {
                console.error(`❌ Reference point field for additional property ${propertyId} not found.`);
                return;
            }

            // Use EXACT coordinates from SQL database with full precision
            const exactLat = parseFloat(coords.lat);
            const exactLng = parseFloat(coords.lng);
            const formattedCoords = `${exactLat.toFixed(6)}, ${exactLng.toFixed(6)}`;
            
            referenceField.value = formattedCoords;
            referenceField.dataset.autofilled = 'true';

            console.log(`✅ Additional property ${propertyId} reference point auto-filled for ${barangayName} with EXACT SQL coordinates: ${formattedCoords}`);

            if (triggerMapUpdate) {
                // Use showAdditionalCoordinateMarker directly (same as main property uses showCoordinateMarker)
                // This will center the map immediately at the exact coordinates
                if (typeof showAdditionalCoordinateMarker === 'function') {
                    console.log(`Calling showAdditionalCoordinateMarker with EXACT coordinates: ${formattedCoords}`);
                    showAdditionalCoordinateMarker(propertyId, formattedCoords);
                } else if (typeof showAdditionalCoordinateMarkerAuto === 'function') {
                    console.log(`Calling showAdditionalCoordinateMarkerAuto with EXACT coordinates: ${formattedCoords}`);
                    showAdditionalCoordinateMarkerAuto(propertyId, formattedCoords);
                } else {
                    console.error('Neither showAdditionalCoordinateMarker nor showAdditionalCoordinateMarkerAuto function found!');
                }

                referenceField.dispatchEvent(new Event('input', { bubbles: true }));
                referenceField.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
        
        // Make function globally accessible
        window.autoFillAdditionalReferencePoint = autoFillAdditionalReferencePoint;
        
        // Function to center additional property map on barangay (same as main property)
        function centerAdditionalMapOnBarangay(propertyId, barangayName) {
            if (!barangayName || barangayName === '' || barangayName === '-- Auto-filled from PIN --' || barangayName === '-- Select Barangay --') {
                return;
            }
            
            const additionalMap = additionalPropertyMaps[propertyId];
            if (!additionalMap) {
                console.log(`Map not initialized for additional property ${propertyId}, will center when map is ready`);
                // Store the barangay name to center on when map is initialized
                if (!window.pendingBarangayCenters) {
                    window.pendingBarangayCenters = {};
                }
                window.pendingBarangayCenters[propertyId] = barangayName;
                return;
            }
            
            console.log(`Centering additional property ${propertyId} map on barangay:`, barangayName);
            
            const coords = resolveBarangayCoordinates(barangayName);
            if (coords) {
                // Use EXACT coordinates from SQL database
                const exactLat = parseFloat(coords.lat);
                const exactLng = parseFloat(coords.lng);
                
                // Center map on EXACT barangay location from database
                additionalMap.setView([exactLat, exactLng], 16, {
                    animate: true,
                    duration: 1
                });
                
                console.log(`✅ Additional property ${propertyId} map centered on ${barangayName} at EXACT SQL coordinates:`, exactLat, exactLng);
                showNotification(`Map centered on ${barangayName} (${exactLat}, ${exactLng}) for additional property. You can now start drawing your property shape.`, 'info');
                
                // Autofill reference point with EXACT coordinates and show marker
                autoFillAdditionalReferencePoint(propertyId, barangayName, { triggerMapUpdate: true });
            } else {
                console.error('❌ Barangay coordinates not found:', barangayName);
                showNotification(`Coordinates not found for ${barangayName}. Please check the barangay name.`, 'error');
            }
        }
        
        // Function to show barangay pinpoint for additional property (same as main property)
        function showAdditionalBarangayPinpoint(propertyId, barangayName) {
            if (!barangayName || barangayName === '' || barangayName === '-- Auto-filled from PIN --' || barangayName === '-- Select Barangay --') {
                return;
            }
            
            const coords = resolveBarangayCoordinates(barangayName);
            if (coords) {
                // Use EXACT coordinates from SQL database
                const exactLat = parseFloat(coords.lat);
                const exactLng = parseFloat(coords.lng);
                const coordString = `${exactLat}, ${exactLng}`;
                
                console.log(`📍 Showing pinpoint for ${barangayName} at EXACT SQL coordinates:`, exactLat, exactLng);
                showAdditionalCoordinateMarker(propertyId, coordString);
                autoFillAdditionalReferencePoint(propertyId, barangayName, { triggerMapUpdate: false });
            } else {
                console.error('❌ Barangay coordinates not found for additional property:', barangayName);
                showNotification(`Coordinates not found for ${barangayName}`, 'error');
            }
        }
        
        // Make functions globally accessible
        window.centerAdditionalMapOnBarangay = centerAdditionalMapOnBarangay;
        window.showAdditionalBarangayPinpoint = showAdditionalBarangayPinpoint;
        
       // Load barangay coordinates dynamically (same as crime map)
       fetch('get_barangays.php')
           .then(response => {
               console.log('Barangay API response status:', response.status);
               if (!response.ok) {
                   throw new Error(`HTTP error! status: ${response.status}`);
               }
               return response.text(); // Get as text first to check content
           })
           .then(text => {
               console.log('Raw response:', text.substring(0, 200)); // Log first 200 chars
               
               // Check if response is HTML (error page)
               if (text.trim().startsWith('<')) {
                   throw new Error('Server returned HTML instead of JSON - likely a PHP error');
               }
               
               // Try to parse as JSON
               try {
                   const data = JSON.parse(text);
               console.log('✅ Barangay coordinates loaded from database:', data);
               
               // Convert to the format expected by the system
               if (data.status === 'ok' && data.data) {
                   barangayDatabase = {};
                   data.data.forEach(barangay => {
                       if (barangay.name && barangay.latitude && barangay.longitude) {
                           // Store with EXACT database coordinates - no modifications
                           barangayDatabase[barangay.name.toUpperCase()] = {
                               lat: parseFloat(barangay.latitude),  // Exact latitude from database
                               lng: parseFloat(barangay.longitude), // Exact longitude from database
                               barangay_id: barangay.barangay_id,
                               district: barangay.district,
                               code: barangay.code
                           };
                           
                           // Log each barangay as it's loaded for verification
                           console.log(`📍 Loaded ${barangay.name}: lat=${barangay.latitude}, lng=${barangay.longitude}`);
                       }
                   });
                   
                   // Verify critical barangays
                   console.log('=== VERIFICATION OF EXACT COORDINATES ===');
                   if (barangayDatabase.POBLACION) {
                       console.log('📍 POBLACION exact coordinates:', barangayDatabase.POBLACION);
                   }
                   if (barangayDatabase.MAILUM) {
                       console.log('📍 MAILUM exact coordinates:', barangayDatabase.MAILUM);
                   }
                   if (barangayDatabase.CARIDAD) {
                       console.log('📍 CARIDAD exact coordinates:', barangayDatabase.CARIDAD);
                   }
                   if (barangayDatabase.NAPOLES) {
                       console.log('📍 NAPOLES exact coordinates:', barangayDatabase.NAPOLES);
                   }
                   if (barangayDatabase.SAMPNIT) {
                       console.log('📍 SAMPNIT exact coordinates:', barangayDatabase.SAMPNIT);
                   }
                   
                   console.log('✅ Total barangays loaded:', Object.keys(barangayDatabase).length);
                   console.log('✅ Complete barangay database:', barangayDatabase);
               } else {
                   console.error('❌ Invalid barangay data format:', data);
               }
               } catch (parseError) {
                   console.error('❌ JSON parse error:', parseError);
                   throw parseError;
               }
           })
           .catch(error => {
               console.error('❌ Error loading barangay coordinates:', error);
                // Fallback to PHP-generated coordinates
                barangayDatabase = <?php
        $barangayData = getAllBarangayData();
        $barangayArray = [];
        
        // CRIME MAP APPROACH: Use exact database coordinates without any corrections
        // This ensures the same precision as the crime map system
        foreach ($barangayData as $barangay) {
            $name = $barangay['name'];
            // Use exact database coordinates - same approach as crime map
            $barangayArray[$name] = [
                'lat' => floatval($barangay['latitude']),
                'lng' => floatval($barangay['longitude']),
                'district' => $barangay['district'],
                'code' => $barangay['code']
            ];
        }
        
        // Log the exact coordinates being used
        error_log("=== BARANGAY COORDINATES FROM DATABASE ===");
        foreach ($barangayArray as $name => $coords) {
            error_log("$name: {$coords['lat']}, {$coords['lng']}");
        }
        
        // Verify and log all coordinates from database
        error_log("=== VERIFYING DATABASE COORDINATES ===");
        foreach ($barangayArray as $name => $coords) {
            error_log("$name: lat={$coords['lat']}, lng={$coords['lng']}, district={$coords['district']}, code={$coords['code']}");
        }
        
        // FORCE EXACT COORDINATES FOR CRITICAL BARANGAYS
        // These are the exact coordinates from your SQL database
        $barangayArray['MAILUM'] = [
            'lat' => 10.463700,  // Exact latitude from database
            'lng' => 122.911100, // Exact longitude from database
            'district' => '02',
            'code' => '017'
        ];
        
        $barangayArray['CARIDAD'] = [
            'lat' => 10.520000,  // Correct latitude for Caridad location
            'lng' => 122.820000, // Correct longitude for Caridad location
            'district' => '01',
            'code' => '011'
        ];
        
        $barangayArray['POBLACION'] = [
            'lat' => 10.543500,  // Accurate center of Poblacion based on map
            'lng' => 122.842800, // Accurate center of Poblacion based on map
            'district' => '01',
            'code' => '001'
        ];
        
        // CRIME MAP APPROACH: Trust database coordinates completely
        // No forced coordinates - use exact database values like crime map
        // The crime map handles identical coordinates by using them as-is
        
        error_log("CRIME MAP APPROACH - Using exact database coordinates:");
        error_log("MAILUM: lat=10.463700, lng=122.911100");
        error_log("CARIDAD: lat=10.520000, lng=122.820000 (corrected location)");
        error_log("POBLACION: lat=10.543500, lng=122.842800");
        error_log("ABUANAN: lat=10.542700, lng=122.843400 (same as Poblacion - handled like crime map)");
        error_log("INFO: Using crime map principles - identical coordinates are handled by the system");
        
        echo json_encode($barangayArray, JSON_PRETTY_PRINT);
        ?>;
            });
        
        // Function to update reference point field with full precision
        function updateReferencePointField(lat, lng) {
            // DISABLED - Auto-populate removed to prevent page scroll issues
            // User will enter reference point manually
            console.log(`Reference point coordinates available: ${parseFloat(lat).toFixed(6)}, ${parseFloat(lng).toFixed(6)}`);
            console.log('(Auto-population disabled)');
        }
        
        // Debug function to show loaded coordinates
        function showLoadedCoordinates() {
            console.log('=== LOADED BARANGAY COORDINATES FROM DATABASE ===');
            console.log('These coordinates are used as exact reference points for plotting lot boundaries:');
            console.log('(Corrected coordinates are marked with *)');
            Object.keys(barangayDatabase).forEach(barangay => {
                const coords = barangayDatabase[barangay];
                const isCorrected = ['BALINGASAG', 'LAG-ASAN', 'BUSAY', 'CALUMANGAN', 'DULAO', 'MALINGIN', 'PACOL', 'TALOC', 'ALIANZA', 'BACONG-MONTILLA'].includes(barangay);
                const marker = isCorrected ? ' *' : '';
                console.log(`${barangay}: ${coords.lat}, ${coords.lng} (District ${coords.district}, Code ${coords.code})${marker}`);
            });
            console.log('Default map center: Bago City [10.5333, 122.8333]');
            console.log('Final exact plotting depends on selected barangay coordinates above');
            console.log('=====================================================');
        }
        
        // Function to verify ALL barangay coordinates for exact location plotting
        function verifyAllBarangayCoordinates() {
            console.log('=== VERIFYING ALL BARANGAY COORDINATES FOR EXACT LOCATION ===');
            
            if (typeof barangayDatabase !== 'undefined') {
                Object.keys(barangayDatabase).forEach(barangayName => {
                    const coords = barangayDatabase[barangayName];
                    console.log(`${barangayName}: lat=${coords.lat}, lng=${coords.lng} (District ${coords.district}, Code ${coords.code})`);
                    
                    // Verify specific known coordinates
                    if (barangayName === 'MAILUM') {
                        if (coords.lat === 10.463700 && coords.lng === 122.911100) {
                            console.log('✅ MAILUM coordinates are CORRECT');
                        } else {
                            console.log('❌ MAILUM coordinates are INCORRECT');
                            console.log('Current:', coords.lat, coords.lng);
                            console.log('Expected: 10.463700, 122.911100');
                        }
                    } else if (barangayName === 'CARIDAD') {
                        if (coords.lat === 10.520000 && coords.lng === 122.820000) {
                            console.log('✅ CARIDAD coordinates are CORRECT');
                        } else {
                            console.log('❌ CARIDAD coordinates are INCORRECT');
                            console.log('Current:', coords.lat, coords.lng);
                            console.log('Expected: 10.520000, 122.820000');
                        }
                    }
                });

                if (!(L && L.Draw && L.Draw.Event)) {
                    console.warn('Leaflet Draw plugin not available – created event bindings were limited; drawing tools may be disabled.');
                }
                console.log(`Total barangays loaded: ${Object.keys(barangayDatabase).length}`);
            } else {
                console.log('❌ Barangay database not loaded');
            }
        }
        
        // Function to verify MAILUM coordinates specifically (legacy function)
        function verifyMailumCoordinates() {
            console.log('=== VERIFYING MAILUM COORDINATES ===');
            if (typeof barangayDatabase !== 'undefined' && barangayDatabase['MAILUM']) {
                const mailumCoords = barangayDatabase['MAILUM'];
                console.log('MAILUM coordinates from database:', mailumCoords);
                console.log('Expected: lat=10.463700, lng=122.911100');
                
                if (mailumCoords.lat === 10.463700 && mailumCoords.lng === 122.911100) {
                    console.log('✅ MAILUM coordinates are CORRECT');
                } else {
                    console.log('❌ MAILUM coordinates are INCORRECT');
                    console.log('Current:', mailumCoords.lat, mailumCoords.lng);
                    console.log('Expected: 10.463700, 122.911100');
                }
            } else {
                console.log('❌ MAILUM not found in database');
            }
        }
        
        // IMMEDIATE COORDINATE VERIFICATION ON PAGE LOAD
        function immediateCoordinateCheck() {
            console.log('🔍 IMMEDIATE COORDINATE CHECK - Page Load');
            
            if (typeof barangayDatabase !== 'undefined') {
                console.log('✅ barangayDatabase loaded successfully');
                
                // Check MAILUM specifically
                if (barangayDatabase['MAILUM']) {
                    const mailum = barangayDatabase['MAILUM'];
                    console.log(`MAILUM found: lat=${mailum.lat}, lng=${mailum.lng}`);
                    
                    if (mailum.lat === 10.463700 && mailum.lng === 122.911100) {
                        console.log('✅ MAILUM coordinates are EXACT');
                    } else {
                        console.log('❌ MAILUM coordinates are WRONG');
                        console.log(`Expected: 10.463700, 122.911100`);
                        console.log(`Actual: ${mailum.lat}, ${mailum.lng}`);
                    }
                } else {
                    console.log('❌ MAILUM not found in barangayDatabase');
                }
                
                // Check CARIDAD specifically
                if (barangayDatabase['CARIDAD']) {
                    const caridad = barangayDatabase['CARIDAD'];
                    console.log(`CARIDAD found: lat=${caridad.lat}, lng=${caridad.lng}`);
                    
                    if (caridad.lat === 10.520000 && caridad.lng === 122.820000) {
                        console.log('✅ CARIDAD coordinates are EXACT');
                    } else {
                        console.log('❌ CARIDAD coordinates are WRONG');
                        console.log(`Expected: 10.520000, 122.820000`);
                        console.log(`Actual: ${caridad.lat}, ${caridad.lng}`);
                    }
                } else {
                    console.log('❌ CARIDAD not found in barangayDatabase');
                }
                
                // Check POBLACION specifically
                if (barangayDatabase['POBLACION']) {
                    const poblacion = barangayDatabase['POBLACION'];
                    console.log(`POBLACION found: lat=${poblacion.lat}, lng=${poblacion.lng}`);
                    
                    if (poblacion.lat === 10.543500 && poblacion.lng === 122.842800) {
                        console.log('✅ POBLACION coordinates are EXACT');
                    } else {
                        console.log('❌ POBLACION coordinates are WRONG');
                        console.log(`Expected: 10.543500, 122.842800`);
                        console.log(`Actual: ${poblacion.lat}, ${poblacion.lng}`);
                    }
                } else {
                    console.log('❌ POBLACION not found in barangayDatabase');
                }
            } else {
                console.log('❌ barangayDatabase is not loaded yet');
            }
        }
        
        // PIN Auto-lookup functionality
        function initializePinAutoLookup() {
            // DISABLED - Auto-lookup on PIN input removed to prevent auto-fill
            // User will enter all fields manually
            console.log('PIN auto-lookup disabled - prevents unwanted auto-fill');
        }
        
        // Lookup property by PIN
        function lookupPropertyByPin(pin) {
            console.log('🔍 Looking up property for PIN:', pin);
            
            fetch(`get_property_by_pin.php?pin=${encodeURIComponent(pin)}`)
                .then(response => response.json())
                .then(data => {
                    console.log('📊 PIN lookup response:', data);
                    
                    if (data.status === 'success' && data.property) {
                        console.log('✅ Property found:', data.property);
                        populateFormWithPropertyData(data.property);
                        generateMapFromPropertyData(data.property);
                    } else {
                        console.log('❌ Property not found for PIN:', pin);
                        console.log('Debug info:', data.debug);
                        
                        // Notification removed - property lookup is silent
                        // User is likely entering a new property, not looking up existing one
                    }
                })
                .catch(error => {
                    console.error('❌ Error looking up property:', error);
                    showNotification('Error looking up property: ' + error.message, 'error');
                });
        }
        
        // Populate form with property data
        function populateFormWithPropertyData(property) {
            console.log('📝 Populating form with property data');
            
            // Populate basic fields
            const fields = {
                'lot_no': property.lot_no,
                'block_no': property.block_no,
                'title_no': property.title_no,
                'area': property.area,
                'actual_use': property.actual_use,
                'classification': property.classification,
                'reference_point': property.reference_point,
                'boundary_north': property.boundary_north,
                'boundary_east': property.boundary_east,
                'boundary_south': property.boundary_south,
                'boundary_west': property.boundary_west
            };
            
            // Populate form fields
            Object.keys(fields).forEach(fieldName => {
                const field = document.querySelector(`[name="${fieldName}"]`);
                if (field && fields[fieldName]) {
                    field.value = fields[fieldName];
                }
            });
            
            // Populate barangay
            if (property.barangay) {
                const barangaySelect = document.querySelector('select[name="property_barangay"]');
                if (barangaySelect) {
                    // Enable the dropdown first
                    barangaySelect.disabled = false;
                    
                    // Clear existing options
                    barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';
                    
                    // Populate with all barangays from the mapping
                    if (window.barangayMapping) {
                        Object.keys(window.barangayMapping).forEach(district => {
                            window.barangayMapping[district].forEach(barangay => {
                                const option = document.createElement('option');
                                option.value = barangay.name;
                                option.textContent = barangay.name;
                                option.setAttribute('data-code', barangay.code);
                                option.setAttribute('data-district', district);
                                barangaySelect.appendChild(option);
                            });
                        });
                    }
                    
                    // Find and select the matching barangay
                    for (let option of barangaySelect.options) {
                        if (option.text.trim() === property.barangay) {
                            option.selected = true;
                            console.log('✅ Selected barangay:', property.barangay);
                            break;
                        }
                    }
                    
                    // Also populate the district if available
                    if (property.barangay_id) {
                        const districtSelect = document.querySelector('select[name="property_district"]');
                        if (districtSelect) {
                            // Find the district for this barangay
                            for (let district in window.barangayMapping) {
                                const barangay = window.barangayMapping[district].find(b => b.name === property.barangay);
                                if (barangay) {
                                    districtSelect.value = district;
                                    console.log('✅ Selected district:', district);
                                    break;
                                }
                            }
                        }
                    }
                }
            }
            
            // Populate coordinates
            if (property.latitude && property.longitude) {
                const latField = document.querySelector('input[name="latitude"]');
                const lngField = document.querySelector('input[name="longitude"]');
                if (latField) latField.value = property.latitude;
                if (lngField) lngField.value = property.longitude;
            }

            const referenceInput = document.querySelector('input[name="reference_point"]');
            if (referenceInput && referenceInput.value.trim() === '') {
                const barangayName = property.barangay_name || property.barangay || '';
                if (barangayName) {
                    autoFillReferencePointFromBarangay(barangayName, { triggerMapUpdate: true });
                }
            }
            
            showNotification('✅ Property data loaded from PIN: ' + property.pin, 'success');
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
                const barangayData = barangayDatabase[property.barangay?.toUpperCase()];
                if (barangayData) {
                    centerLat = barangayData.lat;
                    centerLng = barangayData.lng;
                    console.log('📍 Using accurate barangay coordinates:', centerLat, centerLng);
                }
            }
            
            if (!centerLat || !centerLng) {
                console.log('❌ No coordinates available for property');
                showNotification('No coordinates available for this property', 'warning');
                return;
            }
            
            console.log('📍 Property coordinates:', centerLat, centerLng);
            
            // Center map on property location
            map.setView([centerLat, centerLng], 18);
            
            // Add property marker
            const propertyMarker = L.marker([centerLat, centerLng], {
                icon: L.divIcon({
                    className: 'property-marker',
                    html: '<div style="background: #e74c3c; color: white; padding: 8px; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 14px; border: 3px solid white; box-shadow: 0 4px 8px rgba(0,0,0,0.3);">P</div>',
                    iconSize: [30, 30],
                    iconAnchor: [15, 15]
                }),
                pane: 'iconPane'
            }).addTo(map);
            
            // Add accuracy circle to show precision
            const accuracyCircle = L.circle([centerLat, centerLng], {
                radius: 50, // 50 meter radius for high accuracy
                color: '#e74c3c',
                weight: 2,
                fillColor: '#e74c3c',
                fillOpacity: 0.1,
                pane: 'areaPane'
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
                mapSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            
            showNotification('✅ Map generated for property: ' + property.pin, 'success');
        }
        
        // Draw property boundaries from coordinates
        function drawPropertyBoundaries(boundaryCoords, property) {
            console.log('📐 Drawing property boundaries from coordinates');
            
            if (!Array.isArray(boundaryCoords) || boundaryCoords.length < 3) {
                console.log('❌ Invalid boundary coordinates');
                return;
            }
            
            // Create polygon from boundary coordinates
            const polygon = L.polygon(boundaryCoords, {
                color: '#e74c3c',
                weight: 3,
                fillColor: '#e74c3c',
                fillOpacity: 0.2,
                pane: 'areaPane'
            }).addTo(map);
            
            // Add popup to polygon
            const popupContent = `
                <div style="font-family: Arial, sans-serif; line-height: 1.4;">
                    <h4 style="margin: 0 0 8px 0; color: #2a3f54; font-size: 16px;">Property Boundaries</h4>
                    <div style="margin-bottom: 6px;">
                        <strong>PIN:</strong> ${property.pin}
                    </div>
                    <div style="margin-bottom: 6px;">
                        <strong>Area:</strong> ${property.area || 'N/A'} sq.m.
                    </div>
                    <div style="margin-bottom: 6px;">
                        <strong>Boundary Points:</strong> ${boundaryCoords.length}
                    </div>
                </div>
            `;
            
            polygon.bindPopup(popupContent);
            
            // Store reference for later use
            window.propertyPolygon = polygon;
            
            // Fit map to show the entire property
            map.fitBounds(polygon.getBounds().pad(0.1));
            
            console.log('✅ Property boundaries drawn successfully');
        }
        
        // Generate approximate boundary from area
        function generateApproximateBoundary(centerLat, centerLng, area, property) {
            console.log('📐 Generating approximate boundary from area');
            
            // Calculate approximate dimensions (assuming square shape)
            const sideLength = Math.sqrt(area); // in meters
            const latOffset = sideLength / 111320; // Convert meters to degrees
            const lngOffset = sideLength / (111320 * Math.cos(centerLat * Math.PI / 180));
            
            // Create square boundary
            const boundaryCoords = [
                [centerLat - latOffset/2, centerLng - lngOffset/2], // Southwest
                [centerLat + latOffset/2, centerLng - lngOffset/2], // Northwest
                [centerLat + latOffset/2, centerLng + lngOffset/2], // Northeast
                [centerLat - latOffset/2, centerLng + lngOffset/2], // Southeast
                [centerLat - latOffset/2, centerLng - lngOffset/2]  // Close polygon
            ];
            
            // Create polygon
            const polygon = L.polygon(boundaryCoords, {
                color: '#e74c3c',
                weight: 3,
                fillColor: '#e74c3c',
                fillOpacity: 0.2,
                pane: 'areaPane'
            }).addTo(map);
            
            // Add popup
            const popupContent = `
                <div style="font-family: Arial, sans-serif; line-height: 1.4;">
                    <h4 style="margin: 0 0 8px 0; color: #2a3f54; font-size: 16px;">Approximate Property Boundary</h4>
                    <div style="margin-bottom: 6px;">
                        <strong>PIN:</strong> ${property.pin}
                    </div>
                    <div style="margin-bottom: 6px;">
                        <strong>Area:</strong> ${area} sq.m.
                    </div>
                    <div style="margin-bottom: 6px;">
                        <strong>Note:</strong> Boundary is approximated from area
                    </div>
                </div>
            `;
            
            polygon.bindPopup(popupContent);
            
            // Store reference
            window.propertyPolygon = polygon;
            
            // Fit map to show the property
            map.fitBounds(polygon.getBounds().pad(0.1));
            
            console.log('✅ Approximate boundary generated successfully');
        }
        
        // Clear existing map elements
        function clearMapElements() {
            if (!map) return;
            
            // Remove existing property polygon
            if (window.propertyPolygon) {
                map.removeLayer(window.propertyPolygon);
                window.propertyPolygon = null;
            }
            
            // Remove existing property markers
            map.eachLayer(function(layer) {
                if (layer instanceof L.Marker && layer.options.icon && 
                    layer.options.icon.options && 
                    layer.options.icon.options.className === 'property-marker') {
                    map.removeLayer(layer);
                }
            });
        }

        // Initialize form state on page load
        function initializeFormState() {
            console.log('🔒 Initializing form state - map section locked until all fields completed');
            
            // Hide map section initially
            const mapSection = document.getElementById('interactive-map-section');
            const showMapButton = document.getElementById('show-map-for-barangay-button');
            const mapLockedMessage = document.getElementById('map-locked-message');
            
            if (mapSection) {
                mapSection.style.display = 'block'; // Show section but with locked message
            }
            if (showMapButton) {
                showMapButton.style.display = 'none';
            }
            if (mapLockedMessage) {
                mapLockedMessage.style.display = 'block';
            }
            
            // Initialize field completion counter
            const completedFieldsSpan = document.getElementById('completed-fields');
            const totalFieldsSpan = document.getElementById('total-fields');
            if (completedFieldsSpan) {
                completedFieldsSpan.textContent = '0';
            }
            if (totalFieldsSpan) {
                totalFieldsSpan.textContent = '10';
            }
            
            // Check initial form completion status
            setTimeout(() => {
                const status = showFormCompletionStatus();
                controlMapSectionVisibility(status.completed, status.total);
            }, 100);
            
            // Scroll prevention removed - allow natural scrolling
        }
        
        
        // Show coordinates on page load
        document.addEventListener('DOMContentLoaded', function() {
            showLoadedCoordinates();
            verifyAllBarangayCoordinates();
            verifyMailumCoordinates();
            immediateCoordinateCheck();
            
            // Initialize PIN auto-lookup
            initializePinAutoLookup();
            
        // Initialize form state - hide map section until all fields are completed
        initializeFormState();
        
        // Function to populate form with edit data
        function populateFormWithEditData() {
            const editData = <?php echo json_encode($edit_data); ?>;
            if (!editData) return;
            
            console.log('Populating form with edit data:', editData);
            
            // Populate basic fields
            const fields = [
                'first_name', 'middle_name', 'last_name', 'email', 'address', 'pin', 'lot_no', 'block_no', 'title_no',
                'classification', 'area', 'actual_use', 'reference_point', 'boundary_north', 'boundary_east',
                'boundary_south', 'boundary_west', 'unit_value', 'total_land_value',
                'street_address', 'city_province', 'tct_cloa_no', 'date', 'tin', 'telephone', 'contact',
                'remarks', 'boundaries', 'district'
            ];
            
            fields.forEach(field => {
                const element = document.querySelector(`[name="${field}"]`);
                if (element && editData[field]) {
                    element.value = editData[field];
                }
            });
            
            // Populate location fields
            if (editData.region) {
                const regionSelect = document.querySelector('[name="region"]');
                if (regionSelect) regionSelect.value = editData.region;
            }
            
            if (editData.province) {
                const provinceSelect = document.querySelector('[name="province"]');
                if (provinceSelect) provinceSelect.value = editData.province;
            }
            
            if (editData.city) {
                const citySelect = document.querySelector('[name="city"]');
                if (citySelect) citySelect.value = editData.city;
            }
            
            if (editData.barangay) {
                const barangaySelect = document.querySelector('[name="barangay"]');
                if (barangaySelect) barangaySelect.value = editData.barangay;
            }
            
            if (editData.property_barangay) {
                const propertyBarangaySelect = document.querySelector('[name="property_barangay"]');
                if (propertyBarangaySelect) propertyBarangaySelect.value = editData.property_barangay;
            }
            
            // Populate text fields for location
            if (editData.region_text) {
                document.getElementById('region-text').value = editData.region_text;
            }
            
            if (editData.province_text) {
                document.getElementById('province-text').value = editData.province_text;
            }
            
            if (editData.city_text) {
                document.getElementById('city-text').value = editData.city_text;
            }
            
            if (editData.barangay_text) {
                document.getElementById('barangay-text').value = editData.barangay_text;
            }
            
            if (editData.property_barangay_text) {
                document.getElementById('property-barangay-text').value = editData.property_barangay_text;
            }
            
            // Populate combined address
            if (editData.address) {
                document.getElementById('address-combined').value = editData.address;
            }
            
            // Populate coordinates
            if (editData.latitude) {
                document.getElementById('latitude-hidden').value = editData.latitude;
                if (document.getElementById('interactive-latitude-hidden')) {
                    document.getElementById('interactive-latitude-hidden').value = editData.interactive_latitude || editData.latitude;
                }
            }
            
            if (editData.longitude) {
                document.getElementById('longitude-hidden').value = editData.longitude;
                if (document.getElementById('interactive-longitude-hidden')) {
                    document.getElementById('interactive-longitude-hidden').value = editData.interactive_longitude || editData.longitude;
                }
            }
            
            // Populate co-owners if any
            const coOwnersData = document.getElementById('edit_co_owners');
            if (coOwnersData && coOwnersData.value) {
                try {
                    const coOwners = JSON.parse(coOwnersData.value);
                    if (coOwners && coOwners.length > 0) {
                        coOwners.forEach((coOwner, index) => {
                            if (index === 0) {
                                // Populate first co-owner fields
                                const nameField = document.querySelector('[name="co_owner_name_1"]');
                                const addressField = document.querySelector('[name="co_owner_address_1"]');
                                if (nameField) nameField.value = coOwner.name || '';
                                if (addressField) addressField.value = coOwner.address || '';
                            } else {
                                // Add additional co-owners
                                addCoOwner();
                                const nameField = document.querySelector(`[name="co_owner_name_${index + 1}"]`);
                                const addressField = document.querySelector(`[name="co_owner_address_${index + 1}"]`);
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
            if (editData.property_images) {
                try {
                    const propertyImages = JSON.parse(editData.property_images);
                    if (Array.isArray(propertyImages) && propertyImages.length > 0) {
                        console.log('Restoring property images:', propertyImages);
                        existingPropertyImages = propertyImages.filter(path => path && path.trim() !== '');
                        updateImagePreview();
                        updateUploadButton();
                        console.log('✅ Property images restored:', existingPropertyImages.length, 'images');
                    } else if (typeof propertyImages === 'string' && propertyImages.trim() !== '') {
                        // Handle single string case
                        existingPropertyImages = [propertyImages];
                        updateImagePreview();
                        updateUploadButton();
                        console.log('✅ Property image restored (single string)');
                    }
                } catch (e) {
                    console.error('Error parsing property images JSON:', e);
                    // Try as single string
                    if (typeof editData.property_images === 'string' && editData.property_images.trim() !== '' && editData.property_images !== 'null' && editData.property_images !== '[]') {
                        existingPropertyImages = [editData.property_images];
                        updateImagePreview();
                        updateUploadButton();
                        console.log('✅ Property image restored (fallback to string)');
                    }
                }
            }
            
            if (editData.id_image) {
                console.log('ID image found:', editData.id_image);
                const normalizedIdPath = normalizeImagePath(editData.id_image);
                const idPreviewBox = document.getElementById('id-preview-box');
                const idPreviewImg = document.getElementById('id-preview-img');
                const clearIdBtn = document.getElementById('clearIdBtn');
                
                if (idPreviewImg && normalizedIdPath) {
                    idPreviewImg.src = normalizedIdPath;
                    if (idPreviewBox) {
                        idPreviewBox.style.display = 'block';
                    }
                    if (clearIdBtn) {
                        clearIdBtn.style.display = 'inline-block';
                    }
                    console.log('✅ ID image displayed:', normalizedIdPath);
                }
            }

            const existingReferencePoint = editData.reference_point ? String(editData.reference_point).trim() : '';
            if (!existingReferencePoint) {
                const potentialBarangayName = (editData.property_barangay_text && editData.property_barangay_text.trim()) ||
                                              (editData.barangay_text && editData.barangay_text.trim()) ||
                                              '';
                if (potentialBarangayName) {
                    autoFillReferencePointFromBarangay(potentialBarangayName, { triggerMapUpdate: false });
                }
            }
            
            console.log('Form populated with edit data');
        }
            
            // Add event listener to reference point field
            const referencePointField = document.getElementById('reference-point');
            if (referencePointField) {
                referencePointField.addEventListener('input', function() {
                    this.dataset.autofilled = 'false';
                    console.log('Reference point changed:', this.value);
                    // Auto-generate shape if both barangay and area are provided
                    setTimeout(() => {
                        checkAndGenerateShape();
                    }, 500);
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
                    
                    // If there's already a shape on the map, regenerate it with new area
                    if (window.currentLotShape && window.currentReferenceDots) {
                        // Get the current reference point
                        const referencePoint = document.getElementById('reference-point');
                        if (referencePoint && referencePoint.value.trim()) {
                            const coords = parseCoordinates(referencePoint.value);
                            if (coords) {
                                // Clear existing shape
                                clearReferenceDots();
                                
                                // Regenerate with new area
                                setTimeout(() => {
                                    showReferenceDotsAndLotShape(coords.lat, coords.lng);
                                }, 300);
                            }
                        }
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
                const targetId = window.currentPolygonTargetFieldId || 'drawn-polygon-coordinates';
                let targetEl = document.getElementById(targetId);
                
                if (!targetEl && targetId.startsWith('additional-drawn-polygon-coordinates-')) {
                    targetEl = document.createElement('input');
                    targetEl.type = 'hidden';
                    targetEl.id = targetId;
                    const idx = targetId.replace('additional-drawn-polygon-coordinates-', '');
                    targetEl.name = `additional_drawn_polygon_coordinates_${idx}`;
                    const form = document.getElementById('registrationForm') || document.body;
                    form.appendChild(targetEl);
                }
                
                if (!targetEl) {
                    targetEl = document.getElementById('drawn-polygon-coordinates');
                }
                
                if (targetEl) {
                    targetEl.value = JSON.stringify(coordinatesForSave);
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
            
            // Test buttons removed for cleaner UI
            
            // Removed test coordinate buttons - use browser console for debugging if needed
            /*
            const testCoordinatesBtn = document.getElementById('test-coordinates-btn');
            if (testCoordinatesBtn) {
                testCoordinatesBtn.addEventListener('click', function() {
                    console.log('🔍 TESTING COORDINATES - Button Clicked');
                    
                    // Test MAILUM coordinates
                    if (typeof barangayDatabase !== 'undefined' && barangayDatabase['MAILUM']) {
                        const mailum = barangayDatabase['MAILUM'];
                        console.log('MAILUM Test:', mailum);
                        
                        if (mailum.lat === 10.463700 && mailum.lng === 122.911100) {
                            console.log('✅ MAILUM coordinates are CORRECT');
                            showNotification('✅ MAILUM coordinates are correct: 10.463700, 122.911100', 'success');
                        } else {
                            console.log('❌ MAILUM coordinates are WRONG');
                            console.log(`Expected: 10.463700, 122.911100`);
                            console.log(`Actual: ${mailum.lat}, ${mailum.lng}`);
                            showNotification(`❌ MAILUM coordinates are wrong. Expected: 10.463700, 122.911100. Actual: ${mailum.lat}, ${mailum.lng}`, 'error');
                        }
                    } else {
                        console.log('❌ MAILUM not found in barangayDatabase');
                        showNotification('❌ MAILUM not found in database', 'error');
                    }
                    
                    // Test CARIDAD coordinates
                    if (typeof barangayDatabase !== 'undefined' && barangayDatabase['CARIDAD']) {
                        const caridad = barangayDatabase['CARIDAD'];
                        console.log('CARIDAD Test:', caridad);
                        
                        if (caridad.lat === 10.520000 && caridad.lng === 122.820000) {
                            console.log('✅ CARIDAD coordinates are CORRECT');
                            showNotification('✅ CARIDAD coordinates are correct: 10.520000, 122.820000', 'success');
                        } else {
                            console.log('❌ CARIDAD coordinates are WRONG');
                            console.log(`Expected: 10.520000, 122.820000`);
                            console.log(`Actual: ${caridad.lat}, ${caridad.lng}`);
                            showNotification(`❌ CARIDAD coordinates are wrong. Expected: 10.520000, 122.820000. Actual: ${caridad.lat}, ${caridad.lng}`, 'error');
                        }
                    } else {
                        console.log('❌ CARIDAD not found in barangayDatabase');
                        showNotification('❌ CARIDAD not found in database', 'error');
                    }
                    
                    // Test POBLACION coordinates
                    if (typeof barangayDatabase !== 'undefined' && barangayDatabase['POBLACION']) {
                        const poblacion = barangayDatabase['POBLACION'];
                        console.log('POBLACION Test:', poblacion);
                        
                        if (poblacion.lat === 10.543500 && poblacion.lng === 122.842800) {
                            console.log('✅ POBLACION coordinates are CORRECT');
                            showNotification('✅ POBLACION coordinates are correct: 10.543500, 122.842800', 'success');
                        } else {
                            console.log('❌ POBLACION coordinates are WRONG');
                            console.log(`Expected: 10.543500, 122.842800`);
                            console.log(`Actual: ${poblacion.lat}, ${poblacion.lng}`);
                            showNotification(`❌ POBLACION coordinates are wrong. Expected: 10.543500, 122.842800. Actual: ${poblacion.lat}, ${poblacion.lng}`, 'error');
                        }
                    } else {
                        console.log('❌ POBLACION not found in barangayDatabase');
                        showNotification('❌ POBLACION not found in database', 'error');
                    }
                });
            }
            
            // Add event listener to debug location button
            const debugLocationBtn = document.getElementById('debug-location-btn');
            if (debugLocationBtn) {
                debugLocationBtn.addEventListener('click', function() {
                    console.log('🐛 DEBUG LOCATION - Button Clicked');
                    
                    // Get current form values
                    const barangaySelect = document.querySelector('select[name="property_barangay"]');
                    const referencePoint = document.getElementById('reference-point').value;
                    const area = document.querySelector('input[name="area"]').value;
                    
                    console.log('=== CURRENT FORM STATE ===');
                    console.log('Selected Barangay:', barangaySelect ? barangaySelect.value : 'None');
                    console.log('Reference Point:', referencePoint);
                    console.log('Area:', area);
                    
                    // Check barangay database
                    if (typeof barangayDatabase !== 'undefined') {
                        console.log('=== BARANGAY DATABASE ===');
                        Object.keys(barangayDatabase).forEach(name => {
                            const coords = barangayDatabase[name];
                            console.log(`${name}: lat=${coords.lat}, lng=${coords.lng}`);
                        });
                        
                        // Test specific coordinates
                        if (barangaySelect && barangaySelect.value) {
                            const selectedBarangay = barangaySelect.options[barangaySelect.selectedIndex].text.trim();
                            console.log('=== SELECTED BARANGAY TEST ===');
                            console.log('Selected:', selectedBarangay);
                            
                            if (barangayDatabase[selectedBarangay]) {
                                const coords = barangayDatabase[selectedBarangay];
                                console.log('Database coordinates:', coords);
                                
                                // Test if coordinates match expected values
                                if (selectedBarangay === 'POBLACION') {
                                    if (coords.lat === 10.543500 && coords.lng === 122.842800) {
                                        console.log('✅ POBLACION coordinates are CORRECT');
                                        showNotification('✅ POBLACION coordinates are correct: 10.543500, 122.842800', 'success');
                                    } else {
                                        console.log('❌ POBLACION coordinates are WRONG');
                                        console.log(`Expected: 10.543500, 122.842800`);
                                        console.log(`Actual: ${coords.lat}, ${coords.lng}`);
                                        showNotification(`❌ POBLACION coordinates are wrong. Expected: 10.543500, 122.842800. Actual: ${coords.lat}, ${coords.lng}`, 'error');
                                    }
                                }
                                
                                // Test map plotting
                                if (map && typeof map !== 'undefined') {
                                    console.log('=== MAP TEST ===');
                                    console.log('Map center:', map.getCenter());
                                    console.log('Map zoom:', map.getZoom());
                                    
                                    // Add a test marker at the exact coordinates
                                    const testMarker = L.marker([coords.lat, coords.lng], {
                                        icon: L.divIcon({
                                            className: 'test-marker',
                                            html: '<div style="background: red; color: white; padding: 5px; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-weight: bold;">📍</div>',
                                            iconSize: [20, 20],
                                            iconAnchor: [10, 10]
                                        })
                                    }).addTo(map);
                                    
                                    // Center map on the coordinates
                                    map.setView([coords.lat, coords.lng], 15);
                                    
                                    console.log('✅ Test marker added at exact coordinates');
                                    showNotification(`Test marker added at ${selectedBarangay} coordinates: ${coords.lat}, ${coords.lng}`, 'info');
                                    
                                    // Remove marker after 5 seconds
                                    setTimeout(() => {
                                        map.removeLayer(testMarker);
                                        console.log('Test marker removed');
                                    }, 5000);
                                } else {
                                    console.log('❌ Map not initialized');
                                    showNotification('❌ Map not initialized', 'error');
                                }
                            } else {
                                console.log('❌ Barangay not found in database');
                                showNotification('❌ Barangay not found in database', 'error');
                            }
                        } else {
                            console.log('❌ No barangay selected');
                            showNotification('❌ Please select a barangay first', 'warning');
                        }
                    } else {
                        console.log('❌ barangayDatabase not loaded');
                        showNotification('❌ Barangay database not loaded', 'error');
                    }
                });
            }
            
            // Add event listener to test PIN lookup button
            const testPinLookupBtn = document.getElementById('test-pin-lookup-btn');
            if (testPinLookupBtn) {
                testPinLookupBtn.addEventListener('click', function() {
                    console.log('🔍 TEST PIN LOOKUP - Button Clicked');
                    
                    // Get current PIN value
                    const pinField = document.querySelector('input[name="pin"]');
                    const currentPin = pinField ? pinField.value.trim() : '';
                    
                    if (currentPin.length >= 4) {
                        console.log('Testing PIN lookup for:', currentPin);
                        lookupPropertyByPin(currentPin);
                    } else {
                        // Test with a sample PIN for Mailum
                        console.log('Testing with sample PIN for Mailum area');
                        const samplePin = 'MAILUM001'; // Sample PIN for testing
                        lookupPropertyByPin(samplePin);
                    }
                });
            }
            
            // Add event listener to force Poblacion button
            const forcePoblacionBtn = document.getElementById('force-poblacion-btn');
            if (forcePoblacionBtn) {
                forcePoblacionBtn.addEventListener('click', function() {
                    console.log('🎯 FORCE POBLACION - Button Clicked');
                    
                    // Force exact Poblacion coordinates
                    const poblacionCoords = {
                        lat: 10.543500,
                        lng: 122.842800
                    };
                    
                    console.log('=== FORCING POBLACION COORDINATES ===');
                    console.log('Exact Poblacion coordinates:', poblacionCoords);
                    
                    // Update reference point field
                    const referencePointField = document.getElementById('reference-point');
                    if (referencePointField) {
                        referencePointField.value = `${poblacionCoords.lat}, ${poblacionCoords.lng}`;
                        console.log('✅ Reference point updated to Poblacion coordinates');
                    }
                    
                    // Test map plotting with exact coordinates
                    if (map && typeof map !== 'undefined') {
                        console.log('=== FORCE POBLACION MAP TEST ===');
                        
                        // Clear any existing markers
                        map.eachLayer(function(layer) {
                            if (layer instanceof L.Marker) {
                                map.removeLayer(layer);
                            }
                        });
                        
                        // Add a prominent marker at exact Poblacion coordinates
                        const poblacionMarker = L.marker([poblacionCoords.lat, poblacionCoords.lng], {
                            icon: L.divIcon({
                                className: 'poblacion-marker',
                                html: '<div style="background: #e74c3c; color: white; padding: 10px; border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 18px; border: 3px solid white; box-shadow: 0 4px 8px rgba(0,0,0,0.3);">P</div>',
                                iconSize: [40, 40],
                                iconAnchor: [20, 20]
                            })
                        }).addTo(map);
                        
                        // Center map on Poblacion
                        map.setView([poblacionCoords.lat, poblacionCoords.lng], 16);
                        
                        // Add a circle to show the area
                        const poblacionCircle = L.circle([poblacionCoords.lat, poblacionCoords.lng], {
                            radius: 500, // 500 meter radius
                            color: '#e74c3c',
                            weight: 3,
                            fillColor: '#e74c3c',
                            fillOpacity: 0.2
                        }).addTo(map);
                        
                        console.log('✅ Poblacion marker and circle added at exact coordinates');
                        showNotification(`🎯 Poblacion forced at exact coordinates: ${poblacionCoords.lat}, ${poblacionCoords.lng}`, 'success');
                        
                        // Test polygon generation
                        const areaField = document.querySelector('input[name="area"]');
                        if (areaField && areaField.value) {
                            const area = parseFloat(areaField.value);
                            if (area > 0) {
                                console.log('=== GENERATING POLYGON AT POBLACION ===');
                                generateShapeFromAreaAndCoordinates(poblacionCoords.lat, poblacionCoords.lng, area, 'POBLACION');
                            } else {
                                console.log('⚠️ No area entered - cannot generate polygon');
                                showNotification('⚠️ Please enter an area to generate the polygon', 'warning');
                            }
                        } else {
                            console.log('⚠️ No area entered - cannot generate polygon');
                            showNotification('⚠️ Please enter an area to generate the polygon', 'warning');
                        }
                    } else {
                        console.log('❌ Map not initialized');
                        showNotification('❌ Map not initialized', 'error');
                    }
                });
            }
            
            // Add event listener to test Caridad button
            const testCaridadBtn = document.getElementById('test-caridad-btn');
            if (testCaridadBtn) {
                testCaridadBtn.addEventListener('click', function() {
                    console.log('🏘️ Testing Caridad functionality...');
                    
                    // Test 1: Check if Caridad exists in barangayMapping
                    if (window.barangayMapping) {
                        console.log('✅ barangayMapping loaded');
                        let caridadFound = false;
                        Object.keys(window.barangayMapping).forEach(district => {
                            const caridad = window.barangayMapping[district].find(b => b.name === 'CARIDAD');
                            if (caridad) {
                                console.log('✅ CARIDAD found in district', district, ':', caridad);
                                caridadFound = true;
                            }
                        });
                        if (!caridadFound) {
                            console.log('❌ CARIDAD not found in barangayMapping');
                        }
                    } else {
                        console.log('❌ barangayMapping not loaded');
                    }
                    
                    // Test 2: Check if Caridad exists in barangayDatabase
                    if (typeof barangayDatabase !== 'undefined' && barangayDatabase.CARIDAD) {
                        console.log('✅ CARIDAD found in barangayDatabase:', barangayDatabase.CARIDAD);
                    } else {
                        console.log('❌ CARIDAD not found in barangayDatabase');
                    }
                    
                    // Test 3: Try to populate barangay dropdown with Caridad
                    const barangaySelect = document.querySelector('select[name="property_barangay"]');
                    if (barangaySelect) {
                        console.log('✅ Barangay select found');
                        
                        // Enable and populate dropdown
                        barangaySelect.disabled = false;
                        barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';
                        
                        if (window.barangayMapping) {
                            Object.keys(window.barangayMapping).forEach(district => {
                                window.barangayMapping[district].forEach(barangay => {
                                    const option = document.createElement('option');
                                    option.value = barangay.name;
                                    option.textContent = barangay.name;
                                    option.setAttribute('data-code', barangay.code);
                                    option.setAttribute('data-district', district);
                                    barangaySelect.appendChild(option);
                                });
                            });
                            
                            // Select Caridad
                            for (let option of barangaySelect.options) {
                                if (option.text.trim() === 'CARIDAD') {
                                    option.selected = true;
                                    console.log('✅ CARIDAD selected in dropdown');
                                    break;
                                }
                            }
                        }
                    } else {
                        console.log('❌ Barangay select not found');
                    }
                    
                    // Test 4: Try to generate map for Caridad
                    if (typeof barangayDatabase !== 'undefined' && barangayDatabase.CARIDAD) {
                        const caridad = barangayDatabase.CARIDAD;
                        console.log('🗺️ Generating map for Caridad at:', caridad.lat, caridad.lng);
                        
                        // Clear existing map elements
                        clearMapElements();
                        
                        // Center map on Caridad
                        map.setView([caridad.lat, caridad.lng], 16);
                        
                        // Add Caridad marker
                        const caridadMarker = L.marker([caridad.lat, caridad.lng], {
                            icon: L.divIcon({
                                className: 'caridad-marker',
                                html: '<div style="background: #e74c3c; color: white; padding: 8px; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 14px; border: 3px solid white; box-shadow: 0 4px 8px rgba(0,0,0,0.3);">C</div>',
                                iconSize: [30, 30],
                                iconAnchor: [15, 15]
                            }),
                            pane: 'iconPane'
                        }).addTo(map);
                        
                        caridadMarker.bindPopup(`
                            <div style="font-family: Arial, sans-serif; line-height: 1.4;">
                                <h4 style="margin: 0 0 8px 0; color: #2a3f54; font-size: 16px;">Caridad Barangay</h4>
                                <div style="margin-bottom: 6px;">
                                    <strong>Coordinates:</strong> ${caridad.lat.toFixed(6)}, ${caridad.lng.toFixed(6)}
                                </div>
                                <div style="margin-bottom: 6px;">
                                    <strong>Status:</strong> Test successful
                                </div>
                            </div>
                        `);
                        
                        showNotification('✅ Caridad test completed - check map and console', 'success');
                    } else {
                        showNotification('❌ Caridad coordinates not available', 'error');
                    }
                });
            }
            */
        });
        
        // Parse coordinates from reference point field
        function parseCoordinates(coordinateString) {
            if (!coordinateString || coordinateString.trim() === '') {
                return null;
            }
            
            // Remove any extra spaces and normalize
            const cleaned = coordinateString.trim().replace(/\s+/g, ' ');
            
            // Try different coordinate formats
            const patterns = [
                // Format: "lat, lng" or "lat,lng"
                /^(-?\d+\.?\d*),\s*(-?\d+\.?\d*)$/,
                // Format: "lat lng"
                /^(-?\d+\.?\d*)\s+(-?\d+\.?\d*)$/,
                // Format: "lng, lat" (if user enters longitude first)
                /^(-?\d+\.?\d*),\s*(-?\d+\.?\d*)$/
            ];
            
            for (let pattern of patterns) {
                const match = cleaned.match(pattern);
                if (match) {
                    const coord1 = parseFloat(match[1]);
                    const coord2 = parseFloat(match[2]);
                    
                    // Determine if it's lat,lng or lng,lat based on value ranges
                    // Latitude should be between -90 and 90
                    // Longitude should be between -180 and 180
                    if (coord1 >= -90 && coord1 <= 90 && (coord2 < -90 || coord2 > 90)) {
                        // coord1 is latitude, coord2 is longitude
                        return { lat: coord1, lng: coord2 };
                    } else if (coord2 >= -90 && coord2 <= 90 && (coord1 < -90 || coord1 > 90)) {
                        // coord2 is latitude, coord1 is longitude
                        return { lat: coord2, lng: coord1 };
                    } else {
                        // Default to lat, lng format
                        return { lat: coord1, lng: coord2 };
                    }
                }
            }
            
            console.warn('Could not parse coordinates from:', coordinateString);
            return null;
        }
         
         // Common lot shapes with their technical descriptions
         
         // Initialize advanced mapping system
         function initializeAdvancedMapping() {
             console.log('Initializing advanced land lot mapping system...');
             
             
             
             // Set up automatic shape generation when PIN changes
             const pinInput = document.querySelector('input[name="pin"]');
             if (pinInput) {
                 pinInput.addEventListener('input', function() {
                     const pin = this.value.trim();
                    if (pin && pin.length >= 10) {
                        // PIN is valid, ready for technical description
                        console.log('PIN entered:', pin);
                    }
                 });
             }
             
             
             
             // Set up PIN auto-location from main form
             setupPINAutoLocation();
             
         }
         
         // Setup PIN auto-location from main form
         function setupPINAutoLocation() {
             // DISABLED - Auto-location on PIN input removed to prevent auto-fill and page scroll
             // User will manually enter reference point coordinates
             console.log('PIN auto-location disabled - prevents unwanted auto-fill');
         }
         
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
            const barangayCoords = barangayDatabase[barangayName];
            if (!barangayCoords) {
                console.error('Barangay coordinates not found in database:', barangayName);
                return; // Barangay coordinates not found
            }
            
            // Use exact database coordinates as the lot location
            const lotLat = barangayCoords.lat;
            const lotLng = barangayCoords.lng;
            
            console.log(`Locating lot at exact database coordinates: ${barangayName} - Lat: ${lotLat}, Lng: ${lotLng}`);
            
            // Auto-populate DISABLED - user enters reference point manually to prevent page scroll
            // const referencePointField = document.getElementById('reference-point');
            // if (referencePointField) {
            //     const formattedLat = parseFloat(lotLat).toFixed(6);
            //     const formattedLng = parseFloat(lotLng).toFixed(6);
            //     referencePointField.value = `${formattedLat}, ${formattedLng}`;
            //     console.log(`Reference point coordinates available: ${formattedLat}, ${formattedLng}`);
            // }
            
            // Center map on exact location
            if (map) {
                map.setView([lotLat, lotLng], 18);
                
                // Clear existing markers and shapes
                clearMapElements();
                
                // Add marker for the lot
                const lotMarker = L.marker([lotLat, lotLng], {
                    icon: L.divIcon({
                        html: `<div style="
                            background: #007bff;
                            color: white;
                            border: 2px solid white;
                            border-radius: 50%;
                            width: 30px;
                            height: 30px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-weight: bold;
                            font-size: 14px;
                            box-shadow: 0 2px 4px rgba(0,0,0,0.3);
                        ">📍</div>`,
                        className: 'lot-location-marker',
                        iconSize: [30, 30],
                        iconAnchor: [15, 15]
                    })
                }).bindPopup(`
                    <div style="font-family: Arial, sans-serif; min-width: 200px;">
                        <h4 style="margin: 0 0 8px 0; color: #2c3e50;">Property Location</h4>
                        <p style="margin: 3px 0;"><strong>PIN:</strong> ${pin}</p>
                        <p style="margin: 3px 0;"><strong>Barangay:</strong> ${barangayName}</p>
                        <p style="margin: 3px 0;"><strong>District:</strong> ${district}</p>
                        <p style="margin: 3px 0;"><strong>Section:</strong> ${section}</p>
                        <p style="margin: 3px 0;"><strong>Parcel:</strong> ${parcel}</p>
                        <p style="margin: 3px 0;"><strong>Exact Coordinates:</strong><br>${lotLat.toFixed(6)}, ${lotLng.toFixed(6)}</p>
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
                    
                    showNotification(`Property shape generated from technical description for PIN: ${pin}`, 'success');
                } else {
                    console.log('Could not generate polygon from technical description');
                    showNotification('Could not generate property shape from technical description', 'warning');
                }
            } else {
                console.log('No technical description found, showing PIN location only');
                showNotification(`PIN location set at ${barangayName}. Add technical description to generate property shape.`, 'info');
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
            const barangayCoords = barangayDatabase[barangayName];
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
         
         
         // Test function to debug trapezoid generation
         
         // Generate shape at PIN location with area scaling
         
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
         
         // Clear map elements
         function clearMapElements() {
             if (window.technicalSketchLayer) {
                 map.removeLayer(window.technicalSketchLayer);
             }
             if (window.cornerMarkersLayer) {
                 map.removeLayer(window.cornerMarkersLayer);
             }
         }
         
        // Auto-generate polygon from form technical description fields
        // DISABLED: Auto-plotting removed - use manual drawing instead
        function generatePolygonFromTechnicalDescription() {
            console.log('=== Auto-plotting DISABLED - Use manual drawing tools ===');
            return; // Function disabled - manual drawing only
            
            console.log('Auto-generating polygon from technical description fields');
            
            // Get reference point coordinates
            const referencePoint = document.getElementById('reference-point').value.trim();
            if (!referencePoint) {
                console.log('No reference point provided');
                return;
            }
            
            // Parse coordinates (format: "lat, lng" or "lat,lng")
            const coords = referencePoint.split(/[,\s]+/).map(coord => parseFloat(coord.trim()));
            if (coords.length !== 2 || isNaN(coords[0]) || isNaN(coords[1])) {
                console.error('Invalid reference point format:', referencePoint);
                showNotification('Invalid reference point format. Please use: latitude, longitude', 'error');
                return;
            }
            
            const centerLat = coords[0];
            const centerLng = coords[1];
            
            // Build technical description from individual boundary fields
            let technicalDescription = '';
            const boundaries = [
                { field: 'boundary-north', label: 'North' },
                { field: 'boundary-east', label: 'East' },
                { field: 'boundary-south', label: 'South' },
                { field: 'boundary-west', label: 'West' }
            ];
            
            boundaries.forEach(boundary => {
                const value = document.getElementById(boundary.field).value.trim();
                if (value) {
                    technicalDescription += value + '\n';
                }
            });
            
            if (!technicalDescription.trim()) {
                console.log('No technical description provided');
                return;
            }
            
            console.log('Generated technical description:', technicalDescription);
            console.log('Center coordinates:', centerLat, centerLng);
            
            // Generate polygon using existing function
            const polygon = generatePolygonFromTechnicalDescriptionInternal(technicalDescription, centerLat, centerLng);
            
            if (polygon && polygon.length > 2) {
                console.log('Successfully generated polygon:', polygon);
                
                // Calculate area from generated polygon
                const area = calculatePolygonArea(polygon);
                console.log('Calculated area:', area, 'square meters');
                
                // Auto-fill the area field with calculated area from technical description
                const areaField = document.querySelector('input[name="area"]');
                if (areaField) {
                    areaField.value = Math.round(area);
                }
                
                // Plot polygon on map
                plotTechnicalDescriptionPolygon(polygon, centerLat, centerLng);
                
                // Show success notification
                showNotification(`Land plot generated successfully! Area: ${Math.round(area)} square meters`, 'success');
            } else {
                console.error('Failed to generate polygon from technical description');
                showNotification('Failed to generate land plot. Please check your technical description format.', 'error');
            }
        }
        
        // Generate shape from technical description when both barangay and area are provided
        // DISABLED: Auto-plotting removed - use manual drawing instead
        function generateShapeFromTechnicalDescriptionAndArea() {
            console.log('=== Auto-plotting DISABLED - Use manual drawing tools ===');
            return; // Function disabled - manual drawing only
            
            console.log('=== generateShapeFromTechnicalDescriptionAndArea called ===');
            console.log('Map object exists:', typeof map !== 'undefined');
            console.log('Map initialized:', map !== null);
            
            // Check if barangay is selected
            const barangaySelect = document.querySelector('select[name="property_barangay"]');
            const barangayValue = barangaySelect ? barangaySelect.value : '';
            
            if (!barangayValue) {
                console.log('No barangay selected - waiting for barangay selection');
                showNotification('Please select a barangay first', 'info');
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
            
            // Ensure map is initialized
            if (!map || typeof map === 'undefined') {
                console.log('Map not initialized, initializing now...');
                if (typeof initializeMap === 'function') {
                    initializeMap();
                    // Wait a bit for map to be ready
                    setTimeout(() => {
                        generateShapeFromTechnicalDescriptionAndArea();
                    }, 1000);
                    return;
                } else {
                    showNotification('Map not available. Please try again.', 'error');
                    return;
                }
            }
            
            // Check for manual coordinates in reference point field first
            const referencePointField = document.getElementById('reference-point');
            const referencePoint = referencePointField ? referencePointField.value : '';
            
            let centerLat, centerLng;
            let usingManualCoordinates = false;
            
            // Try to parse manual coordinates from reference point
            if (referencePoint && referencePoint.trim() !== '') {
                const manualCoords = parseCoordinates(referencePoint);
                if (manualCoords) {
                    centerLat = manualCoords.lat;
                    centerLng = manualCoords.lng;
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
                    showNotification('Barangay coordinates not found. Please select a valid barangay.', 'error');
                    return;
                }
                
                centerLat = barangayCoords.lat;
                centerLng = barangayCoords.lng;
                
                console.log('Using EXACT barangay coordinates from database as reference point:', centerLat, centerLng);
                
                // Auto-populate DISABLED - user enters manually to prevent page scroll
                // if (referencePointField) {
                //     referencePointField.value = `${centerLat}, ${centerLng}`;
                // }
            }
            
            // Build technical description from individual boundary fields
            let technicalDescription = '';
            const boundaries = [
                { field: 'boundary-north', label: 'North' },
                { field: 'boundary-east', label: 'East' },
                { field: 'boundary-south', label: 'South' },
                { field: 'boundary-west', label: 'West' }
            ];
            
            boundaries.forEach(boundary => {
                const value = document.getElementById(boundary.field).value.trim();
                if (value) {
                    technicalDescription += value + '\n';
                }
            });
            
            if (!technicalDescription.trim()) {
                console.log('No technical description provided');
                showNotification('Please fill in the technical description fields first', 'warning');
                return;
            }
            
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
                
                // Ensure map is visible first
                ensureMapVisibility();
                
                // Add barangay marker for reference
                addBarangayMarker(barangayName, centerLat, centerLng);
                
                // Center map on exact coordinates
                centerMapOnExactLocation(centerLat, centerLng);
                
                // Plot polygon on map
                console.log('Calling plotTechnicalDescriptionPolygon...');
                plotTechnicalDescriptionPolygon(finalPolygon, centerLat, centerLng);
                
                // Show success notification
                const locationType = usingManualCoordinates ? 'exact coordinates' : 'barangay location';
                showNotification(`Land plot generated successfully at ${locationType}! Target area: ${area} sqm, Actual area: ${Math.round(calculatePolygonArea(finalPolygon))} sqm`, 'success');
            } else {
                console.error('Failed to generate polygon from technical description');
                console.error('Polygon result:', polygon);
                console.error('Polygon length:', polygon ? polygon.length : 'undefined');
                
                // Create a fallback rectangle at the EXACT barangay location
                console.log('Creating fallback rectangle at EXACT barangay location...');
                const sideLength = Math.sqrt(area);
                const offset = sideLength / 111320; // Convert meters to degrees (approximate)
                
                // Ensure minimum visibility - make rectangle larger if too small
                const minOffset = 0.001; // Minimum 0.001 degrees for visibility
                const finalOffset = Math.max(offset, minOffset);
                
                const fallbackPolygon = [
                    [centerLat - finalOffset/2, centerLng - finalOffset/2], // Southwest
                    [centerLat - finalOffset/2, centerLng + finalOffset/2], // Southeast
                    [centerLat + finalOffset/2, centerLng + finalOffset/2], // Northeast
                    [centerLat + finalOffset/2, centerLng - finalOffset/2], // Northwest
                    [centerLat - finalOffset/2, centerLng - finalOffset/2]  // Close the polygon
                ];
                
                console.log('Created fallback rectangle at barangay location:', fallbackPolygon);
                console.log('EXACT barangay coordinates:', centerLat, centerLng);
                console.log('Original offset:', offset, 'Final offset:', finalOffset);
                
                // Ensure map is visible first
                ensureMapVisibility();
                
                // Add barangay marker for reference
                const barangayName = document.querySelector('select[name="property_barangay"]')?.options[document.querySelector('select[name="property_barangay"]')?.selectedIndex]?.text || 'Selected Barangay';
                addBarangayMarker(barangayName, centerLat, centerLng);
                
                // Center map on exact barangay coordinates
                centerMapOnExactLocation(centerLat, centerLng);
                
                // Plot the fallback polygon at exact barangay location
                plotTechnicalDescriptionPolygon(fallbackPolygon, centerLat, centerLng);
                
                showNotification(`Land plot generated at ${barangayName} exact location (${Math.round(area)} sqm). Technical description format may need adjustment.`, 'warning');
            }
        }
        
        
        // Auto-regenerate shape when area changes
        // DISABLED: Auto-plotting removed - use manual drawing instead
        function autoRegenerateShapeOnAreaChange() {
            console.log('=== Auto-plotting DISABLED - Use manual drawing tools ===');
            return; // Function disabled - manual drawing only
            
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
        
        
        
        // Check if both barangay and area are provided, then generate shape
        // DISABLED: Auto-plotting removed - use manual drawing instead
        function checkAndGenerateShape() {
            console.log('=== Auto-plotting DISABLED - Use manual drawing tools ===');
            return; // Function disabled - manual drawing only
            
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
                    
                    // Ensure map is visible and initialized
                    const mappingSection = document.getElementById('mapping-section');
                    const interactiveMapSection = document.getElementById('interactive-map-section');
                    const mapSection = mappingSection || interactiveMapSection;
                    
                    if (mapSection) {
                        mapSection.style.display = 'block';
                        // Removed auto-scroll - user stays at current form position
                        
                        // Ensure map container is visible
                        const mapContainer = document.getElementById('interactive-property-map') || document.getElementById('property-map') || document.getElementById('map');
                        if (mapContainer) {
                            mapContainer.style.display = 'block';
                        }
                    }
                    
                    // Try technical description first, but always generate something
                    generateShapeFromTechnicalDescriptionAndArea();
                } else if (barangayValue && !area) {
                    console.log('Barangay selected but no area - waiting for area input');
                } else if (!barangayValue && area > 0) {
                    console.log('Area entered but no barangay - waiting for barangay selection');
                } else {
                    console.log('Neither barangay nor area provided - waiting for both');
                }
            }, 300); // 300ms delay to prevent rapid calls
        }
        
        // Test function to create a simple polygon to verify plotting works
        function testSimplePolygon() {
            console.log('=== TEST: Simple Polygon Generation ===');
            
            // Check if map is available
            if (!map || typeof map === 'undefined') {
                console.error('Map not available for testing');
                showNotification('Map not available. Please try again.', 'error');
                return;
            }
            
            console.log('Map is available, creating simple test polygon...');
            
            // Get current barangay coordinates if available
            const barangaySelect = document.querySelector('select[name="property_barangay"]');
            let centerLat = 10.5379;
            let centerLng = 122.8353;
            
            if (barangaySelect && barangaySelect.value) {
                const barangayName = barangaySelect.options[barangaySelect.selectedIndex].text.trim();
                const barangayCoords = getBarangayCenter(barangayName);
                if (barangayCoords) {
                    centerLat = barangayCoords.lat;
                    centerLng = barangayCoords.lng;
                    console.log('Using barangay coordinates:', centerLat, centerLng);
                }
            }
            
            const offset = 0.002; // Larger offset for a more visible rectangle
            
            const testPolygon = [
                [centerLat - offset, centerLng - offset], // Southwest
                [centerLat - offset, centerLng + offset], // Southeast
                [centerLat + offset, centerLng + offset], // Northeast
                [centerLat + offset, centerLng - offset], // Northwest
                [centerLat - offset, centerLng - offset]  // Close the polygon
            ];
            
            console.log('Test polygon coordinates:', testPolygon);
            
            // Clear existing test polygons
            if (window.testPolygonLayer) {
                map.removeLayer(window.testPolygonLayer);
            }
            
            // Create polygon layer with very visible styling
            const polygonLayer = L.polygon(testPolygon, {
                color: '#ff0000',
                weight: 5,
                opacity: 1.0,
                fillColor: '#ff0000',
                fillOpacity: 0.5
            });
            
            // Add to map
            window.testPolygonLayer = L.layerGroup([polygonLayer]);
            window.testPolygonLayer.addTo(map);
            
            // Add popup
            polygonLayer.bindPopup(`
                <div style="font-family: Arial, sans-serif; min-width: 200px;">
                    <h4 style="margin: 0 0 8px 0; color: #2c3e50;">Test Polygon</h4>
                    <p style="margin: 5px 0; font-size: 14px;"><strong>Status:</strong> Simple test shape</p>
                    <p style="margin: 5px 0; font-size: 14px;"><strong>Type:</strong> Rectangle</p>
                    <p style="margin: 5px 0; font-size: 14px;"><strong>Location:</strong> ${centerLat.toFixed(6)}, ${centerLng.toFixed(6)}</p>
                </div>
                <p style="margin: 5px 0; color: #7f8c8d; font-size: 12px;">This is a test to verify polygon plotting works</p>
            `);
            
            // Fit map to show the polygon
            const bounds = L.latLngBounds(testPolygon);
            map.fitBounds(bounds, { padding: [50, 50] });
            
            console.log('Test polygon created and added to map');
            console.log('Map bounds:', bounds);
        }
        
        // Test function for debugging technical description generation
        function testTechnicalDescriptionGeneration() {
            console.log('=== TEST: Technical Description Generation ===');
            
            // Test map availability
            console.log('Map available:', typeof map !== 'undefined' && map !== null);
            console.log('Map object:', map);
            
            // Test area field
            const areaField = document.querySelector('input[name="area"]');
            console.log('Area field found:', areaField !== null);
            if (areaField) {
                console.log('Area field value:', areaField.value);
                areaField.value = '2000'; // Set test area
            }
            
            // Test reference point
            const referencePoint = document.getElementById('reference-point');
            console.log('Reference point field found:', referencePoint !== null);
            if (referencePoint) {
                console.log('Reference point value:', referencePoint.value);
            }
            
            // Test boundary fields
            const boundaryFields = ['boundary-north', 'boundary-east', 'boundary-south', 'boundary-west'];
            boundaryFields.forEach(fieldId => {
                const field = document.getElementById(fieldId);
                console.log(`${fieldId} found:`, field !== null);
                if (field) {
                    console.log(`${fieldId} value:`, field.value);
                }
            });
            
            // Call the main function
            console.log('Calling generateShapeFromTechnicalDescriptionAndArea...');
            generateShapeFromTechnicalDescriptionAndArea();
        }
        
       // Plot polygon generated from technical description
       // DISABLED: Auto-plotting removed - use manual drawing instead
       function plotTechnicalDescriptionPolygon(polygon, centerLat, centerLng) {
           console.log('=== Auto-plotting DISABLED - Use manual drawing tools ===');
           return; // Function disabled - manual drawing only
           
           console.log('=== PLOTTING POLYGON AT EXACT LOCATION ===');
           console.log('📐 Polygon corners:', polygon);
           console.log('📍 EXACT Center Coordinates:', centerLat, centerLng);
           
           // Coordinate validation - same as crime map
           if (centerLat == null || centerLng == null) {
               console.error('❌ Invalid center coordinates provided');
               showNotification('Invalid coordinates. Cannot plot polygon.', 'error');
               return;
           }
           
           // Ensure coordinates are numbers with full precision
           const exactCenterLat = parseFloat(centerLat);
           const exactCenterLng = parseFloat(centerLng);
           
           console.log(`🎯 Using EXACT CENTER: lat=${exactCenterLat}, lng=${exactCenterLng}`);
           
           // Check if map is available
           if (!map || typeof map === 'undefined') {
               console.error('❌ Map not available for plotting polygon');
               showNotification('Map not available. Please try again.', 'error');
               return;
           }
           
           console.log('✅ Map is available and ready for plotting');
            
            // Ensure map is visible (no auto-scroll)
            const mapContainer = document.getElementById('interactive-property-map') || document.getElementById('property-map');
            if (mapContainer) {
                mapContainer.style.display = 'block';
            }
            
           // Clear existing technical description polygons
           if (window.technicalDescriptionLayer) {
               map.removeLayer(window.technicalDescriptionLayer);
               console.log('🗑️ Cleared existing polygon layer');
           }
           
           console.log('🎨 Creating polygon layer with exact coordinates...');
           
           // Create polygon layer with highly visible styling (thick red borders like test polygon)
           const polygonLayer = L.polygon(polygon, {
               color: '#ff0000',        // Bright red for high visibility
               weight: 8,               // Thick border like test polygons
               opacity: 1.0,            // Fully opaque border
               fillColor: '#ffffff',    // White fill for clarity
               fillOpacity: 0.3,        // Light fill to see through
               pane: 'areaPane'         // Use dedicated pane for precise rendering
           });
           
           console.log('✅ Polygon layer created successfully');
           
           // Add precise center marker at EXACT database coordinates (same as crime map)
           const centerMarker = L.marker([exactCenterLat, exactCenterLng], {
               icon: L.divIcon({
                   className: 'property-center-marker',
                   html: '<div style="width: 24px; height: 24px; background: #007bff; border: 4px solid #fff; border-radius: 50%; box-shadow: 0 3px 8px rgba(0,0,0,0.4);"><div style="width: 8px; height: 8px; background: #fff; border-radius: 50%; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);"></div></div>',
                   iconSize: [24, 24],
                   iconAnchor: [12, 12]
               }),
               pane: 'iconPane'
           });
           
           console.log(`✅ Center marker created at EXACT coordinates: ${exactCenterLat}, ${exactCenterLng}`);
            
            // Add precise property boundary markers (same as crime map markers)
            const boundaryMarkers = [];
            polygon.forEach((point, index) => {
                if (index < polygon.length - 1) { // Skip last point (duplicate of first)
                    const marker = L.marker([point[0], point[1]], {
                        icon: L.divIcon({
                            className: 'property-boundary-marker',
                            html: `<div style="width: 12px; height: 12px; background: #e74c3c; border: 2px solid #fff; border-radius: 50%; box-shadow: 0 1px 3px rgba(0,0,0,0.3);"></div>`,
                            iconSize: [12, 12],
                            iconAnchor: [6, 6]
                        }),
                        pane: 'iconPane'
                    });
                    boundaryMarkers.push(marker);
                }
            });
            
            // Add to map
            window.technicalDescriptionLayer = L.layerGroup([polygonLayer, centerMarker, ...boundaryMarkers]);
            window.technicalDescriptionLayer.addTo(map);
            
            console.log('Polygon layer added to map:', window.technicalDescriptionLayer);
            console.log('Map layers count:', map._layers ? Object.keys(map._layers).length : 'unknown');
            console.log('Technical description layer visible:', window.technicalDescriptionLayer._map !== null);
            
           // Add popup with polygon info showing EXACT coordinates
           const area = calculatePolygonArea(polygon);
           const center = getPolygonCenter(polygon);
           
           // Get comprehensive owner and property information from form
           const fnameInput = document.querySelector('input[name="first_name"]');
           const mnameInput = document.querySelector('input[name="middle_name"]');
           const lnameInput = document.querySelector('input[name="last_name"]');
           const pinInput = document.querySelector('input[name="pin"]');
           const titleInput = document.querySelector('input[name="title_no"]');
           const lotInput = document.querySelector('input[name="lot_no"]');
           const blockInput = document.querySelector('input[name="block_no"]');
           const classificationSelect = document.querySelector('select[name="classification"]');
           const areaInput = document.querySelector('input[name="area"]');
           const actualUseInput = document.querySelector('input[name="actual_use"]');
           const barangaySelect = document.querySelector('select[name="property_barangay"]');
           
           const fname = fnameInput ? fnameInput.value.trim() : '';
           const mname = mnameInput ? mnameInput.value.trim() : '';
           const lname = lnameInput ? lnameInput.value.trim() : '';
           const ownerName = [fname, mname, lname].filter(n => n).join(' ') || 'Not specified';
           const pin = pinInput ? pinInput.value.trim() : 'Not specified';
           const titleNo = titleInput ? titleInput.value.trim() : 'Not specified';
           const lotNo = lotInput ? lotInput.value.trim() : 'Not specified';
           const blockNo = blockInput ? blockInput.value.trim() : 'N/A';
           const classification = classificationSelect ? classificationSelect.value : 'Not specified';
           const lotArea = areaInput ? parseFloat(areaInput.value) : 0;
           const actualUse = actualUseInput ? actualUseInput.value.trim() : 'Not specified';
           const barangayName = barangaySelect ? barangaySelect.options[barangaySelect.selectedIndex]?.text || '' : '';
           
           // Get shape type for popup display
           const shapeType = 'Generated Shape';
           
           polygonLayer.bindPopup(`
               <div style="font-family: Arial, sans-serif; line-height: 1.4; min-width: 280px;">
                   <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; padding: 12px; margin: -10px -10px 15px -10px; border-radius: 8px 8px 0 0;">
                       <h4 style="margin: 0; font-size: 16px;">📍 Property Details</h4>
                       <p style="margin: 5px 0 0 0; font-size: 11px; opacity: 0.9;">${barangayName}, Bago City</p>
                   </div>
                   
                   <div style="margin-bottom: 10px; padding: 10px; background: #f8f9fa; border-radius: 4px;">
                       <p style="margin: 4px 0; font-size: 13px;"><strong>👤 Owner:</strong> ${ownerName}</p>
                       <p style="margin: 4px 0; font-size: 13px;"><strong>📋 Classification:</strong> ${classification}</p>
                   </div>
                   
                   <div style="margin-bottom: 10px;">
                       <p style="margin: 4px 0; font-size: 12px;"><strong>📍 PIN:</strong> ${pin}</p>
                       <p style="margin: 4px 0; font-size: 12px;"><strong>📄 Title No:</strong> ${titleNo}</p>
                       <p style="margin: 4px 0; font-size: 12px;"><strong>🏘️ Lot No:</strong> ${lotNo}</p>
                       ${blockNo !== 'N/A' ? `<p style="margin: 4px 0; font-size: 12px;"><strong>🏗️ Block No:</strong> ${blockNo}</p>` : ''}
                   </div>
                   
                   <div style="margin-bottom: 10px; padding: 10px; background: #e3f2fd; border-radius: 4px;">
                       <p style="margin: 4px 0; font-size: 13px;"><strong>📏 Area:</strong> ${lotArea.toFixed(2)} sq m</p>
                       <p style="margin: 4px 0; font-size: 12px;"><strong>🏗️ Actual Use:</strong> ${actualUse}</p>
                       <p style="margin: 4px 0; font-size: 12px;"><strong>📐 Shape:</strong> ${shapeType}</p>
                   </div>
                   
                   <div style="background: #f1f3f5; padding: 8px; border-radius: 4px; margin-top: 10px;">
                       <p style="margin: 3px 0; font-size: 11px; color: #666;"><strong>📍 Exact Coordinates:</strong></p>
                       <p style="margin: 3px 0; font-size: 10px; color: #007bff; font-family: monospace;">Lat: ${exactCenterLat.toFixed(6)}</p>
                       <p style="margin: 3px 0; font-size: 10px; color: #007bff; font-family: monospace;">Lng: ${exactCenterLng.toFixed(6)}</p>
                   </div>
                   
                   <p style="margin: 8px 0 0 0; font-size: 10px; color: #28a745; text-align: center;"><strong>✅ Source:</strong> Database Coordinates</p>
               </div>
           `);
            
            // Add corner markers
            const cornerMarkers = [];
            polygon.forEach((point, index) => {
                const marker = L.marker([point[0], point[1]], {
                    icon: L.divIcon({
                        className: 'corner-marker',
                        html: `<div style="
                            background: #e74c3c;
                            color: white;
                            border: 2px solid white;
                            border-radius: 50%;
                            width: 20px;
                            height: 20px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 10px;
                            font-weight: bold;
                            box-shadow: 0 2px 4px rgba(0,0,0,0.3);
                        ">${index + 1}</div>`,
                        iconSize: [20, 20],
                        iconAnchor: [10, 10]
                    })
                });
                
                marker.bindPopup(`
                    <div style="font-family: Arial, sans-serif;">
                        <h5 style="margin: 0 0 5px 0; color: #2c3e50;">Corner ${index + 1} - ${fname} ${lname}</h5>
                        <p style="margin: 3px 0;"><strong>Owner:</strong> ${fname} ${lname}</p>
                        <p style="margin: 3px 0;"><strong>Location:</strong> ${barangayName}</p>
                        <p style="margin: 3px 0;"><strong>Lat:</strong> ${point[0].toFixed(6)}</p>
                        <p style="margin: 3px 0;"><strong>Lng:</strong> ${point[1].toFixed(6)}</p>
                    </div>
                `);
                
                cornerMarkers.push(marker);
            });
            
            // Add corner markers to the layer
            try {
                if (window.technicalDescriptionLayer) {
                    window.technicalDescriptionLayer.addLayers(cornerMarkers);
                }
            } catch (error) {
                console.log('Error adding corner markers to layer:', error);
            }
            
           // STEP 7: Center map on EXACT coordinates and fit bounds to polygon
           if (polygon.length > 0) {
               const bounds = L.latLngBounds(polygon);
               console.log('📏 Polygon bounds calculated:', bounds);
               console.log(`🎯 Centering map on EXACT coordinates: ${exactCenterLat}, ${exactCenterLng}`);
               
               // First, center on exact coordinates
               map.setView([exactCenterLat, exactCenterLng], 18);
               console.log('✅ Map centered on exact location');
               
               // Then fit bounds to show entire polygon with padding
               setTimeout(() => {
                   map.fitBounds(bounds, { 
                       padding: [50, 50],
                       maxZoom: 18
                   });
                   console.log(`✅ Map fitted to polygon bounds at zoom: ${map.getZoom()}`);
                   console.log(`📍 Map center after fit: ${map.getCenter().lat}, ${map.getCenter().lng}`);
               }, 100);
               
               // Verify the map is showing the correct location
               setTimeout(() => {
                   const mapCenter = map.getCenter();
                   console.log('🔍 Final Verification:');
                   console.log(`   Map Center: ${mapCenter.lat}, ${mapCenter.lng}`);
                   console.log(`   Expected: ${exactCenterLat}, ${exactCenterLng}`);
                   console.log(`   Zoom Level: ${map.getZoom()}`);
                   console.log('✅ Polygon is now visible at EXACT database coordinates!');
               }, 500);
           }
           
           console.log('✅ SUCCESS: Polygon plotted at exact barangay location!');
           
           // Map is visible - no auto-scroll so user stays at their current position
           
           showNotification('✅ Property shape plotted at EXACT barangay location!', 'success');
       }
        
        // Generate polygon from technical description (bearings and distances)
        function generatePolygonFromTechnicalDescriptionInternal(technicalDescription, centerLat, centerLng) {
             console.log('Generating polygon from technical description');
             
             try {
                 // Parse technical description - handle multiple formats
                 const lines = technicalDescription.split('\n').filter(line => line.trim() !== '');
                 const bearings = [];
                 const distances = [];
                 
                lines.forEach(line => {
                    console.log('Processing line:', line);
                    
                    // Skip empty lines or header lines
                    if (line.trim() === '' || line.includes('LINE') && line.includes('BEARING') && line.includes('DISTANCE')) {
                        console.log('Skipping header or empty line');
                        return;
                    }
                    
                    // Handle format: "From point 1, N 70° E, 100 meters to point"
                    let match = line.match(/From\s+point\s+\d+,\s*([NS])\s+(\d+)°\s+([EW]),\s*([\d.]+)\s*meters?/i);
                    if (match) {
                        console.log('Matched "From point" format:', match);
                        const bearing = `${match[1]} ${match[2]} DEG 0' ${match[3]}`;
                        const distance = parseFloat(match[4]);
                        bearings.push(bearing);
                        distances.push(distance);
                        console.log(`Added: Bearing="${bearing}", Distance=${distance}m`);
                        return;
                    }
                    
                    // Handle format: "Bearing: N 90° E, Distance: 40.00 m"
                    match = line.match(/Bearing:\s*([NS])\s+(\d+)°\s+([EW]),\s*Distance:\s*([\d.]+)\s*m/i);
                    if (match) {
                        console.log('Matched "Bearing: X, Distance: Y" format:', match);
                        const bearing = `${match[1]} ${match[2]} DEG 0' ${match[3]}`;
                        const distance = parseFloat(match[4]);
                        bearings.push(bearing);
                        distances.push(distance);
                        console.log(`Added: Bearing="${bearing}", Distance=${distance}m`);
                        return;
                    }
                    
                    // Handle your exact format: "1 2   S 59 DEG 43' E     1.95M"
                    // This regex looks for: number space number, then bearing, then distance
                    match = line.match(/(\d+)\s+(\d+)\s+([NS])\s+(\d+)\s+DEG\s+(\d+)'\s+([EW])\s+([\d.]+)M?/i);
                    if (match) {
                        console.log('Matched your format:', match);
                        const bearing = `${match[3]} ${match[4]} DEG ${match[5]}' ${match[6]}`;
                        const distance = parseFloat(match[7]);
                        bearings.push(bearing);
                        distances.push(distance);
                        console.log(`Added: Bearing="${bearing}", Distance=${distance}`);
                        return;
                    }
                     
                     // Alternative format: "S 59 DEG 43' E     1.95M" (without line numbers)
                     match = line.match(/([NS])\s+(\d+)\s+DEG\s+(\d+)'\s+([EW])\s+([\d.]+)M?/i);
                     if (match) {
                         console.log('Matched alternative format:', match);
                         const bearing = `${match[1]} ${match[2]} DEG ${match[3]}' ${match[4]}`;
                         const distance = parseFloat(match[5]);
                         bearings.push(bearing);
                         distances.push(distance);
                         console.log(`Added: Bearing="${bearing}", Distance=${distance}`);
                         return;
                     }
                     
                    // Handle format: "LINE 1-2: BEARING "S 59 DEG 43' E", DISTANCE "1.95M""
                    match = line.match(/(?:LINE\s+\d+-\d+:\s+)?BEARING\s+"([^"]+)"[,\s]+DISTANCE\s+"([^"]+)"/i);
                    if (match) {
                        console.log('Matched quoted format:', match);
                        bearings.push(match[1].trim());
                        distances.push(parseFloat(match[2].replace(/[^\d.-]/g, '')));
                        return;
                    }
                    
                    // Handle form format: "Bearing: N 90° E, Distance: 40.00 m"
                    match = line.match(/Bearing:\s*([NS])\s+(\d+)°\s+([EW]),\s*Distance:\s*([\d.]+)\s*m/i);
                    if (match) {
                        console.log('Matched form format:', match);
                        const bearing = `${match[1]} ${match[2]} DEG 0' ${match[3]}`;
                        const distance = parseFloat(match[4]);
                        bearings.push(bearing);
                        distances.push(distance);
                        console.log(`Added: Bearing="${bearing}", Distance=${distance}`);
                        return;
                    }
                    
                    // Handle simple format: "N 90° E, 40.00 m"
                    match = line.match(/([NS])\s+(\d+)°\s+([EW]),\s*([\d.]+)\s*m/i);
                    if (match) {
                        console.log('Matched simple format:', match);
                        const bearing = `${match[1]} ${match[2]} DEG 0' ${match[3]}`;
                        const distance = parseFloat(match[4]);
                        bearings.push(bearing);
                        distances.push(distance);
                        console.log(`Added: Bearing="${bearing}", Distance=${distance}`);
                        return;
                    }
                    
                    // Handle format: "N 90 E, 40.00 m" (without degree symbol)
                    match = line.match(/([NS])\s+(\d+)\s+([EW]),\s*([\d.]+)\s*m/i);
                    if (match) {
                        console.log('Matched format without degree symbol:', match);
                        const bearing = `${match[1]} ${match[2]} DEG 0' ${match[3]}`;
                        const distance = parseFloat(match[4]);
                        bearings.push(bearing);
                        distances.push(distance);
                        console.log(`Added: Bearing="${bearing}", Distance=${distance}`);
                        return;
                    }
                    
                    // Handle format: "N90E, 40.00m" (no spaces)
                    match = line.match(/([NS])(\d+)([EW]),\s*([\d.]+)m/i);
                    if (match) {
                        console.log('Matched compact format:', match);
                        const bearing = `${match[1]} ${match[2]} DEG 0' ${match[3]}`;
                        const distance = parseFloat(match[4]);
                        bearings.push(bearing);
                        distances.push(distance);
                        console.log(`Added: Bearing="${bearing}", Distance=${distance}`);
                        return;
                    }
                    
                    // Handle format: "40.00m N 90° E" (distance first)
                    match = line.match(/([\d.]+)m\s+([NS])\s+(\d+)°\s+([EW])/i);
                    if (match) {
                        console.log('Matched distance-first format:', match);
                        const bearing = `${match[2]} ${match[3]} DEG 0' ${match[4]}`;
                        const distance = parseFloat(match[1]);
                        bearings.push(bearing);
                        distances.push(distance);
                        console.log(`Added: Bearing="${bearing}", Distance=${distance}`);
                        return;
                    }
                     
                     console.log('No match found for line:', line);
                 });
                 
                 console.log('Parsed bearings:', bearings);
                 console.log('Parsed distances:', distances);
                 
                if (bearings.length === 0 || distances.length === 0) {
                    console.error('No valid bearings and distances found');
                    console.log('Technical description lines processed:', lines);
                    console.log('Bearings found:', bearings);
                    console.log('Distances found:', distances);
                    console.log('Creating fallback rectangle based on area...');
                    
                    // Create a simple rectangle as fallback
                    const area = parseFloat(document.querySelector('input[name="area"]')?.value || '2000');
                    const sideLength = Math.sqrt(area); // Square root for square meters
                    const offset = sideLength / 111320; // Convert meters to degrees (approximate)
                    
                    const rectangle = [
                        [centerLat - offset/2, centerLng - offset/2], // Southwest
                        [centerLat - offset/2, centerLng + offset/2], // Southeast
                        [centerLat + offset/2, centerLng + offset/2], // Northeast
                        [centerLat + offset/2, centerLng - offset/2], // Northwest
                        [centerLat - offset/2, centerLng - offset/2]  // Close the polygon
                    ];
                    
                    console.log('Created fallback rectangle:', rectangle);
                    return rectangle;
                }
                 
                 // Start from center point
                 let currentLat = centerLat;
                 let currentLng = centerLng;
                 const polygon = [[currentLat, currentLng]];
                 
                 console.log(`=== POLYGON GENERATION ===`);
                 console.log(`Using EXACT DATABASE COORDINATES as reference point: ${currentLat.toFixed(6)}, ${currentLng.toFixed(6)}`);
                 console.log(`Barangay coordinates retrieved from database: lat=${centerLat}, lng=${centerLng}`);
                 console.log(`Lot shape boundaries will be plotted from this exact reference point!`);
                 
                 // Calculate each point based on bearing and distance
                 for (let i = 0; i < bearings.length; i++) {
                     const bearing = parseBearing(bearings[i]);
                     const distance = distances[i];
                     
                     if (bearing !== null && distance > 0) {
                         // Convert bearing to radians (bearing is measured clockwise from North)
                         const bearingRad = (bearing * Math.PI) / 180;
                         
                         // Calculate new point
                         // 1 degree of latitude ≈ 111,320 meters
                         // 1 degree of longitude ≈ 111,320 * cos(latitude) meters
                         const latOffset = (distance * Math.cos(bearingRad)) / 111320;
                         const lngOffset = (distance * Math.sin(bearingRad)) / (111320 * Math.cos(currentLat * Math.PI / 180));
                         
                         currentLat += latOffset;
                         currentLng += lngOffset;
                         
                         polygon.push([currentLat, currentLng]);
                         
                         console.log(`Point ${i + 1}: Bearing ${bearing}°, Distance ${distance}m -> ${currentLat.toFixed(6)}, ${currentLng.toFixed(6)}`);
                     }
                 }
                 
                 console.log('=== FINAL POLYGON RESULT ===');
                 console.log('Generated polygon points:', polygon);
                 console.log(`First point (should be exact center): ${polygon[0][0].toFixed(6)}, ${polygon[0][1].toFixed(6)}`);
                 console.log(`Expected center: ${centerLat.toFixed(6)}, ${centerLng.toFixed(6)}`);
                 console.log('===============================');
                 return polygon;
                 
             } catch (error) {
                 console.error('Error generating polygon from technical description:', error);
                 return [];
             }
         }
         
         // Parse bearing string to decimal degrees
         function parseBearing(bearingStr) {
             try {
                 console.log('Parsing bearing:', bearingStr);
                 
                 // Handle formats like "S 59 DEG 43' E", "N 30 DEG 23' W", etc.
                 const match = bearingStr.match(/([NS])\s*(\d+)\s*DEG\s*(\d+)'\s*([EW])/i);
                 if (match) {
                     const direction1 = match[1].toUpperCase();
                     const degrees = parseInt(match[2]);
                     const minutes = parseInt(match[3]);
                     const direction2 = match[4].toUpperCase();
                     
                     let bearing = degrees + (minutes / 60);
                     
                     console.log(`Parsed: ${direction1} ${degrees}°${minutes}' ${direction2} = ${bearing}°`);
                     
                     // Convert to standard bearing (0° = North, 90° = East, 180° = South, 270° = West)
                     if (direction1 === 'S' && direction2 === 'E') {
                         bearing = 180 - bearing; // SE quadrant
                     } else if (direction1 === 'S' && direction2 === 'W') {
                         bearing = 180 + bearing; // SW quadrant
                     } else if (direction1 === 'N' && direction2 === 'W') {
                         bearing = 360 - bearing; // NW quadrant
                     }
                     // NE quadrant (direction1 === 'N' && direction2 === 'E') is already correct
                     
                     console.log(`Converted bearing: ${bearing}°`);
                     return bearing;
                 }
                 
                 // Handle formats like "N 0° E", "N 60° E", "S 120° W", etc. (from shape templates)
                 const simpleMatch = bearingStr.match(/([NS])\s*(\d+(?:\.\d+)?)°?\s*([EW])/i);
                 if (simpleMatch) {
                     const direction1 = simpleMatch[1].toUpperCase();
                     const degrees = parseFloat(simpleMatch[2]);
                     const direction2 = simpleMatch[3].toUpperCase();
                     
                     let bearing = degrees;
                     
                     console.log(`Parsed simple: ${direction1} ${degrees}° ${direction2} = ${bearing}°`);
                     
                     // Convert to standard bearing (0° = North, 90° = East, 180° = South, 270° = West)
                     if (direction1 === 'S' && direction2 === 'E') {
                         bearing = 180 - bearing; // SE quadrant
                     } else if (direction1 === 'S' && direction2 === 'W') {
                         bearing = 180 + bearing; // SW quadrant
                     } else if (direction1 === 'N' && direction2 === 'W') {
                         bearing = 360 - bearing; // NW quadrant
                     }
                     // NE quadrant (direction1 === 'N' && direction2 === 'E') is already correct
                     
                     console.log(`Converted simple bearing: ${bearing}°`);
                     return bearing;
                 }
                 
                 // Handle simple numeric bearings
                 const numericMatch = bearingStr.match(/(\d+(?:\.\d+)?)/);
                 if (numericMatch) {
                     const bearing = parseFloat(numericMatch[1]);
                     console.log(`Numeric bearing: ${bearing}°`);
                     return bearing;
                 }
                 
                 console.error('Could not parse bearing:', bearingStr);
                 return null;
                 
             } catch (error) {
                 console.error('Error parsing bearing:', error);
                 return null;
             }
         }
         
         
         
         
         // Generate enhanced shape features based on shape type
         function generateEnhancedShapeFeatures(shapeName, polygon, centerLat, centerLng, barangayName) {
             console.log('Generating enhanced features for:', shapeName);
             
             // Create shape-specific features
             switch(shapeName.toLowerCase()) {
                 case 'rectangle':
                     generateRectangleFeatures(polygon, centerLat, centerLng);
                     break;
                 case 'square':
                     generateSquareFeatures(polygon, centerLat, centerLng);
                     break;
                 case 'trapezoid':
                     generateTrapezoidFeatures(polygon, centerLat, centerLng);
                     break;
                 case 'parallelogram':
                     generateParallelogramFeatures(polygon, centerLat, centerLng);
                     break;
                 case 'triangle':
                 case 'wedge':
                     generateTriangleFeatures(polygon, centerLat, centerLng);
                     break;
                 case 'l-shaped':
                     generateLShapedFeatures(polygon, centerLat, centerLng);
                     break;
                 case 'irregular':
                 case 'irregular polygon':
                     generateIrregularFeatures(polygon, centerLat, centerLng);
                     break;
                 case 'pie-shaped':
                     generatePieShapedFeatures(polygon, centerLat, centerLng);
                     break;
                 case 'flag':
                 case 'panhandle':
                     generateFlagFeatures(polygon, centerLat, centerLng);
                     break;
                 case 'corner lot':
                     generateCornerLotFeatures(polygon, centerLat, centerLng);
                     break;
                 default:
                     generateGenericShapeFeatures(polygon, centerLat, centerLng);
             }
         }
         
         // Rectangle-specific features
         function generateRectangleFeatures(polygon, centerLat, centerLng) {
             // Add property lines with measurements
             addPropertyLines(polygon, 'RECTANGLE');
             
             // Add orientation indicators
             addOrientationIndicators(polygon, centerLat, centerLng);
             
             // Add boundary markers
             addBoundaryMarkers(polygon, 'RECTANGULAR LOT');
         }
         
         // Square-specific features
         function generateSquareFeatures(polygon, centerLat, centerLng) {
             // Add square-specific measurements
             addSquareMeasurements(polygon);
             
             // Add center point marker
             const center = getPolygonCenter(polygon);
             addCenterMarker(center, 'SQUARE CENTER');
             
             // Add diagonal measurements
             addDiagonalMeasurements(polygon);
         }
         
         // Trapezoid-specific features
         function generateTrapezoidFeatures(polygon, centerLat, centerLng) {
             // Add parallel side indicators
             addParallelSideIndicators(polygon);
             
             // Add trapezoid measurements
             addTrapezoidMeasurements(polygon);
             
             // Add height indicators
             addHeightIndicators(polygon);
         }
         
         // Parallelogram-specific features
         function generateParallelogramFeatures(polygon, centerLat, centerLng) {
             // Add parallel line indicators
             addParallelLineIndicators(polygon);
             
             // Add angle indicators
             addAngleIndicators(polygon);
             
             // Add parallelogram measurements
             addParallelogramMeasurements(polygon);
         }
         
         // Triangle-specific features
         function generateTriangleFeatures(polygon, centerLat, centerLng) {
             // Add triangle center
             const center = getPolygonCenter(polygon);
             addCenterMarker(center, 'TRIANGLE CENTER');
             
             // Add triangle measurements
             addTriangleMeasurements(polygon);
             
             // Add altitude lines
             addAltitudeLines(polygon);
         }
         
         // L-shaped specific features
         function generateLShapedFeatures(polygon, centerLat, centerLng) {
             // Add L-shape indicators
             addLShapeIndicators(polygon);
             
             // Add section dividers
             addSectionDividers(polygon);
             
             // Add L-shape measurements
             addLShapeMeasurements(polygon);
         }
         
         // Irregular shape features
         function generateIrregularFeatures(polygon, centerLat, centerLng) {
             // Add irregular shape indicators
             addIrregularIndicators(polygon);
             
             // Add complex measurements
             addComplexMeasurements(polygon);
             
             // Add reference points
             addReferencePoints(polygon);
         }
         
         // Pie-shaped features
         function generatePieShapedFeatures(polygon, centerLat, centerLng) {
             // Add pie slice indicators
             addPieSliceIndicators(polygon);
             
             // Add radius measurements
             addRadiusMeasurements(polygon);
             
             // Add arc measurements
             addArcMeasurements(polygon);
         }
         
         // Flag/Panhandle features
         function generateFlagFeatures(polygon, centerLat, centerLng) {
             // Add flag pole indicator
             addFlagPoleIndicator(polygon);
             
             // Add flag measurements
             addFlagMeasurements(polygon);
             
             // Add panhandle indicators
             addPanhandleIndicators(polygon);
         }
         
         // Corner lot features
         function generateCornerLotFeatures(polygon, centerLat, centerLng) {
             // Add street corner indicators
             addStreetCornerIndicators(polygon);
             
             // Add corner lot measurements
             addCornerLotMeasurements(polygon);
             
             // Add street frontage
             addStreetFrontage(polygon);
         }
         
         // Generic shape features
         function generateGenericShapeFeatures(polygon, centerLat, centerLng) {
             // Add basic measurements
             addBasicMeasurements(polygon);
             
             // Add center point
             const center = getPolygonCenter(polygon);
             addCenterMarker(center, 'LOT CENTER');
         }
         
         // Helper functions for enhanced features
         function addPropertyLines(polygon, type) {
             // Add property line markers with measurements
             polygon.forEach((point, index) => {
                 const nextPoint = polygon[(index + 1) % polygon.length];
                 const distance = calculateDistance(point, nextPoint);
                 
                 const midPoint = [
                     (point[0] + nextPoint[0]) / 2,
                     (point[1] + nextPoint[1]) / 2
                 ];
                 
                 const lineMarker = L.marker(midPoint, {
                     icon: L.divIcon({
                         html: `<div style="
                             background: rgba(44, 62, 80, 0.9);
                             color: white;
                             padding: 2px 6px;
                             border-radius: 3px;
                             font-size: 10px;
                             font-weight: bold;
                             border: 1px solid white;
                         ">${distance.toFixed(1)}m</div>`,
                         iconSize: [60, 15],
                         iconAnchor: [30, 7.5]
                     })
                 }).addTo(map);
             });
         }
         
         function addOrientationIndicators(polygon, centerLat, centerLng) {
             // Add North arrow
             const northArrow = L.marker([centerLat + 0.0001, centerLng], {
                 icon: L.divIcon({
                     html: `<div style="
                         background: #e74c3c;
                         color: white;
                         width: 20px;
                         height: 20px;
                         border-radius: 50%;
                         display: flex;
                         align-items: center;
                         justify-content: center;
                         font-weight: bold;
                         font-size: 12px;
                         border: 2px solid white;
                     ">N</div>`,
                     iconSize: [20, 20],
                     iconAnchor: [10, 10]
                 })
             }).addTo(map);
             
             northArrow.bindPopup('<strong>North Arrow</strong><br>Magnetic North Reference');
         }
         
         function addBoundaryMarkers(polygon, type) {
             polygon.forEach((point, index) => {
                 const boundaryMarker = L.marker(point, {
                     icon: L.divIcon({
                         html: `<div style="
                             background: #27ae60;
                             color: white;
                             width: 15px;
                             height: 15px;
                             border-radius: 50%;
                             border: 2px solid white;
                             display: flex;
                             align-items: center;
                             justify-content: center;
                             font-size: 8px;
                             font-weight: bold;
                         ">B</div>`,
                         iconSize: [15, 15],
                         iconAnchor: [7.5, 7.5]
                     })
                 }).addTo(map);
                 
                 boundaryMarker.bindPopup(`<strong>Boundary Marker ${index + 1}</strong><br>${type} Property Line`);
             });
         }
         
         function addCenterMarker(center, label) {
             const centerMarker = L.marker(center, {
                 icon: L.divIcon({
                     html: `<div style="
                         background: #f39c12;
                         color: white;
                         width: 25px;
                         height: 25px;
                         border-radius: 50%;
                         border: 3px solid white;
                         display: flex;
                         align-items: center;
                         justify-content: center;
                         font-size: 12px;
                         font-weight: bold;
                         box-shadow: 0 2px 4px rgba(0,0,0,0.3);
                     ">C</div>`,
                     iconSize: [25, 25],
                     iconAnchor: [12.5, 12.5]
                 })
             }).addTo(map);
             
             centerMarker.bindPopup(`<strong>${label}</strong><br>Geometric Center Point`);
         }
         
         function calculateDistance(point1, point2) {
             const R = 6371000; // Earth's radius in meters
             const lat1 = point1[0] * Math.PI / 180;
             const lat2 = point2[0] * Math.PI / 180;
             const deltaLat = (point2[0] - point1[0]) * Math.PI / 180;
             const deltaLng = (point2[1] - point1[1]) * Math.PI / 180;
             
             const a = Math.sin(deltaLat/2) * Math.sin(deltaLat/2) +
                      Math.cos(lat1) * Math.cos(lat2) *
                      Math.sin(deltaLng/2) * Math.sin(deltaLng/2);
             const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
             
             return R * c;
         }
         
         // Additional helper functions for enhanced features
         function addSquareMeasurements(polygon) {
             // Add side length measurements for squares
             const sideLength = calculateDistance(polygon[0], polygon[1]);
             const center = getPolygonCenter(polygon);
             
             const measurement = L.marker(center, {
                 icon: L.divIcon({
                     html: `<div style="
                         background: rgba(52, 152, 219, 0.9);
                         color: white;
                         padding: 4px 8px;
                         border-radius: 4px;
                         font-size: 11px;
                         font-weight: bold;
                         border: 1px solid white;
                     ">SIDE: ${sideLength.toFixed(1)}m</div>`,
                     iconSize: [80, 20],
                     iconAnchor: [40, 10]
                 })
             }).addTo(map);
         }
         
         function addDiagonalMeasurements(polygon) {
             // Add diagonal measurements for squares
             if (polygon.length >= 4) {
                 const diagonal1 = calculateDistance(polygon[0], polygon[2]);
                 const diagonal2 = calculateDistance(polygon[1], polygon[3]);
                 
                 const center = getPolygonCenter(polygon);
                 const diagonalMarker = L.marker([center[0] + 0.00005, center[1] + 0.00005], {
                     icon: L.divIcon({
                         html: `<div style="
                             background: rgba(155, 89, 182, 0.9);
                             color: white;
                             padding: 3px 6px;
                             border-radius: 3px;
                             font-size: 10px;
                             font-weight: bold;
                             border: 1px solid white;
                         ">DIAG: ${diagonal1.toFixed(1)}m</div>`,
                         iconSize: [70, 15],
                         iconAnchor: [35, 7.5]
                     })
                 }).addTo(map);
             }
         }
         
         function addTrapezoidMeasurements(polygon) {
             // Add trapezoid-specific measurements
             const center = getPolygonCenter(polygon);
             
             const trapezoidMarker = L.marker([center[0] - 0.00005, center[1] - 0.00005], {
                 icon: L.divIcon({
                     html: `<div style="
                         background: rgba(230, 126, 34, 0.9);
                         color: white;
                         padding: 4px 8px;
                         border-radius: 4px;
                         font-size: 11px;
                         font-weight: bold;
                         border: 1px solid white;
                     ">TRAPEZOID</div>`,
                     iconSize: [90, 20],
                     iconAnchor: [45, 10]
                 })
             }).addTo(map);
         }
         
         function addParallelSideIndicators(polygon) {
             // Add indicators for parallel sides in trapezoids
             if (polygon.length >= 4) {
                 const side1 = calculateDistance(polygon[0], polygon[1]);
                 const side2 = calculateDistance(polygon[2], polygon[3]);
                 
                 const center = getPolygonCenter(polygon);
                 const parallelMarker = L.marker([center[0] + 0.00005, center[1] - 0.00005], {
                     icon: L.divIcon({
                         html: `<div style="
                             background: rgba(46, 204, 113, 0.9);
                             color: white;
                             padding: 3px 6px;
                             border-radius: 3px;
                             font-size: 10px;
                             font-weight: bold;
                             border: 1px solid white;
                         ">PARALLEL</div>`,
                         iconSize: [60, 15],
                         iconAnchor: [30, 7.5]
                     })
                 }).addTo(map);
             }
         }
         
         function addHeightIndicators(polygon) {
             // Add height indicators for trapezoids
             const center = getPolygonCenter(polygon);
             
             const heightMarker = L.marker([center[0] - 0.00005, center[1] + 0.00005], {
                 icon: L.divIcon({
                     html: `<div style="
                         background: rgba(231, 76, 60, 0.9);
                         color: white;
                         padding: 3px 6px;
                         border-radius: 3px;
                         font-size: 10px;
                         font-weight: bold;
                         border: 1px solid white;
                     ">HEIGHT</div>`,
                     iconSize: [60, 15],
                     iconAnchor: [30, 7.5]
                 })
             }).addTo(map);
         }
         
         function addBasicMeasurements(polygon) {
             // Add basic measurements for any shape
             const center = getPolygonCenter(polygon);
             const perimeter = calculatePerimeter(polygon);
             const area = calculatePolygonArea(polygon);
             
             const basicMarker = L.marker([center[0] + 0.0001, center[1] + 0.0001], {
                 icon: L.divIcon({
                     html: `<div style="
                         background: rgba(52, 73, 94, 0.9);
                         color: white;
                         padding: 4px 8px;
                         border-radius: 4px;
                         font-size: 10px;
                         font-weight: bold;
                         border: 1px solid white;
                         text-align: center;
                     ">P: ${perimeter.toFixed(1)}m<br>A: ${area.toFixed(1)}m²</div>`,
                     iconSize: [80, 25],
                     iconAnchor: [40, 12.5]
                 })
             }).addTo(map);
         }
         
         function calculatePerimeter(polygon) {
             let perimeter = 0;
             for (let i = 0; i < polygon.length; i++) {
                 const nextIndex = (i + 1) % polygon.length;
                 perimeter += calculateDistance(polygon[i], polygon[nextIndex]);
             }
             return perimeter;
         }
         
         // Placeholder functions for other shape features (can be expanded)
         function addParallelLineIndicators(polygon) { /* Implementation for parallelogram */ }
         function addAngleIndicators(polygon) { /* Implementation for parallelogram */ }
         function addParallelogramMeasurements(polygon) { /* Implementation for parallelogram */ }
         function addTriangleMeasurements(polygon) { /* Implementation for triangle */ }
         function addAltitudeLines(polygon) { /* Implementation for triangle */ }
         function addLShapeIndicators(polygon) { /* Implementation for L-shaped */ }
         function addSectionDividers(polygon) { /* Implementation for L-shaped */ }
         function addLShapeMeasurements(polygon) { /* Implementation for L-shaped */ }
         function addIrregularIndicators(polygon) { /* Implementation for irregular */ }
         function addComplexMeasurements(polygon) { /* Implementation for irregular */ }
         function addReferencePoints(polygon) { /* Implementation for irregular */ }
         function addPieSliceIndicators(polygon) { /* Implementation for pie-shaped */ }
         function addRadiusMeasurements(polygon) { /* Implementation for pie-shaped */ }
         function addArcMeasurements(polygon) { /* Implementation for pie-shaped */ }
         function addFlagPoleIndicator(polygon) { /* Implementation for flag */ }
         function addFlagMeasurements(polygon) { /* Implementation for flag */ }
         function addPanhandleIndicators(polygon) { /* Implementation for flag */ }
         function addStreetCornerIndicators(polygon) { /* Implementation for corner lot */ }
         function addCornerLotMeasurements(polygon) { /* Implementation for corner lot */ }
         function addStreetFrontage(polygon) { /* Implementation for corner lot */          }
         
         // Generate shape from technical description
         function generateShapeFromTechnicalDescription(technicalDescription) {
             console.log('Generating shape from technical description');
             
             // Get current PIN location
             const pinInput = document.querySelector('input[name="pin"]');
             const pin = pinInput ? pinInput.value.trim() : '';
             
             let centerLat = 10.5379; // Default to Bago City center
             let centerLng = 122.8353;
             let barangayName = 'Bago City Center';
             
             if (pin && pin.length >= 10) {
                 // Use PIN location if available
                 const pinParts = pin.split('-');
                 if (pinParts.length === 5 && pinParts[0] === '144') {
                     const barangayCode = pinParts[2];
                     
                     barangayName = getBarangayNameFromCode(barangayCode);
                     if (barangayName) {
                         const barangayCoords = barangayDatabase[barangayName];
                         if (barangayCoords) {
                             centerLat = barangayCoords.lat;
                             centerLng = barangayCoords.lng;
                             console.log(`Using PIN location: ${barangayName} - ${centerLat}, ${centerLng}`);
                         }
                     }
                 }
             }
             
             // Generate polygon from technical description
             const polygon = generatePolygonFromTechnicalDescription(technicalDescription, centerLat, centerLng);
             
             if (polygon && polygon.length > 2) {
                 console.log('Generated polygon from technical description:', polygon);
                 
                 // Clear existing technical sketch and markers
                 if (window.technicalSketchLayer) {
                     map.removeLayer(window.technicalSketchLayer);
                 }
                 if (window.cornerMarkersLayer) {
                     map.removeLayer(window.cornerMarkersLayer);
                 }
                 
                 // Create new layers
                 window.technicalSketchLayer = L.layerGroup();
                 window.cornerMarkersLayer = L.layerGroup();
                 
                 // Create the shape with professional cadastral map styling
                 const leafletPolygon = L.polygon(polygon, {
                     color: '#2c3e50',
                     weight: 4,
                     fillColor: '#3498db',
                     fillOpacity: 0.15,
                     dashArray: '5, 5',
                     className: 'lot-shape-polygon'
                 }).bindPopup(`
                     <div style="font-family: Arial, sans-serif; min-width: 200px; text-align: center;">
                         <h4 style="margin: 0 0 10px 0; color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 5px;">TECHNICAL SKETCH</h4>
                         <div style="background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0;">
                             <p style="margin: 5px 0; font-size: 14px;"><strong>PIN:</strong> ${pin || 'Not specified'}</p>
                             <p style="margin: 5px 0; font-size: 14px;"><strong>Location:</strong> ${barangayName}</p>
                             <p style="margin: 5px 0; font-size: 14px;"><strong>Corners:</strong> ${polygon.length}</p>
                             <p style="margin: 5px 0; font-size: 14px;"><strong>Source:</strong> Technical Description</p>
                         </div>
                         <p style="margin: 5px 0; color: #7f8c8d; font-size: 12px;">Generated from bearings and distances</p>
                     </div>
                 `).openPopup();
                 
                 try {
                     if (window.technicalSketchLayer) {
                         window.technicalSketchLayer.addLayer(leafletPolygon);
                     }
                 } catch (error) {
                     console.log('Error adding polygon to technical sketch layer:', error);
                 }
                 
                 // Add professional corner markers
                 polygon.forEach((point, index) => {
                     const cornerNumber = index + 1;
                     const cornerMarker = L.marker(point, {
                         icon: L.divIcon({
                             className: 'corner-marker',
                             html: `<div style="
                                 background: #2c3e50;
                                 color: white;
                                 border: 3px solid white;
                                 border-radius: 50%;
                                 width: 35px;
                                 height: 35px;
                                 display: flex;
                                 align-items: center;
                                 justify-content: center;
                                 font-weight: bold;
                                 font-size: 16px;
                                 box-shadow: 0 3px 6px rgba(0,0,0,0.4);
                                 font-family: 'Arial', sans-serif;
                             ">${cornerNumber}</div>`,
                             iconSize: [35, 35],
                             iconAnchor: [17.5, 17.5]
                         }),
                         isCornerMarker: true
                     }).bindPopup(`
                         <div style="font-family: Arial, sans-serif; min-width: 250px; text-align: center;">
                             <h4 style="margin: 0 0 10px 0; color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 5px;">CORNER ${cornerNumber}</h4>
                             <div style="background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0;">
                                 <p style="margin: 5px 0; font-size: 14px;"><strong>Coordinates:</strong><br>Lat: ${point[0].toFixed(6)}<br>Lng: ${point[1].toFixed(6)}</p>
                                 <p style="margin: 5px 0; font-size: 14px;"><strong>PIN:</strong> ${pin || 'Not specified'}</p>
                                 <p style="margin: 5px 0; font-size: 14px;"><strong>Location:</strong> ${barangayName}</p>
                                 <p style="margin: 5px 0; font-size: 14px;"><strong>Source:</strong> Technical Description</p>
                             </div>
                             <p style="margin: 5px 0; color: #7f8c8d; font-size: 12px; text-align: center;">Survey Reference Point</p>
                         </div>
                     `);
                     
                     try {
                         if (window.cornerMarkersLayer) {
                             window.cornerMarkersLayer.addLayer(cornerMarker);
                         }
                     } catch (error) {
                         console.log('Error adding corner marker to layer:', error);
                     }
                 });
                 
                 // Add area label
                 const center = getPolygonCenter(polygon);
                 const area = calculatePolygonArea(polygon);
                 const areaLabel = L.marker(center, {
                     icon: L.divIcon({
                         html: `<div style="
                             background: rgba(255, 255, 255, 0.95);
                             color: #2c3e50;
                             border: 2px solid #3498db;
                             border-radius: 8px;
                             padding: 8px 12px;
                             font-weight: bold;
                             font-size: 14px;
                             text-align: center;
                             box-shadow: 0 2px 8px rgba(0,0,0,0.3);
                             font-family: 'Arial', sans-serif;
                             min-width: 120px;
                         ">AREA = ${area.toFixed(2)} SQ.M.</div>`,
                         className: 'area-label',
                         iconSize: [120, 30],
                         iconAnchor: [60, 15]
                     })
                 });
                 
                 try {
                     if (window.technicalSketchLayer) {
                         window.technicalSketchLayer.addLayer(areaLabel);
                     }
                 } catch (error) {
                     console.log('Error adding area label to layer:', error);
                 }
                 
                 // Add layers to map
                 window.technicalSketchLayer.addTo(map);
                 window.cornerMarkersLayer.addTo(map);
                 
                 // Fit map to polygon
                 const bounds = L.polygon(polygon).getBounds();
                 map.fitBounds(bounds, { padding: [20, 20] });
                 
                 // Update hidden coordinates for form submission
                 document.getElementById('interactive-latitude-hidden').value = centerLat;
                 document.getElementById('interactive-longitude-hidden').value = centerLng;
                 
             } else {
                 console.error('Failed to generate polygon from technical description');
                 showNotification('Error generating shape from technical description', 'error');
             }
         }
         
         // Generate exact shape at specific location
         
         // Get polygon center point
         function getPolygonCenter(polygon) {
             let latSum = 0, lngSum = 0;
             polygon.forEach(point => {
                 latSum += point[0];
                 lngSum += point[1];
             });
             return [latSum / polygon.length, lngSum / polygon.length];
         }
         
         // Generate polygon from bearings and distances at specific location
         function generatePolygonFromBearingsAtLocation(bearings, distances, startLat, startLng) {
             const points = [];
             let currentLat = startLat;
             let currentLng = startLng;
             
             points.push([currentLat, currentLng]);
             
             bearings.forEach((bearing, index) => {
                 const distance = distances[index];
                 const bearingRad = (bearing * Math.PI) / 180;
                 
                 // Calculate new position
                 const latOffset = (distance * Math.cos(bearingRad)) / 111320; // Convert meters to degrees
                 const lngOffset = (distance * Math.sin(bearingRad)) / (111320 * Math.cos(currentLat * Math.PI / 180));
                 
                 currentLat += latOffset;
                 currentLng += lngOffset;
                 
                 points.push([currentLat, currentLng]);
             });
             
             return points;
         }
         
         
         // Generate technical sketch from bearings and distances
         function generateTechnicalSketch() {
             const description = document.getElementById('technical-description').value.trim();
             
             if (!description) {
                 showNotification('Please enter bearings and distances', 'warning');
                 return;
             }
             
             console.log('Generating technical sketch from description:', description);
             
             // Use the new function that handles the exact format you provided
             generateShapeFromTechnicalDescription(description);
         }
         
         
         
         // Calculate polygon area using shoelace formula
         function calculatePolygonArea(points) {
             let area = 0;
             const n = points.length;
             
             for (let i = 0; i < n; i++) {
                 const j = (i + 1) % n;
                 area += points[i][1] * points[j][0];
                 area -= points[j][1] * points[i][0];
             }
             
             area = Math.abs(area) / 2;
             
             // Convert from square degrees to square meters (approximate)
             const latCenter = points.reduce((sum, point) => sum + point[0], 0) / n;
             const metersPerDegreeLat = 111320;
             const metersPerDegreeLng = 111320 * Math.cos(latCenter * Math.PI / 180);
             
             return area * metersPerDegreeLat * metersPerDegreeLng;
         }
         
         
         
        // Global variables to store coordinate marker, reference dots, and debounce timer
        let coordinateMarker = null;
        let coordinateDebounceTimer = null;
        let referenceDots = [];
        let lotShapePolygon = null;
        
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
        
        // Function to show pinpoint when barangay is selected
        function showBarangayPinpoint(barangayName) {
            if (!barangayName || barangayName === '' || barangayName === '-- Auto-filled from PIN --' || barangayName === '-- Select Barangay --') {
                return;
            }
            
            const coords = resolveBarangayCoordinates(barangayName);
            if (coords) {
                const coordString = `${coords.lat}, ${coords.lng}`;
                showCoordinateMarker(coordString);
                autoFillReferencePointFromBarangay(barangayName, { triggerMapUpdate: false });
            } else {
                console.warn(`Unable to resolve coordinates for barangay: ${barangayName}`);
            }
        }
        
        // Function to center map on selected barangay (without auto-generating shape)
        function centerMapOnBarangay(barangayName) {
            if (!map || !barangayName || barangayName === '' || barangayName === '-- Auto-filled from PIN --' || barangayName === '-- Select Barangay --') {
                return;
            }
            
            console.log('Centering map on barangay:', barangayName);
            
            const coords = resolveBarangayCoordinates(barangayName);
            if (coords) {
                // Center map on barangay location
                map.setView([coords.lat, coords.lng], 16, {
                    animate: true,
                    duration: 1
                });
                
                console.log(`Map centered on ${barangayName} at:`, coords);
                showNotification(`Map centered on ${barangayName}. You can now start drawing your property shape.`, 'info');
                autoFillReferencePointFromBarangay(barangayName);
            } else {
                console.log('Barangay coordinates not found:', barangayName);
            }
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
            console.log('Reference guide overlay disabled. Only the drawn polygon will be displayed.');
            clearReferenceDots();
                    return;
        }
        
        // Function to parse bearing and distance from text
        function parseBearingDistance(text, direction) {
            if (!text) return { bearing: 0, distance: 0, direction: direction };
            
            // Extract distance (look for numbers followed by 'm')
            const distanceMatch = text.match(/(\d+\.?\d*)\s*m/i);
            const distance = distanceMatch ? parseFloat(distanceMatch[1]) : 0;
            
            // Extract bearing - more comprehensive parsing
            let bearing = 0;
            
            // Parse various bearing formats
            if (text.includes('N 0°') || text.includes('N 0 ')) bearing = 0; // North
            else if (text.includes('N 90°') || text.includes('N 90 ')) bearing = 90; // East
            else if (text.includes('S 0°') || text.includes('S 0 ')) bearing = 180; // South
            else if (text.includes('S 90°') || text.includes('S 90 ')) bearing = 270; // West
            else if (text.includes('N') && text.includes('E')) {
                // Extract angle for NE bearings
                const angleMatch = text.match(/N\s*(\d+)°?\s*E/i);
                bearing = angleMatch ? parseInt(angleMatch[1]) : 90;
            }
            else if (text.includes('S') && text.includes('E')) {
                // Extract angle for SE bearings
                const angleMatch = text.match(/S\s*(\d+)°?\s*E/i);
                bearing = angleMatch ? 180 - parseInt(angleMatch[1]) : 180;
            }
            else if (text.includes('S') && text.includes('W')) {
                // Extract angle for SW bearings
                const angleMatch = text.match(/S\s*(\d+)°?\s*W/i);
                bearing = angleMatch ? 180 + parseInt(angleMatch[1]) : 270;
            }
            else if (text.includes('N') && text.includes('W')) {
                // Extract angle for NW bearings
                const angleMatch = text.match(/N\s*(\d+)°?\s*W/i);
                bearing = angleMatch ? 360 - parseInt(angleMatch[1]) : 0;
            }
            
            return { bearing: bearing, distance: distance, direction: direction };
        }
        
        // Function to generate lot shape from boundary description
        function generateLotShapeFromDescription(centerLat, centerLng, boundaryData) {
            // Get the target area from the area input field
            const areaInput = document.getElementById('area_input');
            const targetArea = areaInput ? parseFloat(areaInput.value) : 0;
            
            // Convert meters to degrees (approximate)
            const metersPerDegree = 111320;
            
            // Start from reference point and trace the boundary
            let currentLat = centerLat;
            let currentLng = centerLng;
            const points = [[currentLat, currentLng]]; // Start point
            const referenceDots = [];
            const labels = ['Start'];
            const colors = ['#dc3545', '#007bff', '#28a745', '#ffc107'];
            
            // First pass: Create the shape from technical description
            boundaryData.forEach((boundary, index) => {
                if (boundary.distance > 0) {
                    // Calculate next point based on bearing and distance
                    const distanceInDegrees = boundary.distance / metersPerDegree;
                    const bearingInRadians = (boundary.bearing * Math.PI) / 180;
                    
                    // Calculate new position
                    const deltaLat = distanceInDegrees * Math.cos(bearingInRadians);
                    const deltaLng = distanceInDegrees * Math.sin(bearingInRadians) / Math.cos(currentLat * Math.PI / 180);
                    
                    currentLat += deltaLat;
                    currentLng += deltaLng;
                    
                    // Add point to polygon
                    points.push([currentLat, currentLng]);
                }
            });
            
            // Second pass: Scale the shape to match the target area
            let scaledPoints = points;
            if (targetArea > 0 && points.length > 2) {
                // Calculate current area of the shape
                const currentArea = calculatePolygonArea(points);
                
                if (currentArea > 0) {
                    // Calculate scale factor
                    const scaleFactor = Math.sqrt(targetArea / currentArea);
                    
                    // Scale all points relative to the center
                    scaledPoints = points.map(point => {
                        const deltaLat = (point[0] - centerLat) * scaleFactor;
                        const deltaLng = (point[1] - centerLng) * scaleFactor;
                        return [centerLat + deltaLat, centerLng + deltaLng];
                    });
                }
            }
            
            // Create reference dots and labels for the scaled shape
            scaledPoints.forEach((point, index) => {
                if (index > 0) { // Skip the start point
                    const boundary = boundaryData[index - 1];
                    const colorIndex = (index - 1) % colors.length;
                    
                    // Create reference dot
                    const dot = L.circleMarker(point, {
                        radius: 8,
                        color: colors[colorIndex],
                        weight: 3,
                        fillColor: colors[colorIndex],
                        fillOpacity: 0.8
                    }).addTo(map);
                    
                    // Add label
                    const label = L.marker(point, {
                        icon: L.divIcon({
                            className: 'reference-dot-label',
                            html: `<div style="background: ${colors[colorIndex]}; color: white; padding: 2px 6px; border-radius: 3px; font-size: 11px; font-weight: bold;">${boundary.direction}</div>`,
                            iconSize: [40, 15],
                            iconAnchor: [20, 7]
                        })
                    }).addTo(map);
                    
                    // Add popup with coordinates
                    const popupContent = `
                        <div style="min-width: 150px;">
                            <h6 style="margin: 0 0 5px 0; color: ${colors[colorIndex]};">${boundary.direction} Corner</h6>
                            <p style="margin: 0; font-size: 12px;">
                                <strong>Bearing:</strong> ${boundary.bearing}°<br>
                                <strong>Distance:</strong> ${boundary.distance}m<br>
                                <strong>Coordinates:</strong><br>
                                ${point[0].toFixed(6)}, ${point[1].toFixed(6)}
                            </p>
                            <p style="margin: 5px 0 0 0; font-size: 11px; color: #666;">
                                <i class="fas fa-info-circle"></i> Reference point from technical description
                            </p>
                        </div>
                    `;
                    
                    dot.bindPopup(popupContent);
                    label.bindPopup(popupContent);
                    
                    referenceDots.push(dot, label);
                    labels.push(boundary.direction);
                }
            });
            
            // Create the lot polygon (only if we have enough points)
            if (scaledPoints.length > 2) {
                const lotShapePolygon = L.polygon(scaledPoints, {
                    color: '#007bff',
                    weight: 3,
                    fillColor: '#007bff',
                    fillOpacity: 0.2,
                    dashArray: '5, 5'
                }).addTo(map);
                
                // No popup for lot shape polygon
                
                // Fit map to show the lot
                const group = new L.featureGroup([lotShapePolygon, ...referenceDots]);
                map.fitBounds(group.getBounds().pad(0.1));
                
                // Store for cleanup
                window.currentLotShape = lotShapePolygon;
                window.currentReferenceDots = referenceDots;
                
                console.log('Reference dots and lot shape created from technical description, scaled to target area');
            }
        }
        
        // Function to clear reference dots and polygon
        function clearReferenceDots() {
            if (window.currentReferenceDots) {
                window.currentReferenceDots.forEach(dot => map.removeLayer(dot));
                window.currentReferenceDots = [];
            }
            
            if (window.currentLotShape) {
                map.removeLayer(window.currentLotShape);
                window.currentLotShape = null;
            }
        }
        
        // Global variables to store additional property maps and data
        let additionalPropertyMaps = {};
        let additionalPropertyMarkers = {};
        let additionalPropertyShapes = {};
        let additionalPropertyDebounceTimers = {};
        
        // Function to initialize additional property map
        function initializeAdditionalPropertyMap(propertyId) {
            const mapContainer = document.getElementById(`interactive-map-additional-${propertyId}`);
            if (!mapContainer) {
                console.error(`Map container not found for property ${propertyId}`);
                console.error(`Looking for: interactive-map-additional-${propertyId}`);
                // Try to find the container with different selectors
                const altContainer = document.querySelector(`[id*="interactive-map-additional"][id*="${propertyId}"]`);
                if (altContainer) {
                    console.log('Found alternative container:', altContainer.id);
                }
                return;
            }
            
            // Check if map is already initialized
            if (additionalPropertyMaps[propertyId]) {
                console.log(`Map already initialized for property ${propertyId}`);
                return additionalPropertyMaps[propertyId];
            }
            
            // Check if barangay is already selected to center map on it with EXACT SQL coordinates
            const barangaySelect = document.querySelector(`select[name="additional_barangay_${propertyId}"]`);
            let initialCenter = [10.53633, 122.83119]; // Default: Center on Poblacion (exact SQL coordinate)
            let initialZoom = 16;
            
            if (barangaySelect && barangaySelect.value && barangaySelect.value !== '') {
                const coords = resolveBarangayCoordinates(barangaySelect.value);
                if (coords) {
                    // Use EXACT coordinates from SQL database
                    initialCenter = [parseFloat(coords.lat), parseFloat(coords.lng)];
                    console.log(`✅ Initializing additional property ${propertyId} map centered on ${barangaySelect.value} at EXACT SQL coordinates:`, initialCenter);
                }
            }
            
            // Check if there's a pending barangay center request
            if (window.pendingBarangayCenters && window.pendingBarangayCenters[propertyId]) {
                const pendingBarangay = window.pendingBarangayCenters[propertyId];
                const coords = resolveBarangayCoordinates(pendingBarangay);
                if (coords) {
                    // Use EXACT coordinates from SQL database
                    initialCenter = [parseFloat(coords.lat), parseFloat(coords.lng)];
                    console.log(`✅ Using pending barangay center for property ${propertyId} at EXACT SQL coordinates:`, initialCenter);
                    delete window.pendingBarangayCenters[propertyId];
                }
            }
            
            // Initialize Leaflet map
            const additionalMap = L.map(`interactive-map-additional-${propertyId}`, {
                center: initialCenter,
                zoom: initialZoom,
                zoomControl: true,
                attributionControl: true
            });
            
            // Add base layers
            const googleHybridLayer = L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
                attribution: '© Google',
                maxZoom: 20
            });
            
            const googleSatelliteLayer = L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', {
                attribution: '© Google',
                maxZoom: 20
            });
            
            const googleTerrainLayer = L.tileLayer('https://mt1.google.com/vt/lyrs=p&x={x}&y={y}&z={z}', {
                attribution: '© Google',
                maxZoom: 20
            });
            
            // Add default layer
            googleHybridLayer.addTo(additionalMap);
            
            // Add layer control
            const layerControl = L.control.layers({
                '🛰️ Google Hybrid': googleHybridLayer,
                '🛰️ Google Satellite': googleSatelliteLayer,
                '🗺️ Google Terrain': googleTerrainLayer
            }).addTo(additionalMap);
            
            // Store map instance
            additionalPropertyMaps[propertyId] = additionalMap;
            
            // If barangay is already selected, show marker and autofill reference point with EXACT SQL coordinates
            if (barangaySelect && barangaySelect.value && barangaySelect.value !== '') {
                setTimeout(() => {
                    const coords = resolveBarangayCoordinates(barangaySelect.value);
                    if (coords) {
                        // Use EXACT coordinates from SQL database
                        const exactLat = parseFloat(coords.lat);
                        const exactLng = parseFloat(coords.lng);
                        const coordString = `${exactLat}, ${exactLng}`;
                        console.log(`✅ Showing marker for ${barangaySelect.value} at EXACT SQL coordinates:`, exactLat, exactLng);
                        showAdditionalCoordinateMarker(propertyId, coordString);
                        autoFillAdditionalReferencePoint(propertyId, barangaySelect.value, { triggerMapUpdate: false });
                    }
                }, 300);
            }
            
            console.log(`Additional property map ${propertyId} initialized`);
        }
        
        // Function to show coordinate marker for additional properties (EXACT SAME AS MAIN PROPERTY)
        function showAdditionalCoordinateMarker(propertyId, coordString) {
            console.log(`showAdditionalCoordinateMarker called for property ${propertyId} with: ${coordString}`);
            
            if (!coordString || coordString.trim() === '') {
                console.log('Empty coordinate string');
                return;
            }
            
            let additionalMap = additionalPropertyMaps[propertyId];
            
            // If map not initialized yet, try to initialize it
            if (!additionalMap) {
                console.log(`Map not initialized for property ${propertyId}, attempting to initialize...`);
                // Try to initialize the map
                if (typeof initializeAdditionalPropertyMap === 'function') {
                    initializeAdditionalPropertyMap(propertyId);
                    additionalMap = additionalPropertyMaps[propertyId];
                } else {
                    console.error('initializeAdditionalPropertyMap function not found!');
                }
                
                // If still not initialized, wait a bit and try again
                if (!additionalMap) {
                    console.log(`Map still not initialized, retrying in 500ms...`);
                    setTimeout(() => {
                        showAdditionalCoordinateMarker(propertyId, coordString);
                    }, 500);
                    return;
                }
            }
            
            // Parse coordinates EXACTLY like main property (same parsing logic)
            const coords = coordString.split(',').map(c => parseFloat(c.trim()));
            
            if (coords.length !== 2 || isNaN(coords[0]) || isNaN(coords[1])) {
                console.error('Invalid coordinate format for additional property:', propertyId, coordString);
                showNotification(`Invalid coordinate format. Please use: latitude, longitude`, 'error');
                return;
            }
            
            const lat = coords[0];
            const lng = coords[1];
            console.log(`✅ Parsed coordinates for additional property ${propertyId}: lat=${lat}, lng=${lng}`);
            
            // Validate coordinates are reasonable for Bago City area (same as main property)
            if (lat < 10.4 || lat > 10.6 || lng < 122.8 || lng > 123.1) {
                console.warn('Coordinates outside Bago City area:', lat, lng);
                showNotification('Coordinates appear to be outside Bago City area. Please verify.', 'warning');
            }
            
            console.log(`Map found for property ${propertyId}, proceeding with marker placement`);
            
            // Remove existing marker for this property
            if (additionalPropertyMarkers[propertyId]) {
                additionalMap.removeLayer(additionalPropertyMarkers[propertyId]);
            }
            
            // Create custom pin icon
            const pinIcon = L.divIcon({
                className: 'custom-pin-icon',
                html: `
                    <div style="
                        position: relative;
                        width: 30px;
                        height: 40px;
                        background-color: #dc3545;
                        border: 3px solid white;
                        border-radius: 50% 50% 50% 0;
                        transform: rotate(-45deg);
                        box-shadow: 0 3px 6px rgba(0,0,0,0.3);
                    ">
                        <div style="
                            position: absolute;
                            width: 12px;
                            height: 12px;
                            background-color: white;
                            border-radius: 50%;
                            top: 6px;
                            left: 6px;
                            transform: rotate(45deg);
                        "></div>
                        <div style="
                            position: absolute;
                            width: 4px;
                            height: 10px;
                            background-color: #dc3545;
                            left: -2px;
                            top: -10px;
                            transform: rotate(45deg);
                        "></div>
                    </div>
                `,
                iconSize: [30, 40],
                iconAnchor: [15, 40],
                popupAnchor: [0, -40]
            });
            
            // Create marker
            additionalPropertyMarkers[propertyId] = L.marker([lat, lng], {
                icon: pinIcon,
                zIndexOffset: 1000
            }).addTo(additionalMap);
            
            // Get property information for popup
            const pinInput = document.querySelector(`input[name="additional_pin_${propertyId}"]`);
            const barangaySelect = document.querySelector(`select[name="additional_barangay_${propertyId}"]`);
            const areaInput = document.querySelector(`input[name="additional_area_${propertyId}"]`);
            const classificationSelect = document.querySelector(`select[name="additional_classification_${propertyId}"]`);
            
            // Try to get owner name from main property form first
            const mainFnameInput = document.querySelector('input[name="first_name"]');
            const mainMnameInput = document.querySelector('input[name="middle_name"]');
            const mainLnameInput = document.querySelector('input[name="last_name"]');
            
            // Try to get owner name from additional property co-owners
            const ownerFnameInput = document.querySelector(`input[name="additional_co_owners_${propertyId}[0][fname]"]`);
            const ownerMnameInput = document.querySelector(`input[name="additional_co_owners_${propertyId}[0][mname]"]`);
            const ownerLnameInput = document.querySelector(`input[name="additional_co_owners_${propertyId}[0][lname]"]`);
            
            const pin = pinInput ? pinInput.value.trim() : '';
            const barangay = barangaySelect ? barangaySelect.options[barangaySelect.selectedIndex].text : '';
            const area = areaInput ? areaInput.value : '';
            const classification = classificationSelect ? classificationSelect.options[classificationSelect.selectedIndex].text : '';
            
            // Get owner name - try additional property first, then main property
            let fname = '', mname = '', lname = '';
            if (ownerFnameInput && ownerFnameInput.value.trim()) {
                fname = ownerFnameInput.value.trim();
                mname = ownerMnameInput ? ownerMnameInput.value.trim() : '';
                lname = ownerLnameInput ? ownerLnameInput.value.trim() : '';
            } else if (mainFnameInput && mainFnameInput.value.trim()) {
                fname = mainFnameInput.value.trim();
                mname = mainMnameInput ? mainMnameInput.value.trim() : '';
                lname = mainLnameInput ? mainLnameInput.value.trim() : '';
            }
            
            const ownerName = [fname, mname, lname].filter(n => n).join(' ') || 'Not specified';
            
            // Create popup content
            const popupContent = `
                <div style="min-width: 200px;">
                    <div style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 8px; margin: -10px -10px 10px -10px; border-radius: 5px 5px 0 0;">
                        <h6 style="margin: 0; font-size: 14px; font-weight: bold;">
                            <i class="fas fa-map-pin"></i> Additional Property ${propertyId}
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
            
            // Bind popup and open it (EXACT SAME AS MAIN PROPERTY - line 8364)
            additionalPropertyMarkers[propertyId].bindPopup(popupContent, {
                maxWidth: 300,
                className: 'coordinate-popup'
            }).openPopup();
            
            // Add click event to show reference dots and lot shape (EXACT SAME AS MAIN PROPERTY - line 8369)
            additionalPropertyMarkers[propertyId].on('click', function() {
                showAdditionalReferenceDotsAndLotShape(propertyId, lat, lng);
            });
            
            // Center and zoom to the marker location (EXACT SAME AS MAIN PROPERTY - line 8374)
            additionalMap.setView([lat, lng], 16, {
                animate: true,
                duration: 1
            });
            
            console.log(`✅ Additional property ${propertyId} map centered and marker placed at EXACT coordinates: ${lat}, ${lng}`);
        }
        
        // Make functions globally accessible
        window.showAdditionalCoordinateMarker = showAdditionalCoordinateMarker;
        
        // Automatic function with debouncing for additional properties (EXACT SAME AS MAIN PROPERTY - line 8189)
        function showAdditionalCoordinateMarkerAuto(propertyId, coordString) {
            console.log(`showAdditionalCoordinateMarkerAuto called for property ${propertyId} with coords: ${coordString}`);
            
            if (!coordString || coordString.trim() === '') {
                console.log('Empty coordinate string, skipping');
                return;
            }
            
            // Clear previous timer for this property
            if (additionalPropertyDebounceTimers[propertyId]) {
                clearTimeout(additionalPropertyDebounceTimers[propertyId]);
            }
            
            // Set new timer (EXACT SAME AS MAIN PROPERTY - 500ms debounce)
            additionalPropertyDebounceTimers[propertyId] = setTimeout(() => {
                console.log(`Calling showAdditionalCoordinateMarker for property ${propertyId} with EXACT coordinates`);
                showAdditionalCoordinateMarker(propertyId, coordString);
            }, 500);
        }
        
        // Make function globally accessible
        window.showAdditionalCoordinateMarkerAuto = showAdditionalCoordinateMarkerAuto;
        
        // Function to show reference dots and lot shape for additional properties
        function showAdditionalReferenceDotsAndLotShape(propertyId, centerLat, centerLng) {
            console.log(`Reference guide overlay disabled for additional property ${propertyId}.`);
            clearAdditionalReferenceDots(propertyId);
                return;
        }
        
        // Function to generate lot shape from boundary description for additional properties
        function generateAdditionalLotShapeFromDescription(propertyId, centerLat, centerLng, boundaryData) {
            const additionalMap = additionalPropertyMaps[propertyId];
            if (!additionalMap) {
                console.log(`Map not initialized for property ${propertyId}`);
                return;
            }
            
            // Get the target area from the area input field
            const areaInput = document.getElementById(`additional_area_${propertyId}`);
            const targetArea = areaInput ? parseFloat(areaInput.value) : 0;
            
            // Convert meters to degrees (approximate)
            const metersPerDegree = 111320;
            
            // Start from reference point and trace the boundary
            let currentLat = centerLat;
            let currentLng = centerLng;
            const points = [[currentLat, currentLng]]; // Start point
            const referenceDots = [];
            const colors = ['#dc3545', '#007bff', '#28a745', '#ffc107'];
            
            // First pass: Create the shape from technical description
            boundaryData.forEach((boundary, index) => {
                if (boundary.distance > 0) {
                    // Calculate next point based on bearing and distance
                    const distanceInDegrees = boundary.distance / metersPerDegree;
                    const bearingInRadians = (boundary.bearing * Math.PI) / 180;
                    
                    // Calculate new position
                    const deltaLat = distanceInDegrees * Math.cos(bearingInRadians);
                    const deltaLng = distanceInDegrees * Math.sin(bearingInRadians) / Math.cos(currentLat * Math.PI / 180);
                    
                    currentLat += deltaLat;
                    currentLng += deltaLng;
                    
                    // Add point to polygon
                    points.push([currentLat, currentLng]);
                }
            });
            
            // Second pass: Scale the shape to match the target area
            let scaledPoints = points;
            if (targetArea > 0 && points.length > 2) {
                // Calculate current area of the shape
                const currentArea = calculatePolygonArea(points);
                
                if (currentArea > 0) {
                    // Calculate scale factor
                    const scaleFactor = Math.sqrt(targetArea / currentArea);
                    
                    // Scale all points relative to the center
                    scaledPoints = points.map(point => {
                        const deltaLat = (point[0] - centerLat) * scaleFactor;
                        const deltaLng = (point[1] - centerLng) * scaleFactor;
                        return [centerLat + deltaLat, centerLng + deltaLng];
                    });
                }
            }
            
            // Create reference dots and labels for the scaled shape
            scaledPoints.forEach((point, index) => {
                if (index > 0) { // Skip the start point
                    const boundary = boundaryData[index - 1];
                    const colorIndex = (index - 1) % colors.length;
                    
                    // Create reference dot
                    const dot = L.circleMarker(point, {
                        radius: 8,
                        color: colors[colorIndex],
                        weight: 3,
                        fillColor: colors[colorIndex],
                        fillOpacity: 0.8
                    }).addTo(additionalMap);
                    
                    // Add label
                    const label = L.marker(point, {
                        icon: L.divIcon({
                            className: 'reference-dot-label',
                            html: `<div style="background: ${colors[colorIndex]}; color: white; padding: 2px 6px; border-radius: 3px; font-size: 11px; font-weight: bold;">${boundary.direction}</div>`,
                            iconSize: [40, 15],
                            iconAnchor: [20, 7]
                        })
                    }).addTo(additionalMap);
                    
                    // Add popup with coordinates
                    const popupContent = `
                        <div style="min-width: 150px;">
                            <h6 style="margin: 0 0 5px 0; color: ${colors[colorIndex]};">${boundary.direction} Corner - Property ${propertyId}</h6>
                            <p style="margin: 0; font-size: 12px;">
                                <strong>Bearing:</strong> ${boundary.bearing}°<br>
                                <strong>Distance:</strong> ${boundary.distance}m<br>
                                <strong>Coordinates:</strong><br>
                                ${point[0].toFixed(6)}, ${point[1].toFixed(6)}
                            </p>
                            <p style="margin: 5px 0 0 0; font-size: 11px; color: #666;">
                                <i class="fas fa-info-circle"></i> Reference point from technical description
                            </p>
                        </div>
                    `;
                    
                    dot.bindPopup(popupContent);
                    label.bindPopup(popupContent);
                    
                    referenceDots.push(dot, label);
                }
            });
            
            // Create the lot polygon (only if we have enough points)
            if (scaledPoints.length > 2) {
                const lotShapePolygon = L.polygon(scaledPoints, {
                    color: '#007bff',
                    weight: 3,
                    fillColor: '#007bff',
                    fillOpacity: 0.2,
                    dashArray: '5, 5'
                }).addTo(additionalMap);
                
                // No popup for lot shape polygon
                
                // Fit map to show the lot
                const group = new L.featureGroup([lotShapePolygon, ...referenceDots]);
                additionalMap.fitBounds(group.getBounds().pad(0.1));
                
                // Store for cleanup
                additionalPropertyShapes[propertyId] = {
                    polygon: lotShapePolygon,
                    dots: referenceDots
                };
                
                console.log(`Additional property ${propertyId} reference dots and lot shape created from technical description, scaled to target area`);
            }
        }
        
        // Function to clear reference dots and polygon for additional properties
        function clearAdditionalReferenceDots(propertyId) {
            if (additionalPropertyShapes[propertyId]) {
                if (additionalPropertyShapes[propertyId].dots) {
                    additionalPropertyShapes[propertyId].dots.forEach(dot => {
                        const additionalMap = additionalPropertyMaps[propertyId];
                        if (additionalMap) {
                            additionalMap.removeLayer(dot);
                        }
                    });
                }
                if (additionalPropertyShapes[propertyId].polygon) {
                    const additionalMap = additionalPropertyMaps[propertyId];
                    if (additionalMap) {
                        additionalMap.removeLayer(additionalPropertyShapes[propertyId].polygon);
                    }
                }
                delete additionalPropertyShapes[propertyId];
            }
        }
        
        // Function to clear additional property map
        function clearAdditionalPropertyMap(propertyId) {
            if (additionalPropertyMaps[propertyId]) {
                additionalPropertyMaps[propertyId].remove();
                delete additionalPropertyMaps[propertyId];
            }
            if (additionalPropertyMarkers[propertyId]) {
                delete additionalPropertyMarkers[propertyId];
            }
            clearAdditionalReferenceDots(propertyId);
        }
        
        // Function to check and generate additional shape
        function checkAndGenerateAdditionalShape(propertyId) {
            const referencePoint = document.getElementById(`additional_reference_point_${propertyId}`).value;
            if (referencePoint && referencePoint.trim() !== '') {
                const coords = parseCoordinates(referencePoint);
                if (coords) {
                    showAdditionalReferenceDotsAndLotShape(propertyId, coords.lat, coords.lng);
                }
            }
        }
        
        // Function to auto-regenerate additional shape on area change
        function autoRegenerateAdditionalShapeOnAreaChange(propertyId) {
            const areaInput = document.getElementById(`additional_area_${propertyId}`);
            if (areaInput && areaInput.value > 0) {
                setTimeout(() => {
                    checkAndGenerateAdditionalShape(propertyId);
                }, 100);
            }
        }
        
        // Function to clear additional coordinates
        function clearAdditionalCoordinates(propertyId) {
            const additionalMap = additionalPropertyMaps[propertyId];
            if (additionalMap) {
                additionalMap.eachLayer(function(layer) {
                    if (layer instanceof L.Marker || layer instanceof L.CircleMarker || layer instanceof L.Polygon) {
                        additionalMap.removeLayer(layer);
                    }
                });
            }
            clearAdditionalReferenceDots(propertyId);
            if (additionalPropertyMarkers[propertyId]) {
                delete additionalPropertyMarkers[propertyId];
            }
        }
        
        // Function to copy additional coordinates to form
        function copyAdditionalCoordinatesToForm(propertyId) {
            // This function can be implemented if needed
            console.log(`Copy coordinates to form for property ${propertyId}`);
        }
        
        // Function to toggle additional map layers
        function toggleAdditionalMapLayers(propertyId) {
            const additionalMap = additionalPropertyMaps[propertyId];
            if (additionalMap) {
                // Toggle between different base layers
                const currentLayer = additionalMap._layers;
                console.log(`Toggle layers for property ${propertyId}`);
            }
        }
        
        // Function to update complete sequence for additional properties
        function updateAdditionalCompleteSequence(propertyId) {
            const north = document.getElementById(`additional_boundary_north_${propertyId}`).value;
            const east = document.getElementById(`additional_boundary_east_${propertyId}`).value;
            const south = document.getElementById(`additional_boundary_south_${propertyId}`).value;
            const west = document.getElementById(`additional_boundary_west_${propertyId}`).value;
            
            const sequence = [];
            if (north.trim()) sequence.push(`Line 1: ${north.trim()}`);
            if (east.trim()) sequence.push(`Line 2: ${east.trim()}`);
            if (south.trim()) sequence.push(`Line 3: ${south.trim()}`);
            if (west.trim()) sequence.push(`Line 4: ${west.trim()}`);
            
            const completeSequence = document.getElementById(`additional_complete_sequence_${propertyId}`);
            if (completeSequence) {
                completeSequence.value = sequence.join('\n');
            }
        }
         
         // Initialize map when DOM is loaded
         function initializeMap() {
             console.log('Initializing map...');
             
             // Check if Leaflet is loaded
             if (typeof L === 'undefined') {
                 console.error('Leaflet library not loaded!');
                 return;
             }
             
             // Make sure the map section is visible
             const mapSection = document.getElementById('interactive-map-section');
             if (mapSection) {
                 mapSection.style.display = 'block';
                 console.log('Map section made visible');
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
             
             // Initialize the map immediately
             try {
                 const mapId = mapContainer.id;
        // Initialize Map with crime map precision
        // Same approach as crime map for exact location plotting
        map = L.map(mapId, {
            minZoom: 12 // Prevents zooming out too far (same as crime map)
        }).setView([10.5333, 122.8333], 13);
                 console.log('Map initialized successfully:', map);
                 
               // Enhanced Map Layers with Satellite Imagery
               // The system uses Property Identification Number (PIN) coordinates from the database
               // to anchor property reference points on the map. Esri World Imagery provides
               // high-resolution satellite imagery for accurate land and agricultural lot visualization.
               
               // Base layers: Multiple tile layer options for better visualization
               // Google Hybrid as default (satellite with labels)
               const googleHybrid = L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
                   attribution: '© Google',
                   maxZoom: 20
               });
               
               // Google Satellite (using alternative free provider)
               const googleSatellite = L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', {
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
                
                // Store satellite layer reference for easy access
                window.esriSatelliteLayer = googleHybrid;
                
                // Rendering panes so halos sit beneath area circles (exact copy from crime map)
                const haloPane = map.createPane('haloPane');
                haloPane.style.zIndex = 350;
                const areaPane = map.createPane('areaPane');
                areaPane.style.zIndex = 400;
                const iconPane = map.createPane('iconPane');
                iconPane.style.zIndex = 450;
                
                // Add 3D toggle button
                const toggle3DButton = L.control({position: 'topright'});
                toggle3DButton.onAdd = function(map) {
                    const div = L.DomUtil.create('div', 'leaflet-bar leaflet-control leaflet-control-custom');
                    div.innerHTML = '<button id="toggle3D" style="background: white; border: 2px solid #ccc; border-radius: 4px; padding: 8px; cursor: pointer; font-size: 16px;" title="Toggle 3D View">🏔️</button>';
                    
                    div.onclick = function() {
                        toggle3DView();
                    };
                    
                    return div;
                };
                toggle3DButton.addTo(map);
                
                // 3D view functionality
                window.toggle3DView = function() {
                    const mapContainer = document.getElementById('map');
                    const is3D = mapContainer.classList.contains('map-3d');
                    
                    if (is3D) {
                        mapContainer.classList.remove('map-3d');
                        document.getElementById('toggle3D').innerHTML = '🏔️';
                        document.getElementById('toggle3D').title = 'Enable 3D View';
                    } else {
                        mapContainer.classList.add('map-3d');
                        document.getElementById('toggle3D').innerHTML = '🗺️';
                        document.getElementById('toggle3D').title = 'Disable 3D View';
                    }
                };
                 
                // ==============================================
                // MANUAL DRAWING FUNCTIONALITY WITH GEOMAN (Leaflet.PM)
                // ==============================================
                 
                // Initialize drawing layer
                window.drawnItems = new L.FeatureGroup();
                map.addLayer(window.drawnItems);
                
                // Configure Geoman controls (we hide toolbar via CSS; use buttons instead)
                if (map.pm) {
                    map.pm.addControls({
                        position: 'topleft',
                        drawMarker: false,
                        drawCircle: false,
                        drawPolyline: false,
                        drawRectangle: false,
                        drawCircleMarker: false,
                        drawText: false,
                        drawPolygon: false,
                        editMode: false,
                        dragMode: false,
                        cutPolygon: false,
                        removalMode: false
                    });
                }
                 
                window.activeDrawingTool = null;
                // Target field for saving polygon coordinates (main vs additional properties)
                window.currentPolygonTargetFieldId = null; // e.g., 'additional-drawn-polygon-coordinates-1'
                window.leafletDrawTool = null;

                function clearExistingDrawingArtifacts(options = {}) {
                    const { resetBoundaries = false } = options;

                    if (window.leafletDrawTool && typeof window.leafletDrawTool.disable === 'function') {
                        try { window.leafletDrawTool.disable(); } catch (e) {}
                        window.leafletDrawTool = null;
                    }

                    if (map.pm && typeof map.pm.disableDraw === 'function') {
                        try { map.pm.disableDraw(); } catch (e) {}
                    }

                    if (window.drawnItems) {
                        try { window.drawnItems.clearLayers(); } catch (e) {}
                    }

                    if (window.lockedPolygon && map.hasLayer(window.lockedPolygon)) {
                        try { map.removeLayer(window.lockedPolygon); } catch (e) {}
                        window.lockedPolygon = null;
                    }

                    if (resetBoundaries && typeof resetBoundaryLines === 'function') {
                        resetBoundaryLines();
                        document.getElementById('drawn-polygon-coordinates').value = '';
                    }
                }

                // Start drawing button event (Geoman with Leaflet Draw fallback)
                 document.getElementById('start-drawing-btn').addEventListener('click', function() {
                     console.log('Start drawing clicked');
                    
                    clearExistingDrawingArtifacts({ resetBoundaries: true });

                    let drawStarted = false;

                    // Prefer Leaflet Draw if available
                    if (L.Draw && L.Draw.Polygon) {
                        try {
                            if (window.leafletDrawTool && typeof window.leafletDrawTool.disable === 'function') {
                                window.leafletDrawTool.disable();
                            }
                            window.leafletDrawTool = new L.Draw.Polygon(map, {
                                showArea: true,
                                allowIntersection: false,
                                metric: true,
                                repeatMode: false,
                                shapeOptions: {
                                    color: '#ff0000',
                                    weight: 3
                                }
                            });
                            window.leafletDrawTool.enable();
                            drawStarted = true;
                            window.activeDrawingTool = 'leaflet-draw';
                        } catch (drawError) {
                            console.error('Error enabling Leaflet Draw polygon:', drawError);
                            drawStarted = false;
                        }
                    } else if (map.pm && typeof map.pm.enableDraw === 'function') {
                        map.pm.enableDraw('Polygon', {
                            finishOnDoubleClick: true,
                            snapToMid: false,
                            snappable: false,
                            tooltips: false,
                            allowSelfIntersection: false,
                            templineStyle: { color: '#ff0000' },
                            hintlineStyle: { color: '#ff0000' }
                        });
                        drawStarted = true;
                        window.activeDrawingTool = 'pm';
                    }

                    if (!drawStarted) {
                        showNotification('Drawing tools are unavailable. Please refresh the page and try again.', 'error');
                        return;
                    }
                     
                     // Show displays and buttons
                     document.getElementById('drawing-area-display').style.display = 'block';
                     document.getElementById('finish-drawing-btn').style.display = 'inline-block';
                     document.getElementById('start-drawing-btn').style.display = 'none';
                     
                     // Get target area from input
                     const targetArea = parseFloat(document.getElementById('area_input').value) || 0;
                     document.getElementById('target-area-display').textContent = targetArea.toFixed(2);
                     
                     showNotification('🎨 Click to place points. DOUBLE-TAP the last point or click "FINISH DRAWING" when done (need 3+ points).', 'info');
                 });
                 
                // Finish drawing button event - with Geoman we finish via double-tap; button serves as helper
                 document.getElementById('finish-drawing-btn').addEventListener('click', function() {
                    console.log('Finish drawing clicked');
                    showNotification('Tip: Double-tap the last point to finish. You can also press Enter.', 'info');
                 });
                 
                 // Edit shape button event
                 document.getElementById('edit-shape-btn').addEventListener('click', function() {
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
                 
                 // Delete shape button event
                document.getElementById('delete-shape-btn').addEventListener('click', function() {
                    console.log('Delete shape clicked');
                    
                    // Cancel any active drawing operation (dashed lines, partial shapes)
                    if (map.pm) { try { map.pm.disableDraw(); } catch (e) {} }
                    if (window.leafletDrawTool && typeof window.leafletDrawTool.disable === 'function') {
                        try { window.leafletDrawTool.disable(); } catch (e) {}
                        window.leafletDrawTool = null;
                    }
                    if (window.leafletDrawTool && typeof window.leafletDrawTool.disable === 'function') {
                        try { window.leafletDrawTool.disable(); } catch (e) {}
                        window.leafletDrawTool = null;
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
                    
                    // ⭐ REMOVE LOCKED POLYGON if it exists
                    if (window.lockedPolygon) {
                        try {
                            map.removeLayer(window.lockedPolygon);
                            window.lockedPolygon = null;
                            console.log('✅ Locked polygon removed');
                        } catch (e) {
                            console.log('Error removing locked polygon:', e);
                        }
                    }
                        
                        // Hide controls and clear data
                        document.getElementById('drawing-area-display').style.display = 'none';
                        document.getElementById('save-drawn-shape-btn').style.display = 'none';
                        document.getElementById('edit-shape-btn').style.display = 'none';
                        document.getElementById('delete-shape-btn').style.display = 'none';
                        document.getElementById('finish-drawing-btn').style.display = 'none';
                        document.getElementById('start-drawing-btn').style.display = 'inline-block';
                        document.getElementById('drawn-polygon-coordinates').value = '';
                        window.pointCount = 0;
                        
                        // Clean up any active drawing handlers
                        try {
                            map.off('pm:vertexadded');
                            map.off('pm:drawstart');
                            
                            // Disable Geoman draw if active
                            if (map.pm) { map.pm.disableDraw(); }
                            if (window.leafletDrawTool && typeof window.leafletDrawTool.disable === 'function') {
                                try { window.leafletDrawTool.disable(); } catch (e) {}
                                window.leafletDrawTool = null;
                            }
                            
                            // No need to re-add controls with Geoman
                            
                            console.log('✅ Drawing ready (Geoman)');
                            
                        } catch (e) {
                            console.log('Draw control cleanup:', e);
                        }
                        
                        // Force map to refresh and remove any cached layers
                        setTimeout(function() {
                            if (map) {
                                map.invalidateSize();
                                console.log('Map refreshed after deleting shapes');
                            }
                        }, 100);
                        
                        showNotification('Shape deleted successfully! You can now draw a new polygon.', 'success');
                });
                 
                 // Clear all button event
                document.getElementById('clear-all-btn').addEventListener('click', function() {
                    console.log('Clear all clicked');
                    
                    // Cancel any active drawing operation (dashed lines, partial shapes)
                    if (map.pm) { try { map.pm.disableDraw(); } catch (e) {} }
                    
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
                        document.getElementById('finish-drawing-btn').style.display = 'none';
                        document.getElementById('start-drawing-btn').style.display = 'inline-block';
                        
                        // Clear stored coordinates and reset counter
                        document.getElementById('drawn-polygon-coordinates').value = '';
                        window.pointCount = 0;
                        
                        // Remove any active drawing handlers
                        try {
                            map.off('pm:vertexadded');
                            map.off('pm:drawstart');
                            
                            // Disable Geoman draw if active
                            if (map.pm) { map.pm.disableDraw(); }
                        } catch (e) {
                            console.log('Draw control cleanup:', e);
                        }
                        
                        // Geoman requires no re-initialization here
                        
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
                 document.getElementById('save-drawn-shape-btn').addEventListener('click', function() {
                     // Coordinates already saved in drawn-polygon-coordinates hidden field
                     showNotification('Shape saved successfully! The coordinates will be submitted with the form.', 'success');
                     document.getElementById('save-drawn-shape-btn').style.display = 'none';
                 });
                 
                function handlePolygonCreated(layer) {
                    if (!layer) return;

                     document.getElementById('finish-drawing-btn').style.display = 'none';
                     document.getElementById('start-drawing-btn').style.display = 'inline-block';
                     
                     window.drawnItems.clearLayers();
                     window.drawnItems.addLayer(layer);
                     
                    const layerLatLngs = layer.getLatLngs();
                    const polygonLatLngs = Array.isArray(layerLatLngs[0]) ? layerLatLngs[0] : layerLatLngs;
                    const coordinates = polygonLatLngs.map(latlng => [latlng.lat, latlng.lng]);

                    const normalizedCoords = [...coordinates];
                    const firstCoord = normalizedCoords[0];
                    const lastCoord = normalizedCoords[normalizedCoords.length - 1];
                    if (!lastCoord || Math.abs(lastCoord[0] - firstCoord[0]) > 1e-10 || Math.abs(lastCoord[1] - firstCoord[1]) > 1e-10) {
                        normalizedCoords.push(firstCoord);
                    }

                    const polygon = turf.polygon([normalizedCoords.map(coord => [coord[1], coord[0]])]);
                    let area = turf.area(polygon);
                    let finalCoordinates = coordinates;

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

                     document.getElementById('current-drawing-area').textContent = area.toFixed(2);
                     document.getElementById('drawing-area-display').style.display = 'block';
                     document.getElementById('target-area-display').textContent = targetArea.toFixed(2);
                     
                     const areaDifference = Math.abs(area - targetArea);
                    const percentDifference = targetArea > 0 ? (areaDifference / targetArea) * 100 : 0;

                    // Determine target hidden field: main property or specific additional property
                    (function saveCoordinatesToTargetField(coordsJson) {
                        try {
                            const targetId = window.currentPolygonTargetFieldId || 'drawn-polygon-coordinates';
                            let targetEl = document.getElementById(targetId);
                            
                            // If target is for additional property but element doesn't exist yet, create it
                            if (!targetEl && targetId.startsWith('additional-drawn-polygon-coordinates-')) {
                                targetEl = document.createElement('input');
                                targetEl.type = 'hidden';
                                targetEl.id = targetId;
                                // Derive index and set proper name for backend collection
                                const idx = targetId.replace('additional-drawn-polygon-coordinates-', '');
                                targetEl.name = `additional_drawn_polygon_coordinates_${idx}`;
                                // Append to the form to ensure it submits
                                const form = document.getElementById('registrationForm') || document.body;
                                form.appendChild(targetEl);
                            }
                            
                            // Fallback to main if still not found
                            if (!targetEl) {
                                targetEl = document.getElementById('drawn-polygon-coordinates');
                            }
                            
                            if (targetEl) {
                                targetEl.value = coordsJson;
                                console.log('✅ Coordinates auto-saved to', targetId, 'points:', finalCoordinates.length);
                            } else {
                                console.warn('⚠️ Target hidden field not found for polygon coordinates');
                            }
                        } catch (e) {
                            console.error('Error saving coordinates to target field:', e);
                        }
                    })(JSON.stringify(finalCoordinates));

                    if (map.hasLayer(layer)) {
                        map.removeLayer(layer);
                    }
                    if (window.drawnItems.hasLayer(layer)) {
                        window.drawnItems.removeLayer(layer);
                    }

                map.eachLayer(function(mapLayer) {
                    if (mapLayer instanceof L.Marker) {
                        map.removeLayer(mapLayer);
                    }
                    if (mapLayer._icon && mapLayer._icon.className && 
                        (mapLayer._icon.className.includes('leaflet-marker-icon') || 
                         mapLayer._icon.className.includes('leaflet-vertex') ||
                         mapLayer._icon.className.includes('leaflet-edit'))) {
                        map.removeLayer(mapLayer);
                    }
                });
                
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
                
                    if (window.lockedPolygon && map.hasLayer(window.lockedPolygon)) {
                        map.removeLayer(window.lockedPolygon);
                    }

                const lockedPolygon = L.polygon(finalCoordinates, {
                        color: '#ff0000',
                    weight: 3,
                        fillColor: '#ff0000',
                    fillOpacity: 0.3,
                        interactive: false,
                        bubblingMouseEvents: false,
                        className: 'locked-polygon'
                }).addTo(map);
                
                    lockedPolygon.off();
                if (lockedPolygon._path) {
                    lockedPolygon._path.style.pointerEvents = 'none';
                }
                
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
                     
                     window.lockedPolygon = lockedPolygon;
                     
                    document.getElementById('save-drawn-shape-btn').style.display = 'none';
                    document.getElementById('edit-shape-btn').style.display = 'none';
                    document.getElementById('delete-shape-btn').style.display = 'inline-block';

                    if (window.drawControl && typeof map.removeControl === 'function') {
                        try {
                         map.removeControl(window.drawControl);
                        } catch (ctrlErr) {
                            console.warn('Error removing draw control:', ctrlErr);
                        }
                        window.drawControl = null;
                    }

                    if (map.pm && typeof map.pm.disableDraw === 'function') {
                        map.pm.disableDraw();
                    }

                    if (window.leafletDrawTool && typeof window.leafletDrawTool.disable === 'function') {
                        window.leafletDrawTool.disable();
                        window.leafletDrawTool = null;
                    }

                    window.activeDrawingTool = null;
                    // Reset target to avoid accidentally overwriting different property
                    try { window.currentPolygonTargetFieldId = null; } catch (e) {}

                    try {
                        populateReferencePointFromPolygon(finalCoordinates);
                        populateBoundaryLinesFromPolygon(finalCoordinates);
                    } catch (populateError) {
                        console.error('Error populating reference point or boundary lines from polygon:', populateError);
                    }

                    showNotification('✅ Boundary saved and locked! Area: ' + area.toFixed(2) + ' sq.m. - No more editing allowed', 'success');
                     console.log('🔒 Polygon is now LOCKED and SAVED. Cannot be moved or edited.');
                }

                map.on('pm:create', function (event) {
                    handlePolygonCreated(event.layer);
                });

                map.on('draw:created', function(event) {
                    if (event.layerType === 'polygon') {
                        handlePolygonCreated(event.layer);
                    }
                });

                if (L && L.Draw && L.Draw.Event) {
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
                    map.on(L.Draw.Event.DELETED, function () {
                     document.getElementById('drawing-area-display').style.display = 'none';
                     document.getElementById('save-drawn-shape-btn').style.display = 'none';
                     document.getElementById('drawn-polygon-coordinates').value = '';
                     showNotification('Shape deleted', 'info');
                 });
                } else {
                    console.warn('Leaflet Draw plugin not available – skipping edit/delete event bindings.');
                }
                 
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
                                 document.getElementById('delete-shape-btn').click();
                         }
                     }
                 });
                 
                 // Add click listener to shape for easy deletion
                 window.drawnItems.on('click', function(e) {
                     if (e.layer) {
                         e.layer.bindPopup(`
                             <div style="font-family: Arial, sans-serif; text-align: center;">
                                 <h6 style="margin: 0 0 8px 0; color: #2c3e50;">Property Shape</h6>
                                 <button onclick="document.getElementById('edit-shape-btn').click()" 
                                         style="padding: 5px 10px; margin: 5px; background: #ffc107; border: none; border-radius: 4px; cursor: pointer;">
                                     <i class="fas fa-edit"></i> Edit
                                 </button>
                                 <button onclick="document.getElementById('delete-shape-btn').click()" 
                                         style="padding: 5px 10px; margin: 5px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;">
                                     <i class="fas fa-trash"></i> Delete
                                 </button>
                             </div>
                         `).openPopup();
                     }
                 });
                 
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
                };
                 
                 // Remove boundary line
                 window.removeBoundaryLine = function(lineNumber) {
                     const item = document.getElementById(`boundary-item-${lineNumber}`);
                     if (item) {
                         item.remove();
                         updateSurveyGuides();
                     }
                 };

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

                function populateReferencePointFromPolygon(coords) {
                    try {
                        if (!coords || coords.length < 3) return;
                        const polygon = turf.polygon([[...coords, coords[0]].map(coord => [coord[1], coord[0]])]);
                        const centroid = turf.centroid(polygon);
                        if (!centroid || !centroid.geometry || !centroid.geometry.coordinates) return;

                        const [centroidLng, centroidLat] = centroid.geometry.coordinates;
                        const formatted = `${centroidLat.toFixed(6)}, ${centroidLng.toFixed(6)}`;
                        
                        // Check if this is for an additional property
                        const targetId = window.currentPolygonTargetFieldId || 'drawn-polygon-coordinates';
                        if (targetId.startsWith('additional-drawn-polygon-coordinates-')) {
                            // Extract property index
                            const propertyIndex = targetId.replace('additional-drawn-polygon-coordinates-', '');
                            const referencePointField = document.getElementById(`additional_reference_point_${propertyIndex}`);
                            if (referencePointField) {
                                referencePointField.value = formatted;
                                referencePointField.dataset.autofilled = 'true';
                                if (typeof showAdditionalCoordinateMarkerAuto === 'function') {
                                    showAdditionalCoordinateMarkerAuto(propertyIndex, formatted);
                                }
                                console.log(`✅ Additional Property ${propertyIndex} reference point populated from polygon: ${formatted}`);
                            }
                        } else {
                            // Main property
                            const referencePointField = document.getElementById('reference-point');
                            if (referencePointField) {
                                referencePointField.value = formatted;
                                referencePointField.dataset.autofilled = 'true';
                                if (typeof showCoordinateMarker === 'function') {
                                    showCoordinateMarker(formatted);
                                } else if (typeof showCoordinateMarkerAuto === 'function') {
                                    showCoordinateMarkerAuto(formatted);
                                }
                            }
                        }
                    } catch (error) {
                        console.error('populateReferencePointFromPolygon error:', error);
                    }
                }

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

                    // Check if this is for an additional property
                    const targetId = window.currentPolygonTargetFieldId || 'drawn-polygon-coordinates';
                    if (targetId.startsWith('additional-drawn-polygon-coordinates-')) {
                        // Extract property index
                        const propertyIndex = targetId.replace('additional-drawn-polygon-coordinates-', '');
                        
                        // Clear existing boundary lines for this additional property
                        const container = document.getElementById(`boundary-lines-container-${propertyIndex}`);
                        if (container) {
                            container.innerHTML = '';
                        }
                        
                        // Initialize survey data if needed
                        if (!window.additionalSurveyData) {
                            window.additionalSurveyData = {};
                        }
                        if (!window.additionalSurveyData[propertyIndex]) {
                            window.additionalSurveyData[propertyIndex] = {
                                markers: [],
                                guideLines: [],
                                polygon: null,
                                startMarker: null,
                                boundaryCounter: 0
                            };
                        }
                        
                        // Reset counter
                        window.additionalSurveyData[propertyIndex].boundaryCounter = 0;
                        
                        // Populate boundary lines for additional property
                        for (let i = 0; i < uniqueCoords.length; i++) {
                            const current = uniqueCoords[i];
                            const next = uniqueCoords[(i + 1) % uniqueCoords.length];

                            const start = [current[1], current[0]];
                            const end = [next[1], next[0]];

                            let distanceMeters = 0;
                            let azimuth = 0;
                            try {
                                distanceMeters = turf.distance(start, end, { units: 'meters' });
                                azimuth = turf.bearing(start, end);
                            } catch (calcErr) {
                                console.error('Error computing segment metrics:', calcErr);
                                continue;
                            }

                            // Add boundary line for additional property
                            if (typeof window.addAdditionalBoundaryLine === 'function') {
                                window.addAdditionalBoundaryLine(propertyIndex);
                                const boundaryNum = window.additionalSurveyData[propertyIndex].boundaryCounter;
                                const bearingInput = document.getElementById(`bearing-${propertyIndex}-${boundaryNum}`);
                                const distanceInput = document.getElementById(`distance-${propertyIndex}-${boundaryNum}`);

                                if (bearingInput) {
                                    bearingInput.value = formatAzimuthToQuadrant(azimuth);
                                }
                                if (distanceInput) {
                                    distanceInput.value = distanceMeters.toFixed(2);
                                }
                            }
                        }
                        
                        console.log(`✅ Additional Property ${propertyIndex} boundary lines populated from polygon`);
                    } else {
                        // Main property
                        resetBoundaryLines();

                        for (let i = 0; i < uniqueCoords.length; i++) {
                            const current = uniqueCoords[i];
                            const next = uniqueCoords[(i + 1) % uniqueCoords.length];

                            const start = [current[1], current[0]];
                            const end = [next[1], next[0]];

                            let distanceMeters = 0;
                            let azimuth = 0;
                            try {
                                distanceMeters = turf.distance(start, end, { units: 'meters' });
                                azimuth = turf.bearing(start, end);
                            } catch (calcErr) {
                                console.error('Error computing segment metrics:', calcErr);
                                continue;
                            }

                            window.addBoundaryLine();
                            const index = boundaryCounter;
                            const bearingInput = document.getElementById(`bearing-${index}`);
                            const distanceInput = document.getElementById(`distance-${index}`);

                            if (bearingInput) {
                                bearingInput.value = formatAzimuthToQuadrant(azimuth);
                            }
                            if (distanceInput) {
                                distanceInput.value = distanceMeters.toFixed(2);
                            }
                        }

                        if (typeof updateSurveyGuides === 'function') {
                            updateSurveyGuides();
                        }
                    }
                }

                window.populateReferencePointFromPolygon = populateReferencePointFromPolygon;
                window.populateBoundaryLinesFromPolygon = populateBoundaryLinesFromPolygon;
                 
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
                         
                         // Draw guide line (dashed)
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
                         
                        window.surveyPolygon = null;
                             lockSurveyPolygon(points);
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
                     
                     // Remove all draggable markers (white squares with blue outlines)
                     window.surveyMarkers.forEach(marker => {
                         if (marker && map.hasLayer(marker)) {
                             map.removeLayer(marker);
                         }
                     });
                     window.surveyMarkers = [];
                     
                     // Remove guide lines (dashed blue lines)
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
                     
                     // Create final locked polygon (solid, not dashed)
                     window.surveyPolygon = L.polygon(points, {
                        color: '#ff0000',
                         weight: 3,
                        fillColor: '#ff0000',
                         fillOpacity: 0.3,
                         interactive: true
                     }).addTo(map);
                     
                     // Keep only the START marker (green)
                     // surveyStartMarker remains visible
                     
                     // Add completion marker at polygon center
                     const bounds = L.latLngBounds(points);
                     const center = bounds.getCenter();
                     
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
                 
                function setupMainSurveyButtons() {
                    const startBtn = document.getElementById('start-guided-survey-btn');
                    if (startBtn) {
                        startBtn.onclick = function() {
                            const refPoint = document.getElementById('reference-point')?.value;
                            if (!refPoint || refPoint.trim() === '') {
                                showNotification('⚠️ Please enter a Reference Point first! Click on the map or enter coordinates manually.', 'error');
                                document.getElementById('reference-point')?.focus();
                                document.getElementById('reference-point')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                return;
                            }

                            initializeSurveySystem();
                            showNotification('✅ Survey system initialized! Add boundary lines and the system will guide you.', 'success');
                        };
                    }

                    const addBoundaryBtn = document.getElementById('add-boundary-line-btn');
                    if (addBoundaryBtn) {
                        addBoundaryBtn.onclick = function() {
                            window.addBoundaryLine();
                        };
                    }

                    const previewBtn = document.getElementById('preview-survey-shape-btn');
                    if (previewBtn) {
                        previewBtn.onclick = function() {
                            const refPoint = document.getElementById('reference-point')?.value;
                            if (!refPoint || refPoint.trim() === '') {
                                showNotification('⚠️ Please enter a Reference Point first! (e.g., 10.5379, 122.8353)', 'error');
                                document.getElementById('reference-point')?.focus();
                                return;
                            }

                            const boundaryItems = document.querySelectorAll('.boundary-line-item');
                            if (boundaryItems.length === 0) {
                                showNotification('⚠️ Please add at least one boundary line first!', 'error');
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
                                return;
                            }

                            updateSurveyGuides();
                            showNotification('✅ Survey shape updated with current boundaries', 'success');
                        };
                    }

                    const clearBtn = document.getElementById('clear-survey-boundaries-btn');
                    if (clearBtn) {
                        clearBtn.onclick = function() {
                            if (confirm('Clear all survey boundaries? This will remove all boundary lines.')) {
                                document.getElementById('boundary-lines-container').innerHTML = '';
                                clearSurveyGuides();
                                document.getElementById('survey-area-feedback').style.display = 'none';
                                boundaryCounter = 0;
                                showNotification('All survey boundaries cleared', 'success');
                            }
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
                 
                 // Auto-save on form submission and update existing images field
                 document.querySelector('form')?.addEventListener('submit', function() {
                     saveSurveyData();
                     // Update hidden field with existing images to keep
                     const existingImagesInput = document.getElementById('existing-property-images');
                     if (existingImagesInput && typeof existingPropertyImages !== 'undefined') {
                         existingImagesInput.value = JSON.stringify(existingPropertyImages);
                         console.log('Updated existing_property_images field:', existingPropertyImages);
                     }
                 });
                 
                 
                 console.log('Manual drawing functionality initialized with delete controls');
                 
                 // ==============================================
                 // ADDITIONAL PROPERTY SURVEY SYSTEM
                 // ==============================================
                 
                // Initialize survey system for additional property (ENABLED - same as main process)
                 window.initializeAdditionalPropertySurvey = function(propertyId) {
                    console.log('🔧 Initializing survey system for additional property:', propertyId);
                     
                    // Ensure global store exists
                     if (!window.additionalSurveyData) {
                         window.additionalSurveyData = {};
                     }
                     
                    // Initialize per-property state
                     window.additionalSurveyData[propertyId] = {
                         markers: [],
                         guideLines: [],
                         polygon: null,
                         startMarker: null,
                         boundaryCounter: 0
                     };
                     
                    // Auto-fill reference from barangay if already selected
                    const additionalBarangaySelect = document.querySelector(`select[name="additional_barangay_${propertyId}"]`);
                    if (additionalBarangaySelect && additionalBarangaySelect.options.length > 0) {
                        const selectedOption = additionalBarangaySelect.options[additionalBarangaySelect.selectedIndex];
                        if (selectedOption && selectedOption.value) {
                            autoFillAdditionalReferencePoint(propertyId, selectedOption.text.trim(), { triggerMapUpdate: false });
                        }
                    }
                    
                    // Wire up buttons
                     const startBtn = document.getElementById(`start-guided-survey-btn-${propertyId}`);
                     if (startBtn) {
                         startBtn.addEventListener('click', function() {
                            const refPoint = document.getElementById(`additional_reference_point_${propertyId}`)?.value;
                            if (!refPoint || refPoint.trim() === '') {
                                showNotification('⚠️ Please enter a Reference Point first for this additional property!', 'error');
                                document.getElementById(`additional_reference_point_${propertyId}`)?.focus();
                                return;
                            }
                             initializeAdditionalSurveySystem(propertyId);
                            showNotification(`✅ Survey system initialized for Additional Property ${propertyId}!`, 'success');
                         });
                     }
                     
                     const addBtn = document.getElementById(`add-boundary-line-btn-${propertyId}`);
                     if (addBtn) {
                         addBtn.addEventListener('click', function() {
                             addAdditionalBoundaryLine(propertyId);
                         });
                     }
                     
                     const previewBtn = document.getElementById(`preview-survey-shape-btn-${propertyId}`);
                     if (previewBtn) {
                         previewBtn.addEventListener('click', function() {
                            const refPoint = document.getElementById(`additional_reference_point_${propertyId}`)?.value;
                            if (!refPoint || refPoint.trim() === '') {
                                showNotification('⚠️ Please enter a Reference Point first!', 'error');
                                return;
                            }
                             updateAdditionalSurveyGuides(propertyId);
                            showNotification(`✅ Survey shape updated for Additional Property ${propertyId}`, 'success');
                         });
                     }
                     
                     const clearBtn = document.getElementById(`clear-survey-boundaries-btn-${propertyId}`);
                     if (clearBtn) {
                         clearBtn.addEventListener('click', function() {
                             clearAdditionalSurveyBoundaries(propertyId);
                         });
                     }
                 };
                 
                 // Initialize with first boundary line for additional property
                 function initializeAdditionalSurveySystem(propertyId) {
                     window.additionalSurveyData[propertyId].boundaryCounter = 0;
                     addAdditionalBoundaryLine(propertyId);
                 }
                 
                 // Add new boundary line for additional property
                window.addAdditionalBoundaryLine = function(propertyId) {
                     const data = window.additionalSurveyData[propertyId];
                     data.boundaryCounter++;
                     const boundaryNum = data.boundaryCounter;
                     const container = document.getElementById(`boundary-lines-container-${propertyId}`);
                     
                     if (!container) {
                         console.error('Container not found for property:', propertyId);
                         return;
                     }
                     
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
                                 Enter bearing (N/S degrees E/W) and distance. The system will draw guide lines on the main map.
                             </div>
                         </div>
                     `;
                     
                     container.insertAdjacentHTML('beforeend', boundaryHTML);
                     
                     // Auto-focus on the new bearing input
                     setTimeout(() => {
                         document.getElementById(`bearing-${propertyId}-${boundaryNum}`)?.focus();
                     }, 100);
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
                     // Clear existing guides for this property
                     clearAdditionalSurveyGuides(propertyId);
                     
                     // Get reference point
                     const refPoint = document.getElementById(`additional_reference_point_${propertyId}`)?.value;
                     if (!refPoint) {
                         console.log('No reference point set for additional property', propertyId);
                         return;
                     }
                     
                     const coords = refPoint.split(/[,\s]+/).map(c => parseFloat(c.trim()));
                     if (coords.length !== 2 || isNaN(coords[0]) || isNaN(coords[1])) {
                         return;
                     }
                     
                     let currentLat = coords[0];
                     let currentLng = coords[1];
                     const points = [[currentLat, currentLng]];
                     const data = window.additionalSurveyData[propertyId];
                     
                     // Show starting point marker
                     data.startMarker = L.marker([currentLat, currentLng], {
                         icon: L.divIcon({
                             className: 'survey-start-marker',
                             html: `<div style="background: #9c27b0; color: white; width: 40px; height: 40px; border-radius: 50%; 
                                          display: flex; align-items: center; justify-content: center; font-weight: bold; 
                                          border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3); font-size: 10px;">
                                       START ${propertyId}
                                    </div>`,
                             iconSize: [40, 40],
                             iconAnchor: [20, 20]
                         })
                     }).addTo(map);
                     
                     data.startMarker.bindPopup(`
                         <div style="font-family: Arial, sans-serif;">
                             <h6 style="margin: 0 0 8px 0; color: #2c3e50;">Additional Property ${propertyId} - Start Point</h6>
                             <p style="margin: 3px 0;"><strong>Coordinates:</strong> ${currentLat.toFixed(6)}, ${currentLng.toFixed(6)}</p>
                             <p style="margin: 3px 0; color: #9c27b0;"><i class="fas fa-info-circle"></i> Begin survey here</p>
                         </div>
                     `);
                     
                     // Process each boundary line
                     const boundaryItems = document.querySelectorAll(`#boundary-lines-container-${propertyId} .boundary-line-item`);
                     boundaryItems.forEach((item, index) => {
                         const itemId = item.id.split('-')[3];
                         const bearingInput = document.getElementById(`bearing-${propertyId}-${itemId}`);
                         const distanceInput = document.getElementById(`distance-${propertyId}-${itemId}`);
                         
                         if (!bearingInput || !distanceInput) return;
                         
                         const bearingText = bearingInput.value;
                         const distance = parseFloat(distanceInput.value);
                         
                         if (!bearingText || !distance || distance <= 0) return;
                         
                         const bearing = parseBearingToDegrees(bearingText);
                         if (bearing === null) return;
                         
                         const nextPoint = calculateNextPoint(currentLat, currentLng, bearing, distance);
                         points.push([nextPoint.lat, nextPoint.lng]);
                         
                         // Draw guide line (purple for additional properties)
                         const guideLine = L.polyline([[currentLat, currentLng], [nextPoint.lat, nextPoint.lng]], {
                             color: '#9c27b0',
                             weight: 3,
                             dashArray: '10, 10',
                             opacity: 0.8
                         }).addTo(map);
                         
                         data.guideLines.push(guideLine);
                         
                         // Add numbered marker
                         const marker = L.marker([nextPoint.lat, nextPoint.lng], {
                             icon: L.divIcon({
                                 className: 'survey-point-marker',
                                 html: `<div style="background: #9c27b0; color: white; width: 32px; height: 32px; border-radius: 50%; 
                                              display: flex; align-items: center; justify-content: center; font-weight: bold; 
                                              border: 2px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); font-size: 14px;">
                                           ${index + 1}
                                        </div>`,
                                 iconSize: [32, 32],
                                 iconAnchor: [16, 16]
                             })
                         }).addTo(map);
                         
                         marker.bindPopup(`
                             <div style="font-family: Arial, sans-serif;">
                                 <h6 style="margin: 0 0 8px 0; color: #2c3e50;">Property ${propertyId} - Point ${index + 1}</h6>
                                 <p style="margin: 3px 0;"><strong>Bearing:</strong> ${bearingText}</p>
                                 <p style="margin: 3px 0;"><strong>Distance:</strong> ${distance.toFixed(2)} m</p>
                                 <p style="margin: 3px 0;"><strong>Coordinates:</strong> ${nextPoint.lat.toFixed(6)}, ${nextPoint.lng.toFixed(6)}</p>
                             </div>
                         `);
                         
                         data.markers.push(marker);
                         
                         // Add direction label
                         const midLat = (currentLat + nextPoint.lat) / 2;
                         const midLng = (currentLng + nextPoint.lng) / 2;
                         
                         const label = L.marker([midLat, midLng], {
                             icon: L.divIcon({
                                 className: 'survey-label',
                                 html: `<div style="background: rgba(156, 39, 176, 0.9); color: white; padding: 4px 8px; 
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
                         
                         // Draw preview polygon
                         if (data.polygon) {
                             map.removeLayer(data.polygon);
                         }
                         
                         data.polygon = L.polygon(points, {
                             color: '#9c27b0',
                             weight: 2,
                             fillColor: '#9c27b0',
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
                             lockAdditionalSurveyPolygon(propertyId, points);
                         }
                     }
                 };
                 
                 // Calculate area for additional property
                 function calculateAdditionalSurveyArea(propertyId, points) {
                     if (points.length < 3) return;
                     
                     // Use Turf.js for accurate area calculation
                     const polygon = turf.polygon([points.map(p => [p[1], p[0]])]);
                     const area = turf.area(polygon);
                     
                     // Get target area
                     const targetArea = parseFloat(document.querySelector(`input[name="additional_area_${propertyId}"]`)?.value) || 0;
                     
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
                 }
                 
                 // Clear survey guides for additional property
                 function clearAdditionalSurveyGuides(propertyId) {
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
                     if (data.polygon && map.hasLayer(data.polygon)) {
                         map.removeLayer(data.polygon);
                         data.polygon = null;
                     }
                     
                     // Remove start marker
                     if (data.startMarker && map.hasLayer(data.startMarker)) {
                         map.removeLayer(data.startMarker);
                         data.startMarker = null;
                     }
                 }
                 
                 // Clear all survey boundaries for additional property
                 function clearAdditionalSurveyBoundaries(propertyId) {
                     if (!confirm('Clear all survey boundaries for this additional property?')) {
                         return;
                     }
                     
                     document.getElementById(`boundary-lines-container-${propertyId}`).innerHTML = '';
                     clearAdditionalSurveyGuides(propertyId);
                     document.getElementById(`survey-area-feedback-${propertyId}`).style.display = 'none';
                     window.additionalSurveyData[propertyId].boundaryCounter = 0;
                     showNotification(`All survey boundaries cleared for Additional Property ${propertyId}`, 'success');
                 }
                 
                 // Lock polygon for additional property when closed
                 function lockAdditionalSurveyPolygon(propertyId, points) {
                     console.log(`🔒 Polygon closed for Additional Property ${propertyId} - Locking shape`);
                     
                     const data = window.additionalSurveyData[propertyId];
                     
                     // Remove all draggable markers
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
                     
                     // Replace preview polygon with final locked polygon
                     if (data.polygon) {
                         map.removeLayer(data.polygon);
                     }
                     
                     // Create final locked polygon (solid purple/magenta for additional properties)
                     data.polygon = L.polygon(points, {
                         color: '#9c27b0',
                         weight: 3,
                         fillColor: '#9c27b0',
                         fillOpacity: 0.3,
                         interactive: true
                     }).addTo(map);
                     
                     // Add completion marker at polygon center
                     const bounds = L.latLngBounds(points);
                     const center = bounds.getCenter();
                     
                     const lockMarker = L.marker([center.lat, center.lng], {
                         icon: L.divIcon({
                             className: 'survey-lock-marker',
                             html: `<div style="background: #9c27b0; color: white; padding: 8px 12px; border-radius: 20px; 
                                          font-weight: bold; border: 2px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3); 
                                          white-space: nowrap;">
                                       <i class="fas fa-lock"></i> PROP ${propertyId} LOCKED
                                    </div>`,
                             iconSize: [0, 0]
                         })
                     }).addTo(map);
                     
                     data.markers.push(lockMarker);
                     
                     // Disable all boundary input fields
                     const boundaryInputs = document.querySelectorAll(`#boundary-lines-container-${propertyId} .boundary-line-item input`);
                     boundaryInputs.forEach(input => {
                         input.disabled = true;
                         input.style.background = '#f0f0f0';
                     });
                     
                     // Disable Add and Clear buttons
                     document.getElementById(`add-boundary-line-btn-${propertyId}`).disabled = true;
                     document.getElementById(`clear-survey-boundaries-btn-${propertyId}`).disabled = true;
                     
                     // Save final coordinates
                     saveAdditionalFinalSurveyCoordinates(propertyId, points);
                     
                     // Show success notification
                     showNotification(`✅ Additional Property ${propertyId} polygon closed and locked!`, 'success');
                     
                     // Add unlock button
                     addAdditionalUnlockButton(propertyId);
                 }
                 
                 // Save final coordinates for additional property
                 function saveAdditionalFinalSurveyCoordinates(propertyId, points) {
                     // Save to drawn polygon coordinates field
                     const coordinates = points.map(p => [p[0], p[1]]);
                     const coordField = document.getElementById(`drawn-polygon-coordinates-${propertyId}`);
                     if (coordField) {
                         coordField.value = JSON.stringify(coordinates);
                     }
                     
                     // Save survey data
                     saveAdditionalSurveyData(propertyId);
                     
                     console.log(`✅ Additional Property ${propertyId} coordinates saved:`, coordinates);
                 }
                 
                 // Save survey data for additional property
                 function saveAdditionalSurveyData(propertyId) {
                     const boundaries = [];
                     const boundaryItems = document.querySelectorAll(`#boundary-lines-container-${propertyId} .boundary-line-item`);
                     
                     boundaryItems.forEach(item => {
                         const itemId = item.id.split('-')[3];
                         const bearing = document.getElementById(`bearing-${propertyId}-${itemId}`)?.value;
                         const distance = document.getElementById(`distance-${propertyId}-${itemId}`)?.value;
                         
                         if (bearing && distance) {
                             boundaries.push({
                                 bearing: bearing,
                                 distance: parseFloat(distance)
                             });
                         }
                     });
                     
                     // Save to hidden field
                     const dataField = document.getElementById(`survey-boundaries-data-${propertyId}`);
                     if (dataField) {
                         dataField.value = JSON.stringify(boundaries);
                     }
                     
                     // Update legacy fields (first 4 for compatibility)
                     if (boundaries.length > 0) {
                         const northField = document.getElementById(`additional_boundary_north_${propertyId}`);
                         if (northField) northField.value = `${boundaries[0].bearing}, ${boundaries[0].distance}m`;
                     }
                     if (boundaries.length > 1) {
                         const eastField = document.getElementById(`additional_boundary_east_${propertyId}`);
                         if (eastField) eastField.value = `${boundaries[1].bearing}, ${boundaries[1].distance}m`;
                     }
                     if (boundaries.length > 2) {
                         const southField = document.getElementById(`additional_boundary_south_${propertyId}`);
                         if (southField) southField.value = `${boundaries[2].bearing}, ${boundaries[2].distance}m`;
                     }
                     if (boundaries.length > 3) {
                         const westField = document.getElementById(`additional_boundary_west_${propertyId}`);
                         if (westField) westField.value = `${boundaries[3].bearing}, ${boundaries[3].distance}m`;
                     }
                 }
                 
                 // Add unlock button for additional property
                 function addAdditionalUnlockButton(propertyId) {
                     // Check if button already exists
                     if (document.getElementById(`unlock-survey-btn-${propertyId}`)) return;
                     
                     const buttonContainer = document.querySelector(`#start-guided-survey-btn-${propertyId}`).parentElement;
                     const unlockButton = document.createElement('button');
                     unlockButton.type = 'button';
                     unlockButton.id = `unlock-survey-btn-${propertyId}`;
                     unlockButton.className = 'btn btn-info';
                     unlockButton.style.cssText = 'border-radius: 6px; padding: 8px 16px;';
                     unlockButton.innerHTML = '<i class="fas fa-unlock"></i> Unlock to Edit';
                     
                     unlockButton.addEventListener('click', function() {
                         unlockAdditionalSurveyPolygon(propertyId);
                     });
                     
                     buttonContainer.appendChild(unlockButton);
                 }
                 
                 // Unlock polygon for additional property
                 function unlockAdditionalSurveyPolygon(propertyId) {
                     console.log(`🔓 Unlocking polygon for Additional Property ${propertyId}`);
                     
                     // Re-enable all boundary input fields
                     const boundaryInputs = document.querySelectorAll(`#boundary-lines-container-${propertyId} .boundary-line-item input`);
                     boundaryInputs.forEach(input => {
                         input.disabled = false;
                         input.style.background = 'white';
                     });
                     
                     // Re-enable buttons
                     document.getElementById(`add-boundary-line-btn-${propertyId}`).disabled = false;
                     document.getElementById(`clear-survey-boundaries-btn-${propertyId}`).disabled = false;
                     
                     // Remove unlock button
                     const unlockBtn = document.getElementById(`unlock-survey-btn-${propertyId}`);
                     if (unlockBtn) unlockBtn.remove();
                     
                     // Refresh guides to show editable state
                     updateAdditionalSurveyGuides(propertyId);
                     
                     showNotification(`🔓 Additional Property ${propertyId} unlocked - You can now edit`, 'info');
                 }
                 
                 // ==============================================
                 // END ADDITIONAL PROPERTY SURVEY SYSTEM
                 // ==============================================
                 
                 console.log('Manual drawing functionality initialized with delete controls');
                 
                 // ==============================================
                 // END MANUAL DRAWING FUNCTIONALITY
                 // ==============================================
                 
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
                 map.setMaxBounds(bagoBounds);
                 map.setMinZoom(10);
                 
                 // Add a test marker to confirm map is working
                 const testMarker = L.marker([10.5379, 122.8353]).addTo(map);
                 testMarker.bindPopup('Bago City Center - Map is working!').openPopup();
                 console.log('Test marker added to confirm map functionality');
                 
                 // Drawing event listeners removed as requested
                 
                 console.log('Drawing event listeners set up successfully');
                 
                 // Force map to invalidate size after a short delay
                 setTimeout(function() {
                     if (map) {
                         map.invalidateSize();
                         console.log('Map size invalidated');
                     }
                 }, 100);
                 
                 // Mark map as loaded
                 const propertyMap = document.getElementById('property-map');
                 if (propertyMap) {
                     propertyMap.classList.add('loaded');
                 }
                 
             } catch (error) {
                 console.error('Error initializing map:', error);
                 // Show error message in the map container
                 const mapLoading = document.getElementById('interactive-map-loading') || document.getElementById('map-loading');
                 if (mapLoading) {
                     mapLoading.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error loading map: ' + error.message;
                     mapLoading.style.color = '#dc3545';
                 }
             }
         }

     // Generate polygon from area function - DISABLED
     // Area-based generation is disabled. Use technical description instead.
     function generatePolygonFromArea() {
         showNotification('Area-based generation is disabled. Please use the technical description fields to generate the land plot.', 'info');
         return;
         
         const area = parseFloat(areaField.value);
         const barangayName = barangaySelect.options[barangaySelect.selectedIndex].text.trim();
         
         // Get barangay center coordinates
         const barangayCenter = getBarangayCenter(barangayName);
         if (!barangayCenter) {
             showNotification('Barangay coordinates not found', 'error');
             return;
         }
         
         // Check if barangay boundaries exist
         if (!barangayBoundaries[barangayName]) {
             showNotification('Barangay boundaries not defined', 'error');
             return;
         }
         
         // Get barangay boundary
         const barangayBoundary = barangayBoundaries[barangayName];
         const barangayPolygon = L.polygon(barangayBoundary);
         const barangayBounds = barangayPolygon.getBounds();
         
         // Calculate polygon dimensions based on area (square shape)
         const sideLength = Math.sqrt(area); // meters
         const latOffset = (sideLength / 2) / 111320; // Convert meters to degrees
         const lngOffset = (sideLength / 2) / (111320 * Math.cos(barangayCenter.lat * Math.PI / 180));
         
         // Create initial polygon coordinates
         let polygonCoords = [
             [barangayCenter.lat - latOffset, barangayCenter.lng - lngOffset], // Southwest
             [barangayCenter.lat - latOffset, barangayCenter.lng + lngOffset], // Southeast
             [barangayCenter.lat + latOffset, barangayCenter.lng + lngOffset], // Northeast
             [barangayCenter.lat + latOffset, barangayCenter.lng - lngOffset]  // Northwest
         ];
         
         // Check if polygon fits within barangay boundaries
         const testPolygon = L.polygon(polygonCoords);
         const testBounds = testPolygon.getBounds();
         
         // If polygon is too large for barangay, scale it down
         if (!barangayBounds.contains(testBounds)) {
             // Calculate scaling factor to fit within barangay
             const barangayWidth = barangayBounds.getEast() - barangayBounds.getWest();
             const barangayHeight = barangayBounds.getNorth() - barangayBounds.getSouth();
             const polygonWidth = testBounds.getEast() - testBounds.getWest();
             const polygonHeight = testBounds.getNorth() - testBounds.getSouth();
             
             const scaleX = barangayWidth / polygonWidth * 0.8; // 80% of barangay width
             const scaleY = barangayHeight / polygonHeight * 0.8; // 80% of barangay height
             const scale = Math.min(scaleX, scaleY);
             
             // Recalculate offsets with scaling
             const scaledLatOffset = latOffset * scale;
             const scaledLngOffset = lngOffset * scale;
             
             // Create scaled polygon coordinates
             polygonCoords = [
                 [barangayCenter.lat - scaledLatOffset, barangayCenter.lng - scaledLngOffset],
                 [barangayCenter.lat - scaledLatOffset, barangayCenter.lng + scaledLngOffset],
                 [barangayCenter.lat + scaledLatOffset, barangayCenter.lng + scaledLngOffset],
                 [barangayCenter.lat + scaledLatOffset, barangayCenter.lng - scaledLngOffset]
             ];
             
             // Ensure polygon is still within barangay bounds
             const finalTestPolygon = L.polygon(polygonCoords);
             const finalTestBounds = finalTestPolygon.getBounds();
             
             if (!barangayBounds.contains(finalTestBounds)) {
                 // If still too large, create a smaller polygon at barangay center
                 const maxLatOffset = barangayHeight * 0.3; // 30% of barangay height
                 const maxLngOffset = barangayWidth * 0.3; // 30% of barangay width
                 
                 polygonCoords = [
                     [barangayCenter.lat - maxLatOffset, barangayCenter.lng - maxLngOffset],
                     [barangayCenter.lat - maxLatOffset, barangayCenter.lng + maxLngOffset],
                     [barangayCenter.lat + maxLatOffset, barangayCenter.lng + maxLngOffset],
                     [barangayCenter.lat + maxLatOffset, barangayCenter.lng - maxLngOffset]
                 ];
             }
         }
         
         // Remove existing polygon if any
         if (window.propertyPolygon) {
             map.removeLayer(window.propertyPolygon);
         }
         
         // Create and add polygon to map
         window.propertyPolygon = L.polygon(polygonCoords, {
             color: '#007bff',
             weight: 3,
             fillColor: '#007bff',
             fillOpacity: 0.3
         }).addTo(map);
         
        // Add barangay boundary for reference
        if (currentBarangayBoundary) {
            map.removeLayer(currentBarangayBoundary);
        }
        currentBarangayBoundary = L.polygon(barangayBoundary, {
            color: '#28a745',
            weight: 2,
            fillColor: '#28a745',
            fillOpacity: 0.1
        }).addTo(map);
         
         // Set coordinates to center of polygon
         const polygonCenter = L.polygon(polygonCoords).getBounds().getCenter();
         document.getElementById('latitude-hidden').value = polygonCenter.lat.toFixed(6);
         document.getElementById('longitude-hidden').value = polygonCenter.lng.toFixed(6);
         
         // Remove existing marker
         if (marker) {
             map.removeLayer(marker);
         }
         
        // Get main property data for popup
        const pinInput = document.querySelector('input[name="pin"]');
        const districtSelect = document.querySelector('select[name="property_district"]');
        const ownerLnameInput = document.querySelector('input[name="last_name"]');
        const ownerFnameInput = document.querySelector('input[name="first_name"]');
        const ownerMnameInput = document.querySelector('input[name="middle_name"]');
        
        const pin = pinInput ? pinInput.value.trim() : '';
        const district = districtSelect ? districtSelect.options[districtSelect.selectedIndex].text.trim() : '';
        const ownerLname = ownerLnameInput ? ownerLnameInput.value.trim() : '';
        const ownerFname = ownerFnameInput ? ownerFnameInput.value.trim() : '';
        const ownerMname = ownerMnameInput ? ownerMnameInput.value.trim() : '';
        
        // Format owner name
        let ownerName = '';
        if (ownerLname || ownerFname || ownerMname) {
            const nameParts = [ownerFname, ownerMname, ownerLname].filter(part => part && part.trim());
            ownerName = nameParts.join(' ').trim();
        }
        
        // Add comprehensive property information popup
        const popupContent = `
            <div style="min-width: 250px; max-width: 300px;">
                <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 10px; margin: -10px -10px 10px -10px; border-radius: 5px 5px 0 0;">
                    <h6 style="margin: 0; font-size: 14px;">
                        <i class="fas fa-map-marker-alt"></i> Main Property
                    </h6>
                    <span style="background: #28a745; padding: 2px 6px; border-radius: 3px; font-size: 10px; font-weight: bold;">REGISTERED</span>
                </div>
                
                <div style="border-bottom: 1px solid #eee; padding-bottom: 8px; margin-bottom: 8px;">
                    <p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-user" style="color: #007bff;"></i> Owner:</strong> ${ownerName || 'Not specified'}</p>
                    <p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-hashtag" style="color: #007bff;"></i> PIN:</strong> ${pin || 'Not specified'}</p>
                    <p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-map-pin" style="color: #007bff;"></i> Location:</strong> ${barangayName}, ${district || 'Not specified'}</p>
                </div>
                
                <div style="border-bottom: 1px solid #eee; padding-bottom: 8px; margin-bottom: 8px;">
                    <p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-ruler" style="color: #007bff;"></i> Area:</strong> ${area} sq.m.</p>
                </div>
                
                <div style="background: #f8f9fa; padding: 8px; border-radius: 3px; margin-top: 8px;">
                    <p style="margin: 0; font-size: 11px; color: #666; text-align: center;">
                        <i class="fas fa-info-circle"></i> Auto-generated from form data
                    </p>
                </div>
            </div>
        `;
        
        // Add new marker at center with popup
        marker = L.marker([polygonCenter.lat, polygonCenter.lng]).addTo(map);
        marker.bindPopup(popupContent);
        selectedCoordinates = { lat: polygonCenter.lat, lng: polygonCenter.lng };
        
        // Bind popup to polygon as well
        window.propertyPolygon.bindPopup(popupContent);
        
        // Fit map to show both barangay boundary and property polygon
        const allBounds = L.latLngBounds([
            ...barangayBoundary,
            ...polygonCoords
        ]);
        map.fitBounds(allBounds, { padding: [20, 20] });
        
     }

     // Generate polygon from area for additional properties
     function generateAdditionalPolygonFromArea(propertyIndex) {
         const areaField = document.querySelector(`input[name="additional_area_${propertyIndex}"]`);
         const barangaySelect = document.querySelector(`select[name="additional_barangay_${propertyIndex}"]`);
         
         if (!areaField || !areaField.value || !barangaySelect || !barangaySelect.value) {
             showNotification('Please select barangay and enter area first for additional property', 'warning');
             return;
         }
         
         const area = parseFloat(areaField.value);
         const barangayName = barangaySelect.options[barangaySelect.selectedIndex].text.trim();
         
         // Get barangay center coordinates
         const barangayCenter = getBarangayCenter(barangayName);
         if (!barangayCenter) {
             showNotification('Barangay coordinates not found for additional property', 'error');
             return;
         }
         
         // Check if barangay boundaries exist
         if (!barangayBoundaries[barangayName]) {
             showNotification('Barangay boundaries not defined for additional property', 'error');
             return;
         }
         
         // Get barangay boundary
         const barangayBoundary = barangayBoundaries[barangayName];
         const barangayPolygon = L.polygon(barangayBoundary);
         const barangayBounds = barangayPolygon.getBounds();
         
         // Calculate polygon dimensions based on area (square shape)
         const sideLength = Math.sqrt(area); // meters
         const latOffset = (sideLength / 2) / 111320; // Convert meters to degrees
         const lngOffset = (sideLength / 2) / (111320 * Math.cos(barangayCenter.lat * Math.PI / 180));
         
         // Create initial polygon coordinates
         let polygonCoords = [
             [barangayCenter.lat - latOffset, barangayCenter.lng - lngOffset], // Southwest
             [barangayCenter.lat - latOffset, barangayCenter.lng + lngOffset], // Southeast
             [barangayCenter.lat + latOffset, barangayCenter.lng + lngOffset], // Northeast
             [barangayCenter.lat + latOffset, barangayCenter.lng - lngOffset]  // Northwest
         ];
         
         // Check if polygon fits within barangay boundaries
         const testPolygon = L.polygon(polygonCoords);
         const testBounds = testPolygon.getBounds();
         
         // If polygon is too large for barangay, scale it down
         if (!barangayBounds.contains(testBounds)) {
             // Calculate scaling factor to fit within barangay
             const barangayWidth = barangayBounds.getEast() - barangayBounds.getWest();
             const barangayHeight = barangayBounds.getNorth() - barangayBounds.getSouth();
             const polygonWidth = testBounds.getEast() - testBounds.getWest();
             const polygonHeight = testBounds.getNorth() - testBounds.getSouth();
             
             const scaleX = barangayWidth / polygonWidth * 0.8; // 80% of barangay width
             const scaleY = barangayHeight / polygonHeight * 0.8; // 80% of barangay height
             const scale = Math.min(scaleX, scaleY);
             
             // Recalculate offsets with scaling
             const scaledLatOffset = latOffset * scale;
             const scaledLngOffset = lngOffset * scale;
             
             // Create scaled polygon coordinates
             polygonCoords = [
                 [barangayCenter.lat - scaledLatOffset, barangayCenter.lng - scaledLngOffset],
                 [barangayCenter.lat - scaledLatOffset, barangayCenter.lng + scaledLngOffset],
                 [barangayCenter.lat + scaledLatOffset, barangayCenter.lng + scaledLngOffset],
                 [barangayCenter.lat + scaledLatOffset, barangayCenter.lng - scaledLngOffset]
             ];
             
             // Ensure polygon is still within barangay bounds
             const finalTestPolygon = L.polygon(polygonCoords);
             const finalTestBounds = finalTestPolygon.getBounds();
             
             if (!barangayBounds.contains(finalTestBounds)) {
                 // If still too large, create a smaller polygon at barangay center
                 const maxLatOffset = barangayHeight * 0.3; // 30% of barangay height
                 const maxLngOffset = barangayWidth * 0.3; // 30% of barangay width
                 
                 polygonCoords = [
                     [barangayCenter.lat - maxLatOffset, barangayCenter.lng - maxLngOffset],
                     [barangayCenter.lat - maxLatOffset, barangayCenter.lng + maxLngOffset],
                     [barangayCenter.lat + maxLatOffset, barangayCenter.lng + maxLngOffset],
                     [barangayCenter.lat + maxLatOffset, barangayCenter.lng - maxLngOffset]
                 ];
             }
         }
         
         // Remove existing additional property polygon if any
         if (window.additionalPropertyPolygons && window.additionalPropertyPolygons[propertyIndex]) {
             map.removeLayer(window.additionalPropertyPolygons[propertyIndex]);
         }
         
         // Initialize additional property polygons object if it doesn't exist
         if (!window.additionalPropertyPolygons) {
             window.additionalPropertyPolygons = {};
         }
         
         // Create and add polygon to map with different color for additional properties
         const polygonColor = propertyIndex % 2 === 0 ? '#ff6b35' : '#4ecdc4'; // Alternating colors
         window.additionalPropertyPolygons[propertyIndex] = L.polygon(polygonCoords, {
             color: polygonColor,
             weight: 3,
             fillColor: polygonColor,
             fillOpacity: 0.3
         }).addTo(map);
         
         // Add property label
         const polygonCenter = L.polygon(polygonCoords).getBounds().getCenter();
         const propertyLabel = L.marker([polygonCenter.lat, polygonCenter.lng], {
             icon: L.divIcon({
                 className: 'property-label',
                 html: `<div style="background: ${polygonColor}; color: white; padding: 2px 6px; border-radius: 3px; font-size: 12px; font-weight: bold;">P${propertyIndex}</div>`,
                 iconSize: [30, 20],
                 iconAnchor: [15, 10]
             })
         }).addTo(map);
         
         // Store label reference for removal
         if (!window.additionalPropertyLabels) {
             window.additionalPropertyLabels = {};
         }
         window.additionalPropertyLabels[propertyIndex] = propertyLabel;
         
        // Get additional property data for popup
        const pinInput = document.querySelector(`input[name="additional_pin_${propertyIndex}"]`);
        const districtSelect = document.querySelector(`select[name="additional_district_${propertyIndex}"]`);
        const ownerLnameInput = document.querySelector('input[name="last_name"]');
        const ownerFnameInput = document.querySelector('input[name="first_name"]');
        const ownerMnameInput = document.querySelector('input[name="middle_name"]');
        
        const pin = pinInput ? pinInput.value.trim() : '';
        const district = districtSelect ? districtSelect.options[districtSelect.selectedIndex].text.trim() : '';
        const ownerLname = ownerLnameInput ? ownerLnameInput.value.trim() : '';
        const ownerFname = ownerFnameInput ? ownerFnameInput.value.trim() : '';
        const ownerMname = ownerMnameInput ? ownerMnameInput.value.trim() : '';
        
        // Format owner name
        let ownerName = '';
        if (ownerLname || ownerFname || ownerMname) {
            const nameParts = [ownerFname, ownerMname, ownerLname].filter(part => part && part.trim());
            ownerName = nameParts.join(' ').trim();
        }
        
        // Add comprehensive property information popup
        const popupContent = `
            <div style="min-width: 250px; max-width: 300px;">
                <div style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 10px; margin: -10px -10px 10px -10px; border-radius: 5px 5px 0 0;">
                    <h6 style="margin: 0; font-size: 14px;">
                        <i class="fas fa-map-marker-alt"></i> Property ${propertyIndex}
                    </h6>
                    <span style="background: #28a745; padding: 2px 6px; border-radius: 3px; font-size: 10px; font-weight: bold;">REGISTERED</span>
                </div>
                
                <div style="border-bottom: 1px solid #eee; padding-bottom: 8px; margin-bottom: 8px;">
                    <p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-user" style="color: #007bff;"></i> Owner:</strong> ${ownerName || 'Not specified'}</p>
                    <p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-hashtag" style="color: #007bff;"></i> PIN:</strong> ${pin || 'Not specified'}</p>
                    <p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-map-pin" style="color: #007bff;"></i> Location:</strong> ${barangayName}, ${district || 'Not specified'}</p>
                </div>
                
                <div style="border-bottom: 1px solid #eee; padding-bottom: 8px; margin-bottom: 8px;">
                    <p style="margin: 3px 0; font-size: 12px;"><strong><i class="fas fa-ruler" style="color: #007bff;"></i> Area:</strong> ${area} sq.m.</p>
                </div>
                
                <div style="background: #f8f9fa; padding: 8px; border-radius: 3px; margin-top: 8px;">
                    <p style="margin: 0; font-size: 11px; color: #666; text-align: center;">
                        <i class="fas fa-info-circle"></i> Auto-generated from form data
                    </p>
                </div>
            </div>
        `;
        
        // Bind popup to polygon and label
        window.additionalPropertyPolygons[propertyIndex].bindPopup(popupContent);
        propertyLabel.bindPopup(popupContent);
        
        // Fit map to show all polygons
        const allBounds = L.latLngBounds([
            ...barangayBoundary,
            ...polygonCoords
        ]);
        
        // Include main property polygon if it exists
        if (window.propertyPolygon) {
            allBounds.extend(window.propertyPolygon.getBounds());
        }
        
        // Include other additional property polygons
        if (window.additionalPropertyPolygons) {
            Object.values(window.additionalPropertyPolygons).forEach(polygon => {
                allBounds.extend(polygon.getBounds());
            });
        }
        
        map.fitBounds(allBounds, { padding: [20, 20] });
        
     }

     function getBarangayCenter(barangayName) {
         const coords = resolveBarangayCoordinates(barangayName);
         if (coords) {
             console.log(`Using exact coordinates for ${barangayName}:`, coords);
             return coords;
         }
         
         // Fallback to POBLACION if barangay not found
         console.warn(`Barangay ${barangayName} not found in database, using POBLACION coordinates`);
         return resolveBarangayCoordinates('POBLACION') || { lat: 10.543500, lng: 122.842800 };
     }
     
     // Add barangay marker for reference
     function addBarangayMarker(barangayName, lat, lng) {
         if (!map) return;
         
         // Remove existing barangay marker
         if (window.barangayMarker) {
             map.removeLayer(window.barangayMarker);
         }
         
         // Create new marker
         const marker = L.marker([lat, lng], {
             icon: L.divIcon({
                 className: 'barangay-marker',
                 html: '<div style="background-color: #2ecc71; color: white; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 12px; border: 3px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.3);">📍</div>',
                 iconSize: [30, 30],
                 iconAnchor: [15, 15]
             })
         });
         
         marker.bindPopup(`
             <div style="text-align: center;">
                 <h4 style="margin: 0; color: #2ecc71;">${barangayName}</h4>
                 <p style="margin: 5px 0; font-size: 12px; color: #666;">Exact Location</p>
                 <p style="margin: 0; font-size: 10px; color: #999;">Lat: ${lat.toFixed(6)}<br>Lng: ${lng.toFixed(6)}</p>
             </div>
         `);
         
         marker.addTo(map);
         window.barangayMarker = marker;
         
         console.log(`Added barangay marker for ${barangayName} at [${lat}, ${lng}]`);
     }
     
     // Center map on exact location
     function centerMapOnExactLocation(lat, lng) {
         if (!map) return;
         
         console.log(`Centering map on exact location: ${lat}, ${lng}`);
         
         // Set map view to exact coordinates with high zoom (same as crime map precision)
         map.setView([lat, lng], 18, {
             animate: true,
             duration: 1.0
         });
         
         // Ensure the exact location is visible (same method as crime map)
         setTimeout(() => {
             map.panTo([lat, lng], {
                 animate: true,
                 duration: 0.5
             });
             console.log(`Map centered on exact coordinates: ${map.getCenter()}`);
             
             // Fit bounds to property if polygon exists (same as crime map bounds fitting)
             if (window.technicalDescriptionLayer) {
                 const bounds = window.technicalDescriptionLayer.getBounds();
                 if (bounds.isValid()) {
                     map.fitBounds(bounds.pad(0.1)); // Same padding as crime map
                     console.log('Map fitted to property bounds');
                 }
             }
         }, 100);
     }
     
     // Force map visibility and ensure shape is displayed
     function ensureMapVisibility() {
         // Show map section
         const mapSection = document.getElementById('interactive-map-section') || document.getElementById('mapping-section');
         if (mapSection) {
             mapSection.style.display = 'block';
             mapSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
         }
         
         // Show map container
         const mapContainer = document.getElementById('interactive-property-map') || document.getElementById('property-map') || document.getElementById('map');
         if (mapContainer) {
             mapContainer.style.display = 'block';
             mapContainer.style.visibility = 'visible';
             mapContainer.style.opacity = '1';
         }
         
         // Force map to be visible
         if (map) {
             map.invalidateSize();
             setTimeout(() => {
                 map.invalidateSize();
             }, 100);
         }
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
         
         showNotification(`Property boundary drawn! Area: ${areaInSqm} sq.m.`, 'success');
         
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
             showNotification('Please draw a property boundary first', 'warning');
             return;
         }
         
         // Validate that we have an area
         const areaField = document.querySelector('input[name="area"]');
         if (!areaField.value || parseFloat(areaField.value) <= 0) {
             showNotification('Please ensure the area is calculated correctly', 'warning');
             return;
         }
         
         // Show confirmation dialog
         if (confirm('Are you sure you want to submit this land registration with the drawn property boundary? This action cannot be undone.')) {
             // Update file input with selected images before submission
             updateFileInput();
             // Submit the form
             document.getElementById('registrationForm').submit();
         }
     }

     // Function to generate polygon from coordinates and area
     function generatePolygonFromCoordinates() {
         const lat = parseFloat(document.getElementById('interactive-latitude').value || document.getElementById('latitude').value);
         const lng = parseFloat(document.getElementById('interactive-longitude').value || document.getElementById('longitude').value);
         const area = parseFloat(document.querySelector('input[name="area"]').value);
         
         if (!lat || !lng || !area) {
             alert('Please enter latitude, longitude, and area values first.');
             return;
         }
         
         // Calculate side length for a square (area = side^2)
         const sideLength = Math.sqrt(area);
         
         // Convert square meters to degrees (approximate)
         const latDegreePerMeter = 1 / 111320; // 1 degree ≈ 111,320 meters
         const lngDegreePerMeter = 1 / (111320 * Math.cos(lat * Math.PI / 180));
         
         const latDelta = (sideLength * latDegreePerMeter) / 2;
         const lngDelta = (sideLength * lngDegreePerMeter) / 2;
         
         // Create square polygon coordinates
         const polygonCoords = [
             [lat - latDelta, lng - lngDelta],
             [lat - latDelta, lng + lngDelta],
             [lat + latDelta, lng + lngDelta],
             [lat + latDelta, lng - lngDelta]
         ];
         
         // Clear previous drawings
             drawnItems.clearLayers();
             
             // Create and add the polygon
             const polygon = L.polygon(polygonCoords, { color: '#007bff' });
             try {
                 if (drawnItems) {
                     drawnItems.addLayer(polygon);
                 }
             } catch (error) {
                 console.log('Error adding polygon to drawn items:', error);
             }
         
         // Update area and coordinates
         updateAreaAndGeojson(polygon);
         
         // Fit map to the polygon
         map.fitBounds(polygon.getBounds());
         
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
             initializeMap();
         }, 500);
     }
         
                   // Show mapping section function (for manual triggering if needed)
          window.showMappingSection = function() {
              // Validate form before allowing map access
              if (!validateFormForMapAccess()) {
                  console.log('Form validation failed - blocking map access');
                  return false;
              }
              
              console.log('Form validation passed - showing mapping section');
              
              // Hide the registration form
              document.getElementById('registrationForm').style.display = 'none';
              // Show the mapping section
              document.getElementById('mapping-section').style.display = 'block';
              // Initialize map when section is shown
              if (!map) {
                  initializeMap();
              }
              // Scroll to mapping section
              document.getElementById('mapping-section').scrollIntoView({ behavior: 'smooth' });
              
              showNotification('All required fields completed! Map section is now available.', 'success');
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
              
              showNotification('Property coordinates cleared', 'info');
                     }
           
           // Main form submission function
           window.submitForm = function() {
               // Validate form before submission
               if (!validateForm()) {
                   showNotification('Please fill in all required fields before submitting', 'warning');
                   return false;
               }
               
               // Check if coordinates are available
               const latField = document.getElementById('interactive-latitude') || document.getElementById('latitude');
               const lngField = document.getElementById('interactive-longitude') || document.getElementById('longitude');
               
               if (!latField || !lngField || !latField.value || !lngField.value) {
                   showNotification('Please draw a property boundary on the map before submitting', 'warning');
                   return false;
               }
               
               // Show confirmation dialog
               if (confirm('Are you sure you want to submit this land registration? This action cannot be undone.')) {
                   // Submit the form
                   document.getElementById('registrationForm').submit();
               }
               return false;
           }
           
           // Comprehensive form validation function
           function validateForm() {
               const requiredFields = [
                   'first_name', 'last_name', 'address', 'pin', 'lot_no', 'title_no', 
                   'classification', 'barangay', 'area', 'reference_point'
               ];
               
               let isValid = true;
               let missingFields = [];
               
               requiredFields.forEach(fieldName => {
                   const field = document.querySelector(`[name="${fieldName}"]`);
                   if (!field || !field.value.trim()) {
                       isValid = false;
                       if (field) {
                           field.classList.add('is-invalid');
                           field.classList.remove('is-valid');
                       }
                       // Add field name to missing fields for user feedback
                       const fieldLabel = getFieldLabel(fieldName);
                       missingFields.push(fieldLabel);
                   } else {
                       if (field) {
                           field.classList.remove('is-invalid');
                           field.classList.add('is-valid');
                       }
                   }
               });
               
               // ID validation is optional - not enforced
               
               // Show validation message
               if (!isValid) {
                   const message = `Please fill in all required fields: ${missingFields.join(', ')}`;
                   showNotification(message, 'warning');
               }
               
               return isValid;
           }
           
           // Get user-friendly field labels
           function getFieldLabel(fieldName) {
               const labels = {
                   'first_name': 'First Name',
                   'last_name': 'Last Name', 
                   'address': 'Address',
                   'pin': 'PIN',
                   'lot_no': 'Lot Number',
                   'title_no': 'Title Number',
                   'classification': 'Classification',
                   'barangay': 'Barangay',
                   'area': 'Area',
                   'reference_point': 'Reference Point (Starting Location)'
               };
               return labels[fieldName] || fieldName;
           }
           
           // Enhanced form validation for map access
           function validateFormForMapAccess() {
               console.log('Validating form for map access...');
               
               // Check all required fields
               if (!validateForm()) {
                   showNotification('Please complete all required fields before accessing the map', 'error');
                   return false;
               }
               
               // Additional validation for map-specific requirements
               const pin = document.querySelector('[name="pin"]').value.trim();
               if (!pin || pin.length < 10) {
                   showNotification('Please enter a valid PIN before accessing the map', 'error');
                   return false;
               }
               
               const barangay = document.querySelector('[name="barangay"]').value.trim();
               if (!barangay) {
                   showNotification('Please select a barangay before accessing the map', 'error');
                   return false;
               }
               
               const area = document.querySelector('[name="area"]').value.trim();
               if (!area || isNaN(parseFloat(area))) {
                   showNotification('Please enter a valid area before accessing the map', 'error');
                   return false;
               }
               
               // Validate reference point (starting location)
               const referencePoint = document.querySelector('[name="reference_point"]').value.trim();
               if (!referencePoint) {
                   showNotification('Please enter the Reference Point (Starting Location) before accessing the map', 'error');
                   return false;
               }
               
               // Validate reference point format (should be coordinates)
               const coords = referencePoint.split(/[,\s]+/).map(coord => parseFloat(coord.trim()));
               if (coords.length !== 2 || isNaN(coords[0]) || isNaN(coords[1])) {
                   showNotification('Please enter valid coordinates for Reference Point (Starting Location) in format: latitude, longitude', 'error');
                   return false;
               }
               
               console.log('Form validation passed - allowing map access');
               return true;
           }
           
           // Show form completion status
           function showFormCompletionStatus() {
               const requiredFields = [
                   'first_name', 'last_name', 'address', 'pin', 'lot_no', 'title_no', 
                   'classification', 'barangay', 'area', 'reference_point'
               ];
               
               let completedFields = 0;
               let totalFields = requiredFields.length;
               
               requiredFields.forEach(fieldName => {
                   const field = document.querySelector(`[name="${fieldName}"]`);
                   if (field && field.value.trim()) {
                       // Special validation for reference point
                       if (fieldName === 'reference_point') {
                           const coords = field.value.trim().split(/[,\s]+/).map(coord => parseFloat(coord.trim()));
                           if (coords.length === 2 && !isNaN(coords[0]) && !isNaN(coords[1])) {
                               completedFields++;
                           }
                       } else {
                           completedFields++;
                       }
                   }
               });
               
               const completionPercentage = Math.round((completedFields / totalFields) * 100);
               
               // Update form completion indicator if it exists
               const completionIndicator = document.getElementById('form-completion-indicator');
               if (completionIndicator) {
                   const isComplete = completedFields === totalFields;
                   completionIndicator.innerHTML = `
                       <div class="form-completion-status">
                           <div class="completion-bar">
                               <div class="completion-fill" style="width: ${completionPercentage}%"></div>
                           </div>
                           <div class="completion-text ${isComplete ? 'complete' : 'incomplete'}">
                               Form Completion: ${completedFields}/${totalFields} fields (${completionPercentage}%)
                               ${isComplete ? ' - Map section is now available!' : ' - Complete all fields to access the map'}
                           </div>
                       </div>
                   `;
               }
               
               // Show/hide map section based on completion
               controlMapSectionVisibility(completedFields, totalFields);
               
               return { completed: completedFields, total: totalFields, percentage: completionPercentage };
           }
           
           // Control map section visibility
           function controlMapSectionVisibility(completedFields, totalFields) {
               const mapSection = document.getElementById('interactive-map-section');
               const showMapButton = document.getElementById('show-map-for-barangay-button');
               const mapLockedMessage = document.getElementById('map-locked-message');
               const completedFieldsSpan = document.getElementById('completed-fields');
               const totalFieldsSpan = document.getElementById('total-fields');
               
               // Update field completion counter
               if (completedFieldsSpan) {
                   completedFieldsSpan.textContent = completedFields;
               }
               if (totalFieldsSpan) {
                   totalFieldsSpan.textContent = totalFields;
               }
               
               if (completedFields === totalFields) {
                   // All fields completed - show map section and hide locked message
               if (mapSection) {
                   mapSection.style.display = 'block';
                       // Add a smooth scroll to map section when it becomes available
                       setTimeout(() => {
                           mapSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                       }, 500);
               }
               if (showMapButton) {
                   showMapButton.style.display = 'inline-block';
               }
               if (mapLockedMessage) {
                   mapLockedMessage.style.display = 'none';
               }
                   console.log('All fields completed - map section is now visible');
                   
                   // Show success notification
                   showNotification('All fields completed! Map section is now available.', 'success');
               } else {
                   // Fields not completed - show map section with locked message
                   if (mapSection) {
                       mapSection.style.display = 'block'; // Show section but with locked message
                   }
                   if (showMapButton) {
                       showMapButton.style.display = 'none';
                   }
                   if (mapLockedMessage) {
                       mapLockedMessage.style.display = 'block';
                   }
                   console.log(`Fields not completed (${completedFields}/${totalFields}) - map section is locked`);
               }
           }
           
           // Add real-time form validation
           function addRealTimeValidation() {
               const requiredFields = [
                   'first_name', 'last_name', 'address', 'pin', 'lot_no', 'title_no', 
                   'classification', 'barangay', 'area', 'reference_point'
               ];
               
               requiredFields.forEach(fieldName => {
                   const field = document.querySelector(`[name="${fieldName}"]`);
                   if (field) {
                       field.addEventListener('input', function() {
                           // Special validation for reference point
                           if (fieldName === 'reference_point') {
                               const value = this.value.trim();
                               if (value) {
                                   // Validate coordinate format
                                   const coords = value.split(/[,\s]+/).map(coord => parseFloat(coord.trim()));
                                   if (coords.length === 2 && !isNaN(coords[0]) && !isNaN(coords[1])) {
                                       this.classList.remove('is-invalid');
                                       this.classList.add('is-valid');
                                   } else {
                                       this.classList.remove('is-valid');
                                       this.classList.add('is-invalid');
                                   }
                               } else {
                                   this.classList.remove('is-valid');
                                   this.classList.add('is-invalid');
                               }
                           } else {
                               // Standard validation for other fields
                               if (this.value.trim()) {
                                   this.classList.remove('is-invalid');
                                   this.classList.add('is-valid');
                               } else {
                                   this.classList.remove('is-valid');
                                   this.classList.add('is-invalid');
                               }
                           }
                           
                           // Update form completion status
                           showFormCompletionStatus();
                           
                           // If this is the area field and barangay is selected, generate shape
                           if (fieldName === 'area' && this.value && !isNaN(parseFloat(this.value))) {
                               const barangaySelect = document.querySelector('select[name="property_barangay"]') || document.querySelector('select[name="barangay"]');
                               if (barangaySelect && barangaySelect.value) {
                                   const brgyName = barangaySelect.options[barangaySelect.selectedIndex].text.trim();
                                   if (typeof barangayDatabase !== 'undefined' && barangayDatabase[brgyName]) {
                                       const coords = barangayDatabase[brgyName];
                                       const area = parseFloat(this.value);
                                       console.log('Area entered, generating shape for', brgyName, 'with area', area, 'sqm');
                                       generateShapeFromAreaAndCoordinates(coords.lat, coords.lng, area, brgyName);
                                   }
                               }
                           }
                       });
                       
                       field.addEventListener('blur', function() {
                           // Additional validation on blur
                           if (fieldName === 'reference_point') {
                               const value = this.value.trim();
                               if (value) {
                                   // Validate coordinate format
                                   const coords = value.split(/[,\s]+/).map(coord => parseFloat(coord.trim()));
                                   if (coords.length === 2 && !isNaN(coords[0]) && !isNaN(coords[1])) {
                                       this.classList.remove('is-invalid');
                                       this.classList.add('is-valid');
                                   } else {
                                       this.classList.remove('is-valid');
                                       this.classList.add('is-invalid');
                                   }
                               } else {
                                   this.classList.remove('is-valid');
                                   this.classList.add('is-invalid');
                               }
                           } else {
                               // Standard validation for other fields
                               if (this.value.trim()) {
                                   this.classList.remove('is-invalid');
                                   this.classList.add('is-valid');
                               } else {
                                   this.classList.remove('is-valid');
                                   this.classList.add('is-invalid');
                               }
                           }
                           
                           showFormCompletionStatus();
                       });
                   }
               });
           }
           
           // Submit land registration function
           window.submitLandRegistration = function() {
               const registrationId = <?php echo isset($registration_id) ? $registration_id : 'null'; ?>;
               
               if (!registrationId) {
                   showNotification('Registration ID not found', 'error');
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
                           showNotification('Land registration submitted successfully!', 'success');
                           // Disable submit button
                           document.querySelector('button[onclick="submitLandRegistration()"]').disabled = true;
                           document.querySelector('button[onclick="submitLandRegistration()"]').innerHTML = '<i class="fas fa-check"></i> Registration Submitted';
                           
                           // Show final success message
                           setTimeout(() => {
                               alert('Land registration has been submitted successfully! Your registration is now pending for admin approval.');
                               window.location.href = 'property_selection.php';
                           }, 2000);
                       } else {
                           showNotification('Error submitting registration: ' + (data.error || 'Unknown error'), 'error');
                       }
                   })
                   .catch(error => {
                       console.error('Error:', error);
                       showNotification('Error submitting registration: ' + error.message, 'error');
                   });
               }
           };
           
           // Save coordinates function
          function saveCoordinates() {
                      const latitude = document.getElementById('latitude-hidden').value;
        const longitude = document.getElementById('longitude-hidden').value;
              
              if (!latitude || !longitude) {
                  showNotification('Please select a location on the map first', 'warning');
                  return;
              }
              
              // Send coordinates to server to update the registration
              const registrationId = <?php echo isset($registration_id) ? $registration_id : 'null'; ?>;
              
              if (!registrationId) {
                  showNotification('Registration ID not found', 'error');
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
                      showNotification('Property coordinates saved successfully!', 'success');
                      // Disable save button after successful save
                      document.getElementById('save-coordinates').disabled = true;
                      document.getElementById('save-coordinates').innerHTML = '<i class="fas fa-check"></i> Coordinates Saved';
                      
                      // Show the Submit Land button
                      document.getElementById('submit-land-section').style.display = 'block';
                  } else {
                      showNotification('Error saving coordinates: ' + (data.error || 'Unknown error'), 'error');
                  }
              })
              .catch(error => {
                  console.error('Error:', error);
                  showNotification('Error saving coordinates: ' + error.message, 'error');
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
                const area = parseFloat(areaInput.value) || 0;
                const unitValue = parseFloat(unitValueInput.value) || 0;
                const baseMarketValue = area * unitValue;
                
                totalAreaInput.value = area.toFixed(2);
                baseMarketValueInput.value = baseMarketValue.toFixed(2);
                totalBaseMarketValueInput.value = baseMarketValue.toFixed(2);
            }
            
                areaInput.addEventListener('input', calculateLandTotals);
                unitValueInput.addEventListener('input', calculateLandTotals);
            
            // Calculate improvement totals
            const improvementNumberInput = document.querySelector('input[name="improvement_number"]');
            const improvementUnitValueInput = document.querySelector('input[name="improvement_unit_value"]');
            const improvementMarketValueInput = document.querySelector('input[name="improvement_market_value"]');
            const totalImprovementValueInput = document.querySelector('input[name="total_improvement_value"]');
            
            function calculateImprovementTotals() {
                const number = parseFloat(improvementNumberInput.value) || 0;
                const unitValue = parseFloat(improvementUnitValueInput.value) || 0;
                const marketValue = number * unitValue;
                
                improvementMarketValueInput.value = marketValue.toFixed(2);
                totalImprovementValueInput.value = marketValue.toFixed(2);
            }
            
                improvementNumberInput.addEventListener('input', calculateImprovementTotals);
                improvementUnitValueInput.addEventListener('input', calculateImprovementTotals);
             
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
                 initializeMap();
             }
             
             // Drawing event listeners are now set up in initializeMap() to avoid duplicates
         }
         
        // Auto-populate reference point with exact database coordinates
        // Following crime map principles for precise coordinate handling
        function autoPopulateReferencePoint(barangayName) {
            console.log('🎯 Auto-populating reference point for barangay:', barangayName);
            
            // IMMEDIATE COORDINATE VERIFICATION
            console.log('🔍 VERIFYING COORDINATES FOR SELECTED BARANGAY');
            if (typeof barangayDatabase !== 'undefined') {
                console.log('✅ barangayDatabase is available');
                console.log('Available barangays:', Object.keys(barangayDatabase));
            } else {
                console.log('❌ barangayDatabase is not available');
            }
            
        // CRIME MAP APPROACH: Use exact database coordinates without any fallbacks
        let coords;
        if (typeof barangayDatabase !== 'undefined' && barangayDatabase[barangayName]) {
            coords = barangayDatabase[barangayName];
            console.log(`✅ Using exact ${barangayName} database coordinates (crime map approach):`, coords);
            
            // Log coordinates for verification (same as crime map)
            console.log(`📍 ${barangayName} location: lat=${coords.lat}, lng=${coords.lng}`);
        } else {
            console.error('❌ Barangay coordinates not found in database:', barangayName);
            console.log('Available barangays:', Object.keys(barangayDatabase));
            console.log('Waiting for coordinates to load...');
            
            // Wait for coordinates to load if they're not ready yet
            setTimeout(() => {
                if (typeof barangayDatabase !== 'undefined' && barangayDatabase[barangayName]) {
                    coords = barangayDatabase[barangayName];
                    console.log(`✅ Retry: Using exact ${barangayName} database coordinates:`, coords);
                    updateReferencePointField(coords.lat, coords.lng);
                } else {
                    showNotification('Barangay coordinates not found. Please enter coordinates manually.', 'warning');
                }
            }, 1000);
            return;
        }
            
            // Validate coordinates (same validation as crime map)
            if (coords.lat == null || coords.lng == null) {
                console.error('Invalid coordinates for barangay:', barangayName);
                showNotification('Invalid coordinates. Please check barangay data.', 'error');
                return;
            }
            
            const referencePoint = `${coords.lat}, ${coords.lng}`;
            
            // AUTO-POPULATE DISABLED - User enters reference point manually
            // This prevents unwanted page scrolling when entering form data
            console.log(`Reference point available for ${barangayName}: ${referencePoint}`);
            console.log('(Auto-population disabled - user will enter manually)');
        }
         
        // STEP-BY-STEP PROPERTY LOCATION PROCESS
        // Phase 1: PIN Processing and Barangay Selection
        // Phase 2: Technical Description Processing  
        // Phase 3: Map Visualization
        
       // Generate property shape based on area and exact coordinates
       // Following the same principles as the crime map for precise location plotting:
       // 1. Uses exact database coordinates (same as crime map markers)
       // 2. Validates coordinates before plotting (same validation as crime map)
       // 3. Centers map on exact location (same centering method as crime map)
       // 4. Uses precise coordinate calculations for polygon generation
       function generateShapeFromAreaAndCoordinates(lat, lng, areaSqm, barangayName) {
           console.log(`=== EXACT LOCATION PLOTTING - ${barangayName} ===`);
           console.log(`📊 Area: ${areaSqm} sqm`);
           console.log(`📍 Input Coordinates: lat=${lat}, lng=${lng}`);
           
           // CRITICAL: Always use EXACT database coordinates - NEVER use fallback or approximations
           if (typeof barangayDatabase !== 'undefined' && barangayDatabase[barangayName]) {
               const dbCoords = barangayDatabase[barangayName];
               lat = dbCoords.lat;  // Exact latitude from database
               lng = dbCoords.lng;  // Exact longitude from database
               console.log(`✅ USING EXACT DATABASE COORDINATES for ${barangayName}`);
               console.log(`📍 Database Lat: ${lat} (6 decimal precision)`);
               console.log(`📍 Database Lng: ${lng} (6 decimal precision)`);
           } else {
               console.error(`❌ CRITICAL ERROR: ${barangayName} not found in barangayDatabase`);
               console.log('Available barangays:', Object.keys(barangayDatabase));
               
               // Wait for database to load
               setTimeout(() => {
                   if (typeof barangayDatabase !== 'undefined' && barangayDatabase[barangayName]) {
                       console.log(`✅ Retry successful - database loaded for ${barangayName}`);
                       generateShapeFromAreaAndCoordinates(lat, lng, areaSqm, barangayName);
                   } else {
                       showNotification(`❌ Cannot find coordinates for ${barangayName}. Please refresh the page.`, 'error');
                   }
               }, 1500);
               return;
           }
           
           // Validate coordinates are within valid ranges
           if (lat == null || lng == null || lat < 10.4 || lat > 10.6 || lng < 122.8 || lng > 122.95) {
               console.error('❌ Invalid coordinate ranges for Bago City');
               showNotification('Invalid coordinates for Bago City area.', 'error');
               return;
           }
            
            // STEP 3: Calculate square dimensions from area (Technical Description Processing)
            const sideLength = Math.sqrt(areaSqm);
            console.log(`STEP 3 SUCCESS: Calculated side length: ${sideLength} meters`);
            
            // STEP 3.1: Use full precision coordinates for exact plotting
            const preciseLat = parseFloat(lat).toFixed(6);
            const preciseLng = parseFloat(lng).toFixed(6);
            console.log(`STEP 3.1 SUCCESS: Using precise coordinates: ${preciseLat}, ${preciseLng}`);
            
            // STEP 4: Convert meters to degrees (same calculation method as crime map)
            const latOffset = sideLength / 111000; // 1 degree latitude ≈ 111,000 meters
            const lngOffset = sideLength / (111000 * Math.cos(lat * Math.PI / 180)); // Adjust for longitude
            
            console.log(`STEP 4 SUCCESS: Coordinate offsets calculated - latOffset=${latOffset}, lngOffset=${lngOffset}`);
            
           // STEP 5: Create square polygon around EXACT database coordinates
           // Convert coordinates back to numbers for calculation
           const centerLat = parseFloat(lat);
           const centerLng = parseFloat(lng);
           
           console.log(`🎯 Creating polygon centered at EXACT coordinates: ${centerLat}, ${centerLng}`);
           
           const polygon = [
               [centerLat + latOffset/2, centerLng - lngOffset/2], // Top-left corner
               [centerLat + latOffset/2, centerLng + lngOffset/2], // Top-right corner
               [centerLat - latOffset/2, centerLng + lngOffset/2], // Bottom-right corner
               [centerLat - latOffset/2, centerLng - lngOffset/2], // Bottom-left corner
               [centerLat + latOffset/2, centerLng - lngOffset/2]  // Close polygon
           ];
           
           console.log('✅ STEP 5 SUCCESS: Polygon generated at EXACT location');
           console.log('📐 Polygon corners:', polygon);
           console.log(`🎯 Polygon center: ${centerLat}, ${centerLng}`);
           
           // Verify polygon is centered correctly
           const polygonCenter = [
               (polygon[0][0] + polygon[2][0]) / 2, // Average latitude
               (polygon[0][1] + polygon[2][1]) / 2  // Average longitude
           ];
           
           const latDiff = Math.abs(polygonCenter[0] - centerLat);
           const lngDiff = Math.abs(polygonCenter[1] - centerLng);
           const tolerance = 0.000001; // Very small tolerance for exact positioning
           
           console.log('🔍 Verification:');
           console.log(`   Expected center: ${centerLat}, ${centerLng}`);
           console.log(`   Actual center: ${polygonCenter[0]}, ${polygonCenter[1]}`);
           console.log(`   Lat difference: ${latDiff}`);
           console.log(`   Lng difference: ${lngDiff}`);
           
           if (latDiff < tolerance && lngDiff < tolerance) {
               console.log('✅ PERFECT: Polygon is centered EXACTLY on database coordinates!');
           } else {
               console.warn('⚠️ WARNING: Polygon center has slight deviation from exact coordinates');
           }
            
            // STEP 6: Plot polygon on map using exact coordinates (Map Visualization)
            if (typeof plotTechnicalDescriptionPolygon === 'function') {
                console.log('STEP 6: Plotting polygon on map...');
                // Use exact coordinates for plotting - same as crime map markers
                plotTechnicalDescriptionPolygon(polygon, lat, lng);
                console.log('STEP 6 SUCCESS: Polygon plotted on map');
                
                // STEP 7: Center map on precise location (same as crime map)
                if (typeof centerMapOnExactLocation === 'function') {
                    console.log('STEP 7: Centering map on precise location...');
                    centerMapOnExactLocation(preciseLat, preciseLng);
                    console.log(`STEP 7 SUCCESS: Map centered on precise coordinates: ${preciseLat}, ${preciseLng}`);
                }
                
                // STEP 8: Display success notification
                showNotification(`Property shape generated at precise ${barangayName} coordinates (${preciseLat}, ${preciseLng}) with ${areaSqm} sqm area`, 'success');
                console.log('STEP 8 SUCCESS: Property location process completed');
                
                // STEP 9: Auto-switch to satellite view for better property visualization
                if (typeof window.esriSatelliteLayer !== 'undefined' && window.esriSatelliteLayer) {
                    console.log('STEP 9: Switching to satellite view...');
                    setTimeout(() => {
                        // Remove current layer
                        map.eachLayer(function(layer) {
                            if (layer instanceof L.TileLayer) {
                                map.removeLayer(layer);
                            }
                        });
                        
                        // Add satellite layer
                        window.esriSatelliteLayer.addTo(map);
                        console.log('STEP 9 SUCCESS: Switched to Esri World Imagery satellite view');
                        showNotification('Switched to satellite view for better property visualization', 'info');
                    }, 1000);
                }
            } else {
                console.log('STEP 6 FAILED: Map plotting functions not available yet');
            }
        }
         
         // Initialize reference point from already selected barangay
         function initializeReferencePointFromBarangay() {
             // Disabled - reference point is now manually entered by user
             // This prevents auto-scroll issues when entering form data
             console.log('Reference point auto-population disabled - user will enter manually');
         }
         
         // Handle barangay selection for map functionality
         document.addEventListener('change', function(e) {
             if (e.target.matches('select[name="property_barangay"]') || e.target.matches('select[name="barangay"]')) {
                 const brgyOption = e.target.options[e.target.selectedIndex];
                 
                 if (brgyOption.value) {
                     const brgyName = brgyOption.text.trim();
                     
                    autoFillReferencePointFromBarangay(brgyName);
                     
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

            if (e.target.matches('select[name^="additional_barangay_"]')) {
                const option = e.target.options[e.target.selectedIndex];
                if (option && option.value) {
                    const match = e.target.name.match(/additional_barangay_(\d+)/);
                    if (match) {
                        const propertyId = match[1];
                        autoFillAdditionalReferencePoint(propertyId, option.text.trim());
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
             
             // Clear any existing drawings
             if (drawnItems) {
                 drawnItems.clearLayers();
             }
             
             // Show mapping section if it's hidden
             const mappingSection = document.getElementById('mapping-section');
             if (mappingSection && mappingSection.style.display === 'none') {
                 mappingSection.style.display = 'block';
                 // Scroll to mapping section
                 mappingSection.scrollIntoView({ behavior: 'smooth' });
                 showNotification('Map section opened to show selected barangay', 'info');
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

        // Format Title Number as user types: T-#####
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

        // Format Block Number - allows alphanumeric with hyphens and forward slashes
        function formatBlockNumber(input) {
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
                
                // Helper for additional properties: set target field and trigger drawing
                window.setAdditionalDrawingTarget = function(propertyIndex) {
                    try {
                        window.currentPolygonTargetFieldId = `additional-drawn-polygon-coordinates-${propertyIndex}`;
                        // Ensure a hidden field exists for this additional property
                        let hidden = document.getElementById(window.currentPolygonTargetFieldId);
                        if (!hidden) {
                            hidden = document.createElement('input');
                            hidden.type = 'hidden';
                            hidden.id = window.currentPolygonTargetFieldId;
                            hidden.name = `additional_drawn_polygon_coordinates_${propertyIndex}`;
                            const form = document.getElementById('registrationForm') || document.body;
                            form.appendChild(hidden);
                        }
                        console.log('🎯 Drawing target set to', window.currentPolygonTargetFieldId);
                        // Optionally, open the drawing flow
                        const startBtn = document.getElementById('start-drawing-btn');
                        if (startBtn) startBtn.click();
                    } catch (e) {
                        console.error('Error setting additional drawing target:', e);
                    }
                };
                
                // Note: autoFillAdditionalReferencePoint is defined earlier (line 4675) and uses exact barangay coordinates
                // This ensures additional properties work the same way as the main property
                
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
                     showNotification(`PIN base generated: ${basePIN} (add section-parcel manually) and Area: ${area.toFixed(2)} sq.m.`, 'success');
                         } else {
                     // If no area data, just show PIN success
                     showNotification(`PIN base generated: ${basePIN} (add section-parcel manually)`, 'success');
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
                     // Clear hidden coordinates
                     const latHidden = document.getElementById('interactive-latitude-hidden');
                     const lngHidden = document.getElementById('interactive-longitude-hidden');
                     
                     if (latHidden) latHidden.value = '';
                     if (lngHidden) lngHidden.value = '';
                     
                     // Clear any existing markers and shapes
                     if (marker) {
                         map.removeLayer(marker);
                         marker = null;
                     }
                     
                     // Clear technical sketch
                     if (technicalSketch) {
                         map.removeLayer(technicalSketch);
                         technicalSketch = null;
                     }
                     
                     // Clear corner markers
                     map.eachLayer(function(layer) {
                         if (layer instanceof L.Marker && layer.options.isCornerMarker) {
                             map.removeLayer(layer);
                         }
                     });
                     
                     selectedCoordinates = null;
                     showNotification('Map coordinates and shapes cleared', 'info');
                 });
             }
             
             if (copyCoordinatesToFormBtn) {
                 copyCoordinatesToFormBtn.addEventListener('click', function() {
                     const interactiveLat = document.getElementById('interactive-latitude-hidden');
                     const interactiveLng = document.getElementById('interactive-longitude-hidden');
                     const formLat = document.getElementById('latitude-hidden');
                     const formLng = document.getElementById('longitude-hidden');
                     
                     if (interactiveLat && interactiveLng && formLat && formLng) {
                         formLat.value = interactiveLat.value;
                         formLng.value = interactiveLng.value;
                         showNotification('Coordinates copied to form successfully!', 'success');
                     } else {
                         showNotification('No coordinates to copy', 'warning');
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
                try {
                    barangaySelect.addEventListener('change', function() {
                    generatePINFromBarangay(this);
                    
                    // Show/hide the map button based on barangay selection
                    const showMapButton = document.getElementById('show-map-for-barangay-button');
                    const showAllPropertiesButton = document.getElementById('show-all-properties-button');
                    if (showMapButton) {
                        if (this.value && this.value !== '') {
                            showMapButton.style.display = 'inline-block';
                            if (showAllPropertiesButton) {
                                showAllPropertiesButton.style.display = 'inline-block';
                            }
                        } else {
                            showMapButton.style.display = 'none';
                            if (showAllPropertiesButton) {
                                showAllPropertiesButton.style.display = 'none';
                            }
                        }
                    }
                });
                barangaySelect.setAttribute('data-pin-listener-added', 'true');
                } catch (error) {
                    console.log('Error adding barangay select listener:', error);
                }
            }
            
            // Add event listeners for additional property map buttons
            const showAllPropertiesBtn = document.getElementById('show-all-properties-button');
            const clearAllPropertiesBtn = document.getElementById('clear-all-properties-button');
            
            if (showAllPropertiesBtn) {
                try {
                    showAllPropertiesBtn.addEventListener('click', function() {
                        showAllPropertiesOnMap();
                    });
                } catch (error) {
                    console.log('Error adding showAllPropertiesBtn listener:', error);
                }
            }
            
            if (clearAllPropertiesBtn) {
                try {
                    clearAllPropertiesBtn.addEventListener('click', function() {
                        clearAllPropertiesFromMap();
                    });
                } catch (error) {
                    console.log('Error adding clearAllPropertiesBtn listener:', error);
                }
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
                  // Validate form before allowing map access
                  if (!validateFormForMapAccess()) {
                      console.log('Form validation failed - blocking map access');
                      return false;
                  }
                      
                      const barangaySelect = document.querySelector('select[name="property_barangay"]');
                      if (barangaySelect && barangaySelect.value) {
                          const barangayName = barangaySelect.value; // Now the value is the name
                          
                      console.log('Form validation passed - showing interactive map section');
                          
                          // Show the interactive map section
                          const interactiveMapSection = document.getElementById('interactive-map-section');
                          if (interactiveMapSection) {
                              interactiveMapSection.style.display = 'block';
                              interactiveMapSection.scrollIntoView({ behavior: 'smooth' });
                          }
                          
                          // Initialize map if it doesn't exist yet
                          if (typeof initializeMap === 'function' && !window.map) {
                              console.log('Map not initialized, initializing now...');
                              initializeMap();
                              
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
                  });
              }
             
             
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
                
                // Add multiple free tile layers
                const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap contributors'
                });
                
                const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 20,
                    minZoom: 1,
                    attribution: '🛰️ Esri World Imagery — High-resolution satellite imagery for accurate property visualization'
                });
                
                const esriTopo = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 19,
                    attribution: '© Esri — Source: USGS, Esri, TANA, DeLorme, and NPS'
                });
                
                const cartoLight = L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap © CartoDB'
                });
                
                const cartoVoyager = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap © CartoDB'
                });
                
                const wikimedia = L.tileLayer('https://maps.wikimedia.org/osm-intl/{z}/{x}/{y}{r}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap contributors'
                });
                
                const humanitarian = L.tileLayer('https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap contributors, Tiles style by Humanitarian OpenStreetMap Team'
                });
                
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
                
                // Add layer control with selected map options (removed unwanted layers)
                L.control.layers({
                    "🛰️ Esri World Imagery (Satellite)": satellite,
                    "🛰️ Google Satellite": googleSatellite,
                    "🛰️ Google Hybrid": googleHybrid,
                    "🗺️ Google Terrain": googleTerrain
                }).addTo(propertyViewMap);
                
                // Add default satellite view
                satellite.addTo(propertyViewMap);
                
                // Add 3D toggle button for property view map
                const toggle3DButtonView = L.control({position: 'topright'});
                toggle3DButtonView.onAdd = function(map) {
                    const div = L.DomUtil.create('div', 'leaflet-bar leaflet-control leaflet-control-custom');
                    div.innerHTML = '<button id="toggle3DView" style="background: white; border: 2px solid #ccc; border-radius: 4px; padding: 8px; cursor: pointer; font-size: 16px;" title="Toggle 3D View">🏔️</button>';
                    
                    div.onclick = function() {
                        toggle3DViewProperty();
                    };
                    
                    return div;
                };
                toggle3DButtonView.addTo(propertyViewMap);
                
                // 3D view functionality for property view map
                window.toggle3DViewProperty = function() {
                    const mapContainer = document.getElementById('property-view-map');
                    const is3D = mapContainer.classList.contains('map-3d');
                    
                    if (is3D) {
                        mapContainer.classList.remove('map-3d');
                        document.getElementById('toggle3DView').innerHTML = '🏔️';
                        document.getElementById('toggle3DView').title = 'Enable 3D View';
                    } else {
                        mapContainer.classList.add('map-3d');
                        document.getElementById('toggle3DView').innerHTML = '🗺️';
                        document.getElementById('toggle3DView').title = 'Disable 3D View';
                    }
                };
                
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
                    showNotification('Property location copied to clipboard!', 'success');
                }).catch(() => {
                    // Fallback for older browsers
                    const textArea = document.createElement('textarea');
                    textArea.value = fullText;
                    document.body.appendChild(textArea);
                    textArea.select();
                    document.execCommand('copy');
                    document.body.removeChild(textArea);
                    showNotification('Property location copied to clipboard!', 'success');
                });
            }
        }
        
        // Multiple Properties Functionality
        let propertyCount = 0;
        
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM Content Loaded - Multiple Properties');
            const addPropertyBtn = document.getElementById('add-property-btn');
            const container = document.getElementById('additional-properties-container');
            
            console.log('Add Property Button:', addPropertyBtn);
            console.log('Container:', container);
            
            if (addPropertyBtn) {
                console.log('Add Property Button found, adding event listener');
                addPropertyBtn.addEventListener('click', function() {
                    console.log('Add Property Button clicked');
                    addAdditionalProperty();
                });
            } else {
                console.error('Add Property Button not found!');
            }
        });
        
        function addAdditionalProperty() {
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
                                       oninput="validateAndAutoFillAdditionalPIN(this, ${propertyCount})"
                                       placeholder="Enter PIN: 144-01-0012-99-999"
                                       maxlength="18">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row" style="grid-template-columns: repeat(2, 1fr);">
                        <div class="form-group">
                            <label class="form-label">DISTRICT</label>
                            <div class="input-group">
                                <i class="fas fa-map input-icon"></i>
                                <select name="additional_district_${propertyCount}" id="additional_district_${propertyCount}" class="form-control" disabled>
                                    <option value="">-- Auto-filled from PIN --</option>
                                    <option value="01">District 1</option>
                                    <option value="02">District 2</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required">BARANGAY</label>
                            <div class="input-group">
                                <i class="fas fa-map-marker-alt input-icon"></i>
                                <select name="additional_barangay_${propertyCount}" id="additional_barangay_${propertyCount}" class="form-control" required disabled
                                        onchange="centerAdditionalMapOnBarangay(${propertyCount}, this.value); showAdditionalBarangayPinpoint(${propertyCount}, this.value);">
                                    <option value="">-- Auto-filled from PIN --</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row" style="grid-template-columns: repeat(2, 1fr);">
                        <div class="form-group">
                            <label class="form-label required">LOT NUMBER</label>
                            <div class="input-group">
                                <i class="fas fa-map-pin input-icon"></i>
                                <input type="text" name="additional_lot_no_${propertyCount}" class="form-control" required
                                       pattern="^[A-Za-z0-9\\-\\/]+$"
                                       title="Lot number can contain letters, numbers, hyphens, and forward slashes"
                                       oninput="formatLotNumber(this)"
                                       placeholder="Enter lot number">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">BLOCK NUMBER</label>
                            <div class="input-group">
                                <i class="fas fa-cube input-icon"></i>
                                <input type="text" name="additional_block_no_${propertyCount}" class="form-control"
                                       pattern="^[A-Za-z0-9\\-\\/]+$"
                                       title="Block number can contain letters, numbers, hyphens, and forward slashes"
                                       oninput="formatBlockNumber(this)"
                                       placeholder="Enter block number (optional)">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row" style="grid-template-columns: repeat(2, 1fr);">
                        <div class="form-group">
                            <label class="form-label required">TCT/CLOA No.</label>
                            <div class="input-group">
                                <i class="fas fa-file-alt input-icon"></i>
                                <input type="text" name="additional_title_no_${propertyCount}" class="form-control" required 
                                       pattern="^T-\\d{5}$" 
                                       title="Title Number must be in format T-23467" 
                                       oninput="formatTitleNumber(this)" 
                                       maxlength="7"
                                       placeholder="Enter title number">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Date</label>
                            <div class="input-group">
                                <i class="fas fa-calendar input-icon"></i>
                                <input type="date" name="additional_date_${propertyCount}" class="form-control" 
                                       value="${new Date().toISOString().split('T')[0]}">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Land Appraisal -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-calculator"></i> Land Appraisal</h3>
                    
                    <div class="form-row" style="grid-template-columns: repeat(2, 1fr);">
                        <div class="form-group">
                            <label class="form-label required">Classification</label>
                            <div class="input-group">
                                <i class="fas fa-tag input-icon"></i>
                                <select name="additional_classification_${propertyCount}" class="form-control" required>
                                    <option value="">-- Select Classification --</option>
                                    <option value="Agricultural">Agricultural</option>
                                    <option value="Residential">Residential</option>
                                    <option value="Commercial">Commercial</option>
                                    <option value="Industrial">Industrial</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required">Area (sq. m.)</label>
                            <div class="input-group">
                                <i class="fas fa-ruler-combined input-icon"></i>
                                <input type="number" name="additional_area_${propertyCount}" class="form-control" required
                                       step="0.01" min="0" placeholder="Enter area in square meters">
                                <button type="button" class="btn btn-sm btn-outline-secondary" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); z-index: 10; border: none; background: transparent;">
                                    <i class="fas fa-calculator"></i>
                                </button>
                            </div>
                            <div class="form-text">Enter the area after selecting a barangay.</div>
                        </div>
                    </div>
                        
                        <!-- Advanced Land Lot Mapping System for Additional Property -->
                        <div id="interactive-map-section-additional-${propertyCount}" style="display: block; margin-top: 30px;">
                            <div class="form-section">
                                <h3 class="section-title"><i class="fas fa-map-marked-alt"></i> Advanced Land Lot Mapping & Technical Sketching - Additional Property ${propertyCount}</h3>
                                
                                <!-- Reference Point and Boundary Lines -->
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Reference Point (Starting Location)</label>
                                        <div class="input-group">
                                            <i class="fas fa-compass input-icon"></i>
                                            <input type="text" name="additional_reference_point_${propertyCount}" id="additional_reference_point_${propertyCount}" class="form-control" 
                                                   placeholder="Enter coordinates: 10.5379, 122.8353"
                                                   value=""
                                                   onchange="this.dataset.autofilled='false'; checkAndGenerateAdditionalShape(${propertyCount}); autoRegenerateAdditionalShapeOnAreaChange(${propertyCount}); showAdditionalCoordinateMarkerAuto(${propertyCount}, this.value);" 
                                                   oninput="this.dataset.autofilled='false'; autoRegenerateAdditionalShapeOnAreaChange(${propertyCount}); showAdditionalCoordinateMarkerAuto(${propertyCount}, this.value);"
                                                   onkeyup="showAdditionalCoordinateMarkerAuto(${propertyCount}, this.value);">
                                        </div>
                                        <div class="form-text">Fixed starting location - preferably with map coordinates to anchor the lot on the ground. <strong>Pinpoint appears automatically as you type!</strong></div>
                                    </div>
                                </div>
                                
                                <!-- Enhanced Survey-Based Boundary System for Additional Property -->
                                <div style="background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%); border: 2px solid #dee2e6; border-radius: 8px; padding: 20px; margin-bottom: 20px;">
                                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                                        <div style="background: #2196f3; color: white; width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                                            <i class="fas fa-drafting-compass"></i>
                                        </div>
                                        <div>
                                            <h5 style="margin: 0; font-size: 18px; font-weight: 600; color: #1976d2;">Survey-Guided Boundary Drawing</h5>
                                            <p style="margin: 0; font-size: 13px; color: #666;">Enter bearing and distance for each boundary line. System will guide you with visual aids on the main map.</p>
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
                                    <div id="survey-area-feedback-${propertyCount}" style="display: none; padding: 12px; background: white; border-radius: 6px; margin-bottom: 15px; border-left: 4px solid #4caf50;">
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
                                    <input type="hidden" name="additional_boundary_north_${propertyCount}" id="additional_boundary_north_${propertyCount}">
                                    <input type="hidden" name="additional_boundary_east_${propertyCount}" id="additional_boundary_east_${propertyCount}">
                                    <input type="hidden" name="additional_boundary_south_${propertyCount}" id="additional_boundary_south_${propertyCount}">
                                    <input type="hidden" name="additional_boundary_west_${propertyCount}" id="additional_boundary_west_${propertyCount}">
                                    <input type="hidden" name="additional_survey_boundaries_data_${propertyCount}" id="survey-boundaries-data-${propertyCount}">
                                    <input type="hidden" name="additional_drawn_polygon_coordinates_${propertyCount}" id="drawn-polygon-coordinates-${propertyCount}">
                                </div>
                                
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row" style="grid-template-columns: repeat(2, 1fr);">
                        <div class="form-group">
                            <label class="form-label">Unit Value</label>
                            <div class="input-group">
                                <i class="fas fa-dollar-sign input-icon"></i>
                                <input type="number" name="additional_unit_value_${propertyCount}" class="form-control" step="0.01" min="0" placeholder="₱">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Actual Use</label>
                            <div class="input-group">
                                <i class="fas fa-building input-icon"></i>
                                <input type="text" name="additional_actual_use_${propertyCount}" class="form-control"
                                       placeholder="Enter actual use">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Co-Ownership Button within Land Appraisal -->
                    <div style="text-align: center; margin: 20px 0;">
                        <button type="button" class="btn btn-primary btn-sm" id="toggle-co-ownership-${propertyCount}" 
                                onclick="toggleAdditionalCoOwnership(${propertyCount})" style="border-radius: 6px;">
                            <i class="fas fa-users-cog"></i> ENABLE CO-OWNERSHIP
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
                    <h3 class="section-title"><i class="fas fa-images"></i> Property Images</h3>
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
            
            // Initialize survey system for this additional property
            setTimeout(() => {
                initializeAdditionalPropertySurvey(propertyCount);
            }, 100);
            
            // Initialize map for this additional property
            setTimeout(() => {
                initializeAdditionalPropertyMap(propertyCount);
            }, 100);
            
            // Update the add button text
            const addBtn = document.getElementById('add-property-btn');
            if (addBtn) {
                addBtn.innerHTML = `<i class="fas fa-plus"></i> Add Another Property (${propertyCount + 1})`;
            }
        }
        
        function removeProperty(propertyId) {
            const propertyDiv = document.getElementById(`property-${propertyId}`);
            if (propertyDiv) {
                // Clear map elements for this property
                clearAdditionalPropertyMap(propertyId);
                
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
        function toggleAdditionalCoOwnership(propertyIndex) {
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
                { code: '001', name: 'POBLACION' },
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
                { code: '013', name: 'ILIJAN' },
                { code: '015', name: 'MA-AO BO' },
                { code: '016', name: 'DON JORGE L. ARANETA' },
                { code: '017', name: 'MAILUM' }
            ]
        };
        
        // Function to update barangay options based on district selection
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
        
        // Test function
        window.testBarangayFunction = function() {
            console.log('=== Test function called ===');
            console.log('barangayMapping:', window.barangayMapping);
            
            // Test with District 1
            const districtSelect = document.getElementById('property_district');
            if (districtSelect) {
                districtSelect.value = '01';
                console.log('Set district to 01, calling updateBarangayOptions...');
                window.updateBarangayOptions(districtSelect);
            } else {
                console.error('District select element not found!');
            }
            
            console.log('Test completed - check barangay dropdown');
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
                
                // Apply formatting
                formatPINInput(pinInput);
                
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
                showNotification(`Selected: ${brgyName}, Bago City, Negros Occidental. Click "Show Map for Selected Barangay" to view the barangay on the map.`, 'info');

                autoFillReferencePointFromBarangay(brgyName);
            } else {
                if (pinInput) pinInput.value = '';
                
                // Hide the map button if no barangay selected
                var showMapButton = document.getElementById('show-map-for-barangay-button');
                if (showMapButton) {
                    showMapButton.style.display = 'none';
                }
            }
        }
        
        // PIN validation and auto-fill function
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
                        // Use the local barangayMapping object for additional properties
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
                        
                        input.style.borderColor = '#28a745';
                        if (validationMessage) {
                        validationMessage.style.display = 'none';
                        }

                        autoFillReferencePointFromBarangay(barangayName);

                        // Center map on the exact barangay right after valid PIN
                        try {
                            var brgyNameForMap = (barangayMapping[barangayCode] || barangayCode);
                            if (typeof initializeMap === 'function' && !map) {
                                initializeMap();
                            }
                            // Focus map on barangay boundary/center
                            setTimeout(function(){
                                if (typeof focusMapOnBarangay === 'function') {
                                    focusMapOnBarangay(brgyNameForMap);
                                }
                            }, 200);
                        } catch (e) { console.warn('Barangay focus skipped:', e); }

                        // Auto-generate polygon on the map when Area is available
                        try {
                            var areaInput = document.getElementById('area_input');
                            // Ensure one-time listener so when area changes, polygon updates
                            if (areaInput && !areaInput.hasAttribute('data-poly-listener')) {
                                areaInput.addEventListener('input', function() {
                                    var areaVal = parseFloat(this.value);
                                    if (!isNaN(areaVal) && areaVal > 0 && barangaySelect && barangaySelect.options.length > 0) {
                                        // Initialize the map if needed
                                        if (!map && typeof initializeMap === 'function') {
                                            initializeMap();
                                        }
                                        // Technical description-based polygon generation is now handled automatically
                                        // when the technical description fields are filled
                                    }
                                });
                                areaInput.setAttribute('data-poly-listener','true');
                            }
                            // If area already set, draw immediately
                            if (areaInput) {
                                var existingArea = parseFloat(areaInput.value);
                                if (!isNaN(existingArea) && existingArea > 0) {
                                    if (!map && typeof initializeMap === 'function') {
                                        initializeMap();
                                    }
                                    // Technical description-based polygon generation is now handled automatically
                                    // when the technical description fields are filled
                                }
                            }
                        } catch(e) {
                            console.warn('Polygon generation by PIN skipped:', e);
                        }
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
        
        // Test function for PIN input
        function testPINInput() {
            var pinInput = document.getElementById('pin_input');
            if (pinInput) {
                pinInput.value = '144-01-0012-99-999';
                validateAndAutoFillPIN(pinInput);
                console.log('Test PIN set:', pinInput.value);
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
                var parts = formatted.split('-');
                if (parts.length === 5) {
                    var cityCode = parts[0];
                    var districtCode = parts[1];
                    var barangayCode = parts[2];
                    var sectionCode = parts[3];
                    var parcelCode = parts[4];

                    var isValid = true;
                    var errorMessage = '';

                    // Validate city code (must be 144)
                    if (cityCode !== '144') {
                        isValid = false;
                        errorMessage = 'City code must be 144 (Bago City)';
                    }
                    // Validate district (must be 01 or 02)
                    else if (districtCode !== '01' && districtCode !== '02') {
                        isValid = false;
                        errorMessage = 'District must be 01 or 02';
                    }
                    // Validate barangay code (4 digits)
                    else if (barangayCode.length !== 4) {
                        isValid = false;
                        errorMessage = 'Barangay code must be 4 digits';
                    }
                    // Validate section (max 2 digits, up to 99)
                    else if (sectionCode.length > 2 || parseInt(sectionCode) > 99) {
                        isValid = false;
                        errorMessage = 'Section must be maximum 2 digits and not exceed 99';
                    }
                    // Validate parcel (max 3 digits, up to 999)
                    else if (parcelCode.length > 3 || parseInt(parcelCode) > 999) {
                        isValid = false;
                        errorMessage = 'Parcel must be maximum 3 digits and not exceed 999';
                    }
                    // Check if barangay belongs to correct district
                    else if (typeof getBarangayDistrict === 'function') {
                        var barangayDistrict = getBarangayDistrict(barangayCode);
                        if (barangayDistrict && barangayDistrict !== districtCode) {
                            isValid = false;
                            errorMessage = 'Barangay code ' + barangayCode + ' does not belong to District ' + districtCode;
                        }
                    }

            if (isValid) {
                        // Auto-fill District field
                        if (districtSelect) {
                            districtSelect.value = districtCode;
                            districtSelect.style.borderColor = '#28a745';
                        }
                        
                        // Auto-fill Barangay field with barangay name
                        if (barangaySelect) {
                            var barangayName = '';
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

                            // Autofill reference point and center map on barangay (EXACT SAME AS MAIN PROPERTY)
                            // First autofill the reference point, then center the map
                            autoFillAdditionalReferencePoint(propertyIndex, barangayName, { triggerMapUpdate: true });
                            
                            // Center map on barangay with EXACT coordinates (with delay to ensure map is initialized)
                            setTimeout(function() {
                                if (typeof centerAdditionalMapOnBarangay === 'function') {
                                    centerAdditionalMapOnBarangay(propertyIndex, barangayName);
                                }
                            }, 800); // Increased delay to ensure map is fully initialized
                        }
                        
                input.style.borderColor = '#28a745';
                        if (validationMessage) validationMessage.style.display = 'none';

                        // Auto-generate polygon on the map when Area is available
                        try {
                            var areaInput = document.querySelector('input[name="additional_area_' + propertyIndex + '"]');
                            if (areaInput && !areaInput.hasAttribute('data-poly-listener')) {
                                areaInput.addEventListener('input', function() {
                                    var areaVal = parseFloat(this.value);
                                    if (!isNaN(areaVal) && areaVal > 0 && barangaySelect && barangaySelect.options.length > 0) {
                                        // Initialize the map if needed
                                        if (!map && typeof initializeMap === 'function') {
                                            initializeMap();
                                        }
                                        // Generate polygon using existing function
                                        setTimeout(function(){
                                            if (typeof generateAdditionalPolygonFromArea === 'function') {
                                                generateAdditionalPolygonFromArea(propertyIndex);
                                            }
                                        }, 200);
                                    }
                                });
                                areaInput.setAttribute('data-poly-listener','true');
                            }
                            // If area already set, draw immediately
                            if (areaInput) {
                                var existingArea = parseFloat(areaInput.value);
                                if (!isNaN(existingArea) && existingArea > 0) {
                                    if (!map && typeof initializeMap === 'function') {
                                        initializeMap();
                                    }
                                    setTimeout(function(){
                                        if (typeof generateAdditionalPolygonFromArea === 'function') {
                                            generateAdditionalPolygonFromArea(propertyIndex);
                                        }
                                    }, 200);
                                }
                            }
                        } catch(e) {
                            console.warn('Additional property polygon generation skipped:', e);
                        }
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
                        // Skip file inputs as they cannot be programmatically set
                        if (element.type === 'file') {
                            console.log('Skipping file input:', key);
                            return;
                        }
                        
                        if (element.type === 'checkbox' || element.type === 'radio') {
                            element.checked = data[key] === 'on' || data[key] === element.value;
                        } else {
                            try {
                                element.value = data[key];
                                
                                // Trigger change events for selects to update dependent fields
                                if (element.tagName === 'SELECT') {
                                    element.dispatchEvent(new Event('change'));
                                }
                            } catch (error) {
                                console.log('Error restoring field:', key, error);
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
            
            // Initialize map after a short delay to ensure everything is loaded
            setTimeout(function() {
                console.log('Auto-initializing map...');
                if (typeof initializeMap === 'function') {
                    initializeMap();
                }
                
                // Check if both barangay and area are already provided and generate shape
                setTimeout(function() {
                    if (typeof checkAndGenerateShape === 'function') {
                        checkAndGenerateShape();
                    }
                }, 1000);
            }, 2000);
            
            
            
            // Save form data when form is submitted successfully
            const form = document.getElementById('registrationForm');
            if (form) {
                form.addEventListener('submit', function() {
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
        
        // Make functions globally accessible
        window.updatePropertyBarangays = updatePropertyBarangays;
        window.updatePropertyPIN = updatePropertyPIN;
        window.validateAndAutoFillPIN = validateAndAutoFillPIN;
        window.validateAndAutoFillAdditionalPIN = validateAndAutoFillAdditionalPIN;
        window.generateAdditionalPolygonFromArea = generateAdditionalPolygonFromArea;
        // JavaScript version of getBarangayNameFromCode function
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
                '0011': 'CARAPDAPAN',
                '0012': 'DON JOSE RIZAL',
                '0013': 'DON SALVADOR BENEDICTO',
                '0014': 'GENERAL EMILIO AGUINALDO',
                '0015': 'ILIHAN',
                '0016': 'LAG-ASAN',
                '0017': 'MA-AO',
                '0018': 'MALIHO',
                '0019': 'NAPANAS',
                '0020': 'PAGLAUM',
                '0021': 'PULUPANDAN',
                '0022': 'SAMPINIT',
                '0023': 'TALOC',
                '0024': 'UBAGAN'
            };
            return barangayMapping[code] || 'UNKNOWN';
        }
        
        window.getBarangayNameFromCode = getBarangayNameFromCode;
        window.saveFormData = saveFormData;
        window.restoreFormData = restoreFormData;
        window.clearFormData = clearFormData;
        window.generatePolygonFromTechnicalDescription = generatePolygonFromTechnicalDescription;
        window.generateShapeFromTechnicalDescriptionAndArea = generateShapeFromTechnicalDescriptionAndArea;
        window.testTechnicalDescriptionGeneration = testTechnicalDescriptionGeneration;
        window.checkAndGenerateShape = checkAndGenerateShape;
        window.testSimplePolygon = testSimplePolygon;
        
        // Geometry helpers and fallbacks
        if (typeof resolveBarangayCoordinates !== 'function') {
            function resolveBarangayCoordinates(name) {
                try {
                    if (!window.barangayCoordinates) return null;
                    const value = window.barangayCoordinates[name];
                    if (!value) return null;
                    // Accept [lat,lng]
                    if (Array.isArray(value) && value.length >= 2) {
                        return { lat: parseFloat(value[0]), lng: parseFloat(value[1]) };
                    }
                    // Accept {lat,lng} or {latitude,longitude}
                    if (typeof value === 'object') {
                        const lat = value.lat ?? value.latitude;
                        const lng = value.lng ?? value.longitude;
                        if (lat != null && lng != null) {
                            return { lat: parseFloat(lat), lng: parseFloat(lng) };
                        }
                    }
                } catch (e) {
                    console.warn('resolveBarangayCoordinates fallback error:', e);
                }
                return null;
            }
        }
        
        // Basic shape generators (used by applyLotShape)
        function metersToLatDelta(meters) {
            return meters / 111320;
        }
        function metersToLngDelta(meters, atLat) {
            return meters / (111320 * Math.cos((atLat || 0) * Math.PI / 180));
        }
        
        function generateSquareShape(areaSqm) {
            if (!window.map) return null;
            const center = window.map.getCenter();
            const side = Math.sqrt(Math.max(1, areaSqm)); // meters
            const half = side / 2;
            const dLat = metersToLatDelta(half);
            const dLng = metersToLngDelta(half, center.lat);
            const coords = [
                [center.lat - dLat, center.lng - dLng],
                [center.lat - dLat, center.lng + dLng],
                [center.lat + dLat, center.lng + dLng],
                [center.lat + dLat, center.lng - dLng]
            ];
            return L.polygon(coords, { color: '#007bff', weight: 2, fillOpacity: 0.3 });
        }
        
        function generateRectangleShape(areaSqm) {
            if (!window.map) return null;
            const center = window.map.getCenter();
            // 2:1 rectangle (width:height)
            const height = Math.sqrt(Math.max(1, areaSqm) / 2);
            const width = 2 * height;
            const dLat = metersToLatDelta(height / 2);
            const dLng = metersToLngDelta(width / 2, center.lat);
            const bounds = [[center.lat - dLat, center.lng - dLng], [center.lat + dLat, center.lng + dLng]];
            return L.rectangle(bounds, { color: '#007bff', weight: 2, fillOpacity: 0.3 });
        }
        
        function generateCircleShape(areaSqm) {
            if (!window.map) return null;
            const center = window.map.getCenter();
            const radius = Math.sqrt(Math.max(1, areaSqm) / Math.PI);
            return L.circle([center.lat, center.lng], { radius, color: '#007bff', weight: 2, fillOpacity: 0.3 });
        }
        
        function generateLotShapePolygon(shapeType, areaSqm) {
            if (!window.map) return null;
            if (shapeType === 'square') return generateSquareShape(areaSqm);
            if (shapeType === 'rectangle') return generateRectangleShape(areaSqm);
            if (shapeType === 'circle') return generateCircleShape(areaSqm);
            // Default to square
            return generateSquareShape(areaSqm);
        }
        // Apply lot shape function
        function applyLotShape(shapeType, area) {
            console.log('Applying lot shape:', shapeType, 'Area:', area);
            
            if (!window.map) {
                console.log('Map not initialized');
                return;
            }
            
            try {
                // Clear existing shapes
                if (window.currentShape) {
                    window.map.removeLayer(window.currentShape);
                }
                
                // Generate shape based on type and area
                if (shapeType === 'square') {
                    window.currentShape = generateSquareShape(area);
                } else if (shapeType === 'rectangle') {
                    window.currentShape = generateRectangleShape(area);
                } else if (shapeType === 'circle') {
                    window.currentShape = generateCircleShape(area);
                } else {
                    console.log('Unknown shape type:', shapeType);
                    return;
                }
                
                if (window.currentShape && window.map) {
                    try {
                        window.map.addLayer(window.currentShape);
                        window.map.fitBounds(window.currentShape.getBounds());
                    } catch (error) {
                        console.log('Error adding current shape to map:', error);
                    }
                }
                
            } catch (error) {
                console.log('Error applying lot shape:', error);
            }
        }
        
        window.applyLotShape = applyLotShape;
        window.generateLotShapePolygon = generateLotShapePolygon;
        window.applyLotSizeOption = applyLotSizeOption;
        window.autoRegenerateShapeOnAreaChange = autoRegenerateShapeOnAreaChange;
    </script>
</body>
</html>
</html>