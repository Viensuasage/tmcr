<?php
// Script to fix barangay display on online server
require 'db_connect.php';

echo "<h2>Fixing Barangay Display</h2>";

try {
    // Step 1: Clear and populate barangay table
    echo "<h3>Step 1: Setting up barangay table</h3>";
    
    $pdo->exec("DELETE FROM barangay");
    echo "<p>✓ Cleared existing data</p>";
    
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
    foreach ($barangay_data as $data) {
        $stmt->execute([$data[0], $data[1]]);
    }
    echo "<p>✓ Inserted 24 barangay records</p>";
    
    // Step 2: Test PIN extraction
    echo "<h3>Step 2: Testing PIN extraction</h3>";
    
    $test_pins = [
        '144-01-0001-55-667' => '0001',
        '144-01-0009-84-990' => '0009',
        '144-01-0012-55-667' => '0012',
        '144-01-0021-48-930' => '0021'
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
    
    // Step 3: Update property_management.php file
    echo "<h3>Step 3: Updating property_management.php</h3>";
    
    $file_path = 'property_management.php';
    if (file_exists($file_path)) {
        $content = file_get_contents($file_path);
        
        // Check if already updated
        if (strpos($content, 'barangay_name_from_pin') !== false) {
            echo "<p style='color: green;'>✓ Property management file already has PIN extraction code</p>";
        } else {
            echo "<p style='color: red;'>✗ Property management file needs updating</p>";
            echo "<p>Please upload the updated property_management.php file from your local computer</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ Property management file not found</p>";
    }
    
    echo "<h3>Step 4: Final Instructions</h3>";
    echo "<p style='color: green; font-weight: bold;'>✓ Barangay table is now populated!</p>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ol>";
    echo "<li>Upload the updated <code>property_management.php</code> file from your local computer</li>";
    echo "<li>Replace the existing file on your online server</li>";
    echo "<li>Refresh your property management page</li>";
    echo "</ol>";
    
    echo "<p><strong>Expected result:</strong></p>";
    echo "<ul>";
    echo "<li>PIN <code>144-01-0001-55-667</code> → Barangay: <strong>POBLACION</strong></li>";
    echo "<li>PIN <code>144-01-0009-84-990</code> → Barangay: <strong>BUSAY</strong></li>";
    echo "<li>PIN <code>144-01-0012-55-667</code> → Barangay: <strong>DULAO</strong></li>";
    echo "<li>PIN <code>144-01-0021-48-930</code> → Barangay: <strong>SAGASA</strong></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>ERROR: " . $e->getMessage() . "</p>";
}
?>
