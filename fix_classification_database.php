<?php
session_start();
require 'db_connect.php';

// Only superadmin can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Fix Classification Database</h2>";

// Step 1: Check current database structure
echo "<h3>Step 1: Checking Database Structure</h3>";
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

// Step 2: Add class_type column if it doesn't exist
echo "<h3>Step 2: Adding class_type Column</h3>";
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM Classification LIKE 'class_type'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE Classification ADD COLUMN class_type VARCHAR(20) DEFAULT 'land'");
        echo "<p style='color: green;'>✅ Added class_type column to Classification table</p>";
    } else {
        echo "<p style='color: green;'>✅ class_type column already exists</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error adding column: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Step 3: Show current classifications
echo "<h3>Step 3: Current Classifications</h3>";
try {
    $stmt = $pdo->query("SELECT * FROM Classification ORDER BY class_name");
    $current_classifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($current_classifications)) {
        echo "<p style='color: red;'>❌ No classifications found in database!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Current Type</th></tr>";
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

// Step 4: Update classifications with correct types
echo "<h3>Step 4: Updating Classification Types</h3>";

$updates = [
    // Land classifications
    ['name' => 'Residential', 'type' => 'land'],
    ['name' => 'Commercial', 'type' => 'land'],
    ['name' => 'Industrial', 'type' => 'land'],
    ['name' => 'Timber Land', 'type' => 'land'],
    ['name' => 'Mineral', 'type' => 'land'],
    
    // Building classifications
    ['name' => 'Commercial/Industrial', 'type' => 'building'],
    ['name' => 'Agricultural', 'type' => 'building']
];

$updated = 0;

foreach ($updates as $update) {
    $name = $update['name'];
    $type = $update['type'];
    
    try {
        // Update existing classification
        $stmt = $pdo->prepare("UPDATE Classification SET class_type = ? WHERE class_name = ?");
        $stmt->execute([$type, $name]);
        
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: blue;'>🔄 Updated: $name (Type: $type)</p>";
            $updated++;
        } else {
            echo "<p style='color: orange;'>⚠️ Not found: $name</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error with $name: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

echo "<hr>";

// Step 5: Add missing machinery classifications
echo "<h3>Step 5: Adding Machinery Classifications</h3>";

$machinery_classifications = [
    ['name' => 'Agricultural', 'type' => 'machinery'],
    ['name' => 'Residential', 'type' => 'machinery'],
    ['name' => 'Commercial', 'type' => 'machinery']
];

$added = 0;

foreach ($machinery_classifications as $classification) {
    $name = $classification['name'];
    $type = $classification['type'];
    
    try {
        // Check if already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM Classification WHERE class_name = ? AND class_type = ?");
        $stmt->execute([$name, $type]);
        $exists = $stmt->fetchColumn();
        
        if ($exists == 0) {
            // Add new classification
            $stmt = $pdo->prepare("INSERT INTO Classification (class_name, class_type) VALUES (?, ?)");
            $stmt->execute([$name, $type]);
            echo "<p style='color: green;'>✅ Added: $name (Type: $type)</p>";
            $added++;
        } else {
            echo "<p style='color: orange;'>⚠️ Already exists: $name (Type: $type)</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error adding $name: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

echo "<hr>";

// Step 6: Show final result
echo "<h3>Step 6: Final Database State</h3>";
try {
    $stmt = $pdo->prepare("SELECT class_name, class_type FROM Classification ORDER BY class_type, class_name");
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
echo "<h3>Summary:</h3>";
echo "<p>✅ Updated: $updated classifications</p>";
echo "<p>✅ Added: $added machinery classifications</p>";

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<p><a href='classification_management.php' class='btn btn-primary'>View Classification Management</a></p>";
echo "<p><a href='dashboard.php' class='btn btn-secondary'>Back to Dashboard</a></p>";
?>
