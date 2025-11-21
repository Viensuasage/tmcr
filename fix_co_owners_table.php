<?php
session_start();
require 'db_connect.php';

// Secure role check and redirect
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

$message = '';
$error = '';

try {
    // Drop existing table if it exists (to avoid conflicts)
    $pdo->exec("DROP TABLE IF EXISTS `co_owners`");
    
    // Create co_owners table with the correct structure
    $sql = "CREATE TABLE `co_owners` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `primary_owner_id` int(11) NOT NULL,
        `property_id` int(11) NOT NULL,
        `fname` varchar(100) DEFAULT NULL,
        `mname` varchar(100) DEFAULT NULL,
        `lname` varchar(100) DEFAULT NULL,
        `address` text DEFAULT NULL,
        `contact` varchar(50) DEFAULT NULL,
        `ownership_percentage` decimal(5,2) DEFAULT 50.00,
        `relationship` varchar(100) DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `primary_owner_id` (`primary_owner_id`),
        KEY `property_id` (`property_id`),
        CONSTRAINT `co_owners_ibfk_1` FOREIGN KEY (`primary_owner_id`) REFERENCES `Owner` (`Owner_ID`) ON DELETE CASCADE,
        CONSTRAINT `co_owners_ibfk_2` FOREIGN KEY (`property_id`) REFERENCES `property` (`Property_ID`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    
    $pdo->exec($sql);
    
    // Add indexes for better performance
    $pdo->exec("CREATE INDEX idx_co_owners_primary_owner ON co_owners(primary_owner_id)");
    $pdo->exec("CREATE INDEX idx_co_owners_property ON co_owners(property_id)");
    
    $message = "co_owners table created successfully with the correct structure!";
    
} catch (PDOException $e) {
    $error = "Error creating table: " . $e->getMessage();
}

// Redirect back to owner management
if ($message) {
    $_SESSION['message'] = $message;
} elseif ($error) {
    $_SESSION['error'] = $error;
}

header("Location: owner_management.php");
exit;
?>
