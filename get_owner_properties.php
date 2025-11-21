<?php
require 'db_connect.php';

// Get owner_id from URL parameter
$owner_id = $_GET['owner_id'] ?? '';

// Set JSON header
header('Content-Type: application/json; charset=utf-8');

if (empty($owner_id)) {
    echo json_encode(['success' => false, 'message' => 'Owner ID is required']);
    exit;
}

try {
    // Get owner information first
    $owner_stmt = $pdo->prepare("SELECT Fname, Mname, Lname FROM owner WHERE owner_id = ?");
    $owner_stmt->execute([$owner_id]);
    $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$owner) {
        echo json_encode(['success' => false, 'message' => 'Owner not found']);
        exit;
    }
    
    // Get properties for this specific owner - including approved registrations and revisions
    // First get direct properties with latest revision data
    $direct_stmt = $pdo->prepare("
        SELECT 
            p.Property_ID as property_id, 
            p.TDN, 
            p.PIN, 
            p.Lot_No, 
            p.Title_No, 
            COALESCE(pr_rev.new_property_kind, p.Kind_of_Property) as Kind_of_Property, 
            COALESCE(pr_rev.new_classification, p.Classification) as Classification, 
            p.Area,
            COALESCE(pr_rev.new_unit_value, a.unit_value, '') as Unit_Value,
            COALESCE(pr_rev.new_unit_value, a.unit_value, '') as Total_Land_Value,
            'property' as source,
            '' as co_owners
        FROM property p
        LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
        LEFT JOIN (
            SELECT 
                pr.property_owner_id,
                pr.new_property_kind,
                pr.new_classification,
                pr.new_unit_value,
                pr.pin,
                ROW_NUMBER() OVER (PARTITION BY pr.pin ORDER BY pr.processed_at DESC) as rn
            FROM pending_revisions pr
            WHERE pr.status = 'approved'
        ) pr_rev ON (CONVERT(p.PIN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev.pin USING utf8mb4) COLLATE utf8mb4_general_ci OR CONVERT(p.Property_Identification_No USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev.pin USING utf8mb4) COLLATE utf8mb4_general_ci) AND pr_rev.rn = 1
        WHERE p.Owner_ID = ?
    ");
    
    $direct_stmt->execute([$owner_id]);
    $direct_properties = $direct_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: Log direct properties
    error_log("Direct properties found: " . count($direct_properties));
    error_log("Direct properties data: " . json_encode($direct_properties));
    
    // Get owner's TDN for approved registrations lookup
    $owner_stmt = $pdo->prepare("SELECT TDN FROM owner WHERE owner_id = ?");
    $owner_stmt->execute([$owner_id]);
    $owner_tdn = $owner_stmt->fetch(PDO::FETCH_ASSOC)['TDN'];
    
    // Debug: Log owner TDN
    error_log("Owner TDN: " . ($owner_tdn ?: 'NULL'));
    
    // Get approved registrations - try both TDN and name matching
    $approved_properties = [];
    
    // First try TDN matching if TDN exists
    if (!empty($owner_tdn)) {
        $approved_stmt = $pdo->prepare("
            SELECT 
                pr.id as property_id,
                pr.tdn as TDN,
                pr.pin as PIN,
                pr.lot_no as Lot_No,
                pr.title_no as Title_No,
                COALESCE(pr_rev.new_property_kind, pr.kind_of_property) as Kind_of_Property,
                COALESCE(pr_rev.new_classification, pr.classification) as Classification,
                pr.area as Area,
                COALESCE(pr_rev.new_unit_value, pr.unit_value) as Unit_Value,
                COALESCE(pr_rev.new_unit_value, pr.total_land_value) as Total_Land_Value,
                'pending_registration' as source,
                GROUP_CONCAT(
                    DISTINCT CASE 
                        WHEN co.fname IS NOT NULL AND co.fname != '' AND co.lname IS NOT NULL AND co.lname != ''
                        THEN CONCAT(TRIM(co.lname), ', ', TRIM(co.fname), ' ', TRIM(COALESCE(co.mname, '')))
                        ELSE NULL
                    END
                    SEPARATOR '; '
                ) as co_owners
            FROM pending_registrations pr
            LEFT JOIN co_owners co ON pr.id = co.registration_id
            LEFT JOIN (
                SELECT 
                    pr_rev.property_owner_id,
                    pr_rev.new_property_kind,
                    pr_rev.new_classification,
                    pr_rev.new_unit_value,
                    pr_rev.pin,
                    ROW_NUMBER() OVER (PARTITION BY pr_rev.pin ORDER BY pr_rev.processed_at DESC) as rn
                FROM pending_revisions pr_rev
                WHERE pr_rev.status = 'approved'
            ) pr_rev ON (CONVERT(pr.pin USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev.pin USING utf8mb4) COLLATE utf8mb4_general_ci OR CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) AND pr_rev.rn = 1
            WHERE pr.status = 'approved' AND pr.tdn = ?
            GROUP BY pr.id
        ");
        
        $approved_stmt->execute([$owner_tdn]);
        $approved_properties = $approved_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // If no properties found by TDN, try name matching
    if (empty($approved_properties)) {
        $name_stmt = $pdo->prepare("
            SELECT 
                pr.id as property_id,
                pr.tdn as TDN,
                pr.pin as PIN,
                pr.lot_no as Lot_No,
                pr.title_no as Title_No,
                COALESCE(pr_rev.new_property_kind, pr.kind_of_property) as Kind_of_Property,
                COALESCE(pr_rev.new_classification, pr.classification) as Classification,
                pr.area as Area,
                COALESCE(pr_rev.new_unit_value, pr.unit_value) as Unit_Value,
                COALESCE(pr_rev.new_unit_value, pr.total_land_value) as Total_Land_Value,
                'pending_registration' as source,
                GROUP_CONCAT(
                    DISTINCT CASE 
                        WHEN co.fname IS NOT NULL AND co.fname != '' AND co.lname IS NOT NULL AND co.lname != ''
                        THEN CONCAT(TRIM(co.lname), ', ', TRIM(co.fname), ' ', TRIM(COALESCE(co.mname, '')))
                        ELSE NULL
                    END
                    SEPARATOR '; '
                ) as co_owners
            FROM pending_registrations pr
            LEFT JOIN co_owners co ON pr.id = co.registration_id
            LEFT JOIN (
                SELECT 
                    pr_rev.property_owner_id,
                    pr_rev.new_property_kind,
                    pr_rev.new_classification,
                    pr_rev.new_unit_value,
                    pr_rev.pin,
                    ROW_NUMBER() OVER (PARTITION BY pr_rev.pin ORDER BY pr_rev.processed_at DESC) as rn
                FROM pending_revisions pr_rev
                WHERE pr_rev.status = 'approved'
            ) pr_rev ON (CONVERT(pr.pin USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev.pin USING utf8mb4) COLLATE utf8mb4_general_ci OR CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) AND pr_rev.rn = 1
            WHERE pr.status = 'approved' 
            AND (
                (pr.fname = ? AND pr.lname = ?) OR
                (pr.owner_first_name = ? AND pr.owner_last_name = ?)
            )
            GROUP BY pr.id
        ");
        
        $name_stmt->execute([$owner['Fname'], $owner['Lname'], $owner['Fname'], $owner['Lname']]);
        $approved_properties = $name_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        
        // Debug: Log approved properties
        error_log("Approved properties found: " . count($approved_properties));
        error_log("Approved properties data: " . json_encode($approved_properties));
        
        // Debug: Log co-owners data
        error_log("Approved properties co-owners data: " . json_encode(array_map(function($p) {
            return ['tdn' => $p['TDN'], 'co_owners' => $p['co_owners']];
        }, $approved_properties)));
    }
    
    // Combine both results, but prioritize data with unit values
    // If a property exists in both tables, prefer the one with actual unit value
    $properties = [];
    $processed_tdns = [];
    
    // First, add all approved registrations (they have unit values)
    foreach ($approved_properties as $approved) {
        $properties[] = $approved;
        if (!empty($approved['TDN'])) {
            $processed_tdns[] = $approved['TDN'];
        }
    }
    
    // Then add direct properties only if they don't conflict with approved registrations
    foreach ($direct_properties as $direct) {
        if (empty($direct['TDN']) || !in_array($direct['TDN'], $processed_tdns)) {
            $properties[] = $direct;
        }
    }
    
    // Debug: Log final properties
    error_log("Final properties count: " . count($properties));
    error_log("Final properties data: " . json_encode($properties));
    
    // Function to get barangay name from PIN
    function getBarangayFromPIN($pin) {
        if (empty($pin)) return 'N/A';
        
        $pin_parts = explode('-', $pin);
        if (count($pin_parts) >= 3) {
            $barangay_code = $pin_parts[2];
            
            $barangay_map = [
                '0001' => 'POBLACION',
                '0002' => 'ABUANAN',
                '0003' => 'ALIANZA',
                '0004' => 'ATIPULUAN',
                '0005' => 'BACONG-MONTILLA',
                '0006' => 'BAGROY',
                '0007' => 'BALINGASAG',
                '0008' => 'BINUBUHAN',
                '0009' => 'BUSAY',
                '0010' => 'CALUMANGAN',
                '0011' => 'CARIDAD',
                '0012' => 'DULAO',
                '0013' => 'ILIJAN',
                '0014' => 'LAG-ASAN',
                '0015' => 'MA-AO BO',
                '0016' => 'DON JORGE L. ARANETA',
                '0017' => 'MAILUM',
                '0018' => 'MALINGIN',
                '0019' => 'NAPOLES',
                '0020' => 'PACOL',
                '0021' => 'SAGASA',
                '0022' => 'SAMPNIT',
                '0023' => 'TABUNAN',
                '0024' => 'TALOC'
            ];
            
            return $barangay_map[$barangay_code] ?? 'Barangay ' . $barangay_code;
        }
        
        return 'N/A';
    }
    
    // Format properties
    $formatted_properties = [];
    foreach ($properties as $property) {
        $pin = $property['PIN'] ?? '';
        $barangay = getBarangayFromPIN($pin);
        $co_owners = $property['co_owners'] ?? '';
        
        // Debug: Log each property's co-owners
        error_log("Property TDN: " . ($property['TDN'] ?? 'N/A') . ", Co-owners: " . $co_owners);
        
        $formatted_properties[] = [
            'Property_ID' => $property['property_id'],
            'TDN' => $property['TDN'] ?? '',
            'PIN' => $pin,
            'Lot_No' => $property['Lot_No'] ?? '',
            'Title_No' => $property['Title_No'] ?? '',
            'Property_Kind' => $property['Kind_of_Property'] ?? 'Residential',
            'Kind_of_Property' => $property['Kind_of_Property'] ?? 'Residential',
            'Classification' => $property['Classification'] ?? 'Residential',
            'District' => 'District 1',
            'Barangay' => $barangay,
            'Address' => $barangay . ', Bago City, Negros Occidental',
            'Area' => $property['Area'] ?? '',
            'City' => 'Bago City',
            'Unit_Value' => $property['Unit_Value'] ?? '',
            'Total_Land_Value' => $property['Total_Land_Value'] ?? '',
            'Region' => 'Region VI',
            'Province' => 'Negros Occidental',
            'Source' => $property['source'] ?? 'property',
            'Co_Owners' => $co_owners
        ];
    }
    
    // Format the response
    $response = [
        'success' => true,
        'owner' => $owner,
        'properties' => $formatted_properties,
        'count' => count($formatted_properties),
        'debug' => [
            'owner_id' => $owner_id,
            'raw_count' => count($properties),
            'formatted_count' => count($formatted_properties),
            'owner_name' => $owner['Fname'] . ' ' . $owner['Mname'] . ' ' . $owner['Lname'],
            'property_sources' => [
                'direct_properties' => count(array_filter($properties, function($p) { return $p['source'] === 'property'; })),
                'approved_registrations' => count(array_filter($properties, function($p) { return $p['source'] === 'pending_registration'; }))
            ],
            'co_owners_debug' => array_map(function($p) {
                return [
                    'tdn' => $p['TDN'] ?? 'N/A',
                    'co_owners' => $p['co_owners'] ?? 'N/A',
                    'has_co_owners' => !empty($p['co_owners']) && trim($p['co_owners']) !== ''
                ];
            }, $properties)
        ]
    ];
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
