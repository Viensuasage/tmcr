<?php
require 'includes/simple_session.php';
require 'db_connect.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit;
}

// Check if database connection is available
if (!$pdo) {
    error_log("Dashboard: Database connection failed - PDO is null");
    $_SESSION['error'] = "Database connection failed. Please check your database settings.";
    header("Location: index.php");
    exit;
}

// Test the database connection
try {
    $pdo->query("SELECT 1");
} catch (PDOException $e) {
    error_log("Dashboard: Database connection test failed - " . $e->getMessage());
    $_SESSION['error'] = "Database connection test failed. Please check your database settings.";
    header("Location: index.php");
    exit;
}

// Get user role from session (superadmin or admin)
$userRole = getUserRole();
$userName = getUsername();

// Logout functionality - redirect to dedicated logout file
if (isset($_GET['logout'])) {
    header("Location: logout.php");
    exit;
}

// Handle approval/rejection actions for pending revisions
if (isset($_POST['action']) && isset($_POST['revision_id'])) {
    $revision_id = (int)$_POST['revision_id'];
    $action = $_POST['action'];
    
    try {
        if ($action === 'approve') {
            // Get the revision details
            $stmt = $pdo->prepare("SELECT * FROM pending_revisions WHERE id = ? AND status = 'pending'");
            $stmt->execute([$revision_id]);
            $revision = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($revision) {
                // Update the property with new values
                if (!empty($revision['new_classification'])) {
                    $update_property = $pdo->prepare("UPDATE property SET Classification = ? WHERE Owner_ID = ?");
                    $update_property->execute([$revision['new_classification'], $revision['owner_id']]);
                }
                
                if (!empty($revision['new_unit_value'])) {
                    $update_assessment = $pdo->prepare("UPDATE assessment SET unit_value = ? WHERE Property_ID = (SELECT Property_ID FROM property WHERE Owner_ID = ? LIMIT 1)");
                    $update_assessment->execute([$revision['new_unit_value'], $revision['owner_id']]);
                }
                
                // Mark revision as approved
                $update_status = $pdo->prepare("UPDATE pending_revisions SET status = 'approved' WHERE id = ?");
                $update_status->execute([$revision_id]);
                
                $success_message = "Revision approved and applied successfully!";
            }
        } elseif ($action === 'reject') {
            $update_status = $pdo->prepare("UPDATE pending_revisions SET status = 'rejected' WHERE id = ?");
            $update_status->execute([$revision_id]);
            $success_message = "Revision rejected successfully!";
        }
    } catch (PDOException $e) {
        $error_message = "Error processing revision: " . $e->getMessage();
    }
}

// Fetch dynamic dashboard statistics
$usersCount = 0;
$propertiesCount = 0;
$gisMappedCount = 0;
$assessmentsCount = 0;
$ownersCount = 0;
$pendingRegistrationsCount = 0;
$totalTaxRevenue = 0;
$recentTransactions = [];
$recentProperties = [];
$recentAssessments = [];
$monthlyStats = [];

