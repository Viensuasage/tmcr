<?php
session_start();
require 'db_connect.php';

// Check if owner is logged in
if (!isset($_SESSION['owner_id'])) {
    header('Location: owner_login.php');
    exit();
}

$property_owner_id = $_SESSION['owner_id'];
$revision_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$success_message = '';
$error_message = '';

// Handle form submission
if (isset($_POST['update_revision'])) {
    $new_values = $_POST['new_values'] ?? [];
    
    try {
        // Build update query dynamically
        $updates = [];
        $params = [];
        
        if (!empty($new_values['classification'])) {
            $updates[] = "new_classification = ?";
            $params[] = $new_values['classification'];
        }
        
        if (!empty($new_values['property_kind'])) {
            $updates[] = "new_property_kind = ?";
            $params[] = $new_values['property_kind'];
        }
        
        if (!empty($new_values['unit_value'])) {
            $updates[] = "new_unit_value = ?";
            $params[] = $new_values['unit_value'];
        }
        
        // Note: Owner name fields are now read-only and cannot be updated
        // The existing new_owner_name will be preserved
        
        if (!empty($new_values['owner_address'])) {
            $updates[] = "new_owner_address = ?";
            $params[] = $new_values['owner_address'];
        }
        
        if (!empty($new_values['owner_contact'])) {
            $updates[] = "new_owner_contact = ?";
            $params[] = $new_values['owner_contact'];
        }
        
        if (!empty($updates)) {
            $updates[] = "updated_at = CURRENT_TIMESTAMP";
            $params[] = $revision_id;
            $params[] = $property_owner_id;
            
            $sql = "UPDATE pending_revisions SET " . implode(', ', $updates) . 
                   " WHERE id = ? AND property_owner_id = ? AND status IN ('pending', 'cancelled', 'rejected')";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            $_SESSION['revision_success'] = "Revision updated successfully!";
            header('Location: owner_revision_status.php');
            exit();
        } else {
            $error_message = "No changes were made.";
        }
    } catch (PDOException $e) {
        $error_message = "Error updating revision: " . $e->getMessage();
    }
}

// Fetch revision details
try {
    $stmt = $pdo->prepare("
        SELECT pr.*, o.Fname, o.Mname, o.Lname, o.TDN, o.PIN,
               p.Property_Identification_No, p.Classification as current_classification,
               p.Kind_of_Property as current_property_kind
        FROM pending_revisions pr
        LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
        LEFT JOIN property p ON pr.owner_id = p.Owner_ID
        WHERE pr.id = ? AND pr.property_owner_id = ? AND pr.status IN ('pending', 'cancelled', 'rejected')
        LIMIT 1
    ");
    $stmt->execute([$revision_id, $property_owner_id]);
    $revision = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$revision) {
        $_SESSION['error'] = "Revision not found or cannot be edited.";
        header('Location: owner_revision_status.php');
        exit();
    }
    
    // Parse the name for editing
    $name_parts = [];
    if (!empty($revision['new_owner_name'])) {
        $name_split = explode(',', $revision['new_owner_name'], 2);
        $name_parts['lastname'] = trim($name_split[0] ?? '');
        if (isset($name_split[1])) {
            $fname_mname = trim($name_split[1]);
            $fname_mname_parts = explode(' ', $fname_mname, 2);
            $name_parts['firstname'] = trim($fname_mname_parts[0] ?? '');
            $name_parts['middlename'] = trim($fname_mname_parts[1] ?? '');
        }
    }
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching revision: " . $e->getMessage();
    header('Location: owner_revision_status.php');
    exit();
}

include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Revision - TMCR & GIS System</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

