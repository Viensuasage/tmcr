<?php
session_start();
require 'db_connect.php';

// Secure role check and redirect
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

$owner_id = $_GET['id'] ?? 0;

if (!$owner_id) {
    header("Location: owner_management.php");
    exit;
}

// Get owner details
$owner_stmt = $pdo->prepare("SELECT * FROM owner WHERE Owner_ID = ?");
$owner_stmt->execute([$owner_id]);
$owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);

if (!$owner) {
    header("Location: owner_management.php");
    exit;
}

// Get properties for this owner
$properties_stmt = $pdo->prepare("
         SELECT p.*, 
            COUNT(c.co_owner_id) as co_owner_count
     FROM property p
     LEFT JOIN co_owners c ON p.Property_ID = c.property_id
    WHERE p.Owner_ID = ?
    GROUP BY p.Property_ID
    ORDER BY p.Property_ID
");
$properties_stmt->execute([$owner_id]);
$properties = $properties_stmt->fetchAll(PDO::FETCH_ASSOC);

 // Get co-owners for each property
 $co_owners_stmt = $pdo->prepare("
     SELECT c.*, p.Property_Identification_No
     FROM co_owner c
     JOIN property p ON c.property_id = p.Property_ID
    WHERE c.primary_owner_id = ?
    ORDER BY c.property_id, c.co_owner_id
");
$co_owners_stmt->execute([$owner_id]);
$co_owners = $co_owners_stmt->fetchAll(PDO::FETCH_ASSOC);

// Group co-owners by property
$co_owners_by_property = [];
foreach ($co_owners as $co_owner) {
    $property_id = $co_owner['property_id'];
    if (!isset($co_owners_by_property[$property_id])) {
        $co_owners_by_property[$property_id] = [];
    }
    $co_owners_by_property[$property_id][] = $co_owner;
}

$page_title = "Owner Properties - " . $owner['Lname'] . ", " . $owner['Fname'];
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
            <li class="breadcrumb-item"><a href="owner_management.php">Owner Management</a></li>
            <li class="breadcrumb-item active">Owner Properties</li>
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
              <h3 class="card-title">Owner Information</h3>
              <div class="card-tools">
                <a href="owner_management.php" class="btn btn-secondary btn-sm">
                  <i class="fas fa-arrow-left"></i> Back to Owner Management
                </a>
              </div>
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-md-6">
                  <table class="table table-borderless">
                    <tr>
                      <td><strong>Name:</strong></td>
                      <td><?= htmlspecialchars($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . $owner['Mname']); ?></td>
                    </tr>
                    <tr>
                      <td><strong>Address:</strong></td>
                      <td><?= htmlspecialchars($owner['Address']); ?></td>
                    </tr>
                    <tr>
                      <td><strong>Contact:</strong></td>
                      <td><?= htmlspecialchars($owner['Contact'] ?? 'N/A'); ?></td>
                    </tr>
                  </table>
                </div>
                <div class="col-md-6">
                  <div class="info-box bg-info">
                    <span class="info-box-icon"><i class="fas fa-home"></i></span>
                    <div class="info-box-content">
                      <span class="info-box-text">Total Properties</span>
                      <span class="info-box-number"><?= count($properties); ?></span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Properties Section -->
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Properties Owned</h3>
            </div>
            <div class="card-body">
              <?php if (count($properties) > 0): ?>
                <?php foreach ($properties as $property): ?>
                  <div class="property-item border rounded p-3 mb-3">
                    <div class="row">
                      <div class="col-md-8">
                        <h5 class="text-primary">
                          <i class="fas fa-home"></i> 
                          Property: <?= htmlspecialchars($property['Property_Identification_No']); ?>
                        </h5>
                        <div class="row">
                          <div class="col-md-6">
                            <p><strong>Lot Number:</strong> <?= htmlspecialchars($property['Lot_No']); ?></p>
                            <p><strong>Survey Number:</strong> <?= htmlspecialchars($property['Survey_No'] ?? 'N/A'); ?></p>
                            <p><strong>Barangay:</strong> <?= htmlspecialchars($property['Barangay'] ?? 'N/A'); ?></p>
                          </div>
                          <div class="col-md-6">
                            <p><strong>Area:</strong> <?= number_format($property['Area'] ?? 0, 2); ?> sq.m</p>
                            <p><strong>Kind of Property:</strong> <?= htmlspecialchars($property['Kind_of_Property'] ?? 'Land'); ?></p>
                            <p><strong>Co-Owners:</strong> 
                              <span class="badge badge-<?= $property['co_owner_count'] > 0 ? 'warning' : 'secondary' ?>">
                                <?= $property['co_owner_count']; ?> co-owner(s)
                              </span>
                            </p>
                          </div>
                        </div>
                      </div>
                                             <div class="col-md-4 text-right">
                         <a href="edit_property.php?id=<?= $property['Property_ID']; ?>" class="btn btn-warning btn-sm">
                           <i class="fas fa-edit"></i> Edit Property
                         </a>
                         <a href="manage_property_owners.php?property_id=<?= $property['Property_ID']; ?>" class="btn btn-info btn-sm">
                           <i class="fas fa-users"></i> Manage Owners
                         </a>
                       </div>
                    </div>

                    <!-- Co-Owners for this Property -->
                    <?php if (isset($co_owners_by_property[$property['Property_ID']])): ?>
                      <div class="mt-3">
                        <h6 class="text-muted">
                          <i class="fas fa-users"></i> Co-Owners for this Property:
                        </h6>
                        <div class="table-responsive">
                          <table class="table table-sm table-bordered">
                            <thead class="thead-light">
                              <tr>
                                <th>Name</th>
                                <th>Address</th>
                                <th>Contact</th>
                                <th>Ownership %</th>
                                <th>Relationship</th>
                              </tr>
                            </thead>
                            <tbody>
                              <?php foreach ($co_owners_by_property[$property['Property_ID']] as $co_owner): ?>
                                <tr>
                                  <td>
                                    <strong><?= htmlspecialchars($co_owner['lname'] . ', ' . $co_owner['fname'] . ' ' . $co_owner['mname']); ?></strong>
                                  </td>
                                  <td><?= htmlspecialchars($co_owner['address'] ?? 'N/A'); ?></td>
                                  <td><?= htmlspecialchars($co_owner['contact'] ?? 'N/A'); ?></td>
                                  <td>
                                    <span class="badge badge-info">
                                      <?= number_format($co_owner['ownership_percentage'] ?? 0, 2); ?>%
                                    </span>
                                  </td>
                                  <td><?= htmlspecialchars($co_owner['relationship'] ?? 'N/A'); ?></td>
                                </tr>
                              <?php endforeach; ?>
                            </tbody>
                          </table>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="text-center py-4">
                  <i class="fas fa-home fa-3x text-muted mb-3"></i>
                  <h5 class="text-muted">No properties found for this owner</h5>
                  <p class="text-muted">This owner doesn't have any registered properties yet.</p>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<style>
.property-item {
    background: #f8f9fa;
    border: 1px solid #dee2e6 !important;
}

.property-item:hover {
    background: #e9ecef;
    transition: background-color 0.3s ease;
}

.info-box {
    min-height: 80px;
}

.info-box-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.875rem;
    width: 70px;
}

.info-box-content {
    padding: 5px 10px;
}

.info-box-number {
    font-size: 1.5rem;
    font-weight: bold;
}
</style>

<?php include 'includes/footer.php'; ?>
