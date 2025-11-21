<?php
require_once 'db_connect.php';

echo "<h2>🔧 Fix Property-Owner Link</h2>";

$property_id = $_GET['property_id'] ?? null;
$owner_id = $_GET['owner_id'] ?? null;

if (!$property_id || !$owner_id) {
    echo "<p style='color: red;'>Missing property_id or owner_id parameters.</p>";
    exit;
}

try {
    // Get current property details
    $sql = "SELECT * FROM property WHERE Property_ID = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$property_id]);
    $property = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$property) {
        echo "<p style='color: red;'>Property ID {$property_id} not found.</p>";
        exit;
    }
    
    // Get new owner details
    $sql = "SELECT * FROM owner WHERE owner_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$owner_id]);
    $owner = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$owner) {
        echo "<p style='color: red;'>Owner ID {$owner_id} not found.</p>";
        exit;
    }
    
    echo "<h3>📋 Current Property Details:</h3>";
    echo "<p><strong>Property ID:</strong> {$property['Property_ID']}</p>";
    echo "<p><strong>Current Owner ID:</strong> {$property['owner_id']}</p>";
    echo "<p><strong>PIN:</strong> {$property['PIN']}</p>";
    
    echo "<h3>👤 New Owner Details:</h3>";
    echo "<p><strong>Owner ID:</strong> {$owner['owner_id']}</p>";
    echo "<p><strong>TDN:</strong> {$owner['TDN']}</p>";
    echo "<p><strong>Name:</strong> {$owner['Fname']} {$owner['Lname']}</p>";
    
    // Update the property owner link
    $sql = "UPDATE property SET owner_id = ? WHERE Property_ID = ?";
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([$owner_id, $property_id]);
    
    if ($result) {
        echo "<h3>✅ Success!</h3>";
        echo "<p><strong>Property ID {$property_id} has been linked to Owner ID {$owner_id}.</strong></p>";
        echo "<p>Assessment ID 2 should now appear in Tax Declaration Management.</p>";
        echo "<p><a href='tax_declaration_management.php' style='color: blue;'>Check Tax Declaration Management</a></p>";
        echo "<p><a href='detailed_debug_assessments.php' style='color: blue;'>Re-run Diagnostic</a></p>";
    } else {
        echo "<p style='color: red;'>Failed to update property owner link.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
