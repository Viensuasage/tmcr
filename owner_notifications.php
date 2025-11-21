<?php
session_start();
require 'db_connect.php';

// Redirect if not logged in as owner
if (!isset($_SESSION['owner_id'])) {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['owner_id'];

// Handle mark as read
if (isset($_POST['mark_read']) && isset($_POST['notification_id'])) {
    $notif_id = (int)$_POST['notification_id'];
    $stmt = $pdo->prepare("UPDATE owner_notifications SET is_read = 1 WHERE id = ? AND owner_id = ?");
    $stmt->execute([$notif_id, $owner_id]);
    header("Location: owner_notifications.php");
    exit;
}

// Handle mark all as read
if (isset($_POST['mark_all_read'])) {
    $stmt = $pdo->prepare("UPDATE owner_notifications SET is_read = 1 WHERE owner_id = ? AND is_read = 0");
    $stmt->execute([$owner_id]);
    header("Location: owner_notifications.php");
    exit;
}

// Get all notifications for this owner with TDN and PIN from related tables
$stmt = $pdo->prepare("
    SELECT 
        n.*,
        CASE 
            WHEN n.reference_type = 'property_revision' THEN 
                (SELECT o.TDN FROM pending_revisions pr 
                 LEFT JOIN owner o ON pr.owner_id = o.owner_id 
                 WHERE pr.id = n.reference_id LIMIT 1)
            ELSE NULL
        END as actual_tdn,
        CASE 
            WHEN n.reference_type = 'property_revision' THEN 
                (SELECT o.PIN FROM pending_revisions pr 
                 LEFT JOIN owner o ON pr.owner_id = o.owner_id 
                 WHERE pr.id = n.reference_id LIMIT 1)
            ELSE NULL
        END as actual_pin
    FROM owner_notifications n
    WHERE n.owner_id = ? 
    ORDER BY n.created_at DESC
");
$stmt->execute([$owner_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Replace N/A with actual TDN/PIN values in messages
foreach ($notifications as &$notif) {
    if (!empty($notif['actual_tdn'])) {
        $notif['message'] = preg_replace('/TDN:\s*N\/A/', 'TDN: ' . $notif['actual_tdn'], $notif['message']);
    }
    if (!empty($notif['actual_pin'])) {
        $notif['message'] = preg_replace('/PIN:\s*N\/A/', 'PIN: ' . $notif['actual_pin'], $notif['message']);
    }
}
unset($notif); // Break reference

// Get unread count
$unread_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM owner_notifications WHERE owner_id = ? AND is_read = 0");
$unread_stmt->execute([$owner_id]);
$unread_count = $unread_stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Notifications - TMCR & GIS</title>
    
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <!-- AdminLTE 3.2.0 -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    
    <!-- Custom Owner Portal Styles -->
    <?php include 'includes/owner_styles.php'; ?>
    
    <style>
        .notification-item {
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .notification-item.unread {
            background: #f8f9fa;
            border-left-color: #6495ED;
        }
        
        .notification-item:hover {
            transform: translateX(5px);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .notification-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .notification-icon.success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }
        
        .notification-icon.danger {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
            color: white;
        }
        
        .notification-icon.warning {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            color: white;
        }
        
        .notification-icon.info {
            background: linear-gradient(135deg, #17a2b8 0%, #007bff 100%);
            color: white;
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
                    <div class="col-sm-6">
                        <h1><i class="fas fa-bell"></i> Notifications</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="owner_dashboard.php">Home</a></li>
                            <li class="breadcrumb-item active">Notifications</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Header Actions -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0">
                                    <?php if ($unread_count > 0): ?>
                                        <span class="badge badge-warning"><?php echo $unread_count; ?> Unread</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">All caught up!</span>
                                    <?php endif; ?>
                                </h5>
                            </div>
                            <?php if ($unread_count > 0): ?>
                            <div>
                                <form method="POST" style="display: inline;">
                                    <button type="submit" name="mark_all_read" class="btn btn-sm" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; border-radius: 6px; padding: 8px 16px; font-weight: 500;">
                                        <i class="fas fa-check-double"></i> Mark All as Read
                                    </button>
                                </form>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                

                <!-- Notifications List -->
                <div class="row">
                    <div class="col-md-12">
                        <?php if (empty($notifications)): ?>
                            <div class="card">
                                <div class="card-body text-center py-5">
                                    <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No notifications yet</h4>
                                    <p class="text-muted">You'll see notifications here when your property registrations are processed.</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($notifications as $notif): ?>
                                <?php
                                // Determine the redirect link for this notification
                                $redirect_link = '#';
                                if ($notif['reference_type'] == 'property_revision') {
                                    $check_stmt = $pdo->prepare("SELECT id FROM pending_revisions WHERE id = ?");
                                    $check_stmt->execute([$notif['reference_id']]);
                                    if ($check_stmt->fetch()) {
                                        $redirect_link = 'owner_revision_status.php?highlight=' . $notif['reference_id'];
                                    } else {
                                        $redirect_link = 'owner_revision_status.php';
                                    }
                                } elseif ($notif['reference_type'] == 'property_registration') {
                                    $check_stmt = $pdo->prepare("SELECT id FROM pending_registrations WHERE id = ?");
                                    $check_stmt->execute([$notif['reference_id']]);
                                    if ($check_stmt->fetch()) {
                                        $redirect_link = 'property_details.php?id=' . $notif['reference_id'];
                                    } else {
                                        $redirect_link = 'owner_properties.php';
                                    }
                                }
                                ?>
                                <div class="card notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?> mb-3" 
                                     style="cursor: pointer;" 
                                     onclick="window.location.href='<?php echo $redirect_link; ?>'">
                                    <div class="card-body">
                                        <div class="d-flex align-items-start">
                                            <div class="notification-icon <?php echo htmlspecialchars($notif['type']); ?> mr-3">
                                                <?php if ($notif['type'] == 'success'): ?>
                                                    <i class="fas fa-check"></i>
                                                <?php elseif ($notif['type'] == 'danger'): ?>
                                                    <i class="fas fa-times"></i>
                                                <?php elseif ($notif['type'] == 'warning'): ?>
                                                    <i class="fas fa-exclamation"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-info"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <h5 class="mb-1">
                                                        <?php echo htmlspecialchars($notif['title']); ?>
                                                        <?php if (!$notif['is_read']): ?>
                                                            <span class="badge badge-sm ml-2" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white;">New</span>
                                                        <?php endif; ?>
                                                    </h5>
                                                    <small class="text-muted">
                                                        <i class="far fa-clock"></i>
                                                        <?php 
                                                        $time = strtotime($notif['created_at']);
                                                        $diff = time() - $time;
                                                        if ($diff < 60) {
                                                            echo 'Just now';
                                                        } elseif ($diff < 3600) {
                                                            echo floor($diff / 60) . ' minutes ago';
                                                        } elseif ($diff < 86400) {
                                                            echo floor($diff / 3600) . ' hours ago';
                                                        } else {
                                                            echo date('M d, Y h:i A', $time);
                                                        }
                                                        ?>
                                                    </small>
                                                </div>
                                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($notif['message'])); ?></p>
                                                <div class="mt-2">
                                                    <?php
                                                    // Determine which page to link to based on notification type
                                                    $view_link = '';
                                                    $link_text = '';
                                                    
                                                    if ($notif['reference_type'] == 'property_registration') {
                                                        // Check if the reference ID exists in pending_registrations
                                                        $check_stmt = $pdo->prepare("SELECT id FROM pending_registrations WHERE id = ?");
                                                        $check_stmt->execute([$notif['reference_id']]);
                                                        
                                                        if ($check_stmt->fetch()) {
                                                            // Link to specific property details if it exists
                                                            $view_link = 'property_details.php?id=' . $notif['reference_id'];
                                                            $link_text = '<i class="fas fa-info-circle"></i> View Property Details';
                                                        } else {
                                                            // Link to general property management page if specific property not found
                                                            $view_link = 'owner_properties.php';
                                                            $link_text = '<i class="fas fa-list"></i> View My Properties';
                                                        }
                                                    } elseif ($notif['reference_type'] == 'property_revision') {
                                                        // Check if the reference ID exists in pending_revisions
                                                        $check_stmt = $pdo->prepare("SELECT id FROM pending_revisions WHERE id = ?");
                                                        $check_stmt->execute([$notif['reference_id']]);
                                                        
                                                        if ($check_stmt->fetch()) {
                                                            // Link to specific revision status if it exists
                                                            $view_link = 'owner_revision_status.php?highlight=' . $notif['reference_id'];
                                                            $link_text = '<i class="fas fa-list-alt"></i> View Revision Details';
                                                        } else {
                                                            // Link to general revision status page if specific revision not found
                                                            $view_link = 'owner_revision_status.php';
                                                            $link_text = '<i class="fas fa-edit"></i> View Revision Status';
                                                        }
                                                    }
                                                    
                                                    if ($view_link):
                                                    ?>
                                                        <a href="<?php echo $view_link; ?>" class="btn btn-sm btn-info mr-2" onclick="event.stopPropagation();">
                                                            <?php echo $link_text; ?>
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (!$notif['is_read']): ?>
                                                        <form method="POST" style="display: inline;" onclick="event.stopPropagation();">
                                                            <input type="hidden" name="notification_id" value="<?php echo $notif['id']; ?>">
                                                            <button type="submit" name="mark_read" class="btn btn-sm" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; border: none; border-radius: 6px; padding: 6px 12px; font-weight: 500;">
                                                                <i class="fas fa-check"></i> Mark as Read
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
            </div>
        </section>
    </div>

    <?php include 'includes/owner_footer.php'; ?>

</div>

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>
</body>
</html>
