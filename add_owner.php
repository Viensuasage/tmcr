<?php
session_start();
require 'db_connect.php';

// Allow superadmin, operator, and computer_operator to access
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

// Set page title for the header
$page_title = "Add New Property Owner";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fname = trim($_POST['Fname']);
    $mname = trim($_POST['Mname']);
    $lname = trim($_POST['Lname']);
    $address = trim($_POST['Address']);
    
    // Validate required fields
    if (empty($fname) || empty($lname)) {
        $_SESSION['error'] = "First Name and Last Name are required fields.";
        header("Location: add_owner.php");
        exit;
    }
    
    // Get properties array
    $properties = $_POST['properties'];
    
    // Validate all properties first
    foreach ($properties as $property_index => $property) {
        $pin = $property['PIN'];
        $lot_no = $property['Lot_No'];
        $title_no = $property['Title_No'];
        $tdn = $property['TDN'];
        $district = $property['district'];
        $barangay = $property['barangay'];

        // Remove dashes from TDN for storage and validation
        $clean_tdn = str_replace('-', '', $tdn);

        // Validate TDN - must be exactly 12 digits after removing dashes
        if (!preg_match('/^[0-9]{12}$/', $clean_tdn)) {
            $_SESSION['error'] = "TDN must be exactly 12 digits in format YYYY-XXX-XXXXX for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }
        
        // Parse TDN components for additional validation
        $tdn_parts = explode('-', $tdn);
        if (count($tdn_parts) !== 3) {
            $_SESSION['error'] = "TDN must be in format YYYY-XXX-XXXXX for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }
        
        $year = $tdn_parts[0];
        $section = $tdn_parts[1];
        $parcel = $tdn_parts[2];
        
        // Validate year (must be 4 digits)
        if (!preg_match('/^\d{4}$/', $year)) {
            $_SESSION['error'] = "TDN year must be exactly 4 digits for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }
        
        // Validate section (must be 1-3 digits, max 999)
        if (!preg_match('/^\d{1,3}$/', $section) || intval($section) < 1 || intval($section) > 999) {
            $_SESSION['error'] = "TDN section must be 1-3 digits (1-999) for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }
        
        // Validate parcel (must be exactly 5 digits, max 99999)
        if (!preg_match('/^\d{5}$/', $parcel) || intval($parcel) < 1 || intval($parcel) > 99999) {
            $_SESSION['error'] = "TDN parcel must be exactly 5 digits (00001-99999) for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }

        // Validate PIN format: 144-DD-BBBB-SS-PPP (15 characters total)
        if (!preg_match('/^144-\d{2}-\d{4}-\d{2}-\d{3}$/', $pin)) {
            $_SESSION['error'] = "PIN must be in format 144-DD-BBBB-SS-PPP for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }
        
        // Extract PIN components for validation
        $pin_parts = explode('-', $pin);
        $city_code = $pin_parts[0];
        $district_code = $pin_parts[1];
        $barangay_code = $pin_parts[2];
        $section_code = $pin_parts[3];
        $parcel_code = $pin_parts[4];
        
        // Validate city code (must be 144)
        if ($city_code !== '144') {
            $_SESSION['error'] = "City code must be 144 (Bago City) for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }
        
        // Validate district code (must be 01 or 02)
        if (!in_array($district_code, ['01', '02'])) {
            $_SESSION['error'] = "District code must be 01 or 02 for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }
        
        // Validate barangay code (must be 4 digits)
        if (!preg_match('/^\d{4}$/', $barangay_code)) {
            $_SESSION['error'] = "Barangay code must be 4 digits for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }
        
        // Validate section code (must be 01-99)
        if (!preg_match('/^(0[1-9]|[1-9][0-9])$/', $section_code)) {
            $_SESSION['error'] = "Section code must be between 01-99 for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }
        
        // Validate parcel code (must be 001-999)
        if (!preg_match('/^(00[1-9]|0[1-9][0-9]|[1-9][0-9][0-9])$/', $parcel_code)) {
            $_SESSION['error'] = "Parcel code must be between 001-999 for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }
        
        // CRITICAL: Validate that the barangay code exists and belongs to the specified district
        $validBarangayCodes = [
            // District 1 Barangays
            '01' => ['0001', '0006', '0007', '0009', '0010', '0011', '0012', '0014', '0018', '0019', '0020', '0021', '0022', '0023', '0024'],
            // District 2 Barangays  
            '02' => ['0002', '0003', '0004', '0005', '0008', '0013', '0015', '0016', '0017']
        ];
        
        // Check if the barangay code exists in the specified district
        if (!isset($validBarangayCodes[$district_code]) || !in_array($barangay_code, $validBarangayCodes[$district_code])) {
            $_SESSION['error'] = "Invalid barangay code '{$barangay_code}' for District {$district_code}. Barangay code does not exist or does not belong to this district for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }
        
        // Additional validation: Check if the barangay code from PIN matches the selected barangay in the form
        if ($barangay_code !== $barangay) {
            $_SESSION['error'] = "PIN barangay code '{$barangay_code}' does not match the selected barangay '{$barangay}' for property " . $property_index . ". Please ensure PIN and form selections are consistent.";
            header("Location: add_owner.php");
            exit;
        }
        
        // Additional validation: Check if the district code from PIN matches the selected district in the form
        if ($district_code !== $district) {
            $_SESSION['error'] = "PIN district code '{$district_code}' does not match the selected district '{$district}' for property " . $property_index . ". Please ensure PIN and form selections are consistent.";
            header("Location: add_owner.php");
            exit;
        }

        // Validate Title Number format
        if (!preg_match('/^T-\d{5}$/', $title_no)) {
            $_SESSION['error'] = "Title Number must be in format T-23467 for property " . $property_index;
            header("Location: add_owner.php");
            exit;
        }

        // Check if TDN already exists
        $check_tdn = $pdo->prepare("SELECT COUNT(*) FROM owner WHERE TDN = ?");
        $check_tdn->execute([$clean_tdn]);
        $tdn_exists = $check_tdn->fetchColumn();

        if ($tdn_exists > 0) {
            // Store form data in session to preserve it
            $_SESSION['form_data'] = [
                'Fname' => $fname,
                'Mname' => $mname,
                'Lname' => $lname,
                'Address' => $address,
                'properties' => $properties
            ];
            $_SESSION['error'] = "TDN already exists for property " . $property_index . ". Please use a different TDN.";
            header("Location: add_owner.php");
            exit;
        }
        
        // Check if PIN already exists
        $check_pin = $pdo->prepare("SELECT COUNT(*) FROM owner WHERE PIN = ?");
        $check_pin->execute([$pin]);
        $pin_exists = $check_pin->fetchColumn();

        if ($pin_exists > 0) {
            // Store form data in session to preserve it
            $_SESSION['form_data'] = [
                'Fname' => $fname,
                'Mname' => $mname,
                'Lname' => $lname,
                'Address' => $address,
                'properties' => $properties
            ];
            $_SESSION['error'] = "PIN already exists for property " . $property_index . ". Please use a different PIN.";
            header("Location: add_owner.php");
            exit;
        }
    }
    
    // Insert all properties as separate owner records
    foreach ($properties as $property_index => $property) {
        $pin = $property['PIN'];
        $lot_no = $property['Lot_No'];
        $title_no = $property['Title_No'];
        $tdn = $property['TDN'];
        $district = $property['district'];
        $barangay = $property['barangay'];
        
        $clean_tdn = str_replace('-', '', $tdn);
        // Store PIN with hyphens to preserve format
        $clean_pin = $pin;
        
        // Insert main owner record
        $stmt = $pdo->prepare("INSERT INTO owner (Fname, Mname, Lname, Address, PIN, Lot_No, Title_No, TDN, District, Barangay) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$fname, $mname, $lname, $address, $clean_pin, $lot_no, $title_no, $clean_tdn, $district, $barangay]);
        
        // Handle co-owners if they exist
        if (isset($property['co_owners']) && is_array($property['co_owners'])) {
            foreach ($property['co_owners'] as $co_owner) {
                $co_fname = trim($co_owner['Fname']);
                $co_mname = trim($co_owner['Mname']);
                $co_lname = trim($co_owner['Lname']);
                $co_address = trim($co_owner['Address']);
                
                // Only insert co-owner if they have valid names
                if (!empty($co_fname) && !empty($co_lname)) {
                    // Insert co-owner record with same property details
                    $stmt = $pdo->prepare("INSERT INTO owner (Fname, Mname, Lname, Address, PIN, Lot_No, Title_No, TDN, District, Barangay) 
                                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$co_fname, $co_mname, $co_lname, $co_address, $clean_pin, $lot_no, $title_no, $clean_tdn, $district, $barangay]);
                }
            }
        }
    }
    
    $_SESSION['message'] = "Owner with " . count($properties) . " properties saved successfully!";
    
    // Clear any stored form data after successful submission
    unset($_SESSION['form_data']);

    header("Location: owner_management.php");
    exit;
}
?>

<?php include 'includes/header.php'; ?>

<!-- Include the sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="page-title"><?php echo $page_title; ?></h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item"><a href="owner_management.php">Owner Management</a></li>
            <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
    <!-- Custom CSS -->
    <style>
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
            background: #1E90FF;
            border-bottom: 1px solid #dee2e6;
        }
        
        .form-header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }
        
        .form-header p {
            font-size: 1rem;
            margin: 8px 0 0 0;
            opacity: 0.9;
        }
        
        .form-body {
            padding: 30px;
        }
        
        .form-section {
            margin: 30px 0 20px 0;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin: 30px 0 20px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #dee2e6;
        }
        
        
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .form-group {
            flex: 1;
            min-width: 250px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .form-group.full-width {
            flex: 1 1 100%;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
            word-wrap: break-word;
            overflow-wrap: break-word;
            text-align: center;
            width: 100%;
        }
        
        .form-label.required::after {
            content: ' *';
            color: #6c757d;
        }

        /* Remove red borders from form elements */
        .form-control.is-invalid,
        .form-control:invalid,
        select.is-invalid,
        select:invalid,
        input.is-invalid,
        input:invalid {
            border-color: #dee2e6 !important;
            box-shadow: none !important;
        }

        /* Remove red borders from all form elements */
        .form-control,
        select,
        input {
            border-color: #dee2e6 !important;
        }

        .form-control:focus,
        select:focus,
        input:focus {
            border-color: #007bff !important;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1) !important;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #007bff;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.2s ease;
            background: white;
            color: #333;
            text-align: center;
            box-sizing: border-box;
            word-wrap: break-word;
            overflow-wrap: break-word;
            white-space: normal;
            min-height: 45px;
            line-height: 1.2;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
            text-align: center;
        }
        
        .input-group {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }
        
        .input-icon {
            position: absolute;
            left: 12px;
            color: #6c757d;
            z-index: 2;
        }
        
        .input-group .form-control {
            padding-left: 40px;
            text-align: center;
        }
        
        /* Fix for dropdown styling */
        .input-group select.form-control {
            padding-left: 40px;
            padding-right: 40px;
            text-align: center;
            text-align-last: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 16px;
        }
        
        .input-group select.form-control::-ms-expand {
            display: none;
        }
        
        /* Ensure dropdown text is properly displayed */
        .input-group select.form-control option {
            padding: 8px 12px;
            font-size: 0.95rem;
            background: white;
            color: #333;
            line-height: 1.4;
            min-height: 20px;
        }
        
        /* Fix for placeholder text in dropdowns */
        .input-group select.form-control:invalid,
        .input-group select.form-control option[value=""] {
            color: #6c757d;
        }
        
        .input-group select.form-control option[value=""] {
            font-style: italic;
        }
        
        /* Ensure selected option text is visible */
        .input-group select.form-control:not(:invalid) {
            color: #333;
        }
        
        /* Ensure placeholder is visible when no option is selected */
        .input-group select.form-control:invalid {
            color: #6c757d !important;
        }
        
        /* Style for when a valid option is selected */
        .input-group select.form-control:valid {
            color: #333 !important;
        }
        
        /* Ensure the first option (placeholder) is always visible */
        .input-group select.form-control option:first-child {
            color: #6c757d !important;
            font-style: italic;
        }
        
        /* Additional styling to ensure placeholder visibility */
        .input-group select.form-control:not([data-selected="true"]) {
            color: #6c757d !important;
        }
        
        /* When dropdown has no value selected, show placeholder styling */
        .input-group select.form-control[data-selected="false"] {
            color: #6c757d !important;
            font-style: italic;
        }
        
        /* Override any browser default styling that might be causing issues */
        .input-group select.form-control {
            color: inherit !important;
            text-overflow: ellipsis;
            white-space: nowrap;
            overflow: hidden;
        }
        
        /* When a valid option is selected, show it in normal text */
        .input-group select.form-control:valid,
        .input-group select.form-control[data-selected="true"] {
            color: #333 !important;
            font-style: normal;
            text-overflow: ellipsis;
            white-space: nowrap;
            overflow: hidden;
        }
        
        /* Hover effect for dropdown */
        .input-group select.form-control:hover {
            border-color: #007bff;
        }
        
        /* Focus effect for dropdown */
        .input-group select.form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
            background-color: white;
        }
        
        .form-text {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .form-footer {
            padding: 20px 25px;
            border-top: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-primary:hover {
            background: #0056b3;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        .btn-info {
            background: #17a2b8;
            color: white;
        }
        
        .btn-info:hover {
            background: #138496;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        /* Property Cards Styling */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .property-card {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            position: relative;
            transition: all 0.3s ease;
        }
        
        .property-card:hover {
            border-color: #007bff;
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.1);
        }
        
        .property-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #dee2e6;
        }
        
        .property-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #007bff;
            margin: 0;
        }
        
        .remove-property-btn {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.8rem;
        }
        
        .remove-property-btn:hover {
            background: #c82333;
            transform: scale(1.1);
        }
        
        /* Co-Ownership Styling */
        .co-ownership-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #dee2e6;
        }
        
        .co-ownership-header {
            margin-bottom: 15px;
        }
        
        .co-ownership-title {
            font-size: 1rem;
            font-weight: 600;
            color: #495057;
            margin: 0;
            display: flex;
            align-items: center;
        }
        
        .co-owners-container {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .co-owner-card {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            position: relative;
        }
        
        .co-owner-card:last-child {
            margin-bottom: 15px;
        }
        
        .co-owner-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .co-owner-title {
            font-size: 0.95rem;
            font-weight: 600;
            color: #495057;
            margin: 0;
        }
        
        .remove-co-owner-btn {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.7rem;
        }
        
        .remove-co-owner-btn:hover {
            background: #c82333;
            transform: scale(1.1);
        }
        
        .btn-outline-info {
            background: transparent;
            color: #17a2b8;
            border: 1px solid #17a2b8;
        }
        
        .btn-outline-info:hover {
            background: #17a2b8;
            color: white;
            transform: translateY(-1px);
        }
        
        /* Validation error styling */
        .validation-error {
            color: #dc3545;
            font-size: 0.85rem;
            margin-top: 5px;
            display: block;
            font-weight: 500;
            padding: 4px 8px;
            border-radius: 4px;
            background-color: rgba(220, 53, 69, 0.1);
            border-left: 3px solid #dc3545;
        }
        
        /* Validation success styling */
        .validation-success {
            color: #28a745;
            font-size: 0.85rem;
            margin-top: 5px;
            display: block;
            font-weight: 500;
            padding: 4px 8px;
            border-radius: 4px;
            background-color: rgba(40, 167, 69, 0.1);
            border-left: 3px solid #28a745;
        }
        
        @media (max-width: 768px) {
            .form-container {
                margin: 10px;
                padding: 15px;
            }
            
            .form-row {
                flex-direction: column;
            }
            
            .form-group {
                min-width: 100%;
            }
            
            .btn {
                width: 100%;
                margin: 5px 0;
            }
            
            .form-control {
                font-size: 16px; /* Prevent zoom on iOS */
                padding: 10px 12px;
            }
            
            select.form-control {
                padding-right: 35px; /* Adjust for mobile */
                background-size: 14px;
            }
            
            .form-label {
                font-size: 16px;
            }
        }
    </style>

      <div class="form-container">
        <div class="form-card">
          <div class="form-header">
            <h1><i class="fas fa-user-plus"></i> Add New Property Owner</h1>
            <p>Complete the form below to register a new property owner</p>
          </div>
          
          <div class="form-body">
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $_SESSION['error']; ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php else: ?>
                    <?php 
                    // Clear stored form data if there are no errors
                    if (isset($_SESSION['form_data'])) {
                        unset($_SESSION['form_data']);
                    }
                    ?>
                <?php endif; ?>
                
                <form method="POST" id="ownerForm" class="needs-validation" novalidate>
                    <!-- Personal Information Section -->
                    <div class="form-section">
                        <h3 class="section-title"><i class="fas fa-user"></i> Personal Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required">Last Name</label>
                                <div class="input-group">
                                    <i class="fas fa-user input-icon"></i>
                                    <input type="text" name="Lname" class="form-control" required placeholder="Enter last name" 
                                        value="<?= htmlspecialchars($_SESSION['form_data']['Lname'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label required">First Name</label>
                                <div class="input-group">
                                    <i class="fas fa-user input-icon"></i>
                                    <input type="text" name="Fname" class="form-control" required placeholder="Enter first name" 
                                        value="<?= htmlspecialchars($_SESSION['form_data']['Fname'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Middle Name</label>
                                <div class="input-group">
                                    <i class="fas fa-user input-icon"></i>
                                    <input type="text" name="Mname" class="form-control" placeholder="Enter middle name (optional)" 
                                        value="<?= htmlspecialchars($_SESSION['form_data']['Mname'] ?? '') ?>">
                                </div>
                                <div class="form-text">Optional field</div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group full-width">
                                <label class="form-label required">Address</label>
                                <div class="input-group">
                                    <i class="fas fa-map-marker-alt input-icon"></i>
                                    <input type="text" name="Address" class="form-control" required placeholder="Enter complete address" 
                                        value="<?= htmlspecialchars($_SESSION['form_data']['Address'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Properties Section -->
                    <div class="form-section">
                        <div class="section-header">
                            <h3 class="section-title"><i class="fas fa-home"></i> Property Information</h3>
                            <button type="button" class="btn btn-info btn-sm" id="addPropertyBtn">
                                <i class="fas fa-plus"></i> Add Another Property
                            </button>
                        </div>
                        
                        <!-- Properties Container -->
                        <div id="properties-container">
                            <!-- Property 1 (Default) -->
                            <div class="property-card" id="property-1">
                                <div class="property-header">
                                    <h4 class="property-title">Property 1</h4>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label required">Lot Number</label>
                                        <div class="input-group">
                                            <i class="fas fa-hashtag input-icon"></i>
                                            <input type="text" name="properties[1][Lot_No]" class="form-control" required placeholder="Enter lot number" 
                                                value="<?= htmlspecialchars($_SESSION['form_data']['properties'][1]['Lot_No'] ?? '') ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label required">Title Number</label>
                                        <div class="input-group">
                                            <i class="fas fa-file-alt input-icon"></i>
                                            <input type="text" name="properties[1][Title_No]" class="form-control" required 
                                                pattern="^T-\d{5}$" 
                                                title="Title Number must be in format T-23467" 
                                                oninput="formatTitleNumber(this)" maxlength="7"
                                                placeholder="Enter title number"
                                                value="<?= htmlspecialchars($_SESSION['form_data']['properties'][1]['Title_No'] ?? '') ?>">
                                        </div>
                                        <div class="form-text">Format: T-#####</div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <!-- Empty space to maintain 3-column layout -->
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label required">TDN (Tax Declaration Number)</label>
                                        <div class="input-group">
                                            <i class="fas fa-hashtag input-icon"></i>
                                            <input type="text" name="properties[1][TDN]" class="form-control" required 
                                                pattern="^\d{4}-\d{1,3}-\d{5}$" 
                                                title="TDN must be in format YYYY-XXX-XXXXX (Section: 1-3 digits, Parcel: exactly 5 digits)" 
                                                oninput="formatTDN(this)"
                                                onblur="validateTDNRealTime(this)"
                                                placeholder="Enter TDN"
                                                value="<?= htmlspecialchars($_SESSION['form_data']['properties'][1]['TDN'] ?? '') ?>">
                                        </div>
                                        <div id="tdn-validation-1" class="validation-error"></div>
                                        <div class="form-text">Format: YYYY-XXX-XXXXX (Section: 1-3 digits, Parcel: exactly 5 digits)</div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label required">PIN (Property Identification Number)</label>
                                        <div class="input-group">
                                            <i class="fas fa-map-marker-alt input-icon"></i>
                                            <input type="text" name="properties[1][PIN]" class="form-control" required 
                                                pattern="^144-\d{2}-\d{4}-\d{2}-\d{3}$" 
                                                title="PIN must be in format 144-DD-BBBB-SS-PPP (DD=District, BBBB=Barangay, SS=Section, PPP=Parcel)" 
                                                oninput="formatPIN(this); parsePINAndAutoFill(this)"
                                                placeholder="Start typing: 144 (Bago City)"
                                                maxlength="19"
                                                value="<?= htmlspecialchars($_SESSION['form_data']['properties'][1]['PIN'] ?? '') ?>">
                                        </div>
                                        <div id="pin-validation-1" class="validation-error"></div>
                                        <div class="form-text">Type: 144 → DD (01/02) → BBBB (4-digit barangay code) → SS (section) → PPP (parcel)</div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label required">District</label>
                                        <div class="input-group">
                                            <i class="fas fa-map input-icon"></i>
                                            <select name="properties[1][district]" class="form-control" required 
                                                onchange="validateDistrictBarangayConsistency(1); updateBarangayOptions(this)">
                                                <option value="">-- Select District --</option>
                                                <option value="01" <?= ($_SESSION['form_data']['properties'][1]['district'] ?? '') === '01' ? 'selected' : '' ?>>District 1</option>
                                                <option value="02" <?= ($_SESSION['form_data']['properties'][1]['district'] ?? '') === '02' ? 'selected' : '' ?>>District 2</option>
                                            </select>
                                        </div>
                                        <div class="invalid-feedback">Please select a district</div>
                                        <div id="district-validation-1" class="validation-error"></div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label required">Barangay</label>
                                        <div class="input-group">
                                            <i class="fas fa-map-marker input-icon"></i>
                                            <select name="properties[1][barangay]" class="form-control" required 
                                                onchange="validateDistrictBarangayConsistency(1)">
                                                <option value="">-- Select Barangay --</option>
                                                <!-- District 1 Barangays -->
                                                <option value="0001" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0001' ? 'selected' : '' ?>>POBLACION</option>
                                                <option value="0006" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0006' ? 'selected' : '' ?>>BAGROY</option>
                                                <option value="0007" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0007' ? 'selected' : '' ?>>BALINGASAG</option>
                                                <option value="0009" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0009' ? 'selected' : '' ?>>BUSAY</option>
                                                <option value="0010" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0010' ? 'selected' : '' ?>>CALUMANGAN</option>
                                                <option value="0011" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0011' ? 'selected' : '' ?>>CARIDAD</option>
                                                <option value="0012" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0012' ? 'selected' : '' ?>>DULAO</option>
                                                <option value="0014" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0014' ? 'selected' : '' ?>>LAG-ASAN</option>
                                                <option value="0018" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0018' ? 'selected' : '' ?>>MALINGIN</option>
                                                <option value="0019" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0019' ? 'selected' : '' ?>>NAPOLES</option>
                                                <option value="0020" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0020' ? 'selected' : '' ?>>PACOL</option>
                                                <option value="0021" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0021' ? 'selected' : '' ?>>SAGASA</option>
                                                <option value="0022" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0022' ? 'selected' : '' ?>>SAMPNIT</option>
                                                <option value="0023" data-district="01" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0023' ? 'selected' : '' ?>>TABUNAN</option>
                                                <option value="0024" data-district="01" <?= (isset($_SESSION['form_data']['properties'][1]['barangay']) && $_SESSION['form_data']['properties'][1]['barangay'] === '0024') ? 'selected' : '' ?>>TALOC</option>
                                                
                                                <!-- District 2 Barangays -->
                                                <option value="0002" data-district="02" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0002' ? 'selected' : '' ?>>ABUANAN</option>
                                                <option value="0003" data-district="02" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0003' ? 'selected' : '' ?>>ALIANZA</option>
                                                <option value="0004" data-district="02" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0004' ? 'selected' : '' ?>>ATIPULUAN</option>
                                                <option value="0005" data-district="02" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0005' ? 'selected' : '' ?>>BACONG-MONTILLA</option>
                                                <option value="0008" data-district="02" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0008' ? 'selected' : '' ?>>BINUBUHAN</option>
                                                <option value="0013" data-district="02" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0013' ? 'selected' : '' ?>>ILIJAN</option>
                                                <option value="0015" data-district="02" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0015' ? 'selected' : '' ?>>MA-AO BO</option>
                                                <option value="0016" data-district="02" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0016' ? 'selected' : '' ?>>DON JORGE L. ARANETA</option>
                                                <option value="0017" data-district="02" <?= ($_SESSION['form_data']['properties'][1]['barangay'] ?? '') === '0017' ? 'selected' : '' ?>>MAILUM</option>
                                            </select>
                                        </div>
                                        <div class="invalid-feedback">Please select a barangay</div>
                                        <div id="barangay-validation-1" class="validation-error"></div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <!-- Empty space to maintain 3-column layout -->
                                    </div>
                                </div>

                                <!-- Co-Ownership Section for Property 1 -->
                                <div class="co-ownership-section">
                                    <div class="co-ownership-header">
                                        <h5 class="co-ownership-title">
                                            <i class="fas fa-users"></i> Co-Ownership
                                            <div class="form-check form-check-inline ml-3">
                                                <input class="form-check-input" type="checkbox" id="coOwnershipToggle1" onchange="toggleCoOwnership(1)">
                                                <label class="form-check-label" for="coOwnershipToggle1">
                                                    Enable Co-Ownership
                                                </label>
                                            </div>
                                        </h5>
                                    </div>
                                    
                                    <div id="co-owners-container-1" class="co-owners-container" style="display: none;">
                                        <div class="co-owner-card" id="co-owner-1-1">
                                            <div class="co-owner-header">
                                                <h6 class="co-owner-title">Co-Owner 1</h6>
                                                <button type="button" class="remove-co-owner-btn" onclick="removeCoOwner(1, 1)" title="Remove Co-Owner">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                            
                                            <div class="form-row">
                                                <div class="form-group">
                                                    <label class="form-label required">Last Name</label>
                                                    <div class="input-group">
                                                        <i class="fas fa-user input-icon"></i>
                                                        <input type="text" name="properties[1][co_owners][1][Lname]" class="form-control" required placeholder="Enter last name">
                                                    </div>
                                                </div>
                                                
                                                <div class="form-group">
                                                    <label class="form-label required">First Name</label>
                                                    <div class="input-group">
                                                        <i class="fas fa-user input-icon"></i>
                                                        <input type="text" name="properties[1][co_owners][1][Fname]" class="form-control" required placeholder="Enter first name">
                                                    </div>
                                                </div>
                                                
                                                <div class="form-group">
                                                    <label class="form-label">Middle Name</label>
                                                    <div class="input-group">
                                                        <i class="fas fa-user input-icon"></i>
                                                        <input type="text" name="properties[1][co_owners][1][Mname]" class="form-control" placeholder="Enter middle name (optional)">
                                                    </div>
                                                    <div class="form-text">Optional field</div>
                                                </div>
                                            </div>
                                            
                                            <div class="form-row">
                                                <div class="form-group full-width">
                                                    <label class="form-label required">Address</label>
                                                    <div class="input-group">
                                                        <i class="fas fa-map-marker-alt input-icon"></i>
                                                        <input type="text" name="properties[1][co_owners][1][Address]" class="form-control" required placeholder="Enter complete address">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <button type="button" class="btn btn-outline-info btn-sm" onclick="addCoOwner(1)">
                                            <i class="fas fa-plus"></i> Add Another Co-Owner
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-footer">
                        <div>
                            <button type="button" class="btn btn-warning btn-sm" onclick="debugFormValidation()">
                                <i class="fas fa-bug"></i> Debug Validation
                            </button>
                        </div>
                        <div>
                            <a href="owner_management.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Owner
                            </button>
                        </div>
                    </div>
                </form>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
    
    <script>
    // Multiple properties functionality
    let propertyCounter = 1;

    // Co-ownership functionality
    let coOwnerCounters = { 1: 1 }; // Track co-owner counters for each property

    // Format TDN as user types: YYYY-XXX-XXXXX
    function formatTDN(input) {
        let value = input.value.replace(/[^\d]/g, '');
        
        // Limit to 12 characters (4+3+5)
        if (value.length > 12) {
            value = value.substring(0, 12);
        }
        
        // Apply formatting: YYYY-XXX-XXXXX
        let formatted = '';
        for (let i = 0; i < value.length; i++) {
            if (i === 4 || i === 7) {
                formatted += '-';
            }
            formatted += value[i];
        }
        
        input.value = formatted;
        
        // Validate TDN in real-time
        validateTDNRealTime(input);
    }

    // Format PIN as user types: ###-##-####-##-### (15 characters total)
    function formatPIN(input) {
        let value = input.value.replace(/[^\d]/g, '');
        
        // Limit to 15 characters (3+2+4+2+3)
        if (value.length > 15) {
            value = value.substring(0, 15);
        }
        
        // Apply formatting: ###-##-####-##-###
        let formatted = '';
        for (let i = 0; i < value.length; i++) {
            if (i === 3 || i === 5 || i === 9 || i === 11) {
                formatted += '-';
            }
            formatted += value[i];
        }
        
        input.value = formatted;
        
        // Clear district and barangay if PIN is incomplete or changed
        clearDistrictAndBarangayIfPINIncomplete(input);
        
        // Validate PIN format in real-time when complete
        if (formatted.length === 19) {
            validatePIN(input);
        }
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

    // Function to auto-populate district and barangay based on PIN
    function autoPopulateDistrictAndBarangay(districtCode, barangayCode, inputElement) {
        // Find the property card containing the input element
        const propertyCard = inputElement.closest('.property-card');
        if (!propertyCard) return;
        
        // Set district dropdown within the same property card
        const districtSelect = propertyCard.querySelector('select[name*="[district]"]');
        if (districtSelect) {
            districtSelect.value = districtCode;
            districtSelect.dispatchEvent(new Event('change'));
            
            // Wait for the barangay dropdown to be updated, then set the barangay
            setTimeout(() => {
                const barangaySelect = propertyCard.querySelector('select[name*="[barangay]"]');
                if (barangaySelect) {
                    // Find the option with the exact barangay code
                    const option = Array.from(barangaySelect.options).find(opt => opt.value === barangayCode);
                    if (option) {
                        barangaySelect.value = barangayCode;
                        barangaySelect.dispatchEvent(new Event('change'));
                    }
                }
            }, 100);
        }
    }

    // Validate PIN field for section and parcel requirements
    function validatePIN(pinInput) {
        const pinValue = pinInput.value;
        const propertyCard = pinInput.closest('.property-card');
        if (!propertyCard) return true;
        
        const propertyId = propertyCard.id.split('-')[1];
        const validationElement = document.getElementById(`pin-validation-${propertyId}`);
        
        if (!validationElement) return true;
        
        // Reset validation message
        validationElement.textContent = '';
        validationElement.className = 'validation-error';
        
        // If PIN is empty, don't validate
        if (!pinValue || pinValue.trim() === '') {
            return true;
        }
        
        // Basic format check - just ensure it starts with 144 and has some structure
        if (!pinValue.startsWith('144-')) {
            validationElement.textContent = 'PIN should start with 144-';
            return false;
        }
        
        // Parse PIN components for validation
        const parts = pinValue.split('-');
        
        // Validate district code as soon as it's entered (2 digits)
        if (parts.length >= 2 && parts[1] && parts[1].length === 2) {
            const districtCode = parts[1];
            if (!['01', '02'].includes(districtCode)) {
                validationElement.textContent = '❌ Invalid district code! Must be 01 or 02';
                return false;
            }
            
            // If district is valid, validate barangay code as soon as it's entered (4 digits)
            if (parts.length >= 3 && parts[2] && parts[2].length === 4) {
                const barangayCode = parts[2];
                
                // CRITICAL: Validate barangay code exists and belongs to the specified district
                const validBarangayCodes = {
                    '01': ['0001', '0006', '0007', '0009', '0010', '0011', '0012', '0014', '0018', '0019', '0020', '0021', '0022', '0023', '0024'],
                    '02': ['0002', '0003', '0004', '0005', '0008', '0013', '0015', '0016', '0017']
                };
                
                if (!validBarangayCodes[districtCode] || !validBarangayCodes[districtCode].includes(barangayCode)) {
                    validationElement.textContent = `❌ Invalid barangay code '${barangayCode}' for District ${districtCode}! This barangay code does not exist or does not belong to this district.`;
                    return false;
                }
                
                // Show success for valid district and barangay combination
                validationElement.textContent = `✅ Valid District: ${districtCode}, Barangay: ${barangayCode}`;
                validationElement.className = 'validation-success';
            } else if (parts[2] && parts[2].length < 4) {
                // Show progress message for incomplete barangay code
                validationElement.textContent = `✅ District ${districtCode} valid, continue typing barangay code (4 digits)`;
                validationElement.className = 'validation-error';
            }
        } else if (parts[1] && parts[1].length < 2) {
            // Show progress message for incomplete district code
            validationElement.textContent = 'Continue typing district code (2 digits)';
            validationElement.className = 'validation-error';
        }
        
        // If PIN is complete (19 characters), do full validation
        if (pinValue.length === 19) {
            if (parts.length === 5) {
                const sectionCode = parts[3];
                const parcelCode = parts[4];
                
                // Validate section code (must be 2 digits)
                if (sectionCode.length !== 2 || !/^\d{2}$/.test(sectionCode)) {
                    validationElement.textContent = 'Section code must be exactly 2 digits (01-99)';
                    return false;
                }
                
                // Validate parcel code (must be exactly 3 digits, range 001-999)
                if (parcelCode.length !== 3 || !/^\d{3}$/.test(parcelCode)) {
                    validationElement.textContent = 'Parcel code must be exactly 3 digits (001-999)';
                    return false;
                }
                
                const parcelNumber = parseInt(parcelCode, 10);
                if (parcelNumber < 1 || parcelNumber > 999) {
                    validationElement.textContent = 'Parcel code must be between 001 and 999 (3 digits minimum)';
                    return false;
                }
                
                // Additional validation: ensure parcel is exactly 3 digits and not exceeding 999
                if (parcelCode === '000') {
                    validationElement.textContent = 'Parcel code cannot be 000 - must be 001-999';
                    return false;
                }
                
                if (parcelNumber > 999) {
                    validationElement.textContent = 'Parcel code exceeds maximum value 999';
                    return false;
                }
                
                // Show complete success message
                const districtCode = parts[1];
                const barangayCode = parts[2];
                validationElement.textContent = '✅ PIN format is valid (District: ' + districtCode + ', Barangay: ' + barangayCode + ', Parcel: 3 digits, 001-999)';
                validationElement.className = 'validation-success';
                
                // Check if PIN already exists in database (debounced to avoid too many calls)
                if (typeof debouncedPINValidation !== 'undefined') {
                    debouncedPINValidation(pinValue, validationElement);
                }
                
                return true;
            }
        }
        
        // If PIN is incomplete but starts correctly, show helpful message
        if (pinValue.length < 19) {
            if (!validationElement.textContent) { // Only show if no other message is displayed
                validationElement.textContent = 'PIN incomplete - continue typing to complete format 144-DD-BBBB-SS-PPP';
                validationElement.className = 'validation-error';
            }
            return true; // Don't block submission for incomplete PIN
        }
        
        return true;
    }

    // Validate district and barangay consistency
    function validateDistrictBarangayConsistency(propertyId) {
        const propertyCard = document.getElementById(`property-${propertyId}`);
        if (!propertyCard) return true;
        
        const districtSelect = propertyCard.querySelector('select[name*="[district]"]');
        const barangaySelect = propertyCard.querySelector('select[name*="[barangay]"]');
        const districtValidation = document.getElementById(`district-validation-${propertyId}`);
        const barangayValidation = document.getElementById(`barangay-validation-${propertyId}`);
        
        if (!districtSelect || !barangaySelect) return true;
        
        // Reset validation messages
        if (districtValidation) {
            districtValidation.textContent = '';
            districtValidation.className = 'validation-error';
        }
        if (barangayValidation) {
            barangayValidation.textContent = '';
            barangayValidation.className = 'validation-error';
        }
        
        const districtValue = districtSelect.value;
        const barangayValue = barangaySelect.value;
        
        // Skip validation if either field is empty
        if (!districtValue || !barangayValue) return true;
        
        // Find the selected barangay option
        const barangayOption = Array.from(barangaySelect.options).find(opt => opt.value === barangayValue);
        
        // Check if barangay belongs to the selected district
        if (barangayOption && barangayOption.getAttribute('data-district') !== districtValue) {
            // Show validation error but don't clear the fields
            if (districtValidation) {
                districtValidation.textContent = '❌ District and barangay do not match';
                districtValidation.className = 'validation-error';
            }
            if (barangayValidation) {
                barangayValidation.textContent = '❌ District and barangay do not match';
                barangayValidation.className = 'validation-error';
            }
            
            // Add visual indicators to the form fields
            districtSelect.classList.add('is-invalid');
            barangaySelect.classList.add('is-invalid');
            
            return false;
        }
        
        // If they match, show success message and remove invalid classes
        if (districtValidation) {
            districtValidation.textContent = '✅ District and barangay match correctly';
            districtValidation.className = 'validation-success';
        }
        if (barangayValidation) {
            barangayValidation.textContent = '✅ Barangay belongs to selected district';
            barangayValidation.className = 'validation-success';
        }
        
        // Remove invalid classes if they were previously set
        districtSelect.classList.remove('is-invalid');
        districtSelect.classList.add('is-valid');
        barangaySelect.classList.remove('is-invalid');
        barangaySelect.classList.add('is-valid');
        
        return true;
    }

    // Add new property
    function addProperty() {
        propertyCounter++;
        const container = document.getElementById('properties-container');
        
        if (!container) {
            console.error('Properties container not found!');
            return;
        }
        
        const propertyHtml = `
            <div class="property-card" id="property-${propertyCounter}">
                <div class="property-header">
                    <h4 class="property-title">Property ${propertyCounter}</h4>
                    <button type="button" class="remove-property-btn" onclick="removeProperty(${propertyCounter})" title="Remove Property">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Lot Number</label>
                        <div class="input-group">
                            <i class="fas fa-hashtag input-icon"></i>
                            <input type="text" name="properties[${propertyCounter}][Lot_No]" class="form-control" required placeholder="Enter lot number">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">Title Number</label>
                        <div class="input-group">
                            <i class="fas fa-file-alt input-icon"></i>
                            <input type="text" name="properties[${propertyCounter}][Title_No]" class="form-control" required 
                                   pattern="^T-\d{5}$" 
                                   title="Title Number must be in format T-23467" 
                                   oninput="formatTitleNumber(this)" maxlength="7"
                                   placeholder="Enter title number">
                        </div>
                        <div class="form-text">Format: T-#####</div>
                    </div>
                    
                    <div class="form-group">
                        <!-- Empty space to maintain 3-column layout -->
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">TDN (Tax Declaration Number)</label>
                        <div class="input-group">
                            <i class="fas fa-hashtag input-icon"></i>
                            <input type="text" name="properties[${propertyCounter}][TDN]" class="form-control" required 
                                   pattern="^\d{4}-\d{1,3}-\d{5}$" 
                                   title="TDN must be in format YYYY-XXX-XXXXX (Section: 1-3 digits, Parcel: exactly 5 digits)" 
                                   oninput="formatTDN(this)"
                                   onblur="validateTDNRealTime(this)"
                                   placeholder="Enter TDN">
                        </div>
                        <div id="tdn-validation-${propertyCounter}" class="validation-error"></div>
                        <div class="form-text">Format: YYYY-XXX-XXXXX (Section: 1-3 digits, Parcel: exactly 5 digits)</div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">PIN (Property Identification Number)</label>
                        <div class="input-group">
                            <i class="fas fa-map-marker-alt input-icon"></i>
                            <input type="text" name="properties[${propertyCounter}][PIN]" class="form-control" required 
                                   pattern="^144-\d{2}-\d{4}-\d{2}-\d{3}$" 
                                   title="PIN must be in format 144-DD-BBBB-SS-PPP (DD=District, BBBB=Barangay, SS=Section, PPP=Parcel)" 
                                   oninput="formatPIN(this); parsePINAndAutoFill(this)"
                                   placeholder="Start typing: 144 (Bago City)"
                                   maxlength="19">
                        </div>
                        <div id="pin-validation-${propertyCounter}" class="validation-error"></div>
                        <div class="form-text">Type: 144 → DD (01/02) → BBBB (4-digit barangay code) → SS (section) → PPP (parcel)</div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">District</label>
                        <div class="input-group">
                            <i class="fas fa-map input-icon"></i>
                            <select name="properties[${propertyCounter}][district]" class="form-control" required 
                                    onchange="validateDistrictBarangayConsistency(${propertyCounter}); updateBarangayOptions(this)">
                                <option value="">-- Select District --</option>
                                <option value="01">District 1</option>
                                <option value="02">District 2</option>
                            </select>
                        </div>
                        <div class="invalid-feedback">Please select a district</div>
                        <div id="district-validation-${propertyCounter}" class="validation-error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">Barangay</label>
                        <div class="input-group">
                            <i class="fas fa-map-marker input-icon"></i>
                            <select name="properties[${propertyCounter}][barangay]" class="form-control" required 
                                    onchange="validateDistrictBarangayConsistency(${propertyCounter})">
                                <option value="">-- Select Barangay --</option>
                                <!-- District 1 Barangays -->
                                <option value="0001" data-district="01">POBLACION</option>
                                <option value="0006" data-district="01">BAGROY</option>
                                <option value="0007" data-district="01">BALINGASAG</option>
                                <option value="0009" data-district="01">BUSAY</option>
                                <option value="0010" data-district="01">CALUMANGAN</option>
                                <option value="0011" data-district="01">CARIDAD</option>
                                <option value="0012" data-district="01">DULAO</option>
                                <option value="0014" data-district="01">LAG-ASAN</option>
                                <option value="0018" data-district="01">MALINGIN</option>
                                <option value="0019" data-district="01">NAPOLES</option>
                                <option value="0020" data-district="01">PACOL</option>
                                <option value="0021" data-district="01">SAGASA</option>
                                <option value="0022" data-district="01">SAMPNIT</option>
                                <option value="0023" data-district="01">TABUNAN</option>
                                <option value="0024" data-district="01">TALOC</option>
                                
                                <!-- District 2 Barangays -->
                                <option value="0002" data-district="02">ABUANAN</option>
                                <option value="0003" data-district="02">ALIANZA</option>
                                <option value="0004" data-district="02">ATIPULUAN</option>
                                <option value="0005" data-district="02">BACONG-MONTILLA</option>
                                <option value="0008" data-district="02">BINUBUHAN</option>
                                <option value="0013" data-district="02">ILIJAN</option>
                                <option value="0015" data-district="02">MA-AO BO</option>
                                <option value="0016" data-district="02">DON JORGE L. ARANETA</option>
                                <option value="0017" data-district="02">MAILUM</option>
                            </select>
                        </div>
                        <div class="invalid-feedback">Please select a barangay</div>
                        <div id="barangay-validation-${propertyCounter}" class="validation-error"></div>
                    </div>
                    
                    <div class="form-group">
                        <!-- Empty space to maintain 3-column layout -->
                    </div>
                </div>

                <!-- Co-Ownership Section for Property ${propertyCounter} -->
                <div class="co-ownership-section">
                    <div class="co-ownership-header">
                        <h5 class="co-ownership-title">
                            <i class="fas fa-users"></i> Co-Ownership
                            <div class="form-check form-check-inline ml-3">
                                <input class="form-check-input" type="checkbox" id="coOwnershipToggle${propertyCounter}" onchange="toggleCoOwnership(${propertyCounter})">
                                <label class="form-check-label" for="coOwnershipToggle${propertyCounter}">
                                    Enable Co-Ownership
                                </label>
                            </div>
                        </h5>
                    </div>
                    
                    <div id="co-owners-container-${propertyCounter}" class="co-owners-container" style="display: none;">
                        <div class="co-owner-card" id="co-owner-${propertyCounter}-1">
                            <div class="co-owner-header">
                                <h6 class="co-owner-title">Co-Owner 1</h6>
                                <button type="button" class="remove-co-owner-btn" onclick="removeCoOwner(${propertyCounter}, 1)" title="Remove Co-Owner">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label required">Last Name</label>
                                    <div class="input-group">
                                        <i class="fas fa-user input-icon"></i>
                                        <input type="text" name="properties[${propertyCounter}][co_owners][1][Lname]" class="form-control" required placeholder="Enter last name">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label required">First Name</label>
                                    <div class="input-group">
                                        <i class="fas fa-user input-icon"></i>
                                        <input type="text" name="properties[${propertyCounter}][co_owners][1][Fname]" class="form-control" required placeholder="Enter first name">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Middle Name</label>
                                    <div class="input-group">
                                        <i class="fas fa-user input-icon"></i>
                                        <input type="text" name="properties[${propertyCounter}][co_owners][1][Mname]" class="form-control" placeholder="Enter middle name (optional)">
                                    </div>
                                    <div class="form-text">Optional field</div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group full-width">
                                    <label class="form-label required">Address</label>
                                    <div class="input-group">
                                        <i class="fas fa-map-marker-alt input-icon"></i>
                                        <input type="text" name="properties[${propertyCounter}][co_owners][1][Address]" class="form-control" required placeholder="Enter complete address">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <button type="button" class="btn btn-outline-info btn-sm" onclick="addCoOwner(${propertyCounter})">
                            <i class="fas fa-plus"></i> Add Another Co-Owner
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        container.insertAdjacentHTML('beforeend', propertyHtml);
        
        // Update property titles
        updatePropertyTitles();
        
        // Initialize validation for new fields
        const newCard = document.getElementById(`property-${propertyCounter}`);
        const newFields = newCard.querySelectorAll('input[required], select[required], input[pattern], input[type="text"]');
        newFields.forEach(field => {
            validateField(field);
        });
        
        // Add event listeners for new fields
        const newInputs = newCard.querySelectorAll('input[type="text"]');
        newInputs.forEach(input => {
            input.addEventListener('input', function() {
                validateField(this);
            });
        });
        
        const newSelects = newCard.querySelectorAll('select');
        newSelects.forEach(select => {
            select.addEventListener('change', function() {
                validateField(this);
                // Handle district and barangay changes
                if (select.name.includes('[district]')) {
                    updateBarangayOptions(select);
                }
            });
        });
        
        // Add specific validation for TDN and PIN fields in new property
        const newTDNInput = newCard.querySelector('input[name*="[TDN]"]');
        if (newTDNInput) {
            newTDNInput.addEventListener('blur', function() {
                validateTDNRealTime(this);
            });
        }
        
        const newPINInput = newCard.querySelector('input[name*="[PIN]"]');
        if (newPINInput) {
            newPINInput.addEventListener('input', function() {
                formatPIN(this);
                parsePINAndAutoFill(this);
            });
        }
        
        // Initialize co-ownership for new property
        coOwnerCounters[propertyCounter] = 1;
        
        // Show notification
        showNotification(`Property ${propertyCounter} added successfully!`, 'success');
    }

    // Remove property
    function removeProperty(propertyId) {
        const propertyCard = document.getElementById(`property-${propertyId}`);
        if (propertyCard) {
            propertyCard.remove();
            updatePropertyTitles();
            showNotification(`Property ${propertyId} removed successfully!`, 'info');
        }
    }

    // Update property titles after adding/removing
    function updatePropertyTitles() {
        const propertyCards = document.querySelectorAll('.property-card');
        propertyCards.forEach((card, index) => {
            const title = card.querySelector('.property-title');
            if (title) {
                title.textContent = `Property ${index + 1}`;
            }
        });
    }

    // Toggle co-ownership section for a property
    function toggleCoOwnership(propertyId) {
        const container = document.getElementById(`co-owners-container-${propertyId}`);
        const checkbox = document.getElementById(`coOwnershipToggle${propertyId}`);
        
        if (checkbox.checked) {
            container.style.display = 'block';
            // Initialize validation for co-owner fields
            const coOwnerFields = container.querySelectorAll('input[required]');
            coOwnerFields.forEach(field => {
                validateField(field);
            });
        } else {
            container.style.display = 'none';
            // Clear co-owner fields when disabled
            const coOwnerInputs = container.querySelectorAll('input');
            coOwnerInputs.forEach(input => {
                input.value = '';
                input.classList.remove('is-valid', 'is-invalid');
            });
        }
    }

    // Add new co-owner for a property
    function addCoOwner(propertyId) {
        if (!coOwnerCounters[propertyId]) {
            coOwnerCounters[propertyId] = 1;
        }
        
        coOwnerCounters[propertyId]++;
        const container = document.getElementById(`co-owners-container-${propertyId}`);
        
        if (!container) {
            console.error(`Co-owners container for property ${propertyId} not found!`);
            return;
        }
        
        const coOwnerHtml = `
            <div class="co-owner-card" id="co-owner-${propertyId}-${coOwnerCounters[propertyId]}">
                <div class="co-owner-header">
                    <h6 class="co-owner-title">Co-Owner ${coOwnerCounters[propertyId]}</h6>
                    <button type="button" class="remove-co-owner-btn" onclick="removeCoOwner(${propertyId}, ${coOwnerCounters[propertyId]})" title="Remove Co-Owner">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Last Name</label>
                        <div class="input-group">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" name="properties[${propertyId}][co_owners][${coOwnerCounters[propertyId]}][Lname]" class="form-control" required placeholder="Enter last name">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">First Name</label>
                        <div class="input-group">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" name="properties[${propertyId}][co_owners][${coOwnerCounters[propertyId]}][Fname]" class="form-control" required placeholder="Enter first name">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Middle Name</label>
                        <div class="input-group">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" name="properties[${propertyId}][co_owners][${coOwnerCounters[propertyId]}][Mname]" class="form-control" placeholder="Enter middle name (optional)">
                        </div>
                        <div class="form-text">Optional field</div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group full-width">
                        <label class="form-label required">Address</label>
                        <div class="input-group">
                            <i class="fas fa-map-marker-alt input-icon"></i>
                            <input type="text" name="properties[${propertyId}][co_owners][${coOwnerCounters[propertyId]}][Address]" class="form-control" required placeholder="Enter complete address">
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Insert before the "Add Another Co-Owner" button
        const addButton = container.querySelector('button[onclick*="addCoOwner"]');
        addButton.insertAdjacentHTML('beforebegin', coOwnerHtml);
        
        // Update co-owner titles
        updateCoOwnerTitles(propertyId);
        
        // Initialize validation for new fields
        const newCard = document.getElementById(`co-owner-${propertyId}-${coOwnerCounters[propertyId]}`);
        const newFields = newCard.querySelectorAll('input[required]');
        newFields.forEach(field => {
            validateField(field);
        });
        
        // Add event listeners for new fields
        const newInputs = newCard.querySelectorAll('input[type="text"]');
        newInputs.forEach(input => {
            input.addEventListener('input', function() {
                validateField(this);
            });
        });
        
        showNotification(`Co-Owner ${coOwnerCounters[propertyId]} added successfully!`, 'success');
    }

    // Remove co-owner
    function removeCoOwner(propertyId, coOwnerId) {
        const coOwnerCard = document.getElementById(`co-owner-${propertyId}-${coOwnerId}`);
        if (coOwnerCard) {
            coOwnerCard.remove();
            updateCoOwnerTitles(propertyId);
            showNotification(`Co-Owner ${coOwnerId} removed successfully!`, 'info');
        }
    }

    // Update co-owner titles after adding/removing
    function updateCoOwnerTitles(propertyId) {
        const container = document.getElementById(`co-owners-container-${propertyId}`);
        if (!container) return;
        
        const coOwnerCards = container.querySelectorAll('.co-owner-card');
        coOwnerCards.forEach((card, index) => {
            const title = card.querySelector('.co-owner-title');
            if (title) {
                title.textContent = `Co-Owner ${index + 1}`;
            }
        });
    }

    // Form validation
    $('#ownerForm').on('submit', function(e) {
        e.preventDefault();
        
        // Check all required fields
        let missingFields = [];
        let isValid = true;
        
        // Check personal information fields
        const personalFields = ['Fname', 'Lname', 'Address'];
        personalFields.forEach(fieldName => {
            const field = $(`input[name="${fieldName}"]`);
            const fieldValue = field.val();
            
            // Only validate if field is completely empty or just whitespace
            if (!fieldValue || fieldValue.toString().trim() === '') {
                missingFields.push(fieldName.replace(/([A-Z])/g, ' $1').trim());
                field.addClass('is-invalid');
                isValid = false;
            } else {
                field.removeClass('is-invalid').addClass('is-valid');
            }
        });
        
        // Check all property fields
        const propertyCards = $('.property-card');
        propertyCards.each(function(index) {
            const card = $(this);
            const propertyNum = index + 1;
            
            const requiredFields = ['Lot_No', 'Title_No', 'TDN', 'PIN', 'district', 'barangay'];
            requiredFields.forEach(fieldName => {
                const field = card.find(`input[name*="[${fieldName}]"], select[name*="[${fieldName}]"]`);
                const fieldValue = field.val();
                
                // Only validate if field is completely empty or just whitespace
                if (!fieldValue || fieldValue.toString().trim() === '') {
                    missingFields.push(`${fieldName.replace(/([A-Z])/g, ' $1').trim()} (Property ${propertyNum})`);
                    field.addClass('is-invalid');
                    isValid = false;
                } else {
                    field.removeClass('is-invalid').addClass('is-valid');
                }
            });
            
            // Validate PIN section and parcel - only if PIN is not empty
            const pinInput = card.find('input[name*="[PIN]"]');
            if (pinInput.val() && pinInput.val().trim() !== '') {
                // Only check basic PIN format, don't block form submission
                if (!validatePIN(pinInput[0])) {
                    // Don't block submission, just show warning
                    console.log(`PIN format warning for Property ${propertyNum}`);
                }
                
                // CRITICAL: Validate PIN consistency with district and barangay
                if (!validatePINConsistency(pinInput[0])) {
                    isValid = false;
                    missingFields.push(`PIN mismatch with District/Barangay (Property ${propertyNum}) - Please correct the PIN or update District/Barangay selections`);
                }
                
                // Check if PIN already exists in database
                if (pinInput.val() && pinInput.val().trim() !== '') {
                    // This will be checked on the server side, but we can show a warning
                    const pinValidation = document.getElementById(`pin-validation-${propertyNum}`);
                    if (pinValidation && pinValidation.textContent.includes('already exists')) {
                        isValid = false;
                        missingFields.push(`PIN already exists in database (Property ${propertyNum}) - Please use a different PIN`);
                    }
                }
            }
            
            // CRITICAL: Validate district and barangay consistency - only if both are selected
            const districtField = card.find('select[name*="[district]"]');
            const barangayField = card.find('select[name*="[barangay]"]');
            
            if (districtField.val() && barangayField.val() && districtField.val().trim() !== '' && barangayField.val().trim() !== '') {
                if (!validateDistrictBarangayConsistency(propertyNum)) {
                    isValid = false;
                    missingFields.push(`District and Barangay mismatch (Property ${propertyNum}) - Please correct before submitting`);
                }
            }
            
            // Check co-owner fields if co-ownership is enabled
            const coOwnershipToggle = card.find('input[type="checkbox"]');
            if (coOwnershipToggle.is(':checked')) {
                const coOwnerCards = card.find('.co-owner-card');
                coOwnerCards.each(function(coOwnerIndex) {
                    const coOwnerCard = $(this);
                    const coOwnerNum = coOwnerIndex + 1;
                    
                    const coOwnerRequiredFields = ['Lname', 'Fname', 'Address'];
                    coOwnerRequiredFields.forEach(fieldName => {
                        const field = coOwnerCard.find(`input[name*="[${fieldName}]"]`);
                        const fieldValue = field.val();
                        
                        // Only validate if field is completely empty or just whitespace
                        if (!fieldValue || fieldValue.toString().trim() === '') {
                            missingFields.push(`Co-Owner ${coOwnerNum} ${fieldName.replace(/([A-Z])/g, ' $1').trim()} (Property ${propertyNum})`);
                            field.addClass('is-invalid');
                            isValid = false;
                        } else {
                            field.removeClass('is-invalid').addClass('is-valid');
                        }
                    });
                });
            }
        });
        
        if (!isValid && missingFields.length > 0) {
            // Show detailed error message only if there are actual missing fields
            const missingList = missingFields.slice(0, 5).join('\n• ');
            const message = missingFields.length > 5 ? 
                `Please fix the following issues:\n• ${missingList}\n• ... and ${missingFields.length - 5} more issues` :
                `Please fix the following issues:\n• ${missingList}`;
            
            showNotification(message, 'danger');
            
            // Scroll to first invalid field
            const firstInvalid = $('.is-invalid').first();
            if (firstInvalid.length) {
                $('html, body').animate({
                    scrollTop: firstInvalid.offset().top - 100
                }, 500);
            }
            return false;
        }
        
        // If all validations pass, submit the form
        console.log('Form submitted successfully');
        
        // Show success message before submitting
        showNotification('Form validation passed! Submitting...', 'success');
        
        // Submit the form
        this.submit();
    });
    
    // Real-time validation for all fields
    $(document).on('input change', 'input, select', function() {
        validateField(this);
    });
    
    // Add specific validation for PIN fields to provide real-time feedback
    $(document).on('input', 'input[name*="[PIN]"]', function() {
        const pinValue = this.value;
        const propertyCard = $(this).closest('.property-card');
        
        // Only validate when we have complete district and barangay codes
        if (pinValue.length >= 9) {
            const pinParts = pinValue.split('-');
            
            // Check if we have at least district and barangay parts
            if (pinParts.length >= 3 && pinParts[0] === '144') {
                const pinDistrict = pinParts[1];
                const pinBarangay = pinParts[2];
                
                // Only validate if both district and barangay codes are complete
                if (pinDistrict && pinDistrict.length === 2 && pinBarangay && pinBarangay.length === 4) {
                    const districtSelect = propertyCard.find('select[name*="[district]"]');
                    const barangaySelect = propertyCard.find('select[name*="[barangay]"]');
                    
                    if (districtSelect.val() && barangaySelect.val()) {
                        // Provide real-time validation feedback without clearing fields
                        if (pinDistrict !== districtSelect.val()) {
                            districtSelect.removeClass('is-valid').addClass('is-invalid');
                            // Show validation message but don't clear the field
                        }
                        
                        if (pinBarangay !== barangaySelect.val()) {
                            barangaySelect.removeClass('is-valid').addClass('is-invalid');
                            // Show validation message but don't clear the field
                        }
                    }
                }
            }
        }
    });
    
    // Add click event listener for Add Property button
    $('#addPropertyBtn').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        addProperty();
    });
    
    // Notification function
    function showNotification(message, type = 'info') {
        // Create notification element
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

    // Add validation for all dropdowns
    document.querySelectorAll('select[required]').forEach(select => {
        // Set initial state - ensure all dropdowns start with no value selected
        select.value = '';
        select.classList.add('is-invalid');
        select.setAttribute('data-selected', 'false');
        
        select.addEventListener('change', function() {
            if (this.value && this.value !== '') {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
                this.setAttribute('data-selected', 'true');
            } else {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
                this.setAttribute('data-selected', 'false');
            }
        });
    });

    // Real-time field validation function
    function validateField(field) {
        const value = field.value.trim();
        const isRequired = field.hasAttribute('required');
        const hasPattern = field.hasAttribute('pattern');
        const pattern = field.getAttribute('pattern');
        const fieldName = field.name;
        const fieldType = field.type;
        
        // Remove existing validation classes
        field.classList.remove('is-valid', 'is-invalid');
        
        // Check if field is empty when required
        if (isRequired && !value) {
            field.classList.add('is-invalid');
            return false;
        }
        
        // If field is not required and empty, it's valid
        if (!isRequired && !value) {
            field.classList.add('is-valid');
            return true;
        }
        
        // Special validation for name fields
        if (fieldName === 'Fname' || fieldName === 'Lname' || fieldName === 'Mname') {
            if (value && !/^[a-zA-Z\s]+$/.test(value)) {
                field.classList.add('is-invalid');
                return false;
            }
            if (value && value.length < 2) {
                field.classList.add('is-invalid');
                return false;
            }
        }
        
        // Special validation for address field
        if (fieldName === 'Address') {
            if (value && value.length < 10) {
                field.classList.add('is-invalid');
                return false;
            }
        }
        
        // Special validation for lot number fields
        if (fieldName && fieldName.includes('[Lot_No]')) {
            if (value && !/^[a-zA-Z0-9\s\-]+$/.test(value)) {
                field.classList.add('is-invalid');
                return false;
            }
            if (value && value.length < 1) {
                field.classList.add('is-invalid');
                return false;
            }
        }
        
        // Check pattern validation if pattern exists
        if (hasPattern && pattern && value) {
            const regex = new RegExp(pattern);
            if (!regex.test(value)) {
                field.classList.add('is-invalid');
                return false;
            }
        }
        
        // Special validation for dropdowns
        if (fieldType === 'select-one') {
            if (isRequired && (value === '' || value === null)) {
                field.classList.add('is-invalid');
                return false;
            }
        }
        
        // If we reach here, field is valid
        field.classList.add('is-valid');
        return true;
    }

    // Function to update barangay options when district changes
    function updateBarangayOptions(districtSelect) {
        const propertyCard = districtSelect.closest('.property-card');
        if (!propertyCard) return;
        
        const barangaySelect = propertyCard.querySelector('select[name*="[barangay]"]');
        if (!barangaySelect) return;
        
        const selectedDistrict = districtSelect.value;
        
        // Filter barangay options based on selected district
        const barangayOptions = barangaySelect.querySelectorAll('option');
        barangayOptions.forEach(option => {
            if (option.value === '') {
                // Always show the placeholder option
                option.style.display = '';
            } else if (option.getAttribute('data-district') === selectedDistrict) {
                // Show options that belong to the selected district
                option.style.display = '';
            } else {
                // Hide options that don't belong to the selected district
                option.style.display = 'none';
            }
        });
        
        // Reset barangay selection if it doesn't belong to the selected district
        if (barangaySelect.value) {
            const selectedOption = barangaySelect.options[barangaySelect.selectedIndex];
            if (selectedOption.getAttribute('data-district') !== selectedDistrict) {
                barangaySelect.value = '';
                barangaySelect.classList.remove('is-valid');
                barangaySelect.classList.add('is-invalid');
                barangaySelect.setAttribute('data-selected', 'false');
            }
        }
        
        // Clear any existing validation messages
        const propertyId = propertyCard.id.split('-')[1];
        const districtValidation = document.getElementById(`district-validation-${propertyId}`);
        const barangayValidation = document.getElementById(`barangay-validation-${propertyId}`);
        
        if (districtValidation) {
            districtValidation.textContent = '';
            districtValidation.className = 'validation-error';
        }
        
        if (barangayValidation) {
            barangayValidation.textContent = '';
            barangayValidation.className = 'validation-error';
        }
        
        // Auto-select first available barangay for the selected district
        if (selectedDistrict) {
            const firstBarangayOption = Array.from(barangayOptions).find(option => 
                option.value !== '' && option.getAttribute('data-district') === selectedDistrict
            );
            
            if (firstBarangayOption) {
                barangaySelect.value = firstBarangayOption.value;
                barangaySelect.classList.remove('is-invalid');
                barangaySelect.classList.add('is-valid');
                barangaySelect.setAttribute('data-selected', 'true');
                
                // Show success message
                if (barangayValidation) {
                    barangayValidation.textContent = '✅ Barangay auto-selected for District ' + selectedDistrict;
                    barangayValidation.className = 'validation-success';
                }
                
                // Trigger change event to validate consistency
                barangaySelect.dispatchEvent(new Event('change'));
            }
        }
    }

    // Function to update barangay options WITHOUT auto-selecting (for PIN auto-fill)
    function updateBarangayOptionsWithoutAutoSelect(districtSelect) {
        const propertyCard = districtSelect.closest('.property-card');
        if (!propertyCard) return;
        
        const barangaySelect = propertyCard.querySelector('select[name*="[barangay]"]');
        if (!barangaySelect) return;
        
        const selectedDistrict = districtSelect.value;
        
        // ALWAYS reset barangay selection to empty when district is auto-filled from PIN
        barangaySelect.value = '';
        barangaySelect.classList.remove('is-valid');
        barangaySelect.classList.add('is-invalid');
        barangaySelect.setAttribute('data-selected', 'false');
        
        // Filter barangay options based on selected district
        const barangayOptions = barangaySelect.querySelectorAll('option');
        barangayOptions.forEach(option => {
            if (option.value === '') {
                // Always show the placeholder option
                option.style.display = '';
            } else if (option.getAttribute('data-district') === selectedDistrict) {
                // Show options that belong to the selected district
                option.style.display = '';
            } else {
                // Hide options that don't belong to the selected district
                option.style.display = 'none';
            }
        });
        
        // Clear any existing validation messages
        const propertyId = propertyCard.id.split('-')[1];
        const districtValidation = document.getElementById(`district-validation-${propertyId}`);
        const barangayValidation = document.getElementById(`barangay-validation-${propertyId}`);
        
        if (districtValidation) {
            districtValidation.textContent = '';
            districtValidation.className = 'validation-error';
        }
        
        if (barangayValidation) {
            barangayValidation.textContent = '';
            barangayValidation.className = 'validation-error';
        }
        
        // DON'T auto-select barangay - just update the options and wait for user input
        if (selectedDistrict) {
            // Show helpful message that barangay options are now available
            if (barangayValidation) {
                barangayValidation.textContent = '✅ District ' + selectedDistrict + ' selected. Please select a barangay or continue typing PIN.';
                barangayValidation.className = 'validation-success';
            }
        }
    }

    // Real-time TDN validation function
    function validateTDNRealTime(input) {
        const tdnValue = input.value;
        const propertyCard = input.closest('.property-card');
        if (!propertyCard) return;
        
        // Find the validation element for this property
        const propertyId = propertyCard.id.split('-')[1];
        const validationElement = document.getElementById(`tdn-validation-${propertyId}`);
        
        if (!validationElement) {
            // Create validation element if it doesn't exist
            const newValidationElement = document.createElement('div');
            newValidationElement.id = `tdn-validation-${propertyId}`;
            newValidationElement.className = 'validation-error';
            input.parentNode.parentNode.appendChild(newValidationElement);
        }
        
        const validationEl = document.getElementById(`tdn-validation-${propertyId}`);
        
        // Reset validation message
        validationEl.textContent = '';
        validationEl.className = 'validation-error';
        
        // Check if TDN is empty
        if (!tdnValue || tdnValue.trim() === '') {
            return;
        }
        
        // Remove dashes for validation
        const cleanTdn = tdnValue.replace(/-/g, '');
        
        // Check if TDN has exactly 12 digits
        if (cleanTdn.length !== 12) {
            validationEl.textContent = 'TDN must be exactly 12 digits (YYYY-XXX-XXXXX)';
            validationEl.className = 'validation-error';
            return;
        }
        
        // Parse TDN components
        const parts = tdnValue.split('-');
        if (parts.length !== 3) {
            validationEl.textContent = 'TDN must be in format YYYY-XXX-XXXXX';
            validationEl.className = 'validation-error';
            return;
        }
        
        const year = parts[0];
        const section = parts[1];
        const parcel = parts[2];
        
        // Validate year (must be 4 digits)
        if (year.length !== 4 || !/^\d{4}$/.test(year)) {
            validationEl.textContent = 'Year must be exactly 4 digits';
            validationEl.className = 'validation-error';
            return;
        }
        
        // Validate section (must be 1-3 digits, max 999)
        if (section.length < 1 || section.length > 3 || !/^\d{1,3}$/.test(section)) {
            validationEl.textContent = 'Section must be 1-3 digits (max 999)';
            validationEl.className = 'validation-error';
            return;
        }
        
        const sectionNum = parseInt(section, 10);
        if (sectionNum < 1 || sectionNum > 999) {
            validationEl.textContent = 'Section must be between 1 and 999';
            validationEl.className = 'validation-error';
            return;
        }
        
        // Validate parcel (must be exactly 5 digits, max 99999)
        if (parcel.length !== 5 || !/^\d{5}$/.test(parcel)) {
            validationEl.textContent = 'Parcel must be exactly 5 digits (00001-99999)';
            validationEl.className = 'validation-error';
            return;
        }
        
        const parcelNum = parseInt(parcel, 10);
        if (parcelNum < 1 || parcelNum > 99999) {
            validationEl.textContent = 'Parcel must be between 00001 and 99999';
            validationEl.className = 'validation-error';
            return;
        }
        
        // Check if TDN already exists in database (AJAX call)
        checkTDNExists(cleanTdn, validationEl);
    }

    // Debounce function to limit API calls
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Check if TDN already exists in database
    function checkTDNExists(tdn, validationElement) {
        // Show loading state
        validationElement.textContent = 'Checking TDN availability...';
        validationElement.className = 'validation-error';
        
        // Make AJAX call to check TDN
        fetch('check_tdn_exists.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'tdn=' + encodeURIComponent(tdn)
        })
        .then(response => response.json())
        .then(data => {
            if (data.exists) {
                validationElement.textContent = 'TDN already exists in database. Please use a different TDN.';
                validationElement.className = 'validation-error';
            } else {
                validationElement.textContent = 'TDN is available';
                validationElement.className = 'validation-success';
            }
        })
        .catch(error => {
            console.error('Error checking TDN:', error);
            // Don't show error message to user, just log to console
            validationElement.textContent = '';
            validationElement.className = 'validation-error';
        });
    }

    // Check if PIN already exists in database
    function checkPINExists(pin, validationElement) {
        // Show loading state
        validationElement.textContent = 'Checking PIN availability...';
        validationElement.className = 'validation-error';
        
        // Make AJAX call to check PIN
        fetch('check_pin_exists.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'pin=' + encodeURIComponent(pin)
        })
        .then(response => response.json())
        .then(data => {
            if (data.exists) {
                validationElement.textContent = 'PIN already exists in database. Please use a different PIN.';
                validationElement.className = 'validation-error';
            } else {
                validationElement.textContent = 'PIN is available';
                validationElement.className = 'validation-success';
            }
        })
        .catch(error => {
            console.error('Error checking PIN:', error);
            // Don't show error message to user, just log to console
            validationElement.textContent = '';
            validationElement.className = 'validation-error';
        });
    }

    // Debounced version of TDN validation
    const debouncedTDNValidation = debounce(validateTDNRealTime, 500);

    // Debounced version of PIN validation
    const debouncedPINValidation = debounce(checkPINExists, 500);

    // Function to clear district and barangay if PIN is incomplete or changed
    function clearDistrictAndBarangayIfPINIncomplete(pinInput) {
        const propertyCard = pinInput.closest('.property-card');
        if (!propertyCard) return;
        
        const pinValue = pinInput.value;
        const districtSelect = propertyCard.querySelector('select[name*="[district]"]');
        const barangaySelect = propertyCard.querySelector('select[name*="[barangay]"]');
        
        if (!districtSelect || !barangaySelect) return;
        
        // Parse PIN to check for invalid codes
        const parts = pinValue.split('-');
        
        // If PIN is incomplete (less than 3 parts), clear barangay but keep district if valid
        if (parts.length < 3 || (parts.length >= 2 && parts[2] && parts[2].length < 4)) {
            // PIN is incomplete - clear barangay selection but keep district if it's valid
            barangaySelect.value = '';
            barangaySelect.classList.remove('is-valid');
            barangaySelect.classList.add('is-invalid');
            barangaySelect.setAttribute('data-selected', 'false');
            
            // Clear barangay validation message
            const propertyId = propertyCard.id.split('-')[1];
            const barangayValidation = document.getElementById(`barangay-validation-${propertyId}`);
            
            if (barangayValidation) {
                barangayValidation.textContent = '';
                barangayValidation.className = 'validation-error';
            }
            
            return;
        }
        
        // Check if PIN has district and barangay codes that are invalid
        if (parts.length >= 3 && parts[0] === '144') {
            const districtCode = parts[1];
            const barangayCode = parts[2];
            
            // If district code is complete but invalid, clear selections
            if (districtCode && districtCode.length === 2 && !['01', '02'].includes(districtCode)) {
                // Invalid district code detected - clear both district and barangay
                districtSelect.value = '';
                districtSelect.classList.remove('is-valid');
                districtSelect.classList.add('is-invalid');
                districtSelect.setAttribute('data-selected', 'false');
                
                barangaySelect.value = '';
                barangaySelect.classList.remove('is-valid');
                barangaySelect.classList.add('is-invalid');
                barangaySelect.setAttribute('data-selected', 'false');
                
                // Show validation message
                const propertyId = propertyCard.id.split('-')[1];
                const districtValidation = document.getElementById(`district-validation-${propertyId}`);
                const barangayValidation = document.getElementById(`barangay-validation-${propertyId}`);
                
                if (districtValidation) {
                    districtValidation.textContent = '❌ Invalid district code in PIN - selections cleared';
                    districtValidation.className = 'validation-error';
                }
                
                if (barangayValidation) {
                    barangayValidation.textContent = '❌ Invalid barangay code in PIN - selections cleared';
                    barangayValidation.className = 'validation-error';
                }
                
                return;
            }
            
            // If district is valid but barangay code is complete and invalid, clear barangay
            if (districtCode && districtCode.length === 2 && ['01', '02'].includes(districtCode) && 
                barangayCode && barangayCode.length === 4) {
                
                const validBarangayCodes = {
                    '01': ['0001', '0006', '0007', '0009', '0010', '0011', '0012', '0014', '0018', '0019', '0020', '0021', '0022', '0023', '0024'],
                    '02': ['0002', '0003', '0004', '0005', '0008', '0013', '0015', '0016', '0017']
                };
                
                if (!validBarangayCodes[districtCode] || !validBarangayCodes[districtCode].includes(barangayCode)) {
                    // Invalid barangay code detected - clear barangay selection
                    barangaySelect.value = '';
                    barangaySelect.classList.remove('is-valid');
                    barangaySelect.classList.add('is-invalid');
                    barangaySelect.setAttribute('data-selected', 'false');
                    
                    // Show validation message
                    const propertyId = propertyCard.id.split('-')[1];
                    const barangayValidation = document.getElementById(`barangay-validation-${propertyId}`);
                    
                    if (barangayValidation) {
                        barangayValidation.textContent = '❌ Invalid barangay code in PIN - selection cleared';
                        barangayValidation.className = 'validation-error';
                    }
                    
                    return;
                }
            }
        }
        
        // Only clear district and barangay if PIN is completely empty
        if (pinValue.length === 0) {
            // PIN is completely empty - clear district and barangay
            districtSelect.value = '';
            districtSelect.classList.remove('is-valid');
            districtSelect.classList.add('is-invalid');
            districtSelect.setAttribute('data-selected', 'false');
            
            barangaySelect.value = '';
            barangaySelect.classList.remove('is-valid');
            barangaySelect.classList.add('is-invalid');
            barangaySelect.setAttribute('data-selected', 'false');
            
            // Clear validation messages
            const propertyId = propertyCard.id.split('-')[1];
            const districtValidation = document.getElementById(`district-validation-${propertyId}`);
            const barangayValidation = document.getElementById(`barangay-validation-${propertyId}`);
            
            if (districtValidation) {
                districtValidation.textContent = '';
                districtValidation.className = 'validation-error';
            }
            
            if (barangayValidation) {
                barangayValidation.textContent = '';
                barangayValidation.className = 'validation-error';
            }
            
            // Clear PIN validation message
            const pinValidation = document.getElementById(`pin-validation-${propertyId}`);
            if (pinValidation) {
                pinValidation.textContent = '';
                pinValidation.className = 'validation-error';
            }
        }
    }

    // Function to validate PIN consistency with district and barangay
    function validatePINConsistency(pinInput) {
        const propertyCard = pinInput.closest('.property-card');
        if (!propertyCard) return true;
        
        const pinValue = pinInput.value;
        const districtSelect = propertyCard.querySelector('select[name*="[district]"]');
        const barangaySelect = propertyCard.querySelector('select[name*="[barangay]"]');
        const propertyId = propertyCard.id.split('-')[1];
        const pinValidation = document.getElementById(`pin-validation-${propertyId}`);
        
        // Only validate if PIN has complete district and barangay codes and district/barangay are selected
        if (pinValue.length >= 9 && districtSelect.value && barangaySelect.value) {
            const pinParts = pinValue.split('-');
            
            // Check if we have at least district and barangay parts
            if (pinParts.length >= 3 && pinParts[0] === '144') {
                const pinDistrict = pinParts[1];
                const pinBarangay = pinParts[2];
                
                // Only validate if both district and barangay codes are complete
                if (pinDistrict && pinDistrict.length === 2 && pinBarangay && pinBarangay.length === 4) {
                    const selectedDistrict = districtSelect.value;
                    const selectedBarangay = barangaySelect.value;
                    
                    // Check if PIN district matches selected district
                    if (pinDistrict !== selectedDistrict) {
                        if (pinValidation) {
                            pinValidation.textContent = '❌ PIN district does not match selected district!';
                            pinValidation.className = 'validation-error';
                        }
                        
                        // Don't clear the field - just show validation error
                        districtSelect.classList.remove('is-valid');
                        districtSelect.classList.add('is-invalid');
                        
                        return false;
                    }
                    
                    // Check if PIN barangay matches selected barangay
                    if (pinBarangay !== selectedBarangay) {
                        if (pinValidation) {
                            pinValidation.textContent = '❌ PIN barangay does not match selected barangay!';
                            pinValidation.className = 'validation-error';
                        }
                        
                        // Don't clear the field - just show validation error
                        barangaySelect.classList.remove('is-valid');
                        barangaySelect.classList.add('is-invalid');
                        
                        return false;
                    }
                    
                    // CRITICAL: Validate that the barangay code actually exists and belongs to the specified district
                    const validBarangayCodes = {
                        '01': ['0001', '0006', '0007', '0009', '0010', '0011', '0012', '0014', '0018', '0019', '0020', '0021', '0022', '0023', '0024'],
                        '02': ['0002', '0003', '0004', '0005', '0008', '0013', '0015', '0016', '0017']
                    };
                    
                    // Check if the barangay code exists in the specified district
                    if (!validBarangayCodes[pinDistrict] || !validBarangayCodes[pinDistrict].includes(pinBarangay)) {
                        if (pinValidation) {
                            pinValidation.textContent = `❌ Invalid barangay code '${pinBarangay}' for District ${pinDistrict}! This barangay code does not exist or does not belong to this district.`;
                            pinValidation.className = 'validation-error';
                        }
                        
                        // Mark both district and barangay as invalid
                        districtSelect.classList.remove('is-valid');
                        districtSelect.classList.add('is-invalid');
                        barangaySelect.classList.remove('is-valid');
                        barangaySelect.classList.add('is-invalid');
                        
                        return false;
                    }
                    
                    // If everything matches and is valid, show success
                    if (pinValidation) {
                        pinValidation.textContent = '✅ PIN, District, and Barangay all match correctly and are valid!';
                        pinValidation.className = 'validation-success';
                    }
                    
                    // Also validate district-barangay consistency to show success there too
                    validateDistrictBarangayConsistency(propertyId);
                    
                    return true;
                }
            }
        }
        
        return true;
    }

    // Function to parse PIN input and auto-fill district and barangay fields
    function parsePINAndAutoFill(pinInput) {
        const pinValue = pinInput.value;
        const propertyCard = pinInput.closest('.property-card');
        
        if (!propertyCard) return;
        
        // Parse PIN components as user types
        const parts = pinValue.split('-');
        
        // Get validation element
        const propertyId = propertyCard.id.split('-')[1];
        const pinValidation = document.getElementById(`pin-validation-${propertyId}`);
        
        // Clear previous validation message
        if (pinValidation) {
            pinValidation.textContent = '';
            pinValidation.className = 'validation-error';
        }
        
        // Auto-fill district as soon as 2 digits are entered
        if (parts.length >= 2 && parts[0] === '144' && parts[1] && parts[1].length === 2) {
            const districtCode = parts[1];
            
            // Validate district code
            if (!['01', '02'].includes(districtCode)) {
                if (pinValidation) {
                    pinValidation.textContent = `❌ Invalid district code '${districtCode}'! Must be 01 or 02`;
                    pinValidation.className = 'validation-error';
                }
                // Clear district and barangay selections for invalid district
                clearDistrictAndBarangaySelections(propertyCard);
                return;
            }
            
            // Auto-fill district dropdown
            autoFillDistrict(districtCode, propertyCard);
            
            // Show progress message - DON'T auto-fill barangay yet
            if (pinValidation) {
                pinValidation.textContent = `✅ District ${districtCode} valid, continue typing barangay code (4 digits)`;
                pinValidation.className = 'validation-success';
            }
        }
        
        // ONLY auto-fill barangay when user has actually typed the complete 4-digit barangay code
        if (parts.length >= 3 && parts[0] === '144' && parts[1] && parts[1].length === 2 && parts[2] && parts[2].length === 4) {
            const districtCode = parts[1];
            const barangayCode = parts[2];
            
            // Validate district code again
            if (!['01', '02'].includes(districtCode)) {
                if (pinValidation) {
                    pinValidation.textContent = `❌ Invalid district code '${districtCode}'! Must be 01 or 02`;
                    pinValidation.className = 'validation-error';
                }
                clearDistrictAndBarangaySelections(propertyCard);
                return;
            }
            
            // Auto-fill barangay with validation - ONLY when user has typed the complete code
            autoFillBarangay(barangayCode, districtCode, propertyCard, pinValidation);
        }
        
        // Show helpful message for incomplete PIN
        if (parts.length < 3 && pinValidation && !pinValidation.textContent) {
            pinValidation.textContent = 'Continue typing PIN format: 144-DD-BBBB-SS-PPP';
            pinValidation.className = 'validation-error';
        }
    }

    // Function to auto-fill district dropdown
    function autoFillDistrict(districtCode, propertyCard) {
        const districtSelect = propertyCard.querySelector('select[name*="[district]"]');
        if (districtSelect) {
            districtSelect.value = districtCode;
            districtSelect.classList.remove('is-invalid');
            districtSelect.classList.add('is-valid');
            districtSelect.setAttribute('data-selected', 'true');
            
            // Update barangay options for the selected district but DON'T auto-select barangay
            updateBarangayOptionsWithoutAutoSelect(districtSelect);
        }
    }

    // Function to auto-fill barangay dropdown
    function autoFillBarangay(barangayCode, districtCode, propertyCard, pinValidation) {
        const barangaySelect = propertyCard.querySelector('select[name*="[barangay]"]');
        if (!barangaySelect) return;
        
        // Define valid barangay codes for each district
        const validBarangayCodes = {
            '01': ['0001', '0006', '0007', '0009', '0010', '0011', '0012', '0014', '0018', '0019', '0020', '0021', '0022', '0023', '0024'],
            '02': ['0002', '0003', '0004', '0005', '0008', '0013', '0015', '0016', '0017']
        };
        
        // Validate barangay code belongs to the district
        if (!validBarangayCodes[districtCode] || !validBarangayCodes[districtCode].includes(barangayCode)) {
            if (pinValidation) {
                pinValidation.textContent = `❌ Invalid barangay code '${barangayCode}' for District ${districtCode}! This barangay code does not exist or does not belong to this district.`;
                pinValidation.className = 'validation-error';
            }
            
            // Clear barangay selection for invalid code
            barangaySelect.value = '';
            barangaySelect.classList.remove('is-valid');
            barangaySelect.classList.add('is-invalid');
            barangaySelect.setAttribute('data-selected', 'false');
            
            // Also clear district if barangay is invalid
            clearDistrictAndBarangaySelections(propertyCard);
            return;
        }
        
        // Auto-fill barangay dropdown
        barangaySelect.value = barangayCode;
        barangaySelect.classList.remove('is-valid');
        barangaySelect.classList.add('is-valid');
        barangaySelect.setAttribute('data-selected', 'true');
        
        // Show success message
        if (pinValidation) {
            const barangayNames = {
                '0001': 'POBLACION', '0006': 'BAGROY', '0007': 'BALINGASAG', '0009': 'BUSAY', '0010': 'CALUMANGAN',
                '0011': 'CARIDAD', '0012': 'DULAO', '0014': 'LAG-ASAN', '0018': 'MALINGIN', '0019': 'NAPOLES',
                '0020': 'PACOL', '0021': 'SAGASA', '0022': 'SAMPNIT', '0023': 'TABUNAN', '0024': 'TALOC',
                '0002': 'ABUANAN', '0003': 'ALIANZA', '0004': 'ATIPULUAN', '0005': 'BACONG-MONTILLA', '0008': 'BINUBUHAN',
                '0013': 'ILIJAN', '0015': 'MA-AO BO', '0016': 'DON JORGE L. ARANETA', '0017': 'MAILUM'
            };
            
            const barangayName = barangayNames[barangayCode] || barangayCode;
            pinValidation.textContent = `✅ Valid combination! District: ${districtCode}, Barangay: ${barangayName} (${barangayCode})`;
            pinValidation.className = 'validation-success';
        }
        
        // Validate district-barangay consistency
        const propertyId = propertyCard.id.split('-')[1];
        validateDistrictBarangayConsistency(propertyId);
    }

    // Function to clear district and barangay selections
    function clearDistrictAndBarangaySelections(propertyCard) {
        const districtSelect = propertyCard.querySelector('select[name*="[district]"]');
        const barangaySelect = propertyCard.querySelector('select[name*="[barangay]"]');
        
        if (districtSelect) {
            districtSelect.value = '';
            districtSelect.classList.remove('is-valid');
            districtSelect.classList.add('is-invalid');
            districtSelect.setAttribute('data-selected', 'false');
        }
        
        if (barangaySelect) {
            barangaySelect.value = '';
            barangaySelect.classList.remove('is-valid');
            barangaySelect.classList.add('is-invalid');
            barangaySelect.setAttribute('data-selected', 'false');
        }
    }

    // Initialize validation for all existing fields on page load
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('input[required], select[required], input[pattern]').forEach(field => {
            validateField(field);
        });
        
        // Add validation for district dropdown changes (to update barangay) - using vanilla JS
        document.addEventListener('change', function(e) {
            if (e.target.matches('select[name*="[district]"]')) {
                validateField(e.target);
                updateBarangayOptions(e.target);
                
                // Validate PIN consistency when district changes
                const propertyCard = e.target.closest('.property-card');
                if (propertyCard) {
                    const pinInput = propertyCard.querySelector('input[name*="[PIN]"]');
                    if (pinInput && pinInput.value) {
                        validatePINConsistency(pinInput);
                    }
                }
            }
            
            // Validate PIN consistency when barangay changes
            if (e.target.matches('select[name*="[barangay]"]')) {
                const propertyCard = e.target.closest('.property-card');
                if (propertyCard) {
                    const pinInput = propertyCard.querySelector('input[name*="[PIN]"]');
                    if (pinInput && pinInput.value) {
                        validatePINConsistency(pinInput);
                    }
                }
                
                // Also validate district-barangay consistency
                const propertyId = propertyCard.id.split('-')[1];
                validateDistrictBarangayConsistency(propertyId);
            }
        });
        
        // Add input restrictions to prevent invalid combinations
        document.addEventListener('input', function(e) {
            if (e.target.matches('select[name*="[district]"], select[name*="[barangay]"]')) {
                const propertyCard = e.target.closest('.property-card');
                if (propertyCard) {
                    const districtSelect = propertyCard.querySelector('select[name*="[district]"]');
                    const barangaySelect = propertyCard.querySelector('select[name*="[barangay]"]');
                    
                    // If user tries to select an invalid combination, prevent it
                    if (districtSelect.value && barangaySelect.value) {
                        const barangayOption = Array.from(barangaySelect.options).find(opt => opt.value === barangaySelect.value);
                        
                        if (barangayOption && barangayOption.getAttribute('data-district') !== districtSelect.value) {
                            // Prevent the invalid selection
                            setTimeout(() => {
                                // Reset to a valid state
                                if (e.target === districtSelect) {
                                    barangaySelect.value = '';
                                } else {
                                    districtSelect.value = '';
                                }
                                
                                // Show error message
                                const propertyId = propertyCard.id.split('-')[1];
                                const districtValidation = document.getElementById(`district-validation-${propertyId}`);
                                const barangayValidation = document.getElementById(`barangay-validation-${propertyId}`);
                                
                                if (districtValidation) {
                                    districtValidation.textContent = '❌ Invalid combination detected and corrected';
                                    districtValidation.className = 'validation-error';
                                }
                                
                                if (barangayValidation) {
                                    barangayValidation.textContent = '❌ Invalid combination detected and corrected';
                                    barangayValidation.className = 'validation-error';
                                }
                            }, 100);
                        }
                    }
                }
            }
        });
        
        // Add event listeners for PIN fields to clear district/barangay when PIN is incomplete
        document.addEventListener('input', function(e) {
            if (e.target.matches('input[name*="[PIN]"]')) {
                // Clear district and barangay if PIN is incomplete or has invalid codes
                clearDistrictAndBarangayIfPINIncomplete(e.target);
                
                // Run PIN validation on every keystroke for immediate feedback
                validatePIN(e.target);
                
                // Parse PIN and auto-fill if valid codes are detected
                parsePINAndAutoFill(e.target);
            }
        });
        
        
        // Helper function to validate PIN codes in real-time
        window.validatePINRealTime = function(pinInput) {
            const pinValue = pinInput.value;
            const propertyCard = pinInput.closest('.property-card');
            const propertyId = propertyCard.id.split('-')[1];
            const pinValidation = document.getElementById(`pin-validation-${propertyId}`);
            
            // Clear previous validation message
            if (pinValidation) {
                pinValidation.textContent = '';
                pinValidation.className = 'validation-error';
            }
            
            // Parse PIN components
            const parts = pinValue.split('-');
            
            // Validate district code immediately when 2 digits are entered
            if (parts.length >= 2 && parts[1] && parts[1].length === 2) {
                const districtCode = parts[1];
                if (!['01', '02'].includes(districtCode)) {
                    if (pinValidation) {
                        pinValidation.textContent = `❌ Invalid district code '${districtCode}'! Must be 01 or 02`;
                        pinValidation.className = 'validation-error';
                    }
                    return false;
                }
                
                // Show progress for valid district
                if (pinValidation) {
                    pinValidation.textContent = `✅ District ${districtCode} valid, continue typing barangay code`;
                    pinValidation.className = 'validation-success';
                }
            }
            
            // Validate barangay code immediately when 4 digits are entered
            if (parts.length >= 3 && parts[2] && parts[2].length === 4) {
                const districtCode = parts[1];
                const barangayCode = parts[2];
                
                if (districtCode && ['01', '02'].includes(districtCode)) {
                    const validBarangayCodes = {
                        '01': ['0001', '0006', '0007', '0009', '0010', '0011', '0012', '0014', '0018', '0019', '0020', '0021', '0022', '0023', '0024'],
                        '02': ['0002', '0003', '0004', '0005', '0008', '0013', '0015', '0016', '0017']
                    };
                    
                    if (!validBarangayCodes[districtCode] || !validBarangayCodes[districtCode].includes(barangayCode)) {
                        if (pinValidation) {
                            pinValidation.textContent = `❌ Invalid barangay code '${barangayCode}' for District ${districtCode}! This code does not exist or does not belong to this district.`;
                            pinValidation.className = 'validation-error';
                        }
                        return false;
                    }
                    
                    // Show success for valid combination
                    if (pinValidation) {
                        pinValidation.textContent = `✅ Valid combination! District: ${districtCode}, Barangay: ${barangayCode}`;
                        pinValidation.className = 'validation-success';
                    }
                }
            }
            
            return true;
        };
        
        
        // Debug function to check form validation status
        window.debugFormValidation = function() {
            console.log('=== FORM VALIDATION DEBUG ===');
            
            // Check personal info
            const personalFields = ['Fname', 'Lname', 'Address'];
            personalFields.forEach(fieldName => {
                const field = document.querySelector(`input[name="${fieldName}"]`);
                console.log(`${fieldName}: ${field ? field.value : 'NOT FOUND'} (Valid: ${field ? field.classList.contains('is-valid') : 'N/A'})`);
            });
            
            // Check property fields
            const propertyCards = document.querySelectorAll('.property-card');
            propertyCards.forEach((card, index) => {
                console.log(`\n--- Property ${index + 1} ---`);
                const requiredFields = ['Lot_No', 'Title_No', 'TDN', 'PIN', 'district', 'barangay'];
                requiredFields.forEach(fieldName => {
                    const field = card.querySelector(`input[name*="[${fieldName}]"], select[name*="[${fieldName}]"]`);
                    if (field) {
                        console.log(`${fieldName}: ${field.value} (Valid: ${field.classList.contains('is-valid')})`);
                    } else {
                        console.log(`${fieldName}: NOT FOUND`);
                    }
                });
            });
            
            console.log('=== END DEBUG ===');
        };
    });
    </script>

<?php include 'includes/footer.php'; ?>