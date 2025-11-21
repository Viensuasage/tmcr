<?php
// Start output buffering immediately to catch any unexpected output
if (!ob_get_level()) {
    ob_start();
}

// Set headers and error reporting FIRST
// Use @ to suppress any errors if headers already sent
@header('Content-Type: application/json');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
// Show all errors for debugging, but log them instead of displaying
error_reporting(E_ALL);

// Increase memory limit to handle large OCR text processing
// Also set execution time limit for long operations
ini_set('memory_limit', '1024M');
set_time_limit(120); // 2 minutes max execution time

// Set up error handler to catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== NULL && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        if (ob_get_level() > 0) ob_clean();
        error_log("Fatal PHP Error: " . $error['message'] . " in " . $error['file'] . " on line " . $error['line']);
        @header('Content-Type: application/json', true, 500);
        echo json_encode([
            'success' => false,
            'error' => 'System error occurred. Please try again.',
            'fallback_mode' => true,
            'validation' => [
                'name_match' => false,
                'address_match' => false,
                'overall_match' => false,
                'confidence' => 0
            ]
        ]);
        if (ob_get_level() > 0) ob_end_flush();
        exit;
    }
});

// Set exception handler
set_exception_handler(function($exception) {
    if (ob_get_level() > 0) ob_clean();
    error_log("Uncaught Exception: " . $exception->getMessage());
    error_log("Stack trace: " . $exception->getTraceAsString());
    @header('Content-Type: application/json', true, 500);
    echo json_encode([
        'success' => false,
        'error' => 'An unexpected error occurred. Please try again.',
        'fallback_mode' => true,
        'validation' => [
            'name_match' => false,
            'address_match' => false,
            'overall_match' => false,
            'confidence' => 0
        ]
    ]);
    if (ob_get_level() > 0) ob_end_flush();
    exit;
});

