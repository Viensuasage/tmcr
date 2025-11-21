<?php
// test_delete_verify.php - Test delete functionality
session_start();
require 'db_connect.php';

echo "<h1>Delete Function Test</h1>";

// Show current assessments
echo "<h2>Current Assessments (Before Delete)</h2>";
try {
    $stmt = $pdo->query("SELECT id, kind FROM assessment ORDER BY id DESC LIMIT 5");
    $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($assessments)) {
        echo "<p>No assessments found</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Kind</th></tr>";
        foreach ($assessments as $assessment) {
            echo "<tr>";
            echo "<td>" . $assessment['id'] . "</td>";
            echo "<td>" . $assessment['kind'] . "</td>";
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
    
    echo "<h2>Delete Process</h2>";
    echo "<p>Delete request received for assessment ID: " . $assessment_id . "</p>";
    
    try {
        // Check if assessment exists first
        $check_stmt = $pdo->prepare("SELECT id, kind FROM assessment WHERE id = ?");
        $check_stmt->execute([$assessment_id]);
        $assessment_exists = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($assessment_exists) {
            echo "<p>Assessment found: " . json_encode($assessment_exists) . "</p>";
            
            // Delete the assessment record
            $stmt = $pdo->prepare("DELETE FROM assessment WHERE id = ?");
            $stmt->execute([$assessment_id]);
            
            // Verify deletion
            $rowCount = $stmt->rowCount();
            echo "<p>Rows affected by delete: " . $rowCount . "</p>";
            
            if ($rowCount > 0) {
                echo "<p style='color: green;'>✅ Assessment deleted successfully!</p>";
                
                // Double-check: verify the record is actually gone
                $verify_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM assessment WHERE id = ?");
                $verify_stmt->execute([$assessment_id]);
                $remaining_count = $verify_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                echo "<p>Records remaining with ID $assessment_id after delete: " . $remaining_count . "</p>";
                
                if ($remaining_count == 0) {
                    echo "<p style='color: green;'>✅ Database verification: Record completely removed!</p>";
                } else {
                    echo "<p style='color: red;'>❌ Database verification: Record still exists!</p>";
                }
            } else {
                echo "<p style='color: red;'>❌ No rows were deleted</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Assessment not found with ID: " . $assessment_id . "</p>";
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
        $stmt = $pdo->query("SELECT id, kind FROM assessment ORDER BY id DESC LIMIT 5");
        $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($assessments)) {
            echo "<p>No assessments found</p>";
        } else {
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>ID</th><th>Kind</th></tr>";
            foreach ($assessments as $assessment) {
                echo "<tr>";
                echo "<td>" . $assessment['id'] . "</td>";
                echo "<td>" . $assessment['kind'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    }
}
?>
