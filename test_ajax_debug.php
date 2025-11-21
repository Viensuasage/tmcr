<?php
/**
 * Debug AJAX Response
 * Tests what data is actually being sent by the AJAX endpoint
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection
require_once 'db_connect.php';

// Simulate the AJAX request
$_POST['action'] = 'get_registration_details';
$_POST['registration_id'] = '93';

echo "<h2>🔍 AJAX Debug Test</h2>";
echo "<p>Testing what data is sent by the AJAX endpoint...</p>";

try {
    $registration_id = $_POST['registration_id'] ?? '';
    
    if (empty($registration_id) || $registration_id === '0' || $registration_id === 0 || !is_numeric($registration_id) || $registration_id < 1) {
        echo "<p style='color: red;'>Invalid registration ID: " . $registration_id . "</p>";
        exit;
    }
    
    echo "<p><strong>Registration ID:</strong> " . $registration_id . "</p>";
    
    // First check if registration exists
    $check_exists = $pdo->prepare("SELECT id FROM pending_registrations WHERE id = ?");
    $check_exists->execute([$registration_id]);
    $exists = $check_exists->fetchColumn();
    
    if (!$exists) {
        echo "<p style='color: red;'>Registration with ID $registration_id does not exist in database</p>";
        exit;
    }
    
    echo "<p style='color: green;'>✅ Registration exists</p>";
    
    // Enhanced query to get registration details with better data handling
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
                ),
                CASE 
                    WHEN pr.co_owners IS NOT NULL AND pr.co_owners != '' AND pr.co_owners != '[]' AND pr.co_owners != 'null' 
                    THEN 'Co-owners in JSON data'
                    ELSE 'None'
                END
            ) as co_owner_names
        FROM pending_registrations pr
        LEFT JOIN co_owners co ON pr.id = co.registration_id
        WHERE pr.id = ?
        GROUP BY pr.id
    ");
    
    $stmt->execute([$registration_id]);
    $registration = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($registration) {
        echo "<h3>📊 Registration Data Retrieved:</h3>";
        echo "<p><strong>ID:</strong> " . $registration['id'] . "</p>";
        echo "<p><strong>Name:</strong> " . $registration['fname'] . " " . $registration['lname'] . "</p>";
        echo "<p><strong>Property Images:</strong> " . ($registration['property_images'] ?? 'NULL') . "</p>";
        echo "<p><strong>ID Image:</strong> " . ($registration['id_image'] ?? 'NULL') . "</p>";
        echo "<p><strong>Property Images Type:</strong> " . gettype($registration['property_images']) . "</p>";
        echo "<p><strong>ID Image Type:</strong> " . gettype($registration['id_image']) . "</p>";
        echo "<p><strong>Property Images Length:</strong> " . strlen($registration['property_images']) . "</p>";
        echo "<p><strong>ID Image Length:</strong> " . strlen($registration['id_image']) . "</p>";
        
        echo "<h3>🔍 JSON Response Test:</h3>";
        
        // Test JSON encoding
        $json_response = json_encode($registration);
        echo "<p><strong>JSON Response Length:</strong> " . strlen($json_response) . "</p>";
        echo "<p><strong>JSON Response (first 500 chars):</strong></p>";
        echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto;'>";
        echo htmlspecialchars(substr($json_response, 0, 500)) . "...";
        echo "</pre>";
        
        // Test specific fields in JSON
        $decoded = json_decode($json_response, true);
        echo "<h3>🔍 Decoded JSON Fields:</h3>";
        echo "<p><strong>property_images in JSON:</strong> " . ($decoded['property_images'] ?? 'NOT FOUND') . "</p>";
        echo "<p><strong>id_image in JSON:</strong> " . ($decoded['id_image'] ?? 'NOT FOUND') . "</p>";
        echo "<p><strong>property_images type in JSON:</strong> " . gettype($decoded['property_images'] ?? null) . "</p>";
        echo "<p><strong>id_image type in JSON:</strong> " . gettype($decoded['id_image'] ?? null) . "</p>";
        
        // Test if the fields are actually in the JSON
        if (isset($decoded['property_images'])) {
            echo "<p style='color: green;'>✅ property_images field found in JSON response</p>";
        } else {
            echo "<p style='color: red;'>❌ property_images field NOT found in JSON response</p>";
        }
        
        if (isset($decoded['id_image'])) {
            echo "<p style='color: green;'>✅ id_image field found in JSON response</p>";
        } else {
            echo "<p style='color: red;'>❌ id_image field NOT found in JSON response</p>";
        }
        
        // Show all available fields
        echo "<h3>📋 All Available Fields:</h3>";
        echo "<ul>";
        foreach ($decoded as $key => $value) {
            if (strpos($key, 'image') !== false || strpos($key, 'photo') !== false || strpos($key, 'upload') !== false) {
                echo "<li><strong>" . $key . ":</strong> " . (is_string($value) ? substr($value, 0, 100) . (strlen($value) > 100 ? '...' : '') : gettype($value)) . "</li>";
            }
        }
        echo "</ul>";
        
    } else {
        echo "<p style='color: red;'>Registration not found</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
}
?>
