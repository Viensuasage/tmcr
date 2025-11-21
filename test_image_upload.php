<?php
/**
 * Image Upload Test Script
 * Simulates the image upload process to test if images are being stored correctly
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🧪 Image Upload Process Test</h2>";
echo "<hr>";

// Test 1: Simulate property images upload
echo "<h3>📸 Test 1: Property Images Upload Simulation</h3>";

// Create test image data (simulating uploaded files)
$testPropertyImages = [];
$upload_dir = 'uploads/property_images/';

// Ensure upload directory exists
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
    echo "✅ Created upload directory: $upload_dir<br>";
} else {
    echo "✅ Upload directory exists: $upload_dir<br>";
}

// Simulate multiple property images
for ($i = 1; $i <= 3; $i++) {
    $testFilename = "test_property_image_$i.jpg";
    $testPath = $upload_dir . $testFilename;
    
    // Create a dummy image file for testing
    $dummyImageContent = "dummy image content for testing - image $i";
    if (file_put_contents($testPath, $dummyImageContent)) {
        $testPropertyImages[] = $testPath;
        echo "✅ Created test property image: $testPath<br>";
    } else {
        echo "❌ Failed to create test property image: $testPath<br>";
    }
}

$uploaded_images_json = json_encode($testPropertyImages);
echo "📊 Property images JSON: " . htmlspecialchars($uploaded_images_json) . "<br>";
echo "📏 JSON length: " . strlen($uploaded_images_json) . " characters<br><br>";

// Test 2: Simulate ID image upload
echo "<h3>🆔 Test 2: ID Image Upload Simulation</h3>";

$id_upload_dir = 'uploads/id_images/';

// Ensure ID upload directory exists
if (!file_exists($id_upload_dir)) {
    mkdir($id_upload_dir, 0777, true);
    echo "✅ Created ID upload directory: $id_upload_dir<br>";
} else {
    echo "✅ ID upload directory exists: $id_upload_dir<br>";
}

// Simulate ID image upload
$testIdFilename = "test_id_image.jpg";
$testIdPath = $id_upload_dir . $testIdFilename;

// Create a dummy ID image file for testing
$dummyIdContent = "dummy ID image content for testing";
if (file_put_contents($testIdPath, $dummyIdContent)) {
    $uploaded_id_image = $testIdPath;
    echo "✅ Created test ID image: $testIdPath<br>";
} else {
    echo "❌ Failed to create test ID image: $testIdPath<br>";
    $uploaded_id_image = null;
}

echo "📊 ID image path: " . htmlspecialchars($uploaded_id_image ?: 'NULL') . "<br>";
echo "📏 Path length: " . strlen($uploaded_id_image ?: '') . " characters<br><br>";

// Test 3: Database insertion test
echo "<h3>💾 Test 3: Database Insertion Test</h3>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=u520834156_DBtmcr25", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connection successful<br>";
    
    // Prepare test registration data
    $testData = [
        'fname' => 'Test',
        'mname' => 'Image',
        'lname' => 'Upload',
        'email' => 'testupload@example.com',
        'address' => 'Test Upload Address',
        'pin' => 'TEST-UPLOAD-' . time(),
        'lot_no' => '1',
        'block_no' => '1',
        'title_no' => 'T-UPLOAD-12345',
        'kind_of_property' => 'Land',
        'classification' => 'Residential',
        'district' => '01',
        'barangay' => '0001',
        'area' => 100.00,
        'actual_use' => 'Residential',
        'latitude' => 10.0000,
        'longitude' => 122.0000,
        'co_owners' => '[]',
        'additional_properties' => '[]',
        'region' => 'Region VI',
        'province' => 'Negros Occidental',
        'city' => 'Bago City',
        'street_address' => 'Test Upload Street',
        'region_text' => 'Region VI',
        'province_text' => 'Negros Occidental',
        'city_text' => 'Bago City',
        'barangay_text' => 'POBLACION',
        'property_barangay' => '0001',
        'property_barangay_text' => 'POBLACION',
        'property_images' => $uploaded_images_json,
        'id_image' => $uploaded_id_image,
        'reference_point' => 'Test upload reference',
        'boundary_north' => 'North boundary',
        'boundary_east' => 'East boundary',
        'boundary_south' => 'South boundary',
        'boundary_west' => 'West boundary',
        'bearings_distances' => 'Test bearings',
        'submitted_by_owner_id' => null,
        'date' => date('Y-m-d H:i:s'),
        'unit_value' => 1000.00,
        'total_land_value' => 100000.00,
        'city_province' => 'Bago City, Negros Occidental',
        'interactive_latitude' => 10.0000,
        'interactive_longitude' => 122.0000
    ];
    
    // Insert test registration
    $stmt = $pdo->prepare("
        INSERT INTO pending_registrations (
            fname, mname, lname, email, address,
            pin, lot_no, block_no, title_no, kind_of_property, classification,
            district, barangay, area, actual_use, latitude, longitude, co_owners, additional_properties,
            region, province, city, street_address, region_text, province_text, city_text, barangay_text,
            property_barangay, property_barangay_text, property_images, id_image, reference_point, boundary_north,
            boundary_east, boundary_south, boundary_west, bearings_distances, submitted_by_owner_id,
            date, unit_value, total_land_value, city_province, interactive_latitude, interactive_longitude
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $result = $stmt->execute(array_values($testData));
    
    if ($result) {
        $testId = $pdo->lastInsertId();
        echo "✅ Test registration inserted successfully (ID: $testId)<br>";
        
        // Verify the insertion by retrieving the data
        $verifyStmt = $pdo->prepare("
            SELECT 
                id, fname, lname, property_images, id_image,
                LENGTH(property_images) as property_images_length,
                LENGTH(id_image) as id_image_length
            FROM pending_registrations 
            WHERE id = ?
        ");
        $verifyStmt->execute([$testId]);
        $verifyData = $verifyStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($verifyData) {
            echo "<br>🔍 Verification Results:<br>";
            echo "&nbsp;&nbsp;&nbsp;📊 Registration ID: {$verifyData['id']}<br>";
            echo "&nbsp;&nbsp;&nbsp;📊 Name: {$verifyData['fname']} {$verifyData['lname']}<br>";
            echo "&nbsp;&nbsp;&nbsp;📊 Property Images: " . htmlspecialchars($verifyData['property_images']) . "<br>";
            echo "&nbsp;&nbsp;&nbsp;📊 Property Images Length: {$verifyData['property_images_length']} characters<br>";
            echo "&nbsp;&nbsp;&nbsp;📊 ID Image: " . htmlspecialchars($verifyData['id_image']) . "<br>";
            echo "&nbsp;&nbsp;&nbsp;📊 ID Image Length: {$verifyData['id_image_length']} characters<br>";
            
            // Test JSON parsing
            try {
                $parsedImages = json_decode($verifyData['property_images'], true);
                if (is_array($parsedImages)) {
                    echo "&nbsp;&nbsp;&nbsp;✅ Property images JSON parses correctly<br>";
                    echo "&nbsp;&nbsp;&nbsp;📊 Parsed array contains " . count($parsedImages) . " images<br>";
                    foreach ($parsedImages as $i => $image) {
                        echo "&nbsp;&nbsp;&nbsp;📄 Image " . ($i + 1) . ": " . htmlspecialchars($image) . "<br>";
                    }
                } else {
                    echo "&nbsp;&nbsp;&nbsp;❌ Property images JSON parsing failed<br>";
                }
            } catch (Exception $e) {
                echo "&nbsp;&nbsp;&nbsp;❌ JSON parsing error: " . $e->getMessage() . "<br>";
            }
            
            // Test if data matches what we inserted
            if ($verifyData['property_images'] === $uploaded_images_json) {
                echo "&nbsp;&nbsp;&nbsp;✅ Property images match inserted data<br>";
            } else {
                echo "&nbsp;&nbsp;&nbsp;❌ Property images do not match inserted data<br>";
            }
            
            if ($verifyData['id_image'] === $uploaded_id_image) {
                echo "&nbsp;&nbsp;&nbsp;✅ ID image matches inserted data<br>";
            } else {
                echo "&nbsp;&nbsp;&nbsp;❌ ID image does not match inserted data<br>";
            }
        }
        
        // Test 4: Test the display logic
        echo "<br><h3>🖥️ Test 4: Display Logic Test</h3>";
        
        // Simulate the JavaScript logic from pending_registrations.php
        $propertyImagesField = $verifyData['property_images'];
        $idImageField = $verifyData['id_image'];
        
        echo "📊 Raw data from database:<br>";
        echo "&nbsp;&nbsp;&nbsp;Property Images Field: " . htmlspecialchars($propertyImagesField) . "<br>";
        echo "&nbsp;&nbsp;&nbsp;ID Image Field: " . htmlspecialchars($idImageField) . "<br><br>";
        
        // Test image detection logic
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
                    echo "✅ Property images detected: " . count($parsed) . " images<br>";
                } else {
                    echo "❌ Property images array is empty<br>";
                }
            } catch (Exception $e) {
                if (strlen($propertyImagesField) > 3 && strpos($propertyImagesField, '.') !== false) {
                    $hasPropertyImages = true;
                    echo "✅ Property images detected as single path<br>";
                } else {
                    echo "❌ Property images field does not look like a valid path<br>";
                }
            }
        } else {
            echo "❌ Property images field is empty or null<br>";
        }
        
        // Check ID image
        if ($idImageField && 
            $idImageField !== 'null' && 
            trim($idImageField) !== '' && 
            trim($idImageField) !== 'null' && 
            strlen($idImageField) > 3 && 
            strpos($idImageField, '.') !== false) {
            $hasIdImage = true;
            echo "✅ ID image detected<br>";
        } else {
            echo "❌ ID image field is empty or invalid<br>";
        }
        
        echo "<br>📊 Final Detection Results:<br>";
        echo "&nbsp;&nbsp;&nbsp;Has Property Images: " . ($hasPropertyImages ? 'YES' : 'NO') . "<br>";
        echo "&nbsp;&nbsp;&nbsp;Has ID Image: " . ($hasIdImage ? 'YES' : 'NO') . "<br>";
        
        if ($hasPropertyImages && $hasIdImage) {
            echo "🎉 SUCCESS: Both property images and ID image are properly detected!<br>";
        } elseif ($hasPropertyImages || $hasIdImage) {
            echo "⚠️ PARTIAL: Only some images are detected<br>";
        } else {
            echo "❌ FAILURE: No images are detected<br>";
        }
        
        // Clean up test data
        echo "<br>🧹 Cleaning up test data...<br>";
        $deleteStmt = $pdo->prepare("DELETE FROM pending_registrations WHERE id = ?");
        $deleteStmt->execute([$testId]);
        echo "✅ Test registration deleted<br>";
        
        // Clean up test files
        foreach ($testPropertyImages as $imagePath) {
            if (file_exists($imagePath)) {
                unlink($imagePath);
                echo "✅ Deleted test file: $imagePath<br>";
            }
        }
        if (file_exists($testIdPath)) {
            unlink($testIdPath);
            echo "✅ Deleted test ID file: $testIdPath<br>";
        }
        
    } else {
        echo "❌ Test registration insertion failed<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Database test failed: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<h3>📋 Test Summary</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #007bff;'>";
echo "<strong>🎯 Image Upload Process Test Complete</strong><br><br>";
echo "This test verifies the complete image upload workflow:<br>";
echo "• ✅ File system operations (directory creation, file writing)<br>";
echo "• ✅ JSON encoding of image arrays<br>";
echo "• ✅ Database insertion with image data<br>";
echo "• ✅ Database retrieval and verification<br>";
echo "• ✅ Image detection logic simulation<br>";
echo "• ✅ Cleanup of test data<br><br>";
echo "<strong>If all tests pass:</strong> The image storage system is working correctly<br>";
echo "<strong>If tests fail:</strong> Check the specific error messages above<br>";
echo "</div>";

?>
