<?php
session_start();
require 'db_connect.php';

// Redirect if not logged in as owner
if (!isset($_SESSION['owner_id']) || $_SESSION['owner_id'] === null || $_SESSION['owner_id'] === '') {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['owner_id'];
$owner_name = $_SESSION['owner_name'] ?? '';
$owner_username = $_SESSION['owner_username'] ?? '';

// Get owner details
$owner_stmt = $pdo->prepare("SELECT * FROM property_owners WHERE id = ?");
$owner_stmt->execute([$owner_id]);
$owner = $owner_stmt->fetch();

// If owner not found in database, redirect to login
if (!$owner) {
    session_destroy();
    header("Location: owner_login.php");
    exit;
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

// Get approved properties for the logged-in owner using the same logic as owner_properties.php
$properties = getOwnerApprovedProperties($pdo, $owner_id, $owner['first_name'], $owner['last_name']);

// Use the same properties array for consistency
$ownerProperties = $properties;

// Prepare data for JavaScript
$ownerPropertiesJson = json_encode($ownerProperties);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Property Owner Dashboard - TMCR & GIS</title>
    
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <!-- AdminLTE 3.2.0 -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <!-- Mobile Responsive CSS -->
    <link rel="stylesheet" href="dist/css/responsive.css?v=<?php echo time(); ?>">
    
    <style>
        /* Global Enhancements */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            animation: fadeIn 0.6s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .content-wrapper {
            background: transparent;
        }
        
        /* Dashboard Card Enhancements */
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        }
        
        .card-header {
            border-radius: 12px 12px 0 0;
            border-bottom: 1px solid #e9ecef;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        
        .small-box {
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .small-box:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
        }
        
        .small-box .inner h3 {
            font-weight: 600;
            text-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .small-box .icon {
            transition: all 0.3s ease;
        }
        
        .small-box:hover .icon {
            transform: scale(1.1);
        }
        
        /* Completely lock sidebar - Nuclear approach */
        .main-sidebar {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 250px !important;
            height: 100vh !important;
            overflow: hidden !important;
            overflow-y: hidden !important;
            overflow-x: hidden !important;
            z-index: 1000 !important;
        }
        
        .main-sidebar * {
            overflow: hidden !important;
            overflow-y: hidden !important;
            overflow-x: hidden !important;
        }
        
        .sidebar {
            height: 100vh !important;
            overflow: hidden !important;
            overflow-y: hidden !important;
            overflow-x: hidden !important;
        }
        
        .nav-sidebar {
            height: calc(100vh - 200px) !important;
            overflow: hidden !important;
            overflow-y: hidden !important;
            overflow-x: hidden !important;
            max-height: calc(100vh - 200px) !important;
        }
        
        /* Hide all scrollbars */
        .main-sidebar::-webkit-scrollbar,
        .sidebar::-webkit-scrollbar,
        .nav-sidebar::-webkit-scrollbar {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
        }
        
        /* Adjust main content for fixed sidebar */
        .content-wrapper {
            margin-left: 250px !important;
        }
        
        /* Fix header z-index and positioning */
        .main-header {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            z-index: 1030 !important;
            width: 100% !important;
        }
        
        .main-sidebar {
            z-index: 1020 !important;
        }
        
        /* Adjust content wrapper to account for fixed header */
        .content-wrapper {
            margin-top: 56px !important;
        }
        
        /* Mobile responsiveness */
        @media (max-width: 767.98px) {
            .content-wrapper {
                margin-left: 0 !important;
                margin-top: 56px !important;
            }
            
            .main-sidebar {
                position: fixed !important;
                top: 56px !important;
                left: -250px !important;
                width: 250px !important;
                height: calc(100vh - 56px) !important;
                z-index: 1020 !important;
                transition: left 0.3s ease !important;
            }
            
            .sidebar-open .main-sidebar {
                left: 0 !important;
            }
            
            .sidebar-open::before {
                content: '';
                position: fixed;
                top: 56px;
                left: 0;
                width: 100%;
                height: calc(100vh - 56px);
                background: rgba(0, 0, 0, 0.5);
                z-index: 1010;
            }
        }
        
        /* Ensure hamburger menu is clickable */
        [data-widget="pushmenu"] {
            cursor: pointer !important;
            z-index: 1031 !important;
        }
        
        [data-widget="pushmenu"]:hover {
            background: rgba(255, 255, 255, 0.1) !important;
        }
        
        /* Property Forecast Card Styles */
        .pin-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .trend-up {
            color: #28a745;
            font-weight: bold;
        }
        
        .trend-down {
            color: #dc3545;
            font-weight: bold;
        }
        
        .trend-stable {
            color: #6c757d;
            font-weight: bold;
        }
        
        .trend-percentage {
            font-size: 0.9rem;
            font-weight: 600;
            margin: 2px 0;
        }
        
        .trend-message {
            font-size: 0.75rem;
            color: #6c757d;
            margin-top: 2px;
        }
        
        .loading-trend {
            color: #6c757d;
            font-style: italic;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <?php include 'includes/owner_header.php'; ?>

    <?php include 'includes/owner_sidebar.php'; ?>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="owner_dashboard.php">Home</a></li>
                            <li class="breadcrumb-item active">Dashboard</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">

                <!-- Small boxes (Stat cards) -->
                <div class="row">
                    <div class="col-lg-6 col-6">
                        <!-- small box -->
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3><?php echo count($ownerProperties); ?></h3>
                                <p>My Properties</p>
                            </div>
                            <div class="icon">
                                <i class="ion ion-home"></i>
                            </div>
                            <a href="#" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    <!-- ./col -->
                    <div class="col-lg-6 col-6">
                        <!-- small box -->
                        <div class="small-box bg-danger">
                            <div class="inner">
                                <h3>Active</h3>
                                <p>Account Status</p>
                            </div>
                            <div class="icon">
                                <i class="ion ion-person"></i>
                            </div>
                            <a href="#" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    <!-- ./col -->
                </div>
                <!-- /.row -->

                <!-- Recent Properties -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-home"></i> My Properties</h3>
                                <div class="card-tools">
                                    <a href="owner_properties.php" class="btn btn-sm btn-primary">
                                        <i class="fas fa-list"></i> View All Properties
                                    </a>
                                </div>
                            </div>
                            <div class="card-body">
                                <?php if (empty($ownerProperties)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-home fa-4x text-muted mb-3"></i>
                                        <h4 class="text-muted">No Properties Found</h4>
                                        <p class="text-muted">You don't have any approved properties yet.</p>
                                    </div>
                                <?php else: ?>
                                    <?php 
                                    // Get only first 5 properties for partial display
                                    $partialProperties = array_slice($ownerProperties, 0, 5);
                                    ?>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>TDN</th>
                                                    <th>PIN</th>
                                                    <th>Property Location</th>
                                                    <th>Property Type</th>
                                                    <th>Classification</th>
                                                    <th>Area (sqm)</th>
                                                    <th>Unit Value</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($partialProperties as $property): ?>
                                                <tr>
                                                    <td style="white-space: nowrap;">
                                                        <?php 
                                                        $tdn = $property['tdn'] ?? '';
                                                        if (!empty($tdn) && $tdn !== 'N/A') {
                                                            echo '<span class="badge badge-success">' . htmlspecialchars($tdn) . '</span>';
                                                        } else {
                                                            echo '<span class="text-muted">Not assigned</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td style="white-space: nowrap;"><?php echo htmlspecialchars($property['Property_Identification_No'] ?? 'N/A'); ?></td>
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
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php if (count($ownerProperties) > 5): ?>
                                        <div class="text-center mt-3">
                                            <p class="text-muted">Showing 5 of <?php echo count($ownerProperties); ?> properties</p>
                                            <a href="owner_properties.php" class="btn btn-primary">
                                                <i class="fas fa-list"></i> View All Properties
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- /.row -->

            </div>
            <!-- /.container-fluid -->
        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->

    <footer class="main-footer">
        <strong>Copyright &copy; 2024 <a href="#">TMCR & GIS System</a>.</strong>
        All rights reserved.
        <div class="float-right d-none d-sm-inline-block">
            <b>Version</b> 1.0.0
        </div>
    </footer>

    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
        <!-- Control sidebar content goes here -->
    </aside>
    <!-- /.control-sidebar -->

</div>
<!-- ./wrapper -->

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>

<script>
$(document).ready(function() {
    console.log('🏠 Owner Dashboard loaded');
    
    // Mobile sidebar is now handled by owner_footer.php - no need for duplicate code here
    // Just initialize AdminLTE if available
    if (typeof $.AdminLTE !== 'undefined') {
        $.AdminLTE.layout.activate();
    }
    
    // Load forecast trends for all properties
    loadPropertyTrends();
});

// Load forecast trends for all properties
async function loadPropertyTrends() {
    const propertyCards = document.querySelectorAll('.pin-card');
    
    propertyCards.forEach((card, index) => {
        const propertyId = card.dataset.propertyId;
        const area = parseFloat(card.dataset.area) || 100;
        const propertyType = (card.dataset.type || 'residential').toLowerCase();
        const propertyKind = (card.dataset.kind || 'land').toLowerCase();
        const currentValue = parseFloat(card.dataset.currentValue) || 0;
        
        if (propertyId) {
            setTimeout(() => {
                loadPropertyTrend({
                    id: propertyId,
                    Area: area,
                    Classification: propertyType,
                    Kind_of_Property: propertyKind,
                    unit_value: currentValue,
                    // Additional attributes for better forecasting
                    year: new Date().getFullYear(),
                    existing_unit_value: currentValue
                });
            }, index * 500); // 500ms delay between requests
        }
    });
}

// Load property trend for individual card
async function loadPropertyTrend(property) {
    const trendDiv = document.getElementById('trend-' + property.id);
    if (!trendDiv) return;
    
    console.log('Loading trend for property:', property.id);
    
    try {
        // Prepare data for forecast using property dataset attributes
        const forecastData = {
            // Use the field names that ml_simple.php expects
            area: property.Area || 100,
            property_type: (property.Classification || 'residential').toLowerCase(),
            property_kind: (property.Kind_of_Property || 'land').toLowerCase(),
            existing_unit_value: property.unit_value || 0,
            months_ahead: 12
        };
        
        console.log('Sending forecast data:', forecastData);
        
        // Make AJAX request to get forecast
        const response = await fetch('ml_simple.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(forecastData)
        });
        
        const data = await response.json();
        console.log('Forecast response:', data);
        
        if (data.success) {
            const forecastValue = parseFloat(data.unit_value_forecast || data.forecast_value);
            const currentValue = parseFloat(property.unit_value) || 0;
            
            console.log('Forecast calculation:', {
                forecastValue: forecastValue,
                currentValue: currentValue,
                propertyUnitValue: property.unit_value,
                dataCurrentValue: data.current_value,
                fullProperty: property
            });
            
            // Calculate percentage change
            let changePercent = 0;
            let trendClass = 'trend-stable';
            let trendIcon = 'fa-minus';
            let trendMessage = 'Stable';
            
            if (currentValue > 0) {
                changePercent = ((forecastValue - currentValue) / currentValue) * 100;
                
                if (changePercent > 5) {
                    trendClass = 'trend-up';
                    trendIcon = 'fa-arrow-up';
                    trendMessage = 'High';
                } else if (changePercent < -5) {
                    trendClass = 'trend-down';
                    trendIcon = 'fa-arrow-down';
                    trendMessage = 'Low';
                } else {
                    trendClass = 'trend-stable';
                    trendIcon = 'fa-minus';
                    trendMessage = 'Stable';
                }
            }
            
            trendDiv.innerHTML = `
                <div class="${trendClass}">
                    <i class="fas ${trendIcon}"></i> ${trendMessage}
                </div>
                <div class="trend-percentage">
                    ${changePercent > 0 ? '+' : ''}${changePercent.toFixed(1)}%
                </div>
                <div class="trend-message">
                    ${changePercent > 0 ? 'Property values are high' : 
                      changePercent < 0 ? 'Property values are low' : 
                      'Property values are stable'}
                </div>
            `;
        } else {
            console.log('Forecast failed:', data.error);
            trendDiv.innerHTML = `
                <div class="trend-stable">
                    <i class="fas fa-question"></i> No Data
                </div>
            `;
        }
    } catch (error) {
        console.error('Error loading forecast:', error);
        trendDiv.innerHTML = `
            <div class="trend-stable">
                <i class="fas fa-exclamation-triangle"></i> Error
            </div>
        `;
    }
}

// Show property modal (placeholder function)
function showPropertyModal(property) {
    console.log('Property modal clicked:', property);
    // You can implement modal functionality here if needed
    alert('Property: ' + property.Property_Identification_No);
}

</script>

</body>
</html>