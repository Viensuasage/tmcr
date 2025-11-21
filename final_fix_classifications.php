<?php
session_start();
require 'db_connect.php';

// Only superadmin can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Final Classification Fix</h2>";

// Step 1: Show current state
echo "<h3>Step 1: Current Database State</h3>";
try {
    $stmt = $pdo->query("SELECT class_name, class_type FROM classification ORDER BY class_name");
    $current = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Classification Name</th><th>Current Type</th></tr>";
    foreach ($current as $class) {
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

// Step 2: Clear all existing classifications and re-add them correctly
echo "<h3>Step 2: Clearing and Re-adding Classifications</h3>";

try {
    // Clear all existing classifications
    $pdo->exec("DELETE FROM classification");
    echo "<p style='color: blue;'>🔄 Cleared all existing classifications</p>";
    
    // Define all classifications with correct types
    $classifications = [
        // Land classifications
        ['name' => 'Residential', 'type' => 'land'],
        ['name' => 'Commercial', 'type' => 'land'],
        ['name' => 'Industrial', 'type' => 'land'],
        ['name' => 'Timber Land', 'type' => 'land'],
        ['name' => 'Agricultural', 'type' => 'land'],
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
    
    // Add all classifications
    foreach ($classifications as $class) {
        $stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
        $stmt->execute([$class['name'], $class['type']]);
        echo "<p style='color: green;'>✅ Added: {$class['name']} (Type: {$class['type']})</p>";
        $added++;
    }
    
    echo "<p style='color: green;'>✅ Total added: $added classifications</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// Step 3: Show final result
echo "<h3>Step 3: Final Database State</h3>";
try {
    $stmt = $pdo->prepare("SELECT class_name, class_type FROM classification ORDER BY class_type, class_name");
    $stmt->execute();
    $final = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Classification Name</th><th>Type</th></tr>";
    foreach ($final as $class) {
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

// Step 4: Show what should appear in each table
echo "<h3>Step 4: Expected Display in Classification Management</h3>";

echo "<h4>Kind: Land (Specific to Land only)</h4>";
echo "<ul>";
echo "<li>Residential</li>";
echo "<li>Commercial</li>";
echo "<li>Industrial</li>";
echo "<li>Timber Land</li>";
echo "<li>Agricultural</li>";
echo "<li>Mineral</li>";
echo "</ul>";

echo "<h4>Kind: Building (Specific to Building only)</h4>";
echo "<ul>";
echo "<li>Commercial/Industrial</li>";
echo "<li>Agricultural</li>";
echo "<li>Residential</li>";
echo "</ul>";

echo "<h4>Kind: Machinery (Specific to Machinery only)</h4>";
echo "<ul>";
echo "<li>Agricultural</li>";
echo "<li>Residential</li>";
echo "<li>Commercial</li>";
echo "</ul>";

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<p><a href='classification_management.php' class='btn btn-primary'>View Classification Management</a></p>";
echo "<p><a href='dashboard.php' class='btn btn-secondary'>Back to Dashboard</a></p>";
?>
