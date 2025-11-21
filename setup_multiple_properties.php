<?php
// setup_multiple_properties.php
// This script ensures the database is ready for multiple properties per owner

require 'db_connect.php';

echo "<h2>Setting up Multiple Properties Database Structure</h2>";
echo "<hr>";

try {
    // Check if property table exists and has the right structure
    echo "<h3>Checking Property Table Structure:</h3>";
    
    $stmt = $pdo->query("DESCRIBE property");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $requiredColumns = [
        'Property_ID' => 'int',
        'Property_Identification_No' => 'varchar',
        'Lot_No' => 'varchar',
        'Survey_No' => 'varchar',
        'Barangay' => 'varchar',
        'Area' => 'decimal',
        'Kind_of_Property' => 'varchar',
        'Owner_ID' => 'int'
    ];
    
    $existingColumns = [];
    foreach ($columns as $column) {
        $existingColumns[$column['Field']] = $column['Type'];
    }
    
    $missingColumns = [];
    foreach ($requiredColumns as $column => $type) {
        if (!isset($existingColumns[$column])) {
            $missingColumns[] = $column;
        }
    }
    
    if (empty($missingColumns)) {
        echo "✅ Property table has all required columns<br>";
    } else {
        echo "⚠️ Missing columns: " . implode(', ', $missingColumns) . "<br>";
        
        // Add missing columns
        foreach ($missingColumns as $column) {
            $sql = "ALTER TABLE property ADD COLUMN `$column` ";
            switch ($column) {
                case 'Property_ID':
                    $sql .= "int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY";
                    break;
                case 'Property_Identification_No':
                    $sql .= "varchar(100) DEFAULT NULL";
                    break;
                case 'Lot_No':
                    $sql .= "varchar(50) DEFAULT NULL";
                    break;
                case 'Survey_No':
                    $sql .= "varchar(50) DEFAULT NULL";
                    break;
                case 'Barangay':
                    $sql .= "varchar(100) DEFAULT NULL";
                    break;
                case 'Area':
                    $sql .= "decimal(10,2) DEFAULT NULL";
                    break;
                case 'Kind_of_Property':
                    $sql .= "varchar(100) DEFAULT 'Land'";
                    break;
                case 'Owner_ID':
                    $sql .= "int(11) DEFAULT NULL";
                    break;
            }
            
            try {
                $pdo->exec($sql);
                echo "✅ Added column: $column<br>";
            } catch (PDOException $e) {
                echo "❌ Error adding column $column: " . $e->getMessage() . "<br>";
            }
        }
    }
    
    // Check if co_owners table exists
    echo "<h3>Checking Co-Owners Table:</h3>";
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM co_owner");
        echo "✅ Co-owners table exists with " . $stmt->fetchColumn() . " records<br>";
    } catch (PDOException $e) {
        echo "⚠️ Co-owners table doesn't exist. Creating it...<br>";
        
        $createTable = "CREATE TABLE IF NOT EXISTS `co_owners` (
            `co_owner_id` int(11) NOT NULL AUTO_INCREMENT,
            `primary_owner_id` int(11) NOT NULL,
            `property_id` int(11) NOT NULL,
            `fname` varchar(100) NOT NULL,
            `mname` varchar(100) DEFAULT NULL,
            `lname` varchar(100) NOT NULL,
            `address` text DEFAULT NULL,
            `contact` varchar(50) DEFAULT NULL,
            `ownership_percentage` decimal(5,2) DEFAULT NULL,
            `relationship` varchar(100) DEFAULT NULL,
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`co_owner_id`),
            KEY `fk_coowner_primary` (`primary_owner_id`),
            KEY `fk_coowner_property` (`property_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        
        $pdo->exec($createTable);
        echo "✅ Co-owners table created successfully<br>";
    }
    
    // Test the multiple properties functionality
    echo "<h3>Testing Multiple Properties Functionality:</h3>";
    
    // Check if we can insert a test owner
    $testOwner = $pdo->prepare("INSERT INTO owner (Fname, Mname, Lname, Address, Contact) VALUES (?, ?, ?, ?, ?)");
    $testOwner->execute(['Test', 'Owner', 'Multiple', 'Test Address', '1234567890']);
    $ownerId = $pdo->lastInsertId();
    echo "✅ Test owner created with ID: $ownerId<br>";
    
    // Check if we can insert multiple properties
    $testProperty1 = $pdo->prepare("INSERT INTO property (Property_Identification_No, Lot_No, Survey_No, Barangay, Area, Kind_of_Property, Owner_ID) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $testProperty1->execute(['123-45-678-901-2345', 'LOT 1', 'SURVEY 1', 'POBLACION', 100.00, 'Land', $ownerId]);
    $property1Id = $pdo->lastInsertId();
    echo "✅ Test property 1 created with ID: $property1Id<br>";
    
    $testProperty2 = $pdo->prepare("INSERT INTO property (Property_Identification_No, Lot_No, Survey_No, Barangay, Area, Kind_of_Property, Owner_ID) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $testProperty2->execute(['123-45-678-901-2346', 'LOT 2', 'SURVEY 2', 'ABUANAN', 150.00, 'Land', $ownerId]);
    $property2Id = $pdo->lastInsertId();
    echo "✅ Test property 2 created with ID: $property2Id<br>";
    
    // Check if we can insert co-owners
    $testCoOwner = $pdo->prepare("INSERT INTO co_owner (primary_owner_id, property_id, fname, mname, lname, address, contact, ownership_percentage, relationship) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $testCoOwner->execute([$ownerId, $property1Id, 'Test', 'Co', 'Owner', 'Co-Owner Address', '0987654321', 50.00, 'Spouse']);
    echo "✅ Test co-owner created successfully<br>";
    
    // Verify the data
    $verifyOwner = $pdo->prepare("SELECT COUNT(*) FROM property WHERE Owner_ID = ?");
    $verifyOwner->execute([$ownerId]);
    $propertyCount = $verifyOwner->fetchColumn();
    echo "✅ Owner has $propertyCount properties<br>";
    
    $verifyCoOwners = $pdo->prepare("SELECT COUNT(*) FROM co_owner WHERE primary_owner_id = ?");
    $verifyCoOwners->execute([$ownerId]);
    $coOwnerCount = $verifyCoOwners->fetchColumn();
    echo "✅ Owner has $coOwnerCount co-owners<br>";
    
    // Clean up test data
    $pdo->exec("DELETE FROM co_owner WHERE primary_owner_id = $ownerId");
    $pdo->exec("DELETE FROM property WHERE Owner_ID = $ownerId");
    $pdo->exec("DELETE FROM owner WHERE Owner_ID = $ownerId");
    echo "✅ Test data cleaned up<br>";
    
    echo "<hr>";
    echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>✅ Setup Complete!</strong><br>";
    echo "Your database is now ready for multiple properties per owner functionality.<br>";
    echo "<a href='add_owner.php' style='color: #155724; font-weight: bold;'>Click here to test the enhanced Add Owner form</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>❌ Setup Failed!</strong><br>";
    echo "Error: " . $e->getMessage();
    echo "</div>";
}
?>
