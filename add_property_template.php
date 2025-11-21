<?php
session_start();
require 'db_connect.php';

// Allow superadmin, operator, and computer_operator to access (operators have full functionality except assessment level modifications)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
     $fname = trim($_POST['Fname']);
     $mname = trim($_POST['Mname']);  // Middle name is now optional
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

         // Validate TDN - only numbers allowed after removing dashes
         if (!preg_match('/^[0-9]{12}$/', $clean_tdn)) {
             $_SESSION['error'] = "TDN must be in format YYYY-XXX-XXXXX for property " . $property_index;
             header("Location: add_owner.php");
             exit;
         }

         // Validate PIN - allow numbers and dashes, check format ###-##-#### or ###-##-####-###
         $clean_pin = str_replace('-', '', $pin);
         if (!preg_match('/^[0-9]+$/', $clean_pin)) {
             $_SESSION['error'] = "PIN must contain only numbers for property " . $property_index;
             header("Location: add_owner.php");
             exit;
         }
         
                                 // Check PIN format: 144-DD-BBB-SS-PPP (DD=district, BBB=barangay, SS=section, PPP=parcel)
      if (!preg_match('/^144-\d{2}-\d{3}-\d{2}-\d{3,4}$/', $pin)) {
          $_SESSION['error'] = "PIN must be in format 144-DD-BBB-SS-PPP for property " . $property_index;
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
             $_SESSION['error'] = "TDN already exists for property " . $property_index . ". Please use a different TDN.";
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
          $clean_pin = str_replace('-', '', $pin);
          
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
     
     $_SESSION['message'] = "owner with " . count($properties) . " properties saved successfully!";

     header("Location: owner_management.php");
     exit;
 }


?>

