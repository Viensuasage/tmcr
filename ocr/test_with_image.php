<?php
/**
 * Test OCR with a sample image
 */

header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../db_connect.php';
    require_once __DIR__ . '/enhanced_ocr_processor.php';
    
    // Create a simple test image with text
    $testImagePath = sys_get_temp_dir() . '/ocr_test_image.jpg';
    
    // Check if we can create images (GD extension)
    if (!function_exists('imagecreatefromjpeg')) {
        echo json_encode([
            'success' => false,
            'error' => 'GD extension not available - cannot create test image',
            'recommendation' => 'Enable GD extension in PHP configuration'
        ]);
        exit;
    }
    
    // Create a simple test image
    $img = imagecreate(400, 100);
    $white = imagecolorallocate($img, 255, 255, 255);
    $black = imagecolorallocate($img, 0, 0, 0);
    
    // Fill background
    imagefill($img, 0, 0, $white);
    
    // Add text
    imagestring($img, 5, 50, 40, 'JOHN DOE', $black);
    
    // Save image
    imagejpeg($img, $testImagePath, 90);
    imagedestroy($img);
    
    // Test OCR processing
    $processor = new EnhancedOCRProcessor($pdo);
    $formData = [
        'current_full_name' => 'John Doe',
        'current_address' => '123 Main Street',
        'validation_mode' => 'current_only'
    ];
    
    $result = $processor->processID($testImagePath, $formData);
    
    // Clean up
    @unlink($testImagePath);
    
    echo json_encode([
        'success' => true,
        'test_image_created' => true,
        'ocr_result' => $result,
        'system_status' => $processor->getSystemStatus()
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ], JSON_PRETTY_PRINT);
}
?>
