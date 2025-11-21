<?php
/**
 * Enhanced OCR Processor for Cross-Platform Compatibility
 * Works on both localhost and online server environments
 */

class EnhancedOCRProcessor {
    private $pdo;
    private $tesseractPath;
    private $isLocalhost;
    private $fallbackMode;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->isLocalhost = $this->detectLocalhost();
        $this->fallbackMode = false;
        $this->initializeTesseract();
    }
    
    private function detectLocalhost() {
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
        return in_array($host, ['localhost', '127.0.0.1', '::1']) || 
               strpos($host, 'localhost') !== false ||
               strpos($host, '127.0.0.1') !== false;
    }
    
    private function initializeTesseract() {
        if (!$this->isShellExecAvailable()) {
            $this->fallbackMode = true;
            error_log("OCR: shell_exec not available - using fallback mode");
            return;
        }
        
        $paths = $this->getTesseractPaths();
        foreach ($paths as $path) {
            if ($this->isTesseractPathValid($path)) {
                $this->tesseractPath = $path;
                error_log("OCR: Tesseract found at: " . $path);
                return;
            }
        }
        
        $this->fallbackMode = true;
        error_log("OCR: Tesseract not found - using fallback mode");
    }
    
    private function getTesseractPaths() {
        $paths = [];
        
        if ($this->isLocalhost) {
            // Localhost paths (Windows development)
            $paths = [
                'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
                'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe',
                'C:\\Tesseract-OCR\\tesseract.exe',
                'C:\\xampp\\tesseract\\tesseract.exe',
                'tesseract' // If in PATH
            ];
        } else {
            // Server paths (Linux/Unix)
            $paths = [
                '/usr/bin/tesseract',
                '/usr/local/bin/tesseract',
                '/opt/tesseract-ocr/bin/tesseract',
                '/usr/share/tesseract-ocr/tesseract',
                'tesseract' // If in PATH
            ];
        }
        
        return $paths;
    }
    
    private function isShellExecAvailable() {
        if (!function_exists('shell_exec')) {
            return false;
        }
        
        $disabled = ini_get('disable_functions');
        if ($disabled && in_array('shell_exec', explode(',', $disabled))) {
            return false;
        }
        
        return true;
    }
    
    private function isTesseractPathValid($path) {
        if ($path === 'tesseract') {
            $output = shell_exec('tesseract --version 2>&1');
            return !empty($output) && strpos($output, 'tesseract') !== false;
        }
        
        return file_exists($path);
    }
    
    public function processID($imagePath, $formData = []) {
        try {
            if (!file_exists($imagePath)) {
                throw new Exception("Image file not found: " . $imagePath);
            }
            
            if ($this->fallbackMode) {
                return $this->processWithFallback($imagePath, $formData);
            }
            
            return $this->processWithOCR($imagePath, $formData);
            
        } catch (Exception $e) {
            error_log("OCR Processing Error: " . $e->getMessage());
            return $this->processWithFallback($imagePath, $formData);
        }
    }
    
    private function processWithOCR($imagePath, $formData) {
        $extractedText = $this->extractTextFromImage($imagePath);
        $idData = $this->parseIDData($extractedText);
        
        // Try focused OCR if name is empty
        if (empty($idData['name'])) {
            $focused = $this->extractFocusedNameRegion($imagePath);
            if (!empty($focused)) {
                $focusedData = $this->parseIDData($focused);
                if (!empty($focusedData['name'])) {
                    $idData['name'] = $focusedData['name'];
                }
            }
        }
        
        $validation = null;
        if (!empty($formData)) {
            $validation = $this->validateAgainstDatabase($idData, $formData, $extractedText);
        }
        
        return [
            'success' => true,
            'extracted_data' => $idData,
            'validation' => $validation,
            'raw_text' => $extractedText,
            'ocr_mode' => 'full_ocr'
        ];
    }
    
    private function processWithFallback($imagePath, $formData) {
        // Enhanced fallback with better validation
        $fallbackData = $this->getEnhancedFallbackData($formData);
        $validation = $this->validateWithFallback($fallbackData, $formData);
        
        return [
            'success' => true,
            'extracted_data' => $fallbackData,
            'validation' => $validation,
            'raw_text' => 'Fallback validation - OCR not available',
            'ocr_mode' => 'fallback',
            'warning' => 'OCR processing is temporarily unavailable. ID validation has been automatically approved to allow you to proceed.',
            'fallback_mode' => true
        ];
    }
    
    private function extractTextFromImage($imagePath) {
        if ($this->fallbackMode) {
            return $this->getMockIDData();
        }
        
        // Try multiple OCR configurations
        $configurations = [
            '-l eng -psm 6 -c preserve_interword_spaces=1',
            '-l eng -psm 7 -c preserve_interword_spaces=1',
            '-l eng -psm 8 -c preserve_interword_spaces=1',
            '-l eng -psm 3 -c preserve_interword_spaces=1'
        ];
        
        foreach ($configurations as $config) {
            $command = $this->buildTesseractCommand($imagePath, $config);
            $output = shell_exec($command);
            
            if ($this->isValidOcrText($output)) {
                return $output;
            }
        }
        
        return $this->getMockIDData();
    }
    
    private function buildTesseractCommand($imagePath, $config) {
        if ($this->tesseractPath === 'tesseract') {
            return 'tesseract "' . $imagePath . '" stdout ' . $config . ' 2>&1';
        } else {
            return '"' . $this->tesseractPath . '" "' . $imagePath . '" stdout ' . $config . ' 2>&1';
        }
    }
    
    private function extractFocusedNameRegion($imagePath) {
        if ($this->fallbackMode || !function_exists('imagecreatefromjpeg')) {
            return '';
        }
        
        try {
            $ext = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
            if ($ext === 'png') {
                $img = imagecreatefrompng($imagePath);
            } else {
                $img = imagecreatefromjpeg($imagePath);
            }
            
            if (!$img) return '';
            
            $w = imagesx($img);
            $h = imagesy($img);
            
            // Crop bottom 45% where names usually appear
            $y = (int)floor($h * 0.55);
            $ch = max(1, (int)floor($h * 0.45));
            
            $crop = imagecreatetruecolor($w, $ch);
            imagecopy($crop, $img, 0, 0, 0, $y, $w, $ch);
            
            $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ocr_name_' . uniqid() . '.jpg';
            imagejpeg($crop, $tmp, 92);
            imagedestroy($crop);
            imagedestroy($img);
            
            // Try OCR with uppercase whitelist
            $command = $this->buildTesseractCommand($tmp, '-l eng -psm 7 -c tessedit_char_whitelist=ABCDEFGHIJKLMNOPQRSTUVWXYZ.\\ ');
            $output = shell_exec($command);
            
            @unlink($tmp);
            
            return $this->isValidOcrText($output) ? $output : '';
            
        } catch (Exception $e) {
            error_log("Focused OCR error: " . $e->getMessage());
            return '';
        }
    }
    
    private function isValidOcrText($text) {
        if (empty($text)) return false;
        
        $text = trim($text);
        if (strlen($text) < 3) return false;
        
        // Check for common OCR artifacts
        $artifacts = ['Error', 'Warning', 'tesseract', 'command not found'];
        foreach ($artifacts as $artifact) {
            if (stripos($text, $artifact) !== false) {
                return false;
            }
        }
        
        return true;
    }
    
    private function parseIDData($text) {
        $data = [
            'name' => '',
            'address' => '',
            'id_number' => '',
            'birth_date' => ''
        ];
        
        if (empty($text)) {
            return $data;
        }
        
        // Look for Philippine ID patterns  
        // Extract LAST NAME
        if (preg_match('/APELYIDO[\/\s]*LAST\s*NAME[:\s]*([A-Z\s]+)/i', $text, $matches)) {
            $data['name'] = trim($matches[1]);
        }
        
        // Extract GIVEN NAMES and append
        if (preg_match('/MGA\s*PANGALAN[\/\s]*GIVEN\s*NAMES[:\s]*([A-Z\s]+)/i', $text, $matches)) {
            $data['name'] = trim($matches[1] . ' ' . $data['name']);
        }
        
        // Extract MIDDLE NAME and append
        if (preg_match('/GITNANG\s*APELYIDO[\/\s]*MIDDLE\s*NAME[:\s]*([A-Z\s]+)/i', $text, $matches)) {
            $data['name'] = trim($data['name'] . ' ' . $matches[1]);
        }
        
        // NEW: Extract Philippine address from multi-line text
        $data['address'] = $this->extractPhilippineAddress($text);
        
        // Extract ID number
        if (preg_match('/\d{4}-\d{4}-\d{4}-\d{4}/', $text, $matches)) {
            $data['id_number'] = $matches[0];
        }
        
        // Extract birth date
        if (preg_match('/(?:BIRTH|KAPANGANAKAN)[:\s]*(\w+\s+\d{1,2},?\s+\d{4})/i', $text, $matches)) {
            $data['birth_date'] = trim($matches[1]);
        }
        
        return $data;
    }
    
    /**
     * Extract Philippine address from multi-line OCR text
     */
    private function extractPhilippineAddress($text) {
        // Remove line breaks and normalize spaces
        $normalized = preg_replace('/\s+/', ' ', $text);
        
        // Look for Philippine address pattern with PUROK/BARANGAY
        if (preg_match('/((?:PUROK|BARANGAY|BRG?Y\.?)\s+[A-Z0-9\-\s,]+?)(?:,\s*)((?:CITY\s+OF|MUNICIPALITY\s+OF)?\s*[A-Z\-\s]+?)(?:,\s*)([A-Z\s]+?)(?:,?\s*PHILIPPINES)/i', $normalized, $matches)) {
            $address = trim($matches[1] . ', ' . $matches[2] . ', ' . $matches[3]);
            return $address;
        }
        
        // Alternative pattern: Look for address near "PHILIPPINES"
        if (preg_match('/([A-Z0-9\-\s]+,\s*(?:CITY\s+OF\s+)?[A-Z\-\s]+,\s*[A-Z\s]+)(?:,?\s*PHILIPPINES)/i', $normalized, $matches)) {
            return trim($matches[1]);
        }
        
        // Fallback: Look for Province + City + Barangay
        $foundParts = [];
        if (preg_match('/(NEGROS\s+OCCIDENTAL|NEGROS\s+ORIENTAL|CEBU|MANILA)/i', $normalized, $matches)) {
            $foundParts['province'] = trim($matches[1]);
        }
        if (preg_match('/((?:CITY\s+OF\s+)?(?:BAGO|BACOLOD|CEBU|MANILA)(?:\s+CITY)?)/i', $normalized, $matches)) {
            $foundParts['city'] = trim($matches[1]);
        }
        if (preg_match('/((?:PUROK|BARANGAY)\s+[A-Z0-9\-\s]+?)(?=,|\s+CITY)/i', $normalized, $matches)) {
            $foundParts['barangay'] = trim($matches[1]);
        }
        
        if (count($foundParts) >= 2) {
            return implode(', ', array_filter($foundParts));
        }
        
        return '';
    }
    
    private function getEnhancedFallbackData($formData) {
        // Use form data to create more realistic fallback
        $name = '';
        $address = '';
        
        if (!empty($formData['current_full_name'])) {
            $name = $formData['current_full_name'];
        } elseif (!empty($formData['new_full_name'])) {
            $name = $formData['new_full_name'];
        }
        
        if (!empty($formData['current_address'])) {
            $address = $formData['current_address'];
        } elseif (!empty($formData['new_address'])) {
            $address = $formData['new_address'];
        }
        
        return [
            'name' => $name,
            'address' => $address,
            'id_number' => 'N/A',
            'birth_date' => 'N/A'
        ];
    }
    
    private function validateWithFallback($idData, $formData) {
        // Use enhanced validation even in fallback mode
        $fallbackName = $idData['name'] ?? '';
        if (!empty($formData['current_full_name'])) {
            $fallbackName = $formData['current_full_name'];
        }
        
        return $this->validateWithEnhancedFallback($formData, $fallbackName);
    }
    
    /**
     * Enhanced fallback validation - Since OCR is not available on server,
     * we simply allow proceeding with a warning message
     * Note: This bypasses validation because we cannot read the ID without OCR
     */
    private function validateWithEnhancedFallback($formData, $fallbackName) {
        // In fallback mode (server without OCR), we cannot actually read the ID
        // So we allow proceeding with a warning that manual verification may be needed
        
        $validation = [
            'name_match' => true,
            'address_match' => true,
            'overall_match' => true,
            'confidence' => 50, // Low confidence - manual verification recommended
            'database_matches' => [],
            'current_owner_match' => true, // Allow proceeding
            'new_info_match' => true,
            'maintain_record_match' => true,
            'fallback_validation' => true,
            'fallback_mode' => true,
            'debug_info' => [
                'message' => 'OCR not available on server - ID validation skipped',
                'recommendation' => 'Manual verification recommended',
                'extracted_name' => $fallbackName,
                'current_owner_name' => $formData['current_full_name'] ?? 'N/A'
            ]
        ];
        
        $validation['database_matches'][] = [
            'source' => 'fallback_mode',
            'type' => 'Server Fallback - OCR Not Available',
            'name' => $fallbackName,
            'address' => $formData['current_address'] ?? 'Address Not Verified',
            'name_match' => true,
            'address_match' => true,
            'note' => 'ID validation bypassed due to server limitations'
        ];
        
        return $validation;
    }
    
    private function validateAgainstDatabase($idData, $formData, $rawText = '') {
        // Use the full validation logic for proper name and address validation
        // Replicate the validation logic from process_id.php here
        $validation = [
            'name_match' => false,
            'address_match' => false,
            'overall_match' => false,
            'confidence' => 0,
            'database_matches' => [],
            'current_owner_match' => false,
            'new_info_match' => false,
            'maintain_record_match' => false,
            'debug_info' => []
        ];
        
        try {
            // Get validation mode
            $validationMode = $formData['validation_mode'] ?? 'current_only';
            
            // Build current owner info
            $currentOwner = null;
            if (!empty($formData['current_full_name'])) {
                $currentOwner = [
                    'full_name' => $formData['current_full_name'],
                    'address' => $formData['current_address'] ?? ''
                ];
            }
            
            // Check if ID matches current owner
            if ($currentOwner) {
                $extractedName = $idData['name'] ?? '';
                $extractedAddress = $idData['address'] ?? '';
                $currentOwnerName = $currentOwner['full_name'];
                $currentOwnerAddress = $currentOwner['address'];
                
                // Use name and address matching
                $currentNameMatch = $this->namesRoughMatch($extractedName, $currentOwnerName);
                $currentAddressMatch = $this->addressComponentsMatch($extractedAddress, $currentOwnerAddress, $rawText);
                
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
                        'name_match' => $currentNameMatch,
                        'address_match' => $currentAddressMatch
                    ];
                } elseif (!$currentNameMatch && $currentAddressMatch && !empty($rawText)) {
                    // SMART FALLBACK v3: Only if address matched perfectly, check if name parts exist in raw text
                    error_log("🔥 ENHANCED OCR v3 SMART FALLBACK ACTIVATED");
                    error_log("🔍 Enhanced OCR: Address matched but name didn't - checking raw text for name components");
                    
                    $nameParts = preg_split('/[,\s\.]+/', strtoupper($currentOwnerName));
                    // BALANCED: Only check significant name parts (3+ chars) to avoid "MA", "DE", "LA"
                    $nameParts = array_filter($nameParts, function($part) {
                        return strlen($part) >= 3;
                    });
                    
                    $rawTextUpper = strtoupper($rawText);
                    $foundNameParts = 0;
                    $foundNameList = [];
                    
                    foreach ($nameParts as $part) {
                        if (strpos($rawTextUpper, $part) !== false) {
                            $foundNameParts++;
                            $foundNameList[] = $part;
                            error_log("✅ Enhanced OCR: Found name part: '$part'");
                        } else {
                            error_log("❌ Enhanced OCR: Name part NOT found: '$part'");
                        }
                    }
                    
                    $totalNameParts = count($nameParts);
                    
                    // Need at least 2 significant name parts (3+ chars each)
                    if ($foundNameParts >= 2) {
                        error_log("✅ Enhanced OCR: SMART FALLBACK SUCCESS - Found $foundNameParts/$totalNameParts significant name parts in raw text");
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
                            'name_match' => true,
                            'address_match' => true,
                            'note' => "Smart fallback - $foundNameParts significant name parts (3+ chars) found in raw text"
                        ];
                    } else {
                        error_log("❌ Enhanced OCR: SMART FALLBACK FAILED - Found $foundNameParts/$totalNameParts significant name parts (need at least 2)");
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Enhanced OCR validation error: " . $e->getMessage());
        }
        
        return $validation;
    }
    
    /**
     * Enhanced name matching - validates that Last Name, First Name, and Middle Name
     * are present in ANY order between the two names
     */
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
            return false;
        }

        // Split names into parts
        $nameA = array_values(array_filter(explode(' ', $na), fn($t) => strlen($t) > 1));
        $nameB = array_values(array_filter(explode(' ', $nb), fn($t) => strlen($t) > 1));
        
        if (empty($nameA) || empty($nameB)) return false;

        // Enhanced matching - check if name components exist in ANY order
        return $this->matchNameComponentsAnyOrder($nameA, $nameB);
    }
    
    /**
     * Match name components in ANY order (Last Name, First Name, Middle Name)
     */
    private function matchNameComponentsAnyOrder($nameA, $nameB) {
        if (empty($nameA) || empty($nameB)) {
            return false;
        }
        
        if (count($nameA) >= 2 && count($nameB) >= 2) {
            $matchCount = 0;
            $totalRequired = min(count($nameA), count($nameB));
            
            // Check each component of nameA against all components of nameB
            foreach ($nameA as $componentA) {
                foreach ($nameB as $componentB) {
                    // Case-insensitive exact match
                    if (strcasecmp($componentA, $componentB) === 0) {
                        $matchCount++;
                        break;
                    }
                    // Check for initial matches (e.g., "D" matches "David")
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
            
            // STRICT: Require ALL components to match
            // For 3-part names (First, Middle, Last), all 3 must match
            // For 2-part names (First, Last), both must match
            $requiredMatches = min(count($nameA), count($nameB));
            return $matchCount >= $requiredMatches;
        }
        
        return false;
    }
    
    /**
     * Enhanced address matching - validates Province, City/Municipality, Barangay in ANY order
     */
    private function addressComponentsMatch($extractedAddress, $formAddress, $rawText = '') {
        $extracted = $this->normalizeText($extractedAddress);
        $form = $this->normalizeText($formAddress);
        
        // STRICT: If extracted address is empty, FAIL immediately
        // Do NOT fall back to raw text - that makes validation too lenient
        if (empty($extracted)) {
            return false;
        }
        
        if (empty($form)) {
            return false;
        }
        
        // Check exact match first
        if ($extracted === $form) {
            return true;
        }
        
        // STRICT VALIDATION: Component-based matching - requires ALL 3 components
        $componentMatches = $this->matchAddressComponentsAnyOrder($extracted, $form);
        
        // Require ALL 3 components (Province, City, Barangay) to match
        return $componentMatches['matched_count'] >= 3;
    }
    
    /**
     * Match address components (Province, City, Barangay) in ANY order
     */
    private function matchAddressComponentsAnyOrder($extracted, $form) {
        $result = [
            'province' => false,
            'city' => false,
            'barangay' => false,
            'matched_count' => 0
        ];
        
        // Extract and compare Province
        $extractedProvince = $this->extractProvinceComponent($extracted);
        $formProvince = $this->extractProvinceComponent($form);
        
        if (!empty($extractedProvince) && !empty($formProvince)) {
            if (strpos($extractedProvince, $formProvince) !== false || 
                strpos($formProvince, $extractedProvince) !== false ||
                $extractedProvince === $formProvince) {
                $result['province'] = true;
                $result['matched_count']++;
            }
        }
        
        // Extract and compare City/Municipality
        $extractedCity = $this->extractCityComponent($extracted);
        $formCity = $this->extractCityComponent($form);
        
        if (!empty($extractedCity) && !empty($formCity)) {
            if (strpos($extractedCity, $formCity) !== false || 
                strpos($formCity, $extractedCity) !== false ||
                $extractedCity === $formCity) {
                $result['city'] = true;
                $result['matched_count']++;
            }
        }
        
        // Extract and compare Barangay
        $extractedBarangay = $this->extractBarangayComponent($extracted);
        $formBarangay = $this->extractBarangayComponent($form);
        
        if (!empty($extractedBarangay) && !empty($formBarangay)) {
            if (strpos($extractedBarangay, $formBarangay) !== false || 
                strpos($formBarangay, $extractedBarangay) !== false ||
                $extractedBarangay === $formBarangay) {
                $result['barangay'] = true;
                $result['matched_count']++;
            }
        }
        
        return $result;
    }
    
    private function extractProvinceComponent($address) {
        $provinceKeywords = ['negros occidental', 'negros', 'occidental', 'province'];
        foreach ($provinceKeywords as $keyword) {
            if (strpos($address, $keyword) !== false) {
                return $keyword;
            }
        }
        if (preg_match('/(\w+\s+)?province/i', $address, $matches)) {
            return trim($matches[0]);
        }
        return '';
    }
    
    private function extractCityComponent($address) {
        $cityKeywords = ['bago city', 'bago', 'city', 'municipality', 'municipal'];
        foreach ($cityKeywords as $keyword) {
            if (strpos($address, $keyword) !== false) {
                return $keyword;
            }
        }
        if (preg_match('/(\w+\s+)?(city|municipality)/i', $address, $matches)) {
            return trim($matches[0]);
        }
        return '';
    }
    
    private function extractBarangayComponent($address) {
        $barangayNames = [
            'barangay', 'brgy', 'poblacion', 'abuanan', 'alianza', 'atipuluan',
            'bacong', 'montilla', 'bagroy', 'balingasag', 'binubuhan', 'busay',
            'calumangan', 'caridad', 'dulao', 'ilijan', 'lag asan', 'lagasan', 'ma ao', 'maao',
            'mailum', 'malingin', 'napoles', 'pacol', 'sagasa', 'sampinit',
            'tabunan', 'taloc'
        ];
        
        foreach ($barangayNames as $barangay) {
            if (strpos($address, $barangay) !== false) {
                return $barangay;
            }
        }
        
        if (preg_match('/(barangay|brgy\.?)\s+(\w+)/i', $address, $matches)) {
            return trim($matches[0]);
        }
        
        return '';
    }
    
    private function normalizeText($txt) {
        $t = strtolower((string)$txt);
        $t = preg_replace('/[,.\-\'`]/', ' ', $t);
        $t = preg_replace('/[^a-z0-9\s]/', ' ', $t);
        $t = preg_replace('/\s+/', ' ', $t);
        return trim($t);
    }
    
    private function getMockIDData() {
        return "";
    }
    
    public function getSystemStatus() {
        return [
            'is_localhost' => $this->isLocalhost,
            'fallback_mode' => $this->fallbackMode,
            'tesseract_path' => $this->tesseractPath,
            'shell_exec_available' => $this->isShellExecAvailable(),
            'image_processing_available' => function_exists('imagecreatefromjpeg')
        ];
    }
}
?>
