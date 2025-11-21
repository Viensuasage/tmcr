<?php
session_start();
require 'db_connect.php'; // Make sure this sets up a $pdo PDO connection

// Allow superadmin, admin, and operator to access (operator will have read-only access)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

// Check if class_type column exists
$column_exists = false;
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM classification LIKE 'class_type'");
    $column_exists = $stmt->rowCount() > 0;
} catch (Exception $e) {
    $column_exists = false;
}

// Handle form submission for adding new classification
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add') {
    $class_name = trim($_POST['class_name']);
    $class_type = $_POST['class_type'];
    
    if (!empty($class_name)) {
        try {
            // Check if classification already exists
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = ?");
            $check_stmt->execute([$class_name]);
            $exists = $check_stmt->fetchColumn();
            
            if ($exists > 0) {
                $error_message = "classification '$class_name' already exists!";
            } else {
                if ($column_exists) {
                    // Insert with class_type column
                    $stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
                    $stmt->execute([$class_name, $class_type]);
                } else {
                    // Insert without class_type column
                    $stmt = $pdo->prepare("INSERT INTO classification (class_name) VALUES (?)");
                    $stmt->execute([$class_name]);
                }
                $success_message = "classification '$class_name' added successfully!";
            }
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = "classification name is required!";
    }
}

// Handle edit action
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $class_id = $_POST['class_id'];
    $class_name = trim($_POST['class_name']);
    $class_type = $_POST['class_type'];
    
    if (!empty($class_name)) {
        try {
            // Check if classification already exists (excluding current one)
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = ? AND class_id != ?");
            $check_stmt->execute([$class_name, $class_id]);
            $exists = $check_stmt->fetchColumn();
            
            if ($exists > 0) {
                $error_message = "classification '$class_name' already exists!";
            } else {
                if ($column_exists) {
                    // Update with class_type column
                    $stmt = $pdo->prepare("UPDATE classification SET class_name = ?, class_type = ? WHERE class_id = ?");
                    $stmt->execute([$class_name, $class_type, $class_id]);
                } else {
                    // Update without class_type column
                    $stmt = $pdo->prepare("UPDATE classification SET class_name = ? WHERE class_id = ?");
                    $stmt->execute([$class_name, $class_id]);
                }
                $success_message = "classification updated successfully!";
            }
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = "classification name is required!";
    }
}

// Handle delete action
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $class_id = $_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM classification WHERE class_id = ?");
        $stmt->execute([$class_id]);
        $success_message = "classification successfully deleted!";
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    }
}

// Handle success message from URL parameter
if (isset($_GET['success'])) {
    $success_message = $_GET['success'];
}

// Fetch classifications using PDO
$stmt = $pdo->prepare("SELECT * FROM classification ORDER BY class_name ASC");
$stmt->execute();
$classifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Separate classifications by type
$land_classifications = [];
$building_classifications = [];
$machinery_classifications = [];

foreach ($classifications as $classification) {
    if ($column_exists && isset($classification['class_type'])) {
        // Use the class_type from database if available
        if (strtolower($classification['class_type']) == 'land') {
            $land_classifications[] = $classification;
        } elseif (strtolower($classification['class_type']) == 'building') {
            $building_classifications[] = $classification;
        } elseif (strtolower($classification['class_type']) == 'machinery') {
            $machinery_classifications[] = $classification;
        } else {
            // If class_type is not one of the expected values, default to land
            $land_classifications[] = $classification;
        }
    } else {
        // If no class_type column, categorize based on name and assessment levels
        $name = strtolower($classification['class_name']);
        
        // Check if this classification exists in assessment_levels table to determine its type
        $check_assessment_stmt = $pdo->prepare("SELECT DISTINCT kind FROM assessment_levels WHERE LOWER(property_type) = LOWER(?)");
        $check_assessment_stmt->execute([$classification['class_name']]);
        $assessment_kinds = $check_assessment_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($assessment_kinds)) {
            // Use the kind from assessment_levels to categorize
            $kind = strtolower($assessment_kinds[0]); // Use the first kind found
            if ($kind == 'land') {
                $land_classifications[] = $classification;
            } elseif ($kind == 'building') {
                $building_classifications[] = $classification;
            } elseif ($kind == 'machinery') {
                $machinery_classifications[] = $classification;
            } else {
                $land_classifications[] = $classification; // Default fallback
            }
        } else {
            // Fallback categorization based on name patterns
            // Land classifications (specific to land only)
            if (in_array($name, ['residential', 'commercial', 'industrial', 'timber land', 'mineral', 'agricultural', 'forest', 'pasture', 'fishpond'])) {
                $land_classifications[] = $classification;
            }
            // Building classifications (specific to building only)
            elseif (in_array($name, ['commercial/industrial', 'residential building', 'commercial building', 'industrial building', 'institutional'])) {
                $building_classifications[] = $classification;
            }
            // Machinery classifications (specific to machinery only)
            elseif (in_array($name, ['agricultural machinery', 'industrial machinery', 'construction equipment', 'vehicles'])) {
                $machinery_classifications[] = $classification;
            }
            // Default to land for any other classifications
            else {
                $land_classifications[] = $classification;
            }
        }
    }
}

