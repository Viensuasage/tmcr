<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['owner_id'])) {
    header('Location: owner_login.php');
    exit();
}

// Database connection
require_once 'db_connect.php';

// Get owner information
$owner_id = $_SESSION['owner_id'];
$owner_query = "SELECT * FROM property_owners WHERE id = ?";
$owner_stmt = $pdo->prepare($owner_query);
$owner_stmt->execute([$owner_id]);
$owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);

// Initialize variables
$search_message = '';
$search_success = false;
$property_details = null;
$owner_details = null;
$error_message = '';
$success_message = '';

// Handle property search
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search_tdn'])) {
    $tdn = trim($_POST['tdn'] ?? '');
    $pin = trim($_POST['pin'] ?? '');
    
    if (empty($tdn) && empty($pin)) {
        $search_message = 'Please enter either TDN or PIN to search for a property.';
    } else {
        // Search for property
        $search_query = "SELECT o.*, p.* FROM owner o 
                        LEFT JOIN property p ON o.PIN = p.Property_Identification_No 
                        WHERE o.TDN = ? OR o.PIN = ?";
        $search_stmt = $pdo->prepare($search_query);
        $search_stmt->execute([$tdn, $pin]);
        $result = $search_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            $search_success = true;
            $owner_details = $result;
            $property_details = $result;
        } else {
            $search_message = 'No property found with the provided TDN or PIN.';
        }
    }
}

