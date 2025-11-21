<?php
session_start();
require 'db_connect.php';

// Only superadmin can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Add Missing Classifications</h2>";

// Check if class_type column exists, if not create it
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM classification LIKE 'class_type'");
if ($stmt->rowCount() == 0) {
    $pdo->exec("ALTER TABLE classification ADD COLUMN class_type VARCHAR(20) DEFAULT 'land'");
    echo "<p style='color: green;'>✅ Added class_type column to classification table</p>";
    } else {
        echo "<p style='color: green;'>✅ class_type column already exists</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Define the classifications we want to add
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
$updated = 0;

foreach ($classifications as $classification) {
    $name = $classification['name'];
    $type = $classification['type'];
    
    try {
        // Check if classification already exists
        $stmt = $pdo->prepare("SELECT class_id, class_type FROM classification WHERE class_name = ?");
        $stmt->execute([$name]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Update existing classification with correct type
            if ($existing['class_type'] != $type) {
                $stmt = $pdo->prepare("UPDATE classification SET class_type = ? WHERE class_id = ?");
                $stmt->execute([$type, $existing['class_id']]);
                echo "<p style='color: blue;'>🔄 Updated: $name (Type: $type)</p>";
                $updated++;
            } else {
                echo "<p style='color: orange;'>⚠️ Already exists: $name (Type: $type)</p>";
            }
        } else {
            // Add new classification
            $stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
            $stmt->execute([$name, $type]);
            echo "<p style='color: green;'>✅ Added: $name (Type: $type)</p>";
            $added++;
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error with $name: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

echo "<hr>";
echo "<h3>Summary:</h3>";
echo "<p>✅ Added: $added classifications</p>";
echo "<p>🔄 Updated: $updated classifications</p>";

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<p><a href='classification_management.php' class='btn btn-primary'>View Classification Management</a></p>";
echo "<p><a href='dashboard.php' class='btn btn-secondary'>Back to Dashboard</a></p>";

// Show current classifications in database
echo "<hr>";
echo "<h3>Current Classifications in Database:</h3>";
try {
    $stmt = $pdo->prepare("SELECT class_name, class_type FROM classification ORDER BY class_type, class_name");
    $stmt->execute();
    $all_classifications = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Classification Name</th><th>Type</th></tr>";
    foreach ($all_classifications as $class) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($class['class_name']) . "</td>";
        echo "<td>" . htmlspecialchars($class['class_type']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error fetching classifications: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
