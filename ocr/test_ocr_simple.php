<?php
// Simple OCR test script
header('Content-Type: application/json');

try {
    // Test if Tesseract is available
    $tesseractAvailable = false;
    $tesseractVersion = '';
    $error = '';
    
    if (function_exists('shell_exec')) {
        $testCommand = 'tesseract --version 2>&1';
        $output = shell_exec($testCommand);
        
        if (!empty($output) && strpos($output, 'tesseract') !== false) {
            $tesseractAvailable = true;
            $tesseractVersion = trim($output);
        } else {
            $error = 'Tesseract not found in PATH';
        }
    } else {
        $error = 'shell_exec() not available';
    }
    
    // Test with a simple image if available
    $testImagePath = __DIR__ . '/test_image.jpg';
    $ocrResult = '';
    
    if ($tesseractAvailable && file_exists($testImagePath)) {
        $command = 'tesseract "' . $testImagePath . '" stdout -l eng -psm 6 2>&1';
        $ocrResult = shell_exec($command);
    }
    
    echo json_encode([
        'success' => true,
        'tesseract_available' => $tesseractAvailable,
        'tesseract_version' => $tesseractVersion,
        'error' => $error,
        'test_image_exists' => file_exists($testImagePath),
        'ocr_result' => $ocrResult,
        'php_version' => PHP_VERSION,
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
