<footer class="main-footer">
    <strong>Copyright &copy; 2024 <a href="#" style="color: #667eea;">TMCR & GIS System</a>.</strong>
    All rights reserved.
    <div class="float-right d-none d-sm-inline-block">
        <b>Version</b> 1.0.0 | <b>Owner Portal</b>
    </div>
</footer>

<!-- Mobile Sidebar Script for Owner Portal -->
<script>
$(document).ready(function() {
    console.log('🔍 Owner Portal: Initializing mobile sidebar...');
    
    // Check if already initialized
    if (window.ownerSidebarInitialized) {
        console.log('⚠️ Owner sidebar already initialized');
        return;
    }
    window.ownerSidebarInitialized = true;
    
    // Remove any existing handlers
    $('[data-widget="pushmenu"]').off('click.owner').off('click');
    
    // Add unified handler for owner portal
    $('[data-widget="pushmenu"]').on('click.owner', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const width = $(window).width();
        console.log('🖱️ Owner Portal: Sidebar button clicked, width:', width);
        
        if (width <= 991.98) {
            // MOBILE MODE
            console.log('📱 Mobile mode: Toggling sidebar');
            $('body').toggleClass('sidebar-open');
            console.log('Body classes:', $('body').attr('class'));
        } else {
            // DESKTOP MODE
            console.log('🖥️ Desktop mode: Using AdminLTE toggle');
            if (typeof $.AdminLTE !== 'undefined' && $.AdminLTE.pushMenu) {
                $.AdminLTE.pushMenu.toggle();
            } else {
                $('body').toggleClass('sidebar-collapse');
            }
        }
    });
    
    // Close sidebar when clicking outside on mobile
    $(document).on('click.owner-overlay', function(e) {
        if ($(window).width() <= 991.98 && $('body').hasClass('sidebar-open')) {
            if (!$(e.target).closest('.main-sidebar, [data-widget="pushmenu"]').length) {
                console.log('👆 Click outside detected');
                $('body').removeClass('sidebar-open');
            }
        }
    });
    
    // Close sidebar when clicking links on mobile
    $('.main-sidebar .nav-link').on('click.owner-nav', function() {
        if ($(window).width() <= 991.98) {
            setTimeout(function() {
                $('body').removeClass('sidebar-open');
            }, 200);
        }
    });
    
    // Handle resize
    $(window).on('resize.owner', function() {
        if ($(window).width() > 991.98) {
            $('body').removeClass('sidebar-open');
        }
    });
    
    console.log('✅ Owner Portal: Sidebar initialized successfully');
});
</script>