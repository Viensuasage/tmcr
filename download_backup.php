<?php
// Clear any previous output
if (ob_get_level()) {
    ob_end_clean();
}

require 'includes/simple_session.php';

// Allow only superadmin to download backups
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
if (!file_exists($filepath)) {
    error_log("Download failed: File does not exist - " . $filepath);
    header("Location: database_backup.php?error=file_not_found");
    exit;
}

if (pathinfo($filename, PATHINFO_EXTENSION) !== 'sql') {
    error_log("Download failed: Invalid file extension - " . $filename);
    header("Location: database_backup.php?error=invalid_file");
    exit;
}

if (!is_readable($filepath)) {
    error_log("Download failed: File is not readable - " . $filepath);
    header("Location: database_backup.php?error=file_not_readable");
    exit;
}

$file_size = filesize($filepath);
if ($file_size === false) {
    error_log("Download failed: Cannot get file size - " . $filepath);
    header("Location: database_backup.php?error=file_size_error");
    exit;
}

// Set headers for download
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . $file_size);
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Expires: 0');

// Disable output buffering for large files
if (ob_get_level()) {
    ob_end_flush();
}

// Output file
$handle = fopen($filepath, 'rb');
if ($handle === false) {
    error_log("Download failed: Cannot open file for reading - " . $filepath);
    header("Location: database_backup.php?error=file_open_error");
    exit;
}

// Stream file in chunks to avoid memory issues
while (!feof($handle)) {
    echo fread($handle, 8192); // 8KB chunks
    flush();
    if (ob_get_level()) {
        ob_flush();
    }
}

fclose($handle);
exit;
?>

