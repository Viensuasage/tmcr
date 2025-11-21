<?php
// assessment_management.php
session_start();
require 'db_connect.php';

$page_title = "Assessment Management";
include 'includes/header.php';

// Debug: Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    error_log("POST request received: " . print_r($_POST, true));
}

// Clear any previous error messages when page loads
if (isset($_SESSION['error'])) {
    unset($_SESSION['error']);
}

// Handle delete action
if (isset($_POST['delete_assessment'])) {
    $assessment_id = $_POST['assessment_id'];
    
    // Debug: Log the received assessment ID
    error_log("Delete request received for assessment ID: " . $assessment_id);
     
    try {
        // Check if assessment exists first
        $check_stmt = $pdo->prepare("SELECT id, kind FROM assessment WHERE id = ?");
        $check_stmt->execute([$assessment_id]);
        $assessment_exists = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$assessment_exists) {
            $_SESSION['error'] = "Assessment with ID " . $assessment_id . " not found.";
            header("Location: assessment_management.php");
            exit;
        }
        
        error_log("Assessment found: " . print_r($assessment_exists, true));
        
        // Delete the assessment record
        $stmt = $pdo->prepare("DELETE FROM assessment WHERE id = ?");
        $stmt->execute([$assessment_id]);
        
        // Verify deletion
        $rowCount = $stmt->rowCount();
        error_log("Rows affected by delete: " . $rowCount);
        
        // Double-check: verify the record is actually gone
        $verify_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM assessment WHERE id = ?");
        $verify_stmt->execute([$assessment_id]);
        $remaining_count = $verify_stmt->fetch(PDO::FETCH_ASSOC)['count'];
        error_log("Remaining records with this ID: " . $remaining_count);
        
        if ($rowCount > 0) {
            // Assessment deleted successfully
            $_SESSION['success'] = "Assessment deleted successfully!";
            
            // Force a hard redirect with cache-busting
            header("Location: assessment_management.php?deleted=" . time());
            header("Cache-Control: no-cache, no-store, must-revalidate");
            header("Pragma: no-cache");
            header("Expires: 0");
            exit;
        } else {
            // No rows were deleted
            $_SESSION['error'] = "No assessment found with that ID or deletion failed.";
            header("Location: assessment_management.php");
            exit;
        }
    } catch (PDOException $e) {
        error_log("Database error during deletion: " . $e->getMessage());
        $_SESSION['error'] = "Error deleting assessment: " . $e->getMessage();
        header("Location: assessment_management.php");
        exit;
    }
}

$search = $_GET['search'] ?? '';
$searchQuery = "%$search%";

