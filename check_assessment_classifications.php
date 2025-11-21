<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Assessment Classifications Debug</h2>";

// Check database structure
echo "<h3>1. Database Structure Check:</h3>";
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
echo "<h3>2. Adding class_type column if needed:</h3>";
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

// Check current classifications
echo "<h3>3. Current Classifications:</h3>";
try {
    $stmt = $pdo->prepare("SELECT * FROM classification ORDER BY class_name ASC");
    $stmt->execute();
    $classifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($classifications)) {
        echo "<p style='color: orange;'>⚠️ No classifications found in database</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Type</th></tr>";
        foreach ($classifications as $classification) {
            echo "<tr>";
            echo "<td>" . $classification['class_id'] . "</td>";
            echo "<td>" . htmlspecialchars($classification['class_name']) . "</td>";
            echo "<td>" . (isset($classification['class_type']) ? $classification['class_type'] : 'N/A') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Add sample classifications if none exist
echo "<h3>4. Adding Sample Classifications:</h3>";
try {
    $count_stmt = $pdo->query("SELECT COUNT(*) FROM classification");
    $count = $count_stmt->fetchColumn();
    
    if ($count == 0) {
        $sample_classifications = [
            ['name' => 'Residential', 'type' => 'land'],
            ['name' => 'Commercial', 'type' => 'land'],
            ['name' => 'Industrial', 'type' => 'land'],
            ['name' => 'Agricultural', 'type' => 'land'],
            ['name' => 'Residential Building', 'type' => 'building'],
            ['name' => 'Commercial Building', 'type' => 'building'],
            ['name' => 'Industrial Building', 'type' => 'building'],
            ['name' => 'Agricultural Machinery', 'type' => 'machinery'],
            ['name' => 'Industrial Machinery', 'type' => 'machinery'],
            ['name' => 'Construction Equipment', 'type' => 'machinery']
        ];
        
        foreach ($sample_classifications as $classification) {
            $stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
            $stmt->execute([$classification['name'], $classification['type']]);
            echo "<p style='color: green;'>✅ Added: " . $classification['name'] . " (Type: " . $classification['type'] . ")</p>";
        }
    } else {
        echo "<p style='color: blue;'>ℹ️ Classifications already exist, skipping sample data</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Test the classification fetching logic
echo "<h3>5. Testing Classification Fetching Logic:</h3>";
try {
    $classifications_stmt = $pdo->prepare("SELECT class_name, class_type FROM classification ORDER BY class_type, class_name");
    $classifications_stmt->execute();
    $classifications = $classifications_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $land_classifications = [];
    $building_classifications = [];
    $machinery_classifications = [];
    
    foreach ($classifications as $classification) {
        if (strtolower($classification['class_type']) == 'land') {
            $land_classifications[] = $classification['class_name'];
        } elseif (strtolower($classification['class_type']) == 'building') {
            $building_classifications[] = $classification['class_name'];
        } elseif (strtolower($classification['class_type']) == 'machinery') {
            $machinery_classifications[] = $classification['class_name'];
        }
    }
    
    echo "<h4>Land Classifications (" . count($land_classifications) . "):</h4>";
    echo "<ul>";
    foreach ($land_classifications as $classification) {
        echo "<li>" . htmlspecialchars($classification) . "</li>";
    }
    echo "</ul>";
    
    echo "<h4>Building Classifications (" . count($building_classifications) . "):</h4>";
    echo "<ul>";
    foreach ($building_classifications as $classification) {
        echo "<li>" . htmlspecialchars($classification) . "</li>";
    }
    echo "</ul>";
    
    echo "<h4>Machinery Classifications (" . count($machinery_classifications) . "):</h4>";
    echo "<ul>";
    foreach ($machinery_classifications as $classification) {
        echo "<li>" . htmlspecialchars($classification) . "</li>";
    }
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<h3>6. Next Steps:</h3>";
echo "<p><a href='assessment_levels.php' class='btn btn-primary'>Go to Assessment Levels</a></p>";
echo "<p><a href='classification_management.php' class='btn btn-secondary'>Go to Classification Management</a></p>";
echo "<p><a href='dashboard.php' class='btn btn-info'>Back to Dashboard</a></p>";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Assessment Classifications Debug</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <!-- Content will be inserted here by PHP -->
    </div>
</body>
</html>
