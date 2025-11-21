<?php
// Setup script for Tax Declaration module on Fizella hosting
// Run this once after uploading files to create necessary database tables

require 'db_connect.php';

echo "<h2>Tax Declaration Module Setup for Fizella Hosting</h2>";

try {
    // Create tax_declarations table
    $sql1 = "CREATE TABLE IF NOT EXISTS `tax_declarations` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `tdn` varchar(50) NOT NULL,
        `owner_id` int(11) NOT NULL,
        `generated_by` int(11) NOT NULL,
        `generated_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `status` enum('draft','final','printed') DEFAULT 'draft',
        PRIMARY KEY (`id`),
        KEY `tdn` (`tdn`),
        KEY `owner_id` (`owner_id`),
        KEY `generated_by` (`generated_by`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($sql1);
    echo "<p style='color: green;'>✅ tax_declarations table created successfully</p>";
    
    // Create tax_declaration_properties table
    $sql2 = "CREATE TABLE IF NOT EXISTS `tax_declaration_properties` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `declaration_id` int(11) NOT NULL,
        `property_id` int(11) NOT NULL,
        `assessment_id` int(11) NOT NULL,
        PRIMARY KEY (`id`),
        KEY `declaration_id` (`declaration_id`),
        KEY `property_id` (`property_id`),
        KEY `assessment_id` (`assessment_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($sql2);
    echo "<p style='color: green;'>✅ tax_declaration_properties table created successfully</p>";
    
    // Check if tables exist
    $tables = $pdo->query("SHOW TABLES LIKE 'tax_declarations'")->fetchAll();
    if (count($tables) > 0) {
        echo "<p style='color: green;'>✅ tax_declarations table verified</p>";
    } else {
        echo "<p style='color: red;'>❌ tax_declarations table not found</p>";
    }
    
    $tables2 = $pdo->query("SHOW TABLES LIKE 'tax_declaration_properties'")->fetchAll();
    if (count($tables2) > 0) {
        echo "<p style='color: green;'>✅ tax_declaration_properties table verified</p>";
    } else {
        echo "<p style='color: red;'>❌ tax_declaration_properties table not found</p>";
    }
    
    // Check file existence
    echo "<h3>File Check:</h3>";
    $files = [
        'tax_declaration_management.php',
        'generate_tax_declaration.php',
        'print_tax_declaration.php',
        'manage_tax_declarations.php',
        'official_tax_declaration.php',
        'includes/sidebar.php',
        'includes/role_access.php'
    ];
    
    foreach ($files as $file) {
        if (file_exists($file)) {
            echo "<p style='color: green;'>✅ $file exists</p>";
        } else {
            echo "<p style='color: red;'>❌ $file MISSING</p>";
        }
    }
    
    echo "<h3>Setup Complete!</h3>";
    echo "<p>You can now test the Tax Declaration module:</p>";
    echo "<ul>";
    echo "<li><a href='debug_sidebar_tax.php'>Run Debug Script</a></li>";
    echo "<li><a href='test_tax_sidebar.php'>Test Sidebar</a></li>";
    echo "<li><a href='tax_declaration_management.php'>Tax Declaration Management</a></li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
}
?>
