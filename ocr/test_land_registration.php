<?php
/**
 * Test OCR in Land Registration Form
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>";
echo "<html><head><title>Test OCR in Land Registration</title>";
echo "<style>body{font-family:Arial,sans-serif;margin:20px;} .success{color:green;} .error{color:red;} .warning{color:orange;} .info{color:blue;} .step{background:#f0f8ff;padding:15px;margin:10px 0;border-radius:5px;} pre{background:#f5f5f5;padding:10px;border-radius:5px;}</style>";
echo "</head><body>";

echo "<h1>🧪 Test OCR in Land Registration Form</h1>";

echo "<div class='step'>";
echo "<h2>Step 1: Open Land Registration Form</h2>";
echo "<p>Go to: <a href='../land_registration.php' target='_blank'>land_registration.php</a></p>";
echo "<p>This form has OCR integration for ID validation.</p>";
echo "</div>";

echo "<div class='step'>";
echo "<h2>Step 2: Fill Form and Upload ID</h2>";
echo "<p>1. Fill in the required form fields</p>";
echo "<p>2. Scroll to the 'ID Validation' section</p>";
echo "<p>3. Upload a clear ID image</p>";
echo "<p>4. Click 'Validate ID' button</p>";
echo "</div>";

echo "<div class='step'>";
echo "<h2>Step 3: Test OCR Processing</h2>";
echo "<p>1. Watch for OCR processing indicator</p>";
echo "<p>2. Check if text is extracted from the ID</p>";
echo "<p>3. Verify validation results</p>";
echo "<p>4. Ensure form allows submission</p>";
echo "</div>";

echo "<h2>🔍 What to Look For:</h2>";
echo "<ul>";
echo "<li><strong>Image Preview:</strong> ID image shows in preview</li>";
echo "<li><strong>OCR Processing:</strong> Loading indicator appears</li>";
echo "<li><strong>Text Extraction:</strong> OCR extracts text from ID</li>";
echo "<li><strong>Validation Result:</strong> Success or failure message</li>";
echo "<li><strong>Form Submission:</strong> Can proceed with form</li>";
echo "</ul>";

echo "<h2>📋 Test Checklist:</h2>";
echo "<input type='checkbox'> Form loads correctly<br>";
echo "<input type='checkbox'> ID image uploads<br>";
echo "<input type='checkbox'> OCR processes image<br>";
echo "<input type='checkbox'> Validation shows results<br>";
echo "<input type='checkbox'> Form submission works<br>";

echo "</body></html>";
?>
