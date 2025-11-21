<?php
/**
 * Sidebar Migration Verification Script
 * This script checks which files are using the centralized sidebar system
 */

// All files to check
$files_to_check = [
    // Management Files
    'owner_management.php',
    'property_management.php',
    'assessment_management.php',
    'classification_management.php',
    
    // Add/Edit Files
    'add_owner.php',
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
    
    // Dashboard
    'dashboard.php',
    'operator_dashboard.php',
    'gis_map.php'
];

echo "=== Sidebar Migration Verification ===\n\n";

$migrated_files = [];
$not_migrated_files = [];
$missing_files = [];

foreach ($files_to_check as $filename) {
    if (file_exists($filename)) {
        $content = file_get_contents($filename);
        
        // Check if using centralized system
        if (strpos($content, 'includes/header.php') !== false && 
            strpos($content, 'includes/sidebar.php') !== false && 
            strpos($content, 'includes/footer.php') !== false) {
            $migrated_files[] = $filename;
        } else {
            $not_migrated_files[] = $filename;
        }
    } else {
        $missing_files[] = $filename;
    }
}

echo "✅ MIGRATED FILES (" . count($migrated_files) . "):\n";
foreach ($migrated_files as $file) {
    echo "  ✓ $file\n";
}

echo "\n❌ NOT MIGRATED FILES (" . count($not_migrated_files) . "):\n";
foreach ($not_migrated_files as $file) {
    echo "  ✗ $file\n";
}

if (count($missing_files) > 0) {
    echo "\n⚠ MISSING FILES (" . count($missing_files) . "):\n";
    foreach ($missing_files as $file) {
        echo "  ? $file\n";
    }
}

echo "\n=== SUMMARY ===\n";
echo "Total files checked: " . count($files_to_check) . "\n";
echo "Migrated: " . count($migrated_files) . "\n";
echo "Not migrated: " . count($not_migrated_files) . "\n";
echo "Missing: " . count($missing_files) . "\n";

$percentage = count($files_to_check) > 0 ? round((count($migrated_files) / count($files_to_check)) * 100, 1) : 0;
echo "Migration progress: $percentage%\n";

if (count($not_migrated_files) > 0) {
    echo "\n=== TO MIGRATE REMAINING FILES ===\n";
    echo "Run: php migrate_all_files.php\n";
}

echo "\n=== CENTRALIZED FILES STATUS ===\n";
$centralized_files = [
    'includes/header.php',
    'includes/sidebar.php',
    'includes/sidebar-styles.css',
    'includes/footer.php'
];

foreach ($centralized_files as $file) {
    if (file_exists($file)) {
        echo "  ✓ $file\n";
    } else {
        echo "  ✗ $file (MISSING)\n";
    }
}

echo "\n=== RECOMMENDATIONS ===\n";
if (count($not_migrated_files) > 0) {
    echo "1. Run the migration script to migrate remaining files\n";
    echo "2. Test migrated files to ensure they work correctly\n";
} else {
    echo "1. All files are using the centralized sidebar system! 🎉\n";
    echo "2. Test a few pages to ensure everything works correctly\n";
}

echo "3. The sidebar will now look exactly the same across all modules\n";
echo "4. Any changes to the sidebar only need to be made in includes/sidebar.php\n";
?>
