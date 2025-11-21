<?php
session_start();
require 'db_connect.php';

// Allow superadmin, admin, and operator to access (operators have full functionality except assessment level modifications)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

$owners = $pdo->query("SELECT owner_id, Fname, Mname, Lname, PIN, TDN, Lot_No, Title_No FROM owner WHERE Fname IS NOT NULL AND Lname IS NOT NULL ORDER BY Lname ASC")->fetchAll();

// Extract district and barangay from PIN for each owner
foreach ($owners as &$owner) {
    $pin = $owner['PIN'];
    if (strlen($pin) >= 11) {
        // Extract district (positions 3-4) and barangay (positions 5-7) from PIN
        $owner['district_code'] = substr($pin, 3, 2);
        $owner['barangay_code'] = substr($pin, 5, 3);
        
        // Map district codes to names
        $owner['district_name'] = $owner['district_code'] === '01' ? 'District 1' : 'District 2';
        
        // Map barangay codes to names
        $barangayNames = [
            '001' => 'POBLACION', '002' => 'ABUANAN', '003' => 'ALIANZA', '004' => 'ATIPULUAN',
            '005' => 'BACONG-MONTILLA', '006' => 'BAGROY', '007' => 'BALINGASAG', '008' => 'BINUBUHAN',
            '009' => 'BUSAY', '010' => 'CALUMANGAN', '011' => 'CARIDAD', '012' => 'DULAO',
            '013' => 'ILIJAN', '014' => 'LAG-ASAN', '015' => 'MA-AO BO', '016' => 'DON JORGE L. ARANETA',
            '017' => 'MAILUM', '018' => 'MALINGIN', '019' => 'NAPOLES', '020' => 'PACOL',
            '021' => 'SAGASA', '022' => 'SAMPNIT', '023' => 'TABUNAN', '024' => 'TALOC'
        ];
        $owner['barangay_name'] = $barangayNames[$owner['barangay_code']] ?? 'Unknown';
    } else {
        $owner['district_code'] = '';
        $owner['barangay_code'] = '';
        $owner['district_name'] = '';
        $owner['barangay_name'] = '';
    }
}


// Fetch classifications for dropdown
try {
    $classifications_stmt = $pdo->prepare("SELECT class_name, class_type FROM classification ORDER BY class_type, class_name");
    $classifications_stmt->execute();
    $classifications = $classifications_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Also fetch property types from assessment_levels table
    $assessment_types_stmt = $pdo->prepare("SELECT DISTINCT property_type, kind FROM assessment_levels ORDER BY kind, property_type");
    $assessment_types_stmt->execute();
    $assessment_types = $assessment_types_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $land_classifications = [];
    $building_classifications = [];
    $machinery_classifications = [];
    
    // Add classifications from classification table
    foreach ($classifications as $classification) {
        if (strtolower($classification['class_type']) == 'land') {
            $land_classifications[] = $classification['class_name'];
        } elseif (strtolower($classification['class_type']) == 'building') {
            $building_classifications[] = $classification['class_name'];
        } elseif (strtolower($classification['class_type']) == 'machinery') {
            $machinery_classifications[] = $classification['class_name'];
        }
    }
    
    // Add property types from assessment_levels table
    foreach ($assessment_types as $type) {
        $property_type = $type['property_type'];
        $kind = strtolower($type['kind']);
        
        // Only add if not already in the list
        if ($kind == 'land' && !in_array($property_type, $land_classifications)) {
            $land_classifications[] = $property_type;
        } elseif ($kind == 'building' && !in_array($property_type, $building_classifications)) {
            $building_classifications[] = $property_type;
        } elseif ($kind == 'machinery' && !in_array($property_type, $machinery_classifications)) {
            $machinery_classifications[] = $property_type;
        }
    }
    
    // Sort the arrays
    sort($land_classifications);
    sort($building_classifications);
    sort($machinery_classifications);
    
    // Debug: Add some default classifications if arrays are empty
    if (empty($land_classifications)) {
        $land_classifications = ['Residential', 'Commercial', 'Industrial', 'Agricultural'];
    }
    if (empty($building_classifications)) {
        $building_classifications = ['Residential Building', 'Commercial Building', 'Industrial Building'];
    }
    if (empty($machinery_classifications)) {
        $machinery_classifications = ['Agricultural Machinery', 'Industrial Machinery', 'Construction Equipment'];
    }
    
} catch (PDOException $e) {
    $land_classifications = ['Residential', 'Agricultural', 'Commercial', 'Industrial'];
    $building_classifications = ['Residential Building', 'Commercial Building', 'Industrial Building'];
    $machinery_classifications = ['Agricultural Machinery', 'Industrial Machinery', 'Construction Equipment'];
}

