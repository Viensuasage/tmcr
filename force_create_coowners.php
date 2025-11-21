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
    // Force drop and recreate the table
    $pdo->exec("DROP TABLE IF EXISTS `CoOwners`");
    
    // Create CoOwners table
    $sql = "CREATE TABLE `CoOwners` (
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
    $pdo->exec("CREATE INDEX idx_coowners_owner_id ON CoOwners(Owner_ID)");
    
    // Get all owners and add test co-owners to each
    $stmt = $pdo->prepare("SELECT Owner_ID FROM Owner");
    $stmt->execute();
    $owners = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($owners) > 0) {
        $insert_stmt = $pdo->prepare("INSERT INTO CoOwners (Owner_ID, Fname, Mname, Lname) VALUES (?, ?, ?, ?)");
        
        foreach ($owners as $owner) {
            // Add 2 test co-owners for each owner
            $test_co_owners = [
                ['John', 'A', 'Smith'],
                ['Jane', 'B', 'Doe']
            ];
            
            foreach ($test_co_owners as $co_owner) {
                $insert_stmt->execute([$owner['Owner_ID'], $co_owner[0], $co_owner[1], $co_owner[2]]);
            }
        }
        
        $message = "CoOwners table created successfully! Added " . (count($owners) * 2) . " test co-owners to " . count($owners) . " owners.";
    } else {
        $message = "CoOwners table created successfully! No owners found to add co-owners to.";
    }
    
    // Clear any error messages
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
