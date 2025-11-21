<?php
/**
 * Quick diagnostic script to check revision status in real-time
 */

require 'db_connect.php';

$revision_id = $_GET['id'] ?? null;

?>
<!DOCTYPE html>
<html>
<head>
    <title>Revision Status Check</title>
    <meta http-equiv="refresh" content="3">
    <style>
        body { font-family: Arial; padding: 20px; }
        .status-pending { color: orange; font-weight: bold; }
        .status-approved { color: green; font-weight: bold; }
        .status-rejected { color: red; font-weight: bold; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #4CAF50; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .info { background-color: #e7f3fe; padding: 15px; margin-bottom: 20px; border-left: 5px solid #2196F3; }
    </style>
</head>
<body>
    <h1>🔍 Revision Status Monitor</h1>
    <div class="info">
        <strong>Auto-refreshing every 3 seconds...</strong><br>
        Current Time: <?php echo date('Y-m-d H:i:s'); ?>
    </div>

    <?php if ($revision_id): ?>
        <h2>Checking Revision ID: <?php echo htmlspecialchars($revision_id); ?></h2>
        
        <?php
        try {
            $stmt = $pdo->prepare("
                SELECT pr.*, 
                       CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name
                FROM pending_revisions pr
                LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
                WHERE pr.id = ?
            ");
            $stmt->execute([$revision_id]);
            $revision = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($revision) {
                $status_class = 'status-' . strtolower($revision['status']);
                ?>
                <table>
                    <tr><th>Field</th><th>Value</th></tr>
                    <tr><td><strong>ID</strong></td><td><?php echo $revision['id']; ?></td></tr>
                    <tr><td><strong>Status</strong></td><td><span class="<?php echo $status_class; ?>"><?php echo strtoupper($revision['status']); ?></span></td></tr>
                    <tr><td><strong>Owner ID</strong></td><td><?php echo $revision['owner_id']; ?></td></tr>
                    <tr><td><strong>Owner Name</strong></td><td><?php echo htmlspecialchars($revision['owner_name']); ?></td></tr>
                    <tr><td><strong>Revision Reason</strong></td><td><?php echo htmlspecialchars($revision['revision_reason']); ?></td></tr>
                    <tr><td><strong>Created At</strong></td><td><?php echo $revision['created_at']; ?></td></tr>
                    <tr><td><strong>Processed At</strong></td><td><?php echo $revision['processed_at'] ?? '<em>Not processed yet</em>'; ?></td></tr>
                    <tr><td><strong>Updated At</strong></td><td><?php echo $revision['updated_at'] ?? 'N/A'; ?></td></tr>
                </table>
                
                <?php if ($revision['status'] === 'approved'): ?>
                    <div style="background-color: #d4edda; padding: 15px; margin-top: 20px; border-left: 5px solid #28a745;">
                        <strong>✅ This revision has been APPROVED!</strong>
                    </div>
                <?php elseif ($revision['status'] === 'pending'): ?>
                    <div style="background-color: #fff3cd; padding: 15px; margin-top: 20px; border-left: 5px solid #ffc107;">
                        <strong>⏳ This revision is still PENDING...</strong>
                    </div>
                <?php elseif ($revision['status'] === 'rejected'): ?>
                    <div style="background-color: #f8d7da; padding: 15px; margin-top: 20px; border-left: 5px solid #dc3545;">
                        <strong>❌ This revision has been REJECTED</strong>
                    </div>
                <?php endif; ?>
                
            <?php } else { ?>
                <p style="color: red;">❌ Revision ID <?php echo htmlspecialchars($revision_id); ?> not found in database!</p>
            <?php } ?>
            
        } catch (PDOException $e) {
            echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        ?>
        
    <?php else: ?>
        <h2>All Pending Revisions</h2>
        <?php
        try {
            $stmt = $pdo->query("
                SELECT pr.id, pr.owner_id, pr.status, pr.revision_reason, pr.created_at, pr.processed_at,
                       CONCAT(o.Lname, ', ', o.Fname) as owner_name
                FROM pending_revisions pr
                LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
                ORDER BY 
                    CASE pr.status 
                        WHEN 'pending' THEN 1 
                        WHEN 'approved' THEN 2 
                        WHEN 'rejected' THEN 3 
                    END,
                    pr.created_at DESC
                LIMIT 20
            ");
            
            echo "<table>";
            echo "<tr><th>ID</th><th>Status</th><th>Owner</th><th>Reason</th><th>Created</th><th>Processed</th><th>Action</th></tr>";
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $status_class = 'status-' . strtolower($row['status']);
                echo "<tr>";
                echo "<td>{$row['id']}</td>";
                echo "<td><span class='{$status_class}'>" . strtoupper($row['status']) . "</span></td>";
                echo "<td>" . htmlspecialchars($row['owner_name']) . "</td>";
                echo "<td>" . htmlspecialchars(substr($row['revision_reason'], 0, 40)) . "...</td>";
                echo "<td>{$row['created_at']}</td>";
                echo "<td>" . ($row['processed_at'] ?? '-') . "</td>";
                echo "<td><a href='?id={$row['id']}'>Monitor</a></td>";
                echo "</tr>";
            }
            echo "</table>";
            
        } catch (PDOException $e) {
            echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        ?>
        
        <div class="info" style="margin-top: 20px;">
            <strong>How to use:</strong><br>
            1. Click "Monitor" on any revision to watch its status in real-time<br>
            2. The page will auto-refresh every 3 seconds<br>
            3. Keep this page open while you approve a revision to see the status change
        </div>
    <?php endif; ?>
    
    <hr style="margin-top: 30px;">
    <p>
        <?php if ($revision_id): ?>
            <a href="check_revision_status.php">← Back to All Revisions</a> |
        <?php endif; ?>
        <a href="pending_revisions.php">→ Go to Pending Revisions</a> | 
        <a href="test_revision_history.php">→ Check Revision History</a>
    </p>
</body>
</html>

