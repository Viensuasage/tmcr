<?php
session_start();
require 'db_connect.php';

// Check if user is logged in and has permission
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

// Include role access control
require_once 'includes/simple_session.php';

// Check if user is logged in (both superadmin and admin can access)
if (!isLoggedIn()) {
    header("Location: dashboard.php?error=unauthorized");
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_declaration'])) {
        $declaration_id = $_POST['declaration_id'];
        
        try {
            // Delete declaration properties first
            $delete_properties_stmt = $pdo->prepare("DELETE FROM tax_declaration_properties WHERE declaration_id = ?");
            $delete_properties_stmt->execute([$declaration_id]);
            
            // Delete declaration
            $delete_stmt = $pdo->prepare("DELETE FROM tax_declarations WHERE declaration_id = ?");
            $delete_stmt->execute([$declaration_id]);
            
            $_SESSION['success_message'] = "Tax declaration deleted successfully!";
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error deleting tax declaration: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['update_status'])) {
        $declaration_id = $_POST['declaration_id'];
        $new_status = $_POST['new_status'];
        
        try {
            $update_stmt = $pdo->prepare("UPDATE tax_declarations SET status = ?, updated_at = NOW() WHERE declaration_id = ?");
            $update_stmt->execute([$new_status, $declaration_id]);
            
            $_SESSION['success_message'] = "Declaration status updated successfully!";
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error updating status: " . $e->getMessage();
        }
    }
}

// Get search parameters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status_filter'] ?? '';
$year_filter = $_GET['year_filter'] ?? '';
$barangay_filter = $_GET['barangay_filter'] ?? '';

// Pagination settings
$records_per_page = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Build search query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(td.declaration_number LIKE ? OR o.Fname LIKE ? OR o.Lname LIKE ? OR o.PIN LIKE ? OR o.TDN LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
}

if (!empty($status_filter)) {
    $where_conditions[] = "td.status = ?";
    $params[] = $status_filter;
}

if (!empty($year_filter)) {
    $where_conditions[] = "td.year = ?";
    $params[] = $year_filter;
}

