<?php
session_start();
require 'db_connect.php';

// Redirect if not logged in as owner
if (!isset($_SESSION['owner_id'])) {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['owner_id'];
$property_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$property_id) {
    header("Location: owner_properties.php");
    exit;
}

// Get property details
$stmt = $pdo->prepare("
    SELECT pr.*, 
           CASE 
               WHEN pr.submitted_by_owner_id = ? THEN 1 
               ELSE 0 
           END as is_owner
    FROM pending_registrations pr
    WHERE pr.id = ?
");
$stmt->execute([$owner_id, $property_id]);
$property = $stmt->fetch(PDO::FETCH_ASSOC);

// Verify the property belongs to this owner
if (!$property || !$property['is_owner']) {
    $_SESSION['error'] = "Property not found or you don't have access to view it.";
    header("Location: owner_properties.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Property Details - TMCR & GIS</title>
    
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <!-- AdminLTE 3.2.0 -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    
    <!-- Custom Owner Portal Styles -->
    <?php include 'includes/owner_styles.php'; ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <?php include 'includes/owner_header.php'; ?>

    <?php include 'includes/owner_sidebar.php'; ?>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1><i class="fas fa-info-circle"></i> Property Details</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="owner_dashboard.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="owner_notifications.php">Notifications</a></li>
                            <li class="breadcrumb-item active">Property Details</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Status Alert -->
                <?php if ($property['status'] == 'declined'): ?>
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <h4><i class="icon fas fa-ban"></i> Property Registration Declined</h4>
                        <p>This property registration was declined by the admin.</p>
                        <?php if (!empty($property['processed_at'])): ?>
                            <p><strong>Processed on:</strong> <?php echo date('F d, Y h:i A', strtotime($property['processed_at'])); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($property['admin_remarks'])): ?>
                            <hr>
                            <p><strong>Reason for Decline:</strong></p>
                            <p><?php echo nl2br(htmlspecialchars($property['admin_remarks'])); ?></p>
                        <?php else: ?>
                            <p><strong>Reason:</strong> No specific reason provided. Please contact the office for more information.</p>
                        <?php endif; ?>
                    </div>
                <?php elseif ($property['status'] == 'pending'): ?>
                    <div class="alert alert-warning alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <h4><i class="icon fas fa-clock"></i> Pending Review</h4>
                        <p>This property registration is currently being reviewed by the admin.</p>
                        <?php if (!empty($property['submitted_at'])): ?>
                            <p><strong>Submitted on:</strong> <?php echo date('F d, Y h:i A', strtotime($property['submitted_at'])); ?></p>
                        <?php endif; ?>
                    </div>
                <?php elseif ($property['status'] == 'approved'): ?>
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <h4><i class="icon fas fa-check"></i> Property Approved</h4>
                        <p>This property registration has been approved and is now active.</p>
                        <?php if (!empty($property['processed_at'])): ?>
                            <p><strong>Approved on:</strong> <?php echo date('F d, Y h:i A', strtotime($property['processed_at'])); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Property Information Card -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-building"></i> Property Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr>
                                        <th style="width: 40%">TDN</th>
                                        <td><?php echo htmlspecialchars($property['tdn'] ?: 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>PIN</th>
                                        <td><?php echo htmlspecialchars($property['pin'] ?: 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Property Type</th>
                                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($property['kind_of_property'] ?: 'N/A'); ?></span></td>
                                    </tr>
                                    <tr>
                                        <th>Classification</th>
                                        <td><span class="badge badge-info"><?php echo htmlspecialchars($property['classification'] ?: 'N/A'); ?></span></td>
                                    </tr>
                                    <tr>
                                        <th>Area</th>
                                        <td><?php echo number_format($property['area'] ?? 0, 2); ?> sqm</td>
                                    </tr>
                                    <tr>
                                        <th>Unit Value</th>
                                        <td>₱<?php echo number_format($property['unit_value'] ?? 0, 2); ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr>
                                        <th style="width: 40%">Owner Name</th>
                                        <td><?php echo htmlspecialchars(trim($property['fname'] . ' ' . $property['mname'] . ' ' . $property['lname'])); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Address</th>
                                        <td><?php echo htmlspecialchars($property['address'] ?: 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Barangay</th>
                                        <td><?php echo htmlspecialchars($property['barangay'] ?: 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Lot No.</th>
                                        <td><?php echo htmlspecialchars($property['lot_no'] ?: 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Actual Use</th>
                                        <td><?php echo htmlspecialchars($property['actual_use'] ?: 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Status</th>
                                        <td>
                                            <?php
                                            $badge_class = 'secondary';
                                            if ($property['status'] == 'approved') $badge_class = 'success';
                                            elseif ($property['status'] == 'declined') $badge_class = 'danger';
                                            elseif ($property['status'] == 'pending') $badge_class = 'warning';
                                            ?>
                                            <span class="badge badge-<?php echo $badge_class; ?>"><?php echo strtoupper($property['status']); ?></span>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <?php if ($property['status'] == 'declined'): ?>
                            <a href="property_selection.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Register New Property
                            </a>
                            <a href="owner_notifications.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Notifications
                            </a>
                        <?php elseif ($property['status'] == 'approved'): ?>
                            <a href="owner_properties.php" class="btn btn-primary">
                                <i class="fas fa-list"></i> View My Properties
                            </a>
                            <a href="owner_notifications.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Notifications
                            </a>
                        <?php else: ?>
                            <a href="owner_notifications.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Notifications
                            </a>
                        <?php endif; ?>
                    </div>
                </div>


            </div>
        </section>
    </div>

    <?php include 'includes/owner_footer.php'; ?>

</div>

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>


<?php include 'includes/footer.php'; ?>
</body>
</html>
