<?php
// Get current page name for active state detection
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Navbar -->
<nav class="main-header navbar navbar-expand navbar-white navbar-light">
  <!-- Left navbar links -->
  <ul class="navbar-nav">
    <li class="nav-item">
      <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Toggle navigation menu">
        <i class="fas fa-bars" aria-hidden="true"></i>
      </a>
    </li>
  </ul>

  <!-- Right navbar links -->
  <ul class="navbar-nav ml-auto">
    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'superadmin'): ?>
    <li class="nav-item">
      <a class="nav-link" href="#" data-toggle="modal" data-target="#databaseBackupModal" data-section="backup" title="Backup Database (Export)">
        <i class="fas fa-download"></i>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link" href="#" data-toggle="modal" data-target="#databaseBackupModal" data-section="restore" title="Restore Database (Import)">
        <i class="fas fa-upload"></i>
      </a>
    </li>
    <?php endif; ?>
    <li class="nav-item">
      <a class="nav-link" href="admin_profile.php" title="Manage Profile">
        <?php
        // Get user profile photo from session or default
        $profile_photo = $_SESSION['photo'] ?? 'dist/img/default.jpg';
        if (!empty($profile_photo) && file_exists($profile_photo)) {
            echo '<img src="' . htmlspecialchars($profile_photo) . '" alt="Profile" class="profile-img-nav" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; margin-right: 8px;">';
        } else {
            echo '<img src="dist/img/default.jpg" alt="Profile" class="profile-img-nav" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; margin-right: 8px;">';
        }
        echo '<span>' . htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['name'] ?? 'User') . '</span>';
        ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link" href="logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
      </a>
    </li>
  </ul>
</nav>


<aside class="main-sidebar sidebar-dark-primary elevation-4" style="height:100vh; overflow-y:auto; overscroll-behavior:contain;">
  <a href="dashboard.php" class="brand-link">
    <img src="dist/img/AdminLTELogo.png" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
    <span class="brand-text font-weight-light">TMCR & GIS</span>
  </a>

  <div class="sidebar">
         <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column" role="menu">
        <!-- 1. Dashboard -->
        <li class="nav-item">
          <a href="dashboard.php" class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-tachometer-alt"></i>
            <p>Dashboard</p>
          </a>
        </li>

        <!-- 2. Pending Registrations -->
        <li class="nav-item">
          <a href="pending_registrations.php" class="nav-link <?php echo ($current_page == 'pending_registrations.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-clock"></i>
            <p>Pending Registrations</p>
          </a>
        </li>

        <!-- 3. Pending Revisions -->
        <li class="nav-item">
          <a href="pending_revisions.php" class="nav-link <?php echo ($current_page == 'pending_revisions.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-edit"></i>
            <p>Pending Revisions</p>
          </a>
        </li>

        <!-- 4. Owner Management -->
        <li class="nav-item">
          <a href="owner_management.php" class="nav-link <?php echo ($current_page == 'owner_management.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-users"></i>
            <p>Owner Management</p>
          </a>
        </li>

        <!-- 5. Property Management -->
        <li class="nav-item">
          <a href="property_management.php" class="nav-link <?php echo ($current_page == 'property_management.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-building"></i>
            <p>Property Management</p>
          </a>
        </li>

        <!-- 6. Assessment Management -->
        <li class="nav-item" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
          <a href="assessment_management.php" class="nav-link <?php echo ($current_page == 'assessment_management.php') ? 'active' : ''; ?>" style="display: block !important; visibility: visible !important; opacity: 1 !important; color: #c2c7d0 !important;">
            <i class="nav-icon fas fa-calculator" style="color: #c2c7d0 !important;"></i>
            <p style="color: #c2c7d0 !important; margin: 0 !important;">Assessment Management</p>
          </a>
        </li>

        <!-- 7. Tax Declaration Management -->
        <li class="nav-item">
          <a href="tax_declaration_management.php" class="nav-link <?php echo ($current_page == 'tax_declaration_management.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-file-invoice"></i>
            <p>Tax Declaration Management</p>
          </a>
        </li>

        <!-- 8. Assessment Level -->
        <li class="nav-item" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
          <a href="assessment_levels.php" class="nav-link <?php echo ($current_page == 'assessment_levels.php') ? 'active' : ''; ?>" style="display: block !important; visibility: visible !important; opacity: 1 !important; color: #c2c7d0 !important;">
            <i class="nav-icon fas fa-layer-group" style="color: #c2c7d0 !important;"></i>
            <p style="color: #c2c7d0 !important; margin: 0 !important;">Assessment Level</p>
          </a>
        </li>

        <!-- 9. Tax Rate Settings -->
        <li class="nav-item">
          <a href="tax_calculator.php" class="nav-link <?php echo ($current_page == 'tax_calculator.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-percentage"></i>
            <p>Tax Rate Settings</p>
          </a>
        </li>

        <!-- 10. Revision History -->
        <li class="nav-item" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
          <a href="revision_history.php" class="nav-link <?php echo ($current_page == 'revision_history.php') ? 'active' : ''; ?>" style="display: block !important; visibility: visible !important; opacity: 1 !important; color: #c2c7d0 !important;">
            <i class="nav-icon fas fa-history" style="color: #c2c7d0 !important;"></i>
            <p style="color: #c2c7d0 !important; margin: 0 !important;">Revision History</p>
          </a>
        </li>

        <!-- 11. Map View -->
        <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['superadmin', 'computer_operator'])): ?>
        <li class="nav-item">
          <a href="map_view.php" class="nav-link <?php echo ($current_page == 'map_view.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-map-marked-alt"></i>
            <p>Map View</p>
          </a>
        </li>
        <?php endif; ?>

        <!-- 12. Reports -->
        <li class="nav-item" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
          <a href="reports.php" class="nav-link <?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>" style="display: block !important; visibility: visible !important; opacity: 1 !important; color: #c2c7d0 !important;">
            <i class="nav-icon fas fa-chart-bar" style="color: #c2c7d0 !important;"></i>
            <p style="color: #c2c7d0 !important; margin: 0 !important;">Reports</p>
          </a>
        </li>

        <!-- 13. Manage Admins -->
        <li class="nav-item" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
          <a href="admin_management.php" class="nav-link <?php echo ($current_page == 'admin_management.php') ? 'active' : ''; ?>" style="display: block !important; visibility: visible !important; opacity: 1 !important; color: #c2c7d0 !important;">
            <i class="nav-icon fas fa-user-shield" style="color: #c2c7d0 !important;"></i>
            <p style="color: #c2c7d0 !important; margin: 0 !important;">Manage Admins</p>
          </a>
        </li>


        <!-- 14. Manage Profile -->
        <li class="nav-item" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
          <a href="admin_profile.php" class="nav-link <?php echo ($current_page == 'admin_profile.php') ? 'active' : ''; ?>" style="display: block !important; visibility: visible !important; opacity: 1 !important; color: #c2c7d0 !important;">
            <i class="nav-icon fas fa-user-cog" style="color: #c2c7d0 !important;"></i>
            <p style="color: #c2c7d0 !important; margin: 0 !important;">Manage Profile</p>
          </a>
        </li>

        <!-- TDN Management (keeping original conditional logic) -->
        <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['superadmin', 'admin'])): ?>
        <li class="nav-item">
          <a href="tdn_management.php" class="nav-link <?php echo ($current_page == 'tdn_management.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-hashtag"></i>
            <p>TDN Management</p>
          </a>
        </li>
        <?php endif; ?>
        
      </ul>
    </nav>
  </div>
