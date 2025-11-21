<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Image Upload Test Form</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="file"], input[type="text"], input[type="email"] { 
            width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; 
        }
        button { 
            background: #007bff; color: white; padding: 10px 20px; border: none; 
            border-radius: 4px; cursor: pointer; margin-right: 10px; 
        }
        button:hover { background: #0056b3; }
        .test-results { 
            margin-top: 20px; padding: 15px; background: #f8f9fa; 
            border-radius: 5px; border-left: 4px solid #007bff; 
        }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
    </style>
</head>
<body>
    <h2>🧪 Image Upload Test Form</h2>
    <p>This form tests the actual image upload process to ensure images are stored correctly in the database.</p>
    
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="fname">First Name:</label>
            <input type="text" id="fname" name="fname" value="Test" required>
        </div>
        
        <div class="form-group">
            <label for="mname">Middle Name:</label>
            <input type="text" id="mname" name="mname" value="Image" required>
        </div>
        
        <div class="form-group">
            <label for="lname">Last Name:</label>
            <input type="text" id="lname" name="lname" value="Upload" required>
        </div>
        
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="testupload@example.com" required>
        </div>
        
        <div class="form-group">
            <label for="address">Address:</label>
            <input type="text" id="address" name="address" value="Test Address" required>
        </div>
        
        <div class="form-group">
            <label for="property_images">Property Images (Multiple files):</label>
            <input type="file" id="property_images" name="property_images[]" multiple accept="image/*" required>
            <small>Select multiple property images (JPG, PNG, GIF)</small>
        </div>
        
        <div class="form-group">
            <label for="id_image">ID Image:</label>
            <input type="file" id="id_image" name="id_image" accept="image/*" required>
            <small>Select your ID document image (JPG, PNG, GIF)</small>
        </div>
        
        <button type="submit" name="test_upload">🧪 Test Image Upload</button>
        <button type="button" onclick="location.reload()">🔄 Reset Form</button>
    </form>
    
    <?php
    if (isset($_POST['test_upload'])) {
        echo "<div class='test-results'>";
        echo "<h3>📊 Test Results</h3>";
        
        // Enable error reporting
        error_reporting(E_ALL);
        ini_set('display_errors', 1);
        
        try {
            $pdo = new PDO("mysql:host=localhost;dbname=u520834156_DBtmcr25", "root", "");
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            echo "<p class='success'>✅ Database connection successful</p>";
            
            // Test property images upload
            $uploaded_images = [];
            if (isset($_FILES['property_images']) && !empty($_FILES['property_images']['name'][0])) {
                $upload_dir = 'uploads/property_images/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                    echo "<p class='success'>✅ Created upload directory: $upload_dir</p>";
                }
                
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                for ($i = 0; $i < count($_FILES['property_images']['name']); $i++) {
                    if ($_FILES['property_images']['error'][$i] === UPLOAD_ERR_OK) {
                        $file_type = $_FILES['property_images']['type'][$i];
                        $file_size = $_FILES['property_images']['size'][$i];
                        
                        if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
                            $file_extension = pathinfo($_FILES['property_images']['name'][$i], PATHINFO_EXTENSION);
                            $new_filename = uniqid() . '_' . time() . '_' . $i . '.' . $file_extension;
                            $upload_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($_FILES['property_images']['tmp_name'][$i], $upload_path)) {
                                $uploaded_images[] = $upload_path;
                                echo "<p class='success'>✅ Property image uploaded: " . basename($upload_path) . "</p>";
                            } else {
                                echo "<p class='error'>❌ Failed to upload property image: " . $_FILES['property_images']['name'][$i] . "</p>";
                            }
                        } else {
                            echo "<p class='error'>❌ Invalid property image file: " . $_FILES['property_images']['name'][$i] . " (Max 5MB, JPG/PNG/GIF only)</p>";
                        }
                    }
                }
            }
            
            $uploaded_images_json = json_encode($uploaded_images);
            echo "<p class='success'>📊 Property images JSON: " . htmlspecialchars($uploaded_images_json) . "</p>";
            echo "<p class='success'>📏 JSON length: " . strlen($uploaded_images_json) . " characters</p>";
            
            // Test ID image upload
            $uploaded_id_image = null;
            if (isset($_FILES['id_image']) && $_FILES['id_image']['error'] === UPLOAD_ERR_OK) {
                $id_upload_dir = 'uploads/id_images/';
                if (!file_exists($id_upload_dir)) {
                    mkdir($id_upload_dir, 0777, true);
                    echo "<p class='success'>✅ Created ID upload directory: $id_upload_dir</p>";
                }
                
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                $file_type = $_FILES['id_image']['type'];
                $file_size = $_FILES['id_image']['size'];
                
                if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
                    $file_extension = pathinfo($_FILES['id_image']['name'], PATHINFO_EXTENSION);
                    $new_filename = 'id_' . uniqid() . '_' . time() . '.' . $file_extension;
                    $upload_path = $id_upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['id_image']['tmp_name'], $upload_path)) {
                        $uploaded_id_image = $upload_path;
                        echo "<p class='success'>✅ ID image uploaded: " . basename($upload_path) . "</p>";
                    } else {
                        echo "<p class='error'>❌ Failed to upload ID image</p>";
                    }
                } else {
                    echo "<p class='error'>❌ Invalid ID image file (Max 5MB, JPG/PNG/GIF only)</p>";
                }
            }
            
            echo "<p class='success'>📊 ID image path: " . htmlspecialchars($uploaded_id_image ?: 'NULL') . "</p>";
            echo "<p class='success'>📏 Path length: " . strlen($uploaded_id_image ?: '') . " characters</p>";
            
            // Test database insertion
            if (!empty($uploaded_images) || $uploaded_id_image) {
                $testData = [
                    'fname' => $_POST['fname'],
                    'mname' => $_POST['mname'],
                    'lname' => $_POST['lname'],
                    'email' => $_POST['email'],
                    'address' => $_POST['address'],
                    'pin' => 'TEST-FORM-' . time(),
                    'lot_no' => '1',
                    'block_no' => '1',
                    'title_no' => 'T-FORM-12345',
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
                    'street_address' => 'Test Form Street',
                    'region_text' => 'Region VI',
                    'province_text' => 'Negros Occidental',
                    'city_text' => 'Bago City',
                    'barangay_text' => 'POBLACION',
                    'property_barangay' => '0001',
                    'property_barangay_text' => 'POBLACION',
                    'property_images' => $uploaded_images_json,
                    'id_image' => $uploaded_id_image,
                    'reference_point' => 'Test form reference',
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
                    echo "<p class='success'>✅ Test registration inserted successfully (ID: $testId)</p>";
                    
                    // Verify the insertion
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
                        echo "<h4>🔍 Verification Results:</h4>";
                        echo "<p class='success'>📊 Registration ID: {$verifyData['id']}</p>";
                        echo "<p class='success'>📊 Name: {$verifyData['fname']} {$verifyData['lname']}</p>";
                        echo "<p class='success'>📊 Property Images: " . htmlspecialchars($verifyData['property_images']) . "</p>";
                        echo "<p class='success'>📊 Property Images Length: {$verifyData['property_images_length']} characters</p>";
                        echo "<p class='success'>📊 ID Image: " . htmlspecialchars($verifyData['id_image']) . "</p>";
                        echo "<p class='success'>📊 ID Image Length: {$verifyData['id_image_length']} characters</p>";
                        
                        // Test JSON parsing
                        try {
                            $parsedImages = json_decode($verifyData['property_images'], true);
                            if (is_array($parsedImages)) {
                                echo "<p class='success'>✅ Property images JSON parses correctly</p>";
                                echo "<p class='success'>📊 Parsed array contains " . count($parsedImages) . " images</p>";
                                foreach ($parsedImages as $i => $image) {
                                    echo "<p class='success'>📄 Image " . ($i + 1) . ": " . htmlspecialchars($image) . "</p>";
                                }
                            } else {
                                echo "<p class='error'>❌ Property images JSON parsing failed</p>";
                            }
                        } catch (Exception $e) {
                            echo "<p class='error'>❌ JSON parsing error: " . $e->getMessage() . "</p>";
                        }
                        
                        // Test if data matches what we inserted
                        if ($verifyData['property_images'] === $uploaded_images_json) {
                            echo "<p class='success'>✅ Property images match inserted data</p>";
                        } else {
                            echo "<p class='error'>❌ Property images do not match inserted data</p>";
                        }
                        
                        if ($verifyData['id_image'] === $uploaded_id_image) {
                            echo "<p class='success'>✅ ID image matches inserted data</p>";
                        } else {
                            echo "<p class='error'>❌ ID image does not match inserted data</p>";
                        }
                        
                        echo "<h4>🎉 Test Summary:</h4>";
                        if ($verifyData['property_images_length'] > 2 && $verifyData['id_image_length'] > 0) {
                            echo "<p class='success'><strong>✅ SUCCESS: Both property images and ID image are properly stored in the database!</strong></p>";
                            echo "<p class='success'>The image storage system is working correctly.</p>";
                        } elseif ($verifyData['property_images_length'] > 2 || $verifyData['id_image_length'] > 0) {
                            echo "<p class='warning'><strong>⚠️ PARTIAL SUCCESS: Only some images are stored properly.</strong></p>";
                        } else {
                            echo "<p class='error'><strong>❌ FAILURE: No images are stored in the database.</strong></p>";
                        }
                        
                        // Clean up test data
                        echo "<h4>🧹 Cleanup:</h4>";
                        $deleteStmt = $pdo->prepare("DELETE FROM pending_registrations WHERE id = ?");
                        $deleteStmt->execute([$testId]);
                        echo "<p class='success'>✅ Test registration deleted from database</p>";
                        
                        // Clean up uploaded files
                        foreach ($uploaded_images as $imagePath) {
                            if (file_exists($imagePath)) {
                                unlink($imagePath);
                                echo "<p class='success'>✅ Deleted test file: " . basename($imagePath) . "</p>";
                            }
                        }
                        if ($uploaded_id_image && file_exists($uploaded_id_image)) {
                            unlink($uploaded_id_image);
                            echo "<p class='success'>✅ Deleted test ID file: " . basename($uploaded_id_image) . "</p>";
                        }
                    }
                } else {
                    echo "<p class='error'>❌ Test registration insertion failed</p>";
                }
            } else {
                echo "<p class='error'>❌ No images were uploaded successfully</p>";
            }
            
        } catch (PDOException $e) {
            echo "<p class='error'>❌ Database test failed: " . $e->getMessage() . "</p>";
        }
        
        echo "</div>";
    }
    ?>
    
    <hr>
    <h3>📋 How to Use This Test</h3>
    <ol>
        <li><strong>Select Property Images:</strong> Choose multiple image files (JPG, PNG, GIF) for property documentation</li>
        <li><strong>Select ID Image:</strong> Choose one image file for ID verification</li>
        <li><strong>Click "Test Image Upload":</strong> This will process the images and store them in the database</li>
        <li><strong>Check Results:</strong> The test will show whether images are stored correctly</li>
        <li><strong>Cleanup:</strong> Test data is automatically cleaned up after the test</li>
    </ol>
    
    <h3>🔍 What This Test Verifies</h3>
    <ul>
        <li>✅ File upload process works correctly</li>
        <li>✅ Images are saved to the correct directories</li>
        <li>✅ JSON encoding of image arrays works</li>
        <li>✅ Database insertion preserves image data</li>
        <li>✅ Database retrieval returns correct image data</li>
        <li>✅ Image detection logic works properly</li>
    </ul>
    
    <p><strong>Note:</strong> This test creates temporary files and database entries that are automatically cleaned up after the test completes.</p>
</body>
</html>
