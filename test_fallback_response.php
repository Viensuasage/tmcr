<?php
// Test the exact fallback response
require_once 'config/database.php';

echo "<h2>Testing Fallback Response</h2>";

try {
    $pdo = new PDO($dsn, $username, $password, $options);
    echo "<p>✅ Database connected successfully</p>";
    
    // Test the fallback response directly
    require_once 'ocr/process_id.php';
    
    $processor = new IDOCRProcessor();
    
    // Create a dummy image file
    $testImagePath = 'uploads/test_fallback.jpg';
    file_put_contents($testImagePath, 'dummy image content');
    
    $formData = [
        'validation_mode' => 'current_only',
        'current_full_name' => 'CANDELARIO, PAUL JOSHUA',
        'current_address' => 'Test Address',
        'current_tdn' => '123456789'
    ];
    
    echo "<h3>Testing Fallback Response:</h3>";
    echo "<p><strong>Form Data:</strong></p>";
    echo "<pre>" . print_r($formData, true) . "</pre>";
    
    // Call the processID method
    $result = $processor->processID($testImagePath, $formData);
    
    echo "<p><strong>Result:</strong></p>";
    echo "<pre>" . print_r($result, true) . "</pre>";
    
    // Test the JSON response
    $jsonResponse = json_encode($result);
    echo "<p><strong>JSON Response:</strong></p>";
    echo "<pre>" . htmlspecialchars($jsonResponse) . "</pre>";
    
    // Parse the response like the frontend would
    $parsed = json_decode($jsonResponse, true);
    if ($parsed) {
        echo "<h3>Parsed Response Analysis:</h3>";
        echo "<p><strong>Success:</strong> " . ($parsed['success'] ? 'YES' : 'NO') . "</p>";
        
        if (isset($parsed['validation'])) {
            $validation = $parsed['validation'];
            echo "<p><strong>Current Owner Match:</strong> " . ($validation['current_owner_match'] ? 'YES' : 'NO') . "</p>";
            echo "<p><strong>New Owner Match:</strong> " . ($validation['new_info_match'] ? 'YES' : 'NO') . "</p>";
            echo "<p><strong>Maintain Record Match:</strong> " . ($validation['maintain_record_match'] ? 'YES' : 'NO') . "</p>";
            echo "<p><strong>Overall Match:</strong> " . ($validation['overall_match'] ? 'YES' : 'NO') . "</p>";
            echo "<p><strong>Fallback Mode:</strong> " . (isset($validation['debug_info']['fallback_mode']) && $validation['debug_info']['fallback_mode'] ? 'YES' : 'NO') . "</p>";
            
            // Test the frontend logic
            $isCurrentOwnerMatch = $validation['current_owner_match'] === true;
            $isNewOwnerMatch = $validation['new_info_match'] === true || $validation['maintain_record_match'] === true;
            
            echo "<h3>Frontend Logic Test:</h3>";
            echo "<p><strong>isCurrentOwnerMatch:</strong> " . ($isCurrentOwnerMatch ? 'TRUE' : 'FALSE') . "</p>";
            echo "<p><strong>isNewOwnerMatch:</strong> " . ($isNewOwnerMatch ? 'TRUE' : 'FALSE') . "</p>";
            echo "<p><strong>Should Pass:</strong> " . (($isCurrentOwnerMatch || $isNewOwnerMatch) ? '✅ YES' : '❌ NO') . "</p>";
        }
        
        if (isset($parsed['warning'])) {
            echo "<p><strong>Warning:</strong> " . htmlspecialchars($parsed['warning']) . "</p>";
        }
        
        if (isset($parsed['fallback_mode'])) {
            echo "<p><strong>Fallback Mode Flag:</strong> " . ($parsed['fallback_mode'] ? 'YES' : 'NO') . "</p>";
        }
    }
    
    // Clean up
    if (file_exists($testImagePath)) {
        unlink($testImagePath);
    }
    
} catch (PDOException $e) {
    echo "<p>❌ Database connection failed: " . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

