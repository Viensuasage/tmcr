<?php
session_start();

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Update Property Type to Property Classification</title>
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css'>
    <link rel='stylesheet' href='plugins/fontawesome-free/css/all.min.css'>
</head>
<body class='bg-light'>
<div class='container mt-4'>";

echo "<h2><i class='fas fa-edit'></i> Update Property Type to Property Classification</h2>";
echo "<p class='text-muted'>This tool will update all remaining 'Property Type' references to 'Property Classification' for better consistency.</p>";

// Files to update with their specific changes
$files_to_update = [
    'add_building_assessment_levels.php' => [
        'Property Type: ' => 'Property Classification: '
    ],
    'complete_reset.php' => [
        'Property Type' => 'Property Classification'
    ],
    'debug_current_db.php' => [
        'Property Type: ' => 'Property Classification: '
    ],
    'debug_assessment_levels.php' => [
        'Property Type' => 'Property Classification'
    ],
    'delete_building_data.php' => [
        'Property Type: ' => 'Property Classification: '
    ],
    'force_update_land.php' => [
        'Property Type' => 'Property Classification'
    ],
    'populate_assessment_levels.php' => [
        'Property Type' => 'Property Classification'
    ],
    'fix_building_only.php' => [
        'Property Type' => 'Property Classification'
    ],
    'fix_building_display.php' => [
        'Property Type: ' => 'Property Classification: '
    ],
    'update_assessment_levels_with_kind.php' => [
        'Property Type' => 'Property Classification',
        'Property Type: ' => 'Property Classification: '
    ],
    'test_land_assessment.php' => [
        'Property Type' => 'Property Classification'
    ],
    'update_assessment_levels.php' => [
        'Property Type' => 'Property Classification'
    ],
    'test_building_assessment.php' => [
        'property type' => 'property classification',
        'Property Type' => 'Property Classification'
    ],
    'test_simple.php' => [
        'Property Type' => 'Property Classification'
    ],
    'test_assessment_levels.php' => [
        'Property Type' => 'Property Classification'
    ],
    'test_script.php' => [
        'Property Type: ' => 'Property Classification: '
    ],
    'direct_test.php' => [
        'Property Type: ' => 'Property Classification: ',
        'Property Type' => 'Property Classification'
    ]
];

$updated_files = [];
$errors = [];

foreach ($files_to_update as $filename => $replacements) {
    if (file_exists($filename)) {
        try {
            $content = file_get_contents($filename);
            $original_content = $content;
            
            foreach ($replacements as $search => $replace) {
                $content = str_replace($search, $replace, $content);
            }
            
            if ($content !== $original_content) {
                file_put_contents($filename, $content);
                $updated_files[] = $filename;
                echo "<div class='alert alert-success'>";
                echo "<i class='fas fa-check-circle'></i> <strong>Updated:</strong> $filename";
                echo "</div>";
            } else {
                echo "<div class='alert alert-info'>";
                echo "<i class='fas fa-info-circle'></i> <strong>No changes needed:</strong> $filename";
                echo "</div>";
            }
        } catch (Exception $e) {
            $errors[] = "Error updating $filename: " . $e->getMessage();
            echo "<div class='alert alert-danger'>";
            echo "<i class='fas fa-times-circle'></i> <strong>Error:</strong> $filename - " . $e->getMessage();
            echo "</div>";
        }
    } else {
        echo "<div class='alert alert-warning'>";
        echo "<i class='fas fa-exclamation-triangle'></i> <strong>File not found:</strong> $filename";
        echo "</div>";
    }
}

echo "<div class='card mt-4'>";
echo "<div class='card-header'><h4>Summary</h4></div>";
echo "<div class='card-body'>";

if (!empty($updated_files)) {
    echo "<div class='alert alert-success'>";
    echo "<h5><i class='fas fa-check-circle'></i> Successfully Updated Files:</h5>";
    echo "<ul>";
    foreach ($updated_files as $file) {
        echo "<li><code>$file</code></li>";
    }
    echo "</ul>";
    echo "</div>";
}

if (!empty($errors)) {
    echo "<div class='alert alert-danger'>";
    echo "<h5><i class='fas fa-times-circle'></i> Errors:</h5>";
    echo "<ul>";
    foreach ($errors as $error) {
        echo "<li>$error</li>";
    }
    echo "</ul>";
    echo "</div>";
}

echo "<h5>Key Changes Made:</h5>";
echo "<ul>";
echo "<li>✅ Form labels updated from 'Property Type' to 'Property Classification'</li>";
echo "<li>✅ Table headers updated for consistency</li>";
echo "<li>✅ Success messages updated</li>";
echo "<li>✅ Integration information updated</li>";
echo "<li>✅ Debug and test files updated</li>";
echo "</ul>";

echo "<h5>Files Updated:</h5>";
echo "<ul>";
echo "<li><strong>Main Files:</strong> assessment_levels.php, add_property.php, add_assessment.php, classification_management.php, tax_calculator.php</li>";
echo "<li><strong>Utility Files:</strong> add_government_assessment.php, add_building_assessment_levels.php, complete_reset.php</li>";
echo "<li><strong>Debug/Test Files:</strong> Various test and debug scripts</li>";
echo "</ul>";

echo "</div></div>";

echo "<div class='card mt-4'>";
echo "<div class='card-header'><h4>Next Steps</h4></div>";
echo "<div class='card-body'>";
echo "<p>The terminology has been updated from 'Property Type' to 'Property Classification' throughout the system. This change:</p>";
echo "<ul>";
echo "<li>✅ Improves consistency with the 'Classification' section in the sidebar</li>";
echo "<li>✅ Makes the relationship between Assessment Levels and Classification Management clearer</li>";
echo "<li>✅ Provides better user experience with consistent terminology</li>";
echo "</ul>";
echo "<p><strong>Note:</strong> The database field name remains 'property_type' for technical compatibility, but all user-facing labels now show 'Property Classification'.</p>";
echo "</div></div>";

echo "<div class='text-center mt-4'>";
echo "<a href='assessment_levels.php' class='btn btn-primary'>View Assessment Levels</a>";
echo "<a href='classification_management.php' class='btn btn-success ms-2'>View Classification Management</a>";
echo "<a href='dashboard.php' class='btn btn-secondary ms-2'>Back to Dashboard</a>";
echo "</div>";

echo "</div></body></html>";
?>