// Format PIN and TDN for display (Updated for new 3-digit barangay format)
function formatPIN($pin) {
    // If PIN is already formatted with dashes, return as is
    if (strpos($pin, '-') !== false) {
        return $pin;
    }
    
    // If PIN is raw (no dashes) and long enough, format it
    if (strlen($pin) >= 11) {
        // Format: 144-DD-BBB-SS-PPP (3-digit barangay)
        return substr($pin, 0, 3) . '-' . substr($pin, 3, 2) . '-' . substr($pin, 5, 3) . '-' . substr($pin, 8, 2) . '-' . substr($pin, 10);
    }
    
    return $pin;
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
    } elseif (!preg_match('/^144-\d{2}-\d{3}-\d{2}-\d{3,4}$/', $pin)) {
        $errors[] = "PIN must be in format 144-DD-BBB-SS-PPP (DD=district, BBB=barangay, SS=section, PPP=parcel)";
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

            // Insert into gis_map table if geojson exists
            if (!empty($geojson)) {
                $gis_stmt = $pdo->prepare("INSERT INTO gis_map (pin, geojson, area) VALUES (?, ?, ?)");
                $gis_stmt->execute([$pin, $geojson, $area]);
            }

            // Commit transaction
            $pdo->commit();

            // Success message
            $_SESSION['success'] = "Property added successfully! Property ID: " . $property_id . ". You can now view it on the map.";
            
            // Redirect to property management page
            header("Location: property_management.php");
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
          
          <form method="POST" onsubmit="return validateAreaMatch();" class="needs-validation" novalidate>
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
                    <label for="classification" class="form-label required">Classification</label>
                    <div class="input-group">
                      <i class="fas fa-tags input-icon"></i>
                      <select name="classification" id="classification" class="form-control" required>
                        <option value="">-- Select Classification --</option>
                        <optgroup label="Land Classifications" id="land-classes" style="display: none;">
                          <?php foreach ($land_classifications as $classification): ?>
                            <option value="<?php echo htmlspecialchars($classification); ?>"><?php echo htmlspecialchars($classification); ?></option>
                          <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Building Classifications" id="building-classes" style="display: none;">
                          <?php foreach ($building_classifications as $classification): ?>
                            <option value="<?php echo htmlspecialchars($classification); ?>"><?php echo htmlspecialchars($classification); ?></option>
                          <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Machinery Classifications" id="machinery-classes" style="display: none;">
                          <?php foreach ($machinery_classifications as $classification): ?>
                            <option value="<?php echo htmlspecialchars($classification); ?>"><?php echo htmlspecialchars($classification); ?></option>
                          <?php endforeach; ?>
                        </optgroup>
                      </select>
                    </div>
                    <div class="invalid-feedback">Please select a classification</div>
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
                             pattern="^144-\d{2}-\d{3}-\d{2}-\d{3,4}$"
                             title="PIN must be in format 144-DD-BBB-SS-PPP (DD=district, BBB=barangay, SS=section, PPP=parcel)" 
                             oninput="formatPIN(this)" onkeyup="formatPIN(this)"
                             placeholder="144-01-001-01-001"
                             maxlength="20">
                    </div>
                    <div class="invalid-feedback">Please enter PIN in format 144-DD-BBB-SS-PPP</div>
                    <div class="form-text">Format: 144-district-barangay-section-parcel (dashes added automatically)</div>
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
                          ['code' => '006', 'name' => 'BAGROY', 'district' => '01'],
                          ['code' => '007', 'name' => 'BALINGASAG', 'district' => '01'],
                          ['code' => '009', 'name' => 'BUSAY', 'district' => '01'],
                          ['code' => '010', 'name' => 'CALUMANGAN', 'district' => '01'],
                          ['code' => '011', 'name' => 'CARIDAD', 'district' => '01'],
                          ['code' => '012', 'name' => 'DULAO', 'district' => '01'],
                          ['code' => '014', 'name' => 'LAG-ASAN', 'district' => '01'],
                          ['code' => '018', 'name' => 'MALINGIN', 'district' => '01'],
                          ['code' => '019', 'name' => 'NAPOLES', 'district' => '01'],
                          ['code' => '020', 'name' => 'PACOL', 'district' => '01'],
                          ['code' => '001', 'name' => 'POBLACION', 'district' => '01'],
                          ['code' => '021', 'name' => 'SAGASA', 'district' => '01'],
                          ['code' => '022', 'name' => 'SAMPNIT', 'district' => '01'],
                          ['code' => '023', 'name' => 'TABUNAN', 'district' => '01'],
                          ['code' => '024', 'name' => 'TALOC', 'district' => '01']
                        ];
                        
                        // District 2 barangays
                        $district2Barangays = [
                          ['code' => '002', 'name' => 'ABUANAN', 'district' => '02'],
                          ['code' => '003', 'name' => 'ALIANZA', 'district' => '02'],
                          ['code' => '004', 'name' => 'ATIPULUAN', 'district' => '02'],
                          ['code' => '005', 'name' => 'BACONG-MONTILLA', 'district' => '02'],
                          ['code' => '008', 'name' => 'BINUBUHAN', 'district' => '02'],
                          ['code' => '016', 'name' => 'DON JORGE L. ARANETA', 'district' => '02'],
                          ['code' => '013', 'name' => 'ILIJAN', 'district' => '02'],
                          ['code' => '015', 'name' => 'MA-AO BO', 'district' => '02'],
                          ['code' => '017', 'name' => 'MAILUM', 'district' => '02']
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
    border-color: #e9ecef;
    background: #f8f9fa;
    box-shadow: none;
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

.p-2 {
    padding: 0.5rem;
}

.full-width {
    flex: 1 1 100%;
}

.input-group {
    position: relative;
    display: flex;
    align-items: center;
}

.input-icon {
    position: absolute;
    left: 12px;
    color: #6c757d;
    z-index: 2;
}

.input-group .form-control {
    padding-left: 40px;
}

.input-group-append {
    display: flex;
}

.input-group-append .btn {
    border-top-left-radius: 0;
    border-bottom-left-radius: 0;
    margin: 0;
}

#owner-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #dee2e6;
    border-top: none;
    border-radius: 0 0 6px 6px;
    max-height: 200px;
    overflow-y: auto;
    z-index: 1000;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.owner-result-item {
    padding: 10px 15px;
    cursor: pointer;
    border-bottom: 1px solid #f8f9fa;
    transition: background 0.2s ease;
}

.owner-result-item:hover {
    background: #f8f9fa;
}

.owner-result-item.selected {
    background: #007bff;
    color: white;
}

.owner-result-item .owner-name {
    font-weight: 600;
    margin-bottom: 5px;
}

.owner-result-item .owner-details {
    font-size: 12px;
    color: inherit;
    opacity: 0.8;
}

.owner-result-item .owner-details span {
    margin-right: 15px;
}

.owner-result-item .owner-details i {
    margin-right: 5px;
    width: 12px;
}

.border-bottom {
    border-bottom: 1px solid #dee2e6;
}

.land-sketch {
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 20px;
    margin: 20px 0;
    background: #f8f9fa;
}

.land-appraisal-table {
    width: 100%;
    border-collapse: collapse;
    margin: 20px 0;
}

.land-appraisal-table th,
.land-appraisal-table td {
    padding: 12px 15px;
    text-align: left;
    border-bottom: 1px solid #dee2e6;
    vertical-align: middle;
}

.land-appraisal-table th {
    background: #f8f9fa;
    color: #333;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-size: 12px;
}

.land-appraisal-table tr:hover {
    background: #f8f9fa;
    transition: background 0.2s ease;
}

#map {
    height: 400px;
    width: 100%;
    border-radius: 6px;
    border: 1px solid #dee2e6;
    margin: 20px 0;
}

