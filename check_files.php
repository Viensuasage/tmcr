<?php
/**
 * FILE LOCATION CHECKER
 * This will check if all required files exist in the correct locations
 */

echo "<h1>📁 FILE LOCATION CHECKER</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .warning { color: orange; background: #fff8e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
</style>";

echo "<div class='info'>📋 Current Directory: " . getcwd() . "</div>";
echo "<div class='info'>📋 Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "</div>";
echo "<div class='info'>📋 Server Name: " . $_SERVER['SERVER_NAME'] . "</div>";

// Check required files
$required_files = [
    'reset_password_owner.php',
    'forgot_password_owner.php',
    'db_connect.php',
    'config/sendgrid_config.php'
];

echo "<h2>📁 FILE EXISTENCE CHECK:</h2>";

foreach ($required_files as $file) {
    if (file_exists($file)) {
        $size = filesize($file);
        echo "<div class='success'>✅ $file exists (Size: " . number_format($size) . " bytes)</div>";
    } else {
        echo "<div class='error'>❌ $file is missing</div>";
    }
}

// Check if we can access the reset password page directly
echo "<h2>🔗 DIRECT ACCESS TEST:</h2>";

$test_url = "https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$test_url = str_replace('check_files.php', 'reset_password_owner.php', $test_url);

echo "<div class='info'>📋 Test URL: <a href='$test_url' target='_blank'>$test_url</a></div>";

// List all PHP files in current directory
echo "<h2>📋 ALL PHP FILES IN CURRENT DIRECTORY:</h2>";
$php_files = glob("*.php");
foreach ($php_files as $file) {
    echo "<div class='info'>📄 $file</div>";
}

// Check if there are any subdirectories
echo "<h2>📁 SUBDIRECTORIES:</h2>";
$dirs = glob("*", GLOB_ONLYDIR);
foreach ($dirs as $dir) {
    echo "<div class='info'>📁 $dir/</div>";
}

echo "<hr>";
echo "<h2>🎯 NEXT STEPS:</h2>";
echo "<ol>";
echo "<li>If reset_password_owner.php shows ❌ missing, upload it again</li>";
echo "<li>If it shows ✅ exists, there might be a server configuration issue</li>";
echo "<li>Try accessing the test URL above</li>";
echo "</ol>";
?>
