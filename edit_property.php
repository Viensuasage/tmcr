<?php
session_start();
require 'db_connect.php';
require 'includes/revision_integration.php';

// Allow superadmin, admin, and operator to access (operators have full functionality except assessment level modifications)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

// Validate and get property ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid property ID";
    header("Location: property_management.php");
    exit;
}
$id = (int)$_GET['id'];

// Fetch current property data
$stmt = $pdo->prepare("SELECT * FROM property WHERE Property_ID = ?");
$stmt->execute([$id]);
$property = $stmt->fetch();

// If property not found
if (!$property) {
    $_SESSION['error'] = "Property not found";
    header("Location: property_management.php"); 
    exit;
}

// Fetch current GIS shape
$geojson = $property['Coordinates'] ?: '';
if (empty($geojson)) {
    $gis_stmt = $pdo->prepare("SELECT geojson FROM gis_map WHERE pin = ?");
    $gis_stmt->execute([$property['Property_Identification_No']]);
    $geojson = $gis_stmt->fetchColumn();
}

// Fetch owners for dropdown
$owners = $pdo->query("SELECT Owner_ID, Fname, Mname, Lname, PIN, TDN, Lot_No, Title_No FROM owner ORDER BY Lname ASC")->fetchAll();

// Fetch classifications
$classifications = $pdo->query("SELECT class_id, class_name FROM classification ORDER BY class_name ASC")->fetchAll();

