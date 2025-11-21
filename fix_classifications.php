<?php
session_start();
require 'db_connect.php';

// Only superadmin can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Fix Classifications Display</h2>";

// First, let's see what's currently in the database
echo "<h3>Current Database State:</h3>";
try {
    $stmt = $pdo->query("SELECT * FROM classification");
    $current_classifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($current_classifications)) {
        echo "<p style='color: red;'>❌ No classifications found in database!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Type</th></tr>";
        foreach ($current_classifications as $class) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($class['class_id']) . "</td>";
            echo "<td>" . htmlspecialchars($class['class_name']) . "</td>";
            echo "<td>" . htmlspecialchars($class['class_type'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Check if class_type column exists
echo "<h3>Database Structure Check:</h3>";
try {
    $stmt = $pdo->query("DESCRIBE classification");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Add class_type column if it doesn't exist
echo "<h3>Adding class_type column if needed:</h3>";
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM classification LIKE 'class_type'");
if ($stmt->rowCount() == 0) {
    $pdo->exec("ALTER TABLE classification ADD COLUMN class_type VARCHAR(20) DEFAULT 'land'");
        echo "<p style='color: green;'>✅ Added class_type column</p>";
    } else {
        echo "<p style='color: green;'>✅ class_type column already exists</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Clear existing classifications and add fresh ones
echo "<h3>Adding Fresh Classifications:</h3>";

// First, clear existing classifications
try {
    $pdo->exec("DELETE FROM classification");
    echo "<p style='color: blue;'>🔄 Cleared existing classifications</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error clearing: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Add all required classifications
$classifications = [
    // Land classifications
    ['name' => 'Residential', 'type' => 'land'],
    ['name' => 'Commercial', 'type' => 'land'],
    ['name' => 'Industrial', 'type' => 'land'],
    ['name' => 'Timber Land', 'type' => 'land'],
    ['name' => 'Mineral', 'type' => 'land'],
    
    // Building classifications
    ['name' => 'Commercial/Industrial', 'type' => 'building'],
    ['name' => 'Agricultural', 'type' => 'building'],
    ['name' => 'Residential', 'type' => 'building'],
    
    // Machinery classifications
    ['name' => 'Agricultural', 'type' => 'machinery'],
    ['name' => 'Residential', 'type' => 'machinery'],
    ['name' => 'Commercial', 'type' => 'machinery']
];

$added = 0;
foreach ($classifications as $classification) {
    try {
        $stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
        $stmt->execute([$classification['name'], $classification['type']]);
        echo "<p style='color: green;'>✅ Added: " . $classification['name'] . " (Type: " . $classification['type'] . ")</p>";
        $added++;
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error adding " . $classification['name'] . ": " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

echo "<hr>";
echo "<h3>Final Database State:</h3>";
try {
    $stmt = $pdo->prepare("SELECT class_name, class_type FROM classification ORDER BY class_type, class_name");
    $stmt->execute();
    $final_classifications = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Classification Name</th><th>Type</th></tr>";
    foreach ($final_classifications as $class) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($class['class_name']) . "</td>";
        echo "<td>" . htmlspecialchars($class['class_type']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<p><a href='classification_management.php' class='btn btn-primary'>View Classification Management</a></p>";
echo "<p><a href='dashboard.php' class='btn btn-secondary'>Back to Dashboard</a></p>";
?>