// Handle revision submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_revision'])) {
    try {
        $pdo->beginTransaction();
        
        $owner_id = $_POST['owner_id'];
        $new_values = $_POST['new_values'] ?? [];
        
        // Insert into pending_revisions table
        $insert_query = "INSERT INTO pending_revisions 
                        (property_owner_id, tdn, pin, new_property_kind, new_classification, new_unit_value, 
                         new_owner_lastname, new_owner_firstname, new_owner_middlename, 
                         new_owner_contact, new_owner_address, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
        
        $insert_stmt = $pdo->prepare($insert_query);
        $insert_stmt->execute([
            $owner_id,
            $new_values['tdn'] ?? '',
            $new_values['pin'] ?? '',
            $new_values['property_kind'] ?? '',
            $new_values['classification'] ?? '',
            $new_values['unit_value'] ?? '',
            $new_values['owner_lastname'] ?? '',
            $new_values['owner_firstname'] ?? '',
            $new_values['owner_middlename'] ?? '',
            $new_values['owner_contact'] ?? '',
            $new_values['owner_address'] ?? ''
        ]);
        
        // Handle file uploads
        if (isset($_FILES['property_photo']) && $_FILES['property_photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/revisions/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['property_photo']['name'], PATHINFO_EXTENSION);
            $filename = 'revision_' . $owner_id . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['property_photo']['tmp_name'], $file_path)) {
                // Update the revision record with file path
                $update_file_query = "UPDATE pending_revisions SET property_photo = ? WHERE property_owner_id = ? ORDER BY id DESC LIMIT 1";
                $update_file_stmt = $pdo->prepare($update_file_query);
                $update_file_stmt->execute([$file_path, $owner_id]);
            }
        }
        
        if (isset($_FILES['id_image']) && $_FILES['id_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/revisions/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['id_image']['name'], PATHINFO_EXTENSION);
            $filename = 'id_' . $owner_id . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['id_image']['tmp_name'], $file_path)) {
                // Update the revision record with ID file path
                $update_id_query = "UPDATE pending_revisions SET id_image = ? WHERE property_owner_id = ? ORDER BY id DESC LIMIT 1";
                $update_id_stmt = $pdo->prepare($update_id_query);
                $update_id_stmt->execute([$file_path, $owner_id]);
            }
        }
        
        $pdo->commit();
        $success_message = 'Your revision request has been submitted successfully and is pending review.';
        
        // Clear form data
        $owner_details = null;
        $property_details = null;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = 'An error occurred while submitting your revision request. Please try again.';
        error_log("Revision submission error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Properties - TMCR & GIS System</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <!-- Custom CSS -->
    <style>
        body {
            font-family: 'Source Sans Pro', sans-serif;
            background: #f4f6f9;
            min-height: 100vh;
        }
        
        .content-wrapper {
            background: #f4f6f9;
        }
        
        .selection-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .selection-header {
            text-align: center;
            margin-bottom: 40px;
            color: white;
        }
        
        .selection-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .selection-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .selection-body {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .card {
            border: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background: linear-gradient(45deg, #007bff, #0056b3);
            color: white;
            border: none;
            padding: 20px;
            font-weight: 600;
        }
        
        .card-body {
            padding: 30px;
        }
        
        .btn-lg {
            padding: 15px 30px;
            font-size: 18px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #007bff, #0056b3);
            border: none;
        }
        
        .btn-warning {
            background: linear-gradient(45deg, #ffc107, #e0a800);
            border: none;
            color: #212529;
        }
        
        .btn-primary:hover {
            background: linear-gradient(45deg, #0056b3, #004085);
            transform: translateY(-2px);
        }
        
        .btn-warning:hover {
            background: linear-gradient(45deg, #e0a800, #d39e00);
            transform: translateY(-2px);
        }
        
        .feature-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(45deg, #f8f9fa, #e9ecef);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .card:hover .feature-icon {
            transform: scale(1.1);
            box-shadow: 0 12px 25px rgba(0,0,0,0.15);
        }
        
        .feature-icon i {
            font-size: 2.5rem;
        }
        
        .card-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: #2c3e50;
        }
        
        .card-text {
            font-size: 1rem;
            line-height: 1.6;
            color: #6c757d;
            margin-bottom: 25px;
        }
        
        .small-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .small-box:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .small-box .inner h3 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }
        
        .small-box .icon {
            font-size: 4rem;
            opacity: 0.8;
        }
        
        .info-box {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border-left: 4px solid #007bff;
        }
        
        .info-box h4 {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .info-box p {
            color: #6c757d;
            margin-bottom: 10px;
        }
        
        .info-box .text-primary {
            color: #007bff !important;
        }
        
        .info-box .text-warning {
            color: #ffc107 !important;
        }
        
        .main-sidebar {
            background: #343a40;
        }
        
        .nav-sidebar .nav-link {
            color: #c2c7d0;
            border-radius: 0;
            margin: 0;
            padding: 12px 20px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .nav-sidebar .nav-link:hover {
            background: #495057;
            color: #ffffff;
            border-left-color: #007bff;
        }
        
        .nav-sidebar .nav-link.active {
            background: #007bff;
            color: white;
            border-left-color: #0056b3;
        }
        
        .nav-sidebar .nav-link i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
        }
        
        .nav-sidebar .nav-link.text-danger {
            color: #dc3545 !important;
        }
        
        .nav-sidebar .nav-link.text-danger:hover {
            background: #495057;
            color: #dc3545 !important;
        }
        
        .main-header {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .brand-link {
            background: #343a40;
            border-bottom: 1px solid #495057;
        }
        
        .brand-link .brand-text {
            color: #c2c7d0;
            font-weight: 500;
        }
        
        .brand-link:hover .brand-text {
            color: #ffffff;
        }
        
        .brand-image {
            width: 33px;
            height: 33px;
        }
        
        .navbar-nav .nav-link {
            color: #2c3e50;
            font-weight: 500;
        }
        
        .user-panel {
            border-bottom: 1px solid #495057;
            padding: 20px 15px;
        }
        
        .user-panel .info {
            color: #c2c7d0;
        }
        
        .user-panel .info a {
            color: #c2c7d0;
            text-decoration: none;
            font-weight: 500;
        }
        
        .user-panel .info a:hover {
            color: #ffffff;
        }
        
        .user-panel .image img {
            width: 45px;
            height: 45px;
        }
        
        .content-header {
            background: #f4f6f9;
            padding: 20px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .content-header h1 {
            color: #000000;
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }
        
        .breadcrumb {
            background: transparent;
            margin: 0;
            padding: 0;
        }
        
        .breadcrumb-item a {
            color: #000000;
            text-decoration: none;
        }
        
        .breadcrumb-item a:hover {
            color: #007bff;
        }
        
        .breadcrumb-item.active {
            color: #000000;
        }
        
        .main-footer {
            background: #ffffff;
            color: #000000;
            border-top: 1px solid #dee2e6;
        }
        
        .main-footer a {
            color: #007bff;
        }
        
        .main-footer a:hover {
            color: #0056b3;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .selection-header h1 {
                font-size: 2rem;
            }
            
            .selection-header p {
                font-size: 1rem;
            }
            
            .selection-body {
                padding: 20px;
            }
            
            .feature-icon {
                width: 80px;
                height: 80px;
            }
            
            .feature-icon i {
                font-size: 2rem;
            }
            
            .card-title {
                font-size: 1.25rem;
            }
            
            .btn-lg {
                padding: 12px 25px;
                font-size: 16px;
            }
        }
        
        /* Animation classes */
        .fade-in {
            animation: fadeIn 0.6s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Sidebar scroll prevention */
        .main-sidebar,
        .sidebar,
        .nav-sidebar,
        .nav {
            overflow: hidden !important;
            max-height: 100vh !important;
        }
        
        .main-sidebar *,
        .sidebar *,
        .nav-sidebar *,
        .nav * {
            overflow: hidden !important;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="owner_dashboard.php" class="nav-link">Home</a>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <a class="nav-link" href="owner_logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </nav>

    <!-- Main Sidebar Container -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <!-- Brand Logo -->
        <a href="owner_dashboard.php" class="brand-link">
            <img src="dist/img/AdminLTELogo.png" alt="TMCR Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
            <span class="brand-text font-weight-light">Property Owner</span>
        </a>

        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Sidebar user panel (optional) -->
            <div class="user-panel mt-3 pb-3 mb-3 d-flex">
                <div class="image">
                    <img src="dist/img/user2-160x160.jpg" class="img-circle elevation-2" alt="User Image">
                </div>
                <div class="info">
                    <a href="#" class="d-block"><?php echo htmlspecialchars($owner['first_name'] . ' ' . $owner['last_name']); ?></a>
                </div>
            </div>

            <!-- Sidebar Menu -->
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                    <li class="nav-item">
                        <a href="owner_dashboard.php" class="nav-link">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="manage_property.php" class="nav-link active">
                            <i class="nav-icon fas fa-cogs"></i>
                            <p>Manage Property</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-user"></i>
                            <p>Profile</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="owner_logout.php" class="nav-link">
                            <i class="nav-icon fas fa-sign-out-alt text-danger"></i>
                            <p>Logout</p>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Manage Properties</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="owner_dashboard.php">Home</a></li>
                            <li class="breadcrumb-item active">Manage Properties</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="selection-container">

                    <div class="selection-body">
                        <!-- Management Options -->
                        <div class="row justify-content-center">
                            <div class="col-lg-5 col-md-6 mb-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <div class="feature-icon mb-3">
                                            <i class="fas fa-layer-group fa-3x text-primary"></i>
                                        </div>
                                        <h4 class="card-title">Consolidation</h4>
                                        <p class="card-text">Combine multiple properties into a single property record for unified management and assessment.</p>
                                        <a href="property_consolidation.php" class="btn btn-primary btn-lg">
                                            <i class="fas fa-layer-group"></i> Start Consolidation
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-lg-5 col-md-6 mb-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <div class="feature-icon mb-3">
                                            <i class="fas fa-edit fa-3x text-warning"></i>
                                        </div>
                                        <h4 class="card-title">Revision</h4>
                                        <p class="card-text">Update existing property information, assessment values, or ownership details.</p>
                                        <a href="property_revision.php" class="btn btn-warning btn-lg">
                                            <i class="fas fa-edit"></i> Start Revision
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Additional Information -->
                        <div class="row mt-5">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header bg-info text-white">
                                        <h5><i class="fas fa-info-circle"></i> Property Management Guide</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row justify-content-center">
                                            <div class="col-md-5">
                                                <h6><i class="fas fa-layer-group text-primary"></i> Consolidation</h6>
                                                <p class="small">Use this option when you need to combine multiple adjacent properties into one unified property record. This is useful for properties that were previously separate but are now being managed as a single unit.</p>
                                            </div>
                                            <div class="col-md-5">
                                                <h6><i class="fas fa-edit text-warning"></i> Revision</h6>
                                                <p class="small">Use this option to update existing property information such as area measurements, classification changes, ownership transfers, or assessment value adjustments.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <footer class="main-footer">
        <strong>Copyright &copy; 2024 <a href="#">TMCR & GIS System</a>.</strong>
        All rights reserved.
        <div class="float-right d-none d-sm-inline-block">
            <b>Version</b> 3.2.0
        </div>
    </footer>
</div>

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>
<!-- AdminLTE for demo purposes -->
<script src="dist/js/demo.js"></script>

<script>
// Ensure main content is visible on page load
document.addEventListener('DOMContentLoaded', function() {
    // Make sure the main content section is visible by default
    const mainContent = document.querySelector('.content-wrapper .content');
    if (mainContent) {
        mainContent.style.display = 'block';
    }
});
</script>

</body>
</html>