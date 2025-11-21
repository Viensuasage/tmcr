<?php
/**
 * Debug script to catch exact duplicate creation moment
 */

require_once 'db_connect.php';

echo "<h2>Exact Duplicate Detection</h2>";
echo "<p><strong>Instructions:</strong> Submit a revision form and immediately check this page to see if duplicates are created.</p>";

try {
    // Get the exact count of pending revisions
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM pending_revisions WHERE status = 'pending'");
    $count_stmt->execute();
    $current_count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<div style='background: #fff3cd; padding: 15px; margin: 10px 0; border: 1px solid #ffeaa7; border-radius: 5px;'>";
    echo "<h3>🔍 Current Status</h3>";
    echo "<p><strong>Pending revisions count:</strong> <span style='font-size: 24px; color: #007bff;'>$current_count</span></p>";
    echo "<p><strong>Last checked:</strong> " . date('Y-m-d H:i:s') . "</p>";
    echo "</div>";
    
    // Show ALL pending revisions with detailed info
    $all_stmt = $pdo->prepare("
        SELECT id, property_owner_id, owner_id, revision_reason, created_at, updated_at, status,
               new_classification, new_property_kind, new_unit_value
        FROM pending_revisions 
        WHERE status = 'pending' 
        ORDER BY created_at DESC
    ");
    $all_stmt->execute();
    $all_revisions = $all_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($all_revisions)) {
        echo "<div style='background: #d4edda; padding: 15px; margin: 10px 0; border: 1px solid #c3e6cb; border-radius: 5px;'>";
        echo "<h3>✅ No Pending Revisions</h3>";
        echo "<p>There are currently no pending revision requests.</p>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; padding: 15px; margin: 10px 0; border: 1px solid #f5c6cb; border-radius: 5px;'>";
        echo "<h3>📋 Pending Revisions Found: " . count($all_revisions) . "</h3>";
        echo "</div>";
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
        echo "<tr style='background-color: #f8f9fa;'>";
        echo "<th>ID</th><th>Property Owner ID</th><th>Owner ID</th><th>Classification</th><th>Property Kind</th><th>Unit Value</th><th>Created</th><th>Updated</th>";
        echo "</tr>";
        
        foreach ($all_revisions as $rev) {
            $row_color = '';
            // Check if this looks like a duplicate (same property_owner_id, similar timestamp)
            $duplicate_check = $pdo->prepare("
                SELECT COUNT(*) as count FROM pending_revisions 
                WHERE property_owner_id = ? AND status = 'pending' AND id != ?
            ");
            $duplicate_check->execute([$rev['property_owner_id'], $rev['id']]);
            $duplicate_count = $duplicate_check->fetch()['count'];
            
            if ($duplicate_count > 0) {
                $row_color = 'background-color: #ffebee; border-left: 4px solid #f44336;';
            }
            
            echo "<tr style='$row_color'>";
            echo "<td><strong>" . htmlspecialchars($rev['id']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($rev['property_owner_id'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($rev['owner_id']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['new_classification'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($rev['new_property_kind'] ?? 'N/A') . "</td>";
            echo "<td>₱" . number_format($rev['new_unit_value'] ?? 0, 2) . "</td>";
            echo "<td>" . htmlspecialchars($rev['created_at']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['updated_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check for exact duplicates by property_owner_id
    $duplicate_check = $pdo->prepare("
        SELECT property_owner_id, COUNT(*) as count, 
               GROUP_CONCAT(id ORDER BY created_at) as ids,
               GROUP_CONCAT(created_at ORDER BY created_at) as timestamps
        FROM pending_revisions 
        WHERE status = 'pending' AND property_owner_id IS NOT NULL
        GROUP BY property_owner_id 
        HAVING COUNT(*) > 1
    ");
    $duplicate_check->execute();
    $duplicates = $duplicate_check->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($duplicates)) {
        echo "<div style='background: #f8d7da; padding: 15px; margin: 10px 0; border: 1px solid #f5c6cb; border-radius: 5px;'>";
        echo "<h3>🚨 DUPLICATE REVISIONS DETECTED!</h3>";
        foreach ($duplicates as $dup) {
            echo "<div style='background: white; padding: 10px; margin: 5px 0; border-radius: 3px;'>";
            echo "<strong>Property Owner ID: " . $dup['property_owner_id'] . "</strong><br>";
            echo "Number of duplicates: " . $dup['count'] . "<br>";
            echo "Revision IDs: " . $dup['ids'] . "<br>";
            echo "Timestamps: " . $dup['timestamps'] . "<br>";
            echo "</div>";
        }
        echo "</div>";
    } else {
        echo "<div style='background: #d4edda; padding: 15px; margin: 10px 0; border: 1px solid #c3e6cb; border-radius: 5px;'>";
        echo "<h3>✅ No Duplicate Revisions Found</h3>";
        echo "<p>All pending revisions are unique.</p>";
        echo "</div>";
    }
    
    // Show recent activity (last 10 revisions regardless of status)
    $recent_stmt = $pdo->prepare("
        SELECT id, property_owner_id, owner_id, status, created_at
        FROM pending_revisions 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $recent_stmt->execute();
    $recent = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>📊 Recent Activity (Last 10 Revisions)</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr style='background-color: #f8f9fa;'>";
    echo "<th>ID</th><th>Property Owner ID</th><th>Owner ID</th><th>Status</th><th>Created</th>";
    echo "</tr>";
    
    foreach ($recent as $rev) {
        $status_color = $rev['status'] === 'pending' ? '#ffc107' : ($rev['status'] === 'approved' ? '#28a745' : '#dc3545');
        echo "<tr>";
        echo "<td>" . htmlspecialchars($rev['id']) . "</td>";
        echo "<td>" . htmlspecialchars($rev['property_owner_id'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($rev['owner_id']) . "</td>";
        echo "<td style='color: $status_color; font-weight: bold;'>" . htmlspecialchars($rev['status']) . "</td>";
        echo "<td>" . htmlspecialchars($rev['created_at']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "<div style='background: #f8d7da; padding: 15px; margin: 10px 0; border: 1px solid #f5c6cb; border-radius: 5px;'>";
    echo "<h3>❌ Error</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<style>
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
body { font-family: Arial, sans-serif; }
</style>

<script>
// Auto-refresh every 3 seconds
setTimeout(function() {
    location.reload();
}, 3000);
</script>
