<?php
require 'includes/simple_session.php';
require 'db_connect.php';

// Add status column to assessment_levels table if it doesn't exist
try {
    $pdo->exec("ALTER TABLE assessment_levels ADD COLUMN IF NOT EXISTS status ENUM('active', 'inactive') DEFAULT 'active'");
} catch (PDOException $e) {
    // Column might already exist, ignore error
}

// Allow superadmin and admin to access
if (!isLoggedIn() || !in_array(getUserRole(), ['superadmin', 'admin'])) {
    header("Location: index.php");
    exit;
}

// Fetch classifications for dropdown
try {
    $classifications_stmt = $pdo->prepare("SELECT class_name, class_type FROM classification ORDER BY class_type, class_name");
    $classifications_stmt->execute();
    $classifications = $classifications_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Also fetch property types from assessment_levels table
    $assessment_types_stmt = $pdo->prepare("SELECT DISTINCT property_type, kind FROM assessment_levels ORDER BY kind, property_type");
    $assessment_types_stmt->execute();
    $assessment_types = $assessment_types_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $land_classifications = [];
    $building_classifications = [];
    $machinery_classifications = [];
    
    // Add classifications from classification table
    foreach ($classifications as $classification) {
        if (strtolower($classification['class_type']) == 'land') {
            $land_classifications[] = $classification['class_name'];
        } elseif (strtolower($classification['class_type']) == 'building') {
            $building_classifications[] = $classification['class_name'];
        } elseif (strtolower($classification['class_type']) == 'machinery') {
            $machinery_classifications[] = $classification['class_name'];
        }
    }
    
    // Add property types from assessment_levels table
    foreach ($assessment_types as $type) {
        $property_type = $type['property_type'];
        $kind = strtolower($type['kind']);
        
        // Only add if not already in the list
        if ($kind == 'land' && !in_array($property_type, $land_classifications)) {
            $land_classifications[] = $property_type;
        } elseif ($kind == 'building' && !in_array($property_type, $building_classifications)) {
            $building_classifications[] = $property_type;
        } elseif ($kind == 'machinery' && !in_array($property_type, $machinery_classifications)) {
            $machinery_classifications[] = $property_type;
        }
    }
    
    // Sort the arrays
    sort($land_classifications);
    sort($building_classifications);
    sort($machinery_classifications);
    
    // Debug: Add some default classifications if arrays are empty
    if (empty($land_classifications)) {
        $land_classifications = ['Residential', 'Commercial', 'Industrial', 'Agricultural'];
    }
    if (empty($building_classifications)) {
        $building_classifications = ['Residential Building', 'Commercial Building', 'Industrial Building'];
    }
    if (empty($machinery_classifications)) {
        $machinery_classifications = ['Agricultural Machinery', 'Industrial Machinery', 'Construction Equipment'];
    }
    
} catch (PDOException $e) {
    $land_classifications = ['Residential', 'Agricultural', 'Commercial', 'Industrial'];
    $building_classifications = ['Residential Building', 'Commercial Building', 'Industrial Building'];
    $machinery_classifications = ['Agricultural Machinery', 'Industrial Machinery', 'Construction Equipment'];
}