.map-controls {
    margin: 20px 0;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 6px;
    border: 1px solid #dee2e6;
}

.map-controls .btn {
    margin: 5px;
}

.area-comparison {
    background: #fff3cd;
    border: 1px solid #ffc107;
    border-radius: 6px;
    padding: 15px;
    margin: 20px 0;
    color: #856404;
}

.area-comparison.warning {
    background: #f8d7da;
    border-color: #dc3545;
    color: #721c24;
}

.area-comparison.success {
    background: #d4edda;
    border-color: #28a745;
    color: #155724;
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

.property-marker {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #007bff;
    color: white;
    border-radius: 50%;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 600;
}

.card {
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    overflow: hidden;
    margin-bottom: 20px;
}

.text-muted {
    color: #6c757d;
}

.form-control.is-valid {
    border-color: #28a745;
    background: #f8fff9;
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

.form-control.is-loading {
    background: #f8f9fa;
    border-color: #ffc107;
    color: #6c757d;
    font-style: italic;
}

.alert-dismissible .close {
    position: absolute;
    top: 0;
    right: 0;
    padding: 15px 20px;
    color: inherit;
    background: none;
    border: 0;
    font-size: 20px;
    font-weight: 700;
    line-height: 1;
    cursor: pointer;
}

.alert-dismissible .close:hover {
    color: #000;
    opacity: 0.75;
}

.position-fixed {
    position: fixed;
}

.ml-2 {
    margin-left: 0.5rem;
}

.mb-3 {
    margin-bottom: 1rem;
}

.mt-1 {
    margin-top: 0.25rem;
}

.small {
    font-size: 0.875em;
}

#map-loading {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 400px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    margin: 20px 0;
    font-size: 16px;
    color: #6c757d;
}

#map-loading i {
    margin-right: 10px;
    font-size: 20px;
}

