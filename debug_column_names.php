<?php
require 'db_connect.php';

echo "<h2>Debug: Database Column Names</h2>";

try {
    // Test the exact query from property_management.php
    $stmt = $pdo->prepare("SELECT p.*, o.Fname, o.Mname, o.Lname 
                           FROM property p 
                           JOIN owner o ON p.Owner_ID = o.Owner_ID
                           LIMIT 1");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<h3>Column names returned by database:</h3>";
        echo "<ul>";
        foreach (array_keys($result) as $column) {
            echo "<li><strong>$column</strong></li>";
        }
        echo "</ul>";
        
        echo "<h3>Sample data:</h3>";
        echo "<pre>";
        print_r($result);
        echo "</pre>";
        
        // Check specific columns
        echo "<h3>Checking specific columns:</h3>";
        if (isset($result['Property_Identification_No'])) {
            echo "✅ Property_Identification_No exists<br>";
        } else {
            echo "❌ Property_Identification_No does not exist<br>";
        }
        
        if (isset($result['property_Identification_No'])) {
            echo "✅ property_Identification_No exists<br>";
        } else {
            echo "❌ property_Identification_No does not exist<br>";
        }
        
        // Check all variations
        $variations = [
            'Property_Identification_No',
            'property_Identification_No', 
            'Property_identification_no',
            'property_identification_no',
            'PROPERTY_IDENTIFICATION_NO'
        ];
        
        echo "<h3>Checking all case variations:</h3>";
        foreach ($variations as $var) {
            if (isset($result[$var])) {
                echo "✅ $var exists<br>";
            } else {
                echo "❌ $var does not exist<br>";
            }
        }
        
    } else {
        echo "No data found in the query result.";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
