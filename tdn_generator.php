<?php
require 'db_connect.php';

/**
 * Get the next available TDN for a given barangay code
 * Format: 2019-XXXX-XXX (where XXXX is barangay code, XXX is sequential number)
 * 
 * @param PDO $pdo Database connection
 * @param string $barangay_code 4-digit barangay code (e.g., '0001', '0002')
 * @return string Next available TDN
 */
function getNextTDN($pdo, $barangay_code) {
    try {
        // Get ALL TDNs from both pending_registrations and property tables (global sequence)
        $tdn_stmt = $pdo->prepare("
            SELECT CONVERT(tdn USING utf8mb4) COLLATE utf8mb4_general_ci as tdn FROM pending_registrations 
            WHERE tdn LIKE '2019-%-%' AND tdn IS NOT NULL AND tdn != ''
            UNION
            SELECT CONVERT(TDN USING utf8mb4) COLLATE utf8mb4_general_ci as tdn FROM property 
            WHERE TDN LIKE '2019-%-%' AND TDN IS NOT NULL AND TDN != ''
        ");
        $tdn_stmt->execute();
        $tdns = $tdn_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Extract sequence numbers from ALL existing TDNs (global)
        $sequences = [];
        foreach ($tdns as $tdn) {
            if (preg_match('/2019-\d{4}-(\d{3})/', $tdn, $matches)) {
                $sequences[] = intval($matches[1]);
            }
        }
        
        // Find next available GLOBAL sequence number (not just max + 1, but first gap)
        $next_sequence = 1;
        if (!empty($sequences)) {
            sort($sequences);
            // Find the first missing sequence number starting from 1
            for ($i = 0; $i < count($sequences); $i++) {
                if ($sequences[$i] !== ($i + 1)) {
                    $next_sequence = $i + 1;
                    break;
                }
            }
            // If no gaps found, use next number after highest
            if ($next_sequence === 1 && !in_array(1, $sequences)) {
                $next_sequence = 1; // Use 1 if it's not taken
            } elseif ($next_sequence === 1) {
                $next_sequence = max($sequences) + 1; // Use next number after highest
            }
        }
        
        // Generate TDN with 3-digit zero-padded GLOBAL sequence
        return sprintf("2019-%s-%03d", $barangay_code, $next_sequence);
        
    } catch (PDOException $e) {
        error_log("Error generating TDN: " . $e->getMessage());
        return null;
    }
}

/**
 * Extract barangay code from PIN
 * PIN format: 144-DD-BBB-SS-PPP (where BBB is barangay code)
 * 
 * @param string $pin Property Identification Number
 * @return string 4-digit barangay code
 */
function getBarangayCodeFromPIN($pin) {
    if (empty($pin)) {
        return '0001'; // Default to POBLACION
    }
    
    $pin_parts = explode('-', $pin);
    if (count($pin_parts) >= 3) {
        $barangay_code = $pin_parts[2];
        // Ensure it's 4 digits
        return str_pad($barangay_code, 4, '0', STR_PAD_LEFT);
    }
    
    return '0001'; // Default to POBLACION
}

/**
 * Generate TDN for a registration based on PIN
 * 
 * @param PDO $pdo Database connection
 * @param string $pin Property Identification Number
 * @return string Generated TDN
 */
function generateTDNForRegistration($pdo, $pin) {
    $barangay_code = getBarangayCodeFromPIN($pin);
    return getNextTDN($pdo, $barangay_code);
}

// Test the functions if this file is accessed directly
if (basename($_SERVER['PHP_SELF']) == 'tdn_generator.php') {
    echo "<h2>TDN Generator Test</h2>";
    
    // Test with different barangay codes
    $test_codes = ['0001', '0002', '0021'];
    
    echo "<h3>Test TDN Generation:</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Barangay Code</th><th>Generated TDN</th></tr>";
    
    foreach ($test_codes as $code) {
        $tdn = getNextTDN($pdo, $code);
        echo "<tr><td>$code</td><td>$tdn</td></tr>";
    }
    echo "</table>";
    
    // Test PIN to TDN generation
    echo "<h3>Test PIN to TDN Generation:</h3>";
    $test_pins = ['144-01-0001-8773', '144-02-0002-1234', '144-21-0021-5678'];
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>PIN</th><th>Barangay Code</th><th>Generated TDN</th></tr>";
    
    foreach ($test_pins as $pin) {
        $barangay_code = getBarangayCodeFromPIN($pin);
        $tdn = generateTDNForRegistration($pdo, $pin);
        echo "<tr><td>$pin</td><td>$barangay_code</td><td>$tdn</td></tr>";
    }
    echo "</table>";
}
?>