</aside>

<!-- Let AdminLTE 3 handle all sidebar behavior natively -->
<script>
  // Ensure correct active state based on current URL
  (function() {
    try {
      var path = (window.location.pathname || '').split('/').pop();
      if (!path) return;
      var links = document.querySelectorAll('.nav-sidebar .nav-link');
      var matched = false;
      links.forEach(function(link) {
        var href = link.getAttribute('href') || '';
        if (!matched && href.indexOf(path) !== -1) {
          document.querySelectorAll('.nav-sidebar .nav-link.active').forEach(function(a){ a.classList.remove('active'); });
          link.classList.add('active');
          matched = true;
        }
      });
    } catch(e) { /* no-op */ }
  })();
  
  
</script>

<script>
  // Ensure the sidebar list always fits the viewport and scrolls when needed
  (function() {
    function setSidebarScrollableHeight() {
      try {
        var list = document.querySelector('.sidebar .nav-sidebar');
        if (!list) return;
        var brand = document.querySelector('.brand-link');
        var header = document.querySelector('.main-header');
        var reserved = 0;
        if (header) reserved += header.offsetHeight || 0;
        if (brand) reserved += brand.offsetHeight || 0;
        var available = Math.max(200, (window.innerHeight || 0) - reserved - 16);
        list.style.maxHeight = available + 'px';
        list.style.overflowY = 'auto';
      } catch (e) { /* no-op */ }
    }

    setSidebarScrollableHeight();
    window.addEventListener('resize', setSidebarScrollableHeight);
    document.addEventListener('DOMContentLoaded', setSidebarScrollableHeight);
  })();
</script>


<style>
  /* Compact sidebar spacing so all 15 items fit without scrolling */
  .main-sidebar .nav-sidebar .nav-link {
    padding-top: 6px !important;
    padding-bottom: 6px !important;
    line-height: 1.2 !important;
    background: transparent !important; /* remove odd grey backgrounds */
    color: #c2c7d0 !important;          /* uniform text color */
  }
  .main-sidebar .nav-sidebar .nav-item { margin-bottom: 2px !important; }
  .main-sidebar .nav-sidebar .nav-link p {
    margin: 0 !important;
    display: inline-block !important;
    vertical-align: middle !important;
    color: inherit !important;          /* inherit link color */
  }
  /* Keep long labels on one line when possible */
  .main-sidebar .nav-sidebar .nav-link p,
  .main-sidebar .nav-sidebar .nav-link { white-space: nowrap; }

  /* Icon color follows text, and spacing is consistent */
  .main-sidebar .nav-sidebar .nav-link .nav-icon,
  .main-sidebar .nav-sidebar .nav-link i { color: inherit !important; margin-right: 10px; }

  /* Hover and active states */
  .main-sidebar .nav-sidebar .nav-link:hover { background: rgba(255,255,255,0.08) !important; color: #ffffff !important; }
  .main-sidebar .nav-sidebar .nav-link:hover i,
  .main-sidebar .nav-sidebar .nav-link:hover p { color: #ffffff !important; }
  .main-sidebar .nav-sidebar .nav-link.active { background: #007bff !important; color: #ffffff !important; }
  .main-sidebar .nav-sidebar .nav-link.active i,
  .main-sidebar .nav-sidebar .nav-link.active p { color: #ffffff !important; }
</style>
