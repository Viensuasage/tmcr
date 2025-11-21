<?php
require 'db_connect.php';

echo "<h2>🔧 Fixing Missing Barangays</h2>";
echo "<hr>";

try {
    // Find cities without barangays
    echo "<h3>🔍 Finding cities without barangays...</h3>";
    
    $stmt = $pdo->query("
        SELECT c.city_code, c.city_name, c.province_code, c.region_code 
        FROM ph_cities c 
        LEFT JOIN ph_barangays b ON c.city_code = b.city_code 
        WHERE b.city_code IS NULL 
        LIMIT 20
    ");
    $citiesWithoutBarangays = $stmt->fetchAll();
    
    echo "<p><strong>Found " . count($citiesWithoutBarangays) . " cities without barangays (showing first 20):</strong></p>";
    
    if (count($citiesWithoutBarangays) > 0) {
        echo "<ul>";
        foreach ($citiesWithoutBarangays as $city) {
            echo "<li>" . $city['city_name'] . " (Code: " . $city['city_code'] . ")</li>";
        }
        echo "</ul>";
        
        echo "<hr>";
        echo "<h3>➕ Adding sample barangays...</h3>";
        
        $addedCount = 0;
        foreach ($citiesWithoutBarangays as $city) {
            // Add 3-5 sample barangays for each city
            $sampleBarangays = [
                ['name' => 'Poblacion', 'code' => $city['city_code'] . '001'],
                ['name' => 'Barangay 1', 'code' => $city['city_code'] . '002'],
                ['name' => 'Barangay 2', 'code' => $city['city_code'] . '003'],
                ['name' => 'Barangay 3', 'code' => $city['city_code'] . '004'],
                ['name' => 'Barangay 4', 'code' => $city['city_code'] . '005']
            ];
            
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO ph_barangays 
                (barangay_code, barangay_name, psgc_code, city_code, province_code, region_code) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            foreach ($sampleBarangays as $barangay) {
                $psgcCode = $barangay['code'] . '000';
                $stmt->execute([
                    $barangay['code'],
                    $barangay['name'],
                    $psgcCode,
                    $city['city_code'],
                    $city['province_code'],
                    $city['region_code']
                ]);
                $addedCount++;
            }
            
            echo "<p>✅ Added sample barangays for " . $city['city_name'] . "</p>";
        }
        
        echo "<hr>";
        echo "<h3>📊 Results</h3>";
        echo "<p><strong>Added $addedCount sample barangays</strong></p>";
        
        // Verify the fix
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM ph_barangays WHERE city_code = ?");
        $stmt->execute(['012913']); // Check Nagbukel specifically
        $nagbukelBarangays = $stmt->fetch()['count'];
        
        echo "<p><strong>Nagbukel barangays now:</strong> $nagbukelBarangays</p>";
        
        if ($nagbukelBarangays > 0) {
            echo "<p class='text-success'>✅ <strong>Nagbukel now has barangays!</strong></p>";
            echo "<p><a href='test_ph_address_selector.php' class='btn btn-success'>Test Address Selector</a></p>";
        } else {
            echo "<p class='text-warning'>⚠️ <strong>Nagbukel still has no barangays</strong></p>";
        }
        
    } else {
        echo "<p class='text-success'>✅ <strong>All cities have barangays!</strong></p>";
    }
    
    echo "<hr>";
    echo "<h3>📈 Updated Statistics</h3>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM ph_barangays");
    $totalBarangays = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT city_code) as count FROM ph_barangays");
    $citiesWithBarangays = $stmt->fetch()['count'];
    
    echo "<p><strong>Total barangays:</strong> $totalBarangays</p>";
    echo "<p><strong>Cities with barangays:</strong> $citiesWithBarangays</p>";
    
} catch (Exception $e) {
    echo "<p class='text-danger'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
