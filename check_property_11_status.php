<?php
require_once 'db_connect.php';

echo "<h2>🔍 Check Property ID 11 Status</h2>";

try {
    // Check current property 11 details
    $sql = "SELECT * FROM property WHERE Property_ID = 11";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $property = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($property) {
        echo "<h3>📋 Property ID 11 Current Status:</h3>";
        echo "<p><strong>Property ID:</strong> {$property['Property_ID']}</p>";
        echo "<p><strong>Current Owner ID:</strong> {$property['owner_id']}</p>";
        echo "<p><strong>PIN:</strong> {$property['PIN']}</p>";
        echo "<p><strong>TDN:</strong> {$property['TDN']}</p>";
        
        // Check if the owner exists and has TDN
        if ($property['owner_id']) {
            $sql = "SELECT * FROM owner WHERE owner_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$property['owner_id']]);
            $owner = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($owner) {
                echo "<h3>👤 Current Owner Details:</h3>";
                echo "<p><strong>Owner ID:</strong> {$owner['owner_id']}</p>";
                echo "<p><strong>TDN:</strong> " . ($owner['TDN'] ?: '<em>empty</em>') . "</p>";
                echo "<p><strong>Name:</strong> {$owner['Fname']} {$owner['Lname']}</p>";
                
                if (empty($owner['TDN'])) {
                    echo "<p style='color: red;'><strong>❌ Owner has no TDN - this is the problem!</strong></p>";
                } else {
                    echo "<p style='color: green;'><strong>✅ Owner has TDN - should work!</strong></p>";
                }
            } else {
                echo "<p style='color: red;'><strong>❌ Owner ID {$property['owner_id']} does not exist!</strong></p>";
            }
        }
    } else {
        echo "<p style='color: red;'>Property ID 11 not found.</p>";
    }
    
    // Test the tax declaration query for this specific property
    echo "<h3>🧪 Test Tax Declaration Query for Property 11:</h3>";
    $sql = "SELECT 
        o.owner_id,
        o.TDN,
        o.Barangay,
        CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as primary_owner,
        COUNT(DISTINCT p.Property_ID) as property_count,
        SUM(COALESCE(a.Assessment_Value, 0)) as total_assessed_value,
        MAX(a.Effectivity_Date) as latest_assessment_date
    FROM owner o
    INNER JOIN property p ON p.owner_id = o.owner_id
    INNER JOIN assessment a ON p.Property_ID = a.Property_ID
    WHERE p.Property_ID = 11
    GROUP BY o.owner_id, o.TDN, o.Barangay";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'><strong>✅ Property 11 found in tax declaration query!</strong></p>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Owner ID</th><th>TDN</th><th>Primary Owner</th><th>Property Count</th><th>Total Value</th></tr>";
        echo "<tr>";
        echo "<td>{$result['owner_id']}</td>";
        echo "<td>{$result['TDN']}</td>";
        echo "<td>{$result['primary_owner']}</td>";
        echo "<td>{$result['property_count']}</td>";
        echo "<td>₱" . number_format($result['total_assessed_value'], 2) . "</td>";
        echo "</tr>";
        echo "</table>";
    } else {
        echo "<p style='color: red;'><strong>❌ Property 11 NOT found in tax declaration query!</strong></p>";
        echo "<p>This means the property-owner link is still broken.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
