<?php
/**
 * Comprehensive test to verify revision history storage
 */

require 'db_connect.php';

echo "<h1>🧪 Test Revision History Storage</h1>";
echo "<p>Current Time: " . date('Y-m-d H:i:s') . "</p>";

try {
    // Test 1: Check if revision_history table exists
    echo "<h2>1. Table Existence Check</h2>";
    $check = $pdo->query("SHOW TABLES LIKE 'revision_history'");
    $exists = $check->rowCount() > 0;
    
    if ($exists) {
        echo "<p style='color: green;'>✅ revision_history table EXISTS</p>";
    } else {
        echo "<p style='color: red;'>❌ revision_history table DOES NOT EXIST</p>";
        echo "<p>Creating table...</p>";
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS `revision_history` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `table_name` varchar(255) NOT NULL,
            `record_id` int(11) NOT NULL,
            `action_type` enum('CREATE','UPDATE','DELETE','RESTORE') NOT NULL,
            `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_data`)),
            `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_data`)),
            `change_summary` text DEFAULT NULL,
            `changed_by` int(11) DEFAULT NULL,
            `changed_by_name` varchar(255) DEFAULT NULL,
            `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `reason` text DEFAULT NULL,
            `is_current` tinyint(1) DEFAULT 1,
            PRIMARY KEY (`id`),
            KEY `idx_table_record` (`table_name`,`record_id`),
            KEY `idx_changed_at` (`changed_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        echo "<p style='color: green;'>✅ Table created successfully</p>";
    }
    
    // Test 2: Get current count
    $count_before = $pdo->query("SELECT COUNT(*) as total FROM revision_history")->fetch();
    echo "<p>Current revision_history entries: <strong>{$count_before['total']}</strong></p>";
    
    // Test 3: Check recent approved revisions
    echo "<h2>2. Recent Approved Revisions</h2>";
    $approved_revisions = $pdo->query("
        SELECT id, owner_id, status, revision_reason, processed_at 
        FROM pending_revisions 
        WHERE status = 'approved' 
        ORDER BY processed_at DESC 
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    if ($approved_revisions) {
        echo "<p>Found " . count($approved_revisions) . " approved revisions:</p>";
        echo "<table border='1' cellpadding='8'>";
        echo "<tr><th>Revision ID</th><th>Owner ID</th><th>Reason</th><th>Processed At</th><th>Has History?</th><th>History ID</th></tr>";
        
        foreach ($approved_revisions as $rev) {
            // Check if there's a corresponding revision history entry
            $history_check = $pdo->prepare("
                SELECT id, table_name, record_id, change_summary, changed_at
                FROM revision_history 
                WHERE (table_name = 'property' AND record_id = ?) 
                   OR (table_name = 'owner' AND record_id = ?)
                   OR JSON_EXTRACT(new_data, '$.revision_id') = ?
                   OR JSON_EXTRACT(new_data, '$.owner_id') = ?
                ORDER BY changed_at DESC
                LIMIT 1
            ");
            $history_check->execute([$rev['owner_id'], $rev['owner_id'], $rev['id'], $rev['owner_id']]);
            $history_entry = $history_check->fetch();
            
            if ($history_entry) {
                $has_history = "✅ Yes";
                $history_id = $history_entry['id'];
                $table_name = $history_entry['table_name'];
                $record_id = $history_entry['record_id'];
            } else {
                $has_history = "❌ No";
                $history_id = "N/A";
                $table_name = "N/A";
                $record_id = "N/A";
            }
            
            echo "<tr>";
            echo "<td>{$rev['id']}</td>";
            echo "<td>{$rev['owner_id']}</td>";
            echo "<td>" . htmlspecialchars(substr($rev['revision_reason'], 0, 40)) . "...</td>";
            echo "<td>{$rev['processed_at']}</td>";
            echo "<td>$has_history</td>";
            echo "<td>$history_id</td>";
            echo "</tr>";
            
            if ($history_entry) {
                echo "<tr style='background-color: #f0f8ff;'>";
                echo "<td colspan='6'>";
                echo "<strong>History Details:</strong> Table: $table_name, Record ID: $record_id<br>";
                echo "<strong>Summary:</strong> " . htmlspecialchars(substr($history_entry['change_summary'], 0, 100)) . "...<br>";
                echo "<strong>Created:</strong> {$history_entry['changed_at']}";
                echo "</td>";
                echo "</tr>";
            }
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No approved revisions found</p>";
    }
    
    // Test 4: Show all revision history entries
    echo "<h2>3. All Revision History Entries</h2>";
    $all_history = $pdo->query("
        SELECT id, table_name, record_id, action_type, change_summary, 
               changed_by_name, changed_at, reason
        FROM revision_history 
        ORDER BY changed_at DESC 
        LIMIT 20
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    if ($all_history) {
        echo "<p>Showing last 20 revision history entries:</p>";
        echo "<table border='1' cellpadding='8'>";
        echo "<tr><th>ID</th><th>Table</th><th>Record ID</th><th>Action</th><th>Summary</th><th>Changed By</th><th>Date</th></tr>";
        
        foreach ($all_history as $entry) {
            echo "<tr>";
            echo "<td>{$entry['id']}</td>";
            echo "<td>{$entry['table_name']}</td>";
            echo "<td>{$entry['record_id']}</td>";
            echo "<td>{$entry['action_type']}</td>";
            echo "<td>" . htmlspecialchars(substr($entry['change_summary'], 0, 50)) . "...</td>";
            echo "<td>{$entry['changed_by_name']}</td>";
            echo "<td>{$entry['changed_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No revision history entries found</p>";
    }
    
    // Test 5: Test manual insert
    echo "<h2>4. Test Manual Insert</h2>";
    try {
        $test_data = [
            'table_name' => 'test',
            'record_id' => 999999,
            'action_type' => 'UPDATE',
            'old_data' => json_encode(['test' => 'old_value']),
            'new_data' => json_encode(['test' => 'new_value']),
            'change_summary' => 'Test revision history entry - ' . date('Y-m-d H:i:s'),
            'changed_by' => 1,
            'changed_by_name' => 'Test User',
            'reason' => 'Testing revision history functionality',
            'is_current' => 1
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO revision_history 
            (table_name, record_id, action_type, old_data, new_data, change_summary, 
             changed_by, changed_by_name, reason, is_current)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([
            $test_data['table_name'],
            $test_data['record_id'],
            $test_data['action_type'],
            $test_data['old_data'],
            $test_data['new_data'],
            $test_data['change_summary'],
            $test_data['changed_by'],
            $test_data['changed_by_name'],
            $test_data['reason'],
            $test_data['is_current']
        ]);
        
        if ($result) {
            $inserted_id = $pdo->lastInsertId();
            echo "<p style='color: green;'>✅ Test entry inserted successfully with ID: $inserted_id</p>";
        } else {
            echo "<p style='color: red;'>❌ Test insert failed</p>";
            echo "<p>Error info: " . print_r($stmt->errorInfo(), true) . "</p>";
        }
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Test insert error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    // Test 6: Check if there are any pending revisions to test with
    echo "<h2>5. Pending Revisions Available</h2>";
    $pending_count = $pdo->query("SELECT COUNT(*) as total FROM pending_revisions WHERE status = 'pending'")->fetch();
    echo "<p>Pending revisions available for testing: <strong>{$pending_count['total']}</strong></p>";
    
    if ($pending_count['total'] > 0) {
        echo "<p style='color: green;'>✅ You have pending revisions available to test the approval process!</p>";
        echo "<p><a href='pending_revisions.php' class='btn btn-primary'>Go to Pending Revisions</a></p>";
    } else {
        echo "<p style='color: orange;'>⚠️ No pending revisions available. You need to create a new revision to test the approval process.</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p>";
echo "<a href='pending_revisions.php'>← Pending Revisions</a> | ";
echo "<a href='revision_history.php'>→ Revision History</a> | ";
echo "<a href='test_approval.php'>→ Test Approval</a>";
echo "</p>";
?>
