<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Include database connection from project
require_once 'db_connect.php';

try {
    // SQL query to fetch barangay data - Fixed column order to match database
    $sql = "SELECT barangay_id, district, code, name, latitude, longitude 
            FROM barangay 
            WHERE latitude IS NOT NULL AND longitude IS NOT NULL 
            ORDER BY district, name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    $locations = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $locations[] = [
            'id' => $row['barangay_id'],
            'district' => $row['district'],
            'code' => $row['code'],
            'name' => $row['name'],
            'latitude' => floatval($row['latitude']),
            'longitude' => floatval($row['longitude'])
        ];
    }
    
    // Return JSON response
    echo json_encode([
        'success' => true,
        'data' => $locations,
        'count' => count($locations)
    ], JSON_PRETTY_PRINT);
    
} catch(PDOException $e) {
    // Handle database errors
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT);
} catch(Exception $e) {
    // Handle other errors
    echo json_encode([
        'success' => false,
        'error' => 'An error occurred: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>


