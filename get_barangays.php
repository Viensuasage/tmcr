<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    // Database connection
    require_once 'db_connect.php';
    
    // Check if PDO connection is available
    if (!isset($pdo) || $pdo === null) {
        throw new Exception('Database connection failed');
    }
    
    // Query to get barangay data using PDO
    $sql = "SELECT 
                barangay_code,
                barangay_name,
                latitude,
                longitude,
                area_sqm
            FROM barangays 
            WHERE city = 'Bago City' 
            AND province = 'Negros Occidental'
            ORDER BY barangay_name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($result && count($result) > 0) {
        $barangays = [];
        foreach ($result as $row) {
            $barangays[] = [
                'code' => $row['barangay_code'],
                'name' => $row['barangay_name'],
                'latitude' => floatval($row['latitude']),
                'longitude' => floatval($row['longitude']),
                'area' => floatval($row['area_sqm'])
            ];
        }
        
        echo json_encode([
            'status' => 'ok',
            'data' => $barangays,
            'count' => count($barangays)
        ]);
    } else {
        // Fallback data if database is empty
        $fallbackBarangays = [
            ['code' => '0001', 'name' => 'POBLACION', 'latitude' => 10.5388, 'longitude' => 122.8319, 'area' => 5000000],
            ['code' => '0002', 'name' => 'ABUANAN', 'latitude' => 10.5500, 'longitude' => 122.8400, 'area' => 3000000],
            ['code' => '0003', 'name' => 'ALIANZA', 'latitude' => 10.5600, 'longitude' => 122.8500, 'area' => 4000000],
            ['code' => '0004', 'name' => 'ATIPULUAN', 'latitude' => 10.5700, 'longitude' => 122.8600, 'area' => 3500000],
            ['code' => '0005', 'name' => 'BACONG-MONTILLA', 'latitude' => 10.5800, 'longitude' => 122.8700, 'area' => 4500000],
            ['code' => '0006', 'name' => 'BAGROY', 'latitude' => 10.5900, 'longitude' => 122.8800, 'area' => 3200000],
            ['code' => '0007', 'name' => 'BALINGASAG', 'latitude' => 10.6000, 'longitude' => 122.8900, 'area' => 3800000],
            ['code' => '0008', 'name' => 'BINUBUHAN', 'latitude' => 10.6100, 'longitude' => 122.9000, 'area' => 4200000],
            ['code' => '0009', 'name' => 'BUSAY', 'latitude' => 10.6200, 'longitude' => 122.9100, 'area' => 3600000],
            ['code' => '0010', 'name' => 'CALUMANGAN', 'latitude' => 10.6300, 'longitude' => 122.9200, 'area' => 3400000],
            ['code' => '0011', 'name' => 'CARAPDAPAN', 'latitude' => 10.6400, 'longitude' => 122.9300, 'area' => 3900000],
            ['code' => '0012', 'name' => 'DON JOSE RIZAL', 'latitude' => 10.6500, 'longitude' => 122.9400, 'area' => 4100000],
            ['code' => '0013', 'name' => 'DON SALVADOR BENEDICTO', 'latitude' => 10.6600, 'longitude' => 122.9500, 'area' => 3700000],
            ['code' => '0014', 'name' => 'GENERAL EMILIO AGUINALDO', 'latitude' => 10.6700, 'longitude' => 122.9600, 'area' => 4300000],
            ['code' => '0015', 'name' => 'ILIHAN', 'latitude' => 10.6800, 'longitude' => 122.9700, 'area' => 3300000],
            ['code' => '0016', 'name' => 'LAG-ASAN', 'latitude' => 10.6900, 'longitude' => 122.9800, 'area' => 4000000],
            ['code' => '0017', 'name' => 'MA-AO', 'latitude' => 10.7000, 'longitude' => 122.9900, 'area' => 3500000],
            ['code' => '0018', 'name' => 'MALIHO', 'latitude' => 10.7100, 'longitude' => 123.0000, 'area' => 3800000],
            ['code' => '0019', 'name' => 'NAPANAS', 'latitude' => 10.7200, 'longitude' => 123.0100, 'area' => 3600000],
            ['code' => '0020', 'name' => 'PAGLAUM', 'latitude' => 10.7300, 'longitude' => 123.0200, 'area' => 4200000],
            ['code' => '0021', 'name' => 'PULUPANDAN', 'latitude' => 10.7400, 'longitude' => 123.0300, 'area' => 3400000],
            ['code' => '0022', 'name' => 'SAMPINIT', 'latitude' => 10.7500, 'longitude' => 123.0400, 'area' => 3900000],
            ['code' => '0023', 'name' => 'TALOC', 'latitude' => 10.7600, 'longitude' => 123.0500, 'area' => 3700000],
            ['code' => '0024', 'name' => 'UBAGAN', 'latitude' => 10.7700, 'longitude' => 123.0600, 'area' => 4100000]
        ];
        
        echo json_encode([
            'status' => 'ok',
            'data' => $fallbackBarangays,
            'count' => count($fallbackBarangays),
            'note' => 'Using fallback data - database may be empty'
        ]);
    }
    
} catch (Exception $e) {
    error_log("get_barangays.php error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
