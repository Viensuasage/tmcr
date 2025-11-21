<?php
require 'includes/simple_session.php';
require 'db_connect.php';

// Allow only superadmin to access backup
if (!isSuperAdmin()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

// Create backup directory if it doesn't exist
$backup_dir = __DIR__ . '/backups';
if (!is_dir($backup_dir)) {
    if (!mkdir($backup_dir, 0755, true)) {
        throw new Exception("Cannot create backup directory. Please check server permissions.");
    }
}

// Ensure directory is writable
if (!is_writable($backup_dir)) {
    // Try to make it writable
    if (!chmod($backup_dir, 0755)) {
        throw new Exception("Backup directory is not writable. Please check server permissions.");
    }
}

// Get database configuration
$isLocal = (!isset($_SERVER['HTTP_HOST']) || 
           strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || 
           strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false ||
           strpos($_SERVER['HTTP_HOST'], 'xampp') !== false);

if ($isLocal) {
    $host = 'localhost';
    $dbname = 'u520834156_DBtmcr25';
    $username = 'root';
    $password = '';
} else {
    $host = 'localhost';
    $dbname = 'u520834156_DBtmcr25';
    $username = 'u520834156_uTMCR2025';
    $password = 'IdF=qd>3h';
}

// Generate backup filename with timestamp
$timestamp = date('Y-m-d_His');
$filename = "backup_{$dbname}_{$timestamp}.sql";
$filepath = $backup_dir . '/' . $filename;

// Clear any previous output
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json');

try {
    // Get all tables
    $tables = [];
    $stmt = $pdo->query("SHOW TABLES");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $tables[] = $row[0];
    }
    
    if (empty($tables)) {
        throw new Exception("No tables found in database");
    }
    
    // Open file for writing
    $handle = fopen($filepath, 'w');
    if (!$handle) {
        throw new Exception("Cannot create backup file. Please check directory permissions: " . $backup_dir);
    }
    
    // Write SQL header
    fwrite($handle, "-- Database Backup\n");
    fwrite($handle, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
    fwrite($handle, "-- Database: {$dbname}\n");
    fwrite($handle, "-- \n\n");
    fwrite($handle, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
    fwrite($handle, "SET AUTOCOMMIT = 0;\n");
    fwrite($handle, "START TRANSACTION;\n");
    fwrite($handle, "SET time_zone = \"+00:00\";\n\n");
    
    // Backup each table
    foreach ($tables as $table) {
        // Get table structure
        fwrite($handle, "-- --------------------------------------------------------\n");
        fwrite($handle, "-- Table structure for table `{$table}`\n");
        fwrite($handle, "-- --------------------------------------------------------\n\n");
        
        $stmt = $pdo->query("SHOW CREATE TABLE `{$table}`");
        $row = $stmt->fetch(PDO::FETCH_NUM);
        $create_table = $row[1];
        
        fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
        fwrite($handle, $create_table . ";\n\n");
        
        // Get table data
        $stmt = $pdo->query("SELECT * FROM `{$table}`");
        $row_count = $stmt->rowCount();
        
        if ($row_count > 0) {
            fwrite($handle, "-- Dumping data for table `{$table}`\n\n");
            
            // Get column names
            $columns = [];
            $column_stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
            while ($col = $column_stmt->fetch(PDO::FETCH_ASSOC)) {
                $columns[] = $col['Field'];
            }
            
            // Process data in chunks to avoid memory issues
            $chunk_size = 1000;
            $offset = 0;
            
            while ($offset < $row_count) {
                $stmt = $pdo->query("SELECT * FROM `{$table}` LIMIT {$chunk_size} OFFSET {$offset}");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (!empty($rows)) {
                    fwrite($handle, "INSERT INTO `{$table}` (`" . implode('`, `', $columns) . "`) VALUES\n");
                    
                    $values = [];
                    foreach ($rows as $row) {
                        $row_values = [];
                        foreach ($columns as $col) {
                            $value = $row[$col];
                            if ($value === null) {
                                $row_values[] = 'NULL';
                            } else {
                                // Use PDO quote for proper escaping
                                $row_values[] = $pdo->quote($value);
                            }
                        }
                        $values[] = "(" . implode(', ', $row_values) . ")";
                    }
                    
                    fwrite($handle, implode(",\n", $values) . ";\n\n");
                }
                
                $offset += $chunk_size;
            }
        }
    }
    
    // Write SQL footer
    fwrite($handle, "COMMIT;\n");
    
    fclose($handle);
    
    // Verify file was created and is readable
    if (!file_exists($filepath)) {
        throw new Exception("Backup file was not created successfully");
    }
    
    if (!is_readable($filepath)) {
        throw new Exception("Backup file is not readable. Please check file permissions.");
    }
    
    $file_size = filesize($filepath);
    if ($file_size === false || $file_size == 0) {
        throw new Exception("Backup file is empty or could not be read");
    }
    
    // Log the backup
    error_log("Database backup created: {$filename} (Size: " . number_format($file_size / 1024, 2) . " KB)");
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Database backup created successfully!',
        'filename' => $filename,
        'filepath' => $filepath,
        'size' => $file_size
    ]);
    
} catch (Exception $e) {
    error_log("Backup error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error creating backup: ' . $e->getMessage()
    ]);
}
?>

