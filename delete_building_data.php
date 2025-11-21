<?php
echo "Deleting all Building assessment levels from database...\n\n";

try {
    require 'db_connect.php';
    echo "Database connection successful!\n\n";
    
    // First, let's see what Building assessment levels exist
    $stmt = $pdo->query("SELECT COUNT(*) FROM assessment_levels WHERE LOWER(kind) = 'building'");
    $count = $stmt->fetchColumn();
    echo "Found $count Building assessment levels in database.\n\n";
    
    if ($count > 0) {
        echo "Existing Building assessment levels:\n";
        $stmt = $pdo->query("SELECT * FROM assessment_levels WHERE LOWER(kind) = 'building' ORDER BY property_type, min_value");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "ID: {$row['id']}, Kind: '{$row['kind']}', Property Type: '{$row['property_type']}', Min: ₱" . number_format($row['min_value']) . ", Max: ₱" . number_format($row['max_value']) . ", Level: {$row['assessment_level']}%\n";
        }
        
        echo "\nDeleting all Building assessment levels...\n";
        $delete_stmt = $pdo->prepare("DELETE FROM assessment_levels WHERE LOWER(kind) = 'building'");
        $delete_stmt->execute();
        echo "✅ Successfully deleted $count Building assessment levels!\n\n";
    } else {
        echo "No Building assessment levels found to delete.\n\n";
    }
    
    // Show remaining assessment levels
    echo "Remaining assessment levels in database:\n";
    $stmt = $pdo->query("SELECT kind, COUNT(*) as count FROM assessment_levels GROUP BY kind ORDER BY kind");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "Kind: '{$row['kind']}' - {$row['count']} records\n";
    }
    
    echo "\n🎉 Building assessment levels have been completely removed from the database!\n";
    
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "General Error: " . $e->getMessage() . "\n";
}
?>
