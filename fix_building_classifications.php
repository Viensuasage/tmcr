<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

// Check if class_type column exists
$column_exists = false;
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM Classification LIKE 'class_type'");
    $column_exists = $stmt->rowCount() > 0;
} catch (Exception $e) {
    $column_exists = false;
}

// Define the building classifications we want
$building_classifications = ['Residential', 'Commercial/Industrial', 'Agricultural'];

$results = [];

// Add each building classification
foreach ($building_classifications as $classification_name) {
    // Check if classification already exists
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM Classification WHERE class_name = ?");
    $check_stmt->execute([$classification_name]);
    
    if ($check_stmt->fetchColumn() == 0) {
        // Add the classification
        if ($column_exists) {
            $stmt = $pdo->prepare("INSERT INTO Classification (class_name, class_type) VALUES (?, 'building')");
            $stmt->execute([$classification_name]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO Classification (class_name) VALUES (?)");
            $stmt->execute([$classification_name]);
        }
        $results[] = "Added: " . $classification_name;
    } else {
        // Update existing classification to be building type if column exists
        if ($column_exists) {
            $update_stmt = $pdo->prepare("UPDATE Classification SET class_type = 'building' WHERE class_name = ?");
            $update_stmt->execute([$classification_name]);
            $results[] = "Updated: " . $classification_name . " (set as building)";
        } else {
            $results[] = "Exists: " . $classification_name;
        }
    }
}

// Show results
echo "<h2>Building Classifications Setup</h2>";
echo "<p>class_type column exists: " . ($column_exists ? 'YES' : 'NO') . "</p>";
echo "<h3>Results:</h3>";
echo "<ul>";
foreach ($results as $result) {
    echo "<li>" . $result . "</li>";
}
echo "</ul>";

// Show current building classifications
echo "<h3>Current Building Classifications in Database:</h3>";
$stmt = $pdo->prepare("SELECT * FROM Classification WHERE class_name IN ('Residential', 'Commercial/Industrial', 'Agricultural') ORDER BY class_name");
$stmt->execute();
$building_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>Name</th><th>Type</th></tr>";
foreach ($building_classes as $class) {
    echo "<tr>";
    echo "<td>" . $class['class_id'] . "</td>";
    echo "<td>" . htmlspecialchars($class['class_name']) . "</td>";
    echo "<td>" . (isset($class['class_type']) ? $class['class_type'] : 'N/A') . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<p><a href='classification_management.php'>Go to Classification Management</a></p>";
?>
