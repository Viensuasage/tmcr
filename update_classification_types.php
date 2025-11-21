<?php
session_start();
require 'db_connect.php';

// Only superadmin can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Update Classification Types</h2>";

// First, let's see what's currently in the database
echo "<h3>Current Classifications:</h3>";
try {
    $stmt = $pdo->query("SELECT * FROM Classification ORDER BY class_name");
    $current_classifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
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
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Update classifications with correct types
echo "<h3>Updating Classification Types:</h3>";

$updates = [
    // Land classifications
    ['name' => 'Residential', 'type' => 'land'],
    ['name' => 'Commercial', 'type' => 'land'],
    ['name' => 'Industrial', 'type' => 'land'],
    ['name' => 'Timber Land', 'type' => 'land'],
    ['name' => 'Mineral', 'type' => 'land'],
    
    // Building classifications
    ['name' => 'Commercial/Industrial', 'type' => 'building'],
    ['name' => 'Agricultural', 'type' => 'building'],
    
    // Machinery classifications (we'll add these separately)
    ['name' => 'Agricultural', 'type' => 'machinery'],
    ['name' => 'Residential', 'type' => 'machinery'],
    ['name' => 'Commercial', 'type' => 'machinery']
];

$updated = 0;
$added = 0;

foreach ($updates as $update) {
    $name = $update['name'];
    $type = $update['type'];
    
    try {
        // Check if this classification exists
        $stmt = $pdo->prepare("SELECT class_id, class_type FROM Classification WHERE class_name = ?");
        $stmt->execute([$name]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Update existing classification
            if ($existing['class_type'] != $type) {
                $stmt = $pdo->prepare("UPDATE Classification SET class_type = ? WHERE class_id = ?");
                $stmt->execute([$type, $existing['class_id']]);
                echo "<p style='color: blue;'>🔄 Updated: $name (Type: $type)</p>";
                $updated++;
            } else {
                echo "<p style='color: orange;'>⚠️ Already correct: $name (Type: $type)</p>";
            }
        } else {
            // Add new classification
            $stmt = $pdo->prepare("INSERT INTO Classification (class_name, class_type) VALUES (?, ?)");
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
echo "<h3>Final Database State:</h3>";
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
echo "<h3>Next Steps:</h3>";
echo "<p><a href='classification_management.php' class='btn btn-primary'>View Classification Management</a></p>";
echo "<p><a href='dashboard.php' class='btn btn-secondary'>Back to Dashboard</a></p>";
?>
