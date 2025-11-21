<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

echo "<h2>Fix Classification Synchronization</h2>";

try {
    // Get all property types from assessment_levels
    $stmt = $pdo->prepare("SELECT DISTINCT kind, property_type FROM assessment_levels ORDER BY kind, property_type");
    $stmt->execute();
    $assessment_types = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Property Types in Assessment Levels:</h3>";
    echo "<ul>";
    foreach ($assessment_types as $type) {
        echo "<li>" . htmlspecialchars($type['kind']) . " - " . htmlspecialchars($type['property_type']) . "</li>";
    }
    echo "</ul>";
    
    // Check if class_type column exists in classification table
    $column_check = $pdo->query("SHOW COLUMNS FROM classification LIKE 'class_type'");
    $has_class_type = $column_check->rowCount() > 0;
    
    if (!$has_class_type) {
        $pdo->exec("ALTER TABLE classification ADD COLUMN class_type VARCHAR(20) DEFAULT 'land'");
        echo "<p style='color: green;'>✅ Added class_type column to classification table</p>";
    }
    
    $added = 0;
    $updated = 0;
    
    foreach ($assessment_types as $type) {
        $kind = strtolower($type['kind']);
        $property_type = $type['property_type'];
        
        // Check if this property type already exists in classification table
        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = ?");
        $check_stmt->execute([$property_type]);
        $exists = $check_stmt->fetchColumn();
        
        if ($exists == 0) {
            // Add new classification
            $insert_stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
            $insert_stmt->execute([$property_type, $kind]);
            echo "<p style='color: green;'>✅ Added: " . htmlspecialchars($property_type) . " (Type: " . htmlspecialchars($kind) . ")</p>";
            $added++;
        } else {
            // Update existing classification to ensure correct type
            $update_stmt = $pdo->prepare("UPDATE classification SET class_type = ? WHERE class_name = ?");
            $update_stmt->execute([$kind, $property_type]);
            echo "<p style='color: blue;'>🔄 Updated: " . htmlspecialchars($property_type) . " (Type: " . htmlspecialchars($kind) . ")</p>";
            $updated++;
        }
    }
    
    echo "<hr>";
    echo "<h3>Summary:</h3>";
    echo "<p>✅ Added: " . $added . " new classifications</p>";
    echo "<p>🔄 Updated: " . $updated . " existing classifications</p>";
    
    // Show final state
    echo "<h3>Final Classification Table:</h3>";
    $final_stmt = $pdo->query("SELECT class_name, class_type FROM classification ORDER BY class_type, class_name");
    $final_classes = $final_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Class Name</th><th>Class Type</th></tr>";
    foreach ($final_classes as $class) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($class['class_name']) . "</td>";
        echo "<td>" . htmlspecialchars($class['class_type']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='add_assessment.php'>← Back to Add Assessment</a>";
echo "<br><a href='debug_classification_sync.php'>← Check Debug Info</a>";
?>
