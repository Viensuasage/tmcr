<?php
require_once 'db_connect.php';

echo "<h2>🔍 Check Owner ID 8 - Missing TDN Issue</h2>";

try {
    // Check if owner ID 8 exists
    $sql = "SELECT * FROM owner WHERE owner_id = 8";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $owner = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($owner) {
        echo "<h3>✅ Owner ID 8 Found:</h3>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        foreach ($owner as $field => $value) {
            echo "<tr><td>{$field}</td><td>" . ($value ?: '<em>empty</em>') . "</td></tr>";
        }
        echo "</table>";
        
        if (empty($owner['TDN'])) {
            echo "<p><strong>❌ Issue: Owner ID 8 has no TDN!</strong></p>";
            echo "<p>This is why Assessment ID 2 (Property ID 11) doesn't appear in tax declaration management.</p>";
        }
    } else {
        echo "<p><strong>❌ Owner ID 8 does not exist!</strong></p>";
        echo "<p>This is a serious data integrity issue.</p>";
    }
    
    // Check what property ID 11 looks like
    echo "<h3>🔍 Property ID 11 Details:</h3>";
    $sql = "SELECT * FROM property WHERE Property_ID = 11";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $property = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($property) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        foreach ($property as $field => $value) {
            echo "<tr><td>{$field}</td><td>" . ($value ?: '<em>empty</em>') . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p><strong>❌ Property ID 11 does not exist!</strong></p>";
    }
    
    // Check if there are any other owners we can link this property to
    echo "<h3>🔍 Available Owners for Property ID 11:</h3>";
    $sql = "SELECT owner_id, TDN, Fname, Lname FROM owner WHERE TDN IS NOT NULL AND TDN != '' ORDER BY owner_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $owners = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Available owners with valid TDN:</strong></p>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Owner ID</th><th>TDN</th><th>Name</th><th>Action</th></tr>";
    foreach ($owners as $owner) {
        echo "<tr>";
        echo "<td>{$owner['owner_id']}</td>";
        echo "<td>{$owner['TDN']}</td>";
        echo "<td>{$owner['Fname']} {$owner['Lname']}</td>";
        echo "<td><a href='fix_property_owner_link.php?property_id=11&owner_id={$owner['owner_id']}' style='color: blue;'>Link Property 11 to this Owner</a></td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>