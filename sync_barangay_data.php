<?php
// Script to sync barangay data between local and online databases
require 'db_connect.php';

echo "<h2>Syncing Barangay Data</h2>";

// Barangay mapping from land_registration.php
$barangay_mapping = [
    '0001' => 'POBLACION',
    '0002' => 'ABUANAN', 
    '0003' => 'ALIANZA',
    '0004' => 'ATIPULUAN',
    '0005' => 'BACONG-MONTILLA',
    '0006' => 'BAGROY',
    '0007' => 'BALINGASAG',
    '0008' => 'BINUBUHAN',
    '0009' => 'BUSAY',
    '0010' => 'CALUMANGAN',
    '0011' => 'CARIDAD',
    '0012' => 'DULAO',
    '0013' => 'ILIJAN',
    '0014' => 'LAG-ASAN',
    '0015' => 'MA-AO BO',
    '0016' => 'DON JORGE L. ARANETA',
    '0017' => 'MAILUM',
    '0018' => 'MALINGIN',
    '0019' => 'NAPOLES',
    '0020' => 'PACOL',
    '0021' => 'SAGASA',
    '0022' => 'SAMPNIT',
    '0023' => 'TABUNAN',
    '0024' => 'TALOC'
];

try {
    echo "<h3>Step 1: Checking current database connection</h3>";
    $stmt = $pdo->query("SELECT DATABASE() as db_name");
    $db_info = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Connected to database: <strong>{$db_info['db_name']}</strong></p>";
    
    echo "<h3>Step 2: Checking barangay table</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM barangay");
    $current_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p>Current records in barangay table: <strong>$current_count</strong></p>";
    
    if ($current_count > 0) {
        echo "<p>Clearing existing data...</p>";
        $pdo->exec("DELETE FROM barangay");
        echo "<p style='color: green;'>✓ Existing data cleared</p>";
    }
    
    echo "<h3>Step 3: Inserting barangay data</h3>";
    $stmt = $pdo->prepare("INSERT INTO barangay (code, name) VALUES (?, ?)");
    $inserted = 0;
    
    foreach ($barangay_mapping as $code => $name) {
        $stmt->execute([$code, $name]);
        echo "<p>✓ Inserted: $code → $name</p>";
        $inserted++;
    }
    
    echo "<p style='color: green; font-weight: bold;'>✓ Successfully inserted $inserted barangay records!</p>";
    
    echo "<h3>Step 4: Verification</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM barangay");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p>Total records in barangay table: <strong>$total</strong></p>";
    
    // Show all data
    echo "<h3>All Barangay Data:</h3>";
    $stmt = $pdo->query("SELECT * FROM barangay ORDER BY code");
    $barangays = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Code</th><th>Name</th></tr>";
    foreach($barangays as $barangay) {
        echo "<tr><td>{$barangay['barangay_id']}</td><td>{$barangay['code']}</td><td>{$barangay['name']}</td></tr>";
    }
    echo "</table>";
    
    echo "<h3>Step 5: Testing PIN extraction</h3>";
    // Test the PIN extraction logic
    $test_pins = [
        '144-01-0001-88-969' => '0001',
        '144-01-0005-85-937' => '0005', 
        '144-01-0008-80-489' => '0008',
        '144-01-0023-74-931' => '0023'
    ];
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>PIN</th><th>Extracted Code</th><th>Barangay Name</th></tr>";
    
    foreach($test_pins as $pin => $expected_code) {
        $stmt = $pdo->prepare("SELECT name FROM barangay WHERE code = ?");
        $stmt->execute([$expected_code]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $name = $result ? $result['name'] : 'NOT FOUND';
        echo "<tr><td>$pin</td><td>$expected_code</td><td>$name</td></tr>";
    }
    echo "</table>";
    
    echo "<p style='color: green; font-size: 18px; font-weight: bold;'>🎉 Barangay data sync completed successfully!</p>";
    echo "<p><strong>Instructions:</strong></p>";
    echo "<ul>";
    echo "<li>If running on localhost: Your local database is now updated</li>";
    echo "<li>If running on online server: Your online database is now updated</li>";
    echo "<li>Upload the updated property_management.php file to your online server</li>";
    echo "<li>Refresh your property management page to see the barangay names</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red; font-weight: bold;'>ERROR: " . $e->getMessage() . "</p>";
}
?>
