<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

// Define the land classifications
$land_classifications = [
    'Residential',
    'Commercial', 
    'Industrial',
    'Timber Land',
    'Agricultural',
    'Mineral'
];

// Clear existing classifications
$clear_stmt = $pdo->prepare("DELETE FROM Classification");
$clear_stmt->execute();

// Insert the new land classifications
$insert_stmt = $pdo->prepare("INSERT INTO Classification (class_name) VALUES (?)");

foreach ($land_classifications as $classification) {
    $insert_stmt->execute([$classification]);
}

$success_message = "Land classifications have been updated successfully!";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Update Land Classifications - TMCR & GIS</title>
    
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
                            <h1>Update Land Classifications</h1>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-right">
                                <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                                <li class="breadcrumb-item"><a href="classification_management.php">Classification Management</a></li>
                                <li class="breadcrumb-item active">Update Classifications</li>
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
                                    <i class="fas fa-check-circle"></i> Update Complete
                                </h3>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                                </div>
                                
                                <h5><i class="fas fa-map"></i> Kind: Land</h5>
                                <p>The following land classifications have been set up:</p>
                                
                                <ul class="list-group">
                                    <?php foreach ($land_classifications as $classification): ?>
                                    <li class="list-group-item">
                                        <i class="fas fa-tag text-primary"></i> <?php echo htmlspecialchars($classification); ?>
                                    </li>
                                    <?php endforeach; ?>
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
