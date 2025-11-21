<?php
require_once 'db_connect.php';

header('Content-Type: application/json');

try {
    $assessment_id = $_POST['assessment_id'] ?? null;
    $property_id = $_POST['property_id'] ?? null;
    
    if (!$assessment_id || !$property_id) {
        throw new Exception('Missing assessment_id or property_id');
    }
    
    // Get single assessment details with property and owner info
    $sql = "SELECT 
        a.id as assessment_id,
        a.Property_ID,
        a.kind,
        a.class,
        a.actual_use,
        a.area,
        a.unit_value,
        a.adjusted_market_value,
        a.assessment_level,
        a.assessment_value,
        a.tax_rate,
        a.tax_amount,
        a.Effectivity_Date as assessment_date,
        p.Property_Identification_No,
        p.Lot_No,
        p.Title_No,
        p.TDN as property_tdn,
        o.owner_id,
        o.TDN,
        o.Fname,
        o.Lname,
        o.Mname,
        o.Address,
        o.Barangay,
        o.District
    FROM assessment a
    INNER JOIN property p ON a.Property_ID = p.Property_ID
    INNER JOIN owner o ON p.owner_id = o.owner_id
    WHERE a.id = ? AND a.Property_ID = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$assessment_id, $property_id]);
    $assessment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$assessment) {
        throw new Exception('Assessment not found');
    }
    
    // Format the response for the assessment details layout
    $response = [
        'success' => true,
        'assessment' => [
            'id' => $assessment['assessment_id'],
            'property_id' => $assessment['Property_ID'],
            'tdn' => $assessment['TDN'],
            'property_pin' => $assessment['Property_Identification_No'],
            'owner_name' => trim($assessment['Lname'] . ', ' . $assessment['Fname'] . ' ' . $assessment['Mname']),
            'owner_address' => $assessment['Address'],
            'barangay' => $assessment['Barangay'],
            'district' => $assessment['District'],
            'kind' => $assessment['kind'],
            'class' => $assessment['class'],
            'actual_use' => $assessment['actual_use'],
            'area' => number_format($assessment['area'], 2),
            'unit_value' => number_format($assessment['unit_value'], 2),
            'market_value' => number_format($assessment['adjusted_market_value'], 2),
            'assessment_level' => number_format($assessment['assessment_level'], 2) . '%',
            'assessment_value' => number_format($assessment['assessment_value'], 2),
            'tax_rate' => number_format($assessment['tax_rate'], 2) . '%',
            'tax_amount' => number_format($assessment['tax_amount'], 2),
            'assessment_date' => $assessment['assessment_date'],
            'lot_no' => $assessment['Lot_No'],
            'title_no' => $assessment['Title_No']
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>