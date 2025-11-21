<?php
require 'includes/simple_session.php';
require 'db_connect.php';

// Allow only superadmin to access backup
if (!isSuperAdmin()) {
    header("Location: dashboard.php?error=access_denied");
    exit;
}

// Create backup directory if it doesn't exist
$backup_dir = __DIR__ . '/backups';
if (!is_dir($backup_dir)) {
    mkdir($backup_dir, 0755, true);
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
        throw new Exception("Cannot create backup file");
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
    
    // Log the backup
    error_log("Database backup created: {$filename}");
    
    // Set headers for download
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($filepath));
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    
    // Output file (file is already saved in backup directory)
    readfile($filepath);
    exit;
    
} catch (Exception $e) {
    error_log("Backup error: " . $e->getMessage());
    $_SESSION['backup_error'] = "Error creating backup: " . $e->getMessage();
    header("Location: database_backup.php?error=1");
    exit;
}
?>

