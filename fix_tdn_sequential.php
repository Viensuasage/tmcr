<?php
require 'db_connect.php';

echo "<h2>Fix TDN Sequential Generation</h2>";

try {
    // 1. Check current TDN usage by barangay
    echo "<h3>1. Current TDN Usage by Barangay:</h3>";
    
    $barangay_codes = [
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
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Barangay Code</th><th>Barangay Name</th><th>Next Available TDN</th><th>Used TDNs</th></tr>";
    
    foreach ($barangay_codes as $code => $name) {
        // Get all TDNs for this barangay
        $tdn_stmt = $pdo->prepare("
            SELECT CONVERT(tdn USING utf8mb4) COLLATE utf8mb4_general_ci as tdn FROM pending_registrations 
            WHERE tdn LIKE ? AND tdn IS NOT NULL AND tdn != ''
            UNION
            SELECT CONVERT(TDN USING utf8mb4) COLLATE utf8mb4_general_ci as tdn FROM property 
            WHERE TDN LIKE ? AND TDN IS NOT NULL AND TDN != ''
        ");
        $pattern = "2019-$code-%";
        $tdn_stmt->execute([$pattern, $pattern]);
        $tdns = $tdn_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Extract sequence numbers
        $sequences = [];
        foreach ($tdns as $tdn) {
            if (preg_match('/2019-' . $code . '-(\d{3})/', $tdn, $matches)) {
                $sequences[] = intval($matches[1]);
            }
        }
        
        // Find next available sequence
        $next_sequence = 1;
        if (!empty($sequences)) {
            sort($sequences);
            $max_sequence = max($sequences);
            $next_sequence = $max_sequence + 1;
        }
        
        $next_tdn = sprintf("2019-%s-%03d", $code, $next_sequence);
        $used_count = count($sequences);
        
        echo "<tr>";
        echo "<td>$code</td>";
        echo "<td>$name</td>";
        echo "<td><strong>$next_tdn</strong></td>";
        echo "<td>$used_count</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 2. Create function to get next TDN for a barangay
    echo "<h3>2. TDN Generation Function:</h3>";
    
    function getNextTDN($pdo, $barangay_code) {
        // Get ALL TDNs from both tables (global sequence)
        $tdn_stmt = $pdo->prepare("
            SELECT CONVERT(tdn USING utf8mb4) COLLATE utf8mb4_general_ci as tdn FROM pending_registrations 
            WHERE tdn LIKE '2019-%-%' AND tdn IS NOT NULL AND tdn != ''
            UNION
            SELECT CONVERT(TDN USING utf8mb4) COLLATE utf8mb4_general_ci as tdn FROM property 
            WHERE TDN LIKE '2019-%-%' AND TDN IS NOT NULL AND TDN != ''
        ");
        $tdn_stmt->execute();
        $tdns = $tdn_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Extract sequence numbers from ALL TDNs (global)
        $sequences = [];
        foreach ($tdns as $tdn) {
            if (preg_match('/2019-\d{4}-(\d{3})/', $tdn, $matches)) {
                $sequences[] = intval($matches[1]);
            }
        }
        
        // Find next available GLOBAL sequence
        $next_sequence = 1;
        if (!empty($sequences)) {
            sort($sequences);
            $max_sequence = max($sequences);
            $next_sequence = $max_sequence + 1;
        }
        
        return sprintf("2019-%s-%03d", $barangay_code, $next_sequence);
    }
    
    // Test the function
    echo "<h4>Test TDN Generation:</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Barangay Code</th><th>Generated TDN</th></tr>";
    
    foreach (['0001', '0002', '0021'] as $test_code) {
        $generated_tdn = getNextTDN($pdo, $test_code);
        echo "<tr><td>$test_code</td><td>$generated_tdn</td></tr>";
    }
    echo "</table>";
    
    // 3. Show current TDN generation issues
    echo "<h3>3. Current TDN Issues:</h3>";
    
    // Check for duplicate TDNs
    $duplicate_stmt = $pdo->query("
        SELECT tdn, COUNT(*) as count
        FROM (
            SELECT tdn FROM pending_registrations WHERE tdn IS NOT NULL AND tdn != ''
            UNION ALL
            SELECT TDN FROM property WHERE TDN IS NOT NULL AND TDN != ''
        ) as all_tdns
        GROUP BY tdn
        HAVING COUNT(*) > 1
    ");
    $duplicates = $duplicate_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($duplicates) > 0) {
        echo "<p style='color: red;'>⚠️ Found duplicate TDNs:</p>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>TDN</th><th>Count</th></tr>";
        foreach ($duplicates as $dup) {
            echo "<tr><td>" . $dup['tdn'] . "</td><td>" . $dup['count'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: green;'>✅ No duplicate TDNs found.</p>";
    }
    
    // 4. Show sample TDNs
    echo "<h3>4. Sample TDNs in Database:</h3>";
    $sample_stmt = $pdo->query("
        SELECT tdn, 'pending_registrations' as source FROM pending_registrations 
        WHERE tdn IS NOT NULL AND tdn != '' 
        UNION ALL
        SELECT TDN as tdn, 'property' as source FROM property 
        WHERE TDN IS NOT NULL AND TDN != ''
        ORDER BY tdn
        LIMIT 20
    ");
    $samples = $sample_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($samples) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>TDN</th><th>Source</th></tr>";
        foreach ($samples as $sample) {
            echo "<tr><td>" . $sample['tdn'] . "</td><td>" . $sample['source'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No TDNs found in database.</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database Error: " . $e->getMessage() . "</p>";
}
?>