.leaflet-container {
    border-radius: 6px;
}

.leaflet-control-container .leaflet-control {
    border-radius: 4px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.leaflet-draw-toolbar .leaflet-draw-toolbar-nobg .leaflet-draw-edit-remove {
    border-radius: 4px;
}

.leaflet-draw-toolbar .leaflet-draw-toolbar-nobg .leaflet-draw-edit-remove:hover {
    background: #007bff;
    color: white;
}

.needs-validation .form-control:invalid {
    border-color: #dc3545;
}

.needs-validation .form-control:valid {
    border-color: #28a745;
}

.needs-validation .form-control:invalid:focus {
    box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
}

.needs-validation .form-control:valid:focus {
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

.form-control.is-valid {
    border-color: #28a745;
    background: #f8fff9;
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

.form-control.is-invalid {
    border-color: #e9ecef;
    background: #f8f9fa;
    box-shadow: none;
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
    border-color: #e9ecef;
    background: #f8f9fa;
    box-shadow: none;
}

.form-control.is-loading {
    background: #f8f9fa;
    border-color: #ffc107;
    color: #6c757d;
    font-style: italic;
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

.p-2 {
    padding: 0.5rem;
}

.border-bottom {
    border-bottom: 1px solid #dee2e6;
}

.text-muted {
    color: #6c757d;
}

.small {
    font-size: 0.875em;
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

.alert-dismissible .close {
    position: absolute;
    top: 0;
    right: 0;
    padding: 15px 20px;
    color: inherit;
    background: none;
    border: 0;
    font-size: 20px;
    font-weight: 700;
    line-height: 1;
    cursor: pointer;
}

.alert-dismissible .close:hover {
    color: #000;
    opacity: 0.75;
}

.position-fixed {
    position: fixed;
}

.ml-2 {
    margin-left: 0.5rem;
}

.mb-3 {
    margin-bottom: 1rem;
}

.mt-1 {
    margin-top: 0.25rem;
}

#map-loading {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 400px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    margin: 20px 0;
    font-size: 16px;
    color: #6c757d;
}

#map-loading i {
    margin-right: 10px;
    font-size: 20px;
}

.leaflet-container {
    border-radius: 6px;
}

.leaflet-control-container .leaflet-control {
    border-radius: 4px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.leaflet-draw-toolbar .leaflet-draw-toolbar-nobg .leaflet-draw-edit-remove {
    border-radius: 4px;
}

.leaflet-draw-toolbar .leaflet-draw-toolbar-nobg .leaflet-draw-edit-remove:hover {
    background: #007bff;
    color: white;
}

.needs-validation .form-control:invalid {
    border-color: #dc3545;
}

.needs-validation .form-control:valid {
    border-color: #28a745;
}

.needs-validation .form-control:invalid:focus {
    box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
}

.needs-validation .form-control:valid:focus {
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

.form-control.is-valid {
    border-color: #28a745;
    background: #f8fff9;
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

.form-control.is-invalid {
    border-color: #e9ecef;
    background: #f8f9fa;
    box-shadow: none;
}

.form-control.is-loading {
    background: #f8f9fa;
    border-color: #ffc107;
    color: #6c757d;
    font-style: italic;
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

.p-2 {
    padding: 0.5rem;
}

.border-bottom {
    border-bottom: 1px solid #dee2e6;
}

.text-muted {
    color: #6c757d;
}

.small {
    font-size: 0.875em;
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

.alert-dismissible .close {
    position: absolute;
    top: 0;
    right: 0;
    padding: 15px 20px;
    color: inherit;
    background: none;
    border: 0;
    font-size: 20px;
    font-weight: 700;
    line-height: 1;
    cursor: pointer;
}

.alert-dismissible .close:hover {
    color: #000;
    opacity: 0.75;
}

.position-fixed {
    position: fixed;
}

.ml-2 {
    margin-left: 0.5rem;
}

.mb-3 {
    margin-bottom: 1rem;
}

.mt-1 {
    margin-top: 0.25rem;
}

#map-loading {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 400px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    margin: 20px 0;
    font-size: 16px;
    color: #6c757d;
}

#map-loading i {
    margin-right: 10px;
    font-size: 20px;
}

.leaflet-container {
    border-radius: 6px;
}

.leaflet-control-container .leaflet-control {
    border-radius: 4px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.leaflet-draw-toolbar .leaflet-draw-toolbar-nobg .leaflet-draw-edit-remove {
    border-radius: 4px;
}

.leaflet-draw-toolbar .leaflet-draw-toolbar-nobg .leaflet-draw-edit-remove:hover {
    background: #007bff;
    color: white;
}

.needs-validation .form-control:invalid {
    border-color: #dc3545;
}

.needs-validation .form-control:valid {
    border-color: #28a745;
}

.needs-validation .form-control:invalid:focus {
    box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
}

.needs-validation .form-control:valid:focus {
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

.form-control.is-valid {
    border-color: #28a745;
    background: #f8fff9;
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

.form-control.is-invalid {
    border-color: #e9ecef;
    background: #f8f9fa;
    box-shadow: none;
}

.form-control.is-loading {
    background: #f8f9fa;
    border-color: #ffc107;
    color: #6c757d;
    font-style: italic;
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

.p-2 {
    padding: 0.5rem;
}

.border-bottom {
    border-bottom: 1px solid #dee2e6;
}

.text-muted {
    color: #6c757d;
}

.small {
    font-size: 0.875em;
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

.alert-dismissible .close {
    position: absolute;
    top: 0;
    right: 0;
    padding: 15px 20px;
    color: inherit;
    background: none;
    border: 0;
    font-size: 20px;
    font-weight: 700;
    line-height: 1;
    cursor: pointer;
}

.alert-dismissible .close:hover {
    color: #000;
    opacity: 0.75;
}

.position-fixed {
    position: fixed;
}

.ml-2 {
    margin-left: 0.5rem;
}

.mb-3 {
    margin-bottom: 1rem;
}

.mt-1 {
    margin-top: 0.25rem;
}

#map-loading {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 400px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    margin: 20px 0;
    font-size: 16px;
    color: #6c757d;
}

#map-loading i {
    margin-right: 10px;
    font-size: 20px;
}

.leaflet-container {
    border-radius: 6px;
}

.leaflet-control-container .leaflet-control {
    border-radius: 4px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.leaflet-draw-toolbar .leaflet-draw-toolbar-nobg .leaflet-draw-edit-remove {
    border-radius: 4px;
}

.leaflet-draw-toolbar .leaflet-draw-toolbar-nobg .leaflet-draw-edit-remove:hover {
    background: #007bff;
    color: white;
}

.needs-validation .form-control:invalid {
    border-color: #dc3545;
}

.needs-validation .form-control:valid {
    border-color: #28a745;
}

.needs-validation .form-control:invalid:focus {
    box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
}

.needs-validation .form-control:valid:focus {
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

.form-control.is-valid {
    border-color: #28a745;
    background: #f8fff9;
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

.form-control.is-invalid {
    border-color: #e9ecef;
    background: #f8f9fa;
    box-shadow: none;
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
        rawTdn: "<?= htmlspecialchars($owner['TDN']) ?>",
        // Add district and barangay information
        districtCode: "<?= htmlspecialchars($owner['district_code']) ?>",
        districtName: "<?= htmlspecialchars($owner['district_name']) ?>",
        barangayCode: "<?= htmlspecialchars($owner['barangay_code']) ?>",
        barangayName: "<?= htmlspecialchars($owner['barangay_name']) ?>"
      }<?= $index < count($owners) - 1 ? ',' : '' ?>
      <?php endforeach; ?>
    ];


    


    // Add event listeners
    ownerSearch.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();

        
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

        displayOwnerResults(owners.slice(0, 10)); // Show first 10 owners
    });

    // Show owners when field is clicked
    ownerSearch.addEventListener('click', function() {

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
            const districtCode = ownerItem.getAttribute('data-district-code');
            const barangayCode = ownerItem.getAttribute('data-barangay-code');
            const ownerName = ownerItem.querySelector('strong').textContent;
            
            // Set the selected owner ID
            selectedOwner.value = id;
            ownerSearch.value = ownerName;
            
            // Prefill all related fields
            const pinField = document.querySelector('input[name="pin"]');
            const tdnField = document.querySelector('input[name="tdn"]');
            const lotField = document.querySelector('input[name="lot_no"]');
            const titleField = document.querySelector('input[name="title_no"]');
            const districtField = document.querySelector('select[name="district"]');
            const barangayField = document.querySelector('select[name="barangay"]');
            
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
            
            // Populate district and barangay fields
            if (districtField && districtCode) {
                districtField.value = districtCode;
                districtField.classList.add('is-valid');
                districtField.classList.remove('is-invalid');
                districtField.setAttribute('data-selected', 'true');
                
                // Trigger district change event to update barangay options
                const event = new Event('change', { bubbles: true });
                districtField.dispatchEvent(event);
            }
            
            if (barangayField && barangayCode) {
                // Wait a bit for district change to complete, then set barangay
                setTimeout(() => {
                    barangayField.value = barangayCode;
                    barangayField.classList.add('is-valid');
                    barangayField.classList.remove('is-invalid');
                    barangayField.setAttribute('data-selected', 'true');
                }, 100);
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
            const districtField = document.querySelector('select[name="district"]');
            const barangayField = document.querySelector('select[name="barangay"]');
            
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
            
            if (districtField) {
                districtField.value = '';
                districtField.classList.remove('is-valid', 'is-invalid');
                districtField.setAttribute('data-selected', 'false');
            }
            if (barangayField) {
                barangayField.value = '';
                barangayField.classList.remove('is-valid', 'is-invalid');
                barangayField.setAttribute('data-selected', 'false');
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
               data-title="${owner.title || ''}"
               data-district-code="${owner.districtCode || ''}"
               data-barangay-code="${owner.barangayCode || ''}">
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

// Format PIN as user types: 144-DD-BBB-SS-PPP (matching owner management format)
function formatPIN(input) {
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
        value = value.replace(/-/g, '').replace(/(\d{3})(\d{2})(\d{3})(\d{2})(\d{3,4})/, '$1-$2-$3-$4-$5');
    }
    
    // Auto-format as user types: 144-DD-BBB-SS-PPP (3-digit barangay)
    if (value.length >= 3 && !value.includes('-')) {
        value = value.replace(/(\d{3})(\d{2})(\d{3})(\d{2})(\d{0,4})/, '$1-$2-$3-$4-$5');
    }
    
    // Limit to 20 characters (144-DD-BBB-SS-PPP = 20 chars max)
    if (value.length > 20) {
        value = value.substring(0, 20);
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
            autoPopulateDistrictAndBarangayFromPIN(districtCode);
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
    
    // Validation styling - Updated for 3-digit barangay format
    const pinPattern = /^144-\d{2}-\d{3}-\d{2}-\d{3,4}$/;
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
function autoPopulateDistrictAndBarangayFromPIN(districtCode) {
    // District mapping based on PIN second part
    const districtMapping = {
        '01': '01', // District 1
        '02': '02'  // District 2
    };
    
    // Barangay mapping based on district (3-digit codes matching new PIN format)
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
            }
        }
        
        // Show notification
        const districtName = district === '01' ? 'District 1' : 'District 2';
        showNotification(`Auto-populated ${districtName} based on PIN`, 'info');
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

// Filter classifications based on property kind selection
document.getElementById('kind_of_property').addEventListener('change', function() {
    const kind = this.value.toLowerCase();
    const classificationSelect = document.getElementById('classification');
    const landClasses = document.getElementById('land-classes');
    const buildingClasses = document.getElementById('building-classes');
    const machineryClasses = document.getElementById('machinery-classes');
    
    // Reset classification selection
    classificationSelect.value = '';
    classificationSelect.classList.add('is-invalid');
    classificationSelect.classList.remove('is-valid');
    
    // Hide all classification groups initially
    landClasses.style.display = 'none';
    buildingClasses.style.display = 'none';
    machineryClasses.style.display = 'none';
    
    // Show the appropriate classification group based on selected kind
    if (kind === 'land') {
        landClasses.style.display = '';
    } else if (kind === 'building') {
        buildingClasses.style.display = '';
    } else if (kind === 'machinery') {
        machineryClasses.style.display = '';
    }
    
    // Update validation styling for kind of property
    if (kind) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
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
     
     
     // Check if Leaflet is loaded
     if (typeof L === 'undefined') {
         
         return;
     }
     
     // Check if map container exists
     const mapContainer = document.getElementById('draw-map');
     if (!mapContainer) {
         
         return;
     }
     
     
     
     // Initialize the map immediately
     try {
         map = L.map('draw-map').setView([10.5379, 122.8353], 13);
         
         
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
         
         tileLayer.addTo(map);
         
         tileLayer.on('tileerror', function() {
             
             map.removeLayer(tileLayer);
             fallbackTileLayer.addTo(map);
         });
         
         tileLayer.on('tileload', function() {
   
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
   
         }
         
         // Ensure map container is visible and properly sized
         mapContainer.style.display = 'block';
         mapContainer.style.height = '500px';
         mapContainer.style.width = '100%';
         
         
         // Set map bounds to Bago City
         map.setMaxBounds(bagoBounds);
         map.setMinZoom(10);
         
         // Add a test marker to confirm map is working
         const testMarker = L.marker([10.5379, 122.8353]).addTo(map);
         testMarker.bindPopup('Bago City Center - Map is working!').openPopup();
         
         
         // Force map to invalidate size after a short delay
         setTimeout(function() {
             if (map) {
                 map.invalidateSize();
   
             }
         }, 100);
         
     } catch (error) {
         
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
     
     
     // Check if map exists and destroy it
     if (map) {
         map.remove();
         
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