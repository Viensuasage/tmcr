<?php
session_start();
require 'db_connect.php';
// Use the working ML integration
// require 'ml_integration.php';

// Redirect if not logged in as owner
if (!isset($_SESSION['owner_id'])) {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['owner_id'];
$owner_name = $_SESSION['owner_name'];
$owner_username = $_SESSION['owner_username'];

// Get highlight ID from URL parameter (for highlighting a specific property)
$highlight_id = isset($_GET['highlight']) ? (int)$_GET['highlight'] : 0;

// Get owner information
$stmt = $pdo->prepare("SELECT * FROM property_owners WHERE id = ?");
$stmt->execute([$owner_id]);
$owner = $stmt->fetch();

// Check if owner exists
if (!$owner) {
    // If no owner record found, create a default owner object
    $owner = [
        'first_name' => $owner_name ?? 'Unknown',
        'last_name' => 'User',
        'id' => $owner_id
    ];
    error_log("Owner not found in property_owners table for owner_id: $owner_id, using default values");
}

/**
 * Function to get barangay name from PIN code
 */
function getBarangayFromPIN($pin) {
    // Barangay code mapping
    $barangays = [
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
        '0022' => 'SAMPINIT',
        '0023' => 'TABUNAN',
        '0024' => 'TALOC'
    ];
    
    // Extract barangay code from PIN (3rd segment)
    // PIN format: xxx-xx-xxxx-xx-xxx (e.g., 144-01-0022-93-984)
    $parts = explode('-', $pin);
    if (count($parts) >= 3) {
        $barangay_code = $parts[2];
        return isset($barangays[$barangay_code]) ? 'Brgy. ' . $barangays[$barangay_code] : 'N/A';
    }
    
    return 'N/A';
}

/**
 * Function to get properties claimed/registered by the logged-in owner
 * Shows ALL properties belonging to owner records that were created from this account's registrations
 * 
 * IMPORTANT: This function syncs with Owner Management - any changes made
 * to a property in Owner Management will be reflected here automatically.
 */
function getOwnerApprovedProperties($pdo, $owner_id, $owner_first_name, $owner_last_name) {
    try {
        error_log("=== FETCHING OWNER PROPERTIES (FULL SYNC) ===");
        error_log("Property Owner ID: " . $owner_id);
        
        // STEP 1: Find all Owner_IDs (in owner table) that were created from this account's registrations
        $owner_ids_query = $pdo->prepare("
            SELECT DISTINCT o.owner_id
            FROM owner o
            WHERE EXISTS (
                SELECT 1 FROM pending_registrations pr
                WHERE pr.status = 'approved'
                AND pr.submitted_by_owner_id = ?
                AND (
                    (pr.tdn IS NOT NULL AND o.TDN IS NOT NULL AND BINARY pr.tdn = BINARY o.TDN)
                    OR (BINARY o.Fname = BINARY pr.fname AND BINARY o.Lname = BINARY pr.lname)
                )
            )
            OR EXISTS (
                SELECT 1 FROM pending_revisions prv
                WHERE prv.status = 'approved'
                AND prv.property_owner_id = ?
                AND (
                    (prv.tdn IS NOT NULL AND o.TDN IS NOT NULL AND BINARY prv.tdn = BINARY o.TDN)
                    OR (prv.new_owner_name IS NOT NULL AND BINARY o.Lname LIKE BINARY CONCAT('%', TRIM(SUBSTRING_INDEX(prv.new_owner_name, ',', 1)), '%'))
                )
            )
        ");
        $owner_ids_query->execute([$owner_id, $owner_id]);
        $owner_ids = $owner_ids_query->fetchAll(PDO::FETCH_COLUMN);
        
        error_log("Owner IDs found: " . count($owner_ids));
        error_log("Owner ID list: " . json_encode($owner_ids));
        
        // If no owner IDs found, return empty array
        if (empty($owner_ids)) {
            error_log("No owner records found for this owner account");
            return [];
        }
        
        // STEP 2: Get ALL properties for these owner IDs from property table
        // This ensures we show EVERY property belonging to the owner, not just registered ones
        $placeholders = str_repeat('?,', count($owner_ids) - 1) . '?';
        
        $sql = "
            SELECT DISTINCT
                p.Property_ID as id,
                p.TDN as tdn,
                COALESCE(p.Property_Identification_No, p.PIN) as Property_Identification_No,
                p.Kind_of_Property,
                p.Classification,
                COALESCE(
                    a.unit_value,
                    pr.unit_value,
                    CASE 
                        WHEN p.Area > 0 THEN p.Area * 1000
                        ELSE 0
                    END
                ) as unit_value,
                p.Actual_Use as actual_use,
                p.Lot_No as lot_no,
                CONCAT(o.Fname, ' ', COALESCE(o.Mname, ''), ' ', o.Lname) as owner_name_display,
                o.Fname as fname,
                o.Mname as mname,
                o.Lname as lname,
                o.Address as owner_address,
                p.Barangay as barangay,
                COALESCE(p.Area, 0) as Area,
                'approved' as status,
                NOW() as created_at,
                NOW() as approved_at,
                ? as submitted_by_owner_id,
                'property_table' as source
            FROM property p
            LEFT JOIN owner o ON p.Owner_ID = o.owner_id
            LEFT JOIN (
                SELECT Property_ID, unit_value, area,
                       ROW_NUMBER() OVER (PARTITION BY Property_ID ORDER BY Effectivity_Date DESC, Assessment_ID DESC) as rn
                FROM assessment
            ) a ON p.Property_ID = a.Property_ID AND a.rn = 1
            LEFT JOIN pending_registrations pr ON (
                (p.TDN IS NOT NULL AND p.TDN != '' AND BINARY p.TDN = BINARY pr.tdn)
                OR (COALESCE(p.Property_Identification_No, p.PIN) IS NOT NULL 
                    AND COALESCE(p.Property_Identification_No, p.PIN) != '' 
                    AND BINARY COALESCE(p.Property_Identification_No, p.PIN) = BINARY pr.pin)
            ) AND pr.status = 'approved'
            WHERE p.Owner_ID IN ($placeholders)
            ORDER BY p.Property_ID DESC
        ";
        
        $params = array_merge([$owner_id], $owner_ids);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        error_log("Properties found in property table: " . count($properties));
        error_log("Query: Get ALL properties for Owner_IDs in: " . json_encode($owner_ids));
        
        // Log unit values for debugging
        foreach ($properties as $prop) {
            error_log("Property " . $prop['Property_Identification_No'] . " - Unit Value: " . $prop['unit_value']);
        }
        
        // Special debug for the specific PIN
        foreach ($properties as $prop) {
            if ($prop['Property_Identification_No'] === '144-02-0005-93-874') {
                error_log("DEBUG - PIN 144-02-0005-93-874 - Unit Value: " . $prop['unit_value']);
                error_log("DEBUG - PIN 144-02-0005-93-874 - Area: " . $prop['Area']);
                error_log("DEBUG - PIN 144-02-0005-93-874 - Full property data: " . json_encode($prop));
            }
        }
        
        // Add formatted owner_name to each property
        $properties = array_map(function($property) {
            if (isset($property['owner_name_display'])) {
                $property['owner_name'] = $property['owner_name_display'];
            } else {
                $property['owner_name'] = trim($property['fname'] . ' ' . ($property['mname'] ?? '') . ' ' . $property['lname']);
            }
            
            // Ensure Area and unit_value are numeric
            $property['Area'] = floatval($property['Area'] ?? 0);
            $property['unit_value'] = floatval($property['unit_value'] ?? 0);
            
            return $property;
        }, $properties);
        
        error_log("=== END FETCHING OWNER PROPERTIES (FULL SYNC) ===");
        error_log("Summary: Found " . count($properties) . " properties across " . count($owner_ids) . " owner records");
        
        return $properties;
    } catch (PDOException $e) {
        error_log("Error fetching owner properties: " . $e->getMessage());
        error_log("SQL Error: " . print_r($e, true));
        return [];
    }
}

// Get approved properties for the logged-in owner
$properties = getOwnerApprovedProperties($pdo, $owner_id, $owner['first_name'] ?? 'Unknown', $owner['last_name'] ?? 'User');

// Debug: Log the properties array for JavaScript
error_log("DEBUG - Properties array for JavaScript:");
foreach ($properties as $prop) {
    if ($prop['Property_Identification_No'] === '144-02-0005-93-874') {
        error_log("DEBUG - JavaScript will receive unit_value: " . $prop['unit_value']);
        error_log("DEBUG - JavaScript will receive Area: " . $prop['Area']);
    }
}

// Ensure properties is always an array
if (!is_array($properties)) {
    $properties = [];
}

// Check for update notifications
$showUpdateMessage = false;
if (isset($_SESSION['property_updated']) && $_SESSION['property_updated']) {
    $showUpdateMessage = true;
    unset($_SESSION['property_updated']); // Clear the flag
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Properties - TMCR & GIS</title>
    
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="plugins/datatables-responsive/css/responsive.bootstrap4.min.css">
    <!-- AdminLTE 3.2.0 -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <!-- Mobile Responsive CSS -->
    <link rel="stylesheet" href="dist/css/responsive.css?v=<?php echo time(); ?>">
    
    <!-- Custom Owner Portal Styles -->
    <?php include 'includes/owner_styles.php'; ?>
    
    <!-- Real-time Updates -->
    <script>
        // Set owner ID for real-time updates
        window.ownerId = <?php echo $owner_id; ?>;
    </script>
    <script src="js/realtime_updates.js"></script>
    
    <style>
        /* Fix sidebar - prevent scrolling */
        .main-sidebar {
            position: fixed !important;
            top: 0;
            left: 0;
            height: 100vh !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
        }
        
        /* Adjust content wrapper to account for fixed sidebar */
        .content-wrapper {
            margin-left: 250px;
        }
        
        /* When sidebar is collapsed */
        .sidebar-collapse .content-wrapper {
            margin-left: 0;
        }
        
        /* Custom header colors - change to #6495ED */
        .card-header {
            background: #6495ED !important;
            background: linear-gradient(135deg, #6495ED 0%, #4A7BC8 100%) !important;
            color: white !important;
        }
        
        .card-header .card-title {
            color: white !important;
        }
        
        .card-header .card-tools .btn-tool {
            color: white !important;
        }
        
        .card-header .card-tools .btn-tool:hover {
            color: rgba(255, 255, 255, 0.8) !important;
        }
        
        /* Table header colors */
        #propertiesTable thead th {
            background: #6495ED !important;
            background: linear-gradient(135deg, #6495ED 0%, #4A7BC8 100%) !important;
            color: white !important;
            border-color: #4A7BC8 !important;
        }
        
        #propertiesTable thead th:hover {
            background: #4A7BC8 !important;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <?php include 'includes/owner_header.php'; ?>

    <?php include 'includes/owner_sidebar.php'; ?>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1><i class="fas fa-building"></i> My Properties</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="owner_dashboard.php">Home</a></li>
                            <li class="breadcrumb-item active">My Properties</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <?php if ($showUpdateMessage): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i>
                    <strong>Properties Updated!</strong> Your property information has been successfully updated.
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <?php endif; ?>
                
                <!-- Statistics Cards -->
                <div class="row animated-fadeIn">
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3><?php echo count($properties); ?></h3>
                                <p>Total Properties</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-home"></i>
                            </div>
                            <a href="#" class="small-box-footer">View Details <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3><?php echo number_format(array_sum(array_column($properties, 'Area')), 2); ?></h3>
                                <p>Total Area (sqm)</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-ruler-combined"></i>
                            </div>
                            <a href="#" class="small-box-footer">View Details <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3 style="color: white;">₱<?php echo number_format(array_sum(array_column($properties, 'unit_value')), 2); ?></h3>
                                <p style="color: white;">Total Value</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <a href="#" class="small-box-footer" style="color: rgba(255,255,255,0.8);">View Details <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-gradient-primary">
                            <div class="inner">
                                <h3><?php echo count($properties); ?></h3>
                                <p>Approved</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <a href="#" class="small-box-footer">View Details <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                </div>

                <!-- Properties Table -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-list"></i> List of My Approved Properties
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" onclick="refreshProperties()" title="Refresh Properties">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($properties)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-home fa-4x text-muted mb-3"></i>
                                <h4 class="text-muted">No Properties Found</h4>
                                <p class="text-muted">You don't have any approved properties yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table id="propertiesTable" class="table table-bordered table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>TDN</th>
                                            <th>PIN</th>
                                            <th>Owner</th>
                                            <th>Property Location</th>
                                            <th>Property Type</th>
                                            <th>Classification</th>
                                            <th>Area (sqm)</th>
                                            <th>Unit Value</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        foreach ($properties as $property): 
                                        $is_highlighted = ($highlight_id && $property['id'] == $highlight_id);
                                        ?>
                                        <tr id="property-<?php echo $property['id']; ?>" class="<?php echo $is_highlighted ? 'table-warning' : ''; ?>" style="<?php echo $is_highlighted ? 'animation: highlight-fade 3s ease-in-out;' : ''; ?>">
                                            <td style="white-space: nowrap;">
                                                <?php 
                                                $tdn = $property['tdn'] ?? '';
                                                if (!empty($tdn) && $tdn !== 'N/A') {
                                                    // Format TDN for better display
                                                    echo '<span class="badge badge-success">' . htmlspecialchars($tdn) . '</span>';
                                                } else {
                                                    echo '<span class="text-muted">Not assigned</span>';
                                                }
                                                ?>
                                            </td>
                                            <td style="white-space: nowrap;"><?php echo htmlspecialchars($property['Property_Identification_No'] ?? 'N/A'); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($property['owner_name'] ?? 'N/A'); ?></strong>
                                            </td>
                                            <td>
                                                <small><?php echo htmlspecialchars(getBarangayFromPIN($property['Property_Identification_No'] ?? '')); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge badge-primary badge-custom">
                                                    <?php echo htmlspecialchars($property['Kind_of_Property'] ?? 'N/A'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-info badge-custom">
                                                    <?php echo htmlspecialchars($property['Classification'] ?? 'N/A'); ?>
                                                </span>
                                            </td>
                                            <td><?php echo number_format($property['Area'] ?? 0, 2); ?></td>
                                            <td>₱<?php echo number_format($property['unit_value'] ?? 0, 2); ?></td>
                                            <td><span class="badge badge-success badge-custom">Approved</span></td>
                                            <td>
                                                <button class="btn btn-sm btn-info" onclick="viewProperty(<?php echo $property['id']; ?>)" title="View Property Details">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </section>
    </div>

    <?php include 'includes/owner_footer.php'; ?>
</div>

<!-- Property Details Modal -->
<div class="modal fade" id="propertyModal" tabindex="-1" role="dialog" aria-labelledby="propertyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info">
                <h5 class="modal-title text-white" id="propertyModalLabel">
                    <i class="fas fa-info-circle"></i> Property Details
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-primary"><i class="fas fa-file-alt"></i> Property Information</h6>
                        <table class="table table-sm table-bordered">
                            <tr>
                                <th style="width: 40%">TDN</th>
                                <td id="modal-tdn"></td>
                            </tr>
                            <tr>
                                <th>PIN</th>
                                <td id="modal-pin"></td>
                            </tr>
                            <tr>
                                <th>Property Location</th>
                                <td id="modal-location"></td>
                            </tr>
                            <tr>
                                <th>Property Type</th>
                                <td id="modal-type"></td>
                            </tr>
                            <tr>
                                <th>Classification</th>
                                <td id="modal-classification"></td>
                            </tr>
                            <tr>
                                <th>Area</th>
                                <td id="modal-area"></td>
                            </tr>
                            <tr>
                                <th>Unit Value</th>
                                <td id="modal-unit-value"></td>
                            </tr>
                            <tr>
                                <th>Actual Use</th>
                                <td id="modal-actual-use"></td>
                            </tr>
                            <tr>
                                <th>Lot Number</th>
                                <td id="modal-lot-no"></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-success"><i class="fas fa-user"></i> Owner Information</h6>
                        <table class="table table-sm table-bordered">
                            <tr>
                                <th style="width: 40%">Owner Name</th>
                                <td id="modal-owner-name"></td>
                            </tr>
                            <tr>
                                <th>Owner Address</th>
                                <td id="modal-owner-address"></td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td id="modal-status"></td>
                            </tr>
                            <tr>
                                <th>Approved Date</th>
                                <td id="modal-approved-date"></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="plugins/js/bootstrap.bundle.min.js"></script>
<!-- Fallback Bootstrap CDN if local file fails -->
<script>
if (typeof $.fn.modal === 'undefined') {
    console.log('Loading Bootstrap from CDN...');
    document.write('<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"><\/script>');
}
</script>
<!-- DataTables -->
<script src="plugins/datatables/jquery.dataTables.min.js"></script>
<script src="plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>

<style>
@keyframes highlight-fade {
    0% { background-color: #fff3cd; }
    50% { background-color: #fff3cd; }
    100% { background-color: transparent; }
}
</style>

<script>
$(document).ready(function() {
    // Initialize DataTable
    var table = $('#propertiesTable').DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "buttons": ["copy", "csv", "excel", "pdf", "print"],
        "pageLength": 10,
        "order": [[1, 'desc']] // Sort by TDN descending
    });
    
    // Test button click functionality
    console.log('Document ready - testing button functionality');
    $(document).on('click', 'button[onclick*="viewProperty"]', function() {
        console.log('View button clicked!');
    });
    
    
    // Check if there's a highlighted property
    <?php if ($highlight_id): ?>
    // Wait for DataTable to finish loading
    setTimeout(function() {
        // Find the row with the highlighted property
        var $highlightedRow = $('#property-<?php echo $highlight_id; ?>');
        
        if ($highlightedRow.length) {
            // Search for the property in DataTable to show its page
            var searchText = $highlightedRow.find('td:first').text();
            table.search('').draw(); // Clear any existing search
            
            // Scroll to the row
            $('html, body').animate({
                scrollTop: $highlightedRow.offset().top - 150
            }, 1000);
            
            // Flash effect
            $highlightedRow.addClass('table-warning');
            setTimeout(function() {
                $highlightedRow.removeClass('table-warning');
            }, 3000);
        }
    }, 500);
    <?php endif; ?>
});

// Initialize properties array once when page loads
<?php
// Create JavaScript array of properties
echo "var properties = " . json_encode($properties) . ";\n";
echo "console.log('DEBUG - Properties array loaded:', properties);\n";
?>

// Test function accessibility
console.log('viewProperty function available:', typeof viewProperty);

// Debug jQuery and Bootstrap loading
console.log('jQuery loaded:', typeof $ !== 'undefined');
console.log('Bootstrap modal available:', typeof $.fn.modal !== 'undefined');
console.log('Properties array length:', properties ? properties.length : 'undefined');

function viewProperty(propertyId) {
    console.log('Opening property view for ID:', propertyId);
    
    // Find the property by ID
    var property = properties.find(p => p.id == propertyId);
    console.log('Found property:', property);
    
    if (property) {
        // Populate modal with property data
        $('#modal-tdn').text(property.tdn || 'Not assigned');
        $('#modal-pin').text(property.Property_Identification_No || 'N/A');
        
        // Get property location from PIN
        var pin = property.Property_Identification_No || '';
        var location = getBarangayFromPINJS(pin);
        $('#modal-location').text(location);
        
        $('#modal-type').html('<span class="badge badge-primary">' + (property.Kind_of_Property || 'N/A') + '</span>');
        $('#modal-classification').html('<span class="badge badge-info">' + (property.Classification || 'N/A') + '</span>');
        $('#modal-area').text((parseFloat(property.Area) || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' sqm');
        
        // Format unit value
        var unitValue = parseFloat(property.unit_value) || 0;
        $('#modal-unit-value').text('₱' + unitValue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        
        // Additional property details
        $('#modal-actual-use').text(property.actual_use || 'N/A');
        $('#modal-lot-no').text(property.lot_no || 'N/A');
        
        // Owner information
        $('#modal-owner-name').text(property.owner_name || 'N/A');
        $('#modal-owner-address').text(property.owner_address || 'N/A');
        $('#modal-status').html('<span class="badge badge-success">Approved</span>');
        
        // Format approved date
        var approvedDate = property.approved_at || property.created_at || 'N/A';
        if (approvedDate !== 'N/A') {
            try {
                var date = new Date(approvedDate);
                if (!isNaN(date.getTime())) {
                    approvedDate = date.toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric'});
                }
            } catch (e) {
                console.log('Date parsing error:', e);
                approvedDate = 'N/A';
            }
        }
        $('#modal-approved-date').text(approvedDate);
        
        // Show modal
        if (typeof $.fn.modal !== 'undefined') {
            $('#propertyModal').modal('show');
            console.log('Modal displayed successfully');
        } else {
            console.error('Bootstrap modal not available');
            alert('Modal functionality not available. Please refresh the page.');
        }
    } else {
        console.error('Property not found with ID:', propertyId);
        alert('Property not found. Please refresh the page and try again.');
    }
}

// JavaScript version of getBarangayFromPIN
function getBarangayFromPINJS(pin) {
    var barangays = {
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
        '0022': 'SAMPINIT',
        '0023': 'TABUNAN',
        '0024': 'TALOC'
    };
    
    var parts = pin.split('-');
    if (parts.length >= 3) {
        var code = parts[2];
        return barangays[code] ? 'Brgy. ' + barangays[code] : 'N/A';
    }
    return 'N/A';
}

// Function to refresh properties
function refreshProperties() {
    // Show loading indicator
    var refreshBtn = $('.card-tools .btn-tool');
    var originalIcon = refreshBtn.html();
    refreshBtn.html('<i class="fas fa-spinner fa-spin"></i>');
    refreshBtn.prop('disabled', true);
    
    // Reload the page with cache busting
    setTimeout(function() {
        window.location.reload(true);
    }, 500);
}

// Auto-refresh every 30 seconds to catch updates
setInterval(function() {
    // Check if there are any pending updates by making a lightweight AJAX call
    $.ajax({
        url: 'check_property_updates.php',
        method: 'GET',
        data: { owner_id: window.ownerId },
        cache: false,
        success: function(response) {
            if (response.hasUpdates) {
                // Show notification that updates are available
                showUpdateNotification();
            }
        },
        error: function() {
            // Silently fail - don't disturb user experience
        }
    });
}, 30000);

// Show update notification
function showUpdateNotification() {
    if ($('#updateNotification').length === 0) {
        var notification = $('<div id="updateNotification" class="alert alert-info alert-dismissible fade show" style="position: fixed; top: 20px; right: 20px; z-index: 9999; max-width: 300px;">' +
            '<i class="fas fa-info-circle"></i> ' +
            '<strong>Updates Available!</strong> Your properties have been updated. ' +
            '<button type="button" class="btn btn-sm btn-primary ml-2" onclick="refreshProperties()">Refresh</button>' +
            '<button type="button" class="close" data-dismiss="alert">' +
            '<span>&times;</span>' +
            '</button>' +
            '</div>');
        $('body').append(notification);
        
        // Auto-dismiss after 10 seconds
        setTimeout(function() {
            $('#updateNotification').fadeOut();
        }, 10000);
    }
}

</script>

</body>
</html>