<?php include 'includes/header.php'; ?>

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
                background: #f8f9fa;
                border-bottom: 1px solid #dee2e6;
            }
            
            .form-header h1 {
                margin: 0 0 10px 0;
                font-size: 28px;
                font-weight: 600;
                color: #333;
            }
            
            .form-header p {
                margin: 0;
                color: #6c757d;
                font-size: 16px;
            }
            
            .form-body {
                padding: 30px;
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
                padding: 12px 15px;
                border: 1px solid #dee2e6;
                border-radius: 6px;
                font-size: 14px;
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
            
            .btn-success {
                background: #28a745;
                color: white;
            }
            
            .btn-success:hover {
                background: #218838;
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
            
            .btn-info {
                background: #17a2b8;
                color: white;
            }
            
            .btn-info:hover {
                background: #138496;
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
            
            .btn-warning {
                background: #ffc107;
                color: #000;
            }
            
            .btn-warning:hover {
                background: #e0a800;
                transform: translateY(-1px);
                box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            }
            
            .property-card {
                border: 1px solid #dee2e6;
                border-radius: 8px;
                padding: 20px;
                margin: 20px 0;
                background: #f8f9fa;
            }
            
            .property-card-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 20px;
                padding-bottom: 15px;
                border-bottom: 1px solid #dee2e6;
            }
            
            .property-card-title {
                font-size: 18px;
                font-weight: 600;
                color: #333;
                margin: 0;
            }
            
            .co-owner-entry {
                border: 1px solid #dee2e6;
                padding: 20px;
                margin: 15px 0;
                border-radius: 8px;
                background: white;
                position: relative;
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
            
            .alert-warning {
                background: #fff3cd;
                color: #856404;
                border-left: 4px solid #ffc107;
            }
            
            .required::after {
                content: " *";
                color: #dc3545;
                font-weight: 700;
            }
            
            .form-text {
                font-size: 12px;
                color: #6c757d;
                margin-top: 5px;
                font-style: italic;
            }
            
            .invalid-feedback {
                display: block;
                width: 100%;
                margin-top: 5px;
                font-size: 12px;
                color: #dc3545;
                font-weight: 500;
            }
            
            .valid-feedback {
                display: block;
                width: 100%;
                margin-top: 5px;
                font-size: 12px;
                color: #28a745;
                font-weight: 500;
            }
            
            .form-control.is-valid {
                border-color: #28a745;
                background: #f8fff9;
                box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
            }
            
            .form-control.is-invalid {
                border-color: #dc3545;
                background: #fff5f5;
                box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
            }
            
            .form-control.is-loading {
                background: #f8f9fa;
                border-color: #ffc107;
                color: #6c757d;
                font-style: italic;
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
            
            .text-center {
                text-align: center;
            }
            
            .text-right {
                text-align: right;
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
            
            .mb-3 {
                margin-bottom: 1rem;
            }
            
            .mt-3 {
                margin-top: 1rem;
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
            }
        </style>

<!-- Include the sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
                 <div class="col-sm-6">
         </div>
         <div class="col-sm-6">
           <ol class="breadcrumb float-sm-right">
             <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
             <li class="breadcrumb-item"><a href="owner_management.php">Owner Management</a></li>
           </ol>
         </div>
      </div>
    </div>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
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
                      <input type="text" name="Lname" class="form-control" required placeholder="Enter last name">
                    </div>
                    <div class="invalid-feedback">Please enter last name</div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label required">First Name</label>
                    <div class="input-group">
                      <i class="fas fa-user input-icon"></i>
                      <input type="text" name="Fname" class="form-control" required placeholder="Enter first name">
                    </div>
                    <div class="invalid-feedback">Please enter first name</div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Middle Name</label>
                    <div class="input-group">
                      <i class="fas fa-user input-icon"></i>
                      <input type="text" name="Mname" class="form-control" placeholder="Enter middle name (optional)">
                    </div>
                    <div class="form-text">Optional field</div>
                  </div>
                </div>
                
                <div class="form-row">
                  <div class="form-group full-width">
                    <label class="form-label required">Address</label>
                    <div class="input-group">
                      <i class="fas fa-map-marker-alt input-icon"></i>
                      <input type="text" name="Address" class="form-control" required placeholder="Enter complete address">
                    </div>
                    <div class="invalid-feedback">Please enter address</div>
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
                           <input type="text" name="properties[1][Lot_No]" class="form-control" required placeholder="Enter lot number">
                         </div>
                         <div class="invalid-feedback">Please enter lot number</div>
                       </div>
                       
                       <div class="form-group">
                         <label class="form-label required">Title Number</label>
                         <div class="input-group">
                           <i class="fas fa-file-alt input-icon"></i>
                           <input type="text" name="properties[1][Title_No]" class="form-control" required 
                                  pattern="^T-\d{5}$" 
                                  title="Title Number must be in format T-23467" 
                                  oninput="formatTitleNumber(this)" maxlength="7"
                                  placeholder="Enter title number">
                         </div>
                         <div class="invalid-feedback">Must be in format T-#####</div>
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
                                  pattern="^\d{4}-\d{3}-\d{5}$" 
                                  title="TDN must be in format YYYY-XXX-XXXXX" 
                                  oninput="formatTDN(this)"
                                  placeholder="Enter TDN">
                         </div>
                         <div class="invalid-feedback">Please enter TDN in format YYYY-XXX-XXXXX</div>
                         <div class="form-text">Format: YYYY-XXX-XXXXX</div>
                       </div>
                       
                                                                                               <div class="form-group">
                          <label class="form-label required">PIN (Property Identification Number)</label>
                          <div class="input-group">
                            <i class="fas fa-map-marker-alt input-icon"></i>
                                                         <input type="text" name="properties[1][PIN]" class="form-control" required 
                                    pattern="^144-\d{2}-\d{3}-\d{2}-\d{3,4}$" 
                                    title="PIN must be in format 144-DD-BBB-SS-PPP (DD=district, BBB=barangay, SS=section, PPP=parcel)" 
                                    oninput="formatPIN(this)" onkeyup="formatPIN(this)"
                                    placeholder="144-01-001-01-001"
                                    maxlength="20">
                          </div>
                          <div class="invalid-feedback">Please enter PIN in format 144-DD-BBB-SS-PPP</div>
                          <div class="form-text">Format: 144-district-barangay-section-parcel (dashes added automatically)</div>
                                                     
                           <button type="button" class="btn btn-sm btn-outline-secondary mt-2 ml-2" onclick="clearPINField(this)">Clear PIN</button>
                        </div>
                       
                       <div class="form-group">
                         <label class="form-label required">District</label>
                         <div class="input-group">
                           <i class="fas fa-map input-icon"></i>
                           <select name="properties[1][district]" class="form-control" required>
                             <option value="">-- Select District --</option>
                             <option value="01">District 1</option>
                             <option value="02">District 2</option>
                           </select>
                         </div>
                         <div class="invalid-feedback">Please select a district</div>
                       </div>
                       
                       <div class="form-group">
                         <label class="form-label required">Barangay</label>
                         <div class="input-group">
                           <i class="fas fa-map-marker input-icon"></i>
                           <select name="properties[1][barangay]" class="form-control" required>
                             <option value="">-- Select Barangay --</option>
                           </select>
                         </div>
                         <div class="invalid-feedback">Please select a barangay</div>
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
                               <div class="invalid-feedback">Please enter last name</div>
                             </div>
                             
                             <div class="form-group">
                               <label class="form-label required">First Name</label>
                               <div class="input-group">
                                 <i class="fas fa-user input-icon"></i>
                                 <input type="text" name="properties[1][co_owners][1][Fname]" class="form-control" required placeholder="Enter first name">
                               </div>
                               <div class="invalid-feedback">Please enter first name</div>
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
                               <div class="invalid-feedback">Please enter address</div>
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
                <a href="owner_management.php" class="btn btn-secondary">
                  <i class="fas fa-arrow-left"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-save"></i> Save Owner
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- Additional scripts for this page -->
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
}

// Format PIN as user types: 144-DD-BBB-SS-PPP
function formatPIN(input) {
    // Remove all non-digit characters
    let value = input.value.replace(/[^\d]/g, '');
    
    // If the value doesn't start with 144, don't format
    if (value.length < 3 || value.substring(0, 3) !== '144') {
        return;
    }
    
    // Remove the 144 prefix for processing
    value = value.substring(3);
    
    // Limit to 11 characters (2+3+2+4)
    if (value.length > 11) {
        value = value.substring(0, 11);
    }
    
    // Apply formatting: 144-DD-BBB-SS-PPP
    let formatted = '144-';
    
    // Add district (2 digits)
    if (value.length >= 2) {
        formatted += value.substring(0, 2) + '-';
        value = value.substring(2);
    } else {
        formatted += value + '-';
        input.value = formatted;
        return;
    }
    
    // Add barangay (3 digits)
    if (value.length >= 3) {
        formatted += value.substring(0, 3) + '-';
        value = value.substring(3);
    } else {
        formatted += value + '-';
        input.value = formatted;
        return;
    }
    
    // Add section (2 digits)
    if (value.length >= 2) {
        formatted += value.substring(0, 2) + '-';
        value = value.substring(2);
    } else {
        formatted += value + '-';
        input.value = formatted;
        return;
    }
    
    // Add parcel (remaining digits, 3-4)
    if (value.length > 0) {
        formatted += value;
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

// Function to auto-populate district and barangay based on PIN
function autoPopulateDistrictAndBarangay(districtCode, inputElement) {
    // District mapping based on PIN second part
    const districtMapping = {
        '01': '01', // District 1
        '02': '02'  // District 2
    };
    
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
    
    const district = districtMapping[districtCode];
    if (district) {
        // Find the property card containing the input element
        const propertyCard = inputElement.closest('.property-card');
        if (!propertyCard) return;
        
        // Set district dropdown within the same property card (only if not already selected)
        const districtSelect = propertyCard.querySelector('select[name*="[district]"]');
        if (districtSelect && !districtSelect.value) {
            districtSelect.value = district;
        }
        
        // Set barangay dropdown within the same property card (only if not already selected)
        const barangaySelect = propertyCard.querySelector('select[name*="[barangay]"]');
        if (barangaySelect && !barangaySelect.value) {
            // Clear current options except the first one
            barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';
            
            // Add barangays for the selected district
            const barangays = barangayMapping[district];
            if (barangays) {
                barangays.forEach(barangay => {
                    const option = document.createElement('option');
                    option.value = barangay.code;
                    option.textContent = barangay.name;
                    option.setAttribute('data-district', district);
                    barangaySelect.appendChild(option);
                });
            }
        }
    }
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
                    <div class="invalid-feedback">Please enter lot number</div>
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
                    <div class="invalid-feedback">Must be in format T-#####</div>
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
                               pattern="^\d{4}-\d{3}-\d{5}$" 
                               title="TDN must be in format YYYY-XXX-XXXXX" 
                               oninput="formatTDN(this)"
                               placeholder="Enter TDN">
                    </div>
                    <div class="invalid-feedback">Please enter TDN in format YYYY-XXX-XXXXX</div>
                    <div class="form-text">Format: YYYY-XXX-XXXXX</div>
                </div>
                
                                 <div class="form-group">
                     <label class="form-label required">PIN (Property Identification Number)</label>
                     <div class="input-group">
                         <i class="fas fa-map-marker-alt input-icon"></i>
                         <input type="text" name="properties[${propertyCounter}][PIN]" class="form-control" required 
                                pattern="^144-\d{2}-\d{3}-\d{2}-\d{3,4}$" 
                                title="PIN must be in format 144-DD-BBB-SS-PPP (DD=district, BBB=barangay, SS=section, PPP=parcel)" 
                                oninput="formatPIN(this)" onkeyup="formatPIN(this)"
                                placeholder="144-01-001-01-001"
                                maxlength="20">
                     </div>
                     <div class="invalid-feedback">Please enter PIN in format 144-DD-BBB-SS-PPP</div>
                     <div class="form-text">Format: 144-district-barangay-section-parcel (dashes added automatically)</div>
                     <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="clearPINField(this)">Clear PIN</button>
                 </div>
                
                <div class="form-group">
                    <label class="form-label required">District</label>
                    <div class="input-group">
                        <i class="fas fa-map input-icon"></i>
                        <select name="properties[${propertyCounter}][district]" class="form-control" required>
                            <option value="">-- Select District --</option>
                            <option value="01">District 1</option>
                            <option value="02">District 2</option>
                        </select>
                    </div>
                    <div class="invalid-feedback">Please select a district</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Barangay</label>
                    <div class="input-group">
                        <i class="fas fa-map-marker input-icon"></i>
                        <select name="properties[${propertyCounter}][barangay]" class="form-control" required>
                            <option value="">-- Select Barangay --</option>
                        </select>
                    </div>
                    <div class="invalid-feedback">Please select a barangay</div>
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
                      <div class="invalid-feedback">Please enter last name</div>
                    </div>
                    
                    <div class="form-group">
                      <label class="form-label required">First Name</label>
                      <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" name="properties[${propertyCounter}][co_owners][1][Fname]" class="form-control" required placeholder="Enter first name">
                      </div>
                      <div class="invalid-feedback">Please enter first name</div>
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
                      <div class="invalid-feedback">Please enter address</div>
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
            // Handle district and barangay changes for PIN generation
            if (select.name.includes('[district]')) {
                updateBarangayOptions(select);
            }
                         if (select.name.includes('[barangay]')) {
                 generatePINFromBarangay(select);
             }
        });
    });
    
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
                    <div class="invalid-feedback">Please enter last name</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label required">First Name</label>
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" name="properties[${propertyId}][co_owners][${coOwnerCounters[propertyId]}][Fname]" class="form-control" required placeholder="Enter first name">
                    </div>
                    <div class="invalid-feedback">Please enter first name</div>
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
                    <div class="invalid-feedback">Please enter address</div>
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

// Wait for jQuery to be loaded
function initializeFormHandlers() {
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
            if (!field.val().trim()) {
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
                  if (!field.val() || field.val().trim() === '') {
                      missingFields.push(`${fieldName.replace(/([A-Z])/g, ' $1').trim()} (Property ${propertyNum})`);
                      field.addClass('is-invalid');
                      isValid = false;
                  } else {
                      field.removeClass('is-invalid').addClass('is-valid');
                  }
              });
              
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
                          if (!field.val() || field.val().trim() === '') {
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
        
        if (!isValid) {
            const missingList = missingFields.slice(0, 5).join(', ');
            const message = missingFields.length > 5 ? 
                `Please enter all required fields: ${missingList}... and ${missingFields.length - 5} more` :
                `Please enter all required fields: ${missingList}`;
            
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
    
        this.submit();
    });
    
    // Real-time validation for all fields - but only after user has interacted
    $(document).on('input change', 'input, select', function() {
        // Only validate if field has been interacted with or has content
        if (this.value && this.value.trim() !== '') {
            validateField(this);
        } else if (this.type === 'select-one' && this.value === '') {
            // For dropdowns, show validation only if required and empty
            if (this.hasAttribute('required')) {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
            }
        }
    });
    
    // Special real-time validation for PIN fields
    $(document).on('input', 'input[name*="[PIN]"]', function() {
        const value = this.value.trim();
        if (value && value.startsWith('144-') && value.length >= 8) {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        } else if (value && !value.startsWith('144-')) {
            this.classList.remove('is-valid');
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-valid', 'is-invalid');
        }
    });
    
    // Add click event listener for Add Property button
    $('#addPropertyBtn').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
    
        addProperty();
    });
    

}

