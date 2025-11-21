<?php
// Direct script to add Building assessment levels
require 'db_connect.php';

// Clear existing Building assessment levels
$pdo->exec("DELETE FROM assessment_levels WHERE LOWER(kind) = 'building'");

// Building assessment levels data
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

foreach ($building_levels as $level) {
    $stmt->execute($level);
}

echo "Building assessment levels added successfully!";
?>
