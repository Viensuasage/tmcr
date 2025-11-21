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

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_table'])) {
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
        $pdo->exec("CREATE INDEX idx_coowners_owner_id ON CoOwners(Owner_ID)");
        
        $message = "CoOwners table created successfully! You can now use the co-ownership functionality.";
        
    } catch (PDOException $e) {
        $error = "Error creating table: " . $e->getMessage();
    }
}

// Check if table exists
$table_exists = false;
try {
    $pdo->query("SELECT 1 FROM CoOwners LIMIT 1");
    $table_exists = true;
} catch (PDOException $e) {
    $table_exists = false;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Setup CoOwners Table</title>
    <link rel="stylesheet" href="plugins/bootstrap/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4>Setup CoOwners Table</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-success">
                                <?= htmlspecialchars($message) ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($table_exists): ?>
                            <div class="alert alert-info">
                                <strong>✓ CoOwners table already exists!</strong> The co-ownership functionality is ready to use.
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <strong>⚠ CoOwners table not found!</strong> Click the button below to create it.
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <button type="submit" name="create_table" class="btn btn-primary" <?= $table_exists ? 'disabled' : '' ?>>
                                <?= $table_exists ? 'Table Already Exists' : 'Create CoOwners Table' ?>
                            </button>
                        </form>
                        
                        <hr>
                        
                        <h5>What this does:</h5>
                        <ul>
                            <li>Creates a new <code>CoOwners</code> table in your database</li>
                            <li>Links co-owners to the main <code>Owner</code> table</li>
                            <li>Enables the co-ownership functionality in the system</li>
                            <li>Allows you to add multiple co-owners to property owners</li>
                        </ul>
                        
                        <div class="mt-3">
                            <a href="owner_management.php" class="btn btn-secondary">Back to Owner Management</a>
                            <a href="add_owner.php" class="btn btn-success">Add New Owner</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
