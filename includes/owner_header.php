<!-- Navbar -->
<nav class="main-header navbar navbar-expand navbar-dark" style="background: linear-gradient(135deg,rgb(82, 149, 243) 0%,rgb(72, 150, 245) 100%) !important; box-shadow: 0 2px 10px rgba(102, 126, 234, 0.3) !important; border: none !important;">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link text-white" data-widget="pushmenu" href="#" role="button" style="font-size: 18px; padding: 12px 15px; color: white !important;">
                <i class="fas fa-bars"></i>
            </a>
        </li>
        <li class="nav-item d-none d-sm-inline-block">
            <a href="owner_dashboard.php" class="nav-link text-white" style="font-weight: 500; padding: 12px 15px; color: white !important;">
                <i class="fas fa-home"></i> Home
            </a>
        </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
        <!-- Logout Button -->
        <li class="nav-item">
            <a href="owner_logout.php" class="nav-link text-white" style="font-weight: 500; padding: 12px 15px; color: white !important;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
</nav>

<style>
/* Header styling - Force override AdminLTE styles */
.main-header {
    background: linear-gradient(135deg,rgb(82, 149, 243) 0%,rgb(72, 150, 245) 100%) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
    box-shadow: 0 2px 10px rgba(102, 126, 234, 0.3) !important;
    width: 100% !important;
    border: none !important;
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    z-index: 1030 !important;
}

/* Override ALL possible AdminLTE navbar classes */
.navbar, .navbar-expand, .navbar-dark, .navbar-light, .navbar-white {
    background: linear-gradient(135deg,rgb(82, 149, 243) 0%,rgb(72, 150, 245) 100%) !important;
    border: none !important;
}

/* Ensure navbar container matches sidebar */
.navbar-container {
    background: linear-gradient(135deg,rgb(82, 149, 243) 0%,rgb(72, 150, 245) 100%) !important
}

/* Force all navbar elements to be purple */
.navbar-brand, .navbar-nav, .navbar-toggler {;
    background: transparent !important;
}

.main-header.navbar-white {
    background: linear-gradient(135deg,rgb(82, 149, 243) 0%,rgb(72, 150, 245) 100%) !important;
}

.main-header .navbar-nav .nav-link {
    transition: all 0.3s ease !important;
    border-radius: 6px !important;
    margin: 0 2px !important;
    color: white !important;
}

.main-header .navbar-nav .nav-link:hover {
    background: rgba(255, 255, 255, 0.1) !important;
    transform: translateY(-1px) !important;
    color: white !important;
}

.main-header .navbar-nav .nav-link:active {
    transform: translateY(0) !important;
    color: white !important;
}

.main-header .navbar-nav .nav-link:focus {
    color: white !important;
}

/* Ensure proper spacing */
.main-header .navbar-nav {
    align-items: center !important;
}

.main-header .navbar-nav .nav-item {
    display: flex !important;
    align-items: center !important;
}

/* Override any AdminLTE navbar styles */
.navbar-white .navbar-nav .nav-link {
    color: white !important;
}

.navbar-white .navbar-nav .nav-link:hover {
    color: white !important;
}

.navbar-white .navbar-nav .nav-link:focus {
    color: white !important;
}

/* Force the navbar to be dark theme */
.navbar-dark .navbar-nav .nav-link {
    color: white !important;
}

.navbar-dark .navbar-nav .nav-link:hover {
    color: white !important;
}

.navbar-dark .navbar-nav .nav-link:focus {
    color: white !important;
}

/* Additional overrides for complete coverage */
.navbar .navbar-nav .nav-link {
    color: white !important;
}

.navbar .navbar-nav .nav-link:hover {
    color: white !important;
}

.navbar .navbar-nav .nav-link:focus {
    color: white !important;
}

/* Force the entire header area */
header, .main-header, nav.navbar {
    background: linear-gradient(135deg,rgb(82, 149, 243) 0%,rgb(72, 150, 245) 100%) !important;
}
</style>
