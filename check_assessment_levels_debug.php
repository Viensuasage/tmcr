<?php
session_start();
require 'db_connect.php';

header('Content-Type: application/json');

try {
    // Get all assessment levels for Land - Agricultural
    $stmt = $pdo->prepare("
        SELECT 
            kind,
            property_type,
            min_value,
            max_value,
            assessment_level,
            effectivity_year
        FROM assessment_levels 
        WHERE LOWER(kind) = 'land' 
        AND LOWER(property_type) LIKE '%agricultural%'
        ORDER BY min_value ASC
    ");
    
    $stmt->execute();
    $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if 4009900 falls in any range
    $unitValue = 4009900.00;
    $matchFound = false;
    $matchingLevel = null;
    
    foreach ($levels as $level) {
        if ($unitValue >= $level['min_value'] && $unitValue <= $level['max_value']) {
            $matchFound = true;
            $matchingLevel = $level;
            break;
        }
    }
    
    // Also get all kinds and property types
    $allKinds = $pdo->query("SELECT DISTINCT kind FROM assessment_levels ORDER BY kind")->fetchAll(PDO::FETCH_COLUMN);
    $allTypes = $pdo->query("SELECT DISTINCT property_type FROM assessment_levels ORDER BY property_type")->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode([
        'success' => true,
        'unit_value_to_check' => $unitValue,
        'match_found' => $matchFound,
        'matching_level' => $matchingLevel,
        'all_land_agricultural_levels' => $levels,
        'all_kinds_in_db' => $allKinds,
        'all_property_types_in_db' => $allTypes,
        'total_levels' => count($levels)
    ], JSON_PRETTY_PRINT);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>