try {
    // First check if CoOwners table exists
    $coowners_exists = false;
    try {
        $pdo->query("SELECT 1 FROM CoOwners LIMIT 1");
        $coowners_exists = true;
    } catch (PDOException $e) {
        $coowners_exists = false;
    }
    
    if ($coowners_exists) {
        // Query with co-owners
        $stmt = $pdo->prepare("
            SELECT 
                a.id as assessment_id,
                a.kind,
                a.class,
                a.actual_use,
                a.sub_class,
                a.area,
                a.unit_value,
                a.base_market,
                a.adjusted_market_value,
                a.assessment_level,
                a.Assessment_Value as assessment_value,
                a.tax_rate,
                a.tax_amount,
                p.Property_Identification_No, 
                p.PIN,
                p.TDN,
                p.Barangay,
                o.Fname, 
                o.Mname, 
                o.Lname,
                GROUP_CONCAT(
                    CONCAT(co.fname, ' ', COALESCE(co.mname, ''), ' ', co.lname) 
                    SEPARATOR ', '
                ) as co_owners
            FROM `assessment` a
            LEFT JOIN `property` p ON a.Property_ID = p.Property_ID
            LEFT JOIN `owner` o ON p.owner_id = o.owner_id
            LEFT JOIN `co_owners` co ON o.owner_id = co.primary_owner_id
            WHERE a.Property_ID > 0 
                AND (a.kind LIKE ? 
                OR a.class LIKE ? 
                OR a.actual_use LIKE ? 
                OR a.sub_class LIKE ? 
                OR a.area LIKE ? 
                OR a.unit_value LIKE ? 
                OR a.base_market LIKE ? 
                OR a.adjusted_market_value LIKE ? 
                OR a.assessment_level LIKE ? 
                OR a.Assessment_Value LIKE ? 
                OR p.Property_Identification_No LIKE ?
                OR CONCAT(o.Lname, ', ', o.Fname) LIKE ?)
            GROUP BY a.id, a.kind, a.class, a.actual_use, a.sub_class, a.area, a.unit_value, 
                     a.base_market, a.adjusted_market_value, a.assessment_level, a.Assessment_Value,
                     a.tax_rate, a.tax_amount, p.Property_Identification_No, p.PIN, p.TDN, p.Barangay,
                     o.Fname, o.Mname, o.Lname
            ORDER BY a.id DESC
        ");
    } else {
        // Query without co-owners (table doesn't exist)
        $stmt = $pdo->prepare("
            SELECT 
                a.id as assessment_id,
                a.kind,
                a.class,
                a.actual_use,
                a.sub_class,
                a.area,
                a.unit_value,
                a.base_market,
                a.adjusted_market_value,
                a.assessment_level,
                a.Assessment_Value as assessment_value,
                a.tax_rate,
                a.tax_amount,
                p.Property_Identification_No, 
                p.PIN,
                p.TDN,
                p.Barangay,
                o.Fname, 
                o.Mname, 
                o.Lname,
                NULL as co_owners
            FROM `assessment` a
            LEFT JOIN `property` p ON a.Property_ID = p.Property_ID
            LEFT JOIN `owner` o ON p.owner_id = o.owner_id
            WHERE a.Property_ID > 0 
                AND (a.kind LIKE ? 
                OR a.class LIKE ? 
                OR a.actual_use LIKE ? 
                OR a.sub_class LIKE ? 
                OR a.area LIKE ? 
                OR a.unit_value LIKE ? 
                OR a.base_market LIKE ? 
                OR a.adjusted_market_value LIKE ? 
                OR a.assessment_level LIKE ? 
                OR a.Assessment_Value LIKE ? 
                OR p.Property_Identification_No LIKE ?
                OR CONCAT(o.Lname, ', ', o.Fname) LIKE ?)
            ORDER BY a.id DESC
        ");
    }
    
    $stmt->execute([
        $searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery,
        $searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery,
        $searchQuery, $searchQuery
    ]);
    
    $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: Log the first few assessments to see what data we're getting
    error_log("First assessment data: " . print_r($assessments[0] ?? 'No assessments', true));
    
    // Debug: Test the JOIN separately
    try {
        $testQuery = $pdo->query("
            SELECT a.id, p.Property_ID, p.owner_id, o.owner_id, o.Fname, o.Lname, p.PIN
            FROM assessment a
            LEFT JOIN property p ON a.Property_ID = p.Property_ID
            LEFT JOIN owner o ON p.owner_id = o.owner_id
            LIMIT 3
        ");
        $testResults = $testQuery->fetchAll(PDO::FETCH_ASSOC);
        error_log("Test JOIN results: " . print_r($testResults, true));
    } catch (PDOException $e) {
        error_log("Test JOIN error: " . $e->getMessage());
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching assessments: " . $e->getMessage();
    $assessments = [];
}

// Set page title for the header
$page_title = "Property Assessment Management";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $page_title . ' - TMCR & GIS'; ?></title>
    
    <!-- Prevent caching for this page -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    
    <!-- Google Fonts -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700&display=fallback">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    
    <!-- Ionicons -->
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    
    <!-- AdminLTE CSS (includes Bootstrap 3) -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">

<style>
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

.actions-column {
    text-align: center;
    white-space: nowrap;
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

/* Property PIN column styling - prevent text wrapping */
.table tbody td:nth-child(2) {
  white-space: nowrap;
  min-width: 120px;
}

/* Edit button styling with yellow background */
.btn-info.btn-sm {
    background-color: #FFD700 !important;
    border-color: #FFD700 !important;
    color: #333 !important;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-info.btn-sm:hover {
    background-color: #FFC107 !important;
    border-color: #FFC107 !important;
    color: #333 !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(255, 215, 0, 0.3);
}

.btn-info.btn-sm:focus {
    background-color: #FFC107 !important;
    border-color: #FFC107 !important;
    color: #333 !important;
    box-shadow: 0 0 0 0.2rem rgba(255, 215, 0, 0.25);
}

/* Delete button styling */
.btn-danger.btn-sm {
    background-color: #dc3545 !important;
    border-color: #dc3545 !important;
    color: white !important;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-danger.btn-sm:hover {
    background-color: #c82333 !important;
    border-color: #bd2130 !important;
    color: white !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(220, 53, 69, 0.3);
}

.btn-danger.btn-sm:focus {
    background-color: #c82333 !important;
    border-color: #bd2130 !important;
    color: white !important;
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
}

/* Delete modal styling with light blue background */
#deleteModal .modal-content {
    border: none;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

#deleteModal .modal-header {
    background-color: #87CEEB !important;
    color: #333 !important;
    border-bottom: 2px solid #7BB8D9;
    border-radius: 10px 10px 0 0;
}

#deleteModal .modal-title {
    color: #333 !important;
    font-weight: 600;
}

#deleteModal .close {
    color: #333 !important;
    opacity: 0.7;
}

#deleteModal .close:hover {
    opacity: 1;
}

#deleteModal .modal-body {
    background-color: #f8f9fa;
    padding: 20px;
}

#deleteModal .assessment-details {
    background-color: #87CEEB;
    padding: 10px;
    border-radius: 5px;
    margin: 10px 0;
}

