<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) die("Login required");

// Check ID 145 specifically
$stmt = $pdo->prepare("SELECT id, pin, status, 
                       drawn_polygon_coordinates,
                       LENGTH(drawn_polygon_coordinates) as polygon_length
                       FROM pending_registrations 
                       WHERE id = 145");
$stmt->execute();
$prop = $stmt->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json');

if ($prop) {
    $decoded = null;
    if ($prop['drawn_polygon_coordinates']) {
        $decoded = json_decode($prop['drawn_polygon_coordinates'], true);
    }
    
    echo json_encode([
        'id' => 145,
        'pin' => $prop['pin'],
        'status' => $prop['status'],
        'polygon_data_in_db' => $prop['drawn_polygon_coordinates'],
        'polygon_length' => $prop['polygon_length'],
        'decoded_points' => $decoded ? count($decoded) : 0,
        'is_valid_json' => ($decoded && is_array($decoded)),
        'should_display' => ($prop['status'] === 'approved' && $decoded && is_array($decoded))
    ], JSON_PRETTY_PRINT);
} else {
    echo json_encode(['error' => 'Property ID 145 not found']);
}
?>












