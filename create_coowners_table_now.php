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
    // Create CoOwners table
    $sql = "CREATE TABLE IF NOT EXISTS `CoOwners` (
        `CoOwner_ID` int(11) NOT NULL AUTO_INCREMENT,
        `Owner_ID` int(11) NOT NULL,
        `Fname` varchar(50) DEFAULT NULL,
        `Mname` varchar(50) DEFAULT NULL,
        `Lname` varchar(50) DEFAULT NULL,
        `Created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`CoOwner_ID`),
        KEY `Owner_ID` (`Owner_ID`),
        CONSTRAINT `coowners_ibfk_1` FOREIGN KEY (`Owner_ID`) REFERENCES `Owner` (`Owner_ID`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($sql);
    
    // Add index for better performance
    try {
        $pdo->exec("CREATE INDEX idx_coowners_owner_id ON CoOwners(Owner_ID)");
    } catch (PDOException $e) {
        // Index might already exist, ignore error
    }
    
    $message = "CoOwners table created successfully!";
    
    // Clear the error message
    unset($_SESSION['error']);
    unset($_SESSION['coowners_notice_shown']);
    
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
