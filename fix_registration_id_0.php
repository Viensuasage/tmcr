<?php
// Fix registration ID 0 issue
require 'db_connect.php';

echo "<h2>🔧 Fixing Registration ID 0 Issue</h2>";

try {
    // Check for registration with ID 0
    $check_stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE id = 0");
    $check_stmt->execute();
    $invalid_registration = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($invalid_registration) {
        echo "<div style='background: #f8d7da; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 15px 0;'>";
        echo "<h3>❌ Found Invalid Registration</h3>";
        echo "<p><strong>Registration ID 0 found with data:</strong></p>";
        echo "<ul>";
        echo "<li><strong>Name:</strong> " . htmlspecialchars($invalid_registration['fname'] . ' ' . $invalid_registration['lname']) . "</li>";
        echo "<li><strong>Email:</strong> " . htmlspecialchars($invalid_registration['email']) . "</li>";
        echo "<li><strong>PIN:</strong> " . htmlspecialchars($invalid_registration['pin']) . "</li>";
        echo "<li><strong>Status:</strong> " . htmlspecialchars($invalid_registration['status']) . "</li>";
        echo "</ul>";
        echo "</div>";
        
        // Delete the invalid registration
        $delete_stmt = $pdo->prepare("DELETE FROM pending_registrations WHERE id = 0");
        $delete_stmt->execute();
        
        echo "<div style='background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 15px 0;'>";
        echo "<h3>✅ Fixed!</h3>";
        echo "<p><strong>Invalid registration with ID 0 has been removed.</strong></p>";
        echo "</div>";
    } else {
        echo "<div style='background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 15px 0;'>";
        echo "<h3>✅ No Invalid Registration Found</h3>";
        echo "<p>No registration with ID 0 found in the database.</p>";
        echo "</div>";
    }
    
    // Check if AUTO_INCREMENT is set correctly
    $check_auto_increment = $pdo->query("SHOW CREATE TABLE pending_registrations");
    $table_info = $check_auto_increment->fetch(PDO::FETCH_ASSOC);
    
    if (strpos($table_info['Create Table'], 'AUTO_INCREMENT') === false) {
        echo "<div style='background: #fff3cd; padding: 15px; border: 1px solid #ffeaa7; border-radius: 5px; margin: 15px 0;'>";
        echo "<h3>⚠️ AUTO_INCREMENT Issue</h3>";
        echo "<p>The id column doesn't have AUTO_INCREMENT set. Fixing this...</p>";
        
        // Fix AUTO_INCREMENT
        $fix_auto_increment = $pdo->prepare("ALTER TABLE pending_registrations MODIFY COLUMN id INT AUTO_INCREMENT PRIMARY KEY");
        $fix_auto_increment->execute();
        
        echo "<p><strong>✅ AUTO_INCREMENT fixed!</strong></p>";
        echo "</div>";
    } else {
        echo "<div style='background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 15px 0;'>";
        echo "<h3>✅ AUTO_INCREMENT is Set Correctly</h3>";
        echo "<p>The id column has AUTO_INCREMENT properly configured.</p>";
        echo "</div>";
    }
    
    // Show current registrations
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pending_registrations");
    $count_stmt->execute();
    $total = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "<div style='background: #e3f2fd; padding: 15px; border: 1px solid #bbdefb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>📊 Database Status</h3>";
    echo "<p><strong>Total registrations:</strong> $total</p>";
    echo "<p><strong>Status:</strong> Database is clean and ready to use.</p>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>❌ Database Error</h3>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<style>
body { 
    font-family: Arial, sans-serif; 
    margin: 20px; 
    line-height: 1.6; 
    background: #f8f9fa;
}
h2, h3 { color: #333; }
</style>
