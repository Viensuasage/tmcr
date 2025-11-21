<?php
require 'db_connect.php';

// Get owner_id from URL parameter
$owner_id = $_GET['owner_id'] ?? '';

// Set JSON header
header('Content-Type: application/json; charset=utf-8');

if (!isset($owner_id) || $owner_id === '') {
    echo json_encode(['success' => false, 'message' => 'Owner ID is required']);
    exit;
}

try {
    // Get owner information first
    $owner_stmt = $pdo->prepare("SELECT Fname, Mname, Lname, TDN FROM owner WHERE owner_id = ?");
    $owner_stmt->execute([$owner_id]);
    $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$owner) {
        echo json_encode(['success' => false, 'message' => 'Owner not found']);
        exit;
    }
    
    // Get direct properties from property table
    $direct_stmt = $pdo->prepare("
        SELECT 
            Property_ID as property_id, 
            TDN, 
            PIN, 
            Lot_No, 
            Title_No, 
            Kind_of_Property, 
            Classification, 
            Area,
            'property' as source
        FROM property 
        WHERE Owner_ID = ?
    ");
    
    $direct_stmt->execute([$owner_id]);
    $direct_properties = $direct_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get approved registrations if TDN exists
    $approved_properties = [];
    if (!empty($owner['TDN'])) {
        $approved_stmt = $pdo->prepare("
            SELECT 
                pr.id as property_id,
                pr.tdn as TDN,
                pr.pin as PIN,
                pr.lot_no as Lot_No,
                pr.title_no as Title_No,
                pr.kind_of_property as Kind_of_Property,
                pr.classification as Classification,
                pr.area as Area,
                'pending_registration' as source
            FROM pending_registrations pr
            WHERE pr.status = 'approved' AND pr.tdn = ?
        ");
        
        $approved_stmt->execute([$owner['TDN']]);
        $approved_properties = $approved_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Combine properties
    $all_properties = array_merge($direct_properties, $approved_properties);
    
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
        
        // Set unit value to N/A since the columns don't exist
        $unit_value = 'N/A';
        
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
            'Unit_Value' => $unit_value,
            'Region' => 'Region VI',
            'Province' => 'Negros Occidental',
            'Source' => $property['source'] ?? 'property',
            'Co_Owners' => ''
        ];
    }
    
    // Return response
    echo json_encode([
        'success' => true,
        'owner' => $owner,
        'properties' => $formatted_properties,
        'count' => count($formatted_properties)
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>