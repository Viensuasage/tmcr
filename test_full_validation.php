<?php
// Complete test of the validation process
require_once 'config/database.php';

echo "<h2>Complete ID Validation Test</h2>";

try {
    $pdo = new PDO($dsn, $username, $password, $options);
    echo "<p>✅ Database connected successfully</p>";
    
    // Test the actual validation process
    echo "<h3>1. Testing OCR Processor</h3>";
    require_once 'ocr/process_id.php';
    
    $processor = new IDOCRProcessor();
    
    // Simulate the exact data that would be sent from the form
    $formData = [
        'validation_mode' => 'current_only',
        'current_full_name' => 'CANDELARIO, PAUL JOSHUA', // This is what should be sent
        'current_address' => 'Test Address',
        'current_tdn' => '123456789'
    ];
    
    // Simulate OCR extracted data (what we expect from the ID)
    $idData = [
        'name' => 'CANDELARIO, PAUL JOSHUA',
        'address' => 'BLK 21 LOT 16 MARINA BAY SUBD, LAG-ASAN, CITY OF BAGO, NEGROS OCCIDENTAL, PHILIPPINES, 6101'
    ];
    
    echo "<h4>Form Data:</h4>";
    echo "<pre>" . print_r($formData, true) . "</pre>";
    
    echo "<h4>ID Data (OCR extracted):</h4>";
    echo "<pre>" . print_r($idData, true) . "</pre>";
    
    // Test the validation directly
    echo "<h3>2. Testing Direct Validation</h3>";
    
    // Use reflection to access private method for testing
    $reflection = new ReflectionClass($processor);
    $validateMethod = $reflection->getMethod('validateAgainstDatabase');
    $validateMethod->setAccessible(true);
    
    $result = $validateMethod->invoke($processor, $idData, $formData, 'Test OCR text');
    
    echo "<h4>Validation Result:</h4>";
    echo "<pre>" . print_r($result, true) . "</pre>";
    
    // Test name matching specifically
    echo "<h3>3. Testing Name Matching</h3>";
    
    $namesRoughMatchMethod = $reflection->getMethod('namesRoughMatch');
    $namesRoughMatchMethod->setAccessible(true);
    
    $idName = 'CANDELARIO, PAUL JOSHUA';
    $dbName = 'CANDELARIO, PAUL JOSHUA';
    
    $match = $namesRoughMatchMethod->invoke($processor, $idName, $dbName);
    echo "<p><strong>ID Name:</strong> '$idName'</p>";
    echo "<p><strong>DB Name:</strong> '$dbName'</p>";
    echo "<p><strong>Match Result:</strong> " . ($match ? "✅ YES" : "❌ NO") . "</p>";
    
    // Test with different variations
    $testVariations = [
        'PAUL JOSHUA CANDELARIO',
        'CANDELARIO PAUL JOSHUA',
        'Paul Joshua Candelario',
        'Candelario, Paul Joshua',
        'CANDELARIO, PAUL J.',
        'Paul J. Candelario'
    ];
    
    echo "<h4>Testing Variations:</h4>";
    foreach ($testVariations as $variation) {
        $match = $namesRoughMatchMethod->invoke($processor, $idName, $variation);
        echo "<p><strong>'$variation':</strong> " . ($match ? "✅ YES" : "❌ NO") . "</p>";
    }
    
    // Test the actual OCR endpoint
    echo "<h3>4. Testing OCR Endpoint</h3>";
    
    // Create a test image file (dummy)
    $testImagePath = 'uploads/test_id.jpg';
    if (!file_exists($testImagePath)) {
        // Create a dummy file for testing
        file_put_contents($testImagePath, 'dummy image content');
    }
    
    // Simulate the POST request to OCR endpoint
    $_POST = [
        'validation_mode' => 'current_only',
        'current_full_name' => 'CANDELARIO, PAUL JOSHUA',
        'current_address' => 'Test Address',
        'current_tdn' => '123456789'
    ];
    
    $_FILES = [
        'id_image' => [
            'name' => 'test_id.jpg',
            'type' => 'image/jpeg',
            'tmp_name' => $testImagePath,
            'error' => 0,
            'size' => 1000
        ]
    ];
    
    echo "<h4>Simulating OCR Request:</h4>";
    echo "<p><strong>POST Data:</strong></p>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    echo "<p><strong>FILES Data:</strong></p>";
    echo "<pre>" . print_r($_FILES, true) . "</pre>";
    
    // Capture output from OCR endpoint
    ob_start();
    include 'ocr/process_id.php';
    $ocrOutput = ob_get_clean();
    
    echo "<h4>OCR Endpoint Response:</h4>";
    echo "<pre>" . htmlspecialchars($ocrOutput) . "</pre>";
    
    // Parse JSON response
    $response = json_decode($ocrOutput, true);
    if ($response) {
        echo "<h4>Parsed Response:</h4>";
        echo "<pre>" . print_r($response, true) . "</pre>";
    }
    
} catch (PDOException $e) {
    echo "<p>❌ Database connection failed: " . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

