<?php
session_start();
require 'db_connect.php';

// Check if user is logged in as property owner
if (!isset($_SESSION['owner_id'])) {
    header("Location: owner_login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Property Registration - TMCR & GIS</title>
    
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <!-- AdminLTE 3.2.0 -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    
    <!-- Responsive Mobile CSS -->
    <link rel="stylesheet" href="dist/css/responsive.css?v=<?php echo time(); ?>">
    
    <!-- Custom Owner Portal Styles -->
    <?php include 'includes/owner_styles.php'; ?>
    
    <style>
        .selection-header {
            background: #007bff;
            color: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: #007bff;
        }   
        
        .selection-header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }
        
        .selection-header p {
            font-size: 1rem;
            margin: 10px 0 0 0;
            opacity: 0.95;
        }
        
        .property-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }
        
        .property-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            border: 2px solid transparent;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
        }
        
        .property-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            text-decoration: none;
            color: inherit;
        }
        
        .property-card.land:hover {
            border-color: #28a745;
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
        }
        
        .property-card.building:hover {
            border-color: #007bff;
            background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
        }
        
        .property-card.machinery:hover {
            border-color: #dc3545;
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
        }
        
        .property-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }
        
        .land .property-icon {
            color: #28a745;
        }
        
        .building .property-icon {
            color: #007bff;
        }
        
        .machinery .property-icon {
            color: #dc3545;
        }
        
        .property-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .property-description {
            color: #6c757d;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        .property-features {
            list-style: none;
            padding: 0;
            margin: 0;
            text-align: left;
        }
        
        .property-features li {
            padding: 5px 0;
            color: #495057;
        }
        
        .property-features li:before {
            content: "✓";
            color: #28a745;
            font-weight: bold;
            margin-right: 10px;
        }
        
        @media (max-width: 768px) {
            .selection-header h1 {
                font-size: 1.5rem;
            }
            
            .property-options {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .property-card {
                padding: 20px;
            }
        }
    </style>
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
                    <div class="col-sm-12">
                        <div class="selection-header">
                            <h1><i class="fas fa-clipboard-list"></i> Property Registration</h1>
                            <p>Select the type of property you want to register</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="property-options">
                    <!-- Land Property -->
                    <a href="land_registration.php" class="property-card land">
                        <div class="property-icon">
                            <i class="fas fa-mountain"></i>
                        </div>
                        <h3 class="property-title">Land Property</h3>
                        <p class="property-description">
                            Register agricultural, residential, commercial, or industrial land properties for assessment and tax computation.
                        </p>
                        <ul class="property-features">
                            <li>Agricultural Land</li>
                            <li>Residential Lots</li>
                            <li>Commercial Properties</li>
                            <li>Industrial Zones</li>
                        </ul>
                    </a>
                    
                    <!-- Building Property -->
                    <a href="building_registration.php" class="property-card building">
                        <div class="property-icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <h3 class="property-title">Building Property</h3>
                        <p class="property-description">
                            Register residential houses, commercial buildings, industrial structures, and other building improvements.
                        </p>
                        <ul class="property-features">
                            <li>Residential Houses</li>
                            <li>Commercial Buildings</li>
                            <li>Industrial Structures</li>
                            <li>Agricultural Buildings</li>
                        </ul>
                    </a>
                    
                    <!-- Machinery Property -->
                    <a href="machinery_registration.php" class="property-card machinery">
                        <div class="property-icon">
                            <i class="fas fa-cogs"></i>
                        </div>
                        <h3 class="property-title">Machinery Property</h3>
                        <p class="property-description">
                            Register agricultural machinery, industrial equipment, construction tools, and transportation equipment.
                        </p>
                        <ul class="property-features">
                            <li>Agricultural Machinery</li>
                            <li>Industrial Equipment</li>
                            <li>Construction Tools</li>
                        </ul>
                    </a>
                </div>
                
                <div class="text-center mt-4">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Note:</strong> All registrations require admin approval before being processed.
                    </div>
                </div>
            </div>
        </section>
    </div>


</div>

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>

<?php include 'includes/owner_footer.php'; ?>
</body>
</html>
