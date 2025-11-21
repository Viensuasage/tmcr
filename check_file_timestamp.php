<?php
/**
 * FILE TIMESTAMP CHECKER
 * This will show when the file was last modified
 */

echo "<h1>🕒 FILE TIMESTAMP CHECKER</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f8f9fa; }
    .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .warning { color: orange; background: #fff8e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
</style>";

$target_file = 'reset_password_owner.php';

echo "<div class='info'>📋 Checking timestamp of: <strong>{$target_file}</strong></div>";

if (file_exists($target_file)) {
    $timestamp = filemtime($target_file);
    $file_size = filesize($target_file);
    $date = date('Y-m-d H:i:s', $timestamp);
    
    echo "<div class='success'>✅ File exists</div>";
    echo "<div class='info'>📅 Last modified: <strong>{$date}</strong></div>";
    echo "<div class='info'>📏 File size: <strong>" . number_format($file_size) . " bytes</strong></div>";
    
    // Check if file was modified recently (within last hour)
    $one_hour_ago = time() - 3600;
    if ($timestamp > $one_hour_ago) {
        echo "<div class='success'>✅ File was modified recently (within last hour)</div>";
    } else {
        echo "<div class='warning'>⚠️ File was NOT modified recently (more than 1 hour ago)</div>";
    }
    
    // Check for eye icon content
    $content = file_get_contents($target_file);
    if (strpos($content, 'toggle-password') !== false) {
        echo "<div class='success'>✅ File contains 'toggle-password' (eye icon code)</div>";
    } else {
        echo "<div class='warning'>⚠️ File does NOT contain 'toggle-password'</div>";
    }
    
} else {
    echo "<div class='error'>❌ File does not exist</div>";
}

echo "<div class='info'>🕒 Current server time: " . date('Y-m-d H:i:s') . "</div>";
?>
