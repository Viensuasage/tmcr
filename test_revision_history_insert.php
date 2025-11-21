<?php
/**
 * Test script to manually insert a revision history entry and see if it works
 */

require 'db_connect.php';

echo "<h1>🧪 Test Revision History Insert</h1>";

// Test 1: Check if table exists and is accessible
echo "<h2>1. Table Check</h2>";
try {
    $check = $pdo->query("SHOW TABLES LIKE 'revision_history'");
    $exists = $check->rowCount() > 0;
    
    if ($exists) {
        echo "<p style='color: green;'>✅ revision_history table EXISTS</p>";
        
        // Get current count
        $count = $pdo->query("SELECT COUNT(*) as total FROM revision_history")->fetch();
        echo "<p>Current entries: <strong>{$count['total']}</strong></p>";
        
    } else {
        echo "<p style='color: red;'>❌ revision_history table DOES NOT EXIST</p>";
        
        // Create the table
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
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test 2: Try to insert a test entry
echo "<h2>2. Test Insert</h2>";
try {
    $test_data = [
        'table_name' => 'property',
        'record_id' => 999,
        'action_type' => 'UPDATE',
        'old_data' => json_encode(['test' => 'old_value']),
        'new_data' => json_encode(['test' => 'new_value']),
        'change_summary' => 'Test revision history entry',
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
        echo "<p style='color: red;'>❌ Insert failed</p>";
        echo "<p>Error info: " . print_r($stmt->errorInfo(), true) . "</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Insert error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Error code: " . $e->getCode() . "</p>";
}

// Test 3: Check if entry was actually inserted
echo "<h2>3. Verification</h2>";
try {
    $count_after = $pdo->query("SELECT COUNT(*) as total FROM revision_history")->fetch();
    echo "<p>Entries after insert: <strong>{$count_after['total']}</strong></p>";
    
    if ($count_after['total'] > $count['total']) {
        echo "<p style='color: green;'>✅ Entry was successfully inserted!</p>";
        
        // Show the latest entry
        $latest = $pdo->query("SELECT * FROM revision_history ORDER BY id DESC LIMIT 1")->fetch();
        echo "<h3>Latest Entry:</h3>";
        echo "<table border='1' cellpadding='5'>";
        foreach ($latest as $key => $value) {
            echo "<tr><td><strong>$key</strong></td><td>" . htmlspecialchars($value) . "</td></tr>";
        }
        echo "</table>";
        
    } else {
        echo "<p style='color: red;'>❌ Entry was not inserted!</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Verification error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test 4: Check recent approvals
echo "<h2>4. Recent Approvals Check</h2>";
try {
    $recent_approved = $pdo->query("
        SELECT id, owner_id, status, revision_reason, processed_at 
        FROM pending_revisions 
        WHERE status = 'approved' 
        ORDER BY processed_at DESC 
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    if ($recent_approved) {
        echo "<p>Recent approved revisions:</p>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Owner ID</th><th>Reason</th><th>Processed At</th><th>Has History Entry?</th></tr>";
        
        foreach ($recent_approved as $rev) {
            // Check if there's a corresponding revision history entry
            $history_check = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM revision_history 
                WHERE (table_name = 'property' AND record_id = ?) 
                   OR (table_name = 'owner' AND record_id = ?)
                   OR (table_name = 'pending_revisions' AND record_id = ?)
            ");
            $history_check->execute([$rev['owner_id'], $rev['owner_id'], $rev['id']]);
            $history_count = $history_check->fetch()['count'];
            
            $has_history = $history_count > 0 ? '✅ Yes' : '❌ No';
            
            echo "<tr>";
            echo "<td>{$rev['id']}</td>";
            echo "<td>{$rev['owner_id']}</td>";
            echo "<td>" . htmlspecialchars(substr($rev['revision_reason'], 0, 30)) . "...</td>";
            echo "<td>{$rev['processed_at']}</td>";
            echo "<td>$has_history</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No recent approved revisions found</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><a href='pending_revisions.php'>← Back to Pending Revisions</a> | <a href='test_revision_history.php'>→ Check Revision History</a></p>";
?>
