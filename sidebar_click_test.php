<?php
session_start();
$_SESSION['user_id'] = $_SESSION['user_id'] ?? 1;
$_SESSION['name'] = $_SESSION['name'] ?? 'Test User';
$_SESSION['role'] = $_SESSION['role'] ?? 'admin';
$_SESSION['full_name'] = $_SESSION['full_name'] ?? 'Test User';
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
<?php include 'includes/sidebar.php'; ?>

<div class="content-wrapper" style="padding: 20px;">
    <div class="alert alert-info" style="font-size: 1.2em;">
        <h3>✅ Sidebar Click Test - FIXED!</h3>
        <p><strong>Instructions:</strong></p>
        <ol>
            <li><strong>Press F12</strong> to open console</li>
            <li><strong>Press Ctrl+Shift+M</strong> for device mode</li>
            <li><strong>Click the ☰ menu</strong> button</li>
        </ol>
        
        <hr>
        
        <h4>What Should Happen:</h4>
        <ul>
            <li>✅ Console shows: "🖱️ Sidebar button clicked"</li>
            <li>✅ Console shows: "📱 Mobile mode: Toggling sidebar-open class"</li>
            <li>✅ Sidebar slides in from left</li>
            <li>✅ Dark overlay appears</li>
            <li>✅ Click outside closes sidebar</li>
            <li>✅ Click sidebar link navigates AND closes sidebar</li>
        </ul>
        
        <hr>
        
        <div id="status" style="background: white; padding: 15px; border-radius: 5px; margin-top: 15px;">
            <h4>Live Status:</h4>
            <p><strong>Width:</strong> <span id="width">-</span>px</p>
            <p><strong>Mode:</strong> <span id="mode">-</span></p>
            <p><strong>Sidebar:</strong> <span id="sidebar-state">-</span></p>
            <p><strong>Body Classes:</strong> <code id="body-classes">-</code></p>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header bg-success text-white">
            <h3 class="card-title">✨ The Fix</h3>
        </div>
        <div class="card-body">
            <p><strong>Problem:</strong> Multiple conflicting event handlers were fighting each other.</p>
            <p><strong>Solution:</strong> Consolidated everything into ONE handler in <code>includes/footer.php</code></p>
            <p><strong>Result:</strong> Clean, working mobile sidebar! 🎉</p>
        </div>
    </div>
</div>

</div>

<script>
// Update status
function updateStatus() {
    const width = $(window).width();
    const isMobile = width <= 991.98;
    const isOpen = $('body').hasClass('sidebar-open');
    
    $('#width').text(width);
    $('#mode').text(isMobile ? '📱 Mobile' : '🖥️ Desktop');
    $('#sidebar-state').text(isOpen ? '✅ OPEN' : '❌ Closed');
    $('#body-classes').text($('body').attr('class') || 'none');
}

$(document).ready(function() {
    updateStatus();
    $(window).on('resize', updateStatus);
    setInterval(updateStatus, 300);
    
    // Log when sidebar opens/closes
    const observer = new MutationObserver(function() {
        updateStatus();
    });
    observer.observe(document.body, { attributes: true, attributeFilter: ['class'] });
});

console.log('🎯 Sidebar Click Test Page Ready!');
console.log('Current width:', $(window).width());
console.log('Is mobile:', $(window).width() <= 991.98);
</script>

</body>
<?php include 'includes/footer.php'; ?>