try {
    // User count (from admin table)
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM admin");
    $usersCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Property count (from property table)
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM property");
    $propertiesCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // GIS mapped count (properties with geojson data)
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM gis_map WHERE geojson IS NOT NULL AND geojson != ''");
    $gisMappedCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Assessment count
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM assessment");
    $assessmentsCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Owner count
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM owner");
    $ownersCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Total tax revenue (sum of market values)
    $stmt = $pdo->query("SELECT SUM(COALESCE(Market_Value, 0)) AS total FROM assessment");
    $totalTaxRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // Pending registrations count
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM pending_registrations WHERE status = 'pending'");
    $pendingRegistrationsCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Recent transactions (from pending_registrations)
    $stmt = $pdo->query("SELECT id, fname, mname, lname, email, address, contact, pin, tdn, kind_of_property, classification, area, barangay, status, submitted_at, manage_property_action, revision_reason, new_classification FROM pending_registrations ORDER BY submitted_at DESC LIMIT 5");
    $recentTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Unit Value Forecasting Data
    $stmt = $pdo->query("SELECT AVG(unit_value) as avg_unit_value FROM assessment WHERE unit_value > 0");
    $avgUnitValue = $stmt->fetch(PDO::FETCH_ASSOC)['avg_unit_value'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT CONCAT(kind, '-', class)) as count FROM assessment WHERE unit_value > 0");
    $propertyTypesCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT p.Barangay) as count FROM assessment a JOIN property p ON a.Property_ID = p.Property_ID WHERE a.unit_value > 0 AND p.Barangay IS NOT NULL");
    $barangaysCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

    // Recent properties from pending registrations
    $stmt = $pdo->query("
        SELECT 
            id,
            fname as owner_firstname,
            mname as owner_middlename,
            lname as owner_lastname,
            address as owner_address,
            contact as owner_phone,
            email as owner_email,
            pin,
            tdn,
            kind_of_property as Kind_of_Property,
            classification as Classification,
            area as Area,
            barangay,
            status,
            submitted_at,
            manage_property_action,
            revision_reason,
            new_classification
        FROM pending_registrations 
        ORDER BY submitted_at DESC 
        LIMIT 5
    ");
    $recentProperties = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Recent assessments
    $stmt = $pdo->query("SELECT * FROM assessment ORDER BY id DESC LIMIT 5");
    $recentAssessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Dashboard Error: " . $e->getMessage());
}
?>

