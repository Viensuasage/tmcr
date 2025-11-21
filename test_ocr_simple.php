<?php
/**
 * Simple OCR endpoint test
 * This will help us test the OCR endpoint without complex debugging
 */

echo "<h2>Simple OCR Endpoint Test</h2>";

// Test 1: Check if OCR file exists
$ocrFile = __DIR__ . '/ocr/process_id.php';
echo "<h3>1. OCR File Check</h3>";
echo "OCR file path: " . $ocrFile . "<br>";
echo "OCR file exists: " . (file_exists($ocrFile) ? 'Yes' : 'No') . "<br>";
echo "OCR file readable: " . (is_readable($ocrFile) ? 'Yes' : 'No') . "<br>";

if (file_exists($ocrFile)) {
    echo "<h3>2. Testing OCR Endpoint</h3>";
    
    // Test the OCR endpoint directly
    echo "Testing OCR endpoint...<br>";
    
    // Simulate a GET request to the OCR endpoint
    $_SERVER['REQUEST_METHOD'] = 'GET';
    
    // Capture any output
    ob_start();
    try {
        include $ocrFile;
        $output = ob_get_clean();
        
        if (!empty($output)) {
            echo "✅ OCR endpoint executed successfully<br>";
            echo "Response:<br>";
            echo "<pre>" . htmlspecialchars($output) . "</pre>";
            
            // Try to decode as JSON
            $jsonData = json_decode($output, true);
            if ($jsonData && isset($jsonData['success'])) {
                echo "✅ Valid JSON response<br>";
                echo "Success: " . ($jsonData['success'] ? 'Yes' : 'No') . "<br>";
                if (isset($jsonData['debug'])) {
                    echo "Debug mode: Yes<br>";
                }
            } else {
                echo "⚠️ Response is not valid JSON<br>";
            }
        } else {
            echo "⚠️ No output from OCR endpoint<br>";
        }
        
    } catch (Exception $e) {
        ob_end_clean();
        echo "❌ OCR endpoint failed with exception: " . $e->getMessage() . "<br>";
        echo "Error details:<br>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    } catch (Error $e) {
        ob_end_clean();
        echo "❌ OCR endpoint failed with fatal error: " . $e->getMessage() . "<br>";
        echo "Error details:<br>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
} else {
    echo "❌ OCR file not found!<br>";
}

echo "<h3>3. PHP Error Check</h3>";
$errors = error_get_last();
if ($errors) {
    echo "Last PHP error:<br>";
    echo "<pre>" . print_r($errors, true) . "</pre>";
} else {
    echo "No PHP errors detected<br>";
}

echo "<h3>4. Server Information</h3>";
echo "PHP Version: " . PHP_VERSION . "<br>";
echo "Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "<br>";
echo "Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Unknown') . "<br>";

echo "<hr>";
echo "<p><strong>Instructions:</strong></p>";
echo "<ul>";
echo "<li>If you see 'Valid JSON response' with Success: Yes, the OCR endpoint is working</li>";
echo "<li>If you see any errors, those are the exact issues causing the 500 error</li>";
echo "<li>Check the error details to understand what needs to be fixed</li>";
echo "</ul>";
?>

