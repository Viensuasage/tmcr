<?php
session_start();
require 'db_connect.php';

// Check if owner is logged in
if (!isset($_SESSION['owner_id'])) {
    header('Location: owner_login.php');
    exit();
}

$property_owner_id = $_SESSION['owner_id'];
$success_message = '';
$error_message = '';

// Handle cancellation of pending revision (change status to cancelled instead of deleting)
// NOTE: Only property owners can cancel their own revisions - admins cannot cancel
if (isset($_POST['delete_revision']) && isset($_POST['revision_id'])) {
    $revision_id = (int)$_POST['revision_id'];
    
    try {
        // Verify this revision belongs to the current owner (security check)
        $check_stmt = $pdo->prepare("SELECT id, status FROM pending_revisions WHERE id = ? AND property_owner_id = ?");
        $check_stmt->execute([$revision_id, $property_owner_id]);
        $revision = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($revision && $revision['status'] === 'pending') {
            // Change status to 'cancelled' instead of deleting (allows resubmission later)
            $cancel_stmt = $pdo->prepare("UPDATE pending_revisions SET status = 'cancelled' WHERE id = ?");
            $cancel_stmt->execute([$revision_id]);
            $success_message = "Revision request cancelled successfully! You can resubmit it later.";
        } else {
            $error_message = "Cannot cancel this revision. It may have already been processed.";
        }
    } catch (PDOException $e) {
        $error_message = "Error cancelling revision: " . $e->getMessage();
    }
}

// Handle resubmission of cancelled or rejected revisions
if (isset($_POST['resubmit_revision']) && isset($_POST['revision_id'])) {
    $revision_id = (int)$_POST['revision_id'];
    
    try {
        // Verify this revision belongs to the current owner
        $check_stmt = $pdo->prepare("SELECT id, status FROM pending_revisions WHERE id = ? AND property_owner_id = ?");
        $check_stmt->execute([$revision_id, $property_owner_id]);
        $revision = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($revision && ($revision['status'] === 'cancelled' || $revision['status'] === 'rejected')) {
            // Change status back to 'pending' and update timestamp
            $resubmit_stmt = $pdo->prepare("UPDATE pending_revisions SET status = 'pending', created_at = NOW() WHERE id = ?");
            $resubmit_stmt->execute([$revision_id]);
            $success_message = "Revision resubmitted successfully!";
        } else {
            $error_message = "Cannot resubmit this revision.";
        }
    } catch (PDOException $e) {
        $error_message = "Error resubmitting revision: " . $e->getMessage();
    }
}

// Handle cancellation of pending registration (change status to cancelled instead of deleting)
// NOTE: Only property owners can cancel their own registrations - admins cannot cancel
if (isset($_POST['delete_registration']) && isset($_POST['registration_id'])) {
    $registration_id = (int)$_POST['registration_id'];
    
    try {
        // Verify this registration belongs to the current owner (security check)
        $check_stmt = $pdo->prepare("SELECT id, status FROM pending_registrations WHERE id = ? AND submitted_by_owner_id = ?");
        $check_stmt->execute([$registration_id, $property_owner_id]);
        $registration = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($registration && $registration['status'] === 'pending') {
            // Change status to 'cancelled' instead of deleting (allows resubmission later)
            $cancel_stmt = $pdo->prepare("UPDATE pending_registrations SET status = 'cancelled' WHERE id = ?");
            $cancel_stmt->execute([$registration_id]);
            $success_message = "Registration request cancelled successfully! You can resubmit it later.";
        } else {
            $error_message = "Cannot cancel this registration. It may have already been processed.";
        }
    } catch (PDOException $e) {
        $error_message = "Error cancelling registration: " . $e->getMessage();
    }
}

// Handle resubmission of cancelled or declined registrations
if (isset($_POST['resubmit_registration']) && isset($_POST['registration_id'])) {
    $registration_id = (int)$_POST['registration_id'];
    
    try {
        // Verify this registration belongs to the current owner
        $check_stmt = $pdo->prepare("SELECT id, status FROM pending_registrations WHERE id = ? AND submitted_by_owner_id = ?");
        $check_stmt->execute([$registration_id, $property_owner_id]);
        $registration = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($registration && ($registration['status'] === 'cancelled' || $registration['status'] === 'declined')) {
            // Change status back to 'pending' and update submission date
            $resubmit_stmt = $pdo->prepare("UPDATE pending_registrations SET status = 'pending', submitted_at = NOW(), admin_remarks = NULL WHERE id = ?");
            $resubmit_stmt->execute([$registration_id]);
            $success_message = "Registration resubmitted successfully!";
        } else {
            $error_message = "Cannot resubmit this registration.";
        }
    } catch (PDOException $e) {
        $error_message = "Error resubmitting registration: " . $e->getMessage();
    }
}

