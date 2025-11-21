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
    $stmt = $pdo->query("SHOW COLUMNS FROM classification LIKE 'class_type'");
    $column_exists = $stmt->rowCount() > 0;
} catch (Exception $e) {
    $column_exists = false;
}

// Fetch all classifications
$stmt = $pdo->prepare("SELECT * FROM classification ORDER BY class_name ASC");
$stmt->execute();
$classifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Database Classifications Check</h2>";
echo "<p>class_type column exists: " . ($column_exists ? 'YES' : 'NO') . "</p>";
echo "<h3>All Classifications in Database:</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>Name</th><th>Type</th><th>Created</th></tr>";

foreach ($classifications as $classification) {
    echo "<tr>";
    echo "<td>" . $classification['class_id'] . "</td>";
    echo "<td>" . htmlspecialchars($classification['class_name']) . "</td>";
    echo "<td>" . (isset($classification['class_type']) ? $classification['class_type'] : 'N/A') . "</td>";
    echo "<td>" . $classification['created_at'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Test the categorization logic
echo "<h3>Testing Categorization Logic:</h3>";
$land_classifications = [];
$building_classifications = [];

foreach ($classifications as $classification) {
    if ($column_exists && isset($classification['class_type'])) {
        if ($classification['class_type'] == 'land') {
            $land_classifications[] = $classification;
        } elseif ($classification['class_type'] == 'building') {
            $building_classifications[] = $classification;
        }
    } else {
        // If no class_type column, categorize based on name
        $name = strtolower($classification['class_name']);
        
        echo "<p>Checking: '" . $classification['class_name'] . "' (lowercase: '" . $name . "')</p>";
        
        // Building classifications (these are the specific ones you want)
        if (in_array($name, ['residential', 'commercial/industrial', 'agricultural'])) {
            $building_classifications[] = $classification;
            echo "<p style='color: green;'>→ Added to BUILDING</p>";
        }
        // Land classifications (these are the specific ones you want)
        elseif (in_array($name, ['residential', 'commercial', 'industrial', 'timber land', 'agricultural', 'mineral'])) {
            $land_classifications[] = $classification;
            echo "<p style='color: blue;'>→ Added to LAND</p>";
        }
        // Default to land for any other classifications
        else {
            $land_classifications[] = $classification;
            echo "<p style='color: orange;'>→ Added to LAND (default)</p>";
        }
    }
}

echo "<h3>Results:</h3>";
echo "<h4>Land Classifications (" . count($land_classifications) . "):</h4>";
foreach ($land_classifications as $classification) {
    echo "- " . $classification['class_name'] . "<br>";
}

echo "<h4>Building Classifications (" . count($building_classifications) . "):</h4>";
foreach ($building_classifications as $classification) {
    echo "- " . $classification['class_name'] . "<br>";
}
?>
