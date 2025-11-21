<?php
/**
 * Database Connection Test
 * Tests the correct database connection for the project
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔌 Database Connection Test</h2>";
echo "<hr>";

// Test different database names
$databaseOptions = [
    'u520834156_DBtmcr25',
    'capstone1', 
    'tmcr_gis_db',
    'u520834156_DBtmcr25'
];

$host = 'localhost';
$username = 'root';
$password = '';

echo "<h3>🔍 Testing Database Connections</h3>";

foreach ($databaseOptions as $dbname) {
    echo "<h4>Testing database: <strong>$dbname</strong></h4>";
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "<p style='color: green;'>✅ Connection successful to database: $dbname</p>";
        
        // Test if pending_registrations table exists
        try {
            $stmt = $pdo->query("DESCRIBE pending_registrations");
            $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "<p style='color: green;'>✅ pending_registrations table exists with " . count($columns) . " columns</p>";
            
            // Check for image columns
            $hasPropertyImages = false;
            $hasIdImage = false;
            
            foreach ($columns as $column) {
                if ($column['Field'] === 'property_images') {
                    $hasPropertyImages = true;
                    echo "<p style='color: green;'>✅ property_images column exists (Type: {$column['Type']})</p>";
                }
                if ($column['Field'] === 'id_image') {
                    $hasIdImage = true;
                    echo "<p style='color: green;'>✅ id_image column exists (Type: {$column['Type']})</p>";
                }
            }
            
            if (!$hasPropertyImages) {
                echo "<p style='color: red;'>❌ property_images column missing</p>";
            }
            if (!$hasIdImage) {
                echo "<p style='color: red;'>❌ id_image column missing</p>";
            }
            
            // Check for existing data
            $countStmt = $pdo->query("SELECT COUNT(*) as count FROM pending_registrations");
            $count = $countStmt->fetch(PDO::FETCH_ASSOC)['count'];
            echo "<p style='color: blue;'>📊 Found $count registrations in pending_registrations table</p>";
            
            if ($count > 0) {
                // Check for image data in existing registrations
                $imageStmt = $pdo->query("
                    SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN property_images IS NOT NULL AND property_images != '' AND property_images != '[]' THEN 1 ELSE 0 END) as with_property_images,
                        SUM(CASE WHEN id_image IS NOT NULL AND id_image != '' THEN 1 ELSE 0 END) as with_id_images
                    FROM pending_registrations
                ");
                $imageData = $imageStmt->fetch(PDO::FETCH_ASSOC);
                
                echo "<p style='color: blue;'>📊 Image data analysis:</p>";
                echo "<p style='color: blue;'>&nbsp;&nbsp;&nbsp;• Total registrations: {$imageData['total']}</p>";
                echo "<p style='color: blue;'>&nbsp;&nbsp;&nbsp;• With property images: {$imageData['with_property_images']}</p>";
                echo "<p style='color: blue;'>&nbsp;&nbsp;&nbsp;• With ID images: {$imageData['with_id_images']}</p>";
            }
            
        } catch (PDOException $e) {
            echo "<p style='color: red;'>❌ pending_registrations table does not exist: " . $e->getMessage() . "</p>";
        }
        
        echo "<hr>";
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Connection failed to database: $dbname</p>";
        echo "<p style='color: red;'>&nbsp;&nbsp;&nbsp;Error: " . $e->getMessage() . "</p>";
        echo "<hr>";
    }
}

echo "<h3>📋 Summary</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #007bff;'>";
echo "<strong>🎯 Database Connection Test Complete</strong><br><br>";
echo "This test helps identify:<br>";
echo "• ✅ Which database name is correct for your setup<br>";
echo "• ✅ Whether the pending_registrations table exists<br>";
echo "• ✅ Whether image columns exist in the table<br>";
echo "• ✅ How much image data is already stored<br><br>";
echo "<strong>Next Steps:</strong><br>";
echo "1. Use the database name that shows ✅ for all tests<br>";
echo "2. Update the test files with the correct database name<br>";
echo "3. Re-run the image storage tests<br>";
echo "</div>";

?>