// Get filter parameters
$status_filter = isset($_GET['status_filter']) ? $_GET['status_filter'] : '';
$type_filter = isset($_GET['type_filter']) ? $_GET['type_filter'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 5; // Items per page
$offset = ($page - 1) * $per_page;

// Build WHERE conditions for revisions
$revision_where = "pr.property_owner_id = ?";
$revision_params = [$property_owner_id];

if (!empty($status_filter)) {
    $revision_where .= " AND pr.status = ?";
    $revision_params[] = $status_filter;
}

if (!empty($search)) {
    $revision_where .= " AND (o.Fname LIKE ? OR o.Lname LIKE ? OR pr.new_property_kind LIKE ? OR pr.new_classification LIKE ?)";
    $search_term = "%$search%";
    $revision_params[] = $search_term;
    $revision_params[] = $search_term;
    $revision_params[] = $search_term;
    $revision_params[] = $search_term;
}

// Build WHERE conditions for registrations
$registration_where = "pr.submitted_by_owner_id = ?";
$registration_params = [$property_owner_id];

if (!empty($status_filter)) {
    $registration_where .= " AND pr.status = ?";
    $registration_params[] = $status_filter;
}

if (!empty($search)) {
    $registration_where .= " AND (pr.fname LIKE ? OR pr.lname LIKE ? OR pr.kind_of_property LIKE ? OR pr.classification LIKE ?)";
    $search_term = "%$search%";
    $registration_params[] = $search_term;
    $registration_params[] = $search_term;
    $registration_params[] = $search_term;
    $registration_params[] = $search_term;
}

// Fetch revisions with filters and pagination
$revisions = [];
$total_revisions = 0;
$revision_pages = 0;

if (empty($type_filter) || $type_filter === 'revision') {
    try {
        // Get total count for pagination
        $count_stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT pr.id) as total
            FROM pending_revisions pr
            LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
            WHERE $revision_where
        ");
        $count_stmt->execute($revision_params);
        $total_revisions = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
        $revision_pages = ceil($total_revisions / $per_page);

        // Fetch revisions with pagination - simplified to prevent duplicates
        // Removed complex JOINs that were causing duplicate records
        $revision_stmt = $pdo->prepare("
        SELECT DISTINCT pr.*, o.Fname, o.Mname, o.Lname, o.TDN, o.PIN
        FROM pending_revisions pr
        LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
        WHERE $revision_where
        ORDER BY pr.created_at DESC
        LIMIT $per_page OFFSET $offset
    ");
        $revision_stmt->execute($revision_params);
        $revisions = $revision_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Remove any duplicate revisions by ID (extra safety measure)
        $unique_revisions = [];
        $seen_ids = [];
        foreach ($revisions as $revision) {
            if (!in_array($revision['id'], $seen_ids)) {
                $unique_revisions[] = $revision;
                $seen_ids[] = $revision['id'];
            }
        }
        $revisions = $unique_revisions;
        
        // Add visual indicator for new items (last 24 hours)
        $new_items_threshold = date('Y-m-d H:i:s', strtotime('-24 hours'));
        foreach ($revisions as &$revision) {
            $revision['is_new'] = (strtotime($revision['created_at']) > strtotime($new_items_threshold));
        }
        
        // Debug: Log the number of revisions fetched
        error_log("Fetched " . count($revisions) . " unique revisions for owner ID: " . $property_owner_id);
} catch (PDOException $e) {
    $error_message = "Error fetching revisions: " . $e->getMessage();
    $revisions = [];
    }
}

// Fetch registrations with filters and pagination
$registrations = [];
$total_registrations = 0;
$registration_pages = 0;

if (empty($type_filter) || $type_filter === 'registration') {
    try {
        // Get total count for pagination
        $count_stmt = $pdo->prepare("
            SELECT COUNT(*) as total
            FROM pending_registrations pr
            WHERE $registration_where
        ");
        $count_stmt->execute($registration_params);
        $total_registrations = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
        $registration_pages = ceil($total_registrations / $per_page);

        // Fetch registrations with pagination
        $registration_stmt = $pdo->prepare("
            SELECT pr.*, 'registration' as type
            FROM pending_registrations pr
            WHERE $registration_where
            ORDER BY pr.submitted_at DESC
            LIMIT $per_page OFFSET $offset
        ");
        $registration_stmt->execute($registration_params);
        $registrations = $registration_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add visual indicator for new registrations (last 24 hours)
        $new_items_threshold = date('Y-m-d H:i:s', strtotime('-24 hours'));
        foreach ($registrations as &$registration) {
            $registration['is_new'] = (strtotime($registration['submitted_at']) > strtotime($new_items_threshold));
        }
    } catch (PDOException $e) {
        $error_message = "Error fetching registrations: " . $e->getMessage();
        $registrations = [];
    }
}

include 'includes/owner_header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Status - TMCR & GIS System</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <style>
        /* Enhanced UI Styles */
        .status-badge {
            font-size: 12px;
            padding: 4px 8px;
            border-radius: 12px;
            font-weight: 600;
        }
        
        .revision-card, .registration-card {
            margin-bottom: 25px;
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .revision-card:hover, .registration-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .card-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-bottom: 1px solid #dee2e6;
            border-radius: 12px 12px 0 0 !important;
            padding: 20px 25px;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .card-footer {
            background: #f8f9fa;
            border-top: 1px solid #dee2e6;
            padding: 20px 25px;
        }
        
        .property-photo-thumb {
            max-width: 200px;
            max-height: 150px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .property-photo-thumb:hover {
            opacity: 0.8;
            transform: scale(1.05);
        }
        
        .info-box {
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .info-box:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .info-box-icon {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .info-box-content {
            padding: 15px 20px;
        }
        
        .info-box-text {
            font-size: 14px;
            font-weight: 500;
            color: #6c757d;
            margin-bottom: 5px;
        }
        
        .info-box-number {
            font-size: 28px;
            font-weight: 700;
            color: #343a40;
        }
        
        .status-overview {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .status-overview h3 {
            margin: 0 0 20px 0;
            font-weight: 600;
        }
        
        .status-stats {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .stat-item {
            text-align: center;
            flex: 1;
            min-width: 120px;
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .section-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            padding: 20px 25px;
            margin-bottom: 25px;
            border-left: 4px solid #667eea;
        }
        
        .section-header h3 {
            margin: 0;
            color: #343a40;
            font-weight: 600;
        }
        
        .quick-actions {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .clickable-card {
            transition: all 0.3s ease;
        }
        
        .clickable-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .btn-action {
            border-radius: 8px;
            padding: 12px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
            margin: 5px;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .table-custom {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .table-custom th {
            background: #f8f9fa;
            border: none;
            font-weight: 600;
            color: #495057;
            padding: 15px 12px;
        }
        
        .table-custom td {
            border: none;
            padding: 12px;
            vertical-align: middle;
        }
        
        .table-custom tbody tr {
            border-bottom: 1px solid #f1f3f4;
        }
        
        .table-custom tbody tr:hover {
            background: #f8f9fa;
        }
        
        .badge-custom {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: #f8f9fa;
            border-radius: 15px;
            margin: 20px 0;
        }
        
        .empty-state i {
            color: #adb5bd;
            margin-bottom: 20px;
        }
        
        .empty-state h5 {
            color: #6c757d;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #adb5bd;
            margin-bottom: 25px;
        }
        
        @media (max-width: 768px) {
            .status-stats {
                flex-direction: column;
                gap: 15px;
            }
            
            .stat-item {
                min-width: auto;
            }
            
            .card-body {
                padding: 20px 15px;
            }
            
            .btn-action {
                width: 100%;
                margin: 5px 0;
            }
        }
        
        /* Filter and Pagination Styles */
        .card-header h3 {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 600;
        }
        
        .form-group label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 5px;
        }
        
        .form-control {
            border-radius: 8px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        
        .pagination {
            margin: 0;
        }
        
        .pagination .page-link {
            border-radius: 8px;
            margin: 0 2px;
            border: 2px solid #e9ecef;
            color: #495057;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .pagination .page-link:hover {
            background-color: #007bff;
            border-color: #007bff;
            color: white;
            transform: translateY(-1px);
        }
        
        .pagination .page-item.active .page-link {
            background-color: #007bff;
            border-color: #007bff;
            color: white;
        }
        
        .pagination .page-item.disabled .page-link {
            color: #6c757d;
            background-color: #fff;
            border-color: #dee2e6;
        }
        
        /* Modal Fallback Styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1050;
            width: 100%;
            height: 100%;
            overflow-x: hidden;
            overflow-y: auto;
            outline: 0;
        }
        
        .modal.show {
            display: block !important;
        }
        
        .modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            width: 100vw;
            height: 100vh;
            background-color: #000;
            opacity: 0.5;
        }
        
        .modal-open {
            overflow: hidden;
        }
        
        .modal-dialog {
            position: relative;
            width: auto;
            max-width: 90%;
            margin: 1.75rem auto;
            pointer-events: none;
        }
        
        .modal-content {
            position: relative;
            display: flex;
            flex-direction: column;
            width: 100%;
            pointer-events: auto;
            background-color: #fff;
            background-clip: padding-box;
            border: 1px solid rgba(0,0,0,.2);
            border-radius: 0.3rem;
            outline: 0;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .modal-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            padding: 1rem 1rem;
            border-bottom: 1px solid #dee2e6;
            border-top-left-radius: calc(0.3rem - 1px);
            border-top-right-radius: calc(0.3rem - 1px);
        }
        
        .modal-body {
            position: relative;
            flex: 1 1 auto;
            padding: 1rem;
        }
        
        .modal-footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            padding: 0.75rem;
            border-top: 1px solid #dee2e6;
            border-bottom-right-radius: calc(0.3rem - 1px);
            border-bottom-left-radius: calc(0.3rem - 1px);
        }
        
        /* Ensure sidebar consistency across all modules */
        .main-sidebar {
            position: fixed !important;
            top: 0;
            left: 0;
            height: 100vh !important;
            z-index: 1000 !important;
            overflow-y: auto;
            overflow-x: hidden;
        }
        
        .content-wrapper {
            margin-left: 250px !important;
            min-height: 100vh;
        }
        
        .main-header {
            margin-left: 250px !important;
            z-index: 1030;
        }
        
        /* Ensure sidebar is always visible */
        .sidebar {
            display: block !important;
            position: relative !important;
        }
        
        /* Fix any layout issues */
        .wrapper {
            position: relative;
            min-height: 100vh;
        }
        
        /* Ensure proper spacing */
        .content {
            padding: 0;
        }
        
        /* Mobile responsiveness */
        @media (max-width: 767.98px) {
            .content-wrapper {
                margin-left: 0 !important;
            }
            
            .main-header {
                margin-left: 0 !important;
            }
            
            .main-sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease-in-out;
            }
            
            .main-sidebar.show {
                transform: translateX(0);
            }
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

<?php include 'includes/owner_sidebar.php'; ?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><i class="fas fa-chart-line"></i> Property Status</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="owner_dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Property Status</li>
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

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <h5><i class="icon fas fa-check"></i> Success!</h5>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <?php
            // Calculate statistics for detailed status cards
            $pending_revisions = count(array_filter($revisions, fn($r) => $r['status'] === 'pending'));
            $approved_revisions = count(array_filter($revisions, fn($r) => $r['status'] === 'approved'));
            $rejected_revisions = count(array_filter($revisions, fn($r) => $r['status'] === 'rejected'));
            $cancelled_revisions = count(array_filter($revisions, fn($r) => $r['status'] === 'cancelled'));
            
            $pending_registrations = count(array_filter($registrations, fn($r) => $r['status'] === 'pending'));
            $approved_registrations = count(array_filter($registrations, fn($r) => $r['status'] === 'approved'));
            $rejected_registrations = count(array_filter($registrations, fn($r) => $r['status'] === 'rejected' || $r['status'] === 'declined'));
            $cancelled_registrations = count(array_filter($registrations, fn($r) => $r['status'] === 'cancelled'));
            ?>
            
            <!-- Detailed Status Cards -->
            <div class="row mb-4">
                <div class="col-md-6">
                <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-plus-circle text-info"></i> Registration Status
                            </h3>
                    </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="info-box clickable-card" onclick="showStatusData('registration', 'pending')" style="cursor: pointer;">
                                        <div class="info-box-content">
                                            <span class="info-box-number"><?php echo $pending_registrations; ?></span>
                                            <span class="info-box-text">Pending Requests</span>
                </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="info-box clickable-card" onclick="showStatusData('registration', 'approved')" style="cursor: pointer;">
                                        <div class="info-box-content">
                                            <span class="info-box-number"><?php echo $approved_registrations; ?></span>
                                            <span class="info-box-text">Approved Requests</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="info-box clickable-card" onclick="showStatusData('registration', 'rejected')" style="cursor: pointer;">
                                        <div class="info-box-content">
                                            <span class="info-box-number"><?php echo $rejected_registrations; ?></span>
                                            <span class="info-box-text">Rejected Requests</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="info-box clickable-card" onclick="showStatusData('registration', 'cancelled')" style="cursor: pointer;">
                                        <div class="info-box-content">
                                            <span class="info-box-number"><?php echo $cancelled_registrations; ?></span>
                                            <span class="info-box-text">Cancelled Requests</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-edit text-warning"></i> Revision Status
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                    <div class="col-md-3">
                        <div class="info-box clickable-card" onclick="showStatusData('revision', 'pending')" style="cursor: pointer;">
                            <div class="info-box-content">
                                <span class="info-box-number"><?php echo $pending_revisions; ?></span>
                                <span class="info-box-text">Pending Requests</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box clickable-card" onclick="showStatusData('revision', 'approved')" style="cursor: pointer;">
                            <div class="info-box-content">
                                <span class="info-box-number"><?php echo $approved_revisions; ?></span>
                                <span class="info-box-text">Approved Requests</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box clickable-card" onclick="showStatusData('revision', 'rejected')" style="cursor: pointer;">
                            <div class="info-box-content">
                                <span class="info-box-number"><?php echo $rejected_revisions; ?></span>
                                <span class="info-box-text">Rejected Requests</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box clickable-card" onclick="showStatusData('revision', 'cancelled')" style="cursor: pointer;">
                            <div class="info-box-content">
                                <span class="info-box-number"><?php echo $cancelled_revisions; ?></span>
                                <span class="info-box-text">Cancelled Requests</span>
                            </div>
                        </div>
                    </div>
                            </div>
                            </div>
                        </div>
                    </div>
                </div>

            <!-- Filters and Search -->
            <div class="card mb-4">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-filter"></i> Filters & Search
                    </h3>
                </div>
                <div class="card-body">
                    <form method="GET" action="" id="filterForm">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="status_filter">Status Filter</label>
                                    <select name="status_filter" id="status_filter" class="form-control">
                                        <option value="">All Status</option>
                                        <option value="pending" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                                        <option value="approved" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter'] === 'approved') ? 'selected' : ''; ?>>Approved</option>
                                        <option value="rejected" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter'] === 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                                        <option value="declined" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter'] === 'declined') ? 'selected' : ''; ?>>Declined</option>
                                        <option value="cancelled" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter'] === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="type_filter">Request Type</label>
                                    <select name="type_filter" id="type_filter" class="form-control">
                                        <option value="">All Types</option>
                                        <option value="registration" <?php echo (isset($_GET['type_filter']) && $_GET['type_filter'] === 'registration') ? 'selected' : ''; ?>>Registration</option>
                                        <option value="revision" <?php echo (isset($_GET['type_filter']) && $_GET['type_filter'] === 'revision') ? 'selected' : ''; ?>>Revision</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="search">Search</label>
                                    <input type="text" name="search" id="search" class="form-control" placeholder="Search by property details, owner name..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <div class="d-flex">
                                        <button type="submit" class="btn btn-primary mr-2">
                                            <i class="fas fa-search"></i> Apply Filters
                                        </button>
                                        <a href="owner_revision_status.php" class="btn btn-secondary">
                                            <i class="fas fa-times"></i> Clear
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>


            <?php if (empty($revisions) && empty($registrations)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox fa-4x"></i>
                    <h5>No Property Requests</h5>
                    <p>You haven't submitted any property registrations or revision requests yet.</p>
                    <div>
                        <a href="property_selection.php" class="btn btn-info btn-action mr-2">
                            <i class="fas fa-plus"></i> Register New Property
                        </a>
                        <a href="property_revision.php" class="btn btn-warning btn-action">
                            <i class="fas fa-edit"></i> Submit Revision Request
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Two Column Layout for Requests -->
                <div class="row">
                    <!-- Left Column: Registration Requests -->
                    <div class="col-md-6">
                        <div class="section-header">
                            <h3><i class="fas fa-plus-circle"></i> Registration Requests</h3>
                        </div>
                        
                        <?php if (!empty($registrations)): ?>
                            <?php foreach ($registrations as $registration): ?>
                                <div class="card registration-card mb-3" style="<?php echo isset($registration['is_new']) && $registration['is_new'] ? 'border-left: 4px solid #dc3545;' : ''; ?>">
                                    <div class="card-header">
                                        <h4 class="card-title">
                                            <?php if (isset($registration['is_new']) && $registration['is_new']): ?>
                                                <span class="badge badge-danger ml-2" style="font-size: 0.6rem; animation: pulse-red 2s infinite;">NEW</span>
                                            <?php endif; ?>
                                        </h4>
                                        <div class="card-tools">
                                            <span class="badge badge-<?php 
                                                echo $registration['status'] === 'approved' ? 'success' : 
                                                     (($registration['status'] === 'rejected' || $registration['status'] === 'declined') ? 'danger' : 
                                                     ($registration['status'] === 'cancelled' ? 'secondary' : 'warning')); 
                                            ?> badge-custom">
                                                <i class="fas fa-<?php 
                                                    echo $registration['status'] === 'approved' ? 'check' : 
                                                         (($registration['status'] === 'rejected' || $registration['status'] === 'declined') ? 'times' : 
                                                         ($registration['status'] === 'cancelled' ? 'ban' : 'clock')); 
                                                ?>"></i>
                                                <?php echo strtoupper($registration['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="registration-summary">
                                            <h6 class="text-muted mb-2">
                                                <i class="fas fa-user text-primary"></i> 
                                                <?php echo htmlspecialchars(trim(($registration['lname'] ?? '') . ', ' . ($registration['fname'] ?? '') . ' ' . ($registration['mname'] ?? ''))); ?>
                                            </h6>
                                            <div class="registration-details">
                                                <span class="badge badge-primary mr-1 mb-1"><?php echo htmlspecialchars($registration['kind_of_property'] ?? 'N/A'); ?></span>
                                                <span class="badge badge-info mr-1 mb-1"><?php echo htmlspecialchars($registration['classification'] ?? 'N/A'); ?></span>
                                                <span class="badge badge-success mr-1 mb-1">₱<?php echo number_format($registration['unit_value'] ?? 0, 2); ?></span>
                                                <span class="badge badge-warning mr-1 mb-1"><?php echo number_format($registration['area'] ?? 0, 2); ?> sqm</span>
                                            </div>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar"></i> 
                                                <?php echo date('M d, Y h:i A', strtotime($registration['submitted_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="card-footer">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                 <button type="button" class="btn btn-info btn-sm view-registration-btn" data-registration-id="<?php echo $registration['id']; ?>" onclick="viewRegistrationDetails(<?php echo $registration['id']; ?>)">
                                                    <i class="fas fa-eye"></i> View Details
                                                </button>
                                                <?php if ($registration['status'] === 'pending'): ?>
                                                    <a href="edit_registration.php?id=<?php echo $registration['id']; ?>" class="btn btn-primary btn-sm ml-1">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <button type="button" class="btn btn-danger btn-sm ml-1" onclick="confirmDeleteRegistration(<?php echo $registration['id']; ?>)">
                                                        <i class="fas fa-trash"></i> Cancel
                                                    </button>
                                                <?php elseif ($registration['status'] === 'cancelled'): ?>
                                                    <button type="button" class="btn btn-success btn-sm ml-1" onclick="confirmResubmitRegistration(<?php echo $registration['id']; ?>)">
                                                        <i class="fas fa-redo"></i> Resubmit
                                                    </button>
                                                <?php elseif ($registration['status'] === 'declined'): ?>
                                                    <!-- Resubmit button removed -->
                                                <?php endif; ?>
                                                
                                                <?php if (!empty($registration['admin_remarks']) && ($registration['status'] === 'declined' || $registration['status'] === 'rejected')): ?>
                                                    <div class="mt-2">
                                                        <small class="text-danger">
                                                            <i class="fas fa-exclamation-triangle"></i> <strong>Reason:</strong> <?php echo htmlspecialchars($registration['admin_remarks']); ?>
                                                        </small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="card">
                                <div class="card-body text-center">
                                    <i class="fas fa-plus-circle fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No Registration Requests</h5>
                                    <p class="text-muted">You haven't submitted any property registration requests yet.</p>
                                    <a href="property_registration.php" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Submit Registration
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Right Column: Revision Requests -->
                    <div class="col-md-6">
                        <div class="section-header">
                            <h3><i class="fas fa-edit"></i> Revision Requests</h3>
                        </div>
                        
                        <?php if (!empty($revisions)): ?>
                <?php 
                $highlight_id = isset($_GET['highlight']) ? (int)$_GET['highlight'] : null;
                foreach ($revisions as $revision): 
                $is_highlighted = ($highlight_id && $revision['id'] == $highlight_id);
                ?>
                                <div id="revision-<?php echo $revision['id']; ?>" class="card revision-card mb-3 <?php echo $is_highlighted ? 'border-warning' : ''; ?>" style="<?php echo $is_highlighted ? 'box-shadow: 0 0 20px rgba(255, 193, 7, 0.5); animation: pulse-border 2s ease-in-out;' : ''; ?> <?php echo isset($revision['is_new']) && $revision['is_new'] ? 'border-left: 4px solid #dc3545;' : ''; ?>">
                        <div class="card-header">
                                        <h4 class="card-title">
                                            <?php if (isset($revision['is_new']) && $revision['is_new']): ?>
                                                <span class="badge badge-danger ml-2" style="font-size: 0.6rem; animation: pulse-red 2s infinite;">NEW</span>
                                            <?php endif; ?>
                                        </h4>
                            <div class="card-tools">
                                            <span class="badge badge-<?php 
                                                echo $revision['status'] === 'approved' ? 'success' : 
                                                     ($revision['status'] === 'rejected' ? 'danger' : 
                                                     ($revision['status'] === 'cancelled' ? 'secondary' : 'warning')); 
                                            ?> badge-custom">
                                                <i class="fas fa-<?php 
                                                    echo $revision['status'] === 'approved' ? 'check' : 
                                                         ($revision['status'] === 'rejected' ? 'times' : 
                                                         ($revision['status'] === 'cancelled' ? 'ban' : 'clock')); 
                                                ?>"></i>
                                    <?php echo strtoupper($revision['status']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="card-body">
                                        <div class="revision-summary">
                                            <h6 class="text-muted mb-2">
                                                <i class="fas fa-user text-primary"></i> 
                                                <?php echo htmlspecialchars(trim(($revision['Lname'] ?? '') . ', ' . ($revision['Fname'] ?? '') . ' ' . ($revision['Mname'] ?? ''))); ?>
                                            </h6>
                                            <div class="revision-changes">
                                                <?php if (!empty($revision['new_property_kind'])): ?>
                                                    <span class="badge badge-primary mr-1 mb-1"><?php echo htmlspecialchars($revision['new_property_kind']); ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($revision['new_classification'])): ?>
                                                    <span class="badge badge-info mr-1 mb-1"><?php echo htmlspecialchars($revision['new_classification']); ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($revision['new_unit_value'])): ?>
                                                    <span class="badge badge-success mr-1 mb-1">₱<?php echo number_format($revision['new_unit_value'], 2); ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($revision['new_owner_name'])): ?>
                                                    <span class="badge badge-warning mr-1 mb-1"><?php echo htmlspecialchars($revision['new_owner_name']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar"></i> 
                                                <?php echo date('M d, Y h:i A', strtotime($revision['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="card-footer">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                 <button type="button" class="btn btn-info btn-sm view-revision-btn" data-revision-id="<?php echo $revision['id']; ?>" onclick="viewRevisionDetails(<?php echo $revision['id']; ?>)">
                                                    <i class="fas fa-eye"></i> View Details
                                                </button>
                                                <?php if ($revision['status'] === 'pending'): ?>
                                                    <a href="edit_revision.php?id=<?php echo $revision['id']; ?>" class="btn btn-primary btn-sm ml-1">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <button type="button" class="btn btn-danger btn-sm ml-1" onclick="confirmDelete(<?php echo $revision['id']; ?>)">
                                                        <i class="fas fa-trash"></i> Cancel
                                                    </button>
                                                <?php elseif ($revision['status'] === 'cancelled'): ?>
                                                    <button type="button" class="btn btn-success btn-sm ml-1" onclick="confirmResubmitRevision(<?php echo $revision['id']; ?>)">
                                                        <i class="fas fa-redo"></i> Resubmit
                                                    </button>
                                                <?php elseif ($revision['status'] === 'rejected'): ?>
                                                    <a href="edit_revision.php?id=<?php echo $revision['id']; ?>" class="btn btn-warning btn-sm ml-1">
                                                        <i class="fas fa-edit"></i> Edit Details
                                                    </a>
                                                    <button type="button" class="btn btn-success btn-sm ml-1" onclick="confirmResubmitRevision(<?php echo $revision['id']; ?>)">
                                                        <i class="fas fa-paper-plane"></i> Resubmit
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="card">
                                <div class="card-body text-center">
                                    <i class="fas fa-edit fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No Revision Requests</h5>
                                    <p class="text-muted">You haven't submitted any property revision requests yet.</p>
                                    <a href="property_revision.php" class="btn btn-warning">
                                        <i class="fas fa-edit"></i> Submit Revision
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Pagination Controls -->
                <div class="row mt-4">
                    <!-- Registration Pagination -->
                    <div class="col-md-6">
                        <?php if ($total_registrations > 0): ?>
                            <nav aria-label="Registration pagination">
                                <ul class="pagination pagination-sm justify-content-center">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                                <i class="fas fa-chevron-left"></i> Previous
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page - 2); $i <= min($registration_pages, $page + 2); $i++): ?>
                                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $registration_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                                Next <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                                <div class="text-center text-muted">
                                    <small>Showing <?php echo min(($page - 1) * $per_page + 1, $total_registrations); ?>-<?php echo min($page * $per_page, $total_registrations); ?> of <?php echo $total_registrations; ?> registrations</small>
                                </div>
                            </nav>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Revision Pagination -->
                    <div class="col-md-6">
                        <?php if ($total_revisions > 0): ?>
                            <nav aria-label="Revision pagination">
                                <ul class="pagination pagination-sm justify-content-center">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                                <i class="fas fa-chevron-left"></i> Previous
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page - 2); $i <= min($revision_pages, $page + 2); $i++): ?>
                                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $revision_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                                Next <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                                <div class="text-center text-muted">
                                    <small>Showing <?php echo min(($page - 1) * $per_page + 1, $total_revisions); ?>-<?php echo min($page * $per_page, $total_revisions); ?> of <?php echo $total_revisions; ?> revisions</small>
                                </div>
                            </nav>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

</div>

<!-- Photo Modal -->
<div class="modal fade" id="photoModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Property Photo</h5>
                <button type="button" class="close" onclick="hideModal('photoModal')">&times;</button>
            </div>
            <div class="modal-body text-center">
                <img id="modalPhotoImg" src="" alt="Property Photo" class="img-fluid">
            </div>
        </div>
    </div>
</div>

<!-- Revision Details Modal -->
<div class="modal fade" id="revisionDetailsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit"></i> Revision Request Details
                </h5>
                <button type="button" class="close" onclick="hideModal('revisionDetailsModal')">&times;</button>
            </div>
            <div class="modal-body" id="revisionDetailsContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="hideModal('revisionDetailsModal')">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Registration Details Modal -->
<div class="modal fade" id="registrationDetailsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus-circle"></i> Registration Request Details
                </h5>
                <button type="button" class="close" onclick="hideModal('registrationDetailsModal')">&times;</button>
            </div>
            <div class="modal-body" id="registrationDetailsContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="hideModal('registrationDetailsModal')">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Forms -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="delete_revision" value="1">
    <input type="hidden" name="revision_id" id="deleteRevisionId" value="">
</form>

<form method="POST" id="resubmitRevisionForm" style="display: none;">
    <input type="hidden" name="resubmit_revision" value="1">
    <input type="hidden" name="revision_id" id="resubmitRevisionId" value="">
</form>

<form method="POST" id="deleteRegistrationForm" style="display: none;">
    <input type="hidden" name="delete_registration" value="1">
    <input type="hidden" name="registration_id" id="deleteRegistrationId" value="">
</form>

<form method="POST" id="resubmitRegistrationForm" style="display: none;">
    <input type="hidden" name="resubmit_registration" value="1">
    <input type="hidden" name="registration_id" id="resubmitRegistrationId" value="">
</form>

<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>
<style>
@keyframes pulse-border {
    0%, 100% { box-shadow: 0 0 20px rgba(255, 193, 7, 0.5); }
    50% { box-shadow: 0 0 30px rgba(255, 193, 7, 0.8); }
}

@keyframes pulse-red {
    0% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
        transform: scale(1);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
        transform: scale(1.1);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
        transform: scale(1);
    }
}
</style>

<script>
// Function to get barangay name from PIN
function getBarangayNameFromPIN(pin) {
    if (!pin) return null;
    
    // Extract 4-digit barangay code from PIN format: xxx-xx-XXXX-xx-xxx
    const pinParts = pin.split('-');
    if (pinParts.length >= 3) {
        const barangayCode = pinParts[2]; // Third part is the barangay code
        
        // Map of 4-digit barangay codes to names
        const barangayMapping = {
            '0001': 'POBLACION',
            '0002': 'ABUANAN',
            '0003': 'ALIANZA',
            '0004': 'ATIPULUAN',
            '0005': 'BACONG-MONTILLA',
            '0006': 'BAGROY',
            '0007': 'BALINGASAG',
            '0008': 'BINUBUHAN',
            '0009': 'BUSAY',
            '0010': 'CALUMANGAN',
            '0011': 'CARIDAD',
            '0012': 'DULAO',
            '0013': 'ILIJAN',
            '0014': 'LAG-ASAN',
            '0015': 'MA-AO BO',
            '0016': 'DON JORGE L. ARANETA',
            '0017': 'MAILUM',
            '0018': 'MALINGIN',
            '0019': 'NAPOLES',
            '0020': 'PACOL',
            '0021': 'SAGASA',
            '0022': 'SAMPNIT',
            '0023': 'TABUNAN',
            '0024': 'TALOC'
        };
        
        return barangayMapping[barangayCode] || barangayCode;
    }
    
    return null;
}

// MINIMAL WORKING SOLUTION
function showModal(id) {
    var modal = document.getElementById(id);
    if (modal) {
        modal.style.display = 'block';
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
        
        // No backdrop - removed darkening effect
    }
}

function hideModal(id) {
    var modal = document.getElementById(id);
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('show');
        document.body.style.overflow = '';
        
        // No backdrop to remove
    }
}

function viewRegistrationDetails(id) {
    console.log('=== VIEW REGISTRATION DETAILS ===', id);
    
    // Get data from PHP
    const registrationData = window.registrationData && window.registrationData[id] ? window.registrationData[id] : null;
    console.log('Registration data:', registrationData);
    console.log('Available fields:', Object.keys(registrationData || {}));
    console.log('Property images field:', registrationData?.property_images);
    console.log('Property images type:', typeof registrationData?.property_images);
    console.log('Property images length:', registrationData?.property_images?.length);
    console.log('ID image field:', registrationData?.id_image);
    console.log('ID image type:', typeof registrationData?.id_image);
    
    // Check for alternative field names
    console.log('Checking alternative field names:');
    console.log('property_photo:', registrationData?.property_photo);
    console.log('property_image:', registrationData?.property_image);
    console.log('images:', registrationData?.images);
    console.log('photo:', registrationData?.photo);
    
    if (!registrationData) {
        alert('No data found for registration ID: ' + id);
        return;
    }
    
    // Build modal content with real data
    let modalContent = `
        <div class="row">
            <div class="col-md-12">
                <h4><i class="fas fa-id-card text-info"></i> Registration ID: ${id}</h4>
                <hr>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <h5><i class="fas fa-user text-primary"></i> Property Owner</h5>
                <table class="table table-sm table-bordered">
                    <tr>
                        <td width="40%"><strong>Name:</strong></td>
                        <td>${(registrationData.fname || '') + ' ' + (registrationData.mname || '') + ' ' + (registrationData.lname || '')}</td>
                    </tr>
                    <tr>
                        <td><strong>TDN:</strong></td>
                        <td>${registrationData.tdn || 'N/A'}</td>
                    </tr>
                    <tr>
                        <td><strong>PIN:</strong></td>
                        <td>${registrationData.pin || 'N/A'}</td>
                    </tr>
                    <tr>
                        <td><strong>Address:</strong></td>
                        <td>${registrationData.address || 'N/A'}</td>
                    </tr>
                     <tr>
                         <td><strong>Barangay:</strong></td>
                         <td>${getBarangayNameFromPIN(registrationData.pin) || registrationData.barangay || 'N/A'}</td>
                     </tr>
                </table>
            </div>

            <div class="col-md-6">
                <h5><i class="fas fa-home text-success"></i> Property Details</h5>
                <table class="table table-sm table-bordered">
                    <tr>
                        <td width="40%"><strong>Property Kind:</strong></td>
                        <td><span class="badge badge-primary">${registrationData.kind_of_property || 'N/A'}</span></td>
                    </tr>
                    <tr>
                        <td><strong>Classification:</strong></td>
                        <td><span class="badge badge-info">${registrationData.classification || 'N/A'}</span></td>
                    </tr>
                    <tr>
                        <td><strong>Unit Value:</strong></td>
                        <td><span class="badge badge-success">₱${parseFloat(registrationData.unit_value || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</span></td>
                    </tr>
                    <tr>
                        <td><strong>Area:</strong></td>
                        <td><span class="badge badge-warning">${parseFloat(registrationData.area || 0).toLocaleString('en-US', {minimumFractionDigits: 2})} sqm</span></td>
                    </tr>
                    <tr>
                        <td><strong>Actual Use:</strong></td>
                        <td>${registrationData.actual_use || 'N/A'}</td>
                    </tr>
                    <tr>
                        <td><strong>Lot Number:</strong></td>
                        <td>${registrationData.lot_no || 'N/A'}</td>
                    </tr>
                </table>
            </div>
        </div>
    `;
    
    // Add property image section
    modalContent += `
        <div class="row mt-3">
            <div class="col-md-12">
                <h5><i class="fas fa-camera text-info"></i> Property Images</h5>
                
    `;
    
    // Parse property images JSON string
    let propertyImagesArray = [];
    if (registrationData.property_images && registrationData.property_images.trim() !== '' && registrationData.property_images.trim() !== 'NULL') {
        try {
            const parsedImages = JSON.parse(registrationData.property_images);
            if (Array.isArray(parsedImages) && parsedImages.length > 0) {
                propertyImagesArray = parsedImages;
            } else if (typeof parsedImages === 'string' && parsedImages.trim() !== '') {
                // Handle cases where it might be a single string that was JSON encoded
                propertyImagesArray = [parsedImages];
            }
        } catch (e) {
            console.error('Error parsing property_images JSON:', e);
            // Fallback to treating it as a single string if JSON parsing fails
            if (typeof registrationData.property_images === 'string' && registrationData.property_images.trim() !== '') {
                propertyImagesArray = [registrationData.property_images];
            }
        }
    }

    // Display images in two columns
    modalContent += `
        <div class="row">
            <div class="col-md-6">
                <strong>Property Photos:</strong><br>
    `;
    
    if (propertyImagesArray.length > 0) {
        propertyImagesArray.forEach(imagePath => {
            modalContent += `
                <img src="${imagePath}" 
                     alt="Property Photo" 
                     class="img-thumbnail mb-2"
                     style="max-width: 100%; max-height: 200px; cursor: pointer;"
                     onclick="showPhotoModal('${imagePath}')">
            `;
        });
    } else {
        modalContent += `
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No property photos uploaded for this registration.
            </div>
        `;
    }
    
    modalContent += `
            </div>
            <div class="col-md-6">
                <strong>ID Document:</strong><br>
    `;
    
    if (registrationData.id_image && registrationData.id_image.trim() !== '') {
        modalContent += `
            <img src="${registrationData.id_image}" 
                 alt="ID Document" 
                 class="img-thumbnail"
                 style="max-width: 100%; max-height: 200px; cursor: pointer;"
                 onclick="showPhotoModal('${registrationData.id_image}')">
        `;
    } else {
        modalContent += `
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No ID document uploaded for this registration.
            </div>
        `;
    }
    
    modalContent += `
            </div>
        </div>
    `;
    
    modalContent += `
            </div>
        </div>
    `;
    
    modalContent += `
        <div class="mt-3">
            <small class="text-muted">
                <i class="fas fa-calendar"></i> Submitted: ${new Date(registrationData.submitted_at).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'})}
            </small>
        </div>
    `;
    
    // Add resubmit button for declined registrations
    if (registrationData.status === 'declined') {
        modalContent += `
            <div class="mt-4 text-center">
                <button type="button" class="btn btn-success btn-lg" onclick="redirectToPropertyForm(${id}, '${registrationData.kind_of_property}')">
                    <i class="fas fa-paper-plane"></i> Resubmit Registration
                </button>
            </div>
        `;
    }
    
    // Set content and show modal
    document.getElementById('registrationDetailsContent').innerHTML = modalContent;
    showModal('registrationDetailsModal');
}

function viewRevisionDetails(id) {
    console.log('=== VIEW REVISION DETAILS ===', id);
    
    // Get data from PHP
    const revisionData = window.revisionData && window.revisionData[id] ? window.revisionData[id] : null;
    console.log('Revision data:', revisionData);
    console.log('Available fields:', Object.keys(revisionData || {}));
    console.log('Property photo field:', revisionData?.property_photo);
    console.log('Upload your ID field:', revisionData?.upload_your_id);
    console.log('ID image field:', revisionData?.id_image);
    
    if (!revisionData) {
        alert('No data found for revision ID: ' + id);
        return;
    }
    
    // Build modal content with real data
    let modalContent = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h5><i class="fas fa-user text-primary"></i> Property Owner</h5>
                                    <table class="table table-sm table-bordered">
                                        <tr>
                                            <td width="40%"><strong>Name:</strong></td>
                        <td>${(revisionData.Fname || '') + ' ' + (revisionData.Mname || '') + ' ' + (revisionData.Lname || '')}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>TDN:</strong></td>
                        <td>${revisionData.TDN || 'N/A'}</td>
                                        </tr>
                                         <tr>
                                             <td><strong>PIN:</strong></td>
                         <td>${revisionData.PIN || 'N/A'}</td>
                                         </tr>
                                         <tr>
                                             <td><strong>Barangay:</strong></td>
                         <td>${getBarangayNameFromPIN(revisionData.PIN) || 'N/A'}</td>
                                         </tr>
                                    </table>
                                    
                                    <h5 class="mt-3"><i class="fas fa-info text-info"></i> Revision Information</h5>
                                    <table class="table table-sm table-bordered">
                                        <tr>
                                            <td><strong>Status:</strong></td>
                        <td><span class="badge badge-${revisionData.status === 'approved' ? 'success' : (revisionData.status === 'rejected' ? 'danger' : 'warning')}">${(revisionData.status || 'N/A').toUpperCase()}</span></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Created:</strong></td>
                        <td>${revisionData.created_at ? new Date(revisionData.created_at).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric'}) : 'N/A'}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Updated:</strong></td>
                        <td>${revisionData.updated_at ? new Date(revisionData.updated_at).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric'}) : 'N/A'}</td>
                                        </tr>
                                    </table>
                                </div>
                                
                                <div class="col-md-6">
                                    <h5><i class="fas fa-edit text-warning"></i> Requested Changes</h5>
                                    <table class="table table-sm table-bordered">
    `;
    
    if (revisionData.new_property_kind) {
        modalContent += `
                                        <tr>
                                            <td width="40%"><strong>New Property Kind:</strong></td>
                <td><span class="badge badge-primary">${revisionData.new_property_kind}</span></td>
                                        </tr>
        `;
    }
    
    if (revisionData.new_classification) {
        modalContent += `
                                        <tr>
                                            <td><strong>New Classification:</strong></td>
                <td><span class="badge badge-info">${revisionData.new_classification}</span></td>
                                        </tr>
        `;
    }
    
    if (revisionData.new_unit_value) {
        modalContent += `
                                        <tr>
                                            <td><strong>New Unit Value:</strong></td>
                <td><span class="badge badge-success">₱${parseFloat(revisionData.new_unit_value).toLocaleString('en-US', {minimumFractionDigits: 2})}</span></td>
                                        </tr>
        `;
    }
    
    if (revisionData.new_owner_name) {
        modalContent += `
                                        <tr>
                                            <td><strong>New Owner Name:</strong></td>
                <td><span class="badge badge-warning">${revisionData.new_owner_name}</span></td>
                                        </tr>
        `;
    }
    
    if (revisionData.new_owner_address) {
        modalContent += `
                                        <tr>
                                            <td><strong>New Owner Address:</strong></td>
                <td>${revisionData.new_owner_address}</td>
                                        </tr>
        `;
    }
    
    if (revisionData.new_owner_contact) {
        modalContent += `
                                        <tr>
                                            <td><strong>New Owner Contact:</strong></td>
                <td>${revisionData.new_owner_contact}</td>
                                        </tr>
        `;
    }
    
    modalContent += `
                                    </table>
            </div>
        </div>
    `;
                
    // Add property image section
    modalContent += `
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card border-info">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-camera mr-2"></i> Property Images</h5>
                    </div>
                    <div class="card-body">
    `;
    
    // Parse property images JSON string - check multiple possible field names
    let revisionImagesArray = [];
    let propertyPhotoField = revisionData.property_photo || revisionData.property_images || revisionData.property_image;
    
    console.log('=== PROPERTY PHOTO DEBUGGING ===');
    console.log('All available fields:', Object.keys(revisionData));
    console.log('property_photo field:', revisionData.property_photo);
    console.log('property_images field:', revisionData.property_images);
    console.log('property_image field:', revisionData.property_image);
    
    // Check for any field containing 'photo' or 'image'
    let photoFields = Object.keys(revisionData).filter(key => 
        key.toLowerCase().includes('photo') || 
        key.toLowerCase().includes('image') || 
        key.toLowerCase().includes('upload')
    );
    console.log('Fields containing photo/image/upload:', photoFields);
    
    // Log values for all photo-related fields
    photoFields.forEach(field => {
        console.log(`${field}:`, revisionData[field]);
    });
    
    console.log('Selected propertyPhotoField:', propertyPhotoField);
    
    if (propertyPhotoField && propertyPhotoField.trim() !== '' && propertyPhotoField.trim() !== 'NULL') {
        console.log('Property photo field has content, attempting to parse...');
        try {
            const parsedImages = JSON.parse(propertyPhotoField);
            console.log('JSON parsed successfully:', parsedImages);
            if (Array.isArray(parsedImages) && parsedImages.length > 0) {
                revisionImagesArray = parsedImages;
                console.log('Parsed property images array:', revisionImagesArray);
            } else if (typeof parsedImages === 'string' && parsedImages.trim() !== '') {
                revisionImagesArray = [parsedImages];
                console.log('Parsed property images as single string:', revisionImagesArray);
            }
        } catch (e) {
            console.error('Error parsing revision property_photo JSON:', e);
            console.log('Attempting fallback to single string...');
            // Fallback to treating it as a single string if JSON parsing fails
            if (typeof propertyPhotoField === 'string' && propertyPhotoField.trim() !== '') {
                revisionImagesArray = [propertyPhotoField];
                console.log('Fallback to single string property image:', revisionImagesArray);
            }
        }
    } else {
        console.log('No property photo field found or field is empty');
        
        // Try to find any field that might contain image data
        for (let field in revisionData) {
            if (revisionData[field] && 
                typeof revisionData[field] === 'string' && 
                revisionData[field].trim() !== '' && 
                revisionData[field].trim() !== 'NULL' &&
                (revisionData[field].includes('.jpg') || 
                 revisionData[field].includes('.jpeg') || 
                 revisionData[field].includes('.png') || 
                 revisionData[field].includes('.gif') ||
                 revisionData[field].includes('uploads/') ||
                 revisionData[field].includes('photos/') ||
                 revisionData[field].startsWith('['))) {
                console.log(`Found potential image field '${field}':`, revisionData[field]);
                propertyPhotoField = revisionData[field];
                
                // Try to parse this field
                try {
                    const parsedImages = JSON.parse(propertyPhotoField);
                    if (Array.isArray(parsedImages) && parsedImages.length > 0) {
                        revisionImagesArray = parsedImages;
                        console.log('Successfully parsed image field as array:', revisionImagesArray);
                        break;
                    } else if (typeof parsedImages === 'string' && parsedImages.trim() !== '') {
                        revisionImagesArray = [parsedImages];
                        console.log('Successfully parsed image field as single string:', revisionImagesArray);
                        break;
                    }
                } catch (e) {
                    // If JSON parsing fails, treat as single string
                    revisionImagesArray = [propertyPhotoField];
                    console.log('Using image field as single string:', revisionImagesArray);
                    break;
                }
            }
        }
    }
    
    console.log('Final revisionImagesArray:', revisionImagesArray);
    console.log('=== END PROPERTY PHOTO DEBUGGING ===');

    // Display images in two columns
    modalContent += `
        <div class="row">
            <div class="col-md-6">
                <strong>Property Photos:</strong><br>
    `;
    
    if (revisionImagesArray.length > 0) {
        revisionImagesArray.forEach(imagePath => {
            modalContent += `
                <img src="${imagePath}" 
                     alt="Property Photo" 
                     class="img-thumbnail mb-2"
                     style="max-width: 100%; max-height: 200px; cursor: pointer;"
                     onclick="showPhotoModal('${imagePath}')">
            `;
        });
    } else {
        modalContent += `
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No property photos uploaded for this revision.
            </div>
        `;
    }
    
    modalContent += `
            </div>
            <div class="col-md-6">
                <strong>ID Document:</strong><br>
    `;
    
    // Check multiple possible ID document field names
    let idDocumentField = revisionData.upload_your_id || revisionData.id_image || revisionData.id_document;
    console.log('ID document field value:', idDocumentField);
    
    if (idDocumentField && idDocumentField.trim() !== '') {
        modalContent += `
            <img src="${idDocumentField}" 
                 alt="ID Document" 
                 class="img-thumbnail"
                 style="max-width: 100%; max-height: 200px; cursor: pointer;"
                 onclick="showPhotoModal('${idDocumentField}')">
        `;
    } else {
        modalContent += `
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No ID document uploaded for this revision.
            </div>
        `;
    }
    
    modalContent += `
            </div>
        </div>
    `;
    
    modalContent += `
                    </div>
                </div>
            </div>
        </div>
    `;
                            
    modalContent += `
                            <div class="mt-3">
                                <small class="text-muted">
                <i class="fas fa-calendar"></i> Submitted: ${new Date(revisionData.created_at).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'})}
                ${revisionData.updated_at && revisionData.updated_at !== revisionData.created_at ? 
                    `| <i class="fas fa-sync"></i> Updated: ${new Date(revisionData.updated_at).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'})}` : ''}
                                </small>
                            </div>
    `;
    
    // Set content and show modal
    document.getElementById('revisionDetailsContent').innerHTML = modalContent;
    showModal('revisionDetailsModal');
}

function testModal() {
    alert('Test modal function called!');
    showModal('registrationDetailsModal');
}


function showPhotoModal(photoSrc) {
    var modalImg = document.getElementById('modalPhotoImg');
    if (modalImg) {
        modalImg.src = photoSrc;
        showModal('photoModal');
    }
}

function confirmDelete(revisionId) {
    if (confirm('Are you sure you want to cancel this revision request? You can resubmit it later.')) {
        document.getElementById('deleteRevisionId').value = revisionId;
        document.getElementById('deleteForm').submit();
    }
}

function confirmResubmitRevision(revisionId) {
    if (confirm('Are you sure you want to resubmit this revision? It will be sent back to pending status for admin review.')) {
        document.getElementById('resubmitRevisionId').value = revisionId;
        document.getElementById('resubmitRevisionForm').submit();
    }
}

function confirmDeleteRegistration(registrationId) {
    if (confirm('Are you sure you want to cancel this registration request? You can resubmit it later.')) {
        document.getElementById('deleteRegistrationId').value = registrationId;
        document.getElementById('deleteRegistrationForm').submit();
    }
}

function confirmResubmitRegistration(registrationId) {
    if (confirm('Are you sure you want to resubmit this registration? It will be sent back to pending status for admin review.')) {
        document.getElementById('resubmitRegistrationId').value = registrationId;
        document.getElementById('resubmitRegistrationForm').submit();
    }
}

function redirectToPropertyForm(registrationId, kindOfProperty) {
    if (confirm('Are you sure you want to resubmit this registration? You will be redirected to the property registration form.')) {
        // Determine the correct registration form based on property type
        let formUrl = '';
        
        if (kindOfProperty === 'Building') {
            formUrl = 'building_registration.php';
        } else if (kindOfProperty === 'Land') {
            formUrl = 'land_registration.php';
        } else {
            // Default to property selection if property type is not recognized
            formUrl = 'property_selection.php';
        }
        
        // Redirect to the appropriate form with the registration ID
        window.location.href = formUrl + '?edit_id=' + registrationId;
    }
}

// Function to show status data when card is clicked
function showStatusData(type, status) {
    console.log('Card clicked:', type, status);
    
    // Filter the data based on type and status
    let filteredData = [];
    
    if (type === 'registration') {
        // Filter registrations by status
        filteredData = window.registrationData ? Object.values(window.registrationData).filter(item => {
            if (status === 'rejected') {
                return item.status === 'rejected' || item.status === 'declined';
            }
            return item.status === status;
        }) : [];
    } else if (type === 'revision') {
        // Filter revisions by status
        filteredData = window.revisionData ? Object.values(window.revisionData).filter(item => {
            if (status === 'rejected') {
                return item.status === 'rejected';
            }
            return item.status === status;
        }) : [];
    }
    
    // Create modal content
    let modalContent = `
        <div class="row">
            <div class="col-md-12">
                <h4><i class="fas fa-${type === 'registration' ? 'plus-circle' : 'edit'} text-info"></i> ${type.charAt(0).toUpperCase() + type.slice(1)} ${status.charAt(0).toUpperCase() + status.slice(1)} Requests</h4>
                <hr>
            </div>
        </div>
    `;
    
    if (filteredData.length === 0) {
        modalContent += `
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No ${status} ${type} requests found.
            </div>
        `;
    } else {
        modalContent += `
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Property Type</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
        `;
        
        filteredData.forEach(item => {
            const name = type === 'registration' 
                ? `${item.fname || ''} ${item.mname || ''} ${item.lname || ''}`.trim()
                : `${item.Fname || ''} ${item.Mname || ''} ${item.Lname || ''}`.trim();
            
            const propertyType = type === 'registration' 
                ? item.kind_of_property || 'N/A'
                : item.new_property_kind || 'N/A';
            
            const date = type === 'registration' 
                ? new Date(item.submitted_at).toLocaleDateString()
                : new Date(item.created_at).toLocaleDateString();
            
            modalContent += `
                <tr>
                    <td>${name}</td>
                    <td>${propertyType}</td>
                    <td>${date}</td>
                    <td>
                        <button class="btn btn-info btn-sm" onclick="view${type.charAt(0).toUpperCase() + type.slice(1)}Details(${item.id})">
                            <i class="fas fa-eye"></i> View
                        </button>
                    </td>
                </tr>
            `;
        });
        
        modalContent += `
                    </tbody>
                </table>
            </div>
        `;
    }
    
    // Set content and show modal
    document.getElementById('registrationDetailsContent').innerHTML = modalContent;
    showModal('registrationDetailsModal');
}

// Pass revision data to JavaScript
window.revisionData = <?php 
try {
    $revisionData = array_column($revisions, null, 'id');
    $revisionJson = json_encode($revisionData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    if ($revisionJson === false) {
        echo '{}';
        error_log('JSON encoding error for revisions: ' . json_last_error_msg());
    } else {
        echo $revisionJson;
    }
} catch (Exception $e) {
    echo '{}';
    error_log('Error processing revision data: ' . $e->getMessage());
}
?>;

// Pass registration data to JavaScript  
window.registrationData = <?php 
try {
    $registrationData = array_column($registrations, null, 'id');
    $registrationJson = json_encode($registrationData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    if ($registrationJson === false) {
        echo '{}';
        error_log('JSON encoding error for registrations: ' . json_last_error_msg());
    } else {
        echo $registrationJson;
    }
} catch (Exception $e) {
    echo '{}';
    error_log('Error processing registration data: ' . $e->getMessage());
}
?>;

// END OF SIMPLE FUNCTIONS
</script>

<!-- Custom Scripts -->
<script src="dist/js/custom.js?v=<?php echo time(); ?>"></script>

</div> <!-- End wrapper -->
</body>
</html>
