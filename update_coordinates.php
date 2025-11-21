<?php
session_start();
require 'db_connect.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON input']);
    exit;
}

$registration_id = $input['registration_id'] ?? null;
$latitude = $input['latitude'] ?? null;
$longitude = $input['longitude'] ?? null;

// Validate inputs
if (!$registration_id || !$latitude || !$longitude) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

// Validate latitude and longitude format
if (!is_numeric($latitude) || !is_numeric($longitude)) {
    echo json_encode(['success' => false, 'error' => 'Invalid coordinate format']);
    exit;
}

if ($latitude < -90 || $latitude > 90) {
    echo json_encode(['success' => false, 'error' => 'Invalid latitude value']);
    exit;
}

if ($longitude < -180 || $longitude > 180) {
    echo json_encode(['success' => false, 'error' => 'Invalid longitude value']);
    exit;
}

try {
    // Update the coordinates in the database
    $stmt = $pdo->prepare("UPDATE pending_registrations SET latitude = ?, longitude = ? WHERE id = ?");
    $result = $stmt->execute([$latitude, $longitude, $registration_id]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Coordinates updated successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update coordinates']);
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