// Handle form submission for adding new assessment level
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add') {
    // Check if user has permission to add assessment levels (superadmin and admin can add)
    if (!in_array(getUserRole(), ['superadmin', 'admin'])) {
        header("Location: assessment_levels.php?error=unauthorized");
        exit;
    }
    $kind = trim($_POST['kind']);
    $property_type = trim($_POST['property_type']);
    $min_value = floatval($_POST['min_value']);
    $max_value = floatval($_POST['max_value']);
    $assessment_level = floatval($_POST['assessment_level']);
    $effectivity_year = intval($_POST['effectivity_year']);
    
    if (!empty($kind) && !empty($property_type) && $assessment_level >= 0) {
        try {
            // Check if assessment level already exists for this combination
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM assessment_levels WHERE kind = ? AND property_type = ? AND min_value = ? AND max_value = ? AND effectivity_year = ?");
            $check_stmt->execute([$kind, $property_type, $min_value, $max_value, $effectivity_year]);
            $exists = $check_stmt->fetchColumn();
            
            if ($exists > 0) {
                $error_message = "Assessment level already exists for this combination!";
            } else {
                // Start transaction
                $pdo->beginTransaction();
                
                // Check what year is currently active
                $active_year_stmt = $pdo->prepare("SELECT DISTINCT effectivity_year FROM assessment_levels WHERE status = 'active' LIMIT 1");
                $active_year_stmt->execute();
                $active_year = $active_year_stmt->fetchColumn();
                
                // Determine if the new assessment level should be active
                $new_status = ($active_year && $active_year == $effectivity_year) ? 'active' : 'inactive';
                
                // Insert assessment level with appropriate status
                $stmt = $pdo->prepare("INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$kind, $property_type, $min_value, $max_value, $assessment_level, $effectivity_year, $new_status]);
                
                // Check if property_type already exists in classification table
                $check_class_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = ?");
                $check_class_stmt->execute([$property_type]);
                $class_exists = $check_class_stmt->fetchColumn();
                
                if ($class_exists == 0) {
                    // Add property_type to classification table
                    try {
                        // Check if class_type column exists
                        $column_check = $pdo->query("SHOW COLUMNS FROM classification LIKE 'class_type'");
                        $has_class_type = $column_check->rowCount() > 0;
                        
                        if ($has_class_type) {
                            // Insert with class_type column - convert kind to lowercase to match expected values
                            $class_type = strtolower($kind);
                            $class_stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
                            $class_stmt->execute([$property_type, $class_type]);
                        } else {
                            // Insert without class_type column
                            $class_stmt = $pdo->prepare("INSERT INTO classification (class_name) VALUES (?)");
                            $class_stmt->execute([$property_type]);
                        }
                    } catch (PDOException $e) {
                        // If classification table doesn't exist or has issues, continue without it
                        // This ensures assessment levels can still be added
                    }
                }
                
                // Commit transaction
                $pdo->commit();
                
                $status_info = $new_status == 'active' ? " and automatically activated (matches current active year)" : " and set as inactive (different from current active year)";
                $success_message = "Assessment level added successfully!" . $status_info . ($class_exists == 0 ? " Property classification '$property_type' has been automatically added to the $kind classifications." : "");
                $redirect_tab = $_POST['tab'] ?? 'land';
                header("Location: assessment_levels.php?tab=" . $redirect_tab . "&success=1");
                exit;
            }
        } catch (PDOException $e) {
            // Rollback transaction on error
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = "Please fill in all required fields!";
    }
}

// Handle edit action
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'edit') {
    // Check if user has permission to edit assessment levels (superadmin and admin can edit)
    if (!in_array(getUserRole(), ['superadmin', 'admin'])) {
        header("Location: assessment_levels.php?error=unauthorized");
        exit;
    }
    $id = $_POST['id'];
    $kind = trim($_POST['kind']);
    $property_type = trim($_POST['property_type']);
    $min_value = floatval($_POST['min_value']);
    $max_value = floatval($_POST['max_value']);
    $assessment_level = floatval($_POST['assessment_level']);
    $effectivity_year = intval($_POST['effectivity_year']);
    
    if (!empty($kind) && !empty($property_type) && $assessment_level >= 0) {
        try {
            // Check if assessment level already exists (excluding current one)
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM assessment_levels WHERE kind = ? AND property_type = ? AND min_value = ? AND max_value = ? AND effectivity_year = ? AND id != ?");
            $check_stmt->execute([$kind, $property_type, $min_value, $max_value, $effectivity_year, $id]);
            $exists = $check_stmt->fetchColumn();
            
            if ($exists > 0) {
                $error_message = "Assessment level already exists for this combination!";
            } else {
                // Start transaction
                $pdo->beginTransaction();
                
                // Get the old property_type before updating
                $get_old_stmt = $pdo->prepare("SELECT property_type FROM assessment_levels WHERE id = ?");
                $get_old_stmt->execute([$id]);
                $old_property_type = $get_old_stmt->fetchColumn();
                
                // Check what year is currently active
                $active_year_stmt = $pdo->prepare("SELECT DISTINCT effectivity_year FROM assessment_levels WHERE status = 'active' LIMIT 1");
                $active_year_stmt->execute();
                $active_year = $active_year_stmt->fetchColumn();
                
                // Determine if the updated assessment level should be active
                $new_status = ($active_year && $active_year == $effectivity_year) ? 'active' : 'inactive';
                
                // Update assessment level with appropriate status
                $stmt = $pdo->prepare("UPDATE assessment_levels SET kind = ?, property_type = ?, min_value = ?, max_value = ?, assessment_level = ?, effectivity_year = ?, status = ? WHERE id = ?");
                $stmt->execute([$kind, $property_type, $min_value, $max_value, $assessment_level, $effectivity_year, $new_status, $id]);
                
                // Check if property_type already exists in classification table
                $check_class_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = ?");
                $check_class_stmt->execute([$property_type]);
                $class_exists = $check_class_stmt->fetchColumn();
                
                if ($class_exists == 0) {
                    // Add property_type to classification table
                    try {
                        // Check if class_type column exists
                        $column_check = $pdo->query("SHOW COLUMNS FROM classification LIKE 'class_type'");
                        $has_class_type = $column_check->rowCount() > 0;
                        
                        if ($has_class_type) {
                            // Insert with class_type column - convert kind to lowercase to match expected values
                            $class_type = strtolower($kind);
                            $class_stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
                            $class_stmt->execute([$property_type, $class_type]);
                        } else {
                            // Insert without class_type column
                            $class_stmt = $pdo->prepare("INSERT INTO classification (class_name) VALUES (?)");
                            $class_stmt->execute([$property_type]);
                        }
                    } catch (PDOException $e) {
                        // If classification table doesn't exist or has issues, continue without it
                        // This ensures assessment levels can still be updated
                    }
                }
                
                // If property_type was changed, check if old property_type is still used
                if ($old_property_type && $old_property_type !== $property_type) {
                    $check_old_usage_stmt = $pdo->prepare("SELECT COUNT(*) FROM assessment_levels WHERE property_type = ? AND id != ?");
                    $check_old_usage_stmt->execute([$old_property_type, $id]);
                    $old_still_in_use = $check_old_usage_stmt->fetchColumn();
                    
                    // If old property_type is no longer used, remove it from classification table
                    if ($old_still_in_use == 0) {
                        try {
                            $delete_old_class_stmt = $pdo->prepare("DELETE FROM classification WHERE class_name = ?");
                            $delete_old_class_stmt->execute([$old_property_type]);
                        } catch (PDOException $e) {
                            // If classification table doesn't exist or has issues, continue without it
                        }
                    }
                }
                
                // Commit transaction
                $pdo->commit();
                
                $status_info = $new_status == 'active' ? " and automatically activated (matches current active year)" : " and set as inactive (different from current active year)";
                $success_message = "Assessment level updated successfully!" . $status_info . ($class_exists == 0 ? " Property classification '$property_type' has been automatically added to the $kind classifications." : "");
                $redirect_tab = $_POST['tab'] ?? 'land';
                header("Location: assessment_levels.php?tab=" . $redirect_tab . "&success=1");
                exit;
            }
        } catch (PDOException $e) {
            // Rollback transaction on error
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = "Please fill in all required fields!";
    }
}

// Handle year activation action
if (isset($_GET['action']) && $_GET['action'] == 'activate_year' && isset($_GET['year'])) {
    // Check if user has permission to modify assessment levels (superadmin and admin can modify)
    if (!in_array(getUserRole(), ['superadmin', 'admin'])) {
        header("Location: assessment_levels.php?error=unauthorized");
        exit;
    }
    
    $year = intval($_GET['year']);
    $tab = $_GET['tab'] ?? 'land';
    
    if ($year > 0) {
        try {
            // Deactivate all assessment levels from ALL years first
            $deactivate_all_stmt = $pdo->prepare("UPDATE assessment_levels SET status = 'inactive'");
            $deactivate_all_stmt->execute();
            
            // Activate all assessment levels for the specified year
            $activate_year_stmt = $pdo->prepare("UPDATE assessment_levels SET status = 'active' WHERE effectivity_year = ?");
            $activate_year_stmt->execute([$year]);
            
            header("Location: assessment_levels.php?tab=" . $tab . "&success=year_activated&year=" . $year);
            exit;
        } catch (PDOException $e) {
            header("Location: assessment_levels.php?tab=" . $tab . "&error=database");
            exit;
        }
    } else {
        header("Location: assessment_levels.php?tab=" . $tab . "&error=invalid_year");
        exit;
    }
}

// Handle activate/deactivate action
if (isset($_GET['action']) && in_array($_GET['action'], ['activate', 'deactivate']) && isset($_GET['id'])) {
    // Check if user has permission to modify assessment levels (superadmin and admin can modify)
    if (!in_array(getUserRole(), ['superadmin', 'admin'])) {
        header("Location: assessment_levels.php?error=unauthorized");
        exit;
    }
    
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    $tab = $_GET['tab'] ?? 'land';
    
    if ($id > 0) {
        try {
            if ($action == 'activate') {
                // Get the effectivity year of the assessment level being activated
                $get_year_stmt = $pdo->prepare("SELECT effectivity_year FROM assessment_levels WHERE id = ?");
                $get_year_stmt->execute([$id]);
                $year = $get_year_stmt->fetchColumn();
                
                if ($year) {
                    // Deactivate all assessment levels from OTHER years
                    $deactivate_stmt = $pdo->prepare("UPDATE assessment_levels SET status = 'inactive' WHERE effectivity_year != ?");
                    $deactivate_stmt->execute([$year]);
                }
                
                // Activate the selected assessment level
                $stmt = $pdo->prepare("UPDATE assessment_levels SET status = 'active' WHERE id = ?");
                $stmt->execute([$id]);
            } else {
                // Deactivate the selected assessment level
                $stmt = $pdo->prepare("UPDATE assessment_levels SET status = 'inactive' WHERE id = ?");
                $stmt->execute([$id]);
            }
            
            $status_text = ($action == 'activate') ? 'activated' : 'deactivated';
            header("Location: assessment_levels.php?tab=" . $tab . "&success=" . $status_text);
            exit;
        } catch (PDOException $e) {
            header("Location: assessment_levels.php?tab=" . $tab . "&error=database");
            exit;
        }
    } else {
        header("Location: assessment_levels.php?tab=" . $tab . "&error=invalid_id");
        exit;
    }
}

// Handle delete action (keeping for backward compatibility, but redirecting to deactivate)
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $tab = $_GET['tab'] ?? 'land';
    try {
        // Instead of deleting, deactivate the record
        $get_stmt = $pdo->prepare("SELECT kind, property_type FROM assessment_levels WHERE id = ?");
        $get_stmt->execute([$id]);
        $assessment_level = $get_stmt->fetch(PDO::FETCH_ASSOC);
        
        // Instead of deleting, deactivate the assessment level
        $stmt = $pdo->prepare("UPDATE assessment_levels SET status = 'inactive' WHERE id = ?");
        $stmt->execute([$id]);
        
        // Commit transaction
        $pdo->commit();
        
        $success_message = "Assessment level deactivated successfully!";
        $redirect_tab = $_GET['tab'] ?? 'land';
        header("Location: assessment_levels.php?tab=" . $redirect_tab . "&success=deactivated");
        exit;
    } catch (PDOException $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = "Database error: " . $e->getMessage();
    }
}

