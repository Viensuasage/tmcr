<?php
/**
 * Test script to check revision_history table and recent entries
 */

require 'db_connect.php';

echo "<h1>Revision History Diagnostic</h1>";

// Check if table exists
try {
    $check = $pdo->query("SHOW TABLES LIKE 'revision_history'");
    $exists = $check->rowCount() > 0;
    
    if ($exists) {
        echo "<p style='color: green;'>✅ revision_history table EXISTS</p>";
        
        // Get table structure
        echo "<h2>Table Structure:</h2>";
        $structure = $pdo->query("DESCRIBE revision_history");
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
        
        // Count total entries
        $count = $pdo->query("SELECT COUNT(*) as total FROM revision_history")->fetch();
        echo "<h2>Total Entries: {$count['total']}</h2>";
        
        // Get recent entries
        if ($count['total'] > 0) {
            echo "<h2>Recent Entries (Last 10):</h2>";
            $recent = $pdo->query("
                SELECT id, table_name, record_id, action_type, change_summary, 
                       changed_by_name, changed_at 
                FROM revision_history 
                ORDER BY changed_at DESC 
                LIMIT 10
            ");
            
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>ID</th><th>Table</th><th>Record ID</th><th>Action</th><th>Summary</th><th>Changed By</th><th>Date</th></tr>";
            while ($row = $recent->fetch(PDO::FETCH_ASSOC)) {
                echo "<tr>";
                echo "<td>{$row['id']}</td>";
                echo "<td>{$row['table_name']}</td>";
                echo "<td>{$row['record_id']}</td>";
                echo "<td><strong>{$row['action_type']}</strong></td>";
                echo "<td>" . htmlspecialchars(substr($row['change_summary'], 0, 50)) . "...</td>";
                echo "<td>{$row['changed_by_name']}</td>";
                echo "<td>{$row['changed_at']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: orange;'>⚠️ No entries found in revision_history table</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ revision_history table DOES NOT EXIST</p>";
        echo "<p>The table will be created automatically when you approve a revision.</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Pending Revisions Status:</h2>";
try {
    $pending = $pdo->query("
        SELECT id, owner_id, status, revision_reason, created_at, processed_at 
        FROM pending_revisions 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Owner ID</th><th>Status</th><th>Reason</th><th>Created</th><th>Processed</th></tr>";
    while ($row = $pending->fetch(PDO::FETCH_ASSOC)) {
        $status_color = $row['status'] === 'pending' ? 'orange' : ($row['status'] === 'approved' ? 'green' : 'red');
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['owner_id']}</td>";
        echo "<td style='color: $status_color;'><strong>{$row['status']}</strong></td>";
        echo "<td>" . htmlspecialchars(substr($row['revision_reason'], 0, 40)) . "...</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "<td>{$row['processed_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='pending_revisions.php'>← Back to Pending Revisions</a></p>";
echo "<p><a href='revision_history.php'>→ Go to Revision History</a></p>";
?>

