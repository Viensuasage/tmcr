<?php
session_start();
require 'db_connect.php';

// Secure role check and redirect
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Creating CoOwners Table</h2>";

try {
    // Check if coowners table already exists
    $pdo->query("SELECT 1 FROM coowners LIMIT 1");
    echo "<p style='color: orange;'>⚠️ coowners table already exists!</p>";
    
    // Show current table structure
    echo "<h3>Current Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE coowners");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    // Table doesn't exist, create it
    echo "<p style='color: blue;'>📝 Creating CoOwners table...</p>";
    
    $sql = "CREATE TABLE coowners (
        CoOwner_ID INT AUTO_INCREMENT PRIMARY KEY,
        Owner_ID INT NOT NULL,
        Lname VARCHAR(100) NOT NULL,
        Fname VARCHAR(100) NOT NULL,
        Mname VARCHAR(100),
        Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (Owner_ID) REFERENCES Owner(Owner_ID) ON DELETE CASCADE,
        INDEX idx_owner_id (Owner_ID)
    )";
    
    $pdo->exec($sql);
    echo "<p style='color: green;'>✅ coowners table created successfully!</p>";
    
    // Show the new table structure
    echo "<h3>New Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE coowners");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test the table with a sample query
echo "<h3>Testing Table:</h3>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM coowners");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p>✅ Table is working! Current records: $count</p>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error testing table: " . $e->getMessage() . "</p>";
}

echo "<br><a href='owner_management.php'>Back to Owner Management</a>";
?>