// Fetch assessment levels from database
try {
    $stmt = $pdo->prepare("SELECT * FROM assessment_levels ORDER BY kind, property_type, min_value");
    $stmt->execute();
    $assessment_levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $assessment_levels = [];
    $error_message = "Error fetching assessment levels: " . $e->getMessage();
}



// Tab settings
$current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'land';
$valid_tabs = ['land', 'building', 'machinery'];
if (!in_array($current_tab, $valid_tabs)) {
    $current_tab = 'land';
}

// Separate assessment levels by kind
$land_levels = [];
$building_levels = [];
$machinery_levels = [];

foreach ($assessment_levels as $level) {
    if (strtolower($level['kind']) == 'land') {
        $land_levels[] = $level;
    } elseif (strtolower($level['kind']) == 'building') {
        $building_levels[] = $level;
    } elseif (strtolower($level['kind']) == 'machinery') {
        $machinery_levels[] = $level;
    }
}

// Set page title for the header
$page_title = "Assessment Levels";
?>

<?php include 'includes/header.php'; ?>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

<!-- Let AdminLTE 3 handle all styling natively -->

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
      <div class="main-content">
        
        <!-- Success/Error Messages -->
        <?php if (isset($success_message) || isset($_GET['success'])): ?>
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> 
            <?php 
            if (isset($success_message)) {
                echo $success_message;
            } elseif (isset($_GET['success'])) {
                if ($_GET['success'] == 'activated') {
                    echo "Assessment level activated successfully!";
                } elseif ($_GET['success'] == 'deactivated') {
                    echo "Assessment level deactivated successfully!";
                } elseif ($_GET['success'] == 'year_activated' && isset($_GET['year'])) {
                    echo "All assessment levels for year " . htmlspecialchars($_GET['year']) . " have been activated successfully!";
                } else {
                    echo "Operation completed successfully!";
                }
            }
            ?>
            <div class="mt-2">
              <small class="text-light">
                <i class="fas fa-sync-alt"></i> <strong>Auto-Sync:</strong> Changes automatically reflect in Classification Management and Add Assessment forms.
              </small>
            </div>
            <div class="mt-2">
              <div class="row">
                <div class="col-md-4">
                  <small class="text-light">
                    <i class="fas fa-list"></i> <strong>Classification Management:</strong> Updated automatically
                  </small>
                </div>
                <div class="col-md-4">
                  <small class="text-light">
                    <i class="fas fa-plus"></i> <strong>Add Assessment Forms:</strong> Dropdowns refreshed
                  </small>
                </div>
                <div class="col-md-4">
                  <small class="text-light">
                    <i class="fas fa-calculator"></i> <strong>Assessment Calculator:</strong> Using latest rates
                  </small>
                </div>
              </div>
            </div>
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

        <!-- Tab Navigation -->
        <div class="card card-outline card-primary mb-4">
          <div class="card-header" style="background: linear-gradient(135deg, #00BFFF 0%, #1E90FF 50%, #4169E1 100%) !important; color: white !important;">
            <ul class="nav nav-tabs card-header-tabs">
              <li class="nav-item">
                <a class="nav-link <?php echo $current_tab == 'land' ? 'active' : ''; ?>" href="?tab=land">
                  <i class="fas fa-map"></i> Land
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link <?php echo $current_tab == 'building' ? 'active' : ''; ?>" href="?tab=building">
                  <i class="fas fa-building"></i> Building
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link <?php echo $current_tab == 'machinery' ? 'active' : ''; ?>" href="?tab=machinery">
                  <i class="fas fa-cogs"></i> Machinery
                </a>
              </li>
            </ul>
          </div>
        </div>





        <!-- Year Activation Section -->
        <?php if (in_array(getUserRole(), ['superadmin', 'admin'])): ?>
        <div class="card card-warning mb-4">
          <div class="card-body">
            <div class="row align-items-end">
              <div class="col-md-3">
                <div class="form-group mb-0">
                  <label for="year_select">Select Year to Activate</label>
                  <select class="form-control form-control-sm" id="year_select" name="year_select" style="max-width: 150px;">
                    <option value="">Select Year</option>
                    <?php
                    // Get all unique years from assessment levels
                    $years_stmt = $pdo->prepare("SELECT DISTINCT effectivity_year FROM assessment_levels ORDER BY effectivity_year DESC");
                    $years_stmt->execute();
                    $years = $years_stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    foreach ($years as $year): ?>
                      <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group mb-0">
                  <button type="button" class="btn btn-warning btn-sm" id="activateYearBtn" disabled style="max-width: 140px;">
                    <i class="fas fa-play"></i> Activate Year
                  </button>
                </div>
              </div>
              <div class="col-md-5">
                <small class="text-muted">
                  <i class="fas fa-exclamation-triangle"></i> This will deactivate all other years and activate all levels for the selected year
                </small>
              </div>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <!-- Add New Assessment Level Form -->
        <?php if (in_array(getUserRole(), ['superadmin', 'admin']) && !in_array($current_tab, ['land', 'machinery'])): ?>
        <div class="card card-primary mb-4">
          <div class="card-header" style="background-color: #87CEEB !important; color: #333 !important;">
            <h5 class="card-title" style="color: #333 !important;"><i class="fas fa-plus"></i> Add New Assessment Level</h5>
            <div class="card-tools">
              <small style="color: #333 !important;">
                <i class="fas fa-info-circle"></i> New property classifications will automatically be added to the classification system with the correct kind.
              </small>
            </div>
          </div>
          <div class="card-header bg-light">
            <div class="row">
              <div class="col-md-4">
                <small class="text-muted">
                  <i class="fas fa-database"></i> <strong>Database:</strong> Assessment levels stored
                </small>
              </div>
              <div class="col-md-4">
                <small class="text-muted">
                  <i class="fas fa-tags"></i> <strong>Classifications:</strong> Auto-synced to management
                </small>
              </div>
              <div class="col-md-4">
                <small class="text-muted">
                  <i class="fas fa-calculator"></i> <strong>Forms:</strong> Available in assessment forms
                </small>
              </div>
            </div>
          </div>
          <div class="card-body">
            <form method="POST" class="row">
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="tab" value="<?php echo $current_tab; ?>">
              <div class="col-md-2">
                <div class="form-group">
                  <label for="kind">Kind</label>
                  <select class="form-control" id="kind" name="kind" required>
                    <option value="Building" selected>Building</option>
                  </select>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label for="property_type">Property Classification</label>
                  <select class="form-control" id="property_type" name="property_type" required>
                    <option value="">Select Classification</option>
                    <optgroup label="Land Classifications" id="land-classes" style="display: none;">
                      <?php foreach ($land_classifications as $classification): ?>
                        <option value="<?php echo htmlspecialchars($classification); ?>"><?php echo htmlspecialchars($classification); ?></option>
                      <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Building Classifications" id="building-classes" style="display: none;">
                      <?php foreach ($building_classifications as $classification): ?>
                        <option value="<?php echo htmlspecialchars($classification); ?>"><?php echo htmlspecialchars($classification); ?></option>
                      <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Machinery Classifications" id="machinery-classes" style="display: none;">
                      <?php foreach ($machinery_classifications as $classification): ?>
                        <option value="<?php echo htmlspecialchars($classification); ?>"><?php echo htmlspecialchars($classification); ?></option>
                      <?php endforeach; ?>
                    </optgroup>
                  </select>
                  <!-- Debug info -->
                  <small class="text-muted">
                    Land: <?php echo count($land_classifications); ?> | 
                    Building: <?php echo count($building_classifications); ?> | 
                    Machinery: <?php echo count($machinery_classifications); ?>
                  </small>
                </div>
              </div>
              <div class="col-md-2">
                <div class="form-group">
                  <label for="min_value">Min Value</label>
                  <input type="number" step="0.01" class="form-control" name="min_value" placeholder="0" required>
                </div>
              </div>
              <div class="col-md-2">
                <div class="form-group">
                  <label for="max_value">Max Value</label>
                  <input type="number" step="0.01" class="form-control" name="max_value" placeholder="1000000" required>
                </div>
              </div>
              <div class="col-md-2">
                <div class="form-group">
                  <label for="assessment_level">Assessment Level (%)</label>
                  <input type="number" step="0.01" class="form-control" name="assessment_level" placeholder="20" required>
                </div>
              </div>
              <div class="col-md-1">
                <div class="form-group">
                  <label for="effectivity_year">Year</label>
                  <input type="number" class="form-control" name="effectivity_year" value="<?php echo date('Y'); ?>" required>
                </div>
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-plus"></i> Add Assessment Level
                </button>
              </div>
            </form>
          </div>
        </div>
        <?php endif; ?>



        <!-- Building Assessment Level Table -->
        <?php if ($current_tab == 'building'): ?>
        <div class="card card-info">
          <div class="card-header" style="background-color: #87CEEB !important; color: #333 !important;">
            <h3 class="card-title" style="color: #333 !important;">
              <i class="fas fa-building"></i> Building Assessment Level
            </h3>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-bordered table-striped">
                <thead style="background-color: #007bff !important; color: white !important;">
                  <tr>
                    <th>Property Classification</th>
                    <th>Over</th>
                    <th>Not Over</th>
                    <th>Assessment Level</th>
                    <th>Year</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($building_levels)): ?>
                    <tr>
                      <td colspan="7" class="text-center text-muted py-4">
                        <i class="fas fa-info-circle"></i> No building assessment levels found.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php 
                    $current_property = '';
                    foreach ($building_levels as $index => $level): 
                      $is_new_property = $current_property !== $level['property_type'];
                      $current_property = $level['property_type'];
                    ?>
                    <tr>
                      <td><?php if ($is_new_property) echo htmlspecialchars($level['property_type']); ?></td>
                      <td>₱<?php echo number_format($level['min_value'], 2); ?></td>
                      <td><?php echo ($level['max_value'] >= 999999999) ? '—' : '₱' . number_format($level['max_value'], 2); ?></td>
                      <td><?php echo $level['assessment_level']; ?>%</td>
                      <td><?php echo $level['effectivity_year']; ?></td>
                      <td>
                        <?php if (($level['status'] ?? 'active') == 'active'): ?>
                          <span class="badge badge-success">Active</span>
                        <?php else: ?>
                          <span class="badge badge-secondary">Inactive</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if (in_array(getUserRole(), ['superadmin', 'admin'])): ?>
                        <button type="button" class="btn btn-sm" style="background-color: #007bff; border-color: #007bff; color: white;" 
                                onclick="editAssessmentLevel(<?php echo $level['id']; ?>, '<?php echo htmlspecialchars($level['kind']); ?>', '<?php echo htmlspecialchars($level['property_type']); ?>', <?php echo $level['min_value']; ?>, <?php echo $level['max_value']; ?>, <?php echo $level['assessment_level']; ?>, <?php echo $level['effectivity_year']; ?>)">
                          <i class="fas fa-edit"></i> Edit
                        </button>
                        <?php endif; ?>
                        <?php if (($level['status'] ?? 'active') == 'active'): ?>
                        <button type="button" class="btn btn-sm" style="background-color: #007bff; border-color: #007bff; color: white;" 
                                onclick="deactivateAssessmentLevel(<?php echo $level['id']; ?>, '<?php echo htmlspecialchars($level['property_type']); ?>')">
                          <i class="fas fa-pause"></i> Deactivate
                        </button>
                        <?php else: ?>
                        <button type="button" class="btn btn-success btn-sm" 
                                onclick="activateAssessmentLevel(<?php echo $level['id']; ?>, '<?php echo htmlspecialchars($level['property_type']); ?>')">
                          <i class="fas fa-play"></i> Activate
                        </button>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <!-- Land Assessment Level Table -->
        <?php if ($current_tab == 'land'): ?>
        <div class="card card-info">
          <div class="card-header" style="background-color: #87CEEB !important; color: #333 !important;">
            <h3 class="card-title" style="color: #333 !important;">
              <i class="fas fa-map"></i> Land Assessment Level
            </h3>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-bordered table-striped">
                <thead style="background-color: #007bff !important; color: white !important;">
                  <tr>
                    <th>Kind</th>
                    <th>Assessment Level</th>
                    <th>Year</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($land_levels)): ?>
                    <tr>
                      <td colspan="5" class="text-center text-muted py-4">
                        <i class="fas fa-info-circle"></i> No land assessment levels found.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php 
                    $current_property = '';
                    foreach ($land_levels as $index => $level): 
                      $is_new_property = $current_property !== $level['property_type'];
                      $current_property = $level['property_type'];
                    ?>
                    <tr>
                      <td><?php echo htmlspecialchars($level['property_type']); ?></td>
                      <td><?php echo $level['assessment_level']; ?>%</td>
                      <td><?php echo $level['effectivity_year']; ?></td>
                      <td>
                        <?php if (($level['status'] ?? 'active') == 'active'): ?>
                          <span class="badge badge-success">Active</span>
                        <?php else: ?>
                          <span class="badge badge-secondary">Inactive</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if (in_array(getUserRole(), ['superadmin', 'admin'])): ?>
                        <button type="button" class="btn btn-sm" style="background-color: #007bff; border-color: #007bff; color: white;" 
                                onclick="editAssessmentLevel(<?php echo $level['id']; ?>, '<?php echo htmlspecialchars($level['kind']); ?>', '<?php echo htmlspecialchars($level['property_type']); ?>', <?php echo $level['min_value']; ?>, <?php echo $level['max_value']; ?>, <?php echo $level['assessment_level']; ?>, <?php echo $level['effectivity_year']; ?>)">
                          <i class="fas fa-edit"></i> Edit
                        </button>
                        <?php endif; ?>
                        <?php if (($level['status'] ?? 'active') == 'active'): ?>
                        <button type="button" class="btn btn-sm" style="background-color: #007bff; border-color: #007bff; color: white;" 
                                onclick="deactivateAssessmentLevel(<?php echo $level['id']; ?>, '<?php echo htmlspecialchars($level['property_type']); ?>')">
                          <i class="fas fa-pause"></i> Deactivate
                        </button>
                        <?php else: ?>
                        <button type="button" class="btn btn-success btn-sm" 
                                onclick="activateAssessmentLevel(<?php echo $level['id']; ?>, '<?php echo htmlspecialchars($level['property_type']); ?>')">
                          <i class="fas fa-play"></i> Activate
                        </button>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <!-- Machinery Assessment Level Table -->
        <?php if ($current_tab == 'machinery'): ?>
        <div class="card card-info">
          <div class="card-header" style="background-color: #87CEEB !important; color: #333 !important;">
            <h3 class="card-title" style="color: #333 !important;">
              <i class="fas fa-cogs"></i> Machinery Assessment Level
            </h3>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-bordered table-striped">
                <thead style="background-color: #007bff !important; color: white !important;">
                  <tr>
                    <th>Kind</th>
                    <th>Assessment Level</th>
                    <th>Year</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($machinery_levels)): ?>
                    <tr>
                      <td colspan="5" class="text-center text-muted py-4">
                        <i class="fas fa-info-circle"></i> No machinery assessment levels found.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php 
                    $current_property = '';
                    foreach ($machinery_levels as $index => $level): 
                      $is_new_property = $current_property !== $level['property_type'];
                      $current_property = $level['property_type'];
                    ?>
                    <tr>
                      <td><?php echo htmlspecialchars($level['property_type']); ?></td>
                      <td><?php echo $level['assessment_level']; ?>%</td>
                      <td><?php echo $level['effectivity_year']; ?></td>
                      <td>
                        <?php if (($level['status'] ?? 'active') == 'active'): ?>
                          <span class="badge badge-success">Active</span>
                        <?php else: ?>
                          <span class="badge badge-secondary">Inactive</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if (in_array(getUserRole(), ['superadmin', 'admin'])): ?>
                        <button type="button" class="btn btn-sm" style="background-color: #007bff; border-color: #007bff; color: white;" 
                                onclick="editAssessmentLevel(<?php echo $level['id']; ?>, '<?php echo htmlspecialchars($level['kind']); ?>', '<?php echo htmlspecialchars($level['property_type']); ?>', <?php echo $level['min_value']; ?>, <?php echo $level['max_value']; ?>, <?php echo $level['assessment_level']; ?>, <?php echo $level['effectivity_year']; ?>)">
                          <i class="fas fa-edit"></i> Edit
                        </button>
                        <?php endif; ?>
                        <?php if (($level['status'] ?? 'active') == 'active'): ?>
                        <button type="button" class="btn btn-sm" style="background-color: #007bff; border-color: #007bff; color: white;" 
                                onclick="deactivateAssessmentLevel(<?php echo $level['id']; ?>, '<?php echo htmlspecialchars($level['property_type']); ?>')">
                          <i class="fas fa-pause"></i> Deactivate
                        </button>
                        <?php else: ?>
                        <button type="button" class="btn btn-success btn-sm" 
                                onclick="activateAssessmentLevel(<?php echo $level['id']; ?>, '<?php echo htmlspecialchars($level['property_type']); ?>')">
                          <i class="fas fa-play"></i> Activate
                        </button>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <?php endif; ?>





        <div class="alert alert-info mt-3">
          <i class="fas fa-lightbulb"></i> <strong>Note:</strong> These are the official assessment level tables for reference. The assessment level is automatically calculated based on the fair market value and property type in the assessment forms.
        </div>
        
        <div class="alert alert-warning mt-3">
          <i class="fas fa-exclamation-triangle"></i> <strong>Important:</strong> Only one assessment year can be active at a time. You can activate or deactivate a specific assessment level within that year, but if you change the active year, all assessment levels from other years will be automatically deactivated.
        </div>
        

      </div>
    </div>
  </section>
