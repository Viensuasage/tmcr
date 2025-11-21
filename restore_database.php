<?php
require 'includes/simple_session.php';
require 'db_connect.php';

// Allow only superadmin to access restore
if (!isSuperAdmin()) {
    header("Location: dashboard.php?error=access_denied");
    exit;
}

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore'])) {
    // Check confirmation
    if (!isset($_POST['confirm_restore']) || $_POST['confirm_restore'] !== 'on') {
        $errors[] = "You must confirm that you understand the restore action.";
    }
    
    // Check file upload
    if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Please select a valid SQL backup file.";
    } else {
        $file = $_FILES['backup_file'];
        
        // Validate file type
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($file_ext !== 'sql') {
            $errors[] = "Only .sql files are allowed.";
        }
        
        // Validate file size (100MB max)
        if ($file['size'] > 100 * 1024 * 1024) {
            $errors[] = "File size exceeds 100MB limit.";
        }
        
        // Validate file is readable
        if (!is_readable($file['tmp_name'])) {
            $errors[] = "Cannot read uploaded file.";
        }
    }
    
    // If no errors, proceed with restore
    if (empty($errors)) {
        try {
            // Read SQL file
            $sql_content = file_get_contents($file['tmp_name']);
            
            if ($sql_content === false || empty($sql_content)) {
                throw new Exception("Cannot read SQL file or file is empty");
            }
            
            // Disable foreign key checks temporarily
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            
            // Split SQL into individual statements
            // Remove comments and split by semicolon
            $sql_content = preg_replace('/--.*$/m', '', $sql_content);
            $sql_content = preg_replace('/\/\*.*?\*\//s', '', $sql_content);
            
            // Split by semicolon, but keep semicolons inside quotes
            $statements = [];
            $current = '';
            $in_quotes = false;
            $quote_char = '';
            
            for ($i = 0; $i < strlen($sql_content); $i++) {
                $char = $sql_content[$i];
                
                if (($char === '"' || $char === "'") && ($i === 0 || $sql_content[$i-1] !== '\\')) {
                    if (!$in_quotes) {
                        $in_quotes = true;
                        $quote_char = $char;
                    } elseif ($char === $quote_char) {
                        $in_quotes = false;
                        $quote_char = '';
                    }
                }
                
                $current .= $char;
                
                if (!$in_quotes && $char === ';') {
                    $statement = trim($current);
                    if (!empty($statement)) {
                        $statements[] = $statement;
                    }
                    $current = '';
                }
            }
            
            // Add any remaining statement
            if (!empty(trim($current))) {
                $statements[] = trim($current);
            }
            
            // Execute each statement
            $executed = 0;
            $failed = 0;
            
            foreach ($statements as $statement) {
                $statement = trim($statement);
                if (empty($statement) || 
                    stripos($statement, 'SET ') === 0 ||
                    stripos($statement, 'START TRANSACTION') === 0 ||
                    stripos($statement, 'COMMIT') === 0) {
                    continue;
                }
                
                try {
                    $pdo->exec($statement);
                    $executed++;
                } catch (PDOException $e) {
                    // Log error but continue
                    error_log("SQL execution error: " . $e->getMessage() . " | Statement: " . substr($statement, 0, 100));
                    $failed++;
                }
            }
            
            // Re-enable foreign key checks
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            
            if ($executed > 0) {
                $success = "Database restored successfully. {$executed} statements executed.";
                if ($failed > 0) {
                    $success .= " {$failed} statements failed (check error log for details).";
                }
                error_log("Database restore completed: {$executed} statements executed, {$failed} failed");
            } else {
                throw new Exception("No SQL statements were executed. Please check the backup file format.");
            }
            
        } catch (Exception $e) {
            // Re-enable foreign key checks in case of error
            try {
                $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            } catch (PDOException $e2) {
                // Ignore
            }
            
            $errors[] = "Error restoring database: " . $e->getMessage();
            error_log("Restore error: " . $e->getMessage());
        }
    }
}

// Store messages in session and redirect
if (!empty($errors)) {
    $_SESSION['restore_errors'] = $errors;
} else {
    $_SESSION['restore_success'] = $success;
}

// Check if request came from modal (AJAX or form submission)
$referer = $_SERVER['HTTP_REFERER'] ?? '';
if (strpos($referer, 'database_backup.php') === false) {
    // Came from modal or other page, redirect to dashboard
    header("Location: dashboard.php?backup_restored=1");
} else {
    // Came from database_backup.php page
    header("Location: database_backup.php");
}
exit;
?>

