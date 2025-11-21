<?php
require 'db_connect.php';

echo "<h2>Check pending_revisions Table Constraints</h2>";
echo "<hr>";

// Check table structure
$stmt = $pdo->query("SHOW CREATE TABLE pending_revisions");
$result = $stmt->fetch(PDO::FETCH_ASSOC);

echo "<h3>Table Structure:</h3>";
echo "<pre>" . htmlspecialchars($result['Create Table']) . "</pre>";

echo "<hr>";

// Check for unique constraints
$stmt2 = $pdo->query("SHOW INDEX FROM pending_revisions WHERE Non_unique = 0");
$indexes = $stmt2->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>UNIQUE Constraints:</h3>";
if (count($indexes) > 0) {
    echo "<div style='background: #ffcccc; padding: 15px; border: 2px solid red;'>";
    echo "<h4>⚠️ UNIQUE CONSTRAINTS FOUND:</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Key Name</th><th>Column</th></tr>";
    foreach ($indexes as $idx) {
        if ($idx['Key_name'] != 'PRIMARY') {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($idx['Key_name']) . "</td>";
            echo "<td>" . htmlspecialchars($idx['Column_name']) . "</td>";
            echo "</tr>";
        }
    }
    echo "</table>";
    echo "<p><strong>These constraints prevent multiple revisions!</strong></p>";
    echo "</div>";
} else {
    echo "<div style='background: #ccffcc; padding: 15px; border: 2px solid green;'>";
    echo "<p>✅ No UNIQUE constraints found (only PRIMARY key on 'id')</p>";
    echo "</div>";
}

echo "<hr>";

// Count current pending revisions
$count = $pdo->query("SELECT COUNT(*) as cnt FROM pending_revisions WHERE status='pending'")->fetch(PDO::FETCH_ASSOC);
echo "<h3>Current Pending Revisions: " . $count['cnt'] . "</h3>";

// Show all pending revisions
$revisions = $pdo->query("SELECT id, property_owner_id, owner_id, tdn, pin, new_unit_value, created_at FROM pending_revisions WHERE status='pending' ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

if (count($revisions) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Prop Owner ID</th><th>Owner ID</th><th>TDN</th><th>PIN</th><th>Unit Value</th><th>Created At</th></tr>";
    foreach ($revisions as $rev) {
        echo "<tr>";
        echo "<td>" . $rev['id'] . "</td>";
        echo "<td>" . $rev['property_owner_id'] . "</td>";
        echo "<td>" . $rev['owner_id'] . "</td>";
        echo "<td>" . htmlspecialchars($rev['tdn'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($rev['pin'] ?? 'NULL') . "</td>";
        echo "<td>₱" . number_format($rev['new_unit_value'], 2) . "</td>";
        echo "<td>" . $rev['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}
?>

