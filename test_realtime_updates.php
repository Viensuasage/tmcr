<?php
/**
 * Test Real-time Updates
 * Demonstrates the real-time update system
 */

session_start();
require 'db_connect.php';
require 'includes/realtime_integration.php';

// Create realtime_updates table if it doesn't exist
createRealtimeUpdatesTable($pdo);

// Handle test update creation
if (isset($_POST['create_test_update'])) {
    $testData = [
        'revision_id' => rand(1000, 9999),
        'owner_id' => rand(1, 100),
        'property_owner_id' => rand(1, 50),
        'tdn' => '2019-001-' . rand(10000, 99999),
        'pin' => '144-01-' . sprintf('%04d', rand(1, 24)) . '-' . rand(10, 99) . '-' . rand(100, 999),
        'changes' => [
            'classification' => 'Residential',
            'property_kind' => 'House',
            'unit_value' => rand(500000, 2000000),
            'owner_name' => 'Test Owner',
            'owner_address' => 'Test Address',
            'owner_contact' => '09123456789'
        ]
    ];
    
    triggerRevisionApprovedUpdate($testData);
    $success_message = "Test update created successfully!";
}

// Get recent updates
$recent_updates = getRecentRealtimeUpdates(10);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Test Real-time Updates - TMCR & GIS</title>
    
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <!-- AdminLTE 3.2.0 -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    
    <style>
        .test-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .test-section {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .status-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 8px;
        }
        
        .status-connected {
            background-color: #28a745;
        }
        
        .status-disconnected {
            background-color: #dc3545;
        }
        
        .update-item {
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 15px;
            margin-bottom: 10px;
            background: #f8f9fa;
        }
        
        .update-item.recent {
            background: #d4edda;
            border-color: #c3e6cb;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1><i class="fas fa-bolt"></i> Real-time Updates Test</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                            <li class="breadcrumb-item active">Test Real-time Updates</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="test-container">
                    
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                            <h5><i class="icon fas fa-check"></i> Success!</h5>
                            <?php echo htmlspecialchars($success_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Connection Status -->
                    <div class="test-section">
                        <h3><i class="fas fa-wifi"></i> Connection Status</h3>
                        <div class="row">
                            <div class="col-md-6">
                                <h5>Polling Updates</h5>
                                <p>
                                    <span class="status-indicator status-connected"></span>
                                    <span id="polling-status">Connected</span>
                                </p>
                                <p><strong>Update Interval:</strong> <span id="update-interval">10 seconds</span></p>
                            </div>
                            <div class="col-md-6">
                                <h5>WebSocket Connection</h5>
                                <p>
                                    <span class="status-indicator status-disconnected" id="websocket-indicator"></span>
                                    <span id="websocket-status">Disconnected</span>
                                </p>
                                <p><strong>Server:</strong> ws://localhost:8080</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Test Controls -->
                    <div class="test-section">
                        <h3><i class="fas fa-cogs"></i> Test Controls</h3>
                        <div class="row">
                            <div class="col-md-6">
                                <form method="POST">
                                    <button type="submit" name="create_test_update" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Create Test Update
                                    </button>
                                </form>
                                <p class="text-muted mt-2">Creates a test revision approval update</p>
                            </div>
                            <div class="col-md-6">
                                <button class="btn btn-success" onclick="testRealtimeUpdate()">
                                    <i class="fas fa-bolt"></i> Test Real-time Update
                                </button>
                                <p class="text-muted mt-2">Simulates a real-time update</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Updates -->
                    <div class="test-section">
                        <h3><i class="fas fa-history"></i> Recent Updates</h3>
                        <div id="updates-container">
                            <?php if (empty($recent_updates)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> No recent updates found.
                                </div>
                            <?php else: ?>
                                <?php foreach ($recent_updates as $update): ?>
                                    <div class="update-item <?php echo (strtotime($update['created_at']) > time() - 300) ? 'recent' : ''; ?>">
                                        <div class="row">
                                            <div class="col-md-2">
                                                <strong><?php echo htmlspecialchars($update['type']); ?></strong>
                                            </div>
                                            <div class="col-md-6">
                                                <?php 
                                                $data = json_decode($update['data'], true);
                                                if ($data): 
                                                ?>
                                                    <p class="mb-1">
                                                        <strong>Owner ID:</strong> <?php echo htmlspecialchars($data['owner_id'] ?? 'N/A'); ?>
                                                    </p>
                                                    <p class="mb-1">
                                                        <strong>TDN:</strong> <?php echo htmlspecialchars($data['tdn'] ?? 'N/A'); ?>
                                                    </p>
                                                    <p class="mb-1">
                                                        <strong>PIN:</strong> <?php echo htmlspecialchars($data['pin'] ?? 'N/A'); ?>
                                                    </p>
                                                <?php else: ?>
                                                    <p class="mb-1"><?php echo htmlspecialchars($update['data']); ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-4 text-right">
                                                <small class="text-muted">
                                                    <?php echo date('M d, Y H:i:s', strtotime($update['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Live Updates -->
                    <div class="test-section">
                        <h3><i class="fas fa-broadcast-tower"></i> Live Updates</h3>
                        <div id="live-updates" style="max-height: 300px; overflow-y: auto; border: 1px solid #e9ecef; padding: 15px; background: #f8f9fa;">
                            <p class="text-muted">Waiting for updates...</p>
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

<!-- Real-time Updates -->
<script src="js/realtime_updates.js"></script>
<script src="js/websocket_client.js"></script>

<script>
// Test real-time update function
function testRealtimeUpdate() {
    if (window.realtimeUpdates) {
        window.realtimeUpdates.showNotification(
            'Test Update',
            'This is a test real-time update notification.',
            'info'
        );
        
        // Add to live updates
        addLiveUpdate('Test update triggered at ' + new Date().toLocaleTimeString());
    } else {
        alert('Real-time updates not initialized');
    }
}

// Add live update to the display
function addLiveUpdate(message) {
    const container = document.getElementById('live-updates');
    const updateDiv = document.createElement('div');
    updateDiv.className = 'update-item recent';
    updateDiv.innerHTML = `
        <div class="row">
            <div class="col-md-8">
                <strong>Live Update:</strong> ${message}
            </div>
            <div class="col-md-4 text-right">
                <small class="text-muted">${new Date().toLocaleTimeString()}</small>
            </div>
        </div>
    `;
    
    container.insertBefore(updateDiv, container.firstChild);
    
    // Keep only last 10 updates
    while (container.children.length > 10) {
        container.removeChild(container.lastChild);
    }
}

// Initialize real-time updates for testing
document.addEventListener('DOMContentLoaded', function() {
    // Set up test owner ID
    window.ownerId = 1;
    
    // Add callback for updates
    if (window.realtimeUpdates) {
        window.realtimeUpdates.onUpdate((type, data) => {
            console.log('Test page received update:', type, data);
            addLiveUpdate(`Received ${type} update: ${JSON.stringify(data)}`);
        });
    }
    
    // Update connection status
    setInterval(function() {
        const pollingStatus = document.getElementById('polling-status');
        const websocketStatus = document.getElementById('websocket-status');
        const websocketIndicator = document.getElementById('websocket-indicator');
        
        if (window.realtimeUpdates && window.realtimeUpdates.isUpdating !== undefined) {
            pollingStatus.textContent = window.realtimeUpdates.isUpdating ? 'Updating...' : 'Connected';
        }
        
        if (window.websocketClient) {
            websocketStatus.textContent = window.websocketClient.isConnected ? 'Connected' : 'Disconnected';
            websocketIndicator.className = window.websocketClient.isConnected ? 
                'status-indicator status-connected' : 'status-indicator status-disconnected';
        }
    }, 1000);
});
</script>

</body>
</html>
