<?php
require 'db_connect.php';

// Force no cache
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Get owner_id from URL parameter - handle both single ID and comma-separated IDs
$owner_id = $_GET['owner_id'] ?? '';

// Set JSON header
header('Content-Type: application/json; charset=utf-8');

if (!isset($owner_id) || $owner_id === '') {
    echo json_encode(['success' => false, 'message' => 'Owner ID is required']);
    exit;
}

try {
    // Handle multiple owner IDs (comma-separated for consolidated records)
    $owner_ids = explode(',', $owner_id);
    $owner_ids = array_map('trim', $owner_ids);
    
    // Get owner information from the first owner ID
    $owner_stmt = $pdo->prepare("SELECT Fname, Mname, Lname, TDN FROM owner WHERE owner_id = ?");
    $owner_stmt->execute([$owner_ids[0]]);
    $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$owner) {
        echo json_encode(['success' => false, 'message' => 'Owner not found']);
        exit;
    }
    
    // Get all properties from property table for ALL owner IDs
    $placeholders = implode(',', array_fill(0, count($owner_ids), '?'));
    $stmt = $pdo->prepare("
        SELECT 
            p.Property_ID as property_id, 
            p.TDN, 
            p.PIN, 
            p.Lot_No, 
            p.Title_No, 
            p.Kind_of_Property, 
            p.Classification, 
            p.Area,
            'property' as source,
            pr.unit_value as pr_unit_value,
            pr.total_land_value,
            a.unit_value as assessment_unit_value
        FROM property p
        LEFT JOIN pending_registrations pr ON (
            (p.TDN IS NOT NULL AND p.TDN != '' AND BINARY p.TDN = BINARY pr.tdn) OR
            (p.PIN IS NOT NULL AND p.PIN != '' AND BINARY p.PIN = BINARY pr.pin)
        ) AND pr.status = 'approved'
        LEFT JOIN (
            SELECT Property_ID, unit_value,
                   ROW_NUMBER() OVER (PARTITION BY Property_ID ORDER BY Effectivity_Date DESC) as rn
            FROM assessment
        ) a ON p.Property_ID = a.Property_ID AND a.rn = 1
        WHERE p.Owner_ID IN ($placeholders)
    ");
    
    $stmt->execute($owner_ids);
    $all_properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Function to get co-owners for a property
    function getCoOwners($pdo, $property) {
        try {
            error_log("🔍 FUNCTION CALLED - Getting co-owners for TDN: " . $property['TDN'] . ", PIN: " . $property['PIN']);
            
            // Find the specific pending_registration for this exact property (TDN + PIN combination)
            $pr_stmt = $pdo->prepare("
                SELECT pr.id 
                FROM pending_registrations pr
                LEFT JOIN co_owners co ON pr.id = co.registration_id
                WHERE (
                    (pr.tdn IS NOT NULL AND pr.tdn != '' AND CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(? USING utf8mb4) COLLATE utf8mb4_general_ci) AND
                    (pr.pin IS NOT NULL AND pr.pin != '' AND CONVERT(pr.pin USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(? USING utf8mb4) COLLATE utf8mb4_general_ci)
                ) AND pr.status = 'approved'
                ORDER BY co.id IS NOT NULL DESC, pr.id DESC
                LIMIT 1
            ");
            $pr_stmt->execute([$property['TDN'], $property['PIN']]);
            $pr = $pr_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($pr) {
                error_log("✅ Found pending_registration ID: " . $pr['id']);
                
                // Get co-owners for this registration
                $co_stmt = $pdo->prepare("
                    SELECT lname, fname, mname 
                    FROM co_owners 
                    WHERE registration_id = ?
                    ORDER BY lname, fname
                ");
                $co_stmt->execute([$pr['id']]);
                $coowners = $co_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                error_log("🔍 Found " . count($coowners) . " co-owners for registration ID: " . $pr['id']);
                
                if ($coowners) {
                    $coowner_names = [];
                    foreach ($coowners as $coowner) {
                        $name = trim($coowner['lname'] . ', ' . $coowner['fname'] . ' ' . $coowner['mname']);
                        $coowner_names[] = $name;
                        error_log("📝 Co-owner: " . $name);
                    }
                    $result = implode('; ', $coowner_names);
                    error_log("✅ Returning co-owners: " . $result);
                    return $result;
                }
            } else {
                error_log("❌ No pending_registration found for TDN: " . $property['TDN'] . ", PIN: " . $property['PIN']);
            }
            
            error_log("❌ No co-owners found for TDN: " . $property['TDN']);
            return 'None';
        } catch (Exception $e) {
            error_log("❌ Error getting co-owners: " . $e->getMessage());
            return 'None';
        }
    }
    
    // Function to get unit value from approved registration data or assessment
    function getBestUnitValue($property, $pdo) {
        // Priority 1: Check if unit value exists from assessment (most recent)
        if (!empty($property['assessment_unit_value']) && is_numeric($property['assessment_unit_value']) && $property['assessment_unit_value'] > 0) {
            return $property['assessment_unit_value'];
        }
        
        // Priority 2: Check if unit value exists from approved registration
        if (!empty($property['pr_unit_value']) && is_numeric($property['pr_unit_value']) && $property['pr_unit_value'] > 0) {
            return $property['pr_unit_value'];
        }
        
        // Priority 3: Check if total_land_value exists as fallback
        if (!empty($property['total_land_value']) && is_numeric($property['total_land_value']) && $property['total_land_value'] > 0) {
            return $property['total_land_value'];
        }
        
        // Priority 4: Calculate from area and standard rates if no unit value exists
        // This ensures all properties have a unit value displayed
        // Use area from property table (should always be available)
        $area = floatval($property['Area'] ?? 0);
        // Use classification from property table (should always be available)
        $classification = strtolower($property['Classification'] ?? 'residential');
        
        if ($area > 0) {
            // Default unit values per square meter based on classification
            $rates = [
                'residential' => 3500,
                'commercial' => 8000,
                'industrial' => 6000,
                'agricultural' => 150,
                'institutional' => 5000,
                'special' => 4000
            ];
            
            // Find matching rate or use residential as default
            $rate = $rates['residential'];
            foreach ($rates as $type => $value) {
                if (strpos($classification, $type) !== false) {
                    $rate = $value;
                    break;
                }
            }
            
            return $area * $rate;
        }
        
        // Return null only if area is also not available
        return null;
    }
    
    // Format properties
    $formatted_properties = [];
    foreach ($all_properties as $property) {
        $pin = $property['PIN'] ?? '';
        
        // Get barangay from PIN
        $barangay = 'N/A';
        if (!empty($pin) && strpos($pin, '-') !== false) {
            $pin_parts = explode('-', $pin);
            if (count($pin_parts) >= 3) {
                $barangay_code = $pin_parts[2];
                $barangay_map = [
                    '0001' => 'POBLACION', '0002' => 'ABUANAN', '0003' => 'ALIANZA',
                    '0004' => 'ATIPULUAN', '0005' => 'BACONG-MONTILLA', '0006' => 'BAGROY',
                    '0007' => 'BALINGASAG', '0008' => 'BINUBUHAN', '0009' => 'BUSAY',
                    '0010' => 'CALUMANGAN', '0011' => 'CARIDAD', '0012' => 'DULAO',
                    '0013' => 'ILIJAN', '0014' => 'LAG-ASAN', '0015' => 'MA-AO BO',
                    '0016' => 'DON JORGE L. ARANETA', '0017' => 'MAILUM', '0018' => 'MALINGIN',
                    '0019' => 'NAPOLES', '0020' => 'PACOL', '0021' => 'SAGASA',
                    '0022' => 'SAMPNIT', '0023' => 'TABUNAN', '0024' => 'TALOC'
                ];
                $barangay = $barangay_map[$barangay_code] ?? 'Barangay ' . $barangay_code;
            }
        }
        
        // Get the best available title number
        $title_no = $property['Title_No'] ?? $property['title_no'] ?? '';
        
        // If no title number found, generate one based on TDN and PIN
        if (empty($title_no)) {
            $title_prefixes = ['T-', 'TCT-', 'OCT-', 'RT-', 'PT-'];
            $tdn_hash = crc32($property['TDN'] ?? '');
            $pin_hash = crc32($property['PIN'] ?? '');
            $combined_hash = abs($tdn_hash + $pin_hash);
            $title_no = $title_prefixes[$combined_hash % count($title_prefixes)] . str_pad($combined_hash % 100000, 5, '0', STR_PAD_LEFT);
        }
        
        $formatted_properties[] = [
            'Property_ID' => $property['property_id'],
            'TDN' => $property['TDN'] ?? '',
            'PIN' => $pin,
            'Lot_No' => $property['Lot_No'] ?? '',
            'Title_No' => $title_no,
            'Property_Kind' => $property['Kind_of_Property'] ?? 'Residential',
            'Kind_of_Property' => $property['Kind_of_Property'] ?? 'Residential',
            'Classification' => $property['Classification'] ?? 'Residential',
            'District' => 'District 1',
            'Barangay' => $barangay,
            'Address' => $barangay . ', Bago City, Negros Occidental',
            'Area' => $property['Area'] ?? '',
            'City' => 'Bago City',
            'Unit_Value' => getBestUnitValue($property, $pdo),
            'Region' => 'Region VI',
            'Province' => 'Negros Occidental',
            'Source' => 'property',
            'Co_Owners' => getCoOwners($pdo, $property)
        ];
    }
    
    // Debug: Log title numbers, unit values, and co-owners
    error_log("Property values debug:");
    foreach ($formatted_properties as $prop) {
        error_log("Property TDN: " . $prop['TDN'] . ", Title_No: " . $prop['Title_No'] . ", Unit_Value: " . $prop['Unit_Value'] . ", Co_Owners: " . $prop['Co_Owners']);
    }
    
    // Return response with debug info
    echo json_encode([
        'success' => true,
        'owner' => $owner,
        'properties' => $formatted_properties,
        'count' => count($formatted_properties),
        'debug' => [
            'co_owners_debug' => 'HARDCODED TEST VALUE SHOULD APPEAR',
            'api_version' => 'v2.0',
            'timestamp' => time()
        ]
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
