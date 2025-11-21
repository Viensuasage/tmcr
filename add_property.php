<?php
session_start();
require 'db_connect.php';
require 'includes/revision_integration.php';

// Allow superadmin, admin, and operator to access (operators have full functionality except assessment level modifications)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

$owners = $pdo->query("SELECT owner_id, Fname, Mname, Lname, PIN, TDN, Lot_No, Title_No FROM owner WHERE Fname IS NOT NULL AND Lname IS NOT NULL ORDER BY Lname ASC")->fetchAll();

// Debug: Check if owners are loaded
error_log("Owners loaded: " . count($owners));
if (count($owners) > 0) {
    error_log("First owner: " . $owners[0]['Fname'] . " " . $owners[0]['Lname']);
    error_log("First owner PIN (raw): " . $owners[0]['PIN']);
    error_log("First owner PIN (formatted): " . formatPIN($owners[0]['PIN']));
} else {
    error_log("No owners found in database");
}
$classifications = $pdo->query("SELECT class_id, class_name FROM classification ORDER BY class_name ASC")->fetchAll();

// Format PIN and TDN for display
function formatPIN($pin) {
    // Handle empty or null PIN
    if (empty($pin)) {
        return '000-00-000-00-000';
    }
    
    // Remove any extra spaces or characters
    $pin = trim($pin);
    
    // Handle both raw PIN (without dashes) and already formatted PIN
    if (strlen($pin) >= 11 && !strpos($pin, '-')) {
        // Format raw PIN: 144-DD-BBB-SS-PPP (14 characters total)
        $padded_pin = str_pad($pin, 14, '0', STR_PAD_RIGHT); // Pad to ensure 14 digits
        return substr($padded_pin, 0, 3) . '-' . 
               substr($padded_pin, 3, 2) . '-' . 
               substr($padded_pin, 5, 3) . '-' . 
               substr($padded_pin, 8, 2) . '-' . 
               substr($padded_pin, 10, 3);
    } else if (strlen($pin) === 15 && substr_count($pin, '-') === 4) {
        // Convert old format (###-##-###-###-####) to new format (###-##-###-##-###)
        $parts = explode('-', $pin);
        if (count($parts) === 5) {
            return $parts[0] . '-' . $parts[1] . '-' . $parts[2] . '-' . 
                   substr($parts[3], 0, 2) . '-' . 
                   substr($parts[3], 2) . $parts[4];
        }
    } else if (strpos($pin, '-') !== false) {
        // Handle already formatted PIN - ensure it's complete
        $parts = explode('-', $pin);
        
        // Ensure we have at least 4 parts
        if (count($parts) >= 4) {
            // If PIN is incomplete (missing parcel part), add it
            if (count($parts) === 4) {
                $parts[4] = '000'; // Add missing parcel part (3 digits)
            }
            
            // Ensure we have exactly 5 parts
            while (count($parts) < 5) {
                $parts[] = '000';
            }
            
            // Ensure each part has correct length and pad with zeros if needed
            $formatted_parts = [
                str_pad($parts[0], 3, '0', STR_PAD_LEFT), // City code (3 digits)
                str_pad($parts[1], 2, '0', STR_PAD_LEFT), // District (2 digits)
                str_pad($parts[2], 3, '0', STR_PAD_LEFT), // Barangay (3 digits)
                str_pad($parts[3], 2, '0', STR_PAD_LEFT), // Section (2 digits)
                str_pad($parts[4], 3, '0', STR_PAD_LEFT)  // Parcel (3 digits)
            ];
            
            return implode('-', $formatted_parts);
        }
    }
    
    // If all else fails, try to extract digits and format
    $digits = preg_replace('/[^0-9]/', '', $pin);
    if (strlen($digits) >= 11) {
        $padded_digits = str_pad($digits, 14, '0', STR_PAD_RIGHT);
        return substr($padded_digits, 0, 3) . '-' . 
               substr($padded_digits, 3, 2) . '-' . 
               substr($padded_digits, 5, 3) . '-' . 
               substr($padded_digits, 8, 2) . '-' . 
               substr($padded_digits, 10, 3);
    }
    
    // If we have some digits but not enough, pad with zeros
    if (strlen($digits) > 0) {
        $padded_digits = str_pad($digits, 14, '0', STR_PAD_RIGHT);
        return substr($padded_digits, 0, 3) . '-' . 
               substr($padded_digits, 3, 2) . '-' . 
               substr($padded_digits, 5, 3) . '-' . 
               substr($padded_digits, 8, 2) . '-' . 
               substr($padded_digits, 10, 3);
    }
    
    // Return default format if can't format
    return '000-00-000-00-000';
}

