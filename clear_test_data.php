<?php
require 'db_connect.php';

$pdo->exec("DELETE FROM revision_history");
echo "Test revisions cleared.\n";

// Reset auto-increment
$pdo->exec("ALTER TABLE revision_history AUTO_INCREMENT = 1");
echo "Auto-increment reset.\n";

$stmt = $pdo->query("SELECT COUNT(*) as count FROM revision_history");
$count = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Current count: {$count['count']}\n";
?>
