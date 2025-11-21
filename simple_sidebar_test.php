<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Simple Sidebar Test</title>
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <link rel="stylesheet" href="includes/sidebar-styles.css">
    <style>
        body { 
            background: linear-gradient(to bottom, #f0f8ff, #e6f7ff);
            font-family: 'Source Sans Pro', sans-serif;
        }
        .test-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .checklist-item {
            margin: 10px 0;
            padding: 10px;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            background: #f9f9f9;
        }
        .checklist-item.visible {
            background: #e8f5e8;
            border-color: #4caf50;
        }
        .checklist-item.hidden {
            background: #ffe8e8;
            border-color: #f44336;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <h1>Sidebar Format Test</h1>
            </div>
        </div>
        
        <section class="content">
            <div class="container-fluid">
                <div class="test-content">
                    <h3>✅ Sidebar Format Checklist:</h3>
                    <p>This is the exact format that should be shown in the sidebar:</p>
                    
                    <div class="checklist-item visible">
                        <strong>✅ Dashboard</strong>
                    </div>
                    
                    <div class="checklist-item visible">
                        <strong>✅ MANAGEMENT section</strong>
                        <ul style="margin: 5px 0 0 20px;">
                            <li>Owner Management</li>
                            <li>Property Management</li>
                            <li>Assessment Management</li>
                            <li>Classification</li>
                        </ul>
                    </div>
                    
                    <div class="checklist-item visible">
                        <strong>✅ TAX TRANSACTION section</strong>
                        <ul style="margin: 5px 0 0 20px;">
                            <li>Assessment Levels</li>
                            <li>Transactions</li>
                        </ul>
                    </div>
                    
                    <div class="checklist-item visible">
                        <strong>✅ GIS & TMCR section</strong>
                        <ul style="margin: 5px 0 0 20px;">
                            <li>GIS Map</li>
                            <li>Tax Calculator</li>
                        </ul>
                    </div>
                    
                    <div class="checklist-item visible">
                        <strong>✅ ADMINISTRATION section (This should be visible)</strong>
                        <ul style="margin: 5px 0 0 20px;">
                            <li>User Management (Under ADMINISTRATION)</li>
                            <li>Add New User (Under ADMINISTRATION)</li>
                        </ul>
                    </div>
                    
                    <div class="checklist-item visible">
                        <strong>✅ Logout</strong>
                    </div>
                    
                    <hr>
                    
                    <h3>Test Instructions:</h3>
                    <ol>
                        <li>Look at the sidebar on the left</li>
                        <li>Check if you can see ALL sections listed above</li>
                        <li>Scroll down in the sidebar if needed</li>
                        <li>Make sure the ADMINISTRATION section is visible</li>
                    </ol>
                    
                    <h3>Quick Links:</h3>
                    <p><a href="user_management.php" class="btn btn-primary">🔗 Test User Management</a></p>
                    <p><a href="dashboard.php" class="btn btn-secondary">🔗 Back to Dashboard</a></p>
                    
                    <h3>Current User:</h3>
                    <p><strong>Role:</strong> <?php echo $_SESSION['user_role']; ?></p>
                    <p><strong>Name:</strong> <?php echo $_SESSION['full_name']; ?></p>
                    <p><strong>User Management Permission:</strong> 
                        <?php echo hasPermission('user_management') ? '✅ Yes' : '❌ No'; ?>
                    </p>
                </div>
            </div>
        </section>
    </div>
    
    <script src="plugins/jquery/jquery.min.js"></script>
    <script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="dist/js/adminlte.min.js"></script>
</body>
</html>