</div>

<!-- Edit Assessment Level Modal -->
<div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editModalLabel">
          <i class="fas fa-edit"></i> Edit Assessment Level
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form method="POST" id="editForm">
        <div class="modal-body">
          <input type="hidden" name="action" value="edit">
          <input type="hidden" name="id" id="edit_id">
          <input type="hidden" name="tab" value="<?php echo $current_tab; ?>">
          <input type="hidden" name="kind" id="edit_kind_hidden">
          <input type="hidden" name="property_type" id="edit_property_type_hidden">
          <input type="hidden" name="min_value" id="edit_min_value_hidden">
          <input type="hidden" name="max_value" id="edit_max_value_hidden">
          
          <!-- Read-only fields -->
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="edit_kind_display">Kind</label>
                <input type="text" class="form-control" id="edit_kind_display" readonly style="background-color: #e9ecef;">
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="edit_property_type_display">Property Classification</label>
                <input type="text" class="form-control" id="edit_property_type_display" readonly style="background-color: #e9ecef;">
              </div>
            </div>
          </div>
          
          <!-- Editable fields -->
          <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> You can only edit the Assessment Level and Effectivity Year
          </div>
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="edit_assessment_level">Assessment Level (%)</label>
                <input type="number" step="0.01" class="form-control" id="edit_assessment_level" name="assessment_level" required>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="edit_effectivity_year">Effectivity Year</label>
                <input type="number" class="form-control" id="edit_effectivity_year" name="effectivity_year" required>
              </div>
            </div>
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
          <i class="fas fa-trash"></i> Delete Assessment Level
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <p>Are you sure you want to delete this assessment level?</p>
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
// Wait for DOM and Bootstrap to be ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, Bootstrap modal should be available');
});

