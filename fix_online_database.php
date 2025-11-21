<?php
require 'db_connect.php';

echo "<h2>Fix Online Database Structure</h2>";

try {
    // 1. Check current property table structure
    echo "<h3>1. Current Property Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE property");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Column Name</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
    $existing_columns = [];
    foreach ($columns as $column) {
        $existing_columns[] = $column['Field'];
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 2. Check if we need to add missing columns
    $required_columns = [
        'property_id' => 'INT AUTO_INCREMENT PRIMARY KEY',
        'TDN' => 'VARCHAR(50)',
        'PIN' => 'VARCHAR(50)',
        'Lot_No' => 'VARCHAR(50)',
        'Title_No' => 'VARCHAR(50)',
        'Kind_of_Property' => 'VARCHAR(100)',
        'Classification' => 'VARCHAR(100)',
        'Area' => 'DECIMAL(10,2)',
        'owner_id' => 'INT'
    ];
    
    echo "<h3>2. Checking Required Columns:</h3>";
    $missing_columns = [];
    
    foreach ($required_columns as $col_name => $col_definition) {
        if (!in_array($col_name, $existing_columns)) {
            $missing_columns[$col_name] = $col_definition;
            echo "<p style='color: red;'>❌ Missing: $col_name</p>";
        } else {
            echo "<p style='color: green;'>✅ Found: $col_name</p>";
        }
    }
    
    // 3. Add missing columns if any
    if (!empty($missing_columns)) {
        echo "<h3>3. Adding Missing Columns:</h3>";
        
        foreach ($missing_columns as $col_name => $col_definition) {
            try {
                $alter_sql = "ALTER TABLE property ADD COLUMN $col_name $col_definition";
                $pdo->exec($alter_sql);
                echo "<p style='color: green;'>✅ Added: $col_name</p>";
            } catch (PDOException $e) {
                echo "<p style='color: red;'>❌ Failed to add $col_name: " . $e->getMessage() . "</p>";
            }
        }
    } else {
        echo "<h3>3. All Required Columns Exist ✅</h3>";
    }
    
    // 4. Check if there are any properties
    echo "<h3>4. Property Count Check:</h3>";
    $count_stmt = $pdo->query("SELECT COUNT(*) as count FROM property");
    $count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p><strong>Total Properties:</strong> $count</p>";
    
    if ($count == 0) {
        echo "<p style='color: red;'>⚠️ No properties found in database!</p>";
        echo "<p>This might be why the API returns 0 properties.</p>";
    }
    
    // 5. Check owner-property relationships
    echo "<h3>5. Owner-Property Relationships:</h3>";
    $rel_stmt = $pdo->query("
        SELECT o.owner_id, o.Fname, o.Mname, o.Lname, COUNT(p.property_id) as property_count
        FROM owner o
        LEFT JOIN property p ON o.owner_id = p.owner_id
        GROUP BY o.owner_id, o.Fname, o.Mname, o.Lname
        HAVING property_count > 0
        ORDER BY property_count DESC
        LIMIT 10
    ");
    $relationships = $rel_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($relationships) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Owner ID</th><th>Name</th><th>Property Count</th></tr>";
        foreach ($relationships as $rel) {
            $name = trim($rel['Lname'] . ', ' . $rel['Fname'] . ' ' . ($rel['Mname'] ?? ''));
            echo "<tr><td>" . $rel['owner_id'] . "</td><td>$name</td><td>" . $rel['property_count'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>⚠️ No owner-property relationships found!</p>";
    }
    
    // 6. Test the API with a specific owner
    echo "<h3>6. Test API with Owner ID 92:</h3>";
    $_GET['owner_id'] = 92;
    ob_start();
    include 'get_owner_properties.php';
    $api_response = ob_get_clean();
    
    echo "<p><strong>API Response:</strong></p>";
    echo "<pre>" . htmlspecialchars($api_response) . "</pre>";
    
    $decoded = json_decode($api_response, true);
    if ($decoded) {
        echo "<p><strong>Success:</strong> " . ($decoded['success'] ? 'Yes' : 'No') . "</p>";
        echo "<p><strong>Count:</strong> " . ($decoded['count'] ?? 'N/A') . "</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database Error: " . $e->getMessage() . "</p>";
}
?>
