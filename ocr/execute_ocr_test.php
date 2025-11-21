<?php
/**
 * Execute OCR Testing Process
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>";
echo "<html><head><title>Execute OCR Testing</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }";
echo ".container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }";
echo ".step { background: #e9ecef; padding: 15px; margin: 10px 0; border-radius: 5px; border-left: 4px solid #007bff; }";
echo ".success { color: #28a745; font-weight: bold; }";
echo ".error { color: #dc3545; font-weight: bold; }";
echo ".warning { color: #ffc107; font-weight: bold; }";
echo ".info { color: #17a2b8; font-weight: bold; }";
echo ".checklist { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0; }";
echo ".test-form { background: #e7f3ff; padding: 15px; border-radius: 5px; margin: 10px 0; }";
echo "pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; }";
echo "</style>";
echo "</head><body>";

echo "<div class='container'>";
echo "<h1>🧪 Execute OCR Testing Process</h1>";

// Check system status first
echo "<div class='step'>";
echo "<h2>📊 System Status Check</h2>";

$gdAvailable = extension_loaded('gd');
$tesseractAvailable = false;
$shellExecAvailable = function_exists('shell_exec') && !in_array('shell_exec', explode(',', ini_get('disable_functions')));

if ($shellExecAvailable) {
    $output = shell_exec('tesseract --version 2>&1');
    $tesseractAvailable = !empty($output) && strpos($output, 'tesseract') !== false;
}

echo "<p><strong>GD Extension:</strong> " . ($gdAvailable ? '✅ Available' : '⚠️ Not Available (Optional)') . "</p>";
echo "<p><strong>Tesseract OCR:</strong> " . ($tesseractAvailable ? '✅ Available' : '❌ Not Available') . "</p>";
echo "<p><strong>Shell Exec:</strong> " . ($shellExecAvailable ? '✅ Available' : '❌ Not Available') . "</p>";

if ($tesseractAvailable && $shellExecAvailable) {
    echo "<p class='success'>🎉 OCR System is ready for testing!</p>";
} else {
    echo "<p class='error'>❌ OCR System needs configuration before testing.</p>";
}
echo "</div>";

// Test execution steps
echo "<div class='step'>";
echo "<h2>🎯 Test Execution Steps</h2>";
echo "<p>Follow these steps to test your OCR system:</p>";
echo "</div>";

echo "<div class='test-form'>";
echo "<h3>📋 Step 1: Prepare Test Image</h3>";
echo "<ul>";
echo "<li>Take a photo of any ID (driver's license, passport, etc.)</li>";
echo "<li>Make sure text is clear and readable</li>";
echo "<li>Save as JPG, PNG, or GIF format</li>";
echo "<li>Keep file size under 5MB</li>";
echo "</ul>";
echo "</div>";

echo "<div class='test-form'>";
echo "<h3>📋 Step 2: Choose Test Form</h3>";
echo "<p>Select one of these forms to test:</p>";
echo "<ul>";
echo "<li><a href='../property_revision.php' target='_blank'><strong>Property Revision</strong></a> - Test ID validation in revision form</li>";
echo "<li><a href='../land_registration.php' target='_blank'><strong>Land Registration</strong></a> - Test ID validation in land registration</li>";
echo "<li><a href='../building_registration.php' target='_blank'><strong>Building Registration</strong></a> - Test ID validation in building registration</li>";
echo "</ul>";
echo "</div>";

echo "<div class='test-form'>";
echo "<h3>📋 Step 3: Execute OCR Test</h3>";
echo "<ol>";
echo "<li><strong>Open the chosen form</strong> in a new tab</li>";
echo "<li><strong>Fill in required fields</strong> (name, address, etc.)</li>";
echo "<li><strong>Scroll to ID Validation section</strong></li>";
echo "<li><strong>Upload your test image</strong></li>";
echo "<li><strong>Click 'Validate ID' button</strong></li>";
echo "<li><strong>Watch for OCR processing</strong></li>";
echo "<li><strong>Check validation results</strong></li>";
echo "</ol>";
echo "</div>";

echo "<div class='checklist'>";
echo "<h3>✅ Success Indicators to Look For:</h3>";
echo "<ul>";
echo "<li>✅ Image uploads successfully</li>";
echo "<li>✅ OCR processing indicator appears</li>";
echo "<li>✅ Text is extracted from the image</li>";
echo "<li>✅ Validation shows 'ID Validated Successfully!'</li>";
echo "<li>✅ Form allows you to proceed</li>";
echo "<li>✅ No stuck 'Loading forecast...' messages</li>";
echo "</ul>";
echo "</div>";

echo "<div class='checklist'>";
echo "<h3>❌ Failure Indicators to Watch For:</h3>";
echo "<ul>";
echo "<li>❌ 'ID Validation Failed!' message</li>";
echo "<li>❌ Stuck on 'Loading forecast...'</li>";
echo "<li>❌ No text extracted from image</li>";
echo "<li>❌ Form doesn't allow progression</li>";
echo "<li>❌ Image upload fails</li>";
echo "</ul>";
echo "</div>";

echo "<div class='step'>";
echo "<h2>🔍 Detailed Testing Process</h2>";
echo "<h3>Property Revision Form Testing:</h3>";
echo "<ol>";
echo "<li>Go to <a href='../property_revision.php' target='_blank'>property_revision.php</a></li>";
echo "<li>Fill in owner information</li>";
echo "<li>Scroll to 'ID Validation' section</li>";
echo "<li>Upload ID image</li>";
echo "<li>Click 'Validate ID' button</li>";
echo "<li>Watch for OCR processing</li>";
echo "<li>Check validation results</li>";
echo "</ol>";

echo "<h3>Land Registration Form Testing:</h3>";
echo "<ol>";
echo "<li>Go to <a href='../land_registration.php' target='_blank'>land_registration.php</a></li>";
echo "<li>Fill in property details</li>";
echo "<li>Find 'ID Validation' section</li>";
echo "<li>Upload ID image</li>";
echo "<li>Click 'Validate ID' button</li>";
echo "<li>Verify OCR processing</li>";
echo "<li>Check validation results</li>";
echo "</ol>";

echo "<h3>Building Registration Form Testing:</h3>";
echo "<ol>";
echo "<li>Go to <a href='../building_registration.php' target='_blank'>building_registration.php</a></li>";
echo "<li>Fill in building information</li>";
echo "<li>Locate 'ID Validation' section</li>";
echo "<li>Upload ID image</li>";
echo "<li>Click 'Validate ID' button</li>";
echo "<li>Monitor OCR processing</li>";
echo "<li>Confirm validation results</li>";
echo "</ol>";
echo "</div>";

echo "<div class='step'>";
echo "<h2>📊 Test Results Documentation</h2>";
echo "<p>Document your test results:</p>";
echo "<div class='checklist'>";
echo "<h4>Test Checklist:</h4>";
echo "<input type='checkbox'> Test image prepared<br>";
echo "<input type='checkbox'> Form opened successfully<br>";
echo "<input type='checkbox'> ID image uploaded<br>";
echo "<input type='checkbox'> OCR processing started<br>";
echo "<input type='checkbox'> Text extracted from image<br>";
echo "<input type='checkbox'> Validation completed<br>";
echo "<input type='checkbox'> Form allows progression<br>";
echo "<input type='checkbox'> No stuck loading messages<br>";
echo "</div>";
echo "</div>";

echo "<div class='step'>";
echo "<h2>🎯 Next Steps After Testing</h2>";
echo "<ul>";
echo "<li>Test with different image types (JPG, PNG, GIF)</li>";
echo "<li>Test with different image qualities</li>";
echo "<li>Test in all property forms</li>";
echo "<li>Verify database integration</li>";
echo "<li>Test fallback mode functionality</li>";
echo "</ul>";
echo "</div>";

echo "<div class='step'>";
echo "<h2>🔧 Troubleshooting</h2>";
echo "<h3>If OCR doesn't work:</h3>";
echo "<ul>";
echo "<li>Check if Tesseract is running</li>";
echo "<li>Verify image format and size</li>";
echo "<li>Check browser console for errors</li>";
echo "<li>Test with a clearer image</li>";
echo "</ul>";

echo "<h3>If validation fails:</h3>";
echo "<ul>";
echo "<li>Try a different image</li>";
echo "<li>Check if image text is clear</li>";
echo "<li>Verify form data matches ID</li>";
echo "<li>Test fallback mode</li>";
echo "</ul>";
echo "</div>";

echo "<div class='step'>";
echo "<h2>🎉 Success Criteria</h2>";
echo "<p>Your OCR system is working correctly if:</p>";
echo "<ul>";
echo "<li>✅ Images upload successfully</li>";
echo "<li>✅ OCR processes images</li>";
echo "<li>✅ Text is extracted from IDs</li>";
echo "<li>✅ Validation shows results</li>";
echo "<li>✅ Forms allow progression</li>";
echo "<li>✅ No stuck loading messages</li>";
echo "</ul>";
echo "<p class='success'>If all criteria are met, your OCR system is fully functional!</p>";
echo "</div>";

echo "</div>";
echo "</body></html>";
?>