if (!empty($barangay_filter)) {
    $where_conditions[] = "o.Barangay = ?";
    $params[] = $barangay_filter;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total 
              FROM tax_declarations td
              INNER JOIN owner o ON td.owner_id = o.Owner_ID AND td.tdn = o.TDN
              $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Ensure page is within valid range
if ($page < 1) $page = 1;
if ($page > $total_pages) $page = $total_pages;

// Get paginated data
$sql = "SELECT 
            td.*,
            o.Fname,
            o.Mname,
            o.Lname,
            o.Address,
            o.PIN,
            o.TDN,
            o.Barangay,
            u.full_name as created_by_name,
            COUNT(tdp.property_id) as property_count
        FROM tax_declarations td
        INNER JOIN owner o ON td.owner_id = o.Owner_ID AND td.tdn = o.TDN
        LEFT JOIN users u ON td.created_by = u.user_id
        LEFT JOIN tax_declaration_properties tdp ON td.declaration_id = tdp.declaration_id
        $where_clause
        GROUP BY td.declaration_id
        ORDER BY td.created_at DESC
        LIMIT $records_per_page OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$declarations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get filter options
$barangay_stmt = $pdo->prepare("SELECT DISTINCT o.Barangay FROM tax_declarations td INNER JOIN owner o ON td.owner_id = o.owner_id WHERE o.Barangay IS NOT NULL AND o.Barangay != '' ORDER BY o.Barangay");
$barangay_stmt->execute();
$barangays = $barangay_stmt->fetchAll(PDO::FETCH_COLUMN);

$year_stmt = $pdo->prepare("SELECT DISTINCT year FROM tax_declarations ORDER BY year DESC");
$year_stmt->execute();
$years = $year_stmt->fetchAll(PDO::FETCH_COLUMN);

$statuses = ['active', 'cancelled', 'amended', 'paid'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tax Declarations - TMCR & GIS</title>
    <!-- AdminLTE 3 CSS (includes Bootstrap 4) -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }
        
        .main-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .content-header {
            background: white;
            border-bottom: 1px solid #dee2e6;
            padding: 1rem 0;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px 10px 0 0 !important;
            border: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 6px;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        .form-control, .form-select {
            border-radius: 6px;
            border: 1px solid #dee2e6;
            padding: 0.5rem 0.75rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .table {
            border-radius: 8px;
            overflow: hidden;
        }
        
        .table thead th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            font-weight: 600;
        }
        
        .table tbody tr:hover {
            background-color: rgba(102, 126, 234, 0.05);
        }
        
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-active { background-color: #d4edda; color: #155724; }
        .status-cancelled { background-color: #f8d7da; color: #721c24; }
        .status-amended { background-color: #fff3cd; color: #856404; }
        .status-paid { background-color: #d1ecf1; color: #0c5460; }
        
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            text-align: center;
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stats-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .alert {
            border-radius: 8px;
            border: none;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini">
    <div class="wrapper">
        <!-- Include sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <!-- Content Header -->
            <div class="content-header">
                <div class="container-fluid">
                    <div class="row mb-2">
                        <div class="col-sm-6">
                            <h1 class="m-0">
                                <i class="fas fa-database me-2"></i>Manage Tax Declarations
                            </h1>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-right">
                                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                                <li class="breadcrumb-item"><a href="tax_declaration_management.php">Tax Declaration</a></li>
                                <li class="breadcrumb-item active">Manage Records</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main content -->
            <section class="content">
                <div class="container-fluid">
                    <!-- Error/Success Messages -->
                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-lg-3 col-md-6">
                            <div class="stats-card">
                                <div class="stats-number"><?php echo number_format($total_records); ?></div>
                                <div class="stats-label">Total Declarations</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <div class="stats-card">
                                <div class="stats-number"><?php echo count($years); ?></div>
                                <div class="stats-label">Years Covered</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <div class="stats-card">
                                <div class="stats-number"><?php echo count($barangays); ?></div>
                                <div class="stats-label">Barangays</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <div class="stats-card">
                                <div class="stats-number"><?php echo count($statuses); ?></div>
                                <div class="stats-label">Status Types</div>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filter -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-search me-2"></i>Search & Filter Declarations
                            </h3>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label for="search" class="form-label">Search</label>
                                            <input type="text" class="form-control" id="search" name="search" 
                                                   placeholder="Declaration #, Name, PIN, TDN..." value="<?php echo htmlspecialchars($search); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="mb-3">
                                            <label for="status_filter" class="form-label">Status</label>
                                            <select class="form-select" id="status_filter" name="status_filter">
                                                <option value="">All Status</option>
                                                <?php foreach ($statuses as $status): ?>
                                                    <option value="<?php echo $status; ?>" <?php echo ($status_filter == $status) ? 'selected' : ''; ?>>
                                                        <?php echo ucfirst($status); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="mb-3">
                                            <label for="year_filter" class="form-label">Year</label>
                                            <select class="form-select" id="year_filter" name="year_filter">
                                                <option value="">All Years</option>
                                                <?php foreach ($years as $year): ?>
                                                    <option value="<?php echo $year; ?>" <?php echo ($year_filter == $year) ? 'selected' : ''; ?>>
                                                        <?php echo $year; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label for="barangay_filter" class="form-label">Barangay</label>
                                            <select class="form-select" id="barangay_filter" name="barangay_filter">
                                                <option value="">All Barangays</option>
                                                <?php foreach ($barangays as $barangay): ?>
                                                    <option value="<?php echo htmlspecialchars($barangay); ?>" <?php echo ($barangay_filter == $barangay) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($barangay); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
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

                    <!-- Declarations Table -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-list me-2"></i>Tax Declarations
                                <span class="badge bg-light text-dark ms-2"><?php echo number_format($total_records); ?> records</span>
                            </h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($declarations)): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Declaration #</th>
                                                <th>Owner Name</th>
                                                <th>TDN</th>
                                                <th>Year</th>
                                                <th>Type</th>
                                                <th>Properties</th>
                                                <th>Total Value</th>
                                                <th>Tax Due</th>
                                                <th>Status</th>
                                                <th>Created</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($declarations as $declaration): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($declaration['declaration_number']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars(trim($declaration['Lname'] . ', ' . $declaration['Fname'] . ' ' . $declaration['Mname'])); ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($declaration['Barangay']); ?></small>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($declaration['TDN']); ?></td>
                                                    <td><?php echo htmlspecialchars($declaration['year']); ?></td>
                                                    <td><?php echo ucfirst(htmlspecialchars($declaration['declaration_type'])); ?></td>
                                                    <td>
                                                        <span class="badge bg-primary"><?php echo $declaration['property_count']; ?></span>
                                                    </td>
                                                    <td>₱<?php echo number_format($declaration['total_assessed_value'], 2); ?></td>
                                                    <td>₱<?php echo number_format($declaration['total_tax'], 2); ?></td>
                                                    <td>
                                                        <span class="status-badge status-<?php echo $declaration['status']; ?>">
                                                            <?php echo ucfirst($declaration['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <small><?php echo date('M d, Y', strtotime($declaration['created_at'])); ?></small>
                                                        <br><small class="text-muted">by <?php echo htmlspecialchars($declaration['created_by_name'] ?? 'System'); ?></small>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <a href="print_tax_declaration.php?id=<?php echo $declaration['declaration_id']; ?>" 
                                                               class="btn btn-sm btn-info" target="_blank">
                                                                <i class="fas fa-print"></i>
                                                            </a>
                                                            <button type="button" class="btn btn-sm btn-warning" 
                                                                    onclick="editStatus(<?php echo $declaration['declaration_id']; ?>, '<?php echo $declaration['status']; ?>')">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-sm btn-danger" 
                                                                    onclick="deleteDeclaration(<?php echo $declaration['declaration_id']; ?>, '<?php echo htmlspecialchars($declaration['declaration_number']); ?>')">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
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
                                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status_filter=<?php echo urlencode($status_filter); ?>&year_filter=<?php echo urlencode($year_filter); ?>&barangay_filter=<?php echo urlencode($barangay_filter); ?>">Previous</a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                                <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status_filter=<?php echo urlencode($status_filter); ?>&year_filter=<?php echo urlencode($year_filter); ?>&barangay_filter=<?php echo urlencode($barangay_filter); ?>"><?php echo $i; ?></a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $total_pages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status_filter=<?php echo urlencode($status_filter); ?>&year_filter=<?php echo urlencode($year_filter); ?>&barangay_filter=<?php echo urlencode($barangay_filter); ?>">Next</a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-file-invoice fa-3x text-muted mb-3"></i>
                                    <h4>No Tax Declarations Found</h4>
                                    <p class="text-muted">No tax declarations match your search criteria. Try adjusting your filters.</p>
                                    <a href="tax_declaration_management.php" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Generate New Declaration
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- Edit Status Modal -->
    <div class="modal fade" id="editStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Declaration Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" id="edit_declaration_id" name="declaration_id">
                        <div class="mb-3">
                            <label for="new_status" class="form-label">New Status</label>
                            <select class="form-select" id="new_status" name="new_status" required>
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?php echo $status; ?>"><?php echo ucfirst($status); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_status" class="btn btn-warning">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Tax Declaration</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" id="delete_declaration_id" name="declaration_id">
                        <p>Are you sure you want to delete this tax declaration?</p>
                        <p><strong>Declaration Number:</strong> <span id="delete_declaration_number"></span></p>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            This action cannot be undone. All associated property records will also be deleted.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_declaration" class="btn btn-danger">Delete Declaration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <!-- AdminLTE 3 JS (includes Bootstrap 4) -->
    <script src="dist/js/adminlte.min.js"></script>
    
    <script>
        function editStatus(declarationId, currentStatus) {
            document.getElementById('edit_declaration_id').value = declarationId;
            document.getElementById('new_status').value = currentStatus;
            new bootstrap.Modal(document.getElementById('editStatusModal')).show();
        }
        
        function deleteDeclaration(declarationId, declarationNumber) {
            document.getElementById('delete_declaration_id').value = declarationId;
            document.getElementById('delete_declaration_number').textContent = declarationNumber;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
    </script>
</body>
</html>
