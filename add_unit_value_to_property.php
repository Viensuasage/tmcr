<?php
/**
 * Add unit_value column to property table
 * This allows properties to store their unit value directly
 */

require 'db_connect.php';

try {
    // Check if column already exists
    $check = $pdo->query("SHOW COLUMNS FROM property LIKE 'unit_value'");
    if ($check->rowCount() > 0) {
        echo "✓ unit_value column already exists in property table<br>";
    } else {
        // Add unit_value column to property table
        $pdo->exec("ALTER TABLE property ADD COLUMN unit_value DECIMAL(15,2) DEFAULT NULL AFTER Area");
        echo "✓ Successfully added unit_value column to property table<br>";
    }
    
    // Update existing properties with unit values from pending_registrations
    echo "<br><strong>Updating existing properties with unit values from registrations...</strong><br>";
    $update_sql = "
        UPDATE property p
        LEFT JOIN (
            SELECT tdn, pin, unit_value,
                   ROW_NUMBER() OVER (PARTITION BY tdn, pin ORDER BY processed_at DESC, id DESC) as rn
            FROM pending_registrations
            WHERE status = 'approved' AND unit_value IS NOT NULL AND unit_value > 0
        ) pr ON (
            (p.tdn IS NOT NULL AND p.tdn != '' AND BINARY p.tdn = BINARY pr.tdn) OR 
            (p.property_Identification_No IS NOT NULL AND p.property_Identification_No != '' AND BINARY p.property_Identification_No = BINARY pr.pin)
        ) AND pr.rn = 1
        SET p.unit_value = pr.unit_value
        WHERE p.unit_value IS NULL AND pr.unit_value IS NOT NULL AND pr.unit_value > 0
    ";
    $updated = $pdo->exec($update_sql);
    echo "✓ Updated $updated properties with unit values from registrations<br>";
    
    // Show summary
    echo "<br><strong>Summary:</strong><br>";
    $total_properties = $pdo->query("SELECT COUNT(*) FROM property")->fetchColumn();
    $with_unit_value = $pdo->query("SELECT COUNT(*) FROM property WHERE unit_value IS NOT NULL AND unit_value > 0")->fetchColumn();
    $without_unit_value = $total_properties - $with_unit_value;
    
    echo "Total properties: $total_properties<br>";
    echo "Properties with unit values: $with_unit_value<br>";
    echo "Properties without unit values: $without_unit_value<br>";
    
    echo "<br><p style='color: green; font-weight: bold;'>✓ Migration completed successfully!</p>";
    echo "<p><a href='assessment_management.php'>Go to Assessment Management</a> | <a href='debug_unit_value.php'>Debug Unit Values</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