// Check if jQuery is loaded, if not wait for it
if (typeof $ !== 'undefined') {
    $(document).ready(function() {
        initializeFormHandlers();
    });
} else {
    // Wait for jQuery to be loaded
    function waitForJQuery() {
        if (typeof $ !== 'undefined') {
            $(document).ready(function() {
                initializeFormHandlers();
            });
        } else {
            setTimeout(waitForJQuery, 100);
        }
    }
    waitForJQuery();
}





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
    select.classList.remove('is-invalid', 'is-valid'); // Remove default validation classes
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
    
    // Special validation for PIN fields - if it has a value and starts with 144-, consider it valid
    if (fieldName && fieldName.includes('[PIN]')) {
        if (value && value.startsWith('144-') && value.length >= 8) {
            field.classList.add('is-valid');
            return true;
        } else if (value && !value.startsWith('144-')) {
            field.classList.add('is-invalid');
            return false;
        }
    }
    
    // Check pattern validation if pattern exists (but skip for PIN fields)
    if (hasPattern && pattern && value && !fieldName.includes('[PIN]')) {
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

// Barangay to PIN mapping for automatic PIN generation (new format: 144-DD-BBB-SS-PPP)
const barangayToPIN = {
    "ABUANAN": "144-02-002-01-001",
    "ALIANZA": "144-02-003-01-001", 
    "ATIPULUAN": "144-02-004-01-001",
    "BACONG-MONTILLA": "144-02-005-01-001",
    "BAGROY": "144-01-006-01-001",
    "BALINGASAG": "144-01-007-01-001",
    "BINUBUHAN": "144-02-008-01-001",
    "BUSAY": "144-01-009-01-001",
    "CALUMANGAN": "144-01-010-01-001",
    "CARIDAD": "144-01-011-01-001",
    "DON JORGE L. ARANETA": "144-02-016-01-001",
    "DULAO": "144-01-012-01-001",
    "ILIJAN": "144-02-013-01-001",
    "LAG-ASAN": "144-01-014-01-001",
    "MA-AO BO": "144-02-015-01-001",
    "MAILUM": "144-02-017-01-001",
    "MALINGIN": "144-01-018-01-001",
    "NAPOLES": "144-01-019-01-001",
    "PACOL": "144-01-020-01-001",
    "POBLACION": "144-01-001-01-001",
    "SAGASA": "144-01-021-01-001",
    "SAMPNIT": "144-01-022-01-001",
    "TABUNAN": "144-01-023-01-001",
    "TALOC": "144-01-024-01-001"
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

    
    const propertyCard = districtSelect.closest('.property-card');
    if (!propertyCard) {
        console.error('Property card not found');
        return;
    }
    
    const barangaySelect = propertyCard.querySelector('select[name*="[barangay]"]');
    if (!barangaySelect) {
        console.error('Barangay select not found');
        return;
    }
    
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
            option.value = barangay.code;
            option.textContent = barangay.name;
            option.setAttribute('data-district', selectedDistrict);
            barangaySelect.appendChild(option);

        });
        
        // Reset barangay validation
        barangaySelect.classList.remove('is-valid', 'is-invalid');
        barangaySelect.setAttribute('data-selected', 'false');
        
        // Add event listener for barangay selection if not already added
        if (!barangaySelect.hasAttribute('data-pin-listener-added')) {
            barangaySelect.addEventListener('change', function() {
        
                validateField(this);
                generatePINFromBarangay(this);
            });
            barangaySelect.setAttribute('data-pin-listener-added', 'true');
        }
        

    } else {
        console.error('No barangays found for district:', selectedDistrict);
    }
}

