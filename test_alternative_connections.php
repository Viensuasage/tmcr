<?php
echo "<h2>Testing Alternative Database Connections</h2>";

// Test different connection configurations
$configs = [
    ['host' => 'localhost', 'port' => 3306, 'user' => 'root', 'pass' => ''],
    ['host' => 'localhost', 'port' => 3307, 'user' => 'root', 'pass' => ''],
    ['host' => 'localhost', 'port' => 3306, 'user' => 'root', 'pass' => 'root'],
    ['host' => 'localhost', 'port' => 3306, 'user' => 'root', 'pass' => 'admin'],
    ['host' => '127.0.0.1', 'port' => 3306, 'user' => 'root', 'pass' => ''],
];

foreach ($configs as $i => $config) {
    echo "<h3>Test " . ($i + 1) . ": {$config['host']}:{$config['port']} (user: {$config['user']}, pass: " . ($config['pass'] ?: 'empty') . ")</h3>";
    
    try {
        $dsn = "mysql:host={$config['host']};port={$config['port']};charset=utf8";
        $pdo = new PDO($dsn, $config['user'], $config['pass']);
        echo "✅ Connection successful!<br>";
        
        // Test database access
        $dbname = 'u520834156_DBtmcr25';
        $stmt = $pdo->query("SHOW DATABASES LIKE '$dbname'");
        if ($stmt->rowCount() > 0) {
            echo "✅ Database '$dbname' exists and is accessible<br>";
        } else {
            echo "⚠️ Database '$dbname' does not exist<br>";
        }
        
    } catch (PDOException $e) {
        echo "❌ Connection failed: " . $e->getMessage() . "<br>";
    }
    echo "<br>";
}
?>