// Define modal functions globally
window.editAssessmentLevel = function(id, kind, propertyType, minValue, maxValue, assessmentLevel, effectivityYear) {
    console.log('Edit button clicked for ID:', id);
    
    // Use jQuery directly (it's already loaded)
    jQuery('#edit_id').val(id);
    
    // Set hidden fields (will be submitted with form)
    jQuery('#edit_kind_hidden').val(kind);
    jQuery('#edit_property_type_hidden').val(propertyType);
    jQuery('#edit_min_value_hidden').val(minValue);
    jQuery('#edit_max_value_hidden').val(maxValue);
    
    // Set read-only display fields
    jQuery('#edit_kind_display').val(kind);
    jQuery('#edit_property_type_display').val(propertyType);
    jQuery('#edit_min_value_display').val('₱' + parseFloat(minValue).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    
    // Format max value display
    if (maxValue >= 999999999) {
        jQuery('#edit_max_value_display').val('—');
    } else {
        jQuery('#edit_max_value_display').val('₱' + parseFloat(maxValue).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    }
    
    // Set editable fields
    jQuery('#edit_assessment_level').val(assessmentLevel);
    jQuery('#edit_effectivity_year').val(effectivityYear);
    
    // Open modal using Bootstrap
    jQuery('#editModal').modal('show');
};

window.deleteAssessmentLevel = function(id, propertyType) {
    console.log('Delete button clicked for ID:', id);
    
    const currentTab = '<?php echo $current_tab; ?>';
    jQuery('#confirmDelete').attr('href', '?delete=1&id=' + id + '&tab=' + currentTab);
    
    // Update modal content
    jQuery('#deleteModal .modal-body p:first').html(
        'Are you sure you want to delete this assessment level?<br>' +
        '<strong>Property Type:</strong> ' + propertyType + '<br>' +
        '<small class="text-warning"><i class="fas fa-exclamation-triangle"></i> This will also remove the classification from Classification Management if not used elsewhere.</small>'
    );
    
    // Open modal
    jQuery('#deleteModal').modal('show');
};




// Function to activate assessment level
function activateAssessmentLevel(id, propertyType) {
    if (confirm('Are you sure you want to activate this assessment level for ' + propertyType + '?')) {
        const currentTab = getCurrentTab();
        window.location.href = 'assessment_levels.php?action=activate&id=' + id + '&tab=' + currentTab;
    }
}

// Function to deactivate assessment level
function deactivateAssessmentLevel(id, propertyType) {
    if (confirm('Are you sure you want to deactivate this assessment level for ' + propertyType + '?')) {
        const currentTab = getCurrentTab();
        window.location.href = 'assessment_levels.php?action=deactivate&id=' + id + '&tab=' + currentTab;
    }
}

// Function to get current tab
function getCurrentTab() {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get('tab') || 'land';
}

// Year activation functionality
function activateYear() {
    const yearSelect = document.getElementById('year_select');
    const selectedYear = yearSelect.value;
    
    if (!selectedYear) {
        alert('Please select a year to activate.');
        return;
    }
    
    if (confirm('Are you sure you want to activate all assessment levels for year ' + selectedYear + '?\n\nThis will deactivate all assessment levels from other years.')) {
        const currentTab = getCurrentTab();
        window.location.href = 'assessment_levels.php?action=activate_year&year=' + selectedYear + '&tab=' + currentTab;
    }
}

</script>

</div> <!-- End content-wrapper -->
</div> <!-- End wrapper -->

<?php include 'includes/footer.php'; ?>
</body>

<script>
// Enhanced form validation and sync feedback
$(document).ready(function() {
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
    
    // Dynamic classification dropdown based on kind selection
    function updateClassificationDropdown() {
        const kind = $('#kind').val();
        const propertyTypeSelect = $('#property_type');
        
        console.log('Kind selected:', kind);
        
        // Hide all optgroups first
        $('#land-classes, #building-classes, #machinery-classes').hide();
        
        // Show relevant optgroup based on selected kind
        if (kind === 'Building') {
            $('#building-classes').show();
            console.log('Showing building classifications');
        } else {
            // If no kind is selected, show all classifications
            $('#land-classes, #building-classes, #machinery-classes').show();
            console.log('Showing all classifications');
        }
        
        // Reset property type selection
        propertyTypeSelect.val('');
    }
    
    // Update classification dropdown when kind changes
    $('#kind').on('change', updateClassificationDropdown);
    
    // Initialize dropdown on page load
    updateClassificationDropdown();
    
    // Test if optgroups are visible
    setTimeout(function() {
        console.log('Land classes visible:', $('#land-classes').is(':visible'));
        console.log('Building classes visible:', $('#building-classes').is(':visible'));
        console.log('Machinery classes visible:', $('#machinery-classes').is(':visible'));
    }, 1000);
    
    // Handle edit modal kind change
    $('#edit_kind').on('change', function() {
        const editKind = $(this).val();
        const editPropertyTypeSelect = $('#edit_property_type');
        
        // Hide all optgroups first
        $('#edit-land-classes, #edit-building-classes, #edit-machinery-classes').hide();
        
        // Show relevant optgroup based on selected kind
        if (editKind === 'Building') {
            $('#edit-building-classes').show();
        }
        
        // Reset property type selection
        editPropertyTypeSelect.val('');
    });
    
    // Form submission with sync feedback
    $('form').on('submit', function() {
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.html();
        
        // Show loading state
        submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Processing...');
        submitBtn.prop('disabled', true);
        
        // Add sync indicator
        $('body').append('<div id="sync-indicator" class="position-fixed" style="top: 20px; right: 20px; z-index: 9999; background: #28a745; color: white; padding: 10px 20px; border-radius: 5px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);"><i class="fas fa-sync-alt fa-spin"></i> Syncing across modules...</div>');
        
        // Remove sync indicator after form submission
        setTimeout(function() {
            $('#sync-indicator').fadeOut();
        }, 2000);
    });
    
    // Real-time sync status update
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
    
    // Update sync status every 30 seconds
    setInterval(updateSyncStatus, 30000);
    
    // Year activation functionality
    $('#year_select').on('change', function() {
        const selectedYear = $(this).val();
        const activateBtn = $('#activateYearBtn');
        
        if (selectedYear) {
            activateBtn.prop('disabled', false);
        } else {
            activateBtn.prop('disabled', true);
        }
    });
    
    // Handle year activation button click
    $('#activateYearBtn').on('click', function() {
        activateYear();
    });
    
    // Tooltips removed - plugin not loaded
    

});
</script>
