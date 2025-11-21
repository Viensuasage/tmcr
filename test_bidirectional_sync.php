<?php
/**
 * Test script to verify bidirectional synchronization between Owner Management and Owner Properties
 */

require_once 'db_connect.php';

echo "<h2>Test: Bidirectional Synchronization</h2>";

try {
    // Test 1: Check current state
    echo "<h3>Test 1: Current State Analysis</h3>";
    
    // Get a sample owner with TDN
    $sample_owner = $pdo->prepare("
        SELECT o.owner_id, o.TDN, o.Fname, o.Mname, o.Lname, o.Contact, o.Address
        FROM owner o
        WHERE o.TDN IS NOT NULL AND o.TDN != ''
        LIMIT 1
    ");
    $sample_owner->execute();
    $owner = $sample_owner->fetch(PDO::FETCH_ASSOC);
    
    if ($owner) {
        echo "<p><strong>Sample Owner:</strong></p>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        echo "<tr><td>Owner ID</td><td>" . htmlspecialchars($owner['owner_id']) . "</td></tr>";
        echo "<tr><td>TDN</td><td>" . htmlspecialchars($owner['TDN']) . "</td></tr>";
        echo "<tr><td>Name</td><td>" . htmlspecialchars(trim($owner['Fname'] . ' ' . $owner['Mname'] . ' ' . $owner['Lname'])) . "</td></tr>";
        echo "<tr><td>Contact</td><td>" . htmlspecialchars($owner['Contact']) . "</td></tr>";
        echo "<tr><td>Address</td><td>" . htmlspecialchars($owner['Address']) . "</td></tr>";
        echo "</table>";
        
        // Check corresponding record in pending_registrations
        $pending_check = $pdo->prepare("
            SELECT tdn, fname, mname, lname, address, email, status
            FROM pending_registrations 
            WHERE tdn = ? AND status = 'approved'
        ");
        $pending_check->execute([$owner['TDN']]);
        $pending_record = $pending_check->fetch(PDO::FETCH_ASSOC);
        
        if ($pending_record) {
            echo "<p><strong>Corresponding pending_registrations record:</strong></p>";
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>Field</th><th>Value</th></tr>";
            echo "<tr><td>TDN</td><td>" . htmlspecialchars($pending_record['tdn']) . "</td></tr>";
            echo "<tr><td>Name</td><td>" . htmlspecialchars(trim($pending_record['fname'] . ' ' . $pending_record['mname'] . ' ' . $pending_record['lname'])) . "</td></tr>";
            echo "<tr><td>Email</td><td>" . htmlspecialchars($pending_record['email']) . "</td></tr>";
            echo "<tr><td>Address</td><td>" . htmlspecialchars($pending_record['address']) . "</td></tr>";
            echo "<tr><td>Status</td><td>" . htmlspecialchars($pending_record['status']) . "</td></tr>";
            echo "</table>";
            
            // Check for synchronization issues
            $name_synced = (trim($owner['Fname'] . ' ' . $owner['Mname'] . ' ' . $owner['Lname']) == trim($pending_record['fname'] . ' ' . $pending_record['mname'] . ' ' . $pending_record['lname']));
            $address_synced = ($owner['Address'] == $pending_record['address']);
            $contact_synced = ($owner['Contact'] == $pending_record['email']);
            
            echo "<h4>Synchronization Status:</h4>";
            echo "<ul>";
            echo "<li>Name synchronized: " . ($name_synced ? "✅ YES" : "❌ NO") . "</li>";
            echo "<li>Address synchronized: " . ($address_synced ? "✅ YES" : "❌ NO") . "</li>";
            echo "<li>Contact synchronized: " . ($contact_synced ? "✅ YES" : "❌ NO") . "</li>";
            echo "</ul>";
            
            if (!$name_synced || !$address_synced || !$contact_synced) {
                echo "<p style='color: orange;'><strong>⚠️ Synchronization issues detected!</strong></p>";
                echo "<p>This means that updates from one system are not being reflected in the other.</p>";
            } else {
                echo "<p style='color: green;'><strong>✅ All fields are synchronized!</strong></p>";
            }
        } else {
            echo "<p style='color: red;'>❌ No corresponding record found in pending_registrations for TDN: " . htmlspecialchars($owner['TDN']) . "</p>";
        }
    } else {
        echo "<p>No owners with TDN found in the database.</p>";
    }
    
    // Test 2: Check recent TDN updates
    echo "<h3>Test 2: Recent TDN Updates</h3>";
    
    // Check if there are any owners with recently updated TDN (this would be hard to detect without timestamps)
    // Instead, let's check for any TDN mismatches
    $mismatch_check = $pdo->prepare("
        SELECT o.owner_id, o.TDN as owner_tdn, pr.tdn as pending_tdn
        FROM owner o
        LEFT JOIN pending_registrations pr ON o.TDN = pr.tdn AND pr.status = 'approved'
        WHERE o.TDN IS NOT NULL AND o.TDN != ''
        AND pr.tdn IS NULL
        LIMIT 5
    ");
    $mismatch_check->execute();
    $mismatches = $mismatch_check->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($mismatches)) {
        echo "<p style='color: orange;'><strong>⚠️ Found owners with TDN that don't exist in pending_registrations:</strong></p>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Owner ID</th><th>Owner TDN</th><th>Pending TDN</th></tr>";
        foreach ($mismatches as $mismatch) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($mismatch['owner_id']) . "</td>";
            echo "<td>" . htmlspecialchars($mismatch['owner_tdn']) . "</td>";
            echo "<td>" . htmlspecialchars($mismatch['pending_tdn'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: green;'>✅ No TDN mismatches found.</p>";
    }
    
    // Test 3: Check for orphaned pending_registrations
    echo "<h3>Test 3: Orphaned Records Check</h3>";
    
    $orphaned_check = $pdo->prepare("
        SELECT pr.tdn, pr.fname, pr.lname
        FROM pending_registrations pr
        LEFT JOIN owner o ON pr.tdn = o.TDN
        WHERE pr.status = 'approved'
        AND o.TDN IS NULL
        LIMIT 5
    ");
    $orphaned_check->execute();
    $orphaned = $orphaned_check->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($orphaned)) {
        echo "<p style='color: orange;'><strong>⚠️ Found orphaned pending_registrations records:</strong></p>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>TDN</th><th>Name</th></tr>";
        foreach ($orphaned as $record) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($record['tdn']) . "</td>";
            echo "<td>" . htmlspecialchars($record['fname'] . ' ' . $record['lname']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: green;'>✅ No orphaned records found.</p>";
    }
    
    echo "<h3>Summary</h3>";
    echo "<p>The bidirectional synchronization should work as follows:</p>";
    echo "<ol>";
    echo "<li><strong>From Revision Approval → Owner Management & Owner Properties:</strong> When a revision is approved in pending_revisions.php, it updates both the 'owner' table (for Owner Management) and 'pending_registrations' table (for Owner Properties).</li>";
    echo "<li><strong>From Owner Management → Owner Properties:</strong> When a TDN is updated in Owner Management, it should also update the 'pending_registrations' table so Owner Properties can see the change.</li>";
    echo "</ol>";
    
    echo "<p><strong>To test the fix:</strong></p>";
    echo "<ol>";
    echo "<li>Go to Owner Management and generate/update a TDN for an owner</li>";
    echo "<li>Check if the Owner Properties page shows the updated TDN</li>";
    echo "<li>Submit a revision for owner information and approve it</li>";
    echo "<li>Check if both Owner Management and Owner Properties show the updated information</li>";
    echo "</ol>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<style>
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>

