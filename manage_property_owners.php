<?php
session_start();
require 'db_connect.php';

// Secure role check and redirect
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

$property_id = $_GET['property_id'] ?? 0;

if (!$property_id) {
    header("Location: property_management.php");
    exit;
}

// Get property details
$property_stmt = $pdo->prepare("
    SELECT p.*, o.Fname, o.Mname, o.Lname, o.Address as owner_address, o.Contact as owner_contact
    FROM property p
    JOIN owner o ON p.Owner_ID = o.Owner_ID
    WHERE p.Property_ID = ?
");
$property_stmt->execute([$property_id]);
$property = $property_stmt->fetch(PDO::FETCH_ASSOC);

if (!$property) {
    header("Location: property_management.php");
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo->beginTransaction();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_owner':
                    // Add new owner to this property
                    $new_owner_stmt = $pdo->prepare("INSERT INTO owner (Fname, Mname, Lname, Address, Contact) VALUES (?, ?, ?, ?, ?)");
                    $new_owner_stmt->execute([
                        $_POST['fname'],
                        $_POST['mname'],
                        $_POST['lname'],
                        $_POST['address'],
                        $_POST['contact']
                    ]);
                    $new_owner_id = $pdo->lastInsertId();
                    
                                         // Add as co-owner to the property
                     $co_owner_stmt = $pdo->prepare("INSERT INTO co_owner (primary_owner_id, property_id, fname, mname, lname, address, contact, ownership_percentage, relationship) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $co_owner_stmt->execute([
                        $property['Owner_ID'],
                        $property_id,
                        $_POST['fname'],
                        $_POST['mname'],
                        $_POST['lname'],
                        $_POST['address'],
                        $_POST['contact'],
                        $_POST['ownership_percentage'],
                        $_POST['relationship']
                    ]);
                    
                    $_SESSION['success_message'] = "New owner added successfully to the property!";
                    break;
                    
                case 'add_existing_owner':
                    // Add existing owner as co-owner to this property
                    $existing_owner_id = $_POST['existing_owner_id'];
                    
                                         // Check if this owner is already a co-owner of this property
                     $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM co_owner WHERE primary_owner_id = ? AND property_id = ?");
                    $check_stmt->execute([$existing_owner_id, $property_id]);
                    
                    if ($check_stmt->fetchColumn() == 0) {
                        // Get existing owner details
                        $owner_details_stmt = $pdo->prepare("SELECT * FROM owner WHERE Owner_ID = ?");
                        $owner_details_stmt->execute([$existing_owner_id]);
                        $owner_details = $owner_details_stmt->fetch(PDO::FETCH_ASSOC);
                        
                                                 // Add as co-owner
                         $co_owner_stmt = $pdo->prepare("INSERT INTO co_owner (primary_owner_id, property_id, fname, mname, lname, address, contact, ownership_percentage, relationship) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $co_owner_stmt->execute([
                            $property['Owner_ID'],
                            $property_id,
                            $owner_details['Fname'],
                            $owner_details['Mname'],
                            $owner_details['Lname'],
                            $owner_details['Address'],
                            $owner_details['Contact'],
                            $_POST['ownership_percentage'],
                            $_POST['relationship']
                        ]);
                        
                        $_SESSION['success_message'] = "Existing owner added as co-owner successfully!";
                    } else {
                        $_SESSION['error_message'] = "This owner is already a co-owner of this property.";
                    }
                    break;
                    
                case 'remove_owner':
                                         // Remove co-owner from property
                     $co_owner_id = $_POST['co_owner_id'];
                     $remove_stmt = $pdo->prepare("DELETE FROM co_owner WHERE co_owner_id = ? AND property_id = ?");
                    $remove_stmt->execute([$co_owner_id, $property_id]);
                    
                    $_SESSION['success_message'] = "Co-owner removed from property successfully!";
                    break;
                    
                case 'update_ownership':
                                         // Update ownership percentages
                     foreach ($_POST['ownership'] as $co_owner_id => $percentage) {
                         $update_stmt = $pdo->prepare("UPDATE co_owner SET ownership_percentage = ? WHERE co_owner_id = ? AND property_id = ?");
                        $update_stmt->execute([$percentage, $co_owner_id, $property_id]);
                    }
                    
                    $_SESSION['success_message'] = "Ownership percentages updated successfully!";
                    break;
            }
        }
        
        $pdo->commit();
        header("Location: manage_property_owners.php?property_id=" . $property_id);
        exit;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
}

