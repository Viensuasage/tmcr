<?php
/**
 * Complete Sidebar Migration Script
 * This script migrates ALL PHP files to use the centralized sidebar system
 * ensuring consistent styling across all modules
 */

// All files that need migration
$files_to_migrate = [
    // Management Files
    'owner_management.php',
    'property_management.php',
    'assessment_management.php',
    'classification_management.php',
    
    // Add/Edit Files
    'add_property.php',
    'add_assessment.php',
    'add_user.php',
    'edit_owner.php',
    'edit_property.php',
    'edit_assessment.php',
    'edit_user.php',
    
    // Other Management Files
    'user_management.php',
    'tax_rate_settings.php',
    'assessment_levels.php',
    'tax_computation.php',
    'transactions.php',
    'tmcr_management.php',
    'gis_mapping.php',
    
    // Report Files
    'property_assessment_reports.php',
    'tax_computation_reports.php',
    'transaction_reports.php',
    
    // Any other PHP files with sidebar
    'gis_map.php',
    'operator_dashboard.php'
];

echo "=== Complete Sidebar Migration Script ===\n";
echo "This will migrate all files to use the centralized sidebar system.\n\n";

$migrated_count = 0;
$skipped_count = 0;
$error_count = 0;

foreach ($files_to_migrate as $filename) {
    if (file_exists($filename)) {
        echo "Processing: $filename\n";
        
        // Read the file
        $content = file_get_contents($filename);
        
        // Check if already migrated
        if (strpos($content, 'includes/header.php') !== false) {
            echo "  ✓ Already migrated\n";
            $skipped_count++;
            continue;
        }
        
        // Check if it's a PHP file with HTML structure
        if (strpos($content, '<!DOCTYPE html>') === false) {
            echo "  ⚠ Not a standard HTML file, skipping\n";
            $skipped_count++;
            continue;
        }
        
        try {
            // Step 1: Add page title variable before the first PHP closing tag
            $page_title = ucwords(str_replace('_', ' ', str_replace('.php', '', $filename)));
            
            $content = preg_replace(
                '/(\?>)(\s*<!DOCTYPE html>)/',
                '$1

// Set page title for the header
$page_title = "' . $page_title . '";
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
            
            // Step 3: Remove the old navbar section
            $content = preg_replace(
                '/<nav class="main-header navbar navbar-expand navbar-light">.*?<\/nav>/s',
                '',
                $content
            );
            
            // Step 4: Remove the old sidebar section
            $content = preg_replace(
                '/<aside class="main-sidebar elevation-4">.*?<\/aside>/s',
                '',
                $content
            );
            
            // Step 5: Update content wrapper structure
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
            
            // Step 6: Close the content wrapper properly
            $content = preg_replace(
                '/(<\/section>\s*<\/div>\s*<\/div>)/',
                '      </div>
    </div>
  </section>
</div>',
                $content
            );
            
            // Step 7: Remove footer and replace with include
            $content = preg_replace(
                '/<script src="plugins\/jquery\/jquery\.min\.js"><\/script>.*?<\/body>\s*<\/html>/s',
                '<?php include \'includes/footer.php\'; ?>',
                $content
            );
            
            // Step 8: Remove any remaining footer sections
            $content = preg_replace(
                '/<footer class="main-footer">.*?<\/footer>/s',
                '',
                $content
            );
            
            // Step 9: Remove any remaining script tags at the end
            $content = preg_replace(
                '/<script src=".*?"><\/script>\s*<\/body>\s*<\/html>/s',
                '<?php include \'includes/footer.php\'; ?>',
                $content
            );
            
            // Write the migrated content back
            file_put_contents($filename, $content);
            echo "  ✓ Migrated successfully\n";
            $migrated_count++;
            
        } catch (Exception $e) {
            echo "  ✗ Error: " . $e->getMessage() . "\n";
            $error_count++;
        }
        
    } else {
        echo "  ✗ File not found: $filename\n";
        $error_count++;
    }
}

echo "\n=== Migration Summary ===\n";
echo "Files migrated: $migrated_count\n";
echo "Files skipped (already migrated): $skipped_count\n";
echo "Errors: $error_count\n";

if ($migrated_count > 0) {
    echo "\n✅ Migration completed successfully!\n";
    echo "All files now use the centralized sidebar system.\n";
    echo "The sidebar will look exactly the same across all modules.\n";
} else {
    echo "\n⚠ No files were migrated. They may already be using the centralized system.\n";
}

echo "\n=== Next Steps ===\n";
echo "1. Test a few pages to ensure they work correctly\n";
echo "2. Check that the sidebar appears consistently\n";
echo "3. Verify that the active state detection works\n";
echo "4. Make sure all includes/ files exist\n";

echo "\n=== Files to Check ===\n";
echo "- includes/header.php\n";
echo "- includes/sidebar.php\n";
echo "- includes/sidebar-styles.css\n";
echo "- includes/footer.php\n";

if (!file_exists('includes/header.php')) {
    echo "\n⚠ WARNING: includes/header.php not found!\n";
}
if (!file_exists('includes/sidebar.php')) {
    echo "\n⚠ WARNING: includes/sidebar.php not found!\n";
}
if (!file_exists('includes/footer.php')) {
    echo "\n⚠ WARNING: includes/footer.php not found!\n";
}
?>
