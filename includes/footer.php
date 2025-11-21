
    <!-- jQuery -->
    <script src="plugins/jquery/jquery.min.js"></script>
    
    <!-- Bootstrap 4.6 JS Bundle (includes Popper) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    
      <!-- AdminLTE App (includes Bootstrap 3) - Load after jQuery is ready -->
      <script>
        // Ensure jQuery is fully loaded before AdminLTE
        function loadAdminLTE() {
          if (typeof $ !== 'undefined' && $.fn && $.fn.jquery) {
            console.log('jQuery ready, loading AdminLTE...');
            var script = document.createElement('script');
            script.src = 'dist/js/adminlte.min.js';
            script.onload = function() {
              console.log('AdminLTE loaded successfully');
            };
            script.onerror = function() {
              console.error('Failed to load AdminLTE');
            };
            document.head.appendChild(script);
          } else {
            console.log('jQuery not ready, retrying...');
            setTimeout(loadAdminLTE, 100);
          }
        }
        
        // Start loading AdminLTE after jQuery
        loadAdminLTE();
      </script>
      
      <!-- Custom Scripts -->
      <script>
        // Wait for both jQuery and AdminLTE to be ready
        function initializeCustomScripts() {
          if (typeof $ !== 'undefined' && $.fn && $.fn.jquery) {
            console.log('jQuery available, initializing custom scripts...');
            
            // Auto-hide alerts after 5 seconds
            $(document).ready(function() {
          setTimeout(function() {
            $('.alert').fadeOut('slow');
          }, 5000);
          
          // Initialize tooltips (only if available)
          if (typeof $.fn.tooltip !== 'undefined') {
            $('[data-toggle="tooltip"]').tooltip();
          }
          
          // Initialize popovers (only if available)
          if (typeof $.fn.popover !== 'undefined') {
            $('[data-toggle="popover"]').popover();
          }
          
          // Assessment Management Delete Functionality
          if (typeof assessmentDeleteInit !== 'undefined') {
            assessmentDeleteInit();
          }
          
          // Initialize Mobile-Responsive Sidebar Toggle
          function initializeSidebarToggle() {
            console.log('🔍 Initializing sidebar toggle...');
            
            // Check if already initialized to avoid duplicates
            if (window.sidebarToggleInitialized) {
              console.log('⚠️ Sidebar already initialized, skipping...');
              return;
            }
            window.sidebarToggleInitialized = true;
            
            // Remove ALL existing event listeners to start fresh
            $('[data-widget="pushmenu"]').off('click.adminlte').off('click').off('click.mobile');
            
            // Single unified handler for both mobile and desktop
            $('[data-widget="pushmenu"]').on('click.unified', function(e) {
              e.preventDefault();
              e.stopPropagation();
              
              const width = $(window).width();
              console.log('🖱️ Sidebar button clicked, width:', width);
              
              if (width <= 991.98) {
                // MOBILE MODE
                console.log('📱 Mobile mode: Toggling sidebar-open class');
                $('body').toggleClass('sidebar-open');
                console.log('Body classes:', $('body').attr('class'));
              } else {
                // DESKTOP MODE
                console.log('🖥️ Desktop mode: Using AdminLTE toggle');
                if (typeof $.fn.PushMenu !== 'undefined') {
                  try {
                    $(this).PushMenu('toggle');
                  } catch (error) {
                    $('body').toggleClass('sidebar-collapse');
                  }
                } else {
                  $('body').toggleClass('sidebar-collapse');
                }
              }
            });
            
            // Close sidebar when clicking outside on mobile
            $(document).on('click.mobile-overlay', function(e) {
              if ($(window).width() <= 991.98 && $('body').hasClass('sidebar-open')) {
                if (!$(e.target).closest('.main-sidebar, [data-widget="pushmenu"]').length) {
                  console.log('👆 Click outside detected - closing sidebar');
                  $('body').removeClass('sidebar-open');
                }
              }
            });
            
            // Close sidebar when clicking sidebar links on mobile
            $('.main-sidebar .nav-link').on('click.mobile-nav', function() {
              if ($(window).width() <= 991.98) {
                setTimeout(function() {
                  $('body').removeClass('sidebar-open');
                }, 200);
              }
            });
            
            console.log('✅ Sidebar toggle initialized successfully');
          }
          
          // Initialize once after everything is loaded
          setTimeout(initializeSidebarToggle, 500);
            });
          } else {
            console.log('jQuery not ready for custom scripts, retrying...');
            setTimeout(initializeCustomScripts, 100);
          }
        }
        
        // Start custom scripts initialization
        setTimeout(initializeCustomScripts, 200);
      </script>

      <!-- Mobile Navigation Script - DISABLED: Now handled in footer.php directly -->
      <!-- <script src="dist/js/mobile-nav.js?v=<?php echo time(); ?>"></script> -->
      
      <!-- Database Backup Modal (Super Admin Only) -->
      <?php if (file_exists(__DIR__ . '/database_backup_modal.php')): ?>
        <?php include 'includes/database_backup_modal.php'; ?>
      <?php endif; ?>