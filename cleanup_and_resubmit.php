<?php
require 'db_connect.php';

echo "<h2>Cleanup Revisions & Resubmit Instructions</h2>";
echo "<hr>";

echo "<div style='background: #fff3cd; padding: 20px; border: 2px solid #ffc107; margin: 20px 0;'>";
echo "<h3>⚠️ Current Situation</h3>";
echo "<p>The 2 existing revisions (#3 and #4) don't have TDN/PIN stored because they were submitted before the fix.</p>";
echo "<p><strong>Solution:</strong> Delete them and resubmit with the fix in place!</p>";
echo "</div>";

// Show current revisions
$revisions = $pdo->query("SELECT id, owner_id, new_property_kind, new_unit_value, created_at FROM pending_revisions WHERE status='pending' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Current Pending Revisions (" . count($revisions) . "):</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr style='background: #007bff; color: white;'>";
echo "<th>ID</th><th>Owner ID</th><th>New Property Kind</th><th>Unit Value</th><th>Created At</th><th>Action</th>";
echo "</tr>";

foreach ($revisions as $rev) {
    echo "<tr>";
    echo "<td><strong>" . $rev['id'] . "</strong></td>";
    echo "<td>" . $rev['owner_id'] . "</td>";
    echo "<td>" . $rev['new_property_kind'] . "</td>";
    echo "<td>₱" . number_format($rev['new_unit_value'], 2) . "</td>";
    echo "<td>" . $rev['created_at'] . "</td>";
    echo "<td>";
    echo "<form method='POST' style='display: inline;'>";
    echo "<input type='hidden' name='delete_id' value='" . $rev['id'] . "'>";
    echo "<button type='submit' onclick=\"return confirm('Delete Revision #" . $rev['id'] . "?')\" style='background: #dc3545; color: white; border: none; padding: 5px 10px; cursor: pointer;'>Delete</button>";
    echo "</form>";
    echo "</td>";
    echo "</tr>";
}

echo "</table>";

// Handle deletion
if (isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];
    $pdo->prepare("DELETE FROM pending_revisions WHERE id = ?")->execute([$delete_id]);
    
    echo "<div style='background: #d4edda; padding: 15px; margin: 20px 0; border: 2px solid #28a745;'>";
    echo "<h3>✅ Revision #$delete_id Deleted Successfully!</h3>";
    echo "</div>";
    
    echo "<script>setTimeout(() => window.location.reload(), 1500);</script>";
}

echo "<hr>";
echo "<div style='background: #d1ecf1; padding: 20px; border: 2px solid #0c5460;'>";
echo "<h3>📋 Next Steps:</h3>";
echo "<ol>";
echo "<li><strong>Delete both revisions above</strong> (click Delete button for each)</li>";
echo "<li><strong>Go to <a href='property_revision.php'>Property Revision Page</a></strong></li>";
echo "<li><strong>Resubmit your revisions:</strong>";
echo "<ul>";
echo "<li>Search for Property 1 (enter its TDN/PIN)</li>";
echo "<li>Submit revision for Property 1</li>";
echo "<li>Search for Property 2 (enter its TDN/PIN)</li>";
echo "<li>Submit revision for Property 2</li>";
echo "</ul>";
echo "</li>";
echo "<li><strong>Check <a href='pending_revisions.php'>Pending Revisions</a></strong> - you'll see both with correct TDN/PIN!</li>";
echo "</ol>";
echo "<p><strong>The fix is now in place - all future revisions will automatically store TDN/PIN correctly!</strong></p>";
echo "</div>";
?>

