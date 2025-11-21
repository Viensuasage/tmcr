<?php
/**
 * Debug script for Revision #14 specifically
 */

require 'db_connect.php';

$revision_id = 14; // The specific revision from your screenshot

echo "<h1>Debug Revision #14</h1>";
echo "<p>Current Time: " . date('Y-m-d H:i:s') . "</p>";

try {
    // Get the revision data
    $stmt = $pdo->prepare("
        SELECT pr.*, 
               CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name,
               o.TDN, o.PIN
        FROM pending_revisions pr
        LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
        WHERE pr.id = ?
    ");
    $stmt->execute([$revision_id]);
    $revision = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($revision) {
        echo "<h2>Revision Data from Database:</h2>";
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        
        foreach ($revision as $key => $value) {
            if (is_null($value)) {
                $value = '<em>NULL</em>';
            } elseif (empty($value)) {
                $value = '<em>EMPTY</em>';
            }
            echo "<tr><td><strong>$key</strong></td><td>" . htmlspecialchars($value) . "</td></tr>";
        }
        echo "</table>";
        
        echo "<h2>Status Analysis:</h2>";
        $status = $revision['status'];
        $status_color = $status === 'pending' ? 'orange' : ($status === 'approved' ? 'green' : 'red');
        echo "<p style='font-size: 18px; color: $status_color;'>";
        echo "<strong>Current Status: " . strtoupper($status) . "</strong>";
        echo "</p>";
        
        echo "<h2>Check for Duplicate Revisions:</h2>";
        $duplicate_stmt = $pdo->prepare("
            SELECT id, status, created_at, processed_at 
            FROM pending_revisions 
            WHERE owner_id = ? AND revision_reason = ?
            ORDER BY created_at DESC
        ");
        $duplicate_stmt->execute([$revision['owner_id'], $revision['revision_reason']]);
        $duplicates = $duplicate_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($duplicates) > 1) {
            echo "<p style='color: red;'><strong>⚠️ DUPLICATE REVISIONS FOUND!</strong></p>";
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>ID</th><th>Status</th><th>Created</th><th>Processed</th></tr>";
            foreach ($duplicates as $dup) {
                $color = $dup['status'] === 'pending' ? 'orange' : ($dup['status'] === 'approved' ? 'green' : 'red');
                echo "<tr>";
                echo "<td>{$dup['id']}</td>";
                echo "<td style='color: $color;'><strong>{$dup['status']}</strong></td>";
                echo "<td>{$dup['created_at']}</td>";
                echo "<td>{$dup['processed_at'] ?? '-'}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: green;'>✅ No duplicate revisions found</p>";
        }
        
        echo "<h2>Check Revision History:</h2>";
        $history_stmt = $pdo->prepare("
            SELECT * FROM revision_history 
            WHERE record_id = ? AND table_name IN ('property', 'owner', 'pending_revisions')
            ORDER BY changed_at DESC
        ");
        $history_stmt->execute([$revision['owner_id']]);
        $history = $history_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($history) {
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>ID</th><th>Table</th><th>Action</th><th>Summary</th><th>Date</th><th>Changed By</th></tr>";
            foreach ($history as $h) {
                echo "<tr>";
                echo "<td>{$h['id']}</td>";
                echo "<td>{$h['table_name']}</td>";
                echo "<td>{$h['action_type']}</td>";
                echo "<td>" . htmlspecialchars(substr($h['change_summary'], 0, 50)) . "...</td>";
                echo "<td>{$h['changed_at']}</td>";
                echo "<td>{$h['changed_by_name']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: orange;'>⚠️ No revision history entries found</p>";
        }
        
        // Check if there are any pending revisions for this owner
        echo "<h2>All Revisions for This Owner (ID: {$revision['owner_id']}):</h2>";
        $owner_revisions = $pdo->prepare("
            SELECT id, status, revision_reason, created_at, processed_at 
            FROM pending_revisions 
            WHERE owner_id = ?
            ORDER BY created_at DESC
        ");
        $owner_revisions->execute([$revision['owner_id']]);
        $all_revisions = $owner_revisions->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Status</th><th>Reason</th><th>Created</th><th>Processed</th></tr>";
        foreach ($all_revisions as $rev) {
            $color = $rev['status'] === 'pending' ? 'orange' : ($rev['status'] === 'approved' ? 'green' : 'red');
            echo "<tr>";
            echo "<td>{$rev['id']}</td>";
            echo "<td style='color: $color;'><strong>{$rev['status']}</strong></td>";
            echo "<td>" . htmlspecialchars(substr($rev['revision_reason'], 0, 40)) . "...</td>";
            echo "<td>{$rev['created_at']}</td>";
            echo "<td>{$rev['processed_at'] ?? '-'}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
    } else {
        echo "<p style='color: red;'>❌ Revision #14 not found!</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><a href='pending_revisions.php'>← Back to Pending Revisions</a></p>";
echo "<p><a href='check_revision_status.php?id=14'>→ Monitor Revision #14</a></p>";
?>

