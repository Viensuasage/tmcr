<?php
// Script to populate barangay table on online server
require 'db_connect.php';

echo "<h2>Populating Barangay Table for Online Server</h2>";

try {
    // Clear existing data
    $pdo->exec("DELETE FROM barangay");
    echo "<p>✓ Cleared existing data</p>";
    
    // Insert all barangay data
    $barangay_data = [
        ['0001', 'POBLACION'],
        ['0002', 'ABUANAN'],
        ['0003', 'ALIANZA'],
        ['0004', 'ATIPULUAN'],
        ['0005', 'BACONG-MONTILLA'],
        ['0006', 'BAGROY'],
        ['0007', 'BALINGASAG'],
        ['0008', 'BINUBUHAN'],
        ['0009', 'BUSAY'],
        ['0010', 'CALUMANGAN'],
        ['0011', 'CARIDAD'],
        ['0012', 'DULAO'],
        ['0013', 'ILIJAN'],
        ['0014', 'LAG-ASAN'],
        ['0015', 'MA-AO BO'],
        ['0016', 'DON JORGE L. ARANETA'],
        ['0017', 'MAILUM'],
        ['0018', 'MALINGIN'],
        ['0019', 'NAPOLES'],
        ['0020', 'PACOL'],
        ['0021', 'SAGASA'],
        ['0022', 'SAMPNIT'],
        ['0023', 'TABUNAN'],
        ['0024', 'TALOC']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO barangay (code, name) VALUES (?, ?)");
    $inserted = 0;
    
    foreach ($barangay_data as $data) {
        $stmt->execute([$data[0], $data[1]]);
        echo "<p>✓ Inserted: {$data[0]} → {$data[1]}</p>";
        $inserted++;
    }
    
    echo "<p style='color: green; font-weight: bold;'>✓ Successfully inserted $inserted barangay records!</p>";
    
    // Verify the data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM barangay");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p>Total records in barangay table: <strong>$total</strong></p>";
    
    // Show sample data
    echo "<h3>Sample Data:</h3>";
    $stmt = $pdo->query("SELECT * FROM barangay ORDER BY code LIMIT 10");
    $barangays = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Code</th><th>Name</th></tr>";
    foreach($barangays as $barangay) {
        echo "<tr><td>{$barangay['code']}</td><td>{$barangay['name']}</td></tr>";
    }
    echo "</table>";
    
    echo "<p style='color: green; font-size: 18px; font-weight: bold;'>🎉 Barangay table populated successfully!</p>";
    echo "<p>Now refresh your property management page to see the barangay names!</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>ERROR: " . $e->getMessage() . "</p>";
}
?>
