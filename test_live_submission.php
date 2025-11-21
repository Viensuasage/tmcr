<?php
/**
 * Live submission test - monitor what happens during actual form submission
 */

require_once 'db_connect.php';

echo "<h2>Live Submission Test</h2>";
echo "<p><strong>Instructions:</strong> Keep this page open and submit a revision form in another tab. This page will auto-refresh every 2 seconds to show what happens.</p>";

try {
    // Get current count before any new submission
    $count_before = $pdo->query("SELECT COUNT(*) as count FROM pending_revisions WHERE status = 'pending'")->fetch()['count'];
    
    // Get the most recent revision ID
    $latest_stmt = $pdo->query("SELECT MAX(id) as max_id FROM pending_revisions");
    $latest_id = $latest_stmt->fetch()['max_id'] ?? 0;
    
    echo "<div style='background: #f0f8ff; padding: 10px; margin: 10px 0; border-left: 4px solid #007bff;'>";
    echo "<strong>Current State:</strong><br>";
    echo "• Pending revisions count: <span id='pending-count'>$count_before</span><br>";
    echo "• Latest revision ID: <span id='latest-id'>$latest_id</span><br>";
    echo "• Last checked: <span id='last-check'>" . date('Y-m-d H:i:s') . "</span>";
    echo "</div>";
    
    // Show recent pending revisions
    $recent_stmt = $pdo->prepare("
        SELECT id, property_owner_id, owner_id, revision_reason, created_at, status 
        FROM pending_revisions 
        WHERE status = 'pending' 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $recent_stmt->execute();
    $recent = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Current Pending Revisions:</h3>";
    if (empty($recent)) {
        echo "<p style='color: orange;'>No pending revisions found.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Property Owner ID</th><th>Owner ID</th><th>Reason</th><th>Created</th><th>Status</th></tr>";
        
        foreach ($recent as $rev) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($rev['id']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['property_owner_id'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($rev['owner_id']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['revision_reason']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['created_at']) . "</td>";
            echo "<td style='color: orange;'>" . htmlspecialchars($rev['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check for any duplicates by property_owner_id
    $duplicate_check = $pdo->prepare("
        SELECT property_owner_id, COUNT(*) as count, GROUP_CONCAT(id) as ids
        FROM pending_revisions 
        WHERE status = 'pending' AND property_owner_id IS NOT NULL
        GROUP BY property_owner_id 
        HAVING COUNT(*) > 1
    ");
    $duplicate_check->execute();
    $duplicates = $duplicate_check->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($duplicates)) {
        echo "<div style='background: #ffebee; padding: 10px; margin: 10px 0; border-left: 4px solid #f44336;'>";
        echo "<strong style='color: red;'>⚠️ DUPLICATE REVISIONS DETECTED:</strong><br>";
        foreach ($duplicates as $dup) {
            echo "• Property Owner ID " . $dup['property_owner_id'] . " has " . $dup['count'] . " pending revisions (IDs: " . $dup['ids'] . ")<br>";
        }
        echo "</div>";
    } else {
        echo "<div style='background: #e8f5e8; padding: 10px; margin: 10px 0; border-left: 4px solid #4caf50;'>";
        echo "<strong style='color: green;'>✅ No duplicate pending revisions found</strong>";
        echo "</div>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<style>
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>

<script>
// Auto-refresh every 2 seconds
setTimeout(function() {
    location.reload();
}, 2000);
</script>
