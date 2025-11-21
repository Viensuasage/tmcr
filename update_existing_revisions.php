<?php
require 'db_connect.php';

echo "<h2>Update Existing Revisions with TDN/PIN</h2>";
echo "<hr>";

// Add tdn and pin columns if they don't exist
try {
    $pdo->exec("ALTER TABLE pending_revisions ADD COLUMN tdn VARCHAR(50)");
    echo "<p>✅ Added TDN column</p>";
} catch (PDOException $e) {
    echo "<p>TDN column already exists or error: " . $e->getMessage() . "</p>";
}

try {
    $pdo->exec("ALTER TABLE pending_revisions ADD COLUMN pin VARCHAR(50)");
    echo "<p>✅ Added PIN column</p>";
} catch (PDOException $e) {
    echo "<p>PIN column already exists or error: " . $e->getMessage() . "</p>";
}

echo "<hr>";

// Get all pending revisions
$stmt = $pdo->query("SELECT id, owner_id FROM pending_revisions WHERE status='pending'");
$revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Updating " . count($revisions) . " pending revisions...</h3>";

foreach ($revisions as $rev) {
    // Get the owner's TDN and PIN
    $owner_stmt = $pdo->prepare("SELECT TDN, PIN FROM owner WHERE Owner_ID = ?");
    $owner_stmt->execute([$rev['owner_id']]);
    $owner_data = $owner_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($owner_data) {
        // Update the revision with TDN and PIN
        $update_stmt = $pdo->prepare("UPDATE pending_revisions SET tdn = ?, pin = ? WHERE id = ?");
        $update_stmt->execute([$owner_data['TDN'], $owner_data['PIN'], $rev['id']]);
        
        echo "<p>✅ Updated Revision #{$rev['id']} with TDN: {$owner_data['TDN']}, PIN: {$owner_data['PIN']}</p>";
    } else {
        echo "<p>❌ No owner data found for Revision #{$rev['id']}</p>";
    }
}

echo "<hr>";
echo "<div style='background: #ccffcc; padding: 20px; border: 3px solid green;'>";
echo "<h2>✅ Update Complete!</h2>";
echo "<p>All pending revisions now have TDN and PIN stored.</p>";
echo "<p><strong>Next step:</strong> Go to <a href='pending_revisions.php'>Pending Revisions</a> and you should see both revisions with their unique TDN/PIN!</p>";
echo "</div>";
?>

