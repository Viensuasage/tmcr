/**
 * Mobile Navigation Script for TMCR & GIS System
 * Non-intrusive mobile sidebar support that works alongside AdminLTE
 */

(function() {
    'use strict';

    console.log('🔧 Mobile Nav: Script loaded');

    // Multiple initialization attempts to ensure it works
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    
    window.addEventListener('load', init);

    // Track if we've initialized
    let initialized = false;

    function init() {
        if (initialized) return;
        
        // Wait a bit for AdminLTE to fully initialize
        setTimeout(function() {
            if (setupMobileNavigation()) {
                initialized = true;
                console.log('✅ Mobile Nav: Successfully initialized');
            } else {
                console.log('⚠️ Mobile Nav: Waiting for elements...');
                setTimeout(init, 500); // Retry
            }
        }, 100);
    }

    /**
     * Setup mobile navigation
     */
    function setupMobileNavigation() {
        const menuButton = document.querySelector('[data-widget="pushmenu"]');
        const sidebar = document.querySelector('.main-sidebar');
        
        if (!menuButton || !sidebar) {
            return false;
        }

        console.log('📱 Mobile Nav: Elements found, setting up mobile behavior');

        // Add mobile-specific click handler WITHOUT removing AdminLTE's
        // This works alongside AdminLTE, not replacing it
        menuButton.addEventListener('click', function(e) {
            const width = window.innerWidth;
            console.log('🖱️ Click detected, width:', width);
            
            if (width <= 991.98) {
                // Mobile mode - use our custom behavior
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                
                console.log('📱 Mobile mode: Toggling sidebar');
                toggleMobileSidebar();
                return false;
            }
            // Desktop mode - let AdminLTE handle it naturally
            console.log('🖥️ Desktop mode: Using default behavior');
        }, true);

        // Close sidebar on overlay click (mobile only)
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 991.98 && document.body.classList.contains('sidebar-open')) {
                const clickInSidebar = sidebar.contains(e.target);
                const clickOnButton = menuButton.contains(e.target);
                
                if (!clickInSidebar && !clickOnButton) {
                    console.log('👆 Click outside sidebar detected');
                    closeMobileSidebar();
                }
            }
        });
        
        // Also handle clicks on the overlay specifically
        document.body.addEventListener('click', function(e) {
            if (window.innerWidth <= 991.98 && document.body.classList.contains('sidebar-open')) {
                // Check if click is on body (overlay area)
                if (e.target === document.body || e.target.classList.contains('content-wrapper')) {
                    console.log('👆 Click on overlay detected');
                    closeMobileSidebar();
                }
            }
        });

        // Close sidebar when clicking nav links (mobile only)
        sidebar.querySelectorAll('.nav-link').forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 991.98) {
                    setTimeout(closeMobileSidebar, 200);
                }
            });
        });

        // Handle window resize
        window.addEventListener('resize', debounce(function() {
            if (window.innerWidth > 991.98) {
                // Switched to desktop - clean up mobile state
                closeMobileSidebar();
            }
        }, 250));

        // Prevent scroll on body when sidebar open (mobile)
        document.body.addEventListener('touchmove', function(e) {
            if (document.body.classList.contains('sidebar-open') && !sidebar.contains(e.target)) {
                e.preventDefault();
            }
        }, { passive: false });

        return true;
    }

    /**
     * Toggle mobile sidebar
     */
    function toggleMobileSidebar() {
        const isOpen = document.body.classList.contains('sidebar-open');
        console.log('🔄 Toggle sidebar, currently:', isOpen ? 'open' : 'closed');
        document.body.classList.toggle('sidebar-open');
        console.log('🔄 Sidebar now:', document.body.classList.contains('sidebar-open') ? 'open' : 'closed');
    }

    /**
     * Close mobile sidebar
     */
    function closeMobileSidebar() {
        console.log('❌ Closing sidebar');
        document.body.classList.remove('sidebar-open');
    }

    /**
     * Open mobile sidebar
     */
    function openMobileSidebar() {
        console.log('✅ Opening sidebar');
        document.body.classList.add('sidebar-open');
    }

    /**
     * Debounce function
     */
    function debounce(func, wait) {
        let timeout;
        return function() {
            const context = this;
            const args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                func.apply(context, args);
            }, wait);
        };
    }

    /**
     * Make tables responsive by wrapping them
     */
    function makeTablesResponsive() {
        const tables = document.querySelectorAll('table:not(.table-responsive table)');
        
        tables.forEach(function(table) {
            // Skip if already wrapped
            if (table.parentElement.classList.contains('table-responsive')) {
                return;
            }

            // Create wrapper
            const wrapper = document.createElement('div');
            wrapper.classList.add('table-responsive');
            
            // Wrap table
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        });
    }

    /**
     * Add data labels to table cells for mobile stacking
     */
    function addTableDataLabels() {
        const tables = document.querySelectorAll('.table-mobile-stack');
        
        tables.forEach(function(table) {
            const headers = [];
            const headerCells = table.querySelectorAll('thead th');
            
            // Get header text
            headerCells.forEach(function(th) {
                headers.push(th.textContent.trim());
            });
            
            // Add data-label to cells
            const rows = table.querySelectorAll('tbody tr');
            rows.forEach(function(row) {
                const cells = row.querySelectorAll('td');
                cells.forEach(function(cell, index) {
                    if (headers[index]) {
                        cell.setAttribute('data-label', headers[index]);
                    }
                });
            });
        });
    }

    /**
     * Initialize on window load
     */
    window.addEventListener('load', function() {
        makeTablesResponsive();
        addTableDataLabels();
    });

    /**
     * Handle orientation change
     */
    window.addEventListener('orientationchange', function() {
        // Close sidebar on orientation change
        closeMobileSidebar();
        
        // Recalculate layout after orientation change
        setTimeout(function() {
            window.dispatchEvent(new Event('resize'));
        }, 100);
    });

    /**
     * Prevent zoom on input focus (iOS)
     */
    function preventZoomOnFocus() {
        const inputs = document.querySelectorAll('input, select, textarea');
        
        inputs.forEach(function(input) {
            // Ensure font-size is at least 16px to prevent iOS zoom
            const computedFontSize = window.getComputedStyle(input).fontSize;
            const fontSize = parseFloat(computedFontSize);
            
            if (fontSize < 16) {
                input.style.fontSize = '16px';
            }
        });
    }

    // Call on load
    window.addEventListener('load', preventZoomOnFocus);

    /**
     * Smooth scroll to top button for mobile
     */
    function initScrollToTop() {
        // Create scroll to top button
        const scrollBtn = document.createElement('button');
        scrollBtn.id = 'scrollToTop';
        scrollBtn.className = 'btn btn-primary';
        scrollBtn.innerHTML = '<i class="fas fa-arrow-up"></i>';
        scrollBtn.setAttribute('aria-label', 'Scroll to top');
        
        // Style the button
        scrollBtn.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: none;
            opacity: 0;
            transition: opacity 0.3s, transform 0.3s;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        `;
        
        document.body.appendChild(scrollBtn);
        
        // Show/hide button based on scroll
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                scrollBtn.style.display = 'block';
                setTimeout(function() {
                    scrollBtn.style.opacity = '1';
                    scrollBtn.style.transform = 'scale(1)';
                }, 10);
            } else {
                scrollBtn.style.opacity = '0';
                scrollBtn.style.transform = 'scale(0.8)';
                setTimeout(function() {
                    if (scrollBtn.style.opacity === '0') {
                        scrollBtn.style.display = 'none';
                    }
                }, 300);
            }
        });
        
        // Scroll to top on click
        scrollBtn.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }

    // Initialize scroll to top button on mobile
    if (window.innerWidth <= 767.98) {
        initScrollToTop();
    }

    /**
     * Fix viewport height for mobile browsers (accounts for address bar)
     */
    function setVHProperty() {
        const vh = window.innerHeight * 0.01;
        document.documentElement.style.setProperty('--vh', vh + 'px');
    }

    setVHProperty();
    window.addEventListener('resize', setVHProperty);
    window.addEventListener('orientationchange', setVHProperty);

    /**
     * Enhance form validation messages for mobile
     */
    function enhanceFormValidation() {
        const forms = document.querySelectorAll('form');
        
        forms.forEach(function(form) {
            form.addEventListener('invalid', function(e) {
                e.preventDefault();
                
                // Find first invalid field
                const firstInvalid = form.querySelector(':invalid');
                
                if (firstInvalid) {
                    // Scroll to invalid field
                    firstInvalid.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                    
                    // Focus the field
                    setTimeout(function() {
                        firstInvalid.focus();
                    }, 300);
                }
            }, true);
        });
    }

    enhanceFormValidation();

    /**
     * Add swipe gesture support for mobile sidebar
     */
    function initSwipeGestures() {
        let touchStartX = 0;
        let touchEndX = 0;
        
        document.addEventListener('touchstart', function(e) {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });
        
        document.addEventListener('touchend', function(e) {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, { passive: true });
        
        function handleSwipe() {
            const swipeThreshold = 50;
            const difference = touchStartX - touchEndX;
            
            if (window.innerWidth <= 991.98) {
                // Swipe right to open sidebar (from left edge)
                if (difference < -swipeThreshold && touchStartX < 50) {
                    openMobileSidebar();
                }
                
                // Swipe left to close sidebar
                if (difference > swipeThreshold && document.body.classList.contains('sidebar-open')) {
                    closeMobileSidebar();
                }
            }
        }
    }

    initSwipeGestures();

    /**
     * Optimize images for mobile
     */
    function optimizeImagesForMobile() {
        if (window.innerWidth <= 767.98) {
            const images = document.querySelectorAll('img[src]');
            
            images.forEach(function(img) {
                // Add loading="lazy" for better performance
                if (!img.hasAttribute('loading')) {
                    img.setAttribute('loading', 'lazy');
                }
                
                // Ensure images are responsive
                if (!img.classList.contains('img-fluid')) {
                    img.style.maxWidth = '100%';
                    img.style.height = 'auto';
                }
            });
        }
    }

    optimizeImagesForMobile();

    // Export functions for global access if needed
    window.MobileNav = {
        open: openMobileSidebar,
        close: closeMobileSidebar,
        toggle: toggleMobileSidebar
    };

})();

