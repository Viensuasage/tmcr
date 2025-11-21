<?php
session_start();
require 'db_connect.php';

// Handle correction data from declined registration
$correction_data = null;
if (isset($_GET['correction_id']) && !empty($_GET['correction_id'])) {
    try {
        $correction_id = (int)$_GET['correction_id'];
        $stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE id = ? AND status = 'declined'");
        $stmt->execute([$correction_id]);
        $correction_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        
        if ($correction_data) {
            // Fetch co-owners if any
            $co_owners_stmt = $pdo->prepare("SELECT * FROM co_owners WHERE registration_id = ?");
            $co_owners_stmt->execute([$correction_id]);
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
    return isset($barangayDistrictMapping[$barangayCode]) ? $barangayDistrictMapping[$barangayCode] : '01';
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
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS owner_id_image VARCHAR(255)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS city_text VARCHAR(255)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS barangay_text VARCHAR(255)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS property_barangay VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS property_barangay_text VARCHAR(255)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS tct_cloa_no VARCHAR(100)");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS unit_value DECIMAL(15,2) DEFAULT 0");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS total_land_value DECIMAL(15,2) DEFAULT 0");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS drawn_polygon_coordinates TEXT");
     $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS survey_boundaries_data TEXT");
 } catch (PDOException $e) {
     // Column might already exist, ignore error
 }

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $errors = [];
    $success = false;
    
    // Check if this is a correction submission
    $correction_id = isset($_POST['correction_id']) ? (int)$_POST['correction_id'] : null;
    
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
    $kind_of_property = 'machinery'; // Fixed for machinery registration (lowercase to match map_view.php)
    $classification = $_POST['classification'] ?? '';
    $barangay = getBarangayCodeFromName($_POST['barangay'] ?? '');
    $area = floatval($_POST['area'] ?? 0);
    $unit_value = floatval($_POST['unit_value'] ?? 0);
    $total_machinery_value = $area * $unit_value;
    $actual_use = trim($_POST['actual_use'] ?? '');
    
     $latitude = trim($_POST['latitude'] ?? $_POST['latitude-hidden'] ?? '');
     $longitude = trim($_POST['longitude'] ?? $_POST['longitude-hidden'] ?? '');
     // ⭐ EXACT SAME AS land_registration.php line 277-278
     $drawn_polygon_coordinates = trim($_POST['drawn_polygon_coordinates'] ?? '');
     $survey_boundaries_data = trim($_POST['survey_boundaries_data'] ?? '');
     
     // ⭐ DEBUG: Log what was received from POST (EXACT SAME AS land_registration.php line 280-286)
     error_log("=== MACHINERY REGISTRATION - RECEIVED FROM FORM POST ===");
     error_log("kind_of_property: machinery");
     error_log("drawn_polygon_coordinates: " . ($drawn_polygon_coordinates ? 'HAS DATA (' . strlen($drawn_polygon_coordinates) . ' chars)' : 'EMPTY'));
     if ($drawn_polygon_coordinates) {
         error_log("First 100 chars: " . substr($drawn_polygon_coordinates, 0, 100));
         // Try to decode to verify it's valid JSON
         $testDecode = json_decode($drawn_polygon_coordinates, true);
         if (json_last_error() === JSON_ERROR_NONE && is_array($testDecode)) {
             error_log("✅ Valid JSON array with " . count($testDecode) . " points");
         } else {
             error_log("❌ Invalid JSON: " . json_last_error_msg());
         }
     } else {
         error_log("⚠️ WARNING: drawn_polygon_coordinates is EMPTY - polygon will NOT be saved");
     }
     error_log("survey_boundaries_data: " . ($survey_boundaries_data ? 'HAS DATA (' . strlen($survey_boundaries_data) . ' chars)' : 'EMPTY'));
     error_log("===================================");
     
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
     
     // Track if coordinates were user-provided (not auto-generated)
     $coordinates_user_provided = false;
     $original_latitude = $latitude;
     $original_longitude = $longitude;
     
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
             $coordinates_user_provided = false; // Auto-generated
         } else {
             // Default to Bago City center
             $latitude = 10.5379;
             $longitude = 122.8353;
             error_log("Using default Bago City coordinates: $latitude, $longitude");
             $coordinates_user_provided = false; // Auto-generated
         }
     } else {
         // Coordinates were provided in POST - mark as user-provided
         $coordinates_user_provided = true;
         error_log("Coordinates provided by user: $latitude, $longitude");
     }
    
    // Validate polygon coordinates for duplicates (if provided)
    // If polygon is drawn, prioritize polygon validation over point validation
    if (empty($errors) && !empty($drawn_polygon_coordinates)) {
        require_once 'validate_coordinates.php';
        $polygonValidation = validatePolygonCoordinates($drawn_polygon_coordinates);
        
        if ($polygonValidation['exists']) {
            $errors[] = $polygonValidation['message'];
        }
    }
    
    // Validate point coordinates for duplicates ONLY if:
    // 1. No polygon was drawn
    // 2. Coordinates were user-provided (not auto-generated from barangay)
    // This prevents false positives from auto-generated coordinates
    if (empty($errors) && empty($drawn_polygon_coordinates) && $coordinates_user_provided && !empty($latitude) && !empty($longitude)) {
        require_once 'validate_coordinates.php';
        $coordinate_validation = validatePropertyCoordinates($latitude, $longitude);
        
        if ($coordinate_validation['exists']) {
            $errors[] = "This location is already registered.";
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
    if (empty($tct_cloa_no)) $errors[] = "TCT/CLOA Number is required";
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
    
    // Handle image uploads
    $uploaded_images = [];
    
    // CRITICAL DEBUG: Log FILES array to see what's being received (same as land_registration.php)
    error_log("=== PROPERTY IMAGES UPLOAD DEBUG (MACHINERY) ===");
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
                        // CRITICAL: Verify file was actually saved before adding to array (same as land_registration.php)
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
                    error_log("❌ ERROR: Invalid file type or size for: " . $_FILES['property_images']['name'][$i]);
                }
            } else {
                error_log("⚠️ File $i upload error code: " . $_FILES['property_images']['error'][$i]);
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
    
    // CRITICAL: Encode JSON immediately after upload (EXACT SAME AS BUILDING REGISTRATION - no flags)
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
    
    // Handle ID image upload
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
                // CRITICAL: Verify file was actually saved before using (same as land_registration.php)
                if (file_exists($upload_path) && filesize($upload_path) > 0) {
                    // Verify image integrity and quality
                    $imageInfo = getimagesize($upload_path);
                    if ($imageInfo !== false) {
                        // Image is valid and readable
                        $uploaded_id_image = $upload_path;
                        error_log("✅ ID image SAVED: {$upload_path} (Size: " . filesize($upload_path) . " bytes)");
                        error_log("Image dimensions: {$imageInfo[0]}x{$imageInfo[1]}, Type: {$imageInfo['mime']}");
                    } else {
                        // Image is corrupted
                        unlink($upload_path); // Delete corrupted file
                        $errors[] = "Uploaded ID image is corrupted or unreadable. Please try again with a clear photo.";
                        error_log("❌ ERROR: ID image corrupted after upload: $upload_path");
                    }
                } else {
                    $errors[] = "ID image file was moved but verification failed: " . $upload_path;
                    error_log("❌ ERROR: ID image file moved but not found or empty: $upload_path");
                }
            } else {
                $errors[] = "Failed to upload ID image";
                error_log("❌ ERROR: move_uploaded_file failed for ID image");
                error_log("   Temp: " . $_FILES['id_image']['tmp_name']);
                error_log("   Dest: $upload_path");
            }
        } else {
            $errors[] = "Invalid ID image file (Max 5MB, JPG/PNG/GIF only)";
        }
    }
    
    // Debug: Log ID image upload results
    error_log("=== ID IMAGE UPLOAD PROCESSING ===");
    error_log("ID image uploaded: " . ($uploaded_id_image ? 'YES' : 'NO'));
    error_log("ID image path: " . ($uploaded_id_image ?: 'NULL'));
    error_log("ID image file error: " . ($_FILES['id_image']['error'] ?? 'No file'));
    error_log("==================================");
    
    // Handle Owner ID image upload
    $uploaded_owner_id_image = null;
    if (isset($_FILES['owner_id_image']) && $_FILES['owner_id_image']['error'] === UPLOAD_ERR_OK) {
        $owner_id_upload_dir = 'uploads/owner_id_images/';
        if (!file_exists($owner_id_upload_dir)) {
            mkdir($owner_id_upload_dir, 0777, true);
        }
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $file_type = $_FILES['owner_id_image']['type'];
        $file_size = $_FILES['owner_id_image']['size'];
        
        if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
            $file_extension = pathinfo($_FILES['owner_id_image']['name'], PATHINFO_EXTENSION);
            $new_filename = 'owner_id_' . uniqid() . '_' . time() . '.' . $file_extension;
            $upload_path = $owner_id_upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['owner_id_image']['tmp_name'], $upload_path)) {
                // CRITICAL: Verify file was actually saved before using (same as land_registration.php)
                if (file_exists($upload_path) && filesize($upload_path) > 0) {
                    $imageInfo = getimagesize($upload_path);
                    if ($imageInfo !== false) {
                        $uploaded_owner_id_image = $upload_path;
                        error_log("✅ Owner ID image SAVED: {$upload_path} (Size: " . filesize($upload_path) . " bytes)");
                        error_log("Image dimensions: {$imageInfo[0]}x{$imageInfo[1]}, Type: {$imageInfo['mime']}");
                    } else {
                        unlink($upload_path);
                        $errors[] = "Uploaded Owner ID image is corrupted or unreadable. Please try again with a clear photo.";
                        error_log("❌ ERROR: Owner ID image corrupted after upload: $upload_path");
                    }
                } else {
                    $errors[] = "Owner ID image file was moved but verification failed: " . $upload_path;
                    error_log("❌ ERROR: Owner ID image file moved but not found or empty: $upload_path");
                }
            } else {
                $errors[] = "Failed to upload Owner ID image";
                error_log("❌ ERROR: move_uploaded_file failed for Owner ID image");
                error_log("   Temp: " . $_FILES['owner_id_image']['tmp_name']);
                error_log("   Dest: $upload_path");
            }
        } else {
            $errors[] = "Invalid Owner ID image file (Max 5MB, JPG/PNG/GIF only)";
        }
    }
    
    // Debug: Log Owner ID image upload results
    error_log("=== OWNER ID IMAGE UPLOAD PROCESSING ===");
    error_log("Owner ID image uploaded: " . ($uploaded_owner_id_image ? 'YES' : 'NO'));
    error_log("Owner ID image path: " . ($uploaded_owner_id_image ?: 'NULL'));
    error_log("Owner ID image file error: " . ($_FILES['owner_id_image']['error'] ?? 'No file'));
    error_log("=========================================");
    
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
                        
                        $ocrResult = $enhancedProcessor->processID($uploaded_id_image, $formData);
                        error_log("Machinery Registration Enhanced OCR Result: " . json_encode($ocrResult));
                        
                        // ID validation removed for form submission - ID is processed and stored but doesn't block registration
                        // Validation still available via "Validate ID" button for user verification
                        if ($ocrResult['success'] && $ocrResult['validation']) {
                            $validation = $ocrResult['validation'];
                            error_log("✅ Machinery Registration: ID processed and stored (validation not enforced during submission)");
                            error_log("ID Validation Result: " . ($validation['overall_match'] ? 'MATCH' : 'NO MATCH') . " (informational only)");
                        } else {
                            error_log("⚠️ Machinery Registration: ID processing completed with warnings (submission allowed)");
                        }
                    } catch (Exception $e) {
                        error_log("Machinery Registration OCR processing exception: " . $e->getMessage() . " (submission allowed)");
                    }
        }
    }
     
     // Validate additional properties PIN
     foreach ($additional_properties as $index => $property) {
         $additional_pin = $property['pin'];
         if (!empty($additional_pin)) {
             // PIN format validation: 144-01/02-0012-99-999
             $pinPattern = '/^144-(\d{2})-(\d{4})-(\d{1,2})-(\d{1,3})$/';
             if (!preg_match($pinPattern, $additional_pin, $matches)) {
                 $errors[] = "Additional Property {$index}: Invalid PIN format. Use 144-01-0012-99-999";
             } else {
                 $districtCode = $matches[1];
                 $barangayCode = $matches[2];
                 $sectionCode = $matches[3];
                 $parcelCode = $matches[4];
                 
                 // Validate district (must be 01 or 02)
                 if ($districtCode !== '01' && $districtCode !== '02') {
                     $errors[] = "Additional Property {$index}: District must be 01 or 02";
                 }
                 // Validate barangay code (4 digits)
                 else if (strlen($barangayCode) !== 4) {
                     $errors[] = "Additional Property {$index}: Barangay code must be 4 digits";
                 }
                 // Validate section (max 2 digits, up to 99)
                 else if (strlen($sectionCode) > 2 || intval($sectionCode) > 99) {
                     $errors[] = "Additional Property {$index}: Section must be maximum 2 digits and not exceed 99";
                 }
                 // Validate parcel (max 3 digits, up to 999)
                 else if (strlen($parcelCode) > 3 || intval($parcelCode) > 999) {
                     $errors[] = "Additional Property {$index}: Parcel must be maximum 3 digits and not exceed 999";
                 }
                 // Check if barangay belongs to correct district
                 else {
                     $barangayDistrict = getBarangayDistrict($barangayCode);
                     if ($barangayDistrict && $barangayDistrict !== $districtCode) {
                         $errors[] = "Additional Property {$index}: Barangay code {$barangayCode} does not belong to District {$districtCode}";
                     }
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
                 }
             }
         }
     }
    
    if (empty($errors)) {
        try {
            if ($correction_id) {
                // Update existing registration for correction
                // ⭐ LOG POLYGON DATA BEING UPDATED (same as INSERT)
                error_log("=== UPDATING MACHINERY REGISTRATION (CORRECTION) ===");
                error_log("Correction ID: " . $correction_id);
                error_log("drawn_polygon_coordinates being updated: " . ($drawn_polygon_coordinates ? 'HAS DATA (' . strlen($drawn_polygon_coordinates) . ' chars)' : 'EMPTY'));
                if ($drawn_polygon_coordinates) {
                    error_log("   Preview: " . substr($drawn_polygon_coordinates, 0, 150));
                    error_log("   ⭐ THIS POLYGON WILL BE SAVED TO DATABASE");
                    error_log("   ⭐ THIS POLYGON WILL APPEAR IN map_view.php AFTER ADMIN APPROVAL");
                } else {
                    error_log("   ⚠️ WARNING: No polygon coordinates - registration will be updated without drawn shape");
                }
                error_log("kind_of_property: " . $kind_of_property);
                error_log("PIN: " . $pin);
                error_log("Status: pending (will change to 'approved' after admin review)");
                error_log("=========================================================");
                
                // Get existing data to merge images (same as land_registration.php)
                $existing_data = null;
                $get_existing = $pdo->prepare("SELECT property_images, id_image, owner_id_image FROM pending_registrations WHERE id = ?");
                $get_existing->execute([$correction_id]);
                $existing_data = $get_existing->fetch(PDO::FETCH_ASSOC);
                
                // Merge existing property images with new uploads (same as land_registration.php)
                $final_images_array = [];
                if ($existing_data && !empty($existing_data['property_images'])) {
                    try {
                        $existing_images = json_decode($existing_data['property_images'], true);
                        if (is_array($existing_images)) {
                            $final_images_array = $existing_images;
                            error_log("Found " . count($existing_images) . " existing property images");
                        }
                    } catch (Exception $e) {
                        error_log("Error parsing existing images: " . $e->getMessage());
                        $final_images_array = [];
                    }
                }
                
                // Get list of existing images to keep from POST (user may have removed some)
                if (isset($_POST['existing_property_images']) && $_POST['existing_property_images'] !== '') {
                    try {
                        $existing_images_to_keep = json_decode($_POST['existing_property_images'], true);
                        if (is_array($existing_images_to_keep)) {
                            $final_images_array = $existing_images_to_keep;
                            error_log("User specified to keep " . count($existing_images_to_keep) . " existing images");
                        }
                    } catch (Exception $e) {
                        error_log("Error parsing existing_property_images from POST: " . $e->getMessage());
                    }
                }
                
                // Add newly uploaded images to the array
                if (!empty($uploaded_images)) {
                    $new_images = [];
                    foreach ($uploaded_images as $img) {
                        if (is_array($img)) {
                            $new_images[] = $img['path'];
                        } else {
                            $new_images[] = $img;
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
                
                // Convert to JSON for storage
                $final_images_json = json_encode($final_images_array, JSON_UNESCAPED_SLASHES);
                
                // Verify JSON encoding was successful
                if (json_last_error() !== JSON_ERROR_NONE) {
                    error_log("❌ ERROR: JSON encoding failed for property_images: " . json_last_error_msg());
                    $final_images_json = '[]';
                }
                
                // Handle ID image: only update if new one uploaded, otherwise keep existing
                if (empty($uploaded_id_image)) {
                    if ($existing_data && !empty($existing_data['id_image'])) {
                        $final_id_image = $existing_data['id_image'];
                        error_log("Keeping existing ID image: " . $final_id_image);
                    } else {
                        $final_id_image = null;
                    }
                } else {
                    $final_id_image = $uploaded_id_image;
                    error_log("Using new ID image: " . $final_id_image);
                }
                
                // Handle Owner ID image: only update if new one uploaded, otherwise keep existing
                if (empty($uploaded_owner_id_image)) {
                    if ($existing_data && !empty($existing_data['owner_id_image'])) {
                        $final_owner_id_image = $existing_data['owner_id_image'];
                        error_log("Keeping existing Owner ID image: " . $final_owner_id_image);
                    } else {
                        $final_owner_id_image = null;
                    }
                } else {
                    $final_owner_id_image = $uploaded_owner_id_image;
                    error_log("Using new Owner ID image: " . $final_owner_id_image);
                }
                
                error_log("=== UPDATE IMAGE MERGE ===");
                error_log("Registration ID: " . $correction_id);
                error_log("Existing images in DB: " . ($existing_data['property_images'] ?? 'none'));
                error_log("New images uploaded: " . count($uploaded_images));
                error_log("Final images count: " . count($final_images_array));
                error_log("Final images JSON: " . substr($final_images_json, 0, 200));
                error_log("ID image: " . ($final_id_image ?: 'NULL'));
                error_log("Owner ID image: " . ($final_owner_id_image ?: 'NULL'));
                error_log("============================");
                
                $stmt = $pdo->prepare("UPDATE pending_registrations SET 
                    fname = ?, mname = ?, lname = ?, email = ?, address = ?, 
                    pin = ?, lot_no = ?, block_no = ?, tct_cloa_no = ?, kind_of_property = ?, classification = ?,
                    district = ?, barangay = ?, area = ?, actual_use = ?, boundaries = ?, latitude = ?, longitude = ?, 
                    co_owners = ?, additional_properties = ?, region = ?, province = ?, city = ?, 
                    street_address = ?, region_text = ?, province_text = ?, city_text = ?, barangay_text = ?,
                    property_barangay = ?, property_barangay_text = ?, unit_value = ?, total_land_value = ?,
                    property_images = ?, id_image = ?, owner_id_image = ?, drawn_polygon_coordinates = ?, survey_boundaries_data = ?, status = 'pending', 
                    admin_remarks = NULL, processed_at = NULL, processed_by = NULL
                    WHERE id = ?");
                
                // ⭐ EXACT SAME AS land_registration.php line 1115-1116
                $drawn_polygon_coordinates = $drawn_polygon_coordinates ?? null;
                $survey_boundaries_data = $survey_boundaries_data ?? null;
                
                $stmt->execute([
                    $fname, $mname, $lname, $email, $address,
                    $pin, $lot_no, $block_no, $tct_cloa_no, $kind_of_property, $classification,
                    $_POST['district'] ?? '', $barangay, $area, $actual_use, $boundaries, $latitude, $longitude, $co_owners_json, $additional_properties_json,
                    $region, $province, $city, $street_address, $region_text, $province_text, $city_text, $barangay_text,
                    $property_barangay, $property_barangay_text, $unit_value, $total_machinery_value,
                    $final_images_json, $final_id_image, $final_owner_id_image, $drawn_polygon_coordinates, $survey_boundaries_data, $correction_id
                ]);
                
                $success = true;
                $registration_id = $correction_id;
                
                error_log("✅✅✅ MACHINERY REGISTRATION UPDATED SUCCESSFULLY (CORRECTION)");
                error_log("   Registration ID: " . $registration_id);
                error_log("   PIN: " . $pin);
                error_log("   Polygon coordinates saved: " . ($drawn_polygon_coordinates ? 'YES' : 'NO'));
                if ($drawn_polygon_coordinates) {
                    error_log("   ⭐ After admin approval, this polygon will automatically appear in map_view.php");
                }
                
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
                    submitted_by_owner_id, property_images, id_image, owner_id_image, drawn_polygon_coordinates, survey_boundaries_data, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                // ⭐ EXACT SAME AS land_registration.php - Ensure images are properly set before INSERT
                // uploaded_images_json should already be set above (after upload, line 528)
                // Check if variable exists - if not, it might be out of scope
                if (!isset($uploaded_images_json)) {
                    error_log("❌ CRITICAL ERROR: uploaded_images_json is NOT SET in INSERT scope!");
                    error_log("   This means the variable is out of scope or was never initialized");
                    // Try to get it from the array
                    if (isset($uploaded_images) && is_array($uploaded_images)) {
                        $uploaded_images_json = json_encode($uploaded_images, JSON_UNESCAPED_SLASHES);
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
                    $uploaded_images_json = json_encode($uploaded_images, JSON_UNESCAPED_SLASHES);
                    error_log("   Re-encoded to: " . $uploaded_images_json);
                }
                
                // uploaded_id_image should already be set above (after upload, line 538+)
                if (!isset($uploaded_id_image)) {
                    error_log("⚠️ WARNING: uploaded_id_image was not set, using null");
                    $uploaded_id_image = null;
                }
                
                // uploaded_owner_id_image should already be set above (after upload, line 586+)
                if (!isset($uploaded_owner_id_image)) {
                    error_log("⚠️ WARNING: uploaded_owner_id_image was not set, using null");
                    $uploaded_owner_id_image = null;
                }
                
                // CRITICAL LOGGING before INSERT (same as land_registration.php)
                error_log("=== BEFORE INSERT - FINAL CHECK (MACHINERY) ===");
                error_log("uploaded_images_json (already encoded): " . $uploaded_images_json);
                error_log("uploaded_images_json length: " . strlen($uploaded_images_json));
                error_log("uploaded_images_json is empty: " . (empty($uploaded_images_json) ? 'YES' : 'NO'));
                error_log("uploaded_images_json === '[]': " . ($uploaded_images_json === '[]' ? 'YES' : 'NO'));
                error_log("uploaded_images array count: " . count($uploaded_images));
                error_log("uploaded_images array: " . print_r($uploaded_images, true));
                error_log("uploaded_id_image: " . ($uploaded_id_image ?: 'NULL'));
                error_log("uploaded_id_image type: " . gettype($uploaded_id_image));
                error_log("uploaded_id_image length: " . (is_string($uploaded_id_image) ? strlen($uploaded_id_image) : 'N/A'));
                error_log("uploaded_owner_id_image: " . ($uploaded_owner_id_image ?: 'NULL'));
                error_log("uploaded_owner_id_image type: " . gettype($uploaded_owner_id_image));
                error_log("uploaded_owner_id_image length: " . (is_string($uploaded_owner_id_image) ? strlen($uploaded_owner_id_image) : 'N/A'));
                
                // CRITICAL: Verify uploaded_images_json matches uploaded_images array
                if (!empty($uploaded_images) && is_array($uploaded_images)) {
                    $test_encode = json_encode($uploaded_images);
                    if ($test_encode !== $uploaded_images_json) {
                        error_log("⚠️ WARNING: uploaded_images_json doesn't match uploaded_images array!");
                        error_log("   Array encode: " . $test_encode);
                        error_log("   Current JSON: " . $uploaded_images_json);
                        // Re-encode to ensure consistency
                        $uploaded_images_json = $test_encode;
                        error_log("   ✅ Re-encoded uploaded_images_json to match array");
                    }
                }
                error_log("================================");
                
                // ⭐ EXACT SAME AS land_registration.php line 1115-1116
                $drawn_polygon_coordinates = $drawn_polygon_coordinates ?? null;
                $survey_boundaries_data = $survey_boundaries_data ?? null;
                
                // Ensure all variables are defined with defaults (same as land_registration.php)
                $uploaded_id_image = $uploaded_id_image ?? null;
                $uploaded_owner_id_image = $uploaded_owner_id_image ?? null;
                
                $stmt->execute([
                    $fname, $mname, $lname, $email, $address,
                    $pin, $lot_no, $block_no, $tct_cloa_no, $kind_of_property, $classification,
                    $_POST['district'] ?? '', $barangay, $area, $actual_use, $boundaries, $latitude, $longitude, $co_owners_json, $additional_properties_json,
                    $region, $province, $city, $street_address, $region_text, $province_text, $city_text, $barangay_text,
                    $property_barangay, $property_barangay_text, $unit_value, $total_machinery_value,
                    $submitted_by_owner_id, $uploaded_images_json, $uploaded_id_image, $uploaded_owner_id_image, $drawn_polygon_coordinates, $survey_boundaries_data, 'pending'
                ]);
                
                $success = true;
                $registration_id = $pdo->lastInsertId();
                
                // CRITICAL: ALWAYS force update images after insert to ensure they're stored in pending_registrations
                // This ensures images are saved even if initial INSERT had issues or columns were added after INSERT
                // EXACT SAME AS land_registration.php line 1322-1383
                if ($registration_id) {
                    // CRITICAL: Use the already-encoded JSON from INSERT, but re-encode with JSON_UNESCAPED_SLASHES
                    // This ensures we use the exact same data that was in the INSERT
                    if (isset($uploaded_images_json) && !empty($uploaded_images_json) && $uploaded_images_json !== '[]') {
                        // Decode and re-encode with JSON_UNESCAPED_SLASHES
                        $temp_array = json_decode($uploaded_images_json, true);
                        if (is_array($temp_array) && !empty($temp_array)) {
                            $final_images_json_insert = json_encode($temp_array, JSON_UNESCAPED_SLASHES);
                        } else if (!empty($uploaded_images) && is_array($uploaded_images)) {
                            // Fallback to uploaded_images array
                            $final_images_json_insert = json_encode($uploaded_images, JSON_UNESCAPED_SLASHES);
                        } else {
                            $final_images_json_insert = '[]';
                        }
                    } else if (!empty($uploaded_images) && is_array($uploaded_images)) {
                        // Use uploaded_images array directly
                        $final_images_json_insert = json_encode($uploaded_images, JSON_UNESCAPED_SLASHES);
                    } else {
                        $final_images_json_insert = '[]';
                    }
                    
                    $final_id_image_insert = $uploaded_id_image ?? ''; // Already relative
                    $final_owner_id_image_insert = $uploaded_owner_id_image ?? ''; // Already relative
                    
                    // Verify JSON encoding
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        error_log("❌ ERROR: JSON encoding failed in post-insert update: " . json_last_error_msg());
                        $final_images_json_insert = '[]';
                    }
                    error_log("Post-insert JSON length: " . strlen($final_images_json_insert) . " bytes");
                    error_log("Post-insert images count: " . (is_array($uploaded_images) ? count($uploaded_images) : 'N/A'));
                    error_log("Post-insert uploaded_images_json was: " . ($uploaded_images_json ?? 'NOT SET'));
                    error_log("Post-insert final_images_json_insert: " . substr($final_images_json_insert, 0, 200));
                    
                    error_log("=== FORCING POST-INSERT UPDATE (pending_registrations) - MACHINERY ===");
                    error_log("Registration ID: $registration_id");
                    error_log("Final images count: " . count($uploaded_images));
                    error_log("Final images_json: " . $final_images_json_insert);
                    error_log("Final id_image: " . ($final_id_image_insert ?: 'NULL'));
                    error_log("Final owner_id_image: " . ($final_owner_id_image_insert ?: 'NULL'));
                    
                    try {
                        // Ensure columns exist with LONGTEXT type (defensive check)
                        $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS property_images LONGTEXT");
                        $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS id_image LONGTEXT");
                        $pdo->exec("ALTER TABLE pending_registrations ADD COLUMN IF NOT EXISTS owner_id_image LONGTEXT");
                        
                        // Try to upgrade existing TEXT columns to LONGTEXT if they exist
                        try {
                            $pdo->exec("ALTER TABLE pending_registrations MODIFY COLUMN property_images LONGTEXT");
                            $pdo->exec("ALTER TABLE pending_registrations MODIFY COLUMN id_image LONGTEXT");
                            $pdo->exec("ALTER TABLE pending_registrations MODIFY COLUMN owner_id_image LONGTEXT");
                        } catch (Exception $e) {
                            // Columns might not exist yet or already be LONGTEXT
                        }
                        
                        $update_stmt = $pdo->prepare("UPDATE pending_registrations SET property_images = ?, id_image = ?, owner_id_image = ? WHERE id = ?");
                        // Use explicit bindValue for LONGTEXT fields (EXACT SAME AS LAND REGISTRATION)
                        $update_stmt->bindValue(1, $final_images_json_insert, PDO::PARAM_STR);
                        $update_stmt->bindValue(2, $final_id_image_insert, PDO::PARAM_STR);
                        $update_stmt->bindValue(3, $final_owner_id_image_insert, PDO::PARAM_STR);
                        $update_stmt->bindValue(4, $registration_id, PDO::PARAM_INT);
                        $result = $update_stmt->execute();
                        
                        error_log("Post-insert UPDATE values (MACHINERY):");
                        error_log("  property_images: " . substr($final_images_json_insert, 0, 200));
                        error_log("  id_image: " . ($final_id_image_insert ?: 'NULL'));
                        error_log("  owner_id_image: " . ($final_owner_id_image_insert ?: 'NULL'));
                        
                        error_log("UPDATE execute result: " . ($result ? 'SUCCESS' : 'FAILED'));
                        error_log("Rows affected: " . $update_stmt->rowCount());
                        
                        // Verify immediately after update - check pending_registrations table
                        $verify = $pdo->prepare("SELECT property_images, id_image, owner_id_image, LENGTH(property_images) as img_len FROM pending_registrations WHERE id = ?");
                        $verify->execute([$registration_id]);
                        $check = $verify->fetch(PDO::FETCH_ASSOC);
                        
                        error_log("VERIFICATION AFTER UPDATE IN pending_registrations (MACHINERY):");
                        error_log("  property_images length: " . ($check['img_len'] ?? 0));
                        error_log("  property_images value: " . substr($check['property_images'] ?? '', 0, 200));
                        error_log("  id_image: " . ($check['id_image'] ?: 'NULL'));
                        error_log("  owner_id_image: " . ($check['owner_id_image'] ?: 'NULL'));
                        
                        if ($check && count($uploaded_images) > 0) {
                            $saved_images = json_decode($check['property_images'] ?? '[]', true);
                            if (is_array($saved_images) && count($saved_images) === count($uploaded_images)) {
                                error_log("✅ SUCCESS: All " . count($uploaded_images) . " images saved correctly in pending_registrations");
                            } else {
                                error_log("⚠️ WARNING: Image count mismatch. Uploaded: " . count($uploaded_images) . ", Saved: " . (is_array($saved_images) ? count($saved_images) : 0));
                            }
                        } else if (count($uploaded_images) === 0) {
                            error_log("ℹ️ No images to save (empty array)");
                        } else {
                            error_log("⚠️ WARNING: Verification query returned no results");
                        }
                    } catch (Exception $e) {
                        error_log("❌ ERROR in post-insert update: " . $e->getMessage());
                    }
                }
                
                // ⭐ VERIFY COORDINATES WERE SAVED TO DATABASE (same as land_registration.php)
                if ($drawn_polygon_coordinates) {
                    $verifyStmt = $pdo->prepare("SELECT drawn_polygon_coordinates, kind_of_property, status FROM pending_registrations WHERE id = ?");
                    $verifyStmt->execute([$registration_id]);
                    $savedData = $verifyStmt->fetch(PDO::FETCH_ASSOC);
                    if ($savedData && !empty($savedData['drawn_polygon_coordinates'])) {
                        error_log("✅✅✅ VERIFIED: Polygon coordinates saved to database!");
                        error_log("   Registration ID: " . $registration_id);
                        error_log("   PIN: " . $pin);
                        error_log("   kind_of_property: " . ($savedData['kind_of_property'] ?? 'NULL'));
                        error_log("   status: " . ($savedData['status'] ?? 'NULL'));
                        error_log("   Saved length: " . strlen($savedData['drawn_polygon_coordinates']) . " chars");
                        
                        // Verify it's valid JSON
                        $verifyDecode = json_decode($savedData['drawn_polygon_coordinates'], true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($verifyDecode)) {
                            error_log("   ✅ Saved data is valid JSON array with " . count($verifyDecode) . " points");
                            error_log("   First point: [" . $verifyDecode[0][0] . ", " . $verifyDecode[0][1] . "]");
                        } else {
                            error_log("   ❌ WARNING: Saved data is NOT valid JSON: " . json_last_error_msg());
                        }
                        
                        error_log("   ⭐ After admin approval (status='approved'), this polygon WILL appear in map_view.php");
                        error_log("   ⭐ get_registered_properties.php will fetch it when status='approved'");
                        error_log("   ⭐ map_view.php will display it automatically with YELLOW color");
                    } else {
                        error_log("❌❌❌ CRITICAL: Polygon coordinates NOT found in database after INSERT!");
                        error_log("   Registration ID: " . $registration_id);
                        error_log("   PIN: " . $pin);
                        error_log("   This means coordinates were NOT saved properly!");
                        error_log("   Check if coordinates were in POST data before INSERT");
                        error_log("   POST data length: " . strlen($drawn_polygon_coordinates) . " chars");
                    }
                } else {
                    error_log("ℹ️ No polygon coordinates to verify (user may not have drawn a polygon)");
                }
            }
            
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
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
    <!-- AdminLTE 3 CSS (includes Bootstrap 4) -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
     <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
     <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet-draw@1.0.4/dist/leaflet.draw.css" />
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
            font-weight: 700;
            color: #212529;
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-label.required::after {
            content: " *";
            color: #e74c3c;
            font-weight: bold;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 16px 14px 50px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 400;
            transition: all 0.3s ease;
            background: white !important;
            color: #000000 !important;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            line-height: 1.5;
            text-shadow: none;
            opacity: 1;
            height: auto;
            min-height: 48px;
            display: flex;
            align-items: center;
            vertical-align: middle;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 4px rgba(0, 123, 255, 0.1), 0 4px 8px rgba(0, 0, 0, 0.1);
            transform: translateY(-1px);
        }
        
        .form-control:hover {
            border-color: #007bff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .form-control:disabled {
            background: #f8f9fa !important;
            color: #000000 !important;
            cursor: not-allowed;
            border-color: #e9ecef;
            font-weight: 900 !important;
            opacity: 1 !important;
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
         
         
         .dropdown-menu {
             border: none;
             border-radius: 10px;
             box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
             padding: 10px 0;
             min-width: 250px;
             z-index: 1050;
         }
         
         .dropdown-menu.show {
             display: block;
         }
         
         .dropdown-item {
             padding: 12px 20px;
             font-size: 14px;
             color: #495057;
             transition: all 0.2s ease;
             border: none;
         }
         
         .dropdown-item:hover {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
             color: #1976d2;
             transform: translateX(5px);
         }
         
         .dropdown-item i {
             margin-right: 10px;
             width: 16px;
             text-align: center;
         }
         
         .selected-action-display {
             margin-top: 15px;
             padding: 10px 20px;
             background: #e8f5e8;
             border: 1px solid #c3e6c3;
             border-radius: 8px;
             display: inline-block;
         }
         
         .action-label {
             font-weight: 600;
             color: #2d5a2d;
         }
         
         /* Image Upload Styles */
         .image-upload-container {
             border: 2px dashed #dee2e6;
             border-radius: 8px;
             padding: 20px;
             text-align: center;
             background: #f8f9fa;
             transition: border-color 0.3s ease;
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
             height: 150px;
             object-fit: cover;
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
         
         .file-info {
             font-size: 0.8rem;
             color: #666;
             padding: 8px;
             background: #f8f9fa;
             text-align: center;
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
         
         .upload-area small {
             color: #666;
         }
         
         .action-value {
             color: #28a745;
             font-weight: 700;
             margin-left: 8px;
         }

    </style>
</head>
<body>
    <div class="form-container">
            <div class="form-card">
        <div class="form-header">
                    <h1><i class="fas fa-cogs"></i> Machinery Registration</h1>
                    <p>Complete the form below to register machinery property</p>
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
                                    <p class="mb-2">Your machinery registration has been submitted and is now pending for admin approval.</p>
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
                                  <input type="hidden" id="correction_co_owners" value="<?php echo htmlspecialchars(json_encode($correction_data['co_owners_list'] ?? [])); ?>">
                                  <div class="alert alert-warning mb-4">
                                      <h5><i class="fas fa-exclamation-triangle me-2"></i>Registration Correction Required</h5>
                                      <p class="mb-2"><strong>Issues to correct:</strong></p>
                                      <p class="mb-0"><?php echo htmlspecialchars($correction_data['admin_remarks']); ?></p>
                                  </div>
                              <?php endif; ?>
              
              <!-- Main Form Card -->
              <div class="form-section">
                <h3 class="section-title"><i class="fas fa-user"></i> Machinery Registration Form</h3>
                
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
                    <div class="form-text">Optional field</div>
                  </div>
              </div>
              
              <div class="form-row">
                  <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <div class="input-group">
                      <i class="fas fa-envelope input-icon"></i>
                      <input type="email" name="email" class="form-control" 
                             placeholder="Enter email address (optional)"
                             pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$"
                             title="Please enter a valid email address"
                             value="<?php echo $correction_data ? htmlspecialchars($correction_data['email']) : (isset($owner_data['email']) ? htmlspecialchars($owner_data['email']) : ''); ?>">
                    </div>
                    <div class="form-text">Optional field</div>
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
                    <div class="form-text">Optional field</div>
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
                             oninput="validateAndAutoFillPIN(this)"
                             maxlength="18" inputmode="numeric" autocomplete="off"
                             value="<?php echo isset($edit_data['pin']) ? htmlspecialchars($edit_data['pin']) : ''; ?>">
                     </div>
                   </div>
               </div>
               
               <div class="form-row">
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
                       <i class="fas fa-map-marker input-icon"></i>
                      <select name="property_barangay" id="property_barangay" class="form-control" required disabled
                              onchange="updatePropertyPIN(this.value); checkAndGenerateShape(); centerMapOnBarangay(this.value); showBarangayPinpoint(this.value);">
                         <option value="">-- Auto-filled from PIN --</option>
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
              
               
                </div> <!-- End Property Location Subsection -->

                
                <!-- Land Appraisal Subsection -->
                <div class="subsection">
                  <h4 class="subsection-title"><i class="fas fa-calculator"></i> Machinery Appraisal</h4>
                  
                  <div class="form-row">
                    <div class="form-group">
                      <label class="form-label required">Classification</label>
                      <div class="input-group">
                        <i class="fas fa-tag input-icon"></i>
                        <select name="classification" class="form-control" required onchange="updateNewClassificationFromMain(this.value)">
                          <option value="">-- Select Classification --</option>
                                    <option value="Agricultural Machinery" <?php echo ($correction_data && $correction_data['classification'] == 'Agricultural Machinery') ? 'selected' : ''; ?>>Agricultural Machinery</option>
                                    <option value="Industrial Equipment" <?php echo ($correction_data && $correction_data['classification'] == 'Industrial Equipment') ? 'selected' : ''; ?>>Industrial Equipment</option>
                                    <option value="Construction Tools" <?php echo ($correction_data && $correction_data['classification'] == 'Construction Tools') ? 'selected' : ''; ?>>Construction Tools</option>
                                    <option value="Transportation Equipment" <?php echo ($correction_data && $correction_data['classification'] == 'Transportation Equipment') ? 'selected' : ''; ?>>Transportation Equipment</option>
                                    <option value="Special Equipment" <?php echo ($correction_data && $correction_data['classification'] == 'Special Equipment') ? 'selected' : ''; ?>>Special Equipment</option>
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
                                <div class="form-text">Enter the area manually in square meters. You can also click the map icon to generate polygon from map drawing.</div>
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
                    <button type="button" class="btn btn-success btn-sm" id="add-property-btn" style="cursor: pointer; pointer-events: auto; position: relative; z-index: 101;">
                        <i class="fas fa-plus"></i> Add Another Property
                    </button>
                  </div>
                  
                  <div id="additional-properties-container">
                    <!-- Additional properties will be added here dynamically -->
                  </div>
                </div>

                
                </div> <!-- End Multiple Properties Subsection -->
                
              </div> <!-- End form-section -->
                
            </form>
            <?php endif; ?>
            </div>
          </div>
        </div>

  <!-- Property Location Map Section (Below All Tables) -->
  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white;">
              <h3 class="card-title"><i class="fas fa-map-marked-alt"></i> PROPERTY LOCATION MAP</h3>
            </div>
            <div class="card-body">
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
              <input type="hidden" name="survey_boundaries_data" id="survey-boundaries-data" value="">
              
              <!-- Interactive Map Container -->
              <div id="interactive-property-map" style="height: 600px; border: 2px solid #dee2e6; border-radius: 8px; background: #f8f9fa;">
                  <div id="interactive-map-loading" style="display: flex; align-items: center; justify-content: center; height: 100%; font-size: 16px; color: #666;">
                      <i class="fas fa-spinner fa-spin"></i> Loading advanced mapping system...
                  </div>
              </div>
              
              <div class="mt-3">
                  <small class="text-muted">
                      <i class="fas fa-info-circle"></i> 
                      <strong>Map Features:</strong> 
                      Enter a PIN to automatically locate the property. Use the drawing tools to mark boundaries.
                  </small>
              </div>
              
              <!-- Map Control Buttons -->
              <div style="margin-top: 15px; text-align: center;">
                  <button type="button" class="btn btn-info" id="clear-interactive-coordinates" style="margin-right: 10px;">
                      <i class="fas fa-eraser"></i>
                  </button>
                  <button type="button" class="btn btn-success" id="copy-coordinates-to-form">
                      <i class="fas fa-copy"></i>
                  </button>
              </div>
              
              <!-- Hidden fields for form submission -->
              <input type="hidden" name="interactive-latitude" id="interactive-latitude-hidden">
              <input type="hidden" name="interactive-longitude" id="interactive-longitude-hidden">
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Property Images and Owner ID Upload Section (Side by Side) -->
  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <!-- Property Images Upload -->
        <div class="col-md-6 col-12">
          <div class="card" style="height: 100%;">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-images"></i> Property Images Upload</h3>
            </div>
            <div class="card-body">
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
          </div>
        </div>
        
        <!-- Owner ID Upload -->
        <div class="col-md-6 col-12">
          <div class="card" style="height: 100%;">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-id-card"></i> Owner ID Upload</h3>
            </div>
            <div class="card-body">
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
      </div>
    </div>
  </section>

  <!-- Submit Registration Button Section (Below Map) -->
  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-12">
          <div style="text-align: center; margin-top: 30px; margin-bottom: 30px;">
            <?php if (!isset($success) || !$success): ?>
            <div id="form-submit-section">
              <button type="submit" form="registrationForm" class="btn btn-primary btn-lg" id="submit-registration" style="padding: 15px 40px; font-size: 16px; font-weight: 600;">
                <i class="fas fa-paper-plane"></i> SUBMIT MACHINERY REGISTRATION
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
                <strong>Registration Already Submitted!</strong> Your machinery registration has been successfully submitted.
              </div>
              <button type="button" class="btn btn-success btn-lg" disabled>
                <i class="fas fa-check"></i> Registration Submitted
              </button>
              <p class="text-muted mt-2">
                <small>Your registration is now pending for admin approval.</small>
              </p>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Back Button Section -->
  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-12">
                
                <!-- Back Button -->
                <div class="form-footer" style="text-align: center; margin-top: 40px; padding: 20px;">
                  <a href="property_selection.php" class="btn btn-secondary" style="padding: 12px 30px; font-size: 16px; font-weight: 600; border-radius: 8px; box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);">
                    <i class="fas fa-arrow-left"></i> Back to Property Selection
                  </a>
                </div>
        </div>
      </div>
    </div>
  </section>

        </div>
    
         <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
         <!-- AdminLTE 3 JS (includes Bootstrap 4) -->
         <script src="dist/js/adminlte.min.js"></script>
     <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
     <script src="https://cdn.jsdelivr.net/npm/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>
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
             
             // Setup property info listeners
             setupPropertyInfoListeners();
         });
         
         
         
         
         
         
         
         // ===========================
         // Form Validation
         // ===========================
         
         function validateAllPropertyFields() {
             console.log('🔍 Validating all machinery property fields...');
             
             // List of required field names (matching the form structure)
             const requiredFields = [
                 'first_name', 'last_name', 'pin', 'lot_no', 'classification', 
                 'property_barangay', 'area'
             ];
             
             let isValid = true;
             let missingFields = [];
             
             // Validate required fields
             requiredFields.forEach(fieldName => {
                 const field = document.querySelector(`[name="${fieldName}"]`);
                 if (!field || !field.value.trim()) {
                     isValid = false;
                     if (field) {
                         field.classList.add('is-invalid');
                         field.classList.remove('is-valid');
                     }
                     const fieldLabel = getFieldLabel(fieldName);
                     missingFields.push(fieldLabel);
                 } else {
                     if (field) {
                         field.classList.remove('is-invalid');
                         field.classList.add('is-valid');
                     }
                 }
             });
             
             // Also validate all HTML5 required fields
             const htmlRequiredFields = document.querySelectorAll('input[required], select[required], textarea[required]');
             htmlRequiredFields.forEach(field => {
                 if (!field.value.trim()) {
                     field.classList.add('is-invalid');
                     isValid = false;
                     // Get field label
                     const label = field.closest('.form-group')?.querySelector('label');
                     const fieldLabel = label ? label.textContent.replace('*', '').trim() : field.name;
                     if (!missingFields.includes(fieldLabel)) {
                         missingFields.push(fieldLabel);
                     }
                 } else {
                     field.classList.remove('is-invalid');
                 }
             });
             
             // Validate PIN format (if provided)
             const pinField = document.querySelector('input[name="pin"]');
             if (pinField && pinField.value) {
                 const pinPattern = /^144-\d{2}-\d{4}-\d{1,2}-\d{1,3}$/;
                 if (!pinPattern.test(pinField.value.trim())) {
                     pinField.classList.add('is-invalid');
                     isValid = false;
                     if (!missingFields.includes('PIN (Invalid Format)')) {
                         missingFields.push('PIN (Invalid Format)');
                     }
                 } else {
                     pinField.classList.remove('is-invalid');
                 }
             }
             
             // Validate lot number format (if provided)
             const lotNoField = document.querySelector('input[name="lot_no"]');
             if (lotNoField && lotNoField.value) {
                 const lotPattern = /^[A-Za-z0-9\-\/]+$/;
                 if (!lotPattern.test(lotNoField.value.trim())) {
                     lotNoField.classList.add('is-invalid');
                     isValid = false;
                     if (!missingFields.includes('Lot Number (Invalid Format)')) {
                         missingFields.push('Lot Number (Invalid Format)');
                     }
                 } else {
                     lotNoField.classList.remove('is-invalid');
                 }
             }
             
             // Validate TCT/CLOA number format (if provided and required)
             const tctCloaField = document.querySelector('input[name="tct_cloa_no"]');
             if (tctCloaField && tctCloaField.value) {
                 const tctPattern = /^T-\d{5}$/;
                 if (!tctPattern.test(tctCloaField.value.trim())) {
                     tctCloaField.classList.add('is-invalid');
                     isValid = false;
                     if (!missingFields.includes('TCT/CLOA Number (Invalid Format)')) {
                         missingFields.push('TCT/CLOA Number (Invalid Format)');
                     }
                 } else {
                     tctCloaField.classList.remove('is-invalid');
                 }
             }
             
             // Validate area (must be a positive number)
             const areaField = document.querySelector('input[name="area"]');
             if (areaField) {
                 if (!areaField.value || areaField.value.trim() === '') {
                     areaField.classList.add('is-invalid');
                     isValid = false;
                     if (!missingFields.includes('Area')) {
                         missingFields.push('Area');
                     }
                 } else {
                 const area = parseFloat(areaField.value);
                 if (isNaN(area) || area <= 0) {
                     areaField.classList.add('is-invalid');
                     isValid = false;
                         if (!missingFields.includes('Area (Must be greater than 0)')) {
                             missingFields.push('Area (Must be greater than 0)');
                         }
                     } else {
                         areaField.classList.remove('is-invalid');
                     }
                 }
             }
             
             // Validate property barangay is selected
             const propertyBarangayField = document.querySelector('select[name="property_barangay"]');
             if (propertyBarangayField) {
                 if (!propertyBarangayField.value || propertyBarangayField.value.trim() === '' || propertyBarangayField.value === '-- Auto-filled from PIN --') {
                     propertyBarangayField.classList.add('is-invalid');
                     isValid = false;
                     if (!missingFields.includes('Property Barangay')) {
                         missingFields.push('Property Barangay');
                     }
                 } else {
                     propertyBarangayField.classList.remove('is-invalid');
                 }
             }
             
             // Show validation result
             if (!isValid) {
                 const message = missingFields.length > 0 
                     ? `Please fill in all required fields: ${missingFields.join(', ')}`
                     : 'Please fill in all required fields with valid data.';
                 showNotification(message, 'error');
                 
                 // Scroll to first invalid field
                 const firstInvalid = document.querySelector('.is-invalid');
                 if (firstInvalid) {
                     firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                     firstInvalid.focus();
                 }
                 
                 return false;
             }
             
             console.log('✅ Form validation passed - All required fields are valid');
             return true;
         }
         
         // Get user-friendly field labels for validation messages
         function getFieldLabel(fieldName) {
             const labels = {
                 'first_name': 'First Name',
                 'last_name': 'Last Name',
                 'middle_name': 'Middle Name',
                 'pin': 'PIN (Property Identification Number)',
                 'lot_no': 'Lot Number',
                 'classification': 'Classification',
                 'property_barangay': 'Property Barangay',
                 'area': 'Area',
                 'barangay': 'Barangay',
                 'district': 'District',
                 'region': 'Region',
                 'province': 'Province',
                 'city': 'City/Municipality'
             };
             return labels[fieldName] || fieldName.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
         }
         
         // ===========================
         // Dropdown Fallback Functionality
         // ===========================
         
         // Initialize dropdown functionality as fallback
         document.addEventListener('DOMContentLoaded', function() {
             const dropdownButton = document.getElementById('managePropertyDropdown');
             const dropdownMenu = dropdownButton?.nextElementSibling;
             
             if (dropdownButton && dropdownMenu) {
                 // Add click event to toggle dropdown
                 dropdownButton.addEventListener('click', function(e) {
                     e.preventDefault();
                     e.stopPropagation();
                     
                     // Toggle dropdown
                     const isOpen = dropdownMenu.classList.contains('show');
                     if (isOpen) {
                         dropdownMenu.classList.remove('show');
                         dropdownButton.setAttribute('aria-expanded', 'false');
                     } else {
                         dropdownMenu.classList.add('show');
                         dropdownButton.setAttribute('aria-expanded', 'true');
                     }
                 });
                 
                 // Close dropdown when clicking outside
                 document.addEventListener('click', function(e) {
                     if (!dropdownButton.contains(e.target) && !dropdownMenu.contains(e.target)) {
                         dropdownMenu.classList.remove('show');
                         dropdownButton.setAttribute('aria-expanded', 'false');
                     }
                 });
                 
                 // Close dropdown when pressing Escape
                 document.addEventListener('keydown', function(e) {
                     if (e.key === 'Escape') {
                         dropdownMenu.classList.remove('show');
                         dropdownButton.setAttribute('aria-expanded', 'false');
                     }
                 });
             }
         });
         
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
         
        // Old map functions removed - using advanced mapping system instead
           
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
                 initializeMap();
             }
             
             // Additional map initialization attempts
             setTimeout(function() {
                 if (!window.map) {
                     console.log('Map still not initialized, trying again...');
                     initializeMap();
                 }
             }, 1000);
             
             setTimeout(function() {
                 if (!window.map) {
                     console.log('Final map initialization attempt...');
                     initializeMap();
                 }
             }, 3000);
             
             // Drawing event listeners are now set up in initializeMap() to avoid duplicates
         }
         
         // Handle barangay selection for map functionality
         document.addEventListener('change', function(e) {
             if (e.target.matches('select[name="property_barangay"]')) {
                 const brgyOption = e.target.options[e.target.selectedIndex];
                 
                 if (brgyOption.value) {
                     const brgyName = brgyOption.value || brgyOption.text.trim();
                     
                     // Show the new map button
                     const showMapButton = document.getElementById('show-map-for-barangay-button');
                     if (showMapButton) {
                         showMapButton.style.display = 'inline-block';
                     }
                     
                     // Auto-fill reference point coordinates (same as land_registration.php)
                     if (typeof centerMapOnBarangay === 'function') {
                         centerMapOnBarangay(brgyName);
                     }
                     if (typeof showBarangayPinpoint === 'function') {
                         showBarangayPinpoint(brgyName);
                     }
                     
                     // Notification removed as requested
                     // showNotification(`Selected: ${brgyName}, Bago City, Negros Occidental. Coordinates auto-filled.`, 'info');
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
        
        // Auto-save on form submission
        document.querySelector('form')?.addEventListener('submit', function() {
            saveSurveyData();
        });
        
        // ==============================================
        // ADDITIONAL PROPERTY SURVEY SYSTEM
        // ==============================================
        
        // Initialize survey system for additional property
        window.initializeAdditionalPropertySurvey = function(propertyId) {
            console.log('Initializing survey system for additional property:', propertyId);
            
            // Global variables for this additional property
            if (!window.additionalSurveyData) {
                window.additionalSurveyData = {};
            }
            
            window.additionalSurveyData[propertyId] = {
                markers: [],
                guideLines: [],
                polygon: null,
                startMarker: null,
                boundaryCounter: 0
            };
            
            // Start guided survey button
            const startBtn = document.getElementById(`start-guided-survey-btn-${propertyId}`);
            if (startBtn) {
                startBtn.addEventListener('click', function() {
                    // Check if reference point is set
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
            
            // Add boundary line button
            const addBtn = document.getElementById(`add-boundary-line-btn-${propertyId}`);
            if (addBtn) {
                addBtn.addEventListener('click', function() {
                    addAdditionalBoundaryLine(propertyId);
                });
            }
            
            // Preview shape button
            const previewBtn = document.getElementById(`preview-survey-shape-btn-${propertyId}`);
            if (previewBtn) {
                previewBtn.addEventListener('click', function() {
                    // Check if reference point is set
                    const refPoint = document.getElementById(`additional_reference_point_${propertyId}`)?.value;
                    if (!refPoint || refPoint.trim() === '') {
                        showNotification('⚠️ Please enter a Reference Point first!', 'error');
                        return;
                    }
                    updateAdditionalSurveyGuides(propertyId);
                    showNotification(`✅ Survey shape updated for Additional Property ${propertyId}`, 'success');
                });
            }
            
            // Clear survey boundaries button
            const clearBtn = document.getElementById(`clear-survey-boundaries-btn-${propertyId}`);
            if (clearBtn) {
                clearBtn.addEventListener('click', function() {
                    if (confirm('Clear all survey boundaries for this additional property?')) {
                        clearAdditionalSurveyBoundaries(propertyId);
                    }
                });
            }
        };
        
        // Initialize with first boundary line for additional property
        function initializeAdditionalSurveySystem(propertyId) {
            window.additionalSurveyData[propertyId].boundaryCounter = 0;
            addAdditionalBoundaryLine(propertyId);
        }
        
        // Add new boundary line for additional property
        function addAdditionalBoundaryLine(propertyId) {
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
                        Enter bearing (N/S degrees E/W) and distance. The system will draw guide lines on the map.
                    </div>
                </div>
            `;
            
            container.insertAdjacentHTML('beforeend', boundaryHTML);
            
            // Auto-focus on the new bearing input
            setTimeout(() => {
                document.getElementById(`bearing-${propertyId}-${boundaryNum}`)?.focus();
            }, 100);
        }
        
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
        function calculateAdditionalSurveyArea(propertyId, points) {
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
        }
        
        // Lock additional property survey polygon
        function lockAdditionalSurveyPolygon(propertyId, points) {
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
        }
        
        // Save final coordinates for additional property
        function saveAdditionalFinalSurveyCoordinates(propertyId, points) {
            const coordinates = points.map(p => [p[0], p[1]]);
            const coordField = document.getElementById(`drawn-polygon-coordinates-${propertyId}`);
            if (coordField) {
                coordField.value = JSON.stringify(coordinates);
            }
            saveAdditionalSurveyData(propertyId);
            console.log(`✅ Additional property ${propertyId} coordinates saved:`, coordinates);
        }
        
        // Save additional property survey data
        function saveAdditionalSurveyData(propertyId) {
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
        }
        
        // Clear additional property survey guides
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
            if (data.polygon) {
                map.removeLayer(data.polygon);
                data.polygon = null;
            }
            
            // Remove start marker
            if (data.startMarker) {
                map.removeLayer(data.startMarker);
                data.startMarker = null;
            }
        }
        
        // Clear additional property survey boundaries
        function clearAdditionalSurveyBoundaries(propertyId) {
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
        }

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
                
                // Enable area field when barangay is selected (but DO NOT auto-fill)
                // Area field should be entered manually by user
                if (areaField) {
                    areaField.disabled = false;
                    areaField.placeholder = 'Enter area in square meters';
                    areaField.style.borderColor = '';
                    areaField.classList.remove('is-loading', 'is-invalid');
                }
                
                // Show success notification (PIN only, no area)
                showNotification(`PIN base generated: ${basePIN} (add section-parcel manually). Please enter area manually.`, 'success');
                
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
                             
                 // Area field should be entered manually by user
                 // Removed auto-fill functionality - user must enter area manually
                 
                 // Show success notification (PIN only, no area)
                 showNotification(`PIN base generated: ${basePIN} (add section-parcel manually). Please enter area manually.`, 'success');
                 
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
                     showNotification('Interactive map coordinates cleared', 'info');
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
                  const barangaySelect = document.querySelector('select[name="property_barangay"]');
                  if (barangaySelect && barangaySelect.value) {
                      const barangayName = barangaySelect.value; // Now the value is the name
                      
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
                
                // Add tile layers
                const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap contributors'
                });
                
                const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 20,
                    attribution: 'Tiles © Esri'
                });
                
                const topo = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
                    maxZoom: 17,
                    attribution: 'Map data: © OpenTopoMap contributors'
                });
                
                // Add default layer (Google Hybrid/Satellite)
                satellite.addTo(propertyViewMap);
                
                // Add layer control
                L.control.layers({
                    "Satellite": satellite,
                    "Topographic": topo
                }).addTo(propertyViewMap);
                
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
        
        // ⭐ FORM SUBMIT HANDLER - Same as building_registration.php (allow submission with or without polygon)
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
                
                // Check if coordinates exist in the hidden field (same as building_registration.php)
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
                            console.log('   ⭐ After admin approval, this polygon will appear in map_view.php');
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
                
                // ⭐ CRITICAL: Final verification before submission
                const finalCoordCheck = document.getElementById('drawn-polygon-coordinates');
                if (finalCoordCheck) {
                    const finalValue = finalCoordCheck.value.trim();
                    console.log('📤 Form submitting...');
                    console.log('   Final coordinate field check:');
                    console.log('   - Field exists:', true);
                    console.log('   - Field name:', finalCoordCheck.name);
                    console.log('   - Field value length:', finalValue.length);
                    console.log('   - Field value empty:', !finalValue || finalValue === '');
                    if (finalValue) {
                        console.log('   - First 100 chars:', finalValue.substring(0, 100));
                        try {
                            const testParse = JSON.parse(finalValue);
                            console.log('   - Valid JSON:', true);
                            console.log('   - Is array:', Array.isArray(testParse));
                            if (Array.isArray(testParse)) {
                                console.log('   - Array length:', testParse.length);
                            }
                        } catch (e) {
                            console.error('   - Valid JSON:', false, e);
                        }
                    }
                    
                    // ⭐ ENSURE field is in form before submission
                    const form = finalCoordCheck.closest('form');
                    if (!form) {
                        console.error('❌ CRITICAL: Coordinate field not in form! Moving it...');
                        const registrationForm = document.getElementById('registrationForm');
                        if (registrationForm) {
                            registrationForm.appendChild(finalCoordCheck);
                            console.log('✅ Coordinate field moved into form');
                        }
                    }
                } else {
                    console.error('❌ CRITICAL: Coordinate field not found during final check!');
                }
            });
        }
        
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
                                       pattern="^144-\\d{2}-\\d{4}-\\d{1,2}-\\d{1,3}$" 
                                       title="PIN format: 144-district-barangay-section-parcel (e.g., 144-01-0001-12-345)" 
                                       placeholder="Enter PIN: 144-01-0001-12-345"
                                       onchange="validateAndAutoFillAdditionalPIN(this, ${propertyCount});"
                                       oninput="validateAndAutoFillAdditionalPIN(this, ${propertyCount});"
                                       maxlength="18" inputmode="numeric" autocomplete="off">
                            </div>
                            <div id="additional-pin-validation-message-${propertyCount}" style="display: none; color: #dc3545; font-size: 12px; margin-top: 5px;"></div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">District</label>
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
                            <label class="form-label required">Barangay</label>
                            <div class="input-group">
                                <i class="fas fa-map-marker input-icon"></i>
                                <select name="additional_barangay_${propertyCount}" id="additional_barangay_${propertyCount}" class="form-control" required disabled>
                                    <option value="">-- Auto-filled from PIN --</option>
                                </select>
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
                            <label class="form-label required">LOT NUMBER</label>
                            <div class="input-group">
                                <i class="fas fa-map-pin input-icon"></i>
                                <input type="text" name="additional_lot_no_${propertyCount}" class="form-control" required
                                       pattern="^[A-Za-z0-9\\-\\/]+$"
                                       title="Lot number can contain letters, numbers, hyphens, and forward slashes"
                                       oninput="formatLotNumber(this)"
                                       onblur=""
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
                        
                        <!-- Reference Point and Boundary Lines -->
                        <div class="form-row">
                            <div class="form-group full-width">
                                <label class="form-label">Reference Point (Starting Location)</label>
                                <div class="input-group">
                                    <i class="fas fa-compass input-icon"></i>
                                    <input type="text" name="additional_reference_point_${propertyCount}" id="additional_reference_point_${propertyCount}" class="form-control" 
                                           placeholder="Enter coordinates: 10.5379, 122.8353"
                                           value=""
                                           onchange="checkAndGenerateAdditionalShape(${propertyCount}); autoRegenerateAdditionalShapeOnAreaChange(${propertyCount}); showAdditionalCoordinateMarkerAuto(${propertyCount}, this.value);" 
                                           oninput="autoRegenerateAdditionalShapeOnAreaChange(${propertyCount}); showAdditionalCoordinateMarkerAuto(${propertyCount}, this.value);"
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
                                    <h5 style="margin: 0; font-size: 18px; font-weight: 600; color: #1976d2;">Survey-Guided Boundary Drawing (Additional Property)</h5>
                                    <p style="margin: 0; font-size: 13px; color: #666;">Enter bearing and distance for each boundary line. System will guide you with visual aids.</p>
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                                <button type="button" class="btn" id="start-guided-survey-btn-${propertyCount}" style="background: #28a745; color: white; border: none; border-radius: 6px; padding: 8px 16px;">
                                    <i class="fas fa-play"></i> Start Guided Survey
                                </button>
                                <button type="button" class="btn" id="add-boundary-line-btn-${propertyCount}" style="background: #007bff; color: white; border: none; border-radius: 6px; padding: 8px 16px;">
                                    <i class="fas fa-plus"></i> Add Boundary Line
                                </button>
                                <button type="button" class="btn" id="preview-survey-shape-btn-${propertyCount}" style="background: #ffc107; color: black; border: none; border-radius: 6px; padding: 8px 16px;">
                                    <i class="fas fa-eye"></i> Preview Shape
                                </button>
                                <button type="button" class="btn" id="clear-survey-boundaries-btn-${propertyCount}" style="background: #dc3545; color: white; border: none; border-radius: 6px; padding: 8px 16px;">
                                    <i class="fas fa-trash"></i> Clear All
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

                        
                        <!-- Note: Additional properties will use the main map for plotting -->
                        <div style="background: #e3f2fd; border: 2px solid #2196f3; border-radius: 8px; padding: 20px; margin-bottom: 20px; margin-top: 20px;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="background: #2196f3; color: white; width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                                    <i class="fas fa-map-marked-alt"></i>
                                </div>
                                <div>
                                    <h5 style="margin: 0; font-size: 18px; font-weight: 600; color: #1976d2;">Additional Property ${propertyCount} - Map Plotting</h5>
                                    <p style="margin: 0; font-size: 13px; color: #666;">This additional property will be plotted on the main map above. Use the main map's drawing tools to plot this property.</p>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                </div>
                
                <!-- Machinery Appraisal -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-calculator"></i> Machinery Appraisal</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Classification</label>
                            <div class="input-group">
                                <i class="fas fa-tag input-icon"></i>
                                <select name="additional_classification_${propertyCount}" class="form-control" required
                                        onchange="">
                                    <option value="">-- Select Classification --</option>
                                    <option value="Agricultural Machinery">Agricultural Machinery</option>
                                    <option value="Industrial Equipment">Industrial Equipment</option>
                                    <option value="Construction Tools">Construction Tools</option>
                                    <option value="Transportation Equipment">Transportation Equipment</option>
                                    <option value="Special Equipment">Special Equipment</option>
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
                                <input type="number" name="additional_area_${propertyCount}" id="additional_area_${propertyCount}" class="form-control" required
                                       step="0.01" min="0" placeholder="Enter area in square meters"
                                       disabled>
                            </div>
                            <div class="form-text">Enter the area manually in square meters. Click the map icon to generate polygon from map drawing.</div>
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
            `;
            
            container.appendChild(propertyDiv);
            
            // Note: Additional properties will use the main map for plotting
            
            // Initialize survey system for this additional property
            setTimeout(() => {
                initializeAdditionalPropertySurvey(propertyCount);
            }, 500);
            
            // Update the add button text
            const addBtn = document.getElementById('add-property-btn');
            if (addBtn) {
                addBtn.innerHTML = `<i class="fas fa-plus"></i> Add Another Property (${propertyCount + 1})`;
            }
        }
        
        function removeProperty(propertyId) {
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
            
            // Clear existing options but preserve PIN input
            barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';
            // DON'T clear PIN input - preserve user's input
            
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
                
                // Check if PIN already has the base format, if not, create it
                let currentPIN = pinInput.value;
                const basePIN = `144-${districtCode}-${barangayCode}-`;
                
                // If PIN doesn't start with the base format, set it
                if (!currentPIN.startsWith(basePIN)) {
                    pinInput.value = basePIN;
                    console.log('Generated base PIN:', basePIN);
                } else {
                    console.log('PIN already has correct base format:', currentPIN);
                }
                
                pinInput.classList.remove('is-loading', 'is-invalid');
                pinInput.classList.add('is-valid');
                pinInput.disabled = false;
                
                // Update property barangay text field
                const propertyBarangayTextInput = document.getElementById('property-barangay-text');
                if (propertyBarangayTextInput) {
                    propertyBarangayTextInput.value = selectedOption.text.trim();
                }
                
                // Focus the input and position cursor at the end for manual entry
                pinInput.focus();
                pinInput.setSelectionRange(pinInput.value.length, pinInput.value.length);
                
                console.log('Final PIN value:', pinInput.value);
            } else {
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
            
            // Auto-populate coordinates when barangay changes
            setTimeout(function() {
                autoPopulateCoordinates();
            }, 100);
            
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
                // Notification removed as requested
                // showNotification(`Selected: ${brgyName}, Bago City, Negros Occidental. Click "Show Map for Selected Barangay" to view the barangay on the map.`, 'info');
            } else {
                if (pinInput) pinInput.value = '';
                
                // Hide the map button if no barangay selected
                var showMapButton = document.getElementById('show-map-for-barangay-button');
                if (showMapButton) {
                    showMapButton.style.display = 'none';
                }
            }
        }
        
        // Simple PIN formatting with automatic dashes
        function formatPINInput(input) {
            var value = input.value;
            var cursorPos = input.selectionStart;
            
            // Remove all non-numeric characters
            var numbersOnly = value.replace(/\D/g, '');
            
            var formatted = '';
            
            // Format: 144-district-barangay-section-parcel
            if (numbersOnly.length >= 3) {
                formatted = '144-' + numbersOnly.substring(3, 5); // district (2 digits)
            }
            if (numbersOnly.length >= 7) {
                formatted += '-' + numbersOnly.substring(5, 9); // barangay (4 digits)
            }
            if (numbersOnly.length >= 9) {
                formatted += '-' + numbersOnly.substring(9, 11); // section (2 digits)
            }
            if (numbersOnly.length >= 12) {
                formatted += '-' + numbersOnly.substring(11, 14); // parcel (3 digits)
            }
            
            // Update the input
            if (formatted !== value) {
                input.value = formatted;
                
                // Adjust cursor position
                var newCursorPos = formatted.length;
                if (cursorPos < value.length) {
                    // Try to maintain relative position
                    var numbersBeforeCursor = value.substring(0, cursorPos).replace(/\D/g, '').length;
                    newCursorPos = Math.min(numbersBeforeCursor + Math.floor(numbersBeforeCursor / 3), formatted.length);
                }
                input.setSelectionRange(newCursorPos, newCursorPos);
            }
            
            // Validation
            var isValid = /^144-\d{2}-\d{4}-\d{2}-\d{3}$/.test(formatted);
            if (isValid) {
                input.style.borderColor = '#28a745';
            } else {
                input.style.borderColor = '';
            }
            
            console.log('PIN formatted:', formatted);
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
                
                // Form data restored silently (no notification shown)
                console.log('Form data restored from previous session');
                
            } catch (error) {
                console.error('Error restoring form data:', error);
            }
        }
        
        // Clear saved form data
        function clearFormData() {
            localStorage.removeItem('landRegistrationFormData');
            console.log('Form data cleared from localStorage');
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
        
        // Auto-save form data every 30 seconds
        function startAutoSave() {
            setInterval(saveFormData, 30000);
        }
        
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
            
            // Start auto-save
            startAutoSave();
            
            // Save form data when user leaves the page
            window.addEventListener('beforeunload', saveFormData);
            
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
        window.formatPINInput = formatPINInput;
        window.saveFormData = saveFormData;
        window.restoreFormData = restoreFormData;
        window.clearFormData = clearFormData;
        
        // Property Management Functions
        function selectPropertyAction(action) {
            const actionNames = {
                'new_declaration': 'New Declaration',
                'revision': 'Revision',
                'subdivision': 'Subdivision',
                'consolidation': 'Consolidation',
                'cancel_declaration': 'Cancel Declaration'
            };
            
            // Update hidden field
            document.getElementById('manage_property_action').value = action;
            
            // Show selected action
            const selectedActionDisplay = document.getElementById('selectedActionDisplay');
            const selectedActionName = document.getElementById('selectedActionName');
            const actionSpecificFields = document.getElementById('actionSpecificFields');
            
            if (selectedActionDisplay && selectedActionName) {
                selectedActionName.textContent = actionNames[action];
                selectedActionDisplay.style.display = 'block';
            }
            
            // Clear previous action-specific fields
            if (actionSpecificFields) {
                actionSpecificFields.innerHTML = '';
                actionSpecificFields.style.display = 'none';
            }
            
            // Add action-specific fields
            switch(action) {
                case 'revision':
                    addRevisionFields();
                    break;
                case 'consolidation':
                    addConsolidationFields();
                    break;
                case 'subdivision':
                    addSubdivisionFields();
                    break;
                case 'cancel_declaration':
                    addCancelDeclarationFields();
                    break;
            }
        }
        
        function addRevisionFields() {
            const actionSpecificFields = document.getElementById('actionSpecificFields');
            if (actionSpecificFields) {
                actionSpecificFields.innerHTML = `
                    <div style="background: #fff3cd; padding: 15px; border-radius: 5px; border: 1px solid #ffeaa7;">
                        <h6 style="color: #856404; margin-top: 0;"><i class="fas fa-edit"></i> Revision Requirements</h6>
                        <div class="form-group">
                            <label>Revision Reason:</label>
                            <select id="revisionReason" style="width: 100%; padding: 5px; margin-top: 5px;">
                                <option value="">-- Select Reason --</option>
                                <option value="classification_change">Classification Change</option>
                                <option value="owner_update">Owner Information Update</option>
                                <option value="area_correction">Area Correction</option>
                                <option value="boundary_adjustment">Boundary Adjustment</option>
                            </select>
                        </div>
                        <div id="classificationChangeFields" style="display: none; margin-top: 10px;">
                            <label>New Classification:</label>
                            <select id="newClassification" style="width: 100%; padding: 5px; margin-top: 5px;">
                                <option value="">-- Select New Classification --</option>
                                <option value="Agricultural Machinery">Agricultural Machinery</option>
                                <option value="Industrial Equipment">Industrial Equipment</option>
                                <option value="Construction Tools">Construction Tools</option>
                                <option value="Transportation Equipment">Transportation Equipment</option>
                                <option value="Special Equipment">Special Equipment</option>
                            </select>
                        </div>
                    </div>
                `;
                actionSpecificFields.style.display = 'block';
                
                // Add event listener for revision reason change
                const revisionReasonSelect = document.getElementById('revisionReason');
                if (revisionReasonSelect) {
                    revisionReasonSelect.addEventListener('change', function() {
                        const classificationFields = document.getElementById('classificationChangeFields');
                        if (classificationFields) {
                            classificationFields.style.display = this.value === 'classification_change' ? 'block' : 'none';
                        }
                        document.getElementById('revision_reason').value = this.value;
                    });
                }
                
                // Add event listener for new classification change
                const newClassificationSelect = document.getElementById('newClassification');
                if (newClassificationSelect) {
                    newClassificationSelect.addEventListener('change', function() {
                        document.getElementById('new_classification').value = this.value;
                    });
                }
            }
        }
        
        function addConsolidationFields() {
            const actionSpecificFields = document.getElementById('actionSpecificFields');
            if (actionSpecificFields) {
                actionSpecificFields.innerHTML = `
                    <div style="background: #d1ecf1; padding: 15px; border-radius: 5px; border: 1px solid #bee5eb;">
                        <h6 style="color: #0c5460; margin-top: 0;"><i class="fas fa-compress-arrows-alt"></i> Consolidation Details</h6>
                        <div class="form-group">
                            <label>Number of Properties to Consolidate:</label>
                            <input type="number" id="consolidationCount" min="2" max="5" style="width: 100%; padding: 5px; margin-top: 5px;" placeholder="Enter number of properties">
                        </div>
                        <div class="form-group">
                            <label>Consolidation Plan Number:</label>
                            <input type="text" id="consolidationPlan" style="width: 100%; padding: 5px; margin-top: 5px;" placeholder="Enter consolidation plan number">
                        </div>
                    </div>
                `;
                actionSpecificFields.style.display = 'block';
            }
        }
        
        function addSubdivisionFields() {
            const actionSpecificFields = document.getElementById('actionSpecificFields');
            if (actionSpecificFields) {
                actionSpecificFields.innerHTML = `
                    <div style="background: #e2e3e5; padding: 15px; border-radius: 5px; border: 1px solid #d6d8db;">
                        <h6 style="color: #383d41; margin-top: 0;"><i class="fas fa-expand-arrows-alt"></i> Subdivision Details</h6>
                        <div class="form-group">
                            <label>Number of Subdivisions:</label>
                            <input type="number" id="subdivisionCount" min="2" max="10" style="width: 100%; padding: 5px; margin-top: 5px;" placeholder="Enter number of subdivisions">
                        </div>
                        <div class="form-group">
                            <label>Subdivision Plan Number:</label>
                            <input type="text" id="subdivisionPlan" style="width: 100%; padding: 5px; margin-top: 5px;" placeholder="Enter subdivision plan number">
                        </div>
                    </div>
                `;
                actionSpecificFields.style.display = 'block';
            }
        }
        
        function addCancelDeclarationFields() {
            const actionSpecificFields = document.getElementById('actionSpecificFields');
            if (actionSpecificFields) {
                actionSpecificFields.innerHTML = `
                    <div style="background: #f8d7da; padding: 15px; border-radius: 5px; border: 1px solid #f5c6cb;">
                        <h6 style="color: #721c24; margin-top: 0;"><i class="fas fa-times-circle"></i> Cancel Declaration Details</h6>
                        <div class="form-group">
                            <label>Reason for Cancellation:</label>
                            <select id="cancellationReason" style="width: 100%; padding: 5px; margin-top: 5px;">
                                <option value="">-- Select Reason --</option>
                                <option value="duplicate_declaration">Duplicate Declaration</option>
                                <option value="incorrect_information">Incorrect Information</option>
                                <option value="fraudulent_submission">Fraudulent Submission</option>
                                <option value="owner_request">Owner Request</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Additional Notes:</label>
                            <textarea id="cancellationNotes" style="width: 100%; height: 60px; margin-top: 5px;" placeholder="Provide additional details about the cancellation..."></textarea>
                        </div>
                    </div>
                `;
                actionSpecificFields.style.display = 'block';
            }
        }
        
        
        // Final map initialization attempt
        console.log('Final map initialization script loaded');
        
        // Debug map container
        setTimeout(function() {
            const mapContainer = document.getElementById('interactive-property-map');
            console.log('Map container found:', mapContainer);
            if (mapContainer) {
                console.log('Map container display:', mapContainer.style.display);
                console.log('Map container visibility:', window.getComputedStyle(mapContainer).visibility);
                console.log('Map container height:', mapContainer.style.height);
                console.log('Map container width:', mapContainer.style.width);
            }
        }, 2000);

        // ===========================
        // Map Integration from land_registration.php
        // ===========================
        
        // Global map variables
        let map;
        let marker;
        let technicalSketch;
        let selectedCoordinates = null;
        let currentBarangayBoundary = null;
        
        // Advanced mapping system variables
        let lotShapes = {};
        let pinDatabase = {};
        let barangayDatabase = {};
        
        // Initialize advanced mapping system
        function initializeAdvancedMapping() {
            console.log('Initializing advanced mapping system...');
            
            // Initialize map when DOM is loaded
            setTimeout(() => {
                initializeMap();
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
                console.error('Barangay coordinates not found in database:', barangayName);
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
                        ">🏭</div>`,
                        className: 'lot-location-marker',
                        iconSize: [30, 30],
                        iconAnchor: [15, 15]
                    })
                }).bindPopup(`
                    <div style="font-family: Arial, sans-serif; min-width: 200px;">
                        <h4 style="margin: 0 0 8px 0; color: #2c3e50;">Machinery Location</h4>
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
                    console.log('No area found, checking for technical description...');
                    generateShapeFromTechnicalDescriptionIfAvailable(lotLat, lotLng, pin, barangayName);
                }
            }
        }

        // Generate shape from area and coordinates
        function generateShapeFromAreaAndCoordinates(centerLat, centerLng, area, pin, barangayName) {
            console.log('=== generateShapeFromAreaAndCoordinates called ===');
            console.log('Center:', centerLat, centerLng);
            console.log('Area:', area);
            console.log('PIN:', pin);
            console.log('Barangay:', barangayName);
            
            if (!map) {
                console.error('Map not initialized');
                return;
            }
            
            // Clear existing shapes
            clearMapElements();
            
            // Calculate side length for a square lot (simplified approach)
            const sideLength = Math.sqrt(area);
            const metersPerDegree = 111320; // Approximate meters per degree at equator
            const latOffset = (sideLength / 2) / metersPerDegree;
            const lngOffset = (sideLength / 2) / (metersPerDegree * Math.cos(centerLat * Math.PI / 180));
            
            // Create square polygon
            const polygon = [
                [centerLat - latOffset, centerLng - lngOffset], // Southwest
                [centerLat - latOffset, centerLng + lngOffset], // Southeast
                [centerLat + latOffset, centerLng + lngOffset], // Northeast
                [centerLat + latOffset, centerLng - lngOffset], // Northwest
                [centerLat - latOffset, centerLng - lngOffset]  // Close the polygon
            ];
            
            console.log('Generated polygon:', polygon);
            
            // Plot the polygon on the map
            plotTechnicalDescriptionPolygon(polygon, centerLat, centerLng);
            
            // Fit map to show the entire polygon
            map.fitBounds(polygon, { padding: [20, 20] });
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
        
        // Update complete sequence field from individual boundary fields
        function updateCompleteSequence() {
            const boundaryNorth = document.getElementById('boundary-north')?.value || '';
            const boundaryEast = document.getElementById('boundary-east')?.value || '';
            const boundarySouth = document.getElementById('boundary-south')?.value || '';
            const boundaryWest = document.getElementById('boundary-west')?.value || '';
            
            const completeSequence = document.getElementById('complete_sequence');
            if (!completeSequence) return;
            
            let sequence = '';
            if (boundaryNorth) sequence += 'Line 1: ' + boundaryNorth + '\n';
            if (boundaryEast) sequence += 'Line 2: ' + boundaryEast + '\n';
            if (boundarySouth) sequence += 'Line 3: ' + boundarySouth + '\n';
            if (boundaryWest) sequence += 'Line 4: ' + boundaryWest;
            
            completeSequence.value = sequence;
        }
        
        // Helper function to get barangay name from code (JavaScript version)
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
            return barangayMapping[code] || code;
        }
        
        // Helper function to get barangay center coordinates
        function getBarangayCenter(barangayName) {
            // Try to find in barangayDatabase first
            for (const code in barangayDatabase) {
                if (barangayDatabase[code].name === barangayName.toUpperCase()) {
                    return barangayDatabase[code];
                }
            }
            return null;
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
                    return null;
                }
                
                // Generate polygon from bearings and distances
                const polygon = [];
                let currentLat = centerLat;
                let currentLng = centerLng;
                
                // Add starting point
                polygon.push([currentLat, currentLng]);
                
                // Process each bearing and distance
                for (let i = 0; i < bearings.length; i++) {
                    const bearing = bearings[i];
                    const distance = distances[i];
                    
                    console.log(`Processing bearing ${i + 1}: ${bearing}, distance: ${distance}m`);
                    
                    // Convert bearing to degrees
                    const bearingDegrees = convertBearingToDegrees(bearing);
                    console.log(`Converted bearing to degrees: ${bearingDegrees}`);
                    
                    // Calculate new position
                    const newPosition = calculateNewPosition(currentLat, currentLng, bearingDegrees, distance);
                    
                    currentLat = newPosition.lat;
                    currentLng = newPosition.lng;
                    
                    polygon.push([currentLat, currentLng]);
                    console.log(`Added point: ${currentLat}, ${currentLng}`);
                }
                
                // Close polygon by adding the starting point again
                polygon.push([centerLat, centerLng]);
                
                console.log('Generated polygon with', polygon.length, 'points:', polygon);
                return polygon;
                
            } catch (error) {
                console.error('Error generating polygon from technical description:', error);
                return null;
            }
        }
        
        // Convert bearing string to degrees
        function convertBearingToDegrees(bearing) {
            console.log('Converting bearing to degrees:', bearing);
            
            // Handle format: "N 45 DEG 30' E"
            let match = bearing.match(/([NS])\s+(\d+)\s+DEG\s+(\d+)'\s+([EW])/i);
            if (match) {
                const direction1 = match[1].toUpperCase();
                const degrees = parseInt(match[2]);
                const minutes = parseInt(match[3]);
                const direction2 = match[4].toUpperCase();
                
                let totalDegrees = degrees + (minutes / 60);
                
                if (direction1 === 'N' && direction2 === 'E') {
                    return totalDegrees;
                } else if (direction1 === 'S' && direction2 === 'E') {
                    return 180 - totalDegrees;
                } else if (direction1 === 'S' && direction2 === 'W') {
                    return 180 + totalDegrees;
                } else if (direction1 === 'N' && direction2 === 'W') {
                    return 360 - totalDegrees;
                }
            }
            
            // Handle format: "N 45 DEG 0' E"
            match = bearing.match(/([NS])\s+(\d+)\s+DEG\s+0'\s+([EW])/i);
            if (match) {
                const direction1 = match[1].toUpperCase();
                const degrees = parseInt(match[2]);
                const direction2 = match[3].toUpperCase();
                
                if (direction1 === 'N' && direction2 === 'E') {
                    return degrees;
                } else if (direction1 === 'S' && direction2 === 'E') {
                    return 180 - degrees;
                } else if (direction1 === 'S' && direction2 === 'W') {
                    return 180 + degrees;
                } else if (direction1 === 'N' && direction2 === 'W') {
                    return 360 - degrees;
                }
            }
            
            console.error('Could not parse bearing:', bearing);
            return 0;
        }
        
        // Calculate new position from current position, bearing, and distance
        function calculateNewPosition(lat, lng, bearingDegrees, distanceMeters) {
            const R = 6371000; // Earth's radius in meters
            const latRad = lat * Math.PI / 180;
            const lngRad = lng * Math.PI / 180;
            const bearingRad = bearingDegrees * Math.PI / 180;
            
            const newLat = Math.asin(
                Math.sin(latRad) * Math.cos(distanceMeters / R) +
                Math.cos(latRad) * Math.sin(distanceMeters / R) * Math.cos(bearingRad)
            );
            
            const newLng = lngRad + Math.atan2(
                Math.sin(bearingRad) * Math.sin(distanceMeters / R) * Math.cos(latRad),
                Math.cos(distanceMeters / R) - Math.sin(latRad) * Math.sin(newLat)
            );
            
            return {
                lat: newLat * 180 / Math.PI,
                lng: newLng * 180 / Math.PI
            };
        }

       // Plot polygon generated from technical description
       function plotTechnicalDescriptionPolygon(polygon, centerLat, centerLng) {
           console.log('=== PLOTTING POLYGON AT EXACT LOCATION ===');
           console.log('📐 Polygon corners:', polygon);
           console.log('📍 EXACT Center Coordinates:', centerLat, centerLng);
           
           // Coordinate validation - same as crime map
           if (centerLat == null || centerLng == null) {
               console.error('❌ Invalid center coordinates provided');
               return;
           }
           
           // Ensure coordinates are numbers with full precision
           const exactCenterLat = parseFloat(centerLat);
           const exactCenterLng = parseFloat(centerLng);
           
           console.log(`🎯 Using EXACT CENTER: lat=${exactCenterLat}, lng=${exactCenterLng}`);
           
           // Check if map is available
           if (!map || typeof map === 'undefined') {
               console.error('❌ Map not available for plotting polygon');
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
                       <h4 style="margin: 0; font-size: 16px;">🏭 Machinery Property Details</h4>
                       <p style="margin: 5px 0 0 0; font-size: 11px; opacity: 0.9;">${barangayName}, Bago City</p>
                   </div>
                   
                   <div style="margin-bottom: 10px; padding: 10px; background: #f8f9fa; border-radius: 4px;">
                       <p style="margin: 4px 0; font-size: 13px;"><strong>👤 Owner:</strong> ${ownerName}</p>
                       <p style="margin: 4px 0; font-size: 13px;"><strong>📋 Classification:</strong> ${classification}</p>
                   </div>
                   
                   <div style="margin-bottom: 10px;">
                       <p style="margin: 4px 0; font-size: 12px;"><strong>📍 PIN:</strong> ${pin}</p>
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
            window.technicalDescriptionLayer.addLayers(cornerMarkers);
            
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
                
                // Add barangay marker for reference
                const barangayName = barangaySelect.options[barangaySelect.selectedIndex].text.trim();
                addBarangayMarker(barangayName, centerLat, centerLng);
                
                // Center map on exact barangay coordinates
                centerMapOnExactLocation(centerLat, centerLng);
                
                // Plot the fallback polygon at exact barangay location
                plotTechnicalDescriptionPolygon(fallbackPolygon, centerLat, centerLng);
            }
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

        // Automatic function with debouncing for real-time coordinate marker updates
        let coordinateDebounceTimer = null;
        let coordinateMarker = null;
        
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
                            box-shadow: 0 3px 10px rgba(0,0,0,0.4);
                        "></div>
                        <div style="
                            position: absolute;
                            top: 50%;
                            left: 50%;
                            transform: translate(-50%, -50%) rotate(45deg);
                            background: white;
                            width: 10px;
                            height: 10px;
                            border-radius: 50%;
                        "></div>
                    </div>
                `,
                iconSize: [30, 30],
                iconAnchor: [15, 30],
                popupAnchor: [0, -30]
            });
            
            // Add marker to map
            coordinateMarker = L.marker([lat, lng], { icon: pinIcon }).addTo(map);
            coordinateMarker.bindPopup(`
                <div style="font-family: Arial, sans-serif;">
                    <h5 style="margin: 0 0 5px 0; color: #dc3545;">📍 Reference Point</h5>
                    <p style="margin: 3px 0;"><strong>Coordinates:</strong></p>
                    <p style="margin: 3px 0;">Lat: ${lat.toFixed(6)}</p>
                    <p style="margin: 3px 0;">Lng: ${lng.toFixed(6)}</p>
                    <p style="margin: 8px 0 0 0; font-size: 11px; color: #666;">Starting point for technical description</p>
                </div>
            `).openPopup();
            
            // Center map on the pinpoint
            map.setView([lat, lng], 18);
            
            // Update hidden form fields
            document.getElementById('interactive-latitude-hidden').value = lat;
            document.getElementById('interactive-longitude-hidden').value = lng;
            
            console.log('📍 Coordinate marker shown at:', lat, lng);
        }
        
        // Auto-locate property from PIN (legacy function - keeping for compatibility)
        function autoLocateFromPIN(pin) {
            locateLotByPINFromMainForm(pin);
        }
        
        // Add barangay marker
        function addBarangayMarker(barangayName, lat, lng) {
            if (map && marker) {
                map.removeLayer(marker);
            }
            
            if (map) {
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
                
                // Also add a detailed popup for additional information
                marker.bindPopup(`
                    <div style="font-family: Arial, sans-serif; min-width: 200px; text-align: center;">
                        <h4 style="margin: 0 0 8px 0; color: #28a745;">${barangayName}</h4>
                        <p style="margin: 3px 0;"><strong>Barangay Center</strong></p>
                        <p style="margin: 3px 0;"><strong>Coordinates:</strong><br>${lat.toFixed(6)}, ${lng.toFixed(6)}</p>
                        <p style="margin: 3px 0; font-size: 12px; color: #666;">Property reference location</p>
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
        
        // Initialize map
        function initializeMap() {
            console.log('Initializing map...');
            
            // Check if Leaflet is loaded
            if (typeof L === 'undefined') {
                console.error('Leaflet library not loaded!');
                return;
            }
            
            // Make sure the map section is visible (same as land_registration.php)
            const mapSection = document.getElementById('interactive-map-section');
            if (mapSection) {
                mapSection.style.display = 'block';
                console.log('Map section made visible');
            }
            
            // Check if map container exists - try interactive map first, then fallback to property-map (same as land_registration.php)
            let mapContainer = document.getElementById('interactive-property-map');
            if (!mapContainer) {
                mapContainer = document.getElementById('property-map');
            }
            if (!mapContainer) {
                console.error('Map container not found!');
                return;
            }
            
            console.log('Map container found:', mapContainer);
            
            // Initialize the map immediately (same as land_registration.php)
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
                
                // Add 3D toggle button (same as land_registration.php)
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
                
                // 3D view functionality (same as land_registration.php)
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
                    let coordinates = polygonLatLngs.map(latlng => [latlng.lat, latlng.lng]);

                    // ⭐ CRITICAL: Ensure polygon is closed (first and last points are the same) for Turf.js
                    // This matches land_registration.php exactly
                    if (coordinates.length > 0) {
                        const first = coordinates[0];
                        const last = coordinates[coordinates.length - 1];
                        if (Math.abs(first[0] - last[0]) > 1e-9 || Math.abs(first[1] - last[1]) > 1e-9) {
                            coordinates.push([first[0], first[1]]); // Close the polygon
                        }
                    }

                    const normalizedCoords = [...coordinates];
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
                                console.log('   Field name:', targetEl.name);
                                console.log('   Field ID:', targetEl.id);
                                console.log('   Value length:', coordsJson.length, 'chars');
                                console.log('   First 100 chars:', coordsJson.substring(0, 100));
                                console.log('   ⭐ These coordinates WILL be submitted with form POST');
                                console.log('   ⭐ After admin approval, polygon WILL appear in map_view.php');
                                
                                // ⭐ CRITICAL: Verify the field is actually in the form
                                const form = targetEl.closest('form');
                                if (form) {
                                    console.log('   ✅ Field is inside form:', form.id || 'unnamed');
                                } else {
                                    console.error('   ❌ CRITICAL: Field is NOT inside a form element!');
                                    // Move it into the form
                                    const registrationForm = document.getElementById('registrationForm');
                                    if (registrationForm) {
                                        registrationForm.appendChild(targetEl);
                                        console.log('   ✅ Field moved into registrationForm');
                                    }
                                }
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
                        console.log('✅ Reference point and boundary lines auto-populated from drawn polygon');
                    } catch (populateError) {
                        console.error('Error populating reference point or boundary lines from polygon:', populateError);
                    }

                    showNotification('✅ Boundary saved and locked! Area: ' + area.toFixed(2) + ' sq.m. - No more editing allowed', 'success');
                    console.log('🔒 Polygon is now LOCKED and SAVED. Cannot be moved or edited.');
                    console.log('   ⭐ After form submission and admin approval, this polygon will appear in map_view.php');
                    console.log('   ⭐ Same workflow as land_registration.php - exact process');
                    
                    // ⭐ FINAL VERIFICATION: Ensure coordinates are in hidden field
                    const finalCheck = document.getElementById('drawn-polygon-coordinates');
                    if (finalCheck && finalCheck.value) {
                        try {
                            const finalParsed = JSON.parse(finalCheck.value);
                            console.log('   ✅✅✅ FINAL VERIFICATION: Coordinates confirmed in hidden field');
                            console.log('   Points:', finalParsed.length);
                            console.log('   Field name:', finalCheck.name);
                            console.log('   Field ID:', finalCheck.id);
                            console.log('   ⭐ These coordinates WILL be submitted with the form');
                            console.log('   ⭐ After admin approval, polygon WILL appear in map_view.php');
                        } catch (e) {
                            console.error('   ❌ FINAL VERIFICATION FAILED: Invalid JSON in hidden field');
                        }
                    } else {
                        console.error('   ❌ CRITICAL: Hidden field is empty after polygon creation!');
                    }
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
                        `);
                        e.layer.openPopup();
                    }
                });
                
            } catch (error) {
                console.error('Error initializing map:', error);
            }
        }
        
        // Add Bago City marker
        function addBagoCityMarker() {
            if (map) {
                const bagoMarker = L.marker([10.53633, 122.83119]).addTo(map);
                bagoMarker.bindPopup('<b>Bago City Center</b><br>Map is working!');
            }
        }
        
        // Show notification function
        function showNotification(message, type = 'info') {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `alert alert-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'} alert-dismissible fade show`;
            notification.style.position = 'fixed';
            notification.style.top = '20px';
            notification.style.right = '20px';
            notification.style.zIndex = '9999';
            notification.style.minWidth = '300px';
            
            notification.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(notification);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 5000);
        }
        
        // Initialize advanced mapping when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM Content Loaded - Initializing advanced mapping...');
            
            // Debug: Check if map container exists
            const mapContainer = document.getElementById('interactive-property-map');
            console.log('Map container found on DOM load:', mapContainer);
            
            // Initialize advanced mapping system
            initializeAdvancedMapping();
            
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
        
        // Initialize map after a short delay to ensure everything is loaded (same as land_registration.php)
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
        
        function resolveBarangayCoordinates(barangayName) {
            if (!barangayName) return null;
            const normalized = barangayName.trim().toUpperCase();
            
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
        
        // Make function globally accessible
        window.autoFillReferencePointFromBarangay = autoFillReferencePointFromBarangay;
        
        // PIN validation and auto-fill function (enhanced from land_registration.php)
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
        
        // Make function globally accessible (same as land_registration.php)
        window.validateAndAutoFillPIN = validateAndAutoFillPIN;
        
        // Barangay mapping for auto-fill functionality
        window.barangayMapping = {
            '01': [
                { code: '0001', name: 'POBLACION' },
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
                { code: '0013', name: 'ILIJAN' },
                { code: '0015', name: 'MA-AO BO' },
                { code: '0016', name: 'DON JORGE L. ARANETA' },
                { code: '0017', name: 'MAILUM' }
            ]
        };
        
        // PIN validation and auto-fill function for ADDITIONAL PROPERTIES
        window.validateAndAutoFillAdditionalPIN = function(input, propertyCount) {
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

            // Rebuild formatted string with hyphens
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
            var validationMessage = document.getElementById('additional-pin-validation-message-' + propertyCount);
            var districtSelect = document.getElementById('additional_district_' + propertyCount);
            var barangaySelect = document.getElementById('additional_barangay_' + propertyCount);

            // If full format reached (18 chars), run strict validation
            if (formatted.length === 18) {
                var pinPattern = /^144-(\d{2})-(\d{4})-(\d{1,2})-(\d{1,3})$/;
                var match = formatted.match(pinPattern);
                if (match) {
                    var districtCode = match[1];
                    var barangayCode = match[2];
                    var sectionCode = match[3];
                    var parcelCode = match[4];
                    
                    // Validate district code (must be 01 or 02)
                    if (!['01', '02'].includes(districtCode)) {
                        if (validationMessage) {
                            validationMessage.textContent = 'District code must be 01 or 02';
                            validationMessage.style.display = 'block';
                        }
                        input.style.borderColor = '#dc3545';
                        return;
                    }
                    
                    // Validate barangay code exists
                    var barangayMapping = {
                        '0001': 'POBLACION', '0002': 'ABUANAN', '0003': 'ALIANZA', '0004': 'ATIPULUAN',
                        '0005': 'BACONG-MONTILLA', '0006': 'BAGROY', '0007': 'BALINGASAG', '0008': 'BINUBUHAN',
                        '0009': 'BUSAY', '0010': 'CALUMANGAN', '0011': 'CARIDAD', '0012': 'DULAO',
                        '0013': 'ILIJAN', '0014': 'LAG-ASAN', '0015': 'MA-AO BO', '0016': 'DON JORGE L. ARANETA',
                        '0017': 'MAILUM', '0018': 'MALINGIN', '0019': 'NAPOLES', '0020': 'PACOL',
                        '0021': 'SAGASA', '0022': 'SAMPNIT', '0023': 'TABUNAN', '0024': 'TALOC'
                    };
                    
                    var barangayName = barangayMapping[barangayCode];
                    if (!barangayName) {
                        if (validationMessage) {
                            validationMessage.textContent = 'Invalid barangay code: ' + barangayCode;
                            validationMessage.style.display = 'block';
                        }
                        input.style.borderColor = '#dc3545';
                        return;
                    }
                    
                    // Auto-fill District field
                    if (districtSelect) {
                        districtSelect.value = districtCode;
                        districtSelect.style.borderColor = '#28a745';
                    }
                    
                    // Auto-fill Barangay field - need to populate options first
                    if (barangaySelect) {
                        // Clear and populate barangay options based on district
                        barangaySelect.innerHTML = '<option value="">-- Auto-filled from PIN --</option>';
                        
                        if (window.barangayMapping && window.barangayMapping[districtCode]) {
                            window.barangayMapping[districtCode].forEach(function(barangay) {
                                var option = document.createElement('option');
                                option.value = barangay.name;
                                option.textContent = barangay.name;
                                barangaySelect.appendChild(option);
                            });
                        }
                        
                        // Set the value
                        setTimeout(function() {
                            barangaySelect.value = barangayName;
                            barangaySelect.style.borderColor = '#28a745';
                            
                            // Enable area field when barangay is selected (but DO NOT auto-fill)
                            var areaField = document.querySelector(`input[name="additional_area_${propertyCount}"]`);
                            if (areaField) {
                                areaField.disabled = false;
                                areaField.placeholder = 'Enter area in square meters';
                                areaField.style.borderColor = '';
                            }
                        }, 100);
                    }
                    
                    input.style.borderColor = '#28a745';
                    if (validationMessage) {
                        validationMessage.style.display = 'none';
                    }
                    
                    console.log('✅ Additional Property ' + propertyCount + ' PIN validated:', formatted);
                } else {
                    if (validationMessage) {
                        validationMessage.textContent = 'Invalid PIN format';
                        validationMessage.style.display = 'block';
                    }
                    input.style.borderColor = '#dc3545';
                }
            } else {
                // Clear validation message for partial PIN
                if (validationMessage) {
                    validationMessage.style.display = 'none';
                }
                input.style.borderColor = '';
            }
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
            
            // Clear existing options but preserve PIN input
            barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';
            // DON'T clear PIN input - preserve user's input
            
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
                
                console.log('District code:', districtCode);
                console.log('Barangay code:', barangayCode);
                
                if (barangayCode) {
                    // Generate base PIN: 144-district-barangay-
                    const basePIN = `144-${districtCode}-${barangayCode}-`;
                    
                    console.log('Generated base PIN:', basePIN);
                    
                    // Set the base PIN and enable the field for manual input
                    pinInput.value = basePIN;
                    pinInput.classList.remove('is-loading', 'is-invalid');
                    pinInput.classList.add('is-valid');
                    pinInput.disabled = false;
                    
                    // Update property barangay text field
                    const propertyBarangayTextInput = document.getElementById('property-barangay-text');
                    if (propertyBarangayTextInput) {
                        propertyBarangayTextInput.value = barangaySelect.value;
                    }
                    
                    console.log('✅ PIN generated and set:', basePIN);
                }
            }
        };
        
        // Function to check and generate shape (placeholder for compatibility)
        window.checkAndGenerateShape = function() {
            console.log('checkAndGenerateShape called - placeholder function');
        };
        
        // Function to show pinpoint when barangay is selected
        function showBarangayPinpoint(barangayName) {
            if (!barangayName || barangayName === '' || barangayName === '-- Auto-filled from PIN --' || barangayName === '-- Select Barangay --') {
                return;
            }
            
            const coords = resolveBarangayCoordinates(barangayName);
            if (coords) {
                const coordString = `${coords.lat}, ${coords.lng}`;
                
                // Show marker on map (if map is available)
                if (window.map) {
                    if (typeof showCoordinateMarker === 'function') {
                        showCoordinateMarker(coordString);
                    } else if (typeof showCoordinateMarkerAuto === 'function') {
                        showCoordinateMarkerAuto(coordString);
                    }
                }
                
                // Auto-fill reference point (ALWAYS call this, even if map isn't ready)
                autoFillReferencePointFromBarangay(barangayName, { triggerMapUpdate: false });
            } else {
                console.warn(`Unable to resolve coordinates for barangay: ${barangayName}`);
            }
        }
        
        // Make function globally accessible
        window.showBarangayPinpoint = showBarangayPinpoint;
        
        // Function to center map on selected barangay (without auto-generating shape)
        function centerMapOnBarangay(barangayName) {
            if (!barangayName || barangayName === '' || barangayName === '-- Auto-filled from PIN --' || barangayName === '-- Select Barangay --') {
                return;
            }
            
            console.log('Centering map on barangay:', barangayName);
            
            const coords = resolveBarangayCoordinates(barangayName);
            if (coords) {
                // Center map on barangay location (if map is available)
                if (window.map) {
                    window.map.setView([coords.lat, coords.lng], 16, {
                        animate: true,
                        duration: 1
                    });
                    console.log(`Map centered on ${barangayName} at:`, coords);
                }
                
                // Notification removed as requested
                // if (typeof showNotification === 'function') {
                //     showNotification(`Map centered on ${barangayName}. You can now start drawing your property shape.`, 'info');
                // }
                
                // Auto-fill reference point (ALWAYS call this, even if map isn't ready)
                autoFillReferencePointFromBarangay(barangayName);
            } else {
                console.log('Barangay coordinates not found:', barangayName);
            }
        }
        
        // Make function globally accessible
        window.centerMapOnBarangay = centerMapOnBarangay;
        
        // ==============================================
        // ADDITIONAL PROPERTIES - USE MAIN MAP
        // ==============================================
        // Note: Additional properties now use the main map for plotting
        // All drawing functionality is handled by the main map's drawing tools
        
        function initializeAdditionalPropertyDrawing(propertyCount) {
            // This function is no longer needed - additional properties use the main map
            console.log('Additional properties now use the main map for plotting');
            return;
        }
        
        // Manual drawing initialization is now integrated into initializeMap() function
        
        // ===========================
        // Property Image Upload Functions
        // ===========================
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length > 0) {
                const fileInput = document.getElementById('property-images');
                addFilesToInput(fileInput, files);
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
                addMoreContainer.style.display = 'block';
                const addButton = addMoreContainer.querySelector('button');
                if (addButton) {
                    addButton.innerHTML = '<i class="fas fa-plus"></i> Add Property Images';
                }
                imageCount.textContent = '0';
            }
        }
        
        function removeImage(index) {
            const input = document.getElementById('property-images');
            const addMoreContainer = document.getElementById('add-more-container');
            
            // Update the global selectedFiles array
            if (window.selectedFiles && window.selectedFiles.length > index) {
                window.selectedFiles.splice(index, 1);
                
                // Update the input with remaining files
                const dt = new DataTransfer();
                window.selectedFiles.forEach(file => dt.items.add(file));
                input.files = dt.files;
            } else if (input.files && input.files.length > index) {
                // Fallback: create new array without the removed file
                const files = Array.from(input.files);
                files.splice(index, 1);
                
                const dt = new DataTransfer();
                files.forEach(file => dt.items.add(file));
                input.files = dt.files;
                
                // Update global array
                window.selectedFiles = files;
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
        
        // ===========================
        // Owner ID Upload Functions
        // ===========================
        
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
                isProcessingOwnerId = false;
                return;
            }
            
            // Check file size (5MB limit)
            if (file.size > 5 * 1024 * 1024) {
                alert('Image size must be less than 5MB: ' + file.name);
                input.value = '';
                isProcessingOwnerId = false;
                return;
            }
            
            // Get preview elements
            const previewContainer = document.getElementById('owner-id-preview-container');
            const previewGrid = document.getElementById('owner-id-preview-grid');
            const addMoreContainer = document.getElementById('owner-id-add-more-container');
            
            if (!previewContainer || !previewGrid) {
                console.error('Preview container or grid not found!');
                isProcessingOwnerId = false;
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
        
        // Initialize drag and drop for property images
        document.addEventListener('DOMContentLoaded', function() {
            const uploadArea = document.getElementById('property-upload-area');
            if (uploadArea) {
                ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                    uploadArea.addEventListener(eventName, preventDefaults, false);
                });
                
                ['dragenter', 'dragover'].forEach(eventName => {
                    uploadArea.addEventListener(eventName, highlight, false);
                });
                
                ['dragleave', 'drop'].forEach(eventName => {
                    uploadArea.addEventListener(eventName, unhighlight, false);
                });
                
                // Handle dropped files
                uploadArea.addEventListener('drop', handleDrop, false);
            }
        });
        
    </script>
</body>
</html>
