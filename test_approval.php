<?php
/**
 * Test script to manually approve a revision and see what happens
 */

require 'db_connect.php';

// Get a pending revision to test with
$stmt = $pdo->query("
    SELECT pr.id, pr.owner_id, pr.status, pr.revision_reason,
           CONCAT(o.Lname, ', ', o.Fname) as owner_name
    FROM pending_revisions pr
    LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
    WHERE pr.status = 'pending'
    ORDER BY pr.created_at DESC
    LIMIT 5
");

$pending_revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Approval Process</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #4CAF50; color: white; }
        .btn { padding: 10px 20px; margin: 5px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-approve { background-color: #28a745; color: white; }
        .btn-reject { background-color: #dc3545; color: white; }
        .status-pending { color: orange; font-weight: bold; }
    </style>
</head>
<body>
    <h1>🧪 Test Approval Process</h1>
    
    <?php if (empty($pending_revisions)): ?>
        <p style="color: orange;">⚠️ No pending revisions found to test with.</p>
        <p><a href="pending_revisions.php">← Go to Pending Revisions</a></p>
    <?php else: ?>
        <h2>Pending Revisions Available for Testing:</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Owner</th>
                <th>Status</th>
                <th>Reason</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($pending_revisions as $rev): ?>
                <tr>
                    <td><?php echo $rev['id']; ?></td>
                    <td><?php echo htmlspecialchars($rev['owner_name']); ?></td>
                    <td><span class="status-pending"><?php echo strtoupper($rev['status']); ?></span></td>
                    <td><?php echo htmlspecialchars(substr($rev['revision_reason'], 0, 50)) . '...'; ?></td>
                    <td>
                        <form method="POST" action="pending_revisions.php" style="display: inline;">
                            <input type="hidden" name="revision_id" value="<?php echo $rev['id']; ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn btn-approve" onclick="return confirm('Approve Revision #<?php echo $rev['id']; ?>?')">
                                ✅ Approve
                            </button>
                        </form>
                        <form method="POST" action="pending_revisions.php" style="display: inline;">
                            <input type="hidden" name="revision_id" value="<?php echo $rev['id']; ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn btn-reject" onclick="return confirm('Reject Revision #<?php echo $rev['id']; ?>?')">
                                ❌ Reject
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        
        <div style="background-color: #e7f3fe; padding: 15px; margin-top: 20px; border-left: 5px solid #2196F3;">
            <h3>📋 Testing Instructions:</h3>
            <ol>
                <li>Click "Approve" on any revision above</li>
                <li>Watch the page redirect to pending_revisions.php</li>
                <li>Check if the revision status changed to "APPROVED"</li>
                <li>If it doesn't work, check the PHP error log for detailed messages</li>
            </ol>
            
            <h4>🔍 What to Check:</h4>
            <ul>
                <li><strong>Success Message:</strong> Should show "Revision approved and applied successfully!"</li>
                <li><strong>Status Badge:</strong> Should change from orange "PENDING" to green "APPROVED"</li>
                <li><strong>Page Count:</strong> Should show updated count (e.g., "14 Approved")</li>
                <li><strong>Error Log:</strong> Check <code>C:\xampp\php\logs\php_error_log</code> for detailed messages</li>
            </ul>
        </div>
    <?php endif; ?>
    
    <hr>
    <p>
        <a href="pending_revisions.php">← Back to Pending Revisions</a> | 
        <a href="debug_revision_14.php">→ Debug Revision #14</a> | 
        <a href="check_revision_status.php">→ Monitor Revisions</a>
    </p>
</body>
</html>
