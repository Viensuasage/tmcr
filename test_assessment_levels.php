<?php
session_start();
require 'db_connect.php';

echo "<h2>Assessment Levels in Database</h2>";

try {
    $stmt = $pdo->query("SELECT * FROM assessment_levels ORDER BY kind, property_type, min_value");
    $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($levels)) {
        echo "<p style='color: red;'>No assessment levels found in database!</p>";
        echo "<p>You need to add assessment levels first in the Assessment Levels management page.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Kind</th><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th><th>Year</th></tr>";
        
        foreach ($levels as $level) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($level['id']) . "</td>";
            echo "<td>" . htmlspecialchars($level['kind']) . "</td>";
            echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
            echo "<td>" . htmlspecialchars($level['min_value']) . "</td>";
            echo "<td>" . htmlspecialchars($level['max_value']) . "</td>";
            echo "<td>" . htmlspecialchars($level['assessment_level']) . "%</td>";
            echo "<td>" . htmlspecialchars($level['effectivity_year']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='add_assessment.php'>← Back to Add Assessment</a>";
?>
