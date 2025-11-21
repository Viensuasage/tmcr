<?php
require 'db_connect.php';

header('Content-Type: application/json');

$sql = "SELECT 
    p.Property_Identification_No AS pin,
    p.Lot_No,
    p.Survey_No,
    p.Barangay,
    p.Coordinates,
    p.Title_No,
    p.TD_No,
    p.Remarks,

    o.Fname,
    o.Mname,
    o.Lname,
    o.Contact,

    a.Market_Value,
    a.Total_Assessed_Value AS Assessed_Value,
    a.Assessment_Level,

    c.class_name AS classification

FROM property p
LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
LEFT JOIN classification c ON a.classification_ID = c.class_id";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$data = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $data[] = [
        'pin' => $row['pin'],
        'lot_no' => $row['Lot_No'],
        'survey_no' => $row['Survey_No'],
        'barangay' => $row['Barangay'],
        'coordinates' => json_decode($row['Coordinates'], true),
        'title_no' => $row['Title_No'],
        'td_no' => $row['TD_No'],
        'remarks' => $row['Remarks'],

        'owner' => $row['Fname'] . ' ' . $row['Mname'] . ' ' . $row['Lname'],
        'contact' => $row['Contact'],

        'market_value' => $row['Market_Value'],
        'assessed_value' => $row['Assessed_Value'],
        'assessment_level' => $row['Assessment_Level'],

        'classification' => $row['classification']
    ];
}

echo json_encode($data);
?>