#deleteModal .text-danger {
    color: #dc3545 !important;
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
    background-color: #007bff !important;
    border-color: #007bff !important;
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
    background-color: #0056b3 !important;
    border-color: #0056b3 !important;
    color: white !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 123, 255, 0.3);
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

#deleteModal .modal-footer {
    background-color: #f8f9fa;
    border-top: 1px solid #dee2e6;
    border-radius: 0 0 10px 10px;
}

#deleteModal .btn-secondary {
    background-color: #6c757d;
    border-color: #6c757d;
}

#deleteModal .btn-danger {
    background-color: #dc3545;
    border-color: #dc3545;
}
</style>
</head>

<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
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
              <h3 class="card-title">Assessment Records</h3>
              <div class="card-tools">
                <a href="add_assessment.php" class="btn btn-primary btn-sm">
                  <i class="fas fa-plus"></i> Add New Assessment
                </a>
              </div>
            </div>
                         <div class="card-body">
               <!-- Debug Information -->
               <?php if (isset($_GET['debug'])): ?>
                 <div class="alert alert-info">
                   <strong>Debug Info:</strong><br>
                   POST data: <?= print_r($_POST, true) ?><br>
                   GET data: <?= print_r($_GET, true) ?><br>
                   Session data: <?= print_r($_SESSION, true) ?>
                 </div>
               <?php endif; ?>
               
               <!-- Test Delete Form -->
               <?php if (isset($_GET['test'])): ?>
                 <div class="alert alert-warning">
                   <strong>Test Delete Form:</strong><br>
                   <form method="POST" style="display: inline;">
                     <input type="number" name="assessment_id" placeholder="Assessment ID" required>
                     <button type="submit" name="delete_assessment" class="btn btn-danger btn-sm">Test Delete</button>
                   </form>
                 </div>
               <?php endif; ?>
               
               <!-- Show Raw Assessment Data -->
               <?php if (isset($_GET['raw'])): ?>
                 <div class="alert alert-info">
                   <strong>Raw Assessment Data:</strong><br>
                   <pre><?= print_r($assessments, true) ?></pre>
                 </div>
               <?php endif; ?>
               
               <!-- Debug Information -->
               <?php if (isset($_GET['debug'])): ?>
                 <div class="alert alert-info">
                   <strong>Debug Info:</strong><br>
                   Total assessments: <?= count($assessments) ?><br>
                   First assessment data: <pre><?= print_r($assessments[0] ?? 'No assessments', true) ?></pre>
                   <br><strong>Sample of all assessments:</strong><br>
                   <pre><?= print_r(array_slice($assessments, 0, 3), true) ?></pre>
                   <br><strong>Test JOIN Results:</strong><br>
                   <?php
                   try {
                       $testQuery = $pdo->query("
                           SELECT a.id, p.Property_ID, p.owner_id, o.owner_id, o.Fname, o.Lname, p.PIN
                           FROM assessment a
                           LEFT JOIN property p ON a.Property_ID = p.Property_ID
                           LEFT JOIN owner o ON p.owner_id = o.owner_id
                           LIMIT 3
                       ");
                       $testResults = $testQuery->fetchAll(PDO::FETCH_ASSOC);
                       echo "<pre>" . print_r($testResults, true) . "</pre>";
                   } catch (PDOException $e) {
                       echo "<strong>Test JOIN Error:</strong> " . $e->getMessage();
                   }
                   ?>
                 </div>
               <?php endif; ?>
               
               <!-- Success/Error Messages -->
               <?php if (isset($_SESSION['success'])): ?>
                 <div class="alert alert-success alert-dismissible">
                   <button type="button" class="close" data-dismiss="alert">&times;</button>
                   <?= $_SESSION['success'] ?>
                 </div>
                 <?php unset($_SESSION['success']); ?>
               <?php endif; ?>
               
               <?php if (isset($_SESSION['error'])): ?>
                 <div class="alert alert-danger alert-dismissible">
                   <button type="button" class="close" data-dismiss="alert">&times;</button>
                   <?= $_SESSION['error'] ?>
                 </div>
                 <?php unset($_SESSION['error']); ?>
               <?php endif; ?>
               
               <!-- Search Form -->
               <form method="GET" class="mb-3">
                <div class="input-group">
                  <input type="text" class="form-control" name="search" placeholder="Search assessments..." value="<?= htmlspecialchars($search) ?>">
                  <div class="input-group-append">
                    <button type="submit" class="btn btn-primary">
                      <i class="fas fa-search"></i>
                    </button>
                  </div>
                </div>
              </form>

              <div class="table-responsive">
                <table class="table table-bordered table-striped" style="background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                  <thead>
                    <tr>
                      <th>Owner</th>
                      <th>Property PIN</th>
                      <th>Kind</th>
                      <th>Class</th>
                      <th>Actual Use</th>
                      <th>Area (sq.m)</th>
                      <th>Unit Value</th>
                      <th>Tax Rate (%)</th>
                      <th>Total Tax Amount</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($assessments)): ?>
                      <tr>
                        <td colspan="9" class="text-center">No assessments found</td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($assessments as $assessment): ?>
                        <tr>
                          <td>
                            <?php 
                              $owner_name = ($assessment['Lname'] ?? '') . ', ' . ($assessment['Fname'] ?? '');
                              $co_owners = $assessment['co_owners'] ?? '';
                              
                              // Check if we have valid owner data
                              if (empty($assessment['Fname']) && empty($assessment['Lname'])) {
                                echo '<span class="text-danger">No Owner Data</span>';
                              } else {
                                if (!empty($co_owners)) {
                                  echo htmlspecialchars($owner_name) . '<br><small class="text-muted">Co-owners: ' . htmlspecialchars($co_owners) . '</small>';
                                } else {
                                  echo htmlspecialchars($owner_name);
                                }
                              }
                            ?>
                          </td>
                          <td>
                            <?php 
                              $pin = $assessment['PIN'] ?? $assessment['Property_Identification_No'] ?? '';
                              if (empty($pin)) {
                                echo '<span class="text-danger">No Property Data</span>';
                              } else {
                                echo htmlspecialchars($pin);
                              }
                            ?>
                          </td>
                          <td><?= htmlspecialchars($assessment['kind'] ?? '') ?></td>
                          <td><?= htmlspecialchars($assessment['class'] ?? '') ?></td>
                          <td><?= htmlspecialchars($assessment['actual_use'] ?? '') ?></td>
                          <td><?= number_format($assessment['area'] ?? 0, 2) ?></td>
                          <td>₱<?= number_format($assessment['unit_value'] ?? 0, 2) ?></td>
                          <td><?= number_format($assessment['tax_rate'] ?? 0, 2) ?></td>
                          <td>₱<?= number_format($assessment['tax_amount'] ?? 0, 2) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header" style="background-color: #87CEEB !important; color: #333 !important;">
        <h5 class="modal-title" id="deleteModalLabel" style="color: #333 !important; font-weight: 600;"><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #333 !important;">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
        <div class="modal-body">
          <p>Are you sure you want to permanently delete this assessment?</p>
          <div class="assessment-details">
            <strong>Kind:</strong> <span id="kindDisplay"></span><br>
            <strong>Owner:</strong> <span id="ownerDisplay"></span>
          </div>
          <p class="text-danger"><small>This action cannot be undone. The assessment will be permanently removed from the system.</small></p>
          <input type="hidden" name="assessment_id" id="assessmentId">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" name="delete_assessment" class="btn btn-danger">Delete Assessment</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Additional scripts for this page -->
