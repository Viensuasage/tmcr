<?php
require_once 'db_connect.php';

/**
 * Generate TDN with barangay code from property PIN
 * This function is called when pending registrations are approved
 */
function generateTdnWithBarangay($year, $property_pin, $pdo) {
    try {
        // Extract barangay code from property PIN (assuming first 2-3 digits)
        $barangay_code = substr($property_pin, 0, 3);
        
        // Get next available sequential number for this year and barangay
        $stmt = $pdo->prepare("
            SELECT 
                CASE 
                    WHEN LENGTH(tdn_number) >= 4 THEN 
                        CAST(SUBSTRING(tdn_number, -4) AS UNSIGNED)
                    ELSE 0
                END as seq_num
            FROM tdn_management 
            WHERE tdn_number LIKE ? AND tdn_number IS NOT NULL AND tdn_number != ''
            UNION
            SELECT 
                CASE 
                    WHEN LENGTH(CAST(tdn AS CHAR CHARACTER SET utf8mb4)) >= 4 THEN 
                        CAST(SUBSTRING(CAST(tdn AS CHAR CHARACTER SET utf8mb4), -4) AS UNSIGNED)
                    ELSE 0
                END as seq_num
            FROM pending_registrations 
            WHERE CAST(tdn AS CHAR CHARACTER SET utf8mb4) LIKE ? AND tdn IS NOT NULL AND tdn != ''
            ORDER BY seq_num DESC
        ");
        
        $pattern = $year . '-' . $barangay_code . '-%';
        $stmt->execute([$pattern, $pattern]);
        $used_numbers = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Find the next available sequential number
        $next_available = 1;
        if (!empty($used_numbers)) {
            $max_used = max($used_numbers);
            $next_available = $max_used + 1;
        }
        
        // Generate TDN number: YYYY-BC-XXXX
        $sequential_code = str_pad($next_available, 4, '0', STR_PAD_LEFT);
        $tdn_number = $year . '-' . $barangay_code . '-' . $sequential_code;
        
        return [
            'success' => true,
            'tdn_number' => $tdn_number,
            'barangay_code' => $barangay_code,
            'sequential_number' => $sequential_code
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Create TDN record in tdn_management table
 */
function createTdnRecord($tdn_number, $status, $owner_id, $property_id, $notes, $created_by, $pdo) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO tdn_management (tdn_number, status, assigned_to_owner_id, assigned_to_property_id, created_by, notes) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([$tdn_number, $status, $owner_id, $property_id, $created_by, $notes]);
        
        $tdn_id = $pdo->lastInsertId();
        
        // Log the creation in history
        $history_stmt = $pdo->prepare("
            INSERT INTO tdn_history (tdn_management_id, old_tdn_number, new_tdn_number, action, changed_by, change_reason) 
            VALUES (?, ?, ?, 'created', ?, ?)
        ");
        $history_stmt->execute([$tdn_id, '', $tdn_number, $created_by, 'TDN created during pending registration approval']);
        
        return [
            'success' => true,
            'tdn_id' => $tdn_id,
            'tdn_number' => $tdn_number
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Complete function to generate and create TDN during pending registration approval
 */
function approvePendingRegistrationWithTdn($pending_id, $year, $status = 'active', $created_by, $pdo) {
    try {
        // Get pending registration details
        $stmt = $pdo->prepare("
            SELECT pr.*, o.PIN as owner_pin, p.Property_Identification_No as property_pin
            FROM pending_registrations pr
            LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
            LEFT JOIN property p ON pr.property_id = p.Property_ID
            WHERE pr.id = ?
        ");
        $stmt->execute([$pending_id]);
        $pending = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$pending) {
            throw new Exception('Pending registration not found');
        }
        
        // Use property PIN for barangay code, fallback to owner PIN
        $property_pin = $pending['property_pin'] ?: $pending['owner_pin'];
        
        if (!$property_pin) {
            throw new Exception('No PIN found for property or owner');
        }
        
        // Generate TDN with barangay code
        $tdn_result = generateTdnWithBarangay($year, $property_pin, $pdo);
        
        if (!$tdn_result['success']) {
            throw new Exception('Failed to generate TDN: ' . $tdn_result['error']);
        }
        
        // Create TDN record
        $create_result = createTdnRecord(
            $tdn_result['tdn_number'],
            $status,
            $pending['owner_id'],
            $pending['property_id'],
            'Auto-generated during pending registration approval',
            $created_by,
            $pdo
        );
        
        if (!$create_result['success']) {
            throw new Exception('Failed to create TDN record: ' . $create_result['error']);
        }
        
        // Update pending registration with TDN
        $update_stmt = $pdo->prepare("
            UPDATE pending_registrations 
            SET tdn = ?, status = 'approved', approved_at = CURRENT_TIMESTAMP 
            WHERE id = ?
        ");
        $update_stmt->execute([$tdn_result['tdn_number'], $pending_id]);
        
        return [
            'success' => true,
            'tdn_number' => $tdn_result['tdn_number'],
            'barangay_code' => $tdn_result['barangay_code'],
            'sequential_number' => $tdn_result['sequential_number'],
            'tdn_id' => $create_result['tdn_id']
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

// Example usage (uncomment to test):
/*
$result = approvePendingRegistrationWithTdn(1, 2024, 'active', 1, $pdo);
if ($result['success']) {
    echo "TDN created: " . $result['tdn_number'] . "\n";
    echo "Barangay Code: " . $result['barangay_code'] . "\n";
    echo "Sequential: " . $result['sequential_number'] . "\n";
} else {
    echo "Error: " . $result['error'] . "\n";
}
*/
?>
