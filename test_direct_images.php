<?php
/**
 * Direct Images Test
 * Tests if images are retrieved correctly by property ID
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection
require_once 'db_connect.php';

echo "<h2>🔍 Direct Images Test</h2>";
echo "<p>Testing image retrieval by property ID...</p>";

try {
    // Test with registration ID 93 (should have images)
    $registration_id = 93;
    
    echo "<p><strong>Testing Registration ID:</strong> " . $registration_id . "</p>";
    
    // Use the exact same query as the AJAX endpoint
    $stmt = $pdo->prepare("
        SELECT 
            pr.*,
            pr.property_images,
            pr.id_image
        FROM pending_registrations pr
        WHERE pr.id = ?
    ");
    
    $stmt->execute([$registration_id]);
    $registration = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($registration) {
        echo "<h3>📊 Registration Data:</h3>";
        echo "<p><strong>ID:</strong> " . $registration['id'] . "</p>";
        echo "<p><strong>Name:</strong> " . $registration['fname'] . " " . $registration['lname'] . "</p>";
        echo "<p><strong>Property Images:</strong> " . ($registration['property_images'] ?? 'NULL') . "</p>";
        echo "<p><strong>ID Image:</strong> " . ($registration['id_image'] ?? 'NULL') . "</p>";
        
        echo "<h3>🖼️ Image Display Test:</h3>";
        
        // Test property images display
        if ($registration['property_images'] && $registration['property_images'] !== 'null' && $registration['property_images'] !== '[]') {
            echo "<h4>Property Images:</h4>";
            try {
                $propertyImages = json_decode($registration['property_images'], true);
                if (is_array($propertyImages)) {
                    echo "<p style='color: green;'>✅ Property images JSON parsed successfully</p>";
                    echo "<p><strong>Number of images:</strong> " . count($propertyImages) . "</p>";
                    
                    foreach ($propertyImages as $index => $imagePath) {
                        echo "<div style='margin: 10px 0; padding: 10px; border: 1px solid #ddd; border-radius: 5px;'>";
                        echo "<p><strong>Image " . ($index + 1) . ":</strong> " . $imagePath . "</p>";
                        echo "<img src='" . $imagePath . "' alt='Property Image " . ($index + 1) . "' style='max-width: 300px; max-height: 200px; border: 1px solid #ccc;' onerror='this.style.display=\"none\"; this.nextElementSibling.style.display=\"block\"'>";
                        echo "<div style='display: none; padding: 10px; background: #f8f9fa; border: 1px dashed #dc3545; color: #dc3545;'>Image failed to load: " . $imagePath . "</div>";
                        echo "</div>";
                    }
                } else {
                    echo "<p style='color: red;'>❌ Property images is not an array</p>";
                }
            } catch (Exception $e) {
                echo "<p style='color: red;'>❌ Property images JSON parsing failed: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ No property images found</p>";
        }
        
        // Test ID image display
        if ($registration['id_image'] && $registration['id_image'] !== 'null' && $registration['id_image'] !== '') {
            echo "<h4>ID Image:</h4>";
            echo "<p style='color: green;'>✅ ID image found</p>";
            echo "<p><strong>ID Image Path:</strong> " . $registration['id_image'] . "</p>";
            echo "<div style='margin: 10px 0; padding: 10px; border: 1px solid #ddd; border-radius: 5px;'>";
            echo "<img src='" . $registration['id_image'] . "' alt='ID Image' style='max-width: 300px; max-height: 200px; border: 1px solid #ccc;' onerror='this.style.display=\"none\"; this.nextElementSibling.style.display=\"block\"'>";
            echo "<div style='display: none; padding: 10px; background: #f8f9fa; border: 1px dashed #dc3545; color: #dc3545;'>ID image failed to load: " . $registration['id_image'] . "</div>";
            echo "</div>";
        } else {
            echo "<p style='color: red;'>❌ No ID image found</p>";
        }
        
        echo "<h3>🔍 Summary:</h3>";
        if ($registration['property_images'] && $registration['property_images'] !== 'null' && $registration['property_images'] !== '[]' && 
            $registration['id_image'] && $registration['id_image'] !== 'null' && $registration['id_image'] !== '') {
            echo "<p style='color: green; font-weight: bold;'>✅ SUCCESS: Both property images and ID image are available and should display!</p>";
        } else {
            echo "<p style='color: red; font-weight: bold;'>❌ ISSUE: Some images are missing or not properly stored</p>";
        }
        
    } else {
        echo "<p style='color: red;'>Registration not found</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
}
?>
