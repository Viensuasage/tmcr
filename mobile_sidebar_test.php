<?php
session_start();
// Quick session setup for testing
$_SESSION['user_id'] = $_SESSION['user_id'] ?? 1;
$_SESSION['name'] = $_SESSION['name'] ?? 'Test User';
$_SESSION['role'] = $_SESSION['role'] ?? 'admin';
$_SESSION['full_name'] = $_SESSION['full_name'] ?? 'Test User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
  <title>Mobile Sidebar Test - TMCR & GIS</title>
  
  <!-- AdminLTE CSS -->
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  
  <!-- Custom & Responsive CSS -->
  <link rel="stylesheet" href="dist/css/custom.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="dist/css/responsive.css?v=<?php echo time(); ?>">
  
  <style>
    .test-banner {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 30px 20px;
      text-align: center;
      margin-bottom: 20px;
    }
    .test-banner h1 {
      margin: 0;
      font-size: 2rem;
    }
    .test-step {
      background: white;
      padding: 20px;
      margin: 15px 0;
      border-radius: 8px;
      border-left: 5px solid #007bff;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .test-step h3 {
      color: #007bff;
      margin-top: 0;
    }
    .status-box {
      position: fixed;
      top: 80px;
      right: 20px;
      background: #28a745;
      color: white;
      padding: 15px;
      border-radius: 8px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
      z-index: 2000;
      min-width: 200px;
    }
    .status-box h4 {
      margin: 0 0 10px 0;
      font-size: 1rem;
    }
    .status-box p {
      margin: 5px 0;
      font-size: 0.9rem;
    }
    .console-log {
      background: #1e1e1e;
      color: #00ff00;
      padding: 15px;
      border-radius: 5px;
      font-family: 'Courier New', monospace;
      font-size: 0.85rem;
      max-height: 300px;
      overflow-y: auto;
      margin: 15px 0;
    }
    .console-log div {
      margin: 3px 0;
    }
    @media (max-width: 767px) {
      .status-box {
        top: auto;
        bottom: 20px;
        right: 10px;
        left: 10px;
        min-width: auto;
      }
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

<!-- Navbar -->
<nav class="main-header navbar navbar-expand navbar-white navbar-light">
  <ul class="navbar-nav">
    <li class="nav-item">
      <a class="nav-link" data-widget="pushmenu" href="#" role="button" id="menu-toggle">
        <i class="fas fa-bars"></i>
      </a>
    </li>
  </ul>
  <ul class="navbar-nav ml-auto">
    <li class="nav-item">
      <span class="nav-link">📱 Mobile Test</span>
    </li>
  </ul>
</nav>

<!-- Sidebar -->
<aside class="main-sidebar sidebar-dark-primary elevation-4">
  <a href="#" class="brand-link">
    <span class="brand-text font-weight-light">TMCR & GIS</span>
  </a>
  <div class="sidebar">
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column">
        <li class="nav-item">
          <a href="#" class="nav-link active">
            <i class="nav-icon fas fa-mobile-alt"></i>
            <p>Mobile Test</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="dashboard.php" class="nav-link">
            <i class="nav-icon fas fa-tachometer-alt"></i>
            <p>Dashboard</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="property_management.php" class="nav-link">
            <i class="nav-icon fas fa-building"></i>
            <p>Property Management</p>
          </a>
        </li>
      </ul>
    </nav>
  </div>
</aside>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <div class="test-banner">
    <h1>🎯 Mobile Sidebar Testing Page</h1>
    <p>Simple test to verify mobile sidebar is working</p>
  </div>

  <section class="content">
    <div class="container-fluid">

      <!-- Quick Test Instructions -->
      <div class="test-step">
        <h3>🚀 Quick Test (3 Steps)</h3>
        <ol style="font-size: 1.1rem; line-height: 1.8;">
          <li><strong>Press F12</strong> to open DevTools</li>
          <li><strong>Press Ctrl+Shift+M</strong> to toggle device mode</li>
          <li><strong>Click the ☰ menu</strong> at the top left</li>
        </ol>
        <div class="alert alert-success mt-3">
          <strong>✅ If working:</strong> Sidebar slides in from left with dark overlay
        </div>
      </div>

      <!-- Current Status -->
      <div class="test-step">
        <h3>📊 Current Status</h3>
        <div class="row">
          <div class="col-md-6">
            <p><strong>Screen Width:</strong> <span id="width-display">-</span>px</p>
            <p><strong>Device Mode:</strong> <span id="device-mode">-</span></p>
            <p><strong>Sidebar Status:</strong> <span id="sidebar-status">-</span></p>
          </div>
          <div class="col-md-6">
            <p><strong>Body Class:</strong> <span id="body-class">-</span></p>
            <p><strong>Click Count:</strong> <span id="click-count">0</span></p>
            <p><strong>Last Action:</strong> <span id="last-action">None</span></p>
          </div>
        </div>
      </div>

      <!-- Console Logs -->
      <div class="test-step">
        <h3>📝 Console Logs (Auto-updating)</h3>
        <div class="console-log" id="console-output">
          <div>Waiting for mobile nav initialization...</div>
        </div>
        <button class="btn btn-secondary btn-sm mt-2" onclick="clearLogs()">Clear Logs</button>
      </div>

      <!-- What Should Happen -->
      <div class="test-step">
        <h3>✨ Expected Behavior</h3>
        <ul>
          <li>✅ Sidebar hidden initially on mobile</li>
          <li>✅ Click ☰ → Sidebar slides in from left</li>
          <li>✅ Dark overlay appears behind sidebar</li>
          <li>✅ Click overlay → Sidebar closes</li>
          <li>✅ Click sidebar link → Navigate and close</li>
          <li>✅ On desktop → Normal sidebar behavior</li>
        </ul>
      </div>

      <!-- Test Buttons -->
      <div class="test-step">
        <h3>🧪 Manual Test Buttons</h3>
        <button class="btn btn-primary" onclick="testToggle()">
          <i class="fas fa-toggle-on"></i> Toggle Sidebar
        </button>
        <button class="btn btn-success ml-2" onclick="testOpen()">
          <i class="fas fa-arrow-right"></i> Open Sidebar
        </button>
        <button class="btn btn-danger ml-2" onclick="testClose()">
          <i class="fas fa-arrow-left"></i> Close Sidebar
        </button>
      </div>

    </div>
  </section>
</div>

<!-- Floating Status Box -->
<div class="status-box">
  <h4>📱 Live Status</h4>
  <p><strong>Width:</strong> <span id="live-width">-</span>px</p>
  <p><strong>Mode:</strong> <span id="live-mode">-</span></p>
  <p><strong>Sidebar:</strong> <span id="live-sidebar">-</span></p>
</div>

</div>

<!-- Scripts -->
<script src="plugins/jquery/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>
<script src="dist/js/mobile-nav.js?v=<?php echo time(); ?>"></script>

<script>
let clickCount = 0;
let logs = [];

// Intercept console.log to show in page
const originalLog = console.log;
console.log = function() {
    originalLog.apply(console, arguments);
    const message = Array.from(arguments).join(' ');
    logs.push(message);
    updateConsoleDisplay();
};

function updateConsoleDisplay() {
    const output = document.getElementById('console-output');
    if (output) {
        output.innerHTML = logs.slice(-15).map(log => 
            '<div>' + escapeHtml(log) + '</div>'
        ).join('');
        output.scrollTop = output.scrollHeight;
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function clearLogs() {
    logs = [];
    updateConsoleDisplay();
}

// Update status display
function updateStatus() {
    const width = window.innerWidth;
    const isMobile = width <= 991.98;
    const isOpen = document.body.classList.contains('sidebar-open');

    // Update displays
    document.getElementById('width-display').textContent = width;
    document.getElementById('live-width').textContent = width;
    
    const mode = isMobile ? '📱 Mobile' : '🖥️ Desktop';
    document.getElementById('device-mode').textContent = mode;
    document.getElementById('live-mode').textContent = mode;
    
    const sidebarStatus = isOpen ? '✅ Open' : '❌ Closed';
    document.getElementById('sidebar-status').textContent = sidebarStatus;
    document.getElementById('live-sidebar').textContent = sidebarStatus;
    
    document.getElementById('body-class').textContent = document.body.className || 'none';
}

// Track clicks on menu button
document.addEventListener('DOMContentLoaded', function() {
    const menuButton = document.querySelector('[data-widget="pushmenu"]');
    if (menuButton) {
        menuButton.addEventListener('click', function() {
            clickCount++;
            document.getElementById('click-count').textContent = clickCount;
            document.getElementById('last-action').textContent = 'Menu clicked';
            console.log('👆 Menu button clicked! Count:', clickCount);
        });
    }
    
    // Initial status update
    updateStatus();
});

// Update status on resize
window.addEventListener('resize', updateStatus);
setInterval(updateStatus, 500);

// Manual test functions
function testToggle() {
    document.body.classList.toggle('sidebar-open');
    document.getElementById('last-action').textContent = 'Manual toggle';
    console.log('🔄 Manual toggle executed');
}

function testOpen() {
    document.body.classList.add('sidebar-open');
    document.getElementById('last-action').textContent = 'Manual open';
    console.log('✅ Manual open executed');
}

function testClose() {
    document.body.classList.remove('sidebar-open');
    document.getElementById('last-action').textContent = 'Manual close';
    console.log('❌ Manual close executed');
}

console.log('🎯 Test page loaded and ready!');
console.log('Current width:', window.innerWidth);
console.log('Mobile mode:', window.innerWidth <= 991.98);
</script>

</body>
</html>

