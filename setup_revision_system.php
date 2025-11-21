<?php
/**
 * Setup Revision System
 * This script initializes the revision tracking system for TMCR & GIS
 */

require 'db_connect.php';

// Check if user is logged in and has admin privileges
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['superadmin', 'admin'])) {
    die('Access denied. Admin privileges required.');
}

$success_messages = [];
$error_messages = [];

try {
    // Read and execute the SQL setup script
    $sql = file_get_contents('create_revision_system.sql');
    
    if ($sql === false) {
        throw new Exception('Could not read create_revision_system.sql file');
    }
    
    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    
    $success_messages[] = "Revision system tables created successfully!";
    
    // Test the revision system
    require 'includes/revision_functions.php';
    $revisionManager = new RevisionManager($pdo);
    
    // Test tracking a revision
    $testData = [
        'test_field' => 'test_value',
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    $testResult = $revisionManager->trackRevision('test_table', 1, 'CREATE', null, $testData, 'System test');
    
    if ($testResult) {
        $success_messages[] = "Revision tracking test successful!";
        
        // Clean up test data
        $pdo->exec("DELETE FROM revision_history WHERE table_name = 'test_table'");
    } else {
        $error_messages[] = "Revision tracking test failed!";
    }
    
} catch (Exception $e) {
    $error_messages[] = "Error setting up revision system: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup Revision System - TMCR & GIS</title>
    
    <!-- Google Fonts -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700&display=fallback">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    
    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
</head>

<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Setup Revision System</h1>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Revision System Installation</h3>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($success_messages)): ?>
                            <div class="alert alert-success">
                                <h5><i class="fas fa-check-circle"></i> Success!</h5>
                                <ul class="mb-0">
                                    <?php foreach ($success_messages as $message): ?>
                                        <li><?php echo htmlspecialchars($message); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($error_messages)): ?>
                            <div class="alert alert-danger">
                                <h5><i class="fas fa-exclamation-triangle"></i> Errors!</h5>
                                <ul class="mb-0">
                                    <?php foreach ($error_messages as $message): ?>
                                        <li><?php echo htmlspecialchars($message); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <div class="row">
                            <div class="col-md-6">
                                <h5>What was installed:</h5>
                                <ul>
                                    <li><strong>revision_history</strong> - Main table for storing revision data</li>
                                    <li><strong>revision_comments</strong> - Table for revision comments</li>
                                    <li><strong>revision_attachments</strong> - Table for file attachments</li>
                                    <li><strong>revision_settings</strong> - Configuration table</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h5>Features available:</h5>
                                <ul>
                                    <li>Track all changes to records</li>
                                    <li>Compare different versions</li>
                                    <li>Restore to previous versions</li>
                                    <li>Add comments to revisions</li>
                                    <li>View revision statistics</li>
                                </ul>
                            </div>
                        </div>

                        <hr>

                        <div class="text-center">
                            <a href="revision_history.php" class="btn btn-primary">
                                <i class="fas fa-history"></i> View Revision History
                            </a>
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-home"></i> Back to Dashboard
                            </a>
                        </div>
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
</body>
</html>