<?php include 'includes/owner_sidebar.php'; ?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><i class="fas fa-edit"></i> Edit Revision Request #<?php echo $revision['id']; ?></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="owner_dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="owner_revision_status.php">Revision Status</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <h5><i class="icon fas fa-ban"></i> Error!</h5>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-info">
                            <h3 class="card-title">
                                <i class="fas fa-info-circle"></i> Current Property Information
                                <small class="text-muted ml-2">
                                    <i class="fas fa-lock"></i> Read-Only
                                </small>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label><strong>Owner Name:</strong></label>
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars(trim(($revision['Lname'] ?? '') . ', ' . ($revision['Fname'] ?? '') . ' ' . ($revision['Mname'] ?? ''))); ?>" 
                                       readonly style="background-color: #f8f9fa; color: #6c757d;">
                            </div>
                            <div class="form-group">
                                <label><strong>TDN:</strong></label>
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars($revision['TDN'] ?? 'N/A'); ?>" 
                                       readonly style="background-color: #f8f9fa; color: #6c757d;">
                            </div>
                            <div class="form-group">
                                <label><strong>PIN:</strong></label>
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars($revision['PIN'] ?? 'N/A'); ?>" 
                                       readonly style="background-color: #f8f9fa; color: #6c757d;">
                            </div>
                            <div class="form-group">
                                <label><strong>Property Kind:</strong></label>
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars($revision['current_property_kind'] ?? 'N/A'); ?>" 
                                       readonly style="background-color: #f8f9fa; color: #6c757d;">
                            </div>
                            <div class="form-group">
                                <label><strong>Classification:</strong></label>
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars($revision['current_classification'] ?? 'N/A'); ?>" 
                                       readonly style="background-color: #f8f9fa; color: #6c757d;">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-primary">
                            <h3 class="card-title">
                                <i class="fas fa-edit"></i> Edit Requested Changes
                                <small class="text-light ml-2">
                                    <i class="fas fa-edit"></i> Editable
                                </small>
                            </h3>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="form-group">
                                    <label for="property_kind">New Property Kind</label>
                                    <select class="form-control" id="property_kind" name="new_values[property_kind]">
                                        <option value="">-- Keep Current --</option>
                                        <option value="Land" <?php echo ($revision['new_property_kind'] ?? '') === 'Land' ? 'selected' : ''; ?>>Land</option>
                                        <option value="Building" <?php echo ($revision['new_property_kind'] ?? '') === 'Building' ? 'selected' : ''; ?>>Building</option>
                                        <option value="Machinery" <?php echo ($revision['new_property_kind'] ?? '') === 'Machinery' ? 'selected' : ''; ?>>Machinery</option>
                                        <option value="Others" <?php echo ($revision['new_property_kind'] ?? '') === 'Others' ? 'selected' : ''; ?>>Others</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="classification">New Classification</label>
                                    <select class="form-control" id="classification" name="new_values[classification]">
                                        <option value="">-- Keep Current --</option>
                                        <option value="Residential" <?php echo ($revision['new_classification'] ?? '') === 'Residential' ? 'selected' : ''; ?>>Residential</option>
                                        <option value="Agricultural" <?php echo ($revision['new_classification'] ?? '') === 'Agricultural' ? 'selected' : ''; ?>>Agricultural</option>
                                        <option value="Commercial" <?php echo ($revision['new_classification'] ?? '') === 'Commercial' ? 'selected' : ''; ?>>Commercial</option>
                                        <option value="Industrial" <?php echo ($revision['new_classification'] ?? '') === 'Industrial' ? 'selected' : ''; ?>>Industrial</option>
                                        <option value="Mineral" <?php echo ($revision['new_classification'] ?? '') === 'Mineral' ? 'selected' : ''; ?>>Mineral</option>
                                        <option value="Timberland" <?php echo ($revision['new_classification'] ?? '') === 'Timberland' ? 'selected' : ''; ?>>Timberland</option>
                                        <option value="Special" <?php echo ($revision['new_classification'] ?? '') === 'Special' ? 'selected' : ''; ?>>Special</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="unit_value">New Unit Value (₱)</label>
                                    <input type="number" step="0.01" class="form-control" id="unit_value" 
                                           name="new_values[unit_value]" 
                                           value="<?php echo htmlspecialchars($revision['new_unit_value'] ?? ''); ?>"
                                           placeholder="Leave empty to keep current">
                                </div>

                                <hr>
                                <h5>New Owner Information <small class="text-muted"><i class="fas fa-lock"></i> Read-Only</small></h5>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="firstname">First Name</label>
                                            <input type="text" class="form-control" id="firstname" 
                                                   value="<?php echo htmlspecialchars($name_parts['firstname'] ?? ''); ?>"
                                                   readonly style="background-color: #f8f9fa; color: #6c757d;">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="middlename">Middle Name</label>
                                            <input type="text" class="form-control" id="middlename"
                                                   value="<?php echo htmlspecialchars($name_parts['middlename'] ?? ''); ?>"
                                                   readonly style="background-color: #f8f9fa; color: #6c757d;">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="lastname">Last Name</label>
                                            <input type="text" class="form-control" id="lastname"
                                                   value="<?php echo htmlspecialchars($name_parts['lastname'] ?? ''); ?>"
                                                   readonly style="background-color: #f8f9fa; color: #6c757d;">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="address">New Owner Address</label>
                                    <input type="text" class="form-control" id="address"
                                           name="new_values[owner_address]"
                                           value="<?php echo htmlspecialchars($revision['new_owner_address'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="contact">New Owner Contact</label>
                                    <input type="text" class="form-control" id="contact"
                                           name="new_values[owner_contact]"
                                           value="<?php echo htmlspecialchars($revision['new_owner_contact'] ?? ''); ?>">
                                </div>

                                <div class="form-group mt-4">
                                    <button type="submit" name="update_revision" class="btn btn-success btn-block">
                                        <i class="fas fa-save"></i> Update Revision
                                    </button>
                                    <a href="owner_revision_status.php" class="btn btn-secondary btn-block">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

</div>

<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
