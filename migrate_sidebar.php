<?php
/**
 * Sidebar Migration Script
 * This script helps migrate PHP files to use the centralized sidebar system
 */

// Files to migrate (add more as needed)
$files_to_migrate = [
    'owner_management.php',
    'property_management.php',
    'assessment_management.php',
    'classification_management.php',
    'user_management.php',
    'add_property.php',
    'add_assessment.php',
    'add_user.php',
    'edit_owner.php',
    'edit_property.php',
    'edit_assessment.php',
    'edit_user.php'
];

echo "=== Sidebar Migration Script ===\n\n";

foreach ($files_to_migrate as $filename) {
    if (file_exists($filename)) {
        echo "Processing: $filename\n";
        
        // Read the file
        $content = file_get_contents($filename);
        
        // Check if already migrated
        if (strpos($content, 'includes/header.php') !== false) {
            echo "  ✓ Already migrated\n";
            continue;
        }
        
        // Step 1: Add page title variable before the first PHP closing tag
        $content = preg_replace(
            '/(\?>)(\s*<!DOCTYPE html>)/',
            '$1

// Set page title for the header
$page_title = "' . ucwords(str_replace('_', ' ', str_replace('.php', '', $filename))) . '";
?>$2',
            $content
        );
        
        // Step 2: Replace HTML header with include
        $content = preg_replace(
            '/<!DOCTYPE html>.*?<body class="hold-transition sidebar-mini[^"]*">\s*<div class="wrapper">/s',
            '<?php include \'includes/header.php\'; ?>

<!-- Include the sidebar -->
<?php include \'includes/sidebar.php\'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">',
            $content
        );
        
        // Step 3: Remove the old sidebar section
        $content = preg_replace(
            '/<aside class="main-sidebar elevation-4">.*?<\/aside>/s',
            '',
            $content
        );
        
        // Step 4: Add proper content wrapper structure
        $content = preg_replace(
            '/(<div class="content-wrapper">)/',
            '$1
  <!-- Content Header -->
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="page-title"><?php echo $page_title; ?></h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      <div class="main-content">',
            $content
        );
        
        // Step 5: Close the content wrapper properly
        $content = preg_replace(
            '/(<\/section>\s*<\/div>\s*<\/div>)/',
            '      </div>
    </div>
  </section>
</div>',
            $content
        );
        
        // Step 6: Replace footer with include
        $content = preg_replace(
            '/<script src="plugins\/jquery\/jquery\.min\.js"><\/script>.*?<\/body>\s*<\/html>/s',
            '<?php include \'includes/footer.php\'; ?>',
            $content
        );
        
        // Write the migrated content back
        file_put_contents($filename, $content);
        echo "  ✓ Migrated successfully\n";
        
    } else {
        echo "  ✗ File not found: $filename\n";
    }
}

echo "\n=== Migration Complete ===\n";
echo "Please review the migrated files and test them.\n";
echo "Make sure the includes/ directory exists with the required files.\n";
?>
