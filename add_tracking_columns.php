<?php
/**
 * Add submission tracking columns to pending_revisions table
 */

require_once 'db_connect.php';

echo "<h2>Adding Submission Tracking Columns</h2>";

try {
    // Check current table structure
    $describe = $pdo->query("DESCRIBE pending_revisions");
    $columns = $describe->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Current Table Structure:</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($col['Extra']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if columns already exist
    $has_submission_id = false;
    $has_submission_timestamp = false;
    
    foreach ($columns as $col) {
        if ($col['Field'] === 'submission_id') {
            $has_submission_id = true;
        }
        if ($col['Field'] === 'submission_timestamp') {
            $has_submission_timestamp = true;
        }
    }
    
    echo "<h3>Adding Tracking Columns:</h3>";
    
    // Add submission_id column
    if (!$has_submission_id) {
        try {
            $pdo->exec("ALTER TABLE pending_revisions ADD COLUMN submission_id VARCHAR(50) NULL");
            echo "<p style='color: green;'>✅ Added submission_id column</p>";
        } catch (PDOException $e) {
            echo "<p style='color: red;'>❌ Error adding submission_id: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ submission_id column already exists</p>";
    }
    
    // Add submission_timestamp column
    if (!$has_submission_timestamp) {
        try {
            $pdo->exec("ALTER TABLE pending_revisions ADD COLUMN submission_timestamp DECIMAL(20,6) NULL");
            echo "<p style='color: green;'>✅ Added submission_timestamp column</p>";
        } catch (PDOException $e) {
            echo "<p style='color: red;'>❌ Error adding submission_timestamp: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ submission_timestamp column already exists</p>";
    }
    
    // Show final table structure
    echo "<h3>Final Table Structure:</h3>";
    $final_describe = $pdo->query("DESCRIBE pending_revisions");
    $final_columns = $final_describe->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($final_columns as $col) {
        $highlight = ($col['Field'] === 'submission_id' || $col['Field'] === 'submission_timestamp') ? 'background-color: #d4edda;' : '';
        echo "<tr style='$highlight'>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($col['Extra']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test the tracking script
    echo "<h3>Testing Tracking Script:</h3>";
    echo "<p><a href='debug_submission_tracking.php' target='_blank'>Click here to test the tracking script</a></p>";
    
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
