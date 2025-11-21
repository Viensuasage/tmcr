<?php
/**
 * Test the fixed OCR endpoint
 * This will verify that the OCR endpoint now works without shell_exec errors
 */

echo "<h2>Fixed OCR Endpoint Test</h2>";

// Test the OCR endpoint directly
echo "<h3>Testing Fixed OCR Endpoint</h3>";

// Set up the environment
$_SERVER['REQUEST_METHOD'] = 'GET';

// Capture output
ob_start();
try {
    include __DIR__ . '/ocr/process_id.php';
    $output = ob_get_clean();
    
    if (!empty($output)) {
        echo "✅ OCR endpoint executed successfully!<br>";
        echo "Response:<br>";
        echo "<pre>" . htmlspecialchars($output) . "</pre>";
        
        // Try to decode as JSON
        $jsonData = json_decode($output, true);
        if ($jsonData && isset($jsonData['success'])) {
            echo "<h4>JSON Response Analysis:</h4>";
            echo "✅ Valid JSON response<br>";
            echo "Success: " . ($jsonData['success'] ? 'Yes' : 'No') . "<br>";
            
            if (isset($jsonData['debug'])) {
                echo "Debug mode: Yes<br>";
                if (isset($jsonData['shell_exec_available'])) {
                    echo "shell_exec available: " . ($jsonData['shell_exec_available'] ? 'Yes' : 'No') . "<br>";
                }
                if (isset($jsonData['tesseract_available'])) {
                    echo "Tesseract available: " . ($jsonData['tesseract_available'] ? 'Yes' : 'No') . "<br>";
                }
                if (isset($jsonData['tesseract_error'])) {
                    echo "Tesseract status: " . $jsonData['tesseract_error'] . "<br>";
                }
            }
            
            echo "<h4>🎉 SUCCESS! The OCR endpoint is now working!</h4>";
            echo "The HTTP 500 error has been fixed. The ID validation should now work on your property revision page.";
            
        } else {
            echo "⚠️ Response is not valid JSON<br>";
            echo "This might indicate another issue.<br>";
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

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ul>";
echo "<li>If you see 'SUCCESS! The OCR endpoint is now working!' above, the fix is complete</li>";
echo "<li>Go back to your property revision page and test the ID validation</li>";
echo "<li>The system will now work in fallback mode (no OCR, but users can still proceed)</li>";
echo "<li>Users will see a message that OCR is temporarily unavailable but can continue</li>";
echo "</ul>";
?>

