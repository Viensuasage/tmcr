<?php
require 'includes/simple_session.php';

// Allow only superadmin to delete backups
if (!isSuperAdmin()) {
    header("Location: dashboard.php?error=access_denied");
    exit;
}

if (!isset($_GET['file']) || empty($_GET['file'])) {
    header("Location: database_backup.php?error=no_file");
    exit;
}

$backup_dir = __DIR__ . '/backups';
$filename = basename($_GET['file']); // Prevent directory traversal
$filepath = $backup_dir . '/' . $filename;

// Validate file exists and is a SQL file
if (!file_exists($filepath) || pathinfo($filename, PATHINFO_EXTENSION) !== 'sql') {
    header("Location: database_backup.php?error=invalid_file");
    exit;
}

// Delete file
if (unlink($filepath)) {
    $_SESSION['backup_delete_success'] = "Backup file deleted successfully: {$filename}";
} else {
    $_SESSION['backup_delete_error'] = "Error deleting backup file: {$filename}";
}

header("Location: database_backup.php");
exit;
?>

