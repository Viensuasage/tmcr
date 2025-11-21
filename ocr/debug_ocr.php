<?php
// Debug OCR processing
header('Content-Type: application/json');

try {
    // Test if we can create the processor
    require_once __DIR__ . '/../db_connect.php';
    require_once __DIR__ . '/process_id.php';
    
    $processor = new IDOCRProcessor($pdo);
    
    // Test with a simple image if available
    $testImagePath = __DIR__ . '/test_image.jpg';
    $hasTestImage = file_exists($testImagePath);
    
    $result = [
        'success' => true,
        'processor_created' => true,
        'test_image_exists' => $hasTestImage,
        'test_image_path' => $testImagePath,
        'php_version' => PHP_VERSION,
        'shell_exec_available' => function_exists('shell_exec'),
        'tesseract_available' => false
    ];
    
    // Test Tesseract
    if (function_exists('shell_exec')) {
        $testCommand = 'tesseract --version 2>&1';
        $output = shell_exec($testCommand);
        if (!empty($output) && strpos($output, 'tesseract') !== false) {
            $result['tesseract_available'] = true;
            $result['tesseract_version'] = trim($output);
        }
    }
    
    // Test OCR processing if we have a test image
    if ($hasTestImage) {
        $formData = [
            'current_full_name' => 'Test User',
            'current_address' => 'Test Address'
        ];
        
        $ocrResult = $processor->processID($testImagePath, $formData);
        $result['ocr_test_result'] = $ocrResult;
    }
    
    echo json_encode($result, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ], JSON_PRETTY_PRINT);
}
?>
