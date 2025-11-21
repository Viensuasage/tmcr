<?php
/**
 * Direct Data Test
 * Tests what data is actually being returned by the AJAX endpoint
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection
require_once 'db_connect.php';

if (isset($_GET['id'])) {
    $registration_id = $_GET['id'];
    
    try {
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
            echo "<h2>🔍 Direct Data Test Results</h2>";
            echo "<h3>Registration ID: $registration_id</h3>";
            
            echo "<h4>📊 Raw Data from Database:</h4>";
            echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
            echo "<p><strong>Name:</strong> {$registration['fname']} {$registration['lname']}</p>";
            echo "<p><strong>Property Images:</strong> " . htmlspecialchars($registration['property_images']) . "</p>";
            echo "<p><strong>Property Images Length:</strong> " . strlen($registration['property_images']) . " characters</p>";
            echo "<p><strong>Property Images Type:</strong> " . gettype($registration['property_images']) . "</p>";
            echo "<p><strong>Property Images Empty:</strong> " . (empty($registration['property_images']) ? 'YES' : 'NO') . "</p>";
            echo "<p><strong>ID Image:</strong> " . htmlspecialchars($registration['id_image']) . "</p>";
            echo "<p><strong>ID Image Length:</strong> " . strlen($registration['id_image']) . " characters</p>";
            echo "<p><strong>ID Image Type:</strong> " . gettype($registration['id_image']) . "</p>";
            echo "<p><strong>ID Image Empty:</strong> " . (empty($registration['id_image']) ? 'YES' : 'NO') . "</p>";
            echo "</div>";
            
            // Test JSON parsing
            echo "<h4>🧪 JSON Parsing Test:</h4>";
            try {
                $propertyImagesArray = json_decode($registration['property_images'], true);
                if (is_array($propertyImagesArray)) {
                    echo "<p style='color: green;'>✅ Property images JSON parses correctly</p>";
                    echo "<p style='color: blue;'>📊 Array contains " . count($propertyImagesArray) . " images:</p>";
                    foreach ($propertyImagesArray as $i => $image) {
                        echo "<p style='color: blue;'>&nbsp;&nbsp;&nbsp;📄 Image " . ($i + 1) . ": " . htmlspecialchars($image) . "</p>";
                    }
                } else {
                    echo "<p style='color: red;'>❌ Property images JSON parsing failed</p>";
                    echo "<p style='color: red;'>Raw data: " . htmlspecialchars($registration['property_images']) . "</p>";
                }
            } catch (Exception $e) {
                echo "<p style='color: red;'>❌ JSON parsing error: " . $e->getMessage() . "</p>";
            }
            
            // Test image detection logic
            echo "<h4>🔍 Image Detection Logic Test:</h4>";
            $propertyImagesField = $registration['property_images'];
            $idImageField = $registration['id_image'];
            
            $hasPropertyImages = false;
            $hasIdImage = false;
            
            // Check property images
            if ($propertyImagesField && 
                $propertyImagesField !== 'null' && 
                $propertyImagesField !== '[]' && 
                trim($propertyImagesField) !== '' && 
                trim($propertyImagesField) !== 'null' && 
                trim($propertyImagesField) !== '[]') {
                
                try {
                    $parsed = json_decode($propertyImagesField, true);
                    if (is_array($parsed) && count($parsed) > 0) {
                        $hasPropertyImages = true;
                        echo "<p style='color: green;'>✅ Property images detected: " . count($parsed) . " images</p>";
                    } else {
                        echo "<p style='color: red;'>❌ Property images array is empty</p>";
                    }
                } catch (Exception $e) {
                    if (strlen($propertyImagesField) > 3 && strpos($propertyImagesField, '.') !== false) {
                        $hasPropertyImages = true;
                        echo "<p style='color: green;'>✅ Property images detected as single path</p>";
                    } else {
                        echo "<p style='color: red;'>❌ Property images field does not look like a valid path</p>";
                    }
                }
            } else {
                echo "<p style='color: red;'>❌ Property images field is empty or null</p>";
            }
            
            // Check ID image
            if ($idImageField && 
                $idImageField !== 'null' && 
                trim($idImageField) !== '' && 
                trim($idImageField) !== 'null' && 
                strlen($idImageField) > 3 && 
                strpos($idImageField, '.') !== false) {
                $hasIdImage = true;
                echo "<p style='color: green;'>✅ ID image detected</p>";
            } else {
                echo "<p style='color: red;'>❌ ID image field is empty or invalid</p>";
            }
            
            echo "<h4>📊 Final Detection Results:</h4>";
            echo "<p><strong>Has Property Images:</strong> " . ($hasPropertyImages ? 'YES' : 'NO') . "</p>";
            echo "<p><strong>Has ID Image:</strong> " . ($hasIdImage ? 'YES' : 'NO') . "</p>";
            
            if ($hasPropertyImages && $hasIdImage) {
                echo "<p style='color: green; font-weight: bold;'>🎉 SUCCESS: Both property images and ID image are properly detected!</p>";
            } elseif ($hasPropertyImages || $hasIdImage) {
                echo "<p style='color: orange; font-weight: bold;'>⚠️ PARTIAL: Only some images are detected</p>";
            } else {
                echo "<p style='color: red; font-weight: bold;'>❌ FAILURE: No images are detected</p>";
            }
            
            // Test file existence
            echo "<h4>📁 File Existence Test:</h4>";
            if ($hasPropertyImages) {
                try {
                    $parsedImages = json_decode($propertyImagesField, true);
                    foreach ($parsedImages as $i => $imagePath) {
                        if (file_exists($imagePath)) {
                            echo "<p style='color: green;'>✅ File exists: " . htmlspecialchars($imagePath) . "</p>";
                        } else {
                            echo "<p style='color: red;'>❌ File missing: " . htmlspecialchars($imagePath) . "</p>";
                        }
                    }
                } catch (Exception $e) {
                    echo "<p style='color: red;'>❌ Error checking property image files: " . $e->getMessage() . "</p>";
                }
            }
            
            if ($hasIdImage) {
                if (file_exists($idImageField)) {
                    echo "<p style='color: green;'>✅ ID image file exists: " . htmlspecialchars($idImageField) . "</p>";
                } else {
                    echo "<p style='color: red;'>❌ ID image file missing: " . htmlspecialchars($idImageField) . "</p>";
                }
            }
            
        } else {
            echo "<p style='color: red;'>❌ No registration found with ID: $registration_id</p>";
        }
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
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
            LIMIT 10
        ");
        
        $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h2>🔍 Direct Data Test</h2>";
        echo "<p>Select a registration to test direct data retrieval:</p>";
        
        echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Property Images</th><th>ID Image</th><th>Test</th></tr>";
        
        foreach ($registrations as $reg) {
            echo "<tr>";
            echo "<td>{$reg['id']}</td>";
            echo "<td>{$reg['fname']} {$reg['lname']}</td>";
            echo "<td>" . htmlspecialchars(substr($reg['property_images'], 0, 50)) . "...</td>";
            echo "<td>" . htmlspecialchars(substr($reg['id_image'], 0, 50)) . "...</td>";
            echo "<td><a href='?id={$reg['id']}'>Test Data</a></td>";
            echo "</tr>";
        }
        echo "</table>";
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
    }
}
?>
