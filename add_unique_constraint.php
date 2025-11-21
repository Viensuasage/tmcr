<?php
/**
 * Add unique constraint to prevent duplicate pending revisions
 */

require_once 'db_connect.php';

echo "<h2>Adding Unique Constraint to Prevent Duplicates</h2>";

try {
    // First, let's see the current table structure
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
    
    // Check for existing indexes
    $indexes = $pdo->query("SHOW INDEX FROM pending_revisions");
    $index_list = $indexes->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Existing Indexes:</h3>";
    if (empty($index_list)) {
        echo "<p>No indexes found.</p>";
    } else {
        echo "<ul>";
        foreach ($index_list as $idx) {
            echo "<li>" . htmlspecialchars($idx['Key_name']) . " on " . htmlspecialchars($idx['Column_name']) . "</li>";
        }
        echo "</ul>";
    }
    
    // Add unique constraint to prevent duplicate pending revisions from same property owner
    echo "<h3>Adding Unique Constraint:</h3>";
    
    try {
        // First, clean up any existing duplicates
        $cleanup = $pdo->prepare("
            DELETE pr1 FROM pending_revisions pr1
            INNER JOIN pending_revisions pr2 
            WHERE pr1.id > pr2.id 
            AND pr1.property_owner_id = pr2.property_owner_id 
            AND pr1.status = 'pending' 
            AND pr2.status = 'pending'
        ");
        $cleanup->execute();
        $deleted = $cleanup->rowCount();
        echo "<p>Cleaned up $deleted duplicate records.</p>";
        
        // Add unique constraint
        $pdo->exec("ALTER TABLE pending_revisions ADD UNIQUE KEY unique_pending_per_owner (property_owner_id, status)");
        echo "<p style='color: green;'>✅ Unique constraint added successfully!</p>";
        echo "<p>This will prevent duplicate pending revisions from the same property owner.</p>";
        
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "<p style='color: orange;'>⚠️ Unique constraint already exists.</p>";
        } else {
            echo "<p style='color: red;'>❌ Error adding unique constraint: " . $e->getMessage() . "</p>";
        }
    }
    
    // Show final table structure
    $final_indexes = $pdo->query("SHOW INDEX FROM pending_revisions");
    $final_index_list = $final_indexes->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Final Indexes:</h3>";
    if (empty($final_index_list)) {
        echo "<p>No indexes found.</p>";
    } else {
        echo "<ul>";
        foreach ($final_index_list as $idx) {
            echo "<li>" . htmlspecialchars($idx['Key_name']) . " on " . htmlspecialchars($idx['Column_name']) . "</li>";
        }
        echo "</ul>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<style>
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>
