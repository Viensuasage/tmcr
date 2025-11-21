<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

echo "<h2>Adding HEHHEH for Building Kind</h2>";

try {
    // Check if HEHHEH already exists for Building
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM assessment_levels WHERE kind = 'Building' AND property_type = 'HEHHEH'");
    $check_stmt->execute();
    $exists = $check_stmt->fetchColumn();
    
    if ($exists > 0) {
        echo "<p style='color: orange;'>⚠️ HEHHEH already exists for Building kind!</p>";
    } else {
        // Add HEHHEH for Building kind
        $stmt = $pdo->prepare("INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute(['Building', 'HEHHEH', 2000.00, 3000.00, 5.00, 2025]);
        
        echo "<p style='color: green;'>✅ Successfully added HEHHEH for Building kind!</p>";
        echo "<p>Property Type: HEHHEH</p>";
        echo "<p>Kind: Building</p>";
        echo "<p>Market Value Range: P2,000 - P3,000</p>";
        echo "<p>Assessment Level: 5.00%</p>";
        echo "<p>Year: 2025</p>";
    }
    
    // Also add to classification table if it doesn't exist
    $check_class_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = 'HEHHEH' AND class_type = 'building'");
    $check_class_stmt->execute();
    $class_exists = $check_class_stmt->fetchColumn();
    
    if ($class_exists == 0) {
        try {
            $class_stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
            $class_stmt->execute(['HEHHEH', 'building']);
            echo "<p style='color: green;'>✅ Added HEHHEH to classification table as building type</p>";
        } catch (PDOException $e) {
            echo "<p style='color: orange;'>⚠️ Could not add to classification table: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ HEHHEH already exists in classification table</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='add_assessment.php'>← Back to Add Assessment</a>";
echo "<br><a href='check_assessment_levels.php'>← Check All Assessment Levels</a>";
?>
