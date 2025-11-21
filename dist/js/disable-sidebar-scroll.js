// Disable sidebar scrolling completely
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.querySelector('.main-sidebar');
    const sidebarNav = document.querySelector('.main-sidebar .nav-pills');
    
    if (sidebar) {
        // Force disable overflow
        sidebar.style.overflow = 'hidden';
        sidebar.style.scrollbarWidth = 'none';
        sidebar.style.msOverflowStyle = 'none';
        
        // Prevent all scroll events
        sidebar.addEventListener('wheel', function(e) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }, { passive: false });
        
        sidebar.addEventListener('scroll', function(e) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }, { passive: false });
        
        // Prevent touch scrolling
        sidebar.addEventListener('touchmove', function(e) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }, { passive: false });
    }
    
    if (sidebarNav) {
        // Also disable scrolling on the nav container
        sidebarNav.style.overflow = 'hidden';
        sidebarNav.style.maxHeight = 'calc(100vh - 100px)';
        
        sidebarNav.addEventListener('wheel', function(e) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }, { passive: false });
    }
});
