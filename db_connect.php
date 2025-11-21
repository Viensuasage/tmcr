<?php
// Auto-detect environment and use appropriate database configuration
$isLocal = (!isset($_SERVER['HTTP_HOST']) || 
           strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || 
           strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false ||
           strpos($_SERVER['HTTP_HOST'], 'xampp') !== false);

if ($isLocal) {
    // Local database configuration for XAMPP
    $host = 'localhost';
    $dbname = 'u520834156_DBtmcr25';
    $username = 'root';
    $password = '';
} else {
    // Remote database configuration for online deployment
    $host = 'localhost';
    $dbname = 'u520834156_DBtmcr25';
    $username = 'u520834156_uTMCR2025';
    $password = 'IdF=qd>3h';
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // CRITICAL: Disable emulated prepares to avoid truncation issues with LONGTEXT
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    // Log the error for debugging
    error_log("Database connection failed: " . $e->getMessage());
    // Set $pdo to null when connection fails
    $pdo = null;
}
?>
