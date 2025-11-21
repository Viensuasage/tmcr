<?php
/**
 * Test OCR in Building Registration Form
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>";
echo "<html><head><title>Test OCR in Building Registration</title>";
echo "<style>body{font-family:Arial,sans-serif;margin:20px;} .success{color:green;} .error{color:red;} .warning{color:orange;} .info{color:blue;} .step{background:#f0f8ff;padding:15px;margin:10px 0;border-radius:5px;} pre{background:#f5f5f5;padding:10px;border-radius:5px;}</style>";
echo "</head><body>";

echo "<h1>🧪 Test OCR in Building Registration Form</h1>";

echo "<div class='step'>";
echo "<h2>Step 1: Open Building Registration Form</h2>";
echo "<p>Go to: <a href='../building_registration.php' target='_blank'>building_registration.php</a></p>";
echo "<p>This form has OCR integration for ID validation.</p>";
echo "</div>";

echo "<div class='step'>";
echo "<h2>Step 2: Test ID Validation</h2>";
echo "<p>1. Fill in the building registration form</p>";
echo "<p>2. Find the 'ID Validation' section</p>";
echo "<p>3. Upload a clear ID image</p>";
echo "<p>4. Click 'Validate ID' button</p>";
echo "</div>";

echo "<div class='step'>";
echo "<h2>Step 3: Verify OCR Results</h2>";
echo "<p>1. Check if OCR processes the image</p>";
echo "<p>2. Verify text extraction works</p>";
echo "<p>3. Confirm validation results</p>";
echo "<p>4. Test form submission</p>";
echo "</div>";

echo "<h2>📋 Test Checklist:</h2>";
echo "<input type='checkbox'> Form loads correctly<br>";
echo "<input type='checkbox'> ID image uploads<br>";
echo "<input type='checkbox'> OCR processes image<br>";
echo "<input type='checkbox'> Validation shows results<br>";
echo "<input type='checkbox'> Form submission works<br>";

echo "</body></html>";
?>
