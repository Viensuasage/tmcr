<?php
// Debug script for the specific CANDELARIO case
require_once 'config/database.php';

echo "<h2>Debug: CANDELARIO, PAUL JOSHUA Case</h2>";

try {
    $pdo = new PDO($dsn, $username, $password, $options);
    echo "<p>✅ Database connected successfully</p>";
    
    // Test the name matching logic
    require_once 'ocr/process_id.php';
    
    $processor = new IDOCRProcessor();
    
    echo "<h3>1. Testing Name Normalization</h3>";
    $idName = "CANDELARIO, PAUL JOSHUA";
    $normalized = $processor->normalizeText($idName);
    echo "<p><strong>ID Name:</strong> '$idName'</p>";
    echo "<p><strong>Normalized:</strong> '$normalized'</p>";
    
    // Test with different possible database name formats
    $testNames = [
        "PAUL JOSHUA CANDELARIO",
        "CANDELARIO PAUL JOSHUA", 
        "Paul Joshua Candelario",
        "Candelario, Paul Joshua",
        "CANDELARIO, PAUL J.",
        "Paul J. Candelario"
    ];
    
    echo "<h3>2. Testing Name Matching</h3>";
    foreach ($testNames as $testName) {
        $normalizedTest = $processor->normalizeText($testName);
        $match = $processor->namesRoughMatch($idName, $testName);
        echo "<p><strong>Testing:</strong> '$testName'</p>";
        echo "<p><strong>Normalized:</strong> '$normalizedTest'</p>";
        echo "<p><strong>Match:</strong> " . ($match ? "✅ YES" : "❌ NO") . "</p>";
        echo "<hr>";
    }
    
    echo "<h3>3. Database Query - Find Property Records</h3>";
    
    // Search for any properties with similar names
    $searchTerms = ['CANDELARIO', 'PAUL', 'JOSHUA'];
    
    foreach ($searchTerms as $term) {
        echo "<h4>Searching for: '$term'</h4>";
        
        $stmt = $pdo->prepare("
            SELECT id, full_name, address, tdn 
            FROM property_owners 
            WHERE full_name LIKE ? 
            LIMIT 10
        ");
        $stmt->execute(["%$term%"]);
        $results = $stmt->fetchAll();
        
        if ($results) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Full Name</th><th>Address</th><th>TDN</th></tr>";
            foreach ($results as $row) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
                echo "<td>" . htmlspecialchars(substr($row['address'], 0, 50)) . "...</td>";
                echo "<td>" . htmlspecialchars($row['tdn']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>No records found for '$term'</p>";
        }
    }
    
    echo "<h3>4. Current Property Search</h3>";
    
    // Check if there's a current property being processed
    if (isset($_GET['property_id'])) {
        $propertyId = $_GET['property_id'];
        echo "<p><strong>Property ID from URL:</strong> $propertyId</p>";
        
        $stmt = $pdo->prepare("
            SELECT po.id, po.full_name, po.address, po.tdn, p.property_title
            FROM property_owners po
            LEFT JOIN properties p ON po.id = p.owner_id
            WHERE po.id = ?
        ");
        $stmt->execute([$propertyId]);
        $owner = $stmt->fetch();
        
        if ($owner) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>Field</th><th>Value</th></tr>";
            echo "<tr><td>Owner ID</td><td>" . htmlspecialchars($owner['id']) . "</td></tr>";
            echo "<tr><td>Full Name</td><td>" . htmlspecialchars($owner['full_name']) . "</td></tr>";
            echo "<tr><td>Address</td><td>" . htmlspecialchars($owner['address']) . "</td></tr>";
            echo "<tr><td>TDN</td><td>" . htmlspecialchars($owner['tdn']) . "</td></tr>";
            echo "<tr><td>Property Title</td><td>" . htmlspecialchars($owner['property_title']) . "</td></tr>";
            echo "</table>";
            
            // Test matching with this specific owner
            echo "<h4>Testing Match with Database Owner:</h4>";
            $dbName = $owner['full_name'];
            $match = $processor->namesRoughMatch($idName, $dbName);
            echo "<p><strong>ID Name:</strong> '$idName'</p>";
            echo "<p><strong>DB Name:</strong> '$dbName'</p>";
            echo "<p><strong>Match Result:</strong> " . ($match ? "✅ YES" : "❌ NO") . "</p>";
            
        } else {
            echo "<p>No owner found for property ID: $propertyId</p>";
        }
    } else {
        echo "<p>No property_id in URL. Add ?property_id=X to test specific property.</p>";
    }
    
} catch (PDOException $e) {
    echo "<p>❌ Database connection failed: " . $e->getMessage() . "</p>";
}
?>