// Set page title for the header
$page_title = "Property classification Management";
?>

<?php include 'includes/header.php'; ?>

<!-- Include the sidebar -->
<?php include 'includes/sidebar.php'; ?>

<style>
.form-container {
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    min-height: 100vh;
    padding: 20px 0;
}

.form-card {
    background: white;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    margin: 0 auto;
    max-width: 1200px;
}

.form-header {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
    padding: 20px;
    text-align: center;
    position: relative;
}

.form-header h1 {
    font-size: 2rem;
    font-weight: 700;
    margin: 0;
}

.form-header p {
    font-size: 1rem;
    margin: 8px 0 0 0;
    opacity: 0.9;
}

.form-body {
    padding: 25px;
}

.form-section {
    margin-bottom: 25px;
}

.section-title {
    font-size: 1.2rem;
    font-weight: 600;
    color: #333;
    margin-bottom: 20px;
    padding-bottom: 8px;
    border-bottom: 2px solid #e9ecef;
    position: relative;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 50px;
    height: 2px;
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-label {
    display: block;
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
    font-size: 0.95rem;
}

.form-label.required::after {
    content: ' *';
    color: #dc3545;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: #f8f9fa;
}

.form-control:focus {
    outline: none;
    border-color: #007bff;
    background: white;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    transform: translateY(-2px);
}

.input-group {
    position: relative;
}

.input-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #007bff;
    font-size: 1.1rem;
    z-index: 2;
}

.input-group .form-control {
    padding-left: 45px;
}

.form-text {
    font-size: 0.85rem;
    color: #6c757d;
    margin-top: 5px;
}

