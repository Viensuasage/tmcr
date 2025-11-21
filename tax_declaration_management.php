<?php
require 'includes/simple_session.php';
require 'db_connect.php';

// Check if user is logged in (both superadmin and admin can access)
if (!isLoggedIn()) {
    header("Location: dashboard.php?error=unauthorized");
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['generate_tax_declaration'])) {
        $owner_id = $_POST['owner_id'];
        $tdn = $_POST['tdn'];
        $year = $_POST['year'];
        
        // Redirect to generate tax declaration page
        header("Location: generate_tax_declaration.php?owner_id=$owner_id&tdn=$tdn&year=$year");
        exit;
    }
    
    if (isset($_POST['print_tax_declaration'])) {
        $declaration_id = $_POST['declaration_id'];
        
        // Redirect to print tax declaration page
        header("Location: print_tax_declaration.php?id=$declaration_id");
        exit;
    }
}

// Get search parameters
$search = $_GET['search'] ?? '';
$year_filter = $_GET['year_filter'] ?? date('Y');

// Pagination settings
$records_per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Build search query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(o.Fname LIKE ? OR o.Lname LIKE ? OR o.PIN LIKE ? OR o.TDN LIKE ? OR pr.email COLLATE utf8mb4_general_ci LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count for pagination - count individual assessments
$count_sql = "SELECT COUNT(a.id) as total 
              FROM assessment a
              INNER JOIN property p ON a.Property_ID = p.Property_ID
              INNER JOIN owner o ON p.owner_id = o.owner_id
              LEFT JOIN pending_registrations pr ON o.TDN COLLATE utf8mb4_general_ci = pr.tdn COLLATE utf8mb4_general_ci
              $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Ensure page is within valid range
if ($page < 1) $page = 1;
if ($page > $total_pages) $page = $total_pages;

// Get paginated data - individual assessments (one record per assessment)
    $sql = "SELECT 
        a.id as assessment_id,
        a.Property_ID,
        o.owner_id,
        o.TDN,
        o.Barangay,
        o.District,
        CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as primary_owner,
        o.Address as primary_address,
        o.PIN as primary_pin,
        COALESCE(pr.email, '') as owner_email,
        a.kind,
        a.class,
        a.actual_use,
        a.area,
        a.unit_value,
        a.adjusted_market_value,
        a.assessment_level,
        a.assessment_value,
        a.tax_rate,
        a.tax_amount,
        a.Effectivity_Date as assessment_date,
        p.Property_Identification_No,
        p.Lot_No,
        p.Title_No
    FROM assessment a
    INNER JOIN property p ON a.Property_ID = p.Property_ID
    INNER JOIN owner o ON p.owner_id = o.owner_id
    LEFT JOIN pending_registrations pr ON o.TDN COLLATE utf8mb4_general_ci = pr.tdn COLLATE utf8mb4_general_ci
    $where_clause
    ORDER BY a.id DESC
    LIMIT $records_per_page OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$owners = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug: Log the query results
error_log("Tax Declaration Management Query Results: " . count($owners) . " owners found");
if (count($owners) > 0) {
    error_log("Sample owner data: " . json_encode($owners[0]));
}


// Get years for filter dropdown (current year and previous 5 years)
$current_year = date('Y');
$years = range($current_year, $current_year - 5);
?>

<?php 
$page_title = "Tax Declaration Management";
include 'includes/header.php'; 
?>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

<!-- Include the sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
            <!-- Content Header -->
            <div class="content-header">
                <div class="container-fluid">
                    <div class="row mb-2">
                        <div class="col-sm-6">
                            <h1 class="m-0">
                                <i class="fas fa-file-invoice me-2"></i>Tax Declaration Management
                            </h1>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-right">
                                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                                <li class="breadcrumb-item active">Tax Declaration</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main content -->
            <section class="content">
                <div class="container-fluid">
                    <!-- Simple Search -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-search me-2"></i>Search Owners with Completed Assessments
                            </h3>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="">
                                <div class="row">
                                    <div class="col-md-10">
                                        <div class="mb-3">
                                            <label for="search" class="form-label">Search by Name, Email, PIN, or TDN</label>
                                            <input type="text" class="form-control" id="search" name="search" 
                                                   placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="mb-3">
                                            <label class="form-label">&nbsp;</label>
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="fas fa-search"></i> Search
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Owners with Completed Assessments -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-users me-2"></i>Owners with Completed Assessments
                                <span class="badge bg-light text-dark ms-2"><?php echo number_format($total_records); ?> owners</span>
                            </h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($owners)): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Owner Name</th>
                                                <th>TDN</th>
                                                <th>Property PIN</th>
                                                <th>Kind</th>
                                                <th>Class</th>
                                                <th>Area (sq.m)</th>
                                                <th>Assessment Value</th>
                                                <th>Tax Amount</th>
                                                <th>Assessment Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($owners as $assessment): ?>
                                                <tr>
                                                    <td>
                                                        <strong class="text-primary"><?php echo htmlspecialchars($assessment['primary_owner']); ?></strong>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($assessment['primary_address']); ?></small>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($assessment['TDN']); ?></td>
                                                    <td><?php echo htmlspecialchars($assessment['Property_Identification_No']); ?></td>
                                                    <td>
                                                        <span class="badge bg-info"><?php echo htmlspecialchars($assessment['kind']); ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($assessment['class']); ?></span>
                                                    </td>
                                                    <td><?php echo number_format($assessment['area'], 2); ?></td>
                                                    <td>
                                                        <strong class="text-success">₱<?php echo number_format($assessment['assessment_value'], 2); ?></strong>
                                                    </td>
                                                    <td>
                                                        <strong class="text-warning">₱<?php echo number_format($assessment['tax_amount'], 2); ?></strong>
                                                    </td>
                                                    <td><?php echo !empty($assessment['assessment_date']) ? date('M d, Y', strtotime($assessment['assessment_date'])) : 'N/A'; ?></td>
                                                    <td>
                                                        <button class="btn btn-primary btn-sm" 
                                                                onclick="viewTaxDeclaration(<?php echo $assessment['assessment_id']; ?>, <?php echo $assessment['owner_id']; ?>, '<?php echo htmlspecialchars($assessment['TDN']); ?>', '<?php echo htmlspecialchars($assessment['primary_owner']); ?>')">
                                                            <i class="fas fa-eye"></i> View
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Pagination -->
                                <?php if ($total_pages > 1): ?>
                                    <nav aria-label="Page navigation">
                                        <ul class="pagination justify-content-center">
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&year_filter=<?php echo $year_filter; ?>">Previous</a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                                <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&year_filter=<?php echo $year_filter; ?>"><?php echo $i; ?></a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $total_pages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&year_filter=<?php echo $year_filter; ?>">Next</a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                    <h4>No Properties Found</h4>
                                    <p class="text-muted">No properties match your search criteria. Try adjusting your filters.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- View Tax Declaration Full Page -->
    <div class="modal fade simple-modal" id="viewTaxDeclarationModal" tabindex="-1">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content simple-modal-content fullscreen-content">
                <div class="modal-header simple-modal-header fullscreen-header">
                    <h5 class="modal-title simple-modal-title"><i class="fas fa-eye"></i> Tax Declaration of Real Property</h5>
                    <button type="button" class="close simple-modal-close" data-dismiss="modal" onclick="window.simpleModal.hide('viewTaxDeclarationModal')">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body fullscreen-body">
                    <div id="viewModalContent">
                        <p>Loading tax declaration details...</p>
                    </div>
                </div>
                <div class="modal-footer simple-modal-footer fullscreen-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" onclick="window.simpleModal.hide('viewTaxDeclarationModal')">
                        <i class="fas fa-times"></i> Close
                    </button>
                    <button type="button" class="btn btn-success" onclick="printTaxDeclaration()">
                        <i class="fas fa-print"></i> Print
                    </button>
                    <button type="button" class="btn btn-primary" onclick="generateTaxDeclaration()">
                        <i class="fas fa-file-pdf"></i> Generate PDF
                    </button>
                </div>
            </div>
        </div>
    </div>


    <!-- Scripts -->
    <!-- AdminLTE 3 JS (includes Bootstrap 4) - Load dynamically after jQuery -->
    <script>
        // Prevent CardRefresh jQuery timing errors
        window.addEventListener('error', function(e) {
            if (e.message && e.message.includes("Cannot read properties of undefined (reading 'fn')") && e.filename && e.filename.includes('CardRefresh.js')) {
                console.warn('CardRefresh timing error caught and suppressed:', e.message);
                e.preventDefault();
                return true;
            }
        });
        
        // Load AdminLTE dynamically after jQuery is ready
        function loadAdminLTEForPage() {
            if (typeof $ !== 'undefined' && $.fn && $.fn.jquery) {
                console.log('Loading AdminLTE for tax declaration page...');
                var script = document.createElement('script');
                script.src = 'dist/js/adminlte.min.js';
                script.onload = function() {
                    console.log('AdminLTE loaded for tax declaration page');
                };
                script.onerror = function() {
                    console.error('Failed to load AdminLTE for tax declaration page');
                };
                document.head.appendChild(script);
            } else {
                console.log('jQuery not ready for AdminLTE, retrying...');
                setTimeout(loadAdminLTEForPage, 100);
            }
        }
        
        // Start loading AdminLTE
        loadAdminLTEForPage();
    </script>
    
    <!-- Custom Modal System CSS -->
    <style>
        .simple-modal {
            display: none !important;
            position: fixed !important;
            z-index: 9999 !important;
            left: 0 !important;
            top: 0 !important;
            width: 100% !important;
            height: 100% !important;
            background-color: rgba(0,0,0,0.8) !important;
        }
        .simple-modal.show {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        .simple-modal[style*="display: flex"] {
            display: flex !important;
        }
        .simple-modal-content {
            background-color: #fff !important;
            margin: 2% auto !important;
            padding: 20px !important;
            border: 1px solid #888 !important;
            border-radius: 5px !important;
            width: 90% !important;
            max-width: 800px !important;
            max-height: 90vh !important;
            overflow-y: auto !important;
            position: relative !important;
            z-index: 10000 !important;
            box-shadow: 0 4px 6px rgba(0,0,0,0.3) !important;
            pointer-events: auto !important;
        }
        
        /* Fullscreen Modal Styles */
        .modal-fullscreen {
            max-width: 100% !important;
            width: 100% !important;
            height: 100% !important;
            margin: 0 !important;
        }
        
        .fullscreen-content {
            width: 100% !important;
            height: 100vh !important;
            max-width: 100% !important;
            max-height: 100vh !important;
            margin: 0 !important;
            padding: 0 !important;
            border-radius: 0 !important;
            display: flex !important;
            flex-direction: column !important;
        }
        
        .fullscreen-header {
            background-color: #f8f9fa !important;
            border-bottom: 2px solid #dee2e6 !important;
            padding: 15px 20px !important;
            margin: 0 !important;
            flex-shrink: 0 !important;
        }
        
        .fullscreen-body {
            flex: 1 !important;
            overflow-y: auto !important;
            padding: 20px !important;
            background-color: #fff !important;
        }
        
        .fullscreen-footer {
            background-color: #f8f9fa !important;
            border-top: 2px solid #dee2e6 !important;
            padding: 15px 20px !important;
            margin: 0 !important;
            flex-shrink: 0 !important;
        }
        
        .fullscreen-header .modal-title {
            font-size: 1.5rem !important;
            font-weight: 600 !important;
            color: #495057 !important;
        }
        
        .fullscreen-header .close {
            font-size: 1.5rem !important;
            font-weight: bold !important;
            color: #6c757d !important;
        }
        
        .fullscreen-header .close:hover {
            color: #000 !important;
        }
        
        /* Responsive adjustments for fullscreen modal */
        @media (max-width: 768px) {
            .fullscreen-body {
                padding: 10px !important;
            }
            
            .tax-declaration-official {
                padding: 10px !important;
            }
            
            .td-field-group {
                flex-direction: column !important;
            }
            
            .td-field {
                min-width: 100% !important;
                margin-bottom: 10px !important;
            }
            
            .td-checkbox-group {
                flex-direction: column !important;
                gap: 10px !important;
            }
            
            .td-assessment-table {
                font-size: 10px !important;
            }
            
            .td-assessment-table th,
            .td-assessment-table td {
                padding: 3px !important;
            }
        }
        .simple-modal-header {
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .simple-modal-title {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 500;
        }
        .simple-modal-close {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #aaa;
        }
        .simple-modal-close:hover {
            color: #000;
        }
        .simple-modal-footer {
            border-top: 1px solid #dee2e6;
            padding-top: 15px;
            margin-top: 15px;
            text-align: right;
        }
        .simple-modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 1040;
        }
        
        /* Property Details Styling */
        .property-details {
            max-height: 200px;
            overflow-y: auto;
        }
        
        .property-details .mb-1 {
            border-left: 3px solid #007bff;
            padding-left: 8px;
            margin-bottom: 8px;
        }
        
        .assessment-summary {
            max-height: 200px;
            overflow-y: auto;
        }
        
        .assessment-summary .badge {
            font-size: 0.75rem;
            margin-bottom: 4px;
        }
        
        /* Table responsive improvements */
        .table-responsive {
            border-radius: 5px;
        }
        
        .table th {
            background-color: #f8f9fa;
            border-top: none;
            font-weight: 600;
        }
        
        .table td {
            vertical-align: middle;
        }
        
        /* Tax Declaration Form Styling */
        .tax-declaration-form .form-control[readonly] {
            background-color: #f8f9fa;
            border-color: #dee2e6;
        }
        
        .tax-declaration-form .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 5px;
        }
        
        .tax-declaration-form .form-group {
            margin-bottom: 1rem;
        }
        
        .card-header h6 {
            font-size: 1rem;
            font-weight: 600;
        }
        
        .btn-block {
            width: 100%;
            margin-bottom: 10px;
        }
        
        .btn i {
            margin-right: 5px;
        }
        
        /* Fix TDN and PIN column wrapping */
        .table td:nth-child(2),
        .table td:nth-child(3) {
            white-space: nowrap;
        }
        
        /* Official Tax Declaration Form Styles - Legal Size (8.5 × 14 in) */
        .tax-declaration-official {
            font-family: Arial, Helvetica, sans-serif;
            max-width: 8.5in;
            width: 8.5in;
            min-height: 14in;
            margin: 0 auto;
            background: #fff;
            color: #111;
            padding: 0.6in;
            box-sizing: border-box;
            line-height: 1.25;
        }
        
        .tax-declaration-form {
            padding: 20px 24px;
            border: 2px solid #000;
            border-radius: 2px;
        }
        
        .td-header {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .td-header-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 12px;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
        }
        
        .td-number, .property-id {
            display: flex;
            flex-direction: column;
        }
        
        .td-label {
            font-weight: 700;
            font-size: 12px;
            letter-spacing: .2px;
        }
        
        .td-value {
            font-weight: 700;
            font-size: 14px;
            border-bottom: 2px solid #000;
            padding: 0 4px 2px;
            display: inline-block;
            min-width: 140px;
        }
        
        .td-title h2 {
            font-size: 18px;
            font-weight: 800;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: .3px;
            text-decoration: underline;
        }
        
        .td-section {
            margin-bottom: 14px;
            border-bottom: 1px solid #000;
            padding-bottom: 10px;
        }
        
        .td-section-title {
            font-weight: 700;
            font-size: 13px;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: .3px;
            text-decoration: underline;
        }
        
        .td-field-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .td-field {
            display: flex;
            align-items: center;
            margin-bottom: 6px;
            min-width: 220px;
        }
        
        .td-field-label {
            font-weight: bold;
            margin-right: 5px;
            white-space: nowrap;
        }
        
        .td-field-value {
            border-bottom: 1.5px solid #000;
            min-width: 140px;
            padding: 2px 6px 3px;
            font-weight: 600;
        }
        
        .boundaries .td-field {
            width: 45%;
        }
        
        .td-checkbox-group {
            display: flex;
            gap: 20px;
            margin-bottom: 10px;
        }
        
        .td-checkbox {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .td-checkbox input[type="checkbox"] {
            margin: 0;
        }
        
        .td-checkbox label {
            font-weight: bold;
            margin: 0;
        }
        /* Make checkboxes show a blue check when selected */
        .td-checkbox input[type="checkbox"] {
            accent-color: #007bff; /* modern browsers */
            transform: scale(1.1);
        }
        
        .td-assessment-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        
        .td-assessment-table th,
        .td-assessment-table td {
            border: 1px solid #000;
            padding: 6px 8px;
            text-align: center;
            font-size: 11px;
        }
        
        .td-assessment-table th {
            background-color: #e9ecef;
            font-weight: 700;
        }
        
        .td-total-row {
            font-weight: 700;
            background-color: #f8f9fa;
        }
        
        .td-total-words {
            margin-top: 10px;
            font-size: 12px;
        }
        
        .td-notes {
            font-size: 11px;
            line-height: 1.4;
            margin-top: 15px;
        }
        
        .td-footer {
            margin-top: 20px;
            display: flex;
            justify-content: flex-end;
        }
        
        .td-security {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        
        .td-document-info {
            text-align: center;
        }
        
        .td-document-title {
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 5px;
        }
        
        .td-certified {
            font-weight: bold;
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .td-official {
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 5px;
        }
        
        .td-control {
            font-weight: bold;
            font-size: 12px;
            color: #ff0000;
            margin-bottom: 5px;
        }
        
        .td-seal {
            font-weight: bold;
            font-size: 10px;
            margin-bottom: 5px;
        }
        
        .td-validation {
            font-size: 9px;
            color: #666;
        }
        
        /* Print styles */
        @media print {
            .tax-declaration-official {
                max-width: none;
                margin: 0;
                padding: 0;
            }
            
            .tax-declaration-form {
                border: none;
                padding: 0;
            }
            
            .td-field-value {
                border-bottom: 1px solid #000;
            }
        }
    </style>
    
    <script>
        // Custom Modal System
        window.simpleModal = {
            show: function(modalId) {
                console.log('Opening simple modal:', modalId);
                var modal = document.getElementById(modalId);
                if (modal) {
                    // Check if it's a fullscreen modal
                    var isFullscreen = modal.querySelector('.modal-fullscreen') !== null;
                    
                    if (isFullscreen) {
                        // Fullscreen modal display
                        modal.style.display = 'block';
                        modal.style.position = 'fixed';
                        modal.style.top = '0';
                        modal.style.left = '0';
                        modal.style.width = '100%';
                        modal.style.height = '100%';
                        modal.style.zIndex = '9999';
                        modal.style.backgroundColor = 'rgba(0,0,0,0.8)';
                        modal.style.pointerEvents = 'auto';
                        modal.classList.add('show');
                        
                        // Ensure modal content takes full screen
                        var modalContent = modal.querySelector('.simple-modal-content');
                        if (modalContent) {
                            modalContent.style.pointerEvents = 'auto';
                            modalContent.style.zIndex = '10000';
                            modalContent.style.position = 'relative';
                            modalContent.style.width = '100%';
                            modalContent.style.height = '100vh';
                        }
                    } else {
                        // Regular modal display
                    modal.style.display = 'flex';
                    modal.style.position = 'fixed';
                    modal.style.top = '0';
                    modal.style.left = '0';
                    modal.style.width = '100%';
                    modal.style.height = '100%';
                    modal.style.zIndex = '9999';
                    modal.style.backgroundColor = 'rgba(0,0,0,0.5)';
                    modal.style.alignItems = 'center';
                    modal.style.justifyContent = 'center';
                    modal.style.pointerEvents = 'auto';
                    modal.classList.add('show');
                    
                    // Ensure modal content is interactive
                    var modalContent = modal.querySelector('.simple-modal-content');
                    if (modalContent) {
                        modalContent.style.pointerEvents = 'auto';
                        modalContent.style.zIndex = '10000';
                        modalContent.style.position = 'relative';
                        }
                    }
                    
                    // Prevent body scroll
                    document.body.style.overflow = 'hidden';
                    document.body.classList.add('modal-open');
                    
                    // Add backdrop for regular modals only
                    if (!isFullscreen) {
                    var backdrop = document.createElement('div');
                    backdrop.className = 'simple-modal-backdrop';
                    backdrop.id = modalId + '_backdrop';
                    backdrop.style.position = 'fixed';
                    backdrop.style.top = '0';
                    backdrop.style.left = '0';
                    backdrop.style.width = '100%';
                    backdrop.style.height = '100%';
                    backdrop.style.backgroundColor = 'rgba(0,0,0,0.5)';
                    backdrop.style.zIndex = '9998';
                    backdrop.style.pointerEvents = 'auto';
                    document.body.appendChild(backdrop);
                    
                    // Add click handler to backdrop to close modal
                    backdrop.onclick = function() {
                        window.simpleModal.hide(modalId);
                    };
                    }
                    
                    console.log('Simple modal displayed successfully');
                    console.log('Modal element:', modal);
                    console.log('Modal computed style:', window.getComputedStyle(modal).display);
                    console.log('Modal content interactive:', modalContent ? 'Yes' : 'No');
                    console.log('Is fullscreen:', isFullscreen);
                } else {
                    console.error('Modal element not found:', modalId);
                }
            },
            hide: function(modalId) {
                console.log('Closing simple modal:', modalId);
                var modal = document.getElementById(modalId);
                if (modal) {
                    modal.style.display = 'none';
                    modal.classList.remove('show');
                    document.body.style.overflow = '';
                    document.body.classList.remove('modal-open');
                    
                    // Remove backdrop
                    var backdrop = document.getElementById(modalId + '_backdrop');
                    if (backdrop) {
                        backdrop.remove();
                    }
                    
                    console.log('Simple modal hidden successfully');
                } else {
                    console.error('Modal element not found for hiding:', modalId);
                }
            }
        };
        
        // Force modal display function as ultimate fallback
        window.forceShowModal = function(modalId) {
            console.log('Force showing modal:', modalId);
            var modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'block';
                modal.style.position = 'fixed';
                modal.style.top = '50px';
                modal.style.left = '50%';
                modal.style.transform = 'translateX(-50%)';
                modal.style.zIndex = '10000';
                modal.style.backgroundColor = 'white';
                modal.style.padding = '20px';
                modal.style.border = '1px solid #ccc';
                modal.style.borderRadius = '5px';
                modal.style.boxShadow = '0 4px 6px rgba(0,0,0,0.1)';
                
                // Add backdrop
                var backdrop = document.createElement('div');
                backdrop.style.position = 'fixed';
                backdrop.style.top = '0';
                backdrop.style.left = '0';
                backdrop.style.width = '100%';
                backdrop.style.height = '100%';
                backdrop.style.backgroundColor = 'rgba(0,0,0,0.5)';
                backdrop.style.zIndex = '9999';
                backdrop.id = modalId + '_force_backdrop';
                document.body.appendChild(backdrop);
                
                console.log('Modal force displayed');
                return true;
            } else {
                console.error('Modal element not found for force display:', modalId);
                return false;
            }
        };
        
        // Close modal when clicking close button or backdrop
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('simple-modal-close') || 
                e.target.classList.contains('simple-modal-backdrop')) {
                var modal = e.target.closest('.simple-modal');
                if (modal) {
                    window.simpleModal.hide(modal.id);
                }
            }
        });
    </script>
    
    <script>
        // Define functions immediately for global access (fallback)
        if (typeof window.viewTaxDeclaration === 'undefined') {
            window.viewTaxDeclaration = function(ownerId, tdn, ownerName) {
                console.log('Fallback viewTaxDeclaration called');
                alert('Please wait for the page to fully load, then try again.');
            };
        }

        // View Tax Declaration Function - Define immediately for global access
        window.viewTaxDeclaration = function(assessmentId, ownerId, tdn, ownerName) {
            console.log('viewTaxDeclaration called with:', assessmentId, ownerId, tdn, ownerName);
            
            try {
                // Show loading in modal
                $('#viewModalContent').html(`
                    <div class="text-center">
                        <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                        <p class="mt-2">Loading tax declaration details...</p>
                    </div>
                `);
                
                // Show modal
                if (typeof $.fn.modal !== 'undefined') {
                    $('#viewTaxDeclarationModal').modal('show');
                } else if (typeof window.simpleModal !== 'undefined') {
                    window.simpleModal.show('viewTaxDeclarationModal');
                }
                
                // Fetch detailed property and assessment data
                fetch('get_tax_declaration_details.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'assessment_id=' + encodeURIComponent(assessmentId) + '&owner_id=' + encodeURIComponent(ownerId) + '&tdn=' + encodeURIComponent(tdn)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayTaxDeclarationDetails(data.data);
                    } else {
                        $('#viewModalContent').html(`
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Error:</strong> ${data.message || 'Failed to load tax declaration details'}
                            </div>
                        `);
                    }
                })
                .catch(error => {
                    console.error('Error fetching tax declaration details:', error);
                    $('#viewModalContent').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Error:</strong> Failed to load tax declaration details. Please try again.
                        </div>
                    `);
                });
                
            } catch (error) {
                console.error('Error in viewTaxDeclaration:', error);
                alert('Error opening tax declaration view. Please try again.');
            }
        };


        // Initialize page when DOM is ready - with jQuery availability check
        function initializePage() {
            if (typeof $ !== 'undefined') {
                $(document).ready(function() {
                    console.log('Tax Declaration Management page loaded');
                    console.log('jQuery version:', $.fn.jquery);
                    console.log('Bootstrap modal available:', typeof $.fn.modal !== 'undefined');
                    
                    // Verify function is defined
                    console.log('viewTaxDeclaration defined:', typeof window.viewTaxDeclaration);
                });
            } else {
                // Retry after a short delay if jQuery isn't ready yet
                setTimeout(initializePage, 100);
            }
        }
        
        // Display detailed tax declaration data in modal as a form
        function displayTaxDeclarationDetails(data) {
            const owner = data.owner;
            const properties = data.properties || [];
            const assessments = data.assessments || [];
            const totals = data.totals || {};
            
            // Generate TDN and Property ID from actual data
            const tdn = owner.TDN || owner.tdn || '2018-003-00610';
            const propertyId = properties.length > 0 ? (properties[0].Property_Identification_No || properties[0].property_identification_no || properties[0].Property_ID || properties[0].property_id || '144-02-003-03-002-1013') : '144-02-003-03-002-1013';
            
            
            // Debug: Log email data
            console.log('Owner data:', owner);
            console.log('Properties data:', properties);
            console.log('Owner Email:', owner.Email);
            console.log('Owner email (lowercase):', owner.email);
            if (properties.length > 0) {
                console.log('First property email:', properties[0].Email);
                console.log('First property email (lowercase):', properties[0].email);
            }
            
            // Choose a representative property
            // 1) Prefer a property that already has a title (from approved registration or property tables)
            let selectedProperty = properties.find(p => (p.PR_Title_No || p.title_no || p.Title_No || p.tct_cloa_no || p.TCT_CLOA_No));
            // 2) Otherwise, prefer one that at least has Kind info
            if (!selectedProperty) {
                selectedProperty = properties.find(p => p.Kind_of_Property);
            }
            // 3) Fallback to the first property
            if (!selectedProperty) {
                selectedProperty = properties[0] || {};
            }
            // Map property identifiers to their printed fields
            // Title precedence: property.title_no (land/machinery/building flows), then tct_cloa_no, then pending registration fallback
            // Prefer Title from approved pending registration if available
            // UNIFIED TITLE RESOLVER - check all sources in priority order
            let titleNo = '';
            
            // Priority 1: Server-resolved from pending registration
            titleNo = (data.resolved_title_no || '').toString().trim();
            
            // Priority 2: Property-level pending registration data
            if (!titleNo) {
                titleNo = (
                    selectedProperty.PR_Title_No ||
                    selectedProperty.OwnerPIN_Title_No ||
                    ''
                ).toString().trim();
            }
            
            // Priority 3: Property table data (THIS IS THE MAIN SOURCE)
            if (!titleNo) {
                titleNo = (
                    selectedProperty.Title_No ||
                    selectedProperty.title_no ||
                    selectedProperty.property_title_no ||
                    selectedProperty.tct_cloa_no ||
                    selectedProperty.TCT_CLOA_No ||
                    ''
                ).toString().trim();
            }
            
            // Priority 4: Owner table data - NO Lot_No here, only actual Title fields
            if (!titleNo && data && data.owner) {
                const ownerObj = data.owner;
                titleNo = (
                    ownerObj.Title_No ||
                    ownerObj.title_no ||
                    ownerObj.property_title ||
                    selectedProperty.Owner_Title_No ||
                    ''
                ).toString().trim();
            }
            
            // Priority 5: Scan all properties for ANY title
            if (!titleNo && properties.length > 0) {
                for (const p of properties) {
                    const t = (
                        p.PR_Title_No || 
                        p.OwnerPIN_Title_No || 
                        p.title_no || 
                        p.Title_No || 
                        p.tct_cloa_no || 
                        p.TCT_CLOA_No || 
                        p.Owner_Title_No ||
                        ''
                    ).toString().trim();
                    if (t) { 
                        titleNo = t; 
                        break; 
                    }
                }
            }
            
            const lotNo = (selectedProperty.Lot_No || selectedProperty.lot_no || selectedProperty.PR_Lot_No || '').toString();
            const blockNo = (selectedProperty.Block_No || selectedProperty.block_no || selectedProperty.Blk_No || selectedProperty.blk_no || selectedProperty.PR_Block_No || selectedProperty.Unit_No || selectedProperty.unit_no || '').toString();
            const kindResolved = (assessments.length > 0 ? (assessments[0].kind || '') : '') || (selectedProperty.Kind_of_Property || '');
            const kindLower = (kindResolved || '').toString().trim().toLowerCase();
            const landChecked = (kindLower.includes('land')) ? 'checked' : '';
            const buildingChecked = (kindLower.includes('building') || kindLower.includes('residential') || kindLower.includes('commercial')) ? 'checked' : '';
            const machineryChecked = (kindLower.includes('machinery')) ? 'checked' : '';
            const othersChecked = (!landChecked && !buildingChecked && !machineryChecked && kindLower !== '') ? 'checked' : '';

            // Helper: map barangay code (from PIN) to barangay name
            function barangayNameFromPIN(pin) {
                if (!pin) return '';
                const parts = pin.split('-');
                let code = '';
                if (parts.length >= 3 && parts[2].length === 4) {
                    code = parts[2];
                } else if (pin.length >= 4) {
                    code = pin.slice(-4);
                }
                const map = {
                    '0001':'POBLACION','0002':'ABUANAN','0003':'ALIANZA','0004':'ATIPULUAN','0005':'BACONG-MONTILLA','0006':'BAGROY','0007':'BALINGASAG','0008':'BINUBUHAN','0009':'BUSAY','0010':'CALUMANGAN','0011':'CARIDAD','0012':'DULAO','0013':'ILIJAN','0014':'LAG-ASAN','0015':'MA-AO BO','0016':'DON JORGE L. ARANETA','0017':'MAILUM','0018':'MALINGIN','0019':'NAPOLES','0020':'PACOL','0021':'SAGASA','0022':'SAMPNIT','0023':'TABUNAN','0024':'TALOC','5004':'KIAMBING'
                };
                return map[code] || code || '';
            }

            const pinFromProperty = selectedProperty.Property_Identification_No || selectedProperty.property_identification_no || selectedProperty.PIN || selectedProperty.pin || '';
            const barangayFromPin = barangayNameFromPIN(pinFromProperty);

            const html = `
                <div class="tax-declaration-official">
                    <div class="tax-declaration-form">
                        <!-- Header -->
                        <div class="td-header">
                            <div class="td-header-top">
                                <div class="td-number">
                                    <span class="td-label">T.D. No.</span>
                                    <span class="td-value">${tdn}</span>
                                </div>
                                <div class="property-id">
                                    <span class="td-label">Property Identification No.</span>
                                    <span class="td-value">${propertyId}</span>
                                </div>
                            </div>
                            <div class="td-title">
                                <h2>Tax Declaration of Real Property</h2>
                            </div>
                        </div>

                        <!-- Owner Information -->
                        <div class="td-section">
                            <div class="td-section-title">Owner</div>
                            <div class="td-field-group">
                                <div class="td-field">
                                    <span class="td-field-label">Owner:</span>
                                    <span class="td-field-value">${owner.Lname || ''}, ${owner.Fname || ''} ${owner.Mname || ''}</span>
                                </div>
                                <div class="td-field">
                                    <span class="td-field-label">Address:</span>
                                    <span class="td-field-value">${owner.Address || ''}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Location of Property -->
                        <div class="td-section">
                            <div class="td-field-group">
                                <div class="td-field">
                                    <span class="td-field-label">Location of Property:</span>
                                    <span class="td-field-value">${barangayFromPin || owner.Barangay || ''}</span>
                                </div>
                                <div class="td-field">
                                    <span class="td-field-label">Barangay/District:</span>
                                    <span class="td-field-value">${barangayFromPin || owner.Barangay || ''}, DISTRICT 02</span>
                                </div>
                                <div class="td-field">
                                    <span class="td-field-label">City:</span>
                                    <span class="td-field-value">BAGO CITY</span>
                                </div>
                                <div class="td-field">
                                    <span class="td-field-label">Email:</span>
                                    <span class="td-field-value">${owner.Email || owner.email || ''}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Property Identification -->
                        <div class="td-section">
                            <div class="td-section-title">Property Identification</div>
                            <div class="td-field-group">
                                <div class="td-field">
                                    <span class="td-field-label">Title No.:</span>
                                    <span class="td-field-value">${(titleNo || '').toString().trim() || 'N/A'}</span>
                                </div>
                                <div class="td-field">
                                    <span class="td-field-label">Lot No.:</span>
                                    <span class="td-field-value">${(lotNo || '').toString().trim() || 'N/A'}</span>
                                </div>
                                <div class="td-field">
                                    <span class="td-field-label">Blk. No.:</span>
                                    <span class="td-field-value">${(blockNo || '').toString().trim() || 'N/A'}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Kind of Property Assessed -->
                        <div class="td-section">
                            <div class="td-section-title">Kind of Property Assessed</div>
                            <div class="td-checkbox-group">
                                <div class="td-checkbox">
                                    <input type="checkbox" id="land" ${landChecked} disabled>
                                    <label for="land">LAND</label>
                                </div>
                                <div class="td-checkbox">
                                    <input type="checkbox" id="building" ${buildingChecked} disabled>
                                    <label for="building">BUILDING</label>
                                </div>
                                <div class="td-checkbox">
                                    <input type="checkbox" id="machinery" ${machineryChecked} disabled>
                                    <label for="machinery">MACHINERY</label>
                                </div>
                                <div class="td-checkbox">
                                    <input type="checkbox" id="others" ${othersChecked} disabled>
                                    <label for="others">OTHERS</label>
                                    <span class="td-field-value">Specify: ${othersChecked ? (selectedProperty.Other_Specify || selectedProperty.other_specify || kindResolved) : ''}</span>
                                </div>
                            </div>
                            <div class="td-field-group">
                                <div class="td-field">
                                    <span class="td-field-label">No. of Storeys:</span>
                                    <span class="td-field-value">${data.resolved_storeys || selectedProperty.PR_No_Of_Storeys || selectedProperty.number_of_storeys || selectedProperty.no_of_storeys || selectedProperty.No_of_Storeys || 'N/A'}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Assessment Details Table -->
                        <div class="td-section">
                            <div class="td-section-title">Assessment Details</div>
                            <table class="td-assessment-table">
                                <thead>
                                    <tr>
                                        <th>Classification</th>
                                        <th>Area</th>
                                        <th>Market Value</th>
                                        <th>Actual Use</th>
                                        <th>Assessment Level</th>
                                        <th>Assessed Value</th>
                                        <th>Tax Rate</th>
                                        <th>Tax Value</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${properties.map((property, index) => {
                                        const assessment = assessments[index] || {};
                                        return `
                                            <tr>
                                                <td>${assessment.class || 'RESIDENTIAL'}</td>
                                                <td>${parseFloat(assessment.area || 0).toLocaleString()} Square Meter</td>
                                                <td>Php ${parseFloat(assessment.base_market || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                                <td>${assessment.actual_use || 'AR'}</td>
                                                <td>${parseFloat(assessment.assessment_level || 10).toLocaleString('en-US', {minimumFractionDigits: 0, maximumFractionDigits: 0})}%</td>
                                                <td>Php ${parseFloat(assessment.Assessment_Value || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                                <td>${parseFloat(assessment.tax_rate || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}%</td>
                                                <td>Php ${parseFloat(assessment.tax_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                            </tr>
                                        `;
                                    }).join('')}
                                    <tr class="td-total-row">
                                        <td colspan="2"><strong>Total Market Value</strong></td>
                                        <td><strong>Php ${parseFloat(totals.market_value || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                                        <td colspan="2"><strong>Total Assessed Value</strong></td>
                                        <td><strong>Php ${parseFloat(totals.assessment_value || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                                        <td><strong>-</strong></td>
                                        <td><strong>Php ${parseFloat(totals.tax_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                                    </tr>
                                </tbody>
                            </table>
                            <div class="td-total-words">
                                <strong>Total Assessed Value (in words):</strong> ${numberToWords(parseFloat(totals.assessment_value || 0))} Pesos only<br>
                                <strong>Total Tax Value (in words):</strong> ${numberToWords(parseFloat(totals.tax_amount || 0))} Pesos only
                            </div>
                        </div>

                        <!-- Taxability and Effectivity -->
                        <div class="td-section">
                            <div class="td-section-title">Taxability and Effectivity</div>
                            <div class="td-checkbox-group">
                                ${(() => {
                                    const taxFlag = assessments.length > 0 ? (assessments[0].taxable ?? null) : null;
                                    const isTaxable = taxFlag === '1' || taxFlag === 1 || taxFlag === true || taxFlag === null; // default to taxable if missing
                                    const isExempt = !isTaxable;
                                    return `
                                        <div class="td-checkbox">
                                            <input type="checkbox" id="taxable" ${isTaxable ? 'checked' : ''} disabled>
                                            <label for="taxable">Taxable</label>
                                        </div>
                                        <div class="td-checkbox">
                                            <input type="checkbox" id="exempt" ${isExempt ? 'checked' : ''} disabled>
                                            <label for="exempt">Exempt</label>
                                        </div>
                                    `;
                                })()}
                            </div>
                            <div class="td-field-group">
                                <div class="td-field">
                                    <span class="td-field-label">Effectivity of Assessment/Reassessment:</span>
                                    <span class="td-field-label">Qtr.:</span>
                                    <span class="td-field-value">${assessments.length > 0 ? (assessments[0].effectivity_quarter || assessments[0].quarter || '1') : '1'}</span>
                                    <span class="td-field-label">Yr.:</span>
                                    <span class="td-field-value">${assessments.length > 0 ? (assessments[0].effectivity_year || assessments[0].year || new Date().getFullYear()) : new Date().getFullYear()}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Approval and Cancellation -->
                        <div class="td-section">
                            <div class="td-section-title">Approval and Cancellation</div>
                            <div class="td-field-group">
                                <div class="td-field">
                                    <span class="td-field-label">APPROVED BY:</span>
                                    <span class="td-field-value">${assessments.length > 0 ? (assessments[0].approved_by || assessments[0].approvedBy || '') : ''}</span>
                                    <span class="td-field-label">Date:</span>
                                    <span class="td-field-value">${assessments.length > 0 ? (assessments[0].approval_date || assessments[0].approvalDate || '') : ''}</span>
                                </div>
                                <div class="td-field">
                                    <span class="td-field-label">This declaration cancels TD No.:</span>
                                    <span class="td-field-value">${assessments.length > 0 ? (assessments[0].cancels_td_no || assessments[0].cancelsTdNo || 'NEW') : 'NEW'}</span>
                                </div>
                                <div class="td-field">
                                    <span class="td-field-label">Owner:</span>
                                    <span class="td-field-value">${owner.Lname || ''}, ${owner.Fname || ''} ${owner.Mname || ''}</span>
                                    <span class="td-field-label">Previous A.V. Php:</span>
                                    <span class="td-field-value">${assessments.length > 0 ? (assessments[0].previous_av || assessments[0].previousAv || 'NONE') : 'NONE'}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Memoranda -->
                        <div class="td-section">
                            <div class="td-section-title">Memoranda</div>
                            <div class="td-field-group">
                                <div class="td-field">
                                    <span class="td-field-label">Memoranda:</span>
                                    <span class="td-field-value">${assessments.length > 0 ? (assessments[0].memoranda || assessments[0].notes || '') : ''}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="td-section">
                            <div class="td-notes">
                                <p><strong>Notes:</strong> This declaration is for real property taxation purposes only and the valuation indicated herein are based on the schedule of unit market values prepared for the purpose and duly enacted into an Ordinance by the Sangguniang Panlungsod under Ordinance No. 15-07 dated March 9, 2015. It does not and cannot by itself alone confer any ownership or legal title to the property.</p>
                            </div>
                        </div>

                        <!-- Document Security -->
                        <div class="td-footer">
                            <div class="td-security">
                                <div class="td-document-info">
                                    <div class="td-document-title">TAX DECLARATION</div>
                                    <div class="td-certified">Certified Copy</div>
                                    <div class="td-official">OFFICIAL DOCUMENT</div>
                                    <div class="td-control">CTRL. NO. 0047609</div>
                                    <div class="td-seal">NOT VALID WITHOUT DRY SEAL</div>
                                    <div class="td-validation">Machine Validation: Printed by ranier/ 3:22:02 PM/8/5/2025</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            $('#viewModalContent').html(html);
        }

        // Helper function to convert numbers to words (handles large numbers)
        function numberToWords(num) {
            if (!num || isNaN(num)) return 'Zero';
            
            num = Math.floor(num); // Remove decimals
            
            if (num === 0) return 'Zero';
            
            const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine'];
            const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
            const teens = ['Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
            
            function convertChunk(n) {
                let str = '';
                const hundreds = Math.floor(n / 100);
                const remainder = n % 100;
                
                if (hundreds > 0) {
                    str += ones[hundreds] + ' Hundred ';
                }
                
                if (remainder >= 20) {
                    str += tens[Math.floor(remainder / 10)] + ' ';
                    if (remainder % 10 > 0) {
                        str += ones[remainder % 10] + ' ';
                    }
                } else if (remainder >= 10) {
                    str += teens[remainder - 10] + ' ';
                } else if (remainder > 0) {
                    str += ones[remainder] + ' ';
                }
                
                return str.trim();
            }
            
            let result = '';
            
            // Billions
            const billions = Math.floor(num / 1000000000);
            if (billions > 0) {
                result += convertChunk(billions) + ' Billion ';
                num %= 1000000000;
            }
            
            // Millions
            const millions = Math.floor(num / 1000000);
            if (millions > 0) {
                result += convertChunk(millions) + ' Million ';
                num %= 1000000;
            }
            
            // Thousands
            const thousands = Math.floor(num / 1000);
            if (thousands > 0) {
                result += convertChunk(thousands) + ' Thousand ';
                num %= 1000;
            }
            
            // Remaining hundreds, tens, ones
            if (num > 0) {
                result += convertChunk(num);
            }
            
            return result.trim();
        }
        
        // Tax Declaration Action Functions
        window.generateTaxDeclaration = function() {
            alert('Generate PDF functionality will be implemented here.');
            // TODO: Implement PDF generation
        };
        
        window.printTaxDeclaration = function() {
            try {
                var contentEl = document.getElementById('viewModalContent');
                if (!contentEl) {
                    alert('Nothing to print. Please open a tax declaration first.');
                    return;
                }
                var html = contentEl.innerHTML;

                var printWindow = window.open('', '_blank');
                if (!printWindow) {
                    alert('Pop-up blocked. Please allow pop-ups for this site to print.');
                    return;
                }

                var styles = `
                    <style>
                        * { box-sizing: border-box; margin: 0; padding: 0; }
                        body { 
                            font-family: Arial, sans-serif; 
                            color: #000; 
                            -webkit-print-color-adjust: exact; 
                            print-color-adjust: exact;
                            background: white;
                        }
                        
                        /* Official Tax Declaration Form Styles */
                        .tax-declaration-official {
                            font-family: Arial, sans-serif;
                            max-width: 8.5in;
                            width: 8.5in;
                            min-height: 14in;
                            margin: 0 auto;
                            background: white;
                            color: #000;
                            padding: 0.5in;
                            box-sizing: border-box;
                        }
                        
                        .tax-declaration-form {
                            padding: 20px;
                            border: 2px solid #000;
                        }
                        
                        .td-header {
                            text-align: center;
                            margin-bottom: 20px;
                        }
                        
                        .td-header-top {
                            display: flex;
                            justify-content: space-between;
                            margin-bottom: 10px;
                        }
                        
                        .td-number, .property-id {
                            display: flex;
                            flex-direction: column;
                        }
                        
                        .td-label {
                            font-weight: bold;
                            font-size: 12px;
                        }
                        
                        .td-value {
                            font-weight: bold;
                            font-size: 14px;
                            text-decoration: underline;
                        }
                        
                        .td-title h2 {
                            font-size: 18px;
                            font-weight: bold;
                            margin: 0;
                            text-decoration: underline;
                        }
                        
                        .td-section {
                            margin-bottom: 15px;
                            border-bottom: 1px solid #000;
                            padding-bottom: 10px;
                        }
                        
                        .td-section-title {
                            font-weight: bold;
                            font-size: 14px;
                            margin-bottom: 8px;
                            text-decoration: underline;
                        }
                        
                        .td-field-group {
                            display: flex;
                            flex-wrap: wrap;
                            gap: 10px;
                        }
                        
                        .td-field {
                            display: flex;
                            align-items: center;
                            margin-bottom: 5px;
                            min-width: 200px;
                        }
                        
                        .td-field-label {
                            font-weight: bold;
                            margin-right: 5px;
                            white-space: nowrap;
                        }
                        
                        .td-field-value {
                            border-bottom: 1px solid #000;
                            min-width: 100px;
                            padding: 2px 5px;
                            font-weight: normal;
                        }
                        
                        .boundaries .td-field {
                            width: 45%;
                        }
                        
                        .td-checkbox-group {
                            display: flex;
                            gap: 20px;
                            margin-bottom: 10px;
                        }
                        
                        .td-checkbox {
                            display: flex;
                            align-items: center;
                            gap: 5px;
                        }
                        
                        .td-checkbox input[type="checkbox"] {
                            margin: 0;
                        }
                        
                        .td-checkbox label {
                            font-weight: bold;
                            margin: 0;
                        }
                        
                        .td-assessment-table {
                            width: 100%;
                            border-collapse: collapse;
                            margin-bottom: 10px;
                        }
                        
                        .td-assessment-table th,
                        .td-assessment-table td {
                            border: 1px solid #000;
                            padding: 5px;
                            text-align: center;
                            font-size: 12px;
                        }
                        
                        .td-assessment-table th {
                            background-color: #f0f0f0;
                            font-weight: bold;
                        }
                        
                        .td-total-row {
                            font-weight: bold;
                            background-color: #f9f9f9;
                        }
                        
                        .td-total-words {
                            margin-top: 10px;
                            font-size: 12px;
                        }
                        
                        .td-notes {
                            font-size: 11px;
                            line-height: 1.4;
                            margin-top: 15px;
                        }
                        
                        .td-footer {
                            margin-top: 20px;
                            display: flex;
                            justify-content: flex-end;
                        }
                        
                        .td-security {
                            display: flex;
                            justify-content: center;
                            align-items: center;
                        }
                        
                        
                        .td-document-info {
                            text-align: center;
                        }
                        
                        .td-document-title {
                            font-weight: bold;
                            font-size: 12px;
                            margin-bottom: 5px;
                        }
                        
                        .td-certified {
                            font-weight: bold;
                            font-size: 16px;
                            margin-bottom: 5px;
                        }
                        
                        .td-official {
                            font-weight: bold;
                            font-size: 12px;
                            margin-bottom: 5px;
                        }
                        
                        .td-control {
                            font-weight: bold;
                            font-size: 12px;
                            color: #ff0000;
                            margin-bottom: 5px;
                        }
                        
                        .td-seal {
                            font-weight: bold;
                            font-size: 10px;
                            margin-bottom: 5px;
                        }
                        
                        .td-validation {
                            font-size: 9px;
                            color: #666;
                        }
                        
                        @page { 
                            size: Legal; 
                            margin: 0.5in; 
                        }
                        
                        @media print {
                            .no-print { display: none !important; }
                            .tax-declaration-official {
                                max-width: none;
                                width: 100%;
                                min-height: 14in;
                                margin: 0;
                                padding: 0.5in;
                                box-sizing: border-box;
                            }
                            
                            .tax-declaration-form {
                                border: none;
                                padding: 0;
                            }
                            
                            .td-field-value {
                                border-bottom: 1px solid #000;
                            }
                            
                            /* Optimize for Legal size */
                            .td-section {
                                margin-bottom: 10px;
                                page-break-inside: avoid;
                            }
                            
                            .td-assessment-table {
                                font-size: 10px;
                            }
                            
                            .td-assessment-table th,
                            .td-assessment-table td {
                                padding: 3px;
                            }
                        }
                    </style>
                `;

                var doc = `
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <meta charset="utf-8">
                        <title>Tax Declaration Form</title>
                        ${styles}
                    </head>
                    <body>
                        <div class="no-print" style="text-align:right; margin-bottom:10px; padding:10px;">
                            <button onclick="window.print();" style="padding:8px 15px; background:#007bff; color:white; border:none; border-radius:4px; cursor:pointer;">Print Tax Declaration</button>
                        </div>
                        ${html}
                    </body>
                    </html>
                `;

                printWindow.document.open();
                printWindow.document.write(doc);
                printWindow.document.close();
                printWindow.focus();
                // Give the new window a moment to render before printing
                setTimeout(function() { printWindow.print(); }, 500);
            } catch (e) {
                console.error('Print error:', e);
                alert('Unable to open print view.');
            }
        };
        
        window.exportTaxDeclaration = function() {
            alert('Export functionality will be implemented here.');
            // TODO: Implement export functionality
        };
        
        window.editTaxDeclaration = function() {
            alert('Edit functionality will be implemented here.');
            // TODO: Implement edit functionality
        };

        // Display tax declaration data in modal (legacy function)
        function displayTaxDeclaration(data) {
            const owner = data.owner;
            const coOwners = data.co_owners;
            const properties = data.properties;
            const totals = data.totals;
            
            let coOwnersText = 'None';
            if (coOwners && coOwners.length > 0) {
                const coOwnerNames = coOwners.map(co => `${co.Lname}, ${co.Fname} ${co.Mname}`.trim());
                coOwnersText = coOwnerNames.join('; ');
            }
            
            let propertiesHtml = '';
            if (properties && properties.length > 0) {
                properties.forEach(property => {
                    propertiesHtml += `
                        <div class="border rounded p-3 mb-3 bg-light">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-2"><strong>Lot No.:</strong> ${property.Lot_No || 'N/A'}</div>
                                    <div class="mb-2"><strong>Kind of Property:</strong> ${property.property_type}</div>
                                    <div class="mb-2"><strong>Classification:</strong> ${property.classification || 'N/A'}</div>
                                    <div class="mb-2"><strong>Area (sq.m.):</strong> ${parseFloat(property.Area || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-2"><strong>Market Value:</strong> ₱${parseFloat(property.Market_Value || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</div>
                                    <div class="mb-2"><strong>Actual Use:</strong> ${property.Actual_Use}</div>
                                    <div class="mb-2"><strong>Assessment Level:</strong> ${parseFloat(property.Assessment_Level || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}%</div>
                                    <div class="mb-2"><strong>Assessed Value:</strong> ₱${parseFloat(property.assessment_value || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</div>
                                    <div class="mb-2"><strong>Tax Rate:</strong> ${parseFloat(property.tax_rate || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}%</div>
                                    <div class="mb-2"><strong>Total Tax Amount:</strong> ₱${parseFloat(property.tax_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</div>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }
            
            const html = `
                <div class="tax-declaration-preview">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-file-alt"></i> Tax Declaration Preview</h5>
                        </div>
                        <div class="card-body">
                            <!-- Owner Information -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="mb-2"><strong>Owner:</strong> ${owner.Lname}, ${owner.Fname} ${owner.Mname}</div>
                                    <div class="mb-2"><strong>Owner's Address:</strong> ${owner.Address}</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-2"><strong>Property Location:</strong> Bago City</div>
                                    <div class="mb-2"><strong>Co-Owners:</strong> ${coOwnersText}</div>
                                </div>
                            </div>
                            
                            <!-- Property Details -->
                            <div class="mb-4">
                                <h6 class="text-primary mb-3"><i class="fas fa-home"></i> Property Details</h6>
                                ${propertiesHtml || '<p class="text-muted">No property data available</p>'}
                            </div>
                            
                            <!-- Totals -->
                            <div class="border-top pt-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-2"><strong>Total Market Value:</strong> ₱${parseFloat(totals.market_value || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-2"><strong>Total Assessed Value:</strong> ₱${parseFloat(totals.assessed_value || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</div>
                                    </div>
                                </div>
                                
                                <!-- Taxability Status -->
                                <div class="mt-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" checked disabled>
                                        <label class="form-check-label">
                                            <strong>TAXABLE</strong> - Properties subject to real property tax
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" disabled>
                                        <label class="form-check-label">
                                            <strong>EXEMPT</strong> - Properties exempt from real property tax
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            $('#viewModalContent').html(html);
        }

        // Test function to verify modal system
        window.testModal = function() {
            console.log('Testing modal system...');
            $('#viewModalContent').html(`
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <strong>Modal Test Successful!</strong><br>
                    The modal system is working correctly.<br>
                    <small>This modal should appear as an overlay on top of the page.</small>
                </div>
            `);
            
            if (typeof $.fn.modal !== 'undefined') {
                $('#viewTaxDeclarationModal').modal('show');
                console.log('Bootstrap modal test successful');
            } else if (typeof window.simpleModal !== 'undefined') {
                window.simpleModal.show('viewTaxDeclarationModal');
                console.log('Simple modal test successful');
            } else if (typeof window.forceShowModal !== 'undefined') {
                window.forceShowModal('viewTaxDeclarationModal');
                console.log('Force modal test successful');
            } else {
                console.error('No modal system available');
                alert('Modal system test failed');
            }
        };

        // Quick test function - call this from console to test
        window.quickModalTest = function() {
            console.log('Quick modal test starting...');
            var modal = document.getElementById('viewTaxDeclarationModal');
            if (modal) {
                modal.style.display = 'flex';
                modal.style.position = 'fixed';
                modal.style.top = '0';
                modal.style.left = '0';
                modal.style.width = '100%';
                modal.style.height = '100%';
                modal.style.backgroundColor = 'rgba(0,0,0,0.8)';
                modal.style.zIndex = '99999';
                modal.style.alignItems = 'center';
                modal.style.justifyContent = 'center';
                modal.style.pointerEvents = 'auto';
                
                var modalContent = modal.querySelector('.simple-modal-content');
                if (modalContent) {
                    modalContent.style.pointerEvents = 'auto';
                    modalContent.style.zIndex = '100000';
                    modalContent.style.position = 'relative';
                    modalContent.style.backgroundColor = 'white';
                    modalContent.style.padding = '20px';
                    modalContent.style.borderRadius = '5px';
                    modalContent.style.maxHeight = '80vh';
                    modalContent.style.overflow = 'auto';
                }
                
                console.log('Modal should now be visible and interactive');
                console.log('Click outside the white content area to close');
                
                // Add click handler to close on backdrop click
                modal.onclick = function(e) {
                    if (e.target === modal) {
                        modal.style.display = 'none';
                        console.log('Modal closed by backdrop click');
                    }
                };
            } else {
                console.error('Modal element not found');
            }
        };

        // Start initialization
        initializePage();
    </script>

</div> <!-- End content-wrapper -->
</div> <!-- End wrapper -->
</body>
<?php include 'includes/footer.php'; ?>
