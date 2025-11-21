<?php
/**
 * Image Storage Test Script
 * Tests whether ID images and property images are being stored correctly in the database
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
try {
    $pdo = new PDO("mysql:host=localhost;dbname=u520834156_DBtmcr25", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connection successful<br><br>";
} catch (PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

echo "<h2>🔍 Image Storage Test Results</h2>";
echo "<hr>";

// Test 1: Check if image columns exist in pending_registrations table
echo "<h3>📋 Test 1: Database Schema Check</h3>";
try {
    $stmt = $pdo->query("DESCRIBE pending_registrations");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $hasPropertyImages = false;
    $hasIdImage = false;
    
    foreach ($columns as $column) {
        if ($column['Field'] === 'property_images') {
            $hasPropertyImages = true;
            echo "✅ property_images column exists (Type: {$column['Type']})<br>";
        }
        if ($column['Field'] === 'id_image') {
            $hasIdImage = true;
            echo "✅ id_image column exists (Type: {$column['Type']})<br>";
        }
    }
    
    if (!$hasPropertyImages) {
        echo "❌ property_images column missing<br>";
    }
    if (!$hasIdImage) {
        echo "❌ id_image column missing<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Error checking database schema: " . $e->getMessage() . "<br>";
}

echo "<hr>";

// Test 2: Check existing registrations for image data
echo "<h3>📊 Test 2: Existing Registration Data Analysis</h3>";
try {
    $stmt = $pdo->query("
        SELECT 
            id,
            fname, lname,
            property_images,
            id_image,
            LENGTH(property_images) as property_images_length,
            LENGTH(id_image) as id_image_length,
            CASE 
                WHEN property_images IS NULL THEN 'NULL'
                WHEN property_images = '' THEN 'EMPTY'
                WHEN property_images = '[]' THEN 'EMPTY_ARRAY'
                WHEN property_images = 'null' THEN 'NULL_STRING'
                ELSE 'HAS_DATA'
            END as property_images_status,
            CASE 
                WHEN id_image IS NULL THEN 'NULL'
                WHEN id_image = '' THEN 'EMPTY'
                WHEN id_image = 'null' THEN 'NULL_STRING'
                ELSE 'HAS_DATA'
            END as id_image_status,
            date
        FROM pending_registrations 
        ORDER BY date DESC 
        LIMIT 10
    ");
    
    $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($registrations)) {
        echo "⚠️ No registrations found in database<br>";
    } else {
        echo "📋 Found " . count($registrations) . " recent registrations:<br><br>";
        
        $propertyImagesCount = 0;
        $idImagesCount = 0;
        $totalRegistrations = count($registrations);
        
        echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Name</th><th>Property Images</th><th>ID Image</th><th>Date</th><th>Raw Data</th>";
        echo "</tr>";
        
        foreach ($registrations as $reg) {
            $propertyStatus = $reg['property_images_status'];
            $idStatus = $reg['id_image_status'];
            
            if ($propertyStatus === 'HAS_DATA') $propertyImagesCount++;
            if ($idStatus === 'HAS_DATA') $idImagesCount++;
            
            $rowColor = '';
            if ($propertyStatus === 'HAS_DATA' && $idStatus === 'HAS_DATA') {
                $rowColor = 'background: #d4edda;'; // Green for complete
            } elseif ($propertyStatus === 'HAS_DATA' || $idStatus === 'HAS_DATA') {
                $rowColor = 'background: #fff3cd;'; // Yellow for partial
            } else {
                $rowColor = 'background: #f8d7da;'; // Red for missing
            }
            
            echo "<tr style='$rowColor'>";
            echo "<td>{$reg['id']}</td>";
            echo "<td>{$reg['fname']} {$reg['lname']}</td>";
            echo "<td>{$reg['property_images_status']} ({$reg['property_images_length']} chars)</td>";
            echo "<td>{$reg['id_image_status']} ({$reg['id_image_length']} chars)</td>";
            echo "<td>{$reg['date']}</td>";
            echo "<td>";
            echo "<strong>Property:</strong> " . htmlspecialchars(substr($reg['property_images'], 0, 50)) . "...<br>";
            echo "<strong>ID:</strong> " . htmlspecialchars(substr($reg['id_image'], 0, 50)) . "...";
            echo "</td>";
            echo "</tr>";
        }
        echo "</table><br>";
        
        echo "<h4>📈 Summary Statistics:</h4>";
        echo "• Total Registrations: $totalRegistrations<br>";
        echo "• With Property Images: $propertyImagesCount (" . round(($propertyImagesCount/$totalRegistrations)*100, 1) . "%)<br>";
        echo "• With ID Images: $idImagesCount (" . round(($idImagesCount/$totalRegistrations)*100, 1) . "%)<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Error analyzing registration data: " . $e->getMessage() . "<br>";
}

echo "<hr>";

// Test 3: Check file system for uploaded images
echo "<h3>📁 Test 3: File System Check</h3>";

$uploadDirs = [
    'uploads/property_images/',
    'uploads/id_images/',
    'uploads/property_photos/',
    'uploads/your_id_images/'
];

foreach ($uploadDirs as $dir) {
    if (is_dir($dir)) {
        $files = scandir($dir);
        $imageFiles = array_filter($files, function($file) {
            return !in_array($file, ['.', '..']) && preg_match('/\.(jpg|jpeg|png|gif)$/i', $file);
        });
        echo "✅ Directory '$dir' exists with " . count($imageFiles) . " image files<br>";
        
        if (count($imageFiles) > 0) {
            echo "&nbsp;&nbsp;&nbsp;📄 Sample files: " . implode(', ', array_slice($imageFiles, 0, 3));
            if (count($imageFiles) > 3) echo " and " . (count($imageFiles) - 3) . " more";
            echo "<br>";
        }
    } else {
        echo "❌ Directory '$dir' does not exist<br>";
    }
}

echo "<hr>";

// Test 4: Test image upload simulation
echo "<h3>🧪 Test 4: Image Upload Simulation</h3>";

// Create test image data
$testPropertyImages = [
    'uploads/property_images/test_image_1.jpg',
    'uploads/property_images/test_image_2.jpg'
];
$testIdImage = 'uploads/id_images/test_id_image.jpg';

$testPropertyImagesJson = json_encode($testPropertyImages);

echo "📝 Test Data:<br>";
echo "• Property Images JSON: " . htmlspecialchars($testPropertyImagesJson) . "<br>";
echo "• ID Image Path: " . htmlspecialchars($testIdImage) . "<br>";
echo "• Property Images Length: " . strlen($testPropertyImagesJson) . " characters<br>";
echo "• ID Image Length: " . strlen($testIdImage) . " characters<br><br>";

// Test JSON parsing
echo "🔍 JSON Parsing Test:<br>";
try {
    $parsedImages = json_decode($testPropertyImagesJson, true);
    if (is_array($parsedImages)) {
        echo "✅ Property images JSON parses correctly<br>";
        echo "&nbsp;&nbsp;&nbsp;📊 Array contains " . count($parsedImages) . " images<br>";
        foreach ($parsedImages as $i => $image) {
            echo "&nbsp;&nbsp;&nbsp;📄 Image " . ($i + 1) . ": " . htmlspecialchars($image) . "<br>";
        }
    } else {
        echo "❌ Property images JSON parsing failed<br>";
    }
} catch (Exception $e) {
    echo "❌ JSON parsing error: " . $e->getMessage() . "<br>";
}

echo "<hr>";

// Test 5: Database insertion test
echo "<h3>💾 Test 5: Database Insertion Test</h3>";

try {
    // Create a test registration entry
    $testData = [
        'fname' => 'Test',
        'mname' => 'Image',
        'lname' => 'User',
        'email' => 'test@example.com',
        'address' => 'Test Address',
        'pin' => 'TEST-' . time(),
        'lot_no' => '1',
        'block_no' => '1',
        'title_no' => 'T-12345',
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
        'street_address' => 'Test Street',
        'region_text' => 'Region VI',
        'province_text' => 'Negros Occidental',
        'city_text' => 'Bago City',
        'barangay_text' => 'POBLACION',
        'property_barangay' => '0001',
        'property_barangay_text' => 'POBLACION',
        'property_images' => $testPropertyImagesJson,
        'id_image' => $testIdImage,
        'reference_point' => 'Test reference',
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
        
        // Verify the insertion
        $verifyStmt = $pdo->prepare("SELECT property_images, id_image FROM pending_registrations WHERE id = ?");
        $verifyStmt->execute([$testId]);
        $verifyData = $verifyStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($verifyData) {
            echo "🔍 Verification Results:<br>";
            echo "&nbsp;&nbsp;&nbsp;📊 Property Images: " . htmlspecialchars($verifyData['property_images']) . "<br>";
            echo "&nbsp;&nbsp;&nbsp;📊 ID Image: " . htmlspecialchars($verifyData['id_image']) . "<br>";
            
            if ($verifyData['property_images'] === $testPropertyImagesJson) {
                echo "✅ Property images stored correctly<br>";
            } else {
                echo "❌ Property images storage mismatch<br>";
            }
            
            if ($verifyData['id_image'] === $testIdImage) {
                echo "✅ ID image stored correctly<br>";
            } else {
                echo "❌ ID image storage mismatch<br>";
            }
        }
        
        // Clean up test data
        $deleteStmt = $pdo->prepare("DELETE FROM pending_registrations WHERE id = ?");
        $deleteStmt->execute([$testId]);
        echo "🧹 Test data cleaned up<br>";
        
    } else {
        echo "❌ Test registration insertion failed<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Database insertion test failed: " . $e->getMessage() . "<br>";
}

echo "<hr>";

// Test 6: Image path validation
echo "<h3>🛤️ Test 6: Image Path Validation</h3>";

$testPaths = [
    'uploads/property_images/image1.jpg',
    'uploads/id_images/id1.jpg',
    'property_images/image2.jpg',
    'id_images/id2.jpg',
    '/uploads/property_images/image3.jpg',
    'http://example.com/image4.jpg'
];

echo "📝 Testing various image path formats:<br>";
foreach ($testPaths as $path) {
    $isValid = false;
    $reason = '';
    
    if (strpos($path, 'uploads/') === 0) {
        $isValid = true;
        $reason = 'Valid uploads/ path';
    } elseif (strpos($path, 'http') === 0) {
        $isValid = true;
        $reason = 'Valid HTTP URL';
    } elseif (strpos($path, '/') === 0) {
        $isValid = true;
        $reason = 'Valid absolute path';
    } else {
        $reason = 'Relative path (may need uploads/ prefix)';
    }
    
    $status = $isValid ? '✅' : '⚠️';
    echo "&nbsp;&nbsp;&nbsp;$status " . htmlspecialchars($path) . " - $reason<br>";
}

echo "<hr>";

// Final Summary
echo "<h3>📋 Test Summary</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #007bff;'>";
echo "<strong>🎯 Image Storage Test Complete</strong><br><br>";
echo "This test verifies:<br>";
echo "• ✅ Database schema has required image columns<br>";
echo "• ✅ Existing registrations contain image data<br>";
echo "• ✅ File system has uploaded images<br>";
echo "• ✅ JSON parsing works correctly<br>";
echo "• ✅ Database insertion preserves image data<br>";
echo "• ✅ Image paths are properly formatted<br><br>";
echo "<strong>Next Steps:</strong><br>";
echo "1. Check the results above for any ❌ errors<br>";
echo "2. If errors found, fix the corresponding issues<br>";
echo "3. Re-run the test to verify fixes<br>";
echo "4. Test actual image upload in the registration form<br>";
echo "</div>";

?>