<script>
// Wait for jQuery to be available
function waitForJQuery(callback) {
    if (typeof $ !== 'undefined') {
        callback();
    } else {
        setTimeout(function() {
            waitForJQuery(callback);
        }, 100);
    }
}

// Initialize assessment management functionality
function initAssessmentManagement() {
    console.log('Assessment Management Page Loaded');
    console.log('jQuery available:', typeof $ !== 'undefined');
    console.log('Bootstrap available:', typeof $.fn.modal !== 'undefined');
    
    // Delete confirmation modal handler
    $('#deleteModal').on('show.bs.modal', function(event) {
        console.log('Modal opening...');
        
        const button = $(event.relatedTarget);
        const assessmentId = button.data('id');
        const kind = button.data('kind');
        const owner = button.data('owner');
        
        console.log('Assessment ID:', assessmentId);
        console.log('Kind:', kind);
        console.log('Owner:', owner);
        console.log('Button data attributes:', button.data());
        
        const modal = $(this);
        modal.find('#assessmentId').val(assessmentId);
        modal.find('#kindDisplay').text(kind);
        modal.find('#ownerDisplay').text(owner);
        
        // Verify the hidden field was set
        const hiddenFieldValue = modal.find('#assessmentId').val();
        console.log('Hidden field value after setting:', hiddenFieldValue);
        
        console.log('Modal populated successfully');
    });
    
    // Handle form submission - SIMPLIFIED VERSION
    $('#deleteModal form').on('submit', function(e) {
        const assessmentId = $('#assessmentId').val();
        console.log('Form submitting - Assessment ID:', assessmentId);
        
        if (!assessmentId) {
            e.preventDefault();
            alert('Error: No assessment ID found. Please try again.');
            return false;
        }
        
        console.log('Form submission proceeding - no preventDefault');
        // Let the form submit normally - no preventDefault
    });
    
    // Reset modal when closed
    $('#deleteModal').on('hidden.bs.modal', function() {
        console.log('Modal closed, resetting...');
        $(this).find('form')[0].reset();
        $(this).find('#kindDisplay').text('');
        $(this).find('#ownerDisplay').text('');
        $(this).find('button[type="submit"]').html('Delete Assessment').prop('disabled', false);
    });
    
    console.log('Assessment delete functionality initialized successfully!');
}

