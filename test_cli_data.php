<?php
/**
 * Command Line Test for Registration Data
 * Tests what data is actually being retrieved from the database
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection
require_once 'db_connect.php';

try {
    // Test with registration ID 93 (should have images)
    $registration_id = 93;
    
    // Use the exact same query as pending_registrations.php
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
        echo "=== REGISTRATION DATA TEST ===\n";
        echo "Registration ID: " . $registration['id'] . "\n";
        echo "Name: " . $registration['fname'] . " " . $registration['lname'] . "\n";
        echo "Property Images: " . $registration['property_images'] . "\n";
        echo "ID Image: " . $registration['id_image'] . "\n";
        echo "Property Images Type: " . gettype($registration['property_images']) . "\n";
        echo "ID Image Type: " . gettype($registration['id_image']) . "\n";
        echo "Property Images Length: " . strlen($registration['property_images']) . "\n";
        echo "ID Image Length: " . strlen($registration['id_image']) . "\n";
        
        // Test JSON parsing
        if ($registration['property_images']) {
            echo "\n=== JSON PARSING TEST ===\n";
            try {
                $parsed = json_decode($registration['property_images'], true);
                if (is_array($parsed)) {
                    echo "JSON parsing successful!\n";
                    echo "Array length: " . count($parsed) . "\n";
                    foreach ($parsed as $i => $image) {
                        echo "Image " . ($i + 1) . ": " . $image . "\n";
                    }
                } else {
                    echo "JSON parsing failed - not an array\n";
                }
            } catch (Exception $e) {
                echo "JSON parsing error: " . $e->getMessage() . "\n";
            }
        }
        
        echo "\n=== DETECTION LOGIC TEST ===\n";
        
        // Test the exact same logic as pending_registrations.php
        $propertyImagesField = $registration['property_images'] ?: $registration['property_photos'] ?: $registration['property_photo'] ?: $registration['images'] ?: $registration['photos'] ?: '';
        $idImageField = $registration['id_image'] ?: $registration['upload_your_id'] ?: $registration['id_document'] ?: $registration['id_photo'] ?: $registration['owner_id'] ?: '';
        
        // Force check for empty arrays and null values
        if ($propertyImagesField === '[]' || $propertyImagesField === 'null' || $propertyImagesField === null) {
            $propertyImagesField = '';
        }
        if ($idImageField === 'null' || $idImageField === null) {
            $idImageField = '';
        }
        
        echo "Property Images Field: " . $propertyImagesField . "\n";
        echo "ID Image Field: " . $idImageField . "\n";
        
        $hasPropertyImages = false;
        $hasIdImage = false;
        
        // Check property images
        if ($propertyImagesField && 
            $propertyImagesField !== 'null' && 
            $propertyImagesField !== '[]' && 
            trim($propertyImagesField) !== '' && 
            trim($propertyImagesField) !== 'null' && 
            trim($propertyImagesField) !== '[]') {
            
            echo "Property images field has content, checking...\n";
            echo "Property images field value: " . $propertyImagesField . "\n";
            echo "Property images field length: " . strlen($propertyImagesField) . "\n";
            
            try {
                $parsed = json_decode($propertyImagesField, true);
                echo "JSON parsing successful, parsed result: " . print_r($parsed, true) . "\n";
                if (is_array($parsed) && count($parsed) > 0) {
                    $hasPropertyImages = true;
                    echo "Property images JSON array detected: " . print_r($parsed, true) . "\n";
                    echo "Array length: " . count($parsed) . "\n";
                } else {
                    echo "Property images JSON array is empty or not an array\n";
                }
            } catch (Exception $e) {
                echo "JSON parsing failed: " . $e->getMessage() . "\n";
                if (strlen(trim($propertyImagesField)) > 3 && strpos($propertyImagesField, '.') !== false) {
                    $hasPropertyImages = true;
                    echo "Property images single path detected: " . $propertyImagesField . "\n";
                } else {
                    echo "Property images field does not look like a valid path\n";
                }
            }
        } else {
            echo "Property images field is empty or null\n";
        }
        
        // Check ID image
        if ($idImageField && 
            $idImageField !== 'null' && 
            trim($idImageField) !== '' && 
            trim($idImageField) !== 'null' && 
            strlen(trim($idImageField)) > 3 && 
            strpos($idImageField, '.') !== false) {
            $hasIdImage = true;
            echo "ID image detected: " . $idImageField . "\n";
            echo "ID image length: " . strlen($idImageField) . "\n";
        } else {
            echo "ID image field is empty or invalid\n";
            echo "ID image field value: " . $idImageField . "\n";
            echo "ID image field type: " . gettype($idImageField) . "\n";
            echo "ID image field length: " . strlen($idImageField) . "\n";
        }
        
        echo "\n=== FINAL RESULTS ===\n";
        echo "hasPropertyImages: " . ($hasPropertyImages ? 'YES' : 'NO') . "\n";
        echo "hasIdImage: " . ($hasIdImage ? 'YES' : 'NO') . "\n";
        
        if ($hasPropertyImages && $hasIdImage) {
            echo "🎉 SUCCESS: Both images detected correctly!\n";
        } elseif ($hasPropertyImages || $hasIdImage) {
            echo "⚠️ PARTIAL: Only some images detected\n";
        } else {
            echo "❌ FAILURE: No images detected\n";
        }
        
    } else {
        echo "Registration not found\n";
    }
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}
?>
