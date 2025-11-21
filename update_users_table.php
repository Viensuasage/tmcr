<?php
require 'db_connect.php';

try {
    // Check if columns exist and add them if they don't
    $columns_to_add = [
        'full_name' => 'VARCHAR(255)',
        'email' => 'VARCHAR(255)',
        'phone' => 'VARCHAR(20)',
        'address' => 'TEXT',
        'photo' => 'VARCHAR(500)',
        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
    ];
    
    foreach ($columns_to_add as $column_name => $column_definition) {
        // Check if column exists
        $stmt = $pdo->prepare("SHOW COLUMNS FROM users LIKE ?");
        $stmt->execute([$column_name]);
        
        if ($stmt->rowCount() == 0) {
            // Column doesn't exist, add it
            $sql = "ALTER TABLE users ADD COLUMN $column_name $column_definition";
            $pdo->exec($sql);
            echo "Added column: $column_name<br>";
        } else {
            echo "Column already exists: $column_name<br>";
        }
    }
    
    echo "<br>Users table update completed successfully!";
    
} catch (Exception $e) {
    echo "Error updating users table: " . $e->getMessage();
}
?>
