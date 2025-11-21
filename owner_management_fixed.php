<?php
session_start();
require 'db_connect.php';

// Secure role check and redirect
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

// Handle deletion
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    
    try {
        // First delete co-owners associated with this owner
        $stmt = $pdo->prepare("DELETE FROM coowners WHERE Owner_ID = ?");
        $stmt->execute([$delete_id]);
    } catch (PDOException $e) {
        // coowners table doesn't exist yet, continue with owner deletion
    }
    
    // Then delete the owner
    $stmt = $pdo->prepare("DELETE FROM Owner WHERE Owner_ID = ?");
    $stmt->execute([$delete_id]);
    
    $_SESSION['message'] = "Owner deleted successfully!";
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

// Check if coowners table exists
try {
    $pdo->query("SELECT 1 FROM coowners LIMIT 1");
    $coowners_table_exists = true;
} catch (PDOException $e) {
    $coowners_table_exists = false;
}

// Get total count for pagination
if ($coowners_table_exists) {
    if (!empty($search)) {
        $count_stmt = $pdo->prepare("SELECT COUNT(DISTINCT o.Owner_ID) as total 
            FROM Owner o 
            LEFT JOIN coowners co ON o.Owner_ID = co.Owner_ID
            WHERE o.Fname LIKE :search OR o.Mname LIKE :search OR o.Lname LIKE :search 
            OR o.Address LIKE :search OR o.PIN LIKE :search OR o.Lot_No LIKE :search 
            OR o.Title_No LIKE :search OR o.TDN LIKE :search 
            OR co.Fname LIKE :search OR co.Mname LIKE :search OR co.Lname LIKE :search");
        $count_stmt->bindParam(':search', $searchQuery);
    } else {
        $count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM Owner");
    }
} else {
    if (!empty($search)) {
        $count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM Owner 
            WHERE Fname LIKE :search OR Mname LIKE :search OR Lname LIKE :search 
            OR Address LIKE :search OR PIN LIKE :search OR Lot_No LIKE :search 
            OR Title_No LIKE :search OR TDN LIKE :search");
        $count_stmt->bindParam(':search', $searchQuery);
    } else {
        $count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM Owner");
    }
}

$count_stmt->execute();
$total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Ensure page is within valid range
if ($page < 1) $page = 1;
if ($page > $total_pages) $page = $total_pages;

// Get paginated data with improved co-owners handling
if ($coowners_table_exists) {
    if (!empty($search)) {
        $stmt = $pdo->prepare("SELECT o.*, 
            GROUP_CONCAT(
                CASE 
                    WHEN co.CoOwner_ID IS NOT NULL 
                    THEN CONCAT(TRIM(co.Fname), ' ', TRIM(co.Mname), ' ', TRIM(co.Lname))
                    ELSE NULL 
                END 
                SEPARATOR '; '
            ) as co_owners 
            FROM Owner o 
            LEFT JOIN coowners co ON o.Owner_ID = co.Owner_ID
            WHERE o.Fname LIKE :search OR o.Mname LIKE :search OR o.Lname LIKE :search 
            OR o.Address LIKE :search OR o.PIN LIKE :search OR o.Lot_No LIKE :search 
            OR o.Title_No LIKE :search OR o.TDN LIKE :search 
            OR co.Fname LIKE :search OR co.Mname LIKE :search OR co.Lname LIKE :search
            GROUP BY o.Owner_ID, o.Fname, o.Mname, o.Lname, o.Address, o.PIN, o.Lot_No, o.Title_No, o.TDN
            ORDER BY o.Lname ASC
            LIMIT :limit OFFSET :offset");
        $stmt->bindParam(':search', $searchQuery);
        $stmt->bindParam(':limit', $records_per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    } else {
        $stmt = $pdo->prepare("SELECT o.*, 
            GROUP_CONCAT(
                CASE 
                    WHEN co.CoOwner_ID IS NOT NULL 
                    THEN CONCAT(TRIM(co.Fname), ' ', TRIM(co.Mname), ' ', TRIM(co.Lname))
                    ELSE NULL 
                END 
                SEPARATOR '; '
            ) as co_owners 
            FROM Owner o 
            LEFT JOIN coowners co ON o.Owner_ID = co.Owner_ID
            GROUP BY o.Owner_ID, o.Fname, o.Mname, o.Lname, o.Address, o.PIN, o.Lot_No, o.Title_No, o.TDN
            ORDER BY o.Lname ASC
            LIMIT :limit OFFSET :offset");
        $stmt->bindParam(':limit', $records_per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    }
} else {
    // Fallback to original query without co-owners
    if (!empty($search)) {
        $stmt = $pdo->prepare("SELECT *, NULL as co_owners FROM Owner 
            WHERE Fname LIKE :search OR Mname LIKE :search OR Lname LIKE :search 
            OR Address LIKE :search OR PIN LIKE :search OR Lot_No LIKE :search 
            OR Title_No LIKE :search OR TDN LIKE :search 
            ORDER BY Lname ASC
            LIMIT :limit OFFSET :offset");
        $stmt->bindParam(':search', $searchQuery);
        $stmt->bindParam(':limit', $records_per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    } else {
        $stmt = $pdo->prepare("SELECT *, NULL as co_owners FROM Owner 
            ORDER BY Lname ASC
            LIMIT :limit OFFSET :offset");
        $stmt->bindParam(':limit', $records_per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    }
}

$stmt->execute();
$owners = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug: Log the query results for troubleshooting
if (isset($_GET['debug']) && $_GET['debug'] == '1') {
    echo "<div class='alert alert-info'>";
    echo "<strong>Debug Info:</strong><br>";
    echo "CoOwners table exists: " . ($coowners_table_exists ? 'Yes' : 'No') . "<br>";
    echo "Number of owners found: " . count($owners) . "<br>";
    if (count($owners) > 0) {
        echo "Sample owner data:<br>";
        echo "<pre>" . print_r($owners[0], true) . "</pre>";
    }
    echo "</div>";
}

// Set page title for the header
$page_title = "Property Owner Management";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $page_title; ?> - TMCR & GIS</title>
    
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <!-- Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>

<body class="hold-transition sidebar-mini">
<div class="wrapper">

<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1><?php echo $page_title; ?></h1>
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
              <h3 class="card-title">Registered Property Owners</h3>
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

              <!-- Database Status -->
              <div class="row mb-3">
                <div class="col-md-12">
                  <div class="alert alert-info">
                    <strong>Database Status:</strong> 
                    Co-owners table: <?php echo $coowners_table_exists ? '<span class="text-success">Available</span>' : '<span class="text-warning">Not Available</span>'; ?>
                    <?php if (!$coowners_table_exists): ?>
                      <a href="create_coowners_table.php" class="btn btn-sm btn-warning ml-2">Create Co-Owners Table</a>
                    <?php endif; ?>
                    <a href="check_coowners_db.php" class="btn btn-sm btn-info ml-2">Check Database</a>
                    <a href="debug_coowners.php" class="btn btn-sm btn-secondary ml-2">Debug Co-Owners</a>
                  </div>
                </div>
              </div>

              <!-- Search Bar -->
              <form method="get" class="mb-3">
                <div class="input-group">
                  <input type="text" name="search" class="form-control" placeholder="Search owner..." value="<?= htmlspecialchars($search); ?>">
                  <div class="input-group-append">
                    <button class="btn btn-primary" type="submit">
                      <i class="fas fa-search"></i> Search
                    </button>
                  </div>
                </div>
              </form>

              <div class="table-responsive">
                <table class="table table-bordered table-hover">
                  <thead class="thead-dark">
                    <tr>
                      <th>Full Name</th>
                      <th>Co-Owners</th>
                      <th>TDN</th>
                      <th>PIN</th>
                      <th>Lot Number</th>
                      <th>Title Number</th>
                      <th>Address</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (count($owners) > 0): ?>
                      <?php foreach ($owners as $row): 
                        // Format TDN for display
                        $tdn = $row['TDN'];
                        $formatted_tdn = (strlen($tdn) == 12) ? 
                            substr($tdn, 0, 4) . '-' . substr($tdn, 4, 3) . '-' . substr($tdn, 7, 5) : 
                            $tdn;
                        
                        // Format PIN for display
                        $pin = $row['PIN'];
                        $formatted_pin = (strlen($pin) == 15) ? 
                            substr($pin, 0, 3) . '-' . substr($pin, 3, 2) . '-' . 
                            substr($pin, 5, 3) . '-' . substr($pin, 8, 3) . '-' . substr($pin, 11, 4) : 
                            $pin;
                        
                        // Handle co-owners display
                        $co_owners = trim($row['co_owners'] ?? '');
                        $has_co_owners = !empty($co_owners) && $co_owners !== 'NULL' && $co_owners !== '';
                      ?>
                        <tr>
                          <td>
                            <strong><?= htmlspecialchars($row['Lname'] . ', ' . $row['Fname'] . ' ' . $row['Mname']); ?></strong>
                          </td>
                          <td>
                            <?php if ($has_co_owners): ?>
                              <div class="co-owners-list">
                                <?php 
                                $co_owners_array = explode(';', $co_owners);
                                foreach ($co_owners_array as $co_owner): 
                                  $co_owner = trim($co_owner);
                                  if (!empty($co_owner)):
                                ?>
                                  <span class="badge badge-info mb-1"><?= htmlspecialchars($co_owner); ?></span><br>
                                <?php 
                                  endif;
                                endforeach; 
                                ?>
                              </div>
                            <?php else: ?>
                              <span class="text-muted">No co-owners</span>
                            <?php endif; ?>
                          </td>
                          <td><?= htmlspecialchars($formatted_tdn); ?></td>
                          <td><?= htmlspecialchars($formatted_pin); ?></td>
                          <td><?= htmlspecialchars($row['Lot_No']); ?></td>
                          <td><?= htmlspecialchars($row['Title_No']); ?></td>
                          <td><?= htmlspecialchars($row['Address']); ?></td>
                          <td>
                            <div class="btn-group" role="group">
                              <a href="edit_owner.php?id=<?= $row['Owner_ID']; ?>" class="btn btn-warning btn-sm">
                                <i class="fas fa-edit"></i> Edit
                              </a>
                              <a href="owner_management.php?delete_id=<?= $row['Owner_ID']; ?>" 
                                 class="btn btn-danger btn-sm" 
                                 onclick="return confirm('Are you sure you want to delete this owner? This action cannot be undone.')">
                                <i class="fas fa-trash"></i> Delete
                              </a>
                            </div>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <tr>
                        <td colspan="8" class="text-center">No owners found.</td>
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
                      <?php endif; ?>
                      
                      <!-- Page Numbers -->
                      <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                          <a class="page-link" href="?page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"><?= $i ?></a>
                        </li>
                      <?php endfor; ?>
                      
                      <!-- Next Page -->
                      <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                          <a class="page-link" href="?page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">
                            Next <i class="fas fa-chevron-right"></i>
                          </a>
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
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>

</div>

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>

<script>
function confirmDelete(ownerId) {
    return confirm('Are you sure you want to delete this owner? This action cannot be undone.');
}
</script>

</body>
</html>
