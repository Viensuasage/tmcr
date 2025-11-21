<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="owner_dashboard.php" class="brand-link" style="background: linear-gradient(135deg,rgb(82, 149, 243) 0%,rgb(72, 150, 245) 100%); border-bottom: 1px solid rgba(255,255,255,0.1); padding: 15px 20px;">
        <div class="brand-image" style="width: 40px; height: 40px; background: linear-gradient(135deg, #FCD34D 0%, #F59E0B 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
            <i class="fas fa-shield-alt" style="color: white; font-size: 18px;"></i>
        </div>
        <span class="brand-text font-weight-bold" style="color: white; letter-spacing: 0.5px; font-size: 16px;">TMCR Owner Portal</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar" style="background: #2C2F33;">
        <!-- Sidebar user panel -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex" style="border-bottom: 1px solid rgba(255,255,255,0.1); padding: 0 15px;">
            <?php
            // Fetch owner profile image for sidebar
            $sidebar_profile_image = 'dist/img/default-avatar.svg';
            $sidebar_owner_name = 'Property Owner';
            
            if (isset($_SESSION['owner_id'])) {
                try {
                    // Use existing $pdo connection if available, otherwise create new
                    if (!isset($pdo)) {
                        require_once __DIR__ . '/../db_connect.php';
                    }
                    
                    $stmt = $pdo->prepare("SELECT profile_image, first_name, last_name FROM property_owners WHERE id = ?");
                    $stmt->execute([$_SESSION['owner_id']]);
                    $sidebar_owner_profile = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($sidebar_owner_profile) {
                        $sidebar_profile_image = !empty($sidebar_owner_profile['profile_image']) ? $sidebar_owner_profile['profile_image'] : 'dist/img/default-avatar.svg';
                        $sidebar_owner_name = trim($sidebar_owner_profile['first_name'] . ' ' . $sidebar_owner_profile['last_name']);
                    }
                } catch (Exception $e) {
                    error_log("Error fetching owner profile in sidebar: " . $e->getMessage());
                    // Fallback to initials if image fetch fails
                    $sidebar_owner_name = isset($_SESSION['owner_name']) ? $_SESSION['owner_name'] : 'Property Owner';
                }
            }
            ?>
            <div class="image">
                <img src="<?php echo htmlspecialchars($sidebar_profile_image); ?>" 
                     class="img-circle elevation-2" 
                     alt="User Image"
                     style="width: 45px; height: 45px; object-fit: cover; border: 2px solid rgba(255, 255, 255, 0.2); border-radius: 50%;"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <!-- Fallback to initials if image fails -->
                <div style="width: 45px; height: 45px; background: linear-gradient(135deg, #8B5CF6 0%, #7C3AED 100%); border-radius: 50%; display: none; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 16px; box-shadow: 0 2px 8px rgba(139, 92, 246, 0.4);">
                    <?php 
                    $names = explode(' ', $sidebar_owner_name);
                    echo strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
                    ?>
                </div>
            </div>
            <div class="info" style="margin-left: 12px; display: flex; align-items: center;">
                <a href="owner_profile.php" class="d-block" style="color: white; font-weight: 500; font-size: 14px; text-decoration: none;">
                    <?php echo htmlspecialchars($sidebar_owner_name); ?>
                </a>
            </div>
        </div>

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false" style="padding: 0 10px;">
                <!-- Dashboard -->
                <li class="nav-item">
                    <a href="owner_dashboard.php" class="nav-link dashboard-link" data-page="dashboard" style="color: white; padding: 12px 15px; margin-bottom: 3px; border-radius: 8px; transition: all 0.3s ease;">
                        <i class="nav-icon fas fa-tachometer-alt" style="font-size: 16px; margin-right: 12px;"></i>
                        <p style="font-weight: 500; margin: 0; display: inline;">Dashboard</p>
                    </a>
                </li>

                <!-- Property Registration -->
                <li class="nav-item">
                    <a href="property_selection.php" class="nav-link registration-link" data-page="registration" style="color: white; padding: 12px 15px; margin-bottom: 3px; border-radius: 8px; transition: all 0.3s ease;">
                        <i class="nav-icon fas fa-plus-circle" style="font-size: 16px; margin-right: 12px;"></i>
                        <p style="font-weight: 500; margin: 0; display: inline;">Property Registration</p>
                    </a>
                </li>

                <!-- My Properties -->
                <li class="nav-item">
                    <a href="owner_properties.php" class="nav-link properties-link" data-page="properties" style="color: white; padding: 12px 15px; margin-bottom: 3px; border-radius: 8px; transition: all 0.3s ease;">
                        <i class="nav-icon fas fa-home" style="font-size: 16px; margin-right: 12px;"></i>
                        <p style="font-weight: 500; margin: 0; display: inline;">My Properties</p>
                    </a>
                </li>

                <!-- Unit Value Forecasting -->
                <li class="nav-item">
                    <a href="owner_unit_value_forecasting.php" class="nav-link forecasting-link" data-page="forecasting" style="color: white; padding: 12px 15px; margin-bottom: 3px; border-radius: 8px; transition: all 0.3s ease;">
                        <i class="nav-icon fas fa-chart-line" style="font-size: 16px; margin-right: 12px;"></i>
                        <p style="font-weight: 500; margin: 0; display: inline;">Unit Value Forecasting</p>
                    </a>
                </li>

                <!-- Submit Revision -->
                <li class="nav-item">
                    <a href="property_revision.php" class="nav-link revision-link" data-page="revision" style="color: white; padding: 12px 15px; margin-bottom: 3px; border-radius: 8px; transition: all 0.3s ease;">
                        <i class="nav-icon fas fa-edit" style="font-size: 16px; margin-right: 12px;"></i>
                        <p style="font-weight: 500; margin: 0; display: inline;">Submit Revision</p>
                    </a>
                </li>

                <!-- Property Status -->
                <li class="nav-item">
                    <a href="owner_revision_status.php" class="nav-link status-link" data-page="status" style="color: white; padding: 12px 15px; margin-bottom: 3px; border-radius: 8px; transition: all 0.3s ease;">
                        <i class="nav-icon fas fa-list-alt" style="font-size: 16px; margin-right: 12px;"></i>
                        <p style="font-weight: 500; margin: 0; display: inline;">
                            Property Status
                            <?php
                            // Show red notification circles for new items (last 24 hours)
                            if (isset($pdo)) {
                                try {
                                    $new_items_threshold = date('Y-m-d H:i:s', strtotime('-24 hours'));
                                    
                                    // Check for new revisions (last 24 hours)
                                    $new_revision_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM pending_revisions WHERE property_owner_id = ? AND created_at > ?");
                                    $new_revision_stmt->execute([$_SESSION['owner_id'], $new_items_threshold]);
                                    $new_revisions = $new_revision_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                    
                                    // Check for new registrations (last 24 hours)
                                    $new_registration_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM pending_registrations WHERE submitted_by_owner_id = ? AND submitted_at > ?");
                                    $new_registration_stmt->execute([$_SESSION['owner_id'], $new_items_threshold]);
                                    $new_registrations = $new_registration_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                    
                                    // Show red notification circles if there are new items
                                    if ($new_revisions > 0 || $new_registrations > 0) {
                                        echo '<span class="notification-circle" style="position: absolute; top: 8px; right: 8px; width: 12px; height: 12px; background: #dc3545; border-radius: 50%; border: 2px solid #2C2F33; animation: pulse-red 2s infinite;"></span>';
                                    }
                                } catch (PDOException $e) {}
                            }
                            ?>
                        </p>
                    </a>
                </li>

                <!-- Notifications -->
                <li class="nav-item">
                    <a href="owner_notifications.php" class="nav-link notifications-link" data-page="notifications" style="color: white; padding: 12px 15px; margin-bottom: 3px; border-radius: 8px; transition: all 0.3s ease;">
                        <i class="nav-icon fas fa-bell" style="font-size: 16px; margin-right: 12px;"></i>
                        <p style="font-weight: 500; margin: 0; display: inline;">
                            Notifications
                            <?php
                            if (isset($pdo)) {
                                try {
                                    $notif_count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM owner_notifications WHERE owner_id = ? AND is_read = 0");
                                    $notif_count_stmt->execute([$_SESSION['owner_id']]);
                                    $notif_count = $notif_count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                    if ($notif_count > 0) {
                                        echo '<span class="right badge badge-danger" style="font-weight: 600;">' . $notif_count . '</span>';
                                    }
                                } catch (PDOException $e) {}
                            }
                            ?>
                        </p>
                    </a>
                </li>

                <!-- Profile -->
                <li class="nav-item">
                    <a href="owner_profile.php" class="nav-link profile-link" data-page="profile" style="color: white; padding: 12px 15px; margin-bottom: 3px; border-radius: 8px; transition: all 0.3s ease;">
                        <i class="nav-icon fas fa-user" style="font-size: 16px; margin-right: 12px;"></i>
                        <p style="font-weight: 500; margin: 0; display: inline;">My Profile</p>
                    </a>
                </li>

                <li class="nav-header" style="color: rgba(255,255,255,0.5); font-weight: 600; letter-spacing: 1px; margin-top: 20px; margin-bottom: 10px; padding: 0 15px; font-size: 12px; text-transform: uppercase;">SYSTEM</li>

                <!-- Logout -->
                <li class="nav-item">
                    <a href="owner_logout.php" class="nav-link" style="color: white; padding: 12px 15px; margin-bottom: 3px; border-radius: 8px; transition: all 0.3s ease;">
                        <i class="nav-icon fas fa-sign-out-alt" style="font-size: 16px; margin-right: 12px;"></i>
                        <p style="font-weight: 500; margin: 0; display: inline;">Logout</p>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</aside>

