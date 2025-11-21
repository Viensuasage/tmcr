<?php
require 'includes/simple_session.php';
require 'db_connect.php';
require 'includes/revision_integration.php';

// Clear any error messages from other pages when this page loads
if (isset($_SESSION['error']) && !strpos($_SERVER['REQUEST_URI'], 'assessment_management.php')) {
    unset($_SESSION['error']);
}

// Allow superadmin and admin to access
if (!isLoggedIn() || !in_array(getUserRole(), ['superadmin', 'admin'])) {
    header("Location: index.php");
    exit;
}

// Handle deletion - DISABLED
/*
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    
    // Get owner data before deletion to clean up related records
    $oldOwnerData = $pdo->prepare("SELECT TDN FROM owner WHERE owner_id = ?");
    $oldOwnerData->execute([$delete_id]);
    $oldOwner = $oldOwnerData->fetch(PDO::FETCH_ASSOC);
    
    // Delete the owner
    $stmt = $pdo->prepare("DELETE FROM owner WHERE owner_id = ?");
    $stmt->execute([$delete_id]);
    
    // Also clean up pending_registrations if owner had a TDN
    if ($oldOwner && !empty($oldOwner['TDN'])) {
        $stmt2 = $pdo->prepare("DELETE FROM pending_registrations WHERE tdn = ? AND status = 'approved'");
        $stmt2->execute([$oldOwner['TDN']]);
    }
    
    $_SESSION['message'] = "owner deleted successfully!";
    header("Location: owner_management.php");
    exit;
}
*/

// Handle TDN update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'update_tdn') {
    $owner_id = $_POST['owner_id'] ?? '';
    $tdn = $_POST['tdn'] ?? '';
    
    if ($owner_id && $tdn) {
        try {
            // Get old owner data for revision tracking
            $oldOwnerData = $pdo->prepare("SELECT * FROM owner WHERE owner_id = ?");
            $oldOwnerData->execute([$owner_id]);
            $oldOwner = $oldOwnerData->fetch(PDO::FETCH_ASSOC);
            
            // Update the owner's TDN
            $stmt = $pdo->prepare("UPDATE owner SET TDN = ? WHERE owner_id = ?");
            $stmt->execute([$tdn, $owner_id]);
            
            // Also update the property table TDN for this owner
            $stmt2 = $pdo->prepare("UPDATE property SET TDN = ? WHERE Owner_ID = ?");
            $stmt2->execute([$tdn, $owner_id]);
            
            // Also update pending_registrations table if it exists
            // First get the old TDN to find the records to update
            $old_tdn = $oldOwner['TDN'];
            if (!empty($old_tdn)) {
                $stmt3 = $pdo->prepare("UPDATE pending_registrations SET tdn = ? WHERE tdn = ? AND status = 'approved'");
                $stmt3->execute([$tdn, $old_tdn]);
            }
            
            // Get updated owner data for revision tracking
            $newOwnerData = $pdo->prepare("SELECT * FROM owner WHERE owner_id = ?");
            $newOwnerData->execute([$owner_id]);
            $newOwner = $newOwnerData->fetch(PDO::FETCH_ASSOC);
            
            // Track owner change
            trackOwnerChange('update', $owner_id, $oldOwner, $newOwner, 'Owner TDN updated');
            
            $_SESSION['message'] = "TDN updated successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error updating TDN: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Invalid data provided for TDN update.";
    }
    
    header("Location: owner_management.php");
    exit;
}

// Search functionality
$search = $_GET['search'] ?? '';
$searchQuery = "%$search%";


// Pagination settings
$records_per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;



