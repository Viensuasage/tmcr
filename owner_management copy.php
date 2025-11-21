<?php
require 'includes/simple_session.php';
require 'db_connect.php';

// Clear any error messages from other pages when this page loads
if (isset($_SESSION['error']) && !strpos($_SERVER['REQUEST_URI'], 'assessment_management.php')) {
    unset($_SESSION['error']);
}

// Allow superadmin, operator, and computer_operator to access (operators have full functionality except assessment level modifications)
if (!isLoggedIn() || !in_array(getUserRole(), ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

// Handle deletion
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    
    // Delete the owner
    $stmt = $pdo->prepare("DELETE FROM owner WHERE owner_id = ?");
    $stmt->execute([$delete_id]);
    
    $_SESSION['message'] = "owner deleted successfully!";
    header("Location: owner_management.php");
    exit;
}

// Handle TDN update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'update_tdn') {
    $owner_id = $_POST['owner_id'] ?? '';
    $tdn = $_POST['tdn'] ?? '';
    
    if ($owner_id && $tdn) {
        try {
            // Update the owner's TDN
            $stmt = $pdo->prepare("UPDATE owner SET TDN = ? WHERE owner_id = ?");
            $stmt->execute([$tdn, $owner_id]);
            
            // Also update the property table TDN for this owner
            $stmt2 = $pdo->prepare("UPDATE property SET TDN = ? WHERE Owner_ID = ?");
            $stmt2->execute([$tdn, $owner_id]);
            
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



// Get total count for pagination
if (!empty($search)) {
    // Check if search is for owner name (first, middle, or last name)
    $isNameSearch = preg_match('/^[a-zA-Z\s]+$/', trim($search));
    
    if ($isNameSearch) {
        // For name searches, group by name to count unique names
        $count_stmt = $pdo->prepare("SELECT COUNT(DISTINCT CONCAT(Fname, ' ', Mname, ' ', Lname)) as total FROM owner 
            WHERE Fname LIKE :search OR Mname LIKE :search OR Lname LIKE :search");
        $count_stmt->bindParam(':search', $searchQuery);
    } else {
        // For other searches (PIN, TDN, etc.), group by name to count unique names
        $count_stmt = $pdo->prepare("SELECT COUNT(DISTINCT CONCAT(Fname, ' ', Mname, ' ', Lname)) as total FROM owner 
            WHERE Fname LIKE :search OR Mname LIKE :search OR Lname LIKE :search 
            OR Address LIKE :search OR PIN LIKE :search OR Lot_No LIKE :search 
            OR Title_No LIKE :search OR TDN LIKE :search");
        $count_stmt->bindParam(':search', $searchQuery);
    }
} else {
    $count_stmt = $pdo->prepare("SELECT COUNT(DISTINCT CONCAT(Fname, ' ', Mname, ' ', Lname)) as total FROM owner");
}

$count_stmt->execute();
$total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Ensure page is within valid range
if ($page < 1) $page = 1;
if ($page > $total_pages) $page = $total_pages;

// Get paginated data with co-owner information
if (!empty($search)) {
    // Check if search is for owner name (first, middle, or last name)
    $isNameSearch = preg_match('/^[a-zA-Z\s]+$/', trim($search));
    
    if ($isNameSearch) {
        // For name searches, group by name to consolidate all properties under same name
        $stmt = $pdo->prepare("
            SELECT 
                MIN(o1.owner_id) as owner_id,
                o1.Fname,
                o1.Mname,
                o1.Lname,
                GROUP_CONCAT(DISTINCT o1.Address SEPARATOR '; ') as Address,
                GROUP_CONCAT(DISTINCT o1.TDN SEPARATOR '; ') as TDN,
                GROUP_CONCAT(DISTINCT o1.PIN SEPARATOR '; ') as PIN,
                GROUP_CONCAT(DISTINCT pr.email SEPARATOR '; ') as email,
                GROUP_CONCAT(DISTINCT pr.region_text SEPARATOR '; ') as region_text,
                GROUP_CONCAT(DISTINCT pr.province_text SEPARATOR '; ') as province_text,
                GROUP_CONCAT(DISTINCT pr.city_text SEPARATOR '; ') as city_text,
                GROUP_CONCAT(DISTINCT pr.barangay_text SEPARATOR '; ') as barangay_text,
                GROUP_CONCAT(DISTINCT pr.street_address SEPARATOR '; ') as street_address,
                COUNT(DISTINCT p.Property_ID) as property_count,
                GROUP_CONCAT(
                    DISTINCT CASE 
                        WHEN co.fname IS NOT NULL AND co.fname != '' AND co.lname IS NOT NULL AND co.lname != ''
                        THEN CONCAT(TRIM(co.lname), ', ', TRIM(co.fname), ' ', TRIM(COALESCE(co.mname, '')))
                        ELSE NULL
                    END
                    SEPARATOR '; '
                ) as co_owners
            FROM owner o1
            LEFT JOIN pending_registrations pr ON (
                (o1.TDN IS NOT NULL AND o1.TDN != '' AND CONVERT(o1.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) OR
                (o1.TDN IS NULL OR o1.TDN = '') AND CONVERT(o1.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.fname USING utf8mb4) COLLATE utf8mb4_general_ci AND CONVERT(o1.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.lname USING utf8mb4) COLLATE utf8mb4_general_ci
            ) AND pr.status COLLATE utf8mb4_general_ci = 'approved'
            LEFT JOIN property p ON o1.owner_id = p.Owner_ID
            LEFT JOIN co_owners co ON pr.id = co.registration_id
            WHERE o1.Fname LIKE :search OR o1.Mname LIKE :search OR o1.Lname LIKE :search
            GROUP BY o1.Fname, o1.Mname, o1.Lname
            ORDER BY o1.Lname COLLATE utf8mb4_general_ci ASC, o1.Fname COLLATE utf8mb4_general_ci ASC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindParam(':search', $searchQuery);
        $stmt->bindParam(':limit', $records_per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    } else {
        // For other searches (PIN, TDN, etc.), group by name to consolidate properties
        $stmt = $pdo->prepare("
            SELECT 
                MIN(o1.owner_id) as owner_id,
                o1.Fname,
                o1.Mname,
                o1.Lname,
                GROUP_CONCAT(DISTINCT o1.Address SEPARATOR '; ') as Address,
                GROUP_CONCAT(DISTINCT o1.TDN SEPARATOR '; ') as TDN,
                GROUP_CONCAT(DISTINCT o1.PIN SEPARATOR '; ') as PIN,
                GROUP_CONCAT(DISTINCT pr.email SEPARATOR '; ') as email,
                GROUP_CONCAT(DISTINCT pr.region_text SEPARATOR '; ') as region_text,
                GROUP_CONCAT(DISTINCT pr.province_text SEPARATOR '; ') as province_text,
                GROUP_CONCAT(DISTINCT pr.city_text SEPARATOR '; ') as city_text,
                GROUP_CONCAT(DISTINCT pr.barangay_text SEPARATOR '; ') as barangay_text,
                GROUP_CONCAT(DISTINCT pr.street_address SEPARATOR '; ') as street_address,
                COUNT(DISTINCT p.Property_ID) as property_count,
                GROUP_CONCAT(
                    DISTINCT CASE 
                        WHEN co.fname IS NOT NULL AND co.fname != '' AND co.lname IS NOT NULL AND co.lname != ''
                        THEN CONCAT(TRIM(co.lname), ', ', TRIM(co.fname), ' ', TRIM(COALESCE(co.mname, '')))
                        ELSE NULL
                    END
                    SEPARATOR '; '
                ) as co_owners
            FROM owner o1
            LEFT JOIN pending_registrations pr ON (
                (o1.TDN IS NOT NULL AND o1.TDN != '' AND CONVERT(o1.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) OR
                (o1.TDN IS NULL OR o1.TDN = '') AND CONVERT(o1.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.fname USING utf8mb4) COLLATE utf8mb4_general_ci AND CONVERT(o1.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.lname USING utf8mb4) COLLATE utf8mb4_general_ci
            ) AND pr.status COLLATE utf8mb4_general_ci = 'approved'
            LEFT JOIN property p ON o1.owner_id = p.Owner_ID
            LEFT JOIN co_owners co ON pr.id = co.registration_id
            WHERE o1.Fname LIKE :search OR o1.Mname LIKE :search OR o1.Lname LIKE :search 
            OR o1.Address LIKE :search OR o1.TDN LIKE :search
            GROUP BY o1.Fname, o1.Mname, o1.Lname
            ORDER BY o1.Lname COLLATE utf8mb4_general_ci ASC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindParam(':search', $searchQuery);
        $stmt->bindParam(':limit', $records_per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    }
} else {
    $stmt = $pdo->prepare("
        SELECT 
            MIN(o1.owner_id) as owner_id,
            o1.Fname,
            o1.Mname,
            o1.Lname,
            GROUP_CONCAT(DISTINCT o1.Address SEPARATOR '; ') as Address,
            GROUP_CONCAT(DISTINCT o1.TDN SEPARATOR '; ') as TDN,
            GROUP_CONCAT(DISTINCT o1.PIN SEPARATOR '; ') as PIN,
            GROUP_CONCAT(DISTINCT pr.email SEPARATOR '; ') as email,
            GROUP_CONCAT(DISTINCT pr.region_text SEPARATOR '; ') as region_text,
            GROUP_CONCAT(DISTINCT pr.province_text SEPARATOR '; ') as province_text,
            GROUP_CONCAT(DISTINCT pr.city_text SEPARATOR '; ') as city_text,
            GROUP_CONCAT(DISTINCT pr.barangay_text SEPARATOR '; ') as barangay_text,
            GROUP_CONCAT(DISTINCT pr.street_address SEPARATOR '; ') as street_address,
            COUNT(DISTINCT p.Property_ID) as property_count,
            GROUP_CONCAT(
                DISTINCT CASE 
                    WHEN co.fname IS NOT NULL AND co.fname != '' AND co.lname IS NOT NULL AND co.lname != ''
                    THEN CONCAT(TRIM(co.lname), ', ', TRIM(co.fname), ' ', TRIM(COALESCE(co.mname, '')))
                    ELSE NULL
                END
                SEPARATOR '; '
            ) as co_owners
        FROM owner o1
        LEFT JOIN pending_registrations pr ON (
            (o1.TDN IS NOT NULL AND o1.TDN != '' AND CONVERT(o1.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) OR
            (o1.TDN IS NULL OR o1.TDN = '') AND CONVERT(o1.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.fname USING utf8mb4) COLLATE utf8mb4_general_ci AND CONVERT(o1.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.lname USING utf8mb4) COLLATE utf8mb4_general_ci
        ) AND pr.status COLLATE utf8mb4_general_ci = 'approved'
        LEFT JOIN property p ON o1.owner_id = p.Owner_ID
        LEFT JOIN co_owners co ON pr.id = co.registration_id
        GROUP BY o1.Fname, o1.Mname, o1.Lname
        ORDER BY o1.Lname COLLATE utf8mb4_general_ci ASC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindParam(':limit', $records_per_page, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
}

$stmt->execute();
$owners = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

<?php include 'includes/owner_header.php'; ?>
<!-- Cache buster: <?php echo time(); ?> -->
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

/* Light blue table headers */
.table thead {
    background-color: #87CEEB !important;
}

.table thead th {
    color: #333 !important;
    font-weight: 600 !important;
    border-color: #7BB8D9 !important;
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
          <h1><?php echo $page_title; ?> <small class="text-success">FIXED!</small> <small class="text-info">v2.0</small></h1>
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
              <div class="card-tools">
                <a href="add_owner.php" class="btn btn-success btn-sm">
                  <i class="fas fa-user-plus"></i> Add Property Owner
                </a>
              </div>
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
                <input type="text" name="search" class="form-control" placeholder="Search by owner name, TDN, PIN, or property details..." value="<?= htmlspecialchars($search); ?>">
                <div class="input-group-append">
                  <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                </div>
              </div>
              <small class="form-text text-muted">
                <i class="fas fa-info-circle"></i> 
                <strong>Search Tips:</strong> 
                • All owners are consolidated by name - each owner appears only once
                • Click on owner name to see ALL properties registered under that name
                • Search by TDN, PIN, or property details to find specific properties
                • Multiple addresses are shown separated by semicolons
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
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($owners) > 0): ?>
                  <?php foreach ($owners as $row): 
                    // Format TDN for display
                    $tdn = $row['TDN'];
                    $formatted_tdn = '';
                    
                    if (!empty($tdn)) {
                        // Handle different TDN formats
                        if (strlen($tdn) == 12 && !strpos($tdn, '-')) {
                            // Format: YYYY-XXX-NNNNN (e.g., 2019-001-12345)
                            $formatted_tdn = substr($tdn, 0, 4) . '-' . substr($tdn, 4, 3) . '-' . substr($tdn, 7, 5);
                        } elseif (strpos($tdn, '-') !== false) {
                            // Already formatted with dashes
                            $formatted_tdn = $tdn;
                        } else {
                            // Other formats - display as is
                            $formatted_tdn = $tdn;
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
                                onclick="showOwnerProperties(<?= $row['owner_id'] ?>, '<?= htmlspecialchars(trim($row['Lname'] . ', ' . $row['Fname'] . ' ' . ($row['Mname'] ?? ''))) ?>')"
                                title="Click to view all properties for this owner">
                          <?= htmlspecialchars(trim($row['Lname'] . ', ' . $row['Fname'] . ' ' . ($row['Mname'] ?? ''))); ?>
                        </button>
                      </td>
                      <td><?= htmlspecialchars($row['email'] ?: 'N/A'); ?></td>
                      <td><?= $formatted_tdn; ?></td>
                      <td><?php 
                        // Build complete address
                        $address_parts = [];
                        
                        if (!empty($row['street_address'])) {
                            $address_parts[] = $row['street_address'];
                        }
                        
                        if (!empty($row['barangay_text'])) {
                            $address_parts[] = $row['barangay_text'];
                        }
                        
                        if (!empty($row['city_text'])) {
                            $address_parts[] = $row['city_text'];
                        } else {
                            $address_parts[] = 'Bago City';
                        }
                        
                        if (!empty($row['province_text'])) {
                            $address_parts[] = $row['province_text'];
                        } else {
                            $address_parts[] = 'Negros Occidental';
                        }
                        
                        $full_address = implode(', ', $address_parts);
                        echo htmlspecialchars($full_address ?: $row['Address']);
                      ?></td>
                      <td>
                        <?php if (!empty($row['co_owners'])): ?>
                          <span class="badge badge-info">
                            <i class="fas fa-users"></i> <?= htmlspecialchars($row['co_owners']); ?>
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
                      <td>
                        <div class="btn-group-vertical btn-group-sm" role="group">
                          <?php if (empty($tdn)): ?>
                            <button class="btn btn-warning btn-sm mb-1" onclick="generateTDNForOwner(<?= $row['owner_id']; ?>, '<?= htmlspecialchars($row['PIN'], ENT_QUOTES); ?>')" title="Generate TDN">
                              <i class="fas fa-file-text"></i> TDN
                            </button>
                          <?php endif; ?>
                          <a href="owner_management.php?delete_id=<?= $row['owner_id']; ?>" class="btn btn-danger btn-sm delete-btn" onclick="return confirmDelete(<?= $row['owner_id']; ?>)" title="Delete"><i class="fas fa-trash"></i></a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                                                    <?php else: ?>
                     <tr>
                       <td colspan="7" class="text-center">No owners found.</td>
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

/* Property Details Modal Styling */
.properties-container {
    padding: 0;
}

.properties-header {
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #e9ecef;
}

.properties-title {
    color: #495057;
    font-weight: 600;
    margin: 0;
    display: flex;
    align-items: center;
}

.properties-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.property-card {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    overflow: hidden;
}

.property-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

.property-card-header {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
    padding: 1rem 1.25rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.property-number {
    display: flex;
    align-items: center;
    font-weight: 600;
    font-size: 1rem;
}

.property-number i {
    margin-right: 0.5rem;
    font-size: 1.1rem;
}

.property-status {
    display: flex;
    align-items: center;
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-badge.active {
    background-color: rgba(255,255,255,0.2);
    color: white;
    border: 1px solid rgba(255,255,255,0.3);
}

.property-card-body {
    padding: 1.25rem;
}

.property-section {
    margin-bottom: 1.5rem;
}

.property-section:last-child {
    margin-bottom: 0;
}

.section-title {
    color: #495057;
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 0.75rem;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    align-items: center;
}

.section-title i {
    color: #007bff;
    margin-right: 0.5rem;
}

.property-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
}

.detail-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.detail-item.full-width {
    grid-column: 1 / -1;
}

.detail-label {
    font-size: 0.8rem;
    color: #6c757d;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.detail-value {
    font-size: 0.9rem;
    color: #212529;
    font-weight: 500;
    word-break: break-word;
}

.property-card-footer {
    background: #f8f9fa;
    padding: 1rem 1.25rem;
    border-top: 1px solid #e9ecef;
    display: flex;
    gap: 0.75rem;
    justify-content: flex-end;
}

.property-card-footer .btn {
    font-size: 0.8rem;
    padding: 0.4rem 0.8rem;
    border-radius: 6px;
    font-weight: 500;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .properties-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .property-details {
        grid-template-columns: 1fr;
    }
    
    .property-card-footer {
        flex-direction: column;
    }
    
    .property-card-footer .btn {
        width: 100%;
    }
}
</style>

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

// Function to show owner properties
function showOwnerProperties(ownerId, ownerName) {
  console.log('showOwnerProperties called with:', ownerId, ownerName);
  console.log('Using NEW CARD DESIGN - Version 2.0');
  // Check if Bootstrap is available, if not, create a custom modal
  if (typeof bootstrap === 'undefined') {
    console.log('Bootstrap not available, creating custom modal with card design...');
    
    // Create custom modal with card design even without Bootstrap
    fetch('./get_owner_properties.php?owner_id=' + ownerId)
      .then(response => response.json())
      .then(data => {
        if (data.success && data.properties && data.properties.length > 0) {
          // Create custom modal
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
              max-width: 90%;
              max-height: 90%;
              overflow-y: auto;
              box-shadow: 0 10px 30px rgba(0,0,0,0.3);
              position: relative;
            ">
              <div style="
                background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
                color: white;
                padding: 20px;
                border-radius: 12px 12px 0 0;
                display: flex;
                justify-content: space-between;
                align-items: center;
              ">
                <h5 style="margin: 0; font-weight: 600;">
                  <i class="fas fa-building" style="margin-right: 10px;"></i>
                  Properties for ${ownerName}
                  <span style="background: rgba(255,255,255,0.2); padding: 4px 8px; border-radius: 12px; font-size: 12px; margin-left: 10px;">
                    ${data.properties.length} Properties
                  </span>
                </h5>
                <button onclick="document.getElementById('customPropertyModal').remove()" style="
                  background: none;
                  border: none;
                  color: white;
                  font-size: 24px;
                  cursor: pointer;
                  padding: 0;
                  width: 30px;
                  height: 30px;
                  display: flex;
                  align-items: center;
                  justify-content: center;
                ">×</button>
              </div>
              <div style="padding: 20px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 20px;">
                  ${data.properties.map((property, index) => `
                    <div style="
                      border: 1px solid #e9ecef;
                      border-radius: 12px;
                      overflow: hidden;
                      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
                      transition: transform 0.3s ease;
                    " onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                      <div style="
                        background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
                        color: white;
                        padding: 15px;
                        display: flex;
                        justify-content: space-between;
                        align-items: center;
                      ">
                        <div style="font-weight: 600;">
                          <i class="fas fa-home" style="margin-right: 8px;"></i>
                          Property #${index + 1}
                        </div>
                        <span style="
                          background: rgba(255,255,255,0.2);
                          padding: 4px 12px;
                          border-radius: 20px;
                          font-size: 12px;
                          font-weight: 600;
                        ">Active</span>
                      </div>
                      <div style="padding: 20px;">
                        <div style="margin-bottom: 15px;">
                          <h6 style="color: #495057; font-size: 14px; font-weight: 600; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 1px solid #e9ecef;">
                            <i class="fas fa-file-alt" style="color: #007bff; margin-right: 8px;"></i>Identification
                          </h6>
                          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <div><strong style="font-size: 12px; color: #6c757d;">TDN:</strong><br>${property.TDN || 'N/A'}</div>
                            <div><strong style="font-size: 12px; color: #6c757d;">PIN:</strong><br>${property.PIN || 'N/A'}</div>
                            <div><strong style="font-size: 12px; color: #6c757d;">Lot No:</strong><br>${property.Lot_No || 'N/A'}</div>
                            <div><strong style="font-size: 12px; color: #6c757d;">Title No:</strong><br>${property.Title_No || 'N/A'}</div>
                          </div>
                        </div>
                        <div style="margin-bottom: 15px;">
                          <h6 style="color: #495057; font-size: 14px; font-weight: 600; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 1px solid #e9ecef;">
                            <i class="fas fa-home" style="color: #007bff; margin-right: 8px;"></i>Property Details
                          </h6>
                          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <div><strong style="font-size: 12px; color: #6c757d;">Kind:</strong><br>${property.Property_Kind || property.Kind_of_Property || 'Residential'}</div>
                            <div><strong style="font-size: 12px; color: #6c757d;">Classification:</strong><br>${property.Classification || 'Residential'}</div>
                            <div><strong style="font-size: 12px; color: #6c757d;">Area:</strong><br>${property.Area || 'N/A'}</div>
                            <div><strong style="font-size: 12px; color: #6c757d;">Unit:</strong><br>${property.Unit_No || property.unit_no || 'N/A'}</div>
                          </div>
                        </div>
                        <div>
                          <h6 style="color: #495057; font-size: 14px; font-weight: 600; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 1px solid #e9ecef;">
                            <i class="fas fa-map-marker-alt" style="color: #007bff; margin-right: 8px;"></i>Location
                          </h6>
                          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <div><strong style="font-size: 12px; color: #6c757d;">Barangay:</strong><br>${property.Barangay || 'N/A'}</div>
                            <div><strong style="font-size: 12px; color: #6c757d;">City:</strong><br>${property.City || 'Bago City'}</div>
                            <div><strong style="font-size: 12px; color: #6c757d;">District:</strong><br>${property.District || property.district || 'District 1'}</div>
                            <div style="grid-column: 1 / -1;"><strong style="font-size: 12px; color: #6c757d;">Address:</strong><br>${property.Address || 'N/A'}</div>
                          </div>
                        </div>
                      </div>
                    </div>
                  `).join('')}
                </div>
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
        } else {
          alert(`No properties found for ${ownerName}`);
        }
      })
      .catch(error => {
        console.error('Error:', error);
        alert('Error loading properties. Please try again.');
      });
    return;
  }

  // Create modal
  const modal = document.createElement('div');
  modal.className = 'modal fade';
  modal.id = 'ownerPropertiesModal';
  modal.innerHTML = `
    <div class="modal-dialog modal-xl">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="fas fa-user"></i> Properties for: ${ownerName}
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="ownerPropertiesContent">
            <div class="text-center">
              <div class="spinner-border" role="status">
                <span class="visually-hidden">Loading...</span>
              </div>
              <p>Loading properties...</p>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  `;
  
  document.body.appendChild(modal);
  
  // Show modal
  const bsModal = new bootstrap.Modal(modal);
  bsModal.show();
  
  // Load properties via AJAX
  console.log('Fetching properties for owner ID:', ownerId);
  fetch('./get_owner_properties.php?owner_id=' + ownerId)
    .then(response => response.json())
    .then(data => {
      console.log('Received data:', data);
      const content = document.getElementById('ownerPropertiesContent');
      if (data.success && data.properties.length > 0) {
        content.innerHTML = `
          <div class="properties-container">
            <div class="properties-header">
              <h6 class="properties-title">
                <i class="fas fa-building me-2"></i>Property Portfolio
                <span class="badge bg-primary ms-2">${data.properties.length} Properties</span>
                <span class="badge bg-success ms-2">NEW DESIGN v2.0</span>
              </h6>
            </div>
            <div class="properties-grid">
              ${data.properties.map((property, index) => `
                <div class="property-card">
                  <div class="property-card-header">
                    <div class="property-number">
                      <i class="fas fa-home"></i>
                      <span>Property #${index + 1}</span>
                    </div>
                    <div class="property-status">
                      <span class="status-badge active">Active</span>
                    </div>
                  </div>
                  
                  <div class="property-card-body">
                    <div class="property-section">
                      <h6 class="section-title">
                        <i class="fas fa-file-alt me-1"></i>Identification
                      </h6>
                      <div class="property-details">
                        <div class="detail-item">
                          <span class="detail-label">TDN:</span>
                          <span class="detail-value">${property.TDN || 'N/A'}</span>
                        </div>
                        <div class="detail-item">
                          <span class="detail-label">PIN:</span>
                          <span class="detail-value">${property.PIN || 'N/A'}</span>
                        </div>
                        <div class="detail-item">
                          <span class="detail-label">Lot No:</span>
                          <span class="detail-value">${property.Lot_No || 'N/A'}</span>
                        </div>
                        <div class="detail-item">
                          <span class="detail-label">Title No:</span>
                          <span class="detail-value">${property.Title_No || 'N/A'}</span>
                        </div>
                      </div>
                    </div>
                    
                    <div class="property-section">
                      <h6 class="section-title">
                        <i class="fas fa-home me-1"></i>Property Details
                      </h6>
                      <div class="property-details">
                        <div class="detail-item">
                          <span class="detail-label">Kind:</span>
                          <span class="detail-value">${property.Property_Kind || property.Kind_of_Property || 'Residential'}</span>
                        </div>
                        <div class="detail-item">
                          <span class="detail-label">Classification:</span>
                          <span class="detail-value">${property.Classification || 'Residential'}</span>
                        </div>
                        <div class="detail-item">
                          <span class="detail-label">Area:</span>
                          <span class="detail-value">${property.Area || 'N/A'}</span>
                        </div>
                        <div class="detail-item">
                          <span class="detail-label">Unit:</span>
                          <span class="detail-value">${property.Unit_No || property.unit_no || 'N/A'}</span>
                        </div>
                      </div>
                    </div>
                    
                    <div class="property-section">
                      <h6 class="section-title">
                        <i class="fas fa-map-marker-alt me-1"></i>Location
                      </h6>
                      <div class="property-details">
                        <div class="detail-item">
                          <span class="detail-label">Barangay:</span>
                          <span class="detail-value">${property.Barangay || 'N/A'}</span>
                        </div>
                        <div class="detail-item">
                          <span class="detail-label">City:</span>
                          <span class="detail-value">${property.City || 'Bago City'}</span>
                        </div>
                        <div class="detail-item">
                          <span class="detail-label">District:</span>
                          <span class="detail-value">${property.District || property.district || 'District 1'}</span>
                        </div>
                        <div class="detail-item full-width">
                          <span class="detail-label">Address:</span>
                          <span class="detail-value">${property.Address || 'N/A'}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <div class="property-card-footer">
                    <button class="btn btn-sm btn-outline-primary" onclick="viewPropertyDetails('${property.TDN}')">
                      <i class="fas fa-eye me-1"></i>View Details
                    </button>
                    <button class="btn btn-sm btn-outline-success" onclick="editProperty('${property.TDN}')">
                      <i class="fas fa-edit me-1"></i>Edit
                    </button>
                  </div>
                </div>
              `).join('')}
            </div>
          </div>
        `;
      } else {
        content.innerHTML = `
          <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            No properties found for this owner.
          </div>
        `;
      }
    })
    .catch(error => {
      console.error('Error loading properties:', error);
      document.getElementById('ownerPropertiesContent').innerHTML = `
        <div class="alert alert-danger">
          <i class="fas fa-exclamation-circle"></i>
          Error loading properties. Please try again.
        </div>
      `;
    });
  
  // Clean up modal when closed
  modal.addEventListener('hidden.bs.modal', function() {
    document.body.removeChild(modal);
  });
}

// Make function globally accessible
window.showOwnerProperties = showOwnerProperties;
</script>

</div> <!-- End content-wrapper -->
</div> <!-- End wrapper -->
</body>
<?php include 'includes/footer.php'; ?>