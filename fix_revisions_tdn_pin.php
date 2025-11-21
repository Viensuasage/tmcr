<?php
require 'db_connect.php';

echo "<h2>Fix Existing Revisions - Add TDN/PIN</h2>";
echo "<hr>";

// Add tdn and pin columns if they don't exist
try {
    $pdo->exec("ALTER TABLE pending_revisions ADD COLUMN tdn VARCHAR(50)");
    echo "<p>✅ Added TDN column</p>";
} catch (PDOException $e) {
    echo "<p style='color: orange;'>⚠️ TDN column: " . $e->getMessage() . "</p>";
}

try {
    $pdo->exec("ALTER TABLE pending_revisions ADD COLUMN pin VARCHAR(50)");
    echo "<p>✅ Added PIN column</p>";
} catch (PDOException $e) {
    echo "<p style='color: orange;'>⚠️ PIN column: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>Manual Update Required</h3>";
echo "<p>Since the revisions were submitted for 2 different properties, you need to manually assign the correct TDN/PIN to each revision.</p>";

// Get pending revisions
$revisions = $pdo->query("SELECT id, owner_id, new_unit_value, created_at FROM pending_revisions WHERE status='pending' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

echo "<h4>Current Pending Revisions:</h4>";
echo "<table border='1' style='border-collapse: collapse; margin: 20px 0;'>";
echo "<tr><th>Revision ID</th><th>Owner ID</th><th>Unit Value</th><th>Created At</th><th>Action</th></tr>";

foreach ($revisions as $rev) {
    echo "<tr>";
    echo "<td><strong>#" . $rev['id'] . "</strong></td>";
    echo "<td>" . $rev['owner_id'] . "</td>";
    echo "<td>₱" . number_format($rev['new_unit_value'], 2) . "</td>";
    echo "<td>" . $rev['created_at'] . "</td>";
    echo "<td>";
    echo "<form method='POST' style='display: inline-block; margin-right: 10px;'>";
    echo "<input type='hidden' name='revision_id' value='" . $rev['id'] . "'>";
    echo "<input type='text' name='tdn' placeholder='Enter TDN' style='width: 150px;' required>";
    echo "<input type='text' name='pin' placeholder='Enter PIN' style='width: 150px;' required>";
    echo "<button type='submit' style='background: #28a745; color: white; border: none; padding: 5px 10px; cursor: pointer;'>Update</button>";
    echo "</form>";
    echo "</td>";
    echo "</tr>";
}

echo "</table>";

// Handle form submission
if (isset($_POST['revision_id']) && isset($_POST['tdn']) && isset($_POST['pin'])) {
    $revision_id = $_POST['revision_id'];
    $tdn = $_POST['tdn'];
    $pin = $_POST['pin'];
    
    $update = $pdo->prepare("UPDATE pending_revisions SET tdn = ?, pin = ? WHERE id = ?");
    $update->execute([$tdn, $pin, $revision_id]);
    
    echo "<div style='background: #ccffcc; padding: 15px; margin: 20px 0; border: 2px solid green;'>";
    echo "<h3>✅ Revision #$revision_id Updated!</h3>";
    echo "<p>TDN: $tdn | PIN: $pin</p>";
    echo "<p><a href='pending_revisions.php'>View Pending Revisions</a></p>";
    echo "</div>";
    
    // Reload the page to show updated data
    echo "<script>setTimeout(() => window.location.reload(), 2000);</script>";
}

echo "<hr>";
echo "<h4>Instructions:</h4>";
echo "<ol>";
echo "<li>For each revision, enter the correct TDN and PIN of the property being revised</li>";
echo "<li>Revision #3 (₱400,000) should get its property's TDN/PIN</li>";
echo "<li>Revision #4 (₱5,000) should get its property's TDN/PIN</li>";
echo "<li>After updating both, go to <a href='pending_revisions.php'>Pending Revisions</a> to see them displayed correctly!</li>";
echo "</ol>";
?>