function formatTDN($tdn) {
    if (strlen($tdn) === 12) {
        return substr($tdn, 0, 4) . '-' . substr($tdn, 4, 3) . '-' . substr($tdn, 7, 5);
    }
    return $tdn;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $owner_id = $_POST['owner_id'] ?? null;
    $kind_of_property = $_POST['kind_of_property'] ?? '';
    $classification = $_POST['classification'] ?? '';
    $tdn = $_POST['tdn'] ?? '';
    $pin = $_POST['pin'] ?? '';
    $lot_no = $_POST['lot_no'] ?? '';
    $title_no = $_POST['title_no'] ?? '';
    $district = $_POST['district'] ?? '';
    $barangay = $_POST['barangay'] ?? '';
    $area = $_POST['area'] ?? 0;
    $lat = $_POST['lat'] ?? null;
    $lng = $_POST['lng'] ?? null;
    $effectivity_date = $_POST['effectivity_date'] ?? null;
    $declaration_date = $_POST['declaration_date'] ?? null;
    $geojson = $_POST['geojson'] ?? '';

    // Validation
    $errors = [];
    
    if (empty($owner_id)) {
        $errors[] = "Owner is required";
    }
    
    if (empty($kind_of_property)) {
        $errors[] = "Kind of property is required";
    }
    
    if (empty($classification)) {
        $errors[] = "Classification is required";
    }
    
    if (empty($tdn)) {
        $errors[] = "TD Number is required";
    }
    
    if (empty($pin)) {
        $errors[] = "PIN is required";
    }
    
    if (empty($lot_no)) {
        $errors[] = "Lot Number is required";
    }
    
    if (empty($title_no)) {
        $errors[] = "Title Number is required";
    }
    
    if (empty($district)) {
        $errors[] = "District is required";
    }
    
    if (empty($barangay)) {
        $errors[] = "Barangay is required";
    }
    
    if (empty($area) || $area <= 0) {
        $errors[] = "Area must be greater than 0";
    }
    
    if (empty($effectivity_date)) {
        $errors[] = "Effectivity date is required";
    }
    
    if (empty($declaration_date)) {
        $errors[] = "Declaration date is required";
    }

    // Check if PIN already exists
    $check_pin = $pdo->prepare("SELECT COUNT(*) FROM property WHERE Property_Identification_No = ?");
    $check_pin->execute([$pin]);
    if ($check_pin->fetchColumn() > 0) {
        $errors[] = "PIN already exists in the database";
    }

    // Check if TD Number already exists
    $check_tdn = $pdo->prepare("SELECT COUNT(*) FROM property WHERE TDN = ?");
    $check_tdn->execute([$tdn]);
    if ($check_tdn->fetchColumn() > 0) {
        $errors[] = "TD Number already exists in the database";
    }

    // If no errors, save the property
    if (empty($errors)) {
        try {
            // Start transaction
            $pdo->beginTransaction();

            // Insert into property table
            $stmt = $pdo->prepare("INSERT INTO property (
                Owner_ID, 
                Property_Identification_No, 
                TDN, 
                Classification, 
                Area, 
                Barangay, 
                Lot_No, 
                Title_No, 
                kind_of_property,
                latitude,
                longitude,
                Coordinates,
                Effectivity_Date,
                Declaration_Date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([
                $owner_id,
                $pin,
                $tdn,
                $classification,
                $area,
                $barangay,
                $lot_no,
                $title_no,
                $kind_of_property,
                $lat,
                $lng,
                $geojson,
                $effectivity_date,
                $declaration_date
            ]);

            // Get the inserted property ID
            $property_id = $pdo->lastInsertId();

            // Track property creation with comprehensive data
            $newPropertyData = [
                'Property_ID' => $property_id,
                'Owner_ID' => $owner_id,
                'Property_Identification_No' => $pin,
                'TDN' => $tdn,
                'Classification' => $classification,
                'Area' => $area,
                'Barangay' => $barangay,
                'Lot_No' => $lot_no,
                'Title_No' => $title_no,
                'Kind_of_Property' => $kind_of_property,
                'latitude' => $lat,
                'longitude' => $lng,
                'Coordinates' => $geojson,
                'Effectivity_Date' => $effectivity_date,
                'Declaration_Date' => $declaration_date
            ];
            
            // Get owner information for complete data
            $ownerData = $pdo->prepare("
                SELECT o.*, CONCAT(o.Fname, ' ', o.Mname, ' ', o.Lname) as full_name
                FROM owner o 
                WHERE o.owner_id = ?
            ");
            $ownerData->execute([$owner_id]);
            $owner = $ownerData->fetch(PDO::FETCH_ASSOC);
            
            // Merge property and owner data
            $completeData = array_merge($newPropertyData, $owner);
            
            // Track the property creation
            trackPropertyChange('create', $property_id, null, $completeData, 'Property created via add form');

            // Insert into gis_map table if geojson exists
            if (!empty($geojson)) {
                $gis_stmt = $pdo->prepare("INSERT INTO gis_map (pin, geojson, area) VALUES (?, ?, ?)");
                $gis_stmt->execute([$pin, $geojson, $area]);
            }

            // Commit transaction
            $pdo->commit();

            // Success message
            $_SESSION['success'] = "Property added successfully! Property ID: " . $property_id . ". You can now view it on the map.";
            
            // Redirect to map view to show the newly added property
            header("Location: map_view.php?pin=" . urlencode($pin));
            exit;

        } catch (PDOException $e) {
            // Rollback transaction on error
            $pdo->rollback();
            $errors[] = "Database error: " . $e->getMessage();
        }
    }

    // If there are errors, display them
    if (!empty($errors)) {
        echo '<div class="alert alert-danger" role="alert">';
        echo '<h4><i class="fas fa-exclamation-triangle"></i> Please fix the following errors:</h4>';
        echo '<ul>';
        foreach ($errors as $error) {
            echo '<li>' . htmlspecialchars($error) . '</li>';
        }
        echo '</ul>';
        echo '</div>';
    }
}

// Set page title for the header
$page_title = "Add New Property";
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
            <li class="breadcrumb-item"><a href="property_management.php">Property Management</a></li>
            <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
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
            <h1><i class="fas fa-plus-circle"></i> Add New Property</h1>
            <p>Complete the form below to register a new property</p>
          </div>
          
          <form method="POST" onsubmit="return validateAreaMatch();">
            <div class="form-body">
              <!-- Owner and Property Type Section -->
              <div class="form-section">
                <h3 class="section-title"><i class="fas fa-user"></i> Owner and Property Classification</h3>
                <div class="form-row">
                  <div class="form-group">
                    <label for="owner-search" class="form-label required">Owner Name</label>
                    <div class="input-group">
                      <i class="fas fa-search input-icon"></i>
                      <input type="text" id="owner-search" class="form-control" placeholder="Search by Name, PIN, TD, Lot, Title" autocomplete="off">
                      <div class="input-group-append">
                        <button type="button" class="btn btn-outline-secondary" id="clear-owner" style="display: none;">
                          <i class="fas fa-times"></i>
                        </button>
                      </div>
                    </div>
                    <div id="owner-results"></div>
                    <input type="hidden" id="selected-owner" name="owner_id">
                    <small class="form-text text-muted">
                      <i class="fas fa-info-circle"></i> 
                      Type to search by owner name, PIN, TD Number, Lot Number, or Title Number. Use arrow keys to navigate results.
                    </small>
                  </div>
                  
                  <div class="form-group">
                    <label for="kind_of_property" class="form-label required">Kinds of Property</label>
                    <div class="input-group">
                      <i class="fas fa-tag input-icon"></i>
                      <select name="kind_of_property" id="kind_of_property" class="form-control" required>
                        <option value="">-- Select Kind of Property --</option>
                        <option value="Land">Land</option>
                        <option value="Building">Building</option>
                        <option value="Machinery">Machinery</option>
                      </select>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label for="classification" class="form-label required">Actual Use</label>
                    <div class="input-group">
                      <i class="fas fa-building input-icon"></i>
                      <input type="text" name="classification" id="classification" class="form-control" required placeholder="Enter actual use of the property">
                    </div>
                    <div class="invalid-feedback">Please enter the actual use of the property</div>
                  </div>
                </div>
              </div>

              <!-- Property Details Section -->
              <div class="form-section">
                <h3 class="section-title"><i class="fas fa-info-circle"></i> Property Details</h3>
                <div class="form-row">
                  <div class="form-group">
                    <label for="tdn" class="form-label required">TD Number</label>
                    <div class="input-group">
                      <i class="fas fa-hashtag input-icon"></i>
                      <input type="text" name="tdn" id="tdn" class="form-control" required 
                             maxlength="14" 
                             title="TD Number must be exactly 12 numbers with 2 hyphens (14 characters total)" 
                             oninput="validateTDN(this)"
                             placeholder="Enter TD Number">
                    </div>
                    <div class="invalid-feedback">Please enter TD Number in correct format</div>
                    <div class="form-text">Format: YYYY-XXX-ZZZZZ</div>
                  </div>
                  
                  <div class="form-group">
                    <label for="pin" class="form-label required">PIN</label>
                    <div class="input-group">
                      <i class="fas fa-map-marker-alt input-icon"></i>
                      <input type="text" name="pin" id="pin" class="form-control" required 
                             maxlength="14" 
                             title="PIN must be in format ###-##-###-##-###" 
                             oninput="validatePIN(this)"
                             placeholder="Enter PIN">
                    </div>
                    <div class="invalid-feedback">Please enter PIN in format ###-##-###-##-###</div>
                    <div class="form-text">Format: ###-##-###-##-###</div>
                    <div id="pinLocation" class="mt-1 small text-info" style="display: none;"></div>
                  </div>
                  
                  <div class="form-group">
                    <label for="lot_no" class="form-label required">Lot No.</label>
                    <div class="input-group">
                      <i class="fas fa-hashtag input-icon"></i>
                      <input type="text" name="lot_no" id="lot_no" class="form-control" required placeholder="Enter lot number">
                    </div>
                    <div class="invalid-feedback">Please enter lot number</div>
                  </div>
                </div>
                
                <div class="form-row">
                  <div class="form-group">
                    <label for="title_no" class="form-label required">Title Number</label>
                    <div class="input-group">
                      <i class="fas fa-file-alt input-icon"></i>
                      <input type="text" name="title_no" id="title_no" class="form-control" required 
                             pattern="^T-\d{5}$" 
                             title="Title Number must be in format T-23467" 
                             oninput="formatTitleNumber(this)" maxlength="7"
                             placeholder="Enter title number">
                    </div>
                    <div class="invalid-feedback">Must be in format T-#####</div>
                    <div class="form-text">Format: T-##### (e.g., T-23467)</div>
                  </div>
                  
                  <div class="form-group">
                    <label for="district" class="form-label required">District</label>
                    <div class="input-group">
                      <i class="fas fa-map input-icon"></i>
                      <select name="district" id="district" class="form-control" required>
                        <option value="">-- Select District --</option>
                        <option value="01">District 1</option>
                        <option value="02">District 2</option>
                      </select>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label for="barangay" class="form-label required">Barangay</label>
                    <div class="input-group">
                      <i class="fas fa-map-marker input-icon"></i>
                      <select name="barangay" id="barangay" class="form-control" required>
                        <option value="">-- Select Barangay --</option>
                        <?php
                        // District 1 barangays
                        $district1Barangays = [
                          ['code' => '0006', 'name' => 'BAGROY', 'district' => '01'],
                          ['code' => '0007', 'name' => 'BALINGASAG', 'district' => '01'],
                          ['code' => '0009', 'name' => 'BUSAY', 'district' => '01'],
                          ['code' => '0010', 'name' => 'CALUMANGAN', 'district' => '01'],
                          ['code' => '0011', 'name' => 'CARIDAD', 'district' => '01'],
                          ['code' => '0012', 'name' => 'DULAO', 'district' => '01'],
                          ['code' => '0014', 'name' => 'LAG-ASAN', 'district' => '01'],
                          ['code' => '0018', 'name' => 'MALINGIN', 'district' => '01'],
                          ['code' => '0019', 'name' => 'NAPOLES', 'district' => '01'],
                          ['code' => '0020', 'name' => 'PACOL', 'district' => '01'],
                          ['code' => '0001', 'name' => 'POBLACION', 'district' => '01'],
                          ['code' => '0021', 'name' => 'SAGASA', 'district' => '01'],
                          ['code' => '0022', 'name' => 'SAMPNIT', 'district' => '01'],
                          ['code' => '0023', 'name' => 'TABUNAN', 'district' => '01'],
                          ['code' => '0024', 'name' => 'TALOC', 'district' => '01']
                        ];
                        
                        // District 2 barangays
                        $district2Barangays = [
                          ['code' => '0002', 'name' => 'ABUANAN', 'district' => '02'],
                          ['code' => '0003', 'name' => 'ALIANZA', 'district' => '02'],
                          ['code' => '0004', 'name' => 'ATIPULUAN', 'district' => '02'],
                          ['code' => '0005', 'name' => 'BACONG-MONTILLA', 'district' => '02'],
                          ['code' => '0008', 'name' => 'BINUBUHAN', 'district' => '02'],
                          ['code' => '0016', 'name' => 'DON JORGE L. ARANETA', 'district' => '02'],
                          ['code' => '0013', 'name' => 'ILIJAN', 'district' => '02'],
                          ['code' => '0015', 'name' => 'MA-AO BO', 'district' => '02'],
                          ['code' => '0017', 'name' => 'MAILUM', 'district' => '02']
                        ];
                        
                        // Combine and sort by name
                        $allBarangays = array_merge($district1Barangays, $district2Barangays);
                        usort($allBarangays, function($a, $b) {
                          return strcmp($a['name'], $b['name']);
                        });
                        
                        foreach ($allBarangays as $barangay): 
                        ?>
                        <option value="<?php echo $barangay['code']; ?>" data-district="<?php echo $barangay['district']; ?>">
                          <?php echo $barangay['name']; ?>
                        </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Area and Coordinates Section -->
              <div class="form-section">
                <h3 class="section-title"><i class="fas fa-ruler-combined"></i> Area and Coordinates</h3>
                <div class="form-row">
                  <div class="form-group">
                    <label for="inputArea" class="form-label required">Area (sqm)</label>
                    <div class="input-group">
                      <i class="fas fa-calculator input-icon"></i>
                      <input type="number" name="area" step="0.01" class="form-control" required id="inputArea" placeholder="Enter area in square meters">
                    </div>
                  </div>
                  
                                     <div class="form-group">
                     <label for="lat" class="form-label">Latitude</label>
                     <div class="input-group">
                       <i class="fas fa-globe input-icon"></i>
                       <input type="text" id="lat" name="lat" class="form-control" placeholder="e.g. 10.526">
                     </div>
                   </div>
                   
                   <div class="form-group">
                     <label for="lng" class="form-label">Longitude</label>
                     <div class="input-group">
                       <i class="fas fa-globe input-icon"></i>
                       <input type="text" id="lng" name="lng" class="form-control" placeholder="e.g. 122.832">
                     </div>
                   </div>
                </div>
                
                
              </div>

              <!-- Dates Section -->
              <div class="form-section">
                <h3 class="section-title"><i class="fas fa-calendar"></i> Important Dates</h3>
                <div class="form-row">
                  <div class="form-group">
                    <label for="effectivity_date" class="form-label required">Effectivity Date</label>
                    <div class="input-group">
                      <i class="fas fa-calendar-alt input-icon"></i>
                      <input type="date" name="effectivity_date" id="effectivity_date" class="form-control" required>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label for="declaration_date" class="form-label required">Declaration Date</label>
                    <div class="input-group">
                      <i class="fas fa-calendar-check input-icon"></i>
                      <input type="date" name="declaration_date" id="declaration_date" class="form-control" required>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <!-- Empty space to maintain 3-column layout -->
                  </div>
                </div>
              </div>

              <!-- Map Section -->
              <div class="form-section">
                <h3 class="section-title"><i class="fas fa-map-marked-alt"></i> Property Location</h3>
                
                                 <!-- Generate Polygon Button -->
                 <div class="mb-3">
                   <button type="button" class="btn btn-success" onclick="generatePolygonFromCoordinates()">
                     <i class="fas fa-draw-polygon"></i> Generate Polygon
                   </button>
                   <small class="text-muted ml-2">Create a square polygon based on coordinates and area</small>
                   <button type="button" class="btn btn-info ml-2" onclick="reloadMap()">
                     <i class="fas fa-sync-alt"></i> Reload Map
                   </button>
                 </div>
                
                                 <div class="alert alert-info" role="alert">
                   <i class="fas fa-info-circle"></i>
                   <strong>Instructions:</strong> 
                   <ol class="mb-0 mt-2">
                     <li>First, select a barangay from the dropdown above</li>
                     <li>Enter the area (sqm) in the Area field above</li>
                     <li>Use the drawing tools on the map to create a polygon or rectangle</li>
                     <li><strong>Auto-adjustment:</strong> If you draw outside the barangay boundaries, the system will automatically adjust your shape to fit within the barangay and match your input area</li>
                     <li>You can also use the "Generate Polygon" button to create a square based on coordinates and area</li>
                     <li><strong>Important:</strong> All property boundaries must be drawn within Bago City, Negros Occidental, Philippines barangay limits</li>
                   </ol>
                 </div>
                                 <div id="draw-map" style="width: 100%; height: 500px; border: 2px solid #ddd; border-radius: 8px; background-color: #f8f9fa;">
                   <div id="map-loading" style="display: flex; align-items: center; justify-content: center; height: 100%; font-size: 16px; color: #666;">
                     <i class="fas fa-spinner fa-spin"></i> Loading map...
                   </div>
                 </div>
                <input type="hidden" id="geojson" name="geojson">
                <div class="mt-2">
                  <small class="text-muted">
                    <i class="fas fa-lightbulb"></i> 
                    <strong>Tip:</strong> The map is restricted to Bago City, Negros Occidental, Philippines barangay boundaries. 
                    You must select a barangay first, then draw your property within that specific barangay's limits for proper area calculation.
                  </small>
                </div>
              </div>

              <!-- Area Calculation Section -->
              <div class="form-section">
                <h3 class="section-title"><i class="fas fa-calculator"></i> Area Calculation</h3>
                <div class="form-row">
                  <div class="form-group">
                    <label for="calculatedArea" class="form-label">Calculated Polygon Area (sqm)</label>
                    <div class="input-group">
                      <i class="fas fa-calculator input-icon"></i>
                      <input type="text" id="calculatedArea" class="form-control" readonly>
                      <div class="input-group-append">
                        <span class="input-group-text">
                          <i class="fas fa-info-circle" id="areaInfoIcon" style="cursor: pointer;" title="Click for area comparison"></i>
                        </span>
                      </div>
                    </div>
                    <div id="areaComparison" class="mt-2" style="display: none;">
                      <div class="alert alert-info" role="alert">
                        <small>
                          <strong>Area Comparison:</strong><br>
                          <span id="areaComparisonText"></span>
                        </small>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <div class="form-footer">
              <a href="property_management.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Cancel
              </a>
              <a href="map_view.php" class="btn btn-info">
                <i class="fas fa-map-marked-alt"></i> View Map
              </a>
              <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Property
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet-draw@1.0.4/dist/leaflet.draw.css" />

<!-- Additional scripts for this page -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@turf/turf@6/turf.min.js"></script>


<style>
.form-container {
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    min-height: 100vh;
    padding: 20px 0;
}

.form-card {
    background: white;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    margin: 0 auto;
    max-width: 1200px;
}

.form-header {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
    padding: 20px;
    text-align: center;
    position: relative;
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
    padding: 25px;
}

.form-section {
    margin-bottom: 25px;
}

.section-title {
    font-size: 1.2rem;
    font-weight: 600;
    color: #333;
    margin-bottom: 20px;
    padding-bottom: 8px;
    border-bottom: 2px solid #e9ecef;
    position: relative;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 50px;
    height: 2px;
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-label {
    display: block;
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
    font-size: 0.95rem;
}

.form-label.required::after {
    content: ' *';
    color: #dc3545;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: #f8f9fa;
    min-height: 45px;
    line-height: 1.5;
    box-sizing: border-box;
}

.form-control:focus {
    outline: none;
    border-color: #007bff;
    background: white;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    transform: translateY(-2px);
}

.input-group {
    position: relative;
}

.input-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #007bff;
    font-size: 1.1rem;
    z-index: 2;
}

.input-group .form-control {
    padding-left: 45px;
}

/* Fix for dropdown styling */
.input-group select.form-control {
    padding-left: 45px;
    padding-right: 35px;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
    background-position: right 10px center;
    background-repeat: no-repeat;
    background-size: 16px 12px;
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    cursor: pointer;
    width: 100%;
    height: auto;
    min-height: 45px;
    line-height: 1.5;
    font-size: 0.95rem;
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

/* Force placeholder text to be visible when no option is selected */
.input-group select.form-control option[value=""]:first-child {
    color: #6c757d !important;
    font-style: italic;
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
}

/* Override any browser default styling that might be causing issues */
.input-group select.form-control {
    color: inherit !important;
    text-overflow: ellipsis;
    white-space: nowrap;
    overflow: hidden;
}

/* Ensure placeholder text is properly styled when no option is selected */
.input-group select.form-control:invalid,
.input-group select.form-control[data-selected="false"] {
    color: #6c757d !important;
    font-style: italic;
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
    background: #f8f9fa;
    padding: 20px 25px;
    border-top: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.btn {
    padding: 12px 30px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 1rem;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
    color: white;
    text-decoration: none;
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #5a6268;
    transform: translateY(-2px);
    color: white;
    text-decoration: none;
}

/* Owner search results styling */
.form-group {
    position: relative !important;
}

#owner-results {
    border: 1px solid #dee2e6 !important;
    border-radius: 8px !important;
    background: white !important;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
    z-index: 1000 !important;
    position: absolute !important;
    width: 100% !important;
    top: 100% !important;
    left: 0 !important;
    max-height: 300px !important;
    overflow-y: auto !important;
    display: none;
    border-top: none !important;
    border-top-left-radius: 0 !important;
    border-top-right-radius: 0 !important;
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

.owner-item {
    padding: 12px 16px !important;
    border-bottom: 1px solid #f1f3f4 !important;
    transition: all 0.2s ease !important;
    cursor: pointer !important;
}

.owner-item:hover,
.owner-item.selected {
    background-color: #e3f2fd !important;
    transform: translateX(2px) !important;
}

.owner-item.selected {
    border-left: 4px solid #007bff !important;
    background-color: #f8f9ff !important;
}

.owner-item:last-child {
    border-bottom: none !important;
}

.owner-item strong {
    color: #1976d2 !important;
    font-size: 14px !important;
    display: block !important;
    margin-bottom: 4px !important;
    font-weight: 600 !important;
}

.owner-item .small {
    color: #6c757d !important;
    font-size: 12px !important;
    line-height: 1.4 !important;
}

.owner-item .small span {
    color: #28a745 !important;
    font-weight: 500 !important;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .form-body {
        padding: 20px;
    }
    
    .form-header {
        padding: 20px;
    }
    
    .form-header h1 {
        font-size: 1.8rem;
    }
    
    .form-footer {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    .form-control {
        min-height: 50px;
        font-size: 16px; /* Prevents zoom on iOS */
    }
    
    .input-group select.form-control {
        min-height: 50px;
        font-size: 16px;
    }
}
</style>

<script>
// Global variables for owner search
let owners = [];
let ownerSearch, ownerResults, selectedOwner;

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

// Owner search functionality
document.addEventListener('DOMContentLoaded', function() {
    ownerSearch = document.getElementById('owner-search');
    ownerResults = document.getElementById('owner-results');
    selectedOwner = document.getElementById('selected-owner');

    owners = [
      <?php foreach ($owners as $index => $owner): ?>
      {
        id: <?= $owner['owner_id'] ?>,
        name: "<?= htmlspecialchars(trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ? $owner['Mname'] : ''))) ?>",
        pin: "<?= htmlspecialchars(formatPIN($owner['PIN'])) ?>",
        td: "<?= htmlspecialchars(formatTDN($owner['TDN'])) ?>",
        lot: "<?= htmlspecialchars($owner['Lot_No']) ?>",
        title: "<?= htmlspecialchars($owner['Title_No']) ?>",
        // Add raw values for better searching
        rawPin: "<?= htmlspecialchars($owner['PIN']) ?>",
        rawTdn: "<?= htmlspecialchars($owner['TDN']) ?>"
      }<?= $index < count($owners) - 1 ? ',' : '' ?>
      <?php endforeach; ?>
    ];

    // Debug: Log the owners data to console
    console.log('Total owners loaded:', owners.length);
    if (owners.length > 0) {
        console.log('Sample owner data:', owners.slice(0, 3));
        console.log('First owner name:', owners[0].name);
        console.log('First owner PIN:', owners[0].pin);
        console.log('First owner TDN:', owners[0].td);
    } else {
        console.error('No owners found in the array!');
    }

    // Check if elements exist
    console.log('Owner search element:', ownerSearch);
    console.log('Owner results element:', ownerResults);
    console.log('Selected owner element:', selectedOwner);
    


    // Add event listeners
    ownerSearch.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();
        console.log('Search input:', searchTerm);
        
        // Clear any previous selection when user starts typing
        if (searchTerm.length === 0) {
            selectedOwner.value = '';
            ownerSearch.classList.remove('is-valid', 'is-invalid');
            
            // Hide clear button when search is empty
            const clearOwnerBtn = document.getElementById('clear-owner');
            if (clearOwnerBtn) {
                clearOwnerBtn.style.display = 'none';
            }
        }
        
        if (searchTerm.length >= 1) {
            const filteredOwners = owners.filter(owner => {
                // Name matching - check both full name and individual parts
                const nameMatch = owner.name && owner.name.toLowerCase().includes(searchTerm);
                const nameParts = owner.name.toLowerCase().split(/[,\s]+/);
                const namePartMatch = nameParts.some(part => part.includes(searchTerm));
                
                // PIN matching (both formatted and raw)
                const pinMatch = (owner.pin && owner.pin.toLowerCase().includes(searchTerm)) || 
                                (owner.rawPin && owner.rawPin.toLowerCase().includes(searchTerm));
                
                // TDN matching (both formatted and raw)
                const tdMatch = (owner.td && owner.td.toLowerCase().includes(searchTerm)) || 
                               (owner.rawTdn && owner.rawTdn.toLowerCase().includes(searchTerm));
                
                // Lot matching
                const lotMatch = owner.lot && owner.lot.toLowerCase().includes(searchTerm);
                
                // Title matching
                const titleMatch = owner.title && owner.title.toLowerCase().includes(searchTerm);
                
                return nameMatch || namePartMatch || pinMatch || tdMatch || lotMatch || titleMatch;
            });
            
            console.log('Filtered owners:', filteredOwners.length);
            displayOwnerResults(filteredOwners.slice(0, 15)); // Limit to 15 results for better performance
        } else {
            // Show first 10 owners when search is empty
            displayOwnerResults(owners.slice(0, 10));
        }
    });
    
    // Add keyboard navigation
    ownerSearch.addEventListener('keydown', function(e) {
        const visibleItems = ownerResults.querySelectorAll('.owner-item');
        const currentIndex = Array.from(visibleItems).findIndex(item => item.classList.contains('selected'));
        
        switch(e.key) {
            case 'ArrowDown':
                e.preventDefault();
                if (visibleItems.length > 0) {
                    const nextIndex = currentIndex < visibleItems.length - 1 ? currentIndex + 1 : 0;
                    visibleItems.forEach(item => item.classList.remove('selected'));
                    visibleItems[nextIndex].classList.add('selected');
                }
                break;
            case 'ArrowUp':
                e.preventDefault();
                if (visibleItems.length > 0) {
                    const prevIndex = currentIndex > 0 ? currentIndex - 1 : visibleItems.length - 1;
                    visibleItems.forEach(item => item.classList.remove('selected'));
                    visibleItems[prevIndex].classList.add('selected');
                }
                break;
            case 'Enter':
                e.preventDefault();
                const selectedItem = ownerResults.querySelector('.owner-item.selected');
                if (selectedItem) {
                    selectedItem.click();
                }
                break;
            case 'Escape':
                ownerResults.style.display = 'none';
                break;
        }
    });

    // Show owners when field is focused
    ownerSearch.addEventListener('focus', function() {
        console.log('Search field focused');
        displayOwnerResults(owners.slice(0, 10)); // Show first 10 owners
    });

    // Show owners when field is clicked
    ownerSearch.addEventListener('click', function() {
        console.log('Search field clicked');
        displayOwnerResults(owners.slice(0, 10)); // Show first 10 owners
    });

    // Event delegation for owner selection
    ownerResults.addEventListener('click', function(e) {
        const ownerItem = e.target.closest('.owner-item');
        if (ownerItem) {
            const id = ownerItem.getAttribute('data-id');
            const pin = ownerItem.getAttribute('data-pin');
            const td = ownerItem.getAttribute('data-td');
            const lot = ownerItem.getAttribute('data-lot');
            const title = ownerItem.getAttribute('data-title');
            const ownerName = ownerItem.querySelector('strong').textContent;
            
            // Set the selected owner ID
            selectedOwner.value = id;
            ownerSearch.value = ownerName;
            
            // Prefill all related fields
            const pinField = document.querySelector('input[name="pin"]');
            const tdnField = document.querySelector('input[name="tdn"]');
            const lotField = document.querySelector('input[name="lot_no"]');
            const titleField = document.querySelector('input[name="title_no"]');
            
            // Fill the fields with owner data
            if (pinField && pin) {
                pinField.value = pin;
                pinField.classList.add('is-valid');
                pinField.classList.remove('is-invalid');
            }
            
            if (tdnField && td) {
                tdnField.value = td;
                tdnField.classList.add('is-valid');
                tdnField.classList.remove('is-invalid');
            }
            
            if (lotField && lot) {
                lotField.value = lot;
                lotField.classList.add('is-valid');
                lotField.classList.remove('is-invalid');
            }
            
            if (titleField && title) {
                titleField.value = title;
                titleField.classList.add('is-valid');
                titleField.classList.remove('is-invalid');
            }
            
            // Trigger validation functions to show additional info
            if (pin && pinField) {
                validatePIN(pinField);
            }
            
            if (td && tdnField) {
                validateTDN(tdnField);
            }
            
            if (title && titleField) {
                formatTitleNumber(titleField);
            }
            
            // Hide the results dropdown
            ownerResults.style.display = 'none';
            
            // Add visual feedback to the search field
            ownerSearch.classList.add('is-valid');
            ownerSearch.classList.remove('is-invalid');
            
            // Show clear button
            const clearOwnerBtn = document.getElementById('clear-owner');
            if (clearOwnerBtn) {
                clearOwnerBtn.style.display = 'block';
            }
            
            // Show success notification with owner details
            showNotification(`Owner selected: ${ownerName}`, 'success');
            
            // Focus on the next field for better UX
            setTimeout(() => {
                const kindOfPropertyField = document.querySelector('select[name="kind_of_property"]');
                if (kindOfPropertyField) {
                    kindOfPropertyField.focus();
                }
            }, 500);
        }
    });

    // Hide results when clicking outside
    document.addEventListener('click', function(e) {
        if (!ownerSearch.contains(e.target) && !ownerResults.contains(e.target)) {
            ownerResults.style.display = 'none';
        }
    });
    
    // Clear owner selection
    const clearOwnerBtn = document.getElementById('clear-owner');
    if (clearOwnerBtn) {
        clearOwnerBtn.addEventListener('click', function() {
            // Clear the search field
            ownerSearch.value = '';
            selectedOwner.value = '';
            
            // Clear related fields
            const pinField = document.querySelector('input[name="pin"]');
            const tdnField = document.querySelector('input[name="tdn"]');
            const lotField = document.querySelector('input[name="lot_no"]');
            const titleField = document.querySelector('input[name="title_no"]');
            
            if (pinField) {
                pinField.value = '';
                pinField.classList.remove('is-valid', 'is-invalid');
            }
            if (tdnField) {
                tdnField.value = '';
                tdnField.classList.remove('is-valid', 'is-invalid');
            }
            if (lotField) {
                lotField.value = '';
                lotField.classList.remove('is-valid', 'is-invalid');
            }
            if (titleField) {
                titleField.value = '';
                titleField.classList.remove('is-valid', 'is-invalid');
            }
            
            // Hide results and clear button
            ownerResults.style.display = 'none';
            clearOwnerBtn.style.display = 'none';
            
            // Reset search field styling
            ownerSearch.classList.remove('is-valid', 'is-invalid');
            
            // Focus back on search field
            ownerSearch.focus();
            
            showNotification('Owner selection cleared', 'info');
        });
    }
    
    // Function to display owner search results
    function displayOwnerResults(ownersToDisplay) {
      const ownerResults = document.getElementById('owner-results');
      if (!ownerResults) {
        console.error('Owner results element not found!');
        return;
      }
      
      console.log('Displaying results for:', ownersToDisplay.length, 'owners');
      console.log('Owner results element:', ownerResults);
      
      // Always show the results container
      ownerResults.style.display = 'block';
      
      if (ownersToDisplay.length === 0) {
        ownerResults.innerHTML = '<div class="p-3 text-center text-muted"><i class="fas fa-search"></i> No owners found matching your search</div>';
        return;
      }
      
      let html = '';
      
      // Add results count header if there are many results
      if (ownersToDisplay.length > 5) {
        html += `<div class="p-2 text-center text-muted small border-bottom" style="background-color: #f8f9fa;">
          <i class="fas fa-info-circle"></i> Found ${ownersToDisplay.length} owner(s)
        </div>`;
      }
      
      ownersToDisplay.forEach((owner, index) => {
        html += `
          <div class="owner-item" 
               data-id="${owner.id}"
               data-pin="${owner.pin || ''}"
               data-td="${owner.td || ''}"
               data-lot="${owner.lot || ''}"
               data-title="${owner.title || ''}">
            <strong>${owner.name || 'Unknown Name'}</strong>
            <div class="small">
              <span>PIN:</span> ${owner.pin || 'N/A'} | 
              <span>TDN:</span> ${owner.td || 'N/A'} | 
              <span>Lot:</span> ${owner.lot || 'N/A'} | 
              <span>Title:</span> ${owner.title || 'N/A'}
            </div>
          </div>
        `;
      });
      
      ownerResults.innerHTML = html;
      
      console.log('Results container displayed with', ownersToDisplay.length, 'items');
      console.log('Results HTML:', html.substring(0, 200) + '...');
    }
    
}); // End of DOMContentLoaded function

// ===========================
// Field Validation Functions
// ===========================

// Validate TDN - format YYYY-XXX-ZZZZZ (12 numbers with 2 hyphens = 14 characters total)
function validateTDN(input) {
    let value = input.value;
    const cursorPosition = input.selectionStart;
    
    // Store the original value before formatting
    const originalValue = value;
    
    // Remove all non-alphanumeric characters except hyphens
    value = value.replace(/[^0-9-]/g, '');
    
    // If user is deleting or editing, don't auto-format immediately
    if (value.length < originalValue.length) {
        // User is deleting, allow it
        input.value = value;
        return;
    }
    
    // Ensure only 2 hyphens maximum
    const hyphenCount = (value.match(/-/g) || []).length;
    if (hyphenCount > 2) {
        value = value.replace(/-/g, '').replace(/(\d{4})(\d{3})(\d{5})/, '$1-$2-$3');
    }
    
    // Auto-format as user types: YYYY-XXX-ZZZZZ
    if (value.length >= 4 && !value.includes('-')) {
        value = value.replace(/(\d{4})(\d{3})(\d{0,5})/, '$1-$2-$3');
    } else if (value.length >= 8 && value.split('-').length === 2) {
        const parts = value.split('-');
        if (parts[0].length === 4 && parts[1].length >= 3) {
            value = parts[0] + '-' + parts[1].substring(0, 3) + '-' + parts[1].substring(3);
        }
    }
    
    // Limit to 14 characters (12 numbers + 2 hyphens)
    if (value.length > 14) {
        value = value.substring(0, 14);
    }
    
    // Only update if the value actually changed
    if (input.value !== value) {
        input.value = value;
        
        // Try to maintain cursor position after formatting
        setTimeout(() => {
            let newPosition = cursorPosition;
            
            // Adjust cursor position based on formatting changes
            if (value.length > originalValue.length) {
                // Added characters, move cursor forward
                newPosition = Math.min(cursorPosition + (value.length - originalValue.length), value.length);
            } else if (value.length < originalValue.length) {
                // Removed characters, move cursor backward
                newPosition = Math.max(cursorPosition - (originalValue.length - value.length), 0);
            }
            
            input.setSelectionRange(newPosition, newPosition);
        }, 0);
    }
    
    // Validation styling
    const tdnPattern = /^\d{4}-\d{3}-\d{5}$/;
    if (input.value && tdnPattern.test(input.value)) {
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
    } else if (input.value) {
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
    } else {
        input.classList.remove('is-invalid', 'is-valid');
    }
}

// Validate PIN - format ###-##-###-##-### with location display
function validatePIN(input) {
    let value = input.value;
    const cursorPosition = input.selectionStart;
    
    // Store the original value before formatting
    const originalValue = value;
    
    // Remove all non-alphanumeric characters except hyphens
    value = value.replace(/[^0-9-]/g, '');
    
    // If user is deleting or editing, don't auto-format immediately
    if (value.length < originalValue.length) {
        // User is deleting, allow it
        input.value = value;
        return;
    }
    
    // Ensure only 4 hyphens maximum
    const hyphenCount = (value.match(/-/g) || []).length;
    if (hyphenCount > 4) {
        value = value.replace(/-/g, '').replace(/(\d{3})(\d{2})(\d{3})(\d{2})(\d{3})/, '$1-$2-$3-$4-$5');
    }
    
    // Auto-format as user types: ###-##-###-##-###
    if (value.length >= 3 && !value.includes('-')) {
        value = value.replace(/(\d{3})(\d{2})(\d{3})(\d{2})(\d{0,3})/, '$1-$2-$3-$4-$5');
    }
    
    // Limit to 14 characters (###-##-###-##-###)
    if (value.length > 14) {
        value = value.substring(0, 14);
    }
    
    // Only update if the value actually changed
    if (input.value !== value) {
        input.value = value;
        
        // Try to maintain cursor position after formatting
        setTimeout(() => {
            let newPosition = cursorPosition;
            
            // Adjust cursor position based on formatting changes
            if (value.length > originalValue.length) {
                // Added characters, move cursor forward
                newPosition = Math.min(cursorPosition + (value.length - originalValue.length), value.length);
            } else if (value.length < originalValue.length) {
                // Removed characters, move cursor backward
                newPosition = Math.max(cursorPosition - (originalValue.length - value.length), 0);
            }
            
            input.setSelectionRange(newPosition, newPosition);
        }, 0);
    }
    
    // Auto-populate district and barangay based on PIN
    if (value.length >= 6) { // At least ###-## format
        const parts = value.split('-');
        if (parts.length >= 2) {
            const districtCode = parts[1];
            const barangayCode = parts.length >= 3 ? parts[2] : null;
            autoPopulateDistrictAndBarangayFromPIN(districtCode, barangayCode);
        }
    }
    
    // Check for Bago City PIN (144)
    const pinLocation = document.getElementById('pinLocation');
    if (value.startsWith('144')) {
        pinLocation.innerHTML = '<i class="fas fa-map-marker-alt"></i> <strong>Bago City, Negros Occidental</strong>';
        pinLocation.style.display = 'block';
        pinLocation.className = 'mt-1 small text-info';
    } else if (value.length >= 3) {
        // You can add more city codes here
        const cityCodes = {
            '144': 'Bago City, Negros Occidental',
            '145': 'Bacolod City, Negros Occidental',
            '146': 'Silay City, Negros Occidental',
            '147': 'Talisay City, Negros Occidental',
            '148': 'Victorias City, Negros Occidental',
            '149': 'San Carlos City, Negros Occidental',
            '150': 'Escalante City, Negros Occidental',
            '151': 'Sagay City, Negros Occidental',
            '152': 'Cadiz City, Negros Occidental',
            '153': 'Kabankalan City, Negros Occidental',
            '154': 'Sipalay City, Negros Occidental',
            '155': 'Himamaylan City, Negros Occidental',
            '156': 'La Carlota City, Negros Occidental'
        };
        
        const cityCode = value.substring(0, 3);
        if (cityCodes[cityCode]) {
            pinLocation.innerHTML = '<i class="fas fa-map-marker-alt"></i> <strong>' + cityCodes[cityCode] + '</strong>';
            pinLocation.style.display = 'block';
            pinLocation.className = 'mt-1 small text-info other-city';
        } else {
            pinLocation.innerHTML = '<i class="fas fa-exclamation-triangle"></i> <strong>Unknown City Code</strong>';
            pinLocation.style.display = 'block';
            pinLocation.className = 'mt-1 small text-info unknown';
        }
    } else {
        pinLocation.style.display = 'none';
    }
    
    // Validation styling
    const pinPattern = /^[0-9]{3}-[0-9]{2}-[0-9]{3}-[0-9]{2}-[0-9]{3}$/;
    if (input.value && pinPattern.test(input.value)) {
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
    } else if (input.value) {
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
    } else {
        input.classList.remove('is-invalid', 'is-valid');
    }
}

// Function to auto-populate district and barangay based on PIN
function autoPopulateDistrictAndBarangayFromPIN(districtCode, barangayCode = null) {
    // District mapping based on PIN second part
    const districtMapping = {
        '01': '01', // District 1
        '02': '02'  // District 2
    };
    
    // Barangay mapping based on district
    const barangayMapping = {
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
    
    const district = districtMapping[districtCode];
    if (district) {
        // Set district dropdown
        const districtSelect = document.getElementById('district');
        if (districtSelect) {
            districtSelect.value = district;
            districtSelect.classList.remove('is-invalid');
            districtSelect.classList.add('is-valid');
        }
        
        // Set barangay dropdown
        const barangaySelect = document.getElementById('barangay');
        if (barangaySelect) {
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
                
                // Auto-select barangay if code is provided and matches
                if (barangayCode) {
                    // Pad barangay code to 4 digits if needed
                    const paddedBarangayCode = barangayCode.padStart(4, '0');
                    const matchingOption = Array.from(barangaySelect.options).find(opt => opt.value === paddedBarangayCode);
                    if (matchingOption) {
                        barangaySelect.value = paddedBarangayCode;
                        barangaySelect.classList.remove('is-invalid');
                        barangaySelect.classList.add('is-valid');
                    }
                }
            }
        }
        
        // Show notification
        const districtName = district === '01' ? 'District 1' : 'District 2';
        const barangayName = barangayCode ? ` and Barangay ${barangayCode}` : '';
        showNotification(`Auto-populated ${districtName}${barangayName} based on PIN`, 'info');
    }
}

// Validate Title Number
function validateTitleNumber(input) {
    let value = input.value.toUpperCase();
    
    // Only allow T followed by numbers
    value = value.replace(/[^T0-9]/g, '');
    
    // Ensure it starts with T
    if (value && !value.startsWith('T')) {
        value = 'T' + value.replace(/[^0-9]/g, '');
    }
    
    // Limit to 6 characters (T + 5 numbers)
    if (value.length > 6) {
        value = value.substring(0, 6);
    }
    
    input.value = value;
    
    // Validation styling
    if (input.value && input.checkValidity()) {
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
    } else if (input.value) {
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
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
    
    // Validation styling
    if (input.value && input.checkValidity()) {
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
    } else if (input.value) {
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
    } else {
        input.classList.remove('is-invalid', 'is-valid');
    }
}

// Filter barangays based on district selection
document.getElementById('district').addEventListener('change', function() {
    const district = this.value;
    const barangaySelect = document.getElementById('barangay');
    const currentBarangay = barangaySelect.value;
    
    // Reset barangay selection to placeholder
    barangaySelect.value = '';
    
    // Show/hide barangays based on district
    for (let i = 0; i < barangaySelect.options.length; i++) {
        const option = barangaySelect.options[i];
        if (option.value === '') continue; // Skip the placeholder
        
        const optionDistrict = option.getAttribute('data-district');
        if (district === '' || optionDistrict === district) {
            option.style.display = '';
        } else {
            option.style.display = 'none';
        }
    }
    
    // Update validation styling
    if (district) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
    }
});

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

 // ===========================
 // Map Initialization
 // ===========================
 
 // Bago City bounds
 const bagoBounds = L.latLngBounds(
     [10.45, 122.80], // Southwest
     [10.56, 122.97]  // Northeast
 );
 
 // Barangay boundaries (simplified polygons for each barangay)
 const barangayBoundaries = {
     "ABUANAN": [[10.4525, 122.9525], [10.4525, 122.9625], [10.4625, 122.9625], [10.4625, 122.9525]],
     "ALIANZA": [[10.4964, 122.8423], [10.4964, 122.8523], [10.5064, 122.8523], [10.5064, 122.8423]],
     "ATIPULUAN": [[10.5156, 122.9637], [10.5156, 122.9737], [10.5256, 122.9737], [10.5256, 122.9637]],
     "BACONG-MONTILLA": [[10.4707, 122.8672], [10.4707, 122.8772], [10.4807, 122.8772], [10.4807, 122.8672]],
     "BAGROY": [[10.5087, 122.8944], [10.5087, 122.9044], [10.5187, 122.9044], [10.5187, 122.8944]],
     "BALINGASAG": [[10.4695, 122.9313], [10.4695, 122.9413], [10.4795, 122.9413], [10.4795, 122.9313]],
     "BINUBUHAN": [[10.4897, 122.8771], [10.4897, 122.8871], [10.4997, 122.8871], [10.4997, 122.8771]],
     "BUSAY": [[10.4682, 122.9150], [10.4682, 122.9250], [10.4782, 122.9250], [10.4782, 122.9150]],
     "CALUMANGAN": [[10.5360, 122.8641], [10.5360, 122.8741], [10.5460, 122.8741], [10.5460, 122.8641]],
     "CARIDAD": [[10.5567, 122.8722], [10.5567, 122.8822], [10.5667, 122.8822], [10.5667, 122.8722]],
     "DON JORGE L. ARANETA": [[10.5200, 122.8900], [10.5200, 122.9000], [10.5300, 122.9000], [10.5300, 122.8900]],
     "DULAO": [[10.4916, 122.8555], [10.4916, 122.8655], [10.5016, 122.8655], [10.5016, 122.8555]],
     "ILIJAN": [[10.5389, 122.9385], [10.5389, 122.9485], [10.5489, 122.9485], [10.5489, 122.9385]],
     "LAG-ASAN": [[10.5031, 122.9024], [10.5031, 122.9124], [10.5131, 122.9124], [10.5131, 122.9024]],
     "MA-AO BO": [[10.5414, 122.8926], [10.5414, 122.9026], [10.5514, 122.9026], [10.5514, 122.8926]],
     "MAILUM": [[10.4587, 122.9061], [10.4587, 122.9161], [10.4687, 122.9161], [10.4687, 122.9061]],
     "MALINGIN": [[10.4723, 122.8832], [10.4723, 122.8932], [10.4823, 122.8932], [10.4823, 122.8832]],
     "NAPOLES": [[10.4604, 122.8967], [10.4604, 122.9067], [10.4704, 122.9067], [10.4704, 122.8967]],
     "PACOL": [[10.5187, 122.9214], [10.5187, 122.9314], [10.5287, 122.9314], [10.5287, 122.9214]],
     "POBLACION": [[10.5379, 122.8353], [10.5379, 122.8453], [10.5479, 122.8453], [10.5479, 122.8353]],
     "SAGASA": [[10.5251, 122.8546], [10.5251, 122.8646], [10.5351, 122.8646], [10.5351, 122.8546]],
     "SAMPNIT": [[10.5251, 122.8546], [10.5251, 122.8646], [10.5351, 122.8646], [10.5351, 122.8546]],
     "TABUNAN": [[10.5115, 122.8659], [10.5115, 122.8759], [10.5215, 122.8759], [10.5215, 122.8659]],
     "TALOC": [[10.5047, 122.8198], [10.5047, 122.8298], [10.5147, 122.8298], [10.5147, 122.8198]]
 };
 
 let map, drawnItems, currentBarangayBoundary;
 
 // Initialize map when DOM is loaded
 document.addEventListener('DOMContentLoaded', function() {
     console.log('DOM loaded, initializing map...');
     
     // Check if Leaflet is loaded
     if (typeof L === 'undefined') {
         console.error('Leaflet library not loaded!');
         return;
     }
     
     // Check if map container exists
     const mapContainer = document.getElementById('draw-map');
     if (!mapContainer) {
         console.error('Map container not found!');
         return;
     }
     
     console.log('Map container found:', mapContainer);
     
     // Initialize the map immediately
     try {
         map = L.map('draw-map').setView([10.5379, 122.8353], 13);
         console.log('Map initialized successfully:', map);
         
         // Add OpenStreetMap tile layer
         const tileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
             attribution: '© OpenStreetMap contributors',
             maxZoom: 19,
             subdomains: 'abc'
         });
         
         // Add fallback tile layer
         const fallbackTileLayer = L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
             attribution: '© CartoDB'
         });
         
         // Try to load the primary tile layer, fallback if it fails
         console.log('Adding OpenStreetMap tiles...');
         tileLayer.addTo(map);
         
         tileLayer.on('tileerror', function() {
             console.log('Primary tile layer failed, switching to fallback');
             map.removeLayer(tileLayer);
             fallbackTileLayer.addTo(map);
         });
         
         tileLayer.on('tileload', function() {
             console.log('OpenStreetMap tiles loaded successfully');
         });
         
         // Initialize drawn items layer
         drawnItems = new L.FeatureGroup();
         map.addLayer(drawnItems);
         
         // Add drawing controls
         const drawControl = new L.Control.Draw({
             draw: {
                 polygon: {
                     allowIntersection: false,
                     drawError: {
                         color: '#e1e100',
                         message: '<strong>Error:</strong> Shape edges cannot cross!'
                     },
                     shapeOptions: {
                         color: '#007bff'
                     }
                 },
                 rectangle: {
                     shapeOptions: {
                         color: '#007bff'
                     }
                 },
                 circle: false,
                 circlemarker: false,
                 marker: false,
                 polyline: false
             },
             edit: {
                 featureGroup: drawnItems,
                 remove: true
             }
         });
         map.addControl(drawControl);
         
         // Hide loading message
         const mapLoading = document.getElementById('map-loading');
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
         
         // Force map to invalidate size after a short delay
         setTimeout(function() {
             if (map) {
                 map.invalidateSize();
                 console.log('Map size invalidated');
             }
         }, 100);
         
     } catch (error) {
         console.error('Error initializing map:', error);
         // Show error message in the map container
         const mapLoading = document.getElementById('map-loading');
         if (mapLoading) {
             mapLoading.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error loading map: ' + error.message;
             mapLoading.style.color = '#dc3545';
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
          
          document.getElementById('calculatedArea').value = areaInSqm;
          document.getElementById('geojson').value = JSON.stringify(layer.toGeoJSON());
          
          // Update latitude and longitude fields with the center of the drawn shape
          const center = layer.getBounds().getCenter();
          document.getElementById('lat').value = center.lat.toFixed(6);
          document.getElementById('lng').value = center.lng.toFixed(6);
         
         // Show area comparison
         const inputArea = parseFloat(document.getElementById('inputArea').value) || 0;
         const areaComparison = document.getElementById('areaComparison');
         const areaComparisonText = document.getElementById('areaComparisonText');
         
         if (inputArea > 0) {
             const difference = Math.abs(areaInSqm - inputArea);
             const percentage = ((difference / inputArea) * 100).toFixed(2);
             
             if (difference <= 10) {
                 areaComparisonText.innerHTML = `<span class="text-success">✓ Areas match well (${percentage}% difference)</span>`;
             } else {
                 areaComparisonText.innerHTML = `<span class="text-warning">⚠ Areas differ by ${percentage}% (${difference} sqm)</span>`;
             }
             
             areaComparison.style.display = 'block';
         }
     }
     
           // Handle drawn items
      map.on('draw:created', function(e) {
          const layer = e.layer;
          const barangaySelect = document.querySelector('select[name="barangay"]');
          
          // Check if barangay is selected
          if (!barangaySelect.value) {
              alert('Please select a barangay first before drawing the property boundary.');
              return;
          }
          
          const selectedBarangay = barangaySelect.options[barangaySelect.selectedIndex].text.trim();
          const inputArea = parseFloat(document.getElementById('inputArea').value) || 0;
          
          // Check if the drawn shape is within the selected barangay
          let isWithinBarangay = false;
          if (layer instanceof L.Polygon) {
              isWithinBarangay = isPolygonInBarangay(layer, selectedBarangay);
          } else if (layer instanceof L.Rectangle) {
              isWithinBarangay = isRectangleInBarangay(layer, selectedBarangay);
          }
          
          // If not within barangay, automatically adjust the shape based on input area
          if (!isWithinBarangay) {
              if (inputArea > 0) {
                  const adjustedLayer = adjustShapeToBarangayAndArea(layer, selectedBarangay, inputArea);
                  if (adjustedLayer) {
                      // Clear previous drawings
                      drawnItems.clearLayers();
                      
                      // Add the adjusted layer
                      drawnItems.addLayer(adjustedLayer);
                      
                      // Update area and geojson
                      updateAreaAndGeojson(adjustedLayer);
                      
                      // Show success message with adjustment notification
                      showNotification(`Property boundary automatically adjusted to fit within ${selectedBarangay} and match your input area of ${inputArea} sqm!`, 'success');
                      return;
                  } else {
                      alert(`Unable to adjust the drawn shape to fit within ${selectedBarangay} boundaries. Please try drawing a smaller shape or enter a smaller area.`);
                      return;
                  }
              } else {
                  alert(`The drawn shape must be within ${selectedBarangay} boundaries. Please enter an area value first, then draw your property boundary.`);
                  return;
              }
          }
          
          // Clear previous drawings
          drawnItems.clearLayers();
          
          // Add the new layer
          drawnItems.addLayer(layer);
          
          // Update area and geojson
          updateAreaAndGeojson(layer);
          
          // Show success message
          showNotification(`Property boundary drawn successfully within ${selectedBarangay}!`, 'success');
      });
     
     // Handle edited items
     map.on('draw:edited', function(e) {
         const layers = e.layers;
         layers.eachLayer(function(layer) {
             updateAreaAndGeojson(layer);
         });
         showNotification('Property boundary updated!', 'info');
     });
     
     // Handle deleted items
     map.on('draw:deleted', function(e) {
         document.getElementById('calculatedArea').value = '';
         document.getElementById('geojson').value = '';
         document.getElementById('areaComparison').style.display = 'none';
         showNotification('Property boundary removed!', 'warning');
     });
     
     console.log('Map initialization complete');
 });
 
   // Function to generate polygon from coordinates and area
  function generatePolygonFromCoordinates() {
      const lat = parseFloat(document.getElementById('lat').value);
      const lng = parseFloat(document.getElementById('lng').value);
      const area = parseFloat(document.getElementById('inputArea').value);
      
      if (!lat || !lng || !area) {
          alert('Please enter latitude, longitude, and area values first.');
          return;
      }
      
      // Update the area field with the calculated area
      document.getElementById('inputArea').value = area;
     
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
     drawnItems.addLayer(polygon);
     
     // Update area and geojson
     updateAreaAndGeojson(polygon);
     
     // Fit map to the polygon
     map.fitBounds(polygon.getBounds());
     
     showNotification('Square polygon generated from coordinates!', 'success');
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
         // Trigger the DOMContentLoaded event handler again
         const event = new Event('DOMContentLoaded');
         document.dispatchEvent(event);
     }, 500);
 }
 
 // Function to validate area match
 function validateAreaMatch() {
     const inputArea = parseFloat(document.getElementById('inputArea').value) || 0;
     const calculatedArea = parseFloat(document.getElementById('calculatedArea').value) || 0;
     
     if (calculatedArea === 0) {
         alert('Please draw a property boundary on the map first.');
         return false;
     }
     
     const difference = Math.abs(calculatedArea - inputArea);
     const percentage = ((difference / inputArea) * 100).toFixed(2);
     
     if (difference > 10) {
         if (!confirm(`The drawn area (${calculatedArea} sqm) differs from the input area (${inputArea} sqm) by ${percentage}%. Do you want to continue anyway?`)) {
             return false;
         }
     }
     
     return true;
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
 
   // Handle barangay selection
  document.querySelector('select[name="barangay"]').addEventListener('change', function() {
      const brgyOption = this.options[this.selectedIndex];
      
      if (brgyOption.value) {
          const brgyName = brgyOption.text.trim();
          
          // Remove previous barangay boundary
          if (currentBarangayBoundary) {
              map.removeLayer(currentBarangayBoundary);
          }
          
          // Add new barangay boundary
          if (barangayBoundaries[brgyName]) {
              currentBarangayBoundary = L.polygon(barangayBoundaries[brgyName], {
                  color: '#28a745',
                  weight: 2,
                  fillColor: '#28a745',
                  fillOpacity: 0.1
              }).addTo(map);
              
              // Fit map to barangay boundary
              map.fitBounds(currentBarangayBoundary.getBounds());
              
              // Auto-populate coordinates with barangay center
              const center = currentBarangayBoundary.getBounds().getCenter();
              document.getElementById('lat').value = center.lat.toFixed(6);
              document.getElementById('lng').value = center.lng.toFixed(6);
          }
          
          // Clear any existing drawings
          drawnItems.clearLayers();
          document.getElementById('calculatedArea').value = '';
          document.getElementById('geojson').value = '';
          document.getElementById('areaComparison').style.display = 'none';
          
          showNotification(`Selected: ${brgyName}, Bago City, Negros Occidental`, 'info');
      }
  });
</script>

<?php include 'includes/footer.php'; ?>