// Get all co-owners for this property
$co_owners_stmt = $pdo->prepare("
    SELECT * FROM co_owner 
    WHERE property_id = ? 
    ORDER BY co_owner_id
");
$co_owners_stmt->execute([$property_id]);
$co_owners = $co_owners_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all existing owners for dropdown
$all_owners_stmt = $pdo->prepare("
    SELECT Owner_ID, Fname, Mname, Lname, Address, Contact 
    FROM owner 
    WHERE Owner_ID != ? 
    ORDER BY Lname, Fname
");
$all_owners_stmt->execute([$property['Owner_ID']]);
$all_owners = $all_owners_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Manage Property Owners";
?>

<?php include 'includes/header.php'; ?>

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
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item"><a href="property_management.php">Property Management</a></li>
            <li class="breadcrumb-item active">Manage Property Owners</li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      <!-- Success/Error Messages -->
      <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible">
          <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
          <?= $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        </div>
      <?php endif; ?>
      
      <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible">
          <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
          <?= $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
        </div>
      <?php endif; ?>

      <div class="row">
        <div class="col-12">
          <!-- Property Information -->
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Property Information</h3>
              <div class="card-tools">
                <a href="property_management.php" class="btn btn-secondary btn-sm">
                  <i class="fas fa-arrow-left"></i> Back to Property Management
                </a>
              </div>
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-md-6">
                  <h5><i class="fas fa-home text-primary"></i> Property Details</h5>
                  <table class="table table-borderless">
                    <tr>
                      <td><strong>PIN:</strong></td>
                      <td><?= htmlspecialchars($property['Property_Identification_No']); ?></td>
                    </tr>
                    <tr>
                      <td><strong>Lot Number:</strong></td>
                      <td><?= htmlspecialchars($property['Lot_No']); ?></td>
                    </tr>
                    <tr>
                      <td><strong>Barangay:</strong></td>
                      <td><?= htmlspecialchars($property['Barangay'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                      <td><strong>Area:</strong></td>
                      <td><?= number_format($property['Area'] ?? 0, 2); ?> sq.m</td>
                    </tr>
                  </table>
                </div>
                <div class="col-md-6">
                  <h5><i class="fas fa-user text-success"></i> Primary Owner</h5>
                  <table class="table table-borderless">
                    <tr>
                      <td><strong>Name:</strong></td>
                      <td><?= htmlspecialchars($property['Lname'] . ', ' . $property['Fname'] . ' ' . $property['Mname']); ?></td>
                    </tr>
                    <tr>
                      <td><strong>Address:</strong></td>
                      <td><?= htmlspecialchars($property['owner_address']); ?></td>
                    </tr>
                    <tr>
                      <td><strong>Contact:</strong></td>
                      <td><?= htmlspecialchars($property['owner_contact'] ?? 'N/A'); ?></td>
                    </tr>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <!-- Current Property Owners -->
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Current Property Owners (<?= count($co_owners) + 1 ?> total)</h3>
            </div>
            <div class="card-body">
              <form method="POST" id="ownershipForm">
                <input type="hidden" name="action" value="update_ownership">
                
                <div class="table-responsive">
                  <table class="table table-bordered table-hover">
                    <thead class="thead-dark">
                      <tr>
                        <th>Owner Name</th>
                        <th>Address</th>
                        <th>Contact</th>
                        <th>Ownership %</th>
                        <th>Relationship</th>
                        <th>Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      <!-- Primary Owner -->
                      <tr class="table-success">
                        <td>
                          <strong><?= htmlspecialchars($property['Lname'] . ', ' . $property['Fname'] . ' ' . $property['Mname']); ?></strong>
                          <span class="badge badge-success ml-2">Primary Owner</span>
                        </td>
                        <td><?= htmlspecialchars($property['owner_address']); ?></td>
                        <td><?= htmlspecialchars($property['owner_contact'] ?? 'N/A'); ?></td>
                        <td>
                          <span class="badge badge-success badge-lg">100.00%</span>
                        </td>
                        <td>Primary Owner</td>
                        <td>
                          <span class="text-muted">Cannot remove primary owner</span>
                        </td>
                      </tr>
                      
                      <!-- Co-Owners -->
                      <?php foreach ($co_owners as $co_owner): ?>
                        <tr>
                          <td>
                            <strong><?= htmlspecialchars($co_owner['lname'] . ', ' . $co_owner['fname'] . ' ' . $co_owner['mname']); ?></strong>
                            <span class="badge badge-warning ml-2">Co-Owner</span>
                          </td>
                          <td><?= htmlspecialchars($co_owner['address'] ?? 'N/A'); ?></td>
                          <td><?= htmlspecialchars($co_owner['contact'] ?? 'N/A'); ?></td>
                          <td>
                            <input type="number" name="ownership[<?= $co_owner['co_owner_id'] ?>]" 
                                   class="form-control form-control-sm" 
                                   value="<?= number_format($co_owner['ownership_percentage'] ?? 0, 2) ?>" 
                                   step="0.01" min="0" max="100" style="width: 80px;">
                          </td>
                          <td><?= htmlspecialchars($co_owner['relationship'] ?? 'N/A'); ?></td>
                          <td>
                            <form method="POST" style="display: inline;">
                              <input type="hidden" name="action" value="remove_owner">
                              <input type="hidden" name="co_owner_id" value="<?= $co_owner['co_owner_id'] ?>">
                              <button type="submit" class="btn btn-danger btn-sm" 
                                      onclick="return confirm('Are you sure you want to remove this co-owner?')">
                                <i class="fas fa-trash"></i> Remove
                              </button>
                            </form>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
                
                <?php if (count($co_owners) > 0): ?>
                  <div class="text-center mt-3">
                    <button type="submit" class="btn btn-primary">
                      <i class="fas fa-save"></i> Update Ownership Percentages
                    </button>
                  </div>
                <?php endif; ?>
              </form>
            </div>
          </div>

          <!-- Add New Owner -->
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Add New Owner to This Property</h3>
            </div>
            <div class="card-body">
              <form method="POST" id="addOwnerForm">
                <input type="hidden" name="action" value="add_owner">
                
                <div class="row">
                  <div class="col-md-4">
                    <div class="form-group">
                      <label>First Name *</label>
                      <input type="text" name="fname" class="form-control" required>
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="form-group">
                      <label>Middle Name</label>
                      <input type="text" name="mname" class="form-control">
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="form-group">
                      <label>Last Name *</label>
                      <input type="text" name="lname" class="form-control" required>
                    </div>
                  </div>
                </div>
                
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>Address</label>
                      <input type="text" name="address" class="form-control">
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>Contact Number</label>
                      <input type="text" name="contact" class="form-control">
                    </div>
                  </div>
                </div>
                
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>Ownership Percentage (%)</label>
                      <input type="number" name="ownership_percentage" class="form-control" step="0.01" min="0" max="100" value="50.00">
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>Relationship</label>
                      <select name="relationship" class="form-control">
                        <option value="">-- Select Relationship --</option>
                        <option value="Spouse">Spouse</option>
                        <option value="Child">Child</option>
                        <option value="Parent">Parent</option>
                        <option value="Sibling">Sibling</option>
                        <option value="Business Partner">Business Partner</option>
                        <option value="Friend">Friend</option>
                        <option value="Other">Other</option>
                      </select>
                    </div>
                  </div>
                </div>
                
                <div class="text-center">
                  <button type="submit" class="btn btn-success">
                    <i class="fas fa-user-plus"></i> Add New Owner
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Add Existing Owner -->
          <?php if (count($all_owners) > 0): ?>
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Add Existing Owner as Co-Owner</h3>
            </div>
            <div class="card-body">
              <form method="POST" id="addExistingOwnerForm">
                <input type="hidden" name="action" value="add_existing_owner">
                
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>Select Existing Owner *</label>
                      <select name="existing_owner_id" class="form-control" required>
                        <option value="">-- Select Owner --</option>
                        <?php foreach ($all_owners as $owner): ?>
                          <option value="<?= $owner['Owner_ID'] ?>">
                            <?= htmlspecialchars($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . $owner['Mname']); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label>Ownership Percentage (%)</label>
                      <input type="number" name="ownership_percentage" class="form-control" step="0.01" min="0" max="100" value="50.00">
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label>Relationship</label>
                      <select name="relationship" class="form-control">
                        <option value="">-- Select Relationship --</option>
                        <option value="Spouse">Spouse</option>
                        <option value="Child">Child</option>
                        <option value="Parent">Parent</option>
                        <option value="Sibling">Sibling</option>
                        <option value="Business Partner">Business Partner</option>
                        <option value="Friend">Friend</option>
                        <option value="Other">Other</option>
                      </select>
                    </div>
                  </div>
                </div>
                
                <div class="text-center">
                  <button type="submit" class="btn btn-info">
                    <i class="fas fa-user-plus"></i> Add Existing Owner
                  </button>
                </div>
              </form>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>
</div>

<style>
.table-success {
    background-color: #d4edda !important;
}

.badge-lg {
    font-size: 1rem;
    padding: 8px 12px;
}

.form-control-sm {
    height: calc(1.5em + 0.5rem + 2px);
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
    line-height: 1.5;
    border-radius: 0.2rem;
}

.card {
    margin-bottom: 20px;
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
    line-height: 1.5;
    border-radius: 0.2rem;
}
</style>

<script>
// Form validation
document.getElementById('addOwnerForm').addEventListener('submit', function(e) {
    const fname = document.querySelector('input[name="fname"]').value.trim();
    const lname = document.querySelector('input[name="lname"]').value.trim();
    
    if (!fname || !lname) {
        e.preventDefault();
        alert('Please fill in all required fields (First Name and Last Name).');
        return false;
    }
});

document.getElementById('addExistingOwnerForm').addEventListener('submit', function(e) {
    const ownerId = document.querySelector('select[name="existing_owner_id"]').value;
    
    if (!ownerId) {
        e.preventDefault();
        alert('Please select an existing owner.');
        return false;
    }
});

// Ownership percentage validation
document.getElementById('ownershipForm').addEventListener('submit', function(e) {
    const percentages = document.querySelectorAll('input[name^="ownership["]');
    let total = 100; // Primary owner has 100%
    
    percentages.forEach(input => {
        total += parseFloat(input.value || 0);
    });
    
    if (total > 100) {
        e.preventDefault();
        alert('Total ownership percentage cannot exceed 100%. Current total: ' + total.toFixed(2) + '%');
        return false;
    }
});
</script>

<?php include 'includes/footer.php'; ?>