try {
    require_once __DIR__ . '/../db_connect.php';
    
    // Check if database connection is available
    if (!isset($pdo) || $pdo === null) {
        if (ob_get_level() > 0) ob_clean();
        echo json_encode(['success' => false, 'error' => 'Database connection not available']);
        if (ob_get_level() > 0) ob_end_flush();
        exit;
    }
    
    // Check if shell_exec is available (for online servers)
    $disableFunctions = ini_get('disable_functions');
    $shellExecAvailable = function_exists('shell_exec') && 
        (empty($disableFunctions) || !in_array('shell_exec', explode(',', $disableFunctions)));
    
    // Try to use enhanced OCR processor if available and shell_exec works
    if (file_exists(__DIR__ . '/enhanced_ocr_processor.php') && $shellExecAvailable) {
        require_once __DIR__ . '/enhanced_ocr_processor.php';
        $useEnhanced = true;
    } else {
        $useEnhanced = false;
    }
    
    // OCR.space API will be used as fallback in IDOCRProcessor when shell_exec is disabled
    $useAlternative = false;
} catch (Exception $e) {
    if (ob_get_level() > 0) ob_clean();
    error_log("Database connection error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]);
    if (ob_get_level() > 0) ob_end_flush();
    exit;
} catch (Throwable $e) {
    if (ob_get_level() > 0) ob_clean();
    error_log("Fatal database connection error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode(['success' => false, 'error' => 'System error during initialization']);
    if (ob_get_level() > 0) ob_end_flush();
    exit;
}

/**
 * Sanitize array for JSON encoding - ensure all strings are UTF-8 and safe
 * Standalone function for use outside class
 */
function sanitizeArrayForJson($data) {
    if (is_array($data)) {
        $sanitized = [];
        foreach ($data as $key => $value) {
            $sanitized[$key] = sanitizeArrayForJson($value);
        }
        return $sanitized;
    } elseif (is_string($data)) {
        // Convert to UTF-8 if mb_* functions are available
        if (function_exists('mb_check_encoding') && function_exists('mb_convert_encoding')) {
            if (!mb_check_encoding($data, 'UTF-8')) {
                $data = mb_convert_encoding($data, 'UTF-8', 'UTF-8');
            }
        } else {
            // Fallback: Use iconv if available, or basic sanitization
            if (function_exists('iconv')) {
                $data = @iconv('UTF-8', 'UTF-8//IGNORE', $data);
            }
        }
        // Remove control characters except newlines and tabs
        $data = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $data);
        return $data;
    } else {
        return $data;
    }
}

class IDOCRProcessor {
    private $pdo;
    private $tesseractPath;
    private $validationStrictness = 'strict'; // 'strict' or 'lenient'
    
    public function __construct($pdo) {
        if (!$pdo) {
            throw new Exception('Invalid PDO connection');
        }
        $this->pdo = $pdo;
        
        // Only try to find Tesseract if shell_exec is available
        if ($this->isShellExecAvailable()) {
            // Try different possible Tesseract paths for version 3.05
            $possiblePaths = [
                'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
                'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe',
                'C:\\Tesseract-OCR\\tesseract.exe',
                'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
                'tesseract', // If it's in PATH
                '/usr/bin/tesseract', // Linux
                '/usr/local/bin/tesseract' // macOS
            ];
            
            $this->tesseractPath = null;
            foreach ($possiblePaths as $path) {
                if ($this->isTesseractPathValid($path)) {
                    $this->tesseractPath = $path;
                    break;
                }
            }
        } else {
            // shell_exec not available, set tesseract path to null
            $this->tesseractPath = null;
            error_log("shell_exec() not available - OCR will use fallback mode");
        }
    }
    
    private function isTesseractPathValid($path) {
        // Only proceed if shell_exec is available
        if (!$this->isShellExecAvailable()) {
            return false;
        }
        
        if ($path === 'tesseract') {
            // Check if tesseract is in PATH
            $output = shell_exec('tesseract --version 2>&1');
            return !empty($output) && strpos($output, 'tesseract') !== false;
        }
        
        return file_exists($path);
    }
    
    public function processID($imagePath, $formData = []) {
        try {
            // Set validation strictness based on formData parameter
            // Default to 'strict' for building/land registration compatibility
            $this->validationStrictness = $formData['validation_strictness'] ?? 'strict';
            
            // Check if image file exists
            if (!file_exists($imagePath)) {
                throw new Exception("Image file not found: " . $imagePath);
            }
            
            // Extract text from ID image
            $extractedText = $this->extractTextFromImage($imagePath, $formData);
            error_log("OCR Text Extraction Complete - Length: " . strlen($extractedText));
            if (strlen($extractedText) > 0) {
                error_log("Extracted text preview: " . substr($extractedText, 0, 200));
            } else {
                error_log("WARNING: No text extracted from image - OCR may have failed");
            }
            
            // Parse extracted information
            $idData = $this->parseIDData($extractedText);
            error_log("Parsed ID data: " . json_encode($idData));
            
            // Check if OCR extracted any meaningful text at all
            $textQuality = strlen(trim($extractedText));
            
            error_log("OCR Quality Check - Extracted Name: '" . ($idData['name'] ?? 'empty') . 
                     "', Extracted Address: '" . ($idData['address'] ?? 'empty') . 
                     "', Total Text Length: " . $textQuality);
            
            // Only use fallback if OCR completely failed (no text extracted at all)
            // For online servers, be more lenient - accept even partial OCR results (50+ chars)
            if ($textQuality < 50) {
                error_log("⚠️ OCR completely failed - no text extracted (text length: $textQuality)");
                return $this->returnFallbackResponse($formData);
            }
            
            // Even if name/address parsing failed, we still have raw text for validation
            // This is important for online servers where OCR quality may vary
            error_log("✅ OCR extracted text (length: $textQuality) - proceeding with validation");
            
            // If name is still empty, try focused OCR region (only if shell_exec is available)
            if (empty($idData['name']) && $this->isShellExecAvailable()) {
                try {
                    $focused = $this->extractFocusedNameRegion($imagePath);
                    if (!empty($focused)) {
                        $focusedData = $this->parseIDData($focused);
                        if (!empty($focusedData['name'])) {
                            $idData['name'] = $focusedData['name'];
                        }
                    }
                } catch (Exception $e) {
                    error_log("Focused OCR region extraction failed: " . $e->getMessage());
                    // Continue without focused extraction
                }
            }
            
            // Validate ID data against form data (compare extracted with user input)
            try {
                $validation = $this->validateAgainstFormData($idData, $formData, $extractedText);
            } catch (Exception $e) {
                error_log("Validation Error: " . $e->getMessage());
                error_log("Stack trace: " . $e->getTraceAsString());
                // Return a safe fallback validation response that won't crash the system
                // For online servers, we want graceful degradation
                $validation = [
                    'name_match' => false,
                    'address_match' => false,
                    'overall_match' => false,
                    'confidence' => 0,
                    'validation_details' => [
                        'quality' => 'ERROR - Validation failed: ' . $e->getMessage()
                    ],
                    'debug_info' => [
                        'error' => $e->getMessage(),
                        'extracted_name' => $idData['name'] ?? 'N/A',
                        'extracted_address' => $idData['address'] ?? 'N/A',
                        'server_type' => 'online'
                    ]
                ];
            } catch (Throwable $e) {
                // Catch any PHP 7+ Throwable (fatal errors, etc.) for online servers
                error_log("Fatal Validation Error: " . $e->getMessage());
                $validation = [
                    'name_match' => false,
                    'address_match' => false,
                    'overall_match' => false,
                    'confidence' => 0,
                    'validation_details' => [
                        'quality' => 'FATAL_ERROR - System error occurred'
                    ],
                    'debug_info' => [
                        'error' => 'Fatal error during validation',
                        'server_type' => 'online'
                    ]
                ];
            }
            
            $result = [
                'success' => true,
                'extracted_data' => $idData,
                'validation' => $validation,
                'raw_text' => $extractedText
            ];
            
            error_log("Returning successful result: " . json_encode($result));
            return $result;
            
        } catch (Exception $e) {
            // If OCR fails, return fallback response
            error_log("OCR Exception: " . $e->getMessage());
            return $this->returnFallbackResponse($formData);
        }
    }
    
    /**
     * Return fallback response when OCR is not available
     */
    private function returnFallbackResponse($formData) {
        $validationMode = $formData['validation_mode'] ?? 'current_only';
        
        // Try to extract name from form data for better fallback
        $fallbackName = '';
        if (!empty($formData['current_full_name'])) {
            $fallbackName = $formData['current_full_name'];
        } elseif (!empty($formData['full_name'])) {
            $fallbackName = $formData['full_name'];
        }
        
        // STRICT: In fallback mode, we CANNOT validate the ID because OCR is not available
        // So we MUST fail validation - the ID cannot be verified without OCR
        $fallbackValidation = [
            'name_match' => false, // Cannot match without OCR
            'address_match' => false, // Cannot match without OCR
            'overall_match' => false, // MUST fail - no OCR means no validation possible
            'confidence' => 0, // Zero confidence - validation not performed
            'validation_details' => [
                'quality' => 'FALLBACK MODE - Server OCR not available, ID validation cannot be performed'
            ],
            'debug_info' => [
                'fallback_mode' => true,
                'extracted_name' => $fallbackName,
                'message' => 'OCR not available - ID validation failed because OCR is required to verify ID'
            ]
        ];
        
        $fallbackResult = [
            'success' => true, // Allow proceeding even without OCR
            'extracted_data' => [
                'name' => $fallbackName,
                'address' => $formData['current_address'] ?? '',
                'id_number' => 'N/A',
                'birth_date' => 'N/A'
            ],
            'validation' => $fallbackValidation,
            'raw_text' => 'Fallback mode - Server OCR not available',
            'warning' => 'OCR processing is not available on the server. Manual verification recommended.',
            'fallback_mode' => true
        ];
        
        error_log("Returning fallback result: " . json_encode($fallbackResult));
        return $fallbackResult;
    }
    
    private function extractTextFromImage($imagePath, $formData = []) {
        // Check if shell_exec is available
        if (!$this->isShellExecAvailable()) {
            error_log("shell_exec() not available on server - trying OCR.space API");
            return $this->extractTextWithOCRSpace($imagePath);
        }
        
        // Enhanced OCR options for better ID text extraction
        $opts = [
            '-l eng -psm 6 -c preserve_interword_spaces=1',  // Single text block
            '-l eng -psm 7 -c preserve_interword_spaces=1',  // Single text line
            '-l eng -psm 8 -c preserve_interword_spaces=1',  // Single word
            '-l eng -psm 13 -c preserve_interword_spaces=1', // Raw line
            '-l eng -psm 3 -c preserve_interword_spaces=1',  // Fully automatic
            '-l eng -psm 4 -c preserve_interword_spaces=1',  // Single column
            '-l eng -psm 5 -c preserve_interword_spaces=1'   // Single block
        ];

        // Try using PATH tesseract first
        foreach ($opts as $opt) {
            $command = 'tesseract "' . $imagePath . '" stdout ' . $opt . ' 2>&1';
            $out = shell_exec($command) ?? '';
            if ($this->isValidOcrText($out)) { 
                error_log("OCR Success with PATH tesseract: " . substr($out, 0, 100));
                return $out; 
            }
        }

        // Try with full path if available
        if ($this->tesseractPath && $this->tesseractPath !== 'tesseract') {
            foreach ($opts as $opt) {
                $command = '"' . $this->tesseractPath . '" "' . $imagePath . '" stdout ' . $opt . ' 2>&1';
                $out = shell_exec($command) ?? '';
                if ($this->isValidOcrText($out)) { 
                    error_log("OCR Success with full path tesseract: " . substr($out, 0, 100));
                    return $out; 
                }
            }
        }

        // Try alternative OCR approaches (only if shell_exec is available, otherwise skip)
        if ($this->isShellExecAvailable()) {
            try {
                $alternativeText = $this->tryAlternativeOCR($imagePath);
                if ($alternativeText) {
                    error_log("OCR Success with alternative method: " . substr($alternativeText, 0, 100));
                    return $alternativeText;
                }
            } catch (Exception $e) {
                error_log("Alternative OCR method failed: " . $e->getMessage());
                // Continue to OCR.space fallback
            }
        }

        // If all fails, try OCR.space API as final fallback
        error_log("Tesseract OCR failed - trying OCR.space API");
        $ocrSpaceText = $this->extractTextWithOCRSpace($imagePath);
        if (!empty($ocrSpaceText)) {
            error_log("OCR Success with OCR.space API: " . substr($ocrSpaceText, 0, 100));
            return $ocrSpaceText;
        }
        
        // If OCR.space also fails, return empty string (no mock data)
        error_log("All OCR methods failed - returning empty string");
        return '';
    }

    // Try focused OCR on lower portion (where names usually appear on student IDs)
    private function extractFocusedNameRegion($imagePath) {
        // Check if shell_exec is available
        if (!$this->isShellExecAvailable()) {
            return '';
        }
        
        if (!function_exists('imagecreatefromjpeg')) { return ''; }
        $ext = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
        try {
            if ($ext === 'png') { $img = imagecreatefrompng($imagePath); }
            else { $img = imagecreatefromjpeg($imagePath); }
            if (!$img) return '';
            $w = imagesx($img); $h = imagesy($img);
            // Crop bottom 45% where name lines often sit
            $y = (int)floor($h * 0.55); $ch = max(1, (int)floor($h * 0.45));
            $crop = imagecreatetruecolor($w, $ch);
            imagecopy($crop, $img, 0, 0, 0, $y, $w, $ch);
            $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ocr_name_' . uniqid() . '.jpg';
            imagejpeg($crop, $tmp, 92);
            imagedestroy($crop); imagedestroy($img);
            // Run OCR with uppercase whitelist
            $cmds = [
                'tesseract "' . $tmp . '" stdout -l eng -psm 7 -c tessedit_char_whitelist=ABCDEFGHIJKLMNOPQRSTUVWXYZ.\\ 2>&1',
                ($this->tesseractPath && $this->tesseractPath !== 'tesseract') ?
                    '"' . $this->tesseractPath . '" "' . $tmp . '" stdout -l eng -psm 7 -c tessedit_char_whitelist=ABCDEFGHIJKLMNOPQRSTUVWXYZ.\\ 2>&1' : null
            ];
            foreach ($cmds as $c) {
                if (!$c) continue;
                $out = shell_exec($c) ?? '';
                if ($this->isValidOcrText($out)) { @unlink($tmp); return $out; }
            }
            @unlink($tmp);
        } catch (\Throwable $e) { /* ignore */ }
        return '';
    }

    // Alternative OCR method using image preprocessing
    private function tryAlternativeOCR($imagePath) {
        if (!function_exists('imagecreatefromjpeg')) {
            return '';
        }
        
        try {
            // Load and preprocess image for better OCR
            $ext = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
            if ($ext === 'png') {
                $img = imagecreatefrompng($imagePath);
            } else {
                $img = imagecreatefromjpeg($imagePath);
            }
            
            if (!$img) return '';
            
            // Convert to grayscale and enhance contrast
            $width = imagesx($img);
            $height = imagesy($img);
            $gray = imagecreatetruecolor($width, $height);
            
            for ($x = 0; $x < $width; $x++) {
                for ($y = 0; $y < $height; $y++) {
                    $rgb = imagecolorat($img, $x, $y);
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;
                    
                    // Convert to grayscale
                    $grayValue = ($r + $g + $b) / 3;
                    
                    // Enhance contrast
                    $grayValue = $grayValue > 128 ? 255 : 0;
                    
                    $grayColor = imagecolorallocate($gray, $grayValue, $grayValue, $grayValue);
                    imagesetpixel($gray, $x, $y, $grayColor);
                }
            }
            
            // Save processed image
            $processedPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'processed_' . uniqid() . '.jpg';
            imagejpeg($gray, $processedPath, 95);
            imagedestroy($img);
            imagedestroy($gray);
            
            // Try OCR on processed image
            $opts = [
                '-l eng -psm 6',
                '-l eng -psm 7',
                '-l eng -psm 8',
                '-l eng -psm 3'
            ];
            
            foreach ($opts as $opt) {
                $command = 'tesseract "' . $processedPath . '" stdout ' . $opt . ' 2>&1';
                $out = shell_exec($command) ?? '';
                if ($this->isValidOcrText($out)) {
                    @unlink($processedPath);
                    return $out;
                }
            }
            
            @unlink($processedPath);
        } catch (Exception $e) {
            error_log("Alternative OCR failed: " . $e->getMessage());
        }
        
        return '';
    }

    private function isValidOcrText($text) {
        $t = strtolower(trim((string)$text));
        if ($t === '') return false;
        // Common failure messages from Windows when tesseract is missing
        if (strpos($t, 'not recognized as an internal or external command') !== false) return false;
        if (strpos($t, 'command not found') !== false) return false;
        // If the output is extremely short and contains the word 'tesseract', it's probably an error banner
        if (strpos($t, 'tesseract') !== false && strlen($t) < 40) return false;
        return true;
    }
    
    /**
     * Extract text using OCR.space API as fallback when Tesseract is not available
     */
    private function extractTextWithOCRSpace($imagePath) {
        // Check if cURL is available
        if (!function_exists('curl_init')) {
            error_log("OCR.space: cURL not available");
            return '';
        }
        
        // Check if file exists and is readable
        if (!file_exists($imagePath) || !is_readable($imagePath)) {
            error_log("OCR.space: Image file not accessible: " . $imagePath);
            return '';
        }
        
        // Check file size (OCR.space free tier has limits)
        $fileSize = filesize($imagePath);
        if ($fileSize > 1024000) { // 1MB limit for free tier
            error_log("OCR.space: File too large (" . round($fileSize/1024) . "KB), max 1MB");
            // Try to compress/resize if possible
            $imagePath = $this->compressImageForOCR($imagePath);
            if (!$imagePath) {
                return '';
            }
        }
        
        try {
            $curl = curl_init();
            
            // OCR.space API endpoint
            $url = 'https://api.ocr.space/parse/image';
            
            // Prepare the POST data - handle CURLFile compatibility
            $fileMimeType = mime_content_type($imagePath) ?: 'image/jpeg';
            $fileName = basename($imagePath);
            
            // Use CURLFile if available (PHP 5.5+), otherwise use @ syntax
            if (class_exists('CURLFile')) {
                $postData = [
                    'apikey' => 'K81888988988957', // Free API key
                    'language' => 'eng',
                    'isOverlayRequired' => 'false',
                    'file' => new CURLFile($imagePath, $fileMimeType, $fileName)
                ];
            } else {
                // Fallback for older PHP versions
                $postData = [
                    'apikey' => 'K81888988988957',
                    'language' => 'eng',
                    'isOverlayRequired' => 'false',
                    'file' => '@' . $imagePath . ';type=' . $fileMimeType
                ];
            }
            
            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postData,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => false, // For servers with SSL issues
                CURLOPT_SSL_VERIFYHOST => false, // For servers with SSL issues
                CURLOPT_USERAGENT => 'TMCR-OCR-Client/1.0',
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3
            ]);
            
            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curlError = curl_error($curl);
            $curlInfo = curl_getinfo($curl); // Get info before closing
            curl_close($curl);
            
            if ($curlError) {
                error_log("OCR.space cURL error: " . $curlError);
                error_log("OCR.space cURL info: " . json_encode($curlInfo));
                return '';
            }
            
            if ($httpCode !== 200) {
                error_log("OCR.space HTTP error: " . $httpCode);
                error_log("OCR.space response: " . substr($response, 0, 500)); // Log first 500 chars
                // For API rate limits or errors, return empty but log it
                if ($httpCode === 429) {
                    error_log("OCR.space: Rate limit exceeded - consider upgrading API key");
                } else if ($httpCode === 0) {
                    error_log("OCR.space: Connection failed - check firewall/network or SSL settings");
                }
                return '';
            }
            
            $data = json_decode($response, true);
            
            if (!$data || !isset($data['ParsedResults']) || empty($data['ParsedResults'])) {
                error_log("OCR.space: No parsed results in response");
                // Check for error messages in response
                if (isset($data['ErrorMessage'])) {
                    error_log("OCR.space Error: " . $data['ErrorMessage']);
                }
                return '';
            }
            
            $extractedText = '';
            foreach ($data['ParsedResults'] as $result) {
                if (isset($result['ParsedText'])) {
                    $extractedText .= $result['ParsedText'] . "\n";
                }
            }
            
            $extractedText = trim($extractedText);
            
            if (!empty($extractedText)) {
                error_log("OCR.space: Successfully extracted " . strlen($extractedText) . " characters");
                return $extractedText;
            } else {
                error_log("OCR.space: No text extracted from image");
                return '';
            }
            
        } catch (Exception $e) {
            error_log("OCR.space exception: " . $e->getMessage());
            return '';
        }
    }
    
    /**
     * Compress image if too large for OCR.space API (1MB limit)
     */
    private function compressImageForOCR($imagePath) {
        if (!function_exists('imagecreatefromjpeg') || !function_exists('imagejpeg')) {
            return null; // GD library not available
        }
        
        try {
            $ext = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
            $img = null;
            
            if ($ext === 'png') {
                $img = imagecreatefrompng($imagePath);
            } else {
                $img = imagecreatefromjpeg($imagePath);
            }
            
            if (!$img) {
                return null;
            }
            
            // Get dimensions
            $width = imagesx($img);
            $height = imagesy($img);
            
            // Calculate new dimensions (max 2000px on longest side)
            $maxDimension = 2000;
            if ($width > $height && $width > $maxDimension) {
                $newWidth = $maxDimension;
                $newHeight = intval(($height * $maxDimension) / $width);
            } elseif ($height > $maxDimension) {
                $newHeight = $maxDimension;
                $newWidth = intval(($width * $maxDimension) / $height);
            } else {
                $newWidth = $width;
                $newHeight = $height;
            }
            
            // Resize image
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            
            // Save compressed image
            $compressedPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ocr_compressed_' . uniqid() . '.jpg';
            imagejpeg($resized, $compressedPath, 85); // 85% quality
            
            imagedestroy($img);
            imagedestroy($resized);
            
            return $compressedPath;
        } catch (Exception $e) {
            error_log("Image compression failed: " . $e->getMessage());
            return null;
        }
    }
    
    private function isShellExecAvailable() {
        // Check if shell_exec function is available and not disabled
        if (!function_exists('shell_exec')) {
            return false;
        }
        
        // Check if shell_exec is in the disabled functions list
        $disabled = ini_get('disable_functions');
        if ($disabled && in_array('shell_exec', explode(',', $disabled))) {
            return false;
        }
        
        return true;
    }
    
    private function isTesseractAvailable() {
        // Check if shell_exec is available first
        if (!$this->isShellExecAvailable()) {
            return false;
        }
        
        // Check if we found a valid Tesseract path
        if (!$this->tesseractPath) {
            return false;
        }
        
        // Test if Tesseract is working
        if ($this->tesseractPath === 'tesseract') {
            $testCommand = 'tesseract --version 2>&1';
        } else {
            $testCommand = '"' . $this->tesseractPath . '" --version 2>&1';
        }
        
        $testOutput = shell_exec($testCommand);
        return !empty($testOutput) && strpos($testOutput, 'tesseract') !== false;
    }
    
    private function getMockIDData() {
        // Return mock data for demonstration when OCR is not available
        return "";
    }
    
    // Enhanced mock data that tries to match form data
    private function getEnhancedMockData($formData = []) {
        $mockName = '';
        $mockAddress = '';
        
        // Try to use form data if available
        if (!empty($formData['current_full_name'])) {
            $mockName = $formData['current_full_name'];
        }
        if (!empty($formData['current_address'])) {
            $mockAddress = $formData['current_address'];
        }
        
        // If we have nothing, return empty to trigger fallback
        if (empty($mockName) && empty($mockAddress)) {
            return "";
        }
        
        return "Name: $mockName\nAddress: $mockAddress\nID Number: N/A\nBirth Date: N/A";
    }
    
    
    private function parseIDData($text) {
        // Initialize keys to avoid undefined index warnings
        $data = [
            'name' => '',
            'address' => '',
            'birth_date' => '',
            'id_number' => ''
        ];
        
        // Enhanced name extraction for Philippine IDs
        // Look for "APELYIDO/LAST NAME" and "MGA PANGALAN/GIVEN NAMES" patterns
        if (preg_match('/APELYIDO[\/\s]*LAST\s*NAME[:\s]*([A-Z\s]+)/i', $text, $lastNameMatch)) {
            $lastName = trim($lastNameMatch[1]);
            
            // Look for given names
            if (preg_match('/MGA\s*PANGALAN[\/\s]*GIVEN\s*NAMES[:\s]*([A-Z\s]+)/i', $text, $givenNamesMatch)) {
                $givenNames = trim($givenNamesMatch[1]);
                
                // Look for middle name
                $middleName = '';
                if (preg_match('/GITNANG\s*APELYIDO[\/\s]*MIDDLE\s*NAME[:\s]*([A-Z\s]+)/i', $text, $middleNameMatch)) {
                    $middleName = trim($middleNameMatch[1]);
                }
                
                // Combine names
                $data['name'] = trim($givenNames . ' ' . $middleName . ' ' . $lastName);
            }
        }
        
        // Fallback: Look for name patterns in corrupted text using dynamic extraction
        if (empty($data['name'])) {
            // Try to extract last name from common patterns
            $lastName = '';
            if (preg_match('/APELYIDO[\/\s]*LAST\s*NAME[:\s]*([A-Z\s]+)/i', $text, $lastNameMatch)) {
                $lastName = trim($lastNameMatch[1]);
            } elseif (preg_match('/LAST\s*NAME[:\s]*([A-Z\s]+)/i', $text, $lastNameMatch)) {
                $lastName = trim($lastNameMatch[1]);
            }
            
            // Try to extract given names
            $givenNames = '';
            if (preg_match('/MGA\s*PANGALAN[\/\s]*GIVEN\s*NAMES[:\s]*([A-Z\s]+)/i', $text, $givenNamesMatch)) {
                $givenNames = trim($givenNamesMatch[1]);
            } elseif (preg_match('/GIVEN\s*NAMES[:\s]*([A-Z\s]+)/i', $text, $givenNamesMatch)) {
                $givenNames = trim($givenNamesMatch[1]);
            }
            
            // Try to extract middle name
            $middleName = '';
            if (preg_match('/GITNANG\s*APELYIDO[\/\s]*MIDDLE\s*NAME[:\s]*([A-Z\s]+)/i', $text, $middleNameMatch)) {
                $middleName = trim($middleNameMatch[1]);
            } elseif (preg_match('/MIDDLE\s*NAME[:\s]*([A-Z\s]+)/i', $text, $middleNameMatch)) {
                $middleName = trim($middleNameMatch[1]);
            }
            
            // Combine names if we found them
            if (!empty($givenNames) && !empty($lastName)) {
                $data['name'] = trim($givenNames . ' ' . $middleName . ' ' . $lastName);
            }
        }
        
        // Advanced fallback: Removed hardcoded name matching - now uses generic pattern matching only
        
        // Fallback: Look for name patterns with explicit labels
        if (empty($data['name']) && preg_match('/(?:Name|NAME|Name:)\s*([A-Za-z\s,\.]+)/', $text, $matches)) {
            $data['name'] = trim($matches[1]);
        }
        
        // Enhanced address extraction for Philippine IDs
        // Look for "TIRAHAN/ADDRESS" pattern
        if (preg_match('/TIRAHAN[\/\s]*ADDRESS[:\s]*([A-Z0-9\s,\.\-]+)/i', $text, $addressMatch)) {
            $data['address'] = trim($addressMatch[1]);
        }
        
        // Fallback: Look for address patterns in corrupted text using dynamic extraction
        if (empty($data['address'])) {
            // Try to extract address from TIRAHAN/ADDRESS section
            if (preg_match('/TIRAHAN[\/\s]*ADDRESS[:\s]*([A-Z0-9\s,\.\-]+)/i', $text, $addressMatch)) {
                $data['address'] = trim($addressMatch[1]);
            } elseif (preg_match('/ADDRESS[:\s]*([A-Z0-9\s,\.\-]+)/i', $text, $addressMatch)) {
                $data['address'] = trim($addressMatch[1]);
            }
            
            // Try to extract address from common Philippine address patterns
            if (empty($data['address'])) {
                // Look for street/barangay patterns
                if (preg_match('/(BLK\s*\d+\s*LOT\s*\d+[^,]*)/i', $text, $streetMatch)) {
                    $street = trim($streetMatch[1]);
                    
                    // Look for city/province patterns
                    if (preg_match('/([A-Z\s]+CITY[,\s]*OF[,\s]*[A-Z\s]+)/i', $text, $cityMatch)) {
                        $city = trim($cityMatch[1]);
                        $data['address'] = $street . ', ' . $city;
                    } elseif (preg_match('/([A-Z\s]+,\s*[A-Z\s]+,\s*PHILIPPINES?)/i', $text, $fullAddressMatch)) {
                        $data['address'] = $street . ', ' . trim($fullAddressMatch[1]);
                    }
                }
            }
        }
        
        // Fallback: Extract address patterns (single line)
        if (empty($data['address']) && preg_match('/(?:Address|ADDRESS|Address:)\s*([A-Za-z0-9\s,\.\-]+)/', $text, $matches)) {
            $data['address'] = trim($matches[1]);
        }
        
        // NEW: Extract Philippine address from multi-line text
        if (empty($data['address'])) {
            $data['address'] = $this->extractPhilippineAddress($text);
        }
        
        // Extract birth date
        if (preg_match('/(?:Birth|BIRTH|Date of Birth|DOB)[:\s]*(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4})/', $text, $matches)) {
            $data['birth_date'] = trim($matches[1]);
        }
        
        // Extract ID number
        if (preg_match('/(?:ID|ID No|ID Number)[:\s]*([A-Z0-9\-]+)/', $text, $matches)) {
            $data['id_number'] = trim($matches[1]);
        }
        
        // Heuristic fallback for any ID (look for consecutive name-like lines)
        if ($data['name'] === '') {
            $lines = preg_split('/\r?\n/', $text);
            // Generic blacklist: Only common non-name words that appear on IDs
            // No location names - these are generic keywords only
            $blacklist = ['STUDENT','VALID','SIGNATURE','COLLEGE','CITY','SCIENCE','BACHELOR','SEMESTER','INFORMATION','SYSTEM','AY','PHILIPPINES','COLLEGE OF','REPUBLIKA','REPUBLIC','GOVERNMENT','ID','NUMBER','DATE','BIRTH','ADDRESS','NAME','LAST','FIRST','MIDDLE'];
            
            // Look for 2-3 consecutive lines that look like names
            for ($i = 0; $i < count($lines) - 1; $i++) {
                $candidateLines = [];
                
                // Check current line and next 1-2 lines
                for ($j = 0; $j < 3 && ($i + $j) < count($lines); $j++) {
                    $line = trim($lines[$i + $j]);
                    if (empty($line)) continue;
                    
                    $cleanLine = preg_replace('/[^A-Z\s\.]/', '', strtoupper($line));
                    if (strlen($cleanLine) < 3) continue;
                    
                    // Skip if blacklisted keywords present
                    $skip = false;
                    foreach ($blacklist as $blk) {
                        if (strpos($cleanLine, $blk) !== false) { 
                            $skip = true; 
                            break; 
                        }
                    }
                    if ($skip) continue;
                    
                    // Must look like name tokens (at least 2 words, each 2+ chars)
                    if (preg_match('/^[A-Z][A-Z\s\.]{2,}$/', $cleanLine) && substr_count($cleanLine, ' ') >= 1) {
                        $candidateLines[] = $cleanLine;
                    }
                }
                
                // If we found 2-3 good candidate lines, combine them
                if (count($candidateLines) >= 2) {
                    $data['name'] = ucwords(strtolower(implode(' ', $candidateLines)));
                    break;
                }
            }
        }

        // Additional recovery: reconstruct words from spaced/dotted capital letters
        if ($data['name'] === '') {
            $clean = preg_replace('/[^A-Z\s]/', ' ', strtoupper($text));
            $clean = preg_replace('/\s+/', ' ', $clean);
            $lines = array_filter(array_map('trim', preg_split('/\r?\n/', $clean)));
            $candidates = [];
            foreach ($lines as $ln) {
                // Ignore very short or keyword lines
                if (strlen($ln) < 6) continue;
                // Generic keyword filter - no location-specific names
                if (preg_match('/\b(STUDENT|VALID|SIGNATURE|COLLEGE|CITY|SCIENCE|BACHELOR|SEMESTER|INFORMATION|SYSTEM|AY|PHILIPPINES|REPUBLIC|GOVERNMENT)\b/i', $ln)) continue;
                // Consider lines with at least two words of >=2 letters
                $words = array_values(array_filter(explode(' ', $ln), function($w){ return strlen($w) >= 2; }));
                if (count($words) >= 1) {
                    // Join single-letter sequences (e.g., C A N D E L A R I O)
                    $joined = '';
                    $buffer = '';
                    foreach ($words as $w) {
                        if (strlen($w) === 1) { $buffer .= $w; }
                        else {
                            if ($buffer !== '') { $joined .= ($joined !== '' ? ' ' : '') . $buffer; $buffer = ''; }
                            $joined .= ($joined !== '' ? ' ' : '') . $w;
                        }
                    }
                    if ($buffer !== '') { $joined .= ($joined !== '' ? ' ' : '') . $buffer; }
                    $candidates[] = trim($joined);
                }
            }
            // Pick two longest distinct candidate lines as name
            usort($candidates, function($a,$b){ return strlen($b) - strlen($a); });
            $candidates = array_values(array_unique($candidates));
            if (count($candidates) >= 2) {
                $guess = ucwords(strtolower($candidates[0] . ' ' . $candidates[1]));
                // Basic sanity: must contain at least 2 letters and a space
                if (preg_match('/[A-Za-z]{2,}\s+[A-Za-z]{1,}/', $guess)) {
                    $data['name'] = $guess;
                }
            }
        }

        // FINAL OVERRIDE: For Philippine IDs, search for specific name patterns (generic)
        if (preg_match('/Apelyido.*?-\s+([A-Z]{4,20})/s', $text, $ln)) {
            $data['name'] = '';
            $lastName = $ln[1];
            if (preg_match('/Pangalan.*?([A-Z\'"]{4,20})[\'"]/s', $text, $gn)) {
                $givenNames = str_replace("'", "", $gn[1]);
                if (preg_match('/Middle\s+Name[^\n]*\n[^\n]*?([A-Z]{5,30})/s', $text, $mn)) {
                    $middleName = $mn[1];
                    $data['name'] = trim("$givenNames $middleName $lastName");
                    error_log("✅ OVERRIDE: Extracted name = " . $data['name']);
                }
            }
        }
        
        // FINAL OVERRIDE: For Philippine IDs, extract PUROK address (generic pattern - works for any province)
        // Pattern: PUROK [name], [city/province], OCCIDENTAL/ORIENTAL/PROVINCE
        if (preg_match('/PUROK[^,]{5,50},\s*([^;]{5,100}(?:OCCIDENTAL|ORIENTAL|PROVINCE|DEL\s+(?:NORTE|SUR)))/i', $text, $ad)) {
            $data['address'] = preg_replace('/[;\/]+/', ', ', $ad[0]);
            error_log("✅ OVERRIDE: Extracted address = " . $data['address']);
        }
        
        return $data;
    }
    
    /**
     * Extract Philippine address from multi-line OCR text
     * Looks for patterns like: PUROK/BARANGAY [name], CITY OF [city], [province], PHILIPPINES
     */
    private function extractPhilippineAddress($text) {
        // Remove line breaks and normalize spaces
        $normalized = preg_replace('/\s+/', ' ', $text);
        
        // Look for Philippine address pattern with common keywords
        // Pattern: [Barangay/Purok/Street], [City], [Province], PHILIPPINES
        if (preg_match('/((?:PUROK|BARANGAY|BRG?Y\.?|SITIO|ZONE|BLOCK|BLK)\s+[A-Z0-9\-\s,]+?)(?:,\s*)((?:CITY\s+OF|MUNICIPALITY\s+OF)?\s*[A-Z\-\s]+?)(?:,\s*)([A-Z\s]+?)(?:,?\s*PHILIPPINES)/i', $normalized, $matches)) {
            $barangay = trim($matches[1]);
            $city = trim($matches[2]);
            $province = trim($matches[3]);
            
            $address = "$barangay, $city, $province";
            error_log("✅ Extracted Philippine address (Method 1): '$address'");
            return $address;
        }
        
        // Alternative pattern: Look for multi-part address near "PHILIPPINES"
        // Generic pattern that works for any Philippine city/province combination
        if (preg_match('/([A-Z0-9\-\s]+,\s*(?:CITY\s+OF\s+)?[A-Z\-\s]+,\s*[A-Z\s]+)(?:,?\s*PHILIPPINES)/i', $normalized, $matches)) {
            $address = trim($matches[1]);
            error_log("✅ Extracted Philippine address (Method 2): '$address'");
            return $address;
        }
        
        // Fallback: Look for any text containing both a city and province
        $foundParts = [];
        
        // Look for province - Generic pattern for any Philippine province
        // Pattern: [Word(s)] + "PROVINCE" OR single/multi-word ending with common province suffixes
        if (preg_match('/([A-Z\s]+(?:PROVINCE|OCCIDENTAL|ORIENTAL|DEL\s+(?:NORTE|SUR)))/i', $normalized, $provinceMatch)) {
            $foundParts['province'] = trim($provinceMatch[1]);
        }
        
        // Look for city - Generic pattern for any Philippine city/municipality
        // Pattern: "CITY OF [name]" OR "[name] CITY" OR "MUNICIPALITY OF [name]"
        if (preg_match('/((?:CITY\s+OF\s+)?[A-Z\s]+(?:\s+CITY)?|(?:MUNICIPALITY\s+OF\s+)?[A-Z\s]+)/i', $normalized, $cityMatch)) {
            $city = trim($cityMatch[1]);
            // Only accept if it contains "CITY" or "MUNICIPALITY"
            if (stripos($city, 'CITY') !== false || stripos($city, 'MUNICIPALITY') !== false) {
                $foundParts['city'] = $city;
            }
        }
        
        // Look for barangay/purok - Generic pattern for any barangay
        if (preg_match('/((?:PUROK|BARANGAY|BRGY\.?)\s+[A-Z0-9\-\s]+?)(?=,|\s+(?:CITY|MUNICIPALITY))/i', $normalized, $barangayMatch)) {
            $foundParts['barangay'] = trim($barangayMatch[1]);
        }
        
        // If we found at least 2 parts, combine them
        if (count($foundParts) >= 2) {
            $address = implode(', ', array_filter($foundParts));
            error_log("✅ Extracted Philippine address (Method 3): '$address'");
            return $address;
        }
        
        error_log("❌ Could not extract Philippine address from text");
        return '';
    }
    
    /**
     * Validate extracted ID data against form data entered by user
     * This ensures the ID actually matches what the user submitted
     * 
     * @param array $idData Extracted data from ID image
     * @param array $formData Form data submitted by user (name, address fields)
     * @param string $rawText Raw OCR text for fallback matching
     * @return array Validation results
     */
    private function validateAgainstFormData($idData, $formData, $rawText = '') {
        $validation = [
            'name_match' => false,
            'address_match' => false,
            'overall_match' => false,
            'confidence' => 0,
            'validation_details' => [],
            'debug_info' => []
        ];
        
        try {
            // Ensure formData is an array
            if (!is_array($formData)) {
                $formData = [];
            }
            
            // Get validation strictness - 'strict' for building/land registration, 'lenient' for property revisions
            // Default to 'strict' to maintain compatibility with existing systems
            // Store it in class property so validation methods can access it
            $this->validationStrictness = $formData['validation_strictness'] ?? 'strict';
            
            // Get form name and address from various possible fields
            $formName = '';
            // Check for individual name fields first (first_name, last_name format)
            if (!empty($formData['first_name']) && !empty($formData['last_name'])) {
                $formName = trim(($formData['last_name'] ?? '') . ', ' . 
                               ($formData['first_name'] ?? '') . ' ' . 
                               ($formData['middle_name'] ?? ''));
                $formName = trim($formName);
            } 
            // Also check for firstName, lastName format (camelCase)
            elseif (!empty($formData['firstName']) && !empty($formData['lastName'])) {
                $formName = trim(($formData['lastName'] ?? '') . ', ' . 
                               ($formData['firstName'] ?? '') . ' ' . 
                               ($formData['middleName'] ?? ''));
                $formName = trim($formName);
            }
            // Fallback to full name field
            elseif (!empty($formData['current_full_name'])) {
                $formName = trim($formData['current_full_name']);
            }
            
            $formAddress = '';
            // Check for individual address components (barangay, city, province)
            $barangay = trim($formData['barangay'] ?? '');
            $city = trim($formData['city'] ?? '');
            $province = trim($formData['province'] ?? '');
            
            if (!empty($barangay) || !empty($city) || !empty($province)) {
                $parts = array_filter([
                    $barangay,
                    $city,
                    $province
                ], function($part) { 
                    return !empty(trim($part)); 
                });
                
                if (!empty($parts)) {
                    $formAddress = implode(', ', $parts);
                }
            } 
            // Fallback to full address field
            if (empty($formAddress) && !empty($formData['current_address'])) {
                $formAddress = trim($formData['current_address']);
            }
            
            $extractedName = $idData['name'] ?? '';
            $extractedAddress = $idData['address'] ?? '';
            
            // Add debug info
            $validation['debug_info']['extracted_name'] = $extractedName;
            $validation['debug_info']['extracted_address'] = $extractedAddress;
            $validation['debug_info']['form_name'] = $formName;
            $validation['debug_info']['form_address'] = $formAddress;
            $validation['debug_info']['raw_text_length'] = strlen($rawText);
            
            error_log("===== VALIDATING ID AGAINST FORM DATA =====");
            error_log("Form Name: '$formName'");
            error_log("Extracted Name: '$extractedName'");
            error_log("Form Address: '$formAddress'");
            error_log("Extracted Address: '$extractedAddress'");
            
            // Validate NAME - Compare extracted with form
            $nameMatch = false;
            
            // STRICT: If form name is empty or too short, FAIL validation (don't skip)
            $formNameTrimmed = trim($formName ?? '');
            if (empty($formNameTrimmed) || strlen($formNameTrimmed) < 3) {
                error_log("Name validation SKIPPED - Form name is empty or too short: '$formNameTrimmed'");
                $nameMatch = false; // Explicitly fail if form data is missing
            } else {
                // Check if extracted name is valid (at least 5 characters and has multiple words)
                $extractedNameValid = !empty($extractedName) && 
                                     strlen(trim($extractedName)) >= 5 && 
                                     substr_count(trim($extractedName), ' ') >= 1;
                
                if ($extractedNameValid) {
                    try {
                        $nameMatch = $this->namesRoughMatch($extractedName, $formName);
                        error_log("Name Match (using extracted): " . ($nameMatch ? 'TRUE' : 'FALSE'));
                    } catch (Exception $e) {
                        error_log("Name match error: " . $e->getMessage());
                        $nameMatch = false;
                    }
                }
                
                // BALANCED: Use raw text fallback if extracted name matching failed
                // This gives a second chance when OCR parsing was slightly off
                if (!$nameMatch && !empty($rawText) && strlen($rawText) >= 50) {
                    try {
                        // Try raw text fallback (OCR may have extracted name slightly differently)
                        $nameMatch = $this->namesRoughMatch($formName, $rawText);
                        if ($nameMatch) {
                            error_log("Name Match (raw text fallback succeeded): TRUE - Extracted was: '$extractedName'");
                        } else {
                            // MORE AGGRESSIVE FALLBACK: Check if key name parts are in raw text
                            // Split form name into parts and check if at least 2 key parts appear in raw text
                            $formNameParts = array_filter(array_map('trim', preg_split('/[,\s]+/', $formName)), function($part) {
                                return strlen($part) >= 3 && !in_array(strtolower($part), ['ma', 'jr', 'sr', 'ii', 'iii']);
                            });
                            
                            $rawTextUpper = strtoupper($rawText);
                            $matchedParts = 0;
                            foreach ($formNameParts as $part) {
                                $partUpper = strtoupper($part);
                                // Normalize for OCR corruption (remove special chars)
                                $partClean = preg_replace('/[^A-Z0-9]/', '', $partUpper);
                                $rawClean = preg_replace('/[^A-Z0-9]/', '', $rawTextUpper);
                                
                                // Check multiple strategies
                                if (strpos($rawTextUpper, $partUpper) !== false ||
                                    (strlen($partClean) >= 4 && strpos($rawClean, $partClean) !== false) ||
                                    (strlen($partClean) >= 4 && preg_match('/' . substr($partClean, 0, min(5, strlen($partClean))) . '/i', $rawClean))) {
                                    $matchedParts++;
                                    error_log("   ✅ Found name part in raw text: '$part'");
                                }
                            }
                            
                            // Check strictness for aggressive fallback
                            $isLenient = ($this->validationStrictness ?? 'strict') === 'lenient';
                            
                            if ($isLenient) {
                                // LENIENT MODE: Accept if at least 2 key parts match in raw text
                                // This handles cases like "Ma. Moniza" and "Rodrigazo" or "Magno" are both found
                                if (count($formNameParts) >= 2 && $matchedParts >= 2) {
                                    $nameMatch = true;
                                    error_log("Name Match (aggressive raw text fallback succeeded): TRUE - Found $matchedParts/" . count($formNameParts) . " name parts in raw text (LENIENT)");
                                } else {
                                    error_log("Name Match (raw text fallback failed): FALSE - Only found $matchedParts/" . count($formNameParts) . " parts. Extracted was: '$extractedName', Form: '$formName' (LENIENT)");
                                }
                            } else {
                                // STRICT MODE: Require all key parts to match
                                if (count($formNameParts) >= 2 && $matchedParts >= count($formNameParts)) {
                                    $nameMatch = true;
                                    error_log("Name Match (aggressive raw text fallback succeeded): TRUE - Found all $matchedParts/" . count($formNameParts) . " name parts in raw text (STRICT)");
                                } else {
                                    error_log("Name Match (raw text fallback failed): FALSE - Only found $matchedParts/" . count($formNameParts) . " parts (need all). Extracted was: '$extractedName', Form: '$formName' (STRICT)");
                                }
                            }
                        }
                    } catch (Exception $e) {
                        error_log("Name match (raw text) error: " . $e->getMessage());
                        $nameMatch = false;
                    }
                }
            }
            
            // Validate ADDRESS - Compare extracted with form
            $addressMatch = false;
            
            // STRICT: If form address is empty or too short, FAIL validation (don't skip)
            $formAddressTrimmed = trim($formAddress ?? '');
            if (empty($formAddressTrimmed) || strlen($formAddressTrimmed) < 5) {
                error_log("Address validation SKIPPED - Form address is empty or too short: '$formAddressTrimmed'");
                $addressMatch = false; // Explicitly fail if form data is missing
            } else {
                // Check if extracted address is valid (contains address indicators or is substantial)
                // Look for common Philippine address structure keywords (no hardcoded place names)
                $addressStructureKeywords = ['city', 'province', 'municipality', 'barangay', 'brgy', 'brgy.', 'purok', 'municipal'];
                $extractedAddressNormalized = strtolower(trim($extractedAddress));
                $hasAddressStructure = false;
                foreach ($addressStructureKeywords as $keyword) {
                    if (stripos($extractedAddressNormalized, $keyword) !== false) {
                        $hasAddressStructure = true;
                        break;
                    }
                }
                
                // Consider valid if it has proper structure OR is sufficiently long with multiple components
                $hasMultipleComponents = substr_count($extractedAddress, ',') >= 1 || substr_count($extractedAddress, ' ') >= 3;
                $extractedAddressValid = !empty($extractedAddress) && 
                                        strlen(trim($extractedAddress)) >= 10 &&
                                        ($hasAddressStructure || $hasMultipleComponents);
                
                if ($extractedAddressValid) {
                    try {
                        $addressMatch = $this->addressComponentsMatch($extractedAddress, $formAddress, $rawText);
                        error_log("Address Match (using extracted): " . ($addressMatch ? 'TRUE ✅' : 'FALSE ❌'));
                    } catch (Exception $e) {
                        error_log("Address match error: " . $e->getMessage());
                        $addressMatch = false;
                    }
                }
                
                // BALANCED: Use raw text fallback if:
                // 1. Extracted address is invalid/missing, OR
                // 2. Extracted address exists but matching failed (OCR may have parsed it incorrectly)
                // This gives us a second chance to validate using raw text
                if (!$addressMatch && !empty($rawText) && strlen($rawText) >= 50) {
                    try {
                        error_log("🔍 Using raw text fallback for address validation");
                        error_log("   Form Address: '$formAddress'");
                        error_log("   Raw Text Sample: " . substr($rawText, 0, 300));
                        
                        // Simple, robust matching: Search for address components directly in raw text
                        // This is more reliable than regex extraction with noisy OCR
                        $rawTextUpper = strtoupper($rawText);
                        $formUpper = strtoupper($formAddress);
                        
                        // Parse form address into components (split by comma)
                        $formParts = array_map('trim', explode(',', $formAddress));
                        $formParts = array_filter($formParts, function($part) {
                            return !empty($part) && strlen(trim($part)) >= 3;
                        });
                        
                        $matchedParts = 0;
                        $hasCityKeyword = false;
                        
                        foreach ($formParts as $part) {
                            $partUpper = strtoupper(trim($part));
                            
                            // Clean common address structure words for better matching
                            $partCleaned = str_replace(['CITY', 'PROVINCE', 'MUNICIPALITY', 'BARANGAY', 'BRGY', 'BRGY.', 'MUNICIPAL'], '', $partUpper);
                            $partCleaned = trim($partCleaned);
                            
                            // Normalize both strings: remove special characters for better matching
                            $partNormalized = preg_replace('/[^A-Z0-9]/', '', $partCleaned);
                            $rawNormalized = preg_replace('/[^A-Z0-9]/', '', $rawTextUpper);
                            
                            // Check if the cleaned part (or original) exists in raw text
                            // Use fuzzy matching: check if most of the key words are found
                            $partWords = array_filter(explode(' ', $partCleaned), function($w) {
                                return strlen(trim($w)) >= 3;
                            });
                                
                            $partMatched = false;
                            
                            if (count($partWords) > 0) {
                                $wordsFound = 0;
                                foreach ($partWords as $word) {
                                    $wordUpper = strtoupper(trim($word));
                                    $wordNormalized = preg_replace('/[^A-Z0-9]/', '', $wordUpper);
                                    
                                    // Try multiple matching strategies
                                    // Strategy 1: Direct substring match
                                    if (strpos($rawTextUpper, $wordUpper) !== false) {
                                        $wordsFound++;
                                        continue;
                                    }
                                    
                                    // Strategy 2: Normalized match (handles OCR corruption like "LAGI—ﬁASAN" vs "LAGASAN")
                                    if (strlen($wordNormalized) >= 4 && strpos($rawNormalized, $wordNormalized) !== false) {
                                        $wordsFound++;
                                        continue;
                                    }
                                    
                                    // Strategy 3: Fuzzy prefix match (handles partial OCR reads)
                                    if (strlen($wordNormalized) >= 4) {
                                        $prefix = substr($wordNormalized, 0, min(6, strlen($wordNormalized)));
                                        if (strpos($rawNormalized, $prefix) !== false) {
                                            $wordsFound++;
                                            continue;
                                        }
                                    }
                                    
                                    // Strategy 4: Check if word appears as part of a larger word (e.g., "ASAN" in "LAGASANRCITY")
                                    $pattern = '/' . preg_quote($wordNormalized, '/') . '/i';
                                    if (preg_match($pattern, $rawNormalized)) {
                                        $wordsFound++;
                                    }
                                }
                                
                                // If most words found (50%+), consider it matched
                                if ($wordsFound >= max(1, ceil(count($partWords) * 0.5))) {
                                    $matchedParts++;
                                    $partMatched = true;
                                    error_log("   ✅ Found address part in raw text: '$part' ($wordsFound/" . count($partWords) . " words)");
                                } else {
                                    error_log("   ❌ Address part NOT found: '$part' (only $wordsFound/" . count($partWords) . " words)");
                                }
                            }
                            
                            // If word-based matching failed, try normalized string matching for compound words
                            if (!$partMatched && strlen($partNormalized) >= 4) {
                                if (strpos($rawNormalized, $partNormalized) !== false) {
                                    $matchedParts++;
                                    error_log("   ✅ Found address part (normalized match): '$part'");
                                    $partMatched = true;
                                }
                            }
                            
                            // Check for city/province keywords separately
                            if (stripos($partUpper, 'CITY') !== false || stripos($partUpper, 'MUNICIPALITY') !== false) {
                                if (stripos($rawTextUpper, 'CITY') !== false || stripos($rawTextUpper, 'MUNICIPALITY') !== false) {
                                    $hasCityKeyword = true;
                                }
                            }
                        }
                        
                        // Also check if raw text contains city keywords
                        if (!$hasCityKeyword && (stripos($rawTextUpper, 'CITY') !== false || stripos($rawTextUpper, 'MUNICIPALITY') !== false)) {
                            $hasCityKeyword = true;
                        }
                        
                        // Check validation strictness for raw text fallback
                        $isLenient = ($this->validationStrictness ?? 'strict') === 'lenient';
                        $totalParts = count($formParts);
                        
                        if ($isLenient) {
                            // LENIENT MODE: Accept if at least 1 part matches OR city keyword found
                            if ($matchedParts >= 1) {
                                $addressMatch = true;
                            } elseif ($hasCityKeyword) {
                                $addressMatch = true;
                            } elseif ($totalParts >= 3 && $matchedParts >= 2) {
                                $addressMatch = true;
                            } else {
                                $addressMatch = false;
                            }
                            error_log("   Raw Text Match Results: $matchedParts/$totalParts parts matched, City keyword: " . ($hasCityKeyword ? 'YES' : 'NO'));
                            error_log("   LENIENT RULE: Accept if 1+ parts match OR city keyword found");
                        } else {
                            // STRICT MODE: Require at least 2 parts to match
                            $addressMatch = $matchedParts >= 2;
                            error_log("   Raw Text Match Results: $matchedParts/$totalParts parts matched, City keyword: " . ($hasCityKeyword ? 'YES' : 'NO'));
                            error_log("   STRICT RULE: Require at least 2 parts to match");
                        }
                        error_log("Address Match (raw text fallback): " . ($addressMatch ? 'TRUE ✅' : 'FALSE ❌') . " - Extracted was: '$extractedAddress'");
                        
                        // Add debug info to validation for client-side debugging
                        $validation['debug_info']['raw_text_validation'] = [
                            'matched_parts' => $matchedParts,
                            'total_parts' => $totalParts,
                            'has_city_keyword' => $hasCityKeyword,
                            'form_address' => $formAddress,
                            'form_parts' => array_values($formParts)
                        ];
                    } catch (Exception $e) {
                        error_log("Address match (raw text) error: " . $e->getMessage());
                        error_log("Stack trace: " . $e->getTraceAsString());
                        $addressMatch = false;
                    }
                }
            }
            
            $validation['name_match'] = $nameMatch;
            $validation['address_match'] = $addressMatch;
            
            // Set overall_match based on strictness
            $isLenient = ($this->validationStrictness ?? 'strict') === 'lenient';
            
            if ($isLenient) {
                // LENIENT MODE: Accept if name OR address matches (property revisions)
                $validation['overall_match'] = $nameMatch || $addressMatch;
                $validation['lenient_match'] = true; // Always true in lenient mode
            } else {
                // STRICT MODE: Require both name AND address to match (building/land registration)
                $validation['overall_match'] = $nameMatch && $addressMatch;
                $validation['lenient_match'] = $addressMatch || $nameMatch; // Informational only
            }
            
            // DEBUG: Log why validation passed or failed
            if (!$validation['overall_match']) {
                error_log("❌ Validation FAILED - Name match: " . ($nameMatch ? 'YES' : 'NO') . 
                         ", Address match: " . ($addressMatch ? 'YES' : 'NO') .
                         ", Form name empty/invalid: " . (empty($formName) || strlen(trim($formName)) < 3 ? 'YES' : 'NO') .
                         ", Form address empty/invalid: " . (empty($formAddress) || strlen(trim($formAddress)) < 5 ? 'YES' : 'NO'));
            } else {
                error_log("✅ Validation PASSED - Both name and address matched");
            }
            
            // Add detailed match information for debugging
            $validation['debug_info']['name_match_details'] = [
                'form_name' => $formName,
                'extracted_name' => $extractedName,
                'matched' => $nameMatch,
                'used_raw_text_fallback' => empty($extractedName) || strlen(trim($extractedName)) < 5
            ];
            $validation['debug_info']['address_match_details'] = [
                'form_address' => $formAddress,
                'extracted_address' => $extractedAddress,
                'matched' => $addressMatch,
                'used_raw_text_fallback' => !$extractedAddressValid || !$addressMatch
            ];
            
            // Calculate confidence
            if ($nameMatch && $addressMatch) {
                $validation['confidence'] = 95;
                $validation['validation_details']['quality'] = 'EXCELLENT - Name and Address match';
            } elseif ($nameMatch || $addressMatch) {
                $validation['confidence'] = 60;
                $validation['validation_details']['quality'] = ($nameMatch ? 'Name matches, address does not' : 'Address matches, name does not');
            } else {
                $validation['confidence'] = 30;
                $validation['validation_details']['quality'] = 'POOR - Neither name nor address matches';
            }
            
            error_log("Overall Match: " . ($validation['overall_match'] ? 'TRUE' : 'FALSE'));
            error_log("===========================================");
            
        } catch (Exception $e) {
            error_log("Form Data Validation Error: " . $e->getMessage());
            $validation['confidence'] = 40;
            $validation['overall_match'] = false;
            $validation['validation_details']['error'] = $e->getMessage();
        }
        
        return $validation;
    }
    
    /**
     * Validate ID Quality - Check if ID is readable and contains valid information
     * 
     * FLEXIBLE VALIDATION:
     * -------------------
     * - Does NOT match against database records
     * - Simply validates that the ID contains readable, legitimate information
     * - Passes if we can extract name and address from the ID
     * 
     * SUCCESS CRITERIA:
     * -----------------
     * - Name extracted: At least 2 valid name components (First, Last)
     * - Address extracted: Contains recognizable Philippine address components
     * - Overall: ID is readable and appears legitimate
     * 
     * @param array $idData Extracted data from ID image
     * @param string $rawText Raw OCR text for additional validation
     * @return array Validation results with quality indicators
     */
    private function validateIDQuality($idData, $rawText = '') {
        $validation = [
            'name_match' => false,
            'address_match' => false,
            'overall_match' => false,
            'confidence' => 0,
            'validation_details' => [],
            'debug_info' => []
        ];
        
        try {
            $extractedName = $idData['name'] ?? '';
            $extractedAddress = $idData['address'] ?? '';
            
            // Add debug info
            $validation['debug_info']['extracted_name'] = $extractedName;
            $validation['debug_info']['extracted_address'] = $extractedAddress;
            $validation['debug_info']['raw_text_length'] = strlen($rawText);
            
            // Validate NAME quality - Check if name has at least 2 valid components
            $nameValid = false;
            if (!empty($extractedName)) {
                $nameParts = array_filter(explode(' ', trim($extractedName)), function($part) {
                    return strlen($part) >= 2; // Each name part should be at least 2 characters
                });
                
                // Valid name should have at least 2 parts (First Name, Last Name minimum)
                if (count($nameParts) >= 2) {
                    $nameValid = true;
                    $validation['name_match'] = true;
                    $validation['validation_details']['name_parts_count'] = count($nameParts);
                    error_log("✅ ID Name Quality: VALID - " . count($nameParts) . " name parts found");
                } else {
                    error_log("❌ ID Name Quality: INVALID - Only " . count($nameParts) . " name parts found (need at least 2)");
                }
            }
            
            // Validate ADDRESS quality - Check if address has Philippine location components
            $addressValid = false;
            if (!empty($extractedAddress)) {
                $normalizedAddress = strtolower($extractedAddress);
                
                // Check for Philippine address indicators
                $hasCity = (stripos($normalizedAddress, 'city') !== false || 
                           stripos($normalizedAddress, 'municipality') !== false);
                $hasProvince = (stripos($normalizedAddress, 'province') !== false ||
                               stripos($normalizedAddress, 'occidental') !== false ||
                               stripos($normalizedAddress, 'oriental') !== false ||
                               stripos($normalizedAddress, 'del norte') !== false ||
                               stripos($normalizedAddress, 'del sur') !== false);
                $hasBarangay = (stripos($normalizedAddress, 'barangay') !== false ||
                               stripos($normalizedAddress, 'brgy') !== false ||
                               stripos($normalizedAddress, 'purok') !== false ||
                               stripos($normalizedAddress, 'poblacion') !== false);
                
                // Valid address should have at least city OR province + barangay
                if ($hasCity || $hasProvince || $hasBarangay) {
                    $addressValid = true;
                    $validation['address_match'] = true;
                    $validation['validation_details']['address_components'] = [
                        'city' => $hasCity,
                        'province' => $hasProvince,
                        'barangay' => $hasBarangay
                    ];
                    error_log("✅ ID Address Quality: VALID - Contains Philippine location components");
                } else {
                    error_log("❌ ID Address Quality: INVALID - No recognizable Philippine location components");
                }
            }
            
            // Calculate confidence based on quality
            if ($nameValid && $addressValid) {
                $validation['confidence'] = 95;
                $validation['overall_match'] = true;
                $validation['validation_details']['quality'] = 'EXCELLENT - ID is fully readable';
                error_log("✅ ID VALIDATION: PASS - Name and Address both readable");
            } elseif ($nameValid) {
                $validation['confidence'] = 75;
                $validation['overall_match'] = true;
                $validation['validation_details']['quality'] = 'GOOD - Name readable, address partial';
                error_log("✅ ID VALIDATION: PASS - Name readable (address partial)");
            } elseif ($addressValid) {
                $validation['confidence'] = 60;
                $validation['overall_match'] = true;
                $validation['validation_details']['quality'] = 'FAIR - Address readable, name partial';
                error_log("⚠️ ID VALIDATION: PASS - Address readable (name partial)");
            } else {
                // Check raw text as fallback
                if (strlen($rawText) >= 100) {
                    $validation['confidence'] = 50;
                    $validation['overall_match'] = true;
                    $validation['validation_details']['quality'] = 'ACCEPTABLE - ID text extracted (manual review recommended)';
                    error_log("⚠️ ID VALIDATION: PASS - Text extracted but parsing incomplete");
                } else {
                    $validation['confidence'] = 30;
                    $validation['overall_match'] = false;
                    $validation['validation_details']['quality'] = 'POOR - ID may be unreadable';
                    error_log("❌ ID VALIDATION: FAIL - Insufficient text extracted");
                }
            }
            
        } catch (Exception $e) {
            error_log("ID Quality Validation Error: " . $e->getMessage());
            // If validation fails, still allow proceeding with lower confidence
            $validation['confidence'] = 40;
            $validation['overall_match'] = true;
            $validation['validation_details']['error'] = $e->getMessage();
        }
        
        return $validation;
    }
    
    /**
     * DEPRECATED - Old database matching method (kept for reference)
     * Use validateIDQuality() instead for flexible validation
     */
    private function validateAgainstDatabase_DEPRECATED($idData, $formData, $rawText = '') {
        $validation = [
            'name_match' => false,
            'address_match' => false,
            'overall_match' => false,
            'confidence' => 0,
            'database_matches' => [],
            'current_owner_match' => false,
            'new_info_match' => false,
            'maintain_record_match' => false,
            'debug_info' => [] // Add debug information
        ];
        
        try {
            // Get validation mode from form data
            $validationMode = $formData['validation_mode'] ?? 'current_only';
            
            // Get the current property owner information
            $currentOwner = $this->getCurrentPropertyOwner($formData);
            // Override with explicit current owner info sent by form (for stronger validation)
            if (!empty($formData['current_full_name'])) {
                $currentOwner = $currentOwner ?: [];
                $currentOwner['full_name'] = $formData['current_full_name'];
            }
            if (!empty($formData['current_address'])) {
                $currentOwner = $currentOwner ?: [];
                $currentOwner['address'] = $formData['current_address'];
            }
            if (!empty($formData['current_tdn'])) {
                $currentOwner = $currentOwner ?: [];
                $currentOwner['tdn'] = $formData['current_tdn'];
            }
            
            // Get the new information being submitted (only if changing ownership)
            $newInfo = null;
            if ($validationMode === 'both') {
                $newInfo = $this->getNewInformation($formData);
            }
            
            // Add debug info
            $validation['debug_info']['validation_mode'] = $validationMode;
            $validation['debug_info']['extracted_name'] = $idData['name'] ?? 'N/A';
            $validation['debug_info']['extracted_address'] = $idData['address'] ?? 'N/A';
            $validation['debug_info']['current_owner_name'] = $currentOwner['full_name'] ?? 'N/A';
            $validation['debug_info']['new_owner_name'] = $newInfo['new_name'] ?? 'N/A';
            $validation['debug_info']['raw_text_snippet'] = substr($rawText, 0, 200);
            
            // Check if ID matches current owner (existing property owner) - NAME AND ADDRESS
            if ($currentOwner) {
                $extractedName = $idData['name'] ?? '';
                $extractedAddress = $idData['address'] ?? '';
                $currentOwnerName = $currentOwner['full_name'];
                $currentOwnerAddress = $currentOwner['address'] ?? '';
                
                // Enhanced name matching with detailed logging
                $currentNameMatch = $this->namesRoughMatch($extractedName, $currentOwnerName);
                
                // Enhanced address matching - check Province, City, Barangay
                $currentAddressMatch = $this->addressComponentsMatch($extractedAddress, $currentOwnerAddress, $rawText);
                
                // Add debug info for matching
                $validation['debug_info']['current_owner_name_match'] = $currentNameMatch;
                $validation['debug_info']['current_owner_address_match'] = $currentAddressMatch;
                $validation['debug_info']['current_owner_extracted_name'] = $extractedName;
                $validation['debug_info']['current_owner_db_name'] = $currentOwnerName;
                $validation['debug_info']['current_owner_extracted_address'] = $extractedAddress;
                $validation['debug_info']['current_owner_db_address'] = $currentOwnerAddress;
                
                error_log("===== VALIDATION CHECK =====");
                error_log("Name Match: " . ($currentNameMatch ? 'TRUE' : 'FALSE'));
                error_log("Address Match: " . ($currentAddressMatch ? 'TRUE' : 'FALSE'));
                error_log("Extracted Name: '$extractedName'");
                error_log("DB Name: '$currentOwnerName'");
                error_log("===========================");
                
                // Match ONLY if BOTH name AND address match
                if ($currentNameMatch && $currentAddressMatch) {
                    $validation['current_owner_match'] = true;
                    $validation['name_match'] = true;
                    $validation['address_match'] = true;
                    $validation['confidence'] = 95;
                    $validation['overall_match'] = true;
                    
                    $validation['database_matches'][] = [
                        'source' => 'current_owner',
                        'type' => 'Current Property Owner',
                        'name' => $currentOwner['full_name'],
                        'address' => $currentOwner['address'],
                        'tdn' => $currentOwner['tdn'] ?? '',
                        'name_match' => $currentNameMatch,
                        'address_match' => $currentAddressMatch,
                        'matched_name_format' => $this->getMatchedNameFormat($extractedName, $currentOwnerName)
                    ];
                } elseif (!empty($rawText)) {
                    // ENHANCED FALLBACK: Check raw text for BOTH name and address components
                    // This handles poor OCR parsing while still validating correctness
                    error_log("🔍 OCR parsing may be poor - checking raw text for name AND address components");
                    
                    // Split by comma only to get the 3 main name parts (Last, First, Middle)
                    // Don't split by spaces - keep compound names together (e.g., "Dela Cruz", "Maria Teresa")
                    $nameParts = array_map('trim', explode(',', strtoupper($currentOwnerName)));
                    // Remove empty parts
                    $nameParts = array_filter($nameParts, function($part) {
                        return !empty($part) && strlen($part) >= 3;
                    });
                    
                    $rawTextUpper = strtoupper($rawText);
                    $foundNameParts = 0;
                    $foundNameList = [];
                    
                    foreach ($nameParts as $part) {
                        // For compound names (with spaces), check if most words are found (allow 1 word to be missing due to OCR errors)
                        $partWords = array_filter(preg_split('/\s+/', $part), function($w) { return strlen($w) >= 3; });
                        $wordsFoundCount = 0;
                        
                        foreach ($partWords as $word) {
                            // Normalize: remove periods, apostrophes, hyphens, and spaces for better matching
                            $wordNormalized = str_replace(['.', "'", '-', ' '], '', $word);
                            $rawTextNormalized = str_replace(['.', "'", '-', ' '], '', $rawTextUpper);
                            
                            // Exact match
                            if (strpos($rawTextNormalized, $wordNormalized) !== false) {
                                $wordsFoundCount++;
                                error_log("  ✅ Found word '$word' from name part '$part'");
                            } else {
                                // Fuzzy match: Check if first 4 characters of the word appear anywhere in raw text
                                // This handles OCR errors like "RODRIGAZO" → "RODR'Gm" (both start with "RODR")
                                $found = false;
                                if (strlen($wordNormalized) >= 4) {
                                    for ($i = 4; $i <= min(6, strlen($wordNormalized)); $i++) {
                                        $wordPrefix = substr($wordNormalized, 0, $i);
                                        if (strpos($rawTextNormalized, $wordPrefix) !== false) {
                                            $wordsFoundCount++;
                                            error_log("  ✅ Found word '$word' (fuzzy prefix match: '$wordPrefix')");
                                            $found = true;
                                            break;
                                        }
                                    }
                                }
                                
                                if (!$found) {
                                    error_log("  ❌ Word '$word' NOT found in raw text");
                                }
                            }
                        }
                        
                        // If single word name part → must find it (or fuzzy match)
                        // If multi-word name part → need at least 50% of words (handles OCR errors)
                        $threshold = count($partWords) === 1 ? 1 : ceil(count($partWords) * 0.5);
                        
                        if ($wordsFoundCount >= $threshold) {
                            $foundNameParts++;
                            $foundNameList[] = $part;
                            error_log("✅ Found name part in raw text: '$part' ($wordsFoundCount/" . count($partWords) . " words)");
                        } else {
                            error_log("❌ Name part NOT found in raw text: '$part' (only $wordsFoundCount/" . count($partWords) . " words found)");
                        }
                    }
                    
                    error_log("STRICT NAME CHECK: Found $foundNameParts out of " . count($nameParts) . " name parts (Last, First, Middle)");
                    
                    // Check address components in raw text - flexible parsing
                    $addressComponents = array_map('trim', explode(',', $currentOwnerAddress));
                    
                    // Search for ANY address component in raw text (don't assume position)
                    $formAddressParts = array_filter($addressComponents, function($part) {
                        return !empty($part) && strlen($part) >= 4;
                    });
                    
                    $foundAddressParts = 0;
                    $foundAddressComponents = [];
                    
                    // Check each address component in raw text
                    foreach ($formAddressParts as $addressPart) {
                        $addressPartUpper = strtoupper($addressPart);
                        
                        // Extract key words from address part (remove common words)
                        $cleanedPart = str_replace(['BARANGAY', 'BRGY', 'CITY OF', 'CITY', 'PROVINCE'], '', $addressPartUpper);
                        $cleanedPart = trim($cleanedPart);
                        
                        // Check if this cleaned part exists in raw text
                        if (!empty($cleanedPart) && strpos($rawTextUpper, $cleanedPart) !== false) {
                            $foundAddressParts++;
                            $foundAddressComponents[] = $addressPart;
                            error_log("✅ Found address component in raw text: '$addressPart'");
                        } else {
                            error_log("❌ Address component NOT found in raw text: '$addressPart'");
                        }
                    }
                    
                    // Check if city-related keyword exists in raw text (flexible check)
                    // Generic check for any city/municipality keywords
                    $hasCityMatch = stripos($rawTextUpper, 'CITY') !== false || 
                                    stripos($rawTextUpper, 'MUNICIPALITY') !== false ||
                                    stripos($rawTextUpper, 'MUNICIPAL') !== false;
                    
                    // STRICT VALIDATION: 
                    // - Need ALL name parts to match (Last Name, First Name, Middle Name)
                    // - Need at least 2 address components INCLUDING mandatory CITY match
                    $totalNameParts = count($nameParts);
                    
                    if ($foundNameParts === $totalNameParts && $foundAddressParts >= 2 && $hasCityMatch) {
                        error_log("✅ ENHANCED FALLBACK SUCCESS: Found $foundNameParts/$totalNameParts name parts + $foundAddressParts address parts (including CITY) in raw text");
                        $validation['current_owner_match'] = true;
                        $validation['name_match'] = true;
                        $validation['address_match'] = true;
                        $validation['confidence'] = 85;
                        $validation['overall_match'] = true;
                        
                        $validation['database_matches'][] = [
                            'source' => 'current_owner',
                            'type' => 'Current Property Owner',
                            'name' => $currentOwner['full_name'],
                            'address' => $currentOwner['address'],
                            'tdn' => $currentOwner['tdn'] ?? '',
                            'name_match' => true,
                            'address_match' => true,
                            'matched_name_format' => 'Enhanced fallback - components found in raw text',
                            'note' => "$foundNameParts name + $foundAddressParts address components found in raw OCR text"
                        ];
                    } else {
                        error_log("❌ ENHANCED FALLBACK FAILED: Name=$foundNameParts/$totalNameParts (ALL required), Address=$foundAddressParts/2, CityMatch=" . ($hasCityMatch ? 'YES' : 'NO'));
                        error_log("❌ REQUIREMENTS: ALL name parts must match (Last, First, Middle) + 2 address components + CITY must match");
                        error_log("❌ Missing name parts: " . implode(', ', array_diff($nameParts, $foundNameList)));
                    }
                } else {
                    // STRICT VALIDATION: Address didn't match or both failed
                    error_log("❌ VALIDATION FAILED - Name match: " . ($currentNameMatch ? 'TRUE' : 'FALSE') . ", Address match: " . ($currentAddressMatch ? 'TRUE' : 'FALSE'));
                    error_log("❌ Address must match for validation to pass");
                }
            }
            
            // Check if ID matches new information (for name changes) - NAME AND ADDRESS
            if ($newInfo && !empty($newInfo['new_name'])) {
                $extractedName = $idData['name'] ?? '';
                $extractedAddress = $idData['address'] ?? '';
                $newOwnerName = $newInfo['new_name'];
                $newOwnerAddress = $newInfo['new_address'] ?? '';
                
                // Enhanced name matching with detailed logging
                $newNameMatch = $this->namesRoughMatch($extractedName, $newOwnerName);
                
                // Enhanced address matching - check Province, City, Barangay
                $newAddressMatch = $this->addressComponentsMatch($extractedAddress, $newOwnerAddress, $rawText);
                
                // Add debug info for matching
                $validation['debug_info']['new_owner_name_match'] = $newNameMatch;
                $validation['debug_info']['new_owner_address_match'] = $newAddressMatch;
                $validation['debug_info']['new_owner_extracted_name'] = $extractedName;
                $validation['debug_info']['new_owner_db_name'] = $newOwnerName;
                $validation['debug_info']['new_owner_extracted_address'] = $extractedAddress;
                $validation['debug_info']['new_owner_db_address'] = $newOwnerAddress;
                
                // Match ONLY if BOTH name AND address match
                if ($newNameMatch && $newAddressMatch) {
                    $validation['new_info_match'] = true;
                    $validation['name_match'] = true;
                    $validation['address_match'] = true;
                    $validation['confidence'] = 90;
                    $validation['overall_match'] = true;
                    
                    $validation['database_matches'][] = [
                        'source' => 'new_info',
                        'type' => 'New Information',
                        'name' => $newInfo['new_name'],
                        'address' => $newInfo['new_address'],
                        'name_match' => $newNameMatch,
                        'address_match' => $newAddressMatch,
                        'matched_name_format' => $this->getMatchedNameFormat($extractedName, $newOwnerName)
                    ];
                }
            }
            
            // Check if user wants to maintain existing record (no changes to name) - NAME AND ADDRESS
            if ($currentOwner && empty($newInfo['new_name'])) {
                $maintainNameMatch = $this->namesRoughMatch($idData['name'] ?? '', $currentOwner['full_name']);
                $maintainAddressMatch = $this->addressComponentsMatch($idData['address'] ?? '', $currentOwner['address'] ?? '', $rawText);
                
                // Match ONLY if BOTH name AND address match
                if ($maintainNameMatch && $maintainAddressMatch) {
                    $validation['maintain_record_match'] = true;
                    $validation['name_match'] = true;
                    $validation['address_match'] = true;
                    $validation['confidence'] = 95;
                    $validation['overall_match'] = true;
                    
                    $validation['database_matches'][] = [
                        'source' => 'maintain_record',
                        'type' => 'Maintain Existing Record',
                        'name' => $currentOwner['full_name'],
                        'address' => $currentOwner['address'],
                        'tdn' => $currentOwner['tdn'] ?? '',
                        'name_match' => $maintainNameMatch,
                        'address_match' => $maintainAddressMatch
                    ];
                }
            }
            
            // REMOVED: Fallback validation was too lenient and bypassed strict component-based validation
            // The proper address extraction (extractPhilippineAddress) and strict component matching
            // (Province, City, Barangay) is sufficient for validation

            // Confidence calculation
            if ($validation['name_match'] && $validation['address_match']) {
                $validation['confidence'] = max(90, $validation['confidence']);
            } elseif ($validation['name_match'] || $validation['address_match']) {
                $validation['confidence'] = max(70, $validation['confidence']);
            }

            // If nothing matched at all, still allow proceeding but with lower confidence
            if (!$validation['name_match'] && !$validation['address_match']) {
                $validation['confidence'] = 30;
            }
            $validation['overall_match'] = $validation['name_match']; // Match if name is found
            
        } catch (Exception $e) {
            // If database search fails, still allow proceeding
            $validation['confidence'] = 50;
            $validation['overall_match'] = true;
        }
        
        return $validation;
    }
    
    // ========================================
    // HELPER METHODS (kept for backward compatibility)
    // ========================================

    private function tokenOverlapMatch($needle, $haystack, $minTokens = 2) {
        $n = $this->normalizeText($needle);
        $h = $this->normalizeText($haystack);
        if ($n === '' || $h === '') return false;
        $nTokens = array_values(array_filter(explode(' ', $n), fn($t) => strlen($t) > 2));
        $hTokens = array_values(array_filter(explode(' ', $h), fn($t) => strlen($t) > 2));
        if (empty($nTokens) || empty($hTokens)) return false;
        $hSet = array_flip($hTokens);
        $hits = 0;
        foreach ($nTokens as $t) {
            if (isset($hSet[$t])) { $hits++; }
        }
        return $hits >= $minTokens;
    }

    
    private function normalizeText($txt) {
        $t = strtolower((string)$txt);
        
        // Handle common special characters that might appear in names
        // Replace commas, periods, hyphens, apostrophes with spaces
        $t = preg_replace('/[,.\-\'`]/', ' ', $t);
        
        // Remove other special characters but keep letters, numbers, and spaces
        $t = preg_replace('/[^a-z0-9\s]/', ' ', $t);
        
        // Normalize multiple spaces to single space
        $t = preg_replace('/\s+/', ' ', $t);
        
        return trim($t);
    }

    // Enhanced name matching that handles different formats (Last, First, Middle/Middle Initial)
    private function namesRoughMatch($a, $b) {
        $na = $this->normalizeText($a);
        $nb = $this->normalizeText($b);
        if ($na === '' || $nb === '') return false;

        // STRICT: Validate that extracted name has at least 2 valid words (3+ letters each)
        // Reject garbled OCR like "Gig Lgngagin" 
        $extractedWords = preg_split('/\s+/', trim($na));
        $validWords = array_filter($extractedWords, function($word) {
            return preg_match('/^[A-Za-z]{3,}$/', $word); // At least 3 consecutive letters
        });
        
        if (count($validWords) < 2) {
            error_log("Name match FAILED: Extracted name has only " . count($validWords) . " valid words (need at least 2)");
            return false;
        }

        // Split names into parts
        $nameA = array_values(array_filter(explode(' ', $na), fn($t) => strlen($t) > 1));
        $nameB = array_values(array_filter(explode(' ', $nb), fn($t) => strlen($t) > 1));
        
        if (empty($nameA) || empty($nameB)) return false;

        // Try different name format combinations
        return $this->checkNameFormats($nameA, $nameB);
    }
    
    /**
     * Enhanced address matching - checks if Province, City, and Barangay match
     * Validates address components (Province, City/Municipality, Barangay) in ANY order
     * 
     * @param string $extractedAddress Address from ID OCR
     * @param string $formAddress Address from form
     * @param string $rawText Raw OCR text for fallback matching
     * @return bool True if address components match in any order
     */
    private function addressComponentsMatch($extractedAddress, $formAddress, $rawText = '') {
        // Normalize addresses
        $extracted = $this->normalizeText($extractedAddress);
        $form = $this->normalizeText($formAddress);
        
        error_log("Address Match Check - Extracted: '$extractedAddress', Form: '$formAddress'");
        
        // STRICT: If extracted address is empty, FAIL immediately
        // Do NOT fall back to raw text - that makes validation too lenient
        if (empty($extracted)) {
            error_log("Address Match: FAIL - Extracted address is empty (OCR could not read address field)");
            return false;
        }
        
        if (empty($form)) {
            error_log("Address Match: FAIL - Form address is empty");
            return false;
        }
        
        // Check for exact match first
        if ($extracted === $form) {
            error_log("Address Match: Exact match found");
            return true;
        }
        
        // NEW: Enhanced component-based matching - validates Province, City, Barangay in ANY order
        $componentMatches = $this->matchAddressComponentsAnyOrder($extracted, $form);
        
        // BALANCED VALIDATION: Require at least 2 components to match
        // - Prefer City match: requires at least 1 other component (2 total)
        // - Fallback: if no City but 2+ other components match, also pass (handles cases where city extraction failed)
        $hasCity = $componentMatches['city'];
        $matchedCount = $componentMatches['matched_count'];
        
        error_log("🔥 ADDRESS VALIDATION - BALANCED MODE");
        
        // Check validation strictness for address matching
        $isLenient = ($this->validationStrictness ?? 'strict') === 'lenient';
        
        if ($isLenient) {
            // LENIENT MODE: For property revisions - Accept if at least 1 component matched
            // Name matching is more reliable, so we can be more lenient with address
            // If at least one key component (province/city/barangay) matches, accept it
            $result = $matchedCount >= 1 || $hasCity;
            error_log("Address Match Result: " . ($result ? "PASS ✅" : "FAIL ❌") . " (" . 
                     $matchedCount . "/3 components matched, City: " . ($hasCity ? 'YES' : 'NO') . ")");
            error_log("LENIENT RULE: At least 1 component OR city keyword = " . ($result ? 'PASS' : 'FAIL'));
        } else {
            // STRICT MODE: For building/land registration - Require at least 2 components
            $result = $matchedCount >= 2;
            error_log("Address Match Result: " . ($result ? "PASS ✅" : "FAIL ❌") . " (" . 
                     $matchedCount . "/3 components matched, City: " . ($hasCity ? 'YES' : 'NO') . ")");
            error_log("STRICT RULE: At least 2 components required = " . ($result ? 'PASS' : 'FAIL'));
        }
        error_log("Matched components: Province=" . ($componentMatches['province'] ? 'YES' : 'NO') . 
                 ", City=" . ($componentMatches['city'] ? 'YES' : 'NO') . 
                 ", Barangay=" . ($componentMatches['barangay'] ? 'YES' : 'NO'));
        
        return $result;
    }
    
    /**
     * Match address components (Province, City/Municipality, Barangay) in ANY order
     * Extracts and compares each component independently regardless of position
     * 
     * @param string $extracted Normalized extracted address text
     * @param string $form Normalized form address text
     * @return array Match results with component flags and count
     */
    private function matchAddressComponentsAnyOrder($extracted, $form) {
        $result = [
            'province' => false,
            'city' => false,
            'barangay' => false,
            'matched_count' => 0
        ];
        
        // Extract Province component from both addresses
        $extractedProvince = $this->extractProvinceComponent($extracted);
        $formProvince = $this->extractProvinceComponent($form);
        
        if (!empty($extractedProvince) && !empty($formProvince)) {
            // Compare provinces (case-insensitive, partial match OK)
            if (strpos($extractedProvince, $formProvince) !== false || 
                strpos($formProvince, $extractedProvince) !== false ||
                $extractedProvince === $formProvince) {
                $result['province'] = true;
                $result['matched_count']++;
                error_log("Province matched: '$extractedProvince' ~ '$formProvince'");
            }
        }
        
        // Extract City/Municipality component from both addresses
        $extractedCity = $this->extractCityComponent($extracted);
        $formCity = $this->extractCityComponent($form);
        
        if (!empty($extractedCity) && !empty($formCity)) {
            // Compare cities (case-insensitive, partial match OK)
            if (strpos($extractedCity, $formCity) !== false || 
                strpos($formCity, $extractedCity) !== false ||
                $extractedCity === $formCity) {
                $result['city'] = true;
                $result['matched_count']++;
                error_log("City matched: '$extractedCity' ~ '$formCity'");
            }
        }
        
        // Extract Barangay component from both addresses
        $extractedBarangay = $this->extractBarangayComponent($extracted);
        $formBarangay = $this->extractBarangayComponent($form);
        
        if (!empty($extractedBarangay) && !empty($formBarangay)) {
            // Compare barangays (case-insensitive, partial match OK)
            if (strpos($extractedBarangay, $formBarangay) !== false || 
                strpos($formBarangay, $extractedBarangay) !== false ||
                $extractedBarangay === $formBarangay) {
                $result['barangay'] = true;
                $result['matched_count']++;
                error_log("Barangay matched: '$extractedBarangay' ~ '$formBarangay'");
            }
        }
        
        return $result;
    }
    
    /**
     * Extract Province component from address text
     * @param string $address Normalized address text
     * @return string Province name or empty string
     */
    private function extractProvinceComponent($address) {
        // FLEXIBLE: Extract any province name using generic patterns
        
        // Pattern 1: "[Province Name] PROVINCE" (e.g., "NEGROS OCCIDENTAL PROVINCE", "CEBU PROVINCE")
        if (preg_match('/([a-z\s]+)\s+province/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        // Pattern 2: Province with directional suffix (e.g., "NEGROS OCCIDENTAL", "NEGROS ORIENTAL", "DAVAO DEL NORTE")
        if (preg_match('/([a-z]+)\s+(occidental|oriental|del\s+(?:norte|sur))/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        // Pattern 3: "PROVINCE OF [Name]"
        if (preg_match('/province\s+of\s+([a-z\s]+)/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        // Pattern 4: Just "PROVINCE" keyword (last resort - indicates province component exists)
        if (preg_match('/province/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        return '';
    }
    
    /**
     * Extract City/Municipality component from address text
     * @param string $address Normalized address text
     * @return string City name or empty string
     */
    private function extractCityComponent($address) {
        // FLEXIBLE: Extract any city/municipality name using generic patterns
        
        // Pattern 1: "CITY OF [Name]" (e.g., "CITY OF BAGO", "CITY OF MANILA")
        if (preg_match('/city\s+of\s+([a-z\s]+?)(?=,|\s+|$)/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        // Pattern 2: "[Name] CITY" (e.g., "BAGO CITY", "QUEZON CITY")
        if (preg_match('/([a-z\s]+)\s+city(?!\s+of)/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        // Pattern 3: "MUNICIPALITY OF [Name]"
        if (preg_match('/municipality\s+of\s+([a-z\s]+?)(?=,|\s+|$)/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        // Pattern 4: "[Name] MUNICIPALITY"
        if (preg_match('/([a-z\s]+)\s+municipality/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        // Pattern 5: Just "CITY" or "MUNICIPALITY" keyword (last resort)
        if (preg_match('/(city|municipality|municipal)/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        return '';
    }
    
    /**
     * Extract Barangay component from address text
     * @param string $address Normalized address text
     * @return string Barangay name or empty string
     */
    private function extractBarangayComponent($address) {
        // FLEXIBLE: Extract any barangay name using generic patterns (works for ALL Philippine locations)
        
        // Pattern 1: "BARANGAY [Name]" or "BRGY [Name]" or "BRGY. [Name]"
        if (preg_match('/(barangay|brgy\.?)\s+([a-z0-9\s\-]+?)(?=,|\s+(?:city|municipality)|$)/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        // Pattern 2: "PUROK [Name]" (sub-barangay level)
        if (preg_match('/purok\s+([a-z0-9\s\-]+?)(?=,|\s+barangay|\s+(?:city|municipality)|$)/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        // Pattern 3: "SITIO [Name]" (sub-barangay level)
        if (preg_match('/sitio\s+([a-z0-9\s\-]+?)(?=,|\s+barangay|\s+(?:city|municipality)|$)/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        // Pattern 4: "POBLACION" (common barangay name in many cities)
        if (preg_match('/poblacion/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        // Pattern 5: Just "BARANGAY" or "BRGY" keyword (last resort)
        if (preg_match('/(barangay|brgy)/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        return '';
    }
    
    // Check various name format combinations
    private function checkNameFormats($nameA, $nameB) {
        // MEMORY OPTIMIZATION: Limit name parts to prevent memory exhaustion
        $maxSafeParts = 6; // Skip expensive operations for very long names
        
        // Normalize name arrays - filter out very short parts that might be OCR noise
        $nameA = array_values(array_filter($nameA, function($part) { return strlen(trim($part)) > 1; }));
        $nameB = array_values(array_filter($nameB, function($part) { return strlen(trim($part)) > 1; }));
        
        // If names are too long, use simplified matching only
        $isLongName = count($nameA) > $maxSafeParts || count($nameB) > $maxSafeParts;
        
        if ($isLongName) {
            error_log("Long name detected (A: " . count($nameA) . " parts, B: " . count($nameB) . " parts) - using simplified matching");
            // For long names, just check if key parts match
            return $this->matchKeyNameParts($nameA, $nameB);
        }
        
        // NEW: Enhanced matching - check if all name components exist regardless of order
        // This handles Last Name, First Name, Middle Name in ANY order
        if ($this->matchNameComponentsAnyOrder($nameA, $nameB)) return true;
        
        // Format 1: "Last, First Middle" vs "First Middle Last"
        if ($this->matchLastFirstMiddleFormat($nameA, $nameB)) return true;
        if ($this->matchLastFirstMiddleFormat($nameB, $nameA)) return true;
        
        // Format 2: "First Middle Last" vs "First Middle Last" (direct match)
        if ($this->matchDirectFormat($nameA, $nameB)) return true;
        
        // Format 3: "First Last" vs "First Middle Last" (missing middle)
        if ($this->matchWithoutMiddle($nameA, $nameB)) return true;
        if ($this->matchWithoutMiddle($nameB, $nameA)) return true;
        
        // Format 4: Middle name as initial (e.g., "John D Smith" vs "John David Smith")
        if ($this->matchWithMiddleInitial($nameA, $nameB)) return true;
        if ($this->matchWithMiddleInitial($nameB, $nameA)) return true;
        
        // Format 5: Different name orders (e.g., "David John Smith" vs "John David Smith")
        // Only use if names are reasonably sized (already checked above)
        if (count($nameA) <= $maxSafeParts && count($nameB) <= $maxSafeParts) {
            if ($this->matchDifferentOrder($nameA, $nameB)) return true;
            if ($this->matchDifferentOrder($nameB, $nameA)) return true;
        }
        
        // Format 6: Fuzzy matching for partial matches
        return $this->fuzzyMatch(implode(' ', $nameA), implode(' ', $nameB));
    }
    
    // Simplified matching for very long names (prevents memory exhaustion)
    private function matchKeyNameParts($nameA, $nameB) {
        // Take first 3 parts from each name (usually Last, First, Middle)
        $keyPartsA = array_slice($nameA, 0, 3);
        $keyPartsB = array_slice($nameB, 0, 3);
        
        // Check if at least 2 key parts match
        $matches = 0;
        foreach ($keyPartsA as $partA) {
            foreach ($keyPartsB as $partB) {
                if (strlen($partA) >= 3 && strlen($partB) >= 3) {
                    // Case-insensitive match
                    if (strcasecmp($partA, $partB) === 0) {
                        $matches++;
                        break;
                    }
                    // Partial match (one contains the other)
                    if (stripos($partA, $partB) !== false || stripos($partB, $partA) !== false) {
                        $matches++;
                        break;
                    }
                }
            }
        }
        
        // Require at least 2 out of 3 key parts to match
        return $matches >= 2;
    }
    
    /**
     * Enhanced name matching - validates that Last Name, First Name, and Middle Name components
     * are present in ANY order between the two name arrays
     * 
     * @param array $nameA First name array (split by spaces)
     * @param array $nameB Second name array (split by spaces)
     * @return bool True if at least 2 out of 3 name components match (regardless of order)
     */
    private function matchNameComponentsAnyOrder($nameA, $nameB) {
        if (empty($nameA) || empty($nameB)) {
            return false;
        }
        
        // For names with 3 parts (First, Middle, Last), check if all 3 components exist in both
        if (count($nameA) >= 2 && count($nameB) >= 2) {
            $matchCount = 0;
            $totalRequired = min(count($nameA), count($nameB));
            
            // Check each component of nameA against all components of nameB
            foreach ($nameA as $componentA) {
                foreach ($nameB as $componentB) {
                    // Case-insensitive exact match
                    if (strcasecmp($componentA, $componentB) === 0) {
                        $matchCount++;
                        break; // Move to next component in nameA
                    }
                    // Also check for initial matches (e.g., "D" matches "David")
                    if (strlen($componentA) === 1 && strcasecmp($componentA, substr($componentB, 0, 1)) === 0) {
                        $matchCount++;
                        break;
                    }
                    if (strlen($componentB) === 1 && strcasecmp($componentB, substr($componentA, 0, 1)) === 0) {
                        $matchCount++;
                        break;
                    }
                }
            }
            
            // Check validation strictness - use lenient rules only if explicitly requested
            // For building/land registration (strict): require ALL components to match
            // For property revisions (lenient): require at least 2/3 components
            $totalParts = max(count($nameA), count($nameB));
            $isLenient = ($this->validationStrictness ?? 'strict') === 'lenient';
            
            if ($isLenient) {
                // LENIENT MODE: For property revisions
                if ($totalParts >= 3) {
                    // For 3+ part names: Require at least 2 parts to match
                    $requiredMatches = 2;
                } elseif ($totalParts == 2) {
                    // For 2 part names: Require at least 1 part to match
                    $requiredMatches = 1;
                } else {
                    // Single part: must match exactly
                    $requiredMatches = 1;
                }
            } else {
                // STRICT MODE: For building/land registration (default)
                // Require ALL components to match
                $requiredMatches = min(count($nameA), count($nameB));
            }
            
            if ($matchCount >= $requiredMatches) {
                $mode = $isLenient ? 'LENIENT' : 'STRICT';
                error_log("Name match by components: $matchCount components matched ($mode - require at least $requiredMatches out of $totalParts)");
                return true;
            } else {
                $mode = $isLenient ? 'LENIENT' : 'STRICT';
                error_log("Name match FAILED: Only $matchCount components matched ($mode - need at least $requiredMatches out of $totalParts)");
            }
        }
        
        return false;
    }
    
    // Match "Last, First Middle" format against "First Middle Last"
    private function matchLastFirstMiddleFormat($nameA, $nameB) {
        if (count($nameA) >= 2 && count($nameB) >= 3) {
            // Check if first name of A matches first name of B
            if (strcasecmp($nameA[1], $nameB[0]) === 0) {
                // Check if last name of A matches last name of B
                if (strcasecmp($nameA[0], $nameB[count($nameB)-1]) === 0) {
                    return true;
                }
            }
        }
        return false;
    }
    
    // Match direct format (same order)
    private function matchDirectFormat($nameA, $nameB) {
        if (count($nameA) === count($nameB)) {
            $matches = 0;
            for ($i = 0; $i < count($nameA); $i++) {
                if (strcasecmp($nameA[$i], $nameB[$i]) === 0) {
                    $matches++;
                }
            }
            // Require at least 2 out of 3 names to match (or all if fewer names)
            return $matches >= min(2, count($nameA));
        }
        return false;
    }
    
    // Match when one name is missing middle name
    private function matchWithoutMiddle($nameA, $nameB) {
        if (count($nameA) === 2 && count($nameB) === 3) {
            // nameA: [First, Last], nameB: [First, Middle, Last]
            return (strcasecmp($nameA[0], $nameB[0]) === 0 && 
                    strcasecmp($nameA[1], $nameB[2]) === 0);
        }
        return false;
    }
    
    // Match when middle name is abbreviated (initial)
    private function matchWithMiddleInitial($nameA, $nameB) {
        if (count($nameA) === 3 && count($nameB) === 3) {
            $firstMatch = strcasecmp($nameA[0], $nameB[0]) === 0;
            $lastMatch = strcasecmp($nameA[2], $nameB[2]) === 0;
            
            if ($firstMatch && $lastMatch) {
                $middleA = $nameA[1];
                $middleB = $nameB[1];
                
                // Check if one middle name is the initial of the other
                if ((strlen($middleA) === 1 && strcasecmp($middleA, substr($middleB, 0, 1)) === 0) ||
                    (strlen($middleB) === 1 && strcasecmp($middleB, substr($middleA, 0, 1)) === 0)) {
                    return true;
                }
            }
        }
        return false;
    }
    
    // Match different name orders (e.g., "David John Smith" vs "John David Smith")
    // OPTIMIZED: Limit permutation generation to prevent memory exhaustion
    private function matchDifferentOrder($nameA, $nameB) {
        // MEMORY OPTIMIZATION: Limit permutation generation to max 5 parts
        // For longer names, only check a few key combinations instead of all permutations
        $maxParts = 5;
        
        // Handle different lengths by trying various combinations
        if (count($nameA) >= 2 && count($nameB) >= 2) {
            // If names are too long, use simplified matching instead of full permutations
            if (count($nameA) > $maxParts || count($nameB) > $maxParts) {
                // For long names, just check if key parts (first 3) match in any order
                $keyPartsA = array_slice($nameA, 0, 3);
                $keyPartsB = array_slice($nameB, 0, 3);
                
                // Simple check: see if all key parts from A appear in B (in any order)
                $allMatch = true;
                foreach ($keyPartsA as $partA) {
                    $found = false;
                    foreach ($keyPartsB as $partB) {
                        if (strcasecmp($partA, $partB) === 0 || 
                            (strlen($partA) >= 3 && strlen($partB) >= 3 && 
                             (stripos($partA, $partB) !== false || stripos($partB, $partA) !== false))) {
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) {
                        $allMatch = false;
                        break;
                    }
                }
                return $allMatch;
            }
            
            // For shorter names, use permutation matching (but limit recursion depth)
            try {
                // Create arrays of all possible name combinations for both names
                $permutationsA = $this->getPermutations($nameA);
                $permutationsB = $this->getPermutations($nameB);
                
                // Limit the number of comparisons to prevent memory issues
                $maxComparisons = 100; // Limit total comparisons
                $comparisonCount = 0;
                
                // Check if any permutation matches
                foreach ($permutationsA as $permA) {
                    foreach ($permutationsB as $permB) {
                        $comparisonCount++;
                        if ($comparisonCount > $maxComparisons) {
                            break 2; // Break out of both loops
                        }
                        if ($this->matchDirectFormat($permA, $permB)) {
                            return true;
                        }
                    }
                }
            } catch (Exception $e) {
                error_log("Permutation matching error (likely memory): " . $e->getMessage());
                // Fall back to simple matching
                return $this->matchDirectFormat($nameA, $nameB);
            }
            
            // Also try matching with different lengths (handle titles like Jr., Sr.)
            if (count($nameA) !== count($nameB)) {
                // Try matching by removing common titles/prefixes
                $cleanA = $this->removeCommonTitles($nameA);
                $cleanB = $this->removeCommonTitles($nameB);
                
                if ($cleanA !== $nameA || $cleanB !== $nameB) {
                    // Only proceed if cleaned names are still reasonable size
                    if (count($cleanA) <= $maxParts && count($cleanB) <= $maxParts) {
                        try {
                            $permCleanA = $this->getPermutations($cleanA);
                            $permCleanB = $this->getPermutations($cleanB);
                            
                            $comparisonCount = 0;
                            foreach ($permCleanA as $permA) {
                                foreach ($permCleanB as $permB) {
                                    $comparisonCount++;
                                    if ($comparisonCount > $maxComparisons) {
                                        break 2;
                                    }
                                    if ($this->matchDirectFormat($permA, $permB)) {
                                        return true;
                                    }
                                }
                            }
                        } catch (Exception $e) {
                            error_log("Permutation matching error (cleaned names): " . $e->getMessage());
                            // Fall back to simple matching
                            return $this->matchDirectFormat($cleanA, $cleanB);
                        }
                    }
                }
            }
        }
        return false;
    }
    
    // Remove common titles and prefixes from name arrays
    private function removeCommonTitles($nameArray) {
        $titles = ['jr', 'sr', 'mr', 'mrs', 'ms', 'dr', 'prof'];
        $cleanArray = [];
        
        foreach ($nameArray as $name) {
            if (!in_array(strtolower($name), $titles)) {
                $cleanArray[] = $name;
            }
        }
        
        return $cleanArray;
    }
    
    // Generate all permutations of a name array
    // OPTIMIZED: Limit recursion depth and add memory protection
    private function getPermutations($nameArray, $depth = 0) {
        $maxDepth = 6; // Limit recursion depth to prevent memory exhaustion
        
        // Memory protection: If array is too large, return early
        if (count($nameArray) > $maxDepth || $depth > $maxDepth) {
            // Return just the original array for very long names
            return [$nameArray];
        }
        
        if (count($nameArray) <= 1) {
            return [$nameArray];
        }
        
        // Check available memory before proceeding
        $memoryLimit = ini_get('memory_limit');
        $memoryUsage = memory_get_usage(true);
        $freeMemory = $this->getMemoryInBytes($memoryLimit) - $memoryUsage;
        
        // If less than 50MB free, skip permutations
        if ($freeMemory < 50 * 1024 * 1024) {
            error_log("Low memory detected, skipping permutations. Free: " . round($freeMemory / 1024 / 1024) . "MB");
            return [$nameArray];
        }
        
        $permutations = [];
        for ($i = 0; $i < count($nameArray); $i++) {
            $rest = array_merge(array_slice($nameArray, 0, $i), array_slice($nameArray, $i + 1));
            $subPermutations = $this->getPermutations($rest, $depth + 1);
            
            foreach ($subPermutations as $subPerm) {
                $permutations[] = array_merge([$nameArray[$i]], $subPerm);
            }
            
            // Safety check: Limit total permutations to prevent memory exhaustion
            if (count($permutations) > 120) { // 5! = 120, so max for 5 items
                error_log("Permutation limit reached, stopping generation");
                break;
            }
        }
        
        return $permutations;
    }
    
    // Helper function to convert memory limit string to bytes
    private function getMemoryInBytes($memoryLimit) {
        if (empty($memoryLimit) || $memoryLimit === '-1') {
            // Unlimited memory
            return PHP_INT_MAX;
        }
        
        $memoryLimit = trim($memoryLimit);
        $last = strtolower(substr($memoryLimit, -1));
        $value = (int) $memoryLimit;
        
        switch($last) {
            case 'g':
                $value *= 1024;
            case 'm':
                $value *= 1024;
            case 'k':
                $value *= 1024;
        }
        
        return $value;
    }

    private function namesLooseContains($candidate, $raw) {
        $c = $this->normalizeText($candidate);
        $r = $this->normalizeText($raw);
        if ($c === '' || $r === '') return false;
        $parts = array_values(array_filter(explode(' ', $c), fn($t) => strlen($t) > 2));
        if (count($parts) < 2) return false;
        $hits = 0;
        foreach ($parts as $p) {
            if (strpos($r, $p) !== false) { $hits++; }
        }
        return $hits >= 2;
    }
    
    private function getCurrentPropertyOwner($formData) {
        try {
            // Get current property owner based on TDN from form data
            if (isset($formData['tdn']) && !empty($formData['tdn'])) {
                $stmt = $this->pdo->prepare("
                    SELECT o.Owner_ID, o.Fname, o.Mname, o.Lname, o.Address, o.Contact, o.TDN
                    FROM owner o
                    WHERE o.TDN = ?
                ");
                $stmt->execute([$formData['tdn']]);
                $owner = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($owner) {
                    $owner['full_name'] = trim($owner['Fname'] . ' ' . $owner['Mname'] . ' ' . $owner['Lname']);
                    return $owner;
                }
            }
        } catch (Exception $e) {
            // Log error but continue
        }
        
        return null;
    }
    
    private function getNewInformation($formData) {
        $newInfo = [];
        
        // Get new name from form data
        // First check if full name is provided directly
        if (!empty($formData['new_full_name'])) {
            $newInfo['new_name'] = trim($formData['new_full_name']);
        } 
        // Otherwise construct from individual parts
        elseif (isset($formData['new_owner_firstname']) || isset($formData['new_owner_lastname'])) {
            $firstName = $formData['new_owner_firstname'] ?? '';
            $middleName = $formData['new_owner_middlename'] ?? '';
            $lastName = $formData['new_owner_lastname'] ?? '';
            $newInfo['new_name'] = trim($firstName . ' ' . $middleName . ' ' . $lastName);
        }
        
        // Get new address from form data
        if (isset($formData['new_owner_address'])) {
            $newInfo['new_address'] = $formData['new_owner_address'];
        }
        
        // Only return valid new info if we have at least a name
        if (empty($newInfo['new_name']) || strlen($newInfo['new_name']) < 3) {
            return null;
        }
        
        return $newInfo;
    }
    
    private function searchRevisionRecords($idData) {
        $matches = [];
        
        try {
            // Search in pending_revisions table
            $stmt = $this->pdo->prepare("
                SELECT id, new_owner_name, new_owner_address, owner_id, status
                FROM pending_revisions 
                WHERE new_owner_name LIKE ? OR new_owner_address LIKE ?
            ");
            
            $namePattern = '%' . $idData['name'] . '%';
            $addressPattern = '%' . $idData['address'] . '%';
            
            $stmt->execute([$namePattern, $addressPattern]);
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($records as $record) {
                $nameMatch = $this->fuzzyMatch($idData['name'], $record['new_owner_name']);
                $addressMatch = $this->fuzzyMatch($idData['address'], $record['new_owner_address']);
                
                $matches[] = [
                    'source' => 'pending_revision',
                    'revision_id' => $record['id'],
                    'owner_id' => $record['owner_id'],
                    'name' => $record['new_owner_name'],
                    'address' => $record['new_owner_address'],
                    'status' => $record['status'],
                    'name_match' => $nameMatch,
                    'address_match' => $addressMatch
                ];
            }
        } catch (Exception $e) {
            // Log error but continue
        }
        
        return $matches;
    }
    
    private function fuzzyMatch($str1, $str2) {
        // Normalize both strings using the same method as name matching
        $str1 = $this->normalizeText($str1);
        $str2 = $this->normalizeText($str2);
        
        if (empty($str1) || empty($str2)) {
            return false;
        }
        
        // STRICT: Check if strings are very similar (90% or more)
        // Removed "contains" check - it was too lenient
        similar_text($str1, $str2, $percent);
        
        error_log("Fuzzy match similarity: $percent% ('$str1' vs '$str2')");
        
        // Require 90% similarity (much stricter than 70%)
        return $percent >= 90;
    }
    
    // Helper method to identify which name format matched
    private function getMatchedNameFormat($extractedName, $databaseName) {
        $nameA = array_values(array_filter(explode(' ', $this->normalizeText($extractedName)), fn($t) => strlen($t) > 1));
        $nameB = array_values(array_filter(explode(' ', $this->normalizeText($databaseName)), fn($t) => strlen($t) > 1));
        
        if ($this->matchLastFirstMiddleFormat($nameA, $nameB)) {
            return "Last, First Middle format";
        }
        if ($this->matchLastFirstMiddleFormat($nameB, $nameA)) {
            return "First Middle Last format";
        }
        if ($this->matchDirectFormat($nameA, $nameB)) {
            return "Direct format match";
        }
        if ($this->matchWithoutMiddle($nameA, $nameB)) {
            return "Missing middle name";
        }
        if ($this->matchWithMiddleInitial($nameA, $nameB)) {
            return "Middle name/initial variation";
        }
        
        return "Fuzzy match";
    }
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['id_image'])) {
    try {
        // Clean output buffer before starting (only if buffer exists)
        if (ob_get_level() > 0) ob_clean();
        
        // Check if file upload was successful
        if (!isset($_FILES['id_image']) || $_FILES['id_image']['error'] !== UPLOAD_ERR_OK) {
            $error_code = isset($_FILES['id_image']) ? $_FILES['id_image']['error'] : 'NO_FILE';
            $error_msg = 'File upload error: ' . $error_code;
            error_log($error_msg);
            if (ob_get_level() > 0) ob_clean();
            echo json_encode(['success' => false, 'error' => 'File upload failed. Please ensure you selected a valid image file.']);
            if (ob_get_level() > 0) ob_end_flush();
            exit;
        }
        
        // Use absolute path for uploads directory to avoid path issues on server
        $uploadDir = __DIR__ . '/../uploads/';
        
        // More lenient MIME type checking for online servers
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/pjpeg', 'image/x-png'];
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        $fileExtension = strtolower(pathinfo($_FILES['id_image']['name'], PATHINFO_EXTENSION));
        $fileMimeType = $_FILES['id_image']['type'];
        
        // Check both MIME type and file extension (some servers report MIME types incorrectly)
        $validType = in_array($fileMimeType, $allowedTypes) || in_array($fileExtension, $allowedExtensions);
        
        if (!$validType) {
            $error_msg = 'Invalid file type: ' . $fileMimeType . ' (extension: ' . $fileExtension . ')';
            error_log($error_msg);
            if (ob_get_level() > 0) ob_clean();
            echo json_encode(['success' => false, 'error' => 'Invalid file type. Please upload JPG, PNG, or GIF images only.']);
            if (ob_get_level() > 0) ob_end_flush();
            exit;
        }
        
        // Create uploads directory if it doesn't exist (with error handling for online servers)
        if (!is_dir($uploadDir)) {
            try {
                if (!mkdir($uploadDir, 0755, true)) {
                    // Try with 0777 if 0755 fails (some servers require more permissive)
                    if (!mkdir($uploadDir, 0777, true)) {
                        $error_msg = "Failed to create uploads directory: " . $uploadDir;
                        error_log($error_msg);
                        if (ob_get_level() > 0) ob_clean();
                        echo json_encode(['success' => false, 'error' => 'Failed to create upload directory. Please contact administrator.']);
                        if (ob_get_level() > 0) ob_end_flush();
                        exit;
                    }
                }
                error_log("Created uploads directory: " . $uploadDir);
            } catch (Exception $e) {
                error_log("Error creating uploads directory: " . $e->getMessage());
                if (ob_get_level() > 0) ob_clean();
                echo json_encode(['success' => false, 'error' => 'Upload directory error. Please contact administrator.']);
                if (ob_get_level() > 0) ob_end_flush();
                exit;
            }
        }
        
        // Check if directory is writable
        if (!is_writable($uploadDir)) {
            $error_msg = "Upload directory is not writable: " . $uploadDir;
            error_log($error_msg);
            // Try to change permissions (may fail on some servers, but worth trying)
            @chmod($uploadDir, 0777);
            if (!is_writable($uploadDir)) {
                if (ob_get_level() > 0) ob_clean();
                echo json_encode(['success' => false, 'error' => 'Upload directory not writable. Please contact administrator.']);
                if (ob_get_level() > 0) ob_end_flush();
                exit;
            }
        }
        
        $fileName = uniqid() . '_' . time() . '_' . basename($_FILES['id_image']['name']);
        $uploadPath = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['id_image']['tmp_name'], $uploadPath)) {
            error_log("File uploaded successfully to: " . $uploadPath);
            
            try {
                // Always use IDOCRProcessor which now has OCR.space fallback
                $processor = new IDOCRProcessor($pdo);
                error_log("Using IDOCRProcessor with OCR.space fallback");
            } catch (Exception $e) {
                $error_msg = "Failed to create OCR Processor: " . $e->getMessage();
                error_log($error_msg);
                if (ob_get_level() > 0) ob_clean();
                echo json_encode(['success' => false, 'error' => 'Failed to initialize processor']);
                if (ob_get_level() > 0) ob_end_flush();
                exit;
            }

            $formData = [
                // Validation mode
                'validation_mode' => $_POST['validation_mode'] ?? 'current_only',
                
                // Validation strictness: 'strict' (default) for building/land registration, 'lenient' for property revisions
                // If not specified, defaults to 'strict' to maintain compatibility
                'validation_strictness' => $_POST['validation_strictness'] ?? 'strict',
                
                // Current owner information (always required)
                'current_full_name' => $_POST['current_full_name'] ?? '',
                'current_address' => $_POST['current_address'] ?? '',
                'current_tdn' => $_POST['current_tdn'] ?? $_POST['tdn'] ?? '',
                
                // New owner information (only if changing ownership)
                'new_full_name' => $_POST['new_full_name'] ?? '',
                'new_owner_firstname' => $_POST['new_owner_firstname'] ?? '',
                'new_owner_middlename' => $_POST['new_owner_middlename'] ?? '',
                'new_owner_lastname' => $_POST['new_owner_lastname'] ?? '',
                'new_owner_address' => $_POST['new_owner_address'] ?? '',
                
                // Legacy fields (for backward compatibility)
                'full_name' => $_POST['full_name'] ?? '',
                'address' => $_POST['address'] ?? '',
                'tdn' => $_POST['tdn'] ?? '',
                
                // Individual name fields (for building/land registration)
                'first_name' => $_POST['first_name'] ?? '',
                'middle_name' => $_POST['middle_name'] ?? '',
                'last_name' => $_POST['last_name'] ?? '',
                'province' => $_POST['province'] ?? '',
                'city' => $_POST['city'] ?? '',
                'barangay' => $_POST['barangay'] ?? ''
            ];
            
            // Wrap processID in try-catch to handle any errors gracefully
            try {
                $result = $processor->processID($uploadPath, $formData);
                
                // Ensure result is an array
                if (!is_array($result)) {
                    error_log("Warning: processID returned non-array result");
                    $result = ['success' => false, 'error' => 'Invalid response from processor'];
                }
                
                // Ensure validation structure exists
                if (!isset($result['validation']) || !is_array($result['validation'])) {
                    error_log("Warning: Missing validation in result, adding fallback");
                    $result['validation'] = [
                        'name_match' => false,
                        'address_match' => false,
                        'overall_match' => false,
                        'confidence' => 0
                    ];
                }
                
            } catch (Exception $e) {
                error_log("Error in processID: " . $e->getMessage());
                error_log("Stack trace: " . $e->getTraceAsString());
                $result = [
                    'success' => false,
                    'error' => 'OCR processing failed: ' . $e->getMessage(),
                    'validation' => [
                        'name_match' => false,
                        'address_match' => false,
                        'overall_match' => false,
                        'confidence' => 0
                    ],
                    'fallback_mode' => true
                ];
            } catch (Throwable $e) {
                error_log("Fatal error in processID: " . $e->getMessage());
                $result = [
                    'success' => false,
                    'error' => 'System error during OCR processing',
                    'validation' => [
                        'name_match' => false,
                        'address_match' => false,
                        'overall_match' => false,
                        'confidence' => 0
                    ],
                    'fallback_mode' => true
                ];
            }
            
            // DO NOT delete the file - keep it for form submission
            // Add the file path to the result so it can be used in the form
            $result['uploaded_file_path'] = 'uploads/' . $fileName; // Use relative path for form
            
            // Clean output buffer and send JSON response
            if (ob_get_level() > 0) ob_clean();
            
            // Sanitize result data for JSON encoding (remove any problematic characters)
            // Remove raw_text if it's too large or contains binary data
            $checkEncoding = function_exists('mb_check_encoding');
            if (isset($result['raw_text'])) {
                if (strlen($result['raw_text']) > 50000) {
                    unset($result['raw_text']);
                    $result['raw_text_truncated'] = true;
                } elseif ($checkEncoding && !mb_check_encoding($result['raw_text'], 'UTF-8')) {
                    unset($result['raw_text']);
                    $result['raw_text_truncated'] = true;
                }
            }
            
            // Ensure all strings in result are UTF-8 encoded and safe for JSON
            // Always sanitize (function has fallbacks if mb_* not available)
            $result = sanitizeArrayForJson($result);
            
            // Ensure JSON encoding doesn't fail (handle special characters properly for online servers)
            $jsonResponse = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            
            if ($jsonResponse === false) {
                // JSON encoding failed - return safe error response
                error_log("JSON encoding failed: " . json_last_error_msg());
                // Remove any problematic data and try again
                unset($result['raw_text']);
                unset($result['extracted_data']);
                $jsonResponse = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($jsonResponse === false) {
                    // Still failed - return minimal safe response
                    if (ob_get_level() > 0) ob_clean();
                    echo json_encode([
                        'success' => false,
                        'error' => 'Failed to process response',
                        'validation' => [
                            'name_match' => false,
                            'address_match' => false,
                            'overall_match' => false
                        ],
                        'fallback_mode' => true
                    ]);
                    if (ob_get_level() > 0) ob_end_flush();
                    exit;
                } else {
                    if (ob_get_level() > 0) ob_clean();
                    echo $jsonResponse;
                    if (ob_get_level() > 0) ob_end_flush();
                    exit;
                }
            } else {
                if (ob_get_level() > 0) ob_clean();
                echo $jsonResponse;
                if (ob_get_level() > 0) ob_end_flush();
                exit;
            }
        } else {
            $error_msg = "Failed to move uploaded file to: " . $uploadPath;
            error_log($error_msg);
            if (ob_get_level() > 0) ob_clean();
            echo json_encode(['success' => false, 'error' => 'File upload failed. Please try again.']);
            if (ob_get_level() > 0) ob_end_flush();
            exit;
        }
    } catch (Exception $e) {
        // Clean output buffer before sending error response
        if (ob_get_level() > 0) ob_clean();
        $error_msg = "ID validation error: " . $e->getMessage();
        error_log($error_msg);
        error_log("Stack trace: " . $e->getTraceAsString());
        echo json_encode(['success' => false, 'error' => 'Validation error occurred. Please try again.']);
        if (ob_get_level() > 0) ob_end_flush();
        exit;
    } catch (Throwable $e) {
        // Catch fatal errors for online servers (PHP 7+)
        if (ob_get_level() > 0) ob_clean();
        error_log("Fatal ID validation error: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'System error. Please contact administrator.']);
        if (ob_get_level() > 0) ob_end_flush();
        exit;
    }
} else {
    // Debug endpoint - return system status
    try {
        // Clean output buffer
        if (ob_get_level() > 0) ob_clean();
        
        $uploadDir = __DIR__ . '/../uploads/';
        $debugInfo = [
            'success' => true,
            'debug' => true,
            'message' => 'Debug endpoint - system status',
            'php_version' => PHP_VERSION,
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'upload_dir_exists' => is_dir($uploadDir),
            'upload_dir_writable' => is_writable($uploadDir),
            'upload_dir_path' => $uploadDir,
            'database_connected' => isset($pdo) && $pdo !== false,
            'tesseract_available' => false,
            'shell_exec_available' => false,
            'pdo_info' => 'PDO connection check passed',
            'server_time' => date('Y-m-d H:i:s'),
            'memory_usage' => memory_get_usage(true),
            'max_execution_time' => ini_get('max_execution_time'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'error_log_path' => ini_get('error_log'),
            'disabled_functions' => ini_get('disable_functions')
        ];

        // Check if shell_exec is available
        $debugInfo['shell_exec_available'] = function_exists('shell_exec') && 
            !in_array('shell_exec', explode(',', ini_get('disable_functions')));
        
        // Check if Tesseract is available (only if shell_exec is available)
        if ($debugInfo['shell_exec_available']) {
            $testCommand = 'tesseract --version 2>&1';
            $testOutput = shell_exec($testCommand);
            if (!empty($testOutput) && strpos($testOutput, 'tesseract') !== false) {
                $debugInfo['tesseract_available'] = true;
                $debugInfo['tesseract_version'] = trim($testOutput);
            } else {
                $debugInfo['tesseract_error'] = 'Tesseract not found or not working';
            }
        } else {
            $debugInfo['tesseract_error'] = 'shell_exec() not available - OCR will use fallback mode';
        }

        // Test processor creation
        try {
            $testProcessor = new IDOCRProcessor($pdo);
            $debugInfo['processor_creation'] = 'Success';
        } catch (Exception $e) {
            $debugInfo['processor_creation'] = 'Failed: ' . $e->getMessage();
        }

        if (ob_get_level() > 0) ob_clean();
        echo json_encode($debugInfo);
        if (ob_get_level() > 0) ob_end_flush();
        exit;
    } catch (Exception $e) {
            if (ob_get_level() > 0) ob_clean();
            echo json_encode([
                'success' => false,
                'error' => 'Debug endpoint error: ' . $e->getMessage(),
                'debug' => true
            ]);
            if (ob_get_level() > 0) ob_end_flush();
            exit;
    }
}

// Enhanced OCR Processing with Cross-Platform Support
if (isset($useEnhanced) && $useEnhanced && class_exists('EnhancedOCRProcessor')) {
    try {
        $enhancedProcessor = new EnhancedOCRProcessor($pdo);
        
        // Override the main processing function
        function processIDEnhanced($imagePath, $formData = []) {
            global $enhancedProcessor;
            return $enhancedProcessor->processID($imagePath, $formData);
        }
        
        // Log that enhanced processor is being used
        error_log("OCR: Using Enhanced OCR Processor for cross-platform compatibility");
        
    } catch (Exception $e) {
        error_log("OCR: Failed to initialize Enhanced OCR Processor: " . $e->getMessage());
    }
}
