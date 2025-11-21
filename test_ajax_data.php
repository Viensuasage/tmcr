<?php
/**
 * Test AJAX Data Retrieval
 * Tests what data is actually being sent to the JavaScript
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection
require_once 'db_connect.php';

if (isset($_GET['registration_id'])) {
    $registration_id = $_GET['registration_id'];
    
    try {
        // Use the exact query from pending_registrations.php
        $stmt = $pdo->prepare("
            SELECT 
                pr.*,
                pr.property_images,
                pr.id_image,
                CASE 
                    WHEN pr.unit_value IS NOT NULL AND pr.unit_value > 0 THEN pr.unit_value
                    WHEN pr.area IS NOT NULL AND pr.area > 0 THEN pr.area * 1000
                    ELSE 0
                END as unit_value,
                COALESCE(pr.actual_use, 'Not specified') as actual_use,
                CASE 
                    WHEN pr.total_land_value IS NOT NULL AND pr.total_land_value > 0 THEN pr.total_land_value
                    WHEN pr.area IS NOT NULL AND pr.area > 0 THEN pr.area * 1000
                    ELSE 0
                END as total_land_value,
                COALESCE(
                    GROUP_CONCAT(
                        CONCAT(
                            COALESCE(co.fname, ''), ' ', 
                            COALESCE(co.mname, ''), ' ', 
                            COALESCE(co.lname, '')
                        ) SEPARATOR ', '
                    ), 'None'
                ) as co_owners_names
            FROM pending_registrations pr
            LEFT JOIN co_owners co ON pr.id = co.registration_id
            WHERE pr.id = ?
            GROUP BY pr.id
        ");
        
        $stmt->execute([$registration_id]);
        $registration = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($registration) {
            // Return JSON data exactly as the AJAX endpoint would
            header('Content-Type: application/json');
            echo json_encode($registration);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Registration not found']);
        }
        
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    // Show available registrations
    try {
        $stmt = $pdo->query("
            SELECT id, fname, lname, property_images, id_image,
                   LENGTH(property_images) as property_images_length,
                   LENGTH(id_image) as id_image_length
            FROM pending_registrations 
            WHERE property_images IS NOT NULL AND property_images != '' AND property_images != '[]'
            ORDER BY id DESC 
            LIMIT 5
        ");
        
        $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h2>🔍 AJAX Data Test</h2>";
        echo "<p>Select a registration to test AJAX data retrieval:</p>";
        
        echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Property Images</th><th>ID Image</th><th>Test</th></tr>";
        
        foreach ($registrations as $reg) {
            echo "<tr>";
            echo "<td>{$reg['id']}</td>";
            echo "<td>{$reg['fname']} {$reg['lname']}</td>";
            echo "<td>" . htmlspecialchars(substr($reg['property_images'], 0, 50)) . "...</td>";
            echo "<td>" . htmlspecialchars(substr($reg['id_image'], 0, 50)) . "...</td>";
            echo "<td><a href='?registration_id={$reg['id']}' target='_blank'>Test AJAX</a></td>";
            echo "</tr>";
        }
        echo "</table>";
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
    }
}
?>
