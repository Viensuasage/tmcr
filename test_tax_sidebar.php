<?php
session_start();
require 'db_connect.php';
require_once 'includes/role_access.php';

// Check if user is logged in and has permission
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

// Include role access control
require_once 'includes/role_access.php';

// Check if user has tax declaration permission
if (!hasPermission('tax_declaration_management')) {
    echo "<h2>Permission Denied</h2>";
    echo "<p>You don't have permission to access Tax Declaration Management.</p>";
    echo "<p>Your role: " . ($_SESSION['user_role'] ?? 'Not set') . "</p>";
    echo "<p>Permission check: " . (hasPermission('tax_declaration_management') ? 'TRUE' : 'FALSE') . "</p>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Tax Declaration Sidebar</title>
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Tax Declaration Test</h1>
                    </div>
                </div>
            </div>
        </div>
        
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Tax Declaration Module Test</h3>
                            </div>
                            <div class="card-body">
                                <p>If you can see this page, the Tax Declaration module is working!</p>
                                <p>Your role: <strong><?php echo $_SESSION['user_role']; ?></strong></p>
                                <p>Permission status: <strong><?php echo hasPermission('tax_declaration_management') ? 'GRANTED' : 'DENIED'; ?></strong></p>
                                
                                <h4>Available Tax Declaration Pages:</h4>
                                <ul>
                                    <li><a href="tax_declaration_management.php">Tax Declaration Management</a></li>
                                    <li><a href="generate_tax_declaration.php">Generate Tax Declaration</a></li>
                                    <li><a href="print_tax_declaration.php">Print Tax Declaration</a></li>
                                    <li><a href="manage_tax_declarations.php">Manage Tax Declarations</a></li>
                                </ul>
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
</body>
</html>