// Get total count for pagination - GROUP BY NAME AND ADDRESS
if (!empty($search)) {
    // Check if search is for owner name (first, middle, or last name)
    $isNameSearch = preg_match('/^[a-zA-Z\s]+$/', trim($search));
    
    if ($isNameSearch) {
        // For name searches, group by name AND address to count unique name+address combinations (normalized)
        $count_stmt = $pdo->prepare("
            SELECT COUNT(*) as total FROM (
                SELECT 1 FROM owner o
                LEFT JOIN pending_registrations pr ON (
                    (o.TDN IS NOT NULL AND o.TDN != '' AND BINARY o.TDN = BINARY pr.tdn) OR
                    (o.TDN IS NULL OR o.TDN = '') AND BINARY o.Fname = BINARY pr.fname AND BINARY o.Lname = BINARY pr.lname
                ) AND pr.status = 'approved'
                WHERE o.owner_id > 0 AND (o.Fname LIKE ? OR o.Mname LIKE ? OR o.Lname LIKE ?)
                GROUP BY LOWER(TRIM(o.Fname)), 
                         LOWER(TRIM(COALESCE(o.Mname, ''))), 
                         LOWER(TRIM(o.Lname)), 
                         LOWER(TRIM(COALESCE(pr.barangay_text, ''))),
                         LOWER(TRIM(COALESCE(pr.city_text, '')))
            ) as subquery
        ");
        // Use positional parameters (?) for repeated values - more reliable with MySQL PDO
        $searchValue = $searchQuery; // searchQuery already has % wildcards
        $count_stmt->execute([$searchValue, $searchValue, $searchValue]);
    } else {
        // For other searches (PIN, TDN, etc.), count from multiple tables - group by name AND address (normalized)
        // Use positional parameters (?) to avoid binding issues when same value appears multiple times
        $count_stmt = $pdo->prepare("
            SELECT COUNT(*) as total FROM (
                SELECT 1 FROM owner o
                LEFT JOIN property p ON o.owner_id = p.Owner_ID
                LEFT JOIN pending_registrations pr ON (
                    (o.TDN IS NOT NULL AND o.TDN != '' AND BINARY o.TDN = BINARY pr.tdn) OR
                    (o.TDN IS NULL OR o.TDN = '') AND BINARY o.Fname = BINARY pr.fname AND BINARY o.Lname = BINARY pr.lname
                ) AND pr.status = 'approved'
                WHERE o.owner_id > 0 AND (o.Fname LIKE ? OR o.Mname LIKE ? OR o.Lname LIKE ? 
                OR o.Address LIKE ? OR o.TDN LIKE ? OR o.PIN LIKE ?
                OR p.Property_Identification_No LIKE ? OR p.Lot_No LIKE ? OR p.Title_No LIKE ?
                OR pr.tdn LIKE ? OR pr.pin LIKE ?)
                GROUP BY LOWER(TRIM(o.Fname)), 
                         LOWER(TRIM(COALESCE(o.Mname, ''))), 
                         LOWER(TRIM(o.Lname)), 
                         LOWER(TRIM(COALESCE(pr.barangay_text, ''))),
                         LOWER(TRIM(COALESCE(pr.city_text, '')))
            ) as subquery
        ");
        // Pass the same searchQuery value for all 11 occurrences
        $searchValue = $searchQuery; // searchQuery already has % wildcards
        $count_stmt->execute([$searchValue, $searchValue, $searchValue, $searchValue, $searchValue, $searchValue, 
                              $searchValue, $searchValue, $searchValue, $searchValue, $searchValue]);
    }
} else {
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) as total FROM (
            SELECT 1 FROM owner o
            LEFT JOIN pending_registrations pr ON (
                (o.TDN IS NOT NULL AND o.TDN != '' AND BINARY o.TDN = BINARY pr.tdn) OR
                (o.TDN IS NULL OR o.TDN = '') AND BINARY o.Fname = BINARY pr.fname AND BINARY o.Lname = BINARY pr.lname
            ) AND pr.status = 'approved'
            WHERE o.owner_id > 0
            GROUP BY LOWER(TRIM(o.Fname)), 
                     LOWER(TRIM(COALESCE(o.Mname, ''))), 
                     LOWER(TRIM(o.Lname)), 
                     LOWER(TRIM(COALESCE(pr.barangay_text, ''))),
                     LOWER(TRIM(COALESCE(pr.city_text, '')))
        ) as subquery
    ");
    $count_stmt->execute();
}
$total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Ensure page is within valid range
if ($page < 1) $page = 1;
if ($page > $total_pages) $page = $total_pages;

function computeOwnerPropertyCount(PDO $pdo, $ownerId) {
    try {
        // Simply count all properties for this owner from the property table
        // This includes both original properties and approved registrations (which are transferred here)
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE Owner_ID = ?");
        $stmt->execute([$ownerId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return (int)$result['count'];

    } catch (PDOException $e) {
        error_log('Error computing property count for owner ' . $ownerId . ': ' . $e->getMessage());
        return 0;
    }
}

function getOwnerCoOwners(PDO $pdo, $ownerId, $ownerTDN, $ownerFname, $ownerLname) {
    try {
        // Handle both single owner_id and comma-separated list of owner IDs
        $owner_ids = is_string($ownerId) && strpos($ownerId, ',') !== false 
            ? explode(',', $ownerId) 
            : [$ownerId];
        
        $all_co_owners = [];
        
        foreach ($owner_ids as $single_owner_id) {
            // Get all properties for this owner
            $properties_stmt = $pdo->prepare("SELECT TDN, PIN FROM property WHERE Owner_ID = ?");
            $properties_stmt->execute([trim($single_owner_id)]);
            $properties = $properties_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($properties as $property) {
                // Find co-owners for this specific property (TDN + PIN combination)
                $co_stmt = $pdo->prepare("
                    SELECT DISTINCT co.lname, co.fname, co.mname
                    FROM pending_registrations pr
                    LEFT JOIN co_owners co ON pr.id = co.registration_id
                    WHERE pr.status = 'approved' 
                    AND (
                        (pr.tdn IS NOT NULL AND pr.tdn != '' AND BINARY pr.tdn = BINARY ? AND pr.pin IS NOT NULL AND pr.pin != '' AND BINARY pr.pin = BINARY ?) OR
                        (pr.tdn IS NOT NULL AND pr.tdn != '' AND BINARY pr.tdn = BINARY ?)
                    )
                    AND co.fname IS NOT NULL AND co.fname != '' AND co.lname IS NOT NULL AND co.lname != ''
                ");
                $co_stmt->execute([$property['TDN'], $property['PIN'], $property['TDN']]);
                $co_owners = $co_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($co_owners as $co_owner) {
                    $name = trim($co_owner['lname'] . ', ' . $co_owner['fname'] . ' ' . ($co_owner['mname'] ?? ''));
                    if (!in_array($name, $all_co_owners)) {
                        $all_co_owners[] = $name;
                    }
                }
            }
        }
        
        return implode('; ', $all_co_owners);
        
    } catch (PDOException $e) {
        error_log('Error getting co-owners for owner ' . $ownerId . ': ' . $e->getMessage());
        return '';
    }
}

// Get paginated data with co-owner information - CONSOLIDATED BY NAME AND ADDRESS
if (!empty($search)) {
    // Check if search is for owner name (first, middle, or last name)
    $isNameSearch = preg_match('/^[a-zA-Z\s]+$/', trim($search));
    
    // Enhanced search query to include all necessary data - GROUP BY NAME AND ADDRESS (NORMALIZED)
    $stmt = $pdo->prepare("
        SELECT 
            MIN(o.owner_id) as owner_id,
            MAX(o.Fname) as Fname,
            MAX(o.Mname) as Mname,
            MAX(o.Lname) as Lname,
            MAX(o.Address) as Address,
            GROUP_CONCAT(DISTINCT o.TDN SEPARATOR '; ') as TDN,
            GROUP_CONCAT(DISTINCT o.PIN SEPARATOR '; ') as PIN,
            GROUP_CONCAT(DISTINCT o.Contact SEPARATOR '; ') as Contact,
            GROUP_CONCAT(DISTINCT pr.email SEPARATOR '; ') as pending_email,
            GROUP_CONCAT(DISTINCT pr.region_text SEPARATOR '; ') as region_text,
            GROUP_CONCAT(DISTINCT pr.province_text SEPARATOR '; ') as province_text,
            GROUP_CONCAT(DISTINCT pr.city_text SEPARATOR '; ') as city_text,
            GROUP_CONCAT(DISTINCT pr.barangay_text SEPARATOR '; ') as barangay_text,
            GROUP_CONCAT(DISTINCT pr.street_address SEPARATOR '; ') as street_address,
            GROUP_CONCAT(DISTINCT p.location SEPARATOR '; ') as property_address,
            GROUP_CONCAT(DISTINCT p.Barangay SEPARATOR '; ') as property_barangay,
            COUNT(DISTINCT p.Property_ID) as property_count,
            GROUP_CONCAT(DISTINCT o.owner_id SEPARATOR ',') as all_owner_ids
        FROM owner o
        LEFT JOIN pending_registrations pr ON (
            (o.TDN IS NOT NULL AND o.TDN != '' AND BINARY o.TDN = BINARY pr.tdn) OR
            (o.TDN IS NULL OR o.TDN = '') AND BINARY o.Fname = BINARY pr.fname AND BINARY o.Lname = BINARY pr.lname
        ) AND pr.status = 'approved'
        LEFT JOIN property p ON o.owner_id = p.Owner_ID
        WHERE o.owner_id > 0 AND (
            o.Fname LIKE ? OR o.Mname LIKE ? OR o.Lname LIKE ?
            OR o.Address LIKE ? OR o.TDN LIKE ? OR o.PIN LIKE ?
            OR p.Property_Identification_No LIKE ? OR p.Lot_No LIKE ? OR p.Title_No LIKE ?
            OR pr.tdn LIKE ? OR pr.pin LIKE ?
        )
        GROUP BY LOWER(TRIM(o.Fname)), 
                 LOWER(TRIM(COALESCE(o.Mname, ''))), 
                 LOWER(TRIM(o.Lname)), 
                 LOWER(TRIM(COALESCE(pr.barangay_text, ''))),
                 LOWER(TRIM(COALESCE(pr.city_text, '')))
        ORDER BY MIN(o.owner_id) DESC
        LIMIT " . (int)$records_per_page . " OFFSET " . (int)$offset . "
    ");
    // Bind all 11 search parameters (LIMIT/OFFSET are now literals for server compatibility)
    for ($i = 1; $i <= 11; $i++) {
        $stmt->bindValue($i, $searchQuery, PDO::PARAM_STR);
    }
    $stmt->execute();
} else {
    // Enhanced main query to include all necessary data - GROUP BY NAME AND ADDRESS (NORMALIZED)
    $stmt = $pdo->prepare("
        SELECT 
            MIN(o.owner_id) as owner_id,
            MAX(o.Fname) as Fname,
            MAX(o.Mname) as Mname,
            MAX(o.Lname) as Lname,
            MAX(o.Address) as Address,
            GROUP_CONCAT(DISTINCT o.TDN SEPARATOR '; ') as TDN,
            GROUP_CONCAT(DISTINCT o.PIN SEPARATOR '; ') as PIN,
            GROUP_CONCAT(DISTINCT o.Contact SEPARATOR '; ') as Contact,
            GROUP_CONCAT(DISTINCT pr.email SEPARATOR '; ') as pending_email,
            GROUP_CONCAT(DISTINCT pr.region_text SEPARATOR '; ') as region_text,
            GROUP_CONCAT(DISTINCT pr.province_text SEPARATOR '; ') as province_text,
            GROUP_CONCAT(DISTINCT pr.city_text SEPARATOR '; ') as city_text,
            GROUP_CONCAT(DISTINCT pr.barangay_text SEPARATOR '; ') as barangay_text,
            GROUP_CONCAT(DISTINCT pr.street_address SEPARATOR '; ') as street_address,
            GROUP_CONCAT(DISTINCT p.location SEPARATOR '; ') as property_address,
            GROUP_CONCAT(DISTINCT p.Barangay SEPARATOR '; ') as property_barangay,
            COUNT(DISTINCT p.Property_ID) as property_count,
            GROUP_CONCAT(DISTINCT o.owner_id SEPARATOR ',') as all_owner_ids
        FROM owner o
        LEFT JOIN pending_registrations pr ON (
            (o.TDN IS NOT NULL AND o.TDN != '' AND BINARY o.TDN = BINARY pr.tdn) OR
            (o.TDN IS NULL OR o.TDN = '') AND BINARY o.Fname = BINARY pr.fname AND BINARY o.Lname = BINARY pr.lname
        ) AND pr.status = 'approved'
        LEFT JOIN property p ON o.owner_id = p.Owner_ID
        WHERE o.owner_id > 0
        GROUP BY LOWER(TRIM(o.Fname)), 
                 LOWER(TRIM(COALESCE(o.Mname, ''))), 
                 LOWER(TRIM(o.Lname)), 
                 LOWER(TRIM(COALESCE(pr.barangay_text, ''))),
                 LOWER(TRIM(COALESCE(pr.city_text, '')))
        ORDER BY MIN(o.owner_id) DESC
        LIMIT " . (int)$records_per_page . " OFFSET " . (int)$offset . "
    ");
    $stmt->execute();
}

$owners = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Compute accurate property counts for each consolidated owner record
foreach ($owners as &$ownerRow) {
    if (!isset($ownerRow['all_owner_ids'])) {
        $ownerRow['property_count'] = 0;
        continue;
    }
    
    // Get all owner IDs for this consolidated record
    $owner_ids = explode(',', $ownerRow['all_owner_ids']);
    $total_properties = 0;
    
    foreach ($owner_ids as $owner_id) {
        $total_properties += computeOwnerPropertyCount($pdo, $owner_id);
    }
    
    $ownerRow['property_count'] = $total_properties;
}
unset($ownerRow);

// Debug: Check if consolidation is working
if (empty($search)) {
    $debug_stmt = $pdo->prepare("SELECT Fname, Lname, COUNT(*) as count FROM owner GROUP BY Fname, Lname HAVING COUNT(*) > 1");
    $debug_stmt->execute();
    $duplicates = $debug_stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($duplicates)) {
        error_log("Found duplicate names: " . json_encode($duplicates));
    }
}



// Set page title for the header
$page_title = "Property Owner Management";

// Function to get barangay name from code
function getBarangayName($code) {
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
    
    return $barangayMapping[$code] ?? $code;
}
?>

<?php include 'includes/header.php'; ?>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

<style>
/* Co-Owners styling */
.badge-info {
    background-color: #17a2b8;
    color: white;
    font-size: 0.85rem;
    padding: 0.4rem 0.6rem;
    border-radius: 0.25rem;
    white-space: normal;
    word-wrap: break-word;
    max-width: 200px;
    display: inline-block;
}

.badge-info i {
    margin-right: 0.3rem;
}

/* Table responsive adjustments */
@media (max-width: 1200px) {
    .table th, .table td {
        font-size: 0.9rem;
        padding: 0.5rem;
    }
    
    .badge-info {
        font-size: 0.8rem;
        padding: 0.3rem 0.5rem;
        max-width: 150px;
    }
}

@media (max-width: 768px) {
    .table-responsive {
        font-size: 0.8rem;
    }
    
    .badge-info {
        font-size: 0.75rem;
        padding: 0.25rem 0.4rem;
        max-width: 120px;
    }
}

/* Name search highlighting */
.name-search-result {
    background-color: #f8f9fa;
    border-left: 4px solid #007bff;
}

.name-search-result:hover {
    background-color: #e9ecef;
}

.search-tips {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 0.25rem;
    padding: 0.5rem;
    margin-top: 0.5rem;
}

/* Blue Raspberry table headers */
.table thead {
    background: linear-gradient(135deg, #00BFFF 0%, #1E90FF 50%, #4169E1 100%) !important;
    box-shadow: 0 4px 15px rgba(0, 191, 255, 0.3);
}

.table thead th {
    color: white !important;
    font-weight: 700 !important;
    border: none !important;
    padding: 20px 15px !important;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    font-size: 14px;
    letter-spacing: 0.5px;
}

/* Enhanced table body styling */
.table tbody tr {
    transition: all 0.3s ease;
}

.table tbody tr:hover {
    background-color: #f0f8ff !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0, 191, 255, 0.2);
}

.table tbody td {
    padding: 15px;
    vertical-align: middle;
    border-color: #e3f2fd;
}

/* Global search button styling */
.btn[type="submit"]:has(.fas.fa-search),
.btn:has(.fas.fa-search),
button:has(.fas.fa-search) {
    background-color: #007bff !important;
    border-color: #007bff !important;
    color: white !important;
    border-radius: 6px;
    padding: 8px 16px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn[type="submit"]:has(.fas.fa-search):hover,
.btn:has(.fas.fa-search):hover,
button:has(.fas.fa-search):hover {
    background-color: #0056b3 !important;
    border-color: #0056b3 !important;
    color: white !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 123, 255, 0.3);
}

.btn[type="submit"]:has(.fas.fa-search) i,
.btn:has(.fas.fa-search) i,
button:has(.fas.fa-search) i {
    color: white !important;
    font-size: 1rem;
}

/* Global add button styling */
.btn-success:has(.fas.fa-plus),
.btn-success:has(.fas.fa-plus-circle),
.btn-success:has(.fas.fa-user-plus),
.btn-primary:has(.fas.fa-plus),
.btn-primary:has(.fas.fa-plus-circle),
.btn-primary:has(.fas.fa-user-plus),
a.btn-success:has(.fas.fa-plus),
a.btn-success:has(.fas.fa-plus-circle),
a.btn-success:has(.fas.fa-user-plus),
a.btn-primary:has(.fas.fa-plus),
a.btn-primary:has(.fas.fa-plus-circle),
a.btn-primary:has(.fas.fa-user-plus) {
    background-color: #28a745 !important;
    border-color: #28a745 !important;
    color: white !important;
    border-radius: 6px;
    padding: 8px 16px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-success:has(.fas.fa-plus):hover,
.btn-success:has(.fas.fa-plus-circle):hover,
.btn-success:has(.fas.fa-user-plus):hover,
.btn-primary:has(.fas.fa-plus):hover,
.btn-primary:has(.fas.fa-plus-circle):hover,
.btn-primary:has(.fas.fa-user-plus):hover,
a.btn-success:has(.fas.fa-plus):hover,
a.btn-success:has(.fas.fa-plus-circle):hover,
a.btn-success:has(.fas.fa-user-plus):hover,
a.btn-primary:has(.fas.fa-plus):hover,
a.btn-primary:has(.fas.fa-plus-circle):hover,
a.btn-primary:has(.fas.fa-user-plus):hover {
    background-color: #218838 !important;
    border-color: #218838 !important;
    color: white !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
}

.btn-success:has(.fas.fa-plus) i,
.btn-success:has(.fas.fa-plus-circle) i,
.btn-success:has(.fas.fa-user-plus) i,
.btn-primary:has(.fas.fa-plus) i,
.btn-primary:has(.fas.fa-plus-circle) i,
.btn-primary:has(.fas.fa-user-plus) i,
a.btn-success:has(.fas.fa-plus) i,
a.btn-success:has(.fas.fa-plus-circle) i,
a.btn-success:has(.fas.fa-user-plus) i,
a.btn-primary:has(.fas.fa-plus) i,
a.btn-primary:has(.fas.fa-plus-circle) i,
a.btn-primary:has(.fas.fa-user-plus) i {
    color: white !important;
    font-size: 1rem;
}

/* Delete button styling - dark icon only */
.delete-btn {
    background-color: transparent !important;
    border-color: transparent !important;
    color: #333 !important;
    font-weight: 600;
    transition: all 0.3s ease;
    border-radius: 0;
    padding: 8px;
    font-size: 0;
    box-shadow: none !important;
}

.delete-btn:hover {
    background-color: transparent !important;
    border-color: transparent !important;
    color: #333 !important;
    transform: translateY(-1px);
    box-shadow: none !important;
}

.delete-btn i {
    color: #333 !important;
    font-size: 1.2rem;
    margin-right: 0;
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
          <h1><?php echo $page_title; ?></h1>
          <?php if (empty($search)): ?>
          <small class="text-muted">Total unique owners: <?php echo count($owners); ?> | Cache: <?php echo time(); ?></small>
          <?php endif; ?>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Registered Property Owners <small class="text-muted">(Consolidated by name)</small></h3>
            </div>
            <div class="card-body">
              
              <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success alert-dismissible">
                  <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                  <h5><i class="icon fas fa-check"></i> Success!</h5>
                  <?= $_SESSION['message'] ?>
                  <?php unset($_SESSION['message']); ?>
                </div>
              <?php endif; ?>
              
              <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible">
                  <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                  <h5><i class="icon fas fa-ban"></i> Error!</h5>
                  <?= $_SESSION['error'] ?>
                  <?php unset($_SESSION['error']); ?>
                </div>
              <?php endif; ?>

            <!-- Search Bar -->
            <form method="get" class="search-bar mb-3">
              <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="Search by owner name, TDN, PIN, or property details..." value="<?= htmlspecialchars($search); ?>" required>
                <div class="input-group-append">
                  <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                </div>
                <?php if (!empty($search)): ?>
                <div class="input-group-append">
                  <a href="owner_management.php" class="btn btn-outline-secondary"><i class="fas fa-times"></i> Clear</a>
                </div>
                <?php endif; ?>
              </div>
              <small class="form-text text-muted">
                <i class="fas fa-info-circle"></i> 
                <strong>Search Tips:</strong> 
                • All owners are consolidated by name - each owner appears only once
                • Click on owner name to see ALL properties registered under that name
                • Search by TDN, PIN, or property details to find specific properties
                • Multiple addresses are shown separated by semicolons
                <?php if (!empty($search)): ?>
                <br><strong>Current Search:</strong> "<?= htmlspecialchars($search); ?>" (<?= count($owners); ?> results found)
                <?php endif; ?>
              </small>
            </form>

            <?php 
            // Check if this is a name search
            $isNameSearch = !empty($search) && preg_match('/^[a-zA-Z\s]+$/', trim($search));
            ?>
            
            <?php if ($isNameSearch): ?>
              <div class="alert alert-info mb-3">
                <i class="fas fa-user"></i> 
                <strong>Name Search Results:</strong> 
                Showing ALL properties registered under the name "<?= htmlspecialchars($search) ?>" 
                (<?= count($owners) ?> property records found)
              </div>
            <?php endif; ?>
            
            <div class="table-responsive">
              <table class="table table-bordered table-hover">
                <thead>
                  <tr>
                    <th>Owner Name</th>
                    <th>Email</th>
                    <th>TDN</th>
                    <th>Address</th>
                    <th>Co-Owners</th>
                    <th>Properties</th>
                  </tr>
                </thead>
                <tbody>
                <?php if (count($owners) > 0): ?>
                  <?php foreach ($owners as $row): 
                    // Format TDN for display - show only the FIRST TDN (first record of ownership)
                    $tdn = $row['TDN'];
                    $formatted_tdn = '';
                    
                    if (!empty($tdn)) {
                        // Split multiple TDNs if they exist, but only take the first one
                        $tdn_array = array_filter(array_unique(explode('; ', $tdn)));
                        $single_tdn = reset($tdn_array); // Get the first TDN only
                        
                        // Handle different TDN formats
                        if (strlen($single_tdn) == 12 && !strpos($single_tdn, '-')) {
                            // Format: YYYY-XXX-NNNNN (e.g., 2019-001-12345)
                            $formatted_tdn = substr($single_tdn, 0, 4) . '-' . substr($single_tdn, 4, 3) . '-' . substr($single_tdn, 7, 5);
                        } elseif (strpos($single_tdn, '-') !== false) {
                            // Already formatted with dashes
                            $formatted_tdn = $single_tdn;
                        } else {
                            // Other formats - display as is
                            $formatted_tdn = $single_tdn;
                        }
                    } else {
                        $formatted_tdn = '<span class="text-muted">Not assigned</span>';
                    }
                    
                    // Format PIN for display - matching add_owner.php format: 144-DD-BBB-SS-PPP
                    $pin = $row['PIN'];
                    $formatted_pin = $pin; // Keep original format as stored in database
                    
                    // If PIN is stored without dashes, format it to match display format
                    if (strlen($pin) >= 11 && !strpos($pin, '-')) {
                        $formatted_pin = substr($pin, 0, 3) . '-' . 
                                        substr($pin, 3, 2) . '-' . 
                                        substr($pin, 5, 3) . '-' . 
                                        substr($pin, 8, 2) . '-' . 
                                        substr($pin, 10);
                    }
                  ?>
                    <tr class="<?= $isNameSearch ? 'name-search-result' : '' ?>">
                      <td>
                        <button type="button" class="btn btn-link p-0 text-primary fw-bold" 
                                onclick="showOwnerProperties('<?= $row['all_owner_ids'] ?? $row['owner_id'] ?>', '<?= htmlspecialchars(trim($row['Lname'] . ', ' . $row['Fname'] . ' ' . ($row['Mname'] ?? ''))) ?>')"
                                title="Click to view all properties for this owner">
                          <?= htmlspecialchars(trim($row['Lname'] . ', ' . $row['Fname'] . ' ' . ($row['Mname'] ?? ''))); ?>
                        </button>
                      </td>
                      <td><?php 
                        // Clean up email/contact display - remove leading semicolons
                        $contact_display = $row['Contact'] ?: ($row['pending_email'] ?? '');
                        $contact_display = trim($contact_display);
                        // Remove leading semicolon and space if present
                        $contact_display = ltrim($contact_display, '; ');
                        echo htmlspecialchars($contact_display ?: 'N/A'); 
                      ?></td>
                      <td><?= $formatted_tdn; ?></td>
                      <td><?php 
                        // Build complete address - prioritize readable addresses
                        $address_parts = [];
                        
                        // First try pending registration data (most likely to have readable addresses)
                        // Clean up GROUP_CONCAT results (remove leading/trailing semicolons)
                        $street = trim($row['street_address'] ?? '', '; ');
                        $barangay = trim($row['barangay_text'] ?? '', '; ');
                        $city = trim($row['city_text'] ?? '', '; ');
                        $province = trim($row['province_text'] ?? '', '; ');
                        
                        if (!empty($street)) {
                            $address_parts[] = $street;
                        }
                        
                        if (!empty($barangay)) {
                            $address_parts[] = $barangay;
                        }
                        
                        if (!empty($city)) {
                            $address_parts[] = $city;
                        } else {
                            $address_parts[] = 'Bago City';
                        }
                        
                        if (!empty($province)) {
                            $address_parts[] = $province;
                        } else {
                            $address_parts[] = 'Negros Occidental';
                        }
                        
                        // If no pending registration data, use owner address
                        if (empty($address_parts) || (count($address_parts) == 2 && $address_parts[0] == 'Bago City' && $address_parts[1] == 'Negros Occidental')) {
                            if (!empty($row['Address'])) {
                                $address_parts = [$row['Address']];
                            } else {
                                $address_parts = ['Bago City, Negros Occidental'];
                            }
                        }
                        
                        $full_address = implode(', ', $address_parts);
                        echo htmlspecialchars($full_address);
                      ?></td>
                      <td>
                        <?php 
                        // Get co-owners using the new function that matches modal logic
                        // Use all_owner_ids for consolidated records
                        $owner_id_param = $row['all_owner_ids'] ?? $row['owner_id'];
                        $co_owners = getOwnerCoOwners($pdo, $owner_id_param, $row['TDN'], $row['Fname'], $row['Lname']);
                        $co_owners_clean = trim($co_owners);
                        
                        if (!empty($co_owners_clean)): ?>
                          <span class="badge badge-info">
                            <i class="fas fa-users"></i> <?= htmlspecialchars($co_owners_clean); ?>
                          </span>
                        <?php else: ?>
                          <span class="text-muted">None</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <span class="badge badge-primary">
                          <i class="fas fa-home"></i> <?= $row['property_count'] ?? 0 ?> Properties
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                                                    <?php else: ?>
                     <tr>
                       <td colspan="6" class="text-center">No owners found.</td>
                     </tr>
                   <?php endif; ?>
              </tbody>
            </table>
            </div>
            
            <!-- Pagination Controls -->
            <?php if ($total_pages > 1): ?>
            <div class="d-flex justify-content-between align-items-center mt-3">
              <div class="text-muted">
                Showing <?= ($offset + 1) ?> to <?= min($offset + $records_per_page, $total_records) ?> of <?= $total_records ?> entries
              </div>
              <nav aria-label="Page navigation">
                <ul class="pagination pagination-sm mb-0">
                  <!-- Previous Page -->
                  <?php if ($page > 1): ?>
                    <li class="page-item">
                      <a class="page-link" href="?page=<?= $page - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">
                        <i class="fas fa-chevron-left"></i> Previous
                      </a>
                    </li>
                  <?php else: ?>
                    <li class="page-item disabled">
                      <span class="page-link"><i class="fas fa-chevron-left"></i> Previous</span>
                    </li>
                  <?php endif; ?>
                  
                  <!-- Page Numbers -->
                  <?php
                  $start_page = max(1, $page - 2);
                  $end_page = min($total_pages, $page + 2);
                  
                  if ($start_page > 1): ?>
                    <li class="page-item">
                      <a class="page-link" href="?page=1<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">1</a>
                    </li>
                    <?php if ($start_page > 2): ?>
                      <li class="page-item disabled">
                        <span class="page-link">...</span>
                      </li>
                    <?php endif; ?>
                  <?php endif; ?>
                  
                  <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                      <a class="page-link" href="?page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"><?= $i ?></a>
                    </li>
                  <?php endfor; ?>
                  
                  <?php if ($end_page < $total_pages): ?>
                    <?php if ($end_page < $total_pages - 1): ?>
                      <li class="page-item disabled">
                        <span class="page-link">...</span>
                      </li>
                    <?php endif; ?>
                    <li class="page-item">
                      <a class="page-link" href="?page=<?= $total_pages ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"><?= $total_pages ?></a>
                    </li>
                  <?php endif; ?>
                  
                  <!-- Next Page -->
                  <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                      <a class="page-link" href="?page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">
                        Next <i class="fas fa-chevron-right"></i>
                      </a>
                    </li>
                  <?php else: ?>
                    <li class="page-item disabled">
                      <span class="page-link">Next <i class="fas fa-chevron-right"></i></span>
                    </li>
                  <?php endif; ?>
                </ul>
              </nav>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- Custom Delete Confirmation Modal -->
<div id="customDeleteModal" class="custom-modal" style="display: none;">
  <div class="custom-modal-overlay"></div>
  <div class="custom-modal-content">
    <div class="custom-modal-header">
      <div class="custom-modal-title">
        <i class="fas fa-exclamation-triangle"></i>
        <span>Confirm Deletion</span>
      </div>
      <button type="button" class="custom-modal-close" onclick="closeDeleteModal()">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="custom-modal-body">
      <div class="delete-icon-container">
        <div class="delete-icon-circle">
          <i class="fas fa-trash-alt"></i>
        </div>
      </div>
      <h4 class="delete-title">Delete Owner</h4>
      <p class="delete-message">Are you sure you want to delete this owner? This action cannot be undone and all associated data will be permanently removed.</p>
    </div>
    <div class="custom-modal-footer">
      <button type="button" class="btn-cancel" onclick="closeDeleteModal()">
        <i class="fas fa-times"></i>
        Cancel
      </button>
      <a href="#" id="confirmDeleteBtn" class="btn-delete">
        <i class="fas fa-trash"></i>
        Delete Owner
      </a>
    </div>
  </div>
</div>

<!-- Custom Modal Styles -->
<style>
.custom-modal {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
}

.custom-modal-overlay {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.6);
  backdrop-filter: blur(4px);
}

.custom-modal-content {
  position: relative;
  background: white;
  border-radius: 20px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  max-width: 450px;
  width: 90%;
  animation: modalSlideIn 0.3s ease-out;
  overflow: hidden;
}

@keyframes modalSlideIn {
  from {
    opacity: 0;
    transform: translateY(-50px) scale(0.9);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.custom-modal-header {
  background: linear-gradient(135deg, #87CEEB 0%, #B0E0E6 100%);
  color: #2c3e50;
  padding: 20px 25px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.custom-modal-title {
  display: flex;
  align-items: center;
  font-size: 18px;
  font-weight: 600;
}

.custom-modal-title i {
  margin-right: 10px;
  font-size: 20px;
}

.custom-modal-close {
  background: none;
  border: none;
  color: #2c3e50;
  font-size: 18px;
  cursor: pointer;
  padding: 5px;
  border-radius: 50%;
  width: 35px;
  height: 35px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background-color 0.2s;
}

.custom-modal-close:hover {
  background: rgba(44, 62, 80, 0.1);
}

.custom-modal-body {
  padding: 30px 25px;
  text-align: center;
}

.delete-icon-container {
  margin-bottom: 20px;
}

.delete-icon-circle {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  background: linear-gradient(135deg, #E6F3FF 0%, #CCE7FF 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto;
  border: 3px solid #87CEEB;
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0% {
    box-shadow: 0 0 0 0 rgba(135, 206, 235, 0.4);
  }
  70% {
    box-shadow: 0 0 0 10px rgba(135, 206, 235, 0);
  }
  100% {
    box-shadow: 0 0 0 0 rgba(135, 206, 235, 0);
  }
}

.delete-icon-circle i {
  font-size: 32px;
  color: #87CEEB;
}

.delete-title {
  color: #333;
  font-size: 24px;
  font-weight: 700;
  margin-bottom: 15px;
}

.delete-message {
  color: #666;
  font-size: 16px;
  line-height: 1.5;
  margin: 0;
}

.custom-modal-footer {
  padding: 20px 25px;
  background: #f8f9fa;
  display: flex;
  gap: 15px;
  justify-content: flex-end;
}

.btn-cancel, .btn-delete {
  padding: 12px 24px;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  transition: all 0.2s;
  border: none;
  cursor: pointer;
}

.btn-cancel {
  background: #6c757d;
  color: white;
}

.btn-cancel:hover {
  background: #5a6268;
  color: white;
  transform: translateY(-1px);
}

.btn-delete {
  background: #87CEEB;
  color: white;
}

.btn-delete:hover {
  background: #5F9EA0;
  color: white;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(135, 206, 235, 0.3);
}

/* Responsive design */
@media (max-width: 480px) {
  .custom-modal-content {
    width: 95%;
    margin: 20px;
  }
  
  .custom-modal-header,
  .custom-modal-body,
  .custom-modal-footer {
    padding: 20px;
  }
  
  .delete-title {
    font-size: 20px;
  }
  
  .delete-message {
    font-size: 14px;
  }
}

/* Clickable owner name styling */
.btn-link.p-0 {
  border: none;
  background: none;
  padding: 0;
  text-align: left;
  cursor: pointer;
}

.btn-link.p-0:hover {
  color: #0056b3 !important;
  text-decoration: underline !important;
}

.btn-link.p-0:focus {
  box-shadow: none;
  outline: 2px solid #0056b3;
  outline-offset: 2px;
}

/* Simple Modal Styling */
.table-striped tbody tr:nth-of-type(odd) {
    background-color: rgba(0, 0, 0, 0.02);
}
</style>

<!-- Real-time Updates -->
<script src="js/realtime_updates.js"></script>
<script>
    // Override refresh prompt for this page only
    if (typeof RealtimeUpdates !== 'undefined') {
        RealtimeUpdates.prototype.showRefreshPrompt = function () {
            console.log('Refresh prompt suppressed on owner_management.php');
        };
        RealtimeUpdates.prototype.showNotification = function () {
            console.log('Realtime notification suppressed on owner_management.php');
        };
    }

    // Set up real-time updates for owner management
    window.realtimeUpdates = new RealtimeUpdates({
        enabled: true,
        updateInterval: 15000 // 15 seconds
    });

    // Add callback for owner updates
    window.realtimeUpdates.onUpdate((type, data) => {
        if (type === 'revision_approved') {
            console.log('Owner data updated due to revision approval');
            // We silently log updates here to avoid showing the refresh banner
        }
    });
</script>

<!-- Additional scripts for this page -->
<script>
// Cache buster for JavaScript
console.log('Owner Management Script Loaded - Version 2.0 - ' + new Date().toISOString());
function confirmDelete(ownerId) {
  // Set the delete URL for the confirm button
  document.getElementById('confirmDeleteBtn').href = 'owner_management.php?delete_id=' + ownerId;
  
  // Show the custom modal
  document.getElementById('customDeleteModal').style.display = 'flex';
  
  // Prevent scrolling on body
  document.body.style.overflow = 'hidden';
  
  // Return false to prevent the default link behavior
  return false;
}

function closeDeleteModal() {
  // Hide the custom modal
  document.getElementById('customDeleteModal').style.display = 'none';
  
  // Restore scrolling on body
  document.body.style.overflow = 'auto';
}

// Close modal when clicking on overlay
document.addEventListener('DOMContentLoaded', function() {
  document.querySelector('.custom-modal-overlay').addEventListener('click', function() {
    closeDeleteModal();
  });
  
  // Close modal with Escape key
  document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
      closeDeleteModal();
    }
  });
});

// Function to generate TDN for existing owners
function generateTDNForOwner(ownerId, pin) {
  // Extract barangay code from PIN (assuming PIN format like 144-01-0021-85-937)
  var barangayCode = '';
  if (pin) {
    var pinParts = pin.split('-');
    if (pinParts.length >= 3) {
      barangayCode = pinParts[2]; // Third part is the barangay code (0021)
    }
  }
  
  // Prompt for 3-digit number
  var number = prompt('Enter 3-digit number for TDN generation:\nFormat will be: 2019-' + barangayCode + '-XXX', '001');
  
  if (number === null) {
    return; // User cancelled
  }
  
  // Validate input
  if (!number || number.length !== 3) {
    alert('Please enter exactly 3 digits.');
    return;
  }
  
  if (!/^\d{3}$/.test(number)) {
    alert('Please enter only numbers (0-9).');
    return;
  }
  
  // Generate TDN
  var generatedTDN = '2019-' + barangayCode + '-' + number;
  
  // Confirm with user
  if (confirm('Generated TDN: ' + generatedTDN + '\n\nDo you want to assign this TDN to this owner?')) {
    // Submit form to update TDN
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = 'owner_management.php';
    form.style.display = 'none';
    
    var ownerIdInput = document.createElement('input');
    ownerIdInput.type = 'hidden';
    ownerIdInput.name = 'owner_id';
    ownerIdInput.value = ownerId;
    
    var tdnInput = document.createElement('input');
    tdnInput.type = 'hidden';
    tdnInput.name = 'tdn';
    tdnInput.value = generatedTDN;
    
    var actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'update_tdn';
    
    form.appendChild(ownerIdInput);
    form.appendChild(tdnInput);
    form.appendChild(actionInput);
    
    document.body.appendChild(form);
    form.submit();
  }
}

// Function to show owner properties - handles multiple owner IDs for consolidated records
function showOwnerProperties(ownerId, ownerName) {
  console.log('showOwnerProperties called with:', ownerId, ownerName);
  console.log('Owner ID type:', typeof ownerId, 'Value:', ownerId);
  
  // Handle comma-separated owner IDs for consolidated records
  var ownerIdParam = encodeURIComponent(ownerId);
  
  // Create simple table modal
    fetch('./get_owner_properties_final.php?owner_id=' + ownerIdParam + '&t=' + Date.now())
    .then(response => response.json())
      .then(data => {
      if (data.success === false || !data.properties || data.properties.length === 0) {
        alert(data.message || 'No properties found for this owner');
          return;
        }
      
        if (data.success && data.properties && data.properties.length > 0) {
          // Dedupe properties by TDN; prefer entries with Unit_Value and approved registrations
          const rawProps = Array.isArray(data.properties) ? data.properties : [];
          const dedupMap = new Map();
          rawProps.forEach(function(p) {
            const key = (p && p.TDN && String(p.TDN).trim()) || (p && p.PIN ? ('PIN:' + p.PIN) : (p && p.Title_No ? ('TITLE:' + p.Title_No) : (p && p.Lot_No ? ('LOT:' + p.Lot_No) : JSON.stringify(p))));
            const existing = dedupMap.get(key);
            const existingHasUV = existing && existing.Unit_Value !== undefined && existing.Unit_Value !== null && String(existing.Unit_Value) !== '';
            const currentHasUV = p && p.Unit_Value !== undefined && p.Unit_Value !== null && String(p.Unit_Value) !== '';
            if (!existing) {
              dedupMap.set(key, p);
            } else if (!existingHasUV && currentHasUV) {
              dedupMap.set(key, p);
            } else if ((existing && existing.Source !== 'pending_registration') && (p && p.Source === 'pending_registration')) {
              dedupMap.set(key, p);
            }
          });
          const properties = Array.from(dedupMap.values());
          // Create card-style modal matching the screenshot
          const modal = document.createElement('div');
          modal.id = 'customPropertyModal';
          modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
          `;
          
          modal.innerHTML = `
            <div style="
              background: white;
              border-radius: 12px;
              max-width: 600px;
              width: 100%;
              max-height: 90%;
              overflow-y: auto;
              box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            ">
              <div style="
                background: #007bff;
                color: white;
                padding: 20px;
                border-radius: 12px 12px 0 0;
                display: flex;
                justify-content: space-between;
                align-items: center;
              ">
                <h5 style="margin: 0; display: flex; align-items: center; gap: 10px;">
                  <i class="fas fa-building"></i> 
                  <span>Properties for: ${ownerName}</span>
                  <span style="background: rgba(255,255,255,0.3); padding: 4px 12px; border-radius: 20px; font-size: 14px;">
                    ${properties.length} Properties
                  </span>
                </h5>
                <button onclick="document.getElementById('customPropertyModal').remove()" style="
                  background: none;
                  border: none;
                  color: white;
                  font-size: 28px;
                  cursor: pointer;
                  width: 30px;
                  height: 30px;
                  display: flex;
                  align-items: center;
                  justify-content: center;
                  line-height: 1;
                ">×</button>
              </div>
              <div style="padding: 30px;">
                ${properties.map((property, index) => `
                  <div style="
                    background: white;
                    border: 1px solid #e0e0e0;
                    border-radius: 8px;
                    margin-bottom: ${index < properties.length - 1 ? '20px' : '0'};
                    overflow: hidden;
                  ">
                    <div style="
                      background: #007bff;
                      color: white;
                      padding: 12px 20px;
                      display: flex;
                      justify-content: space-between;
                      align-items: center;
                    ">
                      <div style="display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-home"></i>
                        <strong>Property #${index + 1}</strong>
                      </div>
                      <span style="
                        background: rgba(255,255,255,0.2);
                        padding: 4px 12px;
                        border-radius: 20px;
                        font-size: 12px;
                      ">Active</span>
                    </div>
                    <div style="padding: 20px;">
                      ${(() => {
                        const identFields = [
                          property.TDN ? `<div><div style="font-size: 12px; color: #6c757d; margin-bottom: 4px;">TDN:</div><div style="color: #212529;">${property.TDN}</div></div>` : '',
                          property.PIN ? `<div><div style="font-size: 12px; color: #6c757d; margin-bottom: 4px;">PIN:</div><div style="color: #212529;">${property.PIN}</div></div>` : '',
                          property.Lot_No ? `<div><div style="font-size: 12px; color: #6c757d; margin-bottom: 4px;">Lot No:</div><div style="color: #212529;">${property.Lot_No}</div></div>` : '',
                          property.Title_No ? `<div><div style="font-size: 12px; color: #6c757d; margin-bottom: 4px;">Title No:</div><div style="color: #212529;">${property.Title_No}</div></div>` : ''
                        ].filter(f => f).join('');
                        
                        return identFields ? `
                      <div style="margin-bottom: 20px;">
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
                          <i class="fas fa-file-alt" style="color: #007bff;"></i>
                          <strong style="color: #495057;">Identification</strong>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-left: 28px;">
                          ${identFields}
                        </div>
                      </div>` : '';
                      })()}
                      
                      ${(() => {
                        const detailFields = [
                          (property.Property_Kind || property.Kind_of_Property) ? `<div><div style="font-size: 12px; color: #6c757d; margin-bottom: 4px;">Kind:</div><div style="color: #212529;">${property.Property_Kind || property.Kind_of_Property}</div></div>` : '',
                          property.Classification ? `<div><div style="font-size: 12px; color: #6c757d; margin-bottom: 4px;">Classification:</div><div style="color: #212529;">${property.Classification}</div></div>` : '',
                          property.Area ? `<div><div style="font-size: 12px; color: #6c757d; margin-bottom: 4px;">Area:</div><div style="color: #212529;">${property.Area}</div></div>` : '',
                          (property.Unit_Value && parseFloat(property.Unit_Value) > 0) ? `<div><div style="font-size: 12px; color: #6c757d; margin-bottom: 4px;">Unit Value:</div><div style="color: #212529;">₱${parseFloat(property.Unit_Value).toLocaleString('en-PH', {minimumFractionDigits: 2})}</div></div>` : ''
                        ].filter(f => f).join('');
                        
                        return detailFields ? `
                      <div style="margin-bottom: 20px;">
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
                          <i class="fas fa-home" style="color: #007bff;"></i>
                          <strong style="color: #495057;">Property Details</strong>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-left: 28px;">
                          ${detailFields}
                        </div>
                      </div>` : '';
                      })()}
                      
                      ${(() => {
                        const locationFields = [
                          property.Barangay ? `<div><div style="font-size: 12px; color: #6c757d; margin-bottom: 4px;">Barangay:</div><div style="color: #212529;">${property.Barangay}</div></div>` : '',
                          property.City ? `<div><div style="font-size: 12px; color: #6c757d; margin-bottom: 4px;">City:</div><div style="color: #212529;">${property.City}</div></div>` : ''
                        ].filter(f => f).join('');
                        
                        if (!locationFields && !property.Barangay && !property.City) {
                          locationFields = '<div><div style="font-size: 12px; color: #6c757d; margin-bottom: 4px;">City:</div><div style="color: #212529;">Bago City</div></div>';
                        }
                        
                        return locationFields ? `
                      <div style="margin-bottom: 20px;">
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
                          <i class="fas fa-map-marker-alt" style="color: #007bff;"></i>
                          <strong style="color: #495057;">Location</strong>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-left: 28px;">
                          ${locationFields}
                        </div>
                      </div>` : '';
                      })()}
                      
                      ${property.Co_Owners && property.Co_Owners.trim() !== '' ? `
                      <div style="margin-bottom: 20px;">
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
                          <i class="fas fa-users" style="color: #007bff;"></i>
                          <strong style="color: #495057;">Co-Owners</strong>
                        </div>
                        <div style="margin-left: 28px;">
                          <div style="background: #f0f8ff; padding: 12px; border-radius: 6px; border-left: 4px solid #007bff;">
                            <span style="color: #495057; font-size: 14px; line-height: 1.5;">${property.Co_Owners}</span>
                          </div>
                        </div>
                      </div>
                      ` : ''}
                      
                      <div>
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
                          <i class="fas fa-tag" style="color: #007bff;"></i>
                          <strong style="color: #495057;">Source:</strong>
                        </div>
                        <div style="margin-left: 28px;">
                          <span style="
                            background: #007bff;
                            color: white;
                            padding: 4px 12px;
                            border-radius: 4px;
                            font-size: 13px;
                          ">Direct Property</span>
                        </div>
                      </div>
                    </div>
                  </div>
                `).join('')}
              </div>
            </div>
          `;
          
          document.body.appendChild(modal);
          
          // Close modal when clicking outside
          modal.addEventListener('click', function(e) {
            if (e.target === modal) {
              modal.remove();
            }
          });
        }
      })
      .catch(error => {
        console.error('Error:', error);
        alert('Error loading properties. Please try again.');
  });
}

// Make function globally accessible
window.showOwnerProperties = showOwnerProperties;

</script>

</div> <!-- End content-wrapper -->
</div> <!-- End wrapper -->
</body>
<?php include 'includes/footer.php'; ?>