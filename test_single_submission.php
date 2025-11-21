<?php
/**
 * Test single submission to verify no duplicates are created
 */

require_once 'db_connect.php';

echo "<h2>Single Submission Test</h2>";

try {
    // Get current count
    $count_before = $pdo->query("SELECT COUNT(*) as count FROM pending_revisions WHERE status = 'pending'")->fetch()['count'];
    
    echo "<div style='background: #e3f2fd; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>📊 Current State</h3>";
    echo "<p><strong>Pending revisions before test:</strong> $count_before</p>";
    echo "<p><strong>Test time:</strong> " . date('Y-m-d H:i:s') . "</p>";
    echo "</div>";
    
    // Show current pending revisions
    $current_stmt = $pdo->prepare("
        SELECT id, property_owner_id, owner_id, created_at, status
        FROM pending_revisions 
        WHERE status = 'pending' 
        ORDER BY created_at DESC
    ");
    $current_stmt->execute();
    $current_revisions = $current_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($current_revisions)) {
        echo "<h3>Current Pending Revisions:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Property Owner ID</th><th>Owner ID</th><th>Created</th><th>Status</th></tr>";
        
        foreach ($current_revisions as $rev) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($rev['id']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['property_owner_id'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($rev['owner_id']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['created_at']) . "</td>";
            echo "<td style='color: orange;'>" . htmlspecialchars($rev['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: green;'>✅ No pending revisions found.</p>";
    }
    
    // Check for duplicates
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
        echo "<div style='background: #ffebee; padding: 15px; margin: 10px 0; border: 1px solid #f44336; border-radius: 5px;'>";
        echo "<h3>🚨 DUPLICATES FOUND!</h3>";
        foreach ($duplicates as $dup) {
            echo "<p><strong>Property Owner ID " . $dup['property_owner_id'] . ":</strong> " . $dup['count'] . " duplicates (IDs: " . $dup['ids'] . ")</p>";
        }
        echo "</div>";
    } else {
        echo "<div style='background: #e8f5e8; padding: 15px; margin: 10px 0; border: 1px solid #4caf50; border-radius: 5px;'>";
        echo "<h3>✅ No Duplicates Found</h3>";
        echo "<p>All pending revisions are unique.</p>";
        echo "</div>";
    }
    
    echo "<div style='background: #fff3e0; padding: 15px; margin: 10px 0; border: 1px solid #ff9800; border-radius: 5px;'>";
    echo "<h3>🧪 Test Instructions</h3>";
    echo "<ol>";
    echo "<li>Keep this page open in one tab</li>";
    echo "<li>Open the property revision form in another tab</li>";
    echo "<li>Submit a single revision request</li>";
    echo "<li>Immediately refresh this page to see if duplicates were created</li>";
    echo "</ol>";
    echo "</div>";
    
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
// Auto-refresh every 5 seconds
setTimeout(function() {
    location.reload();
}, 5000);
</script>
