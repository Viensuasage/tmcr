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
    
    // Get properties for this specific owner - SIMPLE QUERY
    $properties_stmt = $pdo->prepare("
        SELECT property_id, TDN, PIN, Lot_No, Title_No, Kind_of_Property, Classification, 
               Area, Barangay, City, Province, District
        FROM property 
        WHERE owner_id = ?
        ORDER BY property_id ASC
    ");
    
    $properties_stmt->execute([$owner_id]);
    $properties = $properties_stmt->fetchAll(PDO::FETCH_ASSOC);
    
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
        
        $formatted_properties[] = [
            'Property_ID' => $property['property_id'],
            'TDN' => $property['TDN'] ?? '',
            'PIN' => $pin,
            'Lot_No' => $property['Lot_No'] ?? '',
            'Title_No' => $property['Title_No'] ?? '',
            'Property_Kind' => $property['Kind_of_Property'] ?? 'Residential',
            'Kind_of_Property' => $property['Kind_of_Property'] ?? 'Residential',
            'Classification' => $property['Classification'] ?? 'Residential',
            'District' => $property['District'] ?? 'District 1',
            'Barangay' => $barangay,
            'Address' => $barangay . ', ' . ($property['City'] ?? 'Bago City') . ', ' . ($property['Province'] ?? 'Negros Occidental'),
            'Area' => $property['Area'] ?? '',
            'City' => $property['City'] ?? 'Bago City',
            'Unit_Value' => '',
            'Total_Land_Value' => '',
            'Region' => 'Region VI',
            'Province' => $property['Province'] ?? 'Negros Occidental'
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
            'owner_name' => $owner['Fname'] . ' ' . $owner['Mname'] . ' ' . $owner['Lname']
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
