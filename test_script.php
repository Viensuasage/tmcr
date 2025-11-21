<?php
echo "=== PHP Test Script ===\n\n";

echo "✅ PHP is working!\n\n";

try {
    echo "Testing database connection...\n";
    require 'db_connect.php';
    echo "✅ Database connection successful!\n\n";
    
    echo "Testing assessment_levels table...\n";
    $stmt = $pdo->query("SELECT COUNT(*) FROM assessment_levels");
    $total_count = $stmt->fetchColumn();
    echo "✅ Total assessment levels in database: $total_count\n\n";
    
    echo "Testing Building assessment levels...\n";
    $stmt = $pdo->query("SELECT COUNT(*) FROM assessment_levels WHERE LOWER(kind) = 'building'");
    $building_count = $stmt->fetchColumn();
    echo "✅ Building assessment levels in database: $building_count\n\n";
    
    if ($building_count > 0) {
        echo "Building assessment levels found:\n";
        $stmt = $pdo->query("SELECT * FROM assessment_levels WHERE LOWER(kind) = 'building' ORDER BY property_type, min_value LIMIT 5");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "- ID: {$row['id']}, Kind: '{$row['kind']}', Property Type: '{$row['property_type']}', Min: ₱" . number_format($row['min_value']) . ", Max: ₱" . number_format($row['max_value']) . ", Level: {$row['assessment_level']}%\n";
        }
    } else {
        echo "No Building assessment levels found.\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Database Error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ General Error: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";
?>