// Function to generate PIN based on selected barangay
function generatePINFromBarangay(barangaySelect) {

    
    const propertyCard = barangaySelect.closest('.property-card');
    if (!propertyCard) {
        console.error('Property card not found');
        return;
    }
    
    const brgyOption = barangaySelect.options[barangaySelect.selectedIndex];
    const pinField = propertyCard.querySelector('input[name*="[PIN]"]');
    const districtSelect = propertyCard.querySelector('select[name*="[district]"]');
    
    
    
    if (!pinField) {
        console.error('PIN field not found');
        return;
    }
    
    if (brgyOption.value && districtSelect.value) {
        const brgyName = brgyOption.text.trim();
        const districtCode = districtSelect.value;
        const barangayCode = brgyOption.value;
        

        
        // Generate base PIN: 144-district-barangay-
        const basePIN = `144-${districtCode}-${barangayCode}-`;
        

        
        // Set the base PIN and enable the field for manual input
        pinField.value = basePIN;
        pinField.classList.remove('is-loading', 'is-invalid');
        pinField.classList.add('is-valid');
        
        // Show success notification
        showNotification(`PIN base generated: ${basePIN} (add section-parcel manually)`, 'success');
        
        // Focus on the PIN field so user can add section and parcel
        pinField.focus();
        
        // Move cursor to end of the base PIN
        const length = pinField.value.length;
        pinField.setSelectionRange(length, length);
        
    } else {

        // Clear PIN when no barangay is selected
        pinField.value = '';
        pinField.classList.remove('is-valid', 'is-invalid', 'is-loading');
        pinField.placeholder = '144-01-001-01-001';
    }
}

