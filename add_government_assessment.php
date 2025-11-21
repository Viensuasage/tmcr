<?php
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    echo "Unauthorized access";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $kind = trim($_POST['kind']);
    $property_type = trim($_POST['property_type']);
    $min_value = floatval($_POST['min_value']);
    $max_value = floatval($_POST['max_value']);
    $assessment_level = floatval($_POST['assessment_level']);
    $effectivity_year = intval($_POST['effectivity_year']);
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Add assessment level
        $stmt = $pdo->prepare("INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$kind, $property_type, $min_value, $max_value, $assessment_level, $effectivity_year]);
        
        // Check if property_type already exists in classification table
        $check_class_stmt = $pdo->prepare("SELECT COUNT(*) FROM classification WHERE class_name = ?");
        $check_class_stmt->execute([$property_type]);
        $class_exists = $check_class_stmt->fetchColumn();
        
        if ($class_exists == 0) {
            // Add property_type to classification table
            try {
                // Check if class_type column exists
                $column_check = $pdo->query("SHOW COLUMNS FROM classification LIKE 'class_type'");
                $has_class_type = $column_check->rowCount() > 0;
                
                if ($has_class_type) {
                    // Insert with class_type column - convert kind to lowercase
                    $class_type = strtolower($kind);
                    $class_stmt = $pdo->prepare("INSERT INTO classification (class_name, class_type) VALUES (?, ?)");
                    $class_stmt->execute([$property_type, $class_type]);
                } else {
                    // Insert without class_type column
                    $class_stmt = $pdo->prepare("INSERT INTO classification (class_name) VALUES (?)");
                    $class_stmt->execute([$property_type]);
                }
            } catch (PDOException $e) {
                // If classification table doesn't exist or has issues, continue without it
            }
        }
        
        // Commit transaction
        $pdo->commit();
        
        echo "<div class='success'>✅ Success! Government assessment level added successfully!</div>";
        echo "<p><strong>Details:</strong></p>";
        echo "<ul>";
        echo "<li><strong>Kind:</strong> $kind</li>";
        echo "<li><strong>Property Classification:</strong> $property_type</li>";
        echo "<li><strong>Market Value Range:</strong> ₱" . number_format($min_value) . " - ₱" . number_format($max_value) . "</li>";
        echo "<li><strong>Assessment Level:</strong> $assessment_level%</li>";
        echo "<li><strong>Year:</strong> $effectivity_year</li>";
        echo "</ul>";
        echo "<p><strong>Next Steps:</strong></p>";
        echo "<ol>";
        echo "<li>Go to <a href='add_assessment.php'>add_assessment.php</a></li>";
        echo "<li>Select '$kind' as Kind</li>";
        echo "<li>Select '$property_type' as Class</li>";
        echo "<li>Enter a market value between ₱" . number_format($min_value) . " and ₱" . number_format($max_value) . "</li>";
        echo "<li>The assessment level of $assessment_level% should now display automatically!</li>";
        echo "</ol>";
        
    } catch (PDOException $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
    }
} else {
    echo "<div class='error'>❌ No data submitted</div>";
}
?>
