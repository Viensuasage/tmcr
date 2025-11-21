// Force sidebar menu items to always be visible
(function() {
    'use strict';
    
    function forceMenuVisibility() {
        // Unit Value Forecasting
        var forecastingItem = document.querySelector('a[href="unit_value_forecasting.php"]');
        if (forecastingItem) {
            var forecastingListItem = forecastingItem.closest('.nav-item');
            if (forecastingListItem) {
                // Force visibility
                forecastingListItem.style.cssText = 'display: block !important; visibility: visible !important; opacity: 1 !important; position: relative !important; z-index: 9999 !important; height: auto !important; min-height: 40px !important; overflow: visible !important; margin: 0 !important; padding: 0 !important;';
                forecastingItem.style.cssText = 'display: block !important; visibility: visible !important; opacity: 1 !important; position: relative !important; z-index: 9999 !important; color: #c2c7d0 !important; height: auto !important; min-height: 40px !important; overflow: visible !important; text-decoration: none !important; padding: 8px 12px !important; margin: 0 !important;';
                
                // Remove hidden classes
                forecastingListItem.classList.remove('hidden', 'd-none', 'invisible', 'collapsed');
                forecastingItem.classList.remove('hidden', 'd-none', 'invisible', 'collapsed');
                
                // Ensure parent elements are visible
                var parent = forecastingListItem.parentElement;
                while (parent && parent !== document.body) {
                    parent.style.setProperty('display', 'block', 'important');
                    parent.style.setProperty('visibility', 'visible', 'important');
                    parent.style.setProperty('opacity', '1', 'important');
                    parent = parent.parentElement;
                }
                
                console.log('✅ Unit Value Forecasting menu item forced visible');
            }
        }
        
        // Map View
        var mapItem = document.querySelector('a[href="map_view.php"]');
        if (mapItem) {
            var mapListItem = mapItem.closest('.nav-item');
            if (mapListItem) {
                // Force visibility
                mapListItem.style.cssText = 'display: block !important; visibility: visible !important; opacity: 1 !important; position: relative !important; z-index: 9999 !important; height: auto !important; min-height: 40px !important; overflow: visible !important; margin: 0 !important; padding: 0 !important;';
                mapItem.style.cssText = 'display: block !important; visibility: visible !important; opacity: 1 !important; position: relative !important; z-index: 9999 !important; color: #c2c7d0 !important; height: auto !important; min-height: 40px !important; overflow: visible !important; text-decoration: none !important; padding: 8px 12px !important; margin: 0 !important;';
                
                // Remove hidden classes
                mapListItem.classList.remove('hidden', 'd-none', 'invisible', 'collapsed');
                mapItem.classList.remove('hidden', 'd-none', 'invisible', 'collapsed');
                
                console.log('✅ Map View menu item forced visible');
            }
        }
    }
    
    // Run immediately
    forceMenuVisibility();
    
    // Run on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', forceMenuVisibility);
    }
    
    // Run on window load
    window.addEventListener('load', forceMenuVisibility);
    
    // Run on sidebar toggle
    document.addEventListener('click', function(e) {
        if (e.target.matches('[data-widget="pushmenu"]') || e.target.closest('[data-widget="pushmenu"]')) {
            setTimeout(forceMenuVisibility, 100);
            setTimeout(forceMenuVisibility, 300);
            setTimeout(forceMenuVisibility, 500);
        }
    });
    
    // Run periodically
    setInterval(forceMenuVisibility, 1000);
    
    // Run on resize
    window.addEventListener('resize', forceMenuVisibility);
    
    // Run on focus
    window.addEventListener('focus', forceMenuVisibility);
    
    // Run on visibility change
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            forceMenuVisibility();
        }
    });
    
    // Override any CSS that might hide the items
    var style = document.createElement('style');
    style.textContent = `
        .sidebar .nav-item:has(a[href="unit_value_forecasting.php"]),
        .sidebar .nav-item:has(a[href="map_view.php"]) {
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
            position: relative !important;
            z-index: 9999 !important;
            height: auto !important;
            min-height: 40px !important;
            overflow: visible !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .sidebar .nav-item:has(a[href="unit_value_forecasting.php"]) a,
        .sidebar .nav-item:has(a[href="map_view.php"]) a {
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
            position: relative !important;
            z-index: 9999 !important;
            color: #c2c7d0 !important;
            height: auto !important;
            min-height: 40px !important;
            overflow: visible !important;
            text-decoration: none !important;
            padding: 8px 12px !important;
            margin: 0 !important;
        }
        .sidebar .nav-item:has(a[href="unit_value_forecasting.php"]) i,
        .sidebar .nav-item:has(a[href="map_view.php"]) i {
            color: #c2c7d0 !important;
            opacity: 1 !important;
            display: inline-block !important;
            width: 20px !important;
            height: 20px !important;
            margin-right: 8px !important;
        }
        .sidebar .nav-item:has(a[href="unit_value_forecasting.php"]) p,
        .sidebar .nav-item:has(a[href="map_view.php"]) p {
            color: #c2c7d0 !important;
            margin: 0 !important;
            opacity: 1 !important;
            display: inline !important;
            font-size: 14px !important;
            line-height: 1.4 !important;
            font-weight: bold !important;
        }
        /* Fallback for browsers that don't support :has() */
        .sidebar .nav-item a[href="unit_value_forecasting.php"],
        .sidebar .nav-item a[href="map_view.php"] {
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
            position: relative !important;
            z-index: 9999 !important;
            color: #c2c7d0 !important;
            height: auto !important;
            min-height: 40px !important;
            overflow: visible !important;
            text-decoration: none !important;
            padding: 8px 12px !important;
            margin: 0 !important;
        }
        .sidebar .nav-item a[href="unit_value_forecasting.php"] i,
        .sidebar .nav-item a[href="map_view.php"] i {
            color: #c2c7d0 !important;
            opacity: 1 !important;
            display: inline-block !important;
            width: 20px !important;
            height: 20px !important;
            margin-right: 8px !important;
        }
        .sidebar .nav-item a[href="unit_value_forecasting.php"] p,
        .sidebar .nav-item a[href="map_view.php"] p {
            color: #c2c7d0 !important;
            margin: 0 !important;
            opacity: 1 !important;
            display: inline !important;
            font-size: 14px !important;
            line-height: 1.4 !important;
            font-weight: bold !important;
        }
    `;
    document.head.appendChild(style);
    
    console.log('🔧 Sidebar visibility enforcer loaded');
})();
