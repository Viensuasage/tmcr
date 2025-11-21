<?php
/**
 * TDN Management System - Database Table Creation
 * Creates the tdn_management table for centralized TDN control
 */

require 'db_connect.php';

try {
    // Create TDN Management table
    $create_tdn_table = "
    CREATE TABLE IF NOT EXISTS `tdn_management` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `tdn_number` varchar(50) NOT NULL,
        `status` enum('active', 'inactive', 'reserved') DEFAULT 'active',
        `assigned_to_owner_id` int(11) DEFAULT NULL,
        `assigned_to_property_id` int(11) DEFAULT NULL,
        `created_by` int(11) NOT NULL,
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        `notes` text DEFAULT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `unique_tdn_number` (`tdn_number`),
        KEY `assigned_to_owner_id` (`assigned_to_owner_id`),
        KEY `assigned_to_property_id` (`assigned_to_property_id`),
        KEY `created_by` (`created_by`),
        KEY `status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ";
    
    $pdo->exec($create_tdn_table);
    echo "✅ TDN Management table created successfully!\n";
    
    // Create TDN History table for tracking changes
    $create_tdn_history_table = "
    CREATE TABLE IF NOT EXISTS `tdn_history` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `tdn_management_id` int(11) NOT NULL,
        `old_tdn_number` varchar(50) DEFAULT NULL,
        `new_tdn_number` varchar(50) NOT NULL,
        `old_owner_id` int(11) DEFAULT NULL,
        `new_owner_id` int(11) DEFAULT NULL,
        `old_property_id` int(11) DEFAULT NULL,
        `new_property_id` int(11) DEFAULT NULL,
        `action` enum('created', 'updated', 'assigned', 'unassigned', 'deactivated') NOT NULL,
        `changed_by` int(11) NOT NULL,
        `change_reason` text DEFAULT NULL,
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `tdn_management_id` (`tdn_management_id`),
        KEY `changed_by` (`changed_by`),
        KEY `action` (`action`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ";
    
    $pdo->exec($create_tdn_history_table);
    echo "✅ TDN History table created successfully!\n";
    
    // Add foreign key constraints (with error handling)
    try {
        $add_foreign_keys = "
        ALTER TABLE `tdn_management`
            ADD CONSTRAINT `tdn_management_ibfk_1` FOREIGN KEY (`assigned_to_owner_id`) REFERENCES `owner` (`Owner_ID`) ON DELETE SET NULL,
            ADD CONSTRAINT `tdn_management_ibfk_2` FOREIGN KEY (`assigned_to_property_id`) REFERENCES `property` (`Property_ID`) ON DELETE SET NULL,
            ADD CONSTRAINT `tdn_management_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `admin` (`id`) ON DELETE CASCADE;
        ";
        
        $pdo->exec($add_foreign_keys);
        echo "✅ Foreign key constraints added successfully!\n";
    } catch (PDOException $e) {
        echo "⚠️ Warning: Some foreign key constraints could not be added: " . $e->getMessage() . "\n";
        echo "This is normal if the referenced tables don't exist yet.\n";
    }
    
    try {
        $add_history_foreign_keys = "
        ALTER TABLE `tdn_history`
            ADD CONSTRAINT `tdn_history_ibfk_1` FOREIGN KEY (`tdn_management_id`) REFERENCES `tdn_management` (`id`) ON DELETE CASCADE,
            ADD CONSTRAINT `tdn_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `admin` (`id`) ON DELETE CASCADE;
        ";
        
        $pdo->exec($add_history_foreign_keys);
        echo "✅ TDN History foreign key constraints added successfully!\n";
    } catch (PDOException $e) {
        echo "⚠️ Warning: TDN History foreign key constraints could not be added: " . $e->getMessage() . "\n";
    }
    
    // Insert some sample TDN numbers if table is empty
    $check_count = $pdo->query("SELECT COUNT(*) FROM tdn_management")->fetchColumn();
    
    if ($check_count == 0) {
        $sample_tdns = [
            ['2024-001-00001', 'active', null, null, 1, 'Initial TDN setup'],
            ['2024-001-00002', 'active', null, null, 1, 'Initial TDN setup'],
            ['2024-001-00003', 'active', null, null, 1, 'Initial TDN setup'],
            ['2024-001-00004', 'reserved', null, null, 1, 'Reserved for special cases'],
            ['2024-001-00005', 'active', null, null, 1, 'Initial TDN setup']
        ];
        
        $insert_stmt = $pdo->prepare("
            INSERT INTO tdn_management (tdn_number, status, assigned_to_owner_id, assigned_to_property_id, created_by, notes) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($sample_tdns as $tdn) {
            $insert_stmt->execute($tdn);
        }
        
        echo "✅ Sample TDN numbers inserted successfully!\n";
    }
    
    echo "\n🎉 TDN Management system setup completed successfully!\n";
    echo "📋 Next steps:\n";
    echo "   1. Create the TDN Management interface\n";
    echo "   2. Add TDN Management to admin navigation\n";
    echo "   3. Implement TDN synchronization with Property Registration\n";
    
} catch (PDOException $e) {
    echo "❌ Error setting up TDN Management system: " . $e->getMessage() . "\n";
    echo "Error Code: " . $e->getCode() . "\n";
}
?>
