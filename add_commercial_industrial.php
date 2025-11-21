<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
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

// Add Commercial/Industrial classification
$classification_name = 'Commercial/Industrial';

// Check if classification already exists
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = ?");
$check_stmt->execute([$classification_name]);

if ($check_stmt->fetchColumn() == 0) {
    if ($column_exists) {
        $stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, 'building')");
        $stmt->execute([$classification_name]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO classification (class_name) VALUES (?)");
        $stmt->execute([$classification_name]);
    }
    $success_message = "Commercial/Industrial classification has been added successfully!";
} else {
    $success_message = "Commercial/Industrial classification already exists!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Commercial/Industrial - TMCR & GIS</title>
    
    <!-- Google Fonts -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700&display=fallback">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    
    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    
    <!-- Custom Sidebar Styles -->
    <link rel="stylesheet" href="includes/sidebar-styles.css">
</head>
<body class="hold-transition sidebar-mini">
    <div class="wrapper">
        <?php include 'includes/header.php'; ?>
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="content-wrapper">
            <section class="content-header">
                <div class="container-fluid">
                    <div class="row mb-2">
                        <div class="col-sm-6">
                            <h1>Add Commercial/Industrial</h1>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-right">
                                <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                                <li class="breadcrumb-item"><a href="classification_management.php">Classification Management</a></li>
                                <li class="breadcrumb-item active">Add Commercial/Industrial</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </section>

            <section class="content">
                <div class="container-fluid">
                    <div class="main-content">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h3 class="card-title">
                                    <i class="fas fa-check-circle"></i> Classification Added
                                </h3>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                                </div>
                                
                                <h5><i class="fas fa-building"></i> Kind: Building</h5>
                                <p>The building classifications should now include:</p>
                                
                                <ul class="list-group">
                                    <li class="list-group-item">
                                        <i class="fas fa-tag text-primary"></i> Residential
                                    </li>
                                    <li class="list-group-item">
                                        <i class="fas fa-tag text-primary"></i> Commercial/Industrial
                                    </li>
                                    <li class="list-group-item">
                                        <i class="fas fa-tag text-primary"></i> Agricultural
                                    </li>
                                </ul>
                                
                                <div class="mt-3">
                                    <a href="classification_management.php" class="btn btn-primary">
                                        <i class="fas fa-arrow-left"></i> Back to Classification Management
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
        
        <?php include 'includes/footer.php'; ?>
    </div>
</body>
</html>
