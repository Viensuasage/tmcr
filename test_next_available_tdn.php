<?php
require 'db_connect.php';
require 'tdn_generator.php';

echo "<h2>Test Next Available TDN Generation</h2>";

try {
    // Show current TDN usage from both tables
    echo "<h3>Current TDN Usage:</h3>";
    
    // Get TDNs from pending_registrations table
    $pending_stmt = $pdo->query("
        SELECT CONVERT(tdn USING utf8mb4) COLLATE utf8mb4_general_ci as tdn, 'pending' as source
        FROM pending_registrations 
        WHERE tdn LIKE '2019-%-%' AND tdn IS NOT NULL AND tdn != ''
        ORDER BY tdn
    ");
    $pending_tdns = $pending_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get TDNs from property table
    $property_stmt = $pdo->query("
        SELECT CONVERT(TDN USING utf8mb4) COLLATE utf8mb4_general_ci as tdn, 'property' as source
        FROM property 
        WHERE TDN LIKE '2019-%-%' AND TDN IS NOT NULL AND TDN != ''
        ORDER BY TDN
    ");
    $property_tdns = $property_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Combine and display all TDNs
    $all_tdns = array_merge($pending_tdns, $property_tdns);
    
    if (count($all_tdns) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>TDN</th><th>Sequence</th><th>Source</th></tr>";
        
        $sequences = [];
        foreach ($all_tdns as $tdn_data) {
            $tdn = $tdn_data['tdn'];
            $source = $tdn_data['source'];
            
            if (preg_match('/2019-(\d{4})-(\d{3})/', $tdn, $matches)) {
                $barangay = $matches[1];
                $sequence = $matches[2];
                $sequences[] = intval($sequence);
                
                echo "<tr>";
                echo "<td>$tdn</td>";
                echo "<td>$sequence</td>";
                echo "<td><span style='color: " . ($source === 'pending' ? 'orange' : 'green') . ";'>" . ucfirst($source) . "</span></td>";
                echo "</tr>";
            }
        }
        echo "</table>";
        
        // Show sequence analysis
        echo "<h4>Sequence Analysis:</h4>";
        if (!empty($sequences)) {
            sort($sequences);
            $min_seq = min($sequences);
            $max_seq = max($sequences);
            
            echo "<p><strong>Sequence Range:</strong> $min_seq to $max_seq</p>";
            echo "<p><strong>Total Sequences Used:</strong> " . count($sequences) . "</p>";
            
            // Find gaps
            $gaps = [];
            for ($i = 1; $i <= $max_seq; $i++) {
                if (!in_array($i, $sequences)) {
                    $gaps[] = $i;
                }
            }
            
            if (!empty($gaps)) {
                echo "<p><strong>Available Gaps:</strong> " . implode(', ', $gaps) . "</p>";
                echo "<p><strong>Next Available:</strong> " . min($gaps) . "</p>";
            } else {
                echo "<p><strong>No Gaps Found:</strong> Next available is " . ($max_seq + 1) . "</p>";
            }
        }
    } else {
        echo "<p>No TDNs found. Next TDN will start from 001.</p>";
    }
    
    // Test TDN generation for different barangays
    echo "<h3>Test Next Available TDN Generation:</h3>";
    echo "<p>Testing TDN generation for different barangays - they should all get the same global sequence number:</p>";
    
    $test_barangays = ['0001', '0002', '0021', '0003', '0010'];
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Barangay Code</th><th>Generated TDN</th><th>Sequence</th><th>Status</th></tr>";
    
    foreach ($test_barangays as $barangay) {
        $tdn = getNextTDN($pdo, $barangay);
        if (preg_match('/2019-(\d{4})-(\d{3})/', $tdn, $matches)) {
            $sequence = $matches[2];
            
            // Check if this TDN already exists
            $exists_check = $pdo->prepare("
                SELECT COUNT(*) FROM (
                    SELECT tdn FROM pending_registrations WHERE tdn = ?
                    UNION
                    SELECT TDN FROM property WHERE TDN = ?
                ) as combined
            ");
            $exists_check->execute([$tdn, $tdn]);
            $exists = $exists_check->fetchColumn() > 0;
            
            $status = $exists ? '<span style="color: red;">EXISTS</span>' : '<span style="color: green;">AVAILABLE</span>';
            
            echo "<tr>";
            echo "<td>$barangay</td>";
            echo "<td>$tdn</td>";
            echo "<td>$sequence</td>";
            echo "<td>$status</td>";
            echo "</tr>";
        }
    }
    echo "</table>";
    
    // Show the logic explanation
    echo "<h3>How Next Available TDN Works:</h3>";
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<ol>";
    echo "<li><strong>Check Both Tables:</strong> Searches both 'pending_registrations' and 'property' tables for existing TDNs</li>";
    echo "<li><strong>Extract Sequences:</strong> Gets all sequence numbers (001, 002, 003, etc.) from existing TDNs</li>";
    echo "<li><strong>Find Gaps:</strong> Looks for the first missing sequence number starting from 001</li>";
    echo "<li><strong>Generate TDN:</strong> Creates TDN using the next available sequence number</li>";
    echo "</ol>";
    echo "<p><strong>Example:</strong> If sequences 001, 002, 004, 005 exist, the next available TDN will use sequence 003.</p>";
    echo "<p><strong>Global Sequence:</strong> The sequence number is global across all barangays (001, 002, 003, 004...).</p>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
