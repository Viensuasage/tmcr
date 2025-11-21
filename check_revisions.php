<?php
require 'db_connect.php';

echo "Current revisions in database:\n\n";

$stmt = $pdo->query("SELECT COUNT(*) as count FROM revision_history");
$count = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Total revisions: {$count['count']}\n\n";

$stmt = $pdo->query("SELECT id, table_name, record_id, action_type, change_summary, changed_at, changed_by_name FROM revision_history ORDER BY changed_at DESC LIMIT 5");
$revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($revisions) > 0) {
    echo "Latest revisions:\n";
    foreach ($revisions as $rev) {
        echo "ID: {$rev['id']}, Table: {$rev['table_name']}, Record: {$rev['record_id']}, Action: {$rev['action_type']}\n";
        echo "Summary: {$rev['change_summary']}\n";
        echo "Changed by: {$rev['changed_by_name']}, At: {$rev['changed_at']}\n";
        echo "---\n";
    }
} else {
    echo "No revisions found.\n";
}
?>
