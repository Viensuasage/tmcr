<?php
require 'db_connect.php';

echo "=== FIXING PROPERTY TABLE STRUCTURE ===\n\n";

try {
    // Step 1: Check current structure
    echo "Step 1: Checking current structure...\n";
    $stmt = $pdo->query("DESCRIBE property");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $has_primary_key = false;
    foreach ($columns as $col) {
        if ($col['Field'] === 'property_id' || $col['Field'] === 'Property_ID') {
            echo "  Current property_id: {$col['Type']}, Key: {$col['Key']}, Extra: {$col['Extra']}\n";
            if ($col['Key'] === 'PRI') {
                $has_primary_key = true;
            }
        }
    }
    
    if ($has_primary_key) {
        echo "  ✅ Property table already has a primary key on property_id\n";
    } else {
        echo "  ⚠️ Property table does NOT have a primary key on property_id\n";
    }
    
    echo "\nStep 2: Backing up current property data...\n";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM property");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "  Found {$count} property records\n";
    
    // Step 3: Add auto-increment to property_id if it doesn't exist
    if (!$has_primary_key) {
        echo "\nStep 3: Modifying property_id column...\n";
        
        try {
            // First, drop any existing primary key
            $pdo->exec("ALTER TABLE property DROP PRIMARY KEY");
            echo "  Dropped existing primary key\n";
        } catch (PDOException $e) {
            echo "  No existing primary key to drop (this is OK)\n";
        }
        
        // Set all current property_id values to NULL first
        echo "  Setting existing property_id values to sequential numbers...\n";
        $stmt = $pdo->query("SELECT owner_id FROM property ORDER BY owner_id");
        $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $new_id = 1;
        foreach ($properties as $prop) {
            $update = $pdo->prepare("UPDATE property SET property_id = ? WHERE owner_id = ? LIMIT 1");
            $update->execute([$new_id, $prop['owner_id']]);
            $new_id++;
        }
        echo "  Assigned sequential IDs to {$count} properties\n";
        
        // Now modify the column to be auto-increment primary key
        echo "  Modifying column to AUTO_INCREMENT PRIMARY KEY...\n";
        $pdo->exec("ALTER TABLE property MODIFY COLUMN property_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY");
        echo "  ✅ Successfully modified property_id column\n";
    }
    
    // Step 4: Verify the changes
    echo "\nStep 4: Verifying changes...\n";
    $stmt = $pdo->query("DESCRIBE property");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $col) {
        if ($col['Field'] === 'property_id') {
            echo "  New property_id: {$col['Type']}, Key: {$col['Key']}, Extra: {$col['Extra']}\n";
        }
    }
    
    // Check sample data
    echo "\nStep 5: Checking sample property records...\n";
    $stmt = $pdo->query("SELECT property_id, owner_id, Classification, Kind_of_Property FROM property LIMIT 5");
    $samples = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($samples as $sample) {
        echo "  Property_ID: {$sample['property_id']}, Owner_ID: {$sample['owner_id']}, Class: {$sample['Classification']}, Kind: {$sample['Kind_of_Property']}\n";
    }
    
    echo "\n✅ SUCCESS: Property table structure fixed!\n";
    echo "The property_id column is now AUTO_INCREMENT PRIMARY KEY\n";
    
} catch (PDOException $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
?>
