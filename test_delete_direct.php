<?php
// test_delete_direct.php - Direct delete test
session_start();
require 'db_connect.php';

echo "<h1>Direct Delete Test</h1>";

// Show current assessments
echo "<h2>Current Assessments</h2>";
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
    
    echo "<h2>Delete Process Debug</h2>";
    echo "<p>Delete request received for assessment ID: " . $assessment_id . "</p>";
    
    try {
        // Check if assessment exists first
        $check_stmt = $pdo->prepare("SELECT id, kind FROM assessment WHERE id = ?");
        $check_stmt->execute([$assessment_id]);
        $assessment_exists = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<p>Assessment check - ID: $assessment_id, Exists: " . ($assessment_exists ? 'Yes' : 'No') . "</p>";
        if ($assessment_exists) {
            echo "<p>Assessment details: " . json_encode($assessment_exists) . "</p>";
        }
        
        if ($assessment_exists) {
            // Delete the assessment record
            $stmt = $pdo->prepare("DELETE FROM assessment WHERE id = ?");
            $result = $stmt->execute([$assessment_id]);
            
            echo "<p>Delete execute result: " . ($result ? 'Success' : 'Failed') . "</p>";
            
            // Verify deletion
            $rowCount = $stmt->rowCount();
            echo "<p>Rows affected by delete: " . $rowCount . "</p>";
            
            // Double-check: verify the record is actually gone
            $verify_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM assessment WHERE id = ?");
            $verify_stmt->execute([$assessment_id]);
            $remaining_count = $verify_stmt->fetch(PDO::FETCH_ASSOC)['count'];
            echo "<p>Records remaining with ID $assessment_id after delete: " . $remaining_count . "</p>";
            
            if ($rowCount > 0) {
                echo "<p style='color: green;'>✅ Assessment deleted successfully!</p>";
                
                if ($remaining_count == 0) {
                    echo "<p style='color: green;'>✅ Database verification: Record completely removed!</p>";
                } else {
                    echo "<p style='color: red;'>❌ Database verification: Record still exists!</p>";
                }
            } else {
                echo "<p style='color: red;'>❌ No rows were deleted</p>";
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
