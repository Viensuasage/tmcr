<?php
require 'db_connect.php';

echo "<h2>Verify Pending Revisions in Database</h2>";
echo "<hr>";

// Check actual pending revisions in database
$stmt = $pdo->query("
    SELECT id, owner_id, property_owner_id, revision_reason, new_property_kind, 
           new_unit_value, status, created_at 
    FROM pending_revisions 
    WHERE status = 'pending'
    ORDER BY id
");
$pending = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Total Pending Revisions in Database: " . count($pending) . "</h3>";

if (count($pending) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background: #007bff; color: white;'>";
    echo "<th>ID</th>";
    echo "<th>Owner ID</th>";
    echo "<th>Property Owner ID</th>";
    echo "<th>New Property Kind</th>";
    echo "<th>New Unit Value</th>";
    echo "<th>Created At</th>";
    echo "</tr>";
    
    foreach ($pending as $rev) {
        echo "<tr>";
        echo "<td style='padding: 10px;'><strong>" . $rev['id'] . "</strong></td>";
        echo "<td>" . $rev['owner_id'] . "</td>";
        echo "<td>" . ($rev['property_owner_id'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($rev['new_property_kind'] ?? 'NULL') . "</td>";
        echo "<td style='background: #ffffcc;'><strong>₱" . number_format($rev['new_unit_value'], 2) . "</strong></td>";
        echo "<td>" . $rev['created_at'] . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p>No pending revisions found!</p>";
}

echo "<hr>";

// Now check what the query in pending_revisions.php returns
echo "<h3>Simulating pending_revisions.php Query:</h3>";
$test_stmt = $pdo->prepare("
    SELECT pr.* 
    FROM pending_revisions pr
    WHERE pr.status = 'pending'
    ORDER BY pr.created_at DESC
");
$test_stmt->execute();
$test_revisions = $test_stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<p><strong>Query returned " . count($test_revisions) . " revision(s)</strong></p>";

if (count($test_revisions) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background: #28a745; color: white;'>";
    echo "<th>ID</th>";
    echo "<th>Owner ID</th>";
    echo "<th>Created At</th>";
    echo "</tr>";
    
    foreach ($test_revisions as $rev) {
        echo "<tr>";
        echo "<td><strong>" . $rev['id'] . "</strong></td>";
        echo "<td>" . $rev['owner_id'] . "</td>";
        echo "<td>" . $rev['created_at'] . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
}

echo "<hr>";
echo "<p><strong>Conclusion:</strong></p>";
if (count($pending) == count($test_revisions)) {
    echo "<p style='color: green;'>✅ Query is correct - returning all pending revisions</p>";
    echo "<p>If you only see 1 card on the page, try <strong>scrolling down</strong> or <strong>hard refresh (Ctrl+Shift+R)</strong></p>";
} else {
    echo "<p style='color: red;'>❌ Query issue - database has " . count($pending) . " but query returns " . count($test_revisions) . "</p>";
}
?>

