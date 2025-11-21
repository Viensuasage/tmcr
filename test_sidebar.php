<?php
session_start();
// Set dummy session for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 999;
    $_SESSION['name'] = 'Test User';
    $_SESSION['role'] = 'admin';
    $_SESSION['full_name'] = 'Test User';
}
?>
<?php include 'includes/header.php'; ?>
<style>
    .test-info {
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: #007bff;
        color: white;
        padding: 15px;
        border-radius: 8px;
        z-index: 2000;
        box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        max-width: 300px;
    }
    .test-info h4 {
        margin: 0 0 10px 0;
        font-size: 1.1em;
    }
    .test-info p {
        margin: 5px 0;
        font-size: 0.9em;
    }
    .status-indicator {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        margin-right: 5px;
    }
    .status-mobile {
        background: #28a745;
    }
    .status-desktop {
        background: #ffc107;
    }
</style>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
    <!-- Content Header -->
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Sidebar Toggle Test</h1>
                </div>
            </div>
        </div>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            
            <!-- Instructions Card -->
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-info-circle"></i> Test Instructions</h3>
                </div>
                <div class="card-body">
                    <h4>How to Test Mobile Sidebar:</h4>
                    <ol>
                        <li><strong>Open DevTools:</strong> Press <kbd>F12</kbd></li>
                        <li><strong>Toggle Device Mode:</strong> Press <kbd>Ctrl</kbd> + <kbd>Shift</kbd> + <kbd>M</kbd></li>
                        <li><strong>Select Device:</strong> Choose a mobile device from dropdown (e.g., iPhone 12 Pro)</li>
                        <li><strong>Click Hamburger Menu:</strong> Click the ☰ icon in the top left</li>
                        <li><strong>Check Sidebar:</strong> Sidebar should slide in from the left</li>
                        <li><strong>Click Outside:</strong> Click on the dark overlay to close</li>
                        <li><strong>Check Console:</strong> Look for "Mobile Nav" messages in console</li>
                    </ol>

                    <div class="alert alert-info mt-3">
                        <h5><i class="fas fa-lightbulb"></i> What Should Happen:</h5>
                        <ul class="mb-0">
                            <li>✓ On mobile (width ≤ 991px): Sidebar slides in/out</li>
                            <li>✓ Dark overlay appears behind sidebar</li>
                            <li>✓ Click outside or on overlay closes sidebar</li>
                            <li>✓ Click sidebar link navigates and closes sidebar</li>
                            <li>✓ On desktop (width > 991px): Normal sidebar behavior</li>
                        </ul>
                    </div>

                    <div class="alert alert-warning">
                        <h5><i class="fas fa-exclamation-triangle"></i> Troubleshooting:</h5>
                        <ul class="mb-0">
                            <li><strong>Not working?</strong> Press <kbd>Ctrl</kbd> + <kbd>Shift</kbd> + <kbd>R</kbd> to hard refresh</li>
                            <li><strong>Still not working?</strong> Check console (F12) for errors</li>
                            <li><strong>Sidebar not visible?</strong> Make sure you're in mobile view (width ≤ 991px)</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Test Status Card -->
            <div class="card card-success">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-check-circle"></i> Current Status</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Screen Information:</h5>
                            <p><strong>Width:</strong> <span id="screen-width">-</span>px</p>
                            <p><strong>Height:</strong> <span id="screen-height">-</span>px</p>
                            <p><strong>Device Type:</strong> <span id="device-type">-</span></p>
                        </div>
                        <div class="col-md-6">
                            <h5>Sidebar Status:</h5>
                            <p><strong>Position:</strong> <span id="sidebar-position">-</span></p>
                            <p><strong>Visibility:</strong> <span id="sidebar-visibility">-</span></p>
                            <p><strong>Body Class:</strong> <span id="body-class">-</span></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sample Content -->
            <div class="row">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-primary">
                            <h3 class="card-title">Sample Card 1</h3>
                        </div>
                        <div class="card-body">
                            This is sample content to test the layout.
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-success">
                            <h3 class="card-title">Sample Card 2</h3>
                        </div>
                        <div class="card-body">
                            Resize the window to test responsiveness.
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-warning">
                            <h3 class="card-title">Sample Card 3</h3>
                        </div>
                        <div class="card-body">
                            Check the console for debug messages.
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<!-- Floating Test Info -->
<div class="test-info">
    <h4><i class="fas fa-mobile-alt"></i> Live Status</h4>
    <p><span class="status-indicator" id="status-dot"></span> <span id="status-text">-</span></p>
    <p><small>Width: <strong><span id="live-width">-</span>px</strong></small></p>
    <p><small>Sidebar: <strong><span id="sidebar-state">-</span></strong></small></p>
</div>

</div> <!-- End wrapper -->

<script>
    // Update status in real-time
    function updateStatus() {
        const width = window.innerWidth;
        const height = window.innerHeight;
        const isMobile = width <= 991.98;
        const sidebar = document.querySelector('.main-sidebar');
        const body = document.body;
        const sidebarOpen = body.classList.contains('sidebar-open');

        // Update screen info
        document.getElementById('screen-width').textContent = width;
        document.getElementById('screen-height').textContent = height;
        document.getElementById('live-width').textContent = width;

        // Device type
        let deviceType = 'Desktop';
        if (width <= 575.98) deviceType = 'Extra Small Mobile';
        else if (width <= 767.98) deviceType = 'Mobile';
        else if (width <= 991.98) deviceType = 'Tablet';
        document.getElementById('device-type').textContent = deviceType;

        // Status indicator
        const statusDot = document.getElementById('status-dot');
        const statusText = document.getElementById('status-text');
        if (isMobile) {
            statusDot.className = 'status-indicator status-mobile';
            statusText.textContent = 'Mobile Mode';
        } else {
            statusDot.className = 'status-indicator status-desktop';
            statusText.textContent = 'Desktop Mode';
        }

        // Sidebar info
        if (sidebar) {
            const transform = window.getComputedStyle(sidebar).transform;
            document.getElementById('sidebar-position').textContent = transform;
            
            const visibility = sidebarOpen ? 'Open' : 'Hidden';
            document.getElementById('sidebar-visibility').textContent = visibility;
            document.getElementById('sidebar-state').textContent = visibility;
        }

        // Body class
        document.getElementById('body-class').textContent = body.className || 'none';
    }

    // Update on load
    updateStatus();

    // Update on resize
    window.addEventListener('resize', updateStatus);

    // Update on sidebar toggle
    setInterval(updateStatus, 500);

    // Log console messages
    console.log('%c🔧 Sidebar Test Page Loaded', 'background: #007bff; color: white; padding: 5px 10px; border-radius: 3px;');
    console.log('Current width:', window.innerWidth);
    console.log('Is mobile:', window.innerWidth <= 991.98);
</script>

</body>
<?php include 'includes/footer.php'; ?>

