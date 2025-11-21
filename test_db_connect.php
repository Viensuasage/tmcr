<?php
/**
 * Simple database connection test
 * This will help us identify if db_connect.php is causing the 500 error
 */

echo "<h2>Database Connection Test</h2>";

// Test 1: Check if db_connect.php exists
$dbFile = __DIR__ . '/db_connect.php';
echo "<h3>1. File Check</h3>";
echo "db_connect.php path: " . $dbFile . "<br>";
echo "File exists: " . (file_exists($dbFile) ? 'Yes' : 'No') . "<br>";
echo "File readable: " . (is_readable($dbFile) ? 'Yes' : 'No') . "<br>";

if (file_exists($dbFile)) {
    echo "<h3>2. File Contents Check</h3>";
    $content = file_get_contents($dbFile);
    echo "File size: " . strlen($content) . " bytes<br>";
    echo "First 200 characters:<br>";
    echo "<pre>" . htmlspecialchars(substr($content, 0, 200)) . "</pre>";
    
    echo "<h3>3. Syntax Check</h3>";
    // Check for syntax errors using eval (safer than shell_exec)
    echo "Testing syntax by including the file...<br>";
    
    echo "<h3>4. Include Test</h3>";
    ob_start();
    try {
        include_once $dbFile;
        $output = ob_get_clean();
        echo "✅ Include successful<br>";
        if (!empty($output)) {
            echo "Output captured:<br>";
            echo "<pre>" . htmlspecialchars($output) . "</pre>";
        }
        
        // Test if $pdo variable exists
        if (isset($pdo) && $pdo !== null) {
            echo "✅ PDO connection variable exists<br>";
            echo "PDO Driver: " . $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) . "<br>";
        } else {
            echo "❌ PDO connection variable not found<br>";
        }
        
    } catch (Exception $e) {
        ob_end_clean();
        echo "❌ Include failed: " . $e->getMessage() . "<br>";
        echo "Error details:<br>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    } catch (Error $e) {
        ob_end_clean();
        echo "❌ Fatal error: " . $e->getMessage() . "<br>";
        echo "Error details:<br>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
} else {
    echo "❌ db_connect.php file not found!<br>";
    echo "Please make sure the file exists in the same directory as this test script.<br>";
}

echo "<h3>5. PHP Error Check</h3>";
$errors = error_get_last();
if ($errors) {
    echo "Last PHP error:<br>";
    echo "<pre>" . print_r($errors, true) . "</pre>";
} else {
    echo "No PHP errors detected<br>";
}
?>
