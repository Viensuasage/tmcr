<?php
session_start();
require 'db_connect.php';

echo "<h2>Debug AJAX Test</h2>";

// Test the exact same logic that the AJAX call uses
$kind = 'Building';
$propertyClass = 'Sample';
$marketValue = 1000000;

echo "<h3>Testing: Kind = $kind, Property Class = $propertyClass, Market Value = $marketValue</h3>";

try {
    $currentYear = date('Y');
    
    // First try with current year
    $stmt = $pdo->prepare("
        SELECT assessment_level 
        FROM assessment_levels 
        WHERE LOWER(kind) = LOWER(?) 
        AND LOWER(property_type) = LOWER(?) 
        AND ? BETWEEN min_value AND max_value 
        AND effectivity_year = ?
        ORDER BY assessment_level DESC 
        LIMIT 1
    ");
    
    $stmt->execute([$kind, $propertyClass, $marketValue, $currentYear]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'>✅ Found assessment level: " . $result['assessment_level'] . "% (with year restriction)</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ No result with year restriction, trying without year...</p>";
        
        // If no result with current year, try without year restriction
        $stmt = $pdo->prepare("
            SELECT assessment_level 
            FROM assessment_levels 
            WHERE LOWER(kind) = LOWER(?) 
            AND LOWER(property_type) = LOWER(?) 
            AND ? BETWEEN min_value AND max_value 
            ORDER BY assessment_level DESC 
            LIMIT 1
        ");
        
        $stmt->execute([$kind, $propertyClass, $marketValue]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo "<p style='color: green;'>✅ Found assessment level: " . $result['assessment_level'] . "% (without year restriction)</p>";
        } else {
            echo "<p style='color: red;'>❌ No assessment level found!</p>";
            
            // Show what's available for Building
            $stmt2 = $pdo->prepare("SELECT property_type, min_value, max_value, assessment_level FROM assessment_levels WHERE LOWER(kind) = LOWER('Building') ORDER BY property_type, min_value");
            $stmt2->execute();
            $building_levels = $stmt2->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h4>Available Building assessment levels:</h4>";
            if (empty($building_levels)) {
                echo "<p style='color: red;'>❌ No Building assessment levels found in database!</p>";
            } else {
                echo "<table border='1' style='border-collapse: collapse;'>";
                echo "<tr><th>Property Type</th><th>Min Value</th><th>Max Value</th><th>Assessment Level</th></tr>";
                foreach ($building_levels as $level) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($level['property_type']) . "</td>";
                    echo "<td>P" . number_format($level['min_value'], 2) . "</td>";
                    echo "<td>P" . number_format($level['max_value'], 2) . "</td>";
                    echo "<td>" . $level['assessment_level'] . "%</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
        }
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>Test AJAX Call</h3>";
echo "<p>Click the button below to test the actual AJAX call:</p>";
echo "<button onclick='testAjax()' class='btn btn-primary'>Test AJAX Call</button>";
echo "<div id='ajax-result' style='margin-top: 10px; padding: 10px; border: 1px solid #ccc;'></div>";

?>

<script>
async function testAjax() {
    const resultDiv = document.getElementById('ajax-result');
    resultDiv.innerHTML = 'Testing AJAX call...';
    
    try {
        const response = await fetch('get_assessment_level.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'kind=Building&property_class=Sample&market_value=1000000'
        });
        
        const data = await response.json();
        
        resultDiv.innerHTML = '<h4>AJAX Response:</h4><pre>' + JSON.stringify(data, null, 2) + '</pre>';
        
        if (data.success) {
            resultDiv.style.backgroundColor = '#d4edda';
            resultDiv.style.color = '#155724';
        } else {
            resultDiv.style.backgroundColor = '#f8d7da';
            resultDiv.style.color = '#721c24';
        }
        
    } catch (error) {
        resultDiv.innerHTML = '<h4>AJAX Error:</h4><pre>' + error.message + '</pre>';
        resultDiv.style.backgroundColor = '#f8d7da';
        resultDiv.style.color = '#721c24';
    }
}
</script>

<br><br>
<a href='add_assessment.php'>← Back to Add Assessment</a>
<a href='fix_assessment_system.php'>← Run Fix Script</a>
