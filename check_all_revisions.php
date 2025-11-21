<?php
/**
 * Check all revisions in the database to see what's actually there
 */

require 'db_connect.php';

echo "<h1>🔍 All Revisions in Database</h1>";
echo "<p>Current Time: " . date('Y-m-d H:i:s') . "</p>";

try {
    // Get ALL revisions regardless of status
    $stmt = $pdo->query("
        SELECT pr.id, pr.owner_id, pr.status, pr.revision_reason, pr.created_at, pr.processed_at,
               CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name
        FROM pending_revisions pr
        LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
        ORDER BY pr.created_at DESC
        LIMIT 20
    ");
    
    $all_revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>All Revisions (Last 20):</h2>";
    if ($all_revisions) {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>ID</th><th>Owner</th><th>Status</th><th>Reason</th><th>Created</th><th>Processed</th></tr>";
        
        $status_counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
        
        foreach ($all_revisions as $rev) {
            $status = $rev['status'];
            $status_counts[$status]++;
            
            $color = $status === 'pending' ? 'orange' : ($status === 'approved' ? 'green' : 'red');
            
            echo "<tr>";
            echo "<td>{$rev['id']}</td>";
            echo "<td>" . htmlspecialchars($rev['owner_name']) . "</td>";
            echo "<td style='color: $color; font-weight: bold;'>" . strtoupper($status) . "</td>";
            echo "<td>" . htmlspecialchars(substr($rev['revision_reason'], 0, 40)) . "...</td>";
            echo "<td>{$rev['created_at']}</td>";
            echo "<td>{$rev['processed_at'] ?? '-'}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<h3>📊 Status Summary:</h3>";
        echo "<ul>";
        echo "<li><strong style='color: orange;'>Pending:</strong> {$status_counts['pending']}</li>";
        echo "<li><strong style='color: green;'>Approved:</strong> {$status_counts['approved']}</li>";
        echo "<li><strong style='color: red;'>Rejected:</strong> {$status_counts['rejected']}</li>";
        echo "</ul>";
        
        // Check specifically for pending revisions
        if ($status_counts['pending'] > 0) {
            echo "<h3>✅ Found {$status_counts['pending']} pending revision(s)!</h3>";
            echo "<p>The test script should have found these. Let me check why it didn't...</p>";
            
            // Test the exact query from the test script
            echo "<h4>Testing the exact query from test_approval.php:</h4>";
            $test_stmt = $pdo->query("
                SELECT pr.id, pr.owner_id, pr.status, pr.revision_reason,
                       CONCAT(o.Lname, ', ', o.Fname) as owner_name
                FROM pending_revisions pr
                LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
                WHERE pr.status = 'pending'
                ORDER BY pr.created_at DESC
                LIMIT 5
            ");
            $test_results = $test_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if ($test_results) {
                echo "<p style='color: green;'>✅ The test query found " . count($test_results) . " pending revisions!</p>";
                echo "<p>This means there might be a caching issue or the test script is using a different database connection.</p>";
            } else {
                echo "<p style='color: red;'>❌ The test query found 0 results!</p>";
                echo "<p>There might be a difference in the data or query execution.</p>";
            }
        } else {
            echo "<h3>⚠️ No pending revisions found</h3>";
            echo "<p>All revisions have been processed. You would need to create a new revision to test the approval process.</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ No revisions found in the database at all!</p>";
    }
    
    // Check table structure
    echo "<h3>📋 Table Structure Check:</h3>";
    $structure = $pdo->query("DESCRIBE pending_revisions");
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = $structure->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><a href='pending_revisions.php'>← Back to Pending Revisions</a> | <a href='test_approval.php'>→ Test Approval</a></p>";
?>
