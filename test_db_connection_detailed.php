<?php
echo "<h2>Database Connection Diagnostic Tool</h2>";
echo "<hr>";

// Test 1: Check if MySQL extension is loaded
echo "<h3>1. PHP MySQL Extension Check</h3>";
if (extension_loaded('pdo_mysql')) {
    echo "✅ PDO MySQL extension is loaded<br>";
} else {
    echo "❌ PDO MySQL extension is NOT loaded<br>";
}

if (extension_loaded('mysqli')) {
    echo "✅ MySQLi extension is loaded<br>";
} else {
    echo "❌ MySQLi extension is NOT loaded<br>";
}

// Test 2: Check if we can connect to MySQL server
echo "<h3>2. MySQL Server Connection Test</h3>";
$host = 'localhost';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password);
    echo "✅ Successfully connected to MySQL server<br>";
    
    // Test 3: Check if database exists
    echo "<h3>3. Database Existence Check</h3>";
    $dbname = 'u520834156_DBtmcr25';
    
    $stmt = $pdo->query("SHOW DATABASES LIKE '$dbname'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Database '$dbname' exists<br>";
        
        // Test 4: Try to connect to the specific database
        echo "<h3>4. Database Connection Test</h3>";
        try {
            $pdo_db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
            $pdo_db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            echo "✅ Successfully connected to database '$dbname'<br>";
            
            // Test 5: List tables
            echo "<h3>5. Database Tables</h3>";
            $stmt = $pdo_db->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if (count($tables) > 0) {
                echo "✅ Found " . count($tables) . " tables:<br>";
                foreach ($tables as $table) {
                    echo "&nbsp;&nbsp;- $table<br>";
                }
            } else {
                echo "⚠️ No tables found in database<br>";
            }
            
        } catch (PDOException $e) {
            echo "❌ Failed to connect to database '$dbname': " . $e->getMessage() . "<br>";
        }
        
    } else {
        echo "❌ Database '$dbname' does NOT exist<br>";
        echo "<h3>Available Databases:</h3>";
        $stmt = $pdo->query("SHOW DATABASES");
        $databases = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($databases as $db) {
            echo "&nbsp;&nbsp;- $db<br>";
        }
    }
    
} catch (PDOException $e) {
    echo "❌ Failed to connect to MySQL server: " . $e->getMessage() . "<br>";
    echo "<h3>Possible Solutions:</h3>";
    echo "1. Make sure XAMPP is running<br>";
    echo "2. Check if MySQL service is started in XAMPP Control Panel<br>";
    echo "3. Verify MySQL is running on port 3306<br>";
    echo "4. Check if there's a password set for root user<br>";
}

// Test 6: Check common ports
echo "<h3>6. Port Connectivity Test</h3>";
$ports = [3306, 3307, 3308];
foreach ($ports as $port) {
    $connection = @fsockopen('localhost', $port, $errno, $errstr, 5);
    if (is_resource($connection)) {
        echo "✅ Port $port is open<br>";
        fclose($connection);
    } else {
        echo "❌ Port $port is closed or not responding<br>";
    }
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "1. If MySQL server connection fails, start XAMPP and ensure MySQL service is running<br>";
echo "2. If database doesn't exist, you may need to create it or restore from backup<br>";
echo "3. If connection works but your app fails, check the exact error in your application<br>";
?>
