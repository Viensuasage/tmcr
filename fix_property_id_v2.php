<?php
require 'db_connect.php';

echo "=== FIXING PROPERTY TABLE STRUCTURE (v2) ===\n\n";

try {
    // Step 1: Create a new temporary column
    echo "Step 1: Adding temporary column...\n";
    
    try {
        $pdo->exec("ALTER TABLE property ADD COLUMN Property_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
        echo "  ✅ Added Property_ID as AUTO_INCREMENT PRIMARY KEY\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "  Column Property_ID already exists\n";
            
            // Check if it's already auto-increment
            $stmt = $pdo->query("DESCRIBE property");
            $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($columns as $col) {
                if ($col['Field'] === 'Property_ID') {
                    if (strpos($col['Extra'], 'auto_increment') !== false) {
                        echo "  ✅ Property_ID is already AUTO_INCREMENT\n";
                        exit;
                    }
                }
            }
            
            // If not auto-increment, drop the old one
            echo "  Dropping old Property_ID column...\n";
            $pdo->exec("ALTER TABLE property DROP COLUMN Property_ID");
            
            // Add it again
            echo "  Adding new Property_ID column...\n";
            $pdo->exec("ALTER TABLE property ADD COLUMN Property_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
            echo "  ✅ Added Property_ID as AUTO_INCREMENT PRIMARY KEY\n";
        } else {
            throw $e;
        }
    }
    
    // Step 2: Drop the old property_id column if it exists
    echo "\nStep 2: Cleaning up old property_id column...\n";
    try {
        $pdo->exec("ALTER TABLE property DROP COLUMN property_id");
        echo "  ✅ Dropped old property_id column\n";
    } catch (PDOException $e) {
        echo "  No old property_id column to drop (this is OK)\n";
    }
    
    // Step 3: Verify the changes
    echo "\nStep 3: Verifying changes...\n";
    $stmt = $pdo->query("DESCRIBE property");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "  First few columns:\n";
    $count = 0;
    foreach ($columns as $col) {
        echo "    {$col['Field']} - {$col['Type']} - Key:{$col['Key']} - Extra:{$col['Extra']}\n";
        $count++;
        if ($count >= 5) break;
    }
    
    // Check sample data
    echo "\nStep 4: Checking sample property records...\n";
    $stmt = $pdo->query("SELECT Property_ID, owner_id, Classification, Kind_of_Property FROM property LIMIT 5");
    $samples = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($samples as $sample) {
        echo "  Property_ID: {$sample['Property_ID']}, Owner_ID: {$sample['owner_id']}, Class: {$sample['Classification']}, Kind: {$sample['Kind_of_Property']}\n";
    }
    
    echo "\n✅ SUCCESS: Property table structure fixed!\n";
    echo "The Property_ID column is now AUTO_INCREMENT PRIMARY KEY\n";
    
} catch (PDOException $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
}
?>
