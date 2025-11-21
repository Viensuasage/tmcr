<?php
session_start();
require 'db_connect.php';

header('Content-Type: application/json');

try {
    if (!isset($_GET['tdn']) || empty($_GET['tdn'])) {
        throw new Exception('TDN parameter is required');
    }
    
    $tdn = trim($_GET['tdn']);
    
    // First, try to find property by TDN in the property table
    $stmt = $pdo->prepare("
        SELECT 
            p.property_id,
            p.property_Identification_No,
            p.area,
            p.classification,
            p.kind_of_property,
            p.barangay,
            p.tdn,
            p.lot_no,
            p.title_no,
            o.Fname,
            o.Mname,
            o.Lname,
            o.Address,
            o.TDN as owner_tdn,
            a.unit_value,
            a.actual_use
        FROM property p
        JOIN owner o ON p.owner_id = o.owner_id
        LEFT JOIN (
            SELECT Property_ID, unit_value, actual_use,
                   ROW_NUMBER() OVER (PARTITION BY Property_ID ORDER BY Effectivity_Date DESC) as rn
            FROM assessment
        ) a ON p.property_id = a.Property_ID AND a.rn = 1
        WHERE p.tdn = ? OR o.TDN = ?
        ORDER BY p.property_id DESC
        LIMIT 1
    ");
    
    $stmt->execute([$tdn, $tdn]);
    $property = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$property) {
        // If not found in property table, try pending_registrations
        $stmt = $pdo->prepare("
            SELECT 
                pr.id as registration_id,
                pr.tdn,
                pr.pin,
                pr.fname,
                pr.mname,
                pr.lname,
                pr.area,
                pr.classification,
                pr.kind_of_property,
                pr.barangay_text as barangay,
                pr.street_address,
                pr.unit_value,
                pr.actual_use,
                'pending_registration' as source
            FROM pending_registrations pr
            WHERE pr.tdn = ? AND pr.status = 'approved'
            ORDER BY pr.id DESC
            LIMIT 1
        ");
        
        $stmt->execute([$tdn]);
        $pending_property = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($pending_property) {
            // Transform pending registration data to match property structure
            $property = [
                'property_id' => 'pending_' . $pending_property['registration_id'],
                'property_Identification_No' => $pending_property['pin'],
                'area' => $pending_property['area'],
                'classification' => $pending_property['classification'],
                'kind_of_property' => $pending_property['kind_of_property'],
                'barangay' => $pending_property['barangay'],
                'tdn' => $pending_property['tdn'],
                'lot_no' => '',
                'title_no' => '',
                'Fname' => $pending_property['fname'],
                'Mname' => $pending_property['mname'],
                'Lname' => $pending_property['lname'],
                'Address' => $pending_property['street_address'],
                'owner_tdn' => $pending_property['tdn'],
                'unit_value' => $pending_property['unit_value'],
                'actual_use' => $pending_property['actual_use'],
                'source' => 'pending_registration'
            ];
        }
    }
    
    if (!$property) {
        throw new Exception('No property found with TDN: ' . $tdn);
    }
    
    // Add additional property details
    $property['owner_name'] = trim($property['Lname'] . ', ' . $property['Fname'] . ' ' . ($property['Mname'] ?? ''));
    $property['full_address'] = trim($property['Address'] . ', ' . $property['barangay']);
    
    echo json_encode([
        'success' => true,
        'property' => $property,
        'message' => 'Property found successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'property' => null
    ]);
}
?>
