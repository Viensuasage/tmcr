<?php
/**
 * FINAL DATABASE COLUMNS FIX
 * This will add the missing columns to the property_owners table
 */

echo "<h1>🔧 FIXING DATABASE COLUMNS</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; margin: 10px 0; }
</style>";

try {
    // Connect to database
    require_once 'db_connect.php';
    echo "<div class='success'>✅ Database connection successful</div>";
    
    // Check current table structure
    echo "<div class='info'>📋 Checking current table structure...</div>";
    $stmt = $pdo->query("DESCRIBE property_owners");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<div class='info'>📋 Current columns: " . implode(', ', $columns) . "</div>";
    
    // Add reset_token column if it doesn't exist
    if (!in_array('reset_token', $columns)) {
        echo "<div class='info'>🔧 Adding reset_token column...</div>";
        $sql = "ALTER TABLE property_owners ADD COLUMN reset_token VARCHAR(255) NULL";
        $pdo->exec($sql);
        echo "<div class='success'>✅ reset_token column added successfully</div>";
    } else {
        echo "<div class='success'>✅ reset_token column already exists</div>";
    }
    
    // Add reset_token_expiry column if it doesn't exist
    if (!in_array('reset_token_expiry', $columns)) {
        echo "<div class='info'>🔧 Adding reset_token_expiry column...</div>";
        $sql = "ALTER TABLE property_owners ADD COLUMN reset_token_expiry DATETIME NULL";
        $pdo->exec($sql);
        echo "<div class='success'>✅ reset_token_expiry column added successfully</div>";
    } else {
        echo "<div class='success'>✅ reset_token_expiry column already exists</div>";
    }
    
    // Verify the columns were added
    echo "<div class='info'>📋 Verifying columns were added...</div>";
    $stmt = $pdo->query("DESCRIBE property_owners");
    $new_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<div class='info'>📋 Updated columns: " . implode(', ', $new_columns) . "</div>";
    
    // Check if both required columns now exist
    if (in_array('reset_token', $new_columns) && in_array('reset_token_expiry', $new_columns)) {
        echo "<div class='success'>🎉 SUCCESS! Both required columns are now present in the database!</div>";
        echo "<div class='success'>✅ reset_token column: " . (in_array('reset_token', $new_columns) ? 'EXISTS' : 'MISSING') . "</div>";
        echo "<div class='success'>✅ reset_token_expiry column: " . (in_array('reset_token_expiry', $new_columns) ? 'EXISTS' : 'MISSING') . "</div>";
    } else {
        echo "<div class='error'>❌ ERROR: Some columns are still missing</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ ERROR: " . $e->getMessage() . "</div>";
}

echo "<hr>";
echo "<h2>📋 NEXT STEPS:</h2>";
echo "<ol>";
echo "<li>If you see ✅ SUCCESS above, the database is now fixed</li>";
echo "<li>Test the forgot password feature again</li>";
echo "<li>If it still doesn't work, run the diagnostic again</li>";
echo "</ol>";
?>