// Initialize validation for all existing fields on page load
document.addEventListener('DOMContentLoaded', function() {

    
    // Clear all validation states initially - no red borders on page load
    document.querySelectorAll('input, select').forEach(field => {
        field.classList.remove('is-valid', 'is-invalid');
    });
    
    // Don't validate empty fields initially - leave them neutral
    document.querySelectorAll('input[required], select[required], input[pattern]').forEach(field => {
        // Only validate if field has a value, otherwise leave it neutral
        if (field.value && field.value.trim() !== '') {
            validateField(field);
        }
    });
    
    // Add event listeners to initial district dropdowns
    document.querySelectorAll('select[name*="[district]"]').forEach(districtSelect => {
        if (!districtSelect.hasAttribute('data-district-listener-added')) {
            districtSelect.addEventListener('change', function() {
        
                validateField(this);
                updateBarangayOptions(this);
                
                                 // Clear PIN field when district changes
                 const propertyCard = this.closest('.property-card');
                 if (propertyCard) {
                     const pinField = propertyCard.querySelector('input[name*="[PIN]"]');
                     if (pinField) {
                         pinField.value = '';
                         pinField.classList.remove('is-valid', 'is-invalid');
                         pinField.placeholder = '144-01-001-01-001';
                     }
                 }
            });
            districtSelect.setAttribute('data-district-listener-added', 'true');
        }
    });
    
    // Add event listeners to initial barangay dropdowns
    document.querySelectorAll('select[name*="[barangay]"]').forEach(barangaySelect => {
        if (!barangaySelect.hasAttribute('data-pin-listener-added')) {
            barangaySelect.addEventListener('change', function() {
        
                validateField(this);
                generatePINFromBarangay(this);
            });
            barangaySelect.setAttribute('data-pin-listener-added', 'true');
        }
    });
    
    // Manually validate PIN fields to remove red borders if they have valid content
    document.querySelectorAll('input[name*="[PIN]"]').forEach(pinField => {
        if (pinField.value && pinField.value.startsWith('144-')) {
            pinField.classList.remove('is-invalid');
            pinField.classList.add('is-valid');
        }
    });
    

    
         // Clear PIN field function
     window.clearPINField = function(button) {
         const propertyCard = button.closest('.property-card');
         if (propertyCard) {
             const pinField = propertyCard.querySelector('input[name*="[PIN]"]');
             if (pinField) {
                 pinField.value = '';
                 pinField.classList.remove('is-valid', 'is-invalid');
                 pinField.placeholder = '144-01-001-01-001';
                 pinField.focus();
             }
         }
     };
     

 });
</script>

<?php include 'includes/footer.php'; ?>