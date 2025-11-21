<?php
/**
 * Direct AJAX Test
 * Tests the exact AJAX endpoint that the JavaScript calls
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simulate the AJAX request
$_SERVER["REQUEST_METHOD"] = "POST";
$_POST['action'] = 'get_registration_details';
$_POST['registration_id'] = '93';

echo "<h2>🔍 Direct AJAX Test</h2>";
echo "<p>Testing the exact AJAX endpoint...</p>";

// Include the database connection
require_once 'db_connect.php';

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
        
        echo "<h3>🔍 JSON Response Test:</h3>";
        
        // Test JSON encoding exactly as the AJAX endpoint would
        $json_response = json_encode($registration, JSON_UNESCAPED_UNICODE);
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
        
        // Test if the images actually exist
        echo "<h3>🖼️ Image File Test:</h3>";
        if ($registration['property_images']) {
            try {
                $propertyImages = json_decode($registration['property_images'], true);
                if (is_array($propertyImages)) {
                    echo "<p style='color: green;'>✅ Property images JSON parsed successfully</p>";
                    foreach ($propertyImages as $index => $imagePath) {
                        $fullPath = $imagePath;
                        if (file_exists($fullPath)) {
                            echo "<p style='color: green;'>✅ Property image " . ($index + 1) . " exists: " . $imagePath . "</p>";
                        } else {
                            echo "<p style='color: red;'>❌ Property image " . ($index + 1) . " NOT found: " . $imagePath . "</p>";
                        }
                    }
                }
            } catch (Exception $e) {
                echo "<p style='color: red;'>❌ Property images JSON parsing failed: " . $e->getMessage() . "</p>";
            }
        }
        
        if ($registration['id_image']) {
            $fullPath = $registration['id_image'];
            if (file_exists($fullPath)) {
                echo "<p style='color: green;'>✅ ID image exists: " . $registration['id_image'] . "</p>";
            } else {
                echo "<p style='color: red;'>❌ ID image NOT found: " . $registration['id_image'] . "</p>";
            }
        }
        
    } else {
        echo "<p style='color: red;'>Registration not found</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
}
?>