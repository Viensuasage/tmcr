<?php
require 'db_connect.php';

try {
    // Check if assessment_levels table exists, if not create it
    $pdo->exec("CREATE TABLE IF NOT EXISTS assessment_levels (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kind VARCHAR(50) NOT NULL,
        property_type VARCHAR(100) NOT NULL,
        min_value DECIMAL(15,2) NOT NULL,
        max_value DECIMAL(15,2) NOT NULL,
        assessment_level DECIMAL(5,2) NOT NULL,
        effectivity_year INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Check if table is empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM assessment_levels");
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        // Insert default Building Assessment Levels
        $building_levels = [
            ['Building', 'Residential', 0, 175000, 0, 2024],
            ['Building', 'Residential', 176000, 300000, 10, 2024],
            ['Building', 'Residential', 300000, 500000, 20, 2024],
            ['Building', 'Residential', 500000, 750000, 25, 2024],
            ['Building', 'Residential', 750000, 1000000, 30, 2024],
            ['Building', 'Residential', 1000000, 2000000, 35, 2024],
            ['Building', 'Residential', 2000000, 5000000, 40, 2024],
            ['Building', 'Residential', 5000000, 10000000, 50, 2024],
            ['Building', 'Residential', 10000000, 999999999, 60, 2024],
            
            ['Building', 'Agricultural', 0, 300000, 25, 2024],
            ['Building', 'Agricultural', 300000, 500000, 30, 2024],
            ['Building', 'Agricultural', 500000, 750000, 35, 2024],
            ['Building', 'Agricultural', 750000, 1000000, 40, 2024],
            ['Building', 'Agricultural', 1000000, 2000000, 45, 2024],
            ['Building', 'Agricultural', 2000000, 999999999, 50, 2024],
            
            ['Building', 'Commercial/Industrial', 0, 300000, 30, 2024],
            ['Building', 'Commercial/Industrial', 300000, 500000, 35, 2024],
            ['Building', 'Commercial/Industrial', 500000, 750000, 40, 2024],
            ['Building', 'Commercial/Industrial', 750000, 1000000, 50, 2024],
            ['Building', 'Commercial/Industrial', 1000000, 2000000, 60, 2024],
            ['Building', 'Commercial/Industrial', 2000000, 5000000, 70, 2024],
            ['Building', 'Commercial/Industrial', 5000000, 10000000, 75, 2024],
            ['Building', 'Commercial/Industrial', 10000000, 999999999, 80, 2024]
        ];

        // Insert default Land Assessment Levels
        $land_levels = [
            ['Land', 'Residential', 0, 999999999, 9, 2024],
            ['Land', 'Agricultural', 0, 999999999, 22, 2024],
            ['Land', 'Commercial', 0, 999999999, 23, 2024],
            ['Land', 'Industrial', 0, 999999999, 23, 2024],
            ['Land', 'Mineral', 0, 999999999, 20, 2024],
            ['Land', 'Timber Land', 0, 999999999, 20, 2024]
        ];

        // Insert default Machinery Assessment Levels
        $machinery_levels = [
            ['Machinery', 'Residential', 0, 999999999, 80, 2024],
            ['Machinery', 'Agricultural', 0, 999999999, 80, 2024],
            ['Machinery', 'Commercial/Industrial', 0, 999999999, 80, 2024]
        ];

        // Prepare insert statement
        $stmt = $pdo->prepare("INSERT INTO assessment_levels (kind, property_type, min_value, max_value, assessment_level, effectivity_year) VALUES (?, ?, ?, ?, ?, ?)");

        // Insert all levels
        $all_levels = array_merge($building_levels, $land_levels, $machinery_levels);
        
        foreach ($all_levels as $level) {
            $stmt->execute($level);
        }

        echo "✅ Default assessment levels inserted successfully!\n";
        echo "📊 Building: " . count($building_levels) . " levels\n";
        echo "🗺️ Land: " . count($land_levels) . " levels\n";
        echo "⚙️ Machinery: " . count($machinery_levels) . " levels\n";
        echo "📈 Total: " . count($all_levels) . " assessment levels\n";
        
    } else {
        echo "ℹ️ Assessment levels table already contains data. Skipping insertion.\n";
        echo "📊 Current count: " . $count . " assessment levels\n";
    }

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
