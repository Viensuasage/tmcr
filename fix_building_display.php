<?php
echo "=== Building Assessment Levels Fix Script ===\n\n";

try {
    require 'db_connect.php';
    echo "✅ Database connection successful!\n\n";
    
    // Check current Building assessment levels
    $stmt = $pdo->query("SELECT COUNT(*) FROM assessment_levels WHERE LOWER(kind) = 'building'");
    $count = $stmt->fetchColumn();
    echo "Current Building assessment levels in database: $count\n\n";
    
    if ($count > 0) {
        echo "Existing Building assessment levels:\n";
        $stmt = $pdo->query("SELECT * FROM assessment_levels WHERE LOWER(kind) = 'building' ORDER BY property_type, min_value");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "ID: {$row['id']}, Kind: '{$row['kind']}', Property Type: '{$row['property_type']}', Min: ₱" . number_format($row['min_value']) . ", Max: ₱" . number_format($row['max_value']) . ", Level: {$row['assessment_level']}%\n";
        }
    } else {
        echo "No Building assessment levels found. Adding them now...\n\n";
        
        // Clear any existing Building assessment levels first
        $delete_stmt = $pdo->prepare("DELETE FROM assessment_levels WHERE LOWER(kind) = 'building'");
        $delete_stmt->execute();
        
        // Building assessment levels based on the user's specification
        $building_levels = [
            // (b) Agricultural Buildings
            ['Building', 'Agricultural', 0, 300000, 25, 2025],
            ['Building', 'Agricultural', 300000, 500000, 30, 2025],
            ['Building', 'Agricultural', 500000, 750000, 35, 2025],
            ['Building', 'Agricultural', 750000, 1000000, 40, 2025],
            ['Building', 'Agricultural', 1000000, 2000000, 46, 2025],
            ['Building', 'Agricultural', 2000000, 999999999, 50, 2025],
            
            // (c) Commercial/Industrial Buildings
            ['Building', 'Commercial/Industrial', 0, 300000, 30, 2025],
            ['Building', 'Commercial/Industrial', 300000, 500000, 35, 2025],
            ['Building', 'Commercial/Industrial', 500000, 750000, 40, 2025],
            ['Building', 'Commercial/Industrial', 750000, 1000000, 50, 2025],
            ['Building', 'Commercial/Industrial', 1000000, 2000000, 60, 2025],
            ['Building', 'Commercial/Industrial', 2000000, 5000000, 70, 2025],
            ['Building', 'Commercial/Industrial', 5000000, 10000000, 75, 2025],
            ['Building', 'Commercial/Industrial', 10000000, 999999999, 80, 2025],
            
            // Residential Buildings
            ['Building', 'Residential', 0, 175000, 0, 2025],
            ['Building', 'Residential', 176000, 300000, 10, 2025],
            ['Building', 'Residential', 300000, 500000, 20, 2025],
            ['Building', 'Residential', 500000, 750000, 25, 2025],
            ['Building', 'Residential', 750000, 1000000, 30, 2025],
            ['Building', 'Residential', 1000000, 2000000, 35, 2025],
            ['Building', 'Residential', 2000000, 5000000, 40, 2025],
            ['Building', 'Residential', 5000000, 10000000, 50, 2025],
            ['Building', 'Residential', 10000000, 999999999, 60, 2025]
        ];
        
        // Insert the assessment levels
        $stmt = $pdo->prepare("INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year) VALUES (?, ?, ?, ?, ?, ?)");
        
        $inserted_count = 0;
        foreach ($building_levels as $level) {
            $stmt->execute($level);
            $inserted_count++;
            echo "Added: {$level[0]} - {$level[1]} - ₱" . number_format($level[2]) . " to ₱" . number_format($level[3]) . " - {$level[4]}%\n";
        }
        
        echo "\n✅ Successfully added $inserted_count Building assessment levels!\n\n";
    }
    
    // Show final state
    echo "Final Building assessment levels in database:\n";
    $stmt = $pdo->query("SELECT * FROM assessment_levels WHERE LOWER(kind) = 'building' ORDER BY property_type, min_value");
    $final_count = 0;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "ID: {$row['id']}, Kind: '{$row['kind']}', Property Type: '{$row['property_type']}', Min: ₱" . number_format($row['min_value']) . ", Max: ₱" . number_format($row['max_value']) . ", Level: {$row['assessment_level']}%\n";
        $final_count++;
    }
    
    echo "\nTotal Building assessment levels: $final_count\n";
    echo "\n🎉 Building assessment levels are now ready!\n";
    echo "Go to assessment_levels.php to see them displayed.\n";
    
} catch (PDOException $e) {
    echo "❌ Database Error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ General Error: " . $e->getMessage() . "\n";
}
?>
