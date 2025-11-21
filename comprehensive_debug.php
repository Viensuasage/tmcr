<?php
require 'db_connect.php';

echo "<h2>Comprehensive Debug - Property Count Issue</h2>";

try {
    // 1. Check all owners and their property counts
    echo "<h3>1. All Owners with Property Counts:</h3>";
    $all_owners_stmt = $pdo->prepare("
        SELECT o.owner_id, o.Fname, o.Mname, o.Lname, 
               COUNT(p.property_id) as property_count
        FROM owner o
        LEFT JOIN property p ON o.owner_id = p.owner_id
        GROUP BY o.owner_id, o.Fname, o.Mname, o.Lname
        ORDER BY o.owner_id DESC
        LIMIT 20
    ");
    $all_owners_stmt->execute();
    $all_owners = $all_owners_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Owner ID</th><th>Name</th><th>Property Count</th><th>Test API</th></tr>";
    
    foreach ($all_owners as $owner) {
        $name = trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ?? ''));
        echo "<tr>";
        echo "<td>" . $owner['owner_id'] . "</td>";
        echo "<td>" . $name . "</td>";
        echo "<td>" . $owner['property_count'] . "</td>";
        echo "<td><a href='get_owner_properties.php?owner_id=" . $owner['owner_id'] . "' target='_blank'>Test API</a></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 2. Specifically check for "odelmo, Vivien pedilo"
    echo "<h3>2. Search for 'odelmo, Vivien pedilo':</h3>";
    $search_stmt = $pdo->prepare("
        SELECT owner_id, Fname, Mname, Lname 
        FROM owner 
        WHERE CONCAT(Lname, ', ', Fname, ' ', COALESCE(Mname, '')) LIKE ?
        OR Fname LIKE ? OR Lname LIKE ? OR Mname LIKE ?
    ");
    $search_stmt->execute(['%odelmo%', '%odelmo%', '%odelmo%', '%odelmo%']);
    $odelmo_owners = $search_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($odelmo_owners) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Owner ID</th><th>Name</th><th>Properties</th><th>Test API</th></tr>";
        
        foreach ($odelmo_owners as $owner) {
            $owner_id = $owner['owner_id'];
            $name = trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ?? ''));
            
            // Count properties
            $prop_count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE owner_id = ?");
            $prop_count_stmt->execute([$owner_id]);
            $prop_count = $prop_count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            echo "<tr>";
            echo "<td>$owner_id</td>";
            echo "<td>$name</td>";
            echo "<td>$prop_count</td>";
            echo "<td><a href='get_owner_properties.php?owner_id=$owner_id' target='_blank'>Test API</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>No owners found with 'odelmo' in name!</p>";
    }
    
    // 3. Check for "Vivien" 
    echo "<h3>3. Search for 'Vivien':</h3>";
    $vivien_stmt = $pdo->prepare("
        SELECT owner_id, Fname, Mname, Lname 
        FROM owner 
        WHERE Fname LIKE ? OR Lname LIKE ? OR Mname LIKE ?
    ");
    $vivien_stmt->execute(['%Vivien%', '%Vivien%', '%Vivien%']);
    $vivien_owners = $vivien_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($vivien_owners) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Owner ID</th><th>Name</th><th>Properties</th><th>Test API</th></tr>";
        
        foreach ($vivien_owners as $owner) {
            $owner_id = $owner['owner_id'];
            $name = trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ?? ''));
            
            // Count properties
            $prop_count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property WHERE owner_id = ?");
            $prop_count_stmt->execute([$owner_id]);
            $prop_count = $prop_count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            echo "<tr>";
            echo "<td>$owner_id</td>";
            echo "<td>$name</td>";
            echo "<td>$prop_count</td>";
            echo "<td><a href='get_owner_properties.php?owner_id=$owner_id' target='_blank'>Test API</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>No owners found with 'Vivien' in name!</p>";
    }
    
    // 4. Test the owner management query
    echo "<h3>4. Test Owner Management Query:</h3>";
    $owner_mgmt_stmt = $pdo->prepare("
        SELECT 
            o1.owner_id,
            o1.Fname,
            o1.Mname,
            o1.Lname,
            COUNT(DISTINCT p.Property_ID) as property_count
        FROM owner o1
        LEFT JOIN pending_registrations pr ON (
            (o1.TDN IS NOT NULL AND o1.TDN != '' AND CONVERT(o1.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) OR
            (o1.TDN IS NULL OR o1.TDN = '') AND CONVERT(o1.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.fname USING utf8mb4) COLLATE utf8mb4_general_ci AND CONVERT(o1.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.lname USING utf8mb4) COLLATE utf8mb4_general_ci
        ) AND pr.status COLLATE utf8mb4_general_ci = 'approved'
        LEFT JOIN property p ON o1.owner_id = p.Owner_ID
        GROUP BY o1.owner_id, o1.Fname, o1.Mname, o1.Lname, o1.Address, o1.TDN, o1.PIN
        ORDER BY o1.owner_id DESC
        LIMIT 10
    ");
    $owner_mgmt_stmt->execute();
    $owner_mgmt_results = $owner_mgmt_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Owner ID</th><th>Name</th><th>Table Count</th><th>Test API</th></tr>";
    
    foreach ($owner_mgmt_results as $result) {
        $name = trim($result['Lname'] . ', ' . $result['Fname'] . ' ' . ($result['Mname'] ?? ''));
        echo "<tr>";
        echo "<td>" . $result['owner_id'] . "</td>";
        echo "<td>" . $name . "</td>";
        echo "<td>" . $result['property_count'] . "</td>";
        echo "<td><a href='get_owner_properties.php?owner_id=" . $result['owner_id'] . "' target='_blank'>Test API</a></td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>