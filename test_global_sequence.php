<?php
require 'db_connect.php';
require 'tdn_generator.php';

echo "<h2>Global TDN Sequence Test</h2>";

try {
    // Show current TDN usage
    echo "<h3>Current TDN Usage:</h3>";
    $current_stmt = $pdo->query("
        SELECT CONVERT(tdn USING utf8mb4) COLLATE utf8mb4_general_ci as tdn FROM pending_registrations 
        WHERE tdn LIKE '2019-%-%' AND tdn IS NOT NULL AND tdn != ''
        UNION
        SELECT CONVERT(TDN USING utf8mb4) COLLATE utf8mb4_general_ci as tdn FROM property 
        WHERE TDN LIKE '2019-%-%' AND TDN IS NOT NULL AND TDN != ''
        ORDER BY tdn
        LIMIT 20
    ");
    $current_tdns = $current_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($current_tdns) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Current TDNs</th><th>Sequence Number</th></tr>";
        
        foreach ($current_tdns as $tdn) {
            if (preg_match('/2019-(\d{4})-(\d{3})/', $tdn, $matches)) {
                $barangay = $matches[1];
                $sequence = $matches[2];
                echo "<tr><td>$tdn</td><td>$sequence</td></tr>";
            }
        }
        echo "</table>";
        
        // Show the highest sequence number
        $sequences = [];
        foreach ($current_tdns as $tdn) {
            if (preg_match('/2019-\d{4}-(\d{3})/', $tdn, $matches)) {
                $sequences[] = intval($matches[1]);
            }
        }
        
        if (!empty($sequences)) {
            $max_sequence = max($sequences);
            echo "<p><strong>Highest sequence number:</strong> $max_sequence</p>";
            echo "<p><strong>Next TDN will be:</strong> " . ($max_sequence + 1) . "</p>";
        }
    } else {
        echo "<p>No TDNs found. Next TDN will start from 001.</p>";
    }
    
    // Test generating TDNs for different barangays
    echo "<h3>Test Global Sequence Generation:</h3>";
    echo "<p>Generating TDNs for different barangays - they should all get the same global sequence number:</p>";
    
    $test_barangays = ['0001', '0002', '0021', '0003', '0010'];
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Barangay Code</th><th>Generated TDN</th><th>Sequence</th></tr>";
    
    foreach ($test_barangays as $barangay) {
        $tdn = getNextTDN($pdo, $barangay);
        if (preg_match('/2019-(\d{4})-(\d{3})/', $tdn, $matches)) {
            $sequence = $matches[2];
            echo "<tr><td>$barangay</td><td>$tdn</td><td>$sequence</td></tr>";
        }
    }
    echo "</table>";
    
    // Show the sequence pattern
    echo "<h3>How Global Sequence Works:</h3>";
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
    echo "<p><strong>Example sequence:</strong></p>";
    echo "<ul>";
    echo "<li>First TDN: 2019-0001-001 (barangay 0001, global sequence 001)</li>";
    echo "<li>Second TDN: 2019-0002-002 (barangay 0002, global sequence 002)</li>";
    echo "<li>Third TDN: 2019-0001-003 (barangay 0001, global sequence 003)</li>";
    echo "<li>Fourth TDN: 2019-0021-004 (barangay 0021, global sequence 004)</li>";
    echo "<li>And so on...</li>";
    echo "</ul>";
    echo "<p><strong>Key point:</strong> The sequence number (001, 002, 003, 004...) is global across ALL barangays.</p>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
