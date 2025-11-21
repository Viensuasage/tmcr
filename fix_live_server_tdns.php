<?php
/**
 * Live Server TDN Fix Script
 * Upload this file to your live server and run it once to fix TDN display issues
 */

require 'db_connect.php';

echo "<h2>Live Server TDN Fix</h2>";
echo "<p>This script will fix TDN display issues on your live server.</p>";

// Step 1: Check current status
echo "<h3>Step 1: Checking Current Status</h3>";
$stmt = $pdo->query("
    SELECT COUNT(*) as total_approved,
           SUM(CASE WHEN tdn IS NULL OR tdn = '' THEN 1 ELSE 0 END) as missing_tdns
    FROM pending_registrations 
    WHERE status = 'approved'
");
$status = $stmt->fetch(PDO::FETCH_ASSOC);

echo "<p>Total approved properties: " . $status['total_approved'] . "</p>";
echo "<p>Properties missing TDNs: " . $status['missing_tdns'] . "</p>";

if ($status['missing_tdns'] == 0) {
    echo "<p style='color: green;'><strong>✅ All properties already have TDNs!</strong></p>";
    echo "<p>The issue might be with the display code. Please ensure you've uploaded the updated owner_properties.php file.</p>";
} else {
    echo "<h3>Step 2: Generating Missing TDNs</h3>";
    
    // Get properties without TDNs
    $stmt = $pdo->prepare("
        SELECT id, pin, submitted_by_owner_id, submitted_at
        FROM pending_registrations 
        WHERE status = 'approved' 
        AND (tdn IS NULL OR tdn = '')
        ORDER BY submitted_at ASC
    ");
    $stmt->execute();
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $processed = 0;
    $errors = [];
    
    foreach ($properties as $property) {
        try {
            // Extract year from submission date
            $submission_year = date('Y', strtotime($property['submitted_at']));
            
            // Extract barangay code from PIN (first 3 digits)
            $barangay_code = substr($property['pin'], 0, 3);
            
            // Get next available sequential number
            $stmt = $pdo->prepare("
                SELECT 
                    CASE 
                        WHEN LENGTH(tdn_number) >= 4 THEN 
                            CAST(SUBSTRING(tdn_number, -4) AS UNSIGNED)
                        ELSE 0
                    END as seq_num
                FROM tdn_management 
                WHERE tdn_number LIKE ? AND tdn_number IS NOT NULL AND tdn_number != ''
                UNION
                SELECT 
                    CASE 
                        WHEN LENGTH(CAST(tdn AS CHAR CHARACTER SET utf8mb4)) >= 4 THEN 
                            CAST(SUBSTRING(CAST(tdn AS CHAR CHARACTER SET utf8mb4), -4) AS UNSIGNED)
                        ELSE 0
                    END as seq_num
                FROM pending_registrations 
                WHERE CAST(tdn AS CHAR CHARACTER SET utf8mb4) LIKE ? AND tdn IS NOT NULL AND tdn != ''
                ORDER BY seq_num DESC
            ");
            
            $pattern = $submission_year . '-' . $barangay_code . '-%';
            $stmt->execute([$pattern, $pattern]);
            $used_numbers = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Find the next available sequential number
            $next_available = 1;
            if (!empty($used_numbers)) {
                $max_used = max($used_numbers);
                $next_available = $max_used + 1;
            }
            
            // Generate TDN number: YYYY-BC-XXXX
            $tdn_number = $submission_year . '-' . $barangay_code . '-' . str_pad($next_available, 4, '0', STR_PAD_LEFT);
            
            // Update the pending registration with the generated TDN
            $update_stmt = $pdo->prepare("UPDATE pending_registrations SET tdn = ? WHERE id = ?");
            $update_stmt->execute([$tdn_number, $property['id']]);
            
            $processed++;
            echo "<p>✅ Generated TDN <strong>{$tdn_number}</strong> for property ID {$property['id']} (PIN: {$property['pin']})</p>";
            
        } catch (Exception $e) {
            $errors[] = "Error processing property ID {$property['id']}: " . $e->getMessage();
            echo "<p style='color: red;'>❌ Error processing property ID {$property['id']}: " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<h3>Step 3: Results</h3>";
    echo "<p style='color: green;'><strong>✅ Successfully processed {$processed} properties</strong></p>";
    
    if (!empty($errors)) {
        echo "<p style='color: orange;'><strong>⚠️ Errors encountered:</strong></p>";
        foreach ($errors as $error) {
            echo "<p style='color: red;'>- {$error}</p>";
        }
    }
}

echo "<h3>Step 4: Verification</h3>";
// Verify the fix
$stmt = $pdo->query("
    SELECT id, tdn, pin, fname, lname 
    FROM pending_registrations 
    WHERE status = 'approved' 
    AND (tdn IS NULL OR tdn = '')
    LIMIT 5
");
$remaining = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($remaining)) {
    echo "<p style='color: green; font-weight: bold;'>🎉 SUCCESS! All approved properties now have TDNs assigned.</p>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ul>";
    echo "<li>Make sure you've uploaded the updated <code>owner_properties.php</code> file</li>";
    echo "<li>Clear your browser cache (Ctrl+F5)</li>";
    echo "<li>Check the owner portal to see TDNs displaying properly</li>";
    echo "</ul>";
} else {
    echo "<p style='color: orange;'>Some properties still need TDNs:</p>";
    foreach ($remaining as $prop) {
        echo "<p>- ID {$prop['id']}: {$prop['fname']} {$prop['lname']} (PIN: {$prop['pin']})</p>";
    }
}

echo "<hr>";
echo "<p><strong>Script completed!</strong> You can now delete this file from your server for security.</p>";
echo "<p><em>Generated on: " . date('Y-m-d H:i:s') . "</em></p>";
?>