.form-footer {
    background: #f8f9fa;
    padding: 20px 25px;
    border-top: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.btn {
    padding: 12px 30px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 1rem;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
    color: white;
    text-decoration: none;
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #5a6268;
    transform: translateY(-2px);
    color: white;
    text-decoration: none;
}

.card-primary {
    border-color: #007bff;
}

.card-primary .card-header {
    background-color: #007bff;
    color: white;
}

.form-group label {
    font-weight: 600;
    color: #333;
}

.btn-block {
    width: 100%;
}

.table-responsive {
    border-radius: 8px;
    overflow: hidden;
}

.thead-dark th {
    background-color: #87CEEB !important;
    color: #333 !important;
    border-color: #e9ecef !important;
}

.table thead th {
    background-color: #87CEEB !important;
    color: #333 !important;
    border-color: #e9ecef !important;
}

.table thead.thead-dark th {
    background-color: #87CEEB !important;
    color: #333 !important;
    border-color: #e9ecef !important;
}

.section-info {
    background-color: #f8f9fa;
    border-left: 4px solid #007bff;
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 4px;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .form-body {
        padding: 20px;
    }
    
    .form-header {
        padding: 20px;
    }
    
    .form-header h1 {
        font-size: 1.8rem;
    }
    
    .form-footer {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
}
</style>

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
      <div class="form-container">
        <div class="form-card">
          <div class="form-header">
            <h1><i class="fas fa-tags"></i> Property classification Management</h1>
            <p>Manage and view property classifications by type</p>
          </div>
          
          <div class="form-body">
             <!-- Success/Error Messages -->
            <?php if (isset($success_message)): ?>
              <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
              <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
            <?php endif; ?>





                         <!-- Land Classifications Table -->
             <h5 class="mb-2"><i class="fas fa-map"></i> Kind: Land</h5>
             <div class="table-responsive mb-4">
              <table class="table table-bordered table-hover">
                <thead class="thead-dark">
                  <tr>
                    <th width="10%">#</th>
                    <th width="90%">classification Name</th> 
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($land_classifications)): ?>
                    <tr>
                      <td colspan="2" class="text-center text-muted py-4">
                        <i class="fas fa-info-circle"></i> No land classifications found.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($land_classifications as $index => $row): ?>
                    <tr>
                      <td><?php echo $index + 1; ?></td>
                      <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <!-- Building Classifications Table -->
            <h5 class="mb-2"><i class="fas fa-building"></i> Kind: Building</h5>
            <div class="table-responsive mb-4">
             <table class="table table-bordered table-hover">
               <thead class="thead-dark">
                 <tr>
                   <th width="10%">#</th>
                   <th width="90%">classification Name</th> 
                 </tr>
               </thead>
               <tbody>
                 <?php if (empty($building_classifications)): ?>
                   <tr>
                     <td colspan="2" class="text-center text-muted py-4">
                       <i class="fas fa-info-circle"></i> No building classifications found.
                     </td>
                   </tr>
                 <?php else: ?>
                   <?php foreach ($building_classifications as $index => $row): ?>
                   <tr>
                     <td><?php echo $index + 1; ?></td>
                     <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                   </tr>
                   <?php endforeach; ?>
                 <?php endif; ?>
               </tbody>
             </table>
           </div>

            <!-- Machinery Classifications Table -->
            <h5 class="mb-2"><i class="fas fa-cogs"></i> Kind: Machinery</h5>
            <div class="table-responsive mb-4">
             <table class="table table-bordered table-hover">
               <thead class="thead-dark">
                 <tr>
                   <th width="10%">#</th>
                   <th width="90%">classification Name</th> 
                 </tr>
               </thead>
               <tbody>
                 <?php if (empty($machinery_classifications)): ?>
                   <tr>
                     <td colspan="2" class="text-center text-muted py-4">
                       <i class="fas fa-info-circle"></i> No machinery classifications found.
                     </td>
                   </tr>
                 <?php else: ?>
                   <?php foreach ($machinery_classifications as $index => $row): ?>
                   <tr>
                     <td><?php echo $index + 1; ?></td>
                     <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                   </tr>
                   <?php endforeach; ?>
                 <?php endif; ?>
               </tbody>
             </table>
           </div>

            <!-- Information Note -->
            <div class="alert alert-info mt-4">
              <i class="fas fa-lightbulb"></i> <strong>Note:</strong> These classifications are automatically synchronized with Assessment Levels. Changes made in Assessment Levels will be reflected here immediately.
            </div>

          </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- Edit classification Modal -->
<div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editModalLabel">
          <i class="fas fa-edit"></i> Edit classification
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form method="POST" id="editForm">
        <div class="modal-body">
          <input type="hidden" name="action" value="edit">
          <input type="hidden" name="class_id" id="edit_class_id">
          <div class="form-group">
            <label for="edit_class_type">classification Type</label>
            <select class="form-control" id="edit_class_type" name="class_type" required>
              <option value="land">Land</option>
              <option value="building">Building</option>
              <option value="machinery">Machinery</option>
            </select>
          </div>
          <div class="form-group">
            <label for="edit_class_name">classification Name</label>
            <input type="text" class="form-control" id="edit_class_name" name="class_name" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">
            <i class="fas fa-times"></i> Cancel
          </button>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="deleteModalLabel">
          <i class="fas fa-trash"></i> Delete classification
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <p>Are you sure you want to delete the classification "<strong id="delete_class_name"></strong>"?</p>
        <p class="text-danger"><i class="fas fa-exclamation-triangle"></i> This action cannot be undone.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">
          <i class="fas fa-times"></i> Cancel
        </button>
        <a href="#" id="confirmDelete" class="btn btn-danger">
          <i class="fas fa-trash"></i> Delete
        </a>
      </div>
    </div>
  </div>
</div>

<script>
function editClassification(classId, className, classType) {
    document.getElementById('edit_class_id').value = classId;
    document.getElementById('edit_class_name').value = className;
    document.getElementById('edit_class_type').value = classType;
    $('#editModal').modal('show');
}

function deleteClassification(classId, className) {
    document.getElementById('delete_class_name').textContent = className;
    document.getElementById('confirmDelete').href = '?delete=1&id=' + classId;
    $('#deleteModal').modal('show');
}

// Enhanced functionality with sync status
$(document).ready(function() {
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
    
    // Check sync status on page load
    checkSyncStatus();
    
    // Update sync status every 30 seconds
    setInterval(updateSyncStatus, 30000);
});

// Function to check sync status
function checkSyncStatus() {
    $.ajax({
        url: 'check_sync_status.php',
        method: 'GET',
        dataType: 'json',
        success: function(data) {
            if (data.is_synced) {
                updateSyncStatusDisplay('success', 'All modules are in sync');
            } else {
                updateSyncStatusDisplay('warning', 'Sync issues detected');
                if (data.missing_count > 0) {
                    showSyncNotification('Missing classifications detected. Please check Assessment Levels.', 'warning');
                }
                if (data.orphaned_count > 0) {
                    showSyncNotification('Orphaned classifications found. Consider cleanup.', 'info');
                }
            }
        },
        error: function() {
            updateSyncStatusDisplay('danger', 'Unable to check sync status');
        }
    });
}

// Function to update sync status display
function updateSyncStatusDisplay(status, message) {
    const statusCard = $('.card-success');
    const statusText = statusCard.find('small:last');
    
    let icon = 'fas fa-check-circle';
    let color = 'text-success';
    
    if (status === 'warning') {
        icon = 'fas fa-exclamation-triangle';
        color = 'text-warning';
    } else if (status === 'danger') {
        icon = 'fas fa-times-circle';
        color = 'text-danger';
    }
    
    statusText.html('<i class="' + icon + '"></i> ' + message + ' - ' + new Date().toLocaleString());
    statusText.removeClass('text-muted').addClass(color);
}

// Function to update sync status timestamp
function updateSyncStatus() {
    const now = new Date();
    const timeString = now.toLocaleString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
    
    $('.card-success small:last').html('<i class="fas fa-clock"></i> Last updated: ' + timeString);
}

// Function to show sync notification
function showSyncNotification(message, type = 'info') {
    const notification = $('<div class="alert alert-' + type + ' alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">' +
        '<i class="fas fa-sync-alt"></i> ' + message +
        '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
        '<span aria-hidden="true">&times;</span></button></div>');
    
    $('body').append(notification);
    
    setTimeout(function() {
        notification.fadeOut();
    }, 5000);
}
</script>

<?php include 'includes/footer.php'; ?>
