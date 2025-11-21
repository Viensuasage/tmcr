v<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) die("Login required");

// Get latest registration
$stmt = $pdo->query("SELECT id, pin, status, 
                     CONCAT(fname, ' ', lname) as owner,
                     kind_of_property,
                     drawn_polygon_coordinates,
                     submitted_at
                     FROM pending_registrations 
                     ORDER BY id DESC LIMIT 1");
$latest = $stmt->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json');

if ($latest) {
    $hasPolygon = !empty($latest['drawn_polygon_coordinates']) && 
                  $latest['drawn_polygon_coordinates'] !== 'null' && 
                  trim($latest['drawn_polygon_coordinates']) !== '' &&
                  trim($latest['drawn_polygon_coordinates']) !== '[]';
    
    $polygonInfo = null;
    if ($hasPolygon) {
        $decoded = json_decode($latest['drawn_polygon_coordinates'], true);
        if ($decoded && is_array($decoded)) {
            $polygonInfo = [
                'points' => count($decoded),
                'first_point' => $decoded[0] ?? null,
                'valid' => true
            ];
        } else {
            $polygonInfo = [
                'error' => 'Invalid JSON',
                'valid' => false
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'registration' => [
            'id' => $latest['id'],
            'pin' => $latest['pin'],
            'owner' => $latest['owner'],
            'type' => $latest['kind_of_property'],
            'status' => $latest['status'],
            'submitted_at' => $latest['submitted_at'],
            'has_polygon' => $hasPolygon,
            'polygon_info' => $polygonInfo,
            'will_display_on_map' => ($latest['status'] === 'approved' && $hasPolygon)
        ]
    ], JSON_PRETTY_PRINT);
} else {
    echo json_encode(['success' => false, 'message' => 'No registrations found']);
}
?>












