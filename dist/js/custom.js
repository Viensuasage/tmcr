/**
 * Custom JavaScript for TMCR Owner Portal
 * Ensures sidebar consistency and functionality across all modules
 */

$(document).ready(function() {
    // Initialize AdminLTE components
    if (typeof $.AdminLTE !== 'undefined') {
        // Initialize layout
        $.AdminLTE.layout.activate();
        
        // Initialize push menu (sidebar toggle)
        $.AdminLTE.pushMenu.activate();
        
        // Initialize treeview for sidebar menu
        $('[data-widget="treeview"]').Treeview('init');
    }
    
    // Ensure sidebar is always visible and properly positioned
    function ensureSidebarConsistency() {
        // Show sidebar
        $('.main-sidebar').show();
        
        // Ensure proper positioning
        $('.main-sidebar').css({
            'position': 'fixed',
            'top': '0',
            'left': '0',
            'height': '100vh',
            'z-index': '1000',
            'width': '250px'
        });
        
        // Ensure content wrapper has proper margin
        $('.content-wrapper').css('margin-left', '250px');
        
        // Ensure main header has proper margin
        $('.main-header').css('margin-left', '250px');
    }
    
    // Run on page load
    ensureSidebarConsistency();
    
    // Run on window resize
    $(window).resize(function() {
        ensureSidebarConsistency();
    });
    
    // Set active state based on current page
    function setActiveMenuItem() {
        const currentPage = window.location.pathname;
        const fileName = currentPage.split('/').pop();
        
        // Remove active class from all nav links
        $('.sidebar .nav-link').removeClass('active');
        
        // Determine which menu item should be active based on current page
        let activeLink = null;
        
        if (fileName === 'owner_dashboard.php') {
            activeLink = $('.dashboard-link');
        } else if (fileName === 'property_selection.php' || fileName === 'land_registration.php' || 
                   fileName === 'building_registration.php' || fileName === 'machinery_registration.php') {
            activeLink = $('.registration-link');
        } else if (fileName === 'owner_properties.php') {
            activeLink = $('.properties-link');
        } else if (fileName === 'property_revision.php') {
            activeLink = $('.revision-link');
        } else if (fileName === 'owner_revision_status.php' || fileName === 'edit_revision.php') {
            activeLink = $('.status-link');
        } else if (fileName === 'owner_notifications.php') {
            activeLink = $('.notifications-link');
        } else if (fileName === 'owner_profile.php') {
            activeLink = $('.profile-link');
        }
        
        // Set active state
        if (activeLink && activeLink.length) {
            activeLink.addClass('active');
        }
    }
    
    // Set active menu item on page load
    setActiveMenuItem();
    
    // Handle menu item clicks
    $('.sidebar .nav-link').on('click', function(e) {
        // Remove active class from all nav links
        $('.sidebar .nav-link').removeClass('active');
        
        // Add active class to clicked link
        $(this).addClass('active');
    });
    
    // Mobile sidebar toggle functionality
    $('.navbar-toggler').on('click', function() {
        $('.main-sidebar').toggleClass('show');
    });
    
    // Close mobile sidebar when clicking outside
    $(document).on('click', function(e) {
        if ($(window).width() <= 767) {
            if (!$(e.target).closest('.main-sidebar, .navbar-toggler').length) {
                $('.main-sidebar').removeClass('show');
            }
        }
    });
    
    // Handle sidebar scroll prevention
    $('.main-sidebar').on('scroll', function(e) {
        e.preventDefault();
        e.stopPropagation();
        return false;
    });
    
    // Ensure proper z-index layering
    $('.main-sidebar').css('z-index', '1000');
    $('.main-header').css('z-index', '1030');
    $('.content-wrapper').css('z-index', '1');
});

// Global function to ensure sidebar consistency
window.ensureSidebarConsistency = function() {
    $('.main-sidebar').show();
    $('.content-wrapper').css('margin-left', '250px');
    $('.main-header').css('margin-left', '250px');
};

// Global function to set active menu item
window.setActiveMenuItem = function() {
    const currentPage = window.location.pathname;
    const fileName = currentPage.split('/').pop();
    
    // Remove active class from all nav links
    $('.sidebar .nav-link').removeClass('active');
    
    // Determine which menu item should be active based on current page
    let activeLink = null;
    
    if (fileName === 'owner_dashboard.php') {
        activeLink = $('.dashboard-link');
    } else if (fileName === 'property_selection.php' || fileName === 'land_registration.php' || 
               fileName === 'building_registration.php' || fileName === 'machinery_registration.php') {
        activeLink = $('.registration-link');
    } else if (fileName === 'owner_properties.php') {
        activeLink = $('.properties-link');
    } else if (fileName === 'property_revision.php') {
        activeLink = $('.revision-link');
    } else if (fileName === 'owner_revision_status.php' || fileName === 'edit_revision.php') {
        activeLink = $('.status-link');
    } else if (fileName === 'owner_notifications.php') {
        activeLink = $('.notifications-link');
    } else if (fileName === 'owner_profile.php') {
        activeLink = $('.profile-link');
    }
    
    // Set active state
    if (activeLink && activeLink.length) {
        activeLink.addClass('active');
    }
};

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        ensureSidebarConsistency: window.ensureSidebarConsistency
    };
}
