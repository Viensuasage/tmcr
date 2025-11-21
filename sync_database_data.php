<?php
require 'db_connect.php';

echo "<h2>Sync Database Data</h2>";

try {
    // 1. Check current data
    echo "<h3>1. Current Data Status:</h3>";
    
    $owner_count = $pdo->query("SELECT COUNT(*) FROM owner")->fetchColumn();
    $property_count = $pdo->query("SELECT COUNT(*) FROM property")->fetchColumn();
    
    echo "<p><strong>Owners:</strong> $owner_count</p>";
    echo "<p><strong>Properties:</strong> $property_count</p>";
    
    // 2. Check for owners without properties
    echo "<h3>2. Owners Without Properties:</h3>";
    $no_prop_stmt = $pdo->query("
        SELECT o.owner_id, o.Fname, o.Mname, o.Lname
        FROM owner o
        LEFT JOIN property p ON o.owner_id = p.owner_id
        WHERE p.property_id IS NULL
        LIMIT 10
    ");
    $no_prop_owners = $no_prop_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($no_prop_owners) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Owner ID</th><th>Name</th></tr>";
        foreach ($no_prop_owners as $owner) {
            $name = trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ?? ''));
            echo "<tr><td>" . $owner['owner_id'] . "</td><td>$name</td></tr>";
        }
        echo "</table>";
        echo "<p style='color: orange;'>⚠️ These owners have no properties in the database.</p>";
    } else {
        echo "<p style='color: green;'>✅ All owners have properties.</p>";
    }
    
    // 3. Check for properties without owners
    echo "<h3>3. Properties Without Valid Owners:</h3>";
    $no_owner_stmt = $pdo->query("
        SELECT p.property_id, p.owner_id, p.TDN, p.PIN
        FROM property p
        LEFT JOIN owner o ON p.owner_id = o.owner_id
        WHERE o.owner_id IS NULL
        LIMIT 10
    ");
    $no_owner_props = $no_owner_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($no_owner_props) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Property ID</th><th>Owner ID</th><th>TDN</th><th>PIN</th></tr>";
        foreach ($no_owner_props as $prop) {
            echo "<tr><td>" . $prop['property_id'] . "</td><td>" . $prop['owner_id'] . "</td><td>" . $prop['TDN'] . "</td><td>" . $prop['PIN'] . "</td></tr>";
        }
        echo "</table>";
        echo "<p style='color: orange;'>⚠️ These properties have invalid owner_id references.</p>";
    } else {
        echo "<p style='color: green;'>✅ All properties have valid owners.</p>";
    }
    
    // 4. Show sample data
    echo "<h3>4. Sample Data:</h3>";
    
    // Sample owners
    echo "<h4>Sample Owners:</h4>";
    $sample_owners = $pdo->query("SELECT owner_id, Fname, Mname, Lname FROM owner ORDER BY owner_id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Owner ID</th><th>Name</th></tr>";
    foreach ($sample_owners as $owner) {
        $name = trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . ($owner['Mname'] ?? ''));
        echo "<tr><td>" . $owner['owner_id'] . "</td><td>$name</td></tr>";
    }
    echo "</table>";
    
    // Sample properties
    echo "<h4>Sample Properties:</h4>";
    $sample_props = $pdo->query("SELECT property_id, owner_id, TDN, PIN, Classification FROM property ORDER BY property_id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Property ID</th><th>Owner ID</th><th>TDN</th><th>PIN</th><th>Classification</th></tr>";
    foreach ($sample_props as $prop) {
        echo "<tr><td>" . $prop['property_id'] . "</td><td>" . $prop['owner_id'] . "</td><td>" . $prop['TDN'] . "</td><td>" . $prop['PIN'] . "</td><td>" . $prop['Classification'] . "</td></tr>";
    }
    echo "</table>";
    
    // 5. Test specific owners
    echo "<h3>5. Test Specific Owners:</h3>";
    $test_owners = ['May', 'Jake', 'odelmo', 'Vivien'];
    
    foreach ($test_owners as $test_name) {
        $test_stmt = $pdo->prepare("
            SELECT o.owner_id, o.Fname, o.Mname, o.Lname, COUNT(p.property_id) as prop_count
            FROM owner o
            LEFT JOIN property p ON o.owner_id = p.owner_id
            WHERE o.Fname LIKE ? OR o.Lname LIKE ? OR o.Mname LIKE ?
            GROUP BY o.owner_id, o.Fname, o.Mname, o.Lname
            LIMIT 3
        ");
        $test_stmt->execute(["%$test_name%", "%$test_name%", "%$test_name%"]);
        $test_results = $test_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($test_results) > 0) {
            echo "<h5>Found owners with '$test_name':</h5>";
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>Owner ID</th><th>Name</th><th>Properties</th></tr>";
            foreach ($test_results as $result) {
                $name = trim($result['Lname'] . ', ' . $result['Fname'] . ' ' . ($result['Mname'] ?? ''));
                echo "<tr><td>" . $result['owner_id'] . "</td><td>$name</td><td>" . $result['prop_count'] . "</td></tr>";
            }
            echo "</table>";
        }
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database Error: " . $e->getMessage() . "</p>";
}
?>