// Barangays list
$barangays = ["Abuanan","Alianza","Atipuluan","Bacong","Bagroy","Balingasag","Binubuhan","Busay","Calumangan","Caridad","Dulao","Ilijan","Lag-asan","Ma-ao","Mailum","Malingin","Napoles","Pacol","Poblacion","Sagasa","Tabunan","Taloc","Talimagmag","Tungas-Tungas"];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $owner_id = $_POST['owner_id'];
    $lot_no = $_POST['lot_no'];
    $survey_no = $_POST['survey_no'];
    $title_no = $_POST['title_no'];
    $barangay = $_POST['barangay'];
    $td_no = $_POST['td_no'];
    $pin = $_POST['pin'];
    $area = $_POST['area'];
    $classification = $_POST['classification'];
    $geojson = $_POST['geojson'];
    $kind_of_property = $_POST['kind_of_property'];
    $tin = $_POST['tin'] ?? null;
    $floor = $_POST['floor'] ?? null;
    $unit_no = $_POST['unit_no'] ?? null;
    $effectivity_date = $_POST['effectivity_date'];
    $declaration_date = $_POST['declaration_date'];

    // Validate Title Number format
    if (!preg_match('/^T-\d{5}$/', $title_no)) {
        $errors[] = "Title Number must be in format T-23467";
    }

    // Store old data for revision tracking
    $oldData = $property;
    
    // Prepare new data for revision tracking
    $newData = [
        'Property_ID' => $id,
        'Owner_ID' => $owner_id,
        'Property_Identification_No' => $pin,
        'TD_No' => $td_no,
        'Area' => $area,
        'Classification' => $classification,
        'Lot_No' => $lot_no,
        'Survey_No' => $survey_no,
        'Title_No' => $title_no,
        'Barangay' => $barangay,
        'Coordinates' => $geojson,
        'Kind_of_Property' => $kind_of_property,
        'TIN' => $tin,
        'floor' => $floor,
        'unit_no' => $unit_no,
        'Effectivity_Date' => $effectivity_date,
        'Declaration_Date' => $declaration_date
    ];

    // Update property
    $update = $pdo->prepare("UPDATE Property SET 
        Owner_ID = ?, 
        Property_Identification_No = ?, 
        TD_No = ?, 
        Area = ?, 
        Classification = ?,
        Lot_No = ?,
        Survey_No = ?,
        Title_No = ?,
        Barangay = ?,
        Coordinates = ?,
        kind_of_property = ?,
        TIN = ?,
        floor = ?,
        unit_no = ?,
        Effectivity_Date = ?,
        Declaration_Date = ?
        WHERE Property_ID = ?");
    
    $update->execute([
        $owner_id, $pin, $td_no, $area, $classification,
        $lot_no, $survey_no, $title_no, $barangay, $geojson, 
        $kind_of_property, $tin, $floor, $unit_no, $effectivity_date, $declaration_date, $id
    ]);

    // Track revision after successful update
    if ($update->rowCount() > 0) {
        // Get the updated property data with owner information
        $updatedProperty = $pdo->prepare("
            SELECT p.*, o.*, CONCAT(o.Fname, ' ', o.Mname, ' ', o.Lname) as full_name
            FROM property p 
            LEFT JOIN owner o ON p.Owner_ID = o.owner_id 
            WHERE p.Property_ID = ?
        ");
        $updatedProperty->execute([$id]);
        $updatedData = $updatedProperty->fetch(PDO::FETCH_ASSOC);
        
        // Track the property change with comprehensive data
        trackPropertyChange('update', $id, $oldData, $updatedData, 'Property updated via edit form');
    }

    // Update GIS data
    $check = $pdo->prepare("SELECT COUNT(*) FROM gis_map WHERE pin = ?");
    $check->execute([$pin]);
    if ($check->fetchColumn() > 0) {
        $gis_update = $pdo->prepare("UPDATE gis_map SET geojson = ?, area = ?, updated_at = NOW() WHERE pin = ?");
        $gis_update->execute([$geojson, $area, $pin]);
    } else {
        $gis_insert = $pdo->prepare("INSERT INTO gis_map (pin, geojson, area) VALUES (?, ?, ?)");
        $gis_insert->execute([$pin, $geojson, $area]);
    }

    $_SESSION['success'] = "Property updated successfully";
    header("Location: property_management.php");
    exit;
}

$page_title = "Edit Property";
include 'includes/header.php';
?>
  <style>
    :root {
      --primary-blue: #1e88e5;
      --light-blue: #90caf9;
      --sky-blue: #87CEEB;
      --light-yellow: #FFFACD;
      --gold: #FFD700;
      --light-gray: #f8f9fa;
    }
    
    body { 
      background: linear-gradient(to bottom, #f0f8ff, #e6f7ff);
      font-family: 'Source Sans Pro', sans-serif;
    }

    /* Non-scrollable Sidebar */
    .main-sidebar {
      overflow: hidden !important;
    }

    .main-sidebar .sidebar {
      overflow: visible !important;
    }
    
    .main-header, .main-sidebar, .main-footer { 
      background-color: var(--sky-blue) !important; 
      border-color: var(--light-blue);
    }
    
    .brand-link { 
      background-color: var(--primary-blue) !important; 
      color: white !important;
      border-bottom: 2px solid var(--gold);
    }
    
    .brand-link .brand-text { 
      font-weight: bold; 
      font-size: 1.2rem; 
      text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
    }
    
    /* Sidebar: follow global uniform style */
    .nav-sidebar .nav-item>.nav-link { }
    .nav-sidebar .nav-item>.nav-link.active { 
      background-color: #007bff !important; 
      color: #ffffff !important; 
      box-shadow: none !important;
    }
    
    .info-box { 
      border-radius: 10px; 
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      border: 1px solid rgba(0,0,0,0.05);
      transition: transform 0.3s, box-shadow 0.3s;
      background: white;
      overflow: hidden;
    }
    
    .info-box:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 16px rgba(0,0,0,0.15);
    }
    
    .info-box-icon {
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2rem;
      color: white;
    }
    
    .card {
      border-radius: 10px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
      border: none;
      overflow: hidden;
    }
    
    .card-header {
      background: linear-gradient(to right, var(--primary-blue), var(--sky-blue));
      color: white;
      font-weight: bold;
      border-radius: 10px 10px 0 0 !important;
    }
    
    .dashboard-title {
      color: var(--primary-blue);
      text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
      border-bottom: 2px solid var(--light-yellow);
      padding-bottom: 10px;
      margin-bottom: 20px;
    }
    
    .stat-number {
      font-size: 2.5rem;
      font-weight: bold;
      color: var(--primary-blue);
    }
    
    .stat-label {
      font-size: 1rem;
      color: #555;
      font-weight: 600;
    }
    
    .progress {
      height: 8px;
      border-radius: 4px;
    }
    
    .recent-transaction {
      border-left: 3px solid var(--primary-blue);
      padding-left: 10px;
      margin-bottom: 15px;
      transition: all 0.3s;
    }
    
    .recent-transaction:hover {
      background-color: #e3f2fd;
      transform: translateX(5px);
    }
    
    .chart-container {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
      height: 100%;
    }
    .main-sidebar {
  overflow: hidden !important;
  }
.main-sidebar .sidebar {
  overflow: visible !important;
} 
    .system-status {
      display: flex;
      align-items: center;
      margin-bottom: 10px;
    }
    
    .status-indicator {
      width: 12px;
      height: 12px;
      border-radius: 50%;
      margin-right: 10px;
    }
    
    .status-online { background-color: #4CAF50; }
    .status-warning { background-color: #FFC107; }
    .status-offline { background-color: #F44336; }
    
    .quick-links {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 10px;
      margin-top: 20px;
    }
    
    .quick-link {
      background: white;
      border-radius: 8px;
      padding: 15px;
      text-align: center;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
      transition: all 0.3s;
      border: 1px solid #e0e0e0;
    }
    
    .quick-link:hover {
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
      border-color: var(--primary-blue);
    }
    
    .quick-link i {
      font-size: 1.8rem;
      color: var(--primary-blue);
      margin-bottom: 10px;
    }
    
    .quick-link span {
      display: block;
      font-weight: 600;
      color: #333;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  <?php include 'includes/sidebar.php'; ?>

<div class="content-wrapper">
  <section class="content-header">
    <h1><i class="fas fa-edit"></i> Edit Property</h1>
  </section>
  
  <section class="content">
    <?php if (isset($_SESSION['error'])): ?>
      <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    
    <div class="card card-primary">
      <div class="card-header">
        <h3 class="card-title"><i class="fas fa-info-circle"></i> Property Information</h3>
      </div>
      <div class="card-body">
        <form method="POST" onsubmit="return validateAreaMatch();">
          <div class="row">
            <div class="col-md-6 form-group">
              <label class="required">Search Owner</label>
              <input type="text" id="owner-search" class="form-control" placeholder="Search by Name, PIN, TD, Lot, Title" autocomplete="off" value="<?= htmlspecialchars($property['Owner_ID'] ? $owners[array_search($property['Owner_ID'], array_column($owners, 'Owner_ID'))]['Lname'] . ', ' . $owners[array_search($property['Owner_ID'], array_column($owners, 'Owner_ID'))]['Fname'] . ' ' . $owners[array_search($property['Owner_ID'], array_column($owners, 'Owner_ID'))]['Mname'] : '') ?>">
              <div id="owner-results" class="mt-2 border rounded p-2" style="max-height: 200px; overflow-y: auto; display: none;"></div>
              <input type="hidden" id="selected-owner" name="owner_id" value="<?= htmlspecialchars($property['Owner_ID']) ?>">
            </div>

            <div class="col-md-6 form-group">
              <label class="required">Kinds of Property</label>
              <select name="kind_of_property" class="form-control" required onchange="togglePropertyFields()">
                <option value="">-- Select Kind of Property --</option>
                <option value="Land" <?= $property['kind_of_property'] == 'Land' ? 'selected' : '' ?>>Land</option>
                <option value="Building" <?= $property['kind_of_property'] == 'Building' ? 'selected' : '' ?>>Building</option>
                <option value="Machinery" <?= $property['kind_of_property'] == 'Machinery' ? 'selected' : '' ?>>Machinery</option>
              </select>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 form-group">
              <label class="required">Actual Use</label>
              <select name="classification" class="form-control" required>
                <option value="">-- Select Actual Use --</option>
                <option value="Residential" <?= $property['Classification'] == 'Residential' ? 'selected' : '' ?>>Residential</option>
                <option value="Agricultural" <?= $property['Classification'] == 'Agricultural' ? 'selected' : '' ?>>Agricultural</option>
                <option value="Commercial/Industrial" <?= $property['Classification'] == 'Commercial/Industrial' ? 'selected' : '' ?>>Commercial/Industrial</option>
              </select>
            </div>

            <div class="col-md-6 form-group">
              <label>Survey No.</label>
              <input type="text" name="survey_no" value="<?= htmlspecialchars($property['Survey_No']) ?>" class="form-control">
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 form-group">
              <label class="required lot-field">Lot No.</label>
              <input type="text" name="lot_no" value="<?= htmlspecialchars($property['Lot_No']) ?>" class="form-control lot-field" required>
            </div>

            <div class="col-md-6 form-group building-fields">
              <label class="required">Floor</label>
              <input type="text" name="floor" value="<?= htmlspecialchars($property['floor'] ?? '') ?>" class="form-control">
            </div>

            <div class="col-md-6 form-group building-fields">
              <label class="required">Unit No.</label>
              <input type="text" name="unit_no" value="<?= htmlspecialchars($property['unit_no'] ?? '') ?>" class="form-control">
            </div>

            <div class="col-md-6 form-group">
              <label>Title</label>
              <input type="text" name="title_no" value="<?= htmlspecialchars($property['Title_No']) ?>" class="form-control" 
                     pattern="^T-\d{5}$" 
                     title="Title Number must be in format T-23467" 
                     oninput="formatTitleNumber(this)" maxlength="7">
              <div class="invalid-feedback">Must be in format T-23467</div>
              <small class="form-text text-muted">Format: T-##### (e.g., T-23467)</small>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 form-group">
              <label class="required">Barangay</label>
              <select name="barangay" class="form-control" required>
                <option value="">-- Select Barangay --</option>
                <?php foreach ($barangays as $b): ?>
                  <option value="<?= $b ?>" <?= $property['Barangay'] == $b ? 'selected' : '' ?>>
                    <?= $b ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6 form-group">
              <label class="required">TD Number</label>
              <input type="text" name="td_no" value="<?= htmlspecialchars($property['TD_No']) ?>" class="form-control" required>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 form-group">
              <label class="required">PIN</label>
              <input type="text" name="pin" value="<?= htmlspecialchars($property['Property_Identification_No']) ?>" class="form-control" required 
                     pattern="^144-\d{2}-\d{4}-\d{2}-\d{3,4}$" 
                     title="PIN must be in format 144-##-####-##-### or 144-##-####-##-####" 
                     oninput="formatPIN(this)">
              <div class="invalid-feedback">Please enter PIN in format 144-##-####-##-### or 144-##-####-##-####</div>
              <small class="form-text text-muted">Format: 144-##-####-##-### or 144-##-####-##-####</small>
            </div>

            <div class="col-md-6 form-group">
              <label class="required">Area (sqm)</label>
              <input type="number" name="area" step="0.01" value="<?= htmlspecialchars($property['Area']) ?>" class="form-control" required id="inputArea">
            </div>
          </div>

          <div class="row">
            <div class="col-md-3 form-group">
              <label>Latitude</label>
              <input type="text" id="lat" class="form-control" placeholder="e.g. 10.526">
            </div>

            <div class="col-md-3 form-group">
              <label>Longitude</label>
              <input type="text" id="lng" class="form-control" placeholder="e.g. 122.832">
            </div>

            <div class="col-md-6 form-group d-flex align-items-end">
              <button type="button" class="btn btn-success" onclick="generatePolygonFromInput()">
                <i class="fas fa-draw-polygon"></i> Generate Polygon
              </button>
            </div>
          </div>

          <div class="form-group">
            <label>TIN</label>
            <input type="text" name="tin" value="<?= htmlspecialchars($property['TIN']) ?>" class="form-control" placeholder="e.g. 123-456-789">
          </div>

          <!-- NEW FIELDS INSERTED HERE -->
          <div class="row">
            <div class="col-md-6 form-group">
              <label class="required">Effectivity Date</label>
              <input type="date" name="effectivity_date" value="<?= htmlspecialchars($property['Effectivity_Date'] ?? '') ?>" class="form-control" required>
            </div>

            <div class="col-md-6 form-group">
              <label class="required">Declaration Date</label>
              <input type="date" name="declaration_date" value="<?= htmlspecialchars($property['Declaration_Date'] ?? '') ?>" class="form-control" required>
            </div>
          </div>

          <div class="form-group">
            <label>Draw Property Location</label>
            <div id="draw-map" style="height: 400px; border: 1px solid #ccc;"></div>
            <input type="hidden" id="geojson" name="geojson">
          </div>

          <div class="form-group">
            <label>Calculated Polygon Area (sqm)</label>
            <input type="text" id="calculatedArea" class="form-control" readonly>
          </div>

          <div class="text-center">
            <button type="submit" class="btn btn-primary btn-lg px-5">
              <i class="fas fa-save"></i> Update Property
            </button>
          </div>
        </form>
      </div>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
</div>

<!-- Load scripts only once at the bottom -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@turf/turf@6/turf.min.js"></script>

<script>
// Format PIN as user types: ###-##-###-###-####
function formatPIN(input) {
    let value = input.value.replace(/[^\d]/g, '');
    
    // Limit to 15 characters (3+2+3+3+4)
    if (value.length > 15) {
        value = value.substring(0, 15);
    }
    
    // Apply formatting: ###-##-###-###-####
    let formatted = '';
    for (let i = 0; i < value.length; i++) {
        if (i === 3 || i === 5 || i === 8 || i === 11) {
            formatted += '-';
        }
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
    }
}

// Format Title Number as user types: T-#####
function formatTitleNumber(input) {
    let value = input.value.replace(/[^\d]/g, '');
    
    // Limit to 5 digits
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
    }
}

// Owner search functionality
const ownerSearch = document.getElementById('owner-search');
const ownerResults = document.getElementById('owner-results');
const selectedOwner = document.getElementById('selected-owner');

const owners = [
  <?php foreach ($owners as $index => $owner): ?>
  {
    id: <?= $owner['Owner_ID'] ?>,
    name: "<?= htmlspecialchars($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . $owner['Mname']) ?>",
    pin: "<?= htmlspecialchars($owner['PIN'] ?? '') ?>",
    td: "<?= htmlspecialchars($owner['TDN'] ?? '') ?>",
    lot: "<?= htmlspecialchars($owner['Lot_No'] ?? '') ?>",
    title: "<?= htmlspecialchars($owner['Title_No'] ?? '') ?>"
  }<?= $index < count($owners) - 1 ? ',' : '' ?>
  <?php endforeach; ?>
];

ownerSearch.addEventListener('input', function() {
  const searchTerm = this.value.toLowerCase();
  
  if (searchTerm.length < 2) {
    ownerResults.style.display = 'none';
    return;
  }
  
  const filteredOwners = owners.filter(owner => 
    owner.name.toLowerCase().includes(searchTerm) ||
    (owner.pin && owner.pin.toLowerCase().includes(searchTerm)) ||
    (owner.td && owner.td.toLowerCase().includes(searchTerm)) ||
    (owner.lot && owner.lot.toLowerCase().includes(searchTerm)) ||
    (owner.title && owner.title.toLowerCase().includes(searchTerm))
  );
  
  displayOwnerResults(filteredOwners);
});

function displayOwnerResults(owners) {
  if (owners.length === 0) {
    ownerResults.innerHTML = '<div class="p-2 text-center">No owners found</div>';
    ownerResults.style.display = 'block';
    return;
  }
  
  let html = '';
  owners.forEach(owner => {
    html += `
      <div class="owner-item p-2 border-bottom" 
           data-id="${owner.id}"
           data-pin="${owner.pin || ''}"
           data-td="${owner.td || ''}"
           data-lot="${owner.lot || ''}"
           data-title="${owner.title || ''}"
           style="cursor: pointer;">
        <strong>${owner.name}</strong>
        <div class="small text-muted">
          PIN: ${owner.pin || 'N/A'} | TD: ${owner.td || 'N/A'} | 
          Lot: ${owner.lot || 'N/A'} | Title: ${owner.title || 'N/A'}
        </div>
      </div>
    `;
  });
  
  ownerResults.innerHTML = html;
  ownerResults.style.display = 'block';
  
  // Add click event to each owner item
  document.querySelectorAll('.owner-item').forEach(item => {
    item.addEventListener('click', function() {
      const id = this.getAttribute('data-id');
      const pin = this.getAttribute('data-pin');
      const td = this.getAttribute('data-td');
      const lot = this.getAttribute('data-lot');
      const title = this.getAttribute('data-title');
      
      selectedOwner.value = id;
      ownerSearch.value = this.querySelector('strong').textContent;
      
      // Prefill fields
      document.querySelector('input[name="pin"]').value = pin;
      document.querySelector('input[name="td_no"]').value = td;
      document.querySelector('input[name="lot_no"]').value = lot;
      document.querySelector('input[name="title_no"]').value = title;
      
      ownerResults.style.display = 'none';
    });
  });
}

// Hide results when clicking outside
document.addEventListener('click', function(e) {
  if (!ownerSearch.contains(e.target) && !ownerResults.contains(e.target)) {
    ownerResults.style.display = 'none';
  }
});

// Toggle property fields based on kind
function togglePropertyFields() {
  const kind = document.querySelector('select[name="kind_of_property"]').value;
  const buildingFields = document.querySelectorAll('.building-fields');
  const lotFields = document.querySelectorAll('.lot-field');
  
  if (kind === 'Building') {
    buildingFields.forEach(el => el.style.display = 'block');
    lotFields.forEach(el => {
      el.style.display = 'none';
      el.removeAttribute('required');
    });
  } else {
    buildingFields.forEach(el => el.style.display = 'none');
    lotFields.forEach(el => {
      el.style.display = 'block';
      el.setAttribute('required', 'required');
    });
  }
}

// Initialize property fields on page load
togglePropertyFields();

// ===========================
// Map Initialization
// ===========================
var map = L.map('draw-map', {
  center: [10.526, 122.832],
  zoom: 14,
  maxBounds: [
    [10.400, 122.700],
    [10.700, 122.950]
  ],
  maxBoundsViscosity: 1.0
});
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

var drawnItems = new L.FeatureGroup();
map.addLayer(drawnItems);

var drawControl = new L.Control.Draw({
  draw: { marker: false, circle: false, polyline: false, circlemarker: false },
  edit: { featureGroup: drawnItems }
});
map.addControl(drawControl);

// Load existing GeoJSON
<?php if ($geojson): ?>
  var existingLayer = L.geoJSON(<?= $geojson ?>, {
    onEachFeature: function(feature, layer) {
      drawnItems.addLayer(layer);
      updateAreaAndGeojson(layer);
    }
  });
  map.fitBounds(existingLayer.getBounds());
<?php endif; ?>

// When polygon is created or edited
function updateAreaAndGeojson(layer) {
  var geojson = layer.toGeoJSON().geometry;
  document.getElementById('geojson').value = JSON.stringify(geojson);
  
  // Calculate polygon area in square meters
  var area = turf.area(layer.toGeoJSON());
  document.getElementById('calculatedArea').value = area.toFixed(2);
}

// On draw create event
map.on('draw:created', function (e) {
  drawnItems.clearLayers();
  drawnItems.addLayer(e.layer);
  updateAreaAndGeojson(e.layer);
});

// On draw edit event
map.on('draw:edited', function (e) {
  e.layers.eachLayer(function(layer) {
    updateAreaAndGeojson(layer);
  });
});

// Generate square polygon from input lat/lng and area
function generatePolygonFromInput() {
  const lat = parseFloat(document.getElementById('lat').value);
  const lng = parseFloat(document.getElementById('lng').value);
  const areaInput = parseFloat(document.getElementById('inputArea').value);

  if (isNaN(lat) || isNaN(lng) || isNaN(areaInput)) {
    alert("Please enter valid Latitude, Longitude and Area.");
    return;
  }

  // Calculate side length of square (meters)
  const side = Math.sqrt(areaInput);

  // Convert meters to degrees latitude and longitude offsets
  const offsetLat = (side / 2) / 111320;
  const offsetLng = (side / 2) / (40075000 * Math.cos(lat * Math.PI / 180) / 360);

  const coords = [
    [lat - offsetLat, lng - offsetLng],
    [lat - offsetLat, lng + offsetLng],
    [lat + offsetLat, lng + offsetLng],
    [lat + offsetLat, lng - offsetLng],
    [lat - offsetLat, lng - offsetLng]
  ];

  drawnItems.clearLayers();
  const polygon = L.polygon(coords).addTo(drawnItems);
  map.setView([lat, lng], 18);
  updateAreaAndGeojson(polygon);
}

// On form submit, check area difference
function validateAreaMatch() {
  const inputArea = parseFloat(document.getElementById('inputArea').value);
  const calcArea = parseFloat(document.getElementById('calculatedArea').value);

  if (isNaN(calcArea) || calcArea === 0) {
    alert("Please draw a valid polygon on the map.");
    return false;
  }

  // Allow 10% difference tolerance
  const diff = Math.abs(calcArea - inputArea) / inputArea;

  if (diff > 0.1) {
    return confirm(`Warning: The drawn polygon area (${calcArea.toFixed(2)} sqm) differs from the input area (${inputArea.toFixed(2)} sqm) by more than 10%. Proceed?`);
  }

  return true;
}

// Barangay to Map Centering
const barangayCenters = {
  "Abuanan": [10.4525, 122.9525],
  "Alianza": [10.4964, 122.8423],
  "Atipuluan": [10.5156, 122.9637],
  "Bacong": [10.4707, 122.8672],
  "Bagroy": [10.5087, 122.8944],
  "Balingasag": [10.4695, 122.9313],
  "Binubuhan": [10.4897, 122.8771],
  "Busay": [10.4682, 122.9150],
  "Calumangan": [10.5360, 122.8641],
  "Caridad": [10.5567, 122.8722],
  "Dulao": [10.4916, 122.8555],
  "Ilijan": [10.5389, 122.9385],
  "Lag-asan": [10.5031, 122.9024],
  "Ma-ao": [10.5414, 122.8926],
  "Mailum": [10.4587, 122.9061],
  "Malingin": [10.4723, 122.8832],
  "Napoles": [10.4604, 122.8967],
  "Pacol": [10.5187, 122.9214],
  "Poblacion": [10.5379, 122.8353],
  "Sagasa": [10.5251, 122.8546],
  "Tabunan": [10.5115, 122.8659],
  "Taloc": [10.5047, 122.8198],
  "Talimagmag": [10.4862, 122.8435],
  "Tungas-Tungas": [10.4933, 122.9346]
};

document.querySelector('select[name="barangay"]').addEventListener('change', function () {
  const brgy = this.value;
  if (barangayCenters[brgy]) {
    const [lat, lng] = barangayCenters[brgy];
    map.setView([lat, lng], 17);
    document.getElementById('lat').value = lat.toFixed(6);
    document.getElementById('lng').value = lng.toFixed(6);
  }
});

// Initialize barangay center if set
<?php if (!empty($property['Barangay'])): ?>
  const brgy = "<?= $property['Barangay'] ?>";
  if (barangayCenters[brgy]) {
    const [lat, lng] = barangayCenters[brgy];
    document.getElementById('lat').value = lat.toFixed(6);
    document.getElementById('lng').value = lng.toFixed(6);
  }
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>