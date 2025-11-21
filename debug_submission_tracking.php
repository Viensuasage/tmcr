<?php
/**
 * Debug script to track submissions by unique ID
 */

require_once 'db_connect.php';

echo "<h2>Submission Tracking Debug</h2>";

try {
    // Check if submission tracking columns exist
    $columns_check = $pdo->query("SHOW COLUMNS FROM pending_revisions LIKE 'submission_id'");
    $has_submission_id = $columns_check->rowCount() > 0;
    
    if (!$has_submission_id) {
        echo "<div style='background: #fff3cd; padding: 15px; margin: 10px 0; border: 1px solid #ffeaa7; border-radius: 5px;'>";
        echo "<h3>⚠️ Submission Tracking Not Available</h3>";
        echo "<p>The submission tracking columns haven't been added yet. Submit a revision first to add them.</p>";
        echo "</div>";
    }
    
    // Get recent revisions with submission tracking (if columns exist)
    if ($has_submission_id) {
        $recent_stmt = $pdo->prepare("
            SELECT id, property_owner_id, owner_id, submission_id, submission_timestamp, created_at, status
            FROM pending_revisions 
            ORDER BY created_at DESC 
            LIMIT 20
        ");
        $recent_stmt->execute();
        $recent = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Fallback to basic query without tracking columns
        $recent_stmt = $pdo->prepare("
            SELECT id, property_owner_id, owner_id, created_at, status
            FROM pending_revisions 
            ORDER BY created_at DESC 
            LIMIT 20
        ");
        $recent_stmt->execute();
        $recent = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo "<h3>Recent Revisions with Submission Tracking:</h3>";
    if (empty($recent)) {
        echo "<p>No revisions found.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f8f9fa;'>";
        if ($has_submission_id) {
            echo "<th>ID</th><th>Property Owner ID</th><th>Owner ID</th><th>Submission ID</th><th>Submission Time</th><th>Created</th><th>Status</th>";
        } else {
            echo "<th>ID</th><th>Property Owner ID</th><th>Owner ID</th><th>Created</th><th>Status</th>";
        }
        echo "</tr>";
        
        foreach ($recent as $rev) {
            $status_color = $rev['status'] === 'pending' ? '#ffc107' : ($rev['status'] === 'approved' ? '#28a745' : '#dc3545');
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($rev['id']) . "</td>";
            echo "<td>" . htmlspecialchars($rev['property_owner_id'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($rev['owner_id']) . "</td>";
            
            if ($has_submission_id) {
                $submission_time = $rev['submission_timestamp'] ? date('Y-m-d H:i:s', $rev['submission_timestamp']) . '.' . substr($rev['submission_timestamp'], strpos($rev['submission_timestamp'], '.') + 1) : 'N/A';
                echo "<td style='font-family: monospace; font-size: 12px;'>" . htmlspecialchars($rev['submission_id'] ?? 'N/A') . "</td>";
                echo "<td style='font-family: monospace; font-size: 12px;'>" . $submission_time . "</td>";
            }
            
            echo "<td>" . htmlspecialchars($rev['created_at']) . "</td>";
            echo "<td style='color: $status_color; font-weight: bold;'>" . htmlspecialchars($rev['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check for duplicate submission IDs
    if ($has_submission_id) {
        $duplicate_submissions = $pdo->prepare("
            SELECT submission_id, COUNT(*) as count, GROUP_CONCAT(id) as ids, 
                   MIN(created_at) as first_created, MAX(created_at) as last_created
            FROM pending_revisions 
            WHERE submission_id IS NOT NULL
            GROUP BY submission_id 
            HAVING COUNT(*) > 1
            ORDER BY first_created DESC
        ");
        $duplicate_submissions->execute();
        $duplicates = $duplicate_submissions->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($duplicates)) {
            echo "<div style='background: #f8d7da; padding: 15px; margin: 10px 0; border: 1px solid #f5c6cb; border-radius: 5px;'>";
            echo "<h3>🚨 DUPLICATE SUBMISSIONS DETECTED!</h3>";
            echo "<p>These submissions have the same submission ID, indicating they came from the same form submission:</p>";
            
            foreach ($duplicates as $dup) {
                echo "<div style='background: white; padding: 10px; margin: 5px 0; border-radius: 3px; border-left: 4px solid #f44336;'>";
                echo "<strong>Submission ID:</strong> " . htmlspecialchars($dup['submission_id']) . "<br>";
                echo "<strong>Count:</strong> " . $dup['count'] . " records<br>";
                echo "<strong>Revision IDs:</strong> " . $dup['ids'] . "<br>";
                echo "<strong>First Created:</strong> " . $dup['first_created'] . "<br>";
                echo "<strong>Last Created:</strong> " . $dup['last_created'] . "<br>";
                echo "</div>";
            }
            echo "</div>";
        } else {
            echo "<div style='background: #d4edda; padding: 15px; margin: 10px 0; border: 1px solid #c3e6cb; border-radius: 5px;'>";
            echo "<h3>✅ No Duplicate Submissions Found</h3>";
            echo "<p>All submissions have unique submission IDs.</p>";
            echo "</div>";
        }
    }
    
    // Show pending revisions count
    $pending_count = $pdo->query("SELECT COUNT(*) as count FROM pending_revisions WHERE status = 'pending'")->fetch()['count'];
    echo "<div style='background: #e3f2fd; padding: 15px; margin: 10px 0; border: 1px solid #2196f3; border-radius: 5px;'>";
    echo "<h3>📊 Current Status</h3>";
    echo "<p><strong>Pending revisions:</strong> $pending_count</p>";
    echo "<p><strong>Last checked:</strong> " . date('Y-m-d H:i:s') . "</p>";
    echo "</div>";
    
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
