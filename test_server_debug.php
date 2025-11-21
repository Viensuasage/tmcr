<?php
/**
 * Server Debug Test Script
 * Upload this to your online server to diagnose the 500 error
 */

echo "<h2>Server Debug Information</h2>";

// Test 1: Basic PHP info
echo "<h3>1. PHP Information</h3>";
echo "PHP Version: " . PHP_VERSION . "<br>";
echo "Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "<br>";
echo "Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Unknown') . "<br>";
echo "Script Path: " . __FILE__ . "<br>";

// Test 2: File permissions
echo "<h3>2. File Permissions</h3>";
$currentDir = __DIR__;
echo "Current Directory: " . $currentDir . "<br>";
echo "Current Directory Writable: " . (is_writable($currentDir) ? 'Yes' : 'No') . "<br>";

$uploadDir = __DIR__ . '/uploads/';
echo "Upload Directory: " . $uploadDir . "<br>";
echo "Upload Directory Exists: " . (is_dir($uploadDir) ? 'Yes' : 'No') . "<br>";
echo "Upload Directory Writable: " . (is_writable($uploadDir) ? 'Yes' : 'No') . "<br>";

// Test 3: Database connection
echo "<h3>3. Database Connection</h3>";
try {
    require_once __DIR__ . '/db_connect.php';
    if (isset($pdo) && $pdo !== null) {
        echo "✅ Database connection successful<br>";
        echo "PDO Driver: " . $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) . "<br>";
    } else {
        echo "❌ Database connection failed<br>";
    }
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test 4: OCR endpoint test
echo "<h3>4. OCR Endpoint Test</h3>";
$baseUrl = 'http://' . $_SERVER['HTTP_HOST'];
$scriptDir = dirname($_SERVER['REQUEST_URI']);
// Remove double slashes
$ocrUrl = rtrim($baseUrl, '/') . '/' . ltrim($scriptDir, '/') . '/ocr/process_id.php';
$ocrUrl = preg_replace('#/+#', '/', str_replace('http://', 'http://', $ocrUrl));
echo "OCR URL: " . $ocrUrl . "<br>";

$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 10
    ]
]);

// Test if OCR file exists first
$ocrFilePath = __DIR__ . '/ocr/process_id.php';
echo "OCR File Path: " . $ocrFilePath . "<br>";
echo "OCR File Exists: " . (file_exists($ocrFilePath) ? 'Yes' : 'No') . "<br>";
echo "OCR File Readable: " . (is_readable($ocrFilePath) ? 'Yes' : 'No') . "<br>";

if (file_exists($ocrFilePath)) {
    // Test direct include to see what error occurs
    echo "<h4>Testing Direct Include:</h4>";
    ob_start();
    try {
        include_once $ocrFilePath;
        $output = ob_get_clean();
        echo "✅ Direct include successful<br>";
        if (!empty($output)) {
            echo "Output: " . htmlspecialchars($output) . "<br>";
        }
    } catch (Exception $e) {
        ob_end_clean();
        echo "❌ Direct include failed: " . $e->getMessage() . "<br>";
    }
}

$response = @file_get_contents($ocrUrl, false, $context);
if ($response !== false) {
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        echo "✅ OCR endpoint accessible<br>";
        echo "Debug info: " . print_r($data, true) . "<br>";
    } else {
        echo "❌ OCR endpoint returned invalid data<br>";
        echo "Response: " . htmlspecialchars($response) . "<br>";
    }
} else {
    echo "❌ OCR endpoint not accessible<br>";
    echo "Error: " . error_get_last()['message'] . "<br>";
}

// Test 5: File upload test
echo "<h3>5. File Upload Test</h3>";
echo "<form method='post' enctype='multipart/form-data'>";
echo "<input type='file' name='test_file' accept='image/*'>";
echo "<input type='submit' value='Test Upload'>";
echo "</form>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['test_file'])) {
    echo "<h4>Upload Test Results:</h4>";
    echo "File name: " . $_FILES['test_file']['name'] . "<br>";
    echo "File size: " . $_FILES['test_file']['size'] . " bytes<br>";
    echo "File type: " . $_FILES['test_file']['type'] . "<br>";
    echo "Upload error: " . $_FILES['test_file']['error'] . "<br>";
    
    if ($_FILES['test_file']['error'] === UPLOAD_ERR_OK) {
        $uploadPath = $uploadDir . 'test_' . time() . '_' . $_FILES['test_file']['name'];
        if (move_uploaded_file($_FILES['test_file']['tmp_name'], $uploadPath)) {
            echo "✅ File upload successful<br>";
            echo "Saved to: " . $uploadPath . "<br>";
        } else {
            echo "❌ File upload failed<br>";
        }
    }
}

// Test 6: Error log location
echo "<h3>6. Error Log Information</h3>";
echo "Error Log Path: " . ini_get('error_log') . "<br>";
echo "Log Errors: " . (ini_get('log_errors') ? 'Enabled' : 'Disabled') . "<br>";
echo "Display Errors: " . (ini_get('display_errors') ? 'Enabled' : 'Disabled') . "<br>";

// Test 7: Memory and execution limits
echo "<h3>7. Server Limits</h3>";
echo "Memory Limit: " . ini_get('memory_limit') . "<br>";
echo "Max Execution Time: " . ini_get('max_execution_time') . "<br>";
echo "Upload Max Filesize: " . ini_get('upload_max_filesize') . "<br>";
echo "Post Max Size: " . ini_get('post_max_size') . "<br>";

echo "<hr>";
echo "<p><strong>Instructions:</strong></p>";
echo "<ul>";
echo "<li>Check the OCR endpoint test results above</li>";
echo "<li>If database connection fails, check your db_connect.php file</li>";
echo "<li>If upload directory is not writable, change permissions to 755 or 777</li>";
echo "<li>Check your server's error logs for more detailed error messages</li>";
echo "</ul>";
?>
