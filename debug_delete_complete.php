<?php
// debug_delete_complete.php - Complete delete debugging
session_start();
require 'db_connect.php';

echo "<h1>Complete Delete Debug</h1>";

// Show current assessments
echo "<h2>Current Assessments</h2>";
try {
    $stmt = $pdo->query("SELECT id, kind, Property_ID FROM assessment ORDER BY id DESC LIMIT 5");
    $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($assessments)) {
        echo "<p>No assessments found</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Kind</th><th>Property_ID</th></tr>";
        foreach ($assessments as $assessment) {
            echo "<tr>";
            echo "<td>" . $assessment['id'] . "</td>";
            echo "<td>" . $assessment['kind'] . "</td>";
            echo "<td>" . $assessment['Property_ID'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

// Handle delete action
if (isset($_POST['delete_assessment'])) {
    $assessment_id = $_POST['assessment_id'];
    
    echo "<h2>Delete Process Debug</h2>";
    echo "<p>Delete request received for assessment ID: " . $assessment_id . "</p>";
    
    try {
        // Check if assessment exists first
        $check_stmt = $pdo->prepare("SELECT id, kind, Property_ID FROM assessment WHERE id = ?");
        $check_stmt->execute([$assessment_id]);
        $assessment_exists = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<p>Assessment check - ID: $assessment_id, Exists: " . ($assessment_exists ? 'Yes' : 'No') . "</p>";
        if ($assessment_exists) {
            echo "<p>Assessment details: " . json_encode($assessment_exists) . "</p>";
            
            // Check for foreign key constraints
            $property_id = $assessment_exists['Property_ID'];
            echo "<p>Property ID: " . $property_id . "</p>";
            
            // Check if property exists
            if ($property_id) {
                $prop_stmt = $pdo->prepare("SELECT Property_ID FROM property WHERE Property_ID = ?");
                $prop_stmt->execute([$property_id]);
                $property_exists = $prop_stmt->fetch(PDO::FETCH_ASSOC);
                echo "<p>Property exists: " . ($property_exists ? 'Yes' : 'No') . "</p>";
            }
            
            // Check for other tables that might reference this assessment
            $ref_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_NAME = 'assessment'");
            $ref_stmt->execute();
            $references = $ref_stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "<p>Tables referencing assessment: " . count($references) . "</p>";
            
            // Try to delete with transaction
            echo "<p>Starting delete transaction...</p>";
            $pdo->beginTransaction();
            
            try {
                // Delete the assessment record
                $stmt = $pdo->prepare("DELETE FROM assessment WHERE id = ?");
                $result = $stmt->execute([$assessment_id]);
                
                echo "<p>Delete execute result: " . ($result ? 'Success' : 'Failed') . "</p>";
                
                // Verify deletion
                $rowCount = $stmt->rowCount();
                echo "<p>Rows affected by delete: " . $rowCount . "</p>";
                
                if ($rowCount > 0) {
                    // Commit the transaction
                    $pdo->commit();
                    echo "<p style='color: green;'>✅ Transaction committed successfully!</p>";
                    
                    // Double-check: verify the record is actually gone
                    $verify_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM assessment WHERE id = ?");
                    $verify_stmt->execute([$assessment_id]);
                    $remaining_count = $verify_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    echo "<p>Records remaining with ID $assessment_id after delete: " . $remaining_count . "</p>";
                    
                    if ($remaining_count == 0) {
                        echo "<p style='color: green;'>✅ Assessment deleted successfully!</p>";
                    } else {
                        echo "<p style='color: red;'>❌ Database verification: Record still exists!</p>";
                    }
                } else {
                    // Rollback if no rows affected
                    $pdo->rollback();
                    echo "<p style='color: red;'>❌ No rows were deleted - transaction rolled back</p>";
                }
            } catch (Exception $e) {
                // Rollback on error
                $pdo->rollback();
                echo "<p style='color: red;'>❌ Error during delete - transaction rolled back: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Assessment not found - cannot delete</p>";
        }
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
    }
}

// Show a simple delete form
echo "<h2>Test Delete Form</h2>";
echo "<form method='POST'>";
echo "<input type='text' name='assessment_id' placeholder='Enter Assessment ID' required>";
echo "<button type='submit' name='delete_assessment'>Delete Assessment</button>";
echo "</form>";

// Show assessments after delete (if any)
if (isset($_POST['delete_assessment'])) {
    echo "<h2>Current Assessments (After Delete)</h2>";
    try {
        $stmt = $pdo->query("SELECT id, kind, Property_ID FROM assessment ORDER BY id DESC LIMIT 5");
        $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($assessments)) {
            echo "<p>No assessments found</p>";
        } else {
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>ID</th><th>Kind</th><th>Property_ID</th></tr>";
            foreach ($assessments as $assessment) {
                echo "<tr>";
                echo "<td>" . $assessment['id'] . "</td>";
                echo "<td>" . $assessment['kind'] . "</td>";
                echo "<td>" . $assessment['Property_ID'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    }
}

// Show database structure
echo "<h2>Database Structure</h2>";
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Tables in database:</p><ul>";
    foreach ($tables as $table) {
        echo "<li>" . $table . "</li>";
    }
    echo "</ul>";
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
