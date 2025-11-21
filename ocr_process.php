<?php
header('Content-Type: application/json');
require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

if (!isset($_POST['action']) || $_POST['action'] !== 'ocr_extract') {
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
    exit;
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'No image uploaded']);
    exit;
}

try {
    // Get uploaded image
    $image = $_FILES['image'];
    $imagePath = $image['tmp_name'];
    $imageType = $image['type'];
    
    // Validate image type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    if (!in_array($imageType, $allowedTypes)) {
        echo json_encode(['success' => false, 'error' => 'Invalid image type. Please upload JPG, PNG, or GIF.']);
        exit;
    }
    
    // Simulate OCR processing (replace with actual OCR service)
    $extractedData = performOCRSimulation($imagePath);
    
    echo json_encode([
        'success' => true,
        'extracted_data' => $extractedData
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Processing error: ' . $e->getMessage()
    ]);
}

function performOCRSimulation($imagePath) {
    // This is a simulation - replace with actual OCR service like Google Vision API, Tesseract, etc.
    
    // Simulate processing delay
    usleep(500000); // 0.5 seconds
    
    // Generate realistic sample data based on common property documents
    $sampleData = [
        'tdn' => generateSampleTDN(),
        'pin' => generateSamplePIN(),
        'property_kind' => getRandomPropertyKind(),
        'classification' => getRandomClassification(),
        'unit_value' => generateSampleUnitValue(),
        'area' => generateSampleArea(),
        'raw_text' => generateSampleRawText()
    ];
    
    return $sampleData;
}

function generateSampleTDN() {
    $prefixes = ['2024', '2023', '2022'];
    $numbers = str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    $suffixes = str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    return $prefixes[array_rand($prefixes)] . '-' . $numbers . '-' . $suffixes;
}

function generateSamplePIN() {
    $numbers = str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
    $numbers2 = str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
    $numbers3 = str_pad(rand(100, 999), 3, '0', STR_PAD_LEFT);
    return $numbers . '-' . $numbers2 . '-' . $numbers3;
}

function getRandomPropertyKind() {
    $kinds = ['Land', 'Building', 'Machinery'];
    return $kinds[array_rand($kinds)];
}

function getRandomClassification() {
    $classifications = ['Residential', 'Commercial', 'Industrial', 'Agricultural', 'Special'];
    return $classifications[array_rand($classifications)];
}

function generateSampleUnitValue() {
    $values = [1500.00, 2000.00, 2500.00, 3000.00, 3500.00, 4000.00];
    return number_format($values[array_rand($values)], 2);
}

function generateSampleArea() {
    $areas = ['100.00', '150.50', '200.75', '250.25', '300.00', '500.50'];
    return $areas[array_rand($areas)];
}

function generateSampleRawText() {
    $sampleTexts = [
        "TAX DECLARATION\nProperty Identification Number: " . generateSamplePIN() . "\nTax Declaration Number: " . generateSampleTDN() . "\nProperty Kind: Land\nClassification: Residential\nArea: 150.50 sqm\nUnit Value: ₱2,500.00",
        
        "PROPERTY DOCUMENT\nPIN: " . generateSamplePIN() . "\nTDN: " . generateSampleTDN() . "\nOwner: Juan Dela Cruz\nProperty Type: Building\nClassification: Commercial\nArea: 200.75 sqm\nAssessment Value: ₱3,000.00",
        
        "ASSESSMENT RECORD\nProperty ID: " . generateSamplePIN() . "\nTax Dec No: " . generateSampleTDN() . "\nProperty Kind: Machinery\nClassification: Industrial\nArea: 100.00 sqm\nUnit Value: ₱4,000.00 per sqm"
    ];
    
    return $sampleTexts[array_rand($sampleTexts)];
}

// For actual OCR implementation, you would use services like:
// - Google Cloud Vision API
// - AWS Textract
// - Azure Computer Vision
// - Tesseract OCR
// - Adobe PDF Services API

/*
Example with Google Cloud Vision API:

function performActualOCR($imagePath) {
    $client = new Google\Cloud\Vision\VisionClient([
        'keyFilePath' => 'path/to/service-account-key.json'
    ]);
    
    $image = $client->image(file_get_contents($imagePath), ['TEXT_DETECTION']);
    $result = $client->annotate($image);
    
    $text = '';
    foreach ($result->text() as $textAnnotation) {
        $text .= $textAnnotation->description() . "\n";
    }
    
    return parseExtractedText($text);
}

function parseExtractedText($rawText) {
    // Parse the raw OCR text to extract specific fields
    $data = [];
    
    // Extract TDN
    if (preg_match('/TDN[:\s]*(\d{4}-\d{4}-\d{3})/i', $rawText, $matches)) {
        $data['tdn'] = $matches[1];
    }
    
    // Extract PIN
    if (preg_match('/PIN[:\s]*(\d{4}-\d{4}-\d{3})/i', $rawText, $matches)) {
        $data['pin'] = $matches[1];
    }
    
    // Extract Property Kind
    if (preg_match('/Property Kind[:\s]*([A-Za-z]+)/i', $rawText, $matches)) {
        $data['property_kind'] = ucfirst(strtolower($matches[1]));
    }
    
    // Extract Classification
    if (preg_match('/Classification[:\s]*([A-Za-z]+)/i', $rawText, $matches)) {
        $data['classification'] = ucfirst(strtolower($matches[1]));
    }
    
    // Extract Unit Value
    if (preg_match('/Unit Value[:\s]*₱?([0-9,]+\.?\d*)/i', $rawText, $matches)) {
        $data['unit_value'] = str_replace(',', '', $matches[1]);
    }
    
    // Extract Area
    if (preg_match('/Area[:\s]*([0-9,]+\.?\d*)\s*sqm/i', $rawText, $matches)) {
        $data['area'] = str_replace(',', '', $matches[1]);
    }
    
    $data['raw_text'] = $rawText;
    
    return $data;
}
*/
?>