<style>
/* Sidebar Base Styles */
.sidebar .nav-link {
    margin-bottom: 3px;
    border-radius: 8px;
    transition: all 0.3s ease;
    background: transparent;
    position: relative;
}

/* Red notification circle animation */
@keyframes pulse-red {
    0% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
        transform: scale(1);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
        transform: scale(1.1);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
        transform: scale(1);
    }
}

/* Notification circle styling */
.notification-circle {
    z-index: 10;
    box-shadow: 0 2px 4px rgba(220, 53, 69, 0.3);
}

.sidebar .nav-icon {
    font-size: 16px;
}

/* Default hover effect */
.sidebar .nav-link:hover {
    background: rgba(139, 92, 246, 0.1) !important;
    transform: translateX(2px);
    transition: all 0.3s ease;
}

/* Active state styles - matches the gradient design from the image */
.sidebar .nav-link.active {
    background: #007bff(84, 150, 249) ;
    box-shadow: 0 2px 8px rgba(139, 92, 246, 0.3) !important;
    animation: slideIn 0.3s ease-out;
    position: relative;
}

.sidebar .nav-link.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 3px;
    background: white;
    border-radius: 0 2px 2px 0;
}

/* Active state animation */
@keyframes slideIn {
    from {
        transform: translateX(-5px);
        opacity: 0.8;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

/* Ensure active state overrides hover */
.sidebar .nav-link.active:hover {
    background:  #007bff;
    box-shadow: 0 2px 8px rgba(139, 92, 246, 0.3) !important;
    transform: translateX(0);
}

/* Brand link styling */
.brand-link {
    display: flex;
    align-items: center;
    padding: 15px 20px;
    text-decoration: none;
    transition: all 0.3s ease;
}

.brand-link:hover {
    text-decoration: none;
    transform: translateY(-1px);
}

/* User panel styling */
.user-panel {
    display: flex;
    align-items: center;
    padding: 15px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.user-panel .image {
    flex-shrink: 0;
}

.user-panel .info {
    flex: 1;
    margin-left: 12px;
}

/* Nav header styling */
.nav-header {
    color: rgba(255,255,255,0.5);
    font-weight: 600;
    letter-spacing: 1px;
    margin-top: 20px;
    margin-bottom: 10px;
    padding: 0 15px;
    font-size: 12px;
    text-transform: uppercase;
}

/* Badge styling for notifications */
.badge {
    font-size: 0.7rem;
    font-weight: 600;
    padding: 2px 6px;
    border-radius: 10px;
}

/* Make sidebar unscrollable - fixed height */
.main-sidebar {
    position: fixed !important;
    top: 0;
    left: 0;
    height: 100vh !important;
    overflow: hidden !important;
    z-index: 1000;
}

.sidebar {
    height: 100vh !important;
    overflow: hidden !important;
    display: flex;
    flex-direction: column;
}

.sidebar .nav {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    padding-bottom: 20px;
}

/* Ensure content wrapper accounts for fixed sidebar */
.content-wrapper {
    margin-left: 250px !important;
}

/* When sidebar is collapsed */
.sidebar-collapse .content-wrapper {
    margin-left: 0 !important;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .sidebar .nav-link {
        padding: 10px 12px;
    }
    
    .brand-link {
        padding: 12px 15px;
    }
    
    .user-panel {
        padding: 12px;
    }
    
    .content-wrapper {
        margin-left: 0 !important;
    }
}
</style>

<script>
// Set active sidebar link based on current page
document.addEventListener('DOMContentLoaded', function() {
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.sidebar .nav-link');
    
    // Remove active class from all links
    navLinks.forEach(link => {
        link.classList.remove('active');
    });
    
    // Add active class to current page link
    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href && href.includes(currentPage)) {
            link.classList.add('active');
        }
    });
    
    // Special handling for dashboard
    if (currentPage === 'owner_dashboard.php' || currentPage === '') {
        const dashboardLink = document.querySelector('.dashboard-link');
        if (dashboardLink) {
            dashboardLink.classList.add('active');
        }
    }
});
</script>
