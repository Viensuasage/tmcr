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
    <li class="nav-item">
      <a class="nav-link" href="logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
      </a>
    </li>
  </ul>
</nav>

<!-- Sidebar Overlay for Mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="main-sidebar sidebar-dark-primary elevation-4">
  <a href="dashboard.php" class="brand-link">
    <img src="dist/img/AdminLTELogo.png" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
    <span class="brand-text font-weight-light">TMCR & GIS</span>
  </a>

  <div class="sidebar">
         <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column" role="menu">
        <li class="nav-item">
          <a href="dashboard.php" class="nav-link">
            <i class="nav-icon fas fa-tachometer-alt"></i>
            <p>Dashboard</p>
          </a>
        </li>

        <li class="nav-item">
          <a href="property_management.php" class="nav-link <?php echo ($current_page == 'property_management.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-building"></i>
            <p>Property Management</p>
          </a>
        </li>
        
        <li class="nav-item">
          <a href="land_registration.php" class="nav-link <?php echo ($current_page == 'land_registration.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-file-alt"></i>
            <p>Land Registration</p>
          </a>
        </li>
        
        <li class="nav-item">
          <a href="pending_registrations.php" class="nav-link <?php echo ($current_page == 'pending_registrations.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-clock"></i>
            <p>Pending Registrations</p>
          </a>
        </li>

        <li class="nav-item">
          <a href="assessment_management.php" class="nav-link">
            <i class="nav-icon fas fa-calculator"></i>
            <p>Assessment Management</p>
          </a>
        </li>


        <li class="nav-item">
          <a href="reports.php" class="nav-link <?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-chart-bar"></i>
            <p>Reports</p>
          </a>
        </li>

        <?php if (isset($_SESSION['position']) && $_SESSION['position'] === 'superadmin'): ?>
        <li class="nav-item">
          <a href="user_management.php" class="nav-link <?php echo ($current_page == 'user_management.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-user-shield"></i>
            <p>Manage Admins</p>
          </a>
        </li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</aside>