// Initialize when jQuery is ready
waitForJQuery(function() {
    $(document).ready(function() {
        initAssessmentManagement();
    });
});

// Fallback for vanilla JavaScript if jQuery fails
document.addEventListener('DOMContentLoaded', function() {
    // Add click handlers to delete buttons as fallback
    const deleteButtons = document.querySelectorAll('button[data-target="#deleteModal"]');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const assessmentId = this.getAttribute('data-id');
            const kind = this.getAttribute('data-kind');
            const owner = this.getAttribute('data-owner');
            
            // Populate modal fields
            document.getElementById('assessmentId').value = assessmentId;
            document.getElementById('kindDisplay').textContent = kind;
            document.getElementById('ownerDisplay').textContent = owner;
            
            // Show modal using Bootstrap if available
            if (typeof $ !== 'undefined' && $.fn.modal) {
                $('#deleteModal').modal('show');
            } else {
                // Fallback: show modal manually
                const modal = document.getElementById('deleteModal');
                modal.style.display = 'block';
                modal.classList.add('show');
                document.body.classList.add('modal-open');
            }
        });
    });
    
    // Handle modal close
    const modal = document.getElementById('deleteModal');
    const closeButtons = modal.querySelectorAll('[data-dismiss="modal"], .close');
    closeButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            modal.style.display = 'none';
            modal.classList.remove('show');
            document.body.classList.remove('modal-open');
        });
    });
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.style.display = 'none';
            modal.classList.remove('show');
            document.body.classList.remove('modal-open');
        }
    });
});
</script>

    <!-- jQuery -->
    <script src="plugins/jquery/jquery.min.js"></script>
    <!-- Bootstrap 4 -->
    <script src="plugins/js/bootstrap.bundle.min.js"></script>
    <!-- AdminLTE App -->
    <script src="dist/js/adminlte.min.js"></script>
</div> <!-- End content-wrapper -->

    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
        <!-- Control sidebar content goes here -->
    </aside>
    <!-- /.control-sidebar -->
</div> <!-- End wrapper -->

<?php include 'includes/footer.php'; ?>
</body>
</html>