<?php include 'includes/header.php'; ?>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
    <!-- Content Header -->
    <section class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Dashboard</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active">Dashboard</li>
                </ol>
            </div>
        </div>
    </section>

    <!-- Main content -->
    <section class="content dashboard-content">
        <div class="container-fluid">
            <!-- Welcome Message -->
            <?php if (isset($_SESSION['welcome_message'])): ?>
                <?php
                $welcomeMessage = $_SESSION['welcome_message'];
                $welcomeRole = $_SESSION['welcome_role'] ?? 'user';
                $roleClass = ($welcomeRole === 'superadmin') ? 'success' : 'info';
                $roleIcon = ($welcomeRole === 'superadmin') ? 'fa-crown' : 'fa-user-shield';
                $roleTitle = ($welcomeRole === 'superadmin') ? 'Super Administrator' : 'Administrator';
                ?>
                <div class="alert alert-<?php echo $roleClass; ?> alert-dismissible welcome-message" id="welcome-message" style="margin-bottom: 20px; transform: translateY(-50px); opacity: 0; transition: all 0.8s cubic-bezier(0.68, -0.55, 0.265, 1.55); background: linear-gradient(90deg, #4facfe 0%, #00f2fe 100%); border: none; color: white; position: relative; overflow: hidden; border-radius: 8px;">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true" style="animation: pulse 2s infinite; color: white; opacity: 0.8;">&times;</button>
                    <div style="display: flex; align-items: center; margin-bottom: 10px;">
                        <i class="icon fa <?php echo $roleIcon; ?>" style="font-size: 24px; margin-right: 15px; animation: bounce 1s ease-in-out 0.5s both; color: white;"></i>
                        <h4 style="margin: 0; animation: slideInRight 0.8s ease-out 0.3s both; color: white; text-shadow: 1px 1px 3px rgba(0,0,0,0.3);"><?php echo $roleTitle; ?> Access</h4>
                    </div>
                    <p style="margin: 0; font-size: 16px; animation: fadeInUp 0.8s ease-out 0.6s both;">
                        <strong style="color: white; text-shadow: 1px 1px 3px rgba(0,0,0,0.3);"><?php echo htmlspecialchars($welcomeMessage); ?></strong>
                        <br>
                        <small style="animation: fadeInUp 0.8s ease-out 0.9s both; display: block; margin-top: 8px; color: rgba(255,255,255,0.9);">You are logged in as <?php echo $roleTitle; ?>. 
                        <?php if ($welcomeRole === 'superadmin'): ?>
                            You have full access to all system features.
                        <?php else: ?>
                            You have administrative access with read-only permissions for assessment levels and tax settings.
                        <?php endif; ?>
                        </small>
                    </p>
                    <div style="margin-top: 10px; height: 3px; background: linear-gradient(90deg, rgba(255,255,255,0.3), rgba(255,255,255,0.8), rgba(255,255,255,0.3)); border-radius: 2px; animation: progressBar 5s linear forwards;"></div>
                </div>
                
                <style>
                    @keyframes bounce {
                        0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
                        40% { transform: translateY(-10px); }
                        60% { transform: translateY(-5px); }
                    }
                    
                    @keyframes slideInRight {
                        0% { transform: translateX(100px); opacity: 0; }
                        100% { transform: translateX(0); opacity: 1; }
                    }
                    
                    @keyframes fadeInUp {
                        0% { transform: translateY(30px); opacity: 0; }
                        100% { transform: translateY(0); opacity: 1; }
                    }
                    
                    @keyframes pulse {
                        0% { transform: scale(1); }
                        50% { transform: scale(1.1); }
                        100% { transform: scale(1); }
                    }
                    
                    @keyframes progressBar {
                        0% { width: 0%; }
                        100% { width: 100%; }
                    }
                    
                    .welcome-message {
                        box-shadow: 0 8px 25px rgba(0,0,0,0.25);
                        border: none;
                        border-left: 4px solid rgba(255,255,255,0.6);
                        position: relative;
                        overflow: hidden;
                        background: linear-gradient(90deg, #4facfe 0%, #00f2fe 100%) !important;
                        border-radius: 8px;
                    }
                    
                    .welcome-message::before {
                        content: '';
                        position: absolute;
                        top: 0;
                        left: -100%;
                        width: 100%;
                        height: 100%;
                        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
                        animation: shimmer 2s infinite;
                    }
                    
                    @keyframes shimmer {
                        0% { left: -100%; }
                        100% { left: 100%; }
                    }
                </style>
                
                <script>
                    // Trigger entrance animation
                    document.addEventListener('DOMContentLoaded', function() {
                        var welcomeMsg = document.getElementById('welcome-message');
                        if (welcomeMsg) {
                            // Start entrance animation
                            setTimeout(function() {
                                welcomeMsg.style.transform = 'translateY(0)';
                                welcomeMsg.style.opacity = '1';
                            }, 100);
                            
                            // Auto-hide after 5 seconds with exit animation
                            setTimeout(function() {
                                welcomeMsg.style.transform = 'translateY(-50px) scale(0.95)';
                                welcomeMsg.style.opacity = '0';
                                setTimeout(function() {
                                    welcomeMsg.remove();
                                }, 800);
                            }, 5000);
                        }
                    });
                </script>
                <?php
                // Clear the welcome message from session
                unset($_SESSION['welcome_message']);
                unset($_SESSION['welcome_role']);
                ?>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <h5><i class="icon fas fa-ban"></i> Error!</h5>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <h5><i class="icon fas fa-check"></i> Success!</h5>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <!-- Info boxes -->
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo $propertiesCount; ?></h3>
                            <p>Properties</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <a href="property_management.php" class="small-box-footer">
                            More info <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?php echo $assessmentsCount; ?></h3>
                            <p>Assessments</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-balance-scale"></i>
                        </div>
                        <a href="assessment_management.php" class="small-box-footer">
                            More info <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?php echo $ownersCount; ?></h3>
                            <p>Property Owners</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <a href="owner_management.php" class="small-box-footer">
                            More info <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?php echo $pendingRegistrationsCount; ?></h3>
                            <p>Pending Registrations</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <a href="pending_registrations.php" class="small-box-footer">
                            More info <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
            </div>



            <!-- Main row -->
            <div class="row">
                <!-- Full width column -->
                <div class="col-12">
                    <!-- Map View -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-map mr-1"></i>
                                Property Map View
                            </h3>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <iframe src="map_view.php" style="width: 100%; height: 500px; border: none;"></iframe>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Properties Section (Hidden by default, can be toggled) -->
            <div class="row" id="recent-properties-section" style="display: none;">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-building mr-1"></i>
                                Recent Properties
                            </h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recentProperties)): ?>
                                <?php foreach ($recentProperties as $index => $property): ?>
                                    <div class="recent-item" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 5px; background: #f9f9f9;">
                                        <!-- Property Header -->
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                            <div>
                                                <h4 style="color: #007bff; margin: 0 0 5px 0;">Property Record</h4>
                                                <p style="margin: 0; font-size: 14px; color: #666;">
                                                    <strong>Property Kind:</strong> <?php echo htmlspecialchars($property['Kind_of_Property'] ?? 'N/A'); ?>
                                                    <?php if (isset($property['status'])): ?>
                                                        | <strong>Status:</strong> 
                                                        <?php if ($property['status'] === 'pending'): ?>
                                                            <span class="badge badge-warning">Pending</span>
                                                        <?php elseif ($property['status'] === 'approved'): ?>
                                                            <span class="badge badge-success">Approved</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-danger">Declined</span>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </p>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="togglePropertyDetails(<?php echo $index; ?>)">
                                                <i class="fas fa-eye"></i> View Details
                                            </button>
                                        </div>

                                        <!-- Owner Information Section (Always Visible) -->
                                        <div style="background: #e8f4fd; padding: 15px; border-radius: 5px; margin-bottom: 15px; overflow: hidden;">
                                            <h5 style="color: #0056b3; margin: 0 0 10px 0; font-size: 14px;">
                                                <i class="fas fa-user"></i> Owner Information
                                            </h5>
                                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 13px;">
                                                <div style="word-wrap: break-word; overflow-wrap: break-word;"><strong>Name:</strong> <?php echo htmlspecialchars(trim(($property['owner_firstname'] ?? '') . ' ' . ($property['owner_middlename'] ?? '') . ' ' . ($property['owner_lastname'] ?? ''))); ?></div>
                                                <div style="word-wrap: break-word; overflow-wrap: break-word;"><strong>Email:</strong> 
                                                    <?php if (!empty($property['owner_email'])): ?>
                                                        <a href="mailto:<?php echo htmlspecialchars($property['owner_email']); ?>" class="text-primary">
                                                            <?php echo htmlspecialchars($property['owner_email']); ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">No email</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div style="word-wrap: break-word; overflow-wrap: break-word; grid-column: 1 / -1;"><strong>Address:</strong> <?php echo htmlspecialchars($property['owner_address'] ?? 'N/A'); ?></div>
                                            </div>
                                        </div>

                                        <!-- Detailed Information Section (Hidden by Default) -->
                                        <div id="property-details-<?php echo $index; ?>" style="display: none;">
                                            <!-- Property Details Section -->
                                            <div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin-bottom: 15px;">
                                                <h5 style="color: #856404; margin: 0 0 10px 0; font-size: 14px;">
                                                    <i class="fas fa-building"></i> Property Details
                                                </h5>
                                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 12px;">
                                                    <div><strong>PIN:</strong> <?php echo htmlspecialchars($property['pin'] ?? 'N/A'); ?></div>
                                                    <div><strong>TDN:</strong> 
                                                        <?php if (!empty($property['tdn'])): ?>
                                                            <span class="badge badge-success" style="font-size: 10px;"><?php echo htmlspecialchars($property['tdn']); ?></span>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not generated</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div><strong>Property Type:</strong> <?php echo htmlspecialchars($property['Kind_of_Property'] ?? 'N/A'); ?></div>
                                                    <div><strong>Classification:</strong> <?php echo htmlspecialchars($property['Classification'] ?? 'N/A'); ?></div>
                                                    <div><strong>Area:</strong> <?php echo number_format($property['Area'] ?? 0, 2); ?> sq.m</div>
                                                    <div><strong>Barangay:</strong> <?php echo htmlspecialchars($property['barangay'] ?? 'N/A'); ?></div>
                                                    <div style="grid-column: 1 / -1;"><strong>Submitted:</strong> <?php echo date('M d, Y H:i', strtotime($property['submitted_at'] ?? 'now')); ?></div>
                                                </div>
                                            </div>

                                            <!-- Location Information Section -->
                                            <div style="background: #d1ecf1; padding: 15px; border-radius: 5px; margin-bottom: 15px;">
                                                <h5 style="color: #0c5460; margin: 0 0 10px 0; font-size: 14px;">
                                                    <i class="fas fa-map-marker-alt"></i> Location Information
                                                </h5>
                                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 12px;">
                                                    <div><strong>Location:</strong> <?php echo htmlspecialchars($property['location'] ?? 'N/A'); ?></div>
                                                    <div><strong>Barangay:</strong> <?php echo htmlspecialchars($property['barangay_name'] ?? $property['Barangay'] ?? 'N/A'); ?></div>
                                                    <div><strong>Barangay Code:</strong> <?php echo htmlspecialchars($property['barangay_code'] ?? 'N/A'); ?></div>
                                                    <div><strong>Coordinates:</strong> <?php echo htmlspecialchars($property['latitude'] ?? 'N/A'); ?>, <?php echo htmlspecialchars($property['longitude'] ?? 'N/A'); ?></div>
                                                </div>
                                            </div>

                                            <!-- Property Action Section (if available) -->
                                            <?php if (!empty($property['manage_property_action'])): ?>
                                                <div style="background: #e3f2fd; padding: 15px; border-radius: 5px; margin-bottom: 15px;">
                                                    <h5 style="color: #1976d2; margin: 0 0 10px 0; font-size: 14px;">
                                                        <i class="fas fa-cogs"></i> Property Action
                                                    </h5>
                                                    <div style="font-size: 12px;">
                                                        <?php 
                                                        $action = $property['manage_property_action'];
                                                        $action_display = ucwords(str_replace('_', ' ', $action));
                                                        
                                                        // Set badge color based on action type
                                                        $badge_class = 'badge-secondary';
                                                        switch($action) {
                                                            case 'new_declaration':
                                                                $badge_class = 'badge-primary';
                                                                break;
                                                            case 'revision':
                                                                $badge_class = 'badge-warning';
                                                                break;
                                                            case 'consolidation':
                                                                $badge_class = 'badge-info';
                                                                break;
                                                            case 'subdivision':
                                                                $badge_class = 'badge-secondary';
                                                                break;
                                                            case 'cancel_declaration':
                                                                $badge_class = 'badge-danger';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $badge_class; ?>" style="font-size: 11px;"><?php echo htmlspecialchars($action_display); ?></span>
                                                        <?php if (!empty($property['revision_reason']) && $action === 'revision'): ?>
                                                            <br><small class="text-muted"><?php echo ucwords(str_replace('_', ' ', $property['revision_reason'])); ?></small>
                                                        <?php endif; ?>
                                                        <?php if (!empty($property['new_classification']) && $action === 'revision' && $property['revision_reason'] === 'classification_change'): ?>
                                                            <br><small class="text-info">New: <?php echo ucfirst($property['new_classification']); ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Dates Section -->
                                            <div style="background: #f8d7da; padding: 15px; border-radius: 5px; margin-bottom: 15px;">
                                                <h5 style="color: #721c24; margin: 0 0 10px 0; font-size: 14px;">
                                                    <i class="fas fa-calendar"></i> Important Dates
                                                </h5>
                                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 12px;">
                                                    <div><strong>Submitted:</strong> <?php echo date('M d, Y H:i', strtotime($property['submitted_at'] ?? 'now')); ?></div>
                                                    <div><strong>Status:</strong> 
                                                        <?php if (isset($property['status'])): ?>
                                                            <?php if ($property['status'] === 'pending'): ?>
                                                                <span class="badge badge-warning">Pending</span>
                                                            <?php elseif ($property['status'] === 'approved'): ?>
                                                                <span class="badge badge-success">Approved</span>
                                                            <?php else: ?>
                                                                <span class="badge badge-danger">Declined</span>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            N/A
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Additional Information (if available) -->
                                            <?php if (!empty($property['Boundaries']) || !empty($property['History']) || !empty($property['Tax_Declaration']) || !empty($property['Coordinates']) || !empty($property['Remarks'])): ?>
                                                <div style="background: #e2e3e5; padding: 15px; border-radius: 5px;">
                                                    <h5 style="color: #383d41; margin: 0 0 10px 0; font-size: 14px;">
                                                        <i class="fas fa-info-circle"></i> Additional Information
                                                    </h5>

                                                    <?php if (!empty($property['Boundaries'])): ?>
                                                        <div style="margin-bottom: 10px;">
                                                            <strong>Boundaries:</strong><br>
                                                            <div style="background: white; padding: 8px; border-radius: 3px; font-size: 11px; max-height: 80px; overflow-y: auto;">
                                                                <?php echo htmlspecialchars($property['Boundaries']); ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>

                                                    <?php if (!empty($property['History'])): ?>
                                                        <div style="margin-bottom: 10px;">
                                                            <strong>History:</strong><br>
                                                            <div style="background: white; padding: 8px; border-radius: 3px; font-size: 11px; max-height: 80px; overflow-y: auto;">
                                                                <?php echo htmlspecialchars($property['History']); ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>

                                                    <?php if (!empty($property['Tax_Declaration'])): ?>
                                                        <div style="margin-bottom: 10px;">
                                                            <strong>Tax Declaration:</strong><br>
                                                            <div style="background: white; padding: 8px; border-radius: 3px; font-size: 11px; max-height: 80px; overflow-y: auto;">
                                                                <?php echo htmlspecialchars($property['Tax_Declaration']); ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>

                                                    <?php if (!empty($property['Remarks'])): ?>
                                                        <div style="margin-bottom: 10px;">
                                                            <strong>Remarks:</strong><br>
                                                            <div style="background: white; padding: 8px; border-radius: 3px; font-size: 11px; max-height: 80px; overflow-y: auto;">
                                                                <?php echo htmlspecialchars($property['Remarks']); ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted">No recent properties found.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
    </section>
</div>

<script>
    function togglePropertyDetails(index) {
        const detailsDiv = document.getElementById('property-details-' + index);
        const button = event.target;

        if (detailsDiv.style.display === 'none' || detailsDiv.style.display === '') {
            detailsDiv.style.display = 'block';
            button.innerHTML = '<i class="fas fa-eye-slash"></i> Hide Details';
            button.classList.remove('btn-outline-primary');
            button.classList.add('btn-outline-secondary');
        } else {
            detailsDiv.style.display = 'none';
            button.innerHTML = '<i class="fas fa-eye"></i> View Details';
            button.classList.remove('btn-outline-secondary');
            button.classList.add('btn-outline-primary');
        }
    }
    
    function showPendingRevisions() {
        // Hide all dashboard content
        document.querySelectorAll('.dashboard-content').forEach(function(element) {
            element.style.display = 'none';
        });
        
        // Show pending revisions content
        document.getElementById('pending-revisions-content').style.display = 'block';
        
        // Update active sidebar item
        document.querySelectorAll('.nav-link').forEach(function(link) {
            link.classList.remove('active');
        });
        event.target.classList.add('active');
    }
    
    function hidePendingRevisions() {
        // Show dashboard content
        document.querySelectorAll('.dashboard-content').forEach(function(element) {
            element.style.display = 'block';
        });
        
        // Hide pending revisions content
        document.getElementById('pending-revisions-content').style.display = 'none';
        
        // Remove active class
        document.querySelectorAll('.nav-link').forEach(function(link) {
            link.classList.remove('active');
        });
    }
</script>

<!-- Pending Revisions Content (Hidden by default) -->
<div id="pending-revisions-content" style="display: none;">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Pending Revisions <span class="badge badge-warning ml-2"><?php 
                        try {
                            $stmt = $pdo->query("SELECT COUNT(*) as count FROM pending_revisions WHERE status = 'pending'");
                            $count = $stmt->fetch(PDO::FETCH_ASSOC);
                            echo $count['count'];
                        } catch (PDOException $e) {
                            echo '0';
                        }
                    ?> Pending</span></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="#" onclick="hidePendingRevisions()">Dashboard</a></li>
                        <li class="breadcrumb-item active">Pending Revisions</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- Data Summary -->
            <div class="alert alert-info">
                <h5><i class="icon fas fa-info"></i> Data Summary</h5>
                <strong>Showing all submitted revision data:</strong> Each revision includes the owner information, current property details, requested changes (classification & unit value), revision reason, and property photos (if uploaded).
            </div>

            <?php
            // Fetch pending revisions
            try {
                $stmt = $pdo->prepare("
                    SELECT pr.*, o.Fname, o.Mname, o.Lname, o.TDN, o.PIN, p.Property_Identification_No, p.Classification as current_classification, 
                           COALESCE(a.unit_value, 0) as current_unit_value
                    FROM pending_revisions pr
                    LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
                    LEFT JOIN property p ON pr.owner_id = p.Owner_ID
                    LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                    WHERE pr.status = 'pending'
                    ORDER BY pr.created_at DESC
                ");
                $stmt->execute();
                $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                $revisions = [];
            }
            ?>

            <?php if (empty($revisions)): ?>
                <div class="card">
                    <div class="card-body text-center">
                        <h5><i class="fas fa-inbox"></i> No Pending Revisions</h5>
                        <p class="text-muted">There are currently no pending revision requests.</p>
                        <a href="property_revision.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Create New Revision
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($revisions as $revision): ?>
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-edit"></i> Revision Request #<?php echo $revision['id']; ?>
                                <small class="text-muted ml-2">Submitted: <?php echo date('M d, Y H:i', strtotime($revision['created_at'])); ?></small>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5><i class="fas fa-user text-primary"></i> Owner Information</h5>
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong>Name:</strong></td>
                                            <td><?php echo htmlspecialchars(trim(($revision['Fname'] ?? '') . ' ' . ($revision['Mname'] ?? '') . ' ' . ($revision['Lname'] ?? ''))); ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>TDN:</strong></td>
                                            <td><?php echo htmlspecialchars($revision['TDN'] ?? 'N/A'); ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>PIN:</strong></td>
                                            <td><?php echo htmlspecialchars($revision['PIN'] ?? 'N/A'); ?></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h5><i class="fas fa-home text-success"></i> Current Property Details</h5>
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong>Property PIN:</strong></td>
                                            <td><?php echo htmlspecialchars($revision['Property_Identification_No'] ?? 'N/A'); ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Current Classification:</strong></td>
                                            <td><?php echo htmlspecialchars($revision['current_classification'] ?? 'N/A'); ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Current Unit Value:</strong></td>
                                            <td>₱<?php echo number_format($revision['current_unit_value'] ?? 0, 2); ?></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h5><i class="fas fa-edit text-warning"></i> Requested Changes</h5>
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong>Revision Reason:</strong></td>
                                            <td><?php echo htmlspecialchars($revision['revision_reason']); ?></td>
                                        </tr>
                                        <?php if (!empty($revision['new_classification'])): ?>
                                        <tr>
                                            <td><strong>New Classification:</strong></td>
                                            <td><span class="badge badge-info"><?php echo htmlspecialchars($revision['new_classification']); ?></span></td>
                                        </tr>
                                        <?php endif; ?>
                                        <?php if (!empty($revision['new_unit_value'])): ?>
                                        <tr>
                                            <td><strong>New Unit Value:</strong></td>
                                            <td><span class="badge badge-success">₱<?php echo number_format($revision['new_unit_value'], 2); ?></span></td>
                                        </tr>
                                        <?php endif; ?>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <?php if (!empty($revision['property_photo'])): ?>
                                        <h5><i class="fas fa-camera text-info"></i> Property Photo</h5>
                                        <div class="text-center">
                                            <img src="<?php echo htmlspecialchars($revision['property_photo']); ?>" 
                                                 alt="Property Photo" class="img-fluid rounded" style="max-height: 200px;">
                                        </div>
                                    <?php else: ?>
                                        <h5><i class="fas fa-camera text-muted"></i> Property Photo</h5>
                                        <p class="text-muted">No photo uploaded</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="revision_id" value="<?php echo $revision['id']; ?>">
                                <button type="submit" name="action" value="approve" class="btn btn-success btn-sm">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                                <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

</div> <!-- End content-wrapper -->
</div> <!-- End wrapper -->


</body>
<?php include 'includes/footer.php'; ?>