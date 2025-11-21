<?php
/**
 * Debug script to monitor revision submissions in real-time
 */

require_once 'db_connect.php';

echo "<h2>Debug: Revision Submission Monitoring</h2>";

try {
    // Check current pending revisions count
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM pending_revisions WHERE status = 'pending'");
    $count_stmt->execute();
    $current_count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p><strong>Current pending revisions count:</strong> " . $current_count . "</p>";
    
    // Show all pending revisions with detailed info
    $show_stmt = $pdo->prepare("
        SELECT id, property_owner_id, owner_id, revision_reason, created_at, updated_at, status 
        FROM pending_revisions 
        WHERE status = 'pending' 
        ORDER BY created_at DESC
    ");
    $show_stmt->execute();
    $revisions = $show_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Current Pending Revisions (Detailed):</h3>";
    if (empty($revisions)) {
        echo "<p>No pending revisions found.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Property Owner ID</th><th>Owner ID</th><th>Reason</th><th>Created</th><th>Updated</th><th>Status</th></tr>";
        
        foreach ($revisions as $rev) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($rev['id']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['property_owner_id'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($rev['owner_id']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['revision_reason']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['created_at']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['updated_at']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check for duplicates by property_owner_id
    $duplicate_check = $pdo->prepare("
        SELECT property_owner_id, COUNT(*) as count 
        FROM pending_revisions 
        WHERE status = 'pending' AND property_owner_id IS NOT NULL
        GROUP BY property_owner_id 
        HAVING COUNT(*) > 1
    ");
    $duplicate_check->execute();
    $duplicates = $duplicate_check->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($duplicates)) {
        echo "<p style='color: green;'><strong>✅ No duplicate revisions found!</strong></p>";
    } else {
        echo "<p style='color: red;'><strong>❌ Duplicate revisions found:</strong></p>";
        echo "<ul>";
        foreach ($duplicates as $dup) {
            echo "<li>Property Owner ID " . $dup['property_owner_id'] . " has " . $dup['count'] . " pending revisions</li>";
        }
        echo "</ul>";
    }
    
    // Check recent revisions (last 10)
    $recent_stmt = $pdo->prepare("
        SELECT id, property_owner_id, owner_id, revision_reason, created_at, status 
        FROM pending_revisions 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $recent_stmt->execute();
    $recent = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Recent Revisions (Last 10):</h3>";
    if (empty($recent)) {
        echo "<p>No revisions found.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Property Owner ID</th><th>Owner ID</th><th>Reason</th><th>Created</th><th>Status</th></tr>";
        
        foreach ($recent as $rev) {
            $status_color = $rev['status'] === 'pending' ? 'orange' : ($rev['status'] === 'approved' ? 'green' : 'red');
            echo "<tr>";
            echo "<td>" . htmlspecialchars($rev['id']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['property_owner_id'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($rev['owner_id']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['revision_reason']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['created_at']) . "</td>";
            echo "<td style='color: " . $status_color . ";'>" . htmlspecialchars($rev['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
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
// Auto-refresh every 5 seconds
setTimeout(function() {
    location.reload();
}, 5000);